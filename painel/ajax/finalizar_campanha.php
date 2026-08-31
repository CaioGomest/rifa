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

require '../../functions/functions_campanhas.php';
require '../../conexao.php';

$id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : null;
if ($id)
{
    if ($id !== null) {
        $resultado = finalizarCampanha($conn, $id);
        if ($resultado === true) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $resultado]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'ID inválido.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método não suportado.']);
}
?>