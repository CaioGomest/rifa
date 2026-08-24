<?php
require_once("header.php");
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die('ID inválido');
$campanha = listaCampanhas($conn, $id);
if (!$campanha || !is_array($campanha)) die('Campanha não encontrada');
$campanha = $campanha[0];
// Postback: salvar roletas e raspadinhas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $habilitar_roleta = isset($_POST['habilitar_roleta']) ? 1 : 0;
    $titulo_roleta = $_POST['titulo_roleta'] ?? null;
    $descricao_roleta = $_POST['descricao_roleta'] ?? null;
    $itens_roleta = $_POST['itens_roleta'] ?? '[]';
    $habilitar_raspadinha = isset($_POST['habilitar_raspadinha']) ? 1 : 0;
    $titulo_raspadinha = $_POST['titulo_raspadinha'] ?? null;
    $descricao_raspadinha = $_POST['descricao_raspadinha'] ?? null;
    $itens_raspadinha = $_POST['itens_raspadinha'] ?? '[]';

    $resultado = editaCampanha(
        $conn,
        $id,

        null, // nome
        null, // subtitulo
        null, // descricao
        null, // caminho_imagem
        null, // galeria_imagens
        null, // status

        null, // data_sorteio

        null, // preco

        null, // quantidade_numeros
        null, // compra_minima
        null, // compra_maxima
        null, // numeros_pendentes
        null, // numeros_pagos

        null, // habilitar_pacote_padrao
        null, // pacote_padrao

        null, // habilitar_adicao_rapida
        null, // adicao_rapida

        null, // habilitar_pacote_promocional
        null, // pacote_promocional

        null, // habilitar_desconto_acumulativo

        null, // habilita_pacote_promocional_exclusivo
        null, // pacotes_exclusivos

        null, // habilitar_ranking
        null, // mensagem_ranking
        null, // exibir_ranking
        null, // quantidade_ranking

        null, // habilitar_barra_progresso
        null, // ativar_progresso_manual
        null, // porcentagem_barra_progresso

        null, // numero_sorteio
        null, // tipo_sorteio
        null, // campanha_destaque
        null, // campanha_privada
        null, // vencedor_sorteio

        null, // habilitar_cotas_em_dobro
        null, // cotas_premiadas
        null, // premio_cotas_premiadas
        null, // descricao_cotas_premiadas

        null, // selecionar_top_ganhadores
        null, // filtro_periodo_top_ganhadores

        null, // mostrar_cotas_premiadas
        null, // status_cotas_premiadas

        null, // titulo_cotas_dobro
        null, // subtitulo_cotas_dobro

        null, // imagem_capa
        null, // layout

        // Novos parâmetros para Roletas e Raspadinhas
        $habilitar_roleta,
        $titulo_roleta,
        $descricao_roleta,
        $itens_roleta,
        $habilitar_raspadinha,
        $titulo_raspadinha,
        $descricao_raspadinha,
        $itens_raspadinha
    );
    if ($resultado === true) { $mensagem_sucesso = 'Configurações salvas com sucesso!'; }
    else { $mensagem_erro = is_string($resultado) ? $resultado : 'Erro ao salvar.'; }
    $campanha = listaCampanhas($conn, $id); $campanha = $campanha[0];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><title>Editar Campanha - Roletas e Raspadinhas</title></head>
<body class="bg-gray-100 text-gray-900 dark:bg-[#18181B] dark:text-white">
    <div class="flex h-screen">
        <?php require("sidebar.php"); ?>
        <main class="flex-1 p-6 overflow-y-auto max-h-screen">
            <header class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold">Editar Campanha - Roletas e Raspadinhas</h1>
                <a href="campanhas.php" class="bg-gray-200 dark:bg-[#3F3F46] px-3 py-2 rounded">Voltar</a>
            </header>
            <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-xl">
                <div class="flex justify-between items-center mb-4">
                    <h2 id="modalCampoTitulo" class="text-xl font-bold">Editar Campo</h2>
                </div>
                <?php if (!empty($mensagem_sucesso)): require_once('../assets/template_alerta.php'); echo "<script>showCustomAlert('".addslashes($mensagem_sucesso)."','success');</script>"; endif; ?>
                <?php if (!empty($mensagem_erro)): require_once('../assets/template_alerta.php'); echo "<script>showCustomAlert('".addslashes($mensagem_erro)."','error');</script>"; endif; ?>
                <form method="POST" class="space-y-4">
                    <div class="p-4 rounded-lg border">
                        <h3 class="text-lg font-semibold mb-4">🎰 Configuração da Roleta</h3>
                        <div class="mb-4">
                            <label for="habilitar_roleta" class="block mb-2 font-medium">Habilitar Roleta</label>
                            <label class="toggle-switch">
                                <input type="checkbox" id="habilitar_roleta" name="habilitar_roleta" value="1" <?= (int)$campanha['habilitar_roleta']==1?'checked':'' ?>>
                                <div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
                            </label>
                        </div>
                        <div id="config_roleta" class="space-y-4" style="display: <?= (int)$campanha['habilitar_roleta']==1 ? 'block' : 'none' ?>">
                            <div>
                                <label for="titulo_roleta" class="block mb-2 font-medium">Título da Roleta</label>
                                <input type="text" id="titulo_roleta" name="titulo_roleta" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" value="<?= htmlspecialchars($campanha['titulo_roleta'] ?? '🎰 Roleta da Sorte') ?>">
                            </div>
                            <div>
                                <label for="descricao_roleta" class="block mb-2 font-medium">Descrição da Roleta</label>
                                <textarea id="descricao_roleta" name="descricao_roleta" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="Ex: Gire a roleta e ganhe prêmios incríveis!"><?= htmlspecialchars($campanha['descricao_roleta'] ?? '') ?></textarea>
                            </div>
                            <div>
                                <label for="itens_roleta" class="block mb-2 font-medium">Itens da Roleta</label>
                                <div id="itens_roleta_container" class="space-y-3"></div>
                                <button type="button" onclick="adicionarItemRoleta()" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-purple-600 hover:bg-purple-700">Adicionar Item da Roleta</button>
                                <input type="hidden" name="itens_roleta" id="itens_roleta_input">
                            </div>
                        </div>
                    </div>
                    <div class="p-4 rounded-lg border">
                        <h3 class="text-lg font-semibold mb-4">🎫 Configuração da Raspadinha</h3>
                        <div class="mb-4">
                            <label for="habilitar_raspadinha" class="block mb-2 font-medium">Habilitar Raspadinha</label>
                            <label class="toggle-switch">
                                <input type="checkbox" id="habilitar_raspadinha" name="habilitar_raspadinha" value="1" <?= (int)$campanha['habilitar_raspadinha']==1?'checked':'' ?>>
                                <div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
                            </label>
                        </div>
                        <div id="config_raspadinha" class="space-y-4" style="display: <?= (int)$campanha['habilitar_raspadinha']==1 ? 'block' : 'none' ?>">
                            <div>
                                <label for="titulo_raspadinha" class="block mb-2 font-medium">Título da Raspadinha</label>
                                <input type="text" id="titulo_raspadinha" name="titulo_raspadinha" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" value="<?= htmlspecialchars($campanha['titulo_raspadinha'] ?? '🎫 Raspadinha da Sorte') ?>">
                            </div>
                            <div>
                                <label for="descricao_raspadinha" class="block mb-2 font-medium">Descrição da Raspadinha</label>
                                <textarea id="descricao_raspadinha" name="descricao_raspadinha" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="Ex: Raspe e descubra prêmios incríveis!"><?= htmlspecialchars($campanha['descricao_raspadinha'] ?? '') ?></textarea>
                            </div>
                            <div>
                                <label for="itens_raspadinha" class="block mb-2 font-medium">Itens da Raspadinha</label>
                                <div id="itens_raspadinha_container" class="space-y-3"></div>
                                <button type="button" onclick="adicionarItemRaspadinha()" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-purple-600 hover:bg-purple-700">Adicionar Item da Raspadinha</button>
                                <input type="hidden" name="itens_raspadinha" id="itens_raspadinha_input">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
                </form>
                </div>
            </div>
        </main>
    </div>
    
    
    <script>
        (function(){
            // Funções locais para adicionar/remover itens (definidas antes de usá-las)
            window.adicionarItemRoleta = function(item){
                const container = document.getElementById('itens_roleta_container');
                const div = document.createElement('div');
                div.className = 'bg-white dark:bg-[#27272A] p-4 rounded-lg shadow border';
                div.innerHTML = `
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Nome do Item</label>
                            <input type="text" name="nome_item_roleta[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="Ex: R$ 50,00">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Quantidade Disponível</label>
                            <input type="number" name="quantidade_item_roleta[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="0" min="0">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Status</label>
                            <select name="status_item_roleta[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600">
                                <option value="disponivel">✅</option>
                                <option value="bloqueado">🚫</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center justify-between mt-2">
                        <div class="text-sm text-gray-600 dark:text-gray-300 caidas-area">Caídas: <span class="caidas-count">0</span></div>
                        <button type="button" class="text-red-600 hover:text-red-800 text-sm" onclick="this.closest('div.bg-white').remove()">Remover Item</button>
                    </div>`;
                container.appendChild(div);
                if (item && typeof item==='object') {
                    const nome = div.querySelector('input[name="nome_item_roleta[]"]');
                    const quantidade = div.querySelector('input[name="quantidade_item_roleta[]"]');
                    const status = div.querySelector('select[name="status_item_roleta[]"]');
                    if (nome) nome.value = item.nome || '';
                    if (quantidade) quantidade.value = item.quantidade || 0;
                    if (status) status.value = item.status || 'disponivel';
                    if (typeof item.caidas !== 'undefined') {
                        const ca = div.querySelector('.caidas-count');
                        if (ca) ca.textContent = String(item.caidas || 0);
                    }
                }
            };

            window.adicionarItemRaspadinha = function(item){
                const container = document.getElementById('itens_raspadinha_container');
                const div = document.createElement('div');
                div.className = 'bg-white dark:bg-[#27272A] p-4 rounded-lg shadow border';
                div.innerHTML = `
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Nome do Item</label>
                            <input type="text" name="nome_item_raspadinha[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="Ex: R$ 100,00">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Quantidade Disponível</label>
                            <input type="number" name="quantidade_item_raspadinha[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="0" min="0">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Status</label>
                            <select name="status_item_raspadinha[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600">
                                <option value="disponivel">✅</option>
                                <option value="bloqueado">🚫</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center justify-between mt-2">
                        <div class="text-sm text-gray-600 dark:text-gray-300 caidas-area">Caídas: <span class="caidas-count">0</span></div>
                        <button type="button" class="text-red-600 hover:text-red-800 text-sm" onclick="this.closest('div.bg-white').remove()">Remover Item</button>
                    </div>`;
                container.appendChild(div);
                if (item && typeof item==='object') {
                    const nome = div.querySelector('input[name="nome_item_raspadinha[]"]');
                    const quantidade = div.querySelector('input[name="quantidade_item_raspadinha[]"]');
                    const status = div.querySelector('select[name="status_item_raspadinha[]"]');
                    if (nome) nome.value = item.nome || '';
                    if (quantidade) quantidade.value = item.quantidade || 0;
                    if (status) status.value = item.status || 'disponivel';
                    if (typeof item.caidas !== 'undefined') {
                        const ca = div.querySelector('.caidas-count');
                        if (ca) ca.textContent = String(item.caidas || 0);
                    }
                }
            };

            // Renderiza itens existentes após definir as funções
            try {
                const roletas = <?= json_encode(json_decode($campanha['itens_roleta'] ?? '[]', true)) ?>;
                const rasp = <?= json_encode(json_decode($campanha['itens_raspadinha'] ?? '[]', true)) ?>;
                if (Array.isArray(roletas)) roletas.forEach(i=>window.adicionarItemRoleta(i));
                if (Array.isArray(rasp)) rasp.forEach(i=>window.adicionarItemRaspadinha(i));
            } catch(e) { console.warn(e); }

            // Buscar estatísticas de quantas vezes cada prêmio já caiu e preencher os campos
            (function carregarEstatisticas(){
                fetch('ajax/estatisticas_premios.php')
                .then(r=>r.json())
                .then(data=>{
                    if (!data || !data.success) return;
                    const stats = data.stats || {};
                    const campId = <?= (int)$id ?>;
                    const campStats = stats[campId] || {};
                    // Preencher roleta
                    document.querySelectorAll('#itens_roleta_container > div').forEach(div=>{
                        const nome = (div.querySelector('input[name="nome_item_roleta[]"]')||{}).value || '';
                        if (!nome) return;
                        const ca = div.querySelector('.caidas-count');
                        if (ca) ca.textContent = String(campStats[nome] || 0);
                    });
                    // Preencher raspadinha
                    document.querySelectorAll('#itens_raspadinha_container > div').forEach(div=>{
                        const nome = (div.querySelector('input[name="nome_item_raspadinha[]"]')||{}).value || '';
                        if (!nome) return;
                        const ca = div.querySelector('.caidas-count');
                        if (ca) ca.textContent = String(campStats[nome] || 0);
                    });
                })
                .catch(()=>{});
            })();

            document.getElementById('habilitar_roleta').addEventListener('change', function(){ document.getElementById('config_roleta').style.display = this.checked ? 'block' : 'none'; });
            document.getElementById('habilitar_raspadinha').addEventListener('change', function(){ document.getElementById('config_raspadinha').style.display = this.checked ? 'block' : 'none'; });

            // Antes de enviar, serializa os itens
            document.querySelector('form').addEventListener('submit', function(){
                const collect = (containerSel, tipo) => Array.from(document.querySelectorAll(containerSel + ' > div')).map(div => ({
                    nome: (div.querySelector(`input[name="nome_item_${tipo}[]"]`)||{}).value || '',
                    quantidade: parseInt((div.querySelector(`input[name="quantidade_item_${tipo}[]"]`)||{}).value) || 0,
                    status: (div.querySelector(`select[name="status_item_${tipo}[]"]`)||{}).value || 'disponivel'
                })).filter(it=>it.nome);
                const roletas = collect('#itens_roleta_container','roleta');
                const rasps = collect('#itens_raspadinha_container','raspadinha');
                document.getElementById('itens_roleta_input').value = JSON.stringify(roletas);
                document.getElementById('itens_raspadinha_input').value = JSON.stringify(rasps);
            });
        })();
    </script>
</body>
</html>


