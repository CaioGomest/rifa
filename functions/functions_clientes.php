<?php

// Adiciona o DDI (55) a um telefone brasileiro que não o tenha.
// Números já com DDI (12 ou 13 dígitos começando com 55) são mantidos como estão.
function normalizarTelefoneComDDI($telefone)
{
    $telefone = preg_replace('/\D/', '', (string) $telefone);

    if (strlen($telefone) >= 12 && substr($telefone, 0, 2) === '55') {
        return $telefone;
    }

    if (strlen($telefone) === 10 || strlen($telefone) === 11) {
        return '55' . $telefone;
    }

    return $telefone;
}

// Valida telefone brasileiro (apenas números, 10 ou 11 dígitos).
if (!function_exists('validarTelefone')) {
    function validarTelefone($telefone) {
        return preg_match('/^\d{10,11}$/', $telefone);
    }
}

// Valida formato de e-mail.
if (!function_exists('validarEmail')) {
    function validarEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}

// Verifica se já existe um cliente com o valor exato informado num campo (email, cpf, etc.).
if (!function_exists('verificarCampoExistente')) {
    function verificarCampoExistente($conn, $campo, $valor) {
        $sql = "SELECT id FROM clientes WHERE $campo = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $valor);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        return mysqli_num_rows($result) > 0;
    }
}

// Valida CPF de verdade (11 dígitos, rejeita sequências repetidas, confere os
// 2 dígitos verificadores) — antes só existia em ajax_cadastro.php; verificar_cliente.php
// só checava o comprimento (aceitava "00000000000") e verificar_cliente_telefone.php
// nem validava. Consolidado aqui pra os 3 usarem a mesma regra.
if (!function_exists('validarCPF')) {
    function validarCPF($cpf) {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);

        if (strlen($cpf) != 11) {
            return false;
        }

        if (preg_match('/(\d)\1{10}/', $cpf)) {
            return false;
        }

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
}

function listaClientes($conn, $id = null, $nome = null, $email = null, $telefone = null, $cpf = null, $data_inicio = null, $data_fim = null, $order_by = null, $limite = null, $pular = null)
{
    // Início da query
    $query = "SELECT * FROM clientes WHERE 1=1";

    // Filtros aplicados
    if ($id !== null) {
        $query .= " AND id = " . mysqli_real_escape_string($conn, $id);
    }
    if ($nome !== null) {
        $query .= " AND nome LIKE '%" . mysqli_real_escape_string($conn, $nome) . "%'";
    }
    if ($email !== null) {
        $query .= " AND email LIKE '%" . mysqli_real_escape_string($conn, $email) . "%'";
    }
    if ($telefone !== null) {
        $query .= " AND telefone LIKE '%" . mysqli_real_escape_string($conn, $telefone) . "%'";
    }
    if ($cpf !== null) {
        $query .= " AND cpf LIKE '%" . mysqli_real_escape_string($conn, $cpf) . "%'";
    }
    if ($data_inicio !== null) {
        $query .= " AND data_criacao >= '" . mysqli_real_escape_string($conn, $data_inicio) . "'";
    }
    if ($data_fim !== null) {
        $query .= " AND data_criacao <= '" . mysqli_real_escape_string($conn, $data_fim) . "'";
    }

    // Ordenação
    if ($order_by !== null) {
        $query .= " ORDER BY " . mysqli_real_escape_string($conn, $order_by);
    } else {
        $query .= " ORDER BY data_criacao DESC";
    }

    // Limitação
    if ($limite !== null && $pular !== null ) {
        $query .= " LIMIT " . intval($limite) . " OFFSET " . intval($pular);
    }
    
    // Executa a query
    $result = mysqli_query($conn, $query);

    // Verifica o resultado
    if ($result) {
        $clientes = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $clientes[] = $row;
        }
        return $clientes;
    } else {
        return "ERRO: " . mysqli_error($conn);
    }
}

function listaClientesTopCompradores($conn, $campanha_id, $data_inicio, $data_fim, $limite = 5) {
    // Garantindo que datas abranjam o dia inteiro
    $data_inicio = date('Y-m-d 00:00:00', strtotime($data_inicio));
    $data_fim = date('Y-m-d 23:59:59', strtotime($data_fim));

    // Escapando os dados
    $campanha_id = (int) $campanha_id;
    $data_inicio = mysqli_real_escape_string($conn, $data_inicio);
    $data_fim = mysqli_real_escape_string($conn, $data_fim);
    $limite = (int) $limite;

    $sql = "SELECT 
                c.nome AS cliente_nome,
                SUM(CAST(lp.quantidade AS DECIMAL)) AS total_comprado,
                COUNT(lp.id) AS total_pedidos,
                SUM(lp.valor_total) AS valor_total
            FROM lista_pedidos lp
            JOIN clientes c ON c.id = lp.cliente_id
            WHERE lp.campanha_id = $campanha_id
              AND lp.data_criacao BETWEEN '$data_inicio' AND '$data_fim'
              AND lp.status IN (1)
            GROUP BY lp.cliente_id, c.nome
            ORDER BY total_comprado DESC
            LIMIT $limite";

    $result = $conn->query($sql);
    if (!$result) {
        error_log("Erro na query SQL: " . mysqli_error($conn));
        return [];
    }
    
    return $result->fetch_all(MYSQLI_ASSOC);
}



function buscarClientes($conn, $filtros = []) {
    $sql = "SELECT * FROM clientes WHERE 1=1";
    $params = [];
    $types = "";

    // Aplicar filtros
    if (!empty($filtros['nome'])) {
        $sql .= " AND nome LIKE ?";
        $params[] = "%" . $filtros['nome'] . "%";
        $types .= "s";
    }

    if (!empty($filtros['telefone'])) {
        $sql .= " AND telefone LIKE ?";
        $params[] = "%" . $filtros['telefone'] . "%";
        $types .= "s";
    }

    if (!empty($filtros['cpf'])) {
        $sql .= " AND cpf LIKE ?";
        $params[] = "%" . $filtros['cpf'] . "%";
        $types .= "s";
    }

    if (!empty($filtros['email'])) {
        $sql .= " AND email LIKE ?";
        $params[] = "%" . $filtros['email'] . "%";
        $types .= "s";
    }

    $sql .= " ORDER BY nome ASC";

    try {
        $stmt = $conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $clientes = [];
        
        while ($row = $result->fetch_assoc()) {
            $clientes[] = $row;
        }
        
        return $clientes;
    } catch (Exception $e) {
        error_log("Erro ao listar clientes: " . $e->getMessage());
        return false;
    }
}

function buscaCliente($conn, $id) {
    $sql = "SELECT * FROM clientes WHERE id = $id";
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    
    return false;
}

function excluirCliente($conn, $id) {
    try {
        $stmt = $conn->prepare("DELETE FROM clientes WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Erro ao excluir cliente: " . $e->getMessage());
        return false;
    }
}

function atualizarCliente($conn, $id, $dados) {
    try {
        $sql = "UPDATE clientes SET 
                nome = ?, 
                email = ?, 
                telefone = ?, 
                cpf = ?
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", 
            $dados['nome'],
            $dados['email'],
            $dados['telefone'],
            $dados['cpf'],
            $id
        );
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Erro ao atualizar cliente: " . $e->getMessage());
        return false;
    }
}

function cadastrarCliente($conn, $dados) {
    // Validar campos obrigatórios
    if (empty($dados['nome'])) {
        error_log("Erro: Nome é obrigatório");
        return false;
    }

    try {
        $sql = "INSERT INTO clientes (nome, email, telefone, cpf) VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Erro na preparação da query: " . $conn->error);
            return false;
        }

        $cpf = isset($dados['cpf']) ? $dados['cpf'] : '';
        $stmt->bind_param("ssss",
            $dados['nome'],
            $dados['email'],
            $dados['telefone'],
            $cpf
        );

        $resultado = $stmt->execute();
        if (!$resultado) {
            error_log("Erro ao executar query: " . $stmt->error);
            return false;
        }

        return true;
    } catch (Exception $e) {
        error_log("Erro ao cadastrar cliente: " . $e->getMessage());
        return false;
    }
} 

function buscarClientePorBilhete($conn, $numero_bilhete, $campanha_id) {
    try {
        // Busca o pedido que contém o número do bilhete
        $sql = "SELECT 
                    lp.id as pedido_id,
                    lp.cliente_id,
                    lp.numeros_pedido,
                    lp.data_criacao,
                    c.nome,
                    c.email,
                    c.telefone,
                    c.foto_perfil,
                    camp.nome as campanha_nome
                FROM lista_pedidos lp
                JOIN clientes c ON lp.cliente_id = c.id
                JOIN campanhas camp ON lp.campanha_id = camp.id
                WHERE lp.campanha_id = ? 
                AND lp.status = 1
                AND (lp.numeros_pedido LIKE ? OR lp.numeros_pedido LIKE ?)";
        
        $stmt = $conn->prepare($sql);
        $numero_busca = '%' . $numero_bilhete . '%';
        // Também busca pela versão sem zeros à esquerda, igual a consultar_cota
        $numero_sem_zero = '%' . intval($numero_bilhete) . '%';
        $stmt->bind_param("iss", $campanha_id, $numero_busca, $numero_sem_zero);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $pedido = $result->fetch_assoc();

            // Normaliza comparação considerando zeros à esquerda conforme a campanha
            $largura = function_exists('obterLarguraCotaPorCampanha') ? obterLarguraCotaPorCampanha($conn, $campanha_id) : 1;
            $numero_formatado = function_exists('formatarCotaComLargura') ? formatarCotaComLargura($numero_bilhete, $largura) : trim((string)$numero_bilhete);

            $numeros = array_filter(array_map('trim', explode(',', (string)$pedido['numeros_pedido'])));
            $numeros_formatados = [];
            foreach ($numeros as $n) {
                $numeros_formatados[] = function_exists('formatarCotaComLargura') ? formatarCotaComLargura($n, $largura) : trim((string)$n);
            }

            // Primeiro tenta comparação de string com padding
            if (in_array($numero_formatado, $numeros_formatados, true)) {
                return $pedido;
            }

            // Fallback: compara numericamente (ignora zeros à esquerda)
            $numero_int = intval($numero_bilhete);
            $numeros_ints = array_map('intval', $numeros);
            if (in_array($numero_int, $numeros_ints, true)) {
                return $pedido;
            }
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Erro ao buscar cliente por bilhete: " . $e->getMessage());
        return false;
    }
} 


