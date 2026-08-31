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
require_once("../../functions/functions_campanhas.php");

header('Content-Type: application/json');

if (!isset($_POST['campanha_id']) || !isset($_POST['quantidade']) || !isset($_POST['premio'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Parâmetros inválidos'
    ]);
    exit;
}

$campanha_id = intval($_POST['campanha_id']);
$quantidade = intval($_POST['quantidade']);
$premio = trim($_POST['premio']);
$status_req = isset($_POST['status']) ? strtolower(trim($_POST['status'])) : '';

// Validar quantidade (limite máximo de 20 por solicitação)
if ($quantidade < 1 || $quantidade > 20) {
    echo json_encode([
        'success' => false,
        'message' => 'Quantidade deve ser entre 1 e 20'
    ]);
    exit;
}

// Validar prêmio
if (empty($premio)) {
    echo json_encode([
        'success' => false,
        'message' => 'Prêmio é obrigatório'
    ]);
    exit;
}

try {
    // Obter números disponíveis usando a função otimizada (limitada)
    $numeros_disponiveis = obterNumerosDisponiveis($conn, $campanha_id, $quantidade * 2);
    
    if (empty($numeros_disponiveis)) {
        echo json_encode([
            'success' => false,
            'message' => 'Não há números disponíveis para esta campanha'
        ]);
        exit;
    }
    
    // Verificar se há números suficientes
    if (count($numeros_disponiveis) < $quantidade) {
        echo json_encode([
            'success' => false,
            'message' => 'Não há números suficientes disponíveis. Disponível: ' . count($numeros_disponiveis) . ', Solicitado: ' . $quantidade
        ]);
        exit;
    }
    
    // Obter cotas premiadas existentes
    $sql_campanha = "SELECT cotas_premiadas, premio_cotas_premiadas, status_cotas_premiadas FROM campanhas WHERE id = ?";
    $stmt_campanha = $conn->prepare($sql_campanha);
    $stmt_campanha->bind_param("i", $campanha_id);
    $stmt_campanha->execute();
    $result_campanha = $stmt_campanha->get_result();
    $campanha = $result_campanha->fetch_assoc();
    
    // Constrói lista de itens existentes a partir do JSON atual (compatível com grupos e itens)
    $itens_existentes = [];
    $cotas_existentes = [];
    if (!empty($campanha['premio_cotas_premiadas'])) {
        $dados = json_decode($campanha['premio_cotas_premiadas'], true);
        if (is_array($dados)) {
            if (!empty($dados) && isset($dados[0]) && is_array($dados[0]) && array_key_exists('cotas', $dados[0])) {
                // formato antigo: grupos
                foreach ($dados as $grupo) {
                    if (!isset($grupo['premio']) || !isset($grupo['cotas']) || !is_array($grupo['cotas'])) continue;
                    foreach ($grupo['cotas'] as $cota) { $itens_existentes[] = ['cota' => (int)$cota, 'premio' => (string)$grupo['premio'], 'status' => 'disponivel']; }
                }
            } else {
                // formato novo: itens
                foreach ($dados as $item) {
                    if (isset($item['cota']) && isset($item['premio'])) $itens_existentes[] = [
                        'cota' => (int)$item['cota'],
                        'premio' => (string)$item['premio'],
                        'status' => isset($item['status']) ? strtolower((string)$item['status']) : 'disponivel'
                    ];
                }
            }
        }
    }
    if (!empty($campanha['cotas_premiadas'])) {
        $cotas_existentes = array_map('intval', array_filter(array_map('trim', explode(',', $campanha['cotas_premiadas']))));
    }
    // remove cotas existentes dos números disponíveis
    if (!empty($cotas_existentes)) $numeros_disponiveis = array_diff($numeros_disponiveis, $cotas_existentes);

    // Selecionar números aleatoriamente
    $cotas_selecionadas = [];
    $numeros_temp = array_values($numeros_disponiveis);
    
    for ($i = 0; $i < $quantidade; $i++) {
        if (empty($numeros_temp)) break;
        
        // Obter quantidade total de números da campanha para calcular limite de dígitos
        $sql_total = "SELECT quantidade_numeros FROM campanhas WHERE id = ?";
        $stmt_total = $conn->prepare($sql_total);
        $stmt_total->bind_param("i", $campanha_id);
        $stmt_total->execute();
        $result_total = $stmt_total->get_result();
        $campanha_info = $result_total->fetch_assoc();
        
        // Calcular número máximo permitido (um dígito a menos que o total)
        $quantidade_total = $campanha_info['quantidade_numeros'];
        $digitos_total = strlen((string)$quantidade_total);
        $max_numero_sorteio = pow(10, $digitos_total - 1) - 1; // Ex: 10.000.000 -> 9.999.999
        
        // Filtrar números que excedem o limite de dígitos para sorteio
        $numeros_temp_filtrados = array_filter($numeros_temp, function($numero) use ($max_numero_sorteio) {
            return $numero <= $max_numero_sorteio;
        });
        
        // Se não há números válidos no range permitido, usar o range original como fallback
        if (empty($numeros_temp_filtrados)) {
            $numeros_temp_filtrados = $numeros_temp;
        }
        
        $indice = array_rand($numeros_temp_filtrados);
        $cotas_selecionadas[] = $numeros_temp_filtrados[$indice];
        
        // Remove o número selecionado de ambos os arrays
        unset($numeros_temp[$indice]);
        $key_in_filtered = array_search($numeros_temp_filtrados[$indice], $numeros_temp_filtrados);
        if ($key_in_filtered !== false) {
            unset($numeros_temp_filtrados[$key_in_filtered]);
        }
        
        // Reindexar o array principal
        $numeros_temp = array_values($numeros_temp);
    }
    
    // Status dos novos itens: o informado (se válido) ou o global da campanha
    $status_global = isset($campanha['status_cotas_premiadas']) ? strtolower(trim($campanha['status_cotas_premiadas'])) : 'disponivel';
    $status_def = in_array($status_req, ['bloqueado','disponivel','imediato'], true) ? $status_req : (in_array($status_global, ['bloqueado','disponivel','imediato'], true) ? $status_global : 'disponivel');

    // Converte a seleção atual em itens
    $novos_itens = array_map(function($c) use ($premio, $status_def) {
        return ['cota' => (int)$c, 'premio' => (string)$premio, 'status' => $status_def];
    }, $cotas_selecionadas);
    // Mescla com existentes
    $todos_itens = array_merge($itens_existentes, $novos_itens);

    // Validar se temos dados válidos
    if (empty($todos_itens)) {
        echo json_encode([
            'success' => false,
            'message' => 'Erro: Nenhum item válido encontrado'
        ]);
        exit;
    }
    
    // Atualizar a campanha com todas as cotas premiadas e prêmios no novo formato por item
    usort($todos_itens, function($a,$b){ return $a['cota'] <=> $b['cota']; });
    $todas_cotas = array_map(function($i){ return (int)$i['cota']; }, $todos_itens);
    $cotas_string = implode(',', $todas_cotas);
    $premios_string = json_encode($todos_itens, JSON_UNESCAPED_UNICODE);

    $sql = "UPDATE campanhas SET cotas_premiadas = ?, premio_cotas_premiadas = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $cotas_string, $premios_string, $campanha_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Cotas premiadas geradas com sucesso'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao salvar cotas premiadas: ' . $stmt->error
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao gerar cotas premiadas: ' . $e->getMessage()
    ]);
}
?>
