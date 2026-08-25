<?php
/**
 * Tela de criação/edição de campanha. Mantém a sidebar padrão do painel;
 * a barra de topo é enxuta (breadcrumb, não repete o header genérico) pra
 * sobrar mais espaço pro formulário e pro preview ao vivo.
 */
require_once(__DIR__ . "/../functions/functions_pedidos.php");
require_once(__DIR__ . "/../functions/functions_campanhas.php");
require_once(__DIR__ . "/../functions/functions_clientes.php");
require __DIR__ . '/../functions/functions_sistema.php';
require __DIR__ . '/../functions/functions_usuarios.php';
require __DIR__ . '/../functions/functions_uploads.php';
require __DIR__ . '/../conexao.php';
require_once(__DIR__ . '/../config.php');
require __DIR__ . '/includes/url_helpers.php';
require_once __DIR__ . '/auth_check.php';

$config = listaInformacoes($conn);
$isDarkMode = $config['tema'] == 'escuro';

$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$campanha = [];
if ($id > 0) {
    $existente = listaCampanhas($conn, $id);
    if (!empty($existente)) $campanha = $existente[0];
}

if (empty($_SESSION['csrf_campanha'])) {
    $_SESSION['csrf_campanha'] = bin2hex(random_bytes(32));
}

$status_atual = $campanha['status'] ?? null;
$rotulo_status = $status_atual === null ? ['Rascunho', 'ce-badge-rascunho']
    : ($status_atual == 1 ? ['Ativa', 'ce-badge-ativa'] : ['Inativa', 'ce-badge-inativa']);
?>
<!DOCTYPE html>
<html lang="pt-BR" class="<?= $isDarkMode ? 'dark' : '' ?>">
<head>
    <meta charset="UTF-8">
    <title><?= $id ? 'Editar campanha' : 'Nova campanha' ?> - <?= htmlspecialchars($config['titulo']) ?></title>
    <link rel="icon" type="image/png" href="<?= obtemUrlImagem($config['logo']) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class', theme: { extend: {} } }</script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/campanha_editor_shared.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body class="bg-gray-100 text-gray-800 dark:bg-[#18181B] dark:text-white h-screen overflow-hidden">
    <div class="flex h-full">
        <?php require __DIR__ . '/includes/sidebar_compacta.php'; ?>

        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Barra de topo (breadcrumb, enxuta) -->
            <div class="ce-topbar">
                <div class="flex items-center gap-3 min-w-0">
                    <a href="campanhas.php" class="ce-voltar" title="Voltar para campanhas">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </a>
                    <div class="min-w-0">
                        <p class="ce-crumb"><a href="campanhas.php">Campanhas</a> / <?= $id ? 'Editar' : 'Nova' ?></p>
                        <div class="flex items-center gap-2">
                            <h1 class="text-sm font-semibold truncate"><?= $id ? htmlspecialchars($campanha['nome'] ?? '') : 'Nova campanha' ?></h1>
                            <span class="ce-badge <?= $rotulo_status[1] ?>"><?= $rotulo_status[0] ?></span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-3 flex-shrink-0">
                    <button type="button" id="btnSalvarCampanha" onclick="salvarCampanha(event)" class="ce-btn ce-btn-primary">Salvar campanha</button>
                </div>
            </div>

            <!-- Abas -->
            <nav class="ce-tabs">
                <?php
                $abas = [
                    'dados' => ['📋', 'Dados'],
                    'imagens' => ['🖼️', 'Imagens'],
                    'desconto' => ['💸', 'Desconto'],
                    'ranking' => ['🏆', 'Ranking'],
                    'ganhadores' => ['🎉', 'Ganhadores'],
                    'cotas_premiadas' => ['⭐', 'Cotas Premiadas'],
                    'gamificacao' => ['🎰', 'Roleta/Raspadinha'],
                ];
                $primeira = true;
                foreach ($abas as $chave => [$icone, $rotulo]):
                    $classe = $primeira ? 'ce-tab-pill ativa' : 'ce-tab-pill';
                    $primeira = false;
                    ?>
                    <button type="button" class="tab-link <?= $classe ?>" data-tab="tab-<?= $chave ?>"><?= $icone ?> <?= $rotulo ?></button>
                <?php endforeach; ?>
            </nav>

            <!-- Corpo: formulário + preview lado a lado -->
            <div class="flex-1 overflow-hidden flex">
                <div class="w-full lg:w-[440px] xl:w-[480px] flex-shrink-0 overflow-y-auto p-4 lg:p-5">
                    <form id="formCampanha" onsubmit="return false;">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <div id="tab-dados" class="tab-pane"><?php include __DIR__ . '/includes/campanha_secoes/_dados.php'; ?></div>
                        <div id="tab-imagens" class="tab-pane hidden"><?php include __DIR__ . '/includes/campanha_secoes/_imagens.php'; ?></div>
                        <div id="tab-desconto" class="tab-pane hidden"><?php include __DIR__ . '/includes/campanha_secoes/_desconto.php'; ?></div>
                        <div id="tab-ranking" class="tab-pane hidden"><?php include __DIR__ . '/includes/campanha_secoes/_ranking.php'; ?></div>
                        <div id="tab-ganhadores" class="tab-pane hidden"><?php include __DIR__ . '/includes/campanha_secoes/_ganhadores.php'; ?></div>
                        <div id="tab-cotas_premiadas" class="tab-pane hidden"><?php include __DIR__ . '/includes/campanha_secoes/_cotas_premiadas.php'; ?></div>
                        <div id="tab-gamificacao" class="tab-pane hidden"><?php include __DIR__ . '/includes/campanha_secoes/_gamificacao.php'; ?></div>
                    </form>
                </div>

                <!-- Preview ao vivo: moldura de celular, ocupa todo o espaço restante -->
                <div class="hidden lg:block flex-1 border-l border-gray-200 dark:border-gray-700 relative min-w-0">
                    <div class="absolute top-0 left-0 right-0 bg-white/80 dark:bg-[#27272A]/80 backdrop-blur px-4 py-2 text-xs font-medium text-gray-500 dark:text-gray-400 z-10 flex items-center justify-between">
                        <span>👁️ Preview ao vivo</span>
                        <div class="flex items-center gap-3">
                            <span id="previewCarregando" class="opacity-0 transition-opacity">Atualizando...</span>
                            <?php if ($id): ?>
                                <a href="../campanha.php?id=<?= $id ?>&preview=1" target="_blank" title="Abrir preview em tela cheia numa aba nova" class="hover:text-purple-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="ce-preview-painel">
                        <?php if ($id): ?>
                            <div class="ce-phone-frame">
                                <div class="ce-phone-tela">
                                    <div class="ce-phone-notch"></div>
                                    <iframe id="previewFrame" class="ce-preview-frame" src="../campanha.php?id=<?= $id ?>&preview=1"></iframe>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-center text-gray-500 dark:text-gray-400 px-8 text-sm">Preencha o nome da campanha para começar a ver o preview ao vivo.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>window.CSRF_CAMPANHA = "<?= $_SESSION['csrf_campanha'] ?>";</script>
    <script src="js/campanha_editor_shared.js"></script>
    <script>
        document.querySelectorAll('.tab-link').forEach(link => {
            link.addEventListener('click', function () {
                document.querySelectorAll('.tab-link').forEach(l => l.classList.remove('ativa'));
                this.classList.add('ativa');
                document.querySelectorAll('.tab-pane').forEach(p => p.classList.add('hidden'));
                document.getElementById(this.dataset.tab).classList.remove('hidden');
            });
        });
    </script>
</body>
</html>
