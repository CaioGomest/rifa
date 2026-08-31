 <!-- Main Content -->
    <main class="container mx-auto px-0 py-8">
      <section class=" w-full md:w-4/5 lg:w-2/4 mx-auto relative -top-12" style=" margin-bottom: 0px;">

        <?php require __DIR__ . '/campanha_componentes/_busca_cliente_ganhador.php'; ?>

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

        <div class="bg-white dark:bg-[#27272A] rounded-2xl shadow-lg w-full p-0 flex flex-col items-center relative">
          <div class="relative w-full max-w-3xl mx-auto overflow-hidden rounded-lg">
            <div id="carousel" class="flex transition-transform duration-500 ease-in-out">
              <?php
              foreach ($imagens as $key => $imagem): ?>
                <div class="min-w-full">
                  <img src="<?php echo $imagem; ?>" alt="<?php echo $campanhas[0]['nome']; ?>" class="img-campanha-16-9">
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Indicadores -->
            <?php if (count($imagens) > 1): ?>
              <div class="absolute bottom-2 left-1/2 transform -translate-x-1/2 flex space-x-2">
                <?php foreach ($imagens as $key => $imagem): ?>
                  <button class="indicator w-3 h-3 bg-white rounded-full opacity-50"
                    data-index="<?php echo $key; ?>"></button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <!-- Overlay de título/sub sobre imagem (estilo referência) -->
            <style>
              .l3-hero-overlay {
                position: absolute;
                left: 0;
                right: 0;
                bottom: 0;
                padding: 10px 14px;
                background: linear-gradient(180deg, rgba(0, 0, 0, 0) 0%, rgba(0, 0, 0, .6) 55%, rgba(0, 0, 0, .85) 100%)
              }

              .l3-hero-badge {
                display: inline-block;
                background: #FACC15;
                color: #111217;
                font-weight: 700;
                font-size: 11px;
                border-radius: 4px;
                padding: 2px 8px;
                margin-bottom: 6px
              }

              .l3-hero-title {
                color: #fff;
                font-weight: 800;
                font-size: 16px;
                line-height: 1.2;
                margin: 0
              }

              .l3-hero-sub {
                color: #b8b9ad;
                font-size: 11px;
                margin-top: 2px
              }

              /* Animação de piscar para elementos com classe teve-piscar */
              .teve-piscar {
                animation: piscar 2s infinite;
              }

              @keyframes piscar {

                0%,
                50% {
                  opacity: 1;
                  transform: scale(1);
                }

                25%,
                75% {
                  opacity: 0.3;
                  transform: scale(0.95);
                }

                100% {
                  opacity: 1;
                  transform: scale(1);
                }
              }
            </style>
            <div class="l3-hero-overlay">
              <span class="l3-hero-badge teve-piscar">Adquira Já</span>
              <h2 class="l3-hero-title"><?php echo isset($campanhas[0]['nome']) ? $campanhas[0]['nome'] : ''; ?></h2>
              <div class="l3-hero-sub"><?php echo isset($campanhas[0]['subtitulo']) ? $campanhas[0]['subtitulo'] : '-'; ?>
              </div>
            </div>
          </div>

          <script>
            const carousel = document.getElementById("carousel");
            const prev = document.getElementById("prev");
            const next = document.getElementById("next");
            const indicators = document.querySelectorAll(".indicator");
            let index = 0;

            function updateCarousel() {
              carousel.style.transform = `translateX(-${index * 100}%)`;
              indicators.forEach((dot, i) => {
                dot.classList.toggle("opacity-100", i === index);
              });
            }

            // prev.addEventListener("click", () => {
            //   index = index > 0 ? index - 1 : indicators.length - 1;
            //   updateCarousel();
            // });

            // next.addEventListener("click", () => {
            //   index = index < indicators.length - 1 ? index + 1 : 0;
            //   updateCarousel();
            // });

            indicators.forEach(dot => {
              dot.addEventListener("click", (e) => {
                index = parseInt(e.target.dataset.index);
                updateCarousel();
              });
            });
          </script>
          <?php
          if (!empty($campanhas[0]['vencedor_sorteio']) && !empty($campanhas[0]['numero_sorteio']))
            die;
          ?>
          <!-- Bloco de progresso/valor estilo referência -->
          <div class="w-full ">
            <?php
            // Verifica se é um cliente (pode ver títulos) ou usuário do sistema (não pode ver títulos)
            $isCliente = isset($_SESSION['usuario']['cliente_id']);
            $isUsuarioSistema = isset($_SESSION['usuario']['usuario_id']);

            if (!isset($_SESSION['usuario']) || $isCliente) {
              ?>
              <!-- Botão "Ver meus números" e valor -->
              <div class="w-full flex flex-col gap-2 secao-compra">
                <button onclick="verificarLogin('titulos')"
                  class="bg-black text-white font-semibold px-4 py-2 flex items-center justify-center ">
                  <span class="iconify" data-icon="tabler:numbers"></span>
                  Ver meus números
                </button>
              </div>
            </div>
            <?php
            } ?>


        </div>

        <?php
        if (!empty($campanhas[0]['vencedor_sorteio']) && !empty($campanhas[0]['numero_sorteio']))
          die;
        ?>
        <div class="bg-white dark:bg-[#27272A] shadow-lg w-full p-0 md:p-4 flex flex-col items-center relative p-2">
          <!--border-[#2e3947] border-4-->


          <?php
          $compartilhamento_wrapper_classe = 'flex justify-start w-full secao-compra';
          $compartilhamento_cor = '#FACC15';
          $compartilhamento_cor_texto = 'black';
          require __DIR__ . '/campanha_componentes/_compartilhamento.php';
          ?>


<?php if ($campanhas[0]['habilitar_barra_progresso'] == '1'): ?>
  <div class="w-full secao-compra">
    <div class="w-full bg-gray-300 dark:bg-gray-500 rounded-full h-6 mb-2 relative overflow-hidden">
      <div class="bg-[#ffdd00] h-6 rounded-full progress-bar-animated relative"
        style="width: <?php echo $porcentagem_vendida; ?>%"></div>
      <div class="absolute inset-0 flex items-center justify-center text-white text-sm w-full">
        <span><?php echo number_format($porcentagem_vendida, 1); ?>% vendido</span>
        <?php if ($campanhas[0]['ativar_progresso_manual'] != '1'): ?>
          <span class="ml-2"><?php echo $soma_todos_numeros_vendidos; ?>/<?php echo $quantidade_total; ?>
            números</span>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>



          <div class="flex flex-row items-center gap-2 justify-center mb-4 secao-compra">
            <span class="dark:text-white dark:text-[#b8b9ad] font-medium">por apenas</span>
            <span class="bg-[#111217] rounded px-2 py-1 text-white font-bold">R$ <?php
            echo isset($campanhas[0]['preco']) ? $campanhas[0]['preco'] : "-";
            ?></span>
          </div>

          <!-- Chamada promocional -->
          <div class="w-full mt-2 text-center secao-compra">
            <span
              class="block font-semibold text-gray-700 dark:text-white dark:text-[#b8b9ad] bg-gray-100  dark:bg-[#3F3F46] rounded-2xl p-4">
              <?php
              echo isset($campanhas[0]["descricao"]) ? $campanhas[0]["descricao"] : '';
              ?>
            </span>
          </div>

          <!-- Notificação de Cotas em Dobro -->
          <?php
          $cotas_dobro_wrapper_classe = 'secao-compra my-4 w-full';
          require __DIR__ . '/campanha_componentes/_cotas_em_dobro.php';
          ?>

          <!-- Pacotes exclusivos -->
          <?php
          $pacotes_exclusivos_wrapper_classe = 'secao-compra my-4 w-full';
          require __DIR__ . '/campanha_componentes/_pacotes_exclusivos.php';
          ?>




          <!-- Barra de promoções (Pacotes Promocionais) -->
          <?php if ($campanhas[0]['habilitar_pacote_promocional'] == '1' && !isset($_REQUEST['cx'])): ?>
          <div class="flex mt-2 items-center w-full secao-compra">
            <h1 class="text-1xl md:text-3xl font-bold mb-1">
              📣 Promoção
            </h1>
            <span class="flex justify-center items-center ml-2">Compre mais barato!</span>
          </div>


          <div
            class="w-full px-4 mt-3 flex flex-wrap gap-2 justify-center items-center bg-gray-100 dark:bg-[#3F3F46] rounded-2xl p-2 secao-compra">
            <?php
            $pacotes_promocionais_origin = $campanhas[0]['pacote_promocional'];
            $pacotes_promocionais_origin = json_decode($pacotes_promocionais_origin, true);

            // var_dump($pacotes_promocionais_origin);die;
          
            foreach ($pacotes_promocionais_origin as $pacote) {
              $qtd = intval($pacote['quantidade_numeros']);
              $valor_original = $qtd * $campanhas[0]['preco'];

              // Adicionando novos pacotes ao array
              $pacotes_promocionais[] = [
                "valor_bilhete" => $pacote['valor_bilhete'],
                "quantidade_numeros" => $pacote['quantidade_numeros'],
                "valor_pacote" => $pacote['valor_pacote'],
                "beneficio_tipo" => isset($pacote['beneficio_tipo']) ? $pacote['beneficio_tipo'] : '',
                "beneficio_quantidade" => isset($pacote['beneficio_quantidade']) ? (int) $pacote['beneficio_quantidade'] : 0
              ];
            }


            if (is_array($pacotes_promocionais) && !empty($pacotes_promocionais)) {
              foreach ($pacotes_promocionais as $pacote) {
                $qtd = intval($pacote['quantidade_numeros']);
                $valor_original = $qtd * $campanhas[0]['preco'];
                $beneficio_tipo = isset($pacote['beneficio_tipo']) ? $pacote['beneficio_tipo'] : '';
                $beneficio_qtd = isset($pacote['beneficio_quantidade']) ? (int) $pacote['beneficio_quantidade'] : 0;
                $beneficio_html = '';
                if (!empty($beneficio_tipo) && $beneficio_qtd > 0) {
                  $beneficio_html = "<div class='mt-1'><span class='inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-yellow-400/15 dark:bg-yellow-500/20 text-yellow-600 dark:text-black ring-1 ring-yellow-400/40 dark:ring-yellow-500/40'>" .
                    ($beneficio_tipo === 'roleta'
                      ? "<i class='fa-solid fa-coins'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Giros' : 'Giro')
                      : "<i class='fa-solid fa-ticket'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Raspadinhas' : 'Raspadinha'))
                    . "</span></div>";
                }

                echo "<span style='background: #FACC15!important;color:#111217!important;' class='bg-[#FACC15] text-black pacote-promocional' onclick=\"alterarQuantidadePromocional(" . $qtd . ", " . $pacote['valor_pacote'] . ", false, '" . htmlspecialchars($beneficio_tipo ?? '', ENT_QUOTES) . "', " . ($beneficio_qtd ?? 0) . ")\">$qtd por R$ " . number_format($pacote['valor_pacote'], 2, ',', '.') . $beneficio_html . "</span>";
              }
            } else {
              echo "<p class='text-sm text-gray-400'>Nenhum pacote promocional disponível no momento.</p>";
            }
            ?>
          </div>
          <?php endif; ?>

          <style>
            .text-base {
              font-size: 0.75rem;
              /* Ajuste o valor conforme necessário */
            }

            .pacote-promocional {
              text-align: center;
              background-color: #FACC15;
              color: #111217;
              font-size: 0.75rem;
              /* 14px */
              padding: 0.5rem 0.75rem;
              /* 8px 12px - aumentei o padding vertical */
              border-radius: 0.5rem;
              /* arredondamento de 8px */
              font-weight: 500;
              cursor: pointer;
              width: 23%;
              /* Aproximadamente 1/4 da largura */
              box-sizing: border-box;
              display: flex;
              flex-direction: column;
              align-items: center;
              justify-content: center;
              min-height: 30px;
              line-height: 1.2;
            }

            /* Responsividade */
            @media (max-width: 768px) {
              .pacote-promocional {
                width: 43%;
                /* Cada item ocupará a largura total em telas pequenas */
                min-height: 30px;
                padding: 0.1rem 0.5rem;
              }
            }

            /* @media (max-width: 480px) {
                    .pacote-promocional {
                      width: 100%;
                      margin-bottom: 0.5rem;
                    }
                  } */
          </style>




















          <!-- Seletores de Quantidade centralizados 3 em cima / 2 embaixo (Adição Rápida) -->
          <?php if (empty($campanhas[0]['vencedor_sorteio']) || empty($campanhas[0]['numero_sorteio'])): ?>
            <?php if (!$modo_exclusivo && $campanhas[0]['habilitar_adicao_rapida'] == '1'): ?>
            <div class="w-full mt-4 secao-compra">
              <div class="flex justify-center gap-2">
                <?php
                $linha1 = [10, 50, 100];
                foreach ($linha1 as $valor) {
                  $isPopular = ($valor === 50);
                  $bgClass = $isPopular ? "bg-[#FFFF8D]" : "bg-[#111217]";
                  $textColor = $isPopular ? "text-[#111217]" : "text-white";
                  $borderClass = "border border-[#343b41]";
                  $hoverClass = $isPopular ? "hover:bg-[#FACC15]" : "hover:bg-[#232a32]";
                  $extraClass = $isPopular ? "relative" : "";
                  $selectTextColor = $isPopular ? "text-[#111217]" : "text-gray-300";
                  echo "<button onclick=\"alterarQuantidade($valor, true)\" class='$bgClass $textColor py-4 rounded-xl $borderClass font-semibold $hoverClass transition borda-animada-amarela w-1/3 $extraClass'>"
                    . ($isPopular ? "<div style='width:75%;' class='absolute -top-3 left-1/2 transform -translate-x-1/2 bg-[#FACC15] text-[#111217] text-[10px] font-bold px-2 py-[2px] rounded-md'>Mais popular</div>" : "") .
                    "+$valor<br /><span class='text-xs $selectTextColor'>SELECIONAR</span></button>";
                }
                ?>
              </div>
              <div class="flex justify-center gap-2 mt-2">
                <?php
                $linha2 = [250, 500, 1000];
                foreach ($linha2 as $valor) {
                  $bgClass = "bg-[#111217]";
                  echo "<button onclick=\"alterarQuantidade($valor, true)\" class='$bgClass text-white py-4 rounded-xl border border-[#343b41] font-semibold hover:bg-[#232a32] transition borda-animada-amarela w-1/3'>+${valor}<br /><span class='text-xs text-gray-300'>SELECIONAR</span></button>";
                }
                ?>
              </div>
            </div>
            <?php endif; ?>

            <div style="display: flex;justify-content: start;width: 100%;" class="mt-4 secao-compra">
              <label for="quantidade" class="block text-sm font-medium text-black dark:text-white secao-compra">
                Quantidade (Mín: <?php echo $compra_minima; ?>)
              </label>
            </div>

            <!-- Botão Quero Participar (novo layout com seletor ao lado) -->
            <div class="w-full px-4 mb-2 ">





              <form action="processamento_pagamento.php" method="POST" id="formComprar"
                onsubmit="return validarCompra(event)" class="secao-compra">
                <?php require __DIR__ . '/campanha_componentes/_form_comprar_hidden.php'; ?>
                <?php


                // Verifica se é um cliente (pode comprar) ou usuário do sistema (não pode comprar)
                $isCliente = isset($_SESSION['usuario']['cliente_id']);
                $isUsuarioSistema = isset($_SESSION['usuario']['usuario_id']);

                // Só mostra botões se não houver ganhador
                if ((!isset($_SESSION['usuario']) || $isCliente) && (empty($campanhas[0]['vencedor_sorteio']) || empty($campanhas[0]['numero_sorteio']))) {

                  ?>
                  <style>
                    .l3-qty {
                      background: #232a32;
                      border: 1px solid #343b41;
                      border-radius: 12px;
                      position: relative;
                      padding: 6px;
                      overflow: visible
                    }

                    .l3-qty-field {
                      background: #2b3139;
                      border: 1px solid #3a424c;
                      border-radius: 10px;
                      height: 100%;
                    }

                    .l3-qty-input {
                      background: #2b3139;
                      color: #fff;
                      border: none;
                      height: 100%;
                      width: 100%;
                      text-align: center;
                      border-radius: 10px
                    }

                    .l3-qty-btn {
                      position: absolute;
                      top: 50%;
                      transform: translateY(-50%);
                      width: 28px;
                      height: 28px;
                      border-radius: 999px;
                      border: 1px solid #9ca3af;
                      color: #e5e7eb;
                      display: flex;
                      align-items: center;
                      justify-content: center;
                      background: #232a32;
                      z-index: 10;
                      box-shadow: 0 0 0 3px #232a32
                    }

                    .l3-qty-btn.left {
                      left: 10px
                    }

                    .l3-qty-btn.right {
                      right: 10px
                    }

                    .l3-buy {
                      background: #FACC15;
                      color: #111217;
                      border-radius: 12px;
                      padding: 10px 12px;
                      height: 56px;
                      display: flex;
                      flex-direction: column;
                      justify-content: center
                    }

                    .l3-check {
                      width: 20px;
                      height: 20px;
                      border-radius: 999px;
                      border: 2px solid #111217;
                      display: inline-flex;
                      align-items: center;
                      justify-content: center
                    }

                    .l3-price {
                      line-height: 1;
                      font-weight: 700;
                      margin-left: 28px
                    }
                  </style>
                  <div class="grid grid-cols-2 gap-2 items-stretch mt-4">
                    <!-- seletor quantidade (estilo caixa escura com ícones circulares) -->
                    <div class="l3-qty flex items-center justify-center">
                      <button type="button" class="l3-qty-btn left" onclick="alterarQuantidade(-1,true)"><i
                          class="fa-solid fa-minus"></i></button>
                      <div class="l3-qty-field" style="width: 70%;text-align: center;">
                        <input type="number" id="quantidade_barra" value="<?php echo $compra_minima; ?>" class="l3-qty-input"
                          readonly>
                      </div>
                      <button type="button" class="l3-qty-btn right" onclick="alterarQuantidade(1,true)"><i
                          class="fa-solid fa-plus"></i></button>
                    </div>

                    <!-- botão comprar -->
                    <div style="border: 2px solid #FACC15; padding: 3px;" class="rounded-xl">
                      <button type="button" id="btnComprar" onclick="verificarLogin('comprar')"
                        class="l3-buy w-full text-left flex flex-row"
                        style="flex-direction: row; justify-content: start; padding: 2px;">

                        <div class="flex items-center justify-center text-sm mr-2">
                          <span class="l3-check">
                            <i class="fa-solid fa-check"></i>
                          </span>
                        </div>

                        <div class="flex flex-col items-start justify-center">
                          <span>
                            Quero participar
                          </span>

                          <div id="btnPreco" class="l3-price text-base" style="font-size: 1rem; margin-left: 0px;">R$
                            <?php echo number_format($campanhas[0]['preco'] * $compra_minima, 2, ',', '.'); ?>
                          </div>
                        </div>
                      </button>
                    </div>
                  </div>
                  <?php
                }
                ?>
              </form>
            </div>
          <?php endif; ?>




          <!-- cotas premiadas -->
          <?php


          if (!empty($campanhas[0]['mostrar_cotas_premiadas']) && !empty($campanhas[0]['cotas_premiadas'])):
            $premios_json = json_decode($campanhas[0]['premio_cotas_premiadas'], true);
            if (is_array($premios_json) && !empty($premios_json)): ?>
              <div class="w-full my-4 secao-compra">
                <?php
                // Contador de premiados (comprados) vs total
                $tp_total = 0;
                $tp_ganhos = 0;
                foreach ($premios_json as $g) {
                  // Pula cotas resgatadas
                  if (isset($g['status']) && $g['status'] === 'resgatada') {
                    continue;
                  }
                  
                  if (!empty($g['cotas']) && is_array($g['cotas'])) {
                    foreach ($g['cotas'] as $c) {
                      $tp_total++;
                      $pc = listaPedidos($conn, null, null, $id, null, null, null, null, $c);
                      if (!empty($pc)) {
                        $tp_ganhos++;
                      }
                    }
                  } else {
                    // Se não há array de cotas, mas há uma cota única
                    $tp_total++;
                    $pc = listaPedidos($conn, null, null, $id, null, null, null, null, $g['cota']);
                    if (!empty($pc)) {
                      $tp_ganhos++;
                    }
                  }
                }
                ?>
                <div class="flex items-center justify-between mb-2">
                  <div class="flex items-center gap-2">
                    <p class="text-[17px] font-medium text-black dark:text-white">🏆 Títulos Premiados</p>
                    <span class="text-[11px] text-gray-400">instantâneos</span>
                  </div>
                  <span
                    class="px-2 py-[2px] rounded-md border border-[#FACC15] text-[#FACC15] text-[17px] font-bold"><?php echo $tp_ganhos; ?>/<?php echo $tp_total; ?></span>
                </div>
                <div class="space-y-1">
                  <?php

                  foreach ($premios_json as $grupo) {
                    // Verifica se a cota tem status 'resgatada' e pula para a próxima
                    if (isset($grupo['status']) && $grupo['status'] === 'resgatada') {
                      continue;
                    }

                    // echo "<pre>";
                    // print_r($grupo);
                    // echo "</pre>";
            
                    // die;
            
                    $premioTexto = isset($grupo['premio']) ? $grupo['premio'] : '';
                    $cotasDoGrupo = (isset($grupo['cotas']) && is_array($grupo['cotas'])) ? $grupo['cotas'] : [];

                    $cota_formatada = formatarCotaComLargura($grupo['cota'], $largura_cota);
                    // Detecta pelo banco se a cota já foi comprada nesta campanha
                    $pedidoCota = listaPedidos($conn, null, null, $id, null, null, null, null, $grupo['cota']);
                    $temGanhador = !empty($pedidoCota);
                    $nomeGanhador = $temGanhador ? ($pedidoCota[0]['cliente_nome'] ?? 'Comprado') : 'Disponível';
                    echo "<div class='flex items-center gap-1 " . ($temGanhador ? 'bg-[#FACC15]' : 'bg-[#111217]') . " rounded-lg'>";

                    // número da cota à esquerda (pílula cinza, largura fixa)
                    echo "<span class=\"min-w-[80px] " . ($temGanhador ? 'bg-white text-black' : 'bg-[#919EAB] text-white') . " ml-2 text-center px-3 py-1 rounded text-xs font-bold \">{$cota_formatada}</span>";
                    // prêmio no meio: amarelo quando tem ganhador, cinza escuro quando disponível
                    $classePremio = $temGanhador ? " text-[#111217]" : " text-gray-200";
                    $iconePremio = $temGanhador ? "<i class=\\\"fa-solid fa-clock ml-1 opacity-70\\\"></i>" : "";
                    echo "<div class=\"flex-1 text-center px-3 py-1 rounded {$classePremio} text-lg font-semibold\">" . htmlspecialchars($premioTexto) . " {$iconePremio}</div>";
                    // status à direita: amarelo com troféu se tem ganhador, cinza com 'Disponível' caso contrário
                    if ($temGanhador) {
                      echo "<span class=\"px-3 py-1 rounded text-xs font-semibold flex items-center gap-1 bg-[#FACC15] text-[#111217]\"><i class=\"fa-solid fa-trophy\"></i> " . htmlspecialchars($nomeGanhador) . "</span>";
                    } else {
                      echo "<span class=\"px-3 py-1 rounded text-xs font-semibold flex items-center gap-1 text-white\"> Disponível</span>";
                    }
                    echo "</div>";
                  }
                  ?>
                </div>
                <?php if (!empty($campanhas[0]['descricao_cotas_premiadas'])): ?>
                  <p class="text-xs text-gray-400 mt-2">
                    <?php echo $campanhas[0]['descricao_cotas_premiadas']; ?>
                  </p>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>

          <!-- Seção de Ganhadores -->
          <?php require __DIR__ . '/campanha_componentes/_ganhador_sorteio.php'; ?>

          <!-- top compradores -->
          <?php require __DIR__ . '/campanha_componentes/_ranking_compradores.php'; ?>

          <!-- Sistema de Login/Cadastro Inline -->
          <?php
          $login_id_sufixo = 'Layout1';
          $cor_login_destaque = '#e0b90f';
          $cor_login_borda_card = '#e0b90f';
          $cor_login_bg_card_dark = '#27272A';
          $login_botao_voltar_estilo = 'contorno';
          $login_titulo = 'Concluir Reserva';
          $login_input_telefone_destacado = true;
          require __DIR__ . '/campanha_componentes/_login_cadastro.php';
          ?>

        </div>


    </main>