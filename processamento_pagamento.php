<?php
    require_once('conexao.php');
    require_once('gateway/mercadopago_pix.php');
    require_once('gateway/pay2m_pix.php');
    require_once('gateway/efipay_pix.php');
    require 'functions/functions_sistema.php';
    require 'functions/functions_usuarios.php';
    require 'functions/functions_clientes.php';
    require 'functions/functions_campanhas.php';
    require 'functions/functions_pedidos.php';
    require 'functions/functions_sorteio.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    function dataBrasil($format, $timestamp = NULL)
    {
        $timestamp = ($timestamp ? $timestamp : 'now');
        $timestamp = (is_numeric($timestamp) ? date('Y-m-d H:i:s', $timestamp) : $timestamp);
        $date = new DateTime($timestamp);
        $timezone = new DateTimeZone('America/Sao_Paulo');
        $date->setTimezone($timezone);
        return $date->format($format);
    }

    function redirecionaErroCampanha($campanha_id, $mensagem)
    {
        if ($campanha_id) {
            header("Location: campanha.php?id=" . $campanha_id . "&alert_message=" . urlencode($mensagem) . "&alert_type=error");
        } else {
            header("Location: index.php?alert_message=" . urlencode($mensagem) . "&alert_type=error");
        }
        exit;
    }

    function obterIpCliente()
    {
        $keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                if ($key === 'HTTP_X_FORWARDED_FOR') {
                    $parts = explode(',', $ip);
                    return trim($parts[0]);
                }
                return $ip;
            }
        }
        return '';
    }

function enviar_utmify_pedido($config, $pedido_id, $platform, $status, $data_criacao, $cliente, $campanha_id, $nome_produto, $quantidade, $valor_total, $porcentagem_comissao, $approvedDate = null, $refundedAt = null)
{
 if (!empty($approvedDate)) {
    $approvedDate = date('Y-m-d H:i:s', strtotime($approvedDate . ' +3 hours'));
}

    $totalInCents = (int) round(((float)$valor_total) * 100);
    $gatewayFeeInCents = 0;

    $telefone = isset($cliente[0]['telefone']) ? preg_replace('/\D+/', '', (string)$cliente[0]['telefone']) : '';
    $documento = '';
    if (isset($cliente[0]['documento'])) {
        $documento = (string)$cliente[0]['documento'];
    } elseif (isset($cliente[0]['cpf'])) {
        $documento = (string)$cliente[0]['cpf'];
    }

    $ip = obterIpCliente();

    $payload = [
        'orderId' => (string)$pedido_id,
        'platform' => $platform,
        'paymentMethod' => 'pix',
        'status' => $status,
        'createdAt' => $data_criacao,
        'approvedDate' => $approvedDate,
        'refundedAt' => $refundedAt,
        'customer' => [
            'name' => $cliente[0]['nome'] ?? '',
            'email' => $cliente[0]['email'] ?? '',
            'phone' => $telefone,
            'document' => $documento,
            'country' => 'BR',
            'ip' => $ip
        ],
        'products' => [
            [
                'id' => (string)$campanha_id,
                'name' => $nome_produto ?: (string)$campanha_id,
                'planId' => null,
                'planName' => null,
                'quantity' => (int)$quantidade,
                'priceInCents' => $totalInCents
            ]
        ],
        'trackingParameters' => [
            'utm_source' => $_POST['utm_source'] ?? null,
            'utm_campaign' => $_POST['utm_campaign'] ?? null,
            'utm_medium' => $_POST['utm_medium'] ?? null,
            'utm_content' => $_POST['utm_content'] ?? null,
            'utm_term' => $_POST['utm_term'] ?? null
        ],
        'commission' => [
            'totalPriceInCents' => $totalInCents,
            'gatewayFeeInCents' => $gatewayFeeInCents,
            'userCommissionInCents' => $totalInCents
        ],
        'isTest' => false
    ];

    $chU = curl_init();
    curl_setopt_array($chU, [
        CURLOPT_URL => 'https://api.utmify.com.br/api-credentials/orders',
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-api-token: ' . $config['token_utmify']

        ]
    ]);

    // Executar a requisição cURL
    $response = curl_exec($chU);
    
    // Verificar se houve erro na execução do cURL
    if(curl_errno($chU)) {
        $error_message = curl_error($chU); // Captura o erro cURL, caso ocorra
        $response = json_encode(['error' => $error_message]); // Armazena a mensagem de erro na resposta
    }

    // Obter o código de status HTTP da resposta
    $http_code = curl_getinfo($chU, CURLINFO_HTTP_CODE);

    // Fechar a requisição cURL
    curl_close($chU);

    // Gravar o log de retorno
    $logData = [
        'PAYLOAD' => $payload,
         'date' => $data_criacao,
        'pedido_id' => $pedido_id,
        'http_code' => $http_code, // Adiciona o código HTTP
        'response' => $response
    ];

    // Log removido para produção

    // Retornar a resposta para tratamento posterior, se necessário
    return $response;
}

    function mensagemErroAmigavel($rawMessage)
    {
        $raw = strtolower((string)$rawMessage);
        // Erros técnicos comuns de gateway/rede/bibliotecas
        $patternsTecnicos = [
            'curl', 'ssl', 'timeout', 'timed out', 'could not resolve host', 'unable to connect',
            'http', 'connection', 'dns', 'undefined function', 'fatal error', 'exception', 'stack trace'
        ];
        foreach ($patternsTecnicos as $p) {
            if (strpos($raw, $p) !== false) {
                return 'Não foi possível finalizar o pagamento agora. Tente novamente em alguns minutos.';
            }
        }

        // Mensagens já amigáveis lançadas pelo sistema podem ser exibidas
        $whitelistInicios = [
            'roleta não está', 'raspadinha não está', 'pacotes de roleta', 'pacotes de raspadinha',
            'código de pacote', 'valor do pacote', 'quantidade de giros', 'quantidade de raspadinhas',
            'números insuficientes', 'não há números disponíveis', 'dados incompletos',
            'dados inválidos', 'não foi possível localizar o cliente', 'não foi possível gerar o pix'
        ];
        foreach ($whitelistInicios as $start) {
            if (strpos($raw, $start) !== false) {
                return $rawMessage; // já está amigável
            }
        }

        return 'Não foi possível concluir sua compra agora. Tente novamente em instantes.';
    }

    // Funções de sorteio movidas para functions/functions_sorteio.php
    

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: index.php");
        exit;
    }

    try {
        $campanha_id = isset($_POST['campanha_id']) ? intval($_POST['campanha_id']) : 0;
        $valor_total = isset($_POST['valor_total']) ? floatval($_POST['valor_total']) : 0;
        $cliente_id = isset($_POST['cliente_id']) ? intval($_POST['cliente_id']) : 0;
        $codigo_afiliado = isset($_POST['codigo_afiliado']) ? $_POST['codigo_afiliado'] : NULL;
        $quantidade = isset($_POST['quantidade']) ? intval($_POST['quantidade']) : 0;
        $nome_produto = isset($_POST['nome_produto']) ? $_POST['nome_produto'] : '';
        $codigo_pacote_roleta = isset($_POST['codigo_pacote_roleta']) ? $_POST['codigo_pacote_roleta'] : NULL;
        $quantidade_giros_roleta = isset($_POST['quantidade_giros_roleta']) ? intval($_POST['quantidade_giros_roleta']) : 0;
        $codigo_pacote_raspadinha = isset($_POST['codigo_pacote_raspadinha']) ? $_POST['codigo_pacote_raspadinha'] : NULL;
        $quantidade_raspadinhas = isset($_POST['quantidade_raspadinhas']) ? intval($_POST['quantidade_raspadinhas']) : 0;
        $tipo_jogo = isset($_POST['tipo_jogo']) ? $_POST['tipo_jogo'] : NULL;
        $config = listaInformacoes($conn);

        if (!$campanha_id || !$valor_total || !$cliente_id)
            throw new Exception("Dados incompletos para processamento.");

        // CORRIGIDO (2026-08-24): cliente_id vinha só do POST, sem checar se pertence
        // ao cliente logado na sessão atual — um POST forjado podia gerar pedidos em
        // nome de qualquer cliente_id existente. Agora exige que o cliente_id informado
        // seja exatamente o da sessão de cliente atual.
        if (empty($_SESSION['usuario']['cliente_id']) || intval($_SESSION['usuario']['cliente_id']) !== $cliente_id) {
            throw new Exception("Sessão de cliente inválida.");
        }

        // Se for um jogo (roleta ou raspadinha), processar de forma diferente
        if ($tipo_jogo && in_array($tipo_jogo, ['roleta', 'raspadinha'])) {
        $campanha = listaCampanhas($conn, $campanha_id);
        
        // Validar se o jogo está habilitado
        if ($tipo_jogo === 'roleta' && $campanha[0]['habilitar_roleta'] != '1') {
                throw new Exception("Roleta não está habilitada para esta campanha.");
        }
        if ($tipo_jogo === 'raspadinha' && $campanha[0]['habilitar_raspadinha'] != '1') {
                throw new Exception("Raspadinha não está habilitada para esta campanha.");
        }
        
        // Criar pedido para o jogo
        $token_pedido = bin2hex(random_bytes(16));
        $data_criacao = dataBrasil('Y-m-d H:i:s');
        $data_atualizacao = $data_criacao;
        $expiration_minutes = 30;
        
        // CORRIGIDO (2026-08-24): a chamada original (posicional) desta função tinha um
        // bug de desalinhamento de argumentos — faltavam 3 argumentos antes de $tipo_jogo,
        // então seu valor caía no parâmetro quantidade_giros_roleta e a coluna tipo_jogo
        // ficava sempre null. Detalhe do achado e do impacto em documentacao/PLANO_REFATORACAO_V2.md.
        $pedido_id = criarPedido($conn, [
            'cliente_id' => $cliente_id,
            'campanha_id' => $campanha_id,
            'afiliado_id' => null,
            'quantidade' => 1,
            'valor_total' => $valor_total,
            'data_criacao' => $data_criacao,
            'data_atualizacao' => $data_criacao,
            'nome_produto' => $nome_produto,
            'token_pedido' => $token_pedido,
            'numeros_pedido' => '',
            'expiracao_pedido' => $expiration_minutes,
            'tipo_jogo' => $tipo_jogo,
        ]);

        // Salvar somente contadores dos jogos no pedido (sem itens)
        $campanha_itens = listaCampanhas($conn, $campanha_id);
        $campData = $campanha_itens[0] ?? [];
        $metaJogos = [ 'jogos' => [] ];


        
        // Salvar apenas o tipo de jogo que está sendo comprado
        if ($tipo_jogo === 'roleta' && !empty($campData) && $campData['habilitar_roleta'] == '1') {
            $qtdGiros = $quantidade_giros_roleta > 0 ? $quantidade_giros_roleta : 0;
            $metaJogos['jogos']['roleta'] = [
                'giros_comprados' => $qtdGiros,
                'giros_restantes' => $qtdGiros,
            ];
        }
        if ($tipo_jogo === 'raspadinha' && !empty($campData) && $campData['habilitar_raspadinha'] == '1') {
            $qtdRasp = $quantidade_raspadinhas > 0 ? $quantidade_raspadinhas : 0;
            $metaJogos['jogos']['raspadinha'] = [
                'cartelas_compradas' => $qtdRasp,
                'cartelas_restantes' => $qtdRasp,
            ];
        }
        if (!empty($metaJogos['jogos'])) {
            salvarJogosDoPedido($conn, $pedido_id, $metaJogos);
        }
        
            // Redirecionar para pagamento (somente se gateway OK); caso contrário, voltar com alerta
            $cliente = listaClientes($conn, $cliente_id);
            if (!$cliente) throw new Exception("Não foi possível localizar o cliente.");
            $cliente_nome = $cliente[0]['nome'];
            $cliente_email = $cliente[0]['email'];

            $gerou = false;
            if (($config['habilitar_mercadopago'] == 1) && $valor_total > 0 && $config['mercadopago_token_acesso'] != '') {
                $mercado_pago = mercadopago_gera_pix($conn, $pedido_id, $valor_total, $cliente_nome, $cliente_email, $expiration_minutes, $config);
                if (is_array($mercado_pago) && isset($mercado_pago['order_id'])) {
                    $parametro = "order_id=" . $mercado_pago['order_id'];
                    echo '<script>window.location.href = "pagamento.php?' . $parametro . '";</script>';
                    exit;
                }
            }

            // Se não conseguir gerar PIX, voltar para a campanha com alerta
            redirecionaErroCampanha($campanha_id, 'Não foi possível gerar o PIX. Tente novamente em alguns instantes.');
        }

        // Validações por pacotes de jogos agora são centralizadas nos pacotes da campanha (removido uso específico)

        $token_pedido = bin2hex(random_bytes(16));
        $data_criacao = dataBrasil('Y-m-d H:i:s');
        $data_atualizacao = $data_criacao;
        $campanha = listaCampanhas($conn, $campanha_id);

        if($campanha[0]['habilitar_cotas_em_dobro'])
            $quantidade = $quantidade * 2;

        // Busca números disponíveis limitados (apenas a quantidade necessária)
        $numeros_disponiveis = obterNumerosDisponiveis($conn, $campanha_id, $quantidade + 20);

        if (empty($numeros_disponiveis)) {
            throw new Exception("Não há números disponíveis para esta campanha.");
        }




        // Seleciona os números com base nas cotas premiadas
        // (cotas_premiadas/status_cotas_premiadas não são usados por obter_numeros_com_premiadas —
        // removidos da chamada em 2026-08-24, ver documentacao/PLANO_REFATORACAO_V2.md)
        $numeros_selecionados = obter_numeros_com_premiadas(
            $quantidade,
            $numeros_disponiveis,
            $campanha[0]['premio_cotas_premiadas'] ?? '',
            $campanha_id,
            $conn
        );


        // var_dump($numeros_selecionados);
        // die;

        // Se não houver números suficientes para completar o pacote, volta com alerta
        if (count($numeros_selecionados) < $quantidade) {
            redirecionaErroCampanha($campanha_id, 'Números insuficientes para o pacote selecionado.');
        }

        $numeros_pedido = implode(',', $numeros_selecionados);

        if (empty($quantidade) || empty($valor_total)) {
            redirecionaErroCampanha($campanha_id, 'Dados inválidos para pagamento.');
        }

    $afiliado_id = null;
    $porcentagem_comissao = 0;
    if (isset($_POST['codigo_afiliado']) && !empty($_POST['codigo_afiliado'])) {
        $query = "SELECT usuario_id, porcentagem_comissao 
                FROM configuracoes_afiliados 
                WHERE codigo_afiliado = ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $_POST['codigo_afiliado']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $afiliado = $result->fetch_assoc();
            $afiliado_id = $afiliado['usuario_id'];
            $porcentagem_comissao = $afiliado['porcentagem_comissao'];
        }
    }

        $cliente = listaClientes($conn, $cliente_id);
        if (!$cliente)
            throw new Exception('Não foi possível localizar o cliente.');

    $cliente_nome = $cliente[0]['nome'];
    $cliente_email = $cliente[0]['email'];
    $expiration_minutes = 30;


    // Detecta cotas premiadas selecionadas E verifica se já foram usadas
    $cotas_premiadas_selecionadas = [];
    if (!empty($campanha[0]['premio_cotas_premiadas'])) {
        // Decodifica o JSON das cotas premiadas
        $dados_cotas = json_decode($campanha[0]['premio_cotas_premiadas'], true);
        if (is_array($dados_cotas) && !empty($dados_cotas)) {
            
            // Extrai apenas as cotas disponíveis (não resgatadas)
            $cotas_premiadas_disponiveis = [];
            foreach ($dados_cotas as $item) {
                if (isset($item['cota']) && (!isset($item['status']) || $item['status'] !== 'resgatada')) {
                    $cotas_premiadas_disponiveis[] = (string)$item['cota'];
                }
            }
            
            // Busca cotas premiadas já utilizadas em outros pedidos (pendentes ou pagos)
            $sql_cotas_usadas = "SELECT cota_premiada FROM lista_pedidos 
                                WHERE campanha_id = ? 
                                AND cota_premiada IS NOT NULL 
                                AND cota_premiada != '' 
                                AND (status = 0 OR status = 1)";
            $stmt_cotas = $conn->prepare($sql_cotas_usadas);
            $stmt_cotas->bind_param("i", $campanha_id);
            $stmt_cotas->execute();
            $result_cotas = $stmt_cotas->get_result();
            
            $cotas_ja_usadas = [];
            while ($row = $result_cotas->fetch_assoc()) {
                if (!empty($row['cota_premiada'])) {
                    $cotas_usadas_pedido = array_map('trim', explode(',', $row['cota_premiada']));
                    $cotas_ja_usadas = array_merge($cotas_ja_usadas, $cotas_usadas_pedido);
                }
            }
            
            // Filtra apenas cotas que não foram usadas ainda
            foreach ($numeros_selecionados as $num) {
                if (in_array($num, $cotas_premiadas_disponiveis) && !in_array($num, $cotas_ja_usadas)) {
                    $cotas_premiadas_selecionadas[] = $num;
                }
            }
        }
    }
    $cota_premiada_str = !empty($cotas_premiadas_selecionadas) ? implode(',', $cotas_premiadas_selecionadas) : null;

    // Adiciona cota_premiada ao pedido
    $query = "INSERT INTO lista_pedidos (cliente_id, campanha_id, afiliado_id, quantidade, valor_total, status, data_criacao, data_atualizacao, nome_produto, token_pedido, numeros_pedido, metodo_pagamento, expiracao_pedido, codigo_pix, qrcode_pix, id_mp, valor_desconto, codigo_pacote_roleta, quantidade_giros_roleta, codigo_pacote_raspadinha, quantidade_raspadinhas, tipo_jogo, cota_premiada) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $status = 0;
    $metodo_pagamento = null;
    $codigo_pix = null;
    $qrcode_pix = null;
    $id_mp = null;
    $valor_desconto = null;
    $data_criacao_var = $data_criacao;
    $data_atualizacao_var = $data_atualizacao;
    $nome_produto_var = $nome_produto;
    $stmt->bind_param(
        "iiisdssssssssssssssssss",
        $cliente_id,
        $campanha_id,
        $afiliado_id,
        $quantidade,
        $valor_total,
        $status,
        $data_criacao_var,
        $data_atualizacao_var,
        $nome_produto_var,
        $token_pedido,
        $numeros_pedido,
        $metodo_pagamento,
        $expiration_minutes,
        $codigo_pix,
        $qrcode_pix,
        $id_mp,
        $valor_desconto,
        $codigo_pacote_roleta,
        $quantidade_giros_roleta,
        $codigo_pacote_raspadinha,
        $quantidade_raspadinhas,
        $tipo_jogo,
        $cota_premiada_str
    );
    $stmt->execute();
    $pedido_id = $stmt->insert_id;

    // Salvar apenas contadores de jogos no pedido (sem itens) - somente se houver quantidade
    $metaJogos = [ 'jogos' => [] ];
    if ($campanha[0]['habilitar_roleta'] == '1' && $quantidade_giros_roleta > 0) {
        $qtdGiros = $quantidade_giros_roleta;
        $metaJogos['jogos']['roleta'] = [
            'giros_comprados' => $qtdGiros,
            'giros_restantes' => $qtdGiros,
        ];
    }
    if ($campanha[0]['habilitar_raspadinha'] == '1' && $quantidade_raspadinhas > 0) {
        $qtdRasp = $quantidade_raspadinhas;
        $metaJogos['jogos']['raspadinha'] = [
            'cartelas_compradas' => $qtdRasp,
            'cartelas_restantes' => $qtdRasp,
        ];
    }
    if (!empty($metaJogos['jogos']))
        salvarJogosDoPedido($conn, $pedido_id, $metaJogos);


        $gateway_ok = false;
        if (($config['habilitar_mercadopago'] == 1) && $valor_total > 0 && $config['mercadopago_token_acesso'] != '') {
            $mercado_pago = mercadopago_gera_pix($conn, $pedido_id, $valor_total, $cliente_nome, $cliente_email, $expiration_minutes, $config);
            if (is_array($mercado_pago) && isset($mercado_pago['order_id'])) {
                
                    enviar_utmify_pedido(
                $config,
                $pedido_id,
                'MercadoPago',
                'waiting_payment',
                $data_criacao,
                $cliente,
                $campanha_id,
                $nome_produto,
                $quantidade,
                $valor_total,
                $porcentagem_comissao,
                null,
                null
            );
                $parametro = "order_id=" . $mercado_pago['order_id'];
                echo '<script>window.location.href = "pagamento.php?' . $parametro . '";</script>';
                exit;
            }
        }
        if (($config['habilitar_pay2m'] == 1) && $valor_total > 0 && ($config['pay2m_client_key'] != '' || $config['pay2m_client_secret'] != '')) {
            $pay2m = pay2m_gera_pix($conn, $pedido_id, $valor_total, $cliente_nome, $cliente_email, $expiration_minutes, $config);

            if (is_array($pay2m) && isset($pay2m['order_id'])) {
                
                    enviar_utmify_pedido(
                $config,
                $pedido_id,
                'Pay2m',
                'waiting_payment',
                $data_criacao,
                $cliente,
                $campanha_id,
                $nome_produto,
                $quantidade,
                $valor_total,
                $porcentagem_comissao,
                null,
                null
            );


                $parametro = "order_id=" . $pay2m['order_id'];
                header("Location: pagamento.php?" . $parametro);
                exit;
            }
        }
        // Integração com Paggue removida (2026-08-24): o webhook do Paggue não tinha
        // nenhuma verificação real de autenticidade (confiava direto no status/external_id
        // do payload recebido), permitindo marcar qualquer pedido como pago sem pagamento
        // real. Decisão do dono do sistema: remover a integração em vez de tentar corrigir
        // a validação sem poder testar contra o Paggue de verdade. Ver documentacao/PLANO_REFATORACAO_V2.md.
        if (($config['habilitar_efipay'] == 1) && $valor_total > 0 && ($config['efipay_client_id'] != '' && $config['efipay_client_secret'] != '' && $config['efipay_chave_pix'] != '' && $config['efipay_certificado'] != '')) {
            $efipay = efipay_gera_pix($conn, $pedido_id, $valor_total, $cliente_nome, $cliente_email, $expiration_minutes, $config);
            if (is_array($efipay) && isset($efipay['order_id'])) {
                enviar_utmify_pedido(
                    $config,
                    $pedido_id,
                    'Efipay',
                    'waiting_payment',
                    $data_criacao,
                    $cliente,
                    $campanha_id,
                    $nome_produto,
                    $quantidade,
                    $valor_total,
                    $porcentagem_comissao,
                    null,
                    null
                );
                $parametro = "order_id=" . $efipay['order_id'];
                header("Location: pagamento.php?" . $parametro);
                exit;
            } elseif (is_array($efipay) && isset($efipay['success']) && $efipay['success'] === false && isset($efipay['error'])) {
                registrar_debug_efipay('Falha Efipay ao gerar PIX para pedido ' . $pedido_id . ': ' . (string)$efipay['error']);
                redirecionaErroCampanha($campanha_id, 'Não foi possível gerar o PIX. Tente novamente em alguns instantes.');
            }
        }

        // Nenhum gateway conseguiu gerar PIX
        redirecionaErroCampanha($campanha_id, 'Não foi possível gerar o PIX. Tente novamente em alguns instantes.');

    } catch (Throwable $e) {
        $mensagem_amigavel = mensagemErroAmigavel($e->getMessage());
        $campanha_id_seguro = isset($campanha_id) ? $campanha_id : 0;
        redirecionaErroCampanha($campanha_id_seguro, $mensagem_amigavel);
    }


?>
