<?php
/**
 * Funções auxiliares para URLs de imagens no painel administrativo
 */

require_once __DIR__ . '/../../config.php';
/**
 * Resolve o caminho de uma imagem para URL absoluta
 * @param string $imagePath - Caminho da imagem (ex: "uploads/logo.png")
 * @return string - URL absoluta da imagem
 */
function obtemUrlImagem($caminhoImagem) {

    
    if (empty($caminhoImagem)) { return ''; }
    if (preg_match('#^https?://#', $caminhoImagem)) { return $caminhoImagem; }
    
    $caminho = ltrim($caminhoImagem, '/');
    return asset($caminho);
}

/**
 * Renderiza um campo de input somente-leitura com botão de copiar,
 * usado para exibir os links de divulgação do afiliado.
 * @param string $id - id do input (usado pelo botão de copiar via JS)
 * @param string $link - valor exibido no input
 */
if (!function_exists('renderizaCampoLink')) {
    function renderizaCampoLink($id, $link)
    {
        ?>
        <div class="flex mb-4">
            <input type="text" id="<?= $id ?>"
                class="w-full p-3 border rounded-l-lg bg-gray-100 dark:bg-[#3F3F46] dark:border-gray-600 select-none focus:outline-none"
                value="<?= htmlspecialchars($link) ?>" readonly
                style="user-select: none; -webkit-user-select: none;">
            <button type="button" onclick="copiarCodigo('<?= $id ?>')"
                class="px-4 py-2 bg-purple-600 text-white rounded-r-lg hover:bg-purple-500 transition-colors">
                <i class="fas fa-copy"></i>
            </button>
        </div>
        <?php
    }
}

?>
