<?php
/**
 * Verificação de autorização para área administrativa (painel)
 * Este arquivo deve ser incluído em todas as páginas da área administrativa
 */

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario'])) 
{
    header("Location: ../login.php");
    exit;
}

$usuario_tipo = isset($_SESSION['usuario']['usuario_tipo']) ? intval($_SESSION['usuario']['usuario_tipo']) : 0;

if ($usuario_tipo !== 1) 
{
    if ($usuario_tipo == 2)
        header("Location: " . URL_AFILIADOS . "/index.php");
    else 
        header("Location: " . URL_PAINEL . "/index.php");
    
    exit;
}
?>