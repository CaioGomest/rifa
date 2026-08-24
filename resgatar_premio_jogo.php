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

// valida token/pedido pago (se fornecido)
if (!empty($token)) {
  $pedido = getPedidoPorToken($conn, $token);
  if (!$pedido || intval($pedido['id']) !== $pedido_id) {
      echo json_encode(['success' => false, 'message' => 'Token inválido']);
      exit;
  }
  if (intval($pedido['status']) !== 1) {
      echo json_encode(['success' => false, 'message' => 'Pedido não está pago']);
      exit;
  }
}

$resp = marcarPremioResgatado($conn, $pedido_id, $nome);
echo json_encode($resp);


