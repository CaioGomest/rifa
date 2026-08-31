<?php
// relatorio_quantidades_jogos.php
// Retorna dados de uma campanha: total de números, vendidos (pagos) e prêmios distribuídos (roleta e raspadinha)
header('Content-Type: application/json');
require_once 'conexao.php';
require_once 'functions/functions_jogos.php';

$campanha_id = isset($_GET['campanha_id']) ? intval($_GET['campanha_id']) : 0;
if ($campanha_id <= 0) {
    echo json_encode(['error' => 'campanha_id inválido']);
    exit;
}

// CORRIGIDO (2026-08-25): esta consulta (total/vendidos/prêmios distribuídos)
// estava duplicada aqui e em registrar_resultado_jogo.php — agora as duas usam
// a mesma função compartilhada.
$limiteRoleta = obtemLimitePremiosCampanha($conn, $campanha_id, 'roleta');
$limiteRaspadinha = obtemLimitePremiosCampanha($conn, $campanha_id, 'raspadinha');

echo json_encode([
    // Para compatibilidade com o front, usamos as chaves 'total' e 'pagos'
    'total' => $limiteRoleta['total_numeros'],
    'pagos' => $limiteRoleta['vendidos'],
    'premios_roleta' => $limiteRoleta['premios_distribuidos'],
    'premios_raspadinha' => $limiteRaspadinha['premios_distribuidos']
]);