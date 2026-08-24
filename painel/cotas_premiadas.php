<?php
require_once("header.php");
if (empty($_SESSION['usuario']) || (int)($_SESSION['usuario']['usuario_adm_master'] ?? 0) !== 1) {
    http_response_code(403);
    header("Location: painel/index.php");
    die('Acesso restrito: somente administradores master podem acessar esta página.');
}
$id = isset($_GET   ['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die('ID inválido');
$campanha = listaCampanhas($conn, $id);
if (!$campanha || !is_array($campanha)) die('Campanha não encontrada');
$campanha = $campanha[0];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mostrar = isset($_POST['mostrar_cotas_premiadas']) ? 1 : 0;

    $status = $_POST['status_cotas_premiadas'] ?? null;
    // quantidade e prêmio servem só para geração; não salvamos diretamente aqui
    $descricao = $_POST['descricao_cotas_premiadas'] ?? null;
    $resultado = editaCampanha(
        $conn, $id,
        null, null, null,
        null, null,
        null,
        null,
        null,
        null, null,
        null, null, null, null, null, null, null, null, null, null, null,
        null, null, null, null, null, null,
        null, null, null, null, null,
        null,
        null,
        null,
        null,
        null, // cotas_premiadas (não alterar aqui)
        $descricao,
        null,
        null,
         $mostrar,
        $status,
        null,
        null
    );
    if ($resultado === true) { $mensagem_sucesso = 'Configurações salvas com sucesso!'; }
    else { $mensagem_erro = is_string($resultado) ? $resultado : 'Erro ao salvar.'; }
    $campanha = listaCampanhas($conn, $id); $campanha = $campanha[0];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><title>Editar Campanha - Cotas Premiadas</title></head>
<body class="bg-gray-100 text-gray-900 dark:bg-[#18181B] dark:text-white">
    <div class="flex h-screen">
        <?php require("sidebar.php"); ?>
        <main class="flex-1 p-6 overflow-y-auto max-h-screen">
            <header class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold">Editar Campanha - Cotas Premiadas</h1>
                <a href="campanhas.php" class="bg-gray-200 dark:bg-[#3F3F46] px-3 py-2 rounded">Voltar</a>
            </header>
            <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-xl">
                <div class="flex justify-between items-center mb-4">
                    <h2 id="modalCampoTitulo" class="text-xl font-bold">Editar Campo</h2>
                </div>
                <?php if (!empty($mensagem_sucesso)): require_once('../assets/template_alerta.php'); echo "<script>showCustomAlert('".addslashes($mensagem_sucesso)."','success');</script>"; endif; ?>
                <?php if (!empty($mensagem_erro)): require_once('../assets/template_alerta.php'); echo "<script>showCustomAlert('".addslashes($mensagem_erro)."','error');</script>"; endif; ?>
                <form method="POST" class="space-y-4">
                    <h3 class="text-lg font-semibold mb-4">Cotas Premiadas</h3>
                    <div class="space-y-4">
                        <div>

                                <label for="mostrar_cotas_premiadas" class="block mb-2 font-medium">Mostrar Cotas Premiadas no Site</label>
                            <label class="toggle-switch">
                                <input type="checkbox" id="mostrar_cotas_premiadas" name="mostrar_cotas_premiadas" value="1" <?= (int)$campanha['mostrar_cotas_premiadas']==1?'checked':'' ?>>
                                <div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
                            </label>
                        </div>
                        <div>
                            <!--<label class="block text-sm font-medium mb-1">Status das Cotas Premiadas</label>-->
                            <select id="status_cotas_premiadas" name="status_cotas_premiadas" hidden class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
                                <option value="bloqueado" selected <?= $campanha['status_cotas_premiadas']==='bloqueado'?'selected':'selected' ?>>Bloqueado</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Quantidade de Cotas Premiadas</label>
                            <input type="number" id="quantidade_cotas_premiadas" name="quantidade_cotas_premiadas"  value="<?= (int)($campanha['quantidade_cotas_premiadas'] ?? 0) ?>" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
                            <p class="text-sm text-gray-500 mt-1">Quantidade de cotas que serão selecionadas automaticamente</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Prêmio das novas cotas</label>
                            <input type="text" id="premio_cotas_premiadas" name="premio_cotas_premiadas" value="" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white" placeholder="Ex: R$ 500 ou AUDI A3">
                            <p class="text-sm text-gray-500 mt-1">Usado apenas ao gerar novas cotas (não altera as já criadas)</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Descrição das Cotas Premiadas</label>
                            <textarea id="descricao_cotas_premiadas" name="descricao_cotas_premiadas" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white" rows="4"><?= htmlspecialchars($campanha['descricao_cotas_premiadas'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Pré-visualização</label>
                            <p class="text-sm text-gray-500">Use os campos acima para gerar novas cotas (limite 20 por vez). A listagem completa com opções de editar/excluir aparece abaixo.</p>
                            <p class="text-sm text-gray-500 mt-1">Total de cotas premiadas: <?= $campanha['cotas_premiadas'] ? count(explode(',', $campanha['cotas_premiadas'])) : 0 ?></p>
                        </div>
                        <button type="button" onclick="gerarCotasPremiadas()" class="w-full border border-[#1BC863] text-[#1BC863] bg-transparent p-2 rounded hover:text-white hover:bg-[#1BC863]/70 mb-2">Gerar Cotas Premiadas</button>
                        <button type="button" onclick="limparCotasPremiadas()" class="w-full border border-red-600 text-red-600 bg-transparent p-2 rounded hover:text-white hover:bg-red-700 mb-2">Limpar Todas as Cotas</button>
                        <button type="submit" class="w-full border border-green-600 bg-green-600 p-2 rounded text-white hover:bg-green-700 mb-2">Salvar</button>

                    </div>
                </form>
            </div>
            <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-xl mt-4">
                <h3 class="text-lg font-semibold mb-4">Lista de Cotas Premiadas</h3>
                <div class="space-y-2">
                    <?php echo gerarHTMLItensPremiadosPHP($campanha, $conn); ?>
                    <p class="text-sm text-gray-500">Total de cotas premiadas: <?= $campanha['cotas_premiadas'] ? count(explode(',', $campanha['cotas_premiadas'])) : 0 ?></p>
                </div>
            </div>
            <!-- Modal Editar Cota -->
            <div id="modalEditarCota" class="z-50 fixed inset-0 bg-black bg-opacity-60 hidden items-center justify-center overflow-y-auto py-6">
                <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-xl w-11/12 max-w-md max-h-[90vh] overflow-y-auto m-auto">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-bold">Editar Cota Premiada</h2>
                        <button onclick="fecharModalEditarCota()" class="text-gray-500 hover:text-gray-700">✕</button>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Número da Cota</label>
                            <input type="number" id="inputCotaEditar" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Prêmio</label>
                            <input type="text" id="inputPremioEditar" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Status</label>
                            <select id="inputStatusEditar" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
                                <option value="disponivel">✅</option>
                                <option value="bloqueado">🚫</option>

                                <?php 
                                if($_SESSION["usuario"]['usuario_adm_master'] == 1){ ?>
                                    <option value="imediato">imediato</option>
                                <?php } ?>
                                
                            </select>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" onclick="salvarEdicaoCota()" class="flex-1 bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
                            <button type="button" onclick="fecharModalEditarCota()" class="flex-1 bg-gray-200 dark:bg-[#3F3F46] p-2 rounded">Cancelar</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script>
    let cotaEditando = null;
    function abrirModalEditarCota(cota, premio, status){
        cotaEditando = cota;
        document.getElementById('inputCotaEditar').value = cota;
        document.getElementById('inputPremioEditar').value = premio;
        const select = document.getElementById('inputStatusEditar');
        if (select) select.value = (status || 'disponivel');
        const modal = document.getElementById('modalEditarCota');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }
    function fecharModalEditarCota(){
        const modal = document.getElementById('modalEditarCota');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }
    function salvarEdicaoCota(){
        const novaCota = document.getElementById('inputCotaEditar').value;
        const novoPremio = document.getElementById('inputPremioEditar').value;
        const novoStatus = (document.getElementById('inputStatusEditar') || {}).value || '';
        const params = new URLSearchParams();
        params.append('campanha_id', <?= (int)$id ?>);
        params.append('cota_antiga', cotaEditando);
        params.append('nova_cota', novaCota);
        params.append('premio', novoPremio);
        if (novoStatus) params.append('status', novoStatus);
        fetch('ajax/editar_item_cota_premiada.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: params.toString() })
            .then(r => r.json()).then(data => { if (data.success) { fecharModalEditarCota(); alert('Item atualizado!'); location.reload(); } else { alert(data.message || 'Erro ao atualizar item'); } })
            .catch(() => alert('Erro ao atualizar item'));
    }
    function confirmarExcluirCota(cota){
        if (!confirm('Excluir a cota ' + cota + '?')) return;
        const params = new URLSearchParams();
        params.append('campanha_id', <?= (int)$id ?>);
        params.append('cota', cota);
        fetch('ajax/excluir_item_cota_premiada.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: params.toString() })
            .then(r => r.json()).then(data => { if (data.success) { alert('Item excluído!'); location.reload(); } else { alert(data.message || 'Erro ao excluir item'); } })
            .catch(() => alert('Erro ao excluir item'));
    }
    function gerarCotasPremiadas(){
        const quantidade = document.getElementById('quantidade_cotas_premiadas').value;
        const premio = document.getElementById('premio_cotas_premiadas').value;
        const statusSel = (document.getElementById('status_cotas_premiadas') || {}).value || '';
        if (!quantidade || quantidade < 1) { alert('Informe a quantidade (1-20)'); return; }
        if (quantidade > 20) { alert('Limite de 20 por vez'); return; }
        if (!premio || premio.trim() === '') { alert('Informe o prêmio'); return; }
        const btn = document.querySelector('button[onclick="gerarCotasPremiadas()"]');
        if (btn) { btn.disabled = true; btn.textContent = 'Gerando...'; }
        const params = 'campanha_id=' + <?= (int)$id ?> + '&quantidade=' + encodeURIComponent(quantidade) + '&premio=' + encodeURIComponent(premio) + (statusSel ? ('&status=' + encodeURIComponent(statusSel)) : '');
        fetch('ajax/gerar_cotas_premiadas.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: params })
            .then(r => r.json()).then(data => { if (data.success) { alert('Cotas geradas'); location.reload(); } else { alert(data.message || 'Erro ao gerar'); } })
            .catch(() => alert('Erro ao gerar'))
            .finally(() => { if (btn) { btn.disabled = false; btn.textContent = 'Gerar Cotas Premiadas'; }});
    }
    function limparCotasPremiadas(){
        if (!confirm('Tem certeza que deseja limpar todas as cotas premiadas?')) return;
        fetch('ajax/limpar_cotas_premiadas.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'campanha_id=' + <?= (int)$id ?> })
            .then(r => r.json()).then(data => { if (data.success) { alert('Cotas removidas'); location.reload(); } else { alert(data.message || 'Erro ao limpar'); } })
            .catch(() => alert('Erro ao limpar'));
    }
    </script>
    

<?php

// Renderização em formato de itens (cota/premio), com compatibilidade para o formato antigo de grupos
function gerarHTMLItensPremiadosPHP($campanha, $conn) {
    $premiosJson = $campanha['premio_cotas_premiadas'] ?? '';
    if (!$premiosJson) return '<p class="text-sm text-gray-500">Nenhuma cota premiada cadastrada.</p>';
    $dados = json_decode($premiosJson, true);
    if (!is_array($dados)) return '<p class="text-sm text-gray-500">Nenhuma cota premiada cadastrada.</p>';
    $itens = [];
    // formato antigo: [{cotas:[...], premio:"..."}]
    if (!empty($dados) && isset($dados[0]) && is_array($dados[0]) && array_key_exists('cotas', $dados[0])) {
        foreach ($dados as $grupo) {
            if (!isset($grupo['premio']) || !isset($grupo['cotas']) || !is_array($grupo['cotas'])) continue;
            foreach ($grupo['cotas'] as $cota) { $itens[] = ['cota' => (int)$cota, 'premio' => (string)$grupo['premio'], 'status' => 'disponivel']; }
        }
    } else {
        // novo: lista direta de itens
        foreach ($dados as $item) {
            if (isset($item['cota']) && isset($item['premio'])) $itens[] = [
                'cota' => (int)$item['cota'],
                'premio' => (string)$item['premio'],
                'status' => isset($item['status']) ? (string)$item['status'] : ''
            ];
        }
    }
    if (empty($itens)) return '<p class="text-sm text-gray-500">Nenhuma cota premiada cadastrada.</p>';
    $largura = strlen((string)($campanha['quantidade_numeros'] ?? 1));
    usort($itens, function($a,$b){ return $a['cota'] <=> $b['cota']; });
    $out = '<div class="overflow-x-auto"><table class="min-w-full text-left">';
    $out .= '<thead class="bg-gray-200 dark:bg-[#3F3F46] text-gray-800 dark:text-gray-100">'
         . '<tr>'
         . '<th class="p-2">Cota</th>'
         . '<th class="p-2">Prêmio</th>'
         . '<th class="p-2">Status</th>'
         . '<th class="p-2">Ações</th>'
         . '</tr>'
         . '</thead><tbody>';
    foreach ($itens as $item) {
        $pad = str_pad((int)$item['cota'], $largura, '0', STR_PAD_LEFT);
        $statusItem = isset($item['status']) && $item['status'] !== '' ? htmlspecialchars($item['status']) : htmlspecialchars(strtolower($campanha['status_cotas_premiadas'] ?? 'disponivel'));
        
        // Verifica se a cota está resgatada
        $estaResgatada = ($statusItem === 'resgatada');
        
        $out .= '<tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">';
        $out .= '<td class="p-2 font-mono">' . $pad . '</td>';
        $out .= '<td class="p-2">' . htmlspecialchars($item['premio']) . '</td>';
        $out .= '<td class="p-2">';
        
        // Mostra badge diferente se estiver resgatada
        if ($estaResgatada) {
            $out .= '<span class="inline-block bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 px-2 py-1 rounded text-xs font-semibold">✅ Resgatada</span>';
        } else {
            $out .= $statusItem;
        }
        
        $out .= '</td>';
        $out .= '<td class="p-2 flex space-x-3">';
        
        // Se estiver resgatada, desabilita os botões
        if ($estaResgatada) {
            $out .= '<button type="button" class="text-gray-300 dark:text-gray-600 cursor-not-allowed" disabled title="Não é possível editar cota resgatada">✏️</button>';
            $out .= '<button type="button" class="text-gray-300 dark:text-gray-600 cursor-not-allowed" disabled title="Não é possível excluir cota resgatada">🗑</button>';
        } else {
            $out .= '<button type="button" class="text-gray-600 dark:text-gray-300 hover:text-gray-800 dark:hover:text-white" onclick="abrirModalEditarCota(' . (int)$item['cota'] . ', \'' . htmlspecialchars(addslashes($item['premio'])) . '\', \'' . $statusItem . '\')">✏️</button>';
            $out .= '<button type="button" class="text-red-600 dark:text-red-400 hover:text-red-500" onclick="confirmarExcluirCota(' . (int)$item['cota'] . ')">🗑</button>';
        }
        
        $out .= '</td>';
        $out .= '</tr>';
    }
    $out .= '</tbody></table></div>';
    return $out;

}
?>
