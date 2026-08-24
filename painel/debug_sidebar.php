<?php
// Debug para verificar se o sidebar está carregando as configurações corretamente
session_start();

// Simular um usuário logado para teste
if (!isset($_SESSION['usuario'])) {
    $_SESSION['usuario'] = [
        'usuario_tipo' => 1,
        'usuario_nome' => 'Admin Teste'
    ];
}

require_once '../config.php';
require_once '../conexao.php';
require_once '../functions/functions_sistema.php';
require_once 'includes/url_helpers.php';

$infos = listaInformacoes($conn);

echo "<h2>Debug do Sidebar</h2>";
echo "<p><strong>Logo configurada:</strong> " . ($infos['logo'] ?? 'NÃO DEFINIDA') . "</p>";

if (isset($infos['logo'])) {
    echo "<p><strong>URL absoluta:</strong> " . resolveImageUrl($infos['logo']) . "</p>";
    echo "<p><strong>URL asset():</strong> " . asset($infos['logo']) . "</p>";
    echo "<p><strong>Arquivo existe?:</strong> " . (is_file('../' . $infos['logo']) ? 'SIM' : 'NÃO') . "</p>";
    
    echo "<h3>Teste Visual:</h3>";
    echo "<div style='border: 1px solid #ccc; padding: 20px; margin: 10px 0;'>";
    echo "<h4>Usando resolveImageUrl():</h4>";
    echo "<img src='" . resolveImageUrl($infos['logo']) . "' alt='Logo com resolveImageUrl' style='max-height: 60px; border: 1px solid red;' onerror='this.src=\"../{$infos['logo']}\"; this.onerror=null;'>";
    echo "</div>";
    
    echo "<div style='border: 1px solid #ccc; padding: 20px; margin: 10px 0;'>";
    echo "<h4>Usando asset():</h4>";
    echo "<img src='" . asset($infos['logo']) . "' alt='Logo com asset' style='max-height: 60px; border: 1px solid blue;' onerror='this.src=\"../{$infos['logo']}\"; this.onerror=null;'>";
    echo "</div>";
}

echo "<h3>Incluindo o sidebar:</h3>";
echo "<div style='border: 2px solid #333; height: 400px; overflow: auto;'>";
include 'sidebar.php';
echo "</div>";
?>