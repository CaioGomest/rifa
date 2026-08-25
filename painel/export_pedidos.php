<?php
// Iniciar sessão antes de qualquer output
session_start();

// Verificar se o usuário tem permissão
if (!isset($_SESSION['usuario']['usuario_id'])) {
    http_response_code(403);
    exit('Acesso negado');
}

require_once("../conexao.php");
require_once("../functions/functions_pedidos.php");
require_once("../functions/functions_campanhas.php");
require_once("../functions/functions_usuarios.php");

// Capturar parâmetros de filtro
$pedido_id = isset($_GET['pedido_id']) ? $_GET['pedido_id'] : null;
$nome_cliente = isset($_GET['nome_cliente']) ? $_GET['nome_cliente'] : null;
$campanha_id = isset($_GET['campanha']) ? $_GET['campanha'] : null;
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : null;
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : null;
$status = isset($_GET['status']) ? $_GET['status'] : null;
$metodo = isset($_GET['metodo']) ? $_GET['metodo'] : null;
$numero_cota = isset($_GET['numero_cota']) ? $_GET['numero_cota'] : null;

// Obter todos os pedidos PAGOS com base nos filtros (sem limite de paginação)
// Forçar status = 1 (pagos) para exportação
$pedidos = listaPedidos($conn, $pedido_id, null, $campanha_id, $data_inicio, $data_fim, 1, $metodo, $numero_cota, null, null, $nome_cliente);

// Nome do arquivo - mudando para CSV
$nome_arquivo = 'pedidos_' . date('Y-m-d_H-i-s') . '.csv';

// Headers para download de arquivo CSV que pode ser aberto pelo Excel
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nome_arquivo . '"');
header('Cache-Control: max-age=0');

// Limpar qualquer output buffer para evitar linhas em branco
if (ob_get_level()) {
    ob_end_clean();
}

// Adicionar BOM para UTF-8 (para acentos funcionarem no Excel)
echo "\xEF\xBB\xBF";

// Função para escapar campos CSV
function escapaCsv($field) {
    // Converter para string e remover quebras de linha
    $field = str_replace(["\r\n", "\r", "\n"], ' ', (string)$field);
    // Se contém vírgula, ponto e vírgula ou aspas, colocar entre aspas
    if (strpos($field, ',') !== false || strpos($field, ';') !== false || strpos($field, '"') !== false) {
        $field = '"' . str_replace('"', '""', $field) . '"';
    }
    return $field;
}

// Cabeçalho do CSV
$header = [
    'ID Pedido',
    'Data Criação',
    'Campanha',
    'Cliente',
    'Telefone',
    'Quantidade',
    'Números',
    'Valor Total',
    'Afiliado',
    'Status'
];

echo implode(',', array_map('escapaCsv', $header)) . "\n";

// Dados dos pedidos
if ($pedidos) {
    foreach ($pedidos as $pedido) {
        // Obter nome do afiliado se existir
        $usuario_nome = '-';
        if ($pedido['afiliado_id'] != NULL) {
            $usuario = listaUsuarios($conn, $pedido['afiliado_id']);
            if (isset($usuario[0]['usuario_nome'])) {
                $usuario_nome = $usuario[0]['usuario_nome'];
            }
        }

        // Status do pedido
        $status_texto = '';
        switch ($pedido['status']) {
            case 0:
                $status_texto = 'Pendente';
                break;
            case 1:
                $status_texto = 'Pago';
                break;
            case 2:
                $status_texto = 'Cancelado';
                break;
            default:
                $status_texto = 'Indefinido';
        }

        // Preparar linha de dados
        $row = [
            $pedido['id'],
            date('d/m/Y H:i', strtotime($pedido['data_criacao'])),
            $pedido['campanha_nome'],
            $pedido['cliente_nome'] ?: $pedido['cliente_id'],
            $pedido['cliente_telefone'] ?: '',
            $pedido['quantidade'],
            $pedido['numeros_pedido'],
            'R$ ' . number_format($pedido['valor_total'], 2, ',', '.'),
            $usuario_nome,
            $status_texto
        ];

        echo implode(',', array_map('escapaCsv', $row)) . "\n";
    }
} else {
    // Se não há pedidos pagos, criar linha informando
    $row = ['Nenhum pedido pago encontrado', '', '', '', '', '', '', '', '', ''];
    echo implode(',', array_map('escapaCsv', $row)) . "\n";
}

exit();
?>