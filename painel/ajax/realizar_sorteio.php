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

// Inicia buffer de saída para capturar qualquer output indesejado
ob_start();

// Configuração de erros - apenas log, sem exibição
error_reporting(E_ALL);
ini_set('display_errors', 0); // Desabilita exibição para evitar output antes do JSON
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../temp/error_sorteio.log');

// Limpa qualquer output anterior
if (ob_get_length()) ob_clean();

// Headers CORS
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Resposta imediata para teste
if (isset($_POST['teste']) && $_POST['teste'] == 'conexao') {
    ob_clean(); // Limpa qualquer output
    echo json_encode(['success' => true, 'message' => 'Conexão funcionando!']);
    ob_end_flush();
    exit;
}

// Tenta incluir os arquivos necessários
try {
    if (!file_exists('../../conexao.php')) {
        throw new Exception('Arquivo conexao.php não encontrado');
    }
    require_once '../../conexao.php';
    
    if (!file_exists('../../functions/functions_pedidos.php')) {
        throw new Exception('Arquivo functions_pedidos.php não encontrado');
    }
    require_once '../../functions/functions_pedidos.php';
    
    if (!file_exists('../../functions/functions_clientes.php')) {
        throw new Exception('Arquivo functions_clientes.php não encontrado');
    }
    require_once '../../functions/functions_clientes.php';
    
    if (!file_exists('../../functions/functions_sistema.php')) {
        throw new Exception('Arquivo functions_sistema.php não encontrado');
    }
    require_once '../../functions/functions_sistema.php';
    
} catch (Exception $e) {
    error_log("Erro ao incluir arquivos: " . $e->getMessage());
    ob_clean(); // Limpa qualquer output
    echo json_encode(['success' => false, 'message' => 'Erro ao carregar dependências: ' . $e->getMessage()]);
    ob_end_flush();
    exit;
}

// Garante que erros não sejam exibidos (sobrescreve config do conexao.php)
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

// Verifica se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean(); // Limpa qualquer output
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    ob_end_flush();
    exit;
}

// Recebe os parâmetros
$data_inicio = isset($_POST['data_inicio']) ? $_POST['data_inicio'] : null;
$data_final = isset($_POST['data_final']) ? $_POST['data_final'] : null;
$qtd_sortear = isset($_POST['qtd_sortear']) ? intval($_POST['qtd_sortear']) : 0;
$tipo = isset($_POST['tipo']) ? $_POST['tipo'] : '';
$qtd_cotas = isset($_POST['qtd_cotas']) ? intval($_POST['qtd_cotas']) : 0;
$campanha_id = isset($_POST['campanha_id']) ? intval($_POST['campanha_id']) : 0;

// Debug removido para produção

// Validações
if (!$data_final || !$data_inicio || !$qtd_sortear || !$tipo || !$campanha_id) {
    $erro = "Parâmetros inválidos: ";
    if (!$data_inicio) $erro .= "data_inicio vazio, ";
    if (!$data_final) $erro .= "data_final vazio, ";
    if (!$qtd_sortear) $erro .= "qtd_sortear vazio, ";
    if (!$tipo) $erro .= "tipo vazio, ";
    if (!$campanha_id) $erro .= "campanha_id vazio, ";
    
    error_log("Erro de validação: " . $erro);
    ob_clean(); // Limpa qualquer output
    echo json_encode(['success' => false, 'message' => $erro]);
    ob_end_flush();
    exit;
}

try {
    global $conn;
    
    // Verifica se a conexão foi estabelecida
    if (!isset($conn) || !$conn) {
        throw new Exception('Conexão com o banco de dados não estabelecida');
    }
    
    if (mysqli_connect_errno()) {
        throw new Exception('Erro de conexão: ' . mysqli_connect_error());
    }
    
    // Usa a função existente para listar pedidos
    $pedidos = listaPedidos(
        $conn,         // conexão
        null,          // pedido_id
        null,          // cliente_id
        $campanha_id,  // campanha_id
        $data_inicio,  // data_inicio
        $data_final,          // data_fim
        1,            // status (1 = pago)
        null,          // metodo
        null           // numero_cota

    );

    // Filtra por quantidade mínima de cotas se especificado
    if ($qtd_cotas > 0) {
        $pedidos = array_filter($pedidos, function($pedido) use ($qtd_cotas) {
            return $pedido['quantidade'] >= $qtd_cotas;
        });
    }

    // Aplica a lógica de sorteio baseada no tipo
    switch ($tipo) {
        case 'soma_pedidos':
            // Agrupa por cliente e soma as quantidades
            $soma_por_cliente = [];
            foreach ($pedidos as $pedido) {
                $cliente_id = $pedido['cliente_id'];
                if (!isset($soma_por_cliente[$cliente_id])) {
                    $soma_por_cliente[$cliente_id] = $pedido;
                    $soma_por_cliente[$cliente_id]['quantidade_total'] = 0;
                }
                $soma_por_cliente[$cliente_id]['quantidade_total'] += $pedido['quantidade'];
            }
            // Ordena por quantidade total
            usort($soma_por_cliente, function($a, $b) {
                return $b['quantidade_total'] - $a['quantidade_total'];
            });
            $pedidos = array_slice($soma_por_cliente, 0, $qtd_sortear);
            break;

        case 'maior_cota':
            // Ordena os pedidos pela maior cota (número) dentro de cada pedido
            usort($pedidos, function($a, $b) {
                $numsA = array_map('intval', array_filter(explode(',', $a['numeros_pedido'])));
                $numsB = array_map('intval', array_filter(explode(',', $b['numeros_pedido'])));
                $maxA = !empty($numsA) ? max($numsA) : 0;
                $maxB = !empty($numsB) ? max($numsB) : 0;
                return $maxB - $maxA;
            });
            $pedidos = array_slice($pedidos, 0, $qtd_sortear);
            break;

        case 'menor_cota':
            // Ordena os pedidos pela menor cota (número) dentro de cada pedido
            usort($pedidos, function($a, $b) {
                $numsA = array_map('intval', array_filter(explode(',', $a['numeros_pedido'])));
                $numsB = array_map('intval', array_filter(explode(',', $b['numeros_pedido'])));
                $minA = !empty($numsA) ? min($numsA) : PHP_INT_MAX;
                $minB = !empty($numsB) ? min($numsB) : PHP_INT_MAX;
                return $minA - $minB;
            });
            $pedidos = array_slice($pedidos, 0, $qtd_sortear);
            break;

        case 'qtd_pedidos':
            // Conta quantidade de pedidos por cliente
            $pedidos_por_cliente = [];
            foreach ($pedidos as $pedido) {
                $cliente_id = $pedido['cliente_id'];
                if (!isset($pedidos_por_cliente[$cliente_id])) {
                    $pedidos_por_cliente[$cliente_id] = $pedido;
                    $pedidos_por_cliente[$cliente_id]['total_pedidos'] = 0;
                }
                $pedidos_por_cliente[$cliente_id]['total_pedidos']++;
            }
            // Ordena por quantidade de pedidos
            usort($pedidos_por_cliente, function($a, $b) {
                return $b['total_pedidos'] - $a['total_pedidos'];
            });
            $pedidos = array_slice($pedidos_por_cliente, 0, $qtd_sortear);
            break;

        default: // por_pedido
            shuffle($pedidos);
            $pedidos = array_slice($pedidos, 0, $qtd_sortear);
    }

    if (empty($pedidos)) {
        ob_clean(); // Limpa qualquer output
        echo json_encode(['success' => false, 'message' => 'Nenhum resultado encontrado com os filtros selecionados']);
        ob_end_flush();
        exit;
    }

    // Formata o resultado
    $ganhadores = [];
    foreach ($pedidos as $pedido) {
        $cota_premiada = null;
        if ($tipo === 'maior_cota') {
            $nums = array_map('intval', array_filter(explode(',', $pedido['numeros_pedido'])));
            $cota_premiada = !empty($nums) ? max($nums) : null;
        } elseif ($tipo === 'menor_cota') {
            $nums = array_map('intval', array_filter(explode(',', $pedido['numeros_pedido'])));
            $cota_premiada = !empty($nums) ? min($nums) : null;
        }
        $largura = obterLarguraCotaPorCampanha($conn, $campanha_id);
        $ganhadores[] = [
            'nome' => $pedido['cliente_nome'],
            'telefone' => $pedido['cliente_telefone'],
            'cotas' => $pedido['quantidade'],
           'cota_premiada' => $cota_premiada !== null ? formatarCotaComLargura($cota_premiada, $largura) : '',
            'data_compra' => date('d/m/Y', strtotime($pedido['data_criacao']))
        ];
    }

    // Registra o sorteio no histórico
    $dados_historico = [
        'data_sorteio' => date('Y-m-d H:i:s'),
        'tipo_sorteio' => $tipo,
        'qtd_sorteada' => $qtd_sortear,
        'filtro_data' => $data_inicio,
        'filtro_cotas' => $qtd_cotas,
        'campanha_id' => $campanha_id
    ];
    inserirHistoricoSorteio($conn, $dados_historico);

    // Verifica se houve erro no MySQL
    if (mysqli_error($conn)) {
        throw new Exception('Erro MySQL: ' . mysqli_error($conn));
    }

    ob_clean(); // Limpa qualquer output antes de enviar o JSON
    echo json_encode(['success' => true, 'ganhadores' => $ganhadores]);
    ob_end_flush();

} catch (Exception $e) {
    error_log("Erro no sorteio: " . $e->getMessage());
    ob_clean(); // Limpa qualquer output
    echo json_encode(['success' => false, 'message' => 'Erro ao realizar o sorteio: ' . $e->getMessage()]);
    ob_end_flush();
    exit;
}
 