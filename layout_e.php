<?php
if (function_exists('registrar_debug') && function_exists('debug_esta_ativo') && debug_esta_ativo()) {
  registrar_debug('layout_e_carregado');
}
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap');

*{
    font-family: 'Montserrat', sans-serif;
}

#quantidade_barra {
  font-weight: 600!important;
}
</style>
<main class="container mx-auto px-0 py-8">
  <section class="w-full md:w-4/5 lg:w-2/4 mx-auto relative -top-12" style="margin-bottom:0">
    <?php
    $cliente_ganhador = null;
    if (!empty($campanhas[0]['vencedor_sorteio']) && !empty($campanhas[0]['numero_sorteio'])) {
      $sql_cliente = "SELECT id, nome, email, telefone FROM clientes WHERE telefone = ?";
      $stmt_cliente = $conn->prepare($sql_cliente);
      $stmt_cliente->bind_param("s", $campanhas[0]['vencedor_sorteio']);
      $stmt_cliente->execute();
      $result_cliente = $stmt_cliente->get_result();
      if ($result_cliente->num_rows > 0) {
        $cliente_ganhador = $result_cliente->fetch_assoc();
      }
    }
    ?>
    <?php if (!empty($campanhas[0]['vencedor_sorteio']) && !empty($campanhas[0]['numero_sorteio'])): ?>
      <div class="bg-green-600 text-white rounded-lg p-4 text-center mb-4">
        <div class="flex items-center justify-center gap-3 mb-3">
          <span class="text-3xl">🏆</span>
          <h2 class="text-xl font-bold">Campanha Encerrada!</h2>
        </div>
        <div class="bg-green-700 rounded-lg p-3 mb-3">
          <p class="text-lg font-semibold mb-1">
            Ganhador:
            <?php echo htmlspecialchars($cliente_ganhador ? $cliente_ganhador['nome'] : $campanhas[0]['vencedor_sorteio']); ?>
          </p>
          <p class="text-sm">
            Título: <?php echo htmlspecialchars($campanhas[0]['numero_sorteio']); ?>
          </p>
          <?php if (!empty($campanhas[0]['data_sorteio'])): ?>
            <p class="text-xs text-green-200 mt-1">
              Sorteado em: <?php echo date('d/m/Y', strtotime($campanhas[0]['data_sorteio'])); ?>
            </p>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="bg-[#f2f3f5] dark:bg-[#27272A] rounded-2xl w-full p-0 flex flex-col items-center relative">
      <div class="relative w-full max-w-3xl mx-auto overflow-hidden">
        <div id="carousel" class="flex transition-transform duration-500 ease-in-out">
          <?php foreach ($imagens as $key => $imagem): ?>
            <div class="min-w-full">
              <img src="<?php echo $imagem; ?>" alt="<?php echo $campanhas[0]['nome']; ?>" class="img-campanha-16-9">
            </div>
          <?php endforeach; ?>
        </div>
        <?php if (count($imagens) > 1): ?>
          <div class="absolute bottom-2 left-1/2 transform -translate-x-1/2 flex space-x-2">
            <?php foreach ($imagens as $key => $imagem): ?>
              <button class="indicator w-3 h-3 bg-white rounded-full opacity-50" data-index="<?php echo $key; ?>"></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <style>
          .lE-hero-overlay{position:absolute;left:0;right:0;bottom:0;padding:10px 14px;background:linear-gradient(180deg,rgba(0,0,0,0) 0%,rgba(0,0,0,.6) 55%,rgba(0,0,0,.85) 100%)}
          .lE-hero-badge{display:inline-block;background:#00C389;color:#ffffff;font-weight:700;font-size:11px;border-radius:999px;padding:3px 10px;margin-bottom:6px}
          .lE-hero-title{color:#fff;font-weight:600;font-size:16px;line-height:1.2;margin:0}
          .lE-hero-sub{color:#b8b9ad;font-size:11px;margin-top:2px}
          @keyframes pulseBlink{
            0%{transform:scale(1);opacity:1}
            50%{transform:scale(0.97);opacity:.85}
            100%{transform:scale(1);opacity:1}
          }
          .lE-hero-badge-pisca{animation:pulseBlink 1.2s infinite}
        </style>
        <div class="lE-hero-overlay">
          <span class="lE-hero-badge lE-hero-badge-pisca" style="border-radius:5px!important;">Adquira já!</span>
          <h2 class="lE-hero-title"><?php echo isset($campanhas[0]['nome']) ? $campanhas[0]['nome'] : ''; ?></h2>
          <div class="lE-hero-sub"><?php echo isset($campanhas[0]['subtitulo']) ? $campanhas[0]['subtitulo'] : '-'; ?></div>
        </div>
      </div>

      <div class="w-full max-w-3xl mx-auto secao-compra sem-padding">
        <div onclick="verificarLogin('titulos')" class="h-8 cursor-pointer select-none text-white text-sm flex items-center justify-center gap-2"
             style="background: linear-gradient(180deg,#3a3a3a 0%,#1f1f1f 100%); border-radius: 0;">
          <i class="fa-solid fa-cart-shopping"></i>
          Meus títulos
        </div>
      </div>
      <div class="flex flex-row items-center gap-2 justify-center my-3 secao-compra">
        <span class="text-gray-700 dark:text-gray-200">Por apenas</span>
        <span class="bg-black text-white rounded px-2 py-1 font-bold shadow">R$ <?php echo isset($campanhas[0]['preco']) ? number_format($campanhas[0]['preco'], 2, ',', '.') : "-"; ?></span>
      </div>

     
 <?php
      $pacotes_promocionais_top = [];
      if (!empty($campanhas[0]['pacote_promocional'])) {
        $pacotes_promocionais_top = json_decode($campanhas[0]['pacote_promocional'], true);
      }
      $pacote_destaque = is_array($pacotes_promocionais_top) && count($pacotes_promocionais_top) && $campanhas[0]['habilitar_pacote_promocional'] == 1 ? $pacotes_promocionais_top[0] : null;
      ?>
      <?php if ($pacote_destaque): ?>
      <div class="flex mt-0 items-center w-full secao-compra">
        <h1 class="text-1xl md:text-2xl font-bold mb-1 flex items-center gap-2 font-bold">
          <span>📣</span> Promoção
        </h1>
        <span class="flex justify-center items-center ml-2 font-thin">Compre mais barato!</span>
      </div>
      
     
        <div class="w-full px-0 secao-compra">
          <?php
            $preco_unit_base = isset($campanhas[0]['preco']) ? floatval($campanhas[0]['preco']) : 0;
            $preco_unit_promo = ($pacote_destaque && intval($pacote_destaque['quantidade_numeros']) > 0)
              ? (floatval($pacote_destaque['valor_pacote']) / intval($pacote_destaque['quantidade_numeros']))
              : $preco_unit_base;
          ?>
          <div class="rounded-xl overflow-hidden" style="background: linear-gradient(180deg,#2b2b2b 0%,#1a1a1a 100%)">
            <div class="flex items-center justify-between text-white px-3 py-2">
              <div class="text-[12px] leading-tight">
                <div><?php echo intval($pacote_destaque['quantidade_numeros']); ?> títulos</div>
                <div>por R$ <?php echo number_format($pacote_destaque['valor_pacote'], 2, ',', '.'); ?></div>
              </div>
              <span class="bg-[#FACC15] text-black px-2 py-1 rounded-md text-xs font-bold">
                <?php echo round($porcentagem_vendida); ?>%
              </span>
            </div>
            <div class="px-0 pb-3">
              <style>
                .barra-top{height:22px;background:#2f3a3d;color:#ffffff;font-size:12px;display:flex;align-items:center;justify-content:center;border-radius:6px 6px 0 0;margin:0 8px}
                .barra-progress{height:12px;background:#2a3133;border:1px solid #1f2729;border-radius:0 0 6px 6px;overflow:hidden;margin:0 8px}
                .barra-progress-fill{height:100%;background:linear-gradient(90deg,#00C389 0%,#0bbd9b 100%)}
                .faixa-comprar{margin:6px 8px 0;height:32px;background:linear-gradient(90deg,#1FA463 0%, #0AA2B5 100%);border-radius:6px;color:#ffffff;font-weight:700;letter-spacing:.3px;font-size:12px;display:flex;align-items:center;justify-content:center;gap:8px;cursor:pointer}
                .faixa-icon{width:16px;height:16px;border-radius:3px;background:#ffffff;color:#1FA463;display:flex;align-items:center;justify-content:center}
              </style>
              <div class="w-full">
                <div class="barra-top">
                  de R$ <?php echo number_format($preco_unit_base, 2, ',', '.'); ?> por R$ <?php echo number_format($preco_unit_promo, 2, ',', '.'); ?>
                </div>
                <!-- <div class="barra-progress">
                  <div class="barra-progress-fill" style="width: <?php echo max(0,min(100,$porcentagem_vendida)); ?>%"></div>
                </div> -->
                <div class="faixa-comprar" onclick="comprarPromoDestaque(<?php echo intval($pacote_destaque['quantidade_numeros']); ?>, <?php echo floatval($pacote_destaque['valor_pacote']); ?>)">
                  <span class="faixa-icon"><i class="fa-solid fa-cart-shopping"></i></span>
                  COMPRAR
                </div>
              </div>
            </div>
          </div>
          <div class="mt-2 bg-white dark:bg-[#3F3F46] rounded-full px-3 py-2 text-center text-gray-700 dark:text-white border border-gray-200 dark:border-gray-600">
          
          <?php echo isset($campanhas[0]["descricao"]) ? $campanhas[0]["descricao"] : ''; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($campanhas[0]['habilitar_barra_progresso'] == '1'): ?>
        <div class="w-full secao-compra mt-2">
          <div class="w-full bg-gray-200 dark:bg-gray-500 rounded-full h-6 mb-2 relative overflow-hidden">
            <div class="bg-green-500 h-6 rounded-full progress-bar-animated relative" style="width: <?php echo $porcentagem_vendida; ?>%"></div>
            <div class="absolute inset-0 flex items-center justify-center text-black dark:text-white text-sm w-full">
              <span><?php echo number_format($porcentagem_vendida, 1); ?>% vendido</span>
              <?php if ($campanhas[0]['ativar_progresso_manual'] != '1'): ?>
                <span class="ml-2"><?php echo $soma_todos_numeros_vendidos; ?>/<?php echo $quantidade_total; ?> números</span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- <div id="pacotesPromocionais" class="w-full px-0 mt-3 grid grid-cols-2 gap-2 items-center bg-gray-100 dark:bg-[#3F3F46] rounded-2xl p-2 secao-compra">
        <?php
        $pacotes_promocionais_origin = $campanhas[0]['pacote_promocional'];
        $pacotes_promocionais_origin = json_decode($pacotes_promocionais_origin, true);
        $limiteChips = 4;
        $contadorChips = 0;
        foreach ($pacotes_promocionais_origin as $pacote) {
          if ($contadorChips >= $limiteChips) break;
          $qtd = intval($pacote['quantidade_numeros']);
          $beneficio_tipo = isset($pacote['beneficio_tipo']) ? $pacote['beneficio_tipo'] : '';
          $beneficio_qtd = isset($pacote['beneficio_quantidade']) ? (int)$pacote['beneficio_quantidade'] : 0;
          $beneficio_html = '';
          if (!empty($beneficio_tipo) && $beneficio_qtd > 0) {
            $beneficio_html = "<div class='mt-1'><span class='inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-yellow-400/15 dark:bg-yellow-500/20 text-yellow-600 dark:text-black ring-1 ring-yellow-400/40 dark:ring-yellow-500/40'>" .
              ($beneficio_tipo === 'roleta'
                ? "<i class='fa-solid fa-coins'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Giros' : 'Giro')
                : "<i class='fa-solid fa-ticket'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Raspadinhas' : 'Raspadinha'))
              . "</span></div>";
          }
          echo "<span style='background:#1B7A52!important;color:#ffffff!important;' class='bg-[#FACC15] text-black pacote-promocional' onclick=\"alterarQuantidadePromocional(" . $qtd . ", " . $pacote['valor_pacote'] . ", false, '" . htmlspecialchars($beneficio_tipo ?? '', ENT_QUOTES) . "', " . ($beneficio_qtd ?? 0) . ")\">" . $qtd . " por R$ " . number_format($pacote['valor_pacote'], 2, ',', '.') . $beneficio_html . "</span>";
          $contadorChips++;
        }
        ?>
      </div> -->

      <style>
        .pacote-promocional{text-align:center;background-color:#FACC15;color:#111217;font-size:.75rem;padding:.5rem .75rem;border-radius:.5rem;font-weight:500;cursor:pointer;width:100%;box-sizing:border-box;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:30px;line-height:1.2}
        .botao-rapido{border:1px solid #343b41}
        .verde-ref{background-color:#1FA463 !important}
        .btn-rapido-rounded{border-radius:10px !important}
        .texto-valor{font-size:26px; line-height:1; font-weight:600}
        .texto-rotulo{font-size:11px; letter-spacing:.3px; opacity:.95}
        .etiqueta-popular{
          white-space: nowrap;
          position:absolute;
          top:0px;
          left:50%;
          transform:translateX(-50%);
          background:#1B7A52;
          color:#ffffff;
          font-size:10px;
          font-weight:700;
          padding:2px 8px;
          border-radius:0px 0px 10px 10px; 
          border:1px solid rgba(255,255,255,.35)
        }
        @media (max-width:640px){
          .secao-compra{padding-left:12px;padding-right:12px}
          .secao-compra.sem-padding{padding-left:0;padding-right:0}
        }
      </style>

      <?php if (empty($campanhas[0]['vencedor_sorteio']) || empty($campanhas[0]['numero_sorteio'])): ?>
        <div class="w-full mt-4 secao-compra">
          <div class="flex justify-center gap-1">
            <button onclick="quantidadeRapida(200)" class="quantidade-rapida-btn bg-[#000000] text-white py-4 btn-rapido-rounded font-medium transition w-1/3">
              <span class="texto-valor">+200</span><br /><span class="texto-rotulo">SELECIONAR</span>
            </button>
            <div class="w-1/3">
              <button onclick="quantidadeRapida(400)" class="quantidade-rapida-btn verde-ref text-white py-4 pt-5 btn-rapido-rounded font-medium transition w-full relative">
                <span class="etiqueta-popular">Mais popular</span>
                <span class="texto-valor">+400</span><br /><span class="texto-rotulo text-white">SELECIONAR</span>
              </button>
            </div>
            <button onclick="quantidadeRapida(600)" class="quantidade-rapida-btn bg-[#000000] text-white py-4 btn-rapido-rounded font-medium transition w-1/3">
              <span class="texto-valor">+600</span><br /><span class="texto-rotulo">SELECIONAR</span>
            </button>
          </div>
          <div class="flex justify-center gap-1 mt-2">
            <button onclick="quantidadeRapida(1000)" class="quantidade-rapida-btn bg-[#000000] text-white py-4 btn-rapido-rounded font-medium transition w-1/3">
              <span class="texto-valor">+1000</span><br /><span class="texto-rotulo">SELECIONAR</span>
            </button>
            <button onclick="quantidadeRapida(1500)" class="quantidade-rapida-btn bg-[#000000] text-white py-4 btn-rapido-rounded font-medium transition w-1/3">
              <span class="texto-valor">+1500</span><br /><span class="texto-rotulo">SELECIONAR</span>
            </button>
            <button onclick="quantidadeRapida(2000)" class="quantidade-rapida-btn bg-[#000000] text-white py-4 btn-rapido-rounded font-medium transition w-1/3">
              <span class="texto-valor">+2000</span><br /><span class="texto-rotulo">SELECIONAR</span>
            </button>
          </div>
        </div>

        <div class="w-full px-0 mb-2">
          <form action="processamento_pagamento.php" method="POST" id="formComprar" onsubmit="return validarCompra(event)" class="secao-compra">
            <input type="hidden" name="campanha_id" value="<?php echo $id; ?>">
            <input type="hidden" name="valor_total" id="valor_total" value="<?php echo $campanhas[0]['preco'] * $compra_minima; ?>">
            <input type="hidden" name="cliente_id" id="cliente_id" value="">
            <input type="hidden" name="quantidade" id="quantidade" value="<?php echo $compra_minima; ?>">
            <input type="hidden" name="numeros_solicitados" id="numeros_solicitados" value="">
            <input type="hidden" name="nome_produto" value="<?php echo htmlspecialchars($campanhas[0]['nome']); ?>">
            <input type="hidden" name="codigo_afiliado" value="<?php echo $codigo_afiliado; ?>">
            <?php
            $isCliente = isset($_SESSION['usuario']['cliente_id']);
            $isUsuarioSistema = isset($_SESSION['usuario']['usuario_id']);
            if ((!isset($_SESSION['usuario']) || $isCliente) && (empty($campanhas[0]['vencedor_sorteio']) || empty($campanhas[0]['numero_sorteio']))):
            ?>
              <style>
                .lE-qty{background:#ffffff;border:1px solid #d1d5db;border-radius:12px;position:relative;padding:6px 34px;overflow:hidden}
                .lE-qty-field{background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;height:100%}
                .lE-qty-input{background:#ffffff;color:#374151;border:none;height:100%;width:100%;text-align:center;border-radius:8px;font-size:20px;font-weight:500}
                .lE-qty-btn{position:absolute;top:50%;transform:translateY(-50%);width:28px;height:28px;border-radius:999px;display:flex;align-items:center;justify-content:center;z-index:10}
                .lE-qty-btn.left{left:8px;background:#e5e7eb;border:1px solid #d1d5db;color:#6b7280}
                .lE-qty-btn.right{right:8px;background:#111217;border:1px solid #111217;color:#ffffff}
                .lE-buy{background:#1B7A52;color:#ffffff;border-radius:6px;padding:10px 12px;height:56px;display:flex;flex-direction:row;justify-content:start}
                .lE-check{width:37px;height:37px;border-radius:6px;background:#ffffff;color:#1B7A52;display:inline-flex;align-items:center;justify-content:center}
                .lE-price{line-height:1;font-weight:600;margin-left:0;font-size:18px}
                .titulo-participar{font-size:18px;font-weight:600}
                .lE-buy{height:68px;padding:12px 10px}
                .dark .lE-qty{background:#3F3F46;border-color:#52525b;padding:6px 34px;overflow:hidden}
                .dark .lE-qty-field{background:#27272A;border-color:#52525b}
                .dark .lE-qty-input{background:#3F3F46;color:#e5e7eb}
                .dark .lE-qty-btn.left{background:#3F3F46;border-color:#52525b;color:#e5e7eb}
              </style>
              <div class="grid grid-cols-2 gap-2 items-stretch mt-4">
                <div class="lE-qty flex items-center justify-center">
                  <button type="button" class="lE-qty-btn left" onclick="alterarQuantidade(-1,true)"><i class="fa-solid fa-minus"></i></button>
                  <div class="lE-qty-field" style="width:70%;text-align:center;">
                    <input type="number" id="quantidade_barra" value="<?php echo $compra_minima; ?>" class="lE-qty-input" readonly>
                  </div>
                  <button type="button" class="lE-qty-btn right" onclick="alterarQuantidade(1,true)"><i class="fa-solid fa-plus"></i></button>
                </div>
                <div>
                  <button type="button" id="btnComprar" onclick="verificarLogin('comprar')" class="lE-buy w-full text-left flex flex-row">
                    <div class="flex items-center justify-center text-sm mr-2">
                      <span class="lE-check"><i class="fa-solid fa-arrow-right"></i></span>
                    </div>
                    <div class="flex flex-col items-start justify-center">
                      <span class="titulo-participar">Participar</span>
                      <div id="btnPreco" class="lE-price text-base">R$ <?php echo number_format($campanhas[0]['preco'] * $compra_minima, 2, ',', '.'); ?></div>
                    </div>
                  </button>
                </div>
              </div>
            <?php endif; ?>
          </form>
        </div>

        <div class="w-full px-0 secao-compra">
          <details id="termos" class="bg-white dark:bg-[#3F3F46] rounded-lg">
            <summary class="font-semibold list-none cursor-pointer px-3 py-2 flex items-center justify-center text-black-800 dark:text-white">
              <i class="fa-solid fa-chevron-down mr-2 "></i>
              <span>Descrição/Regulamento</span>
            </summary>
            <div class="px-3 py-2 text-sm text-gray-700 dark:text-gray-200">
              <?php echo nl2br(htmlspecialchars(isset($config['termos_condicoes']) ? $config['termos_condicoes'] : '')); ?>
            </div>
          </details>
        </div>
        <?php
          $premios_json = json_decode($campanhas[0]['premio_cotas_premiadas'] ?? '[]', true);
          if (is_array($premios_json) && !empty($premios_json)):
            $tp_total = 0;
            $tp_ganhos = 0;
            foreach ($premios_json as $g) {
              if (isset($g['status']) && $g['status'] === 'resgatada') continue;
              if (!empty($g['cotas']) && is_array($g['cotas'])) {
                foreach ($g['cotas'] as $c) {
                  $tp_total++;
                  $pc = listaPedidos($conn, null, null, $id, null, null, null, null, $c);
                  if (!empty($pc)) $tp_ganhos++;
                }
              } else {
                $tp_total++;
                $pc = listaPedidos($conn, null, null, $id, null, null, null, null, $g['cota']);
                if (!empty($pc)) $tp_ganhos++;
              }
            }
            ?>
            <div class="w-full mt-3 secao-compra">
              <style>
                .cotasprem-card{background:#ffffff00;border-radius:12px;}
                .cotasprem-header{display:flex;align-items:center;justify-content:space-between}
                .cotasprem-title{display:flex;align-items:center;gap:8px}
                .cotasprem-title i{color:#f59e0b}
                .cotasprem-total{background:linear-gradient(90deg,#1e3a8a 0%,#1d4ed8 100%);color:#ffffff;border-radius:8px;padding:4px 12px;font-weight:600;font-size:1rem}
                .cotasprem-tabs{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px;width:100%}
                .cotasprem-tab{border-radius:5px;padding:5px 12px;text-align:center;color:#ffffff;font-weight:500;font-size:1rem}
                .cotasprem-tab.disp{background:linear-gradient(90deg,#1FA463 0%,#0AA2B5 100%)}
                .cotasprem-tab.sort{background:linear-gradient(90deg,#a54343 0%,#eb5e7e 100%)}
                .cotasprem-list{margin-top:10px;display:flex;flex-direction:column;gap:8px}
                .cotasprem-row{display:flex;align-items:center;justify-content:space-between;background:#ffffff;border:1px solid #e5e7eb;border-radius:10px;padding:8px 10px}
                .cotasprem-left{display:flex;align-items:center;gap:8px;}
                .cotasprem-dot{width:12px;height:12px;border-radius:3px;background:#374151}
                .cotasprem-cota{min-width:90px;background:#6b7280;color:#ffffff;border:1px solid #cbd5e1;border-radius:6px;padding:4px 10px;text-align:center;font-weight:700;display:inline-flex;align-items:center;gap:6px}
                .cotasprem-icon{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:4px;background:#6b7280;color:#ffffff}
                .cotasprem-valor{color:#111217;font-weight:600}
                .cotasprem-status{background:#ffffff;color:#111217;border-radius:6px;padding:4px 10px;font-weight:700}
                .cotasprem-status.win{background:linear-gradient(90deg,#16a34a 0%,#22c55e 100%);color:#ffffff}
                .dark .cotasprem-row{background:#3F3F46;border:1px solid #52525b}
                .dark .cotasprem-valor{color:#e5e7eb}
                .dark .cotasprem-status{background:#3F3F46;color:#ffffff}
                .dark .cotasprem-cota{background:#3F3F46;color:#ffffff;border:1px solid #52525b}
                .dark .cotasprem-dot{background:#52525b}
              </style>
              <div class="cotasprem-card">
                <div class="cotasprem-header">
                  <div class="cotasprem-title">
                    <i class="fa-solid fa-trophy" style="font-size: 40px;"></i>
                    <div>
                      <div class="text-lg font-semibold">Títulos premiados</div>
                      <div class="text-sm text-gray-500">Veja a lista de prêmios</div>
                    </div>
                  </div>
                  <span class="cotasprem-total">Total <?php echo $tp_total; ?></span>
                </div>
                <div class="cotasprem-tabs">
                  <span class="cotasprem-tab disp">Disponíveis <?php echo ($tp_total - $tp_ganhos); ?></span>
                  <span class="cotasprem-tab sort">Sorteados <?php echo $tp_ganhos; ?></span>
                </div>
                <div class="cotasprem-list">
                  <?php
                    foreach ($premios_json as $grupo) {
                      if (isset($grupo['status']) && $grupo['status'] === 'resgatada') continue;
                      $premioTexto = isset($grupo['premio']) ? $grupo['premio'] : '';
                      $cota_formatada = formatarCotaComLargura($grupo['cota'], $largura_cota);
                      $pedidoCota = listaPedidos($conn, null, null, $id, null, null, null, null, $grupo['cota']);
                      $temGanhador = !empty($pedidoCota);
                      echo "<div class='cotasprem-row'>";
                      echo "<span class='cotasprem-left'><span class='cotasprem-cota'><span class='cotasprem-icon'><i class='fa-solid fa-ticket'></i></span> {$cota_formatada}</span></span>";
                      echo "<span class='cotasprem-valor'>" . htmlspecialchars($premioTexto) . "</span>";
                      if ($temGanhador) {
                        echo "<span class='cotasprem-status win'>Resgatado</span>";
                      } else {
                        echo "<span class='cotasprem-status'>Disponível</span>";
                      }
                      echo "</div>";
                    }
                  ?>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <!-- top compradores -->
          <?php
          if ($campanhas[0]['selecionar_top_ganhadores'] == '1'):
            $filtro_periodo_top_ganhadores = json_decode($campanhas[0]['filtro_periodo_top_ganhadores'], true);
            if (!isset($filtro_periodo_top_ganhadores['filtro']))
              $filtro_periodo_top_ganhadores['filtro'] = 'ultimo_mes';

            // Se o filtro for 'ontem' e não houver resultados, usar 'ultimo_mes' como fallback
            if ($filtro_periodo_top_ganhadores['filtro'] == 'ontem') {
              $data_inicio = date('Y-m-d H:i:s', strtotime('-1 day'));
              $data_fim = $data_inicio;

              $teste_ontem = "SELECT COUNT(*) as total FROM lista_pedidos WHERE campanha_id = $id AND status = 1 AND DATE(data_criacao) = DATE('$data_inicio')";
              $result_teste = $conn->query($teste_ontem);
              if ($result_teste) {
                $dados_ontem = $result_teste->fetch_assoc();
                if ($dados_ontem['total'] == 0) {
                  $filtro_periodo_top_ganhadores['filtro'] = 'ultimo_mes';
                }
              }
            }

            switch ($filtro_periodo_top_ganhadores['filtro']) {
              case 'hoje':
                $data_inicio = date('Y-m-d H:i:s');
                $data_fim = date('Y-m-d H:i:s');
                break;

              case 'ontem':
                $data_inicio = date('Y-m-d H:i:s', strtotime('-1 day'));
                $data_fim = $data_inicio;
                break;

              case 'ultimo_mes':
                $data_inicio = date('Y-m-d H:i:s', strtotime('-30 days'));
                $data_fim = date('Y-m-d H:i:s');
                break;

              case 'personalizado':
                $data_inicio = explode(' até ', $filtro_periodo_top_ganhadores['valor'])[0];
                $data_fim = explode(' até ', $filtro_periodo_top_ganhadores['valor'])[1];
                break;
            }

            // Buscar top compradores da campanha
            $top_compradores = listaClientesTopCompradores($conn, $id, $data_inicio, $data_fim, $campanhas[0]['quantidade_ranking']);

            // Se não há resultados e o filtro é 'ontem', tentar com 'ultimo_mes'
            if (empty($top_compradores) && $filtro_periodo_top_ganhadores['filtro'] == 'ontem') {
              $data_inicio_fallback = date('Y-m-d H:i:s', strtotime('-30 days'));
              $data_fim_fallback = date('Y-m-d H:i:s');
              $top_compradores = listaClientesTopCompradores($conn, $id, $data_inicio_fallback, $data_fim_fallback, $campanhas[0]['quantidade_ranking']);

              if (!empty($top_compradores)) {
                $data_inicio = $data_inicio_fallback;
                $data_fim = $data_fim_fallback;
              }
            }

            if (!empty($top_compradores)): ?>
              <div class="w-full px-0 secao-compra mt-3">
                <div class="bg-white dark:bg-[#3F3F46] rounded-lg px-3 py-2">
                  <p class="text-sm font-medium text-black dark:text-white mb-2">🏆 Top Compradores</p>
                  <div class="grid grid-cols-1 gap-2">
                    <?php
                    $posicao = 1;
                    foreach ($top_compradores as $comprador):
                      $medalha = '';
                      if ($posicao == 1)
                        $medalha = '🥇';
                      else if ($posicao == 2)
                        $medalha = '🥈';
                      else if ($posicao == 3)
                        $medalha = '🥉';
                      ?>
                      <div class="bg-gray-100 dark:bg-gray-600 p-3 rounded-lg flex items-center justify-between">
                        <div class="flex items-center gap-2">
                          <span class="text-yellow-400 font-bold"><?php echo $medalha; ?>#<?php echo $posicao++; ?></span>
                          <span class="text-black dark:text-white"><?php echo htmlspecialchars($comprador['cliente_nome']); ?></span>
                        </div>
                        <div class="flex items-center gap-4">
                          <div class="text-sm text-gray-400">
                            R$ <?php echo number_format($comprador['valor_total'], 2, ',', '.'); ?>
                          </div>
                          <div class="text-green-400">
                            <?php echo $comprador['total_comprado']; ?> cotas
                          </div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <?php if (!empty($campanhas[0]['descricao_top_compradores'])): ?>
                    <p class="text-sm text-gray-400 mt-2">
                      <?php echo $campanhas[0]['descricao_top_compradores']; ?>
                    </p>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>
          <?php endif; ?>
      <?php endif; ?>
    </div>
      <!-- Sistema de Login/Cadastro Inline (Layout 1) -->
      <div id="loginCadastroContainerLayout1" class="hidden w-full login-container">
        <div class="rounded-lg shadow-lg p-6 mb-6 bg-gray-100 dark:bg-[#27272A] border-2 border-[#1B7A52]">
          <h3 class="text-xl font-bold mb-6 text-center text-gray-800 dark:text-white">Concluir Reserva</h3>
          <form id="formLoginInline" class="space-y-4 mb-4">
            <div class="relative">
              <label class="block text-gray-700 dark:text-gray-300 mb-2">Número de celular</label>
              <div class="relative">
                <i class="fas fa-phone absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <input style="border: 2px solid #1B7A52 !important;" type="tel" name="telefone" required
                  class="w-full bg-gray-200 dark:bg-[#3F3F46] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
                  placeholder="(11) 99999-9999">
              </div>
            </div>
            <div style="border: 2px solid #1B7A52; padding: 3px;" class="rounded-xl">
              <button type="submit"
                class="bg-[#1B7A52] hover:bg-[#1B7A52] w-full py-3 rounded-lg text-lg font-bold transition-colors text-white">
                Entrar
              </button>
            </div>
          </form>
          <div class="text-center">
            <button onclick="mostrarCadastro()"
              class="border border-[#1B7A52] text-[#1B7A52] bg-transparent hover:bg-[#1B7A52] hover:text-white px-6 py-2 rounded-lg text-sm font-medium transition-colors">
              Cadastre-se
            </button>
          </div>
        </div>

        <!-- Cadastro Inline -->
        <div id="cadastroContainerLayout1" class="hidden w-full">
          <div class="rounded-lg shadow-lg p-6 mb-6 bg-gray-100 dark:bg-[#27272A] border-2 border-[#1B7A52]">
            <h3 class="text-xl font-bold mb-6 text-center text-gray-800 dark:text-white">Cadastro</h3>
            <form id="formCadastroInline" class="space-y-4">
              <div class="relative">
                <label class="block text-gray-700 dark:text-gray-300 mb-2"><i class="fas fa-phone mr-2"></i>Telefone</label>
                <div class="relative">
                  <i class="fas fa-phone absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                  <input type="tel" name="telefone" required
                    class="w-full bg-gray-200 dark:bg-[#3F3F46] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
                    placeholder="(11) 99999-9999">
                </div>
              </div>

              <?php if (empty($campos_obrigatorios) || in_array('nome', $campos_obrigatorios)): ?>
              <div class="relative">
                <label class="block text-gray-700 dark:text-gray-300 mb-2">Nome Completo</label>
                <div class="relative">
                  <i class="fas fa-user absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                  <input type="text" name="nome" <?php echo in_array('nome', $campos_obrigatorios) ? 'required' : ''; ?>
                    class="w-full bg-gray-200 dark:bg-[#3F3F46] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
                    placeholder="Digite seu nome completo">
                </div>
              </div>
              <?php endif; ?>

              <?php if (empty($campos_obrigatorios) || in_array('email', $campos_obrigatorios)): ?>
              <div class="relative">
                <label class="block text-gray-700 dark:text-gray-300 mb-2">E-mail</label>
                <div class="relative">
                  <i class="fas fa-envelope absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                  <input type="email" name="email" <?php echo in_array('email', $campos_obrigatorios) ? 'required' : ''; ?>
                    class="w-full bg-gray-200 dark:bg-[#3F3F46] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
                    placeholder="Digite seu e-mail">
                </div>
              </div>
              <?php endif; ?>

              <?php if (in_array('cpf', $campos_obrigatorios)): ?>
              <div class="relative">
                <label class="block text-gray-700 dark:text-gray-300 mb-2">CPF</label>
                <div class="relative">
                  <i class="fas fa-id-card absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                  <input type="text" name="cpf" required
                    class="w-full bg-gray-200 dark:bg-[#3F3F46] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
                    placeholder="Digite seu CPF">
                </div>
              </div>
              <?php endif; ?>

              <div style="border: 2px solid #1B7A52; padding: 3px;" class="rounded-xl">
                <button type="submit"
                  class="bg-[#1B7A52] hover:bg-[#1B7A52] text-white w-full py-3 rounded-lg text-lg font-bold transition-colors">
                  Cadastrar
                </button>
              </div>
            </form>
            <div class="text-center mt-4">
              <button onclick="voltarParaLogin()"
                class="text-blue-500 hover:text-blue-600 text-sm font-medium transition-colors">
                Já tenho cadastro, fazer login
              </button>
            </div>
          </div>
        </div>

        <div class="flex justify-between mt-4">
          <button onclick="voltarParaCompra()"
            class="border border-red-500 text-red-500 bg-transparent hover:bg-red-500 hover:text-white px-6 py-2 rounded-lg flex items-center transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>
            Voltar
          </button>
        </div>
      </div>

      <script>
        function comprarPromoDestaque(qtd, valor) {
          alterarQuantidadePromocional(qtd, valor, false);
          verificarLogin('comprar');
        }
      </script>

  </section>
</main>
</main>
</main>
