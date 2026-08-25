<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="UTF-8">

  <script src="https://cdn.utmify.com.br/scripts/utms/latest.js" data-utmify-prevent-xcod-sck data-utmify-prevent-subids
    async defer>
    </script>
  <script> window.pixelId = "----"; var a = document.createElement("script"); a.setAttribute("async", ""); a.setAttribute("defer", ""); a.setAttribute("src", "https://cdn.utmify.com.br/scripts/pixel/pixel.js"); document.head.appendChild(a); </script>
  <meta name="viewport"
    content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

  <!-- CSS personalizado para evitar problemas com botões durante loading -->
  <style>
    /* Previne alteração de tamanho dos botões durante loading */
    button.loading-fixed-size {
      box-sizing: border-box !important;
      overflow: hidden !important;
      white-space: nowrap !important;
      text-overflow: ellipsis !important;
    }

    /* Garante que o container do botão não expanda */
    .btn-container {
      display: inline-block;
      overflow: hidden;
    }

    /* CSS específico para proteger os preços dos pacotes promocionais */
    .pacote-preco-original {
      text-decoration: line-through !important;
      color: #ef4444 !important;
      font-size: 0.875rem !important;
      margin-bottom: 0.25rem !important;
    }

    .pacote-preco-promocional {
      color: #cc007b !important;
      font-weight: bold !important;
      font-size: 1.25rem !important;
    }

    /* Garante que os estilos não sejam sobrescritos por JavaScript */
    .pacote-preco-original,
    .pacote-preco-promocional {
      pointer-events: none !important;
    }
  </style>

  <script src="teste.js"></script>
  <?php
  require_once('header.php');
  require_once('functions/functions_pedidos.php');
  require_once('functions/functions_clientes.php');
  require_once('functions/functions_sistema.php');
  $t_total = marcar_tempo('campanha.php_inicio');
  $config = listaInformacoes($conn);
  $campos_obrigatorios = explode(',', $config['campos_obrigatorios']);
  $id = isset($_REQUEST['id']) ? $_REQUEST['id'] : 0;
  $t = marcar_tempo('listaCampanhas');
  $campanhas = listaCampanhas($conn, $id, NULL, NULL);
  marcar_tempo('listaCampanhas', $t);

  // Verificar se a campanha existe
  if (empty($campanhas)) {
    echo "<div class='container mx-auto p-4'><h1 class='text-2xl text-center'>Campanha não encontrada!</h1></div>";
    exit;
  }

  // Preview ao vivo do painel (campanha_novo*.php): sobrepõe dados ainda não
  // salvos vindos da sessão, só quando ?preview=1 E a sessão é de admin.
  // Não afeta nenhum visitante normal em nenhuma hipótese.
  if (($_GET['preview'] ?? '') === '1' && ($_SESSION['usuario']['usuario_tipo'] ?? null) == 1) {
    $chave_preview = 'preview_campanha_' . $_SESSION['usuario']['usuario_id'] . '_' . $id;
    if (!empty($_SESSION[$chave_preview]) && is_array($_SESSION[$chave_preview])) {
      $campanhas[0] = array_merge($campanhas[0], $_SESSION[$chave_preview]);
    }
  }

  // Busca apenas alguns números disponíveis para exibição (não todos)
  $t2 = marcar_tempo('obterNumerosDisponiveis');
  $numeros_disponiveis = obterNumerosDisponiveis($conn, $id, 50);
  marcar_tempo('obterNumerosDisponiveis', $t2);
  if (function_exists('registrar_debug') && debug_esta_ativo()) { registrar_debug('obterNumerosDisponiveis_qtd=' . count($numeros_disponiveis)); }
  $t3 = marcar_tempo('obterLarguraCotaPorCampanha');
  $largura_cota = obterLarguraCotaPorCampanha($conn, $id);
  marcar_tempo('obterLarguraCotaPorCampanha', $t3);

  if ($campanhas[0]['cotas_premiadas'])
    $cotas_premiadas = explode(',', $campanhas[0]['cotas_premiadas']);
  else
    $cotas_premiadas = [];


  // print_r($campanhas[0]);
  
  // if ($campanhas[0]['status_cotas_premiadas'] == 'bloqueado')
  //     $reais_numeros_disponiveis = array_values(array_diff($numeros_disponiveis, $cotas_premiadas));
  // else
  //   $reais_numeros_disponiveis =  $numeros_disponiveis;
  
  ?>

  <!-- Script de inicialização para garantir que as funções estejam disponíveis -->
  <script>
    // Funções serão definidas após as variáveis globais

    // Função alterarQuantidade - versão inicial
    function alterarQuantidade(qtd, adicionar = false) {
      const precoUnitario = precoBase;

      let novaQuantidade;
      if (adicionar) {
        const quantidadeAtual = parseInt(document.getElementById('quantidade_barra').value || compraMinima);
        novaQuantidade = quantidadeAtual + qtd;
      } else {
        novaQuantidade = qtd;
      }


      if (novaQuantidade < compraMinima) novaQuantidade = compraMinima;
      if (novaQuantidade > compraMaxima) novaQuantidade = compraMaxima;

      const valorTotal = precoUnitario * novaQuantidade;

      // Atualizar todos os campos de quantidade
      const inputQtdBarra = document.getElementById('quantidade_barra');
      const inputQtd = document.getElementById('quantidade');
      const inputValor = document.getElementById('valor_total');
      const btnComprar = document.getElementById('btnComprar');
      const btnPreco = document.getElementById('btnPreco');

      if (inputQtdBarra) inputQtdBarra.value = novaQuantidade;
      if (inputQtd) inputQtd.value = novaQuantidade;
      if (inputValor) inputValor.value = valorTotal;

      // Atualizar botão de comprar - priorizar btnPreco para layout 3
      if (btnPreco) {
        btnPreco.textContent = 'R$ ' + valorTotal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      } else if (btnComprar) {
        // Fallback para outros layouts
        btnComprar.innerHTML = 'Comprar por R$ ' + valorTotal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      }

      // Atualizar slider se existir (Layout 2)
      const slider = document.getElementById('quantidade_slider');
      if (slider) {
        // Garantir que o valor do slider esteja sincronizado
        slider.value = novaQuantidade;
        // Atualizar track do slider
        const min = parseInt(slider.min, 10);
        const max = parseInt(slider.max, 10);
        const fill = ((novaQuantidade - min) * 100) / (max - min);
        slider.style.setProperty('--_fill', fill + '%');

        // Verificar se os valores min/max do slider estão corretos
        if (parseInt(slider.min) !== compraMinima) {
          slider.min = compraMinima;
        }
        if (parseInt(slider.max) !== compraMaxima) {
          slider.max = compraMaxima;
        }
      }

      // Mostrar/ocultar mensagem de máximo
      const mensagemMaximo = document.querySelector('.alerta_max');
      const msgMaximoLayout2 = document.getElementById('msgMaximoLayout2');

      if (mensagemMaximo) {
        mensagemMaximo.style.display = novaQuantidade >= compraMaxima ? 'block' : 'none';
      }
      if (msgMaximoLayout2) {
        msgMaximoLayout2.style.display = novaQuantidade >= compraMaxima ? 'block' : 'none';
      }

      // Atualizar campo de cotas no Layout 2
      const infoCotasLayout2 = document.getElementById('infoCotasLayout2');
      if (infoCotasLayout2) {
        infoCotasLayout2.textContent = novaQuantidade;
      }
    }

    // Função quantidadeRapida - versão inicial
    function quantidadeRapida(quantidade) {
      const precoUnitario = precoBase;

      let novaQuantidade = parseInt(quantidade);
      if (novaQuantidade < compraMinima) novaQuantidade = compraMinima;
      if (novaQuantidade > compraMaxima) novaQuantidade = compraMaxima;

      const valorTotal = precoUnitario * novaQuantidade;

      // Atualizar todos os campos de quantidade
      const inputQtdBarra = document.getElementById('quantidade_barra');
      const inputQtd = document.getElementById('quantidade');
      const inputValor = document.getElementById('valor_total');
      const btnComprar = document.getElementById('btnComprar');
      const btnPreco = document.getElementById('btnPreco');

      if (inputQtdBarra) inputQtdBarra.value = novaQuantidade;
      if (inputQtd) inputQtd.value = novaQuantidade;
      if (inputValor) inputValor.value = valorTotal;

      // Atualizar botão de comprar - priorizar btnPreco para layout 3
      if (btnPreco) {
        btnPreco.textContent = 'R$ ' + valorTotal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      } else if (btnComprar) {
        // Fallback para outros layouts
        btnComprar.innerHTML = 'Comprar por R$ ' + valorTotal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      }

      // Atualizar slider se existir (Layout 2)
      const slider = document.getElementById('quantidade_slider');
      if (slider) {
        slider.value = novaQuantidade;
        // Atualizar track do slider
        const min = parseInt(slider.min, 10);
        const max = parseInt(slider.max, 10);
        const fill = ((novaQuantidade - min) * 100) / (max - min);
        slider.style.setProperty('--_fill', fill + '%');
      }

      // Mostrar/ocultar mensagem de máximo
      const mensagemMaximo = document.querySelector('.alerta_max');
      const msgMaximoLayout2 = document.getElementById('msgMaximoLayout2');

      if (mensagemMaximo) {
        mensagemMaximo.style.display = novaQuantidade >= compraMaxima ? 'block' : 'none';
      }
      if (msgMaximoLayout2) {
        msgMaximoLayout2.style.display = novaQuantidade >= compraMaxima ? 'block' : 'none';
      }

      // Atualizar campo de cotas no Layout 2
      const infoCotasLayout2 = document.getElementById('infoCotasLayout2');
      if (infoCotasLayout2) {
        infoCotasLayout2.textContent = novaQuantidade;
      }

      // Adicionar efeito visual ao botão clicado
      const botoes = document.querySelectorAll('.quantidade-rapida-btn');
      if (botoes.length > 0) {
        botoes.forEach(btn => {
          btn.classList.remove('bg-green-500', 'text-white', 'border-green-500', 'active');
          btn.classList.add('bg-gray-100', 'dark:bg-[#3F3F46]', 'text-gray-700', 'dark:text-gray-300');
        });

        const botaoClicado = event.target;
        if (botaoClicado) {
          botaoClicado.classList.remove('bg-gray-100', 'dark:bg-[#3F3F46]', 'text-gray-700', 'dark:text-gray-300');
          botaoClicado.classList.add('bg-green-500', 'text-white', 'border-green-500', 'active');
        }
      }
    }

    // Função alterarQuantidadePromocional - versão inicial
    function alterarQuantidadePromocional(qtd, precoPacote, adicionar = false, beneficioTipo = '', beneficioQuantidade = 0) {

      let novaQuantidade;
      if (adicionar) {
        const quantidadeAtual = parseInt(document.getElementById('quantidade_barra').value || '0', 10);
        novaQuantidade = quantidadeAtual + qtd;
      } else {
        novaQuantidade = qtd;
      }

      if (novaQuantidade < compraMinima) novaQuantidade = compraMinima;
      if (novaQuantidade > compraMaxima) novaQuantidade = compraMaxima;

      // Atualiza campos básicos
      const inputQtdBarra = document.getElementById('quantidade_barra');
      const inputQtd = document.getElementById('quantidade');
      const inputValor = document.getElementById('valor_total');
      const btnComprar = document.getElementById('btnComprar');
      const btnPreco = document.getElementById('btnPreco');

      if (inputQtdBarra) inputQtdBarra.value = novaQuantidade;
      if (inputQtd) inputQtd.value = novaQuantidade;
      if (inputValor) inputValor.value = precoPacote;

      // Atualizar botão de comprar - priorizar btnPreco para layout 3
      if (btnPreco) {
        btnPreco.textContent = 'R$ ' + Number(precoPacote).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      } else if (btnComprar) {
        // Fallback para outros layouts
        btnComprar.innerHTML = 'Comprar por R$ ' + Number(precoPacote).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      }

      // Atualizar slider se existir (Layout 2)
      const slider = document.getElementById('quantidade_slider');
      if (slider) {
        slider.value = novaQuantidade;
        // Atualizar track do slider
        const min = parseInt(slider.min, 10);
        const max = parseInt(slider.max, 10);
        const fill = ((novaQuantidade - min) * 100) / (max - min);
        slider.style.setProperty('--_fill', fill + '%');
      }

      // Garante inputs de benefício que o backend espera
      let girosInput = document.getElementById('quantidade_giros_roleta');
      if (!girosInput) {
        girosInput = document.createElement('input');
        girosInput.type = 'hidden';
        girosInput.id = 'quantidade_giros_roleta';
        girosInput.name = 'quantidade_giros_roleta';
        const formComprar = document.getElementById('formComprar');
        if (formComprar) formComprar.appendChild(girosInput);
      }
      let raspadinhasInput = document.getElementById('quantidade_raspadinhas');
      if (!raspadinhasInput) {
        raspadinhasInput = document.createElement('input');
        raspadinhasInput.type = 'hidden';
        raspadinhasInput.id = 'quantidade_raspadinhas';
        raspadinhasInput.name = 'quantidade_raspadinhas';
        const formComprar = document.getElementById('formComprar');
        if (formComprar) formComprar.appendChild(raspadinhasInput);
      }

      // Zera ambos e aplica somente o benefício do pacote
      girosInput.value = 0;
      raspadinhasInput.value = 0;
      const qtdBeneficio = parseInt(beneficioQuantidade || 0, 10);
      if (beneficioTipo === 'roleta' && qtdBeneficio > 0) {
        girosInput.value = qtdBeneficio;
      } else if (beneficioTipo === 'raspadinha' && qtdBeneficio > 0) {
        raspadinhasInput.value = qtdBeneficio;
      }

      // Mostrar/ocultar mensagem de máximo
      const mensagemMaximo = document.querySelector('.alerta_max');
      const msgMaximoLayout2 = document.getElementById('msgMaximoLayout2');

      if (mensagemMaximo) {
        mensagemMaximo.style.display = novaQuantidade >= compraMaxima ? 'block' : 'none';
      }
      if (msgMaximoLayout2) {
        msgMaximoLayout2.style.display = novaQuantidade >= compraMaxima ? 'block' : 'none';
      }

      // Atualizar campo de cotas no Layout 2
      const infoCotasLayout2 = document.getElementById('infoCotasLayout2');
      if (infoCotasLayout2) {
        infoCotasLayout2.textContent = novaQuantidade;
      }

      // Fluxo: usar verificarLogin que já gerencia o estado de login
      if (typeof verificarLogin === 'function') {
        verificarLogin('comprar');
      }
    }

    // Garantir que as funções estejam disponíveis globalmente
    window.alterarQuantidade = alterarQuantidade;
    window.quantidadeRapida = quantidadeRapida;
    window.alterarQuantidadePromocional = alterarQuantidadePromocional;

    // Garantir que as variáveis estejam disponíveis globalmente
    window.precoBase = precoBase;
    window.compraMinima = compraMinima;
    window.compraMaxima = compraMaxima;
    window.clienteId = clienteId;
  </script>

  <style>
    .carousel {
      position: relative;
      width: 100%;
      height: 300px;
      overflow: hidden;
    }

    .carousel-inner {
      position: relative;
      width: 100%;
      height: 100%;
    }

    .carousel-slide {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      opacity: 0;
      transition: opacity 0.5s ease-in-out;
      display: none;
    }

    .carousel-slide.active {
      opacity: 1;
      display: block;
    }

    .carousel-button {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background: rgba(0, 0, 0, 0.5);
      color: white;
      padding: 1rem;
      cursor: pointer;
      border-radius: 50%;
      z-index: 10;
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .carousel-button:hover {
      background: rgba(0, 0, 0, 0.7);
    }

    .carousel-button.prev {
      left: 1rem;
    }

    .carousel-button.next {
      right: 1rem;
    }

    .carousel-indicators {
      position: absolute;
      bottom: 1rem;
      left: 50%;
      transform: translateX(-50%);
      display: flex;
      gap: 0.5rem;
      z-index: 10;
    }

    .carousel-indicator {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.5);
      cursor: pointer;
      transition: background-color 0.3s ease;
    }

    .carousel-indicator.active {
      background: white;
    }

    /* Adicionando estilos para a barra de progresso animada */
    @keyframes moveStripes {
      0% {
        background-position: 0 0;
      }

      100% {
        background-position: 50px 0;
      }
    }

    .progress-bar-animated {
      position: relative;
      background-image: linear-gradient(45deg,
          rgba(255, 255, 255, 0.15) 25%,
          transparent 25%,
          transparent 50%,
          rgba(255, 255, 255, 0.15) 50%,
          rgba(255, 255, 255, 0.15) 75%,
          transparent 75%,
          transparent);
      background-size: 50px 50px;
      animation: moveStripes 2s linear infinite;
    }

    .img-campanha-16-9 {
      width: 100%;
      aspect-ratio: 16 / 9;
      max-width: 1920px;
      max-height: 1080px;
      object-fit: cover;
      display: block;
      margin: 0 auto;
      background: #222;
    }

    /* Estilos para transições do sistema de login */
    .secao-compra {
      transition: transform 0.5s ease-in-out, opacity 0.5s ease-in-out;
    }

    .secao-compra.slide-out {
      transform: translateX(-50%);
      opacity: 0;
    }

    .login-container {
      transition: transform 0.5s ease-in-out, opacity 0.5s ease-in-out;
      transform: translateX(50%);
      opacity: 0;
    }

    .login-container.slide-in {
      transform: translateX(0);
      opacity: 1;
    }

    .login-container.slide-out {
      transform: translateX(-50%);
      opacity: 0;
    }

    /* Animações para os formulários */
    .form-fade-in {
      animation: fadeIn 0.3s ease-in-out;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(20px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Transições para os formulários */
    #formLoginInline,
    #formCadastroInline {
      transition: opacity 0.2s ease-in-out, transform 0.2s ease-in-out;
    }

    /* Transições para os containers de formulário */
    .bg-white.dark\\:bg-gray-800.rounded-lg.shadow-lg.p-6.mb-6 {
      transition: opacity 0.2s ease-in-out, transform 0.2s ease-in-out;
    }

    /* Estilos para os inputs com ícones */
    .input-with-icon {
      position: relative;
    }

    .input-with-icon input {
      padding-left: 2.5rem;
    }

    .input-with-icon i {
      position: absolute;
      left: 0.75rem;
      top: 50%;
      transform: translateY(-50%);
      color: #6b7280;
      z-index: 10;
    }

    /* Estilos para os botões */
    .btn-primary {
      background: linear-gradient(135deg, #cc007b, #cc007b);
      transition: all 0.3s ease;
    }

    .btn-primary:hover {
      background: linear-gradient(135deg, #cc007b, #cc007b);
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(204, 0, 123, 0.3);
    }

    /* Efeito de borda amarela nos botões de quantidade */
    .borda-animada-amarela {
      transition: box-shadow .12s ease-in-out, outline-color .12s ease-in-out;
    }

    .borda-animada-amarela:hover {
      box-shadow: 0 0 0 3px #FACC15 !important;
      outline: none;
    }

    /* Estilos para o checkbox personalizado */
    .custom-checkbox {
      appearance: none;
      width: 18px;
      height: 18px;
      border: 2px solid #fff;
      border-radius: 3px;
      background: transparent;
      cursor: pointer;
      position: relative;
    }

    .custom-checkbox:checked {
      background: #fff;
    }

    .custom-checkbox:checked::after {
      content: '✓';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      color: #f59e0b;
      font-size: 12px;
      font-weight: bold;
    }

    /* Animação de atenção para a mensagem de erro dos Termos de Uso */
    @keyframes attentionShake {
      0% {
        transform: translateX(0);
      }

      15% {
        transform: translateX(-10px);
      }

      30% {
        transform: translateX(10px);
      }

      45% {
        transform: translateX(-8px);
      }

      60% {
        transform: translateX(8px);
      }

      75% {
        transform: translateX(-4px);
      }

      90% {
        transform: translateX(4px);
      }

      100% {
        transform: translateX(0);
      }
    }

    .attention-shake {
      animation: attentionShake 600ms cubic-bezier(.36, .07, .19, .97) both;
    }
  </style>


  <?php
  // var_dump($_SESSION);die;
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
      fbq('track', 'initiateCheckout');
    </script>

    <noscript>
      <img height="1" width="1" style="display:none"
        src="https://www.facebook.com/tr?id=<?php echo $config['pixel_facebook']; ?>&ev=PageView&noscript=1" />
    </noscript>
    <!-- Fim do Pixel -->
  <?php endif; ?>
</head>
<?php
$id = isset($_REQUEST['id']) ? $_REQUEST['id'] : 0;
$codigo_exclusivo = isset($_REQUEST['cx']) ? $_REQUEST['cx'] : '';
$codigo_afiliado = isset($_REQUEST['ref']) ? $_REQUEST['ref'] : '';
;
$campanhas = listaCampanhas($conn, $id, NULL, 1);
$modo_exclusivo = isset($_REQUEST['cx']) ? true : false;


if ($id == 0) {
  header('location: index.php');
  die();
}

if (!$campanhas) {
  echo '<script>window.location.href = "index.php";</script>';
  die();
}

// Verificar código de afiliado
if (isset($_GET['ref'])) {
  $ref = $_GET['ref'];

  // Buscar código do afiliado vinculado à campanha atual
  $query = "SELECT ca.*, u.usuario_nome 
                FROM configuracoes_afiliados ca
                LEFT JOIN usuarios u ON u.usuario_id = ca.usuario_id
                WHERE ca.codigo_afiliado = ?";

  $stmt = $conn->prepare($query);
  $stmt->bind_param("s", $ref);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
    $afiliado = $result->fetch_assoc();
    $codigo_afiliado = $afiliado['codigo_afiliado'];
    $nome_afiliado = $afiliado['usuario_nome'];
  }
}

// Validações de limite
$t4 = marcar_tempo('count_obterNumerosDisponiveis');
$numeros_disponiveis = count_obterNumerosDisponiveis($conn, $id);
marcar_tempo('count_obterNumerosDisponiveis', $t4);
$compra_minima = intval($campanhas[0]['compra_minima']);
$quantidade_total = intval($campanhas[0]['quantidade_numeros']);
$t5 = marcar_tempo('obtemTotalNumerosVendidos');
$numeros_vendidos = obtemTotalNumerosVendidos($conn, $id);
marcar_tempo('obtemTotalNumerosVendidos', $t5);
$t6 = marcar_tempo('listaPedidos');
$pedidos = listaPedidos($conn, NULL, NULL, $id, NULL, NULL, 1);
marcar_tempo('listaPedidos', $t6);

$soma_todos_numeros_vendidos = 0;
foreach ($pedidos as $pedido) {
  $soma_todos_numeros_vendidos += $pedido['quantidade'];
}

$desconto_acumulativo = $campanhas[0]['habilitar_desconto_acumulativo'] == 1 ? true : false;

if ($numeros_disponiveis < $campanhas[0]['compra_maxima'])
  $compra_maxima = $numeros_disponiveis;
else
  $compra_maxima = $campanhas[0]['compra_maxima'];

if ($campanhas[0]['ativar_progresso_manual'] == '1')
  $porcentagem_vendida = $campanhas[0]['porcentagem_barra_progresso'];
else
  $porcentagem_vendida = ($soma_todos_numeros_vendidos / $quantidade_total) * 100;

$imagens = array($campanhas[0]['imagem_capa']);


if ($imagens) {
  $imagens = array($campanhas[0]['caminho_imagem']);
  if (!empty($campanhas[0]['galeria_imagens'])) {
    $galeria = explode(',', $campanhas[0]['galeria_imagens']);
    $imagens = array_merge($imagens, $galeria);
  }
}

?>

<!-- Definição das variáveis JavaScript após processamento PHP -->
<script>
  // Variáveis globais necessárias - agora com valores corretos
  const precoBase = <?php echo isset($campanhas[0]['preco']) ? $campanhas[0]['preco'] : 0; ?>;
  const compraMinima = <?php echo isset($campanhas[0]["compra_minima"]) ? $campanhas[0]["compra_minima"] : 0; ?>;
  const compraMaxima = <?php echo $compra_maxima; ?>;
  const statusCampanha = <?php echo isset($campanhas[0]['status']) ? $campanhas[0]['status'] : 0; ?>;

  <?php
  $clienteId = null;
  if (isset($_SESSION['usuario']['cliente_id'])) {
    $clienteId = $_SESSION['usuario']['cliente_id'];
  }
  ?>
  const clienteId = <?php echo $clienteId ? $clienteId : 'null'; ?>;

  // Função alterarQuantidade - versão corrigida
  function alterarQuantidade(qtd, adicionar = false) {
    const precoUnitario = precoBase;

    let novaQuantidade;
    if (adicionar) {
      const quantidadeAtual = parseInt(document.getElementById('quantidade_barra').value || compraMinima);
      novaQuantidade = quantidadeAtual + qtd;
    } else {
      novaQuantidade = qtd;
    }

    // Validação rigorosa da cota mínima e máxima
    if (novaQuantidade < compraMinima) novaQuantidade = compraMinima;
    if (novaQuantidade > compraMaxima) novaQuantidade = compraMaxima;

    const valorTotal = precoUnitario * novaQuantidade;

    // Atualizar todos os campos de quantidade
    const inputQtdBarra = document.getElementById('quantidade_barra');
    const inputQtd = document.getElementById('quantidade');
    const inputValor = document.getElementById('valor_total');
    const btnComprar = document.getElementById('btnComprar');
    const btnPreco = document.getElementById('btnPreco');

    if (inputQtdBarra) inputQtdBarra.value = novaQuantidade;
    if (inputQtd) inputQtd.value = novaQuantidade;
    if (inputValor) inputValor.value = valorTotal;

    // Atualizar botão de comprar - priorizar btnPreco para layout 3
    if (btnPreco) {
      btnPreco.textContent = 'R$ ' + valorTotal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    } else if (btnComprar) {
      // Fallback para outros layouts
      btnComprar.innerHTML = 'Comprar por R$ ' + valorTotal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Atualizar slider se existir (Layout 2)
    const slider = document.getElementById('quantidade_slider');
    if (slider) {
      slider.value = novaQuantidade;
      // Atualizar track do slider
      const min = parseInt(slider.min, 10);
      const max = parseInt(slider.max, 10);
      const fill = ((novaQuantidade - min) * 100) / (max - min);
      slider.style.setProperty('--_fill', fill + '%');
    }

    // Mostrar/ocultar mensagem de máximo
    const mensagemMaximo = document.querySelector('.alerta_max');
    const msgMaximoLayout2 = document.getElementById('msgMaximoLayout2');

    if (mensagemMaximo) {
      mensagemMaximo.style.display = novaQuantidade >= compraMaxima ? 'block' : 'none';
    }
    if (msgMaximoLayout2) {
      msgMaximoLayout2.style.display = novaQuantidade >= compraMaxima ? 'block' : 'none';
    }

    // Atualizar campo de cotas no Layout 2
    const infoCotasLayout2 = document.getElementById('infoCotasLayout2');
    if (infoCotasLayout2) {
      infoCotasLayout2.textContent = `${novaQuantidade} cota${novaQuantidade > 1 ? 's' : ''}`;
    }

    // Destacar visualmente que a quantidade mínima está sendo respeitada
    if (inputQtdBarra && novaQuantidade === compraMinima) {
      inputQtdBarra.style.borderColor = '#ff6b35';
      inputQtdBarra.style.borderWidth = '2px';
      setTimeout(() => {
        inputQtdBarra.style.borderColor = '';
        inputQtdBarra.style.borderWidth = '';
      }, 2000);
    }
  }

  // Função quantidadeRapida - versão corrigida
  function quantidadeRapida(quantidade) {
    const precoUnitario = precoBase;

    let novaQuantidade = parseInt(quantidade);
    // Validação rigorosa da cota mínima e máxima
    if (novaQuantidade < compraMinima) novaQuantidade = compraMinima;
    if (novaQuantidade > compraMaxima) novaQuantidade = compraMaxima;

    const valorTotal = precoUnitario * novaQuantidade;

    // Atualizar todos os campos de quantidade
    const inputQtdBarra = document.getElementById('quantidade_barra');
    const inputQtd = document.getElementById('quantidade');
    const inputValor = document.getElementById('valor_total');
    const btnComprar = document.getElementById('btnComprar');
    const btnPreco = document.getElementById('btnPreco');

    if (inputQtdBarra) inputQtdBarra.value = novaQuantidade;
    if (inputQtd) inputQtd.value = novaQuantidade;
    if (inputValor) inputValor.value = valorTotal;

    // Atualizar botão de comprar - priorizar btnPreco para layout 3
    if (btnPreco) {
      btnPreco.textContent = 'R$ ' + valorTotal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    } else if (btnComprar) {
      // Fallback para outros layouts
      btnComprar.innerHTML = 'Comprar por R$ ' + valorTotal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Atualizar slider se existir (Layout 2)
    const slider = document.getElementById('quantidade_slider');
    if (slider) {
      slider.value = novaQuantidade;
      // Atualizar track do slider
      const min = parseInt(slider.min, 10);
      const max = parseInt(slider.max, 10);
      const fill = ((novaQuantidade - min) * 100) / (max - min);
      slider.style.setProperty('--_fill', fill + '%');
    }

    // Destacar visualmente que a quantidade mínima está sendo respeitada
    if (inputQtdBarra && novaQuantidade === compraMinima) {
      inputQtdBarra.style.borderColor = '#ff6b35';
      inputQtdBarra.style.borderWidth = '2px';
      setTimeout(() => {
        inputQtdBarra.style.borderColor = '';
        inputQtdBarra.style.borderWidth = '';
      }, 2000);
    }
  }

  // Função alterarQuantidadePromocional - versão corrigida
  function alterarQuantidadePromocional(qtd, precoPacote, adicionar = false, beneficioTipo = '', beneficioQuantidade = 0) {
    let novaQuantidade;
    if (adicionar) {
      const quantidadeAtual = parseInt(document.getElementById('quantidade_barra').value || '0', 10);
      novaQuantidade = quantidadeAtual + qtd;
    } else {
      novaQuantidade = qtd;
    }

    // Validação rigorosa da cota mínima e máxima
    if (novaQuantidade < compraMinima) novaQuantidade = compraMinima;
    if (novaQuantidade > compraMaxima) novaQuantidade = compraMaxima;

    // Atualiza campos básicos
    const inputQtdBarra = document.getElementById('quantidade_barra');
    const inputQtd = document.getElementById('quantidade');
    const inputValor = document.getElementById('valor_total');
    const btnComprar = document.getElementById('btnComprar');
    const btnPreco = document.getElementById('btnPreco');

    if (inputQtdBarra) inputQtdBarra.value = novaQuantidade;
    if (inputQtd) inputQtd.value = novaQuantidade;
    if (inputValor) inputValor.value = precoPacote;

    // Atualizar botão de comprar - priorizar btnPreco para layout 3
    if (btnPreco) {
      btnPreco.textContent = 'R$ ' + Number(precoPacote).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    } else if (btnComprar) {
      // Fallback para outros layouts
      btnComprar.innerHTML = 'Comprar por R$ ' + Number(precoPacote).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Atualizar slider se existir (Layout 2)
    const slider = document.getElementById('quantidade_slider');
    if (slider) {
      slider.value = novaQuantidade;
      // Atualizar track do slider
      const min = parseInt(slider.min, 10);
      const max = parseInt(slider.max, 10);
      const fill = ((novaQuantidade - min) * 100) / (max - min);
      slider.style.setProperty('--_fill', fill + '%');
    }

    // Garante inputs de benefício que o backend espera
    let girosInput = document.getElementById('quantidade_giros_roleta');
    if (!girosInput) {
      girosInput = document.createElement('input');
      girosInput.type = 'hidden';
      girosInput.id = 'quantidade_giros_roleta';
      girosInput.name = 'quantidade_giros_roleta';
      const formComprar = document.getElementById('formComprar');
      if (formComprar) formComprar.appendChild(girosInput);
    }
    let raspadinhasInput = document.getElementById('quantidade_raspadinhas');
    if (!raspadinhasInput) {
      raspadinhasInput = document.createElement('input');
      raspadinhasInput.type = 'hidden';
      raspadinhasInput.id = 'quantidade_raspadinhas';
      raspadinhasInput.name = 'quantidade_raspadinhas';
      const formComprar = document.getElementById('formComprar');
      if (formComprar) formComprar.appendChild(raspadinhasInput);
    }

    // Zera ambos e aplica somente o benefício do pacote
    girosInput.value = 0;
    raspadinhasInput.value = 0;
    const qtdBeneficio = parseInt(beneficioQuantidade || 0, 10);
    if (beneficioTipo === 'roleta' && qtdBeneficio > 0) {
      girosInput.value = qtdBeneficio;
    } else if (beneficioTipo === 'raspadinha' && qtdBeneficio > 0) {
      raspadinhasInput.value = qtdBeneficio;
    }

    // Mostrar/ocultar mensagem de máximo
    const mensagemMaximo = document.querySelector('.alerta_max');
    const msgMaximoLayout2 = document.getElementById('msgMaximoLayout2');

    if (mensagemMaximo) {
      mensagemMaximo.style.display = novaQuantidade >= compraMaxima ? 'block' : 'none';
    }
    if (msgMaximoLayout2) {
      msgMaximoLayout2.style.display = novaQuantidade >= compraMaxima ? 'block' : 'none';
    }

    // Atualizar campo de cotas no Layout 2
    const infoCotasLayout2 = document.getElementById('infoCotasLayout2');
    if (infoCotasLayout2) {
      infoCotasLayout2.textContent = `${novaQuantidade} cota${novaQuantidade > 1 ? 's' : ''}`;
    }

    // Destacar visualmente que a quantidade mínima está sendo respeitada
    if (inputQtdBarra && novaQuantidade === compraMinima) {
      inputQtdBarra.style.borderColor = '#ff6b35';
      inputQtdBarra.style.borderWidth = '2px';
      setTimeout(() => {
        inputQtdBarra.style.borderColor = '';
        inputQtdBarra.style.borderWidth = '';
      }, 2000);
    }
  }

  // Função para destacar opções selecionadas
  function destacarOpcaoSelecionada(event) {
    const botoes = document.querySelectorAll('.quantidade-rapida-btn');
    if (botoes.length > 0) {
      botoes.forEach(btn => {
        btn.classList.remove('bg-green-500', 'text-white', 'border-green-500', 'active');
        btn.classList.add('bg-gray-100', 'dark:bg-[#3F3F46]', 'text-gray-700', 'dark:text-gray-300');
      });

      const botaoClicado = event.target;
      if (botaoClicado) {
        botaoClicado.classList.remove('bg-gray-100', 'dark:bg-[#3F3F46]', 'text-gray-700', 'dark:text-gray-300');
        botaoClicado.classList.add('bg-green-500', 'text-white', 'border-green-500', 'active');
      }
    }
  }
</script>

<body class="bg-gray-100 text-black dark:bg-[#18181B] dark:text-white transition-all">

<?php


  if ($campanhas[0]["layout"] == 0) {
    require_once 'layout_a.php';
  } elseif ($campanhas[0]["layout"] == 1) {
    require_once 'layout_b.php';
  } elseif ($campanhas[0]["layout"] == 2) {
    require_once 'layout_c.php';
  } elseif ($campanhas[0]["layout"] == 3) {
    require_once 'layout_d.php';
  } elseif ($campanhas[0]["layout"] == 4) {
    require_once 'layout_e.php';
  }
  require_once('footer.php') ?>
</body>

<style>
  /* Melhorias para o modo claro */
  .dark .pacote-promocional {
    background-color: #343b41 !important;
  }

  .pacote-promocional {
    background-color: #cc007b !important;
    color: white !important;
  }

  /* Melhor contraste para textos no modo claro */
  .dark .text-gray-600 {
    color: #b8b9ad;
  }

  /* Melhor contraste para bordas no modo claro */
  .border-gray-300 {
    border-color: #d1d5db;
  }

  /* Melhor contraste para backgrounds no modo claro */
  .bg-gray-100 {
    background-color: #f3f4f6;
  }

  /* Melhor contraste para inputs no modo claro */
  .bg-gray-100.dark\:bg-gray-700 {
    background-color: #f3f4f6;
  }

  .dark .bg-gray-100.dark\:bg-gray-700 {
    background-color: #374151;
  }

  /* Melhor contraste para botões no modo claro */
  .bg-gray-600 {
    background-color: #3F3F46;
  }

  .dark .bg-gray-600 {
    background-color: #374151;
  }

  /* Melhor contraste para textos em botões */
  .bg-gray-600 .text-white {
    color: white;
  }

  /* Melhor contraste para bordas de botões */
  .border-\[#343b41\] {
    border-color: #6b7280;
  }

  .dark .border-\[#343b41\] {
    border-color: #343b41;
  }

  /* Melhor contraste para hover states */
  .hover\:bg-\[#232a32\]:hover {
    background-color: #3F3F46;
  }

  .dark .hover\:bg-\[#232a32\]:hover {
    background-color: #232a32;
  }
</style>
<script>

  let acaoAposLogin = 'comprar';

  // Máscara e validação de telefone (DDD + 9 dígitos = 11 números)
  function mascararTelefone(input) {
    let numeros = input.value.replace(/\D/g, '');
    if (numeros.length > 11) numeros = numeros.slice(0, 11);
    let formatado = numeros;
    if (numeros.length >= 11) {
      formatado = numeros.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
    } else if (numeros.length === 10) {
      formatado = numeros.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
    } else if (numeros.length >= 7) {
      formatado = numeros.replace(/(\d{2})(\d{4})(\d{1,4})/, '($1) $2-$3');
    } else if (numeros.length >= 3) {
      formatado = numeros.replace(/(\d{2})(\d{1,5})/, '($1) $2');
    } else if (numeros.length >= 1) {
      formatado = numeros.replace(/(\d{1,2})/, '($1');
    }
    input.value = formatado;
  }

  function inicializarValidacaoTelefone() {
    const seletores = [
      '#loginCadastroContainerLayout0 input[name="telefone"]',
      '#loginCadastroContainerLayout1 input[name="telefone"]'
    ].join(', ');

    document.querySelectorAll(seletores).forEach(campo => {
      if (campo.dataset.validacaoTelefone === 'ok') return;
      campo.dataset.validacaoTelefone = 'ok';
      campo.setAttribute('inputmode', 'numeric');
      campo.setAttribute('autocomplete', 'tel');
      campo.setAttribute('placeholder', '(11) 99999-9999');

      campo.addEventListener('input', function () { mascararTelefone(this); });
      campo.addEventListener('keypress', function (e) {
        if (!/\d/.test(e.key) && !['Backspace', 'Delete', 'Tab', 'Enter', 'ArrowLeft', 'ArrowRight'].includes(e.key)) {
          e.preventDefault();
        }
      });
    });

    ['#formLoginInline', '#formCadastroInline'].forEach(sel => {
      const form = document.querySelector(sel);
      if (!form || form.dataset.validaTelefone === 'ok') return;
      form.dataset.validaTelefone = 'ok';
      form.addEventListener('submit', function (e) {
        const campo = form.querySelector('input[name="telefone"]');
        if (!campo) return;
        const qtd = (campo.value.match(/\d/g) || []).length;
        if (qtd !== 11) {
          e.preventDefault();
          alert('Informe um número de celular válido com 11 dígitos (DDD + número).');
          campo.focus();
        }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', inicializarValidacaoTelefone);

  <?php
  $clienteId = null;
  if (isset($_SESSION['usuario']['cliente_id'])) {
    $clienteId = $_SESSION['usuario']['cliente_id'];
  }
  ?>

  function verificarLogin(acao = 'comprar') {

    // Verificar se a campanha está finalizada
    if (statusCampanha === 2) {
      alert('Esta campanha foi finalizada e não permite mais compras.');
      return;
    }

    console.log('verificarLogin chamada com acao:', acao);
    <?php
    $isCliente = isset($_SESSION['usuario']['cliente_id']);
    $isUsuarioSistema = isset($_SESSION['usuario']['usuario_id']);
    ?>

    const isCliente = <?php echo $isCliente ? 'true' : 'false'; ?>;
    const isUsuarioSistema = <?php echo $isUsuarioSistema ? 'true' : 'false'; ?>;

    if (isCliente && clienteId && clienteId !== false && clienteId !== "false") {
      // Cliente logado: abre confirmação antes de enviar
      if (acao == 'comprar') {
        // Chama abrirConfirmacaoCompra quando estiver definida
        if (typeof abrirConfirmacaoCompra === 'function') {
          abrirConfirmacaoCompra();
        } else {
          console.log('abrirConfirmacaoCompra ainda não definida, tentando novamente...');
          setTimeout(() => abrirConfirmacaoCompra(), 100);
        }
        return;
      } else if (acao == 'titulos') {
        window.location.href = 'meus_titulos.php?cliente_id=' + clienteId;
        return;
      }
    } else if (isUsuarioSistema) {
      // Se for um usuário do sistema (admin/afiliado), não pode comprar nem ver títulos
      alert('Usuários do sistema não podem comprar cotas ou visualizar títulos.');
      return;
    }

    // Caso não esteja logado, mostra o sistema de login inline
    if (typeof mostrarSistemaLogin === 'function') {
      mostrarSistemaLogin(acao);
    } else {
      console.log('mostrarSistemaLogin ainda não definida, tentando novamente...');
      setTimeout(() => mostrarSistemaLogin(acao), 100);
    }
  }





  // Garante que a função esteja disponível globalmente
  window.verificarLogin = verificarLogin;


  // Função para resetar completamente o estado do sistema
  function resetarEstadoSistema() {
    const secoesCompra = document.querySelectorAll('.secao-compra');
    const confirmacao = document.getElementById('confirmacaoCompraContainer');
    const layout0 = document.getElementById('loginCadastroContainerLayout0');
    const layout1 = document.getElementById('loginCadastroContainerLayout1');
    const cadastroContainerLayout0 = document.getElementById('cadastroContainerLayout0');
    const cadastroContainerLayout1 = document.getElementById('cadastroContainerLayout1');

    // Reseta seções de compra
    secoesCompra.forEach(secao => {
      if (confirmacao && (secao === confirmacao || confirmacao.contains(secao))) {
        // deixa confirmação oculta por padrão ao resetar
        secao.classList.add('hidden');
        secao.classList.remove('slide-out', 'slide-in');
      } else {
        secao.classList.remove('hidden', 'slide-out');
      }
      secao.style.transform = 'translateX(0)';
      secao.style.opacity = '1';
      secao.style.transition = '';
    });

    // Esconde containers de login
    if (layout0) {
      layout0.classList.add('hidden');
      layout0.classList.remove('slide-in', 'slide-out');
    }
    if (layout1) {
      layout1.classList.add('hidden');
      layout1.classList.remove('slide-in', 'slide-out');
    }

    // Esconde containers de cadastro
    if (cadastroContainerLayout0) {
      cadastroContainerLayout0.classList.add('hidden');
      cadastroContainerLayout0.classList.remove('form-fade-in');
    }
    if (cadastroContainerLayout1) {
      cadastroContainerLayout1.classList.add('hidden');
      cadastroContainerLayout1.classList.remove('form-fade-in');
    }

    // Limpa estado
    acaoAposLogin = '';
  }

  // Função para detectar qual layout está sendo usado
  function detectarLayout() {
    const layout0 = document.getElementById('loginCadastroContainerLayout0');
    const layout1 = document.getElementById('loginCadastroContainerLayout1');

    // Se apenas um layout existe, usa ele
    if (layout0 && !layout1) {
      return { container: layout0, type: 'layout0' };
    } else if (layout1 && !layout0) {
      return { container: layout1, type: 'layout1' };
    }

    // Se ambos existem, verifica qual está visível
    if (layout0 && layout1) {
      if (!layout0.classList.contains('hidden')) {
        return { container: layout0, type: 'layout0' };
      } else if (!layout1.classList.contains('hidden')) {
        return { container: layout1, type: 'layout1' };
      }
    }

    // Fallback: retorna o primeiro que existir
    if (layout0) {
      return { container: layout0, type: 'layout0' };
    } else if (layout1) {
      return { container: layout1, type: 'layout1' };
    }

    return null;
  }

  // Função para mostrar o sistema de login
  function mostrarSistemaLogin(acao = 'comprar') {
    // Reseta o estado do sistema primeiro para garantir funcionamento correto
    resetarEstadoSistema();

    // Pequeno delay para garantir que o reset seja aplicado
    setTimeout(() => {
      // Encontra a seção de compra (botões, formulários, etc.)
      const secoesCompra = document.querySelectorAll('.secao-compra');

      // Detecta qual layout está sendo usado
      const layoutInfo = detectarLayout();
      const loginContainer = layoutInfo ? layoutInfo.container : null;
      const layoutType = layoutInfo ? layoutInfo.type : 'layout0';

      // Garante que a confirmação esteja oculta ao entrar no fluxo de login
      const confirmacao = document.getElementById('confirmacaoCompraContainer');
      if (confirmacao) {
        confirmacao.classList.add('hidden');
        confirmacao.style.opacity = '';
        confirmacao.style.transform = '';
        confirmacao.style.transition = '';
      }

      // Determina qual layout está ativo
      const isLayout0 = layoutType === 'layout0';
      const isLayout1 = layoutType === 'layout1';

      // Limpa qualquer estado residual primeiro
      acaoAposLogin = acao;

      // Limpa formulários e containers de cadastro
      const cadastroContainerLayout0 = document.getElementById('cadastroContainerLayout0');
      const cadastroContainerLayout1 = document.getElementById('cadastroContainerLayout1');
      const cadastroContainer = cadastroContainerLayout0 || cadastroContainerLayout1;

      if (cadastroContainer) {
        cadastroContainer.classList.add('hidden');
        cadastroContainer.classList.remove('form-fade-in');
      }

      // Garante que o formulário de login esteja visível
      const loginForm = document.getElementById('formLoginInline');
      if (loginForm && loginForm.parentElement) {
        loginForm.parentElement.classList.remove('hidden');
      }

      // Atualiza o valor do pedido
      const quantidadeBarra = document.getElementById('quantidade_barra');
      const quantidade = quantidadeBarra ? parseInt(quantidadeBarra.value) : parseInt(document.getElementById('quantidade').value || '1');
      const precoUnitario = <?php echo isset($campanhas[0]['preco']) ? $campanhas[0]['preco'] : 0; ?>;
      const valorTotal = quantidade * precoUnitario;

      // Usa o ID correto baseado no layout
      const valorPedidoLoginId = isLayout0 ? 'valorPedidoLoginLayout0' : 'valorPedidoLoginLayout1';
      const valorPedidoLogin = document.getElementById(valorPedidoLoginId);
      if (valorPedidoLogin) {
        valorPedidoLogin.textContent = valorTotal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      }

      // Reseta o estado das seções de compra primeiro
      secoesCompra.forEach(secao => {
        secao.classList.remove('slide-out');
        secao.style.transform = '';
        secao.style.opacity = '';
      });

      // Animação de slide out das seções de compra
      secoesCompra.forEach(secao => {
        secao.classList.add('slide-out');
      });

      setTimeout(() => {
        // Esconde as seções de compra
        secoesCompra.forEach(secao => {
          secao.classList.add('hidden');
        });

        // Mostra o sistema de login com animação garantida
        if (loginContainer) {
          // torna visível
          loginContainer.classList.remove('hidden');
          // reseta estados de classe
          loginContainer.classList.remove('slide-out');
          loginContainer.classList.remove('slide-in');
          // estado inicial fora da tela
          loginContainer.style.transform = 'translateX(50%)';
          loginContainer.style.opacity = '0';
          // força reflow para permitir transição
          void loginContainer.offsetWidth;
          // estado final animado (usa a transition definida em .login-container)
          loginContainer.style.transform = 'translateX(0)';
          loginContainer.style.opacity = '1';
          loginContainer.classList.add('slide-in');
          // limpa estilos inline após a animação
          setTimeout(() => {
            loginContainer.style.transform = '';
            loginContainer.style.opacity = '';
          }, 500);
        }
      }, 500);
    }, 50); // Fecha o setTimeout do reset
  }

  // Garante que a função esteja disponível globalmente
  window.mostrarSistemaLogin = mostrarSistemaLogin;

  console.log('Todas as funções definidas e atribuídas ao window:');
  console.log('verificarLogin:', typeof verificarLogin, 'window.verificarLogin:', typeof window.verificarLogin);
  console.log('abrirConfirmacaoCompra:', typeof abrirConfirmacaoCompra, 'window.abrirConfirmacaoCompra:', typeof window.abrirConfirmacaoCompra);
  console.log('mostrarSistemaLogin:', typeof mostrarSistemaLogin, 'window.mostrarSistemaLogin:', typeof window.mostrarSistemaLogin);

  // Função para voltar para a compra
  function voltarParaCompra() {
    const secoesCompra = document.querySelectorAll('.secao-compra');
    const confirmacao = document.getElementById('confirmacaoCompraContainer');

    // Detecta qual layout está sendo usado
    const layoutInfo = detectarLayout();
    const loginContainer = layoutInfo ? layoutInfo.container : null;

    const cadastroContainerLayout0 = document.getElementById('cadastroContainerLayout0');
    const cadastroContainerLayout1 = document.getElementById('cadastroContainerLayout1');
    const cadastroContainer = cadastroContainerLayout0 || cadastroContainerLayout1;

    // Esconde o cadastro se estiver visível
    if (cadastroContainer && !cadastroContainer.classList.contains('hidden')) {
      cadastroContainer.classList.add('hidden');
      cadastroContainer.classList.remove('form-fade-in');
    }

    // Esconde o formulário de login se estiver visível
    const loginForm = document.getElementById('formLoginInline');
    if (loginForm && loginForm.parentElement) {
      setTimeout(() => {
        loginForm.parentElement.classList.add('hidden');
      }, 500);
    }

    // Animação de slide out do container de login
    if (loginContainer) {
      loginContainer.classList.remove('slide-in');
      loginContainer.classList.add('slide-out');
    }

    setTimeout(() => {
      // Oculta a confirmação (se estiver aberta)
      if (confirmacao) {
        confirmacao.classList.add('hidden');
      }
      // Deixa o container visível enquanto anima a saída, só oculta após concluir
      if (loginContainer) {
        loginContainer.classList.remove('hidden');
        loginContainer.classList.remove('slide-in');
        loginContainer.classList.add('slide-out');
      }

      // Mostra as seções de compra com ANIMAÇÃO de slide-in à esquerda
      secoesCompra.forEach(secao => {
        secao.classList.remove('hidden', 'slide-out');
        // estado inicial para animar
        secao.style.transform = 'translateX(-50%)';
        secao.style.opacity = '0';
        // gatilho de reflow para permitir a transição
        void secao.offsetWidth;
        // estado final (anima graças ao CSS de .secao-compra)
        secao.style.transform = 'translateX(0)';
        secao.style.opacity = '1';
      });

      // Após a duração da transição, aí sim oculta o container de login
      setTimeout(() => {
        if (loginContainer) {
          loginContainer.classList.add('hidden');
          loginContainer.classList.remove('slide-out');
          loginContainer.style.transform = '';
          loginContainer.style.opacity = '';
        }
      }, 500);

      // Limpa qualquer estado residual
      acaoAposLogin = '';
    }, 0);
  }

  // Função para mostrar o formulário de cadastro
  function mostrarCadastro() {
    const loginForm = document.getElementById('formLoginInline').parentElement;

    // Detecta qual layout está sendo usado
    const cadastroContainerLayout0 = document.getElementById('cadastroContainerLayout0');
    const cadastroContainerLayout1 = document.getElementById('cadastroContainerLayout1');
    const cadastroContainer = cadastroContainerLayout0 || cadastroContainerLayout1;

    // Pega o número do telefone digitado no login
    const telefoneLoginInput = document.querySelector('#formLoginInline input[name="telefone"]');
    const telefoneLogin = telefoneLoginInput ? telefoneLoginInput.value : '';

    // Preenche automaticamente o campo telefone no cadastro
    const telefoneCadastro = cadastroContainer.querySelector('input[name="telefone"]');
    if (telefoneCadastro && telefoneLogin) {
      telefoneCadastro.value = telefoneLogin;
      console.log('Telefone preenchido automaticamente:', telefoneLogin);
    } else {
      console.log('Não foi possível preencher o telefone automaticamente:', {
        telefoneLogin: telefoneLogin,
        telefoneCadastro: !!telefoneCadastro,
        cadastroContainer: !!cadastroContainer
      });
    }

    // Animação de fade out do formulário de login
    loginForm.style.opacity = '0';
    loginForm.style.transform = 'translateY(-10px)';

    setTimeout(() => {
      loginForm.classList.add('hidden');
      loginForm.style.opacity = '';
      loginForm.style.transform = '';

      // Mostra o formulário de cadastro com animação
      cadastroContainer.classList.remove('hidden');
      cadastroContainer.classList.add('form-fade-in');
    }, 200);
  }

  // Função para voltar para o login
  function voltarParaLogin() {
    const loginForm = document.getElementById('formLoginInline').parentElement;

    // Detecta qual layout está sendo usado
    const cadastroContainerLayout0 = document.getElementById('cadastroContainerLayout0');
    const cadastroContainerLayout1 = document.getElementById('cadastroContainerLayout1');
    const cadastroContainer = cadastroContainerLayout0 || cadastroContainerLayout1;

    // Animação de fade out do formulário de cadastro
    cadastroContainer.style.opacity = '0';
    cadastroContainer.style.transform = 'translateY(10px)';

    setTimeout(() => {
      cadastroContainer.classList.add('hidden');
      cadastroContainer.classList.remove('form-fade-in');
      cadastroContainer.style.opacity = '';
      cadastroContainer.style.transform = '';

      // Mostra o formulário de login com animação de slide left
      loginForm.classList.remove('hidden');
      loginForm.style.opacity = '0';
      loginForm.style.transform = 'translateX(-50px)';
      loginForm.style.transition = 'opacity 0.3s ease-in-out, transform 0.3s ease-in-out';

      setTimeout(() => {
        loginForm.style.opacity = '1';
        loginForm.style.transform = 'translateX(0)';
      }, 50);
    }, 200);
  }

  // Função para continuar com login
  function continuarComLogin() {


    // Submete o formulário de login
    document.getElementById('formLoginInline').dispatchEvent(new Event('submit'));
  }




  function selecionarPacoteRoleta(codigo, valor, quantidadeGiros) {
    // Armazenar informações do pacote selecionado
    window.pacoteRoletaSelecionado = {
      codigo: codigo,
      valor: valor,
      quantidadeGiros: quantidadeGiros
    };

    // Atualizar o formulário com os dados do pacote
    document.getElementById('valor_total').value = valor;
    document.getElementById('quantidade').value = 1; // Quantidade sempre 1 para pacotes
    const elPrecoRoleta = document.getElementById('btnPreco');
    if (elPrecoRoleta) {
      elPrecoRoleta.textContent = 'R$ ' + valor.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Adicionar campo hidden para o código do pacote
    let codigoInput = document.getElementById('codigo_pacote_roleta');
    if (!codigoInput) {
      codigoInput = document.createElement('input');
      codigoInput.type = 'hidden';
      codigoInput.id = 'codigo_pacote_roleta';
      codigoInput.name = 'codigo_pacote_roleta';
      document.getElementById('formComprar').appendChild(codigoInput);
    }
    codigoInput.value = codigo;

    // Adicionar campo hidden para quantidade de giros
    let girosInput = document.getElementById('quantidade_giros_roleta');
    if (!girosInput) {
      girosInput = document.createElement('input');
      girosInput.type = 'hidden';
      girosInput.id = 'quantidade_giros_roleta';
      girosInput.name = 'quantidade_giros_roleta';
      document.getElementById('formComprar').appendChild(girosInput);
    }
    girosInput.value = quantidadeGiros;

    // Adicionar campo hidden para tipo de jogo
    let tipoJogoInput = document.getElementById('tipo_jogo');
    if (!tipoJogoInput) {
      tipoJogoInput = document.createElement('input');
      tipoJogoInput.type = 'hidden';
      tipoJogoInput.id = 'tipo_jogo';
      tipoJogoInput.name = 'tipo_jogo';
      document.getElementById('formComprar').appendChild(tipoJogoInput);
    }
    tipoJogoInput.value = 'roleta';

    // Fluxo: usar verificarLogin que já gerencia o estado de login
    if (typeof verificarLogin === 'function') {
      verificarLogin('comprar');
    }
  }

  function selecionarPacoteRaspadinha(codigo, valor, quantidadeRaspadinhas) {
    // Armazenar informações do pacote selecionado
    window.pacoteRaspadinhaSelecionado = {
      codigo: codigo,
      valor: valor,
      quantidadeRaspadinhas: quantidadeRaspadinhas
    };

    // Atualizar o formulário com os dados do pacote
    document.getElementById('valor_total').value = valor;
    document.getElementById('quantidade').value = 1; // Quantidade sempre 1 para pacotes
    const elPrecoRasp = document.getElementById('btnPreco');
    if (elPrecoRasp) {
      elPrecoRasp.textContent = 'R$ ' + valor.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Adicionar campo hidden para o código do pacote
    let codigoInput = document.getElementById('codigo_pacote_raspadinha');
    if (!codigoInput) {
      codigoInput = document.createElement('input');
      codigoInput.type = 'hidden';
      codigoInput.id = 'codigo_pacote_raspadinha';
      codigoInput.name = 'codigo_pacote_raspadinha';
      document.getElementById('formComprar').appendChild(codigoInput);
    }
    codigoInput.value = codigo;

    // Adicionar campo hidden para quantidade de raspadinhas
    let raspadinhasInput = document.getElementById('quantidade_raspadinhas');
    if (!raspadinhasInput) {
      raspadinhasInput = document.createElement('input');
      raspadinhasInput.type = 'hidden';
      raspadinhasInput.id = 'quantidade_raspadinhas';
      raspadinhasInput.name = 'quantidade_raspadinhas';
      document.getElementById('formComprar').appendChild(raspadinhasInput);
    }
    raspadinhasInput.value = quantidadeRaspadinhas;

    // Adicionar campo hidden para tipo de jogo
    let tipoJogoInput = document.getElementById('tipo_jogo');
    if (!tipoJogoInput) {
      tipoJogoInput = document.createElement('input');
      tipoJogoInput.type = 'hidden';
      tipoJogoInput.id = 'tipo_jogo';
      tipoJogoInput.name = 'tipo_jogo';
      document.getElementById('formComprar').appendChild(tipoJogoInput);
    }
    tipoJogoInput.value = 'raspadinha';

    // Fluxo: usar verificarLogin que já gerencia o estado de login
    if (typeof verificarLogin === 'function') {
      verificarLogin('comprar');
    }
  }

  function definirQuantidade(valor) {
    if (valor >= compraMinima && valor <= compraMaxima) {
      const quantidadeInput = document.getElementById('quantidade_barra');
      quantidadeInput.value = valor;
      atualizarBotaoComprar(valor);
      atualizarLinkComprar(valor);
    }
  }

  function atualizarBotaoComprar(quantidade) {
    const botaoComprar = document.querySelector('button.bg-green-600.w-full');
    const precoTotal = quantidade * precoBase;
    botaoComprar.textContent = `Comprar por R$ ${precoTotal.toFixed(2).replace('.', ',')}`;
  }

  function atualizarLinkComprar(quantidade) {
    const linkComprar = document.getElementById('linkComprar');
    const baseUrl = linkComprar.href.split('&quantidade=')[0];
    linkComprar.href = `${baseUrl}&quantidade=${quantidade}`;
  }

  function compartilharCampanha() {

    const mensagem = `${window.location.href}`;
    const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(mensagem)}`;

    window.open(whatsappUrl, '_blank');
  }

  document.addEventListener('DOMContentLoaded', () => {
    // Inicializar o carrossel
    inicializarCarrossel();

    // Inicializar o sistema de login
    inicializarSistemaLogin();
  });

  // Função para inicializar o sistema de login
  function inicializarSistemaLogin() {
    // Adiciona máscara para telefone
    const telefoneInputs = document.querySelectorAll('input[name="telefone"]');
    telefoneInputs.forEach(input => {
      input.addEventListener('input', function (e) {
        let value = e.target.value.replace(/\D/g, '');
        value = value.replace(/(\d{2})(\d)/, '($1) $2');
        value = value.replace(/(\d{5})(\d)/, '$1-$2');
        e.target.value = value;
      });
    });
  }

  let slideAtual = 0;
  let slides = [];
  let indicadores = [];
  let temporizador = null;

  function inicializarCarrossel() {
    slides = document.querySelectorAll('.carousel-slide');
    indicadores = document.querySelectorAll('.carousel-indicator');

    if (slides.length <= 1) return; // Não inicializa se tiver apenas 1 ou nenhuma imagem

    // Garantir que o primeiro slide esteja visível
    slides[0].classList.add('active');
    indicadores[0].classList.add('active');

    // Iniciar autoplay
    iniciarAutoplay();
  }

  function moverSlide(direcao) {
    if (slides.length <= 1) return;

    // Parar autoplay temporariamente
    pararAutoplay();

    // Remover classes ativas do slide atual
    slides[slideAtual].classList.remove('active');
    indicadores[slideAtual].classList.remove('active');

    // Calcular próximo slide
    const totalSlides = slides.length;
    slideAtual = (slideAtual + direcao + totalSlides) % totalSlides;

    // Ativar novo slide
    slides[slideAtual].classList.add('active');
    indicadores[slideAtual].classList.add('active');

    // Reiniciar autoplay
    iniciarAutoplay();
  }

  function irParaSlide(index) {
    if (index === slideAtual || slides.length <= 1) return;

    // Parar autoplay temporariamente
    pararAutoplay();

    // Remover classes ativas do slide atual
    slides[slideAtual].classList.remove('active');
    indicadores[slideAtual].classList.remove('active');

    // Atualizar índice e ativar novo slide
    slideAtual = index;
    slides[slideAtual].classList.add('active');
    indicadores[slideAtual].classList.add('active');

    // Reiniciar autoplay
    iniciarAutoplay();
  }

  function iniciarAutoplay() {
    if (slides.length <= 1) return;

    pararAutoplay();
    temporizador = setInterval(() => {
      moverSlide(1);
    }, 5000);
  }

  function pararAutoplay() {
    if (temporizador) {
      clearInterval(temporizador);
      temporizador = null;
    }
  }



  // Formulário de Login Inline
  document.getElementById('formLoginInline').addEventListener('submit', function (e) {
    e.preventDefault();
    const formData = new FormData(this);

    // Mostra loading no botão
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Entrando...';
    submitBtn.disabled = true;

    fetch('ajax_login.php', {
      method: 'POST',
      body: formData
    })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          // Atualiza o clienteId após sucesso
          document.getElementById('cliente_id').value = data.cliente_id;

          // Se for cliente, segue para confirmação de compra
          if (data.isCliente) {
            // esconde o container de login e mostra a confirmação
            const layoutInfo = detectarLayout();
            const loginContainer = layoutInfo ? layoutInfo.container : null;
            if (loginContainer) loginContainer.classList.add('hidden');
            // Garante que a área principal volte a aparecer antes de abrir a confirmação
            const secoesCompra = document.querySelectorAll('.secao-compra');
            secoesCompra.forEach(secao => secao.classList.remove('hidden'));
            abrirConfirmacaoCompra();
          } else {
            alert('Usuários do sistema não podem comprar cotas.');
            voltarParaCompra();
          }
        } else if (data.need_register) {
          // Se for necessário o cadastro, mostra o formulário de cadastro
          mostrarCadastro();
        } else {
          alert(data.message || 'Ocorreu um erro ao processar sua solicitação. Tente novamente.');
        }
      })
      .catch(error => {
        console.error('Erro:', error);
        alert('Ocorreu um erro ao processar sua solicitação. Por favor, tente novamente mais tarde.');
      })
      .finally(() => {
        // Restaura o botão
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
      });
  });



  // Formulário de Cadastro Inline
  document.getElementById('formCadastroInline').addEventListener('submit', function (e) {
    e.preventDefault();
    const formData = new FormData(this);

    // Mostra loading no botão
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Cadastrando...';
    submitBtn.disabled = true;

    fetch('ajax_cadastro.php', {
      method: 'POST',
      body: formData
    })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          document.getElementById('cliente_id').value = data.cliente_id;
          // esconde container de cadastro e mostra confirmação
          const layoutInfo = detectarLayout();
          const loginContainer = layoutInfo ? layoutInfo.container : null;
          if (loginContainer) loginContainer.classList.add('hidden');
          const secoesCompra = document.querySelectorAll('.secao-compra');
          secoesCompra.forEach(secao => secao.classList.remove('hidden'));
          abrirConfirmacaoCompra();
        } else {
          // Mensagens específicas para duplicatas
          let mensagem = data.message || 'Ocorreu um erro ao processar sua solicitação. Tente novamente.';

          if (data.message && data.message.includes('telefone já está cadastrado')) {
            mensagem = 'Este telefone já está sendo usado por outro cliente.';
          } else if (data.message && data.message.includes('e-mail já está cadastrado')) {
            mensagem = 'Este e-mail já está sendo usado por outro cliente.';
          } else if (data.message && data.message.includes('CPF já está cadastrado')) {
            mensagem = 'Este CPF já está sendo usado por outro cliente.';
          }

          alert(mensagem);
        }
      })
      .catch(error => {
        console.error('Erro:', error);
        alert('Ocorreu um erro ao processar sua solicitação. Por favor, tente novamente mais tarde.');
      })
      .finally(() => {
        // Restaura o botão
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
      });
  });

  // Event listener para o checkbox de termos
  document.addEventListener('DOMContentLoaded', function () {
    // Adiciona listeners para ambos os checkboxes
    const aceitarTermosLayout0 = document.getElementById('aceitarTermosLayout0');
    const aceitarTermosLayout1 = document.getElementById('aceitarTermosLayout1');
    const mensagemErroLayout0 = document.getElementById('mensagemErroLayout0');
    const mensagemErroLayout1 = document.getElementById('mensagemErroLayout1');

    if (aceitarTermosLayout0 && mensagemErroLayout0) {
      aceitarTermosLayout0.addEventListener('change', function () {
        if (this.checked) {
          mensagemErroLayout0.classList.add('hidden');
        }
      });
    }

    if (aceitarTermosLayout1 && mensagemErroLayout1) {
      aceitarTermosLayout1.addEventListener('change', function () {
        if (this.checked) {
          mensagemErroLayout1.classList.add('hidden');
        }
      });
    }
  });



  // Variável para controlar múltiplos submits
  let isProcessandoCompra = false;

  function validarCompra(event) {
    event.preventDefault();

    // Verificar se já está processando uma compra
    if (isProcessandoCompra) {
      return false;
    }

    const quantidadeBarra = document.getElementById('quantidade_barra');
    const quantidade = quantidadeBarra ? parseInt(quantidadeBarra.value) : parseInt(document.getElementById('quantidade').value || '1');
    const campanha_id = document.querySelector('input[name="campanha_id"]').value;
    const cliente_id = document.getElementById('cliente_id').value;
    const codigo_afiliado = document.querySelector('input[name="codigo_afiliado"]').value;

    if (!cliente_id) {
      // Usar verificarLogin que já gerencia o estado de login
      if (typeof verificarLogin === 'function') {
        verificarLogin('comprar');
      }
      return false;
    }

    // Marcar como processando
    isProcessandoCompra = true;

    // Desabilitar todos os botões de compra/submit
    const botoesCompra = document.querySelectorAll('button[type="submit"], .btn-comprar, #btnComprar, #btnPreco');
    botoesCompra.forEach(btn => {
      if (btn && !btn.disabled) {
        btn.disabled = true;
        const originalText = btn.textContent || btn.innerHTML;
        btn.dataset.originalText = originalText;

        // Salvar dimensões originais para evitar mudança de tamanho
        const originalWidth = btn.offsetWidth;
        const originalHeight = btn.offsetHeight;
        btn.dataset.originalWidth = originalWidth;
        btn.dataset.originalHeight = originalHeight;

        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processando...';
        btn.classList.add('opacity-75', 'cursor-not-allowed', 'loading-fixed-size');

        // Manter tamanho original
        btn.style.width = originalWidth + 'px';
        btn.style.height = originalHeight + 'px';
        btn.style.minWidth = originalWidth + 'px';
      }
    });

    // Reabilitar após timeout de segurança
    setTimeout(() => {
      isProcessandoCompra = false;
      botoesCompra.forEach(btn => {
        if (btn && btn.dataset.originalText) {
          btn.disabled = false;
          btn.innerHTML = btn.dataset.originalText;
          btn.classList.remove('opacity-75', 'cursor-not-allowed', 'loading-fixed-size');

          // Remover estilos de tamanho fixo
          btn.style.width = '';
          btn.style.height = '';
          btn.style.minWidth = '';

          delete btn.dataset.originalText;
          delete btn.dataset.originalWidth;
          delete btn.dataset.originalHeight;
        }
      });
    }, 5000);

    // Atualiza os valores e abre confirmação
    if (typeof numeros_solicitados !== 'undefined') {
      document.getElementById('numeros_solicitados').value = JSON.stringify(numeros_solicitados);
    }
    document.getElementById('quantidade').value = quantidade;
    document.getElementById('valor_total').value = quantidade * <?php echo $campanhas[0]['preco']; ?>;
    abrirConfirmacaoCompra();
    return false;
  }

  // Confirmação de compra (todos layouts)
  function abrirConfirmacaoCompra() {
    const nome = document.querySelector('input[name="nome_produto"]').value;
    const qtd = parseInt(document.getElementById('quantidade').value || document.getElementById('quantidade_barra').value, 10);
    const precoUnit = parseFloat(<?php echo $campanhas[0]['preco']; ?>);
    const total = parseFloat(document.getElementById('valor_total').value || (qtd * precoUnit));
    // Garante cliente_id no formulário quando já está logado
    try {
      const form = document.getElementById('formComprar');
      if (form && form.cliente_id && !form.cliente_id.value && (typeof clienteId !== 'undefined') && clienteId) {
        form.cliente_id.value = clienteId;
      }
    } catch (e) { }
    let beneficios = [];
    const giros = document.getElementById('quantidade_giros_roleta');
    const rasp = document.getElementById('quantidade_raspadinhas');
    if (giros && parseInt(giros.value || '0', 10) > 0) beneficios.push(`${giros.value} Giro(s)`);
    if (rasp && parseInt(rasp.value || '0', 10) > 0) beneficios.push(`${rasp.value} Raspadinha(s)`);
    // Garante que a seção de confirmação exista para todos os layouts e com tamanho padrão
    (function ensureConfirmacao() {
      if (!document.getElementById('confirmacaoCompraContainer')) {
        const wrapper = document.createElement('section');
        wrapper.id = 'confirmacaoCompraContainer';
        wrapper.className = 'hidden w-full';
        wrapper.innerHTML = `
            <div class="rounded-lg shadow-lg p-6 bg-gray-100 dark:bg-[#27272A] border-2 border-[#1B7A52]  secao-compra">
              <h3 class="text-xl font-bold mb-6 text-center text-gray-800 dark:text-white">Confirmação da compra</h3>
              <div class="space-y-4">
                <div class="grid grid-cols-2 gap-2 text-gray-800 dark:text-gray-100 items-center">
                  <div class="font-semibold">Produto</div>
                  <div id="confNome" class="text-right pr-2"></div>
                  <div class="font-semibold">Quantidade</div>
                  <div id="confQtd" class="text-right pr-2"></div>
                  <div class="font-semibold">Preço unitário</div>
                  <div class="text-right pr-2">R$ <span id="confPreco"></span></div>
                  <div class="font-semibold">Benefícios</div>
                  <div id="confBeneficios" class="text-right pr-2">-</div>
                </div>
                <div class="p-4 border border-[#1B7A52] text-[#1B7A52] bg-transparent rounded-lg text-center">
                  <p class="font-bold">Valor do pedido: R$ <span id="confTotal">0,00</span></p>
                </div>
              </div>
              <div class="mt-4 flex justify-between items-center">
                <button id="btnConfCancelar" class="border border-red-500 text-red-500 bg-transparent hover:bg-red-500 hover:text-white px-6 py-2 rounded-lg flex items-center transition-colors"><i class="fas fa-arrow-left mr-2"></i>Voltar</button>
              
                              <div style="border: 2px solid #1B7A52; padding: 3px;" class="rounded-xl">
                
                <button id="btnConfConfirmar" class="bg-[#1B7A52] hover:bg-[#1B7A52] text-white px-4 py-2 rounded-lg font-bold transition-colors animate-pulse">Confirmar e pagar</button>
              
                </div>
                </div>
            </div>`;
        // Insere logo após a área de compra para manter o alinhamento
        const form = document.getElementById('formComprar');
        if (form && form.parentElement) {
          const parent = form.parentElement;
          if (parent.nextSibling) {
            parent.parentNode.insertBefore(wrapper, parent.nextSibling);
          } else {
            parent.parentNode.appendChild(wrapper);
          }
        } else {
          // Fallback: antes do footer
          const footer = document.querySelector('footer');
          if (footer && footer.parentElement) {
            footer.parentElement.insertBefore(wrapper, footer);
          } else {
            document.body.appendChild(wrapper);
          }
        }
      }
    })();

    // Preenche os campos do resumo
    const confNome = document.getElementById('confNome');
    const confQtd = document.getElementById('confQtd');
    const confPreco = document.getElementById('confPreco');
    const confTotal = document.getElementById('confTotal');
    const confBenef = document.getElementById('confBeneficios');
    if (confNome) confNome.textContent = nome;
    if (confQtd) confQtd.textContent = String(qtd);
    if (confPreco) confPreco.textContent = precoUnit.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (confTotal) confTotal.textContent = Number(total).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (confBenef) {
      if (beneficios.length > 0) {
        confBenef.textContent = beneficios.join(' + ');
        confBenef.style.display = 'block';
        // Mostrar também o label dos benefícios
        const confBeneficiosLabel = confBenef.previousElementSibling;
        if (confBeneficiosLabel && confBeneficiosLabel.textContent === 'Benefícios') {
          confBeneficiosLabel.style.display = 'block';
        }
      } else {
        confBenef.style.display = 'none';
        // Ocultar também o label dos benefícios
        const confBeneficiosLabel = confBenef.previousElementSibling;
        if (confBeneficiosLabel && confBeneficiosLabel.textContent === 'Benefícios') {
          confBeneficiosLabel.style.display = 'none';
        }
      }
    }
    const sessao = document.getElementById('confirmacaoCompraContainer');
    if (!sessao) return;
    // Esconde seções de compra, exceto os elementos que pertencem à própria seção de confirmação
    const secoesCompra = document.querySelectorAll('.secao-compra');
    secoesCompra.forEach(secao => {
      if (!sessao.contains(secao)) {
        secao.classList.add('hidden');
      } else {
        secao.classList.remove('hidden');
        secao.classList.remove('slide-out');
        secao.classList.remove('slide-in');
      }
    });
    // Mostra o container da confirmação com transição
    sessao.classList.remove('hidden');
    sessao.classList.remove('slide-out');
    sessao.classList.remove('slide-in');
    // estado inicial
    sessao.style.opacity = '0';
    sessao.style.transform = 'translateY(16px)';
    sessao.style.transition = 'opacity .35s ease, transform .35s ease';
    void sessao.offsetWidth; // reflow
    // estado final
    sessao.style.opacity = '1';
    sessao.style.transform = 'translateY(0)';
    setTimeout(() => {
      sessao.style.opacity = '';
      sessao.style.transform = '';
      sessao.style.transition = '';
      try { sessao.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) { }
    }, 400);
  }

  // Garante que a função esteja disponível globalmente
  window.abrirConfirmacaoCompra = abrirConfirmacaoCompra;

  function fecharConfirmacaoCompra() {
    const sessao = document.getElementById('confirmacaoCompraContainer');
    if (sessao) {
      sessao.style.opacity = '1';
      sessao.style.transform = 'translateY(0)';
      sessao.style.transition = 'opacity .25s ease, transform .25s ease';
      void sessao.offsetWidth;
      sessao.style.opacity = '0';
      sessao.style.transform = 'translateY(16px)';
      setTimeout(() => {
        sessao.classList.add('hidden');
        sessao.style.opacity = '';
        sessao.style.transform = '';
        sessao.style.transition = '';
        const secoesCompra = document.querySelectorAll('.secao-compra');
        secoesCompra.forEach(secao => {
          secao.classList.remove('hidden', 'slide-out');
          secao.style.transform = '';
          secao.style.opacity = '';
          secao.style.transition = '';
        });
        try { document.getElementById('btnComprar')?.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) { }
      }, 260);
    } else {
      const secoesCompra = document.querySelectorAll('.secao-compra');
      secoesCompra.forEach(secao => {
        secao.classList.remove('hidden', 'slide-out');
        secao.style.transform = '';
        secao.style.opacity = '';
        secao.style.transition = '';
      });
    }
  }




  document.addEventListener('click', function (e) {
    if (e.target && e.target.id === 'btnConfCancelar') {
      e.preventDefault();
      fecharConfirmacaoCompra();
    }
    if (e.target && e.target.id === 'btnConfConfirmar') {
      e.preventDefault();
      const form = document.getElementById('formComprar');
      if (!form.cliente_id.value) {
        fecharConfirmacaoCompra();
        if (typeof verificarLogin === 'function') {
          verificarLogin('comprar');
        }
        return;
      }

      // Desabilitar o botão e mostrar loading
      const btnConfirmar = e.target;
      const originalText = btnConfirmar.textContent;

      // Salvar o tamanho original do botão antes de alterar o texto
      const originalWidth = btnConfirmar.offsetWidth;
      const originalHeight = btnConfirmar.offsetHeight;

      btnConfirmar.disabled = true;
      btnConfirmar.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Gerando...';
      btnConfirmar.classList.remove('animate-pulse');
      btnConfirmar.classList.add('opacity-75', 'cursor-not-allowed', 'loading-fixed-size');

      // Manter o tamanho original do botão
      btnConfirmar.style.width = originalWidth + 'px';
      btnConfirmar.style.height = originalHeight + 'px';
      btnConfirmar.style.minWidth = originalWidth + 'px';

      // Desabilitar também o botão de voltar para evitar problemas
      const btnCancelar = document.getElementById('btnConfCancelar');
      if (btnCancelar) {
        btnCancelar.disabled = true;
        btnCancelar.classList.add('opacity-50', 'cursor-not-allowed');
      }

      // Submeter o formulário
      form.submit();

      // Fallback: reabilitar botão após 30 segundos se algo der errado
      setTimeout(() => {
        btnConfirmar.disabled = false;
        btnConfirmar.textContent = originalText;
        btnConfirmar.classList.add('animate-pulse');
        btnConfirmar.classList.remove('opacity-75', 'cursor-not-allowed', 'loading-fixed-size');

        // Remover estilos de tamanho fixo
        btnConfirmar.style.width = '';
        btnConfirmar.style.height = '';
        btnConfirmar.style.minWidth = '';

        if (btnCancelar) {
          btnCancelar.disabled = false;
          btnCancelar.classList.remove('opacity-50', 'cursor-not-allowed');
        }
      }, 30000);
    }
  });

  document.addEventListener('DOMContentLoaded', function () {
    // Função para trocar as imagens automaticamente
    function iniciarCarrosselAutomatico() {
      const carousel = document.getElementById("carousel");
      const indicators = document.querySelectorAll(".indicator");
      let currentIndex = 0;
      // Função para atualizar o carrossel
      function atualizarCarrossel() {
        carousel.style.transform = `translateX(-${currentIndex * 100}%)`;
        indicators.forEach((dot, i) => {
          dot.classList.toggle("opacity-100", i === currentIndex);
        });
      }

      // Função para avançar para o próximo slide
      function proximoSlide() {
        currentIndex = (currentIndex + 1) % indicators.length;
        atualizarCarrossel();
      }

      // Iniciar o intervalo de 5 segundos
      setInterval(proximoSlide, 5000);
    }

    // Iniciar o carrossel automático
    iniciarCarrosselAutomatico();
  });

  // Adicione estas variáveis para controle do arrastar/deslizar
  let startX = 0;
  let isDragging = false;
  let currentTranslate = 0;
  let prevTranslate = 0;

  // Função para atualizar o carrossel manualmente
  function updateCarouselManual(idx) {
    index = idx;
    carousel.style.transform = `translateX(-${index * 100}%)`;
    indicators.forEach((dot, i) => {
      dot.classList.toggle("opacity-100", i === index);
    });
  }

  // Eventos de mouse (desktop)
  carousel.addEventListener('mousedown', (e) => {
    isDragging = true;
    startX = e.pageX;
    prevTranslate = -index * carousel.offsetWidth;
    carousel.style.transition = 'none';
  });
  document.addEventListener('mousemove', (e) => {
    if (!isDragging) return;
  });
  document.addEventListener('mouseup', (e) => {
    if (!isDragging) return;
    let diff = e.pageX - startX;
    if (diff > 50) {
      // Arrastou para a direita
      index = (index - 1 + indicators.length) % indicators.length;
    } else if (diff < -50) {
      // Arrastou para a esquerda
      index = (index + 1) % indicators.length;
    }
    carousel.style.transform = `translateX(-${index * 100}%)`;
    indicators.forEach((dot, i) => {
      dot.classList.toggle("opacity-100", i === index);
    });
    isDragging = false;
  });

  // Eventos de toque (mobile)
  carousel.addEventListener('touchstart', (e) => {
    isDragging = true;
    startX = e.touches[0].clientX;
    prevTranslate = -index * carousel.offsetWidth;
    carousel.style.transition = 'none';
  });
  carousel.addEventListener('touchend', (e) => {
    if (!isDragging) return;
    let diff = e.changedTouches[0].clientX - startX;
    if (diff > 50) {
      // Arrastou para a direita
      index = (index - 1 + indicators.length) % indicators.length;
    } else if (diff < -50) {
      // Arrastou para a esquerda
      index = (index + 1) % indicators.length;
    }
    carousel.style.transform = `translateX(-${index * 100}%)`;
    indicators.forEach((dot, i) => {
      dot.classList.toggle("opacity-100", i === index);
    });
    isDragging = false;
  });

  // Carrossel manual + autoplay apenas para layout == 1
  document.addEventListener('DOMContentLoaded', function () {
    // Só ativa se existir o carrossel do layout 1
    const carousel = document.getElementById("carousel");
    const indicators = document.querySelectorAll(".indicator");
    if (!carousel || indicators.length <= 1) return;

    let index = 0;
    let intervalId = null;
    let startX = 0;
    let isDragging = false;
    let dragThreshold = 50;

    function updateCarousel() {
      carousel.style.transform = `translateX(-${index * 100}%)`;
      indicators.forEach((dot, i) => {
        dot.classList.toggle("opacity-100", i === index);
      });
    }

    function nextSlide() {
      index = (index + 1) % indicators.length;
      updateCarousel();
    }

    function prevSlide() {
      index = (index - 1 + indicators.length) % indicators.length;
      updateCarousel();
    }

    indicators.forEach(dot => {
      dot.addEventListener("click", (e) => {
        index = parseInt(e.target.dataset.index);
        updateCarousel();
        restartAutoplay();
      });
    });

    function startAutoplay() {
      stopAutoplay();
      intervalId = setInterval(nextSlide, 5000);
    }
    function stopAutoplay() {
      if (intervalId) clearInterval(intervalId);
    }
    function restartAutoplay() {
      stopAutoplay();
      startAutoplay();
    }

    // Mouse drag
    carousel.addEventListener('mousedown', (e) => {
      isDragging = true;
      startX = e.pageX;
      stopAutoplay();
    });
    document.addEventListener('mousemove', (e) => {
      if (!isDragging) return;
    });
    document.addEventListener('mouseup', (e) => {
      if (!isDragging) return;
      let diff = e.pageX - startX;
      if (diff > dragThreshold) {
        prevSlide();
      } else if (diff < -dragThreshold) {
        nextSlide();
      }
      isDragging = false;
      restartAutoplay();
    });

    // Touch drag
    carousel.addEventListener('touchstart', (e) => {
      isDragging = true;
      startX = e.touches[0].clientX;
      stopAutoplay();
    });
    carousel.addEventListener('touchend', (e) => {
      if (!isDragging) return;
      let diff = e.changedTouches[0].clientX - startX;
      if (diff > dragThreshold) {
        prevSlide();
      } else if (diff < -dragThreshold) {
        nextSlide();
      }
      isDragging = false;
      restartAutoplay();
    });

    // Inicialização
    updateCarousel();
    startAutoplay();
  });

  // Função para verificar status dos pedidos
  function verificarStatusPedidos() {
    console.log('Iniciando verificação de status dos pedidos...');
    
    fetch('verifica_status_pagamentos.php', {
      method: 'GET',
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
    .then(response => {
      if (!response.ok) {
        throw new Error('Network response was not ok');
      }
      return response.text();
    })
    .then(data => {
      console.log('Verificação de status concluída:', data);
    })
    .catch(error => {
      console.error('Erro ao verificar status dos pedidos:', error);
    });
  }

  // Chama a verificação quando a página carrega
  document.addEventListener('DOMContentLoaded', function() {
    // Aguarda 2 segundos após o carregamento da página para não impactar a performance inicial
    setTimeout(function() {
      verificarStatusPedidos();
    }, 2000);
  });

</script>



</html>
<?php
if (function_exists('marcar_tempo')) { marcar_tempo('campanha.php_total', $t_total); }
?>
