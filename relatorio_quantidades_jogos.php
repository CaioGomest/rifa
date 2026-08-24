<?php
// relatorio_quantidades_jogos.php
// Retorna dados de uma campanha: total de números, vendidos (pagos) e prêmios distribuídos (roleta e raspadinha)
header('Content-Type: application/json');
require_once 'conexao.php';

$campanha_id = isset($_GET['campanha_id']) ? intval($_GET['campanha_id']) : 0;
if ($campanha_id <= 0) {
    echo json_encode(['error' => 'campanha_id inválido']);
    exit;
}

// Total de números da campanha (capacidade) vindo da tabela campanhas
$total_numeros = 0;
$qCamp = $conn->prepare("SELECT quantidade_numeros FROM campanhas WHERE id = ? LIMIT 1");
$qCamp->bind_param('i', $campanha_id);
$qCamp->execute();
$rCamp = $qCamp->get_result()->fetch_assoc();
if ($rCamp && isset($rCamp['quantidade_numeros'])) {
    $total_numeros = intval($rCamp['quantidade_numeros']);
}

// Números vendidos = soma das quantidades de pedidos pagos
$vendidos = 0;
$qVend = $conn->prepare("SELECT COALESCE(SUM(quantidade),0) AS vendidos FROM lista_pedidos WHERE campanha_id = ? AND status = 1");
$qVend->bind_param('i', $campanha_id);
$qVend->execute();
$rVend = $qVend->get_result()->fetch_assoc();
$vendidos = intval($rVend['vendidos'] ?? 0);

// Contabiliza prêmios distribuídos lendo o JSON jogos dos pedidos da campanha
$premios_roleta = 0;
$premios_raspadinha = 0;
$qPed = $conn->prepare("SELECT jogos FROM lista_pedidos WHERE campanha_id = ? AND jogos IS NOT NULL AND jogos != ''");
$qPed->bind_param('i', $campanha_id);
$qPed->execute();
$resPed = $qPed->get_result();
while ($row = $resPed->fetch_assoc()) {
    $j = json_decode($row['jogos'], true);
    if (!is_array($j) || !isset($j['jogos'])) continue;
    // Roleta
    if (isset($j['jogos']['roleta']['premios']) && is_array($j['jogos']['roleta']['premios'])) {
        $premios_roleta += count(array_filter($j['jogos']['roleta']['premios'], function($p){
            return is_array($p) ? !empty($p['nome']) : (string)$p !== '';
        }));
    }
    // Raspadinha
    if (isset($j['jogos']['raspadinha']['premios']) && is_array($j['jogos']['raspadinha']['premios'])) {
        $premios_raspadinha += count(array_filter($j['jogos']['raspadinha']['premios'], function($p){
            return is_array($p) ? !empty($p['nome']) : (string)$p !== '';
        }));
    }
}

echo json_encode([
    // Para compatibilidade com o front, usamos as chaves 'total' e 'pagos'
    'total' => $total_numeros,
    'pagos' => $vendidos,
    'premios_roleta' => $premios_roleta,
    'premios_raspadinha' => $premios_raspadinha
]);