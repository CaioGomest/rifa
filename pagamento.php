<?php
require_once('header.php');
require_once('functions/functions_pedidos.php');
//ob_clean();
//error_reporting(0); // Evita que erros sejam impressos no buffer

// Recebe o ID do pedido
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (!$order_id) {
  echo '<script>window.location.href = "index.php";</script>';
  exit;
}

// Processar cancelamento se solicitado
if (isset($_POST['cancelar_pedido']) && $_POST['cancelar_pedido'] == $order_id) {
  if (cancelarPedido($conn, $order_id)) {
    echo '<script>alert("Pedido cancelado com sucesso!"); window.location.href = "meus_titulos.php";</script>';
    exit;
  } else {
    echo '<script>alert("Erro ao cancelar pedido!");</script>';
  }
}

$pedido = listaPedidos($conn, $order_id);

if (!$pedido[0]) {
  echo "<script>window.location.href = 'campanha.php?id=" . $pedido[0]['campanha_id'] . "';</script>";
  exit;
}

$campanhas = listaCampanhas($conn, $pedido[0]['campanha_id']);

// Verifica se a campanha possui pacotes que concedem roleta/raspadinha
$tem_pacote_roleta = false;
$tem_pacote_raspadinha = false;
if (!empty($campanhas[0]['pacote_promocional'])) {
  $pacotes_promocionais_tmp = json_decode($campanhas[0]['pacote_promocional'], true);
  if (is_array($pacotes_promocionais_tmp)) {
    foreach ($pacotes_promocionais_tmp as $pacote_tmp) {
      $tipo_benef = isset($pacote_tmp['beneficio_tipo']) ? $pacote_tmp['beneficio_tipo'] : '';
      $qtd_benef = isset($pacote_tmp['beneficio_quantidade']) ? intval($pacote_tmp['beneficio_quantidade']) : 0;
      if ($tipo_benef === 'roleta' && $qtd_benef > 0) {
        $tem_pacote_roleta = true;
      }
      if ($tipo_benef === 'raspadinha' && $qtd_benef > 0) {
        $tem_pacote_raspadinha = true;
      }
    }
  }
}
if ((!$tem_pacote_roleta || !$tem_pacote_raspadinha) && !empty($campanhas[0]['pacotes_exclusivos'])) {
  $pacotes_exclusivos_tmp = json_decode($campanhas[0]['pacotes_exclusivos'], true);
  if (is_array($pacotes_exclusivos_tmp)) {
    foreach ($pacotes_exclusivos_tmp as $pacote_tmp) {
      $tipo_benef = isset($pacote_tmp['beneficio_tipo']) ? $pacote_tmp['beneficio_tipo'] : '';
      $qtd_benef = isset($pacote_tmp['beneficio_quantidade']) ? intval($pacote_tmp['beneficio_quantidade']) : 0;
      if ($tipo_benef === 'roleta' && $qtd_benef > 0) {
        $tem_pacote_roleta = true;
      }
      if ($tipo_benef === 'raspadinha' && $qtd_benef > 0) {
        $tem_pacote_raspadinha = true;
      }
    }
  }
}

// Formata o valor total
$valor_total = number_format($pedido[0]['valor_total'], 2, ',', '.');

// Tempo limite para pagamento (30 minutos)
date_default_timezone_set('America/Sao_Paulo');
$tempo_limite = date('c', strtotime('+' . $pedido[0]['expiracao_pedido'] . ' minutes', strtotime($pedido[0]['data_criacao'])));

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="UTF-8">

  <scriptsrc="https:
    //cdn.utmify.com.br/scripts/utms/latest.js"data-utmify-prevent-xcod-sckdata-utmify-prevent-subidsasyncdefer>
    </script>
    <script> window.pixelId = "----"; var a = document.createElement("script"); a.setAttribute("async", ""); a.setAttribute("defer", ""); a.setAttribute("src", "https://cdn.utmify.com.br/scripts/pixel/pixel.js"); document.head.appendChild(a); </script>

    <meta name="viewport"
      content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Pagamento - Rifa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
      .status-cancelado {
        background-color: #dc2626 !important;
        color: white !important;
        padding: 2px 8px !important;
        border-radius: 4px !important;
        font-weight: bold !important;
        display: inline-block !important;
      }

      .status-pago {
        background-color: #16a34a !important;
        color: white !important;
        padding: 2px 8px !important;
        border-radius: 4px !important;
        font-weight: bold !important;
      }

      .status-pendente {
        background-color: #f59e0b !important;
        color: white !important;
        padding: 2px 8px !important;
        border-radius: 4px !important;
        font-weight: bold !important;
        animation: piscar 1.5s ease-in-out infinite !important;
      }

      @keyframes piscar {

        0%,
        100% {
          opacity: 1;
        }

        50% {
          opacity: 0.5;
        }
      }

      /* ===== Roleta - UI estilo ouro/vermelho ===== */
      .roleta-wrapper {
        position: relative;
        width: clamp(280px, 80vw, 460px);
        height: clamp(280px, 80vw, 460px);
        margin: 0 auto;
        max-width: 60vh;
        max-height: 60vh;
      }

      .roleta-canvas {
        width: 100%;
        height: 100%;
        border-radius: 9999px;
        transition: transform 0.3s ease-out;
        background: radial-gradient(circle at 50% 45%, #ffffff10, #00000010);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
        max-width: 100%;
        max-height: 100%;
      }

      .roleta-canvas.win-flash {
        animation: winFlash .55s ease-in-out 3;
      }

      @keyframes winFlash {

        0%,
        100% {
          box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
        }

        50% {
          box-shadow: 0 0 0 6px rgba(250, 204, 21, 0.95), 0 0 40px 12px rgba(250, 204, 21, 0.5);
        }
      }

      .roleta-counter {
        position: absolute;
        top: -18px;
        left: 50%;
        transform: translateX(-50%);
        font-size: clamp(12px, 3vw, 14px);
        color: #ffffff;
        font-weight: 800;
        text-shadow: 0 1px 2px rgba(0, 0, 0, .5);
      }

      .roleta-pointer {
        z-index: 999;
        position: absolute;
        top: -6px;
        left: 50%;
        transform: translateX(-50%);
        width: 0;
        height: 0;
        border-left: clamp(10px, 3vw, 14px) solid transparent;
        border-right: clamp(10px, 3vw, 14px) solid transparent;
        border-top: clamp(20px, 6vw, 28px) solid #f4d26b;
        filter: drop-shadow(0 6px 6px rgba(0, 0, 0, 0.45));
      }

      .roleta-center-cap {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
      }

      .roleta-center-cap::after {
        content: "";
        width: clamp(40px, 12vw, 55px);
        height: clamp(40px, 12vw, 55px);
        border-radius: 9999px;
        background: radial-gradient(circle at 35% 35%, #fff6d1, #d9b24d 60%, #9a6f1e 85%);
        box-shadow: inset 0 0 0 5px rgba(255, 255, 255, 0.35), 0 8px 18px rgba(0, 0, 0, 0.35);
      }

      /* Media queries otimizadas para responsividade */
      @media (max-width: 768px) {
        .roleta-wrapper {
          width: clamp(250px, 85vw, 350px);
          height: clamp(250px, 85vw, 350px);
          max-width: 50vh;
          max-height: 50vh;
        }
      }

      @media (max-width: 480px) {
        .roleta-wrapper {
          width: clamp(220px, 90vw, 280px);
          height: clamp(220px, 90vw, 280px);
          max-width: 45vh;
          max-height: 45vh;
        }

        .roleta-pointer {
          border-left: 8px solid transparent;
          border-right: 8px solid transparent;
          border-top: 16px solid #f4d26b;
        }

        .roleta-center-cap::after {
          width: 30px;
          height: 30px;
        }
      }

      /* Para dispositivos muito pequenos */
      @media (max-width: 360px) {
        .roleta-wrapper {
          width: clamp(200px, 95vw, 250px);
          height: clamp(200px, 95vw, 250px);
          max-width: 40vh;
          max-height: 40vh;
        }
      }

      /* Quando a altura da tela é curta, limitamos pelo vh para não esconder botões */
      @media (max-height: 700px) {
        .roleta-wrapper {
          width: clamp(200px, 50vh, 300px);
          height: clamp(200px, 50vh, 300px);
        }
      }

      @media (max-height: 600px) {
        .roleta-wrapper {
          width: clamp(180px, 45vh, 260px);
          height: clamp(180px, 45vh, 260px);
        }
      }

      /* Melhorias adicionais para responsividade */
      #modalRoleta .bg-white {
        max-height: 95vh;
        overflow-y: auto;
      }

      /* Garantir que os botões sejam acessíveis em telas pequenas */
      @media (max-width: 480px) {
        #modalRoleta .flex.gap-2 button {
          font-size: 14px;
          padding: 10px 16px;
        }

        #modalRoleta h3 {
          font-size: 18px;
        }
      }

      /* Ajustar para telas muito pequenas */
      @media (max-width: 360px) {
        #modalRoleta .bg-white {
          margin: 8px;
          padding: 16px;
        }

        #modalRoleta .flex.gap-2 button {
          font-size: 12px;
          padding: 8px 12px;
        }
      }

      .premios-box {
        background: linear-gradient(135deg, #16a34a 0%, #22c55e 30%, #16a34a 100%);
        box-shadow: 0 10px 30px rgba(22, 163, 74, 0.35);
      }

      .premios-bg {
        background: radial-gradient(ellipse at 20% -10%, rgba(255, 255, 255, 0.35), transparent 40%), radial-gradient(ellipse at 120% 10%, rgba(255, 255, 255, 0.2), transparent 40%);
        filter: blur(1px);
      }

      .premios-content {
        color: #fff;
      }

      .premio-chip {
        display: flex;
        align-items: center;
        gap: 10px;
        background: rgba(255, 255, 255, 0.15);
        border: 2px solid rgba(255, 255, 255, 0.35);
        color: #fff;
        padding: 10px 14px;
        border-radius: 12px;
        transition: transform .15s ease, background .15s ease, box-shadow .15s ease;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
      }

      .premio-chip:hover {
        transform: translateY(-2px) scale(1.01);
        background: rgba(255, 255, 255, 0.22);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
      }

      /* ===== Modal do Prêmio ===== */
      .modal-premio-card {
        width: 100%;
        max-width: 640px;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 30px 80px rgba(0, 0, 0, 0.55);
        background: radial-gradient(circle at 10% -10%, rgba(124, 58, 237, .25), transparent 35%), radial-gradient(circle at 110% 0%, rgba(204, 0, 123, .25), transparent 35%), #1f2937;
        border: 2px solid rgba(124, 58, 237, 0.45);
      }

      .modal-premio-header {
        background: linear-gradient(135deg, rgba(34, 197, 94, .45), rgba(22, 163, 74, .45));
        padding: 18px;
        text-align: center;
        color: #fff;
      }

      .modal-premio-title {
        font-size: 28px;
        font-weight: 800;
        letter-spacing: .3px;
        text-shadow: 0 2px 8px rgba(0, 0, 0, .3);
      }

      .modal-premio-body {
        padding: 22px;
        text-align: center;
        color: #e5e7eb;
      }

      .modal-premio-actions {
        display: flex;
        gap: 12px;
        justify-content: center;
        padding: 0 22px 22px;
      }

      .btn-whats {
        background: #16a34a;
        color: #fff;
        font-weight: 800;
        padding: 12px 18px;
        border-radius: 12px;
        box-shadow: 0 12px 24px rgba(22, 163, 74, .35);
        transition: transform .15s ease, box-shadow .15s ease;
      }

      .btn-whats:hover {
        transform: translateY(-2px);
        box-shadow: 0 18px 32px rgba(22, 163, 74, .45);
      }

      .btn-ghost {
        background: #6b7280;
        color: #fff;
        font-weight: 700;
        padding: 12px 18px;
        border-radius: 12px;
      }

      /* (removido confete para evitar pontos aleatórios) */

      /* ===== Raspadinha - UI ===== */
      #modalRaspadinha {
        touch-action: manipulation;
        /* Permite scroll do modal mas não pan/zoom */
      }

      #raspadinhaContainer {
        touch-action: none;
        /* Evita scroll no container principal */
        user-select: none;
        /* Evita seleção de texto */
        -webkit-user-select: none;
        /* Safari */
        -webkit-touch-callout: none;
        /* Evita menu contextual no iOS */
      }

      .scratcher-wrap {
        width: 380px;
        max-width: 90vw;
        margin: 0 auto;
        touch-action: none;
        /* Evita scroll no container */
      }

      .scratcher-canvas {
        width: 100%;
        height: auto;
        border-radius: 14px;
        display: block;
        margin: 0 auto;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35), inset 0 0 0 1px rgba(255, 255, 255, 0.25);
        touch-action: none;
        /* Evita scroll ao tocar no canvas */
        user-select: none;
        /* Evita seleção de texto */
        -webkit-user-select: none;
        /* Safari */
        -moz-user-select: none;
        /* Firefox */
        -ms-user-select: none;
        /* IE/Edge */
      }

      @media (max-width: 420px) {
        .scratcher-wrap {
          width: 320px;
        }
      }

      /* Raspadinha - resultado elegante no centro */
      .rasp-result {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) scale(.92);
        padding: 14px 18px;
        border-radius: 14px;
        font-weight: 800;
        color: #fff;
        box-shadow: 0 18px 36px rgba(0, 0, 0, .35);
        backdrop-filter: blur(4px);
        display: none;
        text-align: center;
        min-width: 240px;
        max-width: 85%;
        word-break: break-word;
      }

      .rasp-result.show {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        animation: raspPop .28s ease-out forwards;
      }

      .rasp-win {
        background: linear-gradient(135deg, #16a34a, #22c55e);
      }

      .rasp-lose {
        background: linear-gradient(135deg, #8b5cf6, #7c3aed);
      }

      @keyframes raspPop {
        0% {
          transform: translate(-50%, -50%) scale(.86);
          opacity: 0
        }

        100% {
          transform: translate(-50%, -50%) scale(1);
          opacity: 1
        }
      }

      .rasp-result .t {
        font-size: 16px;
        line-height: 1.25;
      }

      .rasp-result .s {
        margin-top: 4px;
        font-size: 12px;
        font-weight: 600;
        opacity: .95;
      }

      .rasp-result .emoji {
        margin-right: 6px;
      }

      /* Confete sutil */
      .confetti {
        position: absolute;
        width: 6px;
        height: 10px;
        top: 50%;
        left: 50%;
        background: var(--c, #f59e0b);
        border-radius: 2px;
        opacity: 0;
        transform: translate(-50%, -50%) scale(.4) rotate(0deg);
        animation: confetti 900ms ease-out forwards;
        animation-delay: var(--d, 0ms);
      }

      @keyframes confetti {
        0% {
          opacity: 0;
          transform: translate(-50%, -50%) scale(.4) rotate(0deg);
        }

        100% {
          opacity: 1;
          transform: translate(calc(-50% + var(--tx, 0px)), calc(-50% + var(--ty, 0px))) scale(1) rotate(var(--r, 360deg));
        }
      }
    </style>

    <script>
      class Contador {
        constructor(tempoLimite) {
          this.tempoLimite = new Date(tempoLimite);
          this.elementoContador = document.getElementById("contador");
          this.animationFrameId = null;

          if (!this.elementoContador) {
            console.error("Elemento contador não encontrado.");
            return;
          }
        }

        formatarTempo(tempo) {
          const minutos = Math.floor(tempo / 60000);
          const segundos = Math.floor((tempo % 60000) / 1000);
          return `${minutos.toString().padStart(2, '0')}:${segundos.toString().padStart(2, '0')}`;
        }

        atualizar() {
          const agora = new Date();
          const tempoRestante = this.tempoLimite.getTime() - agora.getTime();

          if (!this.elementoContador) return;

          if (tempoRestante <= 0) {
            // Obtém o elemento pai (o parágrafo <p>)
            const parentParagraph = this.elementoContador.parentElement;
            if (parentParagraph) {
              // Altera o texto completo do parágrafo para uma mensagem mais apropriada
              parentParagraph.innerHTML = "TEMPO EXPIRADO";
              parentParagraph.classList.remove("text-red-500");
              parentParagraph.classList.add("text-red-500");
            }
            const btnCopiar = document.querySelector('button[onclick="copyPix()"]');
            if (btnCopiar) btnCopiar.disabled = true;

            this.parar();
            return;
          }

          this.elementoContador.innerHTML = this.formatarTempo(tempoRestante);
          this.animationFrameId = requestAnimationFrame(() => this.atualizar());
        }

        iniciar() {
          if (!this.elementoContador || this.animationFrameId) return;
          this.atualizar();
        }

        parar() {
          if (this.animationFrameId) {
            cancelAnimationFrame(this.animationFrameId);
            this.animationFrameId = null;
          }
        }
      }

      document.addEventListener('DOMContentLoaded', () => {
        const contadorElemento = document.getElementById("contador");
        if (!contadorElemento) return;

        const contador = new Contador("<?php echo $tempo_limite; ?>");
        contador.iniciar();

        window.addEventListener('unload', () => contador.parar());
      });

      function copyPix() {
        const pixCode = document.getElementById('pix-code');
        if (!pixCode) return;

        pixCode.select();
        pixCode.setSelectionRange(0, 99999);
        document.execCommand("copy");

        const btnCopiar = document.querySelector('button[onclick="copyPix()"]');
        if (btnCopiar) {
          btnCopiar.textContent = "Copiado";
        }

        //   alert("Código PIX copiado!");
      }

      function confirmarCancelamento() {
        if (confirm('Tem certeza que deseja cancelar este pedido? Esta ação não pode ser desfeita.')) {
          document.getElementById('form_cancelar').submit();
        }
      }
    </script>



    <?php

    if ($config['habilitar_api_facebook'] == '1'): ?>
      <!-- Pixel do Facebook -->
      <script>
        !function (f, b, e, v, n, t, s) {
          if (f.fbq) return;
          n = f.fbq = function () {
            n.callMethod ?
              n.callMethod.apply(n, arguments) : n.queue.push(arguments)
          };
          if (!f._fbq) f._fbq = n;
          n.push = n;
          n.loaded = !0;
          n.version = '2.0';
          n.queue = [];
          t = b.createElement(e); t.async = !0;
          t.src = v;
          s = b.getElementsByTagName(e)[0];
          s.parentNode.insertBefore(t, s)
        }(window, document, 'script',
          'https://connect.facebook.net/en_US/fbevents.js');

        fbq('init', '<?php echo $config['pixel_facebook']; ?>'); // ID do seu Pixel
        fbq('track', 'PixGerado');
      </script>

      <noscript>
        <img height="1" width="1" style="display:none"
          src="https://www.facebook.com/tr?id=<?php echo $config['pixel_facebook']; ?>&ev=PageView&noscript=1" />
      </noscript>
      <!-- Fim do Pixel -->
    <?php endif; ?>
</head>

<body class="bg-gray-100 text-black dark:bg-[#18181B] dark:text-white transition-all">

  <main class="container mx-auto px-6 py-8">
    <section
      class="relative -top-12 w-full md:w-4/5 lg:w-2/4 mx-auto bg-white dark:bg-[#27272A]  rounded-lg shadow-lg p-6">
      <?php if ($pedido[0]['status'] == 1): ?>
        <h1 class="text-center text-xl font-bold mb-2">Pagamento Confirmado!</h1>
        <div class="bg-green-500 p-6 rounded-md mb-6 text-center">
          <svg class="w-12 h-12 mx-auto mb-2 text-white" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd"
              d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
              clip-rule="evenodd"></path>
          </svg>
          <p class="text-white text-lg font-semibold">Seu pagamento foi processado com sucesso!</p>
          <p class="text-white text-sm mt-2">Obrigado pela sua compra.</p>
        </div>


      <?php elseif ($pedido[0]['status'] == 2): ?>
        <h1 class="text-center text-xl font-bold mb-2">Pedido Cancelado!</h1>
        <div class="bg-red-500 p-6 rounded-md mb-6 text-center">
          <svg class="w-12 h-12 mx-auto mb-2 text-white" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd"
              d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
              clip-rule="evenodd"></path>
          </svg>
          <p class="text-white text-lg font-semibold">Este pedido foi cancelado!</p>
          <p class="text-white text-sm mt-2">Os números voltaram a ficar disponíveis.</p>
        </div>
      <?php else: ?>
        <h1 class="text-center text-xl font-bold mb-2">Aguardando pagamento!</h1>
        <p class="text-center text-sm text-gray-400 mb-2">Finalize o pagamento via PIX</p>

        <div class="bg-gray-200 dark:bg-[#27272A] p-4 rounded-md mb-2 pt-2">
          <div class="text-center mb-4">
            <span id="contador" class="text-red-500 text-4xl font-bold">30:00</span>
          </div>

          <?php
          $codigo_pix = gerarQRCodePIX($conn, $pedido[0]['id'], $pedido[0]['codigo_pix']);

          if (isset($codigo_pix) && $codigo_pix != ''): ?>
            <div class="flex justify-center mb-4">
              <img src="data:image/png;base64,<?= $codigo_pix ?>" />
            </div>
          <?php endif; ?>

          <p class="text-sm mb-2">1. Copie o código PIX abaixo:</p>
          <div class="flex items-center bg-gray-300 dark:bg-gray-600 p-3 rounded-md">
            <input id="pix-code" type="text" class="w-full bg-transparent text-black dark:text-white"
              value="<?php echo htmlspecialchars($pedido[0]['codigo_pix'] ?? ''); ?>" readonly>
            <button onclick="copyPix()"
              class="border-2 border-yellow-400 text-yellow-400 hover:bg-yellow-400 hover:text-black px-4 py-2 rounded-md transition-colors ml-2">
              Copiar
            </button>
          </div>
          <p class="text-sm mt-4">2. Abra o app do seu banco e escolha a opção PIX</p>
          <p class="text-sm mt-2">3. Cole a chave copiada e confirme o pagamento</p>
          <p class="text-xs text-gray-400 mt-4">
            Este pagamento só pode ser realizado dentro do tempo, caso o pagamento não for confirmado os números voltam a
            ficar disponíveis.
          </p>
        </div>

        <!-- Botão de Cancelamento para Pedidos Pendentes -->
        <!--<div class="text-center mb-6">-->
        <!--  <form id="form_cancelar" method="POST" style="display: inline;">-->
        <!--    <input type="hidden" name="cancelar_pedido" value="<?php echo $order_id; ?>">-->
        <!--<button type="button" onclick="confirmarCancelamento()" -->
        <!--        class="border-2 border-red-500 text-red-500 hover:bg-red-500 hover:text-white px-6 py-2 rounded-lg transition-colors">-->
        <!--  <i class="fas fa-times mr-2"></i>Cancelar Pedido-->
        <!--</button>-->
        <!--  </form>-->
        <!--</div>-->

        <!-- Botão Já fiz o Pagamento -->
        <div class="text-center mb-6">
          <button type="button" onclick="verificarPagamento()"
            class="border-2 border-green-500 text-green-500 hover:bg-green-500 hover:text-white px-2 py-1 rounded-lg transition-colors font-semibold text-sm">
            <i class="fas fa-check mr-2"></i>Já fiz o Pagamento
          </button>
        </div>
      <?php endif; ?>

      <div class="bg-gray-200 dark:bg-[#3F3F46]  p-4 rounded-md mb-6" id="boxDetalhesCompra">
        <h2 class="text-lg font-bold mb-4">Detalhes da sua compra</h2>
        <div class="flex items-center mb-4">
          <?php if (!empty($campanhas[0]['caminho_imagem'])): ?>
            <img src="<?php echo $campanhas[0]['caminho_imagem']; ?>" alt="Imagem da Campanha"
              class="w-8 h-8 rounded-full object-cover">
          <?php else: ?>
            <div class="w-8 h-8 bg-gray-700 dark:bg-gray-200 rounded-full flex items-center justify-center">
              <span class="text-sm">👤</span>
            </div>
          <?php endif; ?>
          <div class="ml-4">
            <p class="font-bold"><?php echo htmlspecialchars($pedido[0]['campanha_nome']); ?></p>
            <p class="text-xs text-gray-400"><?php echo htmlspecialchars($pedido[0]['campanha_descricao']); ?></p>
          </div>
        </div>
        <div class="text-sm">
          <p><strong>Cliente:</strong> <?php echo htmlspecialchars($pedido[0]['cliente_nome']); ?></p>
          <p><strong>Telefone:</strong> <?php echo htmlspecialchars($pedido[0]['cliente_telefone']); ?></p>
          <p><strong>Realizado em:</strong> <?php echo date('d/m/Y \à\s H:i', strtotime($pedido[0]['data_criacao'])); ?>
          </p>
          <p><strong>Quantidade:</strong> <?php echo htmlspecialchars($pedido[0]['quantidade']); ?></p>
          <p><strong>Valor Total:</strong> R$ <?php echo $valor_total; ?></p>
          <p><strong>Status:</strong>
            <span id="status_pedido" class="status_pedido <?php
            if ($pedido[0]['status'] == 2)
              echo 'status-cancelado';
            elseif ($pedido[0]['status'] == 1)
              echo 'status-pago';
            elseif ($pedido[0]['status'] == 0)
              echo 'status-pendente';
            ?>">
              <?php echo textoStatusPedido($pedido[0]); ?>
            </span>
          </p>
        </div>
      </div>

      <?php if ($pedido[0]['status'] == 1): ?>
        <?php
        $dadosJogos = obterJogosDoPedido($conn, $pedido[0]['id']);
        $giros_disponiveis = $dadosJogos['jogos']['roleta']['giros_restantes'] ?? 0;
        $giros_comprados = $dadosJogos['jogos']['roleta']['giros_comprados'] ?? 0;
        $raspadinhas_disponiveis = $dadosJogos['jogos']['raspadinha']['cartelas_restantes'] ?? 0;
        $raspadinhas_compradas = $dadosJogos['jogos']['raspadinha']['cartelas_compradas'] ?? 0;

        // var_dump($dadosJogos);die;
        ?>
        <?php if ($giros_disponiveis > 0 || $raspadinhas_compradas > 0): ?>
          <div class="bg-gray-200 dark:bg-[#3F3F46] p-4 rounded-md mb-6" id="boxJogosDisponiveis">
            <h2 class="text-lg font-bold mb-4">Jogos disponíveis</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <?php if ($giros_disponiveis > 0): ?>
                <div class="flex items-center justify-between bg-white/50 dark:bg-black/20 rounded-md p-4">
                  <div>
                    <p class="font-semibold">🎰 Roleta da Sorte</p>
                    <p class="text-sm text-gray-600 dark:text-gray-300">Giros: <strong
                        id="spanGirosDisponiveis"><?php echo $giros_disponiveis; ?>/<?php echo $giros_comprados; ?></strong>
                    </p>
                  </div>
                  <button onclick="verificarSaldoEIniciarRoleta()"
                    class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 transition">Abrir</button>
                </div>
              <?php endif; ?>

              <?php if ($raspadinhas_compradas > 0): ?>
                <div class="flex items-center justify-between bg-white/50 dark:bg-black/20 rounded-md p-4">
                  <div>
                    <p class="font-semibold">🎫 Raspadinha da Sorte</p>
                    <p class="text-sm text-gray-600 dark:text-gray-300"> <strong
                        id="spanRaspadinhasDisponiveis"><?php echo $raspadinhas_disponiveis; ?>/<?php echo $raspadinhas_compradas; ?></strong>
                    </p>
                  </div>
                  <button onclick="verificarSaldoEIniciarRaspadinha()"
                    class="bg-yellow-600 text-white px-4 py-2 rounded-md hover:bg-yellow-700 transition">Abrir</button>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php
        $premios_roleta = $dadosJogos['jogos']['roleta']['premios'] ?? [];
        $premios_rasp = $dadosJogos['jogos']['raspadinha']['premios'] ?? [];
        $todosPremios = array_merge($premios_roleta, $premios_rasp);
        // Normaliza e filtra apenas prêmios com nome válido
        $todosPremios = array_values(array_filter(array_map(function ($p) {
          if (is_array($p)) {
            $nome = isset($p['nome']) ? trim((string) $p['nome']) : '';
            if ($nome === '')
              return null;
            return ['nome' => $nome, 'resgatado' => !empty($p['resgatado']) ? true : false];
          }
          $nome = trim((string) $p);
          return $nome === '' ? null : ['nome' => $nome, 'resgatado' => false];
        }, $todosPremios)));

        // --- Cota Premiada: verifica se o usuário ganhou uma cota premiada ---
        $cotas_premiadas = [];
        if (!empty($pedido[0]['cota_premiada'])) {
          // Pode ser uma string separada por vírgula ou um único número
          $cotas_premiadas = array_filter(array_map('trim', explode(',', $pedido[0]['cota_premiada'])));
        }
        ?>
        <?php if (!empty($cotas_premiadas)): ?>
          <div class="bg-gradient-to-r from-yellow-400 via-orange-400 to-red-500 text-white rounded-xl p-5 mb-6 shadow-lg border-2 border-yellow-300 flex items-center gap-4">
            <div class="text-4xl">⭐</div>
            <div>
              <div class="font-bold text-lg mb-1">Parabéns! Você ganhou uma <span class="underline">Cota Premiada</span>!</div>
              <div class="text-base">Número(s): <span class="font-mono bg-black/30 px-2 py-1 rounded">
                <?php echo implode(', ', $cotas_premiadas); ?>
              </span></div>
              <div class="text-sm mt-1">Sua cota premiada garante um prêmio especial! Entre em contato para resgatar.</div>
              <?php
              $resgatado = isset($_GET['resgatou_cota']) && $_GET['resgatou_cota'] == '1';
              if ($resgatado): ?>
                <div class="mt-2 text-green-200 font-semibold">(Resgatado)</div>
              <?php else: ?>
               <?php
                $mensagem = "Olá! Ganhei uma cota premiada número(s): " . implode(', ', $cotas_premiadas);
                $mensagem = urlencode($mensagem); // codifica para uso seguro na URL
                ?>

                <a href="https://wa.me/?text=<?php echo $mensagem; ?>"
                  target="_blank"
                  class="inline-block mt-3 px-4 py-2 rounded bg-green-600 hover:bg-green-700 text-white font-bold transition"
                  onclick="window.location.href = window.location.pathname + '?order_id=<?php echo $order_id; ?>&resgatou_cota=1'; return true;">
                  Entrar em contato pelo WhatsApp
                </a>

              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
        <?php if (!empty($todosPremios)): ?>
          <div class="premios-box relative rounded-xl mb-6 overflow-hidden">
            <div class="premios-bg absolute inset-0"></div>
            <div class="premios-content relative p-4">
              <h2 class="text-lg font-bold mb-1">🏆 Prêmios conquistados <span class="align-middle">🎉</span></h2>
              <p class="text-sm text-gray-100/80 dark:text-white/80 mb-3">Clique para ver detalhes e retirar seu prêmio.</p>
              <div id="listaPremios" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach ($todosPremios as $idx => $p):
                  $nomeP = $p['nome'];
                  $resg = !empty($p['resgatado']); ?>
                  <button type="button" class="premio-chip" data-nome="<?php echo htmlspecialchars($nomeP); ?>" data-idx="<?php echo $idx; ?>" data-resgatado="<?php echo $resg ? '1' : '0'; ?>"
                    onclick="abrirModalPremio('<?php echo htmlspecialchars($nomeP); ?>', <?php echo $idx; ?>)">
                    <span class="text-xl">🏆</span>
                    <span class="font-semibold"><?php echo htmlspecialchars($nomeP); ?></span>
                    <?php if ($resg): ?><span
                        class="status-resgatado text-xs ml-2 opacity-90">(Resgatado)</span><?php else: ?><span
                        class="status-resgatado text-xs ml-2 opacity-90 hidden">(Resgatado)</span><?php endif; ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <!-- Números Comprados -->
      <?php if ($pedido[0]['status'] == 1): ?>
        <div class="bg-gray-200 dark:bg-[#3F3F46] p-4 rounded-md mb-6">
          <h2 class="text-lg font-bold mb-4">Seus Números</h2>
          <div class="grid grid-cols-3 sm:grid-cols-6 md:grid-cols-6 lg:grid-cols-6 gap-2">
            <?php
            require_once('functions/functions_sistema.php');
            $largura_cota = obterLarguraCotaPorCampanha($conn, $pedido[0]['campanha_id']);
            $numeros = explode(',', $pedido[0]['numeros_pedido']);
            foreach ($numeros as $numero):
              if (!empty($numero)):
                $numero_fmt = formatarCotaComLargura($numero, $largura_cota);
                ?>
                <div class="bg-gray-300 dark:bg-gray-600 p-2 text-center rounded text-sm">
                  <?php echo $numero_fmt; ?>
                </div>
              <?php
              endif;
            endforeach;
            ?>
          </div>
        </div>

      <?php endif; ?>

      <!-- Seção dos Jogos da Sorte (apenas para pedidos pagos) -->
      <?php if ($pedido[0]['status'] == 1): ?>
        <?php
        $giros_disponiveis = $pedido[0]['quantidade_giros_roleta'] ?? 0;
        $raspadinhas_disponiveis = $pedido[0]['quantidade_raspadinhas'] ?? 0;
        ?>

      

       

        <!-- Modal da Roleta -->
        <div id="modalRoleta"
          class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-2">
          <div
            class="bg-white dark:bg-[#27272A] p-4 md:p-6 lg:p-8 rounded-lg w-full max-w-4xl mx-2 text-center max-h-[95vh] overflow-y-auto">
            <h3 class="text-xl md:text-2xl font-bold mb-2">🎰 Roleta da Sorte</h3>
            <div class="block mb-4">
              <p class="text-xs md:text-sm text-gray-500 dark:text-gray-300">Gire e descubra seu prêmio!</p>
              <p id="contadorRoleta" class="inline-block text-sm md:text-md px-2 py-1 rounded font-bold hidden">Giros:
                0/0</span>
            </div>
            <div id="roletaContainer" class="mb-4 md:mb-6 flex justify-center">
              <div class="roleta-wrapper">
                <div class="roleta-pointer"></div>
                <canvas id="roletaCanvas" width="400" height="400" class="roleta-canvas"></canvas>
                <div class="roleta-center-cap"></div>
              </div>
            </div>
            <div id="resultadoRoleta" class="hidden mb-3 text-sm font-semibold"></div>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-2 mb-2">
              <button id="btnGirarTodosRoleta" onclick="girarTodosRoleta()"
                class="w-full sm:w-auto bg-yellow-600 text-white px-4 py-3 rounded-lg font-bold hover:bg-yellow-800 transition text-sm md:text-base">Girar
                todos</button>

              <button id="btnGirarRoleta" onclick="girarRoleta()"
                class="w-full sm:w-auto bg-purple-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-purple-700 transition text-sm md:text-base">Girar</button>
              <button onclick="fecharModalRoleta()"
                class="w-full sm:w-auto bg-gray-500 text-white px-6 py-3 rounded-lg font-bold hover:bg-gray-600 transition text-sm md:text-base">Fechar</button>
            </div>
            <div id="loteResultadosRoleta"
              class="hidden bg-black/10 dark:bg-white/5 rounded-lg p-3 text-left max-h-32 md:max-h-40 overflow-auto mb-2 text-xs md:text-sm">
            </div>
          </div>
        </div>

        <!-- Modal de Detalhes do Prêmio -->
        <div id="modalPremio" class="fixed inset-0 bg-black bg-opacity-60 hidden z-50 flex items-center justify-center">
          <div class="modal-premio-card relative">
            <div class="modal-premio-header">
              <div class="modal-premio-title">🎉 Parabéns! 🎉</div>
            </div>
            <div class="modal-premio-body">
              <p id="textoPremio" class="text-xl leading-relaxed">Você ganhou!</p>
              <p class="mt-2 text-sm opacity-80">Resgate agora mesmo seu prêmio pelo WhatsApp e combine a retirada. 🏆</p>
            </div>
            <div class="modal-premio-actions">
              <a id="linkRetirarPremio" href="#" target="_blank" class="btn-whats">Retirar prêmio no WhatsApp</a>
              <button onclick="fecharModalPremio()" class="btn-ghost">Fechar</button>
            </div>
          </div>
        </div>

        <!-- Modal da Raspadinha -->
        <div id="modalRaspadinha"
          class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
          <div class="bg-white dark:bg-[#27272A] p-8 rounded-lg max-w-md w-full mx-4 text-center">
            <h3 class="text-2xl font-bold mb-2">🎫 Raspadinha da Sorte</h3>
            <p id="contadorRaspadinha" class="inline-block text-md px-2 py-1 rounded font-bold mb-1">Raspadinhas:
              <?php echo intval($raspadinhas_disponiveis); ?>/<?php echo intval($raspadinhas_compradas); ?></p>
            <p class="text-sm text-gray-500 dark:text-gray-300 mb-2">Raspe a área cinza para descobrir</p>
            <div id="raspadinhaContainer" class="mb-4 relative">
              <div class="scratcher-wrap">
                <canvas id="raspadinhaCanvas" width="420" height="260" class="scratcher-canvas"></canvas>
              </div>
              <div id="resultadoRaspadinhaBadge" class="rasp-result"></div>
            </div>
            <div class="flex items-center justify-center gap-2 mb-2">
              <button id="btnRasparTodas" onclick="rasparTodasRaspadinhas()"
                class="bg-yellow-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-yellow-700 transition">Raspar
                todas</button>
              <button onclick="fecharModalRaspadinha()"
                class="bg-gray-500 text-white px-6 py-3 rounded-lg font-bold hover:bg-gray-600 transition">Fechar</button>
            </div>
            <!-- Botões para próxima raspadinha (aparecem após resultado) -->
            <div id="botoesProximaRaspadinha" class="hidden flex items-center justify-center gap-2 mb-2">
              <button onclick="proximaRaspadinha()"
                class="bg-green-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-green-700 transition">🎫 Próxima
                Raspadinha</button>
              <button onclick="fecharModalRaspadinha()"
                class="bg-gray-500 text-white px-6 py-3 rounded-lg font-bold hover:bg-gray-600 transition">Finalizar</button>
            </div>
            <div id="loteResultadosRasp"
              class="hidden bg-black/10 dark:bg-white/5 rounded-lg p-3 text-left max-h-40 overflow-auto"></div>
          </div>
        </div>

        <!-- Modal: Chances esgotadas -->
        <div id="modalChancesAcabaram"
          class="fixed inset-0 bg-black bg-opacity-60 hidden z-[60] flex items-center justify-center">
          <div class="modal-premio-card relative">
            <div class="modal-premio-header">
              <div class="modal-premio-title">⚠️ Chances esgotadas</div>
            </div>
            <div class="modal-premio-body">
              <p id="textoChancesAcabaram" class="text-lg leading-relaxed">Suas chances acabaram.</p>
              <p class="mt-2 text-sm opacity-80">Vamos te levar para a seção de compra desta campanha.</p>
            </div>
            <div class="modal-premio-actions">
              <a id="linkIrCompra" href="#" class="btn-whats">Ir para a compra</a>
              <button onclick="fecharModalChancesAcabaram()" class="btn-ghost">Fechar</button>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Botão Voltar -->
      <div class="text-center mt-6">
        <a href="meus_titulos.php"
          class="border-2 border-gray-400  text-gray-400 px-2 py-1 text-sm rounded-lg transition-colors">
          <i class="fas fa-arrow-left mr-2"></i>Voltar aos Meus Títulos
        </a>
      </div>

    </section>
  </main>

  <script>
    const campanhaId = '<?php echo intval($pedido[0]['campanha_id']); ?>';
    const temPacoteRoleta = <?php echo $tem_pacote_roleta ? 'true' : 'false'; ?>;
    const temPacoteRaspadinha = <?php echo $tem_pacote_raspadinha ? 'true' : 'false'; ?>;
    const tokenPedido = '<?php echo $pedido[0]['token_pedido'] ?>';
    const pedidoPago = <?php echo intval($pedido[0]['status']) === 1 ? 'true' : 'false'; ?>;

    // Variável para controlar o intervalo de verificação
    let intervaloVerificacao = null;

    function verificarStatus() {
      // Se já está pago, não precisa verificar
      if (pedidoPago) return;

      fetch(`verifica_status_pagamentos_unico.php?token=${tokenPedido}`)
        .then(response => {
          if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
          }
          return response.json();
        })
        .then(data => {
          // Checa se o status foi aprovado
          if (data.status === 'approved') {
            // Para o intervalo de verificação
            if (intervaloVerificacao) {
              clearInterval(intervaloVerificacao);
              intervaloVerificacao = null;
            }
            location.reload(); // Recarrega a página
          }
          // Se tiver erro, não faz nada (continua aguardando)
        })
        .catch(error => {
          console.error('Erro ao verificar status:', error);
          // Fallback para compatibilidade com resposta texto
          fetch(`verifica_status_pagamentos_unico.php?token=${tokenPedido}`)
            .then(response => response.text())
            .then(texto => {
              if (texto.includes("Pedido marcado como PAGO") || texto.includes("Status atual: paid")) {
                // Para o intervalo de verificação
                if (intervaloVerificacao) {
                  clearInterval(intervaloVerificacao);
                  intervaloVerificacao = null;
                }
                location.reload();
              }
            })
            .catch(err => console.error('Erro no fallback:', err));
        });
    }

    function verificarPagamento() {
      // Mostra loading no botão
      const btn = event.target;
      const originalText = btn.innerHTML;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Verificando...';
      btn.disabled = true;

      // Chama a verificação de status
      fetch(`verifica_status_pagamentos_unico.php?token=${tokenPedido}`)
        .then(response => {
          if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
          }
          return response.json();
        })
        .then(data => {
          if (data.status === 'approved') {
            // Para o intervalo de verificação
            if (intervaloVerificacao) {
              clearInterval(intervaloVerificacao);
              intervaloVerificacao = null;
            }
            // Pagamento confirmado, recarrega a página
            location.reload();
          } else if (data.status === 'error') {
            // Erro retornado pela API
            btn.innerHTML = '<i class="fas fa-times mr-2"></i>Erro na verificação';
            btn.classList.remove('border-green-500', 'text-green-500');
            btn.classList.add('border-red-500', 'text-red-500');

            setTimeout(() => {
              btn.innerHTML = originalText;
              btn.disabled = false;
              btn.classList.remove('border-red-500', 'text-red-500');
              btn.classList.add('border-green-500', 'text-green-500');
            }, 3000);
          } else {
            // Pagamento ainda não confirmado
            btn.innerHTML = '<i class="fas fa-exclamation-triangle mr-2"></i>Pagamento não confirmado';
            btn.classList.remove('border-green-500', 'text-green-500');
            btn.classList.add('border-yellow-500', 'text-yellow-500');

            // Restaura o botão após 3 segundos
            setTimeout(() => {
              btn.innerHTML = originalText;
              btn.disabled = false;
              btn.classList.remove('border-yellow-500', 'text-yellow-500');
              btn.classList.add('border-green-500', 'text-green-500');
            }, 3000);
          }
        })
        .catch(error => {
          console.error('Erro ao verificar pagamento:', error);

          // Fallback para compatibilidade com resposta texto
          fetch(`verifica_status_pagamentos_unico.php?token=${tokenPedido}`)
            .then(response => response.text())
            .then(texto => {
              if (texto.includes("Pedido marcado como PAGO") || texto.includes("Status atual: paid")) {
                // Para o intervalo de verificação
                if (intervaloVerificacao) {
                  clearInterval(intervaloVerificacao);
                  intervaloVerificacao = null;
                }
                location.reload();
              } else {
                btn.innerHTML = '<i class="fas fa-exclamation-triangle mr-2"></i>Pagamento não confirmado';
                btn.classList.remove('border-green-500', 'text-green-500');
                btn.classList.add('border-yellow-500', 'text-yellow-500');

                setTimeout(() => {
                  btn.innerHTML = originalText;
                  btn.disabled = false;
                  btn.classList.remove('border-yellow-500', 'text-yellow-500');
                  btn.classList.add('border-green-500', 'text-green-500');
                }, 3000);
              }
            })
            .catch(err => {
              btn.innerHTML = '<i class="fas fa-times mr-2"></i>Erro na verificação';
              btn.classList.remove('border-green-500', 'text-green-500');
              btn.classList.add('border-red-500', 'text-red-500');

              setTimeout(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                btn.classList.remove('border-red-500', 'text-red-500');
                btn.classList.add('border-green-500', 'text-green-500');
              }, 3000);
            });
        });
    }

    // Verifica assim que a página carregar (somente se não estiver pago)
    if (!pedidoPago) {
      verificarStatus();
      // Continua verificando a cada 10 segundos (somente se não estiver pago)
      intervaloVerificacao = setInterval(verificarStatus, 10000);
    }

    // Atualização em tempo real dos saldos de jogos (roleta/raspadinha)
    function atualizarSaldosJogos() {
      // Roleta
      fetch('get_itens_jogo_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&tipo=roleta')
        .then(r => r.json())
        .then(d => {
          if (!d) return;
          const saldo = Number(d.saldo || 0);
          const comprados = Number(d.comprados || 0);
          const span = document.getElementById('spanGirosDisponiveis');
          if (span) span.textContent = `${saldo}/${comprados}`;
          const cnt = document.getElementById('contadorRoleta');
          if (cnt) cnt.textContent = `Giros: ${saldo}/${comprados}`;
          const btn = document.getElementById('btnGirarRoleta');
          if (btn) btn.disabled = saldo <= 0;

          // Desabilitar botões "Abrir" da roleta quando saldo for zero
          const botoesAbrirRoleta = document.querySelectorAll('button[onclick="verificarSaldoEIniciarRoleta()"]');
          botoesAbrirRoleta.forEach(btnAbrir => {
            btnAbrir.disabled = saldo <= 0;
            if (saldo <= 0) {
              btnAbrir.classList.add('opacity-50', 'cursor-not-allowed');
              btnAbrir.classList.remove('hover:bg-purple-700', 'hover:bg-purple-100');
            } else {
              btnAbrir.classList.remove('opacity-50', 'cursor-not-allowed');
              btnAbrir.classList.add('hover:bg-purple-700');
            }
          });
        }).catch(() => { });

      // Raspadinha
      fetch('get_itens_jogo_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&tipo=raspadinha')
        .then(r => r.json())
        .then(d => {
          if (!d) return;
          const saldo = Number(d.saldo || 0);
          const comprados = Number(d.comprados || 0);
          const span = document.getElementById('spanRaspadinhasDisponiveis');
          if (span) span.textContent = `Raspadinhas: ${saldo}/${comprados}`;
          const cnt = document.getElementById('contadorRaspadinha');
          if (cnt) cnt.textContent = `Raspadinhas: ${saldo}/${comprados}`;
          const titulo = document.getElementById('contadorRaspadinhaTitulo');
          if (titulo) titulo.textContent = `${saldo}/${comprados}`;

          // Desabilitar botões "Abrir" da raspadinha quando saldo for zero
          const botoesAbrirRaspadinha = document.querySelectorAll('button[onclick="verificarSaldoEIniciarRaspadinha()"]');
          botoesAbrirRaspadinha.forEach(btnAbrir => {
            btnAbrir.disabled = saldo <= 0;
            if (saldo <= 0) {
              btnAbrir.classList.add('opacity-50', 'cursor-not-allowed');
              btnAbrir.classList.remove('hover:bg-yellow-700', 'hover:bg-yellow-100');
            } else {
              btnAbrir.classList.remove('opacity-50', 'cursor-not-allowed');
              btnAbrir.classList.add('hover:bg-yellow-700');
            }
          });
        }).catch(() => { });
    }

    if (pedidoPago) {
      atualizarSaldosJogos();
      setInterval(atualizarSaldosJogos, 5000);
      // Sincroniza prêmios com o backend periodicamente
      refreshPremios();
      setInterval(refreshPremios, 7000);
    }

    // Limpa o intervalo quando a página for fechada
    window.addEventListener('beforeunload', function () {
      if (intervaloVerificacao) {
        clearInterval(intervaloVerificacao);
        intervaloVerificacao = null;
      }
    });

    // Garante que o status seja exibido corretamente
    document.addEventListener('DOMContentLoaded', function () {
      const statusPedido = document.getElementById('status_pedido');
      if (statusPedido) {
        const statusText = statusPedido.textContent.trim();
        if (statusText === 'Cancelado' && !statusPedido.classList.contains('status-cancelado')) {
          statusPedido.classList.add('status-cancelado');
        }
      }

      // Adiciona listener para redimensionar roleta quando necessário
      window.addEventListener('resize', function () {
        const modalRoleta = document.getElementById('modalRoleta');
        if (modalRoleta && !modalRoleta.classList.contains('hidden')) {
          setTimeout(() => {
            desenharRoleta();
          }, 100); // pequeno delay para garantir que o resize foi aplicado
        }
      });

      // Também redesenha quando o modal for aberto
      const observer = new MutationObserver(function (mutations) {
        mutations.forEach(function (mutation) {
          if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
            const target = mutation.target;
            if (target.id === 'modalRoleta' && !target.classList.contains('hidden')) {
              setTimeout(() => {
                desenharRoleta();
              }, 50);
            }
          }
        });
      });

      const modalRoleta = document.getElementById('modalRoleta');
      if (modalRoleta) {
        observer.observe(modalRoleta, { attributes: true });
      }
    });

    // Variáveis globais para os jogos
    let itensRoleta = [];
    // Atualiza o box de prêmios com dados do backend, mantendo posição estável
    function refreshPremios() {
      const url = `get_premios_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&ts=${Date.now()}`;
      fetch(url, { cache: 'no-store' })
        .then(r => r.json())
        .then(d => {
          if (!d || !d.success) return;
          const premios = Array.isArray(d.premios) ? d.premios : [];
          let lista = document.getElementById('listaPremios');
          // Se não há prêmios e o box existe, remove-o
          if (premios.length === 0) {
            if (lista) {
              const wrapper = lista.closest('.premios-box');
              if (wrapper && wrapper.parentNode) wrapper.parentNode.removeChild(wrapper);
            }
            return;
          }

          // Há prêmios: garante o box na tela, após o box de jogos (ou detalhes como fallback)
          if (!lista) {
            const anchor = document.getElementById('boxJogosDisponiveis') || document.getElementById('boxDetalhesCompra') || document.querySelector('section .p-6') || document.querySelector('main');
            const wrapper = document.createElement('div');
            wrapper.className = 'premios-box relative rounded-xl mb-6 overflow-hidden';
            wrapper.innerHTML = `
                <div class=\"premios-bg absolute inset-0\"></div>
                <div class=\"premios-content relative p-4\">
                  <h2 class=\"text-lg font-bold mb-1\">🏆 Prêmios conquistados <span class=\"align-middle\">🎉</span></h2>
                  <p class=\"text-sm text-gray-100/80 dark:text-white/80 mb-3\">Clique para ver detalhes e retirar seu prêmio.</p>
                  <div id=\"listaPremios\" class=\"grid grid-cols-1 sm:grid-cols-2 gap-3\"></div>
                </div>`;
            if (anchor && anchor.parentNode) {
              anchor.parentNode.insertBefore(wrapper, anchor.nextSibling);
            } else {
              const section = document.querySelector('section .p-6') || document.querySelector('main');
              section.parentNode.insertBefore(wrapper, section.nextSibling);
            }
            lista = wrapper.querySelector('#listaPremios');
          }
          lista.innerHTML = '';
          premios.forEach((p, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'premio-chip';
            btn.setAttribute('data-nome', p.nome);
            btn.setAttribute('data-idx', idx);
            btn.setAttribute('data-resgatado', p.resgatado ? '1' : '0');
            btn.onclick = () => abrirModalPremio(p.nome, idx);
            btn.innerHTML = `<span class=\"text-xl\">🏆</span><span class=\"font-semibold\">${p.nome}</span>` + (p.resgatado ? '<span class=\"status-resgatado text-xs ml-2 opacity-90\">(Resgatado)</span>' : '<span class=\"status-resgatado text-xs ml-2 opacity-90 hidden\">(Resgatado)</span>');
            lista.appendChild(btn);
          });
        }).catch(() => { });
    }
    let itensRaspadinha = [];
    let roletaGirando = false;
    let roletaRotation = 0; // rotação acumulada da roda (em graus)
    let raspadinhaRaspada = false;
    let raspadinhaConsumida = false;
    let raspadinhaItemSelecionado = null;
    let saldoRoletaAtual = 0;
    let saldoRaspadinhaAtual = 0;

    function addPremioChip(nomePremio, resgatado = false) {
      let lista = document.getElementById('listaPremios');
      if (!lista) {
        const anchor = document.getElementById('boxJogosDisponiveis') || document.getElementById('boxDetalhesCompra') || document.querySelector('section .p-6') || document.querySelector('main');
        const wrapper = document.createElement('div');
        wrapper.className = 'premios-box relative rounded-xl mb-6 overflow-hidden';
        wrapper.innerHTML = `
            <div class=\"premios-bg absolute inset-0\"></div>
            <div class=\"premios-content relative p-4\">
              <h2 class=\"text-lg font-bold mb-1\">🏆 Prêmios conquistados <span class=\"align-middle\">🎉</span></h2>
              <p class=\"text-sm text-gray-100/80 dark:text-white/80 mb-3\">Clique para ver detalhes e retirar seu prêmio.</p>
              <div id=\"listaPremios\" class=\"grid grid-cols-1 sm:grid-cols-2 gap-3\"></div>
            </div>`;
        if (anchor && anchor.parentNode) {
          anchor.parentNode.insertBefore(wrapper, anchor.nextSibling);
        } else {
          const section = document.querySelector('section .p-6') || document.querySelector('main');
          section.parentNode.insertBefore(wrapper, section.nextSibling);
        }
        lista = wrapper.querySelector('#listaPremios');
      }
      
      // Calcula o próximo índice baseado nos chips existentes
      const chips = lista.querySelectorAll('.premio-chip');
      let nextIdx = 0;
      chips.forEach(ch => {
        const idx = parseInt(ch.getAttribute('data-idx') || '0');
        if (idx >= nextIdx) nextIdx = idx + 1;
      });
      
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'premio-chip';
      btn.setAttribute('data-nome', nomePremio);
      btn.setAttribute('data-idx', nextIdx);
      btn.setAttribute('data-resgatado', resgatado ? '1' : '0');
      btn.onclick = () => abrirModalPremio(nomePremio, nextIdx);
      btn.innerHTML = `<span class=\"text-xl\">🏆</span><span class=\"font-semibold\">${nomePremio}</span>` + (resgatado ? '<span class=\"status-resgatado text-xs ml-2 opacity-90\">(Resgatado)</span>' : '<span class=\"status-resgatado text-xs ml-2 opacity-90 hidden\">(Resgatado)</span>');
      lista.prepend(btn);
    }

    // Registra prêmio no backend e atualiza a UI de prêmios
    function registrarPremio(tipo, nomePremio) {
      const resultado = { tipo: 'premio', nome: nomePremio };
      const fd2 = new FormData();
      fd2.append('pedido_id', '<?php echo $pedido[0]['id']; ?>');
      fd2.append('tipo', tipo);
      fd2.append('token', tokenPedido);
      fd2.append('resultado', JSON.stringify(resultado));
      fetch('registrar_resultado_jogo.php', { method: 'POST', body: fd2 })
        .then(r => r.json())
        .then((resp) => {
          if (!resp || !resp.success) return;
          // Só adiciona chip se o backend confirmá-lo como prêmio válido
          if (resp.prize_awarded === true) {
            addPremioChip(nomePremio, false);
          }
        })
        .catch(() => { });
    }

    // Funções auxiliares para verificar saldo antes de abrir modais
    function verificarSaldoEIniciarRoleta() {
      // Verificar saldo atual antes de abrir modal
      fetch('get_itens_jogo_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&tipo=roleta')
        .then(r => r.json())
        .then(d => {
          const saldo = Number(d.saldo || 0);
          if (saldo <= 0) {
            abrirModalChancesAcabaram('roleta');
          } else {
            iniciarRoleta();
          }
        })
        .catch(() => {
          console.error('Erro ao verificar saldo da roleta');
        });
    }

    function verificarSaldoEIniciarRaspadinha() {
      // Verificar saldo atual antes de abrir modal
      fetch('get_itens_jogo_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&tipo=raspadinha')
        .then(r => r.json())
        .then(d => {
          const saldo = Number(d.saldo || 0);
          if (saldo <= 0) {
            abrirModalChancesAcabaram('raspadinha');
          } else {
            iniciarRaspadinha();
          }
        })
        .catch(() => {
          console.error('Erro ao verificar saldo da raspadinha');
        });
    }

    // Funções para a Roleta
    function iniciarRoleta() {
      // Desabilita o botão até carregar os itens
      const btnGirarPre = document.getElementById('btnGirarRoleta');
      if (btnGirarPre) {
        btnGirarPre.disabled = true;
        btnGirarPre.textContent = 'Carregando...';
      }
      // Buscar itens da roleta salvos na campanha e saldo do pedido
      fetch('get_itens_jogo_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&tipo=roleta')
        .then(response => response.json())
        .then(data => {
          const mensagensDerrotaFixas = [
            'Tente novamente!',
            'Quase!',
            'Faltou pouco',
            'Não desista!',
          ];
          const itensCampanha = Array.isArray(data.itens) ? data.itens : [];
          // Quantidade total de prêmios (independente do status para garantir proporção 1:1)
          const qtdPremiosTotais = itensCampanha.length;
          // Regra: 1 mensagem de derrota para cada prêmio (proporção 1:1)
          const mensagensParaAdd = qtdPremiosTotais;
          const mensagens = [];
          for (let i = 0; i < mensagensParaAdd; i++) {
            mensagens.push({ nome: mensagensDerrotaFixas[i % mensagensDerrotaFixas.length], status: 'disponivel', _tipo: 'derrota' });
          }












          itensRoleta = [...itensCampanha.map(i => ({ ...i, _tipo: 'premio' })), ...mensagens];




          // contador roleta
          const cnt = document.getElementById('contadorRoleta');
          if (cnt) {
            const comprados = Number(data.comprados || 0);
            const saldo = Number(data.saldo || 0);
            saldoRoletaAtual = saldo;
            cnt.textContent = `Giros: ${saldo}/${comprados}`;
            cnt.classList.remove('hidden');
            const btn = document.getElementById('btnGirarRoleta');
            if (btn) {
              btn.disabled = saldo <= 0;
              btn.textContent = saldo > 0 ? 'Girar Roleta' : 'Sem giros';
            }
            if (saldo <= 0) {
              // Sem saldo já de início
              abrirModalChancesAcabaram('roleta');
              return; // não abre o modal do jogo
            }
            // Atualiza o card de jogos com saldo atual
            const spanCard = document.getElementById('spanGirosDisponiveis');
            if (spanCard) spanCard.textContent = `${saldo}/${comprados}`;
          }
          document.getElementById('modalRoleta').classList.remove('hidden');
          // Aguarda um pequeno delay para garantir que o modal seja renderizado
          setTimeout(() => {
            desenharRoleta();
          }, 100);
        })
        .catch(error => console.error('Erro ao carregar itens da roleta:', error));
    }

    function fecharModalRoleta() {
      document.getElementById('modalRoleta').classList.add('hidden');
      // Ao fechar, sincroniza novamente os saldos para evitar valores antigos
      atualizarSaldosJogos();
    }

    function desenharRoleta() {
      const canvas = document.getElementById('roletaCanvas');
      if (!canvas) return;

      const ctx = canvas.getContext('2d');
      const wrapper = canvas.closest('.roleta-wrapper');

      // Ajustar canvas para o tamanho do wrapper responsivo
      if (wrapper) {
        const wrapperSize = Math.min(wrapper.offsetWidth, wrapper.offsetHeight);
        canvas.width = wrapperSize;
        canvas.height = wrapperSize;
      }

      const centerX = canvas.width / 2;
      const centerY = canvas.height / 2;
      const radius = Math.min(centerX, centerY) - 14; // margem para borda

      // Limpar canvas
      ctx.clearRect(0, 0, canvas.width, canvas.height);

      // Moldura externa vermelha com rebites dourados
      ctx.save();
      ctx.beginPath();
      ctx.arc(centerX, centerY, radius + 14, 0, 2 * Math.PI);
      ctx.fillStyle = '#a80714';
      ctx.fill();
      ctx.beginPath();
      ctx.arc(centerX, centerY, radius + 10, 0, 2 * Math.PI);
      ctx.fillStyle = '#d41414';
      ctx.fill();
      // Rebites
      const qtdRebites = 12;
      for (let i = 0; i < qtdRebites; i++) {
        const ang = (i / qtdRebites) * 2 * Math.PI;
        const rx = centerX + Math.cos(ang) * (radius + 12);
        const ry = centerY + Math.sin(ang) * (radius + 12);
        const grad = ctx.createRadialGradient(rx - 2, ry - 2, 1, rx, ry, 7);
        grad.addColorStop(0, '#fff6d1');
        grad.addColorStop(1, '#b5891a');
        ctx.fillStyle = grad;
        ctx.beginPath(); ctx.arc(rx, ry, 6, 0, 2 * Math.PI); ctx.fill();
      }
      ctx.restore();

      // Exibir TODOS os itens (disponíveis e bloqueados). Apenas a seleção ignora os bloqueados
      const itensTodos = Array.isArray(itensRoleta) ? itensRoleta : [];
      if (itensTodos.length === 0) {
        ctx.fillStyle = '#666';
        ctx.font = '16px Arial';
        ctx.textAlign = 'center';
        ctx.fillText('Nenhum item disponível', centerX, centerY);
        return;
      }

      const anguloPorItem = (2 * Math.PI) / itensTodos.length;
      const cores = ['#b71c1c', '#f8e1b5']; // vermelho e bege

      // Função melhorada para quebrar texto sem cortar
      const wrapText = (context, text, maxWidth) => {
        const words = String(text).split(/\s+/);
        const lines = [];
        let line = '';

        for (let i = 0; i < words.length; i++) {
          const testLine = line ? line + ' ' + words[i] : words[i];
          const w = context.measureText(testLine).width;
          if (w > maxWidth && line) {
            lines.push(line);
            line = words[i];
          } else {
            line = testLine;
          }
        }
        if (line) lines.push(line);
        return lines;
      };

      const drawTextInSlice = (item, anguloInicio, anguloFim) => {
        ctx.save();
        ctx.translate(centerX, centerY);

        const halfAngle = (anguloFim - anguloInicio) / 2;
        ctx.rotate(anguloInicio + halfAngle);

        // Aumentamos significativamente o espaço disponível para o texto
        const innerR = radius * 0.25; // mais próximo do centro
        const outerR = radius * 0.92; // mais próximo da borda
        const availableWidth = outerR - innerR - 20; // espaço radial disponível

        // Calculamos a largura máxima baseada no ângulo da fatia
        const arcWidth = 2 * (radius * 0.6) * Math.sin(halfAngle * 0.8); // largura do arco no meio da fatia
        const maxTextWidth = Math.min(availableWidth, arcWidth);

        // Configurações de texto otimizadas
        let fontSize = Math.min(24, Math.max(14, maxTextWidth / 8)); // tamanho adaptativo
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = '#ffffff';
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 2;
        ctx.shadowColor = 'rgba(0,0,0,0.8)';
        ctx.shadowBlur = 3;
        ctx.shadowOffsetX = 1;
        ctx.shadowOffsetY = 1;

        // Função para ajustar o texto
        const ajustarTexto = () => {
          ctx.font = `bold ${fontSize}px Arial, sans-serif`;
          let lines = wrapText(ctx, item.nome, maxTextWidth);

          // Se o texto é muito longo, diminui a fonte
          while ((lines.length > 2 || lines.some(line => ctx.measureText(line).width > maxTextWidth)) && fontSize > 11) {
            fontSize -= 1;
            ctx.font = `bold ${fontSize}px Arial, sans-serif`;
            lines = wrapText(ctx, item.nome, maxTextWidth);
          }

          // Se ainda está muito longo, força quebra por caracteres
          if (lines.length > 2) {
            const text = item.nome;
            lines = [];
            let currentLine = '';

            for (let char of text) {
              const testLine = currentLine + char;
              if (ctx.measureText(testLine).width > maxTextWidth && currentLine) {
                lines.push(currentLine);
                currentLine = char;
              } else {
                currentLine = testLine;
              }
            }
            if (currentLine) lines.push(currentLine);

            // Limita a 2 linhas máximo
            if (lines.length > 2) {
              lines = lines.slice(0, 2);
              lines[1] = lines[1].substring(0, lines[1].length - 3) + '...';
            }
          }

          return lines;
        };

        const lines = ajustarTexto();
        const lineHeight = fontSize * 1.2;

        // Posiciona o texto no centro da fatia
        const textCenterX = (innerR + outerR) / 2;
        const startY = -(lines.length - 1) * lineHeight / 2;

        // Desenha o texto com contorno para melhor legibilidade
        for (let i = 0; i < lines.length; i++) {
          const y = startY + i * lineHeight;
          // Contorno preto
          ctx.strokeText(lines[i], textCenterX, y);
          // Texto branco
          ctx.fillText(lines[i], textCenterX, y);
        }

        ctx.restore();
      };

      itensTodos.forEach((item, index) => {
        const anguloInicio = index * anguloPorItem;
        const anguloFim = (index + 1) * anguloPorItem;

        // Fatia com gradiente radial para profundidade
        const corBase = cores[index % cores.length];
        const grad = ctx.createRadialGradient(centerX, centerY, radius * 0.15, centerX, centerY, radius);
        if (corBase === '#b71c1c') {
          grad.addColorStop(0, '#c62828');
          grad.addColorStop(1, '#8e0d12');
        } else {
          grad.addColorStop(0, '#fff1cf');
          grad.addColorStop(1, '#f0d79a');
        }

        ctx.beginPath();
        ctx.moveTo(centerX, centerY);
        ctx.arc(centerX, centerY, radius, anguloInicio, anguloFim);
        ctx.closePath();
        ctx.fillStyle = grad;
        ctx.fill();
        // borda clara entre fatias
        ctx.strokeStyle = 'rgba(255,255,255,0.6)';
        ctx.lineWidth = 1.2;
        ctx.stroke();

        // Se estiver bloqueado, escurece o setor
        if (String(item.status) !== 'disponivel') {
          ctx.save();
          ctx.globalAlpha = 0.45;
          ctx.fillStyle = '#000';
          ctx.beginPath();
          ctx.moveTo(centerX, centerY);
          ctx.arc(centerX, centerY, radius, anguloInicio, anguloFim);
          ctx.closePath();
          ctx.fill();
          ctx.restore();
        }

        // Pinos (bolinhas) decorativos nas fatias
        const pinR = radius * 0.84;
        const pinX = centerX + Math.cos(anguloInicio + anguloPorItem / 2) * pinR;
        const pinY = centerY + Math.sin(anguloInicio + anguloPorItem / 2) * pinR;
        const pinGrad = ctx.createRadialGradient(pinX - 1, pinY - 1, 1, pinX, pinY, 6);
        pinGrad.addColorStop(0, '#fff6d1');
        pinGrad.addColorStop(1, '#b5891a');
        ctx.fillStyle = pinGrad;
        ctx.beginPath(); ctx.arc(pinX, pinY, 4.5, 0, 2 * Math.PI); ctx.fill();

        // Texto: centralizado no setor, com quebra de linha e sem reticências
        drawTextInSlice(item, anguloInicio, anguloFim);
      });

      // Anel externo dourado fino
      ctx.beginPath();
      ctx.arc(centerX, centerY, radius + 4, 0, 2 * Math.PI);
      ctx.strokeStyle = '#d9b24d';
      ctx.lineWidth = 4;
      ctx.stroke();
    }

    async function girarRoleta() {
      if (roletaGirando) return;
      // Verifica saldo antes de iniciar
      const cntSaldo = document.getElementById('contadorRoleta');
      if (cntSaldo) {
        const m = cntSaldo.textContent.match(/(\d+)\/(\d+)/);
        const saldoAtual = m ? Number(m[1]) : 0;
        if (saldoAtual <= 0) {
          abrirModalChancesAcabaram('roleta');
          return;
        }
      }
      roletaGirando = true;
      const btnGirar = document.getElementById('btnGirarRoleta');
      btnGirar.disabled = true;
      btnGirar.textContent = 'Girando...';

      const canvas = document.getElementById('roletaCanvas');
      // Garante dados carregados: se a lista global estiver vazia, recarrega agora
      let itensTodos = Array.isArray(itensRoleta) ? itensRoleta : [];
      if (!Array.isArray(itensTodos) || itensTodos.length === 0) {
        try {
          const dados = await fetch('get_itens_jogo_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&tipo=roleta').then(r => r.json());
          const mensagensDerrotaFixas = ['Tente novamente!', 'Quase!', 'Faltou pouco', 'Não desista!'];
          const itensCampanha = Array.isArray(dados?.itens) ? dados.itens : [];
          const qtdPremiosTotais = itensCampanha.length;
          const mensagens = [];
          for (let i = 0; i < qtdPremiosTotais; i++) {
            mensagens.push({ nome: mensagensDerrotaFixas[i % mensagensDerrotaFixas.length], status: 'disponivel', _tipo: 'derrota' });
          }
          itensRoleta = [
            ...itensCampanha.map(i => ({ ...i, _tipo: 'premio' })),
            ...mensagens,
          ];
          itensTodos = itensRoleta;
        } catch (e) {
          console.warn('Falha ao carregar itens antes de girar:', e);
        }
      }
      if (!Array.isArray(itensTodos) || itensTodos.length === 0) {
        const boxResultado = document.getElementById('resultadoRoleta');
        if (boxResultado) {
          boxResultado.className = 'mb-3 text-purple-600 font-semibold';
          boxResultado.textContent = 'Nenhum item configurado para a roleta.';
          boxResultado.classList.remove('hidden');
        }
        roletaGirando = false;
        if (btnGirar) { btnGirar.disabled = false; btnGirar.textContent = 'Girar Roleta'; }
        return;
      }

      const itensTodosReadonly = itensTodos; // só por clareza abaixo
      // Seleciona itens que podem ser ganhos: status disponivel E quantidade > 0
      const itensDisponiveis = itensTodosReadonly.filter(item =>
        item.status === 'disponivel' && Number(item.quantidade) > 0
      );

      console.log("-------------------------------------->", itensDisponiveis, "<--------------------------------------");


























      // Verifica o limite de prêmios pela campanha (10% vendidos = 1 prêmio, 20% = 2, ...)
      let totalNumeros = 0, vendidos = 0, premiosDistribuidosRoleta = 0;
      try {
        const info = await fetch(`relatorio_quantidades_jogos.php?campanha_id=${campanhaId}`).then(r => r.json());
        if (info && typeof info.total !== 'undefined') {
          totalNumeros = Number(info.total || 0);
          vendidos = Number(info.pagos || 0);
          premiosDistribuidosRoleta = Number(info.premios_roleta || 0);
        }
      } catch (e) { /* ignore */ }

      const mensagensDerrota = ['Tente novamente!','Quase!','Faltou pouco','Não desista!'];
      const maxPremiosPermitidos = totalNumeros > 0 ? Math.floor((vendidos / totalNumeros) * 10) : 0;
      const podeGanharPremio = (premiosDistribuidosRoleta < maxPremiosPermitidos) && itensDisponiveis.length > 0;

      // Cria uma lista de itens possíveis para sorteio (apenas derrotas se não puder ganhar)
      const opcoesRoleta = podeGanharPremio
        ? [
            ...itensDisponiveis.map(i => ({ ...i, _tipo: 'premio' })),
            ...mensagensDerrota.map(m => ({ nome: m, _tipo: 'derrota' }))
          ]
        : mensagensDerrota.map(m => ({ nome: m, _tipo: 'derrota' }));

      // Sorteia um item aleatório entre as opções
      const itemSelecionado = opcoesRoleta[Math.floor(Math.random() * opcoesRoleta.length)];

      // Encontra o índice na lista original de itens (itensTodos) para calcular ângulo
      let indexSelecionado;
      if (itemSelecionado._tipo === 'premio') {
        indexSelecionado = itensTodos.findIndex(i => i._tipo === 'premio' && i.nome === itemSelecionado.nome);
      } else {
        const indicesDerrota = itensTodos
          .map((i, idx) => i._tipo === 'derrota' ? idx : -1)
          .filter(idx => idx >= 0);
        indexSelecionado = indicesDerrota[Math.floor(Math.random() * indicesDerrota.length)];
      }























      // Calcular ângulo alvo
      const index = indexSelecionado >= 0 ? indexSelecionado : itensTodos.findIndex(i => i.nome === itemSelecionado.nome);
      const anguloPorItem = 360 / itensTodos.length;
      // Centro do setor em graus relativo a 0° (3 horas)
      let anguloFinal = (index * anguloPorItem) + (anguloPorItem / 2);
      // Ajuste para o ponteiro no topo (12 horas). 0° do canvas é à direita, então somamos 90°
      const ponteiroOffset = 90;
      anguloFinal = (anguloFinal + ponteiroOffset) % 360;

      console.log('DEBUG INDIVIDUAL - Item selecionado:', itemSelecionado.nome);
      console.log('DEBUG INDIVIDUAL - Índice encontrado:', index);
      console.log('DEBUG INDIVIDUAL - Ângulo final:', anguloFinal);

      // Easing (easeOutCubic)
      const easeOut = (t) => 1 - Math.pow(1 - t, 3);

      // Garantir pelo menos 3 voltas completas para não parecer manipulado
      const girosMinimos = 3;
      const girosExtras = Math.floor(Math.random() * 2); // 0-1 voltas extras aleatórias
      const giros = girosMinimos + girosExtras;

      const duracao = 2000; // Duração mais rápida
      const inicio = performance.now();

      // Rotação incremental necessária para alinhar o alvo, respeitando rotação atual
      const base = ((anguloFinal - (roletaRotation % 360)) + 360) % 360;
      const deltaTotal = giros * 360 + base;

      function animarGiro(agora) {
        const progressoLinear = Math.min((agora - inicio) / duracao, 1);
        const progresso = easeOut(progressoLinear);
        const anguloAtual = roletaRotation + deltaTotal * progresso;
        // Rotaciona a roda (negativo porque o ponteiro é fixo)
        canvas.style.transition = 'none';
        canvas.style.transform = `rotate(${-anguloAtual}deg)`;

        if (progressoLinear < 1) {
          requestAnimationFrame(animarGiro);
        } else {
          roletaRotation = (roletaRotation + deltaTotal) % 360;
          setTimeout(() => {
            const canvasEl = document.getElementById('roletaCanvas');
            const boxResultado = document.getElementById('resultadoRoleta');

            const ganhou = itemSelecionado._tipo === 'premio';

            if (ganhou) {
              canvasEl.classList.add('win-flash');
              boxResultado.className = 'mb-3 text-green-600 font-bold';
              boxResultado.textContent = 'Parabéns! Você ganhou!!!';
            } else {
              boxResultado.className = 'mb-3 text-purple-600 font-semibold';
              boxResultado.textContent = itemSelecionado.nome;
            }
            boxResultado.classList.remove('hidden');

            const formData = new FormData();
            formData.append('pedido_id', '<?php echo $pedido[0]['id']; ?>');
            formData.append('tipo', 'roleta');
            formData.append('token', tokenPedido);
            fetch('consumir_jogo.php', { method: 'POST', body: formData })
              .then(r => r.json())
              .then(res => {
                // Atualiza contador no modal e o card imediatamente
                const cnt = document.getElementById('contadorRoleta');
                let total = 0;
                if (cnt) {
                  const m = cnt.textContent.match(/(\d+)\/(\d+)/);
                  total = m ? Number(m[2]) : 0;
                  if (res && typeof res.restantes !== 'undefined') {
                    cnt.textContent = `Giros: ${res.restantes}/${total}`;
                  }
                }
                const span = document.getElementById('spanGirosDisponiveis');
                if (span && typeof res.restantes !== 'undefined') {
                  span.textContent = `${res.restantes}/${total}`;
                }
                if (typeof res.restantes !== 'undefined' && Number(res.restantes) <= 0) {
                  abrirModalChancesAcabaram('roleta');
                  const btn = document.getElementById('btnGirarRoleta');
                  if (btn) btn.disabled = true;
                }

                // Garante que o prêmio seja registrado após consumir o giro (evita race condition)
                if (ganhou) {
                  registrarPremio('roleta', itemSelecionado.nome);
                }
              })
              .catch(() => { });


            roletaGirando = false;
            btnGirar.disabled = false;
            btnGirar.textContent = 'Girar Roleta';
          }, 300);
        }
      }
      requestAnimationFrame(animarGiro);
    }

    // Girar todos os giros restantes com sequência e lista de resultados
    async function girarTodosRoleta() {
      // Buscar saldo atual do servidor em tempo real
      const dadosAtuais = await fetch('get_itens_jogo_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&tipo=roleta').then(r => r.json()).catch(() => null);
      if (!dadosAtuais) {
        alert('Erro ao verificar saldo de giros');
        return;
      }

      let saldoAtual = Number(dadosAtuais.saldo || 0);
      const totalComprado = Number(dadosAtuais.comprados || 0);

      if (saldoAtual <= 0) {
        abrirModalChancesAcabaram('roleta');
        return;
      }

      const lista = document.getElementById('loteResultadosRoleta');
      if (lista) {
        lista.innerHTML = '';
        lista.classList.remove('hidden');
      }

      const btn1 = document.getElementById('btnGirarRoleta');
      const btn2 = document.getElementById('btnGirarTodosRoleta');
      if (btn1) btn1.disabled = true;
      if (btn2) btn2.disabled = true;

      // Girar uma por vez até esgotar o saldo
      let contadorGiros = 0;
      const maxGiros = saldoAtual + 10; // segurança para evitar loop infinito

      while (saldoAtual > 0 && contadorGiros < maxGiros) {
        try {
          contadorGiros++;
          const canvas = document.getElementById('roletaCanvas');
          // Buscar itens atualizados da API para cada giro
          // 1) Buscar itens atuais da campanha e montar a roda (prêmios + mensagens de derrota)
          const dadosItens = await fetch('get_itens_jogo_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&tipo=roleta').then(r => r.json());
          const mensagensDerrotaFixas = ['Tente novamente!', 'Quase!', 'Faltou pouco', 'Não desista!'];
          const itensCampanha = Array.isArray(dadosItens?.itens) ? dadosItens.itens : [];
          const qtdPremiosTotais = itensCampanha.length;
          const mensagens = [];
          for (let i = 0; i < qtdPremiosTotais; i++) {
            mensagens.push({ nome: mensagensDerrotaFixas[i % mensagensDerrotaFixas.length], status: 'disponivel', _tipo: 'derrota' });
          }
          const itensTodos = [
            ...itensCampanha.map(i => ({ ...i, _tipo: 'premio' })),
            ...mensagens,
          ];

          // 2) Selecionar item como no giro único, respeitando a regra de 10%
          const itensDisponiveis = itensCampanha.filter(i => i.status === 'disponivel' && Number(i.quantidade) > 0);

          // Buscar status da campanha para saber se pode ganhar prêmio nesta iteração
          let totalNumeros = 0, vendidos = 0, premiosDistribuidosRoleta = 0;
          try {
            const info = await fetch(`relatorio_quantidades_jogos.php?campanha_id=${campanhaId}`).then(r => r.json());
            if (info && typeof info.total !== 'undefined') {
              totalNumeros = Number(info.total || 0);
              vendidos = Number(info.pagos || 0);
              premiosDistribuidosRoleta = Number(info.premios_roleta || 0);
            }
          } catch (e) { /* ignore */ }

          const mensagensDerrota = ['Tente novamente!','Quase!','Faltou pouco','Não desista!'];
          const maxPremiosPermitidos = totalNumeros > 0 ? Math.floor((vendidos / totalNumeros) * 10) : 0;
          const podeGanharPremio = (premiosDistribuidosRoleta < maxPremiosPermitidos) && itensDisponiveis.length > 0;

          const opcoesRoleta = podeGanharPremio
            ? [
                ...itensDisponiveis.map(i => ({ ...i, _tipo: 'premio' })),
                ...mensagensDerrota.map(m => ({ nome: m, _tipo: 'derrota' }))
              ]
            : mensagensDerrota.map(m => ({ nome: m, _tipo: 'derrota' }));

          const itemSelecionado = opcoesRoleta[Math.floor(Math.random() * opcoesRoleta.length)];

          let indexSelecionado;
          if (itemSelecionado._tipo === 'premio') {
            indexSelecionado = itensTodos.findIndex(i => i._tipo === 'premio' && i.nome === itemSelecionado.nome);
          } else {
            const indicesDerrota = itensTodos
              .map((i, idx) => i._tipo === 'derrota' ? idx : -1)
              .filter(idx => idx >= 0);
            indexSelecionado = indicesDerrota[Math.floor(Math.random() * indicesDerrota.length)];
          }


          // 3) Consumir o giro no backend (apenas decrementa saldo)
          const fdConsumir = new FormData();
          fdConsumir.append('pedido_id', '<?php echo $pedido[0]['id']; ?>');
          fdConsumir.append('tipo', 'roleta');
          fdConsumir.append('token', tokenPedido);
          const resConsumir = await fetch('consumir_jogo.php', { method: 'POST', body: fdConsumir }).then(r => r.json()).catch(() => null);
          if (!resConsumir || resConsumir.success !== true) {
            throw new Error('Falha ao consumir giro');
          }
          saldoAtual = typeof resConsumir.restantes !== 'undefined' ? Number(resConsumir.restantes) : saldoAtual;

          // 4) Preparar animação para o setor escolhido
          const anguloPorItem = 360 / Math.max(1, itensTodos.length);
          let anguloFinal = ((indexSelecionado >= 0 ? indexSelecionado : itensTodos.findIndex(i => i.nome === itemSelecionado.nome)) * anguloPorItem) + (anguloPorItem / 2);
          const ponteiroOffset = 90;
          anguloFinal = (anguloFinal + ponteiroOffset) % 360;

          // Dados para pós-animação
          const ganhou = itemSelecionado._tipo === 'premio';
          const nomePremioSorteado = itemSelecionado.nome;




          // Garantir pelo menos 2 voltas completas + rotação extra para não parecer manipulado
          const girosMinimos = 2;
          const girosExtras = Math.floor(Math.random() * 2); // 0-1 voltas extras
          const giros = girosMinimos + girosExtras;

          // Calcular rotação total garantindo voltas completas
          const base = ((anguloFinal - (roletaRotation % 360)) + 360) % 360;
          const deltaTotal = giros * 360 + base;

          // Usar animação programática com requestAnimationFrame para garantir suavidade
          const duracao = 800; // Duração fixa e rápida
          const inicio = performance.now();
          const rotacaoInicial = roletaRotation;
          const easeOutQuart = (t) => 1 - Math.pow(1 - t, 4);

          await new Promise(resolve => {
            const executarAnimacao = (agora) => {
              const progressoLinear = Math.min((agora - inicio) / duracao, 1);
              const progresso = easeOutQuart(progressoLinear);
              const anguloAtual = rotacaoInicial + deltaTotal * progresso;
              canvas.style.transition = 'none';
              canvas.style.transform = `rotate(${-anguloAtual}deg)`;
              if (progressoLinear < 1) {
                requestAnimationFrame(executarAnimacao);
              } else {
                roletaRotation = (rotacaoInicial + deltaTotal) % 360;
                resolve();
              }
            };
            requestAnimationFrame(executarAnimacao);
          });

          // Pequena pausa adicional para visualização do resultado
          await new Promise(resolve => setTimeout(resolve, 100));

          // Atualizar todos os contadores
          const cntSaldo = document.getElementById('contadorRoleta');
          if (cntSaldo) cntSaldo.textContent = `Giros: ${saldoAtual}/${totalComprado}`;
          const span = document.getElementById('spanGirosDisponiveis');
          if (span) span.textContent = `${saldoAtual}/${totalComprado}`;

          // Adicionar prêmio se ganhou (e registrar no backend)
          if (ganhou) {
            // Apenas registra; o chip será adicionado se o backend confirmar (prize_awarded=true)
            registrarPremio('roleta', nomePremioSorteado);
          }

          // Adicionar à lista de resultados
          if (lista) {
            const r = document.createElement('div');
            r.className = ganhou ? 'text-green-600 font-semibold' : 'text-purple-600';
            r.textContent = ganhou ? `🏆 ${nomePremioSorteado}` : nomePremioSorteado;
            lista.appendChild(r);
          }

        } catch (error) {
          console.error('Erro ao processar giro:', error);
          break;
        }
      }

      if (btn1) btn1.disabled = false;
      if (btn2) btn2.disabled = false;

      // Verificar se esgotou as chances
      if (saldoAtual <= 0) {
        setTimeout(() => {
          abrirModalChancesAcabaram('roleta');
        }, 1000);
      }
    }

    // Funções para a Raspadinha
    function iniciarRaspadinha() {
      // Buscar itens da raspadinha salvos na campanha e saldo do pedido
      fetch('get_itens_jogo_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&tipo=raspadinha')
        .then(response => response.json())
        .then(data => {
          const msgsDerrotaFixas = [
            'Tente novamente!',
            'Quase lá!',
            'Faltou pouco!',
            'Continue tentando!'
          ];
          const itensCampanha = Array.isArray(data.itens) ? data.itens : [];
          // Conta apenas os prêmios disponíveis (status disponivel + quantidade>0)
          const qtdPremiosDisponiveis = itensCampanha.filter(i =>
            i.status === 'disponivel' && Number(i.quantidade) > 0
          ).length;
          const msgs = [];
          for (let i = 0; i < qtdPremiosDisponiveis; i++) {
            msgs.push({ nome: msgsDerrotaFixas[i % msgsDerrotaFixas.length], status: 'disponivel', _tipo: 'derrota' });
          }
          itensRaspadinha = [...itensCampanha.map(i => ({ ...i, _tipo: 'premio' })), ...msgs];
          const cnt = document.getElementById('contadorRaspadinha');
          if (cnt) {
            const comprados = Number(data.comprados || 0);
            const saldo = Number(data.saldo || 0);
            saldoRaspadinhaAtual = saldo;
            cnt.textContent = `Raspadinhas: ${saldo}/${comprados}`;
            const tituloCnt = document.getElementById('contadorRaspadinhaTitulo');
            if (tituloCnt) tituloCnt.textContent = `Raspadinhas: ${saldo}/${comprados}`;
            const spanCard = document.getElementById('spanRaspadinhasDisponiveis');
            if (spanCard) spanCard.textContent = `Raspadinhas: ${saldo}/${comprados}`;

            // Verificar se há saldo disponível
            if (saldo <= 0) {
              // Sem saldo já de início
              abrirModalChancesAcabaram('raspadinha');
              return; // não abre o modal do jogo
            }
          }
          document.getElementById('modalRaspadinha').classList.remove('hidden');

          // Garantir que os botões estejam no estado inicial
          const botoesNormais = document.querySelector('#modalRaspadinha .flex.items-center.justify-center.gap-2.mb-2:not(#botoesProximaRaspadinha)');
          const botoesProxima = document.getElementById('botoesProximaRaspadinha');

          if (botoesProxima) botoesProxima.classList.add('hidden');
          if (botoesNormais) botoesNormais.style.display = 'flex';

          // limpa mensagem/efeitos de rodada anterior
          const badgeOpen = document.getElementById('resultadoRaspadinhaBadge');
          if (badgeOpen) { badgeOpen.classList.remove('show'); badgeOpen.innerHTML = ''; badgeOpen.style.display = 'none'; }
          const hostOpen = document.getElementById('raspadinhaContainer');
          if (hostOpen) hostOpen.querySelectorAll('.confetti').forEach(n => n.remove());
          raspadinhaRaspada = false;
          raspadinhaConsumida = false;
          raspadinhaItemSelecionado = null;
          desenharRaspadinha();
        })
        .catch(error => console.error('Erro ao carregar itens da raspadinha:', error));
    }

    function fecharModalRaspadinha() {
      // Resetar botões para estado inicial
      const botoesNormais = document.querySelector('#modalRaspadinha .flex.items-center.justify-center.gap-2.mb-2:not(#botoesProximaRaspadinha)');
      const botoesProxima = document.getElementById('botoesProximaRaspadinha');

      if (botoesProxima) botoesProxima.classList.add('hidden');
      if (botoesNormais) botoesNormais.style.display = 'flex';

      document.getElementById('modalRaspadinha').classList.add('hidden');
      const badge = document.getElementById('resultadoRaspadinhaBadge');
      if (badge) { badge.classList.remove('show'); badge.innerHTML = ''; badge.removeAttribute('style'); }
      const host = document.getElementById('raspadinhaContainer');
      if (host) host.querySelectorAll('.confetti').forEach(n => n.remove());
    }

  async function desenharRaspadinha() {
      const canvas = document.getElementById('raspadinhaCanvas');
      const ctx = canvas.getContext('2d');

      // Limpar e base
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      const { width, height } = canvas;

      const itensDisponiveis = (Array.isArray(itensRaspadinha) ? itensRaspadinha : []).filter(i =>
        i.status === 'disponivel' && Number(i.quantidade) > 0
      );

      // Verifica regra de 10% para liberar prêmio
      let totalNumeros = 0, vendidos = 0, premiosDistribuidosRasp = 0;
      try {
        const info = await fetch(`relatorio_quantidades_jogos.php?campanha_id=${campanhaId}`).then(r => r.json());
        if (info && typeof info.total !== 'undefined') {
          totalNumeros = Number(info.total || 0);
          vendidos = Number(info.pagos || 0);
          premiosDistribuidosRasp = Number(info.premios_raspadinha || 0);
        }
      } catch (e) { /* ignore */ }
      const maxPremiosPermitidos = totalNumeros > 0 ? Math.floor((vendidos / totalNumeros) * 10) : 0;
      const podeGanharPremio = (premiosDistribuidosRasp < maxPremiosPermitidos) && itensDisponiveis.length > 0 && saldoRaspadinhaAtual > 0;

      // Se não pode ganhar agora, sempre derrota
      if (!podeGanharPremio) {
        const derrotas = ['Não foi dessa vez!', 'Tente novamente!', 'Quase lá!'];
        const msg = derrotas[Math.floor(Math.random() * derrotas.length)];
        raspadinhaItemSelecionado = { nome: msg, status: 'bloqueado', _tipo: 'derrota' };
      } else {
        raspadinhaItemSelecionado = itensDisponiveis[Math.floor(Math.random() * itensDisponiveis.length)];
      }

      // Fundo laranja com interrogações (não revela o nome até raspar)
      const bg = ctx.createLinearGradient(0, 0, 0, height);
      bg.addColorStop(0, '#fcd34d');
      bg.addColorStop(1, '#fb923c');
      ctx.fillStyle = bg;
      ctx.fillRect(0, 0, width, height);
      ctx.save();
      ctx.globalAlpha = 0.25;
      ctx.fillStyle = '#1f2937';
      ctx.font = 'bold 48px Arial';
      for (let i = 0; i < 24; i++) {
        const rx = Math.random() * width;
        const ry = Math.random() * height;
        ctx.save();
        ctx.translate(rx, ry);
        ctx.rotate((Math.random() - 0.5) * 0.8);
        ctx.fillText('?', 0, 0);
        ctx.restore();
      }
      ctx.restore();

      // Camada raspável (prata)
      const prata = ctx.createLinearGradient(0, 0, width, height);
      prata.addColorStop(0, '#bfbfbf');
      prata.addColorStop(1, '#9e9e9e');
      ctx.fillStyle = prata;
      ctx.fillRect(0, 0, width, height);

      // Textura sutil sobre a prata (listras) – mais leve para facilitar
      ctx.globalAlpha = 0.06; ctx.fillStyle = '#ffffff';
      for (let x = -height; x < width + height; x += 14) {
        ctx.save();
        ctx.translate(x, 0); ctx.rotate(-Math.PI / 7);
        ctx.fillRect(0, 0, 6, height * 2);
        ctx.restore();
      }
      ctx.globalAlpha = 1;

      ctx.fillStyle = 'rgba(255,255,255,0.75)';
      ctx.font = '600 14px Arial';
      ctx.fillText('Raspe para revelar', width / 2, height - 12);

      let raspando = false;
      const start = () => { if (!raspadinhaRaspada) raspando = true; };
      const stop = () => { raspando = false; };
      const scratch = (x, y, r = 24) => {
        ctx.globalCompositeOperation = 'destination-out';
        ctx.beginPath(); ctx.arc(x, y, r, 0, 2 * Math.PI); ctx.fill();
        ctx.globalCompositeOperation = 'source-over';
      };
      const getPos = (e) => {
        const rect = canvas.getBoundingClientRect();
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
        return { x: clientX - rect.left, y: clientY - rect.top };
      };

      canvas.onmousedown = (e) => { start(); const p = getPos(e); scratch(p.x, p.y); };
      canvas.onmouseup = stop;
      canvas.onmouseleave = stop;
      // Só raspa enquanto o botão estiver pressionado
      canvas.onmousemove = (e) => {
        if (!raspando) return;
        const p = getPos(e);
        scratch(p.x, p.y);
        verificarRevelacao();
      };
      canvas.ontouchstart = (e) => {
        e.preventDefault();
        start();
        const p = getPos(e);
        scratch(p.x, p.y);
      };
      canvas.ontouchend = (e) => {
        e.preventDefault();
        stop();
      };
      canvas.ontouchmove = (e) => {
        e.preventDefault();
        if (!raspando) return;
        const p = getPos(e);
        scratch(p.x, p.y);
        verificarRevelacao();
      };

      function verificarRevelacao() {
        if (raspadinhaRaspada) return;
        const sample = ctx.getImageData(0, 0, width, height).data;
        let transparent = 0;
        for (let i = 3; i < sample.length; i += 24) { if (sample[i] === 0) transparent++; }
        const perc = transparent / (sample.length / 24);
        if (perc > 0.28) finalizarRaspadinha();
      }

      function finalizarRaspadinha() {
        raspadinhaRaspada = true;
        setTimeout(() => {
          const ganhou = raspadinhaItemSelecionado._tipo === 'premio';
          const badge = document.getElementById('resultadoRaspadinhaBadge');
          if (badge) {
            // garante que nenhum display inline esconda a animação
            badge.style.removeProperty('display');
            badge.className = 'rasp-result ' + (ganhou ? 'rasp-win' : 'rasp-lose') + ' show';
            badge.innerHTML = ganhou
              ? `<span class="emoji">🎉</span><span class="t">${raspadinhaItemSelecionado.nome}</span><div class="s">Resgate seu prêmio abaixo</div>`
              : `<span class="emoji">😕</span><span class="t">${raspadinhaItemSelecionado.nome}</span><div class="s">Mais sorte no próximo giro</div>`;

            // confetes rápidos quando ganha
            if (ganhou) {
              const host = badge.parentElement || document.getElementById('raspadinhaContainer');
              for (let i = 0; i < 14; i++) {
                const c = document.createElement('div');
                c.className = 'confetti';
                const ang = (Math.PI * 2 * i) / 14;
                c.style.setProperty('--tx', `${Math.cos(ang) * (40 + Math.random() * 40)}px`);
                c.style.setProperty('--ty', `${Math.sin(ang) * (40 + Math.random() * 40)}px`);
                c.style.setProperty('--r', `${Math.round(Math.random() * 540)}deg`);
                c.style.setProperty('--d', `${i * 20}ms`);
                c.style.setProperty('--c', ['#f59e0b', '#16a34a', '#3b82f6', '#ef4444', '#eab308'][i % 5]);
                host.appendChild(c);
                setTimeout(() => c.remove(), 1200);
              }
            }
          }
          // Só consome raspadinha se ainda há saldo disponível
          if (!raspadinhaConsumida && saldoRaspadinhaAtual > 0) {
            raspadinhaConsumida = true;
            const formData = new FormData();
            formData.append('pedido_id', '<?php echo $pedido[0]['id']; ?>');
            formData.append('tipo', 'raspadinha');
            formData.append('token', tokenPedido);
            fetch('consumir_jogo.php', { method: 'POST', body: formData })
              .then(r => r.json())
              .then(res => {
                if (!res.success) console.warn('Falha ao consumir raspadinha:', res.message);
                const cnt = document.getElementById('contadorRaspadinha');
                if (cnt && typeof res.restantes !== 'undefined') {
                  const total = (Number(cnt.textContent.split('/')[1]) || 0);
                  cnt.textContent = `Raspadinhas: ${res.restantes}/${total}`;
                  const span = document.getElementById('spanRaspadinhasDisponiveis');
                  if (span) span.textContent = `${res.restantes}/${total}`;
                  const tituloCnt = document.getElementById('contadorRaspadinhaTitulo');
                  if (tituloCnt) tituloCnt.textContent = `Raspadinhas: ${res.restantes}/${total}`;

                  // Atualizar saldo atual
                  saldoRaspadinhaAtual = Number(res.restantes);

                  if (Number(res.restantes) <= 0) {
                    abrirModalChancesAcabaram('raspadinha');
                  } else {
                    // Se ainda há raspadinhas, mostra imediatamente as opções
                    mostrarOpcoesProximaRaspadinha();
                  }
                }
              })
              .catch(err => console.error('Erro ao consumir raspadinha:', err));

            // Registrar resultado conforme ganho/derrota
            if (ganhou) {
              registrarPremio('raspadinha', raspadinhaItemSelecionado.nome);
            } else {
              const fd2 = new FormData();
              fd2.append('pedido_id', '<?php echo $pedido[0]['id']; ?>');
              fd2.append('tipo', 'raspadinha');
              fd2.append('token', tokenPedido);
              fd2.append('resultado', JSON.stringify({ tipo: 'derrota', nome: raspadinhaItemSelecionado.nome }));
              fetch('registrar_resultado_jogo.php', { method: 'POST', body: fd2 }).catch(() => { });
            }
          }
        }, 300);
      }
    }

    function rasparCartela() {
      if (raspadinhaRaspada) return;
      const canvas = document.getElementById('raspadinhaCanvas');
      const ctx = canvas.getContext('2d');
      const passos = 40;
      for (let i = 0; i < passos; i++) {
        setTimeout(() => {
          const t = i / (passos - 1);
          const x = 16 + t * (canvas.width - 32);
          const y = canvas.height * (0.25 + 0.5 * (1 - t));
          ctx.globalCompositeOperation = 'destination-out';
          ctx.beginPath(); ctx.arc(x, y, 32, 0, 2 * Math.PI); ctx.fill();
          ctx.globalCompositeOperation = 'source-over';
        }, i * 28);
      }
    }

    // Mostra os botões para continuar ou finalizar após uma raspadinha
    function mostrarOpcoesProximaRaspadinha() {
      // Esconder botões normais e mostrar botões de opção
      const botoesNormais = document.querySelector('#modalRaspadinha .flex.items-center.justify-center.gap-2.mb-2:not(#botoesProximaRaspadinha)');
      const botoesProxima = document.getElementById('botoesProximaRaspadinha');

      if (botoesNormais) botoesNormais.style.display = 'none';
      if (botoesProxima) botoesProxima.classList.remove('hidden');
    }

    // Inicia uma nova raspadinha sem fechar o modal
    function proximaRaspadinha() {
      // Esconder botões de opção e mostrar botões normais
      const botoesNormais = document.querySelector('#modalRaspadinha .flex.items-center.justify-center.gap-2.mb-2:not(#botoesProximaRaspadinha)');
      const botoesProxima = document.getElementById('botoesProximaRaspadinha');

      if (botoesProxima) botoesProxima.classList.add('hidden');
      if (botoesNormais) botoesNormais.style.display = 'flex';

      // Limpar resultado anterior
      const badge = document.getElementById('resultadoRaspadinhaBadge');
      if (badge) {
        badge.classList.remove('show');
        badge.innerHTML = '';
        badge.style.display = 'none';
      }

      // Limpar confetes
      const host = document.getElementById('raspadinhaContainer');
      if (host) host.querySelectorAll('.confetti').forEach(n => n.remove());

      // Resetar estado
      raspadinhaRaspada = false;
      raspadinhaConsumida = false;
      raspadinhaItemSelecionado = null;

      // Desenhar nova raspadinha
      desenharRaspadinha();
    }

    // Raspar todas as raspadinhas restantes em sequência com lista de resultados
    async function rasparTodasRaspadinhas() {
      // Esconder botões de opção e mostrar botões normais
      const botoesNormais = document.querySelector('#modalRaspadinha .flex.items-center.justify-center.gap-2.mb-2:not(#botoesProximaRaspadinha)');
      const botoesProxima = document.getElementById('botoesProximaRaspadinha');
      if (botoesProxima) botoesProxima.classList.add('hidden');
      if (botoesNormais) botoesNormais.style.display = 'flex';

      // Buscar saldo atual do servidor em tempo real
      const dadosAtuais = await fetch('get_itens_jogo_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&tipo=raspadinha').then(r => r.json()).catch(() => null);
      if (!dadosAtuais) {
        alert('Erro ao verificar saldo de raspadinhas');
        return;
      }

      let saldoAtual = Number(dadosAtuais.saldo || 0);
      const totalComprado = Number(dadosAtuais.comprados || 0);
      if (saldoAtual <= 0) {
        abrirModalChancesAcabaram('raspadinha');
        return;
      }

      const lista = document.getElementById('loteResultadosRasp');
      if (lista) {
        lista.innerHTML = '';
        lista.classList.remove('hidden');
      }

      const btn = document.getElementById('btnRasparTodas');
      if (btn) btn.disabled = true;

      // Raspar uma por vez até esgotar o saldo
      while (saldoAtual > 0) {
        try {
          // Buscar itens disponíveis para esta raspadinha
          const dadosItens = await fetch('get_itens_jogo_pedido.php?pedido_id=<?php echo $pedido[0]['id']; ?>&tipo=raspadinha').then(r => r.json());
          const itensCamp = Array.isArray(dadosItens.itens) ? dadosItens.itens : [];
          const itensDisponiveis = itensCamp.filter(i => i.status === 'disponivel' && Number(i.quantidade) > 0);

          // Verifica regra de 10% a cada iteração
          let totalNumeros = 0, vendidos = 0, premiosDistribuidosRasp = 0;
          try {
            const info = await fetch(`relatorio_quantidades_jogos.php?campanha_id=${campanhaId}`).then(r => r.json());
            if (info && typeof info.total !== 'undefined') {
              totalNumeros = Number(info.total || 0);
              vendidos = Number(info.pagos || 0);
              premiosDistribuidosRasp = Number(info.premios_raspadinha || 0);
            }
          } catch (e) { /* ignore */ }
          const maxPremiosPermitidos = totalNumeros > 0 ? Math.floor((vendidos / totalNumeros) * 10) : 0;
          const podeGanharPremio = (premiosDistribuidosRasp < maxPremiosPermitidos) && itensDisponiveis.length > 0;

          // Criar universo de possibilidades (somente derrotas se não puder ganhar)
          const derrotas = Array.from({ length: Math.max(1, itensDisponiveis.length) }, (_, k) => ({
            nome: ['Tente novamente!', 'Quase lá!', 'Faltou pouco!'][k % 3],
            _tipo: 'derrota',
            status: 'disponivel'
          }));
          const universo = podeGanharPremio
            ? [...itensDisponiveis.map(i => ({ ...i, _tipo: 'premio' })), ...derrotas]
            : derrotas;

          if (universo.length === 0) break;

          // Selecionar resultado aleatório
          const itemSelecionado = universo[Math.floor(Math.random() * universo.length)];
          const ganhou = itemSelecionado._tipo === 'premio';

          // Consumir crédito no servidor
          const fdConsumir = new FormData();
          fdConsumir.append('pedido_id', '<?php echo $pedido[0]['id']; ?>');
          fdConsumir.append('tipo', 'raspadinha');
          fdConsumir.append('token', tokenPedido);

          const resConsumir = await fetch('consumir_jogo.php', { method: 'POST', body: fdConsumir }).then(r => r.json()).catch(() => null);
          if (!resConsumir || resConsumir.success === false || typeof resConsumir.restantes === 'undefined') {
            alert('Falha ao consumir raspadinha (' + (resConsumir && resConsumir.message ? resConsumir.message : '1') + ')');
            break;
          }
          saldoAtual = Number(resConsumir.restantes);

          // Atualizar todos os contadores
          const cnt = document.getElementById('contadorRaspadinha');
          if (cnt) cnt.textContent = `Raspadinhas: ${saldoAtual}/${totalComprado}`;
          const span = document.getElementById('spanRaspadinhasDisponiveis');
          if (span) span.textContent = `${saldoAtual}/${totalComprado}`;
          const tituloCnt = document.getElementById('contadorRaspadinhaTitulo');
          if (tituloCnt) tituloCnt.textContent = `${saldoAtual}/${totalComprado}`;

          // Registrar resultado (usa função padronizada para respeitar regra no backend)
          if (ganhou) {
            await registrarPremio('raspadinha', itemSelecionado.nome);
          } else {
            const fdRegistrar = new FormData();
            fdRegistrar.append('pedido_id', '<?php echo $pedido[0]['id']; ?>');
            fdRegistrar.append('tipo', 'raspadinha');
            fdRegistrar.append('token', tokenPedido);
            fdRegistrar.append('resultado', JSON.stringify({ tipo: 'derrota', nome: itemSelecionado.nome }));
            await fetch('registrar_resultado_jogo.php', { method: 'POST', body: fdRegistrar });
          }

          // Adicionar à lista de resultados
          if (lista) {
            const r = document.createElement('div');
            r.className = ganhou ? 'text-green-600 font-semibold' : 'text-purple-600';
            r.textContent = ganhou ? `🏆 ${itemSelecionado.nome}` : itemSelecionado.nome;
            lista.appendChild(r);
          }

          // Pequena pausa para visualização
          await new Promise(resolve => setTimeout(resolve, 300));

        } catch (error) {
          console.error('Erro ao processar raspadinha:', error);
          break;
        }
      }

      if (btn) btn.disabled = false;

      // Verificar se esgotou as chances
      if (saldoAtual <= 0) {
        setTimeout(() => {
          abrirModalChancesAcabaram('raspadinha');
        }, 1000);
      }
    }

    // Box/Modal de Prêmios
    function abrirModalPremio(nomePremio, idx) {
      const modal = document.getElementById('modalPremio');
      const txt = document.getElementById('textoPremio');
      const link = document.getElementById('linkRetirarPremio');
      txt.innerHTML = `🎉 Você ganhou <strong>${nomePremio}</strong>! 🎉`;
      // Usa link de fale conosco configurado
      link.href = '<?php echo isset($config['link_fale_conosco']) ? $config['link_fale_conosco'] : '#'; ?>';
      // Ao clicar em retirar, marcar como resgatado e atualizar o chip
      link.onclick = (e) => {
        // mantém comportamento normal de abrir link em nova aba
        setTimeout(() => {
          const fd = new FormData();
          fd.append('pedido_id', '<?php echo $pedido[0]['id']; ?>');
          fd.append('token', tokenPedido);
          fd.append('nome', nomePremio);
          fetch('resgatar_premio_jogo.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(() => {
              // Atualiza apenas o primeiro chip não resgatado com este nome
              const chips = document.querySelectorAll('#listaPremios .premio-chip');
              let encontrou = false;
              chips.forEach(ch => {
                if (!encontrou && ch.getAttribute('data-nome') === nomePremio && ch.getAttribute('data-resgatado') === '0') {
                  let badge = ch.querySelector('.status-resgatado');
                  if (badge) { 
                    badge.classList.remove('hidden'); 
                    ch.setAttribute('data-resgatado', '1');
                    encontrou = true;
                  }
                }
              });
            })
            .catch(() => { });
        }, 100);
      };
      modal.classList.remove('hidden');
    }
    function fecharModalPremio() {
      document.getElementById('modalPremio').classList.add('hidden');
    }

    // Modal de chances esgotadas
    function abrirModalChancesAcabaram(tipo) {
      // Fecha outros modais antes de abrir o modal de chances esgotadas
      document.getElementById('modalRaspadinha').classList.add('hidden');
      document.getElementById('modalRoleta').classList.add('hidden');

      const modal = document.getElementById('modalChancesAcabaram');
      const txt = document.getElementById('textoChancesAcabaram');
      const link = document.getElementById('linkIrCompra');
      const jogo = (tipo === 'roleta') ? 'Giros da Roleta' : 'Raspadinhas';
      txt.textContent = `Suas chances de ${jogo} acabaram.`;
      const url = `campanha.php?id=${campanhaId}#formComprar`;
      link.href = url;
      modal.classList.remove('hidden');

      // Sem redirecionamento automático. Usuário deve clicar no botão.
    }
    function fecharModalChancesAcabaram() {
      document.getElementById('modalChancesAcabaram').classList.add('hidden');
    }
  </script>

  <?php require_once('footer.php'); ?>

</body>

</html>
