<?php
require_once("../conexao.php");

header('Content-Type: application/json');

// CORRIGIDO (2026-08-24): endpoint não tinha nenhuma autenticação — qualquer
// requisição não autenticada podia marcar qualquer pedido como pago.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['usuario']) || intval($_SESSION['usuario']['usuario_tipo'] ?? 0) !== 1) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acesso não autorizado.']);
    exit;
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID do pedido não informado']);
    exit;
}

$id = intval($_GET['id']);

// Atualizar status do pedido para pago
$sql = "UPDATE lista_pedidos SET status = 1, data_atualizacao = NOW() WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao aprovar pedido']);
} 