<?php
require_once('conexao.php');
require_once('functions/functions_clientes.php');
require_once('functions/functions_sistema.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Obter configurações do sistema
$config = listaInformacoes($conn);
$campos_obrigatorios = explode(',', $config['campos_obrigatorios']);

// Função para validar email
function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Função para validar telefone (Apenas números, 10 ou 11 dígitos para BR)
function validarTelefone($telefone) {
    return preg_match('/^\d{10,11}$/', $telefone);
}

// Função para validar CPF (Apenas números, 11 dígitos)
function validarCPF($cpf) {
    $cpf = preg_replace('/\D/', '', $cpf);
    return strlen($cpf) === 11;
}

// Função para verificar se campo já existe (busca exata)
function verificarCampoExistente($conn, $campo, $valor) {
    $sql = "SELECT id FROM clientes WHERE $campo = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $valor);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_num_rows($result) > 0;
}

// Busca cliente por telefone considerando tanto o formato sem DDI (dados antigos)
// quanto com DDI (dados novos), já que a base tem os dois formatos convivendo
function buscarClientePorTelefoneFlexivel($conn, $telefone_sem_ddi, $telefone_com_ddi) {
    $sql = "SELECT * FROM clientes WHERE telefone IN (?, ?) LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $telefone_sem_ddi, $telefone_com_ddi);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

// Recebe os dados do formulário
$nome = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$telefone = preg_replace('/\D/', '', trim($_POST['telefone'] ?? ''));
$cpf = preg_replace('/\D/', '', trim($_POST['cpf'] ?? ''));

// Validação do telefone (sempre obrigatório)
if(empty($telefone)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, preencha o telefone.']);
    exit;
}

if (!validarTelefone($telefone)) {
    echo json_encode(['success' => false, 'message' => 'Número de telefone inválido.']);
    exit;
}

// Validações dos campos obrigatórios conforme configuração
if (in_array('nome', $campos_obrigatorios) && empty($nome)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, preencha o nome.']);
    exit;
}

if (in_array('email', $campos_obrigatorios) && empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, preencha o email.']);
    exit;
}

if (in_array('email', $campos_obrigatorios) && !empty($email) && !validarEmail($email)) {
    echo json_encode(['success' => false, 'message' => 'Email inválido.']);
    exit;
}

if (!validarTelefone($telefone)) {
    echo json_encode(['success' => false, 'message' => 'Número de telefone inválido.']);
    exit;
}

// Validação do CPF se for obrigatório
if (in_array('cpf', $campos_obrigatorios)) {
    if (empty($cpf)) {
        echo json_encode(['success' => false, 'message' => 'Por favor, preencha o CPF.']);
        exit;
    }
    if (!validarCPF($cpf)) {
        echo json_encode(['success' => false, 'message' => 'CPF inválido.']);
        exit;
    }
}

// Telefone é sempre armazenado com DDI (55) para evitar cadastros duplicados
// quando o mesmo número é digitado com/sem o código do país em compras diferentes
$telefone_com_ddi = normalizarTelefoneComDDI($telefone);

// Verifica se o cliente já existe (tenta como o usuário digitou e, se não achar, com DDI)
$cliente = buscarClientePorTelefoneFlexivel($conn, $telefone, $telefone_com_ddi);

if (!empty($cliente)) {
    // Se o telefone já existe, verifica se o email é diferente
    if ($cliente['email'] !== $email) {
        echo json_encode(['success' => false, 'message' => 'Este telefone já está cadastrado com outro e-mail.']);
        exit;
    }
    
    // Se o email já existe, verifica se o telefone é diferente
    $filtros_email = ['email' => $email];
    $clientes_email = buscarClientes($conn, $filtros_email);
    
    if (!empty($clientes_email)) {
        $cliente_email = $clientes_email[0];
        if ($cliente_email['email'] === $email && !in_array($cliente_email['telefone'], [$telefone, $telefone_com_ddi], true)) {
            echo json_encode(['success' => false, 'message' => 'Este e-mail já está cadastrado com outro telefone.']);
            exit;
        }
    }
    
    // Se chegou aqui, é o mesmo cliente fazendo login
    $_SESSION['usuario']['cliente_id'] = $cliente['id'];
    $_SESSION['cliente_id'] = $cliente['id'];
    $_SESSION['cliente_nome'] = $cliente['nome'];
    $_SESSION['cliente_email'] = $cliente['email'];
    $_SESSION['cliente_telefone'] = $cliente['telefone'];

    echo json_encode(['success' => true, 'message' => 'Login realizado com sucesso!', 'cliente_id' => $cliente['id'], 'isCliente' => true]);
    exit;
}

// Verificações de duplicatas antes de cadastrar novo cliente

// Verificar se email já existe (se email for obrigatório ou fornecido)
if (!empty($email)) {
    if (verificarCampoExistente($conn, 'email', $email)) {
        echo json_encode(['success' => false, 'message' => 'Este e-mail já está cadastrado.']);
        exit;
    }
}

// Verificar se CPF já existe (se CPF for obrigatório ou fornecido)
if (!empty($cpf)) {
    if (verificarCampoExistente($conn, 'cpf', $cpf)) {
        echo json_encode(['success' => false, 'message' => 'Este CPF já está cadastrado.']);
        exit;
    }
}

// Se não encontrou cliente com esse telefone, pode cadastrar novo cliente
// As verificações de duplicatas serão feitas pela constraint única do banco de dados

// Se não encontrou, insere novo cliente
$dados = [
    'nome' => $nome,
    'email' => $email,
    'telefone' => $telefone_com_ddi,
    'cpf' => $cpf
];

if (cadastrarCliente($conn, $dados))
{
    $cliente = buscarClientes($conn, ['telefone' => $telefone_com_ddi]);
    
    if (!empty($cliente)) 
    {
        $cliente = $cliente[0];
        $_SESSION['usuario']['cliente_id'] = $cliente['id'];
        $_SESSION['cliente_id'] = $cliente['id'];
        $_SESSION['cliente_nome'] = $cliente['nome'];
        $_SESSION['cliente_email'] = $cliente['email'];
        $_SESSION['cliente_telefone'] = $cliente['telefone'];
        
        echo json_encode(['success' => true, 'message' => 'Cadastro realizado com sucesso!', 'cliente_id' => $cliente['id'], 'isCliente' => true]);
    }
    else
    {
        echo json_encode(['success' => false, 'message' => 'Erro ao cadastrar cliente.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao cadastrar cliente.']);
}

mysqli_close($conn);
