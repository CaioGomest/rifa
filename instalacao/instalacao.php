<?php
// Página de instalação — guia de referência para configurar o sistema em um
// novo ambiente (servidor de produção ou máquina local via XAMPP).
// Protegida por .htaccess (Require all denied): contém credenciais reais.
// Abra este arquivo localmente (editor de texto ou "php -S") — não deixe
// esta pasta acessível publicamente.
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Guia de Instalação — Sistema de Rifas</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen">
<div class="max-w-4xl mx-auto px-6 py-10">

  <header class="mb-10">
    <h1 class="text-3xl font-bold text-white">Guia de Instalação</h1>
    <p class="text-gray-400 mt-2">Sistema de Rifas — PHP puro + MySQL/MariaDB, rodando sobre XAMPP/Apache.</p>
    <div class="mt-4 bg-red-900/40 border border-red-700 text-red-200 text-sm rounded-lg px-4 py-3">
      ⚠️ Este arquivo contém credenciais reais. A pasta <code>instalacao/</code> já vem protegida por
      um <code>.htaccess</code> (bloqueia acesso via navegador), mas nunca copie este conteúdo para
      outro lugar público (chat, ticket, repositório externo).
    </div>
  </header>

  <!-- 1. Requisitos -->
  <section class="mb-10">
    <h2 class="text-xl font-semibold text-white mb-3">1. Requisitos</h2>
    <ul class="list-disc list-inside space-y-1 text-gray-300">
      <li>PHP 7.4+ (recomendado 8.x) com extensões: <code>mysqli</code>, <code>curl</code>, <code>gd</code>, <code>mbstring</code>, <code>fileinfo</code>, <code>json</code></li>
      <li>MySQL/MariaDB 5.7+ / 10.x</li>
      <li>Apache com <code>mod_rewrite</code> e <code>mod_headers</code> habilitados</li>
      <li>XAMPP (ambiente local) servindo esta pasta como <code>htdocs/rifa</code></li>
    </ul>
  </section>

  <!-- 2. Banco de dados -->
  <section class="mb-10">
    <h2 class="text-xl font-semibold text-white mb-3">2. Banco de dados</h2>
    <p class="text-gray-300 mb-3">Importe o schema de referência <code>Rifa Atual.sql</code> (raiz do projeto) no banco antes de configurar a conexão. Ele cria as 7 tabelas do sistema e já traz o usuário admin seed.</p>

    <h3 class="font-medium text-white mt-4 mb-1">Credenciais de produção atuais (<code>conexao.php</code>)</h3>
    <div class="bg-black/40 rounded-lg p-4 font-mono text-sm text-green-300 overflow-x-auto">
      host: 127.0.0.1<br>
      porta: 3306<br>
      banco: u538735391_kf<br>
      usuário: u538735391_kf<br>
      senha: RKY~gLOyX:0
    </div>
    <p class="text-gray-400 text-sm mt-2">Essas são as credenciais já ativas em <code>conexao.php</code> — só use para restaurar/migrar o ambiente de produção. Se for trocar a senha do banco, atualize nos dois lugares (servidor MySQL e <code>conexao.php</code>).</p>

    <h3 class="font-medium text-white mt-4 mb-1">Ambiente local (XAMPP)</h3>
    <div class="bg-black/40 rounded-lg p-4 font-mono text-sm text-blue-300 overflow-x-auto">
      host: 127.0.0.1<br>
      porta: 3306<br>
      banco: rifa<br>
      usuário: root<br>
      senha: (vazio)
    </div>
    <p class="text-gray-400 text-sm mt-2">
      Em <code>conexao.php</code> já existe um bloco comentado com esses valores. Para rodar local:
      comente o bloco de produção (linhas 11-14) e descomente o bloco local (linhas 17-19).
      Crie o banco <code>rifa</code> no phpMyAdmin e importe <code>Rifa Atual.sql</code> nele.
    </p>
  </section>

  <!-- 3. Domínio e subdomínios -->
  <section class="mb-10">
    <h2 class="text-xl font-semibold text-white mb-3">3. Domínio e subdomínios</h2>
    <p class="text-gray-300 mb-2">O sistema usa 3 subdomínios (definidos em <code>config.php</code>):</p>
    <table class="w-full text-sm text-left text-gray-300 border-collapse">
      <thead><tr class="border-b border-gray-700 text-gray-400">
        <th class="py-2">Área</th><th>Produção</th><th>Local (XAMPP)</th>
      </tr></thead>
      <tbody>
        <tr class="border-b border-gray-800"><td class="py-2">Site público</td><td>https://kfpremios.com</td><td>http://localhost/rifa</td></tr>
        <tr class="border-b border-gray-800"><td class="py-2">Painel admin</td><td>https://painel.kfpremios.com</td><td>http://localhost/rifa/painel</td></tr>
        <tr class="border-b border-gray-800"><td class="py-2">Afiliados</td><td>https://afiliados.kfpremios.com</td><td>http://localhost/rifa/afiliados</td></tr>
      </tbody>
    </table>
    <p class="text-gray-400 text-sm mt-2">Em produção, os subdomínios <code>painel.</code> e <code>afiliados.</code> precisam apontar (DNS) para o mesmo servidor/pasta — a detecção de área é feita por <code>getCurrentSubdomain()</code> em <code>config.php</code>, não por pastas separadas. Para trocar de domínio, edite <code>DOMAIN_PRINCIPAL</code> em <code>config.php</code> (linha 8).</p>
  </section>

  <!-- 4. Login do admin -->
  <section class="mb-10">
    <h2 class="text-xl font-semibold text-white mb-3">4. Login do administrador</h2>
    <p class="text-gray-300 mb-2">URL de login: <code>/painel/login.php</code> (produção: <code>https://painel.kfpremios.com/login.php</code>).</p>
    <p class="text-gray-300 mb-2">Autenticação é por e-mail + senha (tabela <code>usuarios</code>, coluna <code>usuario_tipo = 1</code> para admin). O dump <code>Rifa Atual.sql</code> já traz uma conta admin seed:</p>
    <div class="bg-black/40 rounded-lg p-4 font-mono text-sm text-yellow-300 overflow-x-auto">
      e-mail: admin@admin.com<br>
      senha: (hash bcrypt no dump — senha original não é recuperável a partir dele)
    </div>
    <p class="text-gray-400 text-sm mt-2 mb-3">⚠️ Troque essa senha assim que possível — o e-mail é previsível. Para definir uma senha nova (ou criar outro admin), gere o hash e aplique via SQL:</p>
    <div class="bg-black/40 rounded-lg p-4 font-mono text-sm text-gray-200 overflow-x-auto">
      # 1. Gerar hash da nova senha (linha de comando, na pasta do projeto):<br>
      php -r "echo password_hash('SUA_SENHA_NOVA', PASSWORD_DEFAULT);"<br><br>
      # 2. Aplicar no banco (troque o hash abaixo pelo que o comando acima gerou):<br>
      UPDATE usuarios SET usuario_senha = '&lt;hash_gerado&gt;' WHERE usuario_email = 'admin@admin.com';
    </div>
  </section>

  <!-- 5. Gateways de pagamento -->
  <section class="mb-10">
    <h2 class="text-xl font-semibold text-white mb-3">5. Gateways de pagamento (PIX)</h2>
    <p class="text-gray-300">As credenciais dos gateways (Mercado Pago, Pay2M, Efipay) <strong>não ficam em arquivo</strong> — são cadastradas pelo painel, em <code>painel/configuracoes.php</code>, e gravadas na tabela <code>configuracoes</code>. Faça login como admin e preencha lá as chaves de cada gateway habilitado. Não é necessário editar código para trocar essas credenciais.</p>
  </section>

  <!-- 6. Guia de cron -->
  <section class="mb-10">
    <h2 class="text-xl font-semibold text-white mb-3">6. Cron (confirmação de pagamentos)</h2>
    <p class="text-gray-300 mb-2">A confirmação de pagamento PIX chega por 3 caminhos: webhook (só Mercado Pago, tempo real, não precisa de cron), polling individual (JS na tela de pagamento) e o cron abaixo — que cobre Pay2M/Efipay, que não têm webhook confiável.</p>

    <h3 class="font-medium text-white mt-4 mb-1">O que agendar</h3>
    <p class="text-gray-300 mb-2"><code>verifica_status_pagamentos.php</code> (raiz do projeto) — varre pedidos pendentes e consulta o status na API de cada gateway em lote.</p>
    <p class="text-gray-400 text-sm mb-2">Rode via linha de comando (CLI), não via URL pública — o endpoint aceita chamadas HTTP sem autenticação (achado de segurança já registrado em <code>ANALISE_SISTEMA_V1.md</code>); pelo CLI esse risco não se aplica.</p>

    <h3 class="font-medium text-white mt-4 mb-1">Windows / XAMPP (Agendador de Tarefas)</h3>
    <div class="bg-black/40 rounded-lg p-4 font-mono text-sm text-green-300 overflow-x-auto">
      Programa: C:\xampp\php\php.exe<br>
      Argumentos: C:\xampp\htdocs\rifa\verifica_status_pagamentos.php<br>
      Repetir a cada: 5 minutos
    </div>

    <h3 class="font-medium text-white mt-4 mb-1">Linux (crontab)</h3>
    <div class="bg-black/40 rounded-lg p-4 font-mono text-sm text-green-300 overflow-x-auto">
      */5 * * * * /usr/bin/php /caminho/para/rifa/verifica_status_pagamentos.php >> /dev/null 2>&1
    </div>
    <p class="text-gray-400 text-sm mt-2">5 em 5 minutos é um ponto de partida razoável; ajuste conforme volume de vendas (picos de campanha podem justificar intervalo menor).</p>
  </section>

  <!-- 7. Checklist -->
  <section class="mb-6">
    <h2 class="text-xl font-semibold text-white mb-3">7. Checklist final</h2>
    <ul class="list-disc list-inside space-y-1 text-gray-300">
      <li>Banco importado e <code>conexao.php</code> apontando para o banco certo</li>
      <li>Domínio/subdomínios configurados em <code>config.php</code> e no DNS</li>
      <li>Login testado em <code>/painel/login.php</code> e senha do admin seed trocada</li>
      <li>Gateways de PIX configurados em <code>painel/configuracoes.php</code></li>
      <li>Cron de <code>verifica_status_pagamentos.php</code> agendado</li>
      <li>Testar uma compra de ponta a ponta (campanha → pagamento → confirmação → meus_titulos.php)</li>
    </ul>
  </section>

</div>
</body>
</html>
