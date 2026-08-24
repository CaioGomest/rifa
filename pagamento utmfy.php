<?php
ini_set('max_execution_time', 60);
ini_set('memory_limit', '256M');

require_once('conexao.php');
require_once('functions/functions_sistema.php');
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

function get_client_ip()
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

    $ip = get_client_ip();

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
            'x-api-token: CIKiGDqMUx5VLV1YCyMf4FCsNQYWeqdeFLAi'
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
    die('Token do pedido não informado.');
}

$token_pedido = $conn->real_escape_string($_GET['token']);

// Busca o pedido com o token informado
$qry = $conn->query("SELECT * FROM lista_pedidos WHERE token_pedido = '$token_pedido' LIMIT 1");

if (!$qry || $qry->num_rows === 0) {
    die('Pedido não encontrado.');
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

if ($metodo_pagamento !== 'Pay2M') {
    die('Método de pagamento não é Pay2M.');
}

// Verifica status na Pay2M
check_order_pay2m($reference_code, $order_id, $produto_id, $quantidade, $config, $valor_total, $cliente_id, $status_atual);

echo "Verificação finalizada para o pedido #$order_id (token: $token_pedido).";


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
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

function check_order_pay2m($reference_code, $order_id, $product_id, $quantity, $config, $valor_total, $cliente_id, $status_atual)
{
    global $conn;
    $base_url = "https://portal.pay2m.com.br";
    $token_data = gerar_token_acesso($base_url, $config);

    if (!$token_data || !isset($token_data['access_token'])) {
        echo "Erro ao gerar token de acesso.<br>";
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
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode($response, true);

    echo "<pre>Status HTTP: $http_code\nResposta:\n";
    print_r($data);
    echo "</pre>";

    if ($http_code !== 200 || isset($data['error'])) {
        echo "Erro na requisição ou status inválido.<br>";
        return;
    }

    if ($data['status'] == 'paid') {
        $conn->query("UPDATE lista_pedidos SET status = '1' WHERE id = '$order_id'");
        echo "Pedido marcado como PAGO.<br>";
        
        // Verifica e marca cotas premiadas como resgatadas
        $pedido_info = listaPedidos($conn, $order_id);
        if ($pedido_info && !empty($pedido_info[0])) {
            $campanha_id = $pedido_info[0]['campanha_id'];
            $numeros_pedidos = $pedido_info[0]['numeros_pedido'];
            
            if ($campanha_id && $numeros_pedidos) {
                $tem_cota_premiada = verificaSeTemCotaPremiada($conn, $campanha_id, $numeros_pedidos);
                if (!empty($tem_cota_premiada)) {
                    marcarCotasPremiadasComoResgatadas($conn, $campanha_id, $tem_cota_premiada);
                    echo "Cotas premiadas marcadas como resgatadas.<br>";
                }
            }
        }
        
        // Dispara evento "paid" para UTMify também neste fluxo de verificação, evitando duplicidade
        if (!empty($config['habilitar_utmify']) && !empty($config['token_utmify']) && (int)$status_atual !== 1) {
            // Buscar dados do cliente
            $cliente_nome = '';
            $cliente_email = '';
            $cliente_telefone = '';
            $cliente_documento = '';
            $resCli = $conn->query("SELECT nome, email, telefone, documento, cpf FROM clientes WHERE id = " . (int)$cliente_id . " LIMIT 1");
            if ($resCli && $resCli->num_rows > 0) {
                $cli = $resCli->fetch_assoc();
                $cliente_nome = $cli['nome'] ?? '';
                $cliente_email = $cli['email'] ?? '';
                $cliente_telefone = $cli['telefone'] ?? '';
                $cliente_documento = $cli['documento'] ?? ($cli['cpf'] ?? '');
            }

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

            // Monta estrutura de cliente compatível com utilitário
            $clienteArr = [[
                'nome' => $cliente_nome,
                'email' => $cliente_email,
                'telefone' => $cliente_telefone,
                'documento' => $cliente_documento
            ]];

            enviar_utmify_pedido(
                $config,
                $order_id,
                'Pay2m',
                'paid',
                $created_at,
                $clienteArr,
                $product_id,
                $nome_produto,
                $quantity,
                $valor_total,
                            0,
                $payment_date,
                null
            );
        }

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
        
 echo "
        <script 
          src='https://cdn.utmify.com.br/scripts/utms/latest.js' 
          data-utmify-token='Zbyu3WVZks5mDzUNaHOrbcZmnbQd7I5RhJUc'
          async defer>
        </script>
        
          <script>
  window.pixelId = '6894bcb82f947a69e08b8e0d';
  var a = document.createElement('script');
  a.setAttribute('async', '');
  a.setAttribute('defer', '');
  a.setAttribute('src', 'https://cdn.utmify.com.br/scripts/pixel/pixel.js');
  document.head.appendChild(a);
</script>

<script
  src='https://cdn.utmify.com.br/scripts/utms/latest.js'
  data-utmify-prevent-xcod-sck
  data-utmify-prevent-subids
  async
  defer
></script>
        
        <script>
        window.addEventListener('DOMContentLoaded', function () {
            if (typeof utmfy === 'function') {
                utmfy('track', 'event', {
                    event_category: 'Ecommerce',
                    event_action: 'Compra Aprovada',
                    event_label: 'Pedido #" . $order_id . "',
                    value: " . number_format((float)$valor_total, 2, '.', '') . ",
                    currency: 'BRL',
                    transaction_id: '" . $order_id . "',
                    items: [
                        {
                            id: '" . $product_id . "',
                            name: 'Produto ID " . $product_id . "',
                            quantity: " . $quantity . ",
                            price: " . number_format((float)$valor_total, 2, '.', '') . "
                        }
                    ]
                });
            }
        });
        </script>
        ";







    } elseif ($data['status'] == 'expired') {
        $conn->query("UPDATE lista_pedidos SET status = '2' WHERE id = '$order_id'");
        echo "Pedido marcado como EXPIRADO.<br>";
    } else {
        echo "Status atual: " . $data['status'] . "<br>";
    }
}
