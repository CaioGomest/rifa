<?php
require_once("header.php");
require_once("../functions/functions_pedidos.php");
require_once("../functions/functions_campanhas.php");

// Configurações para o modo escuro
$config = listaInformacoes($conn);
$isDarkMode = $config['tema'] == 'escuro';

// Verificar se é edição
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$pedido = null;

if ($id > 0) {
    $sql = "SELECT p.*, c.nome as campanha_nome, cl.nome as cliente_nome 
            FROM lista_pedidos p 
            LEFT JOIN campanhas c ON c.id = p.campanha_id 
            LEFT JOIN clientes cl ON cl.id = p.cliente_id
            WHERE p.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $pedido = $result->fetch_assoc();
}

// Buscar todas as campanhas (removido o filtro de status)
$sql = "SELECT id, nome FROM campanhas WHERE flag_exclusao = 0";
$campanhas = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// Buscar todos os clientes
$sql = "SELECT id, nome FROM clientes ORDER BY nome ASC";
$clientes = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $campanha_id = $_POST['campanha_id'];
    $cliente_id = $_POST['cliente_id'];
    
    // Buscar nome da campanha para usar como nome do produto
    $sql = "SELECT nome FROM campanhas WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $campanha_id);
    $stmt->execute();
    $campanha = $stmt->get_result()->fetch_assoc();
    $nome_produto = $campanha['nome'];
    
    $quantidade = $_POST['quantidade'];
    $numeros = $_POST['numeros'];
    $valor_total = floatval($_POST['valor_total']);
    $status = $_POST['status'];
    $metodo_pagamento = isset($_POST['metodo_pagamento']) ? $_POST['metodo_pagamento'] : null;
    
    // Gerar token do pedido
    $token_pedido = uniqid();
    
    if ($id > 0) {
        // Atualizar pedido existente
        $sql = "UPDATE lista_pedidos SET 
                campanha_id = ?, 
                cliente_id = ?,
                nome_produto = ?,
                quantidade = ?,
                numeros_pedido = ?,
                valor_total = ?,
                status = ?,
                metodo_pagamento = ?,
                data_atualizacao = NOW()
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iisssdisi", $campanha_id, $cliente_id, $nome_produto, $quantidade, $numeros, $valor_total, $status, $metodo_pagamento, $id);
    } else {
        // Inserir novo pedido
        $sql = "INSERT INTO lista_pedidos (campanha_id, cliente_id, nome_produto, quantidade, numeros_pedido, valor_total, status, metodo_pagamento, token_pedido, data_criacao) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iisssdiss", $campanha_id, $cliente_id, $nome_produto, $quantidade, $numeros, $valor_total, $status, $metodo_pagamento, $token_pedido);
    }
    
    if ($stmt->execute()) 
    {
        echo '<script>window.location.href = "pedidos.php?success=1";</script>';
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR" class="<?php echo $isDarkMode ? 'dark' : ''; ?>">
<head>
    <title><?php echo $id ? 'Editar' : 'Novo'; ?> Pedido</title>
    <script>
      // Define o tema do banco para o gerenciador
      window.themeFromBank = '<?php echo $config['tema']; ?>';
    </script>
    <script src="<?php echo asset('assets/js/theme-manager.js'); ?>"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo asset('assets/css/dark-theme.css'); ?>">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {}
            }
        }
    </script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 dark:bg-[#18181B] text-gray-900 dark:text-gray-100">
    <div class="flex min-h-screen">
        <?php require_once("sidebar.php"); ?>
        
        <div class="flex-1">
            <div class="container mx-auto px-4 py-8">
                <div class="bg-white dark:bg-[#27272A] rounded-lg shadow-lg p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h1 class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $id ? 'Editar' : 'Novo'; ?> Pedido</h1>
                        <a href="pedidos.php" class="bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600 dark:bg-gray-600 dark:hover:bg-gray-700">
                            Voltar
                        </a>
                    </div>
                    
                    <form method="POST" class="space-y-6">
                        <!-- Campanha e Cliente -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Campanha</label>
                                <select name="campanha_id" required class="mt-1 block w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 py-2 px-3 shadow-sm focus:border-purple-500 focus:outline-none focus:ring-purple-500 text-gray-900 dark:text-white">
                                    <option value="">Selecione uma campanha</option>
                                    <?php foreach ($campanhas as $campanha): ?>
                                        <option value="<?php echo $campanha['id']; ?>" <?php echo ($pedido && $pedido['campanha_id'] == $campanha['id']) ? 'selected' : ''; ?>>
                                            <?php echo $campanha['nome']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Cliente</label>
                                <select name="cliente_id" required class="mt-1 block w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 py-2 px-3 shadow-sm focus:border-purple-500 focus:outline-none focus:ring-purple-500 text-gray-900 dark:text-white">
                                    <option value="">Selecione um cliente</option>
                                    <?php foreach ($clientes as $cliente): ?>
                                        <option value="<?php echo $cliente['id']; ?>" <?php echo ($pedido && $pedido['cliente_id'] == $cliente['id']) ? 'selected' : ''; ?>>
                                            <?php echo $cliente['nome']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Quantidade e Números -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Quantidade</label>
                                <input type="number" name="quantidade" required min="1"
                                       value="<?php echo $pedido ? $pedido['quantidade'] : ''; ?>"
                                       class="mt-1 block w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 py-2 px-3 shadow-sm focus:border-purple-500 focus:outline-none focus:ring-purple-500 text-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Números</label>
                                <input type="text" name="numeros" required
                                       value="<?php echo $pedido ? $pedido['numeros_pedido'] : ''; ?>"
                                       placeholder="Ex: 1,2,3,4,5"
                                       class="mt-1 block w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 py-2 px-3 shadow-sm focus:border-purple-500 focus:outline-none focus:ring-purple-500 text-gray-900 dark:text-white">
                            </div>
                        </div>

                        <!-- Valor, Status e Método -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Valor Total</label>
                                <input type="number" name="valor_total" required step="0.01" min="0"
                                       value="<?php echo $pedido ? $pedido['valor_total'] : ''; ?>"
                                       class="mt-1 block w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 py-2 px-3 shadow-sm focus:border-purple-500 focus:outline-none focus:ring-purple-500 text-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Status</label>
                                <select name="status" required class="mt-1 block w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 py-2 px-3 shadow-sm focus:border-purple-500 focus:outline-none focus:ring-purple-500 text-gray-900 dark:text-white">
                                    <option value="0" <?php echo ($pedido && $pedido['status'] == 0) ? 'selected' : ''; ?>>Pendente</option>
                                    <option value="1" <?php echo ($pedido && $pedido['status'] == 1) ? 'selected' : ''; ?>>Pago</option>
                                    <option value="2" <?php echo ($pedido && $pedido['status'] == 2) ? 'selected' : ''; ?>>Cancelado</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Método de Pagamento</label>
                                <select name="metodo_pagamento" class="mt-1 block w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 py-2 px-3 shadow-sm focus:border-purple-500 focus:outline-none focus:ring-purple-500 text-gray-900 dark:text-white">
                                    <option value="">Selecione o método</option>
                                    <option value="manual" <?php echo ($pedido && $pedido['metodo_pagamento'] == 'manual') ? 'selected' : ''; ?>>Manual</option>
                                    <option value="pix" <?php echo ($pedido && $pedido['metodo_pagamento'] == 'pix') ? 'selected' : ''; ?>>PIX</option>
                                    <option value="mercadopago" <?php echo ($pedido && $pedido['metodo_pagamento'] == 'mercadopago') ? 'selected' : ''; ?>>Mercado Pago</option>
                                    <option value="pay2m" <?php echo ($pedido && $pedido['metodo_pagamento'] == 'pay2m') ? 'selected' : ''; ?>>Pay2M</option>
                                    <option value="paggue" <?php echo ($pedido && $pedido['metodo_pagamento'] == 'paggue') ? 'selected' : ''; ?>>Paggue</option>
                                </select>
                            </div>
                        </div>

                        <!-- Botão de Submit -->
                        <div class="flex justify-end">
                            <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 dark:bg-purple-700 dark:hover:bg-purple-800">
                                <?php echo $id ? 'Atualizar' : 'Cadastrar'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Função para calcular o valor total
        function calcularValorTotal() {
            let numeros = document.querySelector('input[name="numeros"]').value;
            let quantidade = numeros.split(',').filter(num => num.trim() !== '').length;
            document.querySelector('input[name="quantidade"]').value = quantidade;
            
            let campanhaSelect = document.querySelector('select[name="campanha_id"]');
            if (campanhaSelect.value) {
                let campanhaId = campanhaSelect.value;
                fetch(`ajax/ajax_campanha.php?id=${campanhaId}`)
                    .then(response => response.json())
                    .then(data => {
                        console.log('Resposta da API:', data); // Debug
                        if (data.preco) {
                            let valorPorNumero = parseFloat(data.preco);
                            let valorTotal = quantidade * valorPorNumero;
                            console.log('Valor por número:', valorPorNumero); // Debug
                            console.log('Quantidade:', quantidade); // Debug
                            console.log('Valor total:', valorTotal); // Debug
                            document.querySelector('input[name="valor_total"]').value = valorTotal.toFixed(2);
                        } else {
                            console.error('Preço não encontrado na resposta:', data);
                        }
                    })
                    .catch(error => {
                        console.error('Erro ao buscar valor da campanha:', error);
                    });
            }
        }

        // Formatar números e calcular valores
        document.querySelector('input[name="numeros"]').addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^0-9,]/g, '');
            e.target.value = value;
            calcularValorTotal();
        });

        // Recalcular quando mudar a campanha
        document.querySelector('select[name="campanha_id"]').addEventListener('change', function() {
            calcularValorTotal();
        });

        // Calcular valor inicial se já houver números preenchidos
        if (document.querySelector('input[name="numeros"]').value) {
            calcularValorTotal();
        }
    </script>
</body>
</html>
