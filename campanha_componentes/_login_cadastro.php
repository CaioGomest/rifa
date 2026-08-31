<?php
// Sistema de login/cadastro inline do cliente (telefone/nome/email/CPF).
// Espera em escopo: $campos_obrigatorios, $login_id_sufixo ('Layout0' ou 'Layout1' —
// tem que bater com o esquema de IDs que detectarLayout() reconhece em campanha.php),
// $cor_login_destaque (cor de botões/links), $cor_login_borda_card (cor da borda do
// card, ou '' para nenhuma borda), $cor_login_bg_card_dark (cor de fundo do card no dark mode),
// $login_botao_voltar_estilo ('solido' ou 'contorno', estilo do botão "Voltar"),
// $login_titulo (texto do <h3> do card de login), $login_input_telefone_destacado (bool,
// se o campo de telefone do login ganha borda inline na cor de destaque).
$classe_borda_card = $cor_login_borda_card !== '' ? ' border-2 border-[' . $cor_login_borda_card . ']' : '';
$estilo_input_telefone_login = $login_input_telefone_destacado
  ? ' style="border: 2px solid ' . $cor_login_destaque . ' !important;"'
  : '';
$classe_botao_voltar = $login_botao_voltar_estilo === 'contorno'
  ? 'border border-red-500 text-red-500 bg-transparent hover:bg-red-500 hover:text-white px-6 py-2 rounded-lg flex items-center transition-colors'
  : 'bg-red-500 hover:bg-red-600 text-white px-6 py-2 rounded-lg flex items-center transition-colors';
?>
<div id="loginCadastroContainer<?php echo $login_id_sufixo; ?>" class="hidden w-full login-container">
  <!-- Sistema de Login -->
  <div class="rounded-lg shadow-lg p-6 mb-6 bg-gray-100 dark:bg-[<?php echo $cor_login_bg_card_dark; ?>]<?php echo $classe_borda_card; ?>">
    <h3 class="text-xl font-bold mb-6 text-center text-gray-800 dark:text-white"><?php echo $login_titulo; ?></h3>

    <!-- Formulário de Login -->
    <form id="formLoginInline" class="space-y-4 mb-6">
      <div class="relative">
        <label class="block text-gray-700 dark:text-gray-300 mb-2">Número de celular</label>
        <div class="relative">
          <i class="fas fa-phone absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
          <input<?php echo $estilo_input_telefone_login; ?> type="tel" name="telefone" required
            class="w-full bg-gray-200 dark:bg-[#3F3F46] border border-gray-300 dark:border-gray-600 rounded-lg pl-10 pr-4 py-3 text-gray-800 dark:text-white"
            placeholder="(11) 99999-9999">
        </div>
      </div>

      <div style="border: 2px solid <?php echo $cor_login_destaque; ?>; padding: 3px;" class="rounded-xl">
        <button type="submit"
          class="bg-[<?php echo $cor_login_destaque; ?>] hover:bg-[<?php echo $cor_login_destaque; ?>] text-white w-full py-3 rounded-lg text-lg font-bold transition-colors">
          Entrar
        </button>
      </div>
    </form>

    <div class="text-center">
      <button onclick="mostrarCadastro()"
        class="border border-[<?php echo $cor_login_destaque; ?>] text-[<?php echo $cor_login_destaque; ?>] bg-transparent hover:bg-[<?php echo $cor_login_destaque; ?>] hover:text-white px-6 py-2 rounded-lg text-sm font-medium transition-colors">
        Cadastre-se
      </button>
    </div>
  </div>

  <!-- Formulário de Cadastro Inline -->
  <div id="cadastroContainer<?php echo $login_id_sufixo; ?>" class="hidden w-full">
    <div class="rounded-lg shadow-lg p-6 mb-6 bg-gray-100 dark:bg-[<?php echo $cor_login_bg_card_dark; ?>]<?php echo $classe_borda_card; ?>">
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

        <div style="border: 2px solid <?php echo $cor_login_destaque; ?>; padding: 3px;" class="rounded-xl">
          <button type="submit"
            class="bg-[<?php echo $cor_login_destaque; ?>] hover:bg-[<?php echo $cor_login_destaque; ?>] text-white w-full py-3 rounded-lg text-lg font-bold transition-colors">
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
      class="<?php echo $classe_botao_voltar; ?>">
      <i class="fas fa-arrow-left mr-2"></i>
      Voltar
    </button>
  </div>
</div>
