<?php
/**
 * Popula numeros_reservados com os números de pedidos pendentes/pagos que já
 * existem, depois de rodar migracao_escalabilidade_2026-08-25.sql. Rodar uma
 * única vez, via linha de comando: php documentacao/backfill_numeros_reservados.php
 *
 * Se encontrar uma colisão real (dois pedidos diferentes com o mesmo número
 * da mesma campanha, ambos pendentes/pagos), REPORTA em vez de falhar — isso
 * revelaria que o bug de corrida já causou uma venda duplicada de verdade
 * antes desta correção, o que precisa de decisão manual (reembolsar um dos
 * dois, por exemplo), não pode ser resolvido automaticamente.
 */

if (php_sapi_name() !== 'cli') {
    die("Rode este script via linha de comando (php " . basename(__FILE__) . "), não pelo navegador.\n");
}

require_once __DIR__ . '/../conexao.php';

$lote = 500;
$offset = 0;
$total_pedidos = 0;
$total_numeros = 0;
$colisoes = [];

echo "Iniciando backfill de numeros_reservados...\n";

while (true) {
    $stmt = $conn->prepare(
        "SELECT id, campanha_id, numeros_pedido FROM lista_pedidos
         WHERE status IN (0, 1) AND numeros_pedido IS NOT NULL AND TRIM(numeros_pedido) != ''
         ORDER BY id ASC LIMIT ? OFFSET ?"
    );
    $stmt->bind_param("ii", $lote, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        break;
    }

    $insert = $conn->prepare("INSERT INTO numeros_reservados (campanha_id, numero, pedido_id) VALUES (?, ?, ?)");

    while ($pedido = $result->fetch_assoc()) {
        $total_pedidos++;
        $campanha_id = (int)$pedido['campanha_id'];
        $pedido_id = (int)$pedido['id'];
        $numeros = array_filter(array_map('intval', explode(',', str_replace(' ', '', $pedido['numeros_pedido']))));

        foreach ($numeros as $numero) {
            if ($numero <= 0) continue;
            $insert->bind_param("iii", $campanha_id, $numero, $pedido_id);
            if ($insert->execute()) {
                $total_numeros++;
            } elseif ($conn->errno == 1062) {
                $colisoes[] = "campanha $campanha_id, número $numero: pedido $pedido_id colide com reserva já existente";
            } else {
                echo "ERRO inesperado no pedido $pedido_id, número $numero: " . $insert->error . "\n";
            }
        }
    }

    $offset += $lote;
    echo "Processados $total_pedidos pedidos, $total_numeros números reservados até agora...\n";
}

echo "\n=== Backfill concluído ===\n";
echo "Pedidos processados: $total_pedidos\n";
echo "Números reservados: $total_numeros\n";

if (!empty($colisoes)) {
    echo "\n⚠️ ATENÇÃO — " . count($colisoes) . " colisão(ões) real(is) encontrada(s) nos dados já existentes:\n";
    foreach ($colisoes as $c) {
        echo "  - $c\n";
    }
    echo "\nIsso indica que o mesmo número já foi vendido em mais de um pedido antes desta\n";
    echo "correção. Precisa de revisão manual (qual pedido é o legítimo, reembolsar o outro).\n";
} else {
    echo "Nenhuma colisão encontrada — todos os números de pedidos existentes são únicos.\n";
}
