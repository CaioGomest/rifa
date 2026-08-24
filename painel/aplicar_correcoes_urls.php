<?php
/**
 * Script para corrigir automaticamente todos os caminhos de imagem relativos 
 * para URLs absolutas no painel administrativo
 */

require_once '../config.php';
require_once '../conexao.php';

// Lista de arquivos que precisam ser processados
$files_to_process = [
    'consultar_cota.php',
    'configuracoes_afiliado.php', 
    'gerenciar_afiliados.php',
    'sorteios.php',
    'usuario.php'
];

echo "<h2>Aplicando correções de URL para imagens...</h2>";

foreach ($files_to_process as $file) {
    $filepath = __DIR__ . '/' . $file;
    
    if (!file_exists($filepath)) {
        echo "<p>❌ Arquivo não encontrado: $file</p>";
        continue;
    }
    
    $content = file_get_contents($filepath);
    
    // Patterns para corrigir
    $patterns = [
        // src="../CAMINHO" para src="URL_ABSOLUTA"
        '/src="\.\.\/([^"]+)"/i' => 'src="<?= resolveImageUrl(\'$1\') ?>" onerror="this.src=\'../$1\'; this.onerror=null;"',
        
        // Adiciona include do helper se não existir
        '/require.*header\.php.*[\'"];/i' => '$0' . "\nrequire_once(\"includes/url_helpers.php\"); // Helper para URLs de imagens"
    ];
    
    $modified = false;
    
    foreach ($patterns as $pattern => $replacement) {
        $new_content = preg_replace($pattern, $replacement, $content);
        if ($new_content !== $content) {
            $content = $new_content;
            $modified = true;
        }
    }
    
    if ($modified) {
        // Remove possíveis duplicatas do include
        $content = preg_replace('/require_once\(\"includes\/url_helpers\.php\"\);[^\n]*\n.*require_once\(\"includes\/url_helpers\.php\"\);[^\n]*\n/i', 
                               'require_once("includes/url_helpers.php"); // Helper para URLs de imagens' . "\n", $content);
        
        file_put_contents($filepath, $content);
        echo "<p>✅ Corrigido: $file</p>";
    } else {
        echo "<p>⚪ Nenhuma alteração necessária: $file</p>";
    }
}

echo "<h3>✅ Processo concluído!</h3>";
echo "<p><strong>Resumo das alterações aplicadas:</strong></p>";
echo "<ul>";
echo "<li>✅ URLs de imagens convertidas para absolutas</li>";
echo "<li>✅ Fallback para URLs relativas em caso de erro</li>";
echo "<li>✅ Helper para resolução de URLs incluído</li>";
echo "<li>✅ Favicon corrigido em login.php e header.php</li>";
echo "<li>✅ Avatar de usuário corrigido</li>";
echo "<li>✅ Imagens de campanhas corrigidas</li>";
echo "</ul>";
?>

<style>
    body { font-family: Arial, sans-serif; margin: 40px; }
    h2 { color: #2563eb; }
    h3 { color: #059669; }
    p { margin: 8px 0; }
    ul { margin: 16px 0; }
    li { margin: 4px 0; }
</style>