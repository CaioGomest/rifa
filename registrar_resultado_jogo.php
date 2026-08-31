<?php
require_once('conexao.php');
require_once('functions/functions_pedidos.php');
require_once('functions/functions_campanhas.php');
require_once('functions/functions_jogos.php');

header('Content-Type: application/json');

// CORRIGIDO (2026-08-25): este endpoint recebia o resultado (ganhou/perdeu, qual
// item) pronto do cliente e só validava estoque + teto de prêmios — um POST
// forjado conseguia reivindicar qualquer prêmio à vontade. Agora o sorteio inteiro
// acontece aqui: o cliente só pede "sorteie", nunca mais informa o resultado.
// Consumo do crédito (giro/raspadinha) também passou a ser atômico e obrigatório
// antes de sortear (antes era possível chamar este endpoint sem nunca ter
// consumido nenhum crédito).

$pedido_id = isset($_POST['pedido_id']) ? intval($_POST['pedido_id']) : 0;
$tipo = isset($_POST['tipo']) ? $_POST['tipo'] : '';
$token = isset($_POST['token']) ? $_POST['token'] : '';

if (!$pedido_id || !in_array($tipo, ['roleta', 'raspadinha'])) {
    echo json_encode(['success' => false, 'message' => 'Parâmetros inválidos']);
    exit;
}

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

// 1) Consome 1 crédito de forma atômica — sem crédito, sem sorteio.
$consumo = consumirJogoDoPedido($conn, $pedido_id, $tipo);
if (!$consumo['success']) {
    echo json_encode(['success' => false, 'message' => $consumo['message'], 'restantes' => $consumo['restantes'] ?? 0]);
    exit;
}

$campanha_id = intval($pedido['campanha_id']);

// 2) Sorteia o resultado no servidor.
$resultado = sorteiaResultadoJogo($conn, $campanha_id, $tipo);

$prize_awarded = false;
if ($resultado['tipo'] === 'premio') {
    // 3) Se ganhou, decrementa o estoque do item de forma atômica; se não conseguir
    // (esgotado por concorrência entre o sorteio e agora), vira derrota.
    $resp_decremento = decrementarQuantidadeItem($conn, $campanha_id, $tipo, $resultado['nome']);
    if ($resp_decremento['success']) {
        $prize_awarded = true;
    } else {
        $resultado['tipo'] = 'derrota';
    }
}

// 4) Registra o resultado (ganho ou derrota) no pedido.
$registro = registrarResultadoJogo($conn, $pedido_id, $tipo, $resultado);

echo json_encode([
    'success' => $registro['success'],
    'message' => $registro['message'] ?? null,
    'tipo' => $resultado['tipo'],
    'nome' => $resultado['nome'],
    'restantes' => $consumo['restantes'],
    'prize_awarded' => $prize_awarded,
]);
