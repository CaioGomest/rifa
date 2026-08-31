<!-- Main Content -->
    <main class="container mx-auto px-0 py-8">
      <section class="mb-10 w-full md:w-4/5 lg:w-2/4 mx-auto relative -top-12" style="margin-bottom: 0px;">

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
          <?php
          $compartilhamento_cor = '#16a34a';
          $compartilhamento_cor_texto = 'white';
          require __DIR__ . '/campanha_componentes/_compartilhamento.php';
          ?>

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
          <?php require __DIR__ . '/campanha_componentes/_cotas_em_dobro.php'; ?>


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
          <?php require __DIR__ . '/campanha_componentes/_pacotes_exclusivos.php'; ?>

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
            <?php require __DIR__ . '/campanha_componentes/_form_comprar_hidden.php'; ?>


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
          <?php require __DIR__ . '/campanha_componentes/_ranking_compradores.php'; ?>

          <!-- Seção de Ganhadores -->
          <?php require __DIR__ . '/campanha_componentes/_ganhador_sorteio.php'; ?>

        </div>

        <!-- Sistema de Login/Cadastro Inline -->
        <?php
        $login_id_sufixo = 'Layout0';
        $cor_login_destaque = '#cc007b';
        $cor_login_borda_card = '#e0b90f';
        $cor_login_bg_card_dark = '#27272A';
        $login_botao_voltar_estilo = 'solido';
        $login_titulo = 'Digite seu número';
        $login_input_telefone_destacado = false;
        require __DIR__ . '/campanha_componentes/_login_cadastro.php';
        ?>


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
