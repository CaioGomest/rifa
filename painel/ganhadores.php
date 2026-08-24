<?php
require_once("header.php");
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die('ID inválido');
$campanha = listaCampanhas($conn, $id);
if (!$campanha || !is_array($campanha)) die('Campanha não encontrada');
$campanha = $campanha[0];

// Postback: salvar ganhadores
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vencedor = $_POST['vencedor_sorteio'] ?? null;
    $numero = $_POST['numero_sorteio'] ?? null;
    $data = $_POST['data_sorteio'] ?? null;
    $cliente_id = $_POST['cliente_id'] ?? null;
    $sem_ganhador = isset($_POST['sem_ganhador']) ? true : false;
    
    if (!empty($data)) {
        $data = str_replace('T', ' ', $data);
        if (preg_match('/^\\d{4}-\\d{2}-\\d{2} \\d{2}:\\d{2}$/', $data)) {
            $data .= ':00';
        }
    }
    
    // Se marcar como "sem ganhador", limpa os campos
    if ($sem_ganhador) {
        $vencedor = '';
        $numero = '';
    }

    $resultado = editaCampanha(
        $conn, $id,
        null,null,null,
        null,null,
        null,
        !empty($data) ? $data : null,
        null,
        null,null,null,null,null,
        null,null,
        null,null,
        null,null,
        null,
        null,null,
        null,null,null,null,
        null,null,null,
        isset($numero) ? $numero : null,
        null,null,
        null,
        isset($vencedor) ? $vencedor : null,
        null,
        null,null,
        null,
        null,null,
        null,null,
        null,
        null,
        null,null,null,null,null,null,null,null
    );
    
    if ($resultado === true) { 
        $mensagem_sucesso = 'Informações salvas com sucesso!'; 
    } else { 
        $mensagem_erro = is_string($resultado) ? $resultado : 'Erro ao salvar.'; 
    }
    
    $campanha = listaCampanhas($conn, $id); 
    $campanha = $campanha[0];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <title>Editar Campanha - Ganhadores</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="bg-gray-100 text-gray-900 dark:bg-[#18181B] dark:text-white">
    <div class="flex h-screen">
        <?php require("sidebar.php"); ?>
        <main class="flex-1 p-6 overflow-y-auto max-h-screen">
            <header class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold">Editar Campanha - Ganhadores</h1>
                <a href="campanhas.php" class="bg-gray-200 dark:bg-[#3F3F46] px-3 py-2 rounded">Voltar</a>
            </header>
            
            <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-xl">
                <div class="flex justify-between items-center mb-4">
                    <h2 id="modalCampoTitulo" class="text-xl font-bold">Editar Campo</h2>
                </div>
                
                <?php if (!empty($mensagem_sucesso)): require_once('../assets/template_alerta.php'); echo "<script>showCustomAlert('".addslashes($mensagem_sucesso)."','success');</script>"; endif; ?>
                <?php if (!empty($mensagem_erro)): require_once('../assets/template_alerta.php'); echo "<script>showCustomAlert('".addslashes($mensagem_erro)."','error');</script>"; endif; ?>
                
                <form method="POST" class="space-y-4">
                    <h3 class="text-lg font-semibold mb-4">Ganhadores</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Bilhete do Sorteio</label>
                            <input type="text" id="numero_sorteio" name="numero_sorteio" 
                                   value="<?=htmlspecialchars($campanha['numero_sorteio'] ?? '')?>" 
                                   class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white"
                                   placeholder="Digite o número do bilhete">
                            <button type="button" onclick="buscarClientePorBilhete()" 
                                    class="mt-2 bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                                Buscar Cliente
                            </button>
                        </div>
                        
                        <div id="cliente_info" class="hidden bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                            <h4 class="font-semibold mb-2">Informações do Cliente</h4>
                            <div id="cliente_dados"></div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-1">Vencedor do Sorteio</label>
                            <input type="text" id="vencedor_sorteio" name="vencedor_sorteio" 
                                   value="<?=htmlspecialchars($campanha['vencedor_sorteio'] ?? '')?>" 
                                   class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white"
                                   readonly>
                            <input type="hidden" id="cliente_id" name="cliente_id" value="">
                            <div class="mt-2 flex items-center gap-2">
                                <input type="checkbox" id="sem_ganhador" name="sem_ganhador" class="h-4 w-4">
                                <label for="sem_ganhador" class="text-sm">Sem ganhador ainda</label>
                                <button type="button" id="btnLimpar" class="ml-auto bg-gray-500 text-white px-3 py-1 rounded hover:bg-gray-600">Limpar</button>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-1">Data do Sorteio</label>
                            <input type="datetime-local" id="data_sorteio" name="data_sorteio" 
                                   value="<?= !empty($campanha['data_sorteio']) ? htmlspecialchars(date('Y-m-d\\TH:i', strtotime($campanha['data_sorteio']))) : '' ?>" 
                                   class="w-full p-2 border rounded dark:bg-[#3F46] dark:border-gray-600 dark:text-white">
                        </div>
                        
                        <button type="submit" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script>
    function buscarClientePorBilhete() {
        const numero_cota = document.getElementById('numero_sorteio').value;
        const campanhaId = <?php echo $id; ?>;
        
        if (!numero_cota) {
            alert('Por favor, digite o número do bilhete');
            return;
        }
        
        $.ajax({
            url: 'ajax/consultar_cota.php',
            type: 'POST',
            data: {
                numero_cota: numero_cota,
                campanha_id: campanhaId
            },
            dataType: 'json',
            success: function(response) {
                if (!response || response.success !== true) {
                    alert((response && response.message) ? response.message : 'Erro ao buscar cliente');
                    document.getElementById('cliente_info').classList.add('hidden');
                    return;
                }

                // Caso a cota esteja disponível (sem comprador)
                if (response.disponivel === true) {
                    document.getElementById('vencedor_sorteio').value = '';
                    document.getElementById('cliente_id').value = '';
                    document.getElementById('cliente_dados').innerHTML = '<p><strong>Disponibilidade:</strong> Cota disponível</p>';
                    document.getElementById('cliente_info').classList.remove('hidden');
                    return;
                }

                // Caso a cota já esteja reservada/comprada no formato atual do endpoint
                if (response.comprador) {
                    document.getElementById('vencedor_sorteio').value = response.comprador || '';
                    document.getElementById('cliente_dados').innerHTML = `
                        <p><strong>Nome:</strong> ${response.comprador || '—'}</p>
                        <p><strong>Data da Compra:</strong> ${response.data_compra || '—'}</p>
                        <p><strong>Status:</strong> ${response.status || '—'}</p>
                    `;
                    document.getElementById('cliente_info').classList.remove('hidden');
                    return;
                }

                // Compatibilidade: caso o endpoint retorne um objeto cliente
                if (response.cliente) {
                    const cliente = response.cliente;
                    document.getElementById('vencedor_sorteio').value = cliente.nome || '';
                    document.getElementById('cliente_id').value = cliente.cliente_id || '';
                    document.getElementById('cliente_dados').innerHTML = `
                        <p><strong>Nome:</strong> ${cliente.nome || '—'}</p>
                        <p><strong>Email:</strong> ${cliente.email || 'Não informado'}</p>
                        <p><strong>Telefone:</strong> ${cliente.telefone || 'Não informado'}</p>
                        <p><strong>Data da Compra:</strong> ${cliente.data_criacao ? new Date(cliente.data_criacao).toLocaleDateString('pt-BR') : '—'}</p>
                    `;
                    document.getElementById('cliente_info').classList.remove('hidden');
                    return;
                }

                // Fallback
                document.getElementById('cliente_info').classList.add('hidden');
            },
            error: function() {
                alert('Erro ao processar a requisição');
            }
        });
    }
    
    // Buscar automaticamente quando o campo de bilhete for alterado
    document.getElementById('numero_sorteio').addEventListener('input', function() {
        if (this.value.length >= 3) { // Buscar quando tiver pelo menos 3 caracteres
            buscarClientePorBilhete();
        }
    });

    // Limpar campos
    document.getElementById('btnLimpar').addEventListener('click', function() {
        document.getElementById('numero_sorteio').value = '';
        document.getElementById('vencedor_sorteio').value = '';
        document.getElementById('cliente_id').value = '';
        document.getElementById('cliente_info').classList.add('hidden');
        document.getElementById('sem_ganhador').checked = true;
    });

    // Se marcar "sem ganhador", limpa os campos
    document.getElementById('sem_ganhador').addEventListener('change', function(){
        if (this.checked) {
            document.getElementById('vencedor_sorteio').value = '';
            document.getElementById('cliente_id').value = '';
        }
    });
    </script>
</body>
</html>


