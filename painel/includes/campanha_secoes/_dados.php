<?php
/**
 * Seção "Dados" — informações gerais da campanha.
 * Espera $campanha (array) já definido pela página que faz o include.
 */
$data_sorteio_valor = !empty($campanha['data_sorteio']) ? date('Y-m-d\TH:i', strtotime($campanha['data_sorteio'])) : '';
?>
<div class="ce-card">
    <h2 class="ce-secao-titulo"><span class="ce-secao-icone">📋</span> Configurações Gerais</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="nome" class="ce-label">Nome <span class="text-red-500">*</span></label>
            <input type="text" id="nome" name="nome" required class="ce-input"
                value="<?= htmlspecialchars($campanha['nome'] ?? '') ?>">
            <span class="ce-erro" id="erro-nome">Este campo é obrigatório</span>
        </div>
        <div>
            <label for="subtitulo" class="ce-label">Subtítulo</label>
            <input type="text" id="subtitulo" name="subtitulo" class="ce-input"
                value="<?= htmlspecialchars($campanha['subtitulo'] ?? '') ?>">
        </div>
        <div class="md:col-span-2">
            <label for="descricao" class="ce-label">Descrição <span class="text-red-500">*</span></label>
            <textarea id="descricao" name="descricao" required rows="3" class="ce-input"><?= htmlspecialchars($campanha['descricao'] ?? '') ?></textarea>
            <span class="ce-erro" id="erro-descricao">Este campo é obrigatório</span>
        </div>
        <div>
            <label for="preco" class="ce-label">Preço da cota <span class="text-red-500">*</span></label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">R$</span>
                <input type="text" id="preco" name="preco" required class="ce-input pl-10"
                    value="<?= isset($campanha['preco']) ? number_format((float)$campanha['preco'], 2, ',', '.') : '' ?>"
                    oninput="formatPrice(this)">
            </div>
            <span class="ce-erro" id="erro-preco">Este campo é obrigatório</span>
        </div>
        <div>
            <label for="data_sorteio" class="ce-label">Data do sorteio</label>
            <input type="datetime-local" id="data_sorteio" name="data_sorteio" class="ce-input"
                value="<?= htmlspecialchars($data_sorteio_valor) ?>">
        </div>
        <div>
            <label for="tipo_sorteio" class="ce-label">Tipo de sorteio</label>
            <select id="tipo_sorteio" name="tipo_sorteio" required class="ce-input">
                <option value="0" <?= (($campanha['tipo_sorteio'] ?? '0') == 0) ? 'selected' : '' ?>>Automático</option>
                <option value="1" <?= (($campanha['tipo_sorteio'] ?? '0') == 1) ? 'selected' : '' ?>>Manual</option>
            </select>
        </div>
        <div>
            <label for="layout" class="ce-label">Layout</label>
            <select id="layout" name="layout" required class="ce-input">
                <?php foreach (['A', 'B', 'C', 'D', 'E'] as $i => $letra): ?>
                    <option value="<?= $i ?>" <?= (($campanha['layout'] ?? '0') == $i) ? 'selected' : '' ?>>Layout <?= $letra ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="status" class="ce-label">Status</label>
            <select id="status" name="status" required class="ce-input">
                <option value="1" <?= (($campanha['status'] ?? '1') == 1) ? 'selected' : '' ?>>Ativa</option>
                <option value="0" <?= (($campanha['status'] ?? '1') == 0) ? 'selected' : '' ?>>Inativa</option>
                <option value="2" <?= (($campanha['status'] ?? '1') == 2) ? 'selected' : '' ?>>Finalizada</option>
            </select>
        </div>
        <div>
            <label for="quantidade_numeros" class="ce-label">Quantidade de números <span class="text-red-500">*</span></label>
            <select id="quantidade_numeros" name="quantidade_numeros" required class="ce-input">
                <?php foreach ([100, 1000, 10000, 100000, 1000000] as $opcao): ?>
                    <option value="<?= $opcao ?>" <?= (($campanha['quantidade_numeros'] ?? '') == $opcao) ? 'selected' : '' ?>><?= number_format($opcao, 0, ',', '.') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="compra_minima" class="ce-label">Compra mínima <span class="text-red-500">*</span></label>
            <input type="text" id="compra_minima" name="compra_minima" required class="ce-input"
                value="<?= isset($campanha['compra_minima']) ? number_format((float)$campanha['compra_minima'], 0, ',', '.') : '' ?>"
                oninput="formatNumber(this)">
        </div>
        <div>
            <label for="compra_maxima" class="ce-label">Compra máxima <span class="text-red-500">*</span></label>
            <input type="text" id="compra_maxima" name="compra_maxima" required class="ce-input"
                value="<?= isset($campanha['compra_maxima']) ? number_format((float)$campanha['compra_maxima'], 0, ',', '.') : '' ?>"
                oninput="formatNumber(this)">
            <span class="ce-erro" id="erro-compra_maxima">Este campo é obrigatório</span>
        </div>
    </div>
</div>
