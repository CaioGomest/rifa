<?php
/** Seção "Roletas e Raspadinhas". Espera $campanha (array). */
$itens_roleta      = !empty($campanha['itens_roleta'])      ? (json_decode($campanha['itens_roleta'], true) ?: [])      : [];
$itens_raspadinha  = !empty($campanha['itens_raspadinha'])  ? (json_decode($campanha['itens_raspadinha'], true) ?: [])  : [];
?>
<div class="ce-card space-y-6">
    <h2 class="ce-secao-titulo"><span class="ce-secao-icone">🎰</span> Roletas e Raspadinhas</h2>

    <!-- Roleta -->
    <div>
        <div class="ce-toggle-row">
            <span class="font-medium">🎰 Habilitar roleta</span>
            <label class="ce-toggle">
                <input type="checkbox" id="habilitar_roleta" name="habilitar_roleta" value="1"
                    onchange="document.getElementById('bloco_roleta').classList.toggle('hidden', !this.checked)"
                    <?= !empty($campanha['habilitar_roleta']) ? 'checked' : '' ?>>
                <div class="ce-toggle-bg"><div class="ce-toggle-handle"></div></div>
            </label>
        </div>
        <div id="bloco_roleta" class="space-y-4 <?= empty($campanha['habilitar_roleta']) ? 'hidden' : '' ?>">
            <div>
                <label class="ce-label">Título</label>
                <input type="text" name="titulo_roleta" class="ce-input" value="<?= htmlspecialchars($campanha['titulo_roleta'] ?? '🎰 Roleta da Sorte') ?>">
            </div>
            <div>
                <label class="ce-label">Descrição</label>
                <textarea name="descricao_roleta" rows="2" class="ce-input"><?= htmlspecialchars($campanha['descricao_roleta'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="ce-label">Itens da roleta</label>
                <div id="itens_roleta_container" class="space-y-3">
                    <?php foreach ($itens_roleta as $item): ?>
                        <div class="ce-linha-dinamica">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="ce-label">Nome do item</label>
                                    <input type="text" name="nome_item_roleta[]" value="<?= htmlspecialchars($item['nome'] ?? '') ?>" class="ce-input" placeholder="Ex: R$ 50,00">
                                </div>
                                <div>
                                    <label class="ce-label">Quantidade disponível</label>
                                    <input type="number" name="quantidade_item_roleta[]" value="<?= (int)($item['quantidade'] ?? 0) ?>" min="0" class="ce-input">
                                </div>
                                <div>
                                    <label class="ce-label">Status</label>
                                    <select name="status_item_roleta[]" class="ce-input">
                                        <option value="disponivel" <?= ($item['status'] ?? '') === 'disponivel' ? 'selected' : '' ?>>Disponível</option>
                                        <option value="bloqueado" <?= ($item['status'] ?? '') === 'bloqueado' ? 'selected' : '' ?>>Bloqueado</option>
                                    </select>
                                </div>
                            </div>
                            <button type="button" class="ce-btn-perigo mt-3" onclick="this.closest('.ce-linha-dinamica').remove(); atualizarPreview();">Remover item</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" onclick="adicionarItemJogo('roleta')" class="ce-btn ce-btn-secondary mt-3">+ Adicionar item da roleta</button>
            </div>
        </div>
    </div>

    <!-- Raspadinha -->
    <div>
        <div class="ce-toggle-row">
            <span class="font-medium">🎫 Habilitar raspadinha</span>
            <label class="ce-toggle">
                <input type="checkbox" id="habilitar_raspadinha" name="habilitar_raspadinha" value="1"
                    onchange="document.getElementById('bloco_raspadinha').classList.toggle('hidden', !this.checked)"
                    <?= !empty($campanha['habilitar_raspadinha']) ? 'checked' : '' ?>>
                <div class="ce-toggle-bg"><div class="ce-toggle-handle"></div></div>
            </label>
        </div>
        <div id="bloco_raspadinha" class="space-y-4 <?= empty($campanha['habilitar_raspadinha']) ? 'hidden' : '' ?>">
            <div>
                <label class="ce-label">Título</label>
                <input type="text" name="titulo_raspadinha" class="ce-input" value="<?= htmlspecialchars($campanha['titulo_raspadinha'] ?? '🎫 Raspadinha da Sorte') ?>">
            </div>
            <div>
                <label class="ce-label">Descrição</label>
                <textarea name="descricao_raspadinha" rows="2" class="ce-input"><?= htmlspecialchars($campanha['descricao_raspadinha'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="ce-label">Itens da raspadinha</label>
                <div id="itens_raspadinha_container" class="space-y-3">
                    <?php foreach ($itens_raspadinha as $item): ?>
                        <div class="ce-linha-dinamica">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="ce-label">Nome do item</label>
                                    <input type="text" name="nome_item_raspadinha[]" value="<?= htmlspecialchars($item['nome'] ?? '') ?>" class="ce-input" placeholder="Ex: R$ 100,00">
                                </div>
                                <div>
                                    <label class="ce-label">Quantidade disponível</label>
                                    <input type="number" name="quantidade_item_raspadinha[]" value="<?= (int)($item['quantidade'] ?? 0) ?>" min="0" class="ce-input">
                                </div>
                                <div>
                                    <label class="ce-label">Status</label>
                                    <select name="status_item_raspadinha[]" class="ce-input">
                                        <option value="disponivel" <?= ($item['status'] ?? '') === 'disponivel' ? 'selected' : '' ?>>Disponível</option>
                                        <option value="bloqueado" <?= ($item['status'] ?? '') === 'bloqueado' ? 'selected' : '' ?>>Bloqueado</option>
                                    </select>
                                </div>
                            </div>
                            <button type="button" class="ce-btn-perigo mt-3" onclick="this.closest('.ce-linha-dinamica').remove(); atualizarPreview();">Remover item</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" onclick="adicionarItemJogo('raspadinha')" class="ce-btn ce-btn-secondary mt-3">+ Adicionar item da raspadinha</button>
            </div>
        </div>
    </div>
</div>
