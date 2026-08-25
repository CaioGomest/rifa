<?php
 ini_set('display_errors',1);
 ini_set('display_startup_erros',1);
 error_reporting(E_ALL);
// Verifica se a extensão mysqli está instalada
if (!extension_loaded('mysqli')) {
    die("A extensão mysqli não está instalada. Por favor, verifique sua instalação do PHP.");
}

// PRODUÇÃO (ativo)
$localhost = "127.0.0.1";
$usuario = "u538735391_kf";
$senha_db = 'RKY~gLOyX:0';
$nome_db = "u538735391_kf";
$porta_db = "3306";

// LOCAL (descomentar para teste visual — ver instalacao/instalacao.php)
// $localhost = "127.0.0.1";
// $usuario = "root";
// $senha_db = '';
// $nome_db = "rifa";
// $porta_db = "3307";


try {
    $conn = new mysqli($localhost, $usuario, $senha_db, $nome_db, (int)$porta_db);

    // Verifique se a conexão foi bem-sucedida
    if ($conn->connect_error) {
        throw new Exception("Conexão falhou: " . $conn->connect_error);
    }

	$conn->set_charset("utf8mb4");
	$conn->query("SET NAMES utf8mb4");
	$conn->query("SET collation_connection = utf8mb4_unicode_520_ci");
} catch (Exception $e) {
    die("Erro na conexão com o banco de dados: " . $e->getMessage());
}
