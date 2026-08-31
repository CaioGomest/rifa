<?php
// Card "Ganhadores" (nome + número sorteado), idêntico nos 5 layouts.
// Espera em escopo: $campanhas[0] (vencedor_sorteio, numero_sorteio, nome, data_sorteio),
// $cliente_ganhador (já resolvido por _busca_cliente_ganhador.php, incluído antes deste).
?>
<?php if (!empty($campanhas[0]['vencedor_sorteio']) && !empty($campanhas[0]['numero_sorteio'])): ?>
  <div class="w-full px-4 mb-2 secao-compra">
    <div class="flex items-center gap-2 mb-4">
      <span class="text-2xl">😊</span>
      <h3 class="text-lg font-semibold text-black dark:text-white">Ganhadores</h3>
      <span class="text-sm text-gray-500">Os sortudos!</span>
    </div>

    <div class="bg-white dark:bg-[#3F3F46] rounded-lg p-4 shadow-lg">
      <div class="flex items-start gap-4">
        <div class="w-16 h-16 bg-gray-200 dark:bg-gray-600 rounded-full flex items-center justify-center"><i
            class="fas fa-user text-2xl text-gray-400"></i>
        </div>

        <div class="flex-1">
          <h4 class="text-lg font-bold text-black dark:text-white mb-1">
            <?php echo htmlspecialchars($cliente_ganhador ? $cliente_ganhador['nome'] : $campanhas[0]['vencedor_sorteio']); ?>
          </h4>
          <p class="text-gray-600 dark:text-gray-300 mb-2">
            <?php echo htmlspecialchars($campanhas[0]['nome']); ?>
          </p>

          <div class="flex items-center gap-4 text-sm text-gray-500">
            <div class="flex items-center gap-1">
              <span class="text-green-500">★</span>
              <span>Título: <?php echo htmlspecialchars($campanhas[0]['numero_sorteio']); ?></span>
            </div>

            <?php if (!empty($campanhas[0]['data_sorteio'])): ?>
              <div class="flex items-center gap-1">
                <span class="text-green-500">📅</span>
                <span>Sorteado Em: <?php echo date('d/m/Y', strtotime($campanhas[0]['data_sorteio'])); ?></span>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
