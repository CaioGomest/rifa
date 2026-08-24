<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);

/**
 * Verificação de autorização para área de afiliados
 * Este arquivo deve ser incluído em todas as páginas da área de afiliados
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

if ($usuario_tipo !== 2)
{
    if ($usuario_tipo == 1)
           header("Location: " . URL_PAINEL . "/index.php");
    else
           header("Location: " . URL_AFILIADOS . "/index.php");
    exit;
}
?>