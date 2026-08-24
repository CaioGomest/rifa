<?php
require_once('conexao.php');
require_once('functions/functions_clientes.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Função para validar email
function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Função para validar telefone
function validarTelefone($telefone) {
    return preg_match('/^\d{10,11}$/', $telefone);
}

// Função para validar CPF
function validarCPF($cpf) {
    // Remove caracteres não numéricos
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    
    // Verifica se tem 11 dígitos
    if (strlen($cpf) != 11) {
        return false;
    }
    
    // Verifica se todos os dígitos são iguais
    if (preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    
    // Calcula os dígitos verificadores
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    return true;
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

// Verifica telefone já cadastrado considerando tanto o formato sem DDI (dados antigos)
// quanto com DDI (dados novos), já que a base tem os dois formatos convivendo
function verificarTelefoneExistente($conn, $telefone_sem_ddi, $telefone_com_ddi) {
    $sql = "SELECT id FROM clientes WHERE telefone IN (?, ?) LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $telefone_sem_ddi, $telefone_com_ddi);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_num_rows($result) > 0;
}

// Recebe os dados do formulário
$nome = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$telefone = preg_replace('/\D/', '', trim($_POST['telefone'] ?? ''));
$cpf = preg_replace('/\D/', '', trim($_POST['cpf'] ?? ''));

// Busca configurações do sistema para campos obrigatórios
require_once('functions/functions_sistema.php');
$config = listaInformacoes($conn);
$campos_obrigatorios = explode(',', $config['campos_obrigatorios']);

// Validações - Telefone sempre obrigatório
if (empty($telefone)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, preencha o telefone.']);
    exit;
}

// Validações dinâmicas baseadas nos campos obrigatórios
if (in_array('nome', $campos_obrigatorios) && empty($nome)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, preencha o nome.']);
    exit;
}

if (in_array('email', $campos_obrigatorios) && empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, preencha o email.']);
    exit;
}

if (!empty($email) && !validarEmail($email)) {
    echo json_encode(['success' => false, 'message' => 'Email inválido.']);
    exit;
}

if (!validarTelefone($telefone)) {
    echo json_encode(['success' => false, 'message' => 'Número de telefone inválido.']);
    exit;
}

// Se CPF foi fornecido, validar
if (!empty($cpf) && !validarCPF($cpf)) {
    echo json_encode(['success' => false, 'message' => 'CPF inválido.']);
    exit;
}

// Se CPF é obrigatório mas não foi fornecido
if (in_array('cpf', $campos_obrigatorios) && empty($cpf)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, preencha o CPF.']);
    exit;
}

// Telefone é sempre armazenado com DDI (55) para evitar cadastros duplicados
// quando o mesmo número é digitado com/sem o código do país em compras diferentes
$telefone_com_ddi = normalizarTelefoneComDDI($telefone);

// Verificar se telefone já existe (considerando formato antigo sem DDI e novo com DDI)
if (verificarTelefoneExistente($conn, $telefone, $telefone_com_ddi)) {
    echo json_encode(['success' => false, 'message' => 'Este telefone já está cadastrado.']);
    exit;
}

// Verificar se email já existe (se fornecido)
if (!empty($email) && verificarCampoExistente($conn, 'email', $email)) {
    echo json_encode(['success' => false, 'message' => 'Este e-mail já está cadastrado.']);
    exit;
}

// Verificar se CPF já existe (se fornecido)
if (!empty($cpf) && verificarCampoExistente($conn, 'cpf', $cpf)) {
    echo json_encode(['success' => false, 'message' => 'Este CPF já está cadastrado.']);
    exit;
}

// Se não encontrou, insere novo cliente
$dados = [
    'telefone' => $telefone_com_ddi
];

// Adiciona campos dinamicamente baseado nos campos obrigatórios
if (!empty($nome)) {
    $dados['nome'] = $nome;
}

if (!empty($email)) {
    $dados['email'] = $email;
}

// Adiciona CPF se fornecido
if (!empty($cpf)) {
    $dados['cpf'] = $cpf;
}

if (cadastrarCliente($conn, $dados)) {
    $cliente = buscarClientes($conn, ['telefone' => $telefone_com_ddi]);
    
    if (!empty($cliente)) {
        $cliente = $cliente[0];
        
        // Inicia sessão
        session_unset();
        $_SESSION['usuario']['cliente_id'] = $cliente['id'];
        $_SESSION['usuario']['cliente_tipo'] = 0;
        $_SESSION['usuario']['cliente_nome'] = $cliente['nome'];
        
                       echo json_encode([
                   'success' => true, 
                   'message' => 'Cadastro realizado com sucesso!', 
                   'cliente_id' => $cliente['id'],
                   'isCliente' => true,
                   'isUsuarioSistema' => false
               ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao cadastrar cliente.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao cadastrar cliente.']);
}

mysqli_close($conn); 