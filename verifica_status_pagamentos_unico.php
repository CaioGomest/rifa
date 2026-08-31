<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('max_execution_time', 60);
ini_set('memory_limit', '256M');

require_once('conexao.php');
require_once('functions/functions_sistema.php');
require_once('functions/functions_clientes.php');
require_once('functions/functions_pagamentos.php');
require_once('functions/functions_campanhas.php');
require_once('functions/functions_pedidos.php');
$config = listaInformacoes($conn);

// === Função para verificar cotas premiadas ===
function verificaSeTemCotaPremiada($conn, $campanha_id, $numeros_vendidos) {
    // Pega os dados da campanha
    $campanhas = listaCampanhas($conn, $campanha_id);

    // Se não houver campanhas ou cotas premiadas, retorna JSON vazio
    if (empty($campanhas[0]['premio_cotas_premiadas'])) {
        return json_encode([]);
    }

    // Decodifica o JSON das cotas premiadas
    $dados_cotas = json_decode($campanhas[0]['premio_cotas_premiadas'], true);
    if (!is_array($dados_cotas) || empty($dados_cotas)) {
        return json_encode([]);
    }

    // Extrai apenas as cotas disponíveis (não resgatadas)
    $cotas_premiadas_disponiveis = [];
    foreach ($dados_cotas as $item) {
        if (isset($item['cota']) && (!isset($item['status']) || $item['status'] !== 'resgatada')) {
            $cotas_premiadas_disponiveis[] = (string)$item['cota'];
        }
    }

    // Transforma números vendidos em array
    $vendidos_array = array_map('trim', explode(',', $numeros_vendidos));

    // Verifica quais números vendidos são premiados
    $cotas_encontradas = array_intersect($vendidos_array, $cotas_premiadas_disponiveis);

    // Retorna as cotas premiadas encontradas em formato JSON
    return json_encode(array_values($cotas_encontradas));
}

// === Função para marcar cotas premiadas como resgatadas ===
function marcarCotasPremiadasComoResgatadas($conn, $campanha_id, $cotas_premiadas_ganhas) {
    if (empty($cotas_premiadas_ganhas)) {
        return;
    }
    
    // Decodifica as cotas premiadas ganhas
    $cotas_ganhas = json_decode($cotas_premiadas_ganhas, true);
    if (!is_array($cotas_ganhas) || empty($cotas_ganhas)) {
        return;
    }
    
    // Busca os dados atuais da campanha
    $sql = "SELECT premio_cotas_premiadas FROM campanhas WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $campanha_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        return;
    }
    $campanha = $result->fetch_assoc();
    
    if (empty($campanha['premio_cotas_premiadas'])) {
        return;
    }
    
    $dados = json_decode($campanha['premio_cotas_premiadas'], true);
    if (!is_array($dados) || empty($dados)) {
        return;
    }
    
    // Atualiza o status das cotas premiadas ganhas para "resgatada"
    $alterou = false;
    foreach ($dados as &$item) {
        if (isset($item['cota']) && in_array($item['cota'], $cotas_ganhas)) {
            $item['status'] = 'resgatada';
            $alterou = true;
        }
    }
    unset($item);
    
    // Se houve alteração, salva no banco
    if ($alterou) {
        $json_atualizado = json_encode($dados, JSON_UNESCAPED_UNICODE);
        $sql_update = "UPDATE campanhas SET premio_cotas_premiadas = ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $json_atualizado, $campanha_id);
        $stmt_update->execute();
    }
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
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5,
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

    





























// Verifica se o token foi passado via GET
if (!isset($_GET['token']) || empty($_GET['token'])) {
    echo json_encode(['status' => 'error', 'message' => 'Token do pedido não informado.']);
    exit;
}

$token_pedido = $conn->real_escape_string($_GET['token']);

// Busca o pedido com o token informado
$qry = $conn->query("SELECT * FROM lista_pedidos WHERE token_pedido = '$token_pedido' LIMIT 1");

if (!$qry || $qry->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Pedido não encontrado.']);
    exit;
}

$pedido = $qry->fetch_assoc();

$order_id = $pedido["id"];
$reference_code = $pedido["id_mp"];
$metodo_pagamento = $pedido["metodo_pagamento"];
$produto_id = $pedido["campanha_id"];
$quantidade = (int)$pedido["quantidade"];
$valor_total = (int)$pedido["valor_total"];
$cliente_id = (int)$pedido["cliente_id"];
$status_atual = (int)$pedido["status"];

// As duas funções abaixo já ecoam a resposta JSON completa (e terminam a
// requisição) — antes o código continuava e ecoava um segundo JSON depois
// (bug: cada resposta vinha com 2 JSONs colados, obrigando o cliente a
// sempre refazer a chamada por erro de parse, dobrando a carga do polling).
if ($metodo_pagamento === 'Pay2M') {
    verificaPedidoPay2m($reference_code, $order_id, $produto_id, $quantidade, $config, $valor_total, $cliente_id, $status_atual);
    exit;
} elseif ($metodo_pagamento === 'Efipay') {
    verificaPedidoEfipay($reference_code, $order_id, $produto_id, $quantidade, $config, $valor_total, $cliente_id, $status_atual);
    exit;
} else {
    echo json_encode(['status' => 'error', 'message' => 'Método de pagamento não suportado.']);
    exit;
}


// Funções reutilizadas abaixo

function gerar_token_acesso($base_url, $config)
{
    $client_id = $config['pay2m_client_key'];
    $client_secret = $config['pay2m_client_secret'];

    $credentials = base64_encode("$client_id:$client_secret");

    $headers = [
        "Authorization: Basic $credentials",
        "Content-Type: application/json"
    ];

    $body = json_encode(["grant_type" => "client_credentials"]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "$base_url/api/auth/generate_token");
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

function efipay_token($config)
{
    $client_id = $config['efipay_client_id'] ?? '';
    $client_secret = $config['efipay_client_secret'] ?? '';
    $cert_path = $config['efipay_certificado'] ?? '';
    $cert_pass = $config['efipay_certificado_senha'] ?? '';
    if (!$client_id || !$client_secret || !$cert_path) {
        return false;
    }
    $base_url = "https://pix.api.efipay.com.br";
    $credentials = base64_encode("$client_id:$client_secret");
    $headers = [
        "Authorization: Basic $credentials",
        "Content-Type: application/x-www-form-urlencoded"
    ];
    $body = http_build_query([
        "grant_type" => "client_credentials",
        "scope" => "cob.read pix.read"
    ]);
    $abs_cert = realpath(__DIR__ . DIRECTORY_SEPARATOR . $cert_path);
    $ext = strtolower(pathinfo($abs_cert, PATHINFO_EXTENSION));
    $cert_type = ($ext === 'pem') ? 'PEM' : 'P12';
    $ch = curl_init("$base_url/oauth/token");
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSLCERT, $abs_cert);
    curl_setopt($ch, CURLOPT_SSLCERTTYPE, $cert_type);
    if (!empty($cert_pass)) {
        curl_setopt($ch, CURLOPT_SSLCERTPASSWD, $cert_pass);
    }
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code >= 200 && $code < 300) {
        $data = json_decode($response, true);
        return $data['access_token'] ?? false;
    }
    return false;
}

function verificaPedidoPay2m($reference_code, $order_id, $product_id, $quantity, $config, $valor_total, $cliente_id, $status_atual)
{
    global $conn;
    $base_url = "https://portal.pay2m.com.br";
    $token_data = gerar_token_acesso($base_url, $config);

    if (!$token_data || !isset($token_data['access_token'])) {
        echo json_encode(['status' => 'error', 'message' => 'Erro ao gerar token de acesso.']);
        return;
    }

    $access_token = $token_data['access_token'];
    $url = "$base_url/api/v1/pix/qrcode/$reference_code";

    $headers = [
        "Authorization: Bearer $access_token",
        "Content-Type: application/json"
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode($response, true);

    // echo "<pre>Status HTTP: $http_code\nResposta:\n";
    // print_r($data);
    // echo "</pre>";

    if ($http_code !== 200 || isset($data['error'])) {
        echo json_encode(['status' => 'error', 'message' => 'Erro na requisição ou status inválido.']);
        return;
    }

    if ($data['status'] == 'paid') {
        // WHERE status = 0: só processa os efeitos colaterais (UTMify, cotas
        // premiadas, pixel) se essa chamada foi realmente quem confirmou o
        // pagamento agora — evita duplicar tudo isso se o webhook e esse
        // polling chegarem ao mesmo tempo para o mesmo pedido.
        $conn->query("UPDATE lista_pedidos SET status = '1' WHERE id = '$order_id' AND status = 0");
        if ($conn->affected_rows === 0) {
            echo json_encode(['status' => 'approved', 'message' => 'Pedido já estava confirmado.']);
            return;
        }
        echo json_encode(['status' => 'approved', 'message' => 'Pedido marcado como PAGO.']);

        // Verifica e marca cotas premiadas como resgatadas
        $pedido_info = listaPedidos($conn, $order_id);
        if ($pedido_info && !empty($pedido_info[0])) {
            $campanha_id = $pedido_info[0]['campanha_id'];
            $numeros_pedidos = $pedido_info[0]['numeros_pedido'];
            
            if ($campanha_id && $numeros_pedidos) {
                $tem_cota_premiada = verificaSeTemCotaPremiada($conn, $campanha_id, $numeros_pedidos);
                if (!empty($tem_cota_premiada)) {
                    marcarCotasPremiadasComoResgatadas($conn, $campanha_id, $tem_cota_premiada);
                }
            }
        }
        
        // Dispara evento "paid" para UTMify também neste fluxo de verificação, evitando duplicidade
       
             
        $cliente = listaClientes($conn, $cliente_id);


            // Buscar dados adicionais do pedido
            $created_at = date('Y-m-d H:i:s');
            $nome_produto = '';
            $porcentagem_comissao = 0;
            $resPed = $conn->query("SELECT data_criacao, nome_produto FROM lista_pedidos WHERE id = " . (int)$order_id . " LIMIT 1");
            if ($resPed && $resPed->num_rows > 0) {
                $rowPed = $resPed->fetch_assoc();
                if (!empty($rowPed['data_criacao'])) {
                    $created_at = $rowPed['data_criacao'];
                }
                if (!empty($rowPed['nome_produto'])) {
                    $nome_produto = $rowPed['nome_produto'];
                }
            }

            $payment_date = date('Y-m-d H:i:s');

// Ajustar created_at para +3h (fuso correto para UTMify)
$created_at_utm = date('Y-m-d H:i:s');
$payment_date_utm = date('Y-m-d H:i:s', strtotime($payment_date . ' +3 hours'));

enviar_utmify_pedido(
    $config,
    $order_id,
    'Pay2m',
    'paid',
    $created_at_utm,  // já corrigido
    $cliente,
    $product_id,
    $nome_produto,
    $quantity,
    $valor_total,
    0,
    $payment_date_utm, // também corrigido
    null
);
        

        if ($config['habilitar_api_facebook'] == '1')
        {
            echo "
            <script>
            !function(f,b,e,v,n,t,s)
            {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};
            if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
            n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(t,s)}(window, document,'script',
            'https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', '" . $config['pixel_facebook'] . "');
            fbq('track', 'Purchase', {
                value: " . number_format((float)$valor_total, 2, '.', '') . ",
                currency: 'BRL'
            });
            </script>";
        }
      





    } elseif ($data['status'] == 'expired') {
        $conn->query("UPDATE lista_pedidos SET status = '2' WHERE id = '$order_id'");
        liberaNumerosReservados($conn, $order_id);
        echo json_encode(['status' => 'expired', 'message' => 'Pedido marcado como EXPIRADO.']);
    } else {
        echo json_encode(['status' => $data['status'], 'message' => 'Status atual: ' . $data['status']]);
    }
}

function verificaPedidoEfipay($txid, $order_id, $product_id, $quantity, $config, $valor_total, $cliente_id, $status_atual)
{
    global $conn;
    $token = efipay_token($config);
    if (!$token) {
        echo json_encode(['status' => 'error', 'message' => 'Erro ao obter token Efipay.']);
        return;
    }
    $base_url = "https://pix.api.efipay.com.br";
    $headers = [
        "Authorization: Bearer $token",
        "Content-Type: application/json"
    ];
    $abs_cert2 = realpath(__DIR__ . DIRECTORY_SEPARATOR . ($config['efipay_certificado'] ?? ''));
    $ext2 = strtolower(pathinfo($abs_cert2, PATHINFO_EXTENSION));
    $cert_type2 = ($ext2 === 'pem') ? 'PEM' : 'P12';
    $ch = curl_init("$base_url/v2/cob/$txid");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSLCERT, $abs_cert2);
    curl_setopt($ch, CURLOPT_SSLCERTTYPE, $cert_type2);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($http_code !== 200) {
        echo json_encode(['status' => 'error', 'message' => 'Erro ao consultar cobrança Efipay.']);
        return;
    }
    $data = json_decode($response, true);
    $status = $data['status'] ?? '';
    if ($status === 'CONCLUIDA') {
        // WHERE status = 0: idem ao caminho Pay2M — evita duplicar efeitos
        // colaterais se o webhook confirmar o mesmo pedido ao mesmo tempo.
        $conn->query("UPDATE lista_pedidos SET status = '1' WHERE id = '$order_id' AND status = 0");
        if ($conn->affected_rows === 0) {
            echo json_encode(['status' => 'approved', 'message' => 'Pedido já estava confirmado.']);
            return;
        }
        $cliente = listaClientes($conn, $cliente_id);
        $created_at = date('Y-m-d H:i:s');
        $nome_produto = '';
        $resPed = $conn->query("SELECT data_criacao, nome_produto FROM lista_pedidos WHERE id = " . (int)$order_id . " LIMIT 1");
        if ($resPed && $resPed->num_rows > 0) {
            $rowPed = $resPed->fetch_assoc();
            if (!empty($rowPed['data_criacao'])) {
                $created_at = $rowPed['data_criacao'];
            }
            if (!empty($rowPed['nome_produto'])) {
                $nome_produto = $rowPed['nome_produto'];
            }
        }
        $payment_date = date('Y-m-d H:i:s');
        $created_at_utm = date('Y-m-d H:i:s');
        $payment_date_utm = date('Y-m-d H:i:s', strtotime($payment_date . ' +3 hours'));
        enviar_utmify_pedido(
            $config,
            $order_id,
            'Efipay',
            'paid',
            $created_at_utm,
            $cliente,
            $product_id,
            $nome_produto,
            $quantity,
            $valor_total,
            0,
            $payment_date_utm,
            null
        );
        echo json_encode(['status' => 'approved', 'message' => 'Pedido marcado como PAGO (Efipay).']);
    } elseif ($status === 'REMOVIDA_POR_USUARIO_RECEBEDOR' || $status === 'REMOVIDA_PELO_PSP' || $status === 'EXPIRADA') {
        $conn->query("UPDATE lista_pedidos SET status = '2' WHERE id = '$order_id'");
        liberaNumerosReservados($conn, $order_id);
        echo json_encode(['status' => 'expired', 'message' => 'Pedido marcado como CANCELADO/EXPIRADO (Efipay).']);
    } else {
        echo json_encode(['status' => $status, 'message' => 'Status atual: ' . $status]);
    }
}
