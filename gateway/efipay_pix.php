<?php
if (!defined('BASE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $base_path = dirname(dirname($_SERVER['PHP_SELF']));
    $base_path = $base_path === '/' ? '' : $base_path;
    define('BASE_URL', $protocol . $host . $base_path);
}

function registrar_debug_efipay($mensagem) {
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
    $arquivo = $dir . DIRECTORY_SEPARATOR . 'efipay_split.log';
    $san = preg_replace('/\b\d{11}\b/', '***cpf***', (string)$mensagem);
    $linha = '[' . date('Y-m-d H:i:s') . '] ' . $san . PHP_EOL;
    @file_put_contents($arquivo, $linha, FILE_APPEND);
    return;
}

function efipay_gera_pix($conn, $order_id, $amount, $client_name, $client_email, $order_expiration, $config) {
    try {
        if (!$order_id || !$amount || !$client_name) {
            throw new Exception("Parâmetros obrigatórios não fornecidos");
        }
        $amount = number_format((float)$amount, 2, '.', '');

        $cert_path = $config['efipay_certificado'] ?? '';
        $cert_pass = $config['efipay_certificado_senha'] ?? '';
        $client_id = $config['efipay_client_id'] ?? '';
        $client_secret = $config['efipay_client_secret'] ?? '';
        $pix_key = $config['efipay_chave_pix'] ?? '';
        $habilitar_split = (int)($config['habilitar_split_efipay'] ?? 0) === 1;
        $split_config_json = $config['efipay_split_config'] ?? null;
        $split_config_id = $config['efipay_split_config_id'] ?? null;

        if (!$cert_path || !$client_id || !$client_secret || !$pix_key) {
            throw new Exception("Configurações Efipay incompletas");
        }

        $base_url = 'https://pix.api.efipay.com.br';

        $token = efipay_obter_token($base_url, $client_id, $client_secret, $cert_path, $cert_pass);
        if (!$token) {
            throw new Exception("Falha ao obter token de acesso Efipay");
        }
        registrar_debug_efipay("Token obtido com escopos atualizados para split");

        $txid = bin2hex(random_bytes(16));
        $devedor = null;
        $stmtCliId = $conn->prepare("SELECT cliente_id FROM lista_pedidos WHERE id = ?");
        $stmtCliId->bind_param("i", $order_id);
        if ($stmtCliId->execute()) {
            $resCliId = $stmtCliId->get_result();
            if ($resCliId && $resCliId->num_rows > 0) {
                $rowCliId = $resCliId->fetch_assoc();
                $cid = (int)($rowCliId['cliente_id'] ?? 0);
                if ($cid > 0) {
                    $stmtDoc = $conn->prepare("SELECT cpf FROM clientes WHERE id = ?");
                    $stmtDoc->bind_param("i", $cid);
                    if ($stmtDoc->execute()) {
                        $resDoc = $stmtDoc->get_result();
                        if ($resDoc && $resDoc->num_rows > 0) {
                            $rowDoc = $resDoc->fetch_assoc();
                            $doc = preg_replace('/\D+/', '', (string)($rowDoc['cpf'] ?? ''));
                            if ($doc && strlen($doc) === 11) {
                                $devedor = ['cpf' => $doc, 'nome' => $client_name];
                            }
                        }
                    }
                }
            }
        }
        $body_cob = [
            'calendario' => ['expiracao' => $order_expiration * 60],
            'valor' => ['original' => $amount],
            'chave' => $pix_key,
            'solicitacaoPagador' => 'Pagamento do Pedido #' . $order_id
        ];
        if (is_array($devedor)) {
            $body_cob['devedor'] = $devedor;
        }

        $headers = [
            "Authorization: Bearer " . $token,
            "Content-Type: application/json"
        ];

        $abs_cert = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . $cert_path);
        $ext = strtolower(pathinfo($abs_cert, PATHINFO_EXTENSION));
        $cert_type = ($ext === 'pem') ? 'PEM' : 'P12';
        $ch = curl_init("$base_url/v2/cob/$txid");
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body_cob));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSLCERT, $abs_cert);
        curl_setopt($ch, CURLOPT_SSLCERTTYPE, $cert_type);
        if (!empty($cert_pass)) {
            curl_setopt($ch, CURLOPT_SSLCERTPASSWD, $cert_pass);
        }
        $resp_cob = curl_exec($ch);
        $erro_curl_cob = curl_error($ch);
        $http_cob = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_cob < 200 || $http_cob >= 300) {
            $detalhe = '';
            $body = is_string($resp_cob) ? trim($resp_cob) : '';
            if ($body !== '') {
                $json = json_decode($body, true);
                if (is_array($json)) {
                    $mensagem = $json['mensagem'] ?? ($json['error_description'] ?? ($json['erro'] ?? null));
                    $detalhe = $mensagem ? (string)$mensagem : substr($body, 0, 200);
                } else {
                    $detalhe = substr($body, 0, 200);
                }
            }
            if (!empty($erro_curl_cob)) {
                $detalhe = ($detalhe ? $detalhe . ' | ' : '') . 'cURL: ' . $erro_curl_cob;
            }
            if (function_exists('write_log')) {
                write_log("ERRO Efipay ao criar cobrança (HTTP $http_cob): " . $detalhe, "ERROR");
            } else {
                error_log("[Efipay] Erro ao criar cobrança (HTTP $http_cob): " . $detalhe);
            }
            throw new Exception('Erro ao criar cobrança Efipay (HTTP ' . $http_cob . '): ' . $detalhe);
        }

        $cob = json_decode($resp_cob, true);
        if (!$cob || !isset($cob['loc']['id'])) {
            throw new Exception('Cobrança inválida retornada pela Efipay');
        }
        registrar_debug_efipay("Cobrança criada com sucesso. TXID=$txid HTTP=$http_cob");

        if ($habilitar_split && is_string($split_config_json) && trim($split_config_json) !== '') {
            $split_data = json_decode($split_config_json, true);
            $repasses = [];
            if (is_array($split_data) && isset($split_data['recebedores']) && is_array($split_data['recebedores'])) {
                foreach ($split_data['recebedores'] as $rec) {
                    $conta_rec = isset($rec['conta']) ? preg_replace('/\D+/', '', (string)$rec['conta']) : '';
                    $cpf_rec = isset($rec['cpf']) ? preg_replace('/\D+/', '', (string)$rec['cpf']) : '';
                    if ($conta_rec === '' || $cpf_rec === '' || strlen($cpf_rec) !== 11) {
                        $conta_dbg = isset($rec['conta']) ? (string)$rec['conta'] : '';
                        $cpf_dbg = isset($rec['cpf']) ? (string)$rec['cpf'] : '';
                        registrar_debug_efipay("Repasses ignorado: conta/cpf inválidos. conta=" . $conta_dbg . " cpf=" . $cpf_dbg);
                        continue;
                    }
                    if (($split_data['tipo'] ?? 'percentual') === 'percentual' && isset($rec['percentual'])) {
                        $perc = floatval($rec['percentual']);
                        if ($perc > 0) {
                            $fav = ['conta' => $conta_rec, 'cpf' => $cpf_rec];
                            $repasses[] = ['tipo' => 'porcentagem', 'valor' => number_format($perc, 2, '.', ''), 'favorecido' => $fav];
                        }
                    } elseif (($split_data['tipo'] ?? '') === 'valor_fixo' && isset($rec['valor'])) {
                        $val = floatval($rec['valor']);
                        if ($val > 0) {
                            $fav = ['conta' => $conta_rec, 'cpf' => $cpf_rec];
                            $repasses[] = ['tipo' => 'valor', 'valor' => number_format($val, 2, '.', ''), 'favorecido' => $fav];
                        }
                    }
                }
            }
            registrar_debug_efipay("Split habilitado. Tipo=" . ($split_data['tipo'] ?? 'percentual') . " Modo=" . intval($split_data['modo'] ?? 2) . " Repasses=" . json_encode($repasses));
            if (!empty($repasses)) {
                $modo_taxa = intval($split_data['modo'] ?? 2);
                $split_id = is_string($split_config_id) && trim($split_config_id) !== '' ? trim($split_config_id) : null;
                if (!$split_id) {
                    $soma_percentual = 0.0;
                    foreach ($repasses as $r) {
                        if (($r['tipo'] ?? '') === 'porcentagem') {
                            $soma_percentual += floatval($r['valor']);
                        }
                    }
                    $minha_parte = null;
                    if (($split_data['tipo'] ?? 'percentual') === 'percentual') {
                        $restante = max(0.0, 100.0 - $soma_percentual);
                        $minha_parte = ['tipo' => 'porcentagem', 'valor' => number_format($restante, 2, '.', '')];
                    }
                    $body_split = [
                        'descricao' => 'Split Pix do Pedido #' . $order_id,
                        'lancamento' => ['imediato' => true],
                        'split' => [
                            'divisaoTarifa' => ($modo_taxa === 1 ? 'assumir_total' : 'proporcional'),
                            'repasses' => $repasses
                        ]
                    ];
                    if ($minha_parte) { $body_split['split']['minhaParte'] = $minha_parte; }
                    registrar_debug_efipay("Body split enviado: " . json_encode($body_split));
                    $chs = curl_init("$base_url/v2/gn/split/config");
                    curl_setopt($chs, CURLOPT_POST, 1);
                    curl_setopt($chs, CURLOPT_POSTFIELDS, json_encode($body_split));
                    curl_setopt($chs, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chs, CURLOPT_TIMEOUT, 15);
        curl_setopt($chs, CURLOPT_CONNECTTIMEOUT, 5);
                    curl_setopt($chs, CURLOPT_HTTPHEADER, $headers);
                    curl_setopt($chs, CURLOPT_SSLCERT, $abs_cert);
                    curl_setopt($chs, CURLOPT_SSLCERTTYPE, $cert_type);
                    if (!empty($cert_pass)) { curl_setopt($chs, CURLOPT_SSLCERTPASSWD, $cert_pass); }
                    $resp_split = curl_exec($chs);
                    $http_split = curl_getinfo($chs, CURLINFO_HTTP_CODE);
                    curl_close($chs);
                    registrar_debug_efipay("Configuração de split criada. HTTP=$http_split Resposta=" . (string)$resp_split);
                    if ($http_split >= 200 && $http_split < 300) {
                        $js = json_decode($resp_split, true);
                        $split_id = $js['id'] ?? ($js['splitConfigId'] ?? null);
                        if ($split_id) {
                            $stmtUpd = $conn->prepare("UPDATE configuracoes SET efipay_split_config_id = ? LIMIT 1");
                            if ($stmtUpd) { $stmtUpd->bind_param("s", $split_id); $stmtUpd->execute(); }
                            registrar_debug_efipay("SplitConfigId salvo no banco: $split_id");
                        }
                    }
                }
                if ($split_id) {
                    $chv = curl_init("$base_url/v2/gn/split/cob/$txid/vinculo/$split_id");
                    curl_setopt($chv, CURLOPT_CUSTOMREQUEST, 'PUT');
                    curl_setopt($chv, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chv, CURLOPT_TIMEOUT, 15);
        curl_setopt($chv, CURLOPT_CONNECTTIMEOUT, 5);
                    curl_setopt($chv, CURLOPT_HTTPHEADER, $headers);
                    curl_setopt($chv, CURLOPT_SSLCERT, $abs_cert);
                    curl_setopt($chv, CURLOPT_SSLCERTTYPE, $cert_type);
                    if (!empty($cert_pass)) { curl_setopt($chv, CURLOPT_SSLCERTPASSWD, $cert_pass); }
                    $resp_vinc = curl_exec($chv);
                    $http_vinc = curl_getinfo($chv, CURLINFO_HTTP_CODE);
                    curl_close($chv);
                    registrar_debug_efipay("Vínculo split à cobrança. TXID=$txid SplitConfigId=$split_id HTTP=$http_vinc Resposta=" . substr((string)$resp_vinc, 0, 300));
                    if ($http_vinc < 200 || $http_vinc >= 300) {
                        $det_vinc = '';
                        $body_v = is_string($resp_vinc) ? trim($resp_vinc) : '';
                        if ($body_v !== '') {
                            $json_v = json_decode($body_v, true);
                            if (is_array($json_v)) {
                                $mensagem_v = $json_v['mensagem'] ?? ($json_v['error_description'] ?? ($json_v['erro'] ?? null));
                                $det_vinc = $mensagem_v ? (string)$mensagem_v : substr($body_v, 0, 200);
                            } else {
                                $det_vinc = substr($body_v, 0, 200);
                            }
                        }
                        if (function_exists('write_log')) {
                            write_log("ERRO Efipay ao vincular split (HTTP $http_vinc): " . $det_vinc, "ERROR");
                        } else {
                            error_log("[Efipay] Erro ao vincular split (HTTP $http_vinc): " . $det_vinc);
                        }
                        // Fallback: se a configuração não for encontrada (404), tentar criar uma nova e vincular novamente
                        if ($http_vinc == 404 && strpos(strtolower($det_vinc), 'não encontrada') !== false) {
                            registrar_debug_efipay("SplitConfigId não encontrada. Recriando configuração e tentando novo vínculo.");
                            $minha_parte_fb = null;
                            if (($split_data['tipo'] ?? 'percentual') === 'percentual') {
                                $soma_percentual_fb = 0.0;
                                foreach ($repasses as $r) {
                                    if (($r['tipo'] ?? '') === 'porcentagem') {
                                        $soma_percentual_fb += floatval($r['valor']);
                                    }
                                }
                                $restante_fb = max(0.0, 100.0 - $soma_percentual_fb);
                                $minha_parte_fb = ['tipo' => 'porcentagem', 'valor' => number_format($restante_fb, 2, '.', '')];
                            }
                            $body_split_fb = [
                                'descricao' => 'Split Pix do Pedido #' . $order_id,
                                'lancamento' => ['imediato' => true],
                                'split' => [
                                    'divisaoTarifa' => ($modo_taxa === 1 ? 'assumir_total' : 'proporcional'),
                                    'repasses' => $repasses
                                ]
                            ];
                            if ($minha_parte_fb) { $body_split_fb['split']['minhaParte'] = $minha_parte_fb; }
                            $chsf = curl_init("$base_url/v2/gn/split/config");
                            curl_setopt($chsf, CURLOPT_POST, 1);
                            curl_setopt($chsf, CURLOPT_POSTFIELDS, json_encode($body_split_fb));
                            curl_setopt($chsf, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chsf, CURLOPT_TIMEOUT, 15);
        curl_setopt($chsf, CURLOPT_CONNECTTIMEOUT, 5);
                            curl_setopt($chsf, CURLOPT_HTTPHEADER, $headers);
                            curl_setopt($chsf, CURLOPT_SSLCERT, $abs_cert);
                            curl_setopt($chsf, CURLOPT_SSLCERTTYPE, $cert_type);
                            if (!empty($cert_pass)) { curl_setopt($chsf, CURLOPT_SSLCERTPASSWD, $cert_pass); }
                            $resp_split_fb = curl_exec($chsf);
                            $http_split_fb = curl_getinfo($chsf, CURLINFO_HTTP_CODE);
                            curl_close($chsf);
                            registrar_debug_efipay("Fallback: configuração de split recriada. HTTP=$http_split_fb Resposta=" . (string)$resp_split_fb);
                            if ($http_split_fb >= 200 && $http_split_fb < 300) {
                                $jsfb = json_decode($resp_split_fb, true);
                                $novo_split_id = $jsfb['id'] ?? ($jsfb['splitConfigId'] ?? ($jsfb['data']['id'] ?? null));
                                if ($novo_split_id) {
                                    $stmtUpdFb = $conn->prepare("UPDATE configuracoes SET efipay_split_config_id = ? LIMIT 1");
                                    if ($stmtUpdFb) { $stmtUpdFb->bind_param("s", $novo_split_id); $stmtUpdFb->execute(); }
                                    registrar_debug_efipay("Fallback: SplitConfigId salvo no banco: $novo_split_id");
                                    $chvf = curl_init("$base_url/v2/gn/split/cob/$txid/vinculo/$novo_split_id");
                                    curl_setopt($chvf, CURLOPT_CUSTOMREQUEST, 'PUT');
                                    curl_setopt($chvf, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chvf, CURLOPT_TIMEOUT, 15);
        curl_setopt($chvf, CURLOPT_CONNECTTIMEOUT, 5);
                                    curl_setopt($chvf, CURLOPT_HTTPHEADER, $headers);
                                    curl_setopt($chvf, CURLOPT_SSLCERT, $abs_cert);
                                    curl_setopt($chvf, CURLOPT_SSLCERTTYPE, $cert_type);
                                    if (!empty($cert_pass)) { curl_setopt($chvf, CURLOPT_SSLCERTPASSWD, $cert_pass); }
                                    $resp_vinc_fb = curl_exec($chvf);
                                    $http_vinc_fb = curl_getinfo($chvf, CURLINFO_HTTP_CODE);
                                    curl_close($chvf);
                                    registrar_debug_efipay("Fallback: vínculo com novo SplitConfigId. HTTP=$http_vinc_fb Resposta=" . substr((string)$resp_vinc_fb, 0, 300));
                                    if ($http_vinc_fb < 200 || $http_vinc_fb >= 300) {
                                        throw new Exception('Falha ao vincular split à cobrança após recriação (HTTP ' . $http_vinc_fb . '): ' . substr((string)$resp_vinc_fb, 0, 200));
                                    }
                                } else {
                                    throw new Exception('Configuração de split recriada mas sem ID no retorno.');
                                }
                            } else {
                                throw new Exception('Falha ao recriar configuração de split (HTTP ' . $http_split_fb . ')');
                            }
                        } else {
                            throw new Exception('Falha ao vincular split à cobrança (HTTP ' . $http_vinc . '): ' . $det_vinc);
                        }
                    }
                }
            }
        }

        $loc_id = $cob['loc']['id'];

        $chq = curl_init("$base_url/v2/loc/$loc_id/qrcode");
        curl_setopt($chq, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chq, CURLOPT_TIMEOUT, 15);
        curl_setopt($chq, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($chq, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($chq, CURLOPT_SSLCERT, $abs_cert);
        curl_setopt($chq, CURLOPT_SSLCERTTYPE, $cert_type);
        if (!empty($cert_pass)) {
            curl_setopt($chq, CURLOPT_SSLCERTPASSWD, $cert_pass);
        }
        $resp_qr = curl_exec($chq);
        $erro_curl_qr = curl_error($chq);
        $http_qr = curl_getinfo($chq, CURLINFO_HTTP_CODE);
        curl_close($chq);

        if ($http_qr < 200 || $http_qr >= 300) {
            $detalhe = '';
            $body = is_string($resp_qr) ? trim($resp_qr) : '';
            if ($body !== '') {
                $json = json_decode($body, true);
                if (is_array($json)) {
                    $mensagem = $json['mensagem'] ?? ($json['error_description'] ?? ($json['erro'] ?? null));
                    $detalhe = $mensagem ? (string)$mensagem : substr($body, 0, 200);
                } else {
                    $detalhe = substr($body, 0, 200);
                }
            }
            if (!empty($erro_curl_qr)) {
                $detalhe = ($detalhe ? $detalhe . ' | ' : '') . 'cURL: ' . $erro_curl_qr;
            }
            if (function_exists('write_log')) {
                write_log("ERRO Efipay ao obter QRCode (HTTP $http_qr): " . $detalhe, "ERROR");
            } else {
                error_log("[Efipay] Erro ao obter QRCode (HTTP $http_qr): " . $detalhe);
            }
            throw new Exception('Erro ao obter QR Code Efipay (HTTP ' . $http_qr . '): ' . $detalhe);
        }

        $qr = json_decode($resp_qr, true);
        $pix_code = $qr['qrcode'] ?? ($qr['pixCopiaECola'] ?? '');
        $qrcode_img = $qr['imagemQrcode'] ?? null;

        if (!$pix_code) {
            throw new Exception('Retorno de QRCode inválido');
        }

        $sql = "UPDATE lista_pedidos
                SET metodo_pagamento = 'Efipay',
                    codigo_pix = ?,
                    qrcode_pix = ?,
                    id_mp = ?,
                    expiracao_pedido = ?
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssii", $pix_code, $qrcode_img, $txid, $order_expiration, $order_id);
        if (!$stmt->execute()) {
            throw new Exception('Erro ao atualizar o banco de dados');
        }

        return [
            'success' => true,
            'order_id' => $order_id,
            'pix_code' => $pix_code,
            'txid' => $txid
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

function efipay_obter_token($base_url, $client_id, $client_secret, $cert_path, $cert_pass) {
    $credentials = base64_encode("$client_id:$client_secret");
    $headers = [
        "Authorization: Basic $credentials",
        "Content-Type: application/x-www-form-urlencoded"
    ];
    $body = http_build_query([
        "grant_type" => "client_credentials",
        "scope" => "cob.write cob.read payloadlocation.write payloadlocation.read pix.read webhook.write gn.split.write gn.split.read"
    ]);
    $abs_cert = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . $cert_path);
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
    $response = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($http >= 200 && $http < 300) {
        $data = json_decode($response, true);
        return $data['access_token'] ?? null;
    }
    return null;
}

