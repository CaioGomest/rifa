<?php
require_once("../conexao.php");
require_once("../functions/functions_campanhas.php");
require_once("../functions/functions_pedidos.php");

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

// === Função para verificar cotas premiadas ===
function verificaSeTemCotaPremiada($conn, $campanha_id, $numeros_vendidos) {
    // Pega os dados da campanha
    $campanhas = listaCampanhas($conn, $campanha_id);

    // Se não houver campanhas ou cotas premiadas, retorna JSON vazio
    if (empty($campanhas[0]['premio_cotas_premiadas'])) {
        return json_encode([]);
    }

    // Decodifica o JSON das cotas premiadas
    $dados_cotas = json_decode($campanhas[0]['premio_cotas_premiadas'], true);
    if (!is_array($dados_cotas) || empty($dados_cotas)) {
        return json_encode([]);
    }
    
    // Extrai apenas as cotas disponíveis (não resgatadas)
    $cotas_premiadas_disponiveis = [];
    foreach ($dados_cotas as $item) {
        if (isset($item['cota']) && (!isset($item['status']) || $item['status'] !== 'resgatada')) {
            $cotas_premiadas_disponiveis[] = (string)$item['cota'];
        }
    }
    
    // Transforma números vendidos em array
    $vendidos_array = array_map('trim', explode(',', $numeros_vendidos));
    
    // Verifica quais números vendidos são premiados
    $cotas_encontradas = array_intersect($vendidos_array, $cotas_premiadas_disponiveis);
    
    // Retorna as cotas premiadas encontradas em formato JSON
    return json_encode(array_values($cotas_encontradas));
}

// === Função para marcar cotas premiadas como resgatadas ===
function marcarCotasPremiadasComoResgatadas($conn, $campanha_id, $cotas_premiadas_ganhas) {
    if (empty($cotas_premiadas_ganhas)) {
        return;
    }
    
    // Decodifica as cotas premiadas ganhas
    $cotas_ganhas = json_decode($cotas_premiadas_ganhas, true);
    if (!is_array($cotas_ganhas) || empty($cotas_ganhas)) {
        return;
    }
    
    // Busca os dados atuais da campanha
    $sql = "SELECT premio_cotas_premiadas FROM campanhas WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $campanha_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        return;
    }
    $campanha = $result->fetch_assoc();
    
    if (empty($campanha['premio_cotas_premiadas'])) {
        return;
    }
    
    $dados = json_decode($campanha['premio_cotas_premiadas'], true);
    if (!is_array($dados) || empty($dados)) {
        return;
    }
    // Atualiza o status das cotas premiadas ganhas para "resgatada"
    $alterou = false;
    foreach ($dados as &$item) {
        if (isset($item['cota']) && in_array($item['cota'], $cotas_ganhas)) {
            $item['status'] = 'resgatada';
            $alterou = true;
        }
    }
    unset($item);
    
    // Se houve alteração, salva no banco
    if ($alterou) {
        $json_atualizado = json_encode($dados, JSON_UNESCAPED_UNICODE);
        $sql_update = "UPDATE campanhas SET premio_cotas_premiadas = ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $json_atualizado, $campanha_id);
        $stmt_update->execute();
    }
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
    // Verifica e marca cotas premiadas como resgatadas
    $pedido_info = listaPedidos($conn, $id);
    if ($pedido_info && !empty($pedido_info[0])) {
        $campanha_id = $pedido_info[0]['campanha_id'];

        // var_dump($pedido_info[0]["numeros_pedido"])
        // 
        // ;
        
        $numeros_pedidos = $pedido_info[0]['numeros_pedido'];
        
        if ($campanha_id && $numeros_pedidos) {
            $tem_cota_premiada = verificaSeTemCotaPremiada($conn, $campanha_id, $numeros_pedidos);
            if (!empty($tem_cota_premiada)) {
                marcarCotasPremiadasComoResgatadas($conn, $campanha_id, $tem_cota_premiada);
            }
        }
    }
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao aprovar pedido']);
} 