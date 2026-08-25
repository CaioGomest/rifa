<?php
/** Seção "Ranking de Compradores". Espera $campanha (array). */
$filtro_salvo = !empty($campanha['filtro_periodo_top_ganhadores']) ? json_decode($campanha['filtro_periodo_top_ganhadores'], true) : null;
$datas_personalizadas = ($filtro_salvo['filtro'] ?? '') === 'personalizado' ? explode(' até ', $filtro_salvo['valor'] ?? '') : ['', ''];
?>
<div class="ce-card space-y-4">
    <h2 class="ce-secao-titulo"><span class="ce-secao-icone">🏆</span> Ranking de Compradores</h2>

    <div class="ce-toggle-row">
        <span class="font-medium">Selecionar top ganhadores</span>
        <label class="ce-toggle">
            <input type="checkbox" id="selecionar_top_ganhadores" name="selecionar_top_ganhadores" value="1"
                onchange="document.getElementById('bloco_top_ganhadores').classList.toggle('hidden', !this.checked)"
                <?= !empty($campanha['selecionar_top_ganhadores']) ? 'checked' : '' ?>>
            <div class="ce-toggle-bg"><div class="ce-toggle-handle"></div></div>
        </label>
    </div>

    <div id="bloco_top_ganhadores" class="space-y-4 <?= empty($campanha['selecionar_top_ganhadores']) ? 'hidden' : '' ?>">
        <div>
            <label for="quantidade_ranking" class="ce-label">Quantidade no ranking (1 a 10)</label>
            <input type="text" id="quantidade_ranking" name="quantidade_ranking" class="ce-input" style="max-width:160px"
                value="<?= htmlspecialchars($campanha['quantidade_ranking'] ?? '') ?>">
        </div>
        <div>
            <label for="filtro_periodo_top_ganhadores" class="ce-label">Filtro de período</label>
            <select id="filtro_periodo_top_ganhadores" name="filtro_periodo_top_ganhadores" class="ce-input" style="max-width:260px"
                onchange="document.getElementById('bloco_datas_personalizadas').classList.toggle('hidden', JSON.parse(this.value).filtro !== 'personalizado')">
                <?php
                $opcoes_filtro = ['hoje' => 'Hoje', 'ontem' => 'Ontem', 'ultimo_mes' => 'Último mês', 'personalizado' => 'Personalizado'];
                foreach ($opcoes_filtro as $chave => $rotulo):
                    $selecionado = ($filtro_salvo['filtro'] ?? 'hoje') === $chave;
                    ?>
                    <option value='<?= json_encode(['filtro' => $chave, 'valor' => '']) ?>' <?= $selecionado ? 'selected' : '' ?>><?= $rotulo ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div id="bloco_datas_personalizadas" class="grid grid-cols-2 gap-3 max-w-md <?= ($filtro_salvo['filtro'] ?? '') === 'personalizado' ? '' : 'hidden' ?>">
            <div>
                <label class="ce-label">Data inicial</label>
                <input type="date" id="data_inicial_personalizada" class="ce-input" value="<?= htmlspecialchars($datas_personalizadas[0] ?? '') ?>">
            </div>
            <div>
                <label class="ce-label">Data final</label>
                <input type="date" id="data_final_personalizada" class="ce-input" value="<?= htmlspecialchars($datas_personalizadas[1] ?? '') ?>">
            </div>
        </div>
    </div>
</div>
