<?php
// Iniciar sessão se necessário
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Incluir conexão e funções
require_once(__DIR__ . "/../conexao.php");
require_once(__DIR__ . "/../functions/functions_pedidos.php");

// Definir header JSON
header('Content-Type: application/json');

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado']);
    exit;
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID do pedido não informado']);
    exit;
}

$id = intval($_GET['id']);

// Verificar se o pedido existe antes de tentar cancelar
$sql_check = "SELECT id, status FROM lista_pedidos WHERE id = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("i", $id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Pedido não encontrado']);
    exit;
}

$pedido = $result_check->fetch_assoc();

// Verificar se o pedido pode ser cancelado (não pode cancelar pedidos já pagos)
if ($pedido['status'] == 1) {
    echo json_encode(['success' => false, 'message' => 'Não é possível cancelar pedidos já pagos']);
    exit;
}

// Verificar se o pedido já está cancelado
if ($pedido['status'] == 2) {
    echo json_encode(['success' => false, 'message' => 'Este pedido já está cancelado']);
    exit;
}

try {
    // Cancelar pedido usando a função existente
    if (cancelarPedido($conn, $id)) {
        echo json_encode(['success' => true, 'message' => 'Pedido cancelado com sucesso']);
    } else {
        throw new Exception('Erro ao cancelar pedido');
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro ao cancelar pedido: ' . $e->getMessage()]);
}
?>