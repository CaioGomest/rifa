<?php
/** Seção "Cotas Premiadas". Espera $campanha (array) e $conn (conexão mysqli). */
require_once __DIR__ . '/../../../functions/functions_sistema.php';
?>
<div class="ce-card space-y-4">
    <h2 class="ce-secao-titulo"><span class="ce-secao-icone">⭐</span> Cotas Premiadas</h2>

    <div class="ce-toggle-row border-b border-gray-100 dark:border-gray-700">
        <span class="font-medium">Mostrar bloco de cotas premiadas no público</span>
        <label class="ce-toggle">
            <input type="checkbox" name="mostrar_cotas_premiadas" value="1" <?= !empty($campanha['mostrar_cotas_premiadas']) ? 'checked' : '' ?>>
            <div class="ce-toggle-bg"><div class="ce-toggle-handle"></div></div>
        </label>
    </div>
    <div class="ce-toggle-row border-b border-gray-100 dark:border-gray-700">
        <span class="font-medium">Cotas premiadas ativas</span>
        <label class="ce-toggle">
            <input type="checkbox" name="status_cotas_premiadas" value="1" <?= !empty($campanha['status_cotas_premiadas']) ? 'checked' : '' ?>>
            <div class="ce-toggle-bg"><div class="ce-toggle-handle"></div></div>
        </label>
    </div>

    <div class="ce-toggle-row border-b border-gray-100 dark:border-gray-700">
        <span class="font-medium">Cotas em dobro</span>
        <label class="ce-toggle">
            <input type="checkbox" id="habilitar_cotas_em_dobro" name="habilitar_cotas_em_dobro" value="1"
                onchange="document.getElementById('bloco_cotas_dobro').classList.toggle('hidden', !this.checked)"
                <?= !empty($campanha['habilitar_cotas_em_dobro']) ? 'checked' : '' ?>>
            <div class="ce-toggle-bg"><div class="ce-toggle-handle"></div></div>
        </label>
    </div>
    <div id="bloco_cotas_dobro" class="grid grid-cols-1 md:grid-cols-2 gap-4 <?= empty($campanha['habilitar_cotas_em_dobro']) ? 'hidden' : '' ?>">
        <div>
            <label class="ce-label">Título do alerta</label>
            <input type="text" name="titulo_cotas_dobro" class="ce-input" value="<?= htmlspecialchars($campanha['titulo_cotas_dobro'] ?? '') ?>" placeholder="Ex: COTAS EM DOBRO ATIVADAS!">
        </div>
        <div>
            <label class="ce-label">Subtítulo do alerta</label>
            <input type="text" name="subtitulo_cotas_dobro" class="ce-input" value="<?= htmlspecialchars($campanha['subtitulo_cotas_dobro'] ?? '') ?>" placeholder="Ex: Aproveite! Todas as cotas valendo em dobro.">
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
        <div>
            <label for="quantidade_cotas_premiadas" class="ce-label">Quantidade de cotas premiadas (máx. 20)</label>
            <input type="number" id="quantidade_cotas_premiadas" name="quantidade_cotas_premiadas" min="1" max="20" class="ce-input"
                value="<?= htmlspecialchars($campanha['quantidade_cotas_premiadas'] ?? '') ?>">
            <p class="ce-help">Cotas selecionadas automaticamente pelo sistema.</p>
        </div>
        <div>
            <label for="premio_cotas_premiadas" class="ce-label">Prêmio das cotas premiadas</label>
            <input type="text" id="premio_cotas_premiadas" name="premio_cotas_premiadas" class="ce-input"
                value="<?= htmlspecialchars($campanha['premio_cotas_premiadas'] ?? '') ?>" placeholder="Ex: R$ 500 ou AUDI A3">
        </div>
        <div class="md:col-span-2">
            <label class="ce-label">Cotas premiadas atuais</label>
            <div class="ce-input min-h-[52px]">
                <?php
                if (!empty($campanha['cotas_premiadas'])) {
                    $largura_cota = isset($campanha['id']) ? obterLarguraCotaPorCampanha($conn, $campanha['id']) : 1;
                    foreach (explode(',', $campanha['cotas_premiadas']) as $cota) {
                        echo '<span class="ce-chip">' . htmlspecialchars(formatarCotaComLargura($cota, $largura_cota)) . '</span>';
                    }
                } else {
                    echo '<span class="text-gray-500">Nenhuma cota premiada definida</span>';
                }
                ?>
            </div>
        </div>
        <div class="md:col-span-2">
            <label for="descricao_cotas_premiadas" class="ce-label">Descrição</label>
            <textarea id="descricao_cotas_premiadas" name="descricao_cotas_premiadas" rows="2" class="ce-input"
                placeholder="ex: A premiação da(s) cota(s) premiada(s) será efetuada no dia do sorteio."><?= htmlspecialchars($campanha['descricao_cotas_premiadas'] ?? '') ?></textarea>
        </div>
    </div>
</div>
