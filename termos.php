<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require 'conexao.php';
require 'config.php';
require 'functions/functions_sistema.php';
$config = listaInformacoes($conn);
$isModoEscuro = $config['tema'] == 'escuro';
?>
<!DOCTYPE html>
<html lang="pt-BR" class="<?php echo $isModoEscuro ? 'dark' : ''; ?>">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <link rel="icon" type="image/png" href="<?php echo $config['logo']; ?>">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { darkMode: 'class', theme: { extend: {} } };
  </script>
  <title>Termos de uso</title>
</head>
<body class="bg-white dark:bg-[#111217] text-gray-800 dark:text-white">
  <div class="container mx-auto px-6 py-10">
    <div class="w-full md:w-4/5 lg:w-3/5 mx-auto text-center">
      <div class="mb-6 flex items-center justify-center">
        <?php if (!empty($config['logo'])) { ?>
          <img src="<?php echo $config['logo']; ?>" alt="Logo" class="h-12">
        <?php } else { ?>
          <span class="text-2xl font-bold"><?php echo $config['titulo']; ?></span>
        <?php } ?>
      </div>
      <h1 class="text-2xl font-bold mb-4">Termos de uso</h1>
      <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#1F2937] p-5 text-left">
        <?php
          $termos = isset($config['termos_condicoes']) ? trim($config['termos_condicoes']) : '';
          echo $termos !== '' ? nl2br(htmlspecialchars($termos)) : 'Sem termos cadastrados no momento.';
        ?>
      </div>
      <div class="mt-6">
        <a href="index.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-md bg-black text-white hover:bg-gray-800">
          <i class="fas fa-arrow-left"></i>
          Voltar
        </a>
      </div>
    </div>
  </div>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</body>
</html>
