<?php
require_once('conexao.php');
require_once('functions/functions_campanhas.php');

header('Content-Type: application/json');

$campanha_id = isset($_GET['campanha_id']) ? intval($_GET['campanha_id']) : 0;
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';

if (!$campanha_id || !in_array($tipo, ['roleta', 'raspadinha'])) {
    echo json_encode(['error' => 'Parâmetros inválidos']);
    exit;
}

try {
    $campanhas = listaCampanhas($conn, $campanha_id);
    
    if (empty($campanhas)) {
        echo json_encode(['error' => 'Campanha não encontrada']);
        exit;
    }
    
    $campanha = $campanhas[0];
    $itens = [];
    $temItensDisponiveis = false;
    
    if ($tipo === 'roleta' && $campanha['habilitar_roleta'] == '1') {
        $itens_json = $campanha['itens_roleta'];
        if ($itens_json) {
            $itens = json_decode($itens_json, true);
        }
    } elseif ($tipo === 'raspadinha' && $campanha['habilitar_raspadinha'] == '1') {
        $itens_json = $campanha['itens_raspadinha'];
        if ($itens_json) {
            $itens = json_decode($itens_json, true);
        }
    }
    
    // Verifica se há pelo menos um item disponível com quantidade > 0
    if (is_array($itens)) {
        foreach ($itens as $item) {
            if (isset($item['status']) && $item['status'] === 'disponivel' && 
                isset($item['quantidade']) && (int)$item['quantidade'] > 0) {
                $temItensDisponiveis = true;
                break;
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'tem_itens_disponiveis' => $temItensDisponiveis,
        'total_itens' => count($itens)
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>