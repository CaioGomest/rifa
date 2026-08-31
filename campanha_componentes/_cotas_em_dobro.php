<?php
// Aviso "Cotas em Dobro".
// Espera em escopo: $campanhas[0] (habilitar_cotas_em_dobro, titulo_cotas_dobro, subtitulo_cotas_dobro).
// $cotas_dobro_wrapper_classe (classes do <div> externo) é opcional.
if (!isset($cotas_dobro_wrapper_classe)) {
  $cotas_dobro_wrapper_classe = 'secao-compra mb-6';
}
?>
<?php if ($campanhas[0]['habilitar_cotas_em_dobro'] == '1'): ?>
  <div class="<?php echo $cotas_dobro_wrapper_classe; ?>">
    <div style="display: flex;justify-content: center;padding: 10px;"
      class=" bg-yellow-600 text-white rounded-lg flex items-center gap-2">
      <span class="text-3xl" style="padding: 0px 5px 0px 10px;">🎉</span>
      <div>
        <p class="font-bold">
          <?php echo !empty($campanhas[0]['titulo_cotas_dobro']) ? $campanhas[0]['titulo_cotas_dobro'] : 'COTAS EM DOBRO ATIVADAS!'; ?>
        </p>
        <p class="text-md">
          <?php echo !empty($campanhas[0]['subtitulo_cotas_dobro']) ? $campanhas[0]['subtitulo_cotas_dobro'] : 'Aproveite! Todas as cotas estão valendo em dobro.'; ?>
        </p>
      </div>
    </div>
  </div>
<?php endif; ?>
