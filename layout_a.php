<!-- Main Content -->
    <main class="container mx-auto px-0 py-8">
      <section class="mb-10 w-full md:w-4/5 lg:w-2/4 mx-auto relative -top-12" style="margin-bottom: 0px;">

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
                Bilhete: <?php echo htmlspecialchars($campanhas[0]['numero_sorteio']); ?>
              </p>
              <?php if (!empty($campanhas[0]['data_sorteio'])): ?>
                <p class="text-xs text-green-200 mt-1">
                  Sorteado em: <?php echo date('d/m/Y', strtotime($campanhas[0]['data_sorteio'])); ?>
                </p>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="bg-gray-100 dark:bg-[#27272A] rounded-lg shadow-lg p-[18px]">
          <!-- Título -->
          <h2 class="text-[15px] font-bold uppercase text-center mb-[18px] w-full" style="float: left; color:#cc007b;">
            <span style=" display: flex; width: 100%; align-items: center; justify-content: center;">
              <img src="<?php echo asset('assets/css/estrela.svg'); ?>" alt="estrela"
                style="width: 30px;fill: #16a34a;margin-right:5px;"><?php echo $campanhas[0]['nome']; ?>

            </span>
          </h2>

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
            <!--<?php if (count($imagens) > 1): ?>-->
              <!--  <button id="prev"-->
              <!--    class="absolute left-0 top-1/2 transform -translate-y-1/2 bg-gray-800 text-white p-2 rounded-full shadow-md">-->
              <!--    &#10094;-->
              <!--  </button>-->
              <!--  <button id="next"-->
              <!--    class="absolute right-0 top-1/2 transform -translate-y-1/2 bg-gray-800 text-white p-2 rounded-full shadow-md">-->
              <!--    &#10095;-->
              <!--  </button>-->
              <!--<?php endif; ?>-->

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
            (function () {
              const carousel = document.getElementById("carousel");
              if (!carousel) return;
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

              // if (prev) {
              //   prev.addEventListener("click", () => {
              //     index = index > 0 ? index - 1 : indicators.length - 1;
              //     updateCarousel();
              //   });
              // }

              // if (next) {
              //   next.addEventListener("click", () => {
              //     index = index < indicators.length - 1 ? index + 1 : 0;
              //     updateCarousel();
              //   });
              // }

              indicators.forEach(dot => {
                dot.addEventListener("click", (e) => {
                  index = parseInt(e.target.dataset.index);
                  updateCarousel();
                });
              });

              let isMouseDown = false;
              let startX;
              let scrollLeft;

              carousel.addEventListener('mousedown', (e) => {
                isMouseDown = true;
                startX = e.pageX - carousel.offsetLeft;
                scrollLeft = carousel.scrollLeft;
              });

              carousel.addEventListener('mouseleave', () => {
                isMouseDown = false;
              });

              carousel.addEventListener('mouseup', () => {
                isMouseDown = false;
              });

              carousel.addEventListener('mousemove', (e) => {
                if (!isMouseDown) return;
                e.preventDefault();
                const x = e.pageX - carousel.offsetLeft;
                const walk = (x - startX) * 3; // Quanto mais alto o valor, mais rápido o movimento
                carousel.scrollLeft = scrollLeft - walk;
              });

              // Função para swipe no toque
              carousel.addEventListener('touchstart', (e) => {
                isMouseDown = true;
                startX = e.touches[0].pageX - carousel.offsetLeft;
                scrollLeft = carousel.scrollLeft;
              });

              carousel.addEventListener('touchend', () => {
                isMouseDown = false;
              });

              carousel.addEventListener('touchmove', (e) => {
                if (!isMouseDown) return;
                e.preventDefault();
                const x = e.touches[0].pageX - carousel.offsetLeft;
                const walk = (x - startX) * 3;
                carousel.scrollLeft = scrollLeft - walk;
              });
            })();
          </script>

          <?php
          if (!empty($campanhas[0]['vencedor_sorteio']) && !empty($campanhas[0]['numero_sorteio']))
            die;
          ?>
          <!-- Barra de Progresso -->
          <?php if ($campanhas[0]['habilitar_barra_progresso'] == '1'): ?>
            <div class="mt-4 secao-compra">
              <div class="w-full bg-gray-300 dark:bg-[#3F3F46] rounded-full h-6 mb-2 relative overflow-hidden">
                <div class="bg-green-600 h-6 rounded-full progress-bar-animated relative"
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

          <!-- Compartilhar e Grupo -->
          <div class="flex justify-center sm:justify-start gap-1 sm:gap-2 my-2 px-2 sm:px-0 secao-compra">
            <?php if (!$modo_exclusivo && $config['habilitar_compartilhamento'] == '1'): ?>
              <button onclick="compartilharCampanha()"
                class="flex-1 sm:flex-none sm:w-[35%] md:w-[30%] bg-green-600 hover:bg-green-700 text-white py-1.5 rounded-lg flex items-center justify-center gap-1 sm:gap-2">
                <i class="fas fa-share text-xs sm:text-sm"></i>
                <span class="text-[11px] sm:text-sm whitespace-nowrap">Compartilhar</span>
              </button>
            <?php endif; ?>

            <!-- Botão de Grupo -->
            <?php if ($config['habilitar_grupos'] == '1'): ?>
              <a href="<?php echo $config['link_grupo']; ?>" target="_blank"
                class="flex-1 sm:flex-none sm:w-[35%] md:w-[30%]">
                <div
                  class="cursor-pointer bg-green-600 hover:bg-green-700 rounded-lg py-1.5 px-2 flex items-center justify-center">
                  <div class="bg-white rounded-full p-0.5 sm:p-1 mr-1 sm:mr-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-green-600" fill="none" viewBox="0 0 24 24"
                      stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z" />
                    </svg>
                  </div>
                  <span class="text-white font-medium text-[11px] sm:text-sm whitespace-nowrap">Entrar no Grupo</span>
                </div>
              </a>
            <?php endif; ?>
          </div>

          <!-- Descrição -->
          <div class="mb-6 secao-compra">
            <p class="bg-white dark:bg-[#3F3F46] p-2 rounded-lg text-[15px] font-semibold mb-2">
              <?php echo $campanhas[0]['descricao']; ?>
            </p>
            <?php if (!empty($campanhas[0]['subtitulo'])): ?>
              <p class="text-sm text-gray-400 mt-2"><?php echo $campanhas[0]['subtitulo']; ?></p>
            <?php endif; ?>
          </div>

          <!-- Notificação de Cotas em Dobro -->
          <?php if ($campanhas[0]['habilitar_cotas_em_dobro'] == '1'): ?>
            <div class="secao-compra mb-6">
              <div style="display: flex;justify-content: center;padding: 10px;"
                class=" bg-yellow-600 text-whi rounded-lg flex items-center gap-2">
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
            <div class="secao-compra mb-6">
              <div class="bg-purple-100 dark:bg-purple-900 p-4 rounded-md">
                <p class="text-sm text-purple-800 dark:text-purple-200">
                  <span class="font-bold">⭐ Oferta Exclusiva!</span><br>
                  Compre com desconto: Condição especial de pacotes por tempo LIMITADO! Não perca essa oportunidade de
                  aumentar suas chances de ganhar!
                </p>
              </div>
            </div>
          <?php endif; ?>

          <!-- Adição Rápida -->
          <?php if (!$modo_exclusivo && $campanhas[0]['habilitar_adicao_rapida'] == '1'): ?>
            <div class="mb-6 secao-compra">
              <p class="text-sm font-medium text-black dark:text-white">Adição Rápida</p>
              <div class="grid grid-cols-3 gap-4 mt-2">
                <?php
                $incrementos = [25, 50, 100, 250, 500, 1000];
                foreach ($incrementos as $valor) {
                  echo "<button onclick=\"alterarQuantidade($valor, true)\"
                        class=\"bg-green-600 hover:bg-green-700 text-white py-2 rounded\">
                          +$valor
                      </button>";
                }
                ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- Pacotes padrão -->
          <?php if ($campanhas[0]['habilitar_pacote_promocional'] == '1' && !isset($_REQUEST['cx'])): ?>
            <div class="mb-6 secao-compra">
              <p class="text-sm font-medium text-black dark:text-white">Pacotes Promocionais</p>

              <?php
              $pacotes_promocionais = $campanhas[0]['pacote_promocional'];
              $pacotes_promocionais = json_decode($pacotes_promocionais, true);
              if (!is_array($pacotes_promocionais)) {
                $pacotes_promocionais = [];
              }
              echo "<div class='grid " . (count($pacotes_promocionais) <= 1 ? 'grid-cols-1' : 'grid-cols-2') . " gap-2 mt-2'>";
              if (!empty($pacotes_promocionais)) {
                foreach ($pacotes_promocionais as $pacote) {
                  if (!is_array($pacote)) {
                    continue;
                  }
                  $qtd = intval($pacote['quantidade_numeros'] ?? 0);
                  if ($qtd <= 0) {
                    continue;
                  }
                  $valor_original = $qtd * floatval($campanhas[0]['preco']);
                  $beneficio_tipo = isset($pacote['beneficio_tipo']) ? $pacote['beneficio_tipo'] : '';
                  $beneficio_qtd = isset($pacote['beneficio_quantidade']) ? (int) $pacote['beneficio_quantidade'] : 0;
                  $beneficio_html = '';
                  if (!empty($beneficio_tipo) && $beneficio_qtd > 0) {
                    $badge_start = "<div class='mt-2 flex justify-center'><span class='inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-yellow-400/15 dark:bg-yellow-500/20 text-yellow-600 dark:text-yellow-300 ring-1 ring-yellow-400/40 dark:ring-yellow-500/40'>";
                    $badge_end = "</span></div>";
                    if ($beneficio_tipo === 'roleta') {
                      $beneficio_html = $badge_start . "<i class='fa-solid fa-coins'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Giros' : 'Giro') . $badge_end;
                    } elseif ($beneficio_tipo === 'raspadinha') {
                      $beneficio_html = $badge_start . "<i class='fa-solid fa-ticket'></i> {$beneficio_qtd} " . ($beneficio_qtd > 1 ? 'Raspadinhas' : 'Raspadinha') . $badge_end;
                    }
                  }
                  $valor_pacote = isset($pacote['valor_pacote']) ? floatval($pacote['valor_pacote']) : 0;
                  
                  // Verifica se o valor do pacote é menor que o valor original para mostrar o desconto
                  $preco_html = '';
                  if ($valor_pacote < $valor_original) {
                    // Mostra valor original riscado + valor com desconto
                    $preco_html = "<div class='pacote-preco-original text-red-500 dark:text-red-400 text-sm line-through mb-1' style='text-decoration: line-through !important; color: #ef4444 !important;'>R$ " . number_format($valor_original, 2, ',', '.') . "</div>
                                   <div class='pacote-preco-promocional text-green-500 dark:text-[#86EFAA] text-xl font-bold' style='color: #22c55e !important;'>R$ " . number_format($valor_pacote, 2, ',', '.') . "</div>";
                  } else {
                    // Mostra apenas o valor do pacote
                    $preco_html = "<div class='pacote-preco-promocional text-green-500 dark:text-[#86EFAA] text-xl font-bold' style='color: #22c55e !important;'>R$ " . number_format($valor_pacote, 2, ',', '.') . "</div>";
                  }
                  
                  echo "<button onclick=\"alterarQuantidadePromocional(" . $qtd . ", " . $valor_pacote . ", false, '" . htmlspecialchars($beneficio_tipo ?? '', ENT_QUOTES) . "', " . ($beneficio_qtd ?? 0) . ")\" class='bg-white dark:bg-[#3F3F46] text-center p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-600 transition-all'>
                          <div class='text-black dark:text-white text-lg font-bold mb-1'>$qtd números</div>
                          " . $preco_html . 
                    $beneficio_html .
                    "</button>";
                }
              } else {
                echo "<p class='text-sm text-gray-400'>Nenhum pacote promocional disponível no momento.</p>";
              }
              ?>
            </div>
          <?php endif; ?>

          <!-- Pacotes exclusivos -->
          <?php
          if ($campanhas[0]['habilita_pacote_promocional_exclusivo'] == '1' && $modo_exclusivo): ?>
            <div class="secao-compra mb-6">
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

          <!-- Pacotes de Roleta removidos: uso passa a ser pacotes gerais da campanha -->
          <?php if (false): ?>
            <div class="mb-8 px-4 mt-2">
              <div class="max-w-7xl mx-auto">
                <!-- Header com título e descrição -->
                <div class="text-center mb-8 pacote-roleta-header">
                  <div class="flex items-center justify-center mb-4">
                    <div
                      class="w-12 h-12 bg-gradient-to-br from-green-400 to-green-600 rounded-full flex items-center justify-center mr-3">
                      <span class="text-2xl">🎰</span>
                    </div>
                    <h3 class="text-3xl md:text-4xl font-bold text-gray-800 dark:text-white">Pacotes de Roleta</h3>
                  </div>
                  <p class="text-gray-600 dark:text-gray-300 text-lg max-w-2xl mx-auto">
                    Escolha o pacote ideal para suas rodadas na roleta
                  </p>
                </div>

                <!-- Seletor de quantidade rápida -->
                <div class="mb-8">
                  <div
                    class="bg-white dark:bg-[#27272A] rounded-2xl p-4 shadow-lg border border-gray-200 dark:border-gray-700">
                    <h4 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 text-center">Quantidade Rápida</h4>
                    <div class="flex flex-wrap justify-center gap-3 quantidade-rapida-container">
                      <button onclick="quantidadeRapida(25)"
                        class="quantidade-rapida-btn bg-gray-100 dark:bg-[#3F3F46] hover:bg-green-100 dark:hover:bg-green-800 text-gray-700 dark:text-gray-300 hover:text-green-700 dark:hover:text-green-300 px-6 py-3 rounded-xl font-medium transition-all duration-200 border-2 border-transparent hover:border-green-300">
                        +25
                      </button>
                      <button onclick="quantidadeRapida(50)"
                        class="quantidade-rapida-btn bg-gray-100 dark:bg-[#3F3F46] hover:bg-green-100 dark:hover:bg-green-800 text-gray-700 dark:text-gray-300 hover:text-green-700 dark:hover:text-green-300 px-6 py-3 rounded-xl font-medium transition-all duration-200 border-2 border-transparent hover:border-green-300">
                        +50
                      </button>
                      <button onclick="quantidadeRapida(100)"
                        class="quantidade-rapida-btn bg-gray-100 dark:bg-[#3F3F46] hover:bg-green-100 dark:hover:bg-green-800 text-gray-700 dark:text-gray-300 hover:text-green-700 dark:hover:text-green-300 px-6 py-3 rounded-xl font-medium transition-all duration-200 border-2 border-transparent hover:border-green-300">
                        +100
                      </button>
                      <button onclick="quantidadeRapida(250)"
                        class="quantidade-rapida-btn bg-gray-100 dark:bg-[#3F3F46] hover:bg-green-100 dark:hover:bg-green-800 text-gray-700 dark:text-gray-300 hover:text-green-700 dark:hover:text-green-300 px-6 py-3 rounded-xl font-medium transition-all duration-200 border-2 border-transparent hover:border-green-300">
                        +250
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Grid de pacotes melhorado -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 pacote-roleta-grid">
                  <?php foreach ($itens_roleta as $pacote): ?>
                    <div class="relative group">
                      <?php if (isset($pacote['des  taque']) && $pacote['destaque'] == '1'): ?>
                        <div class="absolute -top-4 left-1/2 transform -translate-x-1/2 z-20">
                          <div
                            class="bg-gradient-to-r from-green-500 to-green-600 text-white px-4 py-2 rounded-full text-sm font-bold shadow-lg flex items-center badge-popular">
                            <span class="mr-1">⭐</span>
                            <span>Mais Popular</span>
                          </div>
                        </div>
                      <?php endif; ?>

                      <div
                        class="bg-white dark:bg-[#27272A] border-2 border-gray-200 dark:border-gray-700 rounded-2xl p-6 text-center shadow-lg hover:shadow-2xl transition-all duration-300 h-full flex flex-col justify-between group-hover:border-green-300 dark:group-hover:border-green-500 pacote-roleta-card <?php echo isset($pacote['destaque']) && $pacote['destaque'] == '1' ? 'ring-2 ring-green-500 ring-opacity-30 shadow-green-500/20' : ''; ?>">
                        <!-- Ícone do pacote -->
                        <div class="mb-4">
                          <div
                            class="w-16 h-16 bg-gradient-to-br from-green-400 to-green-600 rounded-full flex items-center justify-center mx-auto mb-3">
                            <span class="text-2xl">🎰</span>
                          </div>
                        </div>

                        <!-- Quantidade de giros -->
                        <div class="flex-1">
                          <div class="text-5xl font-bold text-gray-900 dark:text-white mb-2 leading-none">
                            <?php echo htmlspecialchars(isset($pacote['quantidade_giros']) ? $pacote['quantidade_giros'] : ''); ?>
                          </div>
                          <div class="text-gray-600 dark:text-gray-300 text-lg font-medium mb-6">
                            Giros
                          </div>
                        </div>

                        <!-- Preço e botão -->
                        <div class="border-t border-gray-200 dark:border-gray-600 pt-6">
                          <div class="text-3xl font-bold text-green-600 dark:text-green-400 mb-6">
                            R$
                            <?php echo number_format(isset($pacote['valor_pacote']) ? $pacote['valor_pacote'] : 0, 2, ',', '.'); ?>
                          </div>
                          <button type="button"
                            class="w-full bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-bold py-4 px-6 rounded-xl transition-all duration-200 transform hover:scale-105 shadow-lg hover:shadow-xl"
                            onclick="selecionarPacoteRoleta('<?php echo htmlspecialchars(isset($pacote['codigo_pacote']) ? $pacote['codigo_pacote'] : ''); ?>', <?php echo isset($pacote['valor_pacote']) ? $pacote['valor_pacote'] : 0; ?>, <?php echo isset($pacote['quantidade_giros']) ? $pacote['quantidade_giros'] : 0; ?>)">
                            <span class="flex items-center justify-center">
                              <span class="mr-2">🛒</span>
                              Comprar
                            </span>
                          </button>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <!-- Pacotes de Raspadinha -->
          <?php if ($campanhas[0]['habilitar_raspadinha'] == '1' && !empty($pacotes_raspadinha)): ?>
            <div class="mb-8 px-4 mt-2">
              <h3 class="text-2xl font-bold text-center mb-6 text-gray-800 dark:text-white">🎫 Pacotes de Raspadinha</h3>
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 max-w-7xl mx-auto">
                <?php foreach ($pacotes_raspadinha as $pacote): ?>
                  <div class="relative">
                    <?php if (isset($pacote['destaque']) && $pacote['destaque'] == '1'): ?>
                      <div class="absolute -top-3 left-1/2 transform -translate-x-1/2 z-10">
                        <span class="bg-green-500 text-white px-4 py-1 rounded-full text-xs font-bold shadow-lg"
                          style="white-space: nowrap;">Mais Popular</span>
                      </div>
                    <?php endif; ?>
                    <div
                      class="bg-white dark:bg-[#27272A] border border-gray-200 dark:border-gray-700 rounded-xl p-6 text-center shadow-lg hover:shadow-xl transition-all duration-300 h-full flex flex-col justify-between <?php echo isset($pacote['destaque']) && $pacote['destaque'] == '1' ? 'ring-2 ring-green-500 ring-opacity-50' : ''; ?>">
                      <div class="flex-1">
                        <div class="text-4xl font-bold text-gray-900 dark:text-white mb-2">
                          <?php echo htmlspecialchars(isset($pacote['quantidade_raspadinhas']) ? $pacote['quantidade_raspadinhas'] : ''); ?>
                        </div>
                        <div class="text-gray-600 dark:text-gray-300 text-lg mb-4">
                          Raspadinhas
                        </div>
                      </div>
                      <div class="border-t border-gray-200 dark:border-gray-600 pt-4">
                        <div class="text-2xl font-bold text-green-600 dark:text-green-400 mb-4">
                          R$
                          <?php echo number_format(isset($pacote['valor_pacote']) ? $pacote['valor_pacote'] : 0, 2, ',', '.'); ?>
                        </div>
                        <button type="button"
                          class="w-full bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-4 rounded-lg transition-colors duration-200 transform hover:scale-105"
                          onclick="selecionarPacoteRaspadinha('<?php echo htmlspecialchars(isset($pacote['codigo_pacote']) ? $pacote['codigo_pacote'] : ''); ?>', <?php echo isset($pacote['valor_pacote']) ? $pacote['valor_pacote'] : 0; ?>, <?php echo isset($pacote['quantidade_raspadinhas']) ? $pacote['quantidade_raspadinhas'] : 0; ?>)">
                          Comprar
                        </button>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <div class="mb-6 secao-compra">
            <label for="quantidade" class="block text-sm font-medium text-black dark:text-white secao-compra mt-4">
              Quantidade (Mín: <?php echo $compra_minima; ?>)
            </label>

            <!-- Custom Quantidade Seletor -->
            <script>
              // Inicialização das funções para garantir compatibilidade com todos os layouts
              (function () {
                // Garante que as funções globais estejam disponíveis
                if (typeof window.alterarQuantidade !== 'function') {
                  window.alterarQuantidade = alterarQuantidade;
                }
                if (typeof window.quantidadeRapida !== 'function') {
                  window.quantidadeRapida = quantidadeRapida;
                }
                if (typeof window.alterarQuantidadePromocional !== 'function') {
                  window.alterarQuantidadePromocional = alterarQuantidadePromocional;
                }
              })();
            </script>
            <div
              class="flex items-center justify-center gap-2 mt-2 mb-2 w-full px-4 bg-gray-100 dark:bg-[#27272A] p-2 rounded-2xl flex-col border border-gray-300 dark:border-[#000000]">

              <div class="flex items-center space-x-2">
                <button onclick="alterarQuantidade(-5,true)"
                  class="bg-[#cc007b] hover:bg-[#cc007b] text-white rounded-lg font-bold w-10 h-10 text-xl">-5</button>
                <button onclick="alterarQuantidade(-1,true)"
                  class="bg-[#cc007b] hover:bg-[#cc007b] text-white rounded-lg font-bold w-10 h-10 text-xl">-</button>

                <input type="number" id="quantidade_barra" value="<?php echo $compra_minima; ?>"
                  class="flex-1 text-center bg-gray-100 dark:bg-[#3F3F46] text-ffffff dark:text-white rounded-lg border-none"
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
            <div class="flex justify-between text-xs text-gray-400 mt-2">
              <span></span>
              <span class="text-red-500 alerta_max" style="display: none;">Máximo: <?php echo $compra_maxima; ?></span>
            </div>
          </div>


          <!-- Comprar -->

          <form action="processamento_pagamento.php" method="POST" id="formComprar" onsubmit="return validarCompra(event)"
            class="secao-compra">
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
              <div style="border: 2px solid #cc007b; padding: 3px;" class="rounded-xl">
                <button type="button" id="btnComprar" onclick="verificarLogin('comprar')"
                  class="w-full bg-[#cc007b] hover:bg-[#cc007b] text-white text-lg md:text-xl py-3 rounded-xl font-bold shadow transition">
                  Comprar por R$
                  <?php echo number_format($campanhas[0]['preco'] * $compra_minima, 2, ',', '.'); ?>
                </button>
              </div>
              <?php
            }
            // else
            // {
            ?>
            <!-- <button type="button"
              class="bg-green-600 hover:bg-green-700 text-white w-full py-3 rounded-lg text-lg font-bold">
              Não há números disponíveis para esta campanha.
            </button> -->
            <?php
            // }
            ?>

          </form>
          <?php
          // Verifica se é um cliente (pode ver títulos) ou usuário do sistema (não pode ver títulos)
          $isCliente = isset($_SESSION['usuario']['cliente_id']);
          $isUsuarioSistema = isset($_SESSION['usuario']['usuario_id']);

          // Só mostra botão se não houver ganhador
          if ((!isset($_SESSION['usuario']) || $isCliente) && (empty($campanhas[0]['vencedor_sorteio']) || empty($campanhas[0]['numero_sorteio']))) {
            ?>
            <div class="w-full flex flex-col gap-2 mt-2 secao-compra">
              <button onclick="verificarLogin('titulos')"
                class="border border-[#cc007b] text-[#cc007b] rounded-lg font-semibold px-4 py-2 flex items-center justify-center gap-2 transition-all mb-1">
                <span class="iconify" data-icon="tabler:numbers"></span>
                Ver meus números
              </button>
            </div>
            <?php
          }
          ?>

          <!-- cotas premiadas -->
          <?php
          if (!empty($campanhas[0]['mostrar_cotas_premiadas']) && !empty($campanhas[0]['cotas_premiadas'])):
            $dados = json_decode($campanhas[0]['premio_cotas_premiadas'], true);
            if (is_array($dados) && !empty($dados)) {
              echo '<div class="w-full px-4 mb-2 secao-compra">';
              echo '<p class="text-sm font-medium text-black dark:text-white mb-2">🔥 Cotas premiadas - Achou ganhou!</p>';
              echo '<div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-3 lg:grid-cols-3 gap-2">';
              foreach ($dados as $item) {
                // Verifica se a cota tem status 'resgatada' e pula para a próxima
                if (isset($item['status']) && $item['status'] === 'resgatada') {
                  continue;
                }
                
                $premioTexto = isset($item['premio']) ? $item['premio'] : '';
                $cotaNumero = isset($item['cota']) ? $item['cota'] : 0;
                
                $cota_formatada = formatarCotaComLargura($cotaNumero, $largura_cota);
                echo "<div class='border border-[#cc007b] text-[#cc007b] bg-transparent p-2 rounded-lg text-center min-h-[64px]'>";
                echo "<div class='flex items-center justify-center mb-1'>";
                echo "<span class='text-green-400 mr-2'>★</span>";
                echo "<span class='text-base font-bold'>" . $cota_formatada . "</span>";
                echo "</div>";
                echo "<div class='text-lg font-bold'> " . htmlspecialchars($premioTexto) . "</div>";
                echo "</div>";
              }
              echo '</div>';
              echo '<p class="text-sm text-gray-400 mt-2">' . $campanhas[0]['descricao_cotas_premiadas'] . '</p>';
              echo '</div>';
            }
          endif; ?>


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
                <p class="text-sm font-medium text-black dark:text-white my-2">🏆 Top Compradores</p>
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

        </div>

        <!-- Sistema de Login/Cadastro Inline -->
        <div id="loginCadastroContainerLayout0" class="hidden login-container">
          <!-- Sistema de Login -->
          <div class="rounded-lg shadow-lg p-6 mb-6 bg-gray-100 dark:bg-[#27272A] border-2 border-[#e0b90f]">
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
                  <p class="font-bold">Valor do pedido: R$ <span id="valorPedidoLoginLayout0">0,00</span></p>
                </div>
              </div> -->



            <!-- Mensagem de Erro -->
          </div>



          <!-- Formulário de Cadastro Inline -->
          <div id="cadastroContainerLayout0" class="hidden w-full">
            <div class="rounded-lg shadow-lg p-6 mb-6 bg-gray-100 dark:bg-[#27272A] border-2 border-[#e0b90f]">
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


      </section>
    </main>




     <script>
    document.addEventListener('DOMContentLoaded', function () {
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


  </script>
