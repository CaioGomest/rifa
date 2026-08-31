<?php
// Botões de Compartilhar (WhatsApp) + segundo botão (Grupo ou Regulamento).
// Espera em escopo: $modo_exclusivo, $config (habilitar_compartilhamento, habilitar_grupos,
// link_grupo), $campanhas[0] (url_regulamento, quando aplicável).
// $compartilhamento_wrapper_classe (classes do <div> externo), $compartilhamento_cor
// (cor de destaque dos botões), $compartilhamento_cor_texto ('white' ou 'black', cor do
// texto sobre a cor de destaque), $compartilhamento_segundo_botao ('grupo' ou 'regulamento').
if (!isset($compartilhamento_wrapper_classe)) {
  $compartilhamento_wrapper_classe = 'flex justify-center sm:justify-start gap-1 sm:gap-2 my-2 px-2 sm:px-0 secao-compra';
}
if (!isset($compartilhamento_segundo_botao)) {
  $compartilhamento_segundo_botao = 'grupo';
}
$classe_texto = $compartilhamento_cor_texto === 'black' ? 'text-black' : 'text-white';
$classe_icone_bg = $compartilhamento_cor_texto === 'black' ? 'bg-black' : 'bg-white';
?>
<div class="<?php echo $compartilhamento_wrapper_classe; ?>">
  <?php if (!$modo_exclusivo && $config['habilitar_compartilhamento'] == '1'): ?>
    <button onclick="compartilharCampanha()"
      class="flex-1 sm:flex-none sm:w-[35%] md:w-[30%] <?php echo $classe_texto; ?> py-1.5 rounded-lg flex items-center justify-center gap-1 sm:gap-2"
      style="background-color: <?php echo $compartilhamento_cor; ?>;">
      <i class="fas fa-share text-xs sm:text-sm"></i>
      <span class="text-[11px] sm:text-sm whitespace-nowrap">Compartilhar</span>
    </button>
  <?php endif; ?>

  <?php if ($compartilhamento_segundo_botao === 'regulamento'): ?>
    <?php if (!empty($campanhas[0]['url_regulamento'])): ?>
      <a href="<?php echo $campanhas[0]['url_regulamento']; ?>" target="_blank"
        class="flex-1 sm:flex-none sm:w-[35%] md:w-[30%]">
        <div class="cursor-pointer bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 rounded-lg py-1.5 px-2 flex items-center justify-center">
          <span class="text-black dark:text-white text-[12px] sm:text-sm font-medium">Regulamento</span>
        </div>
      </a>
    <?php endif; ?>
  <?php else: ?>
    <?php if ($config['habilitar_grupos'] == '1'): ?>
      <a href="<?php echo $config['link_grupo']; ?>" target="_blank"
        class="flex-1 sm:flex-none sm:w-[35%] md:w-[30%]">
        <div class="cursor-pointer rounded-lg py-1.5 px-2 flex items-center justify-center"
          style="background-color: <?php echo $compartilhamento_cor; ?>;">
          <div class="<?php echo $classe_icone_bg; ?> rounded-full p-0.5 sm:p-1 mr-1 sm:mr-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" style="color: <?php echo $compartilhamento_cor; ?>;" fill="none" viewBox="0 0 24 24"
              stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z" />
            </svg>
          </div>
          <span class="<?php echo $classe_texto; ?> font-medium text-[11px] sm:text-sm whitespace-nowrap">Entrar no Grupo</span>
        </div>
      </a>
    <?php endif; ?>
  <?php endif; ?>
</div>
