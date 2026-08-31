<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['usuario']) || (int)($_SESSION['usuario']['usuario_tipo'] ?? 0) !== 1) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

require_once("../../conexao.php");
require_once("../../functions/functions_campanhas.php");

header('Content-Type: application/json');

$campanha_id = isset($_POST['campanha_id']) ? (int)$_POST['campanha_id'] : 0;
$cota_antiga = isset($_POST['cota_antiga']) ? (int)$_POST['cota_antiga'] : null;
$nova_cota = isset($_POST['nova_cota']) ? (int)$_POST['nova_cota'] : null;
$premio = isset($_POST['premio']) ? trim($_POST['premio']) : '';
$status = isset($_POST['status']) ? strtolower(trim($_POST['status'])) : null;

if ($campanha_id <= 0 || $cota_antiga === null || $nova_cota === null || $premio === '') {
    echo json_encode(['success' => false, 'message' => 'Parâmetros inválidos']);
    exit;
}

try {
    // Carrega campanha
    $sql = "SELECT quantidade_numeros, cotas_premiadas, premio_cotas_premiadas FROM campanhas WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $campanha_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Campanha não encontrada']);
        exit;
    }
    $campanha = $result->fetch_assoc();

    $qtd_total = (int)($campanha['quantidade_numeros'] ?? 0);
    if ($nova_cota < 1 || ($qtd_total > 0 && $nova_cota > $qtd_total)) {
        echo json_encode(['success' => false, 'message' => 'Cota fora do intervalo permitido']);
        exit;
    }

    // Monta lista de itens a partir do JSON (compatível com grupos)
    $dados = [];
    if (!empty($campanha['premio_cotas_premiadas'])) {
        $dados = json_decode($campanha['premio_cotas_premiadas'], true);
    }
    $itens = [];
    if (is_array($dados) && !empty($dados)) {
        if (isset($dados[0]) && is_array($dados[0]) && array_key_exists('cotas', $dados[0])) {
            // formato antigo: grupos (sem status por item)
            foreach ($dados as $grupo) {
                if (!isset($grupo['premio']) || !isset($grupo['cotas']) || !is_array($grupo['cotas'])) continue;
                foreach ($grupo['cotas'] as $c) { $itens[] = ['cota' => (int)$c, 'premio' => (string)$grupo['premio'], 'status' => 'disponivel']; }
            }
        } else {
            // formato novo: itens
            foreach ($dados as $item) {
                if (isset($item['cota']) && isset($item['premio'])) $itens[] = [
                    'cota' => (int)$item['cota'],
                    'premio' => (string)$item['premio'],
                    'status' => isset($item['status']) ? strtolower((string)$item['status']) : 'disponivel'
                ];
            }
        }
    }

    if (empty($itens)) {
        echo json_encode(['success' => false, 'message' => 'Não há itens para editar']);
        exit;
    }

    // Verifica duplicidade
    foreach ($itens as $i) {
        if ((int)$i['cota'] === $nova_cota && $nova_cota !== $cota_antiga) {
            echo json_encode(['success' => false, 'message' => 'Já existe um item com esta cota']);
            exit;
        }
    }

    $encontrou = false;
    foreach ($itens as &$item) {
        if ((int)$item['cota'] === (int)$cota_antiga) {
            $item['cota'] = $nova_cota;
            $item['premio'] = $premio;
            if ($status !== null && in_array($status, ['bloqueado','disponivel','imediato'], true)) {
                $item['status'] = $status;
            } elseif (!isset($item['status'])) {
                $item['status'] = 'disponivel';
            }
            $encontrou = true;
            break;
        }
    }
    unset($item);

    if (!$encontrou) {
        echo json_encode(['success' => false, 'message' => 'Cota antiga não encontrada']);
        exit;
    }

    // Persiste no banco no formato de itens (compatível com leitura no front)
    usort($itens, function($a,$b){ return $a['cota'] <=> $b['cota']; });
    $cotas = array_map(function($i){ return (int)$i['cota']; }, $itens);
    $cotas_str = implode(',', $cotas);
    $json_itens = json_encode($itens, JSON_UNESCAPED_UNICODE);

    $sqlU = "UPDATE campanhas SET cotas_premiadas = ?, premio_cotas_premiadas = ? WHERE id = ?";
    $stmtU = $conn->prepare($sqlU);
    $stmtU->bind_param("ssi", $cotas_str, $json_itens, $campanha_id);
    if (!$stmtU->execute()) {
        echo json_encode(['success' => false, 'message' => 'Erro ao salvar: ' . $stmtU->error]);
        exit;
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $e->getMessage()]);
}
?>

