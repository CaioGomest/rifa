<?php
require("header.php");
require("../functions/functions_afiliados.php");

$usuario_id = intval($_SESSION['usuario']['usuario_id']);

// Tratamento de erros para a consulta principal
try {
    // Buscar dados do afiliado com informações bancárias
    $query = "SELECT 
        u.*,
        ca.*,
        (SELECT COUNT(*) FROM lista_pedidos WHERE afiliado_id = u.usuario_id) as total_pedidos,
        COALESCE((SELECT SUM(valor_total) FROM lista_pedidos WHERE afiliado_id = u.usuario_id), 0) as total_vendas,
        COALESCE((SELECT SUM(valor_total * ca.porcentagem_comissao / 100) FROM lista_pedidos WHERE afiliado_id = u.usuario_id), 0) as total_comissoes
    FROM usuarios u
    LEFT JOIN configuracoes_afiliados ca ON ca.usuario_id = u.usuario_id
    WHERE u.usuario_id = ?";

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception("Erro ao preparar consulta: " . $conn->error);
    }

    $stmt->bind_param("i", $usuario_id);
    if (!$stmt->execute()) {
        throw new Exception("Erro ao executar consulta: " . $stmt->error);
    }

    $result = $stmt->get_result();
    if (!$result) {
        throw new Exception("Erro ao obter resultado: " . $stmt->error);
    }

    $afiliado = $result->fetch_assoc();
    if (!$afiliado) {
        throw new Exception("Afiliado não encontrado.");
    }

} catch (Exception $e) {
    $_SESSION['erro'] = "Erro ao carregar dados do afiliado: " . $e->getMessage();
    header("Location: logout.php");
    exit;
}

// Sanitização dos parâmetros de filtro
$filtro_data_inicio = validarData($_GET['data_inicio'] ?? null);
$filtro_data_fim = validarData($_GET['data_fim'] ?? null);
$filtro_status = filter_var($_GET['status'] ?? null, FILTER_VALIDATE_INT);

// Buscar comissões do afiliado com tratamento de erros
try {
    $comissoes = listaComissao($conn, $usuario_id, $filtro_data_inicio, $filtro_data_fim, $filtro_status);
    if ($comissoes === false) {
        throw new Exception("Erro ao buscar comissões");
    }
} catch (Exception $e) {
    $comissoes = [];
    $_SESSION['erro'] = "Erro ao carregar comissões: " . $e->getMessage();
}

// Função auxiliar para formatação segura de números
function formatarNumero($valor)
{
    return number_format(floatval($valor), 2, ',', '.');
}

// Função auxiliar para escapar strings
function escaparString($str)
{
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// Função para sanitizar strings de entrada
function sanitizarString($str)
{
    if (empty($str)) {
        return null;
    }
    // Remove caracteres especiais e HTML
    $str = strip_tags($str);
    $str = htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    return trim($str);
}

// Função para validar data
function validarData($data)
{
    if (empty($data)) {
        return null;
    }
    $data = sanitizarString($data);
    // Verifica se a data está no formato correto (YYYY-MM-DD)
    if (preg_match("/^\d{4}-\d{2}-\d{2}$/", $data)) {
        // Validar se a data é válida
        $date_parts = explode('-', $data);
        if (count($date_parts) == 3 && checkdate($date_parts[1], $date_parts[2], $date_parts[0])) {
            return $data;
        }
    }
    return null;
}

// Buscar vendas do afiliado com tratamento de erros
try {
    $vendas = listaVendasAfiliados($conn, null, null, null, $filtro_data_inicio, $filtro_data_fim, 1, null, null, null, null, null, $_SESSION['usuario']['usuario_id']);
    if ($vendas === false) {
        throw new Exception("Erro ao buscar vendas do afiliado");
    }
} catch (Exception $e) {
    $_SESSION['erro'] = "Erro ao carregar vendas: " . $e->getMessage();
    $vendas = [['valor_total' => 0]]; // Valor padrão para evitar erros
}



// Calcular totais com validação
$total_vendas = isset($vendas[0]['valor_total']) ? floatval($vendas[0]['valor_total']) : 0;

$total_comissoes = 0;
if ($total_vendas > 0 && isset($afiliado['porcentagem_comissao'])) {
    $porcentagem = floatval($afiliado['porcentagem_comissao']);
    $total_comissoes = ($total_vendas * ($porcentagem / 100));
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <title>Dashboard do Afiliado</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
</head>

<body class="bg-gray-100 text-gray-900 dark:bg-[#18181B] dark:text-white">
    <div class="flex h-screen">
        <?php require("sidebar.php"); ?>

        <main class="flex-1 p-6 overflow-y-auto">
            <?php if (isset($_SESSION['erro'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                    <span class="block sm:inline"><?= escaparString($_SESSION['erro']) ?></span>
                    <?php unset($_SESSION['erro']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['sucesso'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6"
                    role="alert">
                    <span class="block sm:inline"><?= escaparString($_SESSION['sucesso']) ?></span>
                    <?php unset($_SESSION['sucesso']); ?>
                </div>
            <?php endif; ?>

            <header class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold">Dashboard do Afiliado</h1>
                    <p class="text-gray-600 dark:text-gray-400">
                        <?= escaparString($afiliado['usuario_nome'] . ' ' . $afiliado['usuario_sobrenome']) ?>
                    </p>
                </div>
                <button class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-500"
                    onclick="window.location.href='configuracoes_afiliado.php'">
                    Configurações
                </button>
            </header>

            <!-- Cards de Resumo -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-md">
                    <h3 class="text-lg font-semibold mb-2">Total de Pedidos</h3>
                    <p class="text-2xl font-bold"><?= number_format($afiliado['total_pedidos']) ?></p>
                </div>
                <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-md">
                    <h3 class="text-lg font-semibold mb-2">Total de Vendas</h3>
                    <p class="text-2xl font-bold">R$ <?= number_format($total_vendas, 2, ',', '.') ?></p>
                </div>
                <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-md">
                    <h3 class="text-lg font-semibold mb-2">Total de Comissões</h3>
                    <p class="text-2xl font-bold">R$ <?= number_format($total_comissoes, 2, ',', '.') ?></p>
                </div>
                <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-md">
                    <h3 class="text-lg font-semibold mb-2">% Comissão Atual</h3>
                    <p class="text-2xl font-bold"><?= number_format($afiliado['porcentagem_comissao'], 2) ?>%</p>
                </div>
            </div>
            <!-- Filtros -->
            <div class="bg-white dark:bg-[#27272A] p-4 rounded-lg shadow-md mb-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Data Início</label>
                        <input type="date" name="data_inicio" value="<?= escaparString($filtro_data_inicio) ?>"
                            class="w-full p-2 border rounded-md dark:bg-[#3F3F46] dark:border-gray-600">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Data Fim</label>
                        <input type="date" name="data_fim" value="<?= escaparString($filtro_data_fim) ?>"
                            class="w-full p-2 border rounded-md dark:bg-[#3F3F46] dark:border-gray-600">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Status</label>
                        <select name="status"
                            class="w-full p-2 border rounded-md dark:bg-[#3F3F46] dark:border-gray-600">
                            <option value="">Todos</option>
                            <option value="1" <?= ($filtro_status === 1) ? 'selected' : ''; ?>>Pendente</option>
                            <option value="2" <?= ($filtro_status === 2) ? 'selected' : ''; ?>>Pago</option>
                            <option value="3" <?= ($filtro_status === 3) ? 'selected' : ''; ?>>Cancelado</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-500">
                            Filtrar
                        </button>
                        <?php if (!empty($_GET)): ?>
                            <a href="<?= $_SERVER['PHP_SELF'] ?>"
                                class="ml-2 bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-400">
                                Limpar
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Histórico de Comissões -->
            <div class="bg-white dark:bg-[#27272A] p-4 rounded-lg shadow-md overflow-x-auto mb-6">
                <h2 class="text-lg font-semibold mb-4 px-2">Histórico de Pedidos</h2>
                <table class="w-full">
                    <thead class="bg-gray-50 dark:bg-[#3F3F46]">
                        <tr>
                            <th class="p-2 text-left">Data</th>
                            <th class="p-2 text-left">Pedido</th>
                            <th class="p-2 text-left">Cliente</th>
                            <th class="p-2 text-left">Campanha</th>
                            <th class="p-2 text-right">Valor Venda</th>
                            <th class="p-2 text-right">% Comissão</th>
                            <th class="p-2 text-right">Valor Comissão</th>
                            <th class="p-2 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comissoes as $comissao): ?>
                            <tr class="border-t border-gray-200 dark:border-gray-700">
                                <td class="p-2"><?= date('d/m/Y H:i', strtotime($comissao['data_pedido'])) ?></td>
                                <td class="p-2"><?= escaparString($comissao['token_pedido']) ?></td>
                                <td class="p-2"><?= escaparString($comissao['cliente_nome']) ?></td>
                                <td class="p-2"><?= escaparString($comissao['campanha_nome']) ?></td>
                                <td class="p-2 text-right">R$ <?= formatarNumero($comissao['valor_venda']) ?></td>
                                <td class="p-2 text-right"><?= formatarNumero($comissao['porcentagem']) ?>%</td>
                                <td class="p-2 text-right">R$ <?= formatarNumero($comissao['valor_comissao']) ?></td>
                                <td class="p-2 text-center">
                                    <?php
                                    $status_classes = classeStatusPedido($comissao);
                                    $status_textos = textoStatusPedido($comissao);
                                    ?>
                                    <span class="<?php echo $status_classes; ?> text-white px-2 py-1 rounded text-sm">
                                        <?php echo $status_textos; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($comissoes)): ?>
                            <tr>
                                <td colspan="8" class="p-4 text-center">Nenhum Pedido encontrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>
</body>

</html>