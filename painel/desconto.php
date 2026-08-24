<?php
require_once("header.php");
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die('ID inválido');
$campanha = listaCampanhas($conn, $id);
if (!$campanha || !is_array($campanha)) die('Campanha não encontrada');
$campanha = $campanha[0];
// Postback: salvar descontos/pacotes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $habilitar_adicao_rapida = isset($_POST['habilitar_adicao_rapida']) ? 1 : 0;
    $habilitar_pacote_promocional = isset($_POST['habilitar_pacote_promocional']) ? 1 : 0;
    $pacote_promocional = $_POST['pacote_promocional'] ?? '[]';
    $pacotes_exclusivos = $_POST['pacotes_exclusivos'] ?? '[]';
    $habilita_pacote_promocional_exclusivo = isset($_POST['habilita_pacote_promocional_exclusivo']) ? 1 : 0;
    
    $resultado = editaCampanha(
        $conn, $id,
        // nome, subtitulo, descricao
        null, null, null,
        // caminho_imagem, galeria_imagens, status
        null, null, null,
        // data_sorteio
        null,
        // preco
        null,
        // quantidade_numeros, compra_minima, compra_maxima, numeros_pendentes, numeros_pagos
        null, null, null, null, null,
        // habilitar_pacote_padrao, pacote_padrao
        null, null,
        // habilitar_adicao_rapida, adicao_rapida
        $habilitar_adicao_rapida, null,
        // habilitar_pacote_promocional, pacote_promocional
        $habilitar_pacote_promocional, $pacote_promocional,
        // habilitar_desconto_acumulativo
        null,
        // habilita_pacote_promocional_exclusivo, pacotes_exclusivos
        $habilita_pacote_promocional_exclusivo, $pacotes_exclusivos,
        // habilitar_ranking, mensagem_ranking, exibir_ranking, quantidade_ranking
        null, null, null, null,
        // habilitar_barra_progresso, ativar_progresso_manual, porcentagem_barra_progresso
        null, null, null,
        // numero_sorteio, tipo_sorteio, campanha_destaque, campanha_privada, vencedor_sorteio
        null, null, null, null, null,
        // habilitar_cotas_em_dobro, cotas_premiadas, premio_cotas_premiadas, descricao_cotas_premiadas
        null, null, null, null,
        // selecionar_top_ganhadores, filtro_periodo_top_ganhadores
        null, null,
        // mostrar_cotas_premiadas, status_cotas_premiadas
        null, null,
        // titulo_cotas_dobro, subtitulo_cotas_dobro
        null, null,
        // imagem_capa, layout
        null, null,
        // habilitar_roleta, titulo_roleta, descricao_roleta, itens_roleta, habilitar_raspadinha, titulo_raspadinha, descricao_raspadinha, itens_raspadinha
        null, null, null, null, null, null, null, null
    );
    if ($resultado === true) { $mensagem_sucesso = 'Descontos salvos com sucesso!'; }
    else { $mensagem_erro = is_string($resultado) ? $resultado : 'Erro ao salvar.'; }
    $campanha = listaCampanhas($conn, $id); $campanha = $campanha[0];
}
// echo "<pre>";
// print_r($campanha);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><title>Editar Campanha - Desconto</title></head>
<body class="bg-gray-100 text-gray-900 dark:bg-[#18181B] dark:text-white">
    <div class="flex h-screen">
        <?php require("sidebar.php"); ?>
        <main class="flex-1 p-6 overflow-y-auto max-h-screen">
            <header class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold">Editar Campanha - Desconto</h1>
                <a href="campanhas.php" class="bg-gray-200 dark:bg-[#3F3F46] px-3 py-2 rounded">Voltar</a>
            </header>
            <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-xl">
                <div class="flex justify-between items-center mb-4">
                    <h2 id="modalCampoTitulo" class="text-xl font-bold">Editar Campo</h2>
                </div>
                <?php if (!empty($mensagem_sucesso)): require_once('../assets/template_alerta.php'); echo "<script>showCustomAlert('".addslashes($mensagem_sucesso)."','success');</script>"; endif; ?>
                <?php if (!empty($mensagem_erro)): require_once('../assets/template_alerta.php'); echo "<script>showCustomAlert('".addslashes($mensagem_erro)."','error');</script>"; endif; ?>
                <form method="POST" class="space-y-4">
                    <h3 class="text-lg font-semibold mb-4">Descontos e Pacotes</h3>
                    <div class="space-y-4">
                        <div>
                            <label for="habilitar_adicao_rapida" class="block mb-2 font-medium">Habilitar Adição Rápida</label>
                            <label class="toggle-switch">
                                <input type="checkbox" id="habilitar_adicao_rapida" name="habilitar_adicao_rapida" value="1" <?= (int)$campanha['habilitar_adicao_rapida']==1?'checked':'' ?>>
                                <div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
                            </label>
                        </div>
                        <div>
                            <label for="habilitar_pacote_promocional" class="block mb-2 font-medium">Habilitar Pacote Promocional</label>
                            <label class="toggle-switch">
                                <input type="checkbox" id="habilitar_pacote_promocional" name="habilitar_pacote_promocional" class="habilitar_pacote_promocional" value="1" <?= (int)$campanha['habilitar_pacote_promocional']==1?'checked':'' ?>>
                                <div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
                            </label>
                        </div>
                        <div class="mb-4">
                            <h3 class="text-lg font-semibold mb-2">Pacote Exclusivo</h3>
                            <label class="toggle-switch">
                                <input type="checkbox" id="habilita_pacote_promocional_exclusivo" name="habilita_pacote_promocional_exclusivo" value="1" <?= (int)($campanha['habilita_pacote_promocional_exclusivo'] ?? 0)==1?'checked':'' ?> >
                                <div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
                            </label>
                        </div>
                        <div class="mb-4 pacote_promocional">
                            <h3 class="text-lg font-semibold mb-2">Pacote Promocional</h3>
                            <div id="descontos-container" class="space-y-3"></div>
                            <button type="button" onclick="adicionarDescontoPromocional('normal')" class="mt-4 w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Adicionar Novo Pacote Normal</button>
                            <input type="hidden" name="pacote_promocional" id="pacote_promocional_input">
                        </div>
                        <div class="mb-4" id="pacote_exclusivo">
                            <h3 class="text-lg font-semibold mb-2">Pacotes Exclusivos</h3>
                            <div id="descontos-exclusivos-container" class="space-y-3"></div>
                            <button type="button" onclick="adicionarDescontoExclusivo('exclusivo')" class="mt-4 w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Adicionar Novo Pacote Exclusivo</button>
                            <input type="hidden" name="pacotes_exclusivos" id="pacotes_exclusivos_input">
                        </div>
                        <button type="submit" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    <script src="js/campanhas_editar.js"></script>
    <script>
        // Função para gerar e mostrar link do pacote exclusivo
        function gerarLinkPacoteExclusivo(codigo, pacoteContainer) {
            if (!codigo || codigo.trim() === '') {
                // Remove link se código estiver vazio
                const linkExistente = pacoteContainer.nextElementSibling;
                if (linkExistente && linkExistente.classList.contains('link-pacote-exclusivo')) {
                    linkExistente.remove();
                }
                return;
            }
const baseUrl = `https://<?= preg_replace('/^painel\./', '', $_SERVER['HTTP_HOST']) ?>/campanha.php?id=<?= $id ?>&cx=${encodeURIComponent(codigo)}`;

            
            // Remove link anterior se existir
            const linkAnterior = pacoteContainer.nextElementSibling;
            if (linkAnterior && linkAnterior.classList.contains('link-pacote-exclusivo')) {
                linkAnterior.remove();
            }

            // Cria novo container do link que vai logo após o pacote
            const linkContainer = document.createElement('div');
            linkContainer.className = 'link-pacote-exclusivo w-full p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg border border-purple-200 dark:border-purple-600 mb-3';
            
            linkContainer.innerHTML = `
                <div class="flex flex-col space-y-2">
                    <label class="text-sm font-medium text-purple-700 dark:text-purple-300">
                        <i class="fas fa-link mr-2"></i>Link do Pacote Exclusivo (Código: ${codigo})
                    </label>
                    <div class="flex w-full">
                        <input type="text" 
                               class="flex-1 p-3 text-sm border rounded-l-lg bg-white dark:bg-[#3F3F46] dark:border-gray-600 text-gray-700 dark:text-gray-300 font-mono" 
                               value="${baseUrl}" 
                               readonly>
                        <button type="button" 
                                onclick="copiarLink(this)" 
                                class="px-4 py-3 bg-purple-600 text-white rounded-r-lg hover:bg-purple-500 transition-colors text-sm font-medium">
                            <i class="fas fa-copy mr-1"></i>Copiar
                        </button>
                    </div>
                </div>
            `;

            // Insere o link logo após o container do pacote
            pacoteContainer.parentNode.insertBefore(linkContainer, pacoteContainer.nextSibling);
        }

        // Função para copiar link
        function copiarLink(button) {
            const input = button.previousElementSibling;
            navigator.clipboard.writeText(input.value).then(() => {
                mostrarMensagemSucesso('Link copiado com sucesso!');
            }).catch(() => {
                // Fallback para navegadores mais antigos
                input.select();
                document.execCommand('copy');
                mostrarMensagemSucesso('Link copiado com sucesso!');
            });
        }

        // Função para mostrar mensagem de sucesso
        function mostrarMensagemSucesso(texto) {
            const mensagem = document.createElement('div');
            mensagem.className = 'fixed bottom-4 right-4 bg-green-500 text-white px-4 py-2 rounded-lg shadow-lg z-50';
            mensagem.textContent = texto;
            document.body.appendChild(mensagem);

            setTimeout(() => {
                mensagem.remove();
            }, 3000);
        }

        // Preenche pacotes existentes e serializa antes de enviar
        (function(){
            try{
                const containerNormal = document.getElementById('descontos-container');
                const containerExclusivo = document.getElementById('descontos-exclusivos-container');
                let n = [] , e = [];
                <?php $pp = $campanha['pacote_promocional'] ?? '[]'; $pe = $campanha['pacotes_exclusivos'] ?? '[]'; ?>
                n = JSON.parse('<?= json_encode(json_decode($pp, true)) ?>');
                e = JSON.parse('<?= json_encode(json_decode($pe, true)) ?>');
                if (Array.isArray(n) && n.length) { n.forEach(p=>adicionarPacoteExistentePromocional(p,'normal')); }
                if (Array.isArray(e) && e.length) { e.forEach(p=>adicionarPacoteExistenteExclusivo(p,'exclusivo')); }
            }catch(err){ console.error(err); }
            // Garantia: sempre deixa ao menos um bloco visível em cada seção
            if (document.querySelectorAll('#descontos-container > div').length === 0) { adicionarDescontoPromocional('normal'); }
            if (document.querySelectorAll('#descontos-exclusivos-container > div').length === 0) { adicionarDescontoExclusivo('exclusivo'); }
            validaDescontoPromocial(5); validaDescontoExclusivo(5);
            document.querySelector('form').addEventListener('submit', function(){
                const collect = (containerSel, tipo) => Array.from(document.querySelectorAll(containerSel + ' > div')).map(container => {
                    // Função para converter valores formatados para números
                    const parseFormattedNumber = (value) => {
                        if (!value) return 0;
                        // Remove formatação: pontos de milhar e substitui vírgula por ponto
                        return parseFloat(value.replace(/\./g, '').replace(',', '.')) || 0;
                    };

                    const parseFormattedInteger = (value) => {
                        if (!value) return 0;
                        // Remove formatação de milhar
                        return parseInt(value.replace(/\./g, '')) || 0;
                    };

                    const valorBilheteRaw = (container.querySelector(`input[name="valor_bilhete_${tipo}[]"]`)||{}).value||'';
                    const quantidadeRaw = (container.querySelector(`input[name="quantidade_desconto_${tipo}[]"]`)||{}).value||'';
                    const valorPacoteRaw = (container.querySelector(`input[name="valor_desconto_${tipo}[]"]`)||{}).value||'';
                    const beneficioQtdRaw = (container.querySelector(`input[name="beneficio_quantidade_${tipo}[]"]`)||{}).value||'';

                    const valorBilhete = parseFormattedNumber(valorBilheteRaw);
                    const quantidade = parseFormattedInteger(quantidadeRaw);
                    const valorPacote = parseFormattedNumber(valorPacoteRaw);
                    const beneficioTipo = (container.querySelector(`select[name="beneficio_tipo_${tipo}[]"]`)||{}).value||'';
                    const beneficioQtd = parseFormattedInteger(beneficioQtdRaw);
                    const codigo = (container.querySelector(`input[name="codigo_desconto_${tipo}[]"]`)||{}).value||'';
                    
                    const obj = { 
                        valor_bilhete: valorBilhete, 
                        quantidade_numeros: quantidade, 
                        valor_pacote: valorPacote,
                        codigo_pacote: codigo, 
                        beneficio_tipo: beneficioTipo, 
                        beneficio_quantidade: beneficioQtd 
                    };
                    
                    return obj;
                }).filter(item => (Number(item.valor_bilhete) > 0 && Number(item.quantidade_numeros) > 0) || Number(item.valor_pacote) > 0);
                document.getElementById('pacote_promocional_input').value = JSON.stringify(collect('#descontos-container','normal'));
                document.getElementById('pacotes_exclusivos_input').value = JSON.stringify(collect('#descontos-exclusivos-container','exclusivo'));
            });
        })();

        // Função para adicionar listener aos inputs de código
        function adicionarListenerCodigo(input) {
            if (!input.hasAttribute('data-link-listener')) {
                input.setAttribute('data-link-listener', 'true');
                input.addEventListener('input', function() {
                    const pacoteContainer = this.closest('[data-desconto]');
                    gerarLinkPacoteExclusivo(this.value.trim(), pacoteContainer);
                });
                
                // Gera link inicial se já houver código
                if (input.value && input.value.trim()) {
                    const pacoteContainer = input.closest('[data-desconto]');
                    gerarLinkPacoteExclusivo(input.value.trim(), pacoteContainer);
                }
            }
        }

        // Observer para detectar mudanças nos códigos dos pacotes exclusivos
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList') {
                    // Detecta novos nós adicionados
                    if (mutation.addedNodes.length > 0) {
                        mutation.addedNodes.forEach(function(node) {
                            if (node.nodeType === 1) { // Element node
                                // Procura inputs de código no novo nó
                                const inputsCodigo = node.querySelectorAll ? 
                                    node.querySelectorAll('input[name="codigo_desconto_exclusivo[]"]') : [];
                                inputsCodigo.forEach(adicionarListenerCodigo);
                                
                                // Se o próprio nó é um input de código
                                if (node.matches && node.matches('input[name="codigo_desconto_exclusivo[]"]')) {
                                    adicionarListenerCodigo(node);
                                }
                            }
                        });
                    }
                    
                    // Detecta nós removidos e limpa links correspondentes
                    if (mutation.removedNodes.length > 0) {
                        mutation.removedNodes.forEach(function(node) {
                            if (node.nodeType === 1 && node.hasAttribute && node.hasAttribute('data-desconto')) {
                                // Se um pacote foi removido, remove seu link correspondente se existir
                                const proximoElemento = mutation.nextSibling;
                                if (proximoElemento && proximoElemento.classList && proximoElemento.classList.contains('link-pacote-exclusivo')) {
                                    proximoElemento.remove();
                                }
                            }
                        });
                    }
                }
            });
        });

        // Inicia o observer
        observer.observe(document.getElementById('descontos-exclusivos-container'), {
            childList: true,
            subtree: true
        });

        // Função para aplicar listeners em todos os inputs existentes
        function aplicarListenersExistentes() {
            const inputsCodigoExistentes = document.querySelectorAll('#descontos-exclusivos-container input[name="codigo_desconto_exclusivo[]"]');
            inputsCodigoExistentes.forEach(adicionarListenerCodigo);
        }

        // Aplica listeners aos inputs já existentes
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(aplicarListenersExistentes, 100);
            setTimeout(aplicarListenersExistentes, 500);
            setTimeout(aplicarListenersExistentes, 1000);
        });

        // Intercepta a função original de adicionar desconto exclusivo
        const originalAdicionarDescontoExclusivo = window.adicionarDescontoExclusivo;
        if (originalAdicionarDescontoExclusivo) {
            window.adicionarDescontoExclusivo = function(...args) {
                const resultado = originalAdicionarDescontoExclusivo.apply(this, args);
                setTimeout(aplicarListenersExistentes, 50);
                return resultado;
            };
        }
    </script>
</body>
</html>