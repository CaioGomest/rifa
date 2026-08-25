# Análise Completa do Sistema — Rifa Online (kfpremios.com)
### Documento de referência para a refatoração v2.0

> **Escopo**: varredura de leitura de ~320 arquivos PHP em `c:\xampp\htdocs\rifa` (raiz, `painel/`, `afiliados/`, `functions/`, `gateway/`). Nenhum arquivo foi alterado — este documento descreve fielmente o comportamento **atual** (estado v1) do sistema, para servir de base ao planejamento da v2.0.
> **Data da análise**: 2026-08-23.
> **Como ler**: comece pela Parte 1 (visão geral) e pela Parte 6 (achados priorizados) se seu objetivo é decidir o que atacar primeiro na refatoração. As Partes 2–5 são o catálogo detalhado, arquivo por arquivo.

---

## Parte 1 — Visão Geral do Sistema

### 1.1 O que o sistema faz

É uma plataforma de **rifas/sorteios online**: o administrador cria "campanhas" (rifas), define preço por número/cota, pacotes promocionais, e os clientes compram cotas via PIX. O sistema também tem:

- **Programa de afiliados**: parceiros com link próprio ganham comissão sobre vendas que geram.
- **Gamificação**: roleta e raspadinha como bônus vinculados à compra (giros/cartelas concedidos por pacotes promocionais), com prêmios configuráveis.
- **Cotas premiadas**: números específicos sorteados previamente que dão prêmio automático a quem comprar aquele número.
- **4 gateways de pagamento PIX**: Mercado Pago, Pay2M, Paggue e Efipay (com split de pagamento).
- **Painel administrativo completo**: campanhas, pedidos, clientes, usuários, afiliados, relatórios, sorteios.
- **Integrações de tracking**: Pixel Facebook, Google Analytics, UTMify, TikTok (parcialmente implementadas/desabilitadas).

### 1.2 Arquitetura técnica

- **Stack**: PHP procedural/misto (sem framework), MySQL/MariaDB via `mysqli` (procedural e OO misturados), sem ORM, sem autoload/Composer (exceto o SDK vendor do Mercado Pago).
- **Multi-subdomínio**: o mesmo código-base serve 3 "sites" via detecção de subdomínio (`config.php`): domínio principal (loja), `painel.dominio.com` (admin) e `afiliados.dominio.com` (afiliados). Domínio de produção (`kfpremios.com`) está hardcoded.
- **Sessão única compartilhada**: `$_SESSION['usuario']` é usado tanto para clientes (compradores) quanto para usuários do sistema (admin/afiliado), diferenciando por quais chaves existem dentro do array (`cliente_id` vs `usuario_id`/`usuario_tipo`). Não há separação de namespace.
- **Sem migrations**: há DDL (`ALTER TABLE`) embutido em funções de runtime (`garantirColunasEfipayConfiguracoes()`, `garantirColunaJogosPedidos()`), rodando `SHOW COLUMNS`/`ALTER TABLE` a cada chamada de função de negócio.
- **Sem testes automatizados** identificados no escopo analisado.

### 1.3 Schema do banco de dados (7 tabelas)

| Tabela | Papel |
|---|---|
| `campanhas` | A rifa em si: preço, quantidade de números, pacotes promocionais/exclusivos (JSON), configuração de ranking, barra de progresso, sorteio, cotas em dobro, cotas premiadas (CSV/JSON), roleta e raspadinha (JSON) |
| `clientes` | Compradores (nome, email, telefone, CPF) |
| `configuracoes` | Configuração global única (linha `id=1`): tema, credenciais dos 4 gateways de pagamento **em texto plano**, pixels de tracking, textos institucionais |
| `configuracoes_afiliados` | Comissão, código do afiliado, dados bancários/PIX |
| `historico_sorteios` | Registro de sorteios realizados |
| `lista_pedidos` | Pedidos: cliente, campanha, afiliado, números comprados, valor, status (0=pendente/1=pago/2=cancelado), dados do PIX, e estado dos jogos (giros/raspadinhas) serializado em JSON na coluna `jogos` |
| `pagamentos_afiliados` | Pagamentos de comissão a afiliados (pendente/confirmado/rejeitado) |
| `usuarios` | Usuários do sistema: `usuario_tipo` 0=comum, 1=admin, 2=afiliado; flag adicional `usuario_adm_master` para permissões extra-sensíveis |

**Observação estrutural**: várias entidades que deveriam ser tabelas relacionais próprias (cotas premiadas, itens de roleta/raspadinha, pacotes promocionais, jogos por pedido) são armazenadas como **texto/CSV/JSON dentro de colunas** de `campanhas` e `lista_pedidos`. Isso dificulta integridade referencial, indexação e consultas, e é uma das mudanças estruturais mais recomendadas para a v2.0.

### 1.4 Mapa das 4 áreas do sistema

| Área | Local | Arquivos | Público-alvo |
|---|---|---|---|
| **Site público / loja** | raiz (`c:\xampp\htdocs\rifa\*.php`) | ~43 | Visitantes e clientes compradores |
| **Painel administrativo** | `painel/` | 65 | Administradores (`usuario_tipo=1`) |
| **Área de afiliados** | `afiliados/` + `afiliados.php` (raiz) | 15 | Afiliados (`usuario_tipo=2`) |
| **Camada de negócio / integrações** | `functions/` + `gateway/` | 14 + 5 (+ vendor) | Usado por todas as áreas acima |

### 1.5 Fluxo de compra, ponta a ponta

```
index.php (lista campanhas)
   |
   v
campanha.php?id=X  (+ layout_a..e.php conforme campanhas.layout)
   |   -- seleção de cotas / pacotes / jogos-bônus
   |   -- login/cadastro inline por telefone se necessário
   | (POST via #formComprar)
   v
processamento_pagamento.php
   |   -- cria lista_pedidos (status=0)
   |   -- tenta gerar PIX em cascata: MercadoPago → Pay2M → Paggue → Efipay
   | (redirect)
   v
pagamento.php?order_id=Y
   |   -- mostra QR Code / copia-e-cola, countdown, roleta/raspadinha se aplicável
   |                                  ^
   | polling AJAX a cada 10s          | cron em lote (servidor)
   v                                  |
verifica_status_pagamentos_unico.php  verifica_status_pagamentos.php
   |  (só Pay2M/Efipay)                  (só Pay2M/Efipay)
   |
   +-- webhook.php (push do gateway; ÚNICO caminho real de confirmação para MercadoPago)
   |
   v (quando status=1 / pago)
meus_titulos.php  -- cliente consulta histórico de pedidos (exige sessão)
```

**Ponto crítico de arquitetura**: existem **3 caminhos concorrentes** de confirmação de pagamento (webhook, polling individual, cron em lote) sem trava de idempotência forte — cada um pode disparar eventos de tracking (UTMify/Facebook) duplicados para o mesmo pedido.

---

## Parte 2 — Site Público / Fluxo de Compra (raiz)

### 2.1 Infraestrutura

| Arquivo | Papel | Observações |
|---|---|---|
| `conexao.php` | Conexão MySQLi global (`$conn`) | Credenciais de produção **hardcoded em texto plano**; `display_errors`/`error_reporting(E_ALL)` sempre ligados (vaza detalhes técnicos em produção) |
| `config.php` | Detecção de subdomínio, geração de URLs/assets (`asset()`, `getBaseUrl()`, `redirectToCorrectSubdomain()`) | Domínio `kfpremios.com` hardcoded; referência residual a `lorenafernandes.com` num check de ambiente local (resquício de outro cliente) |
| `apply_auth_protection.php` | **Script de manutenção**, não página de runtime — reescreve `afiliados/*.php`/`painel/*.php` injetando `require auth_check.php` via regex | **Crítico**: sem autenticação nem trava, acessível publicamente e **reescreve arquivos do projeto em produção** se alguém acessar a URL |
| `phpinfo.php` | `phpinfo()` exposto | Vaza versão do PHP, extensões, caminhos internos — remover |
| `debug_assets.php` / `debug_tema.php` | Páginas de depuração de assets/tema | Sem autenticação, deveriam ser removidas |
| `header.php` / `footer.php` | Head e rodapé compartilhados | 3 tags `<meta viewport>` duplicadas; cor verde do Tailwind sobrescrita globalmente via `!important`; copyright com ano fixo "2026" |
| `termos.php` | Página estática de termos | Não usa `header.php`/`footer.php` — duplica HTML manualmente, inconsistente com o resto |
| `logout.php` | Encerra sessão | Redireciona via `HTTP_REFERER` (frágil, controlável pelo cliente) |
| `default.php` | Parking page da Hostinger | Arquivo morto, não referenciado — remover |

### 2.2 Fluxo de compra (arquivos centrais)

| Arquivo | Papel | Pontos-chave |
|---|---|---|
| `index.php` | Home — lista campanhas ativas, destaque, ganhadores, FAQ | JOIN de ganhadores por `vencedor_sorteio = telefone` é frágil (telefone não é chave estável); script UTMify roda sempre mesmo com integração desligada; HTML inválido (`<scriptsrc=...>`) |
| `campanha.php` (~91 KB) | "Carrinho": seleção de cotas, pacotes, jogos-bônus | Maior/mais complexo arquivo do site — PHP + milhares de linhas JS inline; cálculo de "cotas em dobro" feito em dois lugares (JS exibição vs PHP persistência), risco de divergência entre o que o cliente vê e o que é cobrado; instrumentação de profiling deixada em produção |
| `layout_a.php` .. `layout_e.php` (37–59 KB cada) | 5 "peles" visuais alternativas da mesma tela de compra | ~250 KB de HTML/JS majoritariamente duplicado; regra de negócio idêntica nas 5, só muda apresentação — forte candidato a virar um único template parametrizável |
| `processamento_pagamento.php` | Cria o pedido e aciona o gateway de pagamento em cascata | **`cliente_id` do POST não é validado contra a sessão** — pode gerar pedidos em nome de outro cliente; duplica lógica de comissão de afiliado já calculada em `campanha.php` |
| `pagamento.php` (~116 KB, maior arquivo do sistema) | Checkout/PIX + interface de roleta/raspadinha | **Sem checagem de posse do pedido** (qualquer um com `order_id` acessa); **resultado da roleta/raspadinha é decidido no JavaScript do navegador**, servidor só valida estoque a posteriori; polling só funciona para Pay2M/Efipay — MercadoPago depende 100% do webhook |
| `webhook.php` | Recebe notificações dos gateways (MP, Paggue, Efipay) | `validateWebhook()` **não valida assinatura real**, só checa se token/corpo não estão vazios; UPDATEs por concatenação de string (sem prepared statement); Pixel Facebook ecoado como `<script>` dentro de resposta de webhook (não faz sentido funcional) |
| `verifica_status_pagamentos_unico.php` / `verifica_status_pagamentos.php` | Polling individual (AJAX) e cron em lote — só Pay2M/Efipay | Lógica de UTMify/cotas premiadas duplicada quase byte-a-byte entre os dois; cron aceita chamadas HTTP públicas sem autenticação, disparando até 80 requisições externas por chamada |
| `pagamento utmfy.php` (nome com espaço) | Versão órfã, suporta só Pay2M | **Código morto com token de API UTMify hardcoded vazado no código-fonte** — considerar comprometido, rotacionar e remover o arquivo |
| `meus_titulos.php` | Histórico de pedidos do cliente | Única página do fluxo que checa sessão de cliente de fato; N+1 queries (campanha buscada dentro do loop de pedidos), 5 chamadas separadas a `listaPedidos` |

### 2.3 Autenticação de cliente

Sessão única `$_SESSION['usuario']` compartilhada entre cliente e usuário de sistema. **4 endpoints diferentes reimplementam a mesma busca de telefone com pequenas divergências**:

| Arquivo | Diferença notável |
|---|---|
| `ajax_login.php` | `session_unset()` chamado incondicionalmente antes de validar — pode destruir sessão válida em tentativa de login com telefone errado |
| `ajax_cadastro.php` | Valida CPF com dígito verificador completo; seta sessão só em formato aninhado |
| `verificar_cliente.php` | Valida CPF só por comprimento (11 dígitos, sem dígito verificador) — inconsistente com `ajax_cadastro.php`; seta sessão em dois formatos (aninhado + solto) |
| `verificar_cliente_telefone.php` | Login-only; 4ª reimplementação da mesma busca UNION `usuarios`+`clientes` |

`login.php` (email/senha) parece ser uma segunda porta de entrada residual de versão anterior, não usada pelo fluxo de cliente atual (que usa telefone via `login_cliente.php`).

### 2.4 Jogos/Brindes (Roleta e Raspadinha)

Existem **dois conjuntos paralelos de endpoints** fazendo a mesma coisa:

- **A) Legados individuais** (efetivamente usados por `pagamento.php`): `get_itens_jogo_pedido.php`, `consumir_jogo.php`, `registrar_resultado_jogo.php`, `resgatar_premio_jogo.php`, `get_premios_pedido.php`, `get_itens_jogo.php`, `itens_jogo_pedido.php` (proxy que faz `file_get_contents` de loopback para o endpoint B).
- **B) Unificado** (`ajax_jogos.php`, roteado por `acao`): replica as mesmas 5 operações, mas **suas ações `consumir`/`registrar`/`resgatar` não têm nenhum chamador real** identificado — só `saldo_itens` é usado (via o proxy).

Regra de negócio central: no máximo `floor((vendidos/total_numeros) * 10)` prêmios distribuídos por tipo de jogo por campanha — duplicada entre `registrar_resultado_jogo.php` e a ação `registrar` de `ajax_jogos.php`. **Token do pedido é opcional** na maioria dos endpoints — sem ele, qualquer `pedido_id` pago é aceito sem checar posse.

### 2.5 Utilitários / arquivos quebrados

- `validar_compra.php`: **quebrado** — referencia `require_once 'config/database.php'` (caminho inexistente no projeto).
- `verificar_itens_disponiveis.php`: redundante com a lógica já presente em `get_itens_jogo*.php`.
- `monitor_status.php`: script de diagnóstico pensado para Linux/CLI (`posix_kill`), mas acessível via navegador sem autenticação.
- `afiliados.php` (raiz): fragmento incompleto (parece colado de um editor, comentário cortado `<!-- ... existing code ... -->`), mostra histórico de pagamentos de afiliado; nome idêntico à pasta `afiliados/` é confuso.

---

## Parte 3 — Painel Administrativo (`painel/`, 65 arquivos)

### 3.1 Autenticação/Acesso

**3 implementações distintas e não centralizadas** do mesmo guard de autenticação: `auth_check.php`, `header.php` (reimplementa inline) e `sidebar.php` (reimplementa de novo, com fallback próprio). Risco de inconsistência/bypass se uma página incluir só uma delas.

- `mensagem.php`: reflete `$_REQUEST['mensagem']` no HTML **sem `htmlspecialchars()`** — XSS refletido.
- `debug_sidebar.php`: cria sessão de admin fake para debug — não deveria existir em produção.
- `default.php` / `default.php.old.php`: parking page da Hostinger, idênticos, lixo de deploy.

### 3.2 Dashboard (`index.php`)

KPIs (faturamento, pedidos aprovados/pendentes, ticket médio) e 4 gráficos (amCharts 5). Agregações feitas iterando arrays em PHP puro em vez de SQL — pode não escalar com grande volume de pedidos.

### 3.3 Gestão de Campanhas

~12 arquivos de "sub-telas" (`campanha.php`, `imagens.php`, `desconto.php`, `cotas_dobro.php`, `cotas_premiadas.php`, `ranking.php`, `ganhadores.php`, `sorteios.php`, `roletas_raspadinhas.php`, `dados.php`, `consultar_cota.php`) que replicam sidebar/header e frequentemente fazem query direta em vez de usar `functions_campanhas.php` consistentemente.

- `campanhas.php` (listagem): **N+1 queries** — calcula vendidos/arrecadado por campanha dentro do loop.
- `campanha.php` (CRUD): delega para `criaCampanha()`/`editaCampanha()`, funções com **50+ parâmetros posicionais** — altíssimo risco de erro de ordenação.
- `cotas_premiadas.php`: restrita a `usuario_adm_master`; dados modelados em CSV/JSON em colunas de texto, não tabela relacional.
- `aplicar_correcoes_urls.php`: script one-off de migração, não deveria estar acessível em produção.

### 3.4 Gestão de Pedidos

| Arquivo | Observação |
|---|---|
| `pedidos.php` | Listagem/filtros; se `usuario_adm_master`, permite trocar número de pedido via `ajax/trocar_numero_pedido.php` |
| `pedido.php` | SQL direto na página, não usa `functions_pedidos.php` — quebra consistência de camadas; `token_pedido` via `uniqid()` (fraco) |
| `excluir_pedido.php` | **Endpoint ainda ativo e deleta de fato**, embora a UI diga "função desabilitada, use cancelamento" — inconsistência UI/backend |
| `ajax/trocar_numero_pedido.php` | **Achado de segurança mais relevante do painel**: troca número de bilhete de um pedido, mas **não checa `usuario_adm_master` no backend** — a restrição existe só no front-end |

### 3.5 Gestão de Clientes / Usuários

- `cliente.php` tem `error_log()` de debug deixados no código (dados de POST).
- `novo_cliente.php` duplica funcionalidade já presente em `clientes.php`.
- `usuario.php`: ao criar afiliado, gera `codigo_afiliado` via `gerarCodigoAleatorio()` **sem checagem de colisão/unicidade** no banco.
- Modelo de permissões usa `usuario_tipo` (1=admin, 2=afiliado) **mais** um flag `usuario_adm_master` para ações sensíveis — esse segundo nível não é checado de forma consistente no backend (ver 3.4).

### 3.6 Configurações do Sistema

`configuracoes.php`: tela monolítica com abas JS, delega para `atualizaConfiguracoes()` — outra função com dezenas de parâmetros posicionais. Contém blocos HTML comentados (Mercado Pago, TikTok, Kawai, Google Analytics) — features desabilitadas mas não removidas.

### 3.7 Afiliados (visão do admin)

`gerenciar_afiliados.php` lista afiliados, vendas, comissões e registra pagamentos. Cálculo de comissão via subquery correlacionada **repetido em pelo menos 3 arquivos** do painel (e mais 3 na área de afiliados — ver Parte 4).

### 3.8 Sorteios / Ranking / Ganhadores / Cotas Premiadas

Conjunto robusto de endpoints AJAX (`gerar_cotas_premiadas.php`, `limpar_cotas_premiadas.php`, `editar_item_cota_premiada.php`, etc.) atuando sobre colunas de texto/CSV — limitação estrutural para consultas e integridade.

### 3.9 Scripts de manutenção/debug a remover

`debug_sidebar.php`, `default.php`/`default.php.old.php`, `aplicar_correcoes_urls.php` — todos candidatos a sair do document root de produção.

### 3.10 Endpoints AJAX (`painel/ajax/`, 20 arquivos)

Cobrem: campanha (preço, deletar, finalizar, editar imagens), cota premiada (gerar/limpar/editar/excluir/estatísticas), pedido (trocar número, buscar cliente por bilhete, consultar cota, atualizar status de prêmio), usuário (deletar), configurações (salvar, remover imagem), sorteio (realizar).

### 3.11 Síntese de riscos prioritários do painel

1. Unificar autenticação num único guard com RBAC explícito (`usuario_tipo` + `usuario_adm_master`).
2. Corrigir falta de checagem de autorização em `trocar_numero_pedido.php`.
3. Sanitizar saída em `mensagem.php` (XSS refletido).
4. Remover arquivos de debug/lixo do produção.
5. Quebrar `editaCampanha()`/`atualizaConfiguracoes()` (dezenas de parâmetros posicionais) em updates parciais por seção.
6. Padronizar camada de acesso a dados (várias páginas fazem SQL cru na view).
7. Modelar cotas premiadas como tabela relacional.
8. Resolver N+1 queries em `campanhas.php`.

---

## Parte 4 — Área de Afiliados (`afiliados/` + `afiliados.php`, 15 arquivos)

### 4.1 Achado crítico de segurança

**`afiliados/aprovar_pedido.php` não tem nenhuma autenticação/autorização.** Aceita `id` via GET e marca qualquer pedido do sistema como pago (`status=1`), sem checar sessão, tipo de usuário, nem posse. Prioridade máxima de correção.

Também crítico: **`afiliados/aplicar_correcoes_urls.php`** é um script de migração one-off exposto publicamente sem autenticação, capaz de reescrever arquivos PHP do sistema via regex (hoje majoritariamente inofensivo porque os arquivos-alvo não existem nesta pasta, mas a superfície de ataque continua exposta).

### 4.2 Autenticação — 6 reimplementações da mesma regra

A regra "logado e `usuario_tipo == 2`" está duplicada manualmente em `index.php`, `afiliado_relatorio.php`, `configuracoes_afiliado.php`, `afiliado_links.php`, `afiliados.php` (raiz) e `header.php`, cada uma com pequenas variações de destino de redirect — apesar de existir um `auth_check.php` dedicado, usado de fato só por `sidebar.php`.

### 4.3 Páginas

| Arquivo | Papel | Observações |
|---|---|---|
| `index.php` | Dashboard do afiliado (KPIs, comissões, histórico) | Declara 5 funções auxiliares localmente (risco de redeclaração); grandes blocos de UI comentados (código morto) |
| `afiliado_links.php` | Links de divulicação por campanha | Limpa prefixo `afiliados.` do host antes de montar link — os outros dois arquivos abaixo **não fazem essa limpeza**, gerando links inconsistentes dependendo de onde foram gerados |
| `configuracoes_afiliado.php` | Edição de perfil + dados bancários PIX | **Bug real**: UPDATE sempre grava campos de banco tradicional (agência/conta) mesmo removidos do formulário HTML — apaga dados existentes silenciosamente a cada salvamento; upload de avatar sem validação de MIME real |
| `afiliado_relatorio.php` | Relatório completo (órfão — link comentado no menu) | Sobrepõe `index.php`+`afiliado_links.php`; botão "Voltar" aponta para página do painel admin que não existe aqui; formulário de pagamento submete para `processar_pagamento.php`, **que não existe na pasta** |
| `header.php` | Bootstrap + head | Contém switch de páginas, arrays e script de configurações de gateway **copiados do painel admin sem relação com afiliados** — código morto que aumenta payload de toda página |
| `sidebar.php` | Menu lateral | Único arquivo que de fato usa `auth_check.php`; item "Relatórios" comentado; item "Ranking" aponta para arquivo inexistente |
| `login.php` / `logout.php` | Login/logout compartilhado entre tipos de usuário | Sem CSRF, sem rate limiting |
| `default.php` / `default.php.old.php` | Parking page Hostinger, idênticos | Lixo de deploy |

### 4.4 Duplicação de função `renderInputLink()`

Declarada de forma idêntica em **4 arquivos diferentes** (`afiliado_relatorio.php`, `configuracoes_afiliado.php`, `afiliado_links.php`) — risco real de fatal error por redeclaração se dois desses arquivos forem incluídos no mesmo request futuramente.

### 4.5 Recomendações priorizadas

**Segurança (alta prioridade)**: autenticar `aprovar_pedido.php`; remover/proteger `aplicar_correcoes_urls.php`; validar upload de avatar; adicionar CSRF.
**Bugs funcionais**: corrigir apagamento silencioso de dados bancários; resolver endpoint `processar_pagamento.php` ausente; unificar geração de link de afiliado.
**Organização**: centralizar auth em `auth_check.php`; extrair `renderInputLink()`/funções utilitárias para `functions/`; criar `getDadosAfiliado()` central; limpar `header.php` de código copiado do admin; mover `afiliados.php` (raiz) para dentro da pasta; remover arquivos `default.php*`.

---

## Parte 5 — Camada de Negócio e Gateways (`functions/`, `gateway/`)

### 5.1 `functions/` — ~65 funções em 14 arquivos

| Arquivo | Conteúdo | Achados principais |
|---|---|---|
| `functions_afiliados.php` | Listagem de afiliados, comissões, geração de código | `listaAfiliados` com 6 subqueries correlacionadas por linha — não escalável |
| `functions_campanhas.php` | CRUD de campanha, seleção de números disponíveis | `editaCampanha()` ~50 parâmetros; **3 funções paralelas** para "números disponíveis" (`obterNumerosDisponiveis`, `obterNumerosDisponiveisSequencial`, `count_obterNumerosDisponiveis`); `processarCompraNumeros()` usa API **PDO** num `$conn` que é sempre `mysqli` — **função quebrada se chamada**; `editaVencedorCampanha()` com SQL interpolado diretamente (injeção) |
| `functions_pagamentos.php` | Pagamentos de comissão a **afiliados** (não confundir com pagamento de cliente) | Nome do arquivo é enganoso |
| `functions_relatorios.php` | Agregações de faturamento/clientes/cotas | Mistura SQL concatenado e prepared statement no mesmo arquivo |
| `functions_servicos.php` | **Módulo aparentemente órfão de outro produto** (marketplace de "serviços") — tabelas `servicos`/`servico_tipo` não existem no schema de rifas | `totalServicos()` chama `mysqli_fetch_all_mod()` (função inexistente) e consulta tabela `servico` (sem "s") — **quebrado**. Forte candidato a remoção total na v2.0 |
| `functions_sistema.php` | Config global, formatação de cotas, sorteio | `atualizaConfiguracoes()` ~45 parâmetros, grava credenciais de gateway em texto plano; `garantirColunasEfipayConfiguracoes()` roda `ALTER TABLE` a cada chamada (DDL em runtime) |
| `functions_sorteio.php` | Seleção de números considerando cotas premiadas | Guard `function_exists()` inconsistente (falta em 2 funções) |
| `functions_uploads.php` | Upload de imagens de campanha | Só valida extensão, não MIME real; `editarImagemCapa()` checa `$_POST` mas usa `$_FILES` — **bug** |
| `functions_usuarios.php` | Login, CRUD de usuários/afiliados | `listaCliente()` (singular) conflita com `listaClientes()` de outro arquivo; `criarUsuario`/`atualizarUsuario` não garantem hash de senha — depende do chamador |
| `login_function.php` | Roteador de login/cadastro | Chama `criarUsuario()` com assinatura posicional **incompatível** com a definição real `($conn, $dados)` — **trecho de cadastro provavelmente quebrado** |
| `realizar_sorteio.php` | Endpoint de sorteio de brinde entre pedidos pagos | 4 estratégias de seleção; usa `shuffle()` (não criptográfico, aceitável para sorteio administrativo) |
| `searchServ.php` | Busca do módulo "serviços" órfão | Mistura escaping manual com prepared statement de forma confusa |
| `functions_clientes.php` | CRUD/busca de clientes | `getCliente()` com **SQL interpolado sem escaping nem prepared statement** — injeção se `$id` não vier validado do chamador |
| `functions_pedidos.php` | Núcleo de pedidos, QR Code, jogos | `listaVendasAfiliados()` quase 100% duplicada de `listaPedidos()`; `criarPedido()` **ignora silenciosamente** o parâmetro `$status` recebido (sempre força pendente); `getPedido()` faz JOIN por `produto_id` — coluna real é `campanha_id`, **join sempre falha**; `consumirJogoDoPedido()` sem lock (race condition), diferente de `decrementarQuantidadeItem()` que usa `SELECT...FOR UPDATE` |

### 5.2 Gateways de Pagamento — comparativo

| Aspecto | Mercado Pago | Pay2M | Paggue | Efipay |
|---|---|---|---|---|
| Integração | SDK oficial | cURL puro | cURL + `phpqrcode` (QR gerado localmente) | cURL + mTLS (certificado cliente) |
| Autenticação | Access Token | OAuth2 client_credentials | HMAC-SHA256 + Bearer (2 funções redundantes fazendo o mesmo) | OAuth2 + certificado mTLS |
| Confirmação | **Webhook** (único caminho real) | **Polling** apenas | **Webhook**, sem revalidação — confia direto no payload | **Webhook + Polling** |
| Validação de assinatura do webhook | Reconsulta API (mitiga parcialmente) | N/A | **Nenhuma** — aceita payload cru | **Nenhuma** |
| Split de pagamento | Não | Não | Não | **Único com split implementado** |

`validateWebhook()` (comum aos 3 que usam webhook) só verifica se token/corpo não estão vazios — **não valida HMAC/assinatura de nenhum provedor**. Existem **3 pontos de código diferentes** fazendo `UPDATE lista_pedidos SET status=1` na confirmação, sem função central compartilhada.

---

## Parte 6 — Achados Consolidados e Prioridades para a v2.0

### 6.1 Segurança — corrigir antes de qualquer refatoração de código

1. **`afiliados/aprovar_pedido.php` sem nenhuma autenticação** — qualquer pessoa marca qualquer pedido como pago.
2. **`ajax/trocar_numero_pedido.php`** (painel) sem checagem de `usuario_adm_master` no backend.
3. **`cliente_id` não revalidado contra a sessão** em `processamento_pagamento.php` — permite criar pedidos em nome de outro cliente.
4. **Nenhum webhook valida assinatura/HMAC** dos gateways (MP, Paggue, Efipay) — superfície de fraude de confirmação de pagamento.
5. **`apply_auth_protection.php`** (raiz) e **`afiliados/aplicar_correcoes_urls.php`**: scripts que reescrevem arquivos do sistema, expostos publicamente sem autenticação.
6. **`phpinfo.php`**, **`debug_sidebar.php`**, **`debug_assets.php`**, **`debug_tema.php`**: debug exposto em produção.
7. **Token de API UTMify hardcoded e vazado** em `pagamento utmfy.php` (arquivo morto) — considerar comprometido.
8. **Credenciais de banco em texto plano** em `conexao.php`; credenciais dos 4 gateways em texto plano na tabela `configuracoes`.
9. **Upload de arquivos sem validação de MIME real** (avatares, imagens de campanha) — só checa extensão.
10. **XSS refletido** em `painel/mensagem.php` (`$_REQUEST` sem `htmlspecialchars`).
11. **Falta de checagem de posse do pedido** em `pagamento.php` e endpoints de jogos — acesso por ID/token sem validar dono.
12. **Resultado de roleta/raspadinha decidido no cliente (JS)** — servidor só valida estoque a posteriori.

### 6.2 Bugs funcionais confirmados (não apenas dívida técnica)

- `functions_pedidos.php::getPedido()` — JOIN por coluna errada (`produto_id` em vez de `campanha_id`), campanha sempre nula nesse retorno.
- `functions_pedidos.php::criarPedido()` — ignora o parâmetro `$status` recebido, sempre força pendente.
- `functions_campanhas.php::processarCompraNumeros()` — usa API PDO num `$conn` que é sempre mysqli; quebra se chamada.
- `functions_servicos.php::totalServicos()` — chama função inexistente (`mysqli_fetch_all_mod`) e tabela errada (`servico` vs `servicos`).
- `functions_uploads.php::editarImagemCapa()` — valida `$_POST` mas usa `$_FILES`.
- `login_function.php` — chama `criarUsuario()` com assinatura incompatível com a definição real.
- `afiliados/configuracoes_afiliado.php` — apaga dados bancários tradicionais silenciosamente a cada salvamento (campos removidos do HTML mas ainda gravados como vazio).
- `painel/excluir_pedido.php` — endpoint ainda ativo apesar de a UI dizer que está desabilitado.

### 6.3 Duplicação estrutural (candidatos a unificação)

- **4 implementações de autenticação por telefone** no site público (`ajax_login.php`, `ajax_cadastro.php`, `verificar_cliente.php`, `verificar_cliente_telefone.php`), com validação de CPF divergente entre elas.
- **6 reimplementações do guard de autenticação de afiliado**, apesar de existir `auth_check.php` dedicado.
- **3 implementações do guard de autenticação do painel admin** (`auth_check.php`, `header.php`, `sidebar.php`).
- **5 layouts de campanha quase idênticos** (~250 KB de HTML/JS duplicado) — só a apresentação muda.
- **2 sistemas paralelos de endpoints de jogos** (legado individual vs. `ajax_jogos.php` unificado, majoritariamente não usado).
- **`renderInputLink()`** duplicada em 4 arquivos da área de afiliados.
- **3 pontos de código diferentes** fazendo `UPDATE lista_pedidos SET status=1` na confirmação de pagamento.
- **`listaPedidos()` vs `listaVendasAfiliados()`** — corpo quase idêntico.
- **`obterNumerosDisponiveis()` vs `obterNumerosDisponiveisSequencial()` vs `count_obterNumerosDisponiveis()`** — 3 formas de resolver o mesmo problema.
- Cálculo de comissão de afiliado repetido em pelo menos 6 arquivos (3 no painel, 3 na área de afiliados).

### 6.4 Débito técnico estrutural

- **Funções gigantes com dezenas de parâmetros posicionais**: `editaCampanha()` (~50), `atualizaConfiguracoes()` (~45), `criaCampanha()` (~18), `criarPedido()` (22), `listaPedidos()`/`listaVendasAfiliados()` (13).
- **DDL embutido em runtime** (`ALTER TABLE` a cada request) em vez de migrations versionadas.
- **Modelagem de dados em CSV/JSON** dentro de colunas de texto para: cotas premiadas, itens de roleta/raspadinha, pacotes promocionais, jogos por pedido — deveriam ser tabelas relacionais.
- **Mistura de mysqli procedural e OO**, às vezes na mesma função.
- **SQL concatenado (não prepared statement)** em vários pontos sensíveis, incluindo alguns que recebem dados de webhooks externos.
- **`functions_servicos.php` + `searchServ.php`**: módulo inteiro aparentemente órfão de outro produto (marketplace de "serviços"), não relacionado ao domínio de rifas — candidato a remoção total.
- **Arquivos mortos**: `default.php` (site e painel e afiliados — 3 cópias da parking page Hostinger), `pagamento utmfy.php`, `validar_compra.php` (quebrado), grande parte de `ajax_jogos.php`.
- **Race condition** em `consumirJogoDoPedido()` (sem lock, diferente de `decrementarQuantidadeItem()` que usa `FOR UPDATE`).
- Timezone tratado de forma ad-hoc e inconsistente entre funções.
- Padrão de resposta JSON inconsistente (`success` vs `sucesso`, português/inglês misturado).

### 6.5 Sugestão de ordem de ataque para a v2.0

1. **Fechar os buracos de segurança da seção 6.1** no sistema atual (patches pontuais, sem esperar a reescrita completa) — especialmente `aprovar_pedido.php`, `trocar_numero_pedido.php`, validação de webhook, remoção de arquivos de debug/scripts de migração expostos.
2. **Levantar/confirmar os bugs da seção 6.2** com testes antes de migrar a lógica — alguns podem estar mascarando comportamento que "funciona por acidente" hoje.
3. **Definir o novo modelo de dados** primeiro (tabelas relacionais para cotas premiadas, itens de jogo, pacotes, jogos por pedido) — é a mudança que mais destrava simplificação de código depois.
4. **Escolher um único padrão de acesso a dados** (prepared statements consistentes / query builder leve) e uma única camada de autenticação/autorização (RBAC explícito cobrindo `usuario_tipo` + `usuario_adm_master`).
5. **Consolidar os 5 layouts** em um template único parametrizável.
6. **Unificar os 4 fluxos de autenticação por telefone** e os endpoints de jogos duplicados.
7. **Quebrar as funções gigantes** (`editaCampanha`, `atualizaConfiguracoes`, `criarPedido`) em operações menores por seção/DTO.
8. **Remover módulo órfão `functions_servicos.php`/`searchServ.php`** e todos os arquivos mortos identificados.
9. Só então otimizar performance (N+1 queries, agregações em SQL em vez de PHP).
