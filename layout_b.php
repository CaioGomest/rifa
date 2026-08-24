 <main class="container mx-auto px-0 py-8">
      <section class=" w-full md:w-4/5 lg:w-2/4 mx-auto relative -top-12" style=" margin-bottom: 0px;">

        <?php
        // Buscar informações do cliente ganhador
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

            <!-- Botões de navegação -->
            <?php if (count($imagens) > 1): ?>
              <!-- <button id="prev"
                class="absolute left-0 top-1/2 transform -translate-y-1/2 bg-gray-800 text-white p-2 rounded-full shadow-md">
                &#10094;
              </button>
              <button id="next"
                class="absolute right-0 top-1/2 transform -translate-y-1/2 bg-gray-800 text-white p-2 rounded-full shadow-md">
                &#10095;
              </button> -->
            <?php endif; ?>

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


              <div class="flex justify-center sm:justify-start gap-1 sm:gap-2 mt-2 px-2 sm:px-0">
                <?php if (!$modo_exclusivo && $config['habilitar_compartilhamento'] == '1'): ?>
                  <button onclick="compartilharCampanha()"
                    class="flex-1 sm:flex-none sm:w-[35%] md:w-[30%] bg-[#cc007b] hover:bg-[#cc007b] text-white py-1.5 rounded-lg flex items-center justify-center gap-1 sm:gap-2">
                    <i class="fas fa-share text-xs sm:text-sm"></i>
                    <span class="text-[11px] sm:text-sm whitespace-nowrap">Compartilhar</span>
                  </button>
                <?php endif; ?>

                <!-- Botão de Grupo -->
                <?php if ($config['habilitar_grupos'] == '1'): ?>
                  <a href="<?php echo $config['link_grupo']; ?>" target="_blank"
                    class="flex-1 sm:flex-none sm:w-[35%] md:w-[30%]">
                    <div
                      class="cursor-pointer bg-[#cc007b] hover:bg-[#cc007b] rounded-lg py-1.5 px-2 flex items-center justify-center">
                      <div class="bg-black rounded-full p-0.5 sm:p-1 mr-1 sm:mr-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-[#cc007b]" fill="none" viewBox="0 0 24 24"
                          stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z" />
                        </svg>
                      </div>
                      <span class="text-black font-medium text-[11px] sm:text-sm whitespace-nowrap">Entrar no Grupo</span>
                    </div>
                  </a>
                <?php endif; ?>
              </div>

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
          <?php if ($campanhas[0]['habilitar_cotas_em_dobro'] == '1'): ?>
            <div class="secao-compra my-4 w-full">
              <div style="display: flex;justify-content: center;padding: 10px;"
                class=" bg-yellow-600 text-white rounded-lg flex items-center gap-2">
                <span class="text-3xl" style="padding: 0px 5px 0px 10px;">🎉</span>
                <div>
                  <p class="font-bold">
                    <?php echo !empty($campanhas[0]['titulo_cotas_dobro']) ? $campanhas[0]['titulo_cotas_dobro'] : 'COTAS EM DOBRO ATIVADAS!'; ?>
                  </p>
                  <p class="text-md">
                    <?php echo !empty($campanhas[0]['subtitulo_cotas_dobro']) ? $campanhas[0]['subtitulo_cotas_dobro'] : 'Aproveite! Todas as cotas estão valendo em dobro.'; ?>
                  </p>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <!-- Oferta Exclusiva -->
          <?php if ($modo_exclusivo): ?>
            <div class="secao-compra my-4 w-full">
              <div class="bg-purple-100 dark:bg-purple-900 p-4 rounded-md">
                <p class="text-sm text-purple-800 dark:text-purple-200">
                  <span class="font-bold">⭐ Oferta Exclusiva!</span><br>
                  Compre com desconto: Condição especial de pacotes por tempo LIMITADO! Não perca essa oportunidade de
                  aumentar suas chances de ganhar!
                </p>
              </div>
            </div>
          <?php endif; ?>
          <!-- Pacotes exclusivos -->
          <?php
          if ($campanhas[0]['habilita_pacote_promocional_exclusivo'] == '1' && $modo_exclusivo): ?>
            <div class="secao-compra my-4 w-full">
              <p class="text-sm font-medium text-black dark:text-white">Pacotes Exclusivos</p>
              <?php
              $pacotes_promocionais_exclusivos = $campanhas[0]['pacotes_exclusivos'];
              $pacotes_promocionais_exclusivos = json_decode($pacotes_promocionais_exclusivos, true);

              if (is_array($pacotes_promocionais_exclusivos) && !empty($pacotes_promocionais_exclusivos && $codigo_exclusivo != 0)) {
                $grid_cols = count($pacotes_promocionais_exclusivos) > 1 ? 'grid-cols-2' : 'grid-cols-1';
                echo '<div class="grid mt-2 text-center ' . $grid_cols . ' gap-2">';

                foreach ($pacotes_promocionais_exclusivos as $pacote) {
                  if ($codigo_exclusivo == $pacote['codigo_pacote']) {
                    $qtd = intval($pacote['quantidade_numeros']);
                    $valor_original = $qtd * $campanhas[0]['preco'];
                    $beneficio_tipo = isset($pacote['beneficio_tipo']) ? $pacote['beneficio_tipo'] : '';
                    $beneficio_qtd = isset($pacote['beneficio_quantidade']) ? (int) $pacote['beneficio_quantidade'] : 0;
                    $beneficio_html = '';
                    if (!empty($beneficio_tipo) && $beneficio_qtd > 0) {
                      $badge_start = "<div class='mt-2 flex justify-center'><span class='inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-yellow-300/20 dark:bg-yellow-500/20 text-yellow-100 dark:text-yellow-200 ring-1 ring-yellow-300/40 dark:ring-yellow-500/40'>";
                      $badge_end = "</span></div>";
                      if ($beneficio_tipo === 'roleta') {
                        $beneficio_html = $badge_start . "<i class='fa-solid fa-coins'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Giros' : 'Giro') . $badge_end;
                      } elseif ($beneficio_tipo === 'raspadinha') {
                        $beneficio_html = $badge_start . "<i class='fa-solid fa-ticket'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Raspadinhas' : 'Raspadinha') . $badge_end;
                      }
                    }
                    echo "<button onclick=\"alterarQuantidadePromocional(" . $qtd . ", " . $pacote['valor_pacote'] . ", false, '" . htmlspecialchars($beneficio_tipo ?? '', ENT_QUOTES) . "', " . ($beneficio_qtd ?? 0) . ")\" class='bg-purple-600 text-white py-2 rounded text-center'>
                              <span class='block text-lg font-bold'>$qtd números</span>
                              <span class='block text-red-300 text-sm mb-1 line-through'>R$ " . number_format($valor_original, 2, ',', '.') . "</span>
                              <span class='block text-green-300 text-lg font-bold'>R$ " . number_format($pacote['valor_pacote'], 2, ',', '.') . "</span>" .
                      $beneficio_html .
                      "</button>";
                  }
                }
                echo '</div>';
              } else {
                echo "<p class='text-sm text-gray-400'>Nenhum pacote exclusivo disponível no momento.</p>";
              }
              ?>
            </div>
          <?php endif; ?>




          <!-- Barra de promoções -->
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




















          <!-- Grid Seletores de Quantidade -->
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

          <!-- Pacotes de Roleta removidos: uso passa a ser pacotes gerais da campanha -->
          <?php if (false): ?>
            <div class="mb-8 px-4 mt-2">
              <h3 class="text-2xl font-bold text-center mb-6 text-gray-800 dark:text-white">🎰 Pacotes de Roleta</h3>
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 max-w-7xl mx-auto">
                <?php foreach ($itens_roleta as $pacote): ?>
                  <div class="relative">
                    <?php if (isset($pacote['destaque']) && $pacote['destaque'] == '1'): ?>
                      <div class="absolute -top-3 left-1/2 transform -translate-x-1/2 z-10">
                <span class="bg-[#cc007b] text-white px-4 py-1 rounded-full text-xs font-bold shadow-lg"
                  style="white-space: nowrap;">Mais Popular</span>
                      </div>
                    <?php endif; ?>
                    <div
                      class="bg-white dark:bg-[#27272A] border border-gray-200 dark:border-gray-700 rounded-xl p-6 text-center shadow-lg hover:shadow-xl transition-all duration-300 h-full flex flex-col justify-between <?php echo isset($pacote['destaque']) && $pacote['destaque'] == '1' ? 'ring-2 ring-[#cc007b] ring-opacity-50' : ''; ?>">
                      <div class="flex-1">
                        <div class="text-4xl font-bold text-gray-900 dark:text-white mb-2">
                          <?php echo htmlspecialchars(isset($pacote['quantidade_giros']) ? $pacote['quantidade_giros'] : ''); ?>
                        </div>
                        <div class="text-gray-600 dark:text-gray-300 text-lg mb-4">
                          Giros
                        </div>
                      </div>
                      <div class="border-t border-gray-200 dark:border-gray-600 pt-4">
                        <div class="text-2xl font-bold text-[#cc007b] mb-4">
                          R$
                          <?php echo number_format(isset($pacote['valor_pacote']) ? $pacote['valor_pacote'] : 0, 2, ',', '.'); ?>
                        </div>
                        <button type="button"
                          class="w-full bg-[#cc007b] hover:bg-[#cc007b] text-white font-bold py-3 px-4 rounded-lg transition-colors duration-200 transform hover:scale-105"
                          onclick="selecionarPacoteRoleta('<?php echo htmlspecialchars(isset($pacote['codigo_pacote']) ? $pacote['codigo_pacote'] : ''); ?>', <?php echo isset($pacote['valor_pacote']) ? $pacote['valor_pacote'] : 0; ?>, <?php echo isset($pacote['quantidade_giros']) ? $pacote['quantidade_giros'] : 0; ?>)">
                          Comprar
                        </button>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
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
              <input type="hidden" name="campanha_id" value="<?php echo $id; ?>">
              <input type="hidden" name="valor_total" id="valor_total"
                value="<?php echo $campanhas[0]['preco'] * $compra_minima; ?>">
              <input type="hidden" name="cliente_id" id="cliente_id" value="">
              <input type="hidden" name="quantidade" id="quantidade" value="<?php echo $compra_minima; ?>">
              <input type="hidden" name="numeros_solicitados" id="numeros_solicitados" value="">
              <input type="hidden" name="nome_produto" value="<?php echo htmlspecialchars($campanhas[0]['nome']); ?>">
              <input type="hidden" name="codigo_afiliado" value="<?php echo $codigo_afiliado; ?>">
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
          <?php
          // Buscar informações do cliente ganhador
          $cliente_ganhador = null;
          if (!empty($campanhas[0]['vencedor_sorteio']) && !empty($campanhas[0]['numero_sorteio'])) {
            // Buscar cliente por telefone (vencedor_sorteio)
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
            <div class="w-full px-4 mb-2 secao-compra">
              <div class="flex items-center gap-2 mb-4">
                <span class="text-2xl">😊</span>
                <h3 class="text-lg font-semibold text-black dark:text-white">Ganhadores</h3>
                <span class="text-sm text-gray-500">Os sortudos!</span>
              </div>

              <div class="bg-white dark:bg-[#3F3F46] rounded-lg p-4 shadow-lg">
                <div class="flex items-start gap-4">
                  <div class="w-16 h-16 bg-gray-200 dark:bg-gray-600 rounded-full flex items-center justify-center"><i
                      class="fas fa-user text-2xl text-gray-400"></i>
                  </div>

                  <div class="flex-1">
                    <h4 class="text-lg font-bold text-black dark:text-white mb-1">
                      <?php echo htmlspecialchars($cliente_ganhador ? $cliente_ganhador['nome'] : $campanhas[0]['vencedor_sorteio']); ?>
                    </h4>
                    <p class="text-gray-600 dark:text-gray-300 mb-2">
                      <?php echo htmlspecialchars($campanhas[0]['nome']); ?>
                    </p>

                    <div class="flex items-center gap-4 text-sm text-gray-500">
                      <div class="flex items-center gap-1">
                        <span class="text-green-500">★</span>
                        <span>Título: <?php echo htmlspecialchars($campanhas[0]['numero_sorteio']); ?></span>
                      </div>

                      <?php if (!empty($campanhas[0]['data_sorteio'])): ?>
                        <div class="flex items-center gap-1">
                          <span class="text-green-500">📅</span>
                          <span>Sorteado Em: <?php echo date('d/m/Y', strtotime($campanhas[0]['data_sorteio'])); ?></span>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>

          </form>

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

              // Testar se há dados para ontem
              $teste_ontem = "SELECT COUNT(*) as total FROM lista_pedidos WHERE campanha_id = $id AND status = 1 AND DATE(data_criacao) = DATE('$data_inicio')";
              $result_teste = $conn->query($teste_ontem);
              if ($result_teste) {
                $dados_ontem = $result_teste->fetch_assoc();
                if ($dados_ontem['total'] == 0) {
                  // Se não há dados de ontem, usar último mês
                  $filtro_periodo_top_ganhadores['filtro'] = 'ultimo_mes';
                  // Debug removido para produção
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
                $data_fim = $data_inicio; // ontem apenas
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
              // Debug removido para produção
              $data_inicio_fallback = date('Y-m-d H:i:s', strtotime('-30 days'));
              $data_fim_fallback = date('Y-m-d H:i:s');
              $top_compradores = listaClientesTopCompradores($conn, $id, $data_inicio_fallback, $data_fim_fallback, $campanhas[0]['quantidade_ranking']);

              if (!empty($top_compradores)) {
                // Debug removido para produção
                $data_inicio = $data_inicio_fallback;
                $data_fim = $data_fim_fallback;
              }
            }

            if (!empty($top_compradores)): ?>
              <div class="w-full px-4 mb-2 secao-compra">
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
                        <span
                          class="text-black dark:text-white"><?php echo htmlspecialchars($comprador['cliente_nome']); ?></span>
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
            <?php else: ?>
              <!-- Debug: mostrar quando não há resultados -->
              <div class="w-full px-4 mb-2 secao-compra">
                <p class="text-sm font-medium text-black dark:text-white mb-2">🏆 Top Compradores</p>
                <!-- <p class="text-sm text-gray-400">Nenhum comprador encontrado para o período selecionado.</p> -->
                <!-- <p class="text-xs text-gray-500">Período: <?php echo date('d/m/Y H:i', strtotime($data_inicio)); ?> até <?php echo date('d/m/Y H:i', strtotime($data_fim)); ?></p> -->
                <!-- <p class="text-xs text-gray-500">Filtro configurado: <?php echo $filtro_periodo_top_ganhadores['filtro']; ?></p> -->
              </div>
            <?php endif; ?>
          <?php endif; ?>

          <!-- Info Sorteio -->
          <!-- <div class="px-4 pb-2 text-center w-full">
                      <p class="text-sm text-gray-600 dark:text-[#b8b9ad]">Sorteio feito pela Loteria Federal. Todos os dados do veículo, como suas
            modificações serão divulgadas pelo Instagram.</p>
        </div> -->

          <!-- Sistema de Login/Cadastro Inline -->
          <div id="loginCadastroContainerLayout1" class="hidden w-full login-container">
            <!-- Sistema de Login -->
            <div class="rounded-lg shadow-lg p-6 mb-6 bg-gray-100 dark:bg-[#f3f4f600] border-2 border-[#e0b90f]">
              <h3 class="text-xl font-bold mb-6 text-center text-gray-800 dark:text-white">Digite seu número</h3>

              <!-- Formulário de Login -->
              <form id="formLoginInline" class="space-y-4 mb-6">
                <div class="relative">
                  <label class="block text-gray-700 dark:text-gray-300 mb-2">Número de celular</label>
                  <div class="relative">
                    <i class="fas fa-phone absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    <input type="tel" name="telefone" required
                      class="w-full bg-gray-200 dark:bg-[#3F3F46] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
                      placeholder="(11) 99999-9999">
                  </div>
                </div>

                <div style="border: 2px solid #cc007b; padding: 3px;" class="rounded-xl">
                  <button type="submit"
                    class="bg-[#cc007b] hover:bg-[#cc007b]  text-white w-full py-3 rounded-lg text-lg font-bold transition-colors">
                    Entrar
                  </button>
                </div>

              </form>

              <div class="text-center">
                <button onclick="mostrarCadastro()"
                  class="border border-[#cc007b] text-[#cc007b] bg-transparent hover:bg-[#cc007b] hover:text-white px-6 py-2 rounded-lg text-sm font-medium transition-colors">
                  Cadastre-se
                </button>
              </div>

              <!-- Resumo do Pedido -->
              <!-- <div class="mt-6 p-4 bg-green-600 rounded-lg">
                  <div class="text-white text-center">
                    <p class="font-bold">Valor do pedido: R$ <span id="valorPedidoLoginLayout1">0,00</span></p>
                  </div>
                </div> -->



              <!-- Mensagem de Erro -->
            </div>



            <!-- Formulário de Cadastro Inline -->
            <div id="cadastroContainerLayout1" class="hidden w-full">
              <div class="rounded-lg shadow-lg p-6 mb-6 bg-gray-100 dark:bg-[#f3f4f600] border-2 border-[#e0b90f]">
                <h3 class="text-xl font-bold mb-6 text-center text-gray-800 dark:text-white">Cadastro</h3>

                <form id="formCadastroInline" class="space-y-4">
                  <!-- Campo Telefone - Sempre obrigatório -->
                  <div class="relative">
                    <label class="block text-gray-700 dark:text-gray-300 mb-2">
                      <i class="fas fa-phone mr-2"></i>Telefone
                    </label>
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

                  <div style="border: 2px solid #cc007b; padding: 3px;" class="rounded-xl">
                    <button type="submit"
                      class="bg-[#cc007b] hover:bg-[#cc007b]  text-white w-full py-3 rounded-lg text-lg font-bold transition-colors">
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


            <!-- Botões de Navegação -->
            <div class="flex justify-between mt-4">
              <button onclick="voltarParaCompra()"
                class="bg-red-500 hover:bg-red-600 text-white px-6 py-2 rounded-lg flex items-center transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                Voltar
              </button>

            </div>
          </div>


        </div>
        </>

    </main>
