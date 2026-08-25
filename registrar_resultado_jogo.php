<?php
require_once('conexao.php');
require_once('functions/functions_pedidos.php');
require_once('functions/functions_campanhas.php');

header('Content-Type: application/json');

$pedido_id = isset($_POST['pedido_id']) ? intval($_POST['pedido_id']) : 0;
$tipo = isset($_POST['tipo']) ? $_POST['tipo'] : '';
$token = isset($_POST['token']) ? $_POST['token'] : '';
$resultadoJson = isset($_POST['resultado']) ? $_POST['resultado'] : '';

if (!$pedido_id || !in_array($tipo, ['roleta','raspadinha'])) {
    echo json_encode(['success' => false, 'message' => 'Parâmetros inválidos']);
    exit;
}

// CORRIGIDO (2026-08-24): token era opcional — bastava um pedido_id alheio para
// registrar resultado de jogo (inclusive prêmios) em nome de outro cliente.
// pagamento.php já envia o token em toda chamada — agora é obrigatório. Ver
// achado em documentacao/PLANO_REFATORACAO_V2.md.
if (empty($token)) {
    echo json_encode(['success' => false, 'message' => 'Token do pedido é obrigatório']);
    exit;
}
$pedido = buscaPedidoPorToken($conn, $token);
if (!$pedido || intval($pedido['id']) !== $pedido_id) {
    echo json_encode(['success' => false, 'message' => 'Token inválido']);
    exit;
}
if (intval($pedido['status']) !== 1) {
    echo json_encode(['success' => false, 'message' => 'Pedido não está pago']);
    exit;
}

// decodifica resultado
$resultado = json_decode($resultadoJson, true);
if (!is_array($resultado)) {
    echo json_encode(['success' => false, 'message' => 'Resultado inválido']);
    exit;
}

// Registra o resultado do jogo
// Se foi um prêmio ganho, tentamos decrementar a quantidade ANTES de registrar o prêmio
$resp = ['success' => true];
if (isset($resultado['tipo']) && $resultado['tipo'] === 'premio' && isset($resultado['nome'])) {
    // Buscar campanha_id do pedido
    $sql_pedido = "SELECT campanha_id FROM lista_pedidos WHERE id = " . intval($pedido_id);
    $result_pedido = mysqli_query($conn, $sql_pedido);
    
    if ($result_pedido && mysqli_num_rows($result_pedido) > 0) {
        $pedido_data = mysqli_fetch_assoc($result_pedido);
        $campanha_id = $pedido_data['campanha_id'];

        // ENFORCEMENT: verifica se já atingiu o limite de prêmios permitidos pela regra de 10% vendido
        $total_numeros = 0; $vendidos = 0; $premios_distribuidos = 0;
        // total de números da campanha
        $qr1 = mysqli_query($conn, "SELECT quantidade_numeros FROM campanhas WHERE id = ".intval($campanha_id)." LIMIT 1");
        if ($qr1 && mysqli_num_rows($qr1) > 0) {
            $rw = mysqli_fetch_assoc($qr1);
            $total_numeros = intval($rw['quantidade_numeros'] ?? 0);
        }
        // vendidos (pagos)
        $qr2 = mysqli_query($conn, "SELECT COALESCE(SUM(quantidade),0) AS vendidos FROM lista_pedidos WHERE campanha_id = ".intval($campanha_id)." AND status = 1");
        if ($qr2 && mysqli_num_rows($qr2) > 0) {
            $rw = mysqli_fetch_assoc($qr2);
            $vendidos = intval($rw['vendidos'] ?? 0);
        }
        // prêmios já distribuídos para este tipo de jogo
        $premios_distribuidos = 0;
        $qr3 = mysqli_query($conn, "SELECT jogos FROM lista_pedidos WHERE campanha_id = ".intval($campanha_id)." AND jogos IS NOT NULL AND jogos != ''");
        if ($qr3) {
            while ($rw = mysqli_fetch_assoc($qr3)) {
                $j = json_decode($rw['jogos'], true);
                if (!is_array($j) || !isset($j['jogos'])) continue;
                if ($tipo === 'roleta' && isset($j['jogos']['roleta']['premios']) && is_array($j['jogos']['roleta']['premios'])) {
                    foreach ($j['jogos']['roleta']['premios'] as $p) {
                        $nome = is_array($p) ? ($p['nome'] ?? '') : (string)$p;
                        if (trim($nome) !== '') $premios_distribuidos++;
                    }
                }
                if ($tipo === 'raspadinha' && isset($j['jogos']['raspadinha']['premios']) && is_array($j['jogos']['raspadinha']['premios'])) {
                    foreach ($j['jogos']['raspadinha']['premios'] as $p) {
                        $nome = is_array($p) ? ($p['nome'] ?? '') : (string)$p;
                        if (trim($nome) !== '') $premios_distribuidos++;
                    }
                }
            }
        }
        $max_permitidos = ($total_numeros > 0) ? floor(($vendidos / $total_numeros) * 10) : 0;
        if ($premios_distribuidos >= $max_permitidos) {
            // Já atingiu o limite: converte tentativa de prêmio em derrota
            $resultado['tipo'] = 'derrota';
            $resultado['nome'] = $resultado['nome'] ?? '';
            $resp = registrarResultadoJogo($conn, $pedido_id, $tipo, $resultado);
            $resp['warning'] = 'Limite de prêmios atingido para o percentual vendido atual';
            $resp['prize_awarded'] = false;
            echo json_encode($resp);
            exit;
        }

        // Tenta decrementar a quantidade do item de forma atômica via função existente
        $resp_decremento = decrementarQuantidadeItem($conn, $campanha_id, $tipo, $resultado['nome']);

        if ($resp_decremento['success']) {
            // Só registra o prêmio se o decremento obteve sucesso
            $resp = registrarResultadoJogo($conn, $pedido_id, $tipo, $resultado);
            if (is_array($resp)) $resp['prize_awarded'] = true;
        } else {
            // Não foi possível decrementar (item esgotado) => registra como derrota/nao-premio e informa
            $resultado['tipo'] = 'derrota';
            $resultado['nome'] = $resultado['nome'] ?? '';
            $resp = registrarResultadoJogo($conn, $pedido_id, $tipo, $resultado);
            // Mantém informação do motivo em logs
            error_log('Falha ao decrementar item antes de registrar prêmio: ' . $resp_decremento['message']);
            // Indica sucesso geral mas com nota que não houve prêmio efetivo
            $resp['warning'] = 'Item sem quantidade disponível no momento; registrado como derrota';
            $resp['prize_awarded'] = false;
        }
    } else {
        $resp = ['success' => false, 'message' => 'Pedido não encontrado para determinar campanha'];
    }
} else {
    // Não é prêmio, apenas registra normalmente
    $resp = registrarResultadoJogo($conn, $pedido_id, $tipo, $resultado);
    if (is_array($resp)) $resp['prize_awarded'] = false;
}

echo json_encode($resp);


