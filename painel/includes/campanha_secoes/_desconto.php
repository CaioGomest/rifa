<?php
/** Seção "Desconto". Espera $campanha (array). */
$pacotes_promocionais = !empty($campanha['pacote_promocional']) ? (json_decode($campanha['pacote_promocional'], true) ?: []) : [];
$pacotes_exclusivos    = !empty($campanha['pacotes_exclusivos'])   ? (json_decode($campanha['pacotes_exclusivos'], true) ?: [])   : [];
?>
<div class="ce-card space-y-2">
    <h2 class="ce-secao-titulo"><span class="ce-secao-icone">💸</span> Desconto</h2>

    <div class="ce-toggle-row border-b border-gray-100 dark:border-gray-700">
        <span class="ce-label mb-0">Habilitar pacote padrão</span>
        <label class="ce-toggle">
            <input type="checkbox" name="habilitar_pacote_padrao" value="1" <?= !empty($campanha['habilitar_pacote_padrao']) ? 'checked' : '' ?>>
            <div class="ce-toggle-bg"><div class="ce-toggle-handle"></div></div>
        </label>
    </div>
    <div class="ce-toggle-row border-b border-gray-100 dark:border-gray-700">
        <span class="ce-label mb-0">Habilitar adição rápida</span>
        <label class="ce-toggle">
            <input type="checkbox" name="habilitar_adicao_rapida" value="1" <?= !empty($campanha['habilitar_adicao_rapida']) ? 'checked' : '' ?>>
            <div class="ce-toggle-bg"><div class="ce-toggle-handle"></div></div>
        </label>
    </div>
    <div class="ce-toggle-row border-b border-gray-100 dark:border-gray-700">
        <span class="ce-label mb-0">Habilitar desconto acumulativo</span>
        <label class="ce-toggle">
            <input type="checkbox" name="habilitar_desconto_acumulativo" value="1" <?= !empty($campanha['habilitar_desconto_acumulativo']) ? 'checked' : '' ?>>
            <div class="ce-toggle-bg"><div class="ce-toggle-handle"></div></div>
        </label>
    </div>

    <!-- Pacote Promocional -->
    <div class="pt-4">
        <div class="ce-toggle-row">
            <span class="font-medium">Pacote promocional</span>
            <label class="ce-toggle">
                <input type="checkbox" id="habilitar_pacote_promocional" name="habilitar_pacote_promocional" value="1"
                    onchange="document.getElementById('bloco_pacote_promocional').classList.toggle('hidden', !this.checked)"
                    <?= !empty($campanha['habilitar_pacote_promocional']) ? 'checked' : '' ?>>
                <div class="ce-toggle-bg"><div class="ce-toggle-handle"></div></div>
            </label>
        </div>
        <div id="bloco_pacote_promocional" class="<?= empty($campanha['habilitar_pacote_promocional']) ? 'hidden' : '' ?>">
            <div id="descontos-container" class="space-y-3">
                <?php foreach ($pacotes_promocionais as $p): ?>
                    <div class="ce-linha-dinamica">
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                            <div>
                                <label class="ce-label">Valor do bilhete</label>
                                <input type="number" step="0.01" name="valor_bilhete_promocional[]" value="<?= htmlspecialchars($p['valor_bilhete'] ?? '') ?>" class="ce-input" onkeyup="calcularValorPacotePromocional(this)">
                            </div>
                            <div>
                                <label class="ce-label">Qtd. números</label>
                                <input type="number" name="quantidade_desconto_promocional[]" value="<?= htmlspecialchars($p['quantidade_numeros'] ?? '') ?>" class="ce-input" onkeyup="calcularValorPacotePromocional(this)">
                            </div>
                            <div>
                                <label class="ce-label">Valor do pacote</label>
                                <input type="text" name="valor_desconto_promocional[]" value="<?= htmlspecialchars($p['valor_pacote'] ?? '') ?>" class="ce-input" readonly>
                            </div>
                            <div>
                                <label class="ce-label">Benefício</label>
                                <select name="beneficio_tipo_promocional[]" class="ce-input">
                                    <?php $bt = $p['beneficio_tipo'] ?? ''; ?>
                                    <option value="" <?= $bt === '' ? 'selected' : '' ?>>Nenhum</option>
                                    <option value="roleta" <?= $bt === 'roleta' ? 'selected' : '' ?>>Roleta</option>
                                    <option value="raspadinha" <?= $bt === 'raspadinha' ? 'selected' : '' ?>>Raspadinha</option>
                                </select>
                            </div>
                            <div>
                                <label class="ce-label">Qtd. benefício</label>
                                <input type="number" min="0" name="beneficio_quantidade_promocional[]" value="<?= (int)($p['beneficio_quantidade'] ?? 0) ?>" class="ce-input">
                            </div>
                        </div>
                        <button type="button" class="ce-btn-perigo mt-3" onclick="this.closest('.ce-linha-dinamica').remove(); atualizarPreview();">Remover pacote</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" onclick="adicionarPacotePromocional()" class="ce-btn ce-btn-secondary mt-3">+ Adicionar pacote promocional</button>
        </div>
    </div>

    <!-- Pacote Exclusivo -->
    <div class="pt-4">
        <div class="ce-toggle-row">
            <span class="font-medium">Pacote exclusivo <span class="text-xs text-gray-500">(oferta por tempo limitado)</span></span>
            <label class="ce-toggle">
                <input type="checkbox" id="habilita_pacote_promocional_exclusivo" name="habilita_pacote_promocional_exclusivo" value="1"
                    onchange="document.getElementById('bloco_pacote_exclusivo').classList.toggle('hidden', !this.checked)"
                    <?= !empty($campanha['habilita_pacote_promocional_exclusivo']) ? 'checked' : '' ?>>
                <div class="ce-toggle-bg"><div class="ce-toggle-handle"></div></div>
            </label>
        </div>
        <div id="bloco_pacote_exclusivo" class="<?= empty($campanha['habilita_pacote_promocional_exclusivo']) ? 'hidden' : '' ?>">
            <div id="exclusivos-container" class="space-y-3">
                <?php foreach ($pacotes_exclusivos as $p): ?>
                    <div class="ce-linha-dinamica">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div>
                                <label class="ce-label">Valor do bilhete</label>
                                <input type="text" name="valor_bilhete_exclusivo[]" value="<?= isset($p['valor_bilhete']) ? number_format($p['valor_bilhete'], 2, ',', '.') : '' ?>" class="ce-input" oninput="formatPrice(this)" onkeyup="calcularValorPacoteExclusivo(this)">
                            </div>
                            <div>
                                <label class="ce-label">Qtd. números</label>
                                <input type="text" name="quantidade_desconto_exclusivo[]" value="<?= isset($p['quantidade_numeros']) ? number_format($p['quantidade_numeros'], 0, ',', '.') : '' ?>" class="ce-input" oninput="formatNumber(this)" onkeyup="calcularValorPacoteExclusivo(this)">
                            </div>
                            <div>
                                <label class="ce-label">Valor do pacote</label>
                                <input type="text" name="valor_desconto_exclusivo[]" value="<?= isset($p['valor_pacote']) ? number_format($p['valor_pacote'], 2, ',', '.') : '' ?>" class="ce-input" readonly>
                            </div>
                            <div>
                                <label class="ce-label">Código</label>
                                <input type="text" name="codigo_desconto_exclusivo[]" value="<?= htmlspecialchars($p['codigo_pacote'] ?? '') ?>" class="ce-input">
                            </div>
                        </div>
                        <button type="button" class="ce-btn-perigo mt-3" onclick="this.closest('.ce-linha-dinamica').remove(); atualizarPreview();">Remover pacote</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" onclick="adicionarPacoteExclusivo()" class="ce-btn ce-btn-secondary mt-3">+ Adicionar pacote exclusivo</button>
        </div>
    </div>
</div>
