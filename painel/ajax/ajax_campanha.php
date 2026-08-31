<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['usuario']) || (int)($_SESSION['usuario']['usuario_tipo'] ?? 0) !== 1) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

// Caminho corrigido (2026-08-25): apontava pra "../admin/conexao.php", pasta
// que não existe — esse endpoint nunca funcionou.
require_once("../../conexao.php");
require_once("../../functions/functions_campanhas.php");

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['error' => 'ID inválido']);
    exit;
}

$id = intval($_GET['id']);

// Buscar diretamente o preço da campanha
$sql = "SELECT preco FROM campanhas WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$campanha = $result->fetch_assoc();

if (!$campanha) {
    echo json_encode(['error' => 'Campanha não encontrada']);
    exit;
}

echo json_encode([
    'preco' => $campanha['preco']
]);
?> 