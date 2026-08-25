<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
header('Content-Type: application/json');
require_once '../../conexao.php';
require_once '../../functions/functions_campanhas.php';
require_once '../../functions/functions_pedidos.php';

function listar_cotas_premiadas_da_campanha($conn, $campanha_id) {
  $stmt = $conn->prepare("SELECT premio_cotas_premiadas FROM campanhas WHERE id = ? LIMIT 1");
  $stmt->bind_param("i", $campanha_id);
  $stmt->execute();
  $res = $stmt->get_result();
  $row = $res->fetch_assoc();
  if (!$row || empty($row['premio_cotas_premiadas'])) return [];
  $dados = json_decode($row['premio_cotas_premiadas'], true);
  if (!is_array($dados) || empty($dados)) return [];
  $cotas = [];
  if (isset($dados[0]) && is_array($dados[0]) && array_key_exists('cotas', $dados[0])) {
    foreach ($dados as $grupo) {
      if (!isset($grupo['cotas']) || !is_array($grupo['cotas'])) continue;
      foreach ($grupo['cotas'] as $c) {
        $cotas[] = (int)$c;
      }
    }
  } else {
    foreach ($dados as $item) {
      if (!isset($item['cota'])) continue;
      $cotas[] = (int)$item['cota'];
    }
  }
  $cotas = array_values(array_unique(array_filter($cotas, fn($v) => is_int($v) && $v > 0)));
  return $cotas;
}

function interpretaCotasPedido($valor) {
  if ($valor === null) return [];
  $valor = trim((string)$valor);
  if ($valor === '') return [];
  $arr = json_decode($valor, true);
  if (is_array($arr)) {
    return array_values(array_unique(array_map('intval', array_filter($arr, fn($v) => $v !== '' && is_numeric($v))))); 
  }
  $arr = array_map('trim', explode(',', $valor));
  return array_values(array_unique(array_map('intval', array_filter($arr, fn($v) => $v !== '' && is_numeric($v)))));
}

function serializaCotasPedido($arr) {
  $arr = array_values(array_unique(array_map('intval', array_filter($arr, fn($v) => is_numeric($v) && (int)$v > 0))));
  return empty($arr) ? null : implode(',', $arr);
}

if (empty($_SESSION['usuario']) || (int)($_SESSION['usuario']['usuario_adm_master'] ?? 0) !== 1) {
  http_response_code(403);
  echo json_encode(['success' => false, 'message' => 'Acesso restrito: apenas admin master']);
  exit;
}

$pedido_id = isset($_POST['pedido_id']) ? (int)$_POST['pedido_id'] : 0;
$campanha_id = isset($_POST['campanha_id']) ? (int)$_POST['campanha_id'] : 0;
$numero_atual = isset($_POST['numero_atual']) ? (int)$_POST['numero_atual'] : 0;
$novo_numero = isset($_POST['novo_numero']) ? (int)$_POST['novo_numero'] : 0;

if ($pedido_id <= 0 || $campanha_id <= 0 || $novo_numero <= 0 || $numero_atual <= 0) {
  echo json_encode(['success' => false, 'message' => 'Parâmetros inválidos']);
  exit;
}

// Busca pedido A
$stmt = $conn->prepare("SELECT numeros_pedido FROM lista_pedidos WHERE id = ? AND campanha_id = ? LIMIT 1");
$stmt->bind_param("ii", $pedido_id, $campanha_id);
$stmt->execute();
$res = $stmt->get_result();
$pedidoA = $res->fetch_assoc();
if (!$pedidoA) {
  echo json_encode(['success' => false, 'message' => 'Pedido não encontrado']);
  exit;
}
$numerosA = array_map('intval', array_filter(array_map('trim', explode(',', $pedidoA['numeros_pedido'] ?? ''))));

// Se já está com o número desejado
if (in_array($novo_numero, $numerosA, true) && $numero_atual === $novo_numero) {
  echo json_encode(['success' => true, 'message' => 'Sem alterações', 'numeros_pedido' => implode(',', $numerosA)]);
  exit;
}

// Evita duplicação: se novo_numero já existe no mesmo pedido (e não é o próprio numero_atual), bloqueia
if ($novo_numero !== $numero_atual && in_array($novo_numero, $numerosA, true)) {
  echo json_encode(['success' => false, 'message' => 'Número já está neste pedido']);
  exit;
}

// Verifica se novo_numero pertence a outro pedido B
$stmtB = $conn->prepare("SELECT id, numeros_pedido FROM lista_pedidos WHERE campanha_id = ? AND FIND_IN_SET(?, numeros_pedido) AND id <> ? LIMIT 1");
$stmtB->bind_param("iii", $campanha_id, $novo_numero, $pedido_id);
$stmtB->execute();
$resB = $stmtB->get_result();
$pedidoB = $resB->fetch_assoc();

// Pedido A: trocar numero_atual -> novo_numero
$trocouA = false;
foreach ($numerosA as $idx => $n) {
  if ($n === $numero_atual) {
    $numerosA[$idx] = $novo_numero;
    $trocouA = true;
    break;
  }
}
if (!$trocouA) {
  echo json_encode(['success' => false, 'message' => 'Número atual não pertence ao pedido']);
  exit;
}

// Se o novo número estava em outro pedido, alocar um disponível para B
if ($pedidoB) {
  $numerosDisponiveis = obterNumerosDisponiveis($conn, $campanha_id, 1);
  if (empty($numerosDisponiveis)) {
    echo json_encode(['success' => false, 'message' => 'Não há número disponível para realocar']);
    exit;
  }
  $numeroSubstituto = (int)$numerosDisponiveis[0];

  $numerosB = array_map('intval', array_filter(array_map('trim', explode(',', $pedidoB['numeros_pedido'] ?? ''))));
  $trocouB = false;
  foreach ($numerosB as $idx => $n) {
    if ($n === $novo_numero) {
      $numerosB[$idx] = $numeroSubstituto;
      $trocouB = true;
      break;
    }
  }
  if (!$trocouB) {
    echo json_encode(['success' => false, 'message' => 'Falha ao substituir no pedido do outro cliente']);
    exit;
  }

  // Salva pedido B
  $npB = implode(',', $numerosB);
  $updB = $conn->prepare("UPDATE lista_pedidos SET numeros_pedido = ? WHERE id = ?");
  $updB->bind_param("si", $npB, $pedidoB['id']);
  if (!$updB->execute()) {
    echo json_encode(['success' => false, 'message' => 'Erro ao salvar pedido do outro cliente']);
    exit;
  }
}

// Salva pedido A
$npA = implode(',', $numerosA);
$updA = $conn->prepare("UPDATE lista_pedidos SET numeros_pedido = ? WHERE id = ?");
$updA->bind_param("si", $npA, $pedido_id);
if (!$updA->execute()) {
  echo json_encode(['success' => false, 'message' => 'Erro ao salvar pedido']);
  exit;
}

// Atualiza cota_premiada coerente para A e B
$cotas_premiadas_campanha = listar_cotas_premiadas_da_campanha($conn, $campanha_id);

$stmtCpA = $conn->prepare("SELECT cota_premiada FROM lista_pedidos WHERE id = ? LIMIT 1");
$stmtCpA->bind_param("i", $pedido_id);
$stmtCpA->execute();
$cpResA = $stmtCpA->get_result()->fetch_assoc();
$cotasA = interpretaCotasPedido($cpResA['cota_premiada'] ?? '');
$cotasA = array_values(array_diff($cotasA, [$numero_atual]));
if (in_array($novo_numero, $cotas_premiadas_campanha, true)) $cotasA[] = $novo_numero;
$novoCpA = serializaCotasPedido($cotasA);
$updCpA = $conn->prepare("UPDATE lista_pedidos SET cota_premiada = ? WHERE id = ?");
$updCpA->bind_param("si", $novoCpA, $pedido_id);
$updCpA->execute();

if ($pedidoB) {
  $stmtCpB = $conn->prepare("SELECT cota_premiada FROM lista_pedidos WHERE id = ? LIMIT 1");
  $stmtCpB->bind_param("i", $pedidoB['id']);
  $stmtCpB->execute();
  $cpResB = $stmtCpB->get_result()->fetch_assoc();
  $cotasB = interpretaCotasPedido($cpResB['cota_premiada'] ?? '');
  $cotasB = array_values(array_diff($cotasB, [$novo_numero]));
  if (in_array($numeroSubstituto, $cotas_premiadas_campanha, true)) $cotasB[] = $numeroSubstituto;
  $novoCpB = serializaCotasPedido($cotasB);
  $updCpB = $conn->prepare("UPDATE lista_pedidos SET cota_premiada = ? WHERE id = ?");
  $updCpB->bind_param("si", $novoCpB, $pedidoB['id']);
  $updCpB->execute();
}

echo json_encode([
  'success' => true,
  'message' => 'Número trocado com sucesso',
  'numeros_pedido' => $npA,
  'realocado' => $pedidoB ? true : false
]);
exit;
