<?php
require 'config.php';

echo "<h3>Debug de Assets</h3>";
echo "<p><strong>HTTP_HOST:</strong> " . $_SERVER['HTTP_HOST'] . "</p>";
echo "<p><strong>REQUEST_URI:</strong> " . $_SERVER['REQUEST_URI'] . "</p>";
echo "<p><strong>Current Subdomain:</strong> " . getCurrentSubdomain() . "</p>";

echo "<h4>URLs de teste:</h4>";
echo "<p><strong>Logo asset:</strong> " . asset('assets/imgs/logo.png') . "</p>";
echo "<p><strong>CSS asset:</strong> " . asset('assets/css/style.css') . "</p>";
echo "<p><strong>JS asset:</strong> " . asset('assets/js/app.js') . "</p>";

$isLocal = in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', 'localhost:8080']);
echo "<p><strong>Is Local:</strong> " . ($isLocal ? 'Yes' : 'No') . "</p>";

echo "<h4>Constantes definidas:</h4>";
if (defined('URL_PRINCIPAL')) echo "<p><strong>URL_PRINCIPAL:</strong> " . URL_PRINCIPAL . "</p>";
if (defined('URL_PAINEL')) echo "<p><strong>URL_PAINEL:</strong> " . URL_PAINEL . "</p>";
if (defined('URL_AFILIADOS')) echo "<p><strong>URL_AFILIADOS:</strong> " . URL_AFILIADOS . "</p>";
?>