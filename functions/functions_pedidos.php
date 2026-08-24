<?php
function listaPedidos($conn, $pedido_id = null, $cliente_id = null, $campanha_id = null, $data_inicio = null, $data_fim = null, $status = null, $metodo = null, $numero_cota = null, $limite = null, $pular = null, $nome_cliente = null, $afiliado_id = null) {
    // Início da query

    $sql = "SELECT lista_pedidos.*, 
                   cliente.nome AS cliente_nome, cliente.email AS cliente_email, cliente.telefone AS cliente_telefone, 
                   campanha.nome AS campanha_nome, campanha.descricao AS campanha_descricao
            FROM lista_pedidos 
            LEFT JOIN clientes cliente ON lista_pedidos.cliente_id = cliente.id 
            LEFT JOIN campanhas campanha ON lista_pedidos.campanha_id = campanha.id 
            WHERE 1=1";

    // Aplicação dos filtros
    if (!empty($pedido_id)) {
        $sql .= " AND lista_pedidos.id = " . mysqli_real_escape_string($conn, $pedido_id);
    }
    if (!empty($cliente_id)) {
        $sql .= " AND lista_pedidos.cliente_id = " . mysqli_real_escape_string($conn, $cliente_id);
    }
    if (!empty($campanha_id) && is_numeric($campanha_id)) {
        $sql .= " AND lista_pedidos.campanha_id = " . mysqli_real_escape_string($conn, $campanha_id);
    }
    if (!empty($numero_cota) && is_numeric($numero_cota)) {
        // Busca por número de cota considerando zeros à esquerda
        // Primeiro, converte para inteiro para remover zeros à esquerda
        $numero_sem_zero = intval($numero_cota);
        // Busca por número exato dentro da lista separada por vírgula (evita falso positivo por substring)
        $sql .= " AND (FIND_IN_SET('" . mysqli_real_escape_string($conn, $numero_cota) . "', lista_pedidos.numeros_pedido)
                  OR FIND_IN_SET('" . mysqli_real_escape_string($conn, $numero_sem_zero) . "', lista_pedidos.numeros_pedido))";
    }
    if (!empty($data_inicio)) {
        // Converte formato ISO 8601 (T) para espaço se necessário
        $data_inicio = str_replace('T', ' ', $data_inicio);
        // Se não tem hora especificada, adiciona 00:00:00
        if (strlen($data_inicio) == 10) {
            $data_inicio .= ' 00:00:00';
        }
        $sql .= " AND lista_pedidos.data_criacao >= '" . mysqli_real_escape_string($conn, $data_inicio) . "'";
    }
    if (!empty($data_fim)) {
        // Converte formato ISO 8601 (T) para espaço se necessário
        $data_fim = str_replace('T', ' ', $data_fim);
        // Se não tem hora especificada, adiciona 23:59:59
        if (strlen($data_fim) == 10) {
            $data_fim .= ' 23:59:59';
        } else if (strlen($data_fim) == 16) {
            // Se tem apenas hora e minuto, adiciona :00
            $data_fim .= ':00';
        }
        $sql .= " AND lista_pedidos.data_criacao <= '" . mysqli_real_escape_string($conn, $data_fim) . "'";
    }
    if ($status !== null && $status !== '' && is_numeric($status)) {
        $sql .= " AND lista_pedidos.status = " . mysqli_real_escape_string($conn, $status);
    }
    if (!empty($metodo)) {
        $metodo = trim($metodo);
        $sql .= " AND lista_pedidos.metodo_pagamento = '" . mysqli_real_escape_string($conn, $metodo) . "'";
    }


    if (!empty($nome_cliente)) {
        $sql .= " AND LOWER(cliente.nome) LIKE '%" . strtolower(mysqli_real_escape_string($conn, $nome_cliente)) . "%'";

    }

    if (!empty($afiliado_id)) {
        $sql .= " AND lista_pedidos.afiliado_id = " . mysqli_real_escape_string($conn, $afiliado_id);

    }
    $sql .= " ORDER BY lista_pedidos.data_criacao DESC";
    if ($limite !== null && $pular !== null ) {
        $sql .= " LIMIT " . intval($limite) . " OFFSET " . intval($pular);
    }
    $result = mysqli_query($conn, $sql);
    
    if ($result) {
        $pedidos = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $pedidos[] = $row;
        }
        return $pedidos;
    } else {
        return [];
    }
}

function listaVendasAfiliados($conn, $pedido_id = null, $cliente_id = null, $campanha_id = null, $data_inicio = null, $data_fim = null, $status = null, $metodo = null, $numero_cota = null, $limite = null, $pular = null, $nome_cliente = null, $afiliado_id = null) {
    // Início da query

    $sql = "SELECT SUM(valor_total) AS valor_total
            FROM lista_pedidos 
            LEFT JOIN clientes cliente ON lista_pedidos.cliente_id = cliente.id 
            LEFT JOIN campanhas campanha ON lista_pedidos.campanha_id = campanha.id 
            WHERE 1=1";

    // Aplicação dos filtros
    if (!empty($pedido_id)) {
        $sql .= " AND lista_pedidos.id = " . mysqli_real_escape_string($conn, $pedido_id);
    }
    if (!empty($cliente_id)) {
        $sql .= " AND lista_pedidos.cliente_id = " . mysqli_real_escape_string($conn, $cliente_id);
    }
    if (!empty($campanha_id) && is_numeric($campanha_id)) {
        $sql .= " AND lista_pedidos.campanha_id = " . mysqli_real_escape_string($conn, $campanha_id);
    }
    if (!empty($numero_cota) && is_numeric($numero_cota)) {
        // Busca por número de cota considerando zeros à esquerda
        // Primeiro, converte para inteiro para remover zeros à esquerda
        $numero_sem_zero = intval($numero_cota);
        // Busca por número exato dentro da lista separada por vírgula (evita falso positivo por substring)
        $sql .= " AND (FIND_IN_SET('" . mysqli_real_escape_string($conn, $numero_cota) . "', lista_pedidos.numeros_pedido)
                  OR FIND_IN_SET('" . mysqli_real_escape_string($conn, $numero_sem_zero) . "', lista_pedidos.numeros_pedido))";
    }
    if (!empty($data_inicio)) {
        // Converte formato ISO 8601 (T) para espaço se necessário
        $data_inicio = str_replace('T', ' ', $data_inicio);
        // Se não tem hora especificada, adiciona 00:00:00
        if (strlen($data_inicio) == 10) {
            $data_inicio .= ' 00:00:00';
        }
        $sql .= " AND lista_pedidos.data_criacao >= '" . mysqli_real_escape_string($conn, $data_inicio) . "'";
    }
    if (!empty($data_fim)) {
        // Converte formato ISO 8601 (T) para espaço se necessário
        $data_fim = str_replace('T', ' ', $data_fim);
        // Se não tem hora especificada, adiciona 23:59:59
        if (strlen($data_fim) == 10) {
            $data_fim .= ' 23:59:59';
        } else if (strlen($data_fim) == 16) {
            // Se tem apenas hora e minuto, adiciona :00
            $data_fim .= ':00';
        }
        $sql .= " AND lista_pedidos.data_criacao <= '" . mysqli_real_escape_string($conn, $data_fim) . "'";
    }
    if (!empty($status) && is_numeric($status)) {
        $sql .= " AND lista_pedidos.status = " . mysqli_real_escape_string($conn, $status);
    }
    if (!empty($metodo) && is_numeric($metodo)) {
        $sql .= " AND lista_pedidos.metodo_pagamento = " . mysqli_real_escape_string($conn, $metodo);
    }

    if (!empty($nome_cliente)) {
        $sql .= " AND LOWER(cliente.nome) LIKE '%" . strtolower(mysqli_real_escape_string($conn, $nome_cliente)) . "%'";

    }

    if (!empty($afiliado_id)) {
        $sql .= " AND lista_pedidos.afiliado_id = " . mysqli_real_escape_string($conn, $afiliado_id);

    }
    $sql .= " ORDER BY lista_pedidos.data_criacao DESC";
    // echo $sql;
    if ($limite !== null && $pular !== null ) {
        $sql .= " LIMIT " . intval($limite) . " OFFSET " . intval($pular);
    }
    $result = mysqli_query($conn, $sql);
    
    if ($result) {
        $pedidos = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $pedidos[] = $row;
        }
        return $pedidos;
    } else {
        return [];
    }
}

function criarPedido($conn, $cliente_id, $campanha_id, $afiliado_id, $quantidade, $valor_total, $status, $data_criacao, $data_atualizacao, $nome_produto, $token_pedido, $numeros_pedido, $metodo_pagamento = null, $expiracao_pedido = null, $codigo_pix = null, $qrcode_pix = null, $id_mp = null, $valor_desconto = null, $codigo_pacote_roleta = null, $quantidade_giros_roleta = null, $codigo_pacote_raspadinha = null, $quantidade_raspadinhas = null, $tipo_jogo = null)
{
    // Inserir pedido
    $query = "INSERT INTO lista_pedidos (
        cliente_id,
        campanha_id,
        afiliado_id,
        quantidade,
        valor_total,
        status,
        data_criacao,
        data_atualizacao,
        nome_produto,
        token_pedido,
        numeros_pedido,
        metodo_pagamento,
        expiracao_pedido,
        codigo_pix,
        qrcode_pix,
        id_mp,
        valor_desconto,
        codigo_pacote_roleta,
        quantidade_giros_roleta,
        codigo_pacote_raspadinha,
        quantidade_raspadinhas,
        tipo_jogo
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $status = 0; // pendente
    $stmt->bind_param(
        "iiisdsssssssssssssssss",
        $cliente_id,
        $campanha_id,
        $afiliado_id,
        $quantidade,
        $valor_total,
        $status,
        $data_criacao,
        $data_atualizacao,
        $nome_produto,
        $token_pedido,
        $numeros_pedido,
        $metodo_pagamento,
        $expiracao_pedido,
        $codigo_pix,
        $qrcode_pix,
        $id_mp,
        $valor_desconto,
        $codigo_pacote_roleta,
        $quantidade_giros_roleta,
        $codigo_pacote_raspadinha,
        $quantidade_raspadinhas,
        $tipo_jogo
    );

    if ($stmt->execute()) 
    {
        $pedido_id = $stmt->insert_id; // Obtém o ID do pedido recém-criado
        return $pedido_id;
    } else
        die("Erro ao cadastrar pedido: " . $stmt->error);

}

	function classeStatusPedido($pedido)
    {
        $status_classes = '';
        if($pedido['status'] == 0)
            $status_classes = 'bg-yellow-500';
        else if($pedido['status'] == 1)
            $status_classes = 'bg-green-500';
        else if($pedido['status'] == 2)
            $status_classes = 'bg-red-500';

        return $status_classes;
    }

    function textoStatusPedido($pedido)
    {
        $status_textos = '';
        if($pedido['status'] == 0)
            $status_textos = 'Pendente';
        else if($pedido['status'] == 1)
            $status_textos = 'Pago';
        else if($pedido['status'] == 2)
            $status_textos = 'Cancelado';

        return $status_textos;
    }

    function aprovarPedido($conn, $pedido_id) {
        $query = "UPDATE lista_pedidos SET status = 1, data_atualizacao = NOW() WHERE id = " . mysqli_real_escape_string($conn, $pedido_id);
        return mysqli_query($conn, $query);
    }

    function cancelarPedido($conn, $pedido_id) {
        $query = "UPDATE lista_pedidos SET status = 2, data_atualizacao = NOW() WHERE id = " . mysqli_real_escape_string($conn, $pedido_id);
        return mysqli_query($conn, $query);
    }

    function getPedido($conn, $pedido_id) {
        $query = "SELECT 
                    p.*,
                    c.nome as cliente_nome,
                    c.whatsapp as cliente_whatsapp,
                    c.email as cliente_email,
                    u.usuario_nome as afiliado_nome,
                    camp.nome as campanha_nome
                FROM lista_pedidos p 
                LEFT JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN usuarios u ON p.afiliado_id = u.usuario_id
                LEFT JOIN campanhas camp ON p.produto_id = camp.id
                WHERE p.id = " . mysqli_real_escape_string($conn, $pedido_id);
                
        $result = mysqli_query($conn, $query);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $pedido = mysqli_fetch_assoc($result);
            
            // Formatar o status
            switch($pedido['status']) {
                case 0:
                    $pedido['status_texto'] = 'Pendente';
                    $pedido['status_classe'] = 'bg-yellow-500';
                    break;
                case 1:
                    $pedido['status_texto'] = 'Pago';
                    $pedido['status_classe'] = 'bg-green-500';
                    break;
                case 2:
                    $pedido['status_texto'] = 'Cancelado';
                    $pedido['status_classe'] = 'bg-red-500';
                    break;
                default:
                    $pedido['status_texto'] = 'Desconhecido';
                    $pedido['status_classe'] = 'bg-gray-500';
            }
            
            return $pedido;
        }
        
        return false;
    }

    function gerarQRCodePIX($conn, $pedido_id, $codigo_pix) {
        // Verifica se a biblioteca QR Code está disponível
        if (!file_exists('gateway/phpqrcode/qrlib.php')) {
            error_log("Biblioteca QR Code não encontrada em: gateway/phpqrcode/qrlib.php");
            return false;
        }

        require_once('gateway/phpqrcode/qrlib.php');
        
        // Cria um diretório temporário se não existir
        $temp_dir = 'temp/qrcodes';
        if (!file_exists($temp_dir)) {
            mkdir($temp_dir, 0777, true);
        }
        
        // Gera um nome único para o arquivo
        $filename = $temp_dir . '/qrcode_' . $pedido_id . '.png';
        
        try {
            // Gera o QR Code e salva no arquivo
            QRCode::png($codigo_pix, $filename, 'M', 5);
            
            // Valida se o arquivo QR Code foi realmente criado
            if (!file_exists($filename)) {
                error_log("Falha ao criar o arquivo QR Code: " . $filename);
                return false;
            }

            // Lê o arquivo gerado
            $qr_code = file_get_contents($filename);
            
            if ($qr_code === false) {
                error_log("Falha ao ler o arquivo QR Code gerado");
                return false;
            }
            
            // Converte para base64
            $qr_code_base64 = base64_encode($qr_code);
            
            // Atualiza o banco de dados
            $sql = "UPDATE lista_pedidos SET qrcode_pix = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $qr_code_base64, $pedido_id);
            
            if ($stmt->execute()) {
                // Remove o arquivo temporário
                unlink($filename);
                return $qr_code_base64;
            } else {
                error_log("Erro ao atualizar o banco de dados: " . $stmt->error);
                return false;
            }
        } catch (Exception $e) {
            error_log("Erro ao gerar QR Code: " . $e->getMessage());
            return false;
        }
    } 

    // =========================
    // Metadados do Pedido (JSON)
    // =========================

    function garantirColunaJogosPedidos($conn) {
        $checkJogos = mysqli_query($conn, "SHOW COLUMNS FROM lista_pedidos LIKE 'jogos'");
        if ($checkJogos && mysqli_num_rows($checkJogos) === 0) {
            mysqli_query($conn, "ALTER TABLE lista_pedidos ADD COLUMN jogos LONGTEXT NULL");
        }
    }

    function obterJogosDoPedido($conn, $pedido_id) {
        $pedido_id = intval($pedido_id);
        $sql = "SELECT jogos FROM lista_pedidos WHERE id = $pedido_id";
        $res = mysqli_query($conn, $sql);
        if (!$res) return [];
        $row = mysqli_fetch_assoc($res);
        if (!$row) return [];

        // Se houver conteúdo no campo 'jogos', tenta decodificar
        if (!empty($row['jogos'])) {
            $dados = json_decode($row['jogos'], true);
            if (is_array($dados)) return $dados;
            // se a decodificação falhar (ex: double-encoded), tentar decodificar uma vez mais
            if (is_string($row['jogos'])) {
                $try = json_decode($row['jogos'], true);
                if (is_array($try)) return $try;
            }
        }

        // Fallback: construir estrutura a partir das colunas legadas (compatibilidade com pedidos antigos)
        $sql2 = "SELECT quantidade_giros_roleta, quantidade_raspadinhas, quantidade FROM lista_pedidos WHERE id = $pedido_id LIMIT 1";
        $res2 = mysqli_query($conn, $sql2);
        if ($res2 && $row2 = mysqli_fetch_assoc($res2)) {
            $qGiros = intval($row2['quantidade_giros_roleta'] ?? 0);
            $qRasp = intval($row2['quantidade_raspadinhas'] ?? 0);
            $dados = ['jogos' => []];
            if ($qGiros > 0) {
                $dados['jogos']['roleta'] = [
                    'giros_comprados' => $qGiros,
                    'giros_restantes' => $qGiros,
                ];
            }
            if ($qRasp > 0) {
                $dados['jogos']['raspadinha'] = [
                    'cartelas_compradas' => $qRasp,
                    'cartelas_restantes' => $qRasp,
                ];
            }
            return $dados;
        }

        return [];
    }

    function salvarJogosDoPedido($conn, $pedido_id, $jogosArray) {
        garantirColunaJogosPedidos($conn);
        $pedido_id = intval($pedido_id);
        $json = json_encode($jogosArray, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $stmt = $conn->prepare("UPDATE lista_pedidos SET jogos = ? WHERE id = ?");
        $stmt->bind_param("si", $json, $pedido_id);

        return $stmt->execute();
    }

    function getPedidoPorToken($conn, $token) {
        $token = mysqli_real_escape_string($conn, $token);
        $sql = "SELECT * FROM lista_pedidos WHERE token_pedido = '$token' LIMIT 1";
        $res = mysqli_query($conn, $sql);
        if ($res && mysqli_num_rows($res) > 0) {
            return mysqli_fetch_assoc($res);
        }
        return null;
    }

    // Atualiza saldos de jogos nos contadores do pedido
    function consumirJogoDoPedido($conn, $pedido_id, $tipo) {
        $pedido_id = intval($pedido_id);
        $tipo = $tipo === 'roleta' ? 'roleta' : ($tipo === 'raspadinha' ? 'raspadinha' : null);
        if (!$tipo) return [ 'success' => false, 'message' => 'Tipo inválido' ];

        $dados = obterJogosDoPedido($conn, $pedido_id);
        if (!isset($dados['jogos'])) $dados['jogos'] = [];
        if (!isset($dados['jogos'][$tipo])) {
            return [ 'success' => false, 'message' => 'Jogo não disponível neste pedido' ];
        }

        $registro = $dados['jogos'][$tipo];
        $campoColuna = $tipo === 'roleta' ? 'quantidade_giros_roleta' : 'quantidade_raspadinhas';
        $campoRestantes = $tipo === 'roleta' ? 'giros_restantes' : 'cartelas_restantes';

        $restantes = isset($registro[$campoRestantes]) ? intval($registro[$campoRestantes]) : 0;
        if ($restantes <= 0) {
            return [ 'success' => false, 'message' => 'Sem créditos disponíveis' ];
        }

        // Decrementa
        $restantes -= 1;
        $dados['jogos'][$tipo][$campoRestantes] = $restantes;

        // Atualiza contadores persistidos
        salvarJogosDoPedido($conn, $pedido_id, $dados);

        // Atualiza coluna herdada para refletir no front que lê do pedido
        $stmt = $conn->prepare("UPDATE lista_pedidos SET $campoColuna = GREATEST(COALESCE($campoColuna,0)-1,0) WHERE id = ?");
        $stmt->bind_param("i", $pedido_id);
        $stmt->execute();

        return [ 'success' => true, 'restantes' => $restantes ];
    }

    // Registra o resultado de um jogo (ganho/perda) dentro do JSON 'jogos' do pedido
    function registrarResultadoJogo($conn, $pedido_id, $tipo, $resultado)
    {
        $pedido_id = intval($pedido_id);
        $tipo = $tipo === 'roleta' ? 'roleta' : ($tipo === 'raspadinha' ? 'raspadinha' : null);
        if (!$tipo) {
            return [ 'success' => false, 'message' => 'Tipo inválido' ];
        }

        $dados = obterJogosDoPedido($conn, $pedido_id);
        if (!isset($dados['jogos'])) $dados['jogos'] = [];
        if (!isset($dados['jogos'][$tipo])) $dados['jogos'][$tipo] = [];

        // Array de resultados gerais
        if (!isset($dados['jogos'][$tipo]['resultados'])) $dados['jogos'][$tipo]['resultados'] = [];

        // Se for ganho, manter um atalho em 'premios'
        $isWin = isset($resultado['tipo']) && $resultado['tipo'] === 'premio';
        if ($isWin && !isset($dados['jogos'][$tipo]['premios'])) {
            $dados['jogos'][$tipo]['premios'] = [];
        }

        // Anexa timestamp se não existir
        if (!isset($resultado['data'])) {
            $dtPremio = new DateTime('now', new DateTimeZone('America/Sao_Paulo'));
            $resultado['data'] = $dtPremio->format('Y-m-d\TH:i:sP');
        }

        $dados['jogos'][$tipo]['resultados'][] = $resultado;
        if ($isWin) {
            $dados['jogos'][$tipo]['premios'][] = [
                'nome' => isset($resultado['nome']) ? (string)$resultado['nome'] : '',
                'data' => $resultado['data'],
                'resgatado' => false,
            ];
        }

        $ok = salvarJogosDoPedido($conn, $pedido_id, $dados);
        if ($ok) return [ 'success' => true ];
        return [ 'success' => false, 'message' => 'Falha ao salvar resultado' ];
    }

    // Marca um prêmio como resgatado no JSON 'jogos' do pedido
    function marcarPremioResgatado($conn, $pedido_id, $nomePremio) {
        $pedido_id = intval($pedido_id);
        $nomePremio = (string)$nomePremio;
        if ($pedido_id <= 0 || $nomePremio === '') {
            return [ 'success' => false, 'message' => 'Parâmetros inválidos' ];
        }

        $dados = obterJogosDoPedido($conn, $pedido_id);
        if (!isset($dados['jogos'])) return [ 'success' => false, 'message' => 'Sem jogos neste pedido' ];

        $alterou = false;
        foreach (['roleta','raspadinha'] as $tipo) {
            if (!isset($dados['jogos'][$tipo]['premios']) || !is_array($dados['jogos'][$tipo]['premios'])) continue;
            foreach ($dados['jogos'][$tipo]['premios'] as $idx => $premio) {
                $nome = is_array($premio) && isset($premio['nome']) ? (string)$premio['nome'] : (string)$premio;
                $jaResgatado = is_array($premio) && !empty($premio['resgatado']);
                
                // Verifica se o nome corresponde E se ainda não foi resgatado
                if ($nome === $nomePremio && !$jaResgatado) {
                    if (!is_array($premio)) { $premio = ['nome' => $nome]; }
                    $premio['resgatado'] = true;
                    $premio['data_resgate'] = date('c');
                    $dados['jogos'][$tipo]['premios'][$idx] = $premio;
                    $alterou = true;
                    break 2; // Para os dois loops - encontrou e marcou apenas o primeiro
                }
            }
        }

        if (!$alterou) return [ 'success' => false, 'message' => 'Prêmio não encontrado ou já resgatado' ];

        $ok = salvarJogosDoPedido($conn, $pedido_id, $dados);
        return [ 'success' => $ok ? true : false ];
    }