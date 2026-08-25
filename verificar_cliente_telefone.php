<?php
require_once('conexao.php');
require_once('functions/functions_clientes.php');

header('Content-Type: application/json');

// Recebe o número de telefone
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

// Verifica se o cliente já existe
$sql = "SELECT
  usuario_id AS id,
  usuario_tipo AS tipo,
  usuario_nome COLLATE utf8mb4_general_ci AS nome
FROM usuarios
WHERE usuario_telefone IN (?, ?)

UNION

SELECT
  id,
  '' AS tipo,  -- já que clientes não tem tipo, passa string vazia para manter número de colunas
  nome COLLATE utf8mb4_general_ci AS nome
FROM clientes
WHERE telefone IN (?, ?)

LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ssss", $telefone, $telefone_com_ddi, $telefone, $telefone_com_ddi);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$cliente = mysqli_fetch_assoc($result);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

session_unset(); // limpa todas as variáveis da sessão
if ($cliente) {
    // CORRIGIDO (2026-08-24): antes, o ID era sempre gravado como cliente_id,
    // mesmo quando o telefone pertencia a um usuário do sistema (admin/afiliado),
    // misturando o espaço de IDs das tabelas usuarios/clientes. Ver achado em
    // documentacao/PLANO_REFATORACAO_V2.md.
    $isCliente = empty($cliente['tipo']); // se não tem tipo, é cliente

    if ($isCliente) {
        $_SESSION["usuario"]['cliente_id'] = $cliente['id'];
        $_SESSION["usuario"]['cliente_tipo'] = 0;
        $_SESSION["usuario"]['cliente_nome'] = $cliente['nome'];
    } else {
        $_SESSION["usuario"]['usuario_id'] = $cliente['id'];
        $_SESSION["usuario"]['usuario_tipo'] = $cliente['tipo'];
        $_SESSION["usuario"]['usuario_nome'] = $cliente['nome'];
    }

    echo json_encode([
        'success' => true,
        'message' => 'Cliente encontrado!',
        'cliente_id' => $cliente['id'],
        'isCliente' => $isCliente
    ]);
    exit;
}

echo json_encode([
    'success' => false,
    'message' => 'Cliente não encontrado. Por favor, cadastre-se.',
    'need_register' => true
]);

mysqli_close($conn);