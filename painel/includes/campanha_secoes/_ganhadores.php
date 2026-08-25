<?php
/** Seção "Ganhadores". Espera $campanha (array). */
?>
<div class="ce-card">
    <h2 class="ce-secao-titulo"><span class="ce-secao-icone">🎉</span> Ganhadores</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="numero_sorteio" class="ce-label">Número sorteado</label>
            <input type="text" id="numero_sorteio" name="numero_sorteio" class="ce-input"
                value="<?= htmlspecialchars($campanha['numero_sorteio'] ?? '') ?>" placeholder="Ex: 000123">
            <p class="ce-help">Junto com o telefone abaixo, controla o bloco "ganhador do sorteio" exibido na página pública.</p>
        </div>
        <div>
            <label for="vencedor_sorteio" class="ce-label">Telefone do ganhador</label>
            <input type="text" id="vencedor_sorteio" name="vencedor_sorteio" class="ce-input"
                value="<?= htmlspecialchars($campanha['vencedor_sorteio'] ?? '') ?>" placeholder="Ex: 11999999999">
        </div>
    </div>
</div>
