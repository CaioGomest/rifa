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

require_once("../../conexao.php");
require_once("../../functions/functions_pedidos.php");

header('Content-Type: application/json');

// Verificar se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método inválido']);
    exit;
}

// Receber dados JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['premio_id']) || !isset($input['pedido_id']) || !isset($input['tipo']) || !isset($input['premio_index'])) {
    echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
    exit;
}

$premio_id = $input['premio_id'];
$pedido_id = intval($input['pedido_id']);
$tipo = $input['tipo'];
$premio_index = intval($input['premio_index']);
$novo_status = isset($input['novo_status']) ? $input['novo_status'] : null;

try {
    // Buscar o pedido
    $sql = "SELECT jogos FROM lista_pedidos WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $pedido_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $pedido = $result->fetch_assoc();

    if (!$pedido) {
        echo json_encode(['success' => false, 'message' => 'Pedido não encontrado']);
        exit;
    }

    // Apenas prêmios de roleta e raspadinha podem ter status alterado
    if (!in_array($tipo, ['roleta', 'raspadinha'])) {
        echo json_encode(['success' => false, 'message' => 'Tipo de prêmio não suportado']);
        exit;
    }

    // Decodificar os dados do jogo
    $dadosJogos = json_decode($pedido['jogos'], true);
    if (!is_array($dadosJogos) || !isset($dadosJogos['jogos'][$tipo]['premios'])) {
        echo json_encode(['success' => false, 'message' => 'Dados de jogos inválidos']);
        exit;
    }

    // Verificar se o índice do prêmio existe
    if (!isset($dadosJogos['jogos'][$tipo]['premios'][$premio_index])) {
        echo json_encode(['success' => false, 'message' => 'Prêmio não encontrado']);
        exit;
    }

    // Atualizar o status do prêmio
    $premio = &$dadosJogos['jogos'][$tipo]['premios'][$premio_index];
    
    // Se o prêmio é apenas uma string, converter para array
    if (is_string($premio)) {
        $premio = [
            'nome' => $premio,
            'data' => date('Y-m-d H:i:s'),
            'resgatado' => false
        ];
    }

    // Toggle do status
    if ($novo_status !== null) {
        $premio['resgatado'] = $novo_status;
    } else {
        $premio['resgatado'] = !isset($premio['resgatado']) || !$premio['resgatado'];
    }
    
    // Atualizar a data de resgate
    if ($premio['resgatado']) {
        $premio['data_resgate'] = date('Y-m-d H:i:s');
    } else {
        unset($premio['data_resgate']);
    }

    // Salvar no banco
    $jogos_json = json_encode($dadosJogos);
    $sql = "UPDATE lista_pedidos SET jogos = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $jogos_json, $pedido_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'Status atualizado com sucesso',
            'novo_status' => $premio['resgatado'],
            'status_texto' => $premio['resgatado'] ? 'Resgatado' : 'Pendente'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar no banco de dados']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $e->getMessage()]);
}
?>