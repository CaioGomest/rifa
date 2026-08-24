<main class="container mx-auto px-0 py-8">
      <section class="w-full md:w-4/5 lg:w-2/4 mx-auto relative -top-12" style="margin-bottom: 0px;">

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

        <style>
          /* Layout 2 – ajustes visuais estilo Fideliz */
          .l2-card {
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 6px 18px rgba(0, 0, 0, .2)
          }

          .l2-btn {
            background: #cc007b;
            color: #fff;
            border-radius: 10px
          }

          .l2-btn:hover {
            background: #cc007b
          }

          .l2-desc {
            background: #3F3F46;
            color: #b8b9ad;
            border-radius: 10px;
            padding: 8px 10px;
            font-weight: 600
          }

          .l2-meta {
            color: #b8b9ad;
            font-weight: 600
          }

          input[type=range].l2-range {
            appearance: none;
            height: 12px;
            border-radius: 10px;
            outline: none;
            background: linear-gradient(#22c55e 0 0) no-repeat #263238;
            background-size: var(--_fill, 0%) 100%
          }

          input[type=range].l2-range::-webkit-slider-thumb {
            appearance: none;
            width: 20px;
            height: 20px;
            background: #0a0a0a;
            border-radius: 50%;
            border: 3px solid #22c55e;
            box-shadow: 0 0 0 2px #0a0a0a
          }

          input[type=range].l2-range::-moz-range-thumb {
            width: 20px;
            height: 20px;
            background: #0a0a0a;
            border: 3px solid #22c55e;
            border-radius: 50%
          }

          /* Pacotes - estilo referência */
          .l2-pack {
            background: #3F3F46;
            border: 2px solid #4B5563;
            border-radius: 10px;
            padding: 12px 10px;
            position: relative
          }

          .l2-pack .l2-qtd {
            font-size: 22px;
            font-weight: 800;
            color: #fff;
            line-height: 1
          }

          .l2-pack .l2-price {
            font-size: 15px;
            color: #E5E7EB;
            font-weight: 700;
            margin-top: 4px
          }

          .l2-pack .l2-divider {
            height: 1px;
            background: #9CA3AF;
            opacity: .6;
            margin: 8px 0
          }

          .l2-pack .l2-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #6B7280;
            color: #fff;
            border-radius: 999px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 800
          }

          .l2-pack .l2-pill .ico {
            font-size: 18px;
            line-height: 1
          }

          .l2-pop {
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            background: #22c55e;
            color: #fff;
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 10px;
            font-weight: 800
          }

          .l2-buybar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px
          }

          .l2-buybar .l2-buybtn {
            white-space: nowrap;
            padding: 10px 14px;
            border-radius: 12px;
            background: #cc007b;
            color: #fff;
            font-weight: 800
          }
        </style>
        <div class="bg-gray-100 dark:bg-[#27272A] rounded-2xl shadow-lg overflow-hidden l2-card">
          <!-- Capa/Galeria -->

          <div class="px-4 py-3 bg-white dark:bg-[#27272A] secao-compra">
            <h2 class="text-[15px] font-bold text-green-500 uppercase text-center mb-[6px]">
              <span class="flex items-center justify-center "><img src="<?php echo asset('assets/css/estrela.svg'); ?>" alt="estrela"
                  style="width: 26px;margin-right:5px;"><?php echo $campanhas[0]['nome']; ?></span>
            </h2>


          </div>
          <div class="relative w-full overflow-hidden">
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
                  <button class="indicator w-3 h-3 bg-white rounded-full opacity-50"
                    data-index="<?php echo $key; ?>"></button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
          <?php
          if (!empty($campanhas[0]['vencedor_sorteio']) && !empty($campanhas[0]['numero_sorteio']))
            die;
          ?>
          <!-- Ações -->
          <div class="flex justify-start gap-2 px-4 pb-3 bg-white dark:bg-[#27272A] secao-compra mt-2">
            <?php if (!$modo_exclusivo && $config['habilitar_compartilhamento'] == '1'): ?>
              <button onclick="compartilharCampanha()"
                class="flex-1 sm:flex-none sm:w-[35%] md:w-[30%] l2-btn py-1.5 rounded-lg flex items-center justify-center gap-2">
                <i class="fas fa-share text-sm"></i><span class="text-[12px] sm:text-sm">Compartilhar</span>
              </button>
            <?php endif; ?>
            <?php if (!empty($campanhas[0]['url_regulamento'])): ?>
              <a href="<?php echo $campanhas[0]['url_regulamento']; ?>" target="_blank"
                class="flex-1 sm:flex-none sm:w-[35%] md:w-[30%]">
                <div
                  class="cursor-pointer bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 rounded-lg py-1.5 px-2 flex items-center justify-center">
                  <span class="text-black dark:text-white text-[12px] sm:text-sm font-medium">Regulamento</span>
                </div>
              </a>
            <?php endif; ?>
          </div>
          <?php if ($campanhas[0]['habilitar_barra_progresso'] == '1'): ?>
            <div class="mt-4 mx-4 secao-compra">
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
          <?php if (!empty($campanhas[0]['descricao'])): ?>
            <div
              class="block font-semibold text-gray-700 dark:text-[#ffffff] bg-gray-100  dark:bg-[#3F3F46] rounded-2xl p-4 mx-4 secao-compra">
              <?php echo $campanhas[0]['descricao']; ?>
            </div>
          <?php endif; ?>





          <!-- Quantidade + Slider -->
          <div class="px-4 pb-4 bg-gray-100 dark:bg-[#27272A] secao-compra">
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

            </div>
            <div class="my-6 flex items-center gap-2">
              <span class="text-xs text-gray-300"><?php echo $compra_minima; ?></span>
              <input id="quantidade_slider" type="range" min="<?php echo $compra_minima; ?>"
                max="<?php echo $compra_maxima; ?>" step="1" value="<?php echo $compra_minima; ?>"
                class="flex-1 l2-range">
              <span class="text-xs text-gray-300"><?php echo $compra_maxima; ?></span>
            </div>
            <div class="hidden text-red-500 alerta_max text-right text-xs mt-1" id="msgMaximoLayout2">Máximo:
              <?php echo $compra_maxima; ?>
            </div>
          </div>

          <!-- Adição Rápida -->
          <?php if (!$modo_exclusivo && $campanhas[0]['habilitar_adicao_rapida'] == '1'): ?>
            <h3 class="text-lg font-bold text-green-500 uppercase text-center mb-[6px]"></h3>Adição Rápida</h3>
            <div class="px-4 pb-4 bg-gray-100 dark:bg-[#27272A] secao-compra">
              <div class="grid grid-cols-3 gap-2">
                <?php $incrementos = [50, 100, 250, 500, 1000];
                foreach ($incrementos as $valor): ?>
                  <button onclick="alterarQuantidade(<?php echo $valor; ?>, true)"
                    class="bg-green-600 hover:bg-green-700 text-white py-2 rounded">+<?php echo $valor; ?></button>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- Pacotes padrão -->
          <?php if ($campanhas[0]['habilitar_pacote_promocional'] == '1' && !isset($_REQUEST['cx'])): ?>
            <div class="px-4 pb-4 bg-gray-100 dark:bg-[#27272A] secao-compra">
              <?php
              $pacotes_promocionais = json_decode($campanhas[0]['pacote_promocional'], true);
              $grid_cols = (is_array($pacotes_promocionais) && count($pacotes_promocionais) > 1) ? 'grid-cols-2' : 'grid-cols-1';
              echo "<div class='grid {$grid_cols} gap-2'>";
              if (is_array($pacotes_promocionais) && !empty($pacotes_promocionais)) {
                $contador = 0;
                foreach ($pacotes_promocionais as $pacote) {
                  $contador++;
                  $qtd = intval($pacote['quantidade_numeros']);
                  $valor_original = $qtd * $campanhas[0]['preco'];
                  // No layout 2, sempre marca o 3° quadrado como mais popular (se existir pelo menos 3 pacotes)
                  $destaque = ($contador == 3 && count($pacotes_promocionais) >= 3) || (isset($pacote['destaque']) && $pacote['destaque'] == '1');
                  $beneficio_tipo = isset($pacote['beneficio_tipo']) ? $pacote['beneficio_tipo'] : '';
                  $beneficio_qtd = isset($pacote['beneficio_quantidade']) ? (int) $pacote['beneficio_quantidade'] : 0;
                  echo "<button onclick=\"alterarQuantidadePromocional(" . $qtd . ", " . $pacote['valor_pacote'] . ", false, '" . htmlspecialchars($beneficio_tipo, ENT_QUOTES) . "', " . $beneficio_qtd . ")\" class='relative l2-pack text-center bg-[#000000]' style='border: 1px solid #cc007b;'>";
                  if ($destaque)
                    echo "<span class='l2-pop'>Mais popular</span>";
                  echo "<div class='l2-qtd'>{$qtd}</div>";
                  echo "<div class='l2-price'>R$ " . number_format($pacote['valor_pacote'], 2, ',', '.') . "</div>";
                  echo "<div class='l2-divider'></div>";
                  if (!empty($beneficio_tipo) && $beneficio_qtd > 0) {
                    $label = $beneficio_tipo === 'roleta' ? ($beneficio_qtd . ' Giro' . ($beneficio_qtd > 1 ? 's' : '')) : ($beneficio_qtd . ' Raspadinh' . ($beneficio_qtd > 1 ? 'as' : 'a'));
                    echo "<span class='l2-pill'><span class='ico'>🎰</span> {$label}</span>";
                  } else {
                    echo "<span class='l2-pill'><span class='ico'>🎰</span> 0 Giros</span>";
                  }
                  echo "</button>";
                }
              } else {
                echo "<p class='text-sm text-gray-400'>Nenhum pacote promocional disponível no momento.</p>";
              }
              echo "</div>";
              ?>
            </div>
          <?php endif; ?>

          <!-- Comprar -->
          <div class="px-4 pb-4 bg-gray-100 dark:bg-[#27272A] secao-compra">
            <!-- Campo de Informações das Cotas (Layout 2) -->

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



              <?php if (!isset($_SESSION['usuario']) || $isCliente) { ?>
                <div class="w-full flex justify-between">
                  <div class="flex justify-between items-center mb-4 px-2">
                    <div class="flex flex-col gap-1">
                      <span class="text-sm text-white font-medium">Preço Unit: <span class="text-green-400 font-bold">R$
                          <?php echo number_format($campanhas[0]['preco'], 2, ',', '.'); ?></span></span>
                      <span class="text-xl     text-white font-medium">Qtd. Bilhetes: <span
                          class="text-green-400 font-bold"><span
                            id="infoCotasLayout2"><?php echo $compra_minima; ?></span></span></span>
                    </div>
                  </div>
                  <div style="border: 2px solid #cc007b; padding: 3px;" class="rounded-xl w-1/2">
                    <button type="button" id="btnComprar" onclick="verificarLogin('comprar')" style="line-height: 2;"
                      class="w-full bg-[#cc007b] hover:bg-[#cc007b] text-white text-lg md:text-xl py-3 rounded-xl font-bold shadow transition">
                      Comprar por R$
                      <?php echo number_format($campanhas[0]['preco'] * $compra_minima, 2, ',', '.'); ?>
                    </button>
                  </div>
                </div>
              </form>

              <div class="w-full flex flex-col gap-2 mt-2 secao-compra justify-center items-end">
                <button onclick="verificarLogin('titulos')"
                  class="border border-[#cc007b] text-[#cc007b] rounded-lg font-semibold px-4 py-2 flex items-center justify-center gap-2 transition-all w-1/2"
                  style="white-space: nowrap; width: auto;">
                  <span class="iconify" data-icon="tabler:numbers"></span> Meus Títulos
                </button>
              </div>
            <?php } ?>
          </div>

          <!-- Sistema de Login/Cadastro Inline (Layout 2) -->
          <div id="loginCadastroContainerLayout1" class="hidden w-full login-container">
            <!-- Sistema de Login -->
            <div class="rounded-lg shadow-lg p-6 mb-6 bg-gray-100 dark:bg-[#27272A]">
              <h3 class="text-xl font-bold mb-6 text-center text-gray-800 dark:text-white">Digite seu número</h3>
              <!-- Formulário de Login -->
              <form id="formLoginInline" class="space-y-4 mb-6">
                <div class="relative">
                  <label class="block text-gray-700 dark:text-gray-300 mb-2">Número de celular</label>
                  <div class="relative">
                    <i class="fas fa-phone absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    <input type="tel" name="telefone" required
                      class="w-full bg-gray-200 dark:bg-[#27272A] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
                      placeholder="(11) 99999-9999">
                  </div>

                  <div style="border: 2px solid #cc007b; padding: 3px;" class="rounded-xl my-3">

                    <button type="submit"
                      class="bg-[#cc007b] hover:bg-[#cc007b]  text-white w-full py-3 rounded-lg text-lg font-bold transition-colors">Entrar</button>

                  </div>
              </form>
              <div class="text-center">
              </div>


              <div class="flex justify-center">
                <button onclick="mostrarCadastro()"
                  class="border border-[#cc007b] text-[#cc007b] bg-transparent hover:bg-[#cc007b] hover:text-white px-6 py-2 rounded-lg text-sm font-medium transition-colors">Primeira
                  vez? Cadastre-se</button>
              </div>
            </div>



<div class="flex justify-between mt-4">
          <button onclick="voltarParaCompra()"
            class="bg-red-500 hover:bg-red-600 text-white px-6 py-2 rounded-lg flex items-center transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>
            Voltar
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
            <div class="rounded-lg shadow-lg p-6 mb-6 bg-gray-100 dark:bg-[#27272A]">
              <h3 class="text-xl font-bold mb-6 text-center text-gray-800 dark:text-white">Cadastro</h3>
              <form id="formCadastroInline" class="space-y-4">
                <div class="relative">
                  <label class="block text-gray-700 dark:text-gray-300 mb-2"><i
                      class="fas fa-phone mr-2"></i>Telefone</label>
                  <div class="relative">
                    <i class="fas fa-phone absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    <input type="tel" name="telefone" required
                      class="w-full bg-gray-200 dark:bg-[#27272A] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
                      placeholder="(11) 99999-9999">
                  </div>
                </div>
                <?php if (empty($campos_obrigatorios) || in_array('nome', $campos_obrigatorios)): ?>
                  <div class="relative">
                    <label class="block text-gray-700 dark:text-gray-300 mb-2">Nome Completo</label>
                    <div class="relative">
                      <i class="fas fa-user absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                      <input type="text" name="nome" <?php echo in_array('nome', $campos_obrigatorios) ? 'required' : ''; ?>
                        class="w-full bg-gray-200 dark:bg-[#27272A] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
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
                        class="w-full bg-gray-200 dark:bg-[#27272A] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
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
                        class="w-full bg-gray-200 dark:bg-[#27272A] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
                        placeholder="Digite seu CPF">
                    </div>
                  </div>

                  <div style="border: 2px solid #cc007b; padding: 3px;" class="rounded-xl"> <?php endif; ?>
                  <button type="submit"
                    class="bg-[#cc007b] hover:bg-[#cc007b]  text-white w-full py-3 rounded-lg text-lg font-bold transition-colors">Cadastrar</button>
              </form>
              <div class="text-center mt-0">
              </div>

            </div>


            <button onclick="voltarParaLogin()"
              class="text-blue-500 hover:text-blue-600 text-sm font-medium transition-colors">Já tenho cadastro,
              fazer login</button>
          </div>
          
          
          
          
        </div>

        <!-- Botões de Navegação -->
        
        </div>
        
        
        
        

        <!-- Confirmação de Compra (sessão inline para todos os layouts) -->
        <section id="confirmacaoCompraContainer" class="hidden w-full">
          <div class="rounded-lg shadow-lg p-6 bg-gray-100 dark:bg-[#27272A]">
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

              <div class="p-4 border border-[#cc007b] text-[#cc007b] bg-transparent rounded-lg text-center">
                <p class="font-bold">Valor do pedido: R$ <span id="confTotal">0,00</span></p>
              </div>
            </div>

            <div class="mt-4 flex justify-between items-center">
              <button id="btnConfCancelar"
                class="border border-red-500 text-red-500 bg-transparent hover:bg-red-500 hover:text-white px-6 py-2 rounded-lg flex items-center transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                Voltar
              </button>
              <button id="btnConfConfirmar"
                class="bg-[#cc007b] hover:bg-[#cc007b] text-white px-4 py-2 rounded-lg font-bold transition-colors animate-pulse">
                Confirmar e pagar
              </button>
            </div>
          </div>
        </section>




        <!-- Cotas premiadas -->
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
                // var_dump( $data_inicio);
                // var_dump( $data_fim);
                // var_dump( $campanhas[0]['quantidade_ranking']);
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
                    <!-- <p class="text-sm font-medium text-black dark:text-white mb-2">🏆 Top Compradores</p> -->
                    <!-- <p class="text-sm text-gray-400">Nenhum comprador encontrado para o período selecionado.</p> -->
                    <!-- <p class="text-xs text-gray-500">Período: <?php echo date('d/m/Y H:i', strtotime($data_inicio)); ?> até <?php echo date('d/m/Y H:i', strtotime($data_fim)); ?></p> -->
                    <!-- <p class="text-xs text-gray-500">Filtro configurado: <?php echo $filtro_periodo_top_ganhadores['filtro']; ?></p> -->
                  </div>
                <?php endif; ?>
              <?php endif; ?>







            </div>
          <?php endif;
        endif; ?>




        </div>
      </section>
    </main>

    <script>
      (function () {
        const carousel = document.getElementById('carousel');
        const indicators = document.querySelectorAll('.indicator');
        let index = 0;
        function update() {
          if (!carousel) return;
          carousel.style.transform = `translateX(-${index * 100}%)`;
          indicators.forEach((dot, i) => dot.classList.toggle('opacity-100', i === index));
        }
        indicators.forEach(dot => { dot.addEventListener('click', e => { index = parseInt(e.target.dataset.index); update(); }); });
      })();

      (function () {
        // Inicialização específica do Layout 2 - slider
        const slider = document.getElementById('quantidade_slider');
        const inputQtdBarra = document.getElementById('quantidade_barra');
        const infoGiros = document.getElementById('infoGirosLayout2');

        function atualizarTrack() {
          if (!slider) return;
          const min = parseInt(slider.min, 10);
          const max = parseInt(slider.max, 10);
          const val = parseInt(slider.value, 10);
          const fill = ((val - min) * 100) / (max - min);
          slider.style.setProperty('--_fill', fill + '%');
        }

        // Função para sincronizar o slider com as configurações
        function sincronizarSlider() {
          if (!slider) return;

          // Garantir que os valores min/max estejam corretos
          if (parseInt(slider.min) !== compraMinima) {
            slider.min = compraMinima;
          }
          if (parseInt(slider.max) !== compraMaxima) {
            slider.max = compraMaxima;
          }

          // Garantir que o valor atual esteja dentro dos limites
          let valorAtual = parseInt(slider.value, 10);
          if (valorAtual < compraMinima) {
            slider.value = compraMinima;
            valorAtual = compraMinima;
          } else if (valorAtual > compraMaxima) {
            slider.value = compraMaxima;
            valorAtual = compraMaxima;
          }

          atualizarTrack();
        }

        // Event listener para o slider
        if (slider) {
          slider.addEventListener('input', e => {
            const novaQuantidade = parseInt(e.target.value, 10);
            // Verificar se a quantidade está dentro dos limites válidos
            if (novaQuantidade >= compraMinima && novaQuantidade <= compraMaxima) {
              alterarQuantidade(novaQuantidade, false);
            }
          });

          // Adicionar evento para quando o usuário soltar o slider
          slider.addEventListener('change', e => {
            const novaQuantidade = parseInt(e.target.value, 10);
            // Garantir que o valor final esteja correto
            if (novaQuantidade < compraMinima) {
              slider.value = compraMinima;
              alterarQuantidade(compraMinima, false);
            } else if (novaQuantidade > compraMaxima) {
              slider.value = compraMaxima;
              alterarQuantidade(compraMaxima, false);
            }
            atualizarTrack();
          });

          atualizarTrack();
        }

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

        // Inicializar com valor atual
        if (inputQtdBarra) {
          alterarQuantidade(parseInt(inputQtdBarra.value || <?php echo $compra_minima; ?>, 10), false);
        }

        // Sincronizar o slider na inicialização
        sincronizarSlider();

        // Adicionar listener para redimensionamento da janela
        window.addEventListener('resize', () => {
          setTimeout(sincronizarSlider, 100);
        });
      })();
    </script>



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
