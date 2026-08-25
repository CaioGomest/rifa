<?php
require_once('conexao.php');
require_once('functions/functions_pedidos.php');

header('Content-Type: application/json');

$pedido_id = isset($_POST['pedido_id']) ? intval($_POST['pedido_id']) : 0;
$token = isset($_POST['token']) ? $_POST['token'] : '';
$nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';

if (!$pedido_id || $nome === '') {
  echo json_encode(['success' => false, 'message' => 'Parâmetros inválidos']);
  exit;
}

// CORRIGIDO (2026-08-24): token era opcional — bastava um pedido_id alheio para
// marcar prêmio de outro cliente como resgatado. pagamento.php já envia o token
// em toda chamada — agora é obrigatório. Ver documentacao/PLANO_REFATORACAO_V2.md.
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

$resp = marcarPremioResgatado($conn, $pedido_id, $nome);
echo json_encode($resp);


