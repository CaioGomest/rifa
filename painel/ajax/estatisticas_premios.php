<?php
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
            if (!isset($jogos[$tipo]['resultados']) || !is_array($jogos[$tipo]['resultados'])) continue;
            foreach ($jogos[$tipo]['resultados'] as $resItem) {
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
