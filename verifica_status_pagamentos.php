<?php
ini_set('max_execution_time', 300); // 5 minutos
ini_set('memory_limit', '512M');
set_time_limit(300);

require_once('conexao.php');
require_once('functions/functions_sistema.php');
require_once('functions/functions_campanhas.php');
require_once('functions/functions_pedidos.php');

date_default_timezone_set('America/Sao_Paulo'); 

$config = listaInformacoes($conn);

// Sistema de logs removido para produção

// Define modo de execução seguro globalmente
$safe_mode = (php_sapi_name() !== 'cli');

// Função para sanitizar dados sensíveis nos logs
function sanitizaDadosLog($message) {
    // Remove tokens, keys, e outros dados sensíveis
    $patterns = [
        '/Bearer [a-zA-Z0-9\-_\.]+/',
        '/client_id=[a-zA-Z0-9]+/',
        '/client_secret=[a-zA-Z0-9]+/',
        '/access_token":\s*"[^"]+/',
        '/Authorization: Basic [a-zA-Z0-9=]+/',
        '/PID: \d+/',
    ];
    
    $replacements = [
        'Bearer [TOKEN]',
        'client_id=[ID]',
        'client_secret=[SECRET]',
        'access_token": "[TOKEN]',
        'Authorization: Basic [CREDENTIALS]',
        'PID: [HIDDEN]',
    ];
    
    return preg_replace($patterns, $replacements, $message);
}

// Função simplificada para exibir mensagens (sem salvar em arquivo)
function escreveLog($message, $level = "INFO") {
    global $safe_mode;
    
    $timestamp = date("[Y-m-d H:i:s]");
    
    // Em modo seguro, sanitiza dados sensíveis e limita informações
    if ($safe_mode) {
        $message = sanitizaDadosLog($message);
        
        // Filtra apenas mensagens importantes para usuários finais
        $allowed_patterns = [
            '/VERIFICAÇÃO.*INICIADA/',
            '/VERIFICAÇÃO.*CONCLUÍDA/',
            '/Encontrados \d+ pedidos/',
            '/Nenhum pedido.*encontrado/',
            '/SUCESSO.*confirmado/',
            '/cancelado por/',
            '/ERRO.*token/',
        ];
        
        $show_message = false;
        foreach ($allowed_patterns as $pattern) {
            if (preg_match($pattern, $message)) {
                $show_message = true;
                break;
            }
        }
        
        if (!$show_message) {
            return; // Não mostra mensagens detalhadas em modo seguro
        }
    }
    
    $formattedMessage = "$timestamp [$level] $message";

    // Exibe no navegador (HTML) ou terminal
    if (php_sapi_name() !== 'cli') {
        echo nl2br($formattedMessage . "\n");
        flush(); // Força a saída imediata
    } else {
        echo $formattedMessage . PHP_EOL;
    }
}

// === PAY2M: Token ===
function gerar_token_acesso($base_url, $config) {
    $client_id     = $config['pay2m_client_key'] ?? '';
    $client_secret = $config['pay2m_client_secret'] ?? '';

    if (empty($client_id) || empty($client_secret)) {
        escreveLog("ERRO: CLIENT_ID ou CLIENT_SECRET não definidos");
        return false;
    }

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
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    curl_close($ch);

    $token_data = json_decode($response, true);

    if (isset($token_data['access_token'])) {
        escreveLog("Token de acesso Pay2M gerado com sucesso");
        return $token_data['access_token'];
    } else {
        escreveLog("ERRO ao gerar token Pay2M");
        return false;
    }
}

// === EFIPAY: Token ===
function efipay_token($config) {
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

// === Cancela pedidos vencidos, respeitando o tempo de expiração configurado em cada pedido ===
// Antes de cancelar, sempre confirma na gateway que o pedido não foi pago
// (evita cancelar um pedido que na verdade foi pago e só não teve o webhook processado).
function cancelaPedidosPendentesAntigos($config) {
    global $conn;

    escreveLog("Verificando pedidos vencidos (após o tempo de expiração configurado em cada pedido)");

    // Margem de segurança além do tempo de expiração do próprio pedido,
    // pra não cancelar algo que acabou de vencer e ainda pode estar sendo processado.
    $grace_minutes = 3;

    $qry = $conn->query("
        SELECT id, id_mp, metodo_pagamento, expiracao_pedido, data_criacao
        FROM lista_pedidos
        WHERE status = 0
        AND (metodo_pagamento IN ('Efipay', 'Pay2M') OR metodo_pagamento IS NULL)
        ORDER BY data_criacao ASC
        LIMIT 150
    ");

    if (!$qry || $qry->num_rows === 0) {
        escreveLog("Nenhum pedido pendente encontrado para checar vencimento");
        return;
    }

    $candidatos = [];
    $agora = time();
    while ($row = $qry->fetch_assoc()) {
        $minutos = (int)($row['expiracao_pedido'] ?? 0);
        if ($minutos <= 0) {
            $minutos = 30; // fallback caso o pedido não tenha esse valor configurado
        }
        $criado_em = strtotime($row['data_criacao']);
        $vencimento = $criado_em + (($minutos + $grace_minutes) * 60);
        if ($vencimento < $agora) {
            $candidatos[] = $row;
        }
    }

    if (empty($candidatos)) {
        escreveLog("Nenhum pedido antigo encontrado para cancelamento");
        return;
    }

    escreveLog("Encontrados " . count($candidatos) . " pedidos vencidos para verificar antes de cancelar");

    $token_efi = null;
    $token_pay2m = null;
    foreach ($candidatos as $row) {
        $order_id = (int)$row['id'];

        if ($row['metodo_pagamento'] === 'Efipay') {
            if ($token_efi === null) {
                $token_efi = efipay_token($config) ?: false;
            }
            if ($token_efi === false) {
                escreveLog("ERRO: Não foi possível obter token Efipay para verificar pedido $order_id");
                continue;
            }
            verificaEFinalizaEfipay($row['id_mp'], $order_id, $token_efi, $config);
        } elseif ($row['metodo_pagamento'] === 'Pay2M') {
            if ($token_pay2m === null) {
                $token_pay2m = gerar_token_acesso("https://portal.pay2m.com.br", $config) ?: false;
            }
            if ($token_pay2m === false) {
                escreveLog("ERRO: Não foi possível obter token Pay2M para verificar pedido $order_id");
                continue;
            }
            verificaEFinalizaPay2m($row['id_mp'], $order_id, $token_pay2m);
        } else {
            // Sem metodo_pagamento/id_mp = a cobrança nunca chegou a ser criada na
            // gateway (checkout criou o pedido, mas a geração do PIX falhou/expirou
            // antes de terminar). Sem id_mp não existe cobrança pra confirmar, então
            // cancela direto em vez de tentar checar um gateway inexistente.
            $stmt = $conn->prepare("UPDATE lista_pedidos SET status = 2 WHERE id = ?");
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
            liberaNumerosReservados($conn, $order_id);
            escreveLog("⚠️ Pedido $order_id cancelado por vencimento (sem gateway associada)");
        }

        usleep(300000);
    }
}

// === Confirma na Efipay se um pedido vencido foi pago; se não foi, cancela ===
function verificaEFinalizaEfipay($txid, $order_id, $access_token, $config) {
    global $conn;
    $base_url = "https://pix.api.efipay.com.br";
    $headers = [
        "Authorization: Bearer $access_token",
        "Content-Type: application/json"
    ];
    $abs_cert = realpath(__DIR__ . DIRECTORY_SEPARATOR . ($config['efipay_certificado'] ?? ''));
    $ext = strtolower(pathinfo($abs_cert, PATHINFO_EXTENSION));
    $cert_type = ($ext === 'pem') ? 'PEM' : 'P12';
    $ch = curl_init("$base_url/v2/cob/$txid");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSLCERT, $abs_cert);
    curl_setopt($ch, CURLOPT_SSLCERTTYPE, $cert_type);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        escreveLog("⏳ Pedido $order_id: não foi possível confirmar status na Efipay (HTTP $http_code), mantido pendente para nova tentativa");
        return;
    }

    $data = json_decode($response, true);
    $status = $data['status'] ?? '';

    if ($status === 'CONCLUIDA') {
        $stmt = $conn->prepare("UPDATE lista_pedidos SET status = 1 WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        escreveLog("✅ SUCESSO: Pedido $order_id confirmado como PAGO (Efipay, encontrado na varredura de vencidos)");

        $pedido_info = listaPedidos($conn, $order_id);
        if ($pedido_info && !empty($pedido_info[0])) {
            $campanha_id = $pedido_info[0]['campanha_id'];
            $numeros_pedidos = $pedido_info[0]['numeros_pedido'];
            if ($campanha_id && $numeros_pedidos) {
                $tem_cota_premiada = verificaSeTemCotaPremiada($conn, $campanha_id, $numeros_pedidos);
                if (!empty($tem_cota_premiada)) {
                    marcarCotasPremiadasComoResgatadas($conn, $campanha_id, $tem_cota_premiada);
                    escreveLog("🏆 Cotas premiadas marcadas como resgatadas para pedido $order_id");
                }
            }
        }
        return;
    }

    // Não foi pago e já passou do tempo de expiração configurado (+ margem) para esse pedido.
    // Observação: cobranças imediatas da Efi não pagas costumam continuar retornando "ATIVA"
    // indefinidamente (não viram "EXPIRADA" sozinhas), por isso o cancelamento aqui é
    // decidido pelo nosso próprio prazo, e não por um status de expiração vindo da Efi.
    $stmt = $conn->prepare("UPDATE lista_pedidos SET status = 2 WHERE id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    liberaNumerosReservados($conn, $order_id);
    escreveLog("⚠️ Pedido $order_id cancelado por vencimento (Efipay, status na gateway: $status)");
}

// === Confirma na Pay2M se um pedido vencido foi pago; se não foi, cancela ===
function verificaEFinalizaPay2m($reference_code, $order_id, $access_token) {
    global $conn;
    $base_url = "https://portal.pay2m.com.br";
    $url = "$base_url/api/v1/pix/qrcode/$reference_code";
    $headers = [
        "Authorization: Bearer $access_token",
        "Content-Type: application/json"
    ];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        escreveLog("⏳ Pedido $order_id: não foi possível confirmar status na Pay2M (HTTP $http_code), mantido pendente para nova tentativa");
        return;
    }

    $data = json_decode($response, true);
    if (isset($data['error'])) {
        escreveLog("⏳ Pedido $order_id: erro ao consultar Pay2M, mantido pendente para nova tentativa");
        return;
    }

    $status = $data['status'] ?? 'desconhecido';

    if ($status === 'paid') {
        $stmt = $conn->prepare("UPDATE lista_pedidos SET status = 1 WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        escreveLog("✅ SUCESSO: Pedido $order_id confirmado como PAGO (Pay2M, encontrado na varredura de vencidos)");

        $pedido_info = listaPedidos($conn, $order_id);
        if ($pedido_info && !empty($pedido_info[0])) {
            $campanha_id = $pedido_info[0]['campanha_id'];
            $numeros_pedidos = $pedido_info[0]['numeros_pedido'];
            if ($campanha_id && $numeros_pedidos) {
                $tem_cota_premiada = verificaSeTemCotaPremiada($conn, $campanha_id, $numeros_pedidos);
                if (!empty($tem_cota_premiada)) {
                    marcarCotasPremiadasComoResgatadas($conn, $campanha_id, $tem_cota_premiada);
                    escreveLog("🏆 Cotas premiadas marcadas como resgatadas para pedido $order_id");
                }
            }
        }
        return;
    }

    $stmt = $conn->prepare("UPDATE lista_pedidos SET status = 2 WHERE id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    liberaNumerosReservados($conn, $order_id);
    escreveLog("⚠️ Pedido $order_id cancelado por vencimento (Pay2M, status na gateway: $status)");
}

// === Verifica status Pay2M ===
function verificaPedidoPay2m($reference_code, $order_id, $access_token) {
    global $conn;
    $base_url = "https://portal.pay2m.com.br";

    $url = "$base_url/api/v1/pix/qrcode/$reference_code";

    $headers = [
        "Authorization: Bearer $access_token",
        "Content-Type: application/json"
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        escreveLog("❌ ERRO HTTP $http_code para pedido $order_id");
        return;
    }

    $data = json_decode($response, true);

    if (isset($data['error'])) {
        escreveLog("❌ ERRO na API Pay2M para pedido $order_id");
        return;
    }

    // Status do pedido (sem mostrar dados sensíveis)
    $status = $data['status'] ?? 'desconhecido';

    if ($status === 'paid') {
        $stmt = $conn->prepare("UPDATE lista_pedidos SET status = 1 WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        escreveLog("✅ SUCESSO: Pedido $order_id confirmado como PAGO");
        
        // Verifica e marca cotas premiadas como resgatadas
        $pedido_info = listaPedidos($conn, $order_id);
        if ($pedido_info && !empty($pedido_info[0])) {
            $campanha_id = $pedido_info[0]['campanha_id'];
            $numeros_pedidos = $pedido_info[0]['numeros_pedido'];
            
            if ($campanha_id && $numeros_pedidos) {
                $tem_cota_premiada = verificaSeTemCotaPremiada($conn, $campanha_id, $numeros_pedidos);
                if (!empty($tem_cota_premiada)) {
                    marcarCotasPremiadasComoResgatadas($conn, $campanha_id, $tem_cota_premiada);
                    escreveLog("🏆 Cotas premiadas marcadas como resgatadas para pedido $order_id");
                }
            }
        }
    } elseif ($status === 'expired') {
        $stmt = $conn->prepare("UPDATE lista_pedidos SET status = 2 WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        liberaNumerosReservados($conn, $order_id);
        escreveLog("⚠️ Pedido $order_id cancelado por expiração na Pay2M");
    } else {
        escreveLog("⏳ Pedido $order_id ainda pendente (aguardando pagamento)");
    }
}

// === Verifica status Efipay ===
function verificaPedidoEfipay($txid, $order_id, $access_token, $config) {
    global $conn;
    $base_url = "https://pix.api.efipay.com.br";
    $headers = [
        "Authorization: Bearer $access_token",
        "Content-Type: application/json"
    ];
    $abs_cert = realpath(__DIR__ . DIRECTORY_SEPARATOR . ($config['efipay_certificado'] ?? ''));
    $ext = strtolower(pathinfo($abs_cert, PATHINFO_EXTENSION));
    $cert_type = ($ext === 'pem') ? 'PEM' : 'P12';
    $ch = curl_init("$base_url/v2/cob/$txid");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSLCERT, $abs_cert);
    curl_setopt($ch, CURLOPT_SSLCERTTYPE, $cert_type);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($http_code !== 200) {
        return;
    }
    $data = json_decode($response, true);
    $status = $data['status'] ?? '';
    if ($status === 'CONCLUIDA') {
        $stmt = $conn->prepare("UPDATE lista_pedidos SET status = 1 WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        escreveLog("✅ SUCESSO: Pedido $order_id confirmado como PAGO (Efipay)");
        $pedido_info = listaPedidos($conn, $order_id);
        if ($pedido_info && !empty($pedido_info[0])) {
            $campanha_id = $pedido_info[0]['campanha_id'];
            $numeros_pedidos = $pedido_info[0]['numeros_pedido'];
            if ($campanha_id && $numeros_pedidos) {
                $tem_cota_premiada = verificaSeTemCotaPremiada($conn, $campanha_id, $numeros_pedidos);
                if (!empty($tem_cota_premiada)) {
                    marcarCotasPremiadasComoResgatadas($conn, $campanha_id, $tem_cota_premiada);
                    escreveLog("🏆 Cotas premiadas marcadas como resgatadas para pedido $order_id");
                }
            }
        }
    } elseif ($status === 'REMOVIDA_POR_USUARIO_RECEBEDOR' || $status === 'REMOVIDA_PELO_PSP' || $status === 'EXPIRADA') {
        $stmt = $conn->prepare("UPDATE lista_pedidos SET status = 2 WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        liberaNumerosReservados($conn, $order_id);
        escreveLog("⚠️ Pedido $order_id cancelado/expirado (Efipay)");
    } else {
        escreveLog("⏳ Pedido $order_id ainda pendente (Efipay)");
    }
}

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

// === Verificação geral ===
function verificaStatusPedidos($config) {
    global $conn;

    escreveLog("Iniciando verificação de status de pagamentos");

    cancelaPedidosPendentesAntigos($config);

    $qry = $conn->query("
        SELECT *
        FROM lista_pedidos
        WHERE status = 0
        ORDER BY data_criacao DESC
        LIMIT 80
    ");

    if ($qry && $qry->num_rows > 0) {
        escreveLog("Encontrados {$qry->num_rows} pedidos pendentes para verificação\n");

        while ($row = $qry->fetch_assoc()) {
            $order_id         = $row["id"];
            $metodo_pagamento = $row["metodo_pagamento"];
            $id_mp            = $row["id_mp"];

            // Separador
            escreveLog("\n-----------------------------");
            escreveLog("📦 Verificando pedido $order_id");

            if ($metodo_pagamento === 'Pay2M') {
                $token_pay2m = gerar_token_acesso("https://portal.pay2m.com.br", $config);
                if ($token_pay2m) {
                    verificaPedidoPay2m($id_mp, $order_id, $token_pay2m);
                }
            }
            if ($metodo_pagamento === 'Efipay') {
                $token_efi = efipay_token($config);
                if ($token_efi) {
                    verificaPedidoEfipay($id_mp, $order_id, $token_efi, $config);
                }
            }

            usleep(500000); // 0.5s
        }
    } else {
        escreveLog("Nenhum pedido pendente encontrado");
    }
}

// === Execução principal ===
// Detecta se foi chamado via AJAX
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Atualiza modo seguro se for AJAX
if ($is_ajax) {
    $safe_mode = true;
}

if ($is_ajax) {
    // Para chamadas AJAX, reduz os logs para melhor performance
    escreveLog("=== VERIFICAÇÃO INICIADA ===");
} else {
    escreveLog("=== INÍCIO DA VERIFICAÇÃO ===");
}

verificaStatusPedidos($config);

escreveLog("=== VERIFICAÇÃO CONCLUÍDA ===");

// Sistema de status em arquivo removido para produção
