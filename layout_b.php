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

        <div
          class="bg-white dark:bg-[#27272A] rounded-2xl shadow-lg w-full p-0 md:p-4 flex flex-col items-center relative p-2">
          <!--border-[#2e3947] border-4-->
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

          <div class="w-full px-4 py-3 bg-gray-100 dark:bg-[#3F3F46] ">
            <span class="bg-[#cc007b] text-white text-xs rounded px-3 py-1 font-bold inline-block mb-2">Adquira já!</span>
            <h1 class="text-[18px] md:text-[25px] font-bold mb-1">
              <span style="display: flex;align-items: center;">
                <img src="<?php echo asset('assets/css/estrela.svg'); ?>" alt="estrela" style="width: 30px;fill: #16a34a;margin-right:5px;">
                <?php
                echo isset($campanhas[0]["nome"]) ? $campanhas[0]["nome"] : '';
                ?>
              </span>
            </h1>
            <p class="text-white dark:text-[#b8b9ad] font-semibold text-base">
              <?php
              echo isset($campanhas[0]["subtitulo"]) ? $campanhas[0]["subtitulo"] : '-';
              ?>
            </p>


          </div>


          <div class="w-full secao-compra">
            <?php if ($campanhas[0]['habilitar_barra_progresso'] == '1' || $config['habilitar_compartilhamento'] == '1' || $config['habilitar_grupos'] == '1'): ?>
              <!-- Barra de Progresso -->


              <?php
              $compartilhamento_wrapper_classe = 'flex justify-center sm:justify-start gap-1 sm:gap-2 mt-2 px-2 sm:px-0';
              $compartilhamento_cor = '#cc007b';
              $compartilhamento_cor_texto = 'black';
              require __DIR__ . '/campanha_componentes/_compartilhamento.php';
              ?>

              <?php if ($campanhas[0]['habilitar_barra_progresso'] == '1'): ?>
                <div class="mt-4 w-full">
                  <div class="w-full bg-gray-300 dark:bg-gray-500 rounded-full h-6 mb-2 relative overflow-hidden">
                    <div class="bg-[#cc007b] h-6 rounded-full progress-bar-animated relative"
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

            <?php endif; ?>
          </div>
          <div class="flex flex-row items-center gap-2 justify-center mt-2 secao-compra">
            <span class="text-gray-600 dark:text-[#b8b9ad] font-medium">por apenas</span>
            <span class="bg-[#111217] rounded px-2 py-1 text-white font-bold">R$ <?php
            echo isset($campanhas[0]['preco']) ? $campanhas[0]['preco'] : "-";
            ?></span>
          </div>

          <!-- Chamada promocional -->
          <div class="w-full mt-2 text-center secao-compra">
            <span
              class="block font-semibold text-gray-700 dark:text-[#ffffff] bg-gray-100  dark:bg-[#3F3F46] rounded-2xl p-4">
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
            class="w-full px-4 mt-3 flex flex-wrap gap-2 justify-center bg-gray-100 dark:bg-[#3F3F46] rounded-2xl p-2 secao-compra">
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
                  $beneficio_html = "<br><span class='inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-yellow-400/15 dark:bg-yellow-500/20 text-yellow-600 dark:text-yellow-300 ring-1 ring-yellow-400/40 dark:ring-yellow-500/40'>" .
                    ($beneficio_tipo === 'roleta'
                      ? "<i class='fa-solid fa-coins'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Giros' : 'Giro')
                      : "<i class='fa-solid fa-ticket'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Raspadinhas' : 'Raspadinha'))
                    . "</span>";
                }

                // Verifica se o valor do pacote é menor que o valor original para mostrar o desconto
                $preco_display = '';
                if ($pacote['valor_pacote'] < $valor_original) {
                  // Mostra valor original riscado + valor com desconto
                  $preco_display = "<span class='pacote-preco-original' style='text-decoration: line-through !important; color: #ff6b6b !important; font-size: 0.8em;'>R$ " . number_format($valor_original, 2, ',', '.') . "</span><br><span class='pacote-preco-promocional' style='color: #22c55e !important;'>R$ " . number_format($pacote['valor_pacote'], 2, ',', '.') . "</span>";
                } else {
                  // Mostra apenas o valor do pacote
                  $preco_display = "<span class='pacote-preco-promocional' style='color: #22c55e !important;'>R$ " . number_format($pacote['valor_pacote'], 2, ',', '.') . "</span>";
                }

                echo "<span style='background: #cc007b!important;color:#ffffff!important;text-shadow: 2px 2px 5px rgb(0 0 0);' class='bg-[#cc007b] text-white pacote-promocional' onclick=\"alterarQuantidadePromocional(" . $qtd . ", " . $pacote['valor_pacote'] . ", false, '" . htmlspecialchars($beneficio_tipo ?? '', ENT_QUOTES) . "', " . ($beneficio_qtd ?? 0) . ")\">$qtd por " . $preco_display . $beneficio_html . "</span>";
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
              background-color: #cc007b;
              color: #111217;
              font-size: 0.75rem;
              /* 14px */
              padding: 0.25rem 0.75rem;
              /* 4px 12px */
              border-radius: 0.5rem;
              /* arredondamento de 8px */
              font-weight: 500;
              cursor: pointer;
              width: 23%;
              /* Aproximadamente 1/4 da largura */
              box-sizing: border-box;
            }

            /* Responsividade */
            @media (max-width: 768px) {
              .pacote-promocional {
                width: 43%;
                /* Cada item ocupará a largura total em telas pequenas */
              }
            }
          </style>




















          <!-- Grid Seletores de Quantidade (Adição Rápida) -->
          <?php if (!$modo_exclusivo && $campanhas[0]['habilitar_adicao_rapida'] == '1'): ?>
          <div class="grid grid-cols-3 gap-1 w-full mt-4 secao-compra">

            <?php
            $incrementos = [25, 50, 100, 250, 500, 1000];
            foreach ($incrementos as $valor) {
              $isPopular = $valor === 50;
              $bgClass = "bg-[#111217]";
              $textColor = "text-white";
              $borderClass = "border border-[#343b41]";
              $hoverClass = "hover:bg-[#232a32]";
              $extraClass = $isPopular ? "relative" : "";

              $selectTextColor = "text-gray-300";

              echo "<button onclick=\"alterarQuantidade($valor, true)\" class='$bgClass $textColor py-4 rounded-xl $borderClass font-semibold $hoverClass transition borda-animada $extraClass'>
                        " . ($isPopular ? "<div  style='width: 75%;;'   class='absolute -top-3 left-1/2 transform -translate-x-1/2 bg-[#cc007b] text-white text-[10px] font-bold px-2 py-[2px] rounded-md'>Mais popular</div>" : "") . "
                        +$valor<br />
                        <span class='text-xs $selectTextColor'>
                          SELECIONAR
                        </span>
                      </button>";
            }
            ?>



          </div>
          <?php endif; ?>



          <div style="display: flex;justify-content: start;width: 100%;" class="mt-4 secao-compra">
            <label for="quantidade" class="block text-sm font-medium text-black dark:text-white secao-compra">
              Quantidade (Mín: <?php echo $compra_minima; ?>)
            </label>
          </div>

          <!-- Custom Quantidade Seletor -->
          <div
            class="flex items-center justify-center gap-2 mt-4 mb-2 w-full px-4 bg-gray-100 dark:bg-[#27272A] p-2 rounded-2xl flex-col border border-gray-300 dark:border-[#000000] secao-compra">
            <div class="flex items-center space-x-2">
              <button onclick="alterarQuantidade(-5,true)"
                class="bg-[#cc007b] hover:bg-[#cc007b] text-white rounded-lg font-bold w-10 h-10 text-xl">-5</button>
              <button onclick="alterarQuantidade(-1,true)"
                class="bg-[#cc007b] hover:bg-[#cc007b] text-white rounded-lg font-bold w-10 h-10 text-xl">-</button>

              <input type="number" id="quantidade_barra" value="<?php echo $compra_minima; ?>"
                class="flex-1 text-center bg-gray-100 dark:bg-[#3F3F46] text-black dark:text-white rounded-lg border-none"
                readonly>

              <button onclick="alterarQuantidade(1,true)"
                class="bg-[#cc007b] hover:bg-[#cc007b] text-white rounded-lg font-bold w-10 h-10 text-xl">+</button>
              <button onclick="alterarQuantidade(5,true)"
                class="bg-[#cc007b] hover:bg-[#cc007b] text-white rounded-lg font-bold w-10 h-10 text-xl">+5</button>
            </div>


            <div style="display: none;" class="text-red-500 alerta_max flex justify-between text-xs text-gray-400 mt-2">
              <span></span>
              <span>Máximo: <?php echo $compra_maxima; ?></span>
            </div>

          </div>
          <!-- Botão Quero Participar -->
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
                <div style="border: 2px solid #cc007b; padding: 3px;" class="rounded-xl mt-4">
                  <button type="button" id="btnComprar" onclick="verificarLogin('comprar')"
                    class="w-full bg-[#cc007b] hover:bg-[#cc007b] text-white text-lg md:text-xl py-3 rounded-xl font-bold shadow transition">
                    Comprar por R$
                    <?php echo number_format($campanhas[0]['preco'] * $compra_minima, 2, ',', '.'); ?>
                  </button>
                </div>
                <?php
              }
              ?>

              <?php
              // Verifica se é um cliente (pode ver títulos) ou usuário do sistema (não pode ver títulos)
              $isCliente = isset($_SESSION['usuario']['cliente_id']);
              $isUsuarioSistema = isset($_SESSION['usuario']['usuario_id']);

              // Só mostra botão se não houver ganhador
              if ((!isset($_SESSION['usuario']) || $isCliente) && (empty($campanhas[0]['vencedor_sorteio']) || empty($campanhas[0]['numero_sorteio']))) {
                ?>
                <!-- Botão "Ver meus números" e valor -->
                <div class="w-full flex flex-col gap-2 mt-2">
                  <button onclick="verificarLogin('titulos')"
                    class="border border-[#cc007b] text-[#cc007b] rounded-lg font-semibold px-4 py-2 flex items-center justify-center gap-2 transition-all mb-1">
                    <span class="iconify" data-icon="tabler:numbers"></span>
                    Ver meus números
                  </button>
                </div>
            </div>
            <?php
              } ?>


          <!-- cotas premiadas -->
          <?php
          if (!empty($campanhas[0]['mostrar_cotas_premiadas']) && !empty($campanhas[0]['cotas_premiadas'])):
            $premios_json = json_decode($campanhas[0]['premio_cotas_premiadas'], true);
            if (is_array($premios_json) && !empty($premios_json)): ?>
              <div class="w-full px-4 mb-2 secao-compra">
                <p class="text-sm font-medium text-black dark:text-white mb-2">🔥 Cotas premiadas - Achou ganhou!</p>
                <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-3 gap-3">
                  <?php
                  foreach ($premios_json as $grupo) {
                    // Verifica se a cota tem status 'resgatada' e pula para a próxima
                    if (isset($grupo['status']) && $grupo['status'] === 'resgatada') {
                      continue;
                    }
                    
                    $premioTexto = isset($grupo['premio']) ? $grupo['premio'] : '';
                    $cotaNumero = isset($grupo['cota']) ? $grupo['cota'] : 0;
                    
                    $cota_formatada = formatarCotaComLargura($cotaNumero, $largura_cota);
                    echo "<div class='border border-[#cc007b] text-[#cc007b] bg-transparent p-3 rounded-lg text-center'>";
                    echo "<div class='flex items-center justify-center mb-2'>";
                    echo "<span class='text-green-400 mr-2'>★</span>";
                    echo "<span class='text-lg font-bold'>" . $cota_formatada . "</span>";
                    echo "</div>";
                    echo "<div class='text-lg font-bold'>" . htmlspecialchars($premioTexto) . "</div>";
                    echo "</div>";
                  }
                  ?>
                </div>
                <p class="text-sm text-gray-400 mt-2">
                  <?php echo $campanhas[0]['descricao_cotas_premiadas']; ?>
                </p>
              </div>
            <?php endif;
          endif; ?>

          <!-- Seção de Ganhadores -->
          <?php require __DIR__ . '/campanha_componentes/_ganhador_sorteio.php'; ?>

          </form>

          <!-- top compradores -->
          <?php require __DIR__ . '/campanha_componentes/_ranking_compradores.php'; ?>

          <!-- Sistema de Login/Cadastro Inline -->
          <?php
          $login_id_sufixo = 'Layout1';
          $cor_login_destaque = '#cc007b';
          $cor_login_borda_card = '#e0b90f';
          $cor_login_bg_card_dark = '#f3f4f600';
          $login_botao_voltar_estilo = 'solido';
          $login_titulo = 'Digite seu número';
          $login_input_telefone_destacado = false;
          require __DIR__ . '/campanha_componentes/_login_cadastro.php';
          ?>

        </div>

    </main>
