<?php
session_start();

// Limpa todas as variáveis da sessão
session_unset();

// Destrói a sessão
session_destroy();

// Pega a URL anterior (se existir)
$redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';

// Evita redirecionar novamente pro logout
if (strpos($redirect, 'logout.php') !== false) {
    $redirect = 'index.php';
}

// Redireciona
header("Location: $redirect");
exit;
