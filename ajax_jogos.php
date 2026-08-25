<?php
// Endpoint unificado para jogos (roleta e raspadinha)
// Ações suportadas (parâmetro 'acao'):
//  - saldo_itens  (GET)  : pedido_id, tipo, token
//  - consumir     (POST) : pedido_id, tipo, token
//  - registrar    (POST) : pedido_id, tipo, token, resultado (JSON string)
//  - premios      (GET)  : pedido_id
//  - resgatar     (POST) : pedido_id, token, nome

require_once('conexao.php');
require_once('functions/functions_pedidos.php');
require_once('functions/functions_campanhas.php');
require_once('functions/functions_sorteio.php');

header('Content-Type: application/json; charset=utf-8');

// Lê ação
$acao = isset($_REQUEST['acao']) ? trim($_REQUEST['acao']) : '';

function resposta($ok, $dados = null, $mensagem = '') {
    $out = ['sucesso' => $ok];
    if ($dados !== null) $out['dados'] = $dados;
    if ($mensagem !== '') $out['mensagem'] = $mensagem;
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$acao) resposta(false, null, 'Ação não informada');

// Valida tipo de jogo
function validar_tipo($t) {
    return ($t === 'roleta' || $t === 'raspadinha');
}

try {
    if ($acao === 'saldo_itens') {
        $pedido_id = isset($_GET['pedido_id']) ? intval($_GET['pedido_id']) : 0;
        $tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
        $token = isset($_GET['token']) ? trim($_GET['token']) : '';
        if (!$pedido_id || !validar_tipo($tipo)) resposta(false, null, 'Parâmetros inválidos');

        // CORRIGIDO (2026-08-24): token era opcional — ver achado em
        // documentacao/PLANO_REFATORACAO_V2.md.
        if ($token === '') resposta(false, null, 'Token do pedido é obrigatório');
        $pedido = buscaPedidoPorToken($conn, $token);
        if (!$pedido || intval($pedido['id']) !== $pedido_id) resposta(false, null, 'Token inválido');

        // Saldo do pedido
        $dados = obterJogosDoPedido($conn, $pedido_id);
        $registro = $dados['jogos'][$tipo] ?? null;
        $saldo = 0; $comprados = 0;
        if ($registro) {
            if ($tipo === 'roleta') {
                $saldo = intval($registro['giros_restantes'] ?? 0);
                $comprados = intval($registro['giros_comprados'] ?? 0);
            } else {
                $saldo = intval($registro['cartelas_restantes'] ?? 0);
                $comprados = intval($registro['cartelas_compradas'] ?? 0);
            }
        }

        // Itens sempre da campanha atual
        $itens = [];
        $sql = "SELECT c.habilitar_roleta, c.habilitar_raspadinha, c.itens_roleta, c.itens_raspadinha
                FROM lista_pedidos p INNER JOIN campanhas c ON c.id = p.campanha_id WHERE p.id = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $pedido_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            if ($tipo === 'roleta' && $row['habilitar_roleta'] == '1') {
                $tmp = json_decode($row['itens_roleta'] ?? '[]', true);
                if (is_array($tmp)) $itens = $tmp;
            } elseif ($tipo === 'raspadinha' && $row['habilitar_raspadinha'] == '1') {
                $tmp = json_decode($row['itens_raspadinha'] ?? '[]', true);
                if (is_array($tmp)) $itens = $tmp;
            }
        }

        // Sanitiza itens
        $itens = array_values(array_map(function($i){
            $nome = isset($i['nome']) ? (string)$i['nome'] : '';
            $status = isset($i['status']) ? (string)$i['status'] : 'disponivel';
            $quantidade = isset($i['quantidade']) ? (int)$i['quantidade'] : 0;
            return [ 'nome' => $nome, 'status' => $status, 'quantidade' => $quantidade ];
        }, is_array($itens) ? $itens : []));

        resposta(true, ['itens' => $itens, 'saldo' => $saldo, 'comprados' => $comprados]);
    }

    if ($acao === 'consumir') {
        $pedido_id = isset($_POST['pedido_id']) ? intval($_POST['pedido_id']) : 0;
        $tipo = isset($_POST['tipo']) ? $_POST['tipo'] : '';
        $token = isset($_POST['token']) ? trim($_POST['token']) : '';
        if (!$pedido_id || !validar_tipo($tipo)) resposta(false, null, 'Parâmetros inválidos');

        // CORRIGIDO (2026-08-24): token era opcional — ver achado em
        // documentacao/PLANO_REFATORACAO_V2.md.
        if ($token === '') resposta(false, null, 'Token do pedido é obrigatório');
        $pedido = buscaPedidoPorToken($conn, $token);
        if (!$pedido || intval($pedido['id']) !== $pedido_id) resposta(false, null, 'Token inválido');
        if (intval($pedido['status']) !== 1) resposta(false, null, 'Pedido não está pago');

        $resp = consumirJogoDoPedido($conn, $pedido_id, $tipo);
        resposta($resp['success'] ?? false, $resp, $resp['message'] ?? '');
    }

    if ($acao === 'registrar') {
        $pedido_id = isset($_POST['pedido_id']) ? intval($_POST['pedido_id']) : 0;
        $tipo = isset($_POST['tipo']) ? $_POST['tipo'] : '';
        $token = isset($_POST['token']) ? trim($_POST['token']) : '';
        $resultadoJson = isset($_POST['resultado']) ? $_POST['resultado'] : '';
        if (!$pedido_id || !validar_tipo($tipo) || $resultadoJson === '') resposta(false, null, 'Parâmetros inválidos');

        // CORRIGIDO (2026-08-24): token era opcional — ver achado em
        // documentacao/PLANO_REFATORACAO_V2.md.
        if ($token === '') resposta(false, null, 'Token do pedido é obrigatório');
        $pedido = buscaPedidoPorToken($conn, $token);
        if (!$pedido || intval($pedido['id']) !== $pedido_id) resposta(false, null, 'Token inválido');
        if (intval($pedido['status']) !== 1) resposta(false, null, 'Pedido não está pago');

        $resultado = json_decode($resultadoJson, true);
        if (!is_array($resultado)) resposta(false, null, 'Resultado inválido');

        // Se é prêmio, tenta decrementar estoque da campanha antes de registrar
        if (isset($resultado['tipo']) && $resultado['tipo'] === 'premio' && !empty($resultado['nome'])) {
            // Determina campanha do pedido
            $sql_p = "SELECT campanha_id FROM lista_pedidos WHERE id = " . intval($pedido_id);
            $qr = mysqli_query($conn, $sql_p);
            if ($qr && mysqli_num_rows($qr) > 0) {
                $rowp = mysqli_fetch_assoc($qr);
                $campanha_id = $rowp['campanha_id'];

                // tenta decrementar (se existir a função)
                if (function_exists('decrementarQuantidadeItem')) {
                    $dec = decrementarQuantidadeItem($conn, $campanha_id, $tipo, $resultado['nome']);
                } else {
                    // fallback simples: assume sucesso (melhorar se necessário)
                    $dec = ['success' => true];
                }

                if (!($dec['success'] ?? false)) {
                    // não conseguiu decrementar: registra como derrota
                    $resultado['tipo'] = 'derrota';
                    $resultado['nome'] = $resultado['nome'] ?? '';
                    $resp = registrarResultadoJogo($conn, $pedido_id, $tipo, $resultado);
                    // envia aviso
                    $resp['warning'] = 'Item sem quantidade disponível; registrado como derrota';
                    resposta(true, $resp, 'Prêmio indisponível, registrado como derrota');
                } else {
                    // decremento ok, registra prêmio
                    $resp = registrarResultadoJogo($conn, $pedido_id, $tipo, $resultado);
                    resposta($resp['success'] ?? false, $resp, $resp['message'] ?? '');
                }
            } else {
                resposta(false, null, 'Pedido não encontrado para determinar campanha');
            }
        } else {
            // registro simples (derrota ou sem nome)
            $resp = registrarResultadoJogo($conn, $pedido_id, $tipo, $resultado);
            resposta($resp['success'] ?? false, $resp, $resp['message'] ?? '');
        }
    }

    if ($acao === 'premios') {
        $pedido_id = isset($_GET['pedido_id']) ? intval($_GET['pedido_id']) : 0;
        if (!$pedido_id) resposta(false, null, 'Parâmetros inválidos');

        $dados = obterJogosDoPedido($conn, $pedido_id);
        $premios = [];
        if (isset($dados['jogos']['roleta']['premios']) && is_array($dados['jogos']['roleta']['premios'])) $premios = array_merge($premios, $dados['jogos']['roleta']['premios']);
        if (isset($dados['jogos']['raspadinha']['premios']) && is_array($dados['jogos']['raspadinha']['premios'])) $premios = array_merge($premios, $dados['jogos']['raspadinha']['premios']);

        $premios = array_values(array_filter(array_map(function($p){
            if (is_array($p)) return ['nome' => isset($p['nome']) ? (string)$p['nome'] : '', 'resgatado' => !empty($p['resgatado'])];
            return ['nome' => (string)$p, 'resgatado' => false];
        }, $premios), function($p){ return $p['nome'] !== ''; }));

        resposta(true, $premios);
    }

    if ($acao === 'resgatar') {
        $pedido_id = isset($_POST['pedido_id']) ? intval($_POST['pedido_id']) : 0;
        $token = isset($_POST['token']) ? trim($_POST['token']) : '';
        $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
        if (!$pedido_id || $nome === '') resposta(false, null, 'Parâmetros inválidos');

        // CORRIGIDO (2026-08-24): token era opcional — ver achado em
        // documentacao/PLANO_REFATORACAO_V2.md.
        if ($token === '') resposta(false, null, 'Token do pedido é obrigatório');
        $pedido = buscaPedidoPorToken($conn, $token);
        if (!$pedido || intval($pedido['id']) !== $pedido_id) resposta(false, null, 'Token inválido');
        if (intval($pedido['status']) !== 1) resposta(false, null, 'Pedido não está pago');

        if (function_exists('marcarPremioResgatado')) {
            $r = marcarPremioResgatado($conn, $pedido_id, $nome);
            resposta($r['success'] ?? false, $r, $r['message'] ?? '');
        } else {
            // fallback: atualiza manualmente o JSON de prêmios
            $dados = obterJogosDoPedido($conn, $pedido_id);
            $alterou = false;
            foreach (['roleta','raspadinha'] as $t) {
                if (!empty($dados['jogos'][$t]['premios']) && is_array($dados['jogos'][$t]['premios'])) {
                    foreach ($dados['jogos'][$t]['premios'] as &$p) {
                        if ((is_array($p) && isset($p['nome']) && $p['nome'] === $nome) || ($p === $nome)) {
                            if (is_array($p)) $p['resgatado'] = true; else $p = ['nome' => $p, 'resgatado' => true];
                            $alterou = true; break 2;
                        }
                    }
                }
            }
            if ($alterou) {
                salvarJogosDoPedido($conn, $pedido_id, $dados);
                resposta(true, null, 'Prêmio marcado como resgatado');
            }
            resposta(false, null, 'Prêmio não encontrado');
        }
    }

    resposta(false, null, 'Ação não suportada');

} catch (Exception $e) {
    resposta(false, null, 'Erro interno: ' . $e->getMessage());
}

?>
