<?php
/**
 * Grava o estado atual (não salvo) do formulário de campanha na sessão, pra
 * campanha.php (público) renderizar em modo preview (?preview=1) sem tocar o banco.
 * Namespaced por usuário + id da campanha — dois admins editando não colidem.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

$usuario_tipo = isset($_SESSION['usuario']['usuario_tipo']) ? (int)$_SESSION['usuario']['usuario_tipo'] : 0;
if ($usuario_tipo !== 1) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

$token_esperado = $_SESSION['csrf_campanha'] ?? '';
$token_recebido = $_POST['csrf_token'] ?? '';
if ($token_esperado === '' || !hash_equals($token_esperado, $token_recebido)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token de segurança inválido']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID da campanha não informado']);
    exit;
}

// Campos que a página pública realmente usa para renderizar (evita gravar lixo na sessão)
$campos_visuais = [
    'nome', 'subtitulo', 'descricao', 'preco', 'status', 'layout',
    'quantidade_numeros', 'compra_minima', 'compra_maxima',
    'vencedor_sorteio', 'numero_sorteio',
    'habilitar_barra_progresso', 'ativar_progresso_manual', 'porcentagem_barra_progresso',
    'habilitar_cotas_em_dobro', 'titulo_cotas_dobro', 'subtitulo_cotas_dobro',
    'habilitar_pacote_promocional', 'pacote_promocional',
    'habilita_pacote_promocional_exclusivo', 'pacotes_exclusivos',
    'habilitar_raspadinha', 'titulo_raspadinha', 'descricao_raspadinha', 'itens_raspadinha',
    'habilitar_roleta', 'titulo_roleta', 'descricao_roleta', 'itens_roleta',
    'selecionar_top_ganhadores', 'quantidade_ranking', 'filtro_periodo_top_ganhadores',
    'mostrar_cotas_premiadas', 'status_cotas_premiadas', 'cotas_premiadas',
    'premio_cotas_premiadas', 'descricao_cotas_premiadas',
];

$rascunho = [];
foreach ($campos_visuais as $campo) {
    if (isset($_POST[$campo])) {
        $rascunho[$campo] = $_POST[$campo];
    }
}

$chave = 'preview_campanha_' . $_SESSION['usuario']['usuario_id'] . '_' . $id;
$_SESSION[$chave] = $rascunho;

echo json_encode(['success' => true]);
