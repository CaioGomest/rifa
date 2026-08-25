<?php
ob_start();

require_once(__DIR__ . "/../functions/functions_pedidos.php");

require_once(__DIR__ . "/../functions/functions_campanhas.php");
require_once(__DIR__ . "/../functions/functions_clientes.php");
require __DIR__ . '/../functions/functions_sistema.php';
require __DIR__ . '/../functions/functions_usuarios.php';
require __DIR__ . '/../functions/functions_uploads.php';
require __DIR__ . '/../conexao.php';
require_once( __DIR__ . '/../config.php');
require __DIR__ . '/includes/url_helpers.php'; // Helper para URLs de imagens



$config = listaInformacoes($conn);

// Verificar login e permissão de afiliado (guard único, compartilhado com sidebar.php)
require_once __DIR__ . '/auth_check.php';

$current_page = basename($_SERVER['PHP_SELF'], '.php');
$page_title = '';

switch ($current_page) {
    case 'afiliado_relatorio':
        $page_title = 'Relatório de Afiliados';
        break;
    case 'configuracoes_afiliado':
        $page_title = 'Configurações do Afiliado';
        break;
    default:
        $page_title = 'Dashboard';
}

$isDarkMode = $config['tema'] == 'escuro';



?>

<!DOCTYPE html>
<html lang="pt-BR" class="<?php echo $isDarkMode ? 'dark' : ''; ?>">

<head>
    <title><?=$page_title . ' - ' . $config['titulo'];?></title>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="<?php echo obtemUrlImagem($config['logo']); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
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
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="<?php echo asset('assets/css/index.css'); ?>">
</head>

<body class="bg-gray-100 dark:bg-[#18181B] text-gray-900 dark:text-gray-100">
   
    <!-- Header -->
    <div class="bg-white dark:bg-[#27272A] shadow-md p-4 mb-2  flex justify-between items-center">
        <div class="flex items-center">
            <!-- Espaço para o botão do menu em mobile -->
            <div class="w-8 lg:hidden"></div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white ml-2 lg:ml-0">
                <?php
                $current_page = basename($_SERVER['PHP_SELF'], '.php');
                switch ($current_page) {
                    case 'pedidos':
                        echo 'Pedidos';
                        break;
                    case 'campanhas':
                        echo 'Campanhas';
                        break;
                    case 'usuarios':
                        echo 'Usuários';
                        break;
                    case 'clientes':
                        echo 'Clientes';
                        break;
                    case 'configuracoes':
                        echo 'Configurações';
                        break;
                    default:
                        echo 'Dashboard';
                }
                ?>
            </h1>
        </div>
        <div class="flex items-center space-x-4">
            <div class="flex items-center space-x-2">
                <span class="hidden md:inline text-sm font-medium text-gray-700 dark:text-gray-300">
                    <?= htmlspecialchars($_SESSION['usuario']['usuario_tipo'] == 2 ? 'Afiliado' : 'Admin') ?>
                </span>
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    <?= htmlspecialchars($_SESSION['usuario']['usuario_nome']) ?>
                </span>
                <?php
                if (!empty($_SESSION['usuario']['usuario_avatar'])): ?>
                    <img src="<?php echo obtemUrlImagem($_SESSION['usuario']['usuario_avatar']); ?>" alt="Foto do usuário"
                        class="w-8 h-8 rounded-full object-cover border-2 border-purple-600"
                        onerror="this.src='../<?= htmlspecialchars($_SESSION['usuario']['usuario_avatar']) ?>'; this.onerror=null;">
                <?php else: ?>
                    <div class="w-8 h-8 rounded-full bg-purple-600 flex items-center justify-center text-white font-bold">
                        <?= strtoupper(substr($_SESSION['usuario']['usuario_nome'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</body>

</html>
