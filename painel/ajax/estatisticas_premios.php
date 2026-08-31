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

require_once('../../conexao.php');

header('Content-Type: application/json');

try {
    $sql = "SELECT id, campanha_id, jogos FROM lista_pedidos WHERE jogos IS NOT NULL AND jogos != ''";
    $res = mysqli_query($conn, $sql);
    if (!$res) throw new Exception('Erro na consulta: ' . mysqli_error($conn));

    $stats = []; // campanha_id => [ premio_nome => count ]

    while ($row = mysqli_fetch_assoc($res)) {
        $campanha_id = intval($row['campanha_id']);
        $jogos_json = $row['jogos'];
        $jogos = json_decode($jogos_json, true);
        if (!is_array($jogos)) continue;

        foreach (['roleta','raspadinha'] as $tipo) {
            // CORRIGIDO (2026-08-25): faltava o nível 'jogos' (estrutura real é
            // {"jogos": {"roleta": {...}}}), então este contador nunca encontrava
            // nada e ficava sempre zerado no painel.
            if (!isset($jogos['jogos'][$tipo]['resultados']) || !is_array($jogos['jogos'][$tipo]['resultados'])) continue;
            foreach ($jogos['jogos'][$tipo]['resultados'] as $resItem) {
                if (!is_array($resItem)) continue;
                if (!isset($resItem['tipo']) || $resItem['tipo'] !== 'premio') continue;
                $nome = isset($resItem['nome']) ? (string)$resItem['nome'] : '';
                if ($nome === '') continue;
                if (!isset($stats[$campanha_id])) $stats[$campanha_id] = [];
                if (!isset($stats[$campanha_id][$nome])) $stats[$campanha_id][$nome] = 0;
                $stats[$campanha_id][$nome]++;
            }
        }
    }

    echo json_encode(['success' => true, 'stats' => $stats]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
