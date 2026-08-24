<?php
/**
 * Funções auxiliares para URLs de imagens no painel administrativo
 */

/**
 * Resolve o caminho de uma imagem para URL absoluta
 * @param string $imagePath - Caminho da imagem (ex: "uploads/logo.png")
 * @return string - URL absoluta da imagem
 */
function resolveImageUrl($imagePath) {
    if (empty($imagePath)) {
        return '';
    }
    
    // Remove ../ do início se existir
    $cleanPath = ltrim($imagePath, './');
    
    // Tenta criar URL absoluta
    $baseUrl = '';
    if (defined('URL_PRINCIPAL')) {
        $baseUrl = rtrim(URL_PRINCIPAL, '/') . '/';
    } else {
        // Fallback para localhost
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $baseUrl = $protocol . '://' . $host . '/rifa/';
    }
    
    return $baseUrl . $cleanPath;
}

/**
 * Resolve o caminho de uma imagem com fallback para caminho relativo
 * @param string $imagePath - Caminho da imagem
 * @return string - HTML da tag img com fallback
 */
function createImageWithFallback($imagePath, $alt = '', $class = '') {
    $absoluteUrl = resolveImageUrl($imagePath);
    $relativeUrl = '../' . ltrim($imagePath, './');
    
    $html = '<img src="' . htmlspecialchars($absoluteUrl) . '" alt="' . htmlspecialchars($alt) . '"';
    if ($class) {
        $html .= ' class="' . htmlspecialchars($class) . '"';
    }
    $html .= ' onerror="this.src=\'' . htmlspecialchars($relativeUrl) . '\'; this.onerror=null;"';
    $html .= '>';
    
    return $html;
}

/**
 * Verifica se uma imagem existe e retorna a URL correta
 * @param string $imagePath - Caminho da imagem
 * @return array - ['exists' => bool, 'url' => string]
 */
function getImageInfo($imagePath) {
    $relativePath = '../' . ltrim($imagePath, './');
    $exists = is_file($relativePath);
    $url = $exists ? resolveImageUrl($imagePath) : '';
    
    return [
        'exists' => $exists,
        'url' => $url,
        'relative_path' => $relativePath
    ];
}
?>