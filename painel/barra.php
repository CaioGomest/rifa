<?php
require_once("header.php");

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0)
  die('ID inválido');

$campanha = listaCampanhas($conn, $id);
if (!$campanha || !is_array($campanha))
  die('Campanha não encontrada');
$campanha = $campanha[0];

// Postback: salvar barra de progresso
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $habilitar = isset($_POST['habilitar_barra_progresso']) ? 1 : 0;
  $manual = isset($_POST['ativar_progresso_manual']) ? 1 : 0;
  $percentRaw = $_POST['porcentagem_barra_progresso'] ?? null;
  $percent = $manual ? (is_numeric($percentRaw) ? $percentRaw : null) : null;

  // reforço defensivo
  if (!$habilitar) {
    $manual = 0;
    $percent = null;
  }
  if (!$manual) {
    $percent = null;
  }

  $resultado = editaCampanha(
    $conn,
    $id,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null, // exibir_ranking, quantidade_ranking
    $habilitar,
    $manual,
    $percent,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null
  );

  if ($resultado === true) {
    $mensagem_sucesso = 'Configurações salvas com sucesso!';
  } else {
    $mensagem_erro = is_string($resultado) ? $resultado : 'Erro ao salvar.';
  }

  // Recarrega dados
  $campanha = listaCampanhas($conn, $id)[0];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <title>Editar Campanha - Barra de Progresso</title>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
    $(function () {
      const $habilitar = $("#habilitar_barra_progresso");
      const $manual = $("#ativar_progresso_manual");
      const $secBarra = $("#barra_progresso_ativa");
      const $secManual = $("#div_progresso_manual");
      const $percent = $("#porcentagem_barra_progresso");

      function updateBarraUI() {
        const enabled = $habilitar.is(":checked");
        if (enabled) {
          $secBarra.removeAttr("hidden");
        } else {
          $secBarra.attr("hidden", "hidden");
        }
        if (!enabled) {
          $manual.prop("checked", false);
          updateManualUI();
        }
      }

      function updateManualUI() {
        const showManual = $habilitar.is(":checked") && $manual.is(":checked");
        if (showManual) {
          $secManual.removeAttr("hidden");
        } else {
          $secManual.attr("hidden", "hidden");
        }
        $percent.prop("disabled", !showManual);
      }

      $habilitar.on("change", updateBarraUI);
      $manual.on("change", updateManualUI);

      // Inicializa estado ao carregar a página
      updateBarraUI();
      updateManualUI();
    });
  </script>
  <style>
    [hidden] {
      display: none !important;
    }
  </style>
</head>

<body class="bg-gray-100 text-gray-900 dark:bg-[#18181B] dark:text-white">
  <div class="flex h-screen">
    <?php require("sidebar.php"); ?>
    <main class="flex-1 p-6 overflow-y-auto max-h-screen">
      <header class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Editar Campanha - Barra de Progresso</h1>
        <a href="campanhas.php" class="bg-gray-200 dark:bg-[#3F3F46] px-3 py-2 rounded">Voltar</a>
      </header>

      <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-xl">
        <div class="flex justify-between items-center mb-4">
          <h2 id="modalCampoTitulo" class="text-xl font-bold">Editar Campo</h2>
        </div>

        <?php if (!empty($mensagem_sucesso)):
          require_once('../assets/template_alerta.php');
          echo "<script>showCustomAlert('" . addslashes($mensagem_sucesso) . "','success');</script>"; endif; ?>
        <?php if (!empty($mensagem_erro)):
          require_once('../assets/template_alerta.php');
          echo "<script>showCustomAlert('" . addslashes($mensagem_erro) . "','error');</script>"; endif; ?>

        <form method="POST" class="space-y-4">
          <h3 class="text-lg font-semibold mb-4">Barra de Progresso</h3>

          <div class="space-y-4">
            <!-- Toggle principal -->
            <div>
              <label for="habilitar_barra_progresso" class="block mb-2 font-medium">Habilitar Barra de Progresso</label>
              <label class="toggle-switch">
                <input type="checkbox" id="habilitar_barra_progresso" name="habilitar_barra_progresso" value="1"
                  <?= (int) $campanha['habilitar_barra_progresso'] == 1 ? 'checked' : '' ?>>
                <div class="toggle-switch-background">
                  <div class="toggle-switch-handle"></div>
                </div>
              </label>
            </div>

            <!-- Seção dependente do toggle principal -->
            <div id="barra_progresso_ativa" <?= (int)$campanha['habilitar_barra_progresso']==1 ? '' : 'hidden' ?>>
              <div class="mt-4">
                <label for="ativar_progresso_manual" class="block mb-2 font-medium">Ativar Progresso Manual</label>
                <label class="toggle-switch">
                  <input type="checkbox" id="ativar_progresso_manual" name="ativar_progresso_manual" value="1"
                    <?= (int) $campanha['ativar_progresso_manual'] == 1 ? 'checked' : '' ?>>
                  <div class="toggle-switch-background">
                    <div class="toggle-switch-handle"></div>
                  </div>
                </label>
              </div>

              <!-- Campo de porcentagem (depende do toggle manual) -->
              <div id="div_progresso_manual" class="mt-4" <?= ((int)$campanha['habilitar_barra_progresso']==1 && (int)$campanha['ativar_progresso_manual']==1) ? '' : 'hidden' ?>>
                <label for="porcentagem_barra_progresso" class="block mb-2 font-medium">Porcentagem da Barra</label>
                <div class="flex items-center space-x-2">

                
                  <input type="number" id="porcentagem_barra_progresso" name="porcentagem_barra_progresso" style="display:inline-block; visibility: visible;"
                    class="w-24 bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-400 dark:border-gray-300 focus:outline-none focus:ring-2 focus:ring-purple-500"
                    value="<?= $campanha['porcentagem_barra_progresso'] ? number_format($campanha['porcentagem_barra_progresso'], 1, '.', '') : '0.0' ?>"
                    min="0" max="100" step="0.1" inputmode="decimal" />
                  <span class="text-gray-500">%</span>
                </div>
              </div>
            </div>

            <button type="submit"
              class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
          </div>
        </form>
      </div>
    </main>
  </div>




</body>

</html>