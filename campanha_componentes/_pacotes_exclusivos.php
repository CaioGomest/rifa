<?php
// Banner "Oferta Exclusiva" + grid "Pacotes Exclusivos" (ativos via ?cx=, modo exclusivo).
// Espera em escopo: $campanhas[0] (habilita_pacote_promocional_exclusivo, pacotes_exclusivos,
// preco), $modo_exclusivo, $codigo_exclusivo.
// $pacotes_exclusivos_wrapper_classe (classes dos <div>s externos) é opcional.
if (!isset($pacotes_exclusivos_wrapper_classe)) {
  $pacotes_exclusivos_wrapper_classe = 'secao-compra mb-6';
}
?>
<?php if ($modo_exclusivo): ?>
  <div class="<?php echo $pacotes_exclusivos_wrapper_classe; ?>">
    <div class="bg-purple-100 dark:bg-purple-900 p-4 rounded-md">
      <p class="text-sm text-purple-800 dark:text-purple-200">
        <span class="font-bold">⭐ Oferta Exclusiva!</span><br>
        Compre com desconto: Condição especial de pacotes por tempo LIMITADO! Não perca essa oportunidade de
        aumentar suas chances de ganhar!
      </p>
    </div>
  </div>
<?php endif; ?>
<?php if ($campanhas[0]['habilita_pacote_promocional_exclusivo'] == '1' && $modo_exclusivo): ?>
  <div class="<?php echo $pacotes_exclusivos_wrapper_classe; ?>">
    <p class="text-sm font-medium text-black dark:text-white">Pacotes Exclusivos</p>
    <?php
    $pacotes_promocionais_exclusivos = $campanhas[0]['pacotes_exclusivos'];
    $pacotes_promocionais_exclusivos = json_decode($pacotes_promocionais_exclusivos, true);

    if (is_array($pacotes_promocionais_exclusivos) && !empty($pacotes_promocionais_exclusivos && $codigo_exclusivo != 0)) {
      $grid_cols = count($pacotes_promocionais_exclusivos) > 1 ? 'grid-cols-2' : 'grid-cols-1';
      echo '<div class="grid mt-2 text-center ' . $grid_cols . ' gap-2">';

      foreach ($pacotes_promocionais_exclusivos as $pacote) {
        if ($codigo_exclusivo == $pacote['codigo_pacote']) {
          $qtd = intval($pacote['quantidade_numeros']);
          $valor_original = $qtd * $campanhas[0]['preco'];
          $beneficio_tipo = isset($pacote['beneficio_tipo']) ? $pacote['beneficio_tipo'] : '';
          $beneficio_qtd = isset($pacote['beneficio_quantidade']) ? (int) $pacote['beneficio_quantidade'] : 0;
          $beneficio_html = '';
          if (!empty($beneficio_tipo) && $beneficio_qtd > 0) {
            $badge_start = "<div class='mt-2 flex justify-center'><span class='inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-yellow-300/20 dark:bg-yellow-500/20 text-yellow-100 dark:text-yellow-200 ring-1 ring-yellow-300/40 dark:ring-yellow-500/40'>";
            $badge_end = "</span></div>";
            if ($beneficio_tipo === 'roleta') {
              $beneficio_html = $badge_start . "<i class='fa-solid fa-coins'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Giros' : 'Giro') . $badge_end;
            } elseif ($beneficio_tipo === 'raspadinha') {
              $beneficio_html = $badge_start . "<i class='fa-solid fa-ticket'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Raspadinhas' : 'Raspadinha') . $badge_end;
            }
          }
          echo "<button onclick=\"alterarQuantidadePromocional(" . $qtd . ", " . $pacote['valor_pacote'] . ", false, '" . htmlspecialchars($beneficio_tipo ?? '', ENT_QUOTES) . "', " . ($beneficio_qtd ?? 0) . ")\" class='bg-purple-600 text-white py-2 rounded text-center'>
                        <span class='block text-lg font-bold'>$qtd números</span>
                        <span class='block text-red-300 text-sm mb-1 line-through'>R$ " . number_format($valor_original, 2, ',', '.') . "</span>
                        <span class='block text-green-300 text-lg font-bold'>R$ " . number_format($pacote['valor_pacote'], 2, ',', '.') . "</span>" .
            $beneficio_html .
            "</button>";
        }
      }
      echo '</div>';
    } else {
      echo "<p class='text-sm text-gray-400'>Nenhum pacote exclusivo disponível no momento.</p>";
    }
    ?>
  </div>
<?php endif; ?>
