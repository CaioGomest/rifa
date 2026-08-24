<?php
require_once('header.php');
require 'conexao.php';
$campanhas = listaCampanhas($conn, NULL, NULL, 1, NULL, "data_criacao DESC", NULL, NULL, NULL, 0, 0);
$destaque = null;

// Se houver campanhas
if (!empty($campanhas)) {
  $destaques = array_filter($campanhas, function ($campanha) {
    return $campanha['campanha_destaque'] == 1;
  });

  if (count($destaques) > 0) {
    // Ordena por data_criacao DESC para pegar o mais recente
    usort($destaques, function ($a, $b) {
      return strtotime($b['data_criacao']) - strtotime($a['data_criacao']);
    });
    $destaque = $destaques[0];
    // Remove o destaque da lista geral
    $campanhas = array_filter($campanhas, function ($campanha) use ($destaque) {
      return $campanha['id'] != $destaque['id'];
    });
  } else {
    // Nenhum com destaque = 1, então usa o primeiro como destaque
    $destaque = array_shift($campanhas);
  }
}
?>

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
    fbq('track', 'PageView');
  </script>

  <noscript>
    <img height="1" width="1" style="display:none"
      src="https://www.facebook.com/tr?id=<?php echo $config['pixel_facebook']; ?>&ev=PageView&noscript=1" />
  </noscript>
  <!-- Fim do Pixel -->
<?php endif; ?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="UTF-8">
  <scriptsrc="https://cdn.utmify.com.br/scripts/utms/latest.js"data-utmify-prevent-xcod-sckdata-utmify-prevent-subidsasyncdefer></script>
<script> window.pixelId = "----"; var a = document.createElement("script"); a.setAttribute("async", ""); a.setAttribute("defer", ""); a.setAttribute("src", "https://cdn.utmify.com.br/scripts/pixel/pixel.js"); document.head.appendChild(a); </script>
  
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
  
  
 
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
  </style>
</head>

<body class="bg-gray-100 text-black dark:bg-[#18181B] dark:text-white transition-all">
  <div id="overlay" class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm hidden z-40"></div>
  <main class="container mx-auto px-0 py-8">
    <!-- Destaques -->

    <section class=" w-full md:w-4/5 lg:w-2/4 mx-auto relative -top-12">

      <?php if (!empty($destaque)): ?>
        <div class="dark:bg-[#27272A] bg-white rounded-t-lg shadow-lg p-2">
          <a href="campanha.php?id=<?php echo $destaque['id']; ?>">
            <h2 class="bg-gray-200 dark:bg-[#3F3F46] p-2 rounded-lg text-lg font-semibold mb-4">
              <span class="flex">
                <img src="assets/css/estrela.svg" alt="estrela" style="fill: #16a34a;margin-right:5px;">
                Destaques
              </span>
            </h2>

            <div class="hover-effect bg-gray-300 dark:bg-[#3F3F46] rounded-lg overflow-hidden shadow borda-animada">
              <div class="p-4 ">
                <div class="bg-gray-400 dark:bg-gray-600 rounded-lg flex items-center justify-center">
                  <?php 
                    $imgDestaque = !empty($destaque['imagem_capa']) ? $destaque['imagem_capa'] : ($destaque['caminho_imagem'] ?? '');
                    if (!empty($imgDestaque)):
                  ?>
                    <img src="<?php echo $imgDestaque; ?>" alt="<?php echo $destaque['nome']; ?>" class="img-campanha-16-9 rounded-lg ">
                  <?php else: ?>
                    <?php $letraD = function_exists('mb_substr') ? mb_strtoupper(mb_substr(trim($destaque['nome'] ?? ''), 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr(trim($destaque['nome'] ?? ''), 0, 1)); ?>
                    <div class="img-campanha-16-9 flex items-center justify-center">
                      <span class="text-6xl font-bold text-white"><?php echo $letraD ?: 'R'; ?></span>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="mt-4">
                  <h3 class="text-xl font-bold dark:text-white text-black"><?php echo $destaque['nome']; ?></h3>
                  <p class="text-sm dark:text-white text-black mt-1"><?php echo $destaque['descricao']; ?></p>
                  <p class="text-lg font-bold dark:text-white text-black mt-4 flex justify-between items-center">
                    R$ <?php echo $destaque['preco']; ?>
                    <button
                      class="mt-4 bg-green-500 text-white px-5 py-2 rounded-md hover:bg-green-600 dark:bg-green-400 dark:hover:bg-green-500 blink-button">
                      Comprar
                    </button>
                    
                    <style>
                      .blink-button {
                        animation: blink-animation 1.8s infinite;
                      }
                    
                      @keyframes blink-animation {
                        0% {
                          opacity: 1;
                        }
                        50% {
                          opacity: 0;
                        }
                        100% {
                          opacity: 1;
                        }
                      }
                </style>

                  </p>
                </div>
              </div>
            </div>
          </a>
        </div>

        <?php if (!empty($campanhas)): ?>
          <div class="dark:bg-[#27272A] bg-white rounded-b-lg shadow-lg p-2 pt-0">
            <?php foreach ($campanhas as $campanha): ?>
              <a href="campanha.php?id=<?php echo $campanha['id']; ?>">
                <div class="cursor-pointer hover-effect flex items-center bg-gray-300 dark:bg-[#3F3F46] rounded-lg p-4 mb-4 borda-animada">
                  <div class="w-20 h-20 rounded-full bg-gray-400 dark:bg-gray-600 flex items-center justify-center">
                    <?php $imgLista = !empty($campanha['imagem_capa']) ? $campanha['imagem_capa'] : ($campanha['caminho_imagem'] ?? ''); ?>
                    <?php if (!empty($imgLista)): ?>
                      <img src="<?php echo $imgLista; ?>" alt="<?php echo $campanha['nome']; ?>"
                        class="w-full h-full object-cover rounded-full">
                    <?php else: ?>
                      <?php $letra = function_exists('mb_substr') ? mb_strtoupper(mb_substr(trim($campanha['nome'] ?? ''), 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr(trim($campanha['nome'] ?? ''), 0, 1)); ?>
                      <span class="text-xl font-bold text-white"><?php echo $letra ?: 'R'; ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="ml-4">
                    <h3 class="text-lg font-bold"><?php echo $campanha['nome']; ?></h3>
                    <p class="text-sm dark:text-white text-black"><?php echo $campanha['descricao']; ?></p>
                    <p class="text-sm dark:text-white text-black">R$ <?php echo $campanha['preco']; ?></p>
                  </div>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

      <?php else: ?>
        <div class="dark:bg-[#27272A] bg-white rounded-lg shadow-lg p-8 text-center">
          <div class="flex flex-col items-center justify-center space-y-4">
            <div class="w-20 h-20 bg-gray-200 dark:bg-[#3F3F46] rounded-full flex items-center justify-center">
              <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
              </svg>
            </div>
            <h3 class="text-xl font-bold dark:text-white text-black">Nenhuma campanha disponível</h3>
            <p class="text-gray-400 dark:text-gray-600">No momento não temos campanhas ativas. Novas campanhas serão
              adicionadas em breve!</p>
            <p class="text-gray-400 dark:text-gray-600">Fique de olho em nossas redes sociais para novidades.</p>
          </div>
        </div>
      <?php endif; ?>


      <!-- Compartilhar e Grupo -->
      <?php if ($config['habilitar_fale_conosco'] == '1'): ?>
        <div class="dark:bg-[#27272A] bg-white rounded-lg shadow-lg p-2 mt-10">
          <div class="flex justify-center">
            <a href="<?= $config['link_fale_conosco'] ?>" target="_blank"
                              class=" font-xl w-full flex-1 sm:flex-none bg-gray-300 dark:bg-[#3F3F46] text-white py-1.5 rounded-lg flex items-center justify-center gap-1 sm:gap-2 p-4">
              <div class="icone  bg-dark rounded p-2 bg-opacity-10"></div>
              <!-- <i class="fas fa-share text-xs sm:text-sm"></i> -->
              <span class="text-[20px]  whitespace-nowrap flex items-center"><img src="assets/css/whatsapp.png" alt="Whatsapp" style="margin-right: 10px; width:20px; height: 20px;"> Dúvidas? Fale conosco</span>
            </a>
          </div>
        </div>
      <?php endif; ?>


      <!-- Seção de Ganhadores -->
      <?php
             // Buscar todas as campanhas com ganhadores
       $sql_ganhadores = "SELECT 
                           c.id as campanha_id,
                           c.nome as campanha_nome,
                           c.vencedor_sorteio,
                           c.numero_sorteio,
                           c.data_sorteio,
                           cl.nome as cliente_nome
                         FROM campanhas c
                         LEFT JOIN clientes cl ON c.vencedor_sorteio = cl.telefone
                         WHERE c.vencedor_sorteio IS NOT NULL 
                         AND c.vencedor_sorteio != '' 
                         AND c.numero_sorteio IS NOT NULL 
                         AND c.numero_sorteio != ''
                         AND c.flag_exclusao != 1
                         ORDER BY c.data_sorteio DESC";
      // echo $sql_ganhadores;
      $result_ganhadores = $conn->query($sql_ganhadores);
      $ganhadores = [];
      if ($result_ganhadores && $result_ganhadores->num_rows > 0) {
          while ($row = $result_ganhadores->fetch_assoc()) {
              $ganhadores[] = $row;
          }
      }
      
      if (!empty($ganhadores)): ?>
        <div class="dark:bg-[#27272A] bg-white rounded-lg shadow-lg p-2 mt-10">
          <h2 class="bg-green-600 text-white p-2 rounded-lg text-lg mb-4 flex items-center gap-2">
            <span class="text-2xl">🏆</span>
            Ganhadores das Campanhas
          </h2>
          <div class="space-y-4">
            <?php foreach ($ganhadores as $ganhador): ?>
              <div class="bg-gray-100 dark:bg-[#3F3F46] rounded-lg p-4">
                <div class="flex items-start gap-4">
                                     <div class="w-16 h-16 bg-gray-200 dark:bg-gray-600 rounded-full flex items-center justify-center flex-shrink-0">
                     <i class="fas fa-user text-2xl text-gray-400"></i>
                   </div>
                  
                  <div class="flex-1">
                    <h4 class="text-lg font-bold text-black dark:text-white mb-1">
                      <?php echo htmlspecialchars($ganhador['cliente_nome'] ?: $ganhador['vencedor_sorteio']); ?>
                    </h4>
                    <p class="text-gray-600 dark:text-gray-300 mb-2">
                      <?php echo htmlspecialchars($ganhador['campanha_nome']); ?>
                    </p>
                    
                    <div class="flex items-center gap-4 text-sm text-gray-500">
                      <div class="flex items-center gap-1">
                        <span class="text-green-500">★</span>
                        <span>Título: <?php echo htmlspecialchars($ganhador['numero_sorteio']); ?></span>
                      </div>
                      
                      <?php if (!empty($ganhador['data_sorteio'])): ?>
                        <div class="flex items-center gap-1">
                          <span class="text-green-500">📅</span>
                          <span>Sorteado Em: <?php echo date('d/m/Y', strtotime($ganhador['data_sorteio'])); ?></span>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php
      $perguntas = $config['perguntas_frequentes'];
      $perguntas = preg_replace('/\s+/', ' ', $perguntas);
      $perguntas = array_filter(explode('/', $perguntas), function ($item) {
        return trim($item) !== '';
      });

      if (!empty($perguntas)){
        ?>
        <!-- Perguntas Frequentes -->
        <div class="dark:bg-[#27272A] bg-white rounded-b-lg shadow-lg p-2 mt-10">
          <h2 class="bg-gray-300 dark:bg-[#3F3F46] p-2 rounded-lg text-black dark:text-white text-lg mb-4">🙋🏼 Perguntas
            frequentes</h2>
          <div class="space-y-4">
            <?php
            // Agrupa perguntas e respostas
            $faq = [];
            for ($i = 0; $i < count($perguntas); $i += 2) {
              if (isset($perguntas[$i]) && trim($perguntas[$i]) !== '') {
                $faq[] = [
                  'pergunta' => trim($perguntas[$i]),
                  'resposta' => isset($perguntas[$i + 1]) ? trim($perguntas[$i + 1]) : ''
                ];
              }
            }
            foreach ($faq as $item):
              ?>
                              <div class="cursor-pointer hover-effect bg-gray-300 dark:bg-[#3F3F46] rounded-lg p-4">
                <h3 class="text-lg font-bold dark:text-white text-black mb-2"><?php echo $item['pergunta']; ?></h3>
                <p class="dark:text-white text-black"><?php echo $item['resposta']; ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php
      }

      ?>
    </section>
  </main>
  <?php require_once('footer.php'); ?>

  <script>
    function compartilhar() {
      if (navigator.share) {
        navigator.share({
          title: 'Rifa Online',
          text: 'Corre que está acabando! Venha participar da nossa rifa online!',
          url: window.location.href
        })
          .then(() => console.log('Compartilhado com sucesso!'))
          .catch((error) => console.log('Erro ao compartilhar:', error));
      } else {
        // Fallback para navegadores que não suportam a API de compartilhamento
        const tempInput = document.createElement('input');
        tempInput.value = window.location.href;
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand('copy');
        document.body.removeChild(tempInput);
        alert('Link copiado para a área de transferência!');
      }
    }
  </script>
</body>

</html>
