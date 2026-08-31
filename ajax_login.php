<?php
require_once('conexao.php');
require_once('functions/functions_clientes.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Recebe apenas o telefone
$telefone = preg_replace('/\D/', '', trim($_POST['telefone'] ?? ''));

// Validação do telefone
if (empty($telefone)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, informe o número de telefone.']);
    exit;
}

if (!validarTelefone($telefone)) {
    echo json_encode(['success' => false, 'message' => 'Número de telefone inválido.']);
    exit;
}

// Tenta primeiro como o usuário digitou e também com o DDI (55) adicionado,
// já que a base tem clientes cadastrados nos dois formatos
$telefone_com_ddi = normalizarTelefoneComDDI($telefone);

// CORRIGIDO (2026-08-25): a query fazia UNION com a tabela `usuarios`, então um
// telefone cadastrado como admin/afiliado logava como admin/afiliado por aqui —
// sem senha nenhuma, só telefone. Login por telefone sem senha só faz sentido
// pra cliente (que nunca teve senha nesse fluxo); admin/afiliado sempre precisa
// da tela de senha de verdade (painel/login.php, que usa password_verify). Ver
// achado em documentacao/PLANO_REFATORACAO_V2.md.
$sql = "SELECT id, nome COLLATE utf8mb4_general_ci AS nome
        FROM clientes
        WHERE telefone IN (?, ?)
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ss", $telefone, $telefone_com_ddi);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$cliente = mysqli_fetch_assoc($result);

session_unset(); // limpa todas as variáveis da sessão

if ($cliente) {
    $_SESSION["usuario"]['cliente_id'] = $cliente['id'];
    $_SESSION["usuario"]['cliente_tipo'] = 0;
    $_SESSION["usuario"]['cliente_nome'] = $cliente['nome'];

    echo json_encode([
        'success' => true,
        'message' => 'Login realizado com sucesso!',
        'cliente_id' => $cliente['id'],
        'isCliente' => true,
        'isUsuarioSistema' => false
    ]);
    exit;
}

// Se não encontrou o usuário, retorna mensagem padrão para cadastro
echo json_encode([
    'success' => false,
    'message' => 'Número não cadastrado. Por favor, faça seu cadastro primeiro.',
    'need_register' => true
]);

mysqli_close($conn); 