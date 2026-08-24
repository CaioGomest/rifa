<?php
// Iniciar sessão se necessário
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Incluir apenas a conexão com o banco
require_once(__DIR__ . "/../conexao.php");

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

// Verificar se o pedido existe antes de tentar excluir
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

// Verificar se o pedido pode ser excluído (por exemplo, não pode excluir pedidos pagos)
if ($pedido['status'] == 1) {
    echo json_encode(['success' => false, 'message' => 'Não é possível excluir pedidos pagos']);
    exit;
}

try {
    // Iniciar transação
    $conn->begin_transaction();
    
    // Excluir pedido
    $sql = "DELETE FROM lista_pedidos WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            // Confirmar transação
            $conn->commit();
            
            echo json_encode(['success' => true, 'message' => 'Pedido excluído com sucesso']);
        } else {
            throw new Exception('Nenhum registro foi excluído');
        }
    } else {
        throw new Exception('Erro ao executar a exclusão: ' . $stmt->error);
    }
    
} catch (Exception $e) {
    // Reverter transação em caso de erro
    $conn->rollback();
    
    echo json_encode(['success' => false, 'message' => 'Erro ao excluir pedido: ' . $e->getMessage()]);
} 