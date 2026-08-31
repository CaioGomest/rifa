<?php
// Bloco "Top Compradores": resolve filtro de datas (hoje/ontem/último mês/personalizado,
// com fallback), busca o ranking e monta o HTML. Não renderiza nada se não houver dados
// (comportamento já usado por 3 dos 5 layouts — o header vazio que dois layouts mostravam
// sem dados embaixo era cosmeticamente quebrado, removido ao padronizar).
// Espera em escopo: $campanhas[0] (selecionar_top_ganhadores, filtro_periodo_top_ganhadores,
// quantidade_ranking, descricao_top_compradores), $conn, $id.
// $ranking_wrapper_classe (classes do <div> externo) e $ranking_card_interno (bool, se
// o conteúdo ganha um card de fundo extra — usado só pelo layout_e) são opcionais, com
// defaults abaixo caso o layout não os defina.
if (!isset($ranking_wrapper_classe)) {
  $ranking_wrapper_classe = 'w-full px-4 mb-2 secao-compra';
}
if (!isset($ranking_card_interno)) {
  $ranking_card_interno = false;
}

if ($campanhas[0]['selecionar_top_ganhadores'] == '1'):
  $filtro_periodo_top_ganhadores = json_decode($campanhas[0]['filtro_periodo_top_ganhadores'], true);
  if (!isset($filtro_periodo_top_ganhadores['filtro']))
    $filtro_periodo_top_ganhadores['filtro'] = 'ultimo_mes';

  // Se o filtro for 'ontem' e não houver resultados, usar 'ultimo_mes' como fallback
  if ($filtro_periodo_top_ganhadores['filtro'] == 'ontem') {
    $data_inicio = date('Y-m-d H:i:s', strtotime('-1 day'));
    $data_fim = $data_inicio;

    // Testar se há dados para ontem
    $stmt_teste_ontem = $conn->prepare("SELECT COUNT(*) as total FROM lista_pedidos WHERE campanha_id = ? AND status = 1 AND DATE(data_criacao) = DATE(?)");
    $stmt_teste_ontem->bind_param("is", $id, $data_inicio);
    $stmt_teste_ontem->execute();
    $result_teste = $stmt_teste_ontem->get_result();
    if ($result_teste) {
      $dados_ontem = $result_teste->fetch_assoc();
      if ($dados_ontem['total'] == 0) {
        // Se não há dados de ontem, usar último mês
        $filtro_periodo_top_ganhadores['filtro'] = 'ultimo_mes';
      }
    }
  }

  switch ($filtro_periodo_top_ganhadores['filtro']) {
    case 'hoje':
      $data_inicio = date('Y-m-d H:i:s');
      $data_fim = date('Y-m-d H:i:s');
      break;

    case 'ontem':
      $data_inicio = date('Y-m-d H:i:s', strtotime('-1 day'));
      $data_fim = $data_inicio; // ontem apenas
      break;

    case 'ultimo_mes':
      $data_inicio = date('Y-m-d H:i:s', strtotime('-30 days'));
      $data_fim = date('Y-m-d H:i:s');
      break;

    case 'personalizado':
      $data_inicio = explode(' até ', $filtro_periodo_top_ganhadores['valor'])[0];
      $data_fim = explode(' até ', $filtro_periodo_top_ganhadores['valor'])[1];
      break;
  }

  // Buscar top compradores da campanha
  $top_compradores = listaClientesTopCompradores($conn, $id, $data_inicio, $data_fim, $campanhas[0]['quantidade_ranking']);

  // Se não há resultados e o filtro é 'ontem', tentar com 'ultimo_mes'
  if (empty($top_compradores) && $filtro_periodo_top_ganhadores['filtro'] == 'ontem') {
    $data_inicio_fallback = date('Y-m-d H:i:s', strtotime('-30 days'));
    $data_fim_fallback = date('Y-m-d H:i:s');
    $top_compradores = listaClientesTopCompradores($conn, $id, $data_inicio_fallback, $data_fim_fallback, $campanhas[0]['quantidade_ranking']);

    if (!empty($top_compradores)) {
      $data_inicio = $data_inicio_fallback;
      $data_fim = $data_fim_fallback;
    }
  }

  if (!empty($top_compradores)):
    ?>
    <div class="<?php echo $ranking_wrapper_classe; ?>">
      <?php if ($ranking_card_interno): ?><div class="bg-white dark:bg-[#3F3F46] rounded-lg px-3 py-2"><?php endif; ?>
      <p class="text-sm font-medium text-black dark:text-white mb-2">🏆 Top Compradores</p>
      <div class="grid grid-cols-1 gap-2">
        <?php
        $posicao = 1;
        foreach ($top_compradores as $comprador):
          $medalha = '';
          if ($posicao == 1)
            $medalha = '🥇';
          else if ($posicao == 2)
            $medalha = '🥈';
          else if ($posicao == 3)
            $medalha = '🥉';
          ?>
          <div class="bg-gray-100 dark:bg-gray-600 p-3 rounded-lg flex items-center justify-between">
            <div class="flex items-center gap-2">
              <span class="text-yellow-400 font-bold"><?php echo $medalha; ?>#<?php echo $posicao++; ?></span>
              <span class="text-black dark:text-white"><?php echo htmlspecialchars($comprador['cliente_nome']); ?></span>
            </div>
            <div class="flex items-center gap-4">
              <div class="text-sm text-gray-400">
                R$ <?php echo number_format($comprador['valor_total'], 2, ',', '.'); ?>
              </div>
              <div class="text-green-400">
                <?php echo $comprador['total_comprado']; ?> cotas
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($campanhas[0]['descricao_top_compradores'])): ?>
        <p class="text-sm text-gray-400 mt-2">
          <?php echo $campanhas[0]['descricao_top_compradores']; ?>
        </p>
      <?php endif; ?>
      <?php if ($ranking_card_interno): ?></div><?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
