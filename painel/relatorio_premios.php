<?php
require_once("header.php");
require_once("../functions/functions_relatorios.php");
require_once("../functions/functions_pedidos.php");
require_once("../functions/functions_sistema.php");

// Filtros
$datetime_inicio = $_GET['datetime_inicio'] ?? date('Y-m-d', strtotime('-30 days')) . 'T00:00';
$datetime_fim = $_GET['datetime_fim'] ?? date('Y-m-d') . 'T23:59';
$campanha = $_GET['campanha'] ?? '';
$status = $_GET['status'] ?? '';
$metodo = $_GET['metodo'] ?? '';

// Extrair data e hora dos campos datetime-local
$data_inicio = date('Y-m-d', strtotime($datetime_inicio));
$hora_inicio = date('H:i', strtotime($datetime_inicio));
$data_fim = date('Y-m-d', strtotime($datetime_fim));
$hora_fim = date('H:i', strtotime($datetime_fim));

// Combinar data e hora para filtros precisos
$data_inicio_completa = $data_inicio . ' ' . $hora_inicio . ':00';
$data_fim_completa = $data_fim . ' ' . $hora_fim . ':59';
$inicioTS = strtotime($data_inicio_completa);
$fimTS = strtotime($data_fim_completa);

// Buscar campanhas para o filtro
$campanhas = listaCampanhas($conn);

// Obter pedidos que possam conter prêmios dentro do período/filters
// Observação: como os prêmios de roleta/raspadinha ficam em JSON, buscamos os pedidos
// e filtramos em PHP.
$limite     = 20;
$pagina = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$pular = ($pagina - 1) * $limite;

$pedidos_raw = listaPedidos($conn, null, null, $campanha, $data_inicio_completa, $data_fim_completa, ($status !== '' ? $status : null), $metodo, null, null);

// Função utilitária para tentar decodificar JSON com segurança
function tentaDecodificarJson($json) {
    if (!is_string($json) || trim($json) === '') return null;
    $d = json_decode($json, true);
    return is_array($d) ? $d : null;
}

// Normaliza o campo cota_premiada que pode vir como JSON ou CSV
function interpretaCotasPremiadas($valor) {
    if ($valor === null) return [];
    if (is_array($valor)) return $valor;
    if (!is_string($valor)) return [];
    $valor = trim($valor);
    if ($valor === '') return [];

    // Tenta JSON primeiro (ex.: ["02","15"]) ou {"cotas":[...]}
    $json = json_decode($valor, true);
    if (is_array($json)) {
        $arr = $json;
        if (isset($arr['cotas']) && is_array($arr['cotas'])) {
            $arr = $arr['cotas'];
        }
        return array_values(array_filter(array_map(function($n){
            return is_numeric($n) ? (int)$n : (string)$n;
        }, $arr), function($v){ return $v !== '' && $v !== null; }));
    }

    // Fallback: CSV (ex.: "02,15, 123")
    $parts = preg_split('/\s*,\s*/', $valor);
    $parts = array_values(array_filter($parts, function($v){ return $v !== '' && $v !== null; }));
    return $parts;
}

// Extrair prêmios de cada pedido
$premios = [];
foreach ($pedidos_raw as $pedido) {
    $pedidoId = intval($pedido['id']);
    $campanhaId = intval($pedido['campanha_id']);
    $clienteNome = $pedido['cliente_nome'];
    $clienteTelefone = $pedido['cliente_telefone'];
    $campanhaNome = $pedido['campanha_nome'];
    $dataPedido = !empty($pedido['data_atualizacao']) ? $pedido['data_atualizacao'] : $pedido['data_criacao'];

    // 1) Prêmios de roleta/raspadinha vindos do campo JSON 'jogos'
    $dadosJogos = tentaDecodificarJson($pedido['jogos'] ?? '');
    if (is_array($dadosJogos) && isset($dadosJogos['jogos'])) {
        foreach (['roleta','raspadinha'] as $tipo) {
            if (!isset($dadosJogos['jogos'][$tipo]['premios'])) continue;
            $listaPremios = $dadosJogos['jogos'][$tipo]['premios'];
            if (!is_array($listaPremios)) continue;
            foreach ($listaPremios as $idx => $p) {
                // Compatibilidade: pode ser string ou array com campos
                if (is_array($p)) {
                    $nome = $p['nome'] ?? '';
                    $data = $p['data'] ?? $dataPedido;
                    $resgatado = !empty($p['resgatado']);
                } else {
                    $nome = (string)$p;
                    $data = $dataPedido;
                    $resgatado = false;
                }
                // Filtra pelo range de data dos prêmios usando timestamp
                $dataTS = $data ? strtotime($data) : false;
                if ($dataTS !== false && ($dataTS < $inicioTS || $dataTS > $fimTS)) {
                    continue;
                }
                $premios[] = [
                    'pedido_id' => $pedidoId,
                    'campanha_id' => $campanhaId,
                    'campanha_nome' => $campanhaNome,
                    'cliente_nome' => $clienteNome,
                    'cliente_telefone' => $clienteTelefone,
                    'tipo' => $tipo,
                    'premio' => $nome,
                    'data' => $data,
                    'resgatado' => $resgatado,
                    'metodo' => $pedido['metodo_pagamento'] ?? '',
                    'premio_index' => $idx,
                    'premio_id' => md5($pedidoId . '_' . $tipo . '_' . $idx . '_' . $nome)
                ];
            }
        }
    }

    // 2) Cotas premiadas do pedido (campo lista_pedidos.cota_premiada - CSV ou JSON)
    if (!empty($pedido['cota_premiada'])) {
        $cotas = interpretaCotasPremiadas($pedido['cota_premiada']);
        if (!empty($cotas)) {
            // Data do prêmio = data da atualização/pagamento se existir, senão criação
            $dataPremio = $dataPedido;
            $dataTS = $dataPremio ? strtotime($dataPremio) : false;
            // Aplica filtro de período ao registro de cota
            if ($dataTS === false || ($dataTS >= $inicioTS && $dataTS <= $fimTS)) {
                $larguraCota = obterLarguraCotaPorCampanha($conn, $campanhaId);
                foreach ($cotas as $idx => $cota) {
                    $premios[] = [
                        'pedido_id' => $pedidoId,
                        'campanha_id' => $campanhaId,
                        'campanha_nome' => $campanhaNome,
                        'cliente_nome' => $clienteNome,
                        'cliente_telefone' => $clienteTelefone,
                        'tipo' => 'cota_premiada',
                        'premio' => 'Cota ' . formatarCotaComLargura(intval($cota), $larguraCota),
                        'data' => $dataPremio,
                        'resgatado' => null,
                        'metodo' => $pedido['metodo_pagamento'] ?? '',
                        'premio_index' => $idx,
                        'premio_id' => md5($pedidoId . '_cota_premiada_' . $idx . '_' . $cota)
                    ];
                }
            }
        }
    }
}

// Filtros adicionais por método (precaução para prêmios vindos de múltiplos pedidos)
if ($metodo !== '') {
    $premios = array_values(array_filter($premios, function($p) use ($metodo) {
        return isset($p['metodo']) && $p['metodo'] === $metodo;
    }));
}

// Ordenação por data desc
usort($premios, function($a, $b){
    return strcmp($b['data'], $a['data']);
});

// Paginação manual
$total_registros = count($premios);
$total_paginas = (int)ceil($total_registros / $limite);
$premios_pagina = array_slice($premios, $pular, $limite);

// Métricas simples
$total_roleta = 0; $total_raspadinha = 0; $total_cota = 0;
foreach ($premios as $p) {
    if ($p['tipo'] === 'roleta') $total_roleta++;
    elseif ($p['tipo'] === 'raspadinha') $total_raspadinha++;
    elseif ($p['tipo'] === 'cota_premiada') $total_cota++;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <title>Relatório de Prêmios</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-100 text-gray-800 dark:bg-[#18181B] dark:text-white min-h-screen">
    <div class="flex flex-col lg:flex-row min-h-screen">
        <?php require("sidebar.php"); ?>

        <main class="flex-1 p-4 lg:p-8 overflow-auto">
            <div class="max-w-7xl mx-auto">
                <h1 class="text-2xl font-bold mb-6">Relatório de Prêmios</h1>

                <!-- Filtros (mesmo layout do relatorio) -->
                <div class="bg-white dark:bg-[#27272A] rounded-lg shadow-lg p-4 mb-6">
                    <form method="GET" action="relatorio_premios.php" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div class="relative">
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Campanha</label>
                            <select name="campanha"
                                class="w-full border rounded-lg p-2.5 bg-white dark:bg-[#18181B] dark:border-gray-600 dark:text-white border-gray-300 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                                <option value="">Todas as campanhas</option>
                                <?php foreach ($campanhas as $camp): ?>
                                    <option value="<?php echo $camp['id']; ?>" <?php echo $campanha == $camp['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($camp['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="relative">
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Status</label>
                            <select name="status"
                                class="w-full border rounded-lg p-2.5 bg-white dark:bg-[#18181B] dark:border-gray-600 dark:text-white border-gray-300 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                                <option value="">Todos os status</option>
                                <option value="0" <?php echo $status === '0' ? 'selected' : ''; ?>>Pendente</option>
                                <option value="1" <?php echo $status === '1' ? 'selected' : ''; ?>>Pago</option>
                                <option value="2" <?php echo $status === '2' ? 'selected' : ''; ?>>Cancelado</option>
                            </select>
                        </div>

                        <div class="relative">
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Métodos</label>
                            <select name="metodo"
                                class="w-full border rounded-lg p-2.5 bg-white dark:bg-[#18181B] dark:border-gray-600 dark:text-white border-gray-300 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                                <option value="">Todos os métodos</option>
                                <option value="Pay2M" <?php echo $metodo === 'Pay2M' ? 'selected' : ''; ?>>Pay2M</option>
                                <option value="Manual" <?php echo $metodo === 'Manual' ? 'selected' : ''; ?>>Manual</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Data/Hora Início</label>
                            <input type="datetime-local" name="datetime_inicio" value="<?php echo $data_inicio . 'T' . $hora_inicio; ?>"
                                class="w-full border rounded-lg p-2.5 bg-white dark:bg-[#18181B] dark:border-gray-600 dark:text-white border-gray-300 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700 dark:text-gray-300">Data/Hora Fim</label>
                            <input type="datetime-local" name="datetime_fim" value="<?php echo $data_fim . 'T' . $hora_fim; ?>"
                                class="w-full border rounded-lg p-2.5 bg-white dark:bg-[#18181B] dark:border-gray-600 dark:text-white border-gray-300 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        </div>

                        <div class="lg:col-span-5 flex justify-end">
                            <button type="submit" class="bg-purple-600 text-white px-6 py-2.5 rounded-lg hover:bg-purple-700 transition-colors">
                                Filtrar
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Cards de resumo -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
                    <div class="bg-white dark:bg-[#27272A] rounded-lg shadow-lg p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 dark:bg-green-900">
                                <i class="fas fa-dice text-green-500"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Prêmios Roleta</p>
                                <p class="text-xl font-semibold"><?php echo number_format($total_roleta, 0, ',', '.'); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-[#27272A] rounded-lg shadow-lg p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-yellow-100 dark:bg-yellow-900">
                                <i class="fas fa-th text-yellow-500"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Prêmios Raspadinha</p>
                                <p class="text-xl font-semibold"><?php echo number_format($total_raspadinha, 0, ',', '.'); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-[#27272A] rounded-lg shadow-lg p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 dark:bg-blue-900">
                                <i class="fas fa-trophy text-blue-500"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Cotas Premiadas</p>
                                <p class="text-xl font-semibold"><?php echo number_format($total_cota, 0, ',', '.'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabela de prêmios -->
                <div class="bg-white dark:bg-[#27272A] rounded-lg shadow-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <?php if (empty($premios_pagina)): ?>
                            <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                                <i class="fas fa-gift fa-3x mb-4"></i>
                                <p class="text-lg">Nenhum prêmio encontrado para os filtros selecionados</p>
                            </div>
                        <?php else: ?>
                            <table class="w-full">
                                <thead class="bg-gray-50 dark:bg-[#3F3F46]">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Data</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Campanha</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Cliente</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Tipo</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Prêmio</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Pedido</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Resgatado</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-[#27272A] divide-y divide-gray-200 dark:divide-gray-700">
                                    <?php
                                        foreach ($premios_pagina as $item):
                                            $date = new DateTime($item['data']);
                                            $date->setTimezone(new DateTimeZone('America/Sao_Paulo'));
                                            $isCotaPremiada = ($item['tipo'] === 'cota_premiada');
                                        ?>
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo $date->format('d/m/Y H:i'); ?></td>
                                            <td class="px-6 py-4"><?php echo htmlspecialchars($item['campanha_nome']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($item['cliente_nome']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo $isCotaPremiada ? 'Cota Premiada' : ucfirst($item['tipo']); ?></td>
                                            <td class="px-6 py-4"><?php echo htmlspecialchars($item['premio']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">#<?php echo (int)$item['pedido_id']; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if ($isCotaPremiada): ?>
                                                    <span class="px-2 py-1 rounded text-xs bg-green-600 text-white">Premiada</span>
                                                <?php else: ?>
                                                    <?php if (!empty($item['resgatado'])): ?>
                                                        <span class="px-2 py-1 rounded text-xs bg-green-600 text-white cursor-pointer hover:bg-green-700 transition-colors status-badge" 
                                                              data-premio-id="<?php echo $item['premio_id']; ?>"
                                                              data-pedido-id="<?php echo $item['pedido_id']; ?>"
                                                              data-tipo="<?php echo $item['tipo']; ?>"
                                                              data-premio-index="<?php echo $item['premio_index']; ?>"
                                                              data-status="true"
                                                              title="Clique para marcar como pendente">
                                                            Resgatado
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="px-2 py-1 rounded text-xs bg-yellow-600 text-white cursor-pointer hover:bg-yellow-700 transition-colors status-badge"
                                                              data-premio-id="<?php echo $item['premio_id']; ?>"
                                                              data-pedido-id="<?php echo $item['pedido_id']; ?>"
                                                              data-tipo="<?php echo $item['tipo']; ?>"
                                                              data-premio-index="<?php echo $item['premio_index']; ?>"
                                                              data-status="false"
                                                              title="Clique para marcar como resgatado">
                                                            Pendente
                                                        </span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Paginação -->
                <?php if ($total_paginas > 1): ?>
                    <div class="flex justify-center items-center mt-6">
                        <nav class="inline-flex space-x-1">
                            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                                <?php $query = $_GET; $query['pagina'] = $i; $query_string = http_build_query($query); ?>
                                <a href="?<?php echo $query_string; ?>"
                                   class="px-3 py-1 rounded-md text-sm font-medium <?php echo $i == $pagina ? 'bg-purple-600 text-white' : 'bg-white dark:bg-[#3F3F46] text-gray-800 dark:text-white '; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Adicionar evento de clique aos badges de status
        document.querySelectorAll('.status-badge').forEach(function(badge) {
            badge.addEventListener('click', function() {
                const premioId = this.dataset.premioId;
                const pedidoId = this.dataset.pedidoId;
                const tipo = this.dataset.tipo;
                const premioIndex = this.dataset.premioIndex;
                const statusAtual = this.dataset.status === 'true';
                const novoStatus = !statusAtual;
                
                // Mostrar loading
                const textoOriginal = this.textContent;
                this.textContent = 'Atualizando...';
                this.style.pointerEvents = 'none';
                
                // Fazer requisição AJAX
                fetch('ajax/atualizar_status_premio.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        premio_id: premioId,
                        pedido_id: parseInt(pedidoId),
                        tipo: tipo,
                        premio_index: parseInt(premioIndex),
                        novo_status: novoStatus
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Atualizar o badge
                        this.textContent = data.status_texto;
                        this.dataset.status = data.novo_status ? 'true' : 'false';
                        
                        // Atualizar classes CSS completamente
                        if (data.novo_status) {
                            // Status resgatado - verde
                            this.className = 'px-2 py-1 rounded text-xs bg-green-600 text-white cursor-pointer hover:bg-green-700 transition-colors status-badge';
                            this.title = 'Clique para marcar como pendente';
                        } else {
                            // Status pendente - amarelo
                            this.className = 'px-2 py-1 rounded text-xs bg-yellow-600 text-white cursor-pointer hover:bg-yellow-700 transition-colors status-badge';
                            this.title = 'Clique para marcar como resgatado';
                        }
                        
                        // Mostrar mensagem de sucesso
                        showNotification('Status atualizado com sucesso!', 'success');
                    } else {
                        // Restaurar texto original em caso de erro
                        this.textContent = textoOriginal;
                        showNotification('Erro: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    // Restaurar texto original em caso de erro
                    this.textContent = textoOriginal;
                    showNotification('Erro de conexão. Tente novamente.', 'error');
                    console.error('Erro:', error);
                })
                .finally(() => {
                    // Reabilitar clique
                    this.style.pointerEvents = 'auto';
                });
            });
        });
    });

    // Função para mostrar notificações
    function showNotification(message, type = 'info') {
        // Criar elemento de notificação
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 transition-all duration-300 transform translate-x-full`;
        
        // Definir cor baseada no tipo
        if (type === 'success') {
            notification.classList.add('bg-green-500');
        } else if (type === 'error') {
            notification.classList.add('bg-red-500');
        } else {
            notification.classList.add('bg-blue-500');
        }
        
        notification.textContent = message;
        document.body.appendChild(notification);
        
        // Animar entrada
        setTimeout(() => {
            notification.classList.remove('translate-x-full');
        }, 100);
        
        // Remover após 3 segundos
        setTimeout(() => {
            notification.classList.add('translate-x-full');
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 3000);
    }
    </script>
</body>

</html>
