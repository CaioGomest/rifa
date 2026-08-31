<?php
// Busca o cliente vencedor do sorteio (usado pelo banner "Campanha Encerrada!" e pelo
// card "Ganhadores" no mesmo layout) — 1 query por página em vez de 2 cópias por arquivo.
// Espera em escopo: $campanhas[0] (vencedor_sorteio, numero_sorteio), $conn.
// Define: $cliente_ganhador.
if (!empty($campanhas[0]['vencedor_sorteio']) && !empty($campanhas[0]['numero_sorteio'])) {
  $sql_cliente = "SELECT id, nome, email, telefone FROM clientes WHERE telefone = ?";
  $stmt_cliente = $conn->prepare($sql_cliente);
  $stmt_cliente->bind_param("s", $campanhas[0]['vencedor_sorteio']);
  $stmt_cliente->execute();
  $result_cliente = $stmt_cliente->get_result();
  $cliente_ganhador = $result_cliente->num_rows > 0 ? $result_cliente->fetch_assoc() : null;
} else {
  $cliente_ganhador = null;
}
