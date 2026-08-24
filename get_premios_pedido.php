<?php
require_once('conexao.php');
require_once('functions/functions_pedidos.php');

header('Content-Type: application/json');

$pedido_id = isset($_GET['pedido_id']) ? intval($_GET['pedido_id']) : 0;
if (!$pedido_id) {
  echo json_encode(['success' => false, 'message' => 'Parâmetros inválidos']);
  exit;
}

$dados = obterJogosDoPedido($conn, $pedido_id);
$premios = [];
if (isset($dados['jogos']['roleta']['premios']) && is_array($dados['jogos']['roleta']['premios'])) {
  $premios = array_merge($premios, $dados['jogos']['roleta']['premios']);
}
if (isset($dados['jogos']['raspadinha']['premios']) && is_array($dados['jogos']['raspadinha']['premios'])) {
  $premios = array_merge($premios, $dados['jogos']['raspadinha']['premios']);
}

// Normaliza para { nome, resgatado }
$premios = array_values(array_filter(array_map(function($p){
  if (is_array($p)) {
    return [
      'nome' => isset($p['nome']) ? (string)$p['nome'] : '',
      'resgatado' => !empty($p['resgatado']) ? true : false,
    ];
  }
  return [ 'nome' => (string)$p, 'resgatado' => false ];
}, $premios), function($p){ return $p['nome'] !== ''; }));

echo json_encode(['success' => true, 'premios' => $premios]);


