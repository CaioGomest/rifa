<?php
/**
 * Arquivo de configuração centralizado para subdomínios
 * Configure seu domínio principal aqui
 */

// Configuração do domínio principal
define('DOMAIN_PRINCIPAL', 'kfpremios.com');

// Configuração dos subdomínios
define('SUBDOMAIN_PAINEL', 'painel.' . DOMAIN_PRINCIPAL);
define('SUBDOMAIN_AFILIADOS', 'afiliados.' . DOMAIN_PRINCIPAL);
define('SUBDOMAIN_PRINCIPAL', 'www.' . DOMAIN_PRINCIPAL);

// URLs completas
define('URL_PRINCIPAL', 'https://' . DOMAIN_PRINCIPAL);
define('URL_PAINEL', 'https://' . SUBDOMAIN_PAINEL);
define('URL_AFILIADOS', 'https://' . SUBDOMAIN_AFILIADOS);

/**
 * Detecta o subdomínio atual
 * @return string
 */
function getCurrentSubdomain() {
    $host = $_SERVER['HTTP_HOST'];
    
    // Para localhost/desenvolvimento
    if (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) {
        $path = $_SERVER['REQUEST_URI'];
        if (strpos($path, '/painel/') !== false) {
            return 'painel';
        } elseif (strpos($path, '/afiliados/') !== false) {
            return 'afiliados';
        } else {
            return 'principal';
        }
    }
    
    // Para produção
    if (strpos($host, 'painel.') === 0) {
        return 'painel';
    } elseif (strpos($host, 'afiliados.') === 0) {
        return 'afiliados';
    } else {
        return 'principal';
    }
}

/**
 * Verifica se está no subdomínio correto para o tipo de usuário
 * @param string $userType
 * @return bool
 */
function isCorrectSubdomain($userType) {
    $currentSubdomain = getCurrentSubdomain();
    
    switch ($userType) {
        case 'admin':
            return $currentSubdomain === 'painel';
        case 'afiliado':
            return $currentSubdomain === 'afiliados';
        default:
            return $currentSubdomain === 'principal';
    }
}

/**
 * Redireciona para o subdomínio correto baseado no tipo de usuário
 * @param string $userType
 * @param string $path
 */
function redirectToCorrectSubdomain($userType, $path = '') {
    switch ($userType) {
        case 'admin':
            $url = URL_PAINEL . '/' . ltrim($path, '/');
            break;
        case 'afiliado':
            $url = URL_AFILIADOS . '/' . ltrim($path, '/');
            break;
        default:
            $url = URL_PRINCIPAL . '/' . ltrim($path, '/');
            break;
    }
    
    header("Location: " . $url);
    exit;
}

/**
 * Retorna a URL base para o tipo de usuário
 * @param string $userType
 * @return string
 */
function getBaseUrl($userType = '') {
    if (empty($userType)) {
        $userType = getCurrentSubdomain();
    }
    
    switch ($userType) {
        case 'admin':
        case 'painel':
            return URL_PAINEL;
        case 'afiliado':
        case 'afiliados':
            return URL_AFILIADOS;
        default:
            return URL_PRINCIPAL;
    }
}

/**
 * Gera URL para asset (CSS, JS, imagem) considerando o subdomínio
 * @param string $path
 * @return string
 */
function asset($path) {
    $currentSubdomain = getCurrentSubdomain();
    $host = $_SERVER['HTTP_HOST'];
    $isLocal = strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false;
    
    // Remove barras extras do path
    $path = ltrim($path, '/');
    
    // Para ambiente local
    if ($isLocal) {
        if ($currentSubdomain === 'painel') {
            return '../' . $path;
        } elseif ($currentSubdomain === 'afiliados') {
            return '../' . $path;
        } else {
            return $path;
        }
    }
    
    // Para produção com subdomínios reais
    if ($currentSubdomain !== 'principal') {
        // Se estiver em subdomínio, aponta para o domínio principal para assets
        return 'https://' . DOMAIN_PRINCIPAL . '/' . $path;
    }
    
    return '/' . $path;
}

/**
 * Configuração de ambiente (desenvolvimento/produção)
 */
$host = $_SERVER['HTTP_HOST'];
$isLocal = in_array($host, ['localhost', '127.0.0.1', 'localhost:8080']) || 
           strpos($host, 'lorenafernandes.com') !== false; // Inclui o domínio configurado para testes

if ($isLocal || strpos($host, 'localhost') !== false) {
    // Configuração para ambiente local
    define('URL_BASE_LOCAL', 'http://localhost/rifa');
    define('URL_PAINEL_LOCAL', 'http://localhost/rifa/painel');
    define('URL_AFILIADOS_LOCAL', 'http://localhost/rifa/afiliados');
    
    // Sobrescreve as URLs para desenvolvimento local
    if (!defined('URL_PRINCIPAL')) define('URL_PRINCIPAL', URL_BASE_LOCAL);
    if (!defined('URL_PAINEL')) define('URL_PAINEL', URL_PAINEL_LOCAL);
    if (!defined('URL_AFILIADOS')) define('URL_AFILIADOS', URL_AFILIADOS_LOCAL);
}