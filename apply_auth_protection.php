<?php
/**
 * Script para adicionar verificação de autorização em todas as páginas PHP
 * Execute este script uma vez para aplicar a verificação em todas as páginas
 */

function addAuthCheckToPhpFiles($directory, $authCheckFile) {
    $files = glob($directory . '/*.php');
    $updated = 0;
    $errors = 0;
    
    foreach ($files as $file) {
        // Pular arquivos especiais
        $filename = basename($file);
        if (in_array($filename, ['auth_check.php', 'header.php', 'footer.php', 'sidebar.php', 'logout.php'])) {
            continue;
        }
        
        $content = file_get_contents($file);
        
        // Verificar se já tem a verificação
        if (strpos($content, 'auth_check.php') !== false) {
            echo "Arquivo já protegido: $filename\n";
            continue;
        }
        
        // Verificar se é um arquivo PHP válido
        if (strpos($content, '<?php') === false) {
            echo "Não é um arquivo PHP válido: $filename\n";
            continue;
        }
        
        // Adicionar a verificação após a tag <?php
        $pattern = '/(<\?php\s*)/';
        $replacement = '$1' . "\n// Incluir verificação de autorização\nrequire_once '$authCheckFile';\n";
        
        $newContent = preg_replace($pattern, $replacement, $content, 1);
        
        if ($newContent && $newContent !== $content) {
            if (file_put_contents($file, $newContent)) {
                echo "Atualizado: $filename\n";
                $updated++;
            } else {
                echo "Erro ao atualizar: $filename\n";
                $errors++;
            }
        } else {
            echo "Não foi possível atualizar: $filename\n";
            $errors++;
        }
    }
    
    return ['updated' => $updated, 'errors' => $errors];
}

echo "=== Aplicando verificação de autorização ===\n\n";

// Aplicar para pasta afiliados
echo "Processando pasta afiliados...\n";
$resultAfiliados = addAuthCheckToPhpFiles(__DIR__ . '/afiliados', 'auth_check.php');
echo "Afiliados - Atualizados: {$resultAfiliados['updated']}, Erros: {$resultAfiliados['errors']}\n\n";

// Aplicar para pasta painel
echo "Processando pasta painel...\n";
$resultPainel = addAuthCheckToPhpFiles(__DIR__ . '/painel', 'auth_check.php');
echo "Painel - Atualizados: {$resultPainel['updated']}, Erros: {$resultPainel['errors']}\n\n";

echo "=== Processamento concluído ===\n";
echo "Total atualizados: " . ($resultAfiliados['updated'] + $resultPainel['updated']) . "\n";
echo "Total erros: " . ($resultAfiliados['errors'] + $resultPainel['errors']) . "\n";
?>