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
$cota = isset($_POST['cota']) ? (int)$_POST['cota'] : null;

if ($campanha_id <= 0 || $cota === null) {
    echo json_encode(['success' => false, 'message' => 'Parâmetros inválidos']);
    exit;
}

try {
    $sql = "SELECT cotas_premiadas, premio_cotas_premiadas FROM campanhas WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $campanha_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) { echo json_encode(['success' => false, 'message' => 'Campanha não encontrada']); exit; }
    $campanha = $result->fetch_assoc();

    $dados = [];
    if (!empty($campanha['premio_cotas_premiadas'])) $dados = json_decode($campanha['premio_cotas_premiadas'], true);

    $itens = [];
    if (is_array($dados) && !empty($dados)) {
        if (isset($dados[0]) && is_array($dados[0]) && array_key_exists('cotas', $dados[0])) {
            foreach ($dados as $g) { if (!isset($g['premio']) || !is_array($g['cotas'])) continue; foreach ($g['cotas'] as $c) { $itens[] = ['cota' => (int)$c, 'premio' => (string)$g['premio'], 'status' => 'disponivel']; } }
        } else {
            foreach ($dados as $i) { if (isset($i['cota']) && isset($i['premio'])) $itens[] = ['cota' => (int)$i['cota'], 'premio' => (string)$i['premio'], 'status' => isset($i['status']) ? strtolower((string)$i['status']) : 'disponivel']; }
        }
    }

    if (empty($itens)) { echo json_encode(['success' => false, 'message' => 'Não há itens para excluir']); exit; }

    $novo_itens = [];
    $removido = false;
    foreach ($itens as $i) {
        if ((int)$i['cota'] === $cota) { $removido = true; continue; }
        $novo_itens[] = $i;
    }

    if (!$removido) { echo json_encode(['success' => false, 'message' => 'Cota não encontrada']); exit; }

    // Persiste como lista de itens
    usort($novo_itens, function($a,$b){ return $a['cota'] <=> $b['cota']; });
    $cotas = array_map(function($i){ return (int)$i['cota']; }, $novo_itens);
    $cotas_str = implode(',', $cotas);
    $json_itens = json_encode($novo_itens, JSON_UNESCAPED_UNICODE);

    $sqlU = "UPDATE campanhas SET cotas_premiadas = ?, premio_cotas_premiadas = ? WHERE id = ?";
    $stmtU = $conn->prepare($sqlU);
    $stmtU->bind_param("ssi", $cotas_str, $json_itens, $campanha_id);
    if (!$stmtU->execute()) { echo json_encode(['success' => false, 'message' => 'Erro ao salvar: ' . $stmtU->error]); exit; }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $e->getMessage()]);
}
?>

