<?php
/**
 * Endpoint de salvamento das novas telas de campanha (campanha_novo*.php).
 * Cria (sem id) ou edita (com id) uma campanha. Mapeamento de campos e ordem
 * de parâmetros seguem painel/ajax/editar_campanha.php (fonte da verdade),
 * com os campos novos (numero_sorteio, mostrar_cotas_premiadas, status_cotas_premiadas)
 * acrescentados.
 */
require_once __DIR__ . '/../../conexao.php';
require_once __DIR__ . '/../../functions/functions_campanhas.php';
require_once __DIR__ . '/../../functions/functions_uploads.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
    echo json_encode(['success' => false, 'message' => 'Token de segurança inválido, recarregue a página']);
    exit;
}

function campo($nome, $default = null) {
    return isset($_POST[$nome]) ? $_POST[$nome] : $default;
}

function campoJsonValido($nome) {
    $bruto = $_POST[$nome] ?? null;
    if ($bruto === null || $bruto === '') return null;
    json_decode($bruto);
    return json_last_error() === JSON_ERROR_NONE ? $bruto : null;
}

$id = campo('id');
$autor_id = $_SESSION['usuario']['usuario_id'];

$nome = campo('nome');
$subtitulo = campo('subtitulo');
$descricao = campo('descricao');
$status = campo('status', '0');
$data_sorteio = campo('data_sorteio');
$preco = campo('preco');
$quantidade_numeros = campo('quantidade_numeros');
$compra_minima = campo('compra_minima');
$compra_maxima = campo('compra_maxima');
$tipo_sorteio = campo('tipo_sorteio', '0');
$layout = campo('layout', '0');

if (empty($id)) {
    // ---- Criação ----
    if (empty($nome)) {
        echo json_encode(['success' => false, 'message' => 'Nome é obrigatório']);
        exit;
    }
    $novo_id = criaCampanha(
        $conn,
        $autor_id,
        $nome,
        $subtitulo ?? '',
        $descricao ?? '',
        '', // caminho_imagem — preenchido depois via edição
        '', // galeria_imagens
        $status,
        $data_sorteio ?: date('Y-m-d H:i:s'),
        $preco ?: 0,
        $quantidade_numeros ?: 100,
        $compra_minima ?: 1,
        $compra_maxima ?: 1000,
        $tipo_sorteio,
        $layout
    );
    if (!is_numeric($novo_id)) {
        echo json_encode(['success' => false, 'message' => is_string($novo_id) ? $novo_id : 'Erro ao criar campanha']);
        exit;
    }
    $id = $novo_id;
    // Modo "só criar rascunho" (chamada disparada ao digitar o nome) — não segue pro editaCampanha().
    if (campo('rascunho') === '1') {
        echo json_encode(['success' => true, 'id' => $id]);
        exit;
    }
}

// ---- Upload de imagens ----
$upload_dir = __DIR__ . '/../../uploads/campanhas/';
$caminho_imagem_atual = campo('caminho_imagem_atual');
$galeria_imagens_atual = isset($_POST['galeria_imagens_atual']) ? explode(',', $_POST['galeria_imagens_atual']) : null;

$caminho_imagem = editarImagemPrincipal('imagem_principal', $caminho_imagem_atual, $upload_dir);
$galeria_imagens = editarGaleriaImagens('galeria', $galeria_imagens_atual, $upload_dir);

$resultado = editaCampanha(
    $conn,
    $id,

    $nome,
    $subtitulo,
    $descricao,
    $caminho_imagem,
    $galeria_imagens,
    $status,

    $data_sorteio,

    $preco,

    $quantidade_numeros,
    $compra_minima,
    $compra_maxima,
    campo('numeros_pendentes'),
    campo('numeros_pagos'),

    campo('habilitar_pacote_padrao', '0'),
    campo('pacote_padrao'),

    campo('habilitar_adicao_rapida', '0'),
    campo('adicao_rapida'),

    campo('habilitar_pacote_promocional', '0'),
    campoJsonValido('pacote_promocional'),

    campo('habilitar_desconto_acumulativo', '0'),

    campo('habilita_pacote_promocional_exclusivo', '0'),
    campoJsonValido('pacotes_exclusivos'),

    campo('habilitar_ranking', '0'),
    campo('mensagem_ranking'),
    campo('exibir_ranking'),
    campo('quantidade_ranking'),

    campo('habilitar_barra_progresso', '0'),
    campo('ativar_progresso_manual', '0'),
    campo('porcentagem_barra_progresso'),

    campo('numero_sorteio'),
    $tipo_sorteio,
    campo('campanha_destaque', '0'),
    campo('campanha_privada', '0'),
    campo('vencedor_sorteio'),

    campo('habilitar_cotas_em_dobro', '0'),
    campo('cotas_premiadas'),
    campo('premio_cotas_premiadas'),
    campo('descricao_cotas_premiadas'),

    campo('selecionar_top_ganhadores', '0'),
    campo('filtro_periodo_top_ganhadores'),

    campo('mostrar_cotas_premiadas', '0'),
    campo('status_cotas_premiadas', '0'),

    campo('titulo_cotas_dobro'),
    campo('subtitulo_cotas_dobro'),

    campo('imagem_capa'),
    $layout,

    campo('habilitar_roleta', '0'),
    campo('titulo_roleta'),
    campo('descricao_roleta'),
    campoJsonValido('itens_roleta'),
    campo('habilitar_raspadinha', '0'),
    campo('titulo_raspadinha'),
    campo('descricao_raspadinha'),
    campoJsonValido('itens_raspadinha')
);

if ($resultado === true) {
    echo json_encode(['success' => true, 'id' => $id]);
} else {
    echo json_encode(['success' => false, 'message' => is_string($resultado) ? $resultado : 'Erro ao salvar campanha']);
}
