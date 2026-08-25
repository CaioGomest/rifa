<?php
/**
 * Sidebar compacta (rail de ícones) para telas de edição focada
 * (campanha_novo*.php). Mesmos destinos da sidebar.php padrão, só que
 * sem rótulos — menos espaço ocupado, mais foco no conteúdo.
 * Espera $config (array, de listaInformacoes()) já definido pela página.
 */
$pagina_atual = basename($_SERVER['PHP_SELF'], '.php');
$itens_rail = [
    ['index', 'fa-home', 'Dashboard'],
    ['campanhas', 'fa-bullhorn', 'Campanhas'],
    ['pedidos', 'fa-shopping-cart', 'Pedidos'],
    ['clientes', 'fa-users', 'Clientes'],
    ['usuarios', 'fa-user-cog', 'Usuários'],
    ['gerenciar_afiliados', 'fa-handshake', 'Afiliados'],
    ['relatorios', 'fa-chart-bar', 'Relatórios'],
    ['configuracoes', 'fa-cog', 'Configurações'],
];
$ativo_para = ['campanha_novo' => 'campanhas', 'campanha_novo2' => 'campanhas', 'campanha_novo3' => 'campanhas', 'campanha' => 'campanhas'];
$pagina_ativa = $ativo_para[$pagina_atual] ?? $pagina_atual;
?>
<aside class="w-16 flex-shrink-0 bg-white dark:bg-[#27272A] border-r border-gray-200 dark:border-gray-700 flex flex-col items-center py-3 gap-1">
    <?php if (!empty($config['logo'])): ?>
        <a href="index.php" class="mb-3">
            <img src="<?= obtemUrlImagem($config['logo']) ?>" alt="Logo" class="w-8 h-8 rounded-lg object-cover">
        </a>
    <?php endif; ?>
    <?php foreach ($itens_rail as [$destino, $icone, $rotulo]): $ativo = $pagina_ativa === $destino; ?>
        <a href="<?= $destino ?>.php" title="<?= $rotulo ?>"
           class="w-10 h-10 flex items-center justify-center rounded-xl transition-colors <?= $ativo ? 'bg-purple-100 dark:bg-purple-900/40 text-purple-600 dark:text-purple-400' : 'text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-600 dark:hover:text-gray-200' ?>">
            <i class="fas <?= $icone ?>"></i>
        </a>
    <?php endforeach; ?>
    <div class="mt-auto flex flex-col items-center gap-1">
        <a href="logout.php" title="Sair" class="w-10 h-10 flex items-center justify-center rounded-xl text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</aside>
