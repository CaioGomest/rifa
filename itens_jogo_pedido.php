<?php
// Proxy compatível para chamadas legadas que esperam get_itens_jogo_pedido.php
// Redireciona para ajax_jogos.php?action=saldo_itens
header('Content-Type: application/json; charset=utf-8');

$pedido_id = isset($_GET['pedido_id']) ? intval($_GET['pedido_id']) : 0;
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';

if (!$pedido_id || !in_array($tipo, ['roleta','raspadinha'])) {
	echo json_encode(['error' => 'Parâmetros inválidos']);
	exit;
}

$url = 'ajax_jogos.php?acao=saldo_itens&pedido_id=' . $pedido_id . '&tipo=' . urlencode($tipo);
// Requisição interna simples
echo file_get_contents($url);

