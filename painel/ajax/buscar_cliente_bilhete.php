<?php
header('Content-Type: application/json; charset=utf-8');
require_once('../../conexao.php');
require_once('../../functions/functions_sistema.php');
require_once('../../functions/functions_clientes.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero_bilhete = $_POST['numero_bilhete'] ?? '';
    $campanha_id = $_POST['campanha_id'] ?? '';
    
    if (empty($numero_bilhete) || empty($campanha_id)) {
        echo json_encode(['success' => false, 'message' => 'Dados obrigatórios não fornecidos']);
        exit;
    }
    
    // Buscar cliente por bilhete
    $cliente = buscarClientePorBilhete($conn, $numero_bilhete, $campanha_id);
    
    if ($cliente) {
        echo json_encode([
            'success' => true,
            'cliente' => $cliente
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Nenhum cliente encontrado para este bilhete'
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
}
?>
