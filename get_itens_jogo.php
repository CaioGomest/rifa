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
    
    if ($tipo === 'roleta' && $campanha['habilitar_roleta'] == '1') {
        $itens_json = $campanha['itens_roleta'];
        if ($itens_json) {
            $tmp = json_decode($itens_json, true);
            if (is_array($tmp)) {
                // Sempre retornar todos os itens configurados, mas sinalizar se são elegíveis (status disponivel e quantidade>0)
                $itens = array_map(function($item){
                    $nome = isset($item['nome']) ? (string)$item['nome'] : '';
                    $status = isset($item['status']) ? (string)$item['status'] : 'disponivel';
                    $quant = isset($item['quantidade']) ? (int)$item['quantidade'] : 0;
                    return [
                        'nome' => $nome,
                        'status' => $status,
                        'quantidade' => $quant
                    ];
                }, $tmp);
            }
        }
    } elseif ($tipo === 'raspadinha' && $campanha['habilitar_raspadinha'] == '1') {
        $itens_json = $campanha['itens_raspadinha'];
        if ($itens_json) {
            $tmp = json_decode($itens_json, true);
            if (is_array($tmp)) {
                $itens = array_map(function($item){
                    $nome = isset($item['nome']) ? (string)$item['nome'] : '';
                    $status = isset($item['status']) ? (string)$item['status'] : 'disponivel';
                    $quant = isset($item['quantidade']) ? (int)$item['quantidade'] : 0;
                    return [
                        'nome' => $nome,
                        'status' => $status,
                        'quantidade' => $quant
                    ];
                }, $tmp);
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'itens' => $itens ?: []
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
