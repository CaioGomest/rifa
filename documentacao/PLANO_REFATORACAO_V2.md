# Plano de Refatoração v2.0 — Passo a Passo

> Documento vivo: atualizado a cada etapa concluída. Mostra em que pé está a refatoração, o que já foi feito e o que vem a seguir.
> Para o levantamento completo do sistema (o "porquê" de cada decisão abaixo), ver [`../ANALISE_SISTEMA_V1.md`](../ANALISE_SISTEMA_V1.md).
> Para as regras de padrão de código que orientam as fases 2 e 3, ver [`../CLAUDE.md`](../CLAUDE.md).
> Para o histórico cronológico de cada mudança concreta (uma frase por mudança), ver [`../atualizacao/logs_atualizacao.txt`](../atualizacao/logs_atualizacao.txt).

**Início**: 2026-08-23
**Regra geral**: sem testes automatizados e é um sistema de pagamento ao vivo — por isso o trabalho é feito por módulo, com verificação (grep de referências) antes de cada remoção/mudança, e não em uma passada única sobre os ~320 arquivos.

---

## As 3 fases

1. **Limpeza** — remover código não usado/desnecessário, sem alterar comportamento. Foco em performance e clareza.
2. **Organização (SRP)** — cada função passa a ter uma única responsabilidade, conforme convenção do `CLAUDE.md`.
3. **Padronização de nomes** — funções, variáveis e classes migradas para as convenções PT-BR do `CLAUDE.md` (camelCase por verbo em funções, snake_case em variáveis).

Ordem dos módulos dentro de cada fase: **site público (raiz) → `functions/` (núcleo compartilhado) → `painel/` → `afiliados/`**. `functions/` vem cedo porque todo o resto depende dele.

---

## Status por módulo

| Módulo | Fase 1 (limpeza) | Fase 2 (SRP) | Fase 3 (nomes PT-BR) |
|---|---|---|---|
| Site público (raiz) | 🟢 varredura ampla concluída (todos os 5 layouts + pagamento.php + index.php) | 🟢 concluída (correções de segurança/bugs) | 🟢 nomes PHP cobertos (config.php, processamento_pagamento.php, webhook.php) |
| `functions/` | 🟢 varredura de mortas concluída | 🟢 concluída (criarPedido, listaPedidos/listaVendasAfiliados) | 🟢 nomes PHP cobertos (buscaCliente, obtemTotal*, buscaPedido) |
| `gateway/` | 🟢 varredura de mortas concluída + Paggue removido | ⬜ não iniciado | 🟢 nomes PHP cobertos (*_gera_pix) |
| `painel/` | 🟢 varredura ampla concluída (9 arquivos editados + 1 removido) | 🟢 concluída (auth, aprovar_pedido, 3 páginas quebradas) | 🟢 nomes PHP cobertos (trocar_numero_pedido, relatorio_premios, export_pedidos, url_helpers) |
| `afiliados/` | 🟢 varredura ampla concluída (5 arquivos editados) | 🟢 concluída (auth, aprovar_pedido, dados bancários) | 🟢 nomes PHP cobertos (url_helpers) |

**Fase 3 — nota de escopo**: "nomes PHP cobertos" significa que a varredura sistemática de funções PHP (não JavaScript embutido) não encontrou mais candidatos óbvios de tradução de baixo risco nesses módulos. Não significa 100% de cada arquivo revisado linha a linha — trabalho fino adicional (casing snake_case→camelCase, variáveis, e principalmente as chaves de contrato JSON consumidas por JS) segue pendente, ver seção "Pendente" da Fase 3.

**Verificação usada em toda a Fase 1**: `php -l` (lint de sintaxe) rodado em 100% dos arquivos após cada lote de edições — baseline em 2026-08-24 sem nenhum erro, mantida a cada mudança.

🟢 concluído · 🟡 em andamento · ⬜ não iniciado

---

## Fase 1 — Limpeza (código morto/não usado)

### Método
Para cada item candidato a remoção: `grep` em todo o repositório confirmando zero referências (`require`/`include`/nome de arquivo/nome de função) antes de apagar. Nada é removido "por suspeita" — só o que foi confirmado sem uso.

### Feito

- [x] **16 arquivos mortos removidos** (2026-08-23): `default.php` + `default.php.old.php` (raiz, `painel/`, `afiliados/` — 6 arquivos, parking page da Hostinger), `phpinfo.php`, `debug_assets.php`, `debug_tema.php`, `painel/debug_sidebar.php` (debug exposto sem autenticação), `pagamento utmfy.php` (código morto com token de API vazado no código-fonte), `validar_compra.php` (quebrado, referenciava caminho inexistente), `apply_auth_protection.php` + `painel/aplicar_correcoes_urls.php` + `afiliados/aplicar_correcoes_urls.php` (scripts de migração one-off que reescreviam arquivos do sistema, expostos publicamente sem autenticação), `functions/functions_servicos.php` + `functions/searchServ.php` (módulo órfão de "serviços"/marketplace, não relacionado ao domínio de rifas, com funções quebradas).
- [x] **8 arquivos de backup soltos removidos** (2026-08-23): `.bak`/`.bak_*`/`.bak-*` esquecidos no repositório por sessões de edição anteriores (`functions_pedidos.php.bak-*`, `layout_e.php.bak_*`, `painel/clientes.php.bak_debug_*`, `painel/ranking.php.bak_*`, 4x `verifica_status_pagamentos.php.bak_*`).
- [x] **Função morta removida** (2026-08-23): `processarCompraNumeros()` em `functions/functions_campanhas.php` — só era chamada pelo `validar_compra.php` já removido; usava API PDO incompatível com o resto do sistema (que usa `mysqli`), portanto quebraria se fosse chamada.
- [x] **`afiliados/header.php` limpo** (2026-08-23): 278 → 148 linhas. Removidos: arrays `$admin_pages`/`$affiliate_pages` (declarados, nunca lidos), switch com casos de páginas do painel admin que não existem dentro de `afiliados/`, bloco de checagem de permissão comentado (com `var_dump`/`die` de debug), chamada duplicada de `listaInformacoes()`, e ~60 linhas da função `habilitaCampo()` + inicialização (copiadas do painel de configurações) — confirmado por grep que nenhuma página de `afiliados/` tem os elementos HTML correspondentes; o bloco era 100% inerte.

- [x] **`gateway/paggue_pix.php` limpo** (2026-08-24): removidas 3 funções mortas (`paggue_get_token`, `paggue_create_order`, `paggue_check_payment`) — nunca chamadas; confirmação real de pagamento do Paggue acontece via lógica embutida em `webhook.php`.
- [x] **`url_helpers.php` limpos** (2026-08-24, `painel/includes/` e `afiliados/includes/`): removidas `createImageWithFallback()` e `getImageInfo()`, definidas mas nunca chamadas.
- [x] **`painel/configuracoes.php` limpo** (2026-08-24): removidos 5 blocos de HTML/PHP comentados (TikTok, Kawai, Google Analytics, Mercado Pago, Paggue) — toggles que já não apareciam nem funcionavam na tela.
- [x] **`afiliados/index.php` limpo** (2026-08-24): removidos os blocos comentados "Status das Comissões" e "Histórico de Pagamentos" (nunca renderizados), a função `getStatusClass()` e o cálculo de `$totais`/`$pagamentos` que só alimentavam esses blocos mortos, e o modal JS `abrirModalPagamento()` (já inatingível, pois seu único chamador estava dentro do HTML comentado).

### Achado — RESOLVIDO (2026-08-24)

✅ ~~Toggles de Mercado Pago/Paggue comentados no admin~~ — **Mercado Pago**: campos restaurados em `painel/configuracoes.php` (ver Fase 2, seção de correções). Como o backend já zerava `habilitar_mercadopago` a cada save quando o checkbox não vinha no POST, isso não era só "impossível configurar" — era um apagamento ativo da configuração a cada vez que o admin salvava qualquer coisa na tela. **Paggue**: decisão do usuário foi remover a integração inteira (achado de segurança do webhook, ver Fase 2) em vez de restaurar a UI — ver seção "Remoção da integração Paggue" abaixo.

- [x] **Varredura automatizada de funções mortas em `functions/` e `gateway/`** (2026-08-24): script por grep comparando definição × chamadas em todo o repositório (case-insensitive, checando também `call_user_func`/variável de função). Confirmadas e removidas 14 funções: `obterNumerosDisponiveisSequencial`, `validarNumerosSolicitados` (`functions_campanhas.php`); `registrarPagamento`, `atualizarStatusPagamento` (`functions_pagamentos.php`); `getFaturamento` (`functions_relatorios.php`); `formatarArrayCotasComLargura`, `formatarCsvCotasComLargura`, `gerarNumeroSorteio` (`functions_sistema.php`); `is_cota_disponivel` (`functions_sorteio.php`); `editarImagemCapa` — quebrada, checava `$_POST` mas usava `$_FILES` (`functions_uploads.php`); `deslogar`, `listaCliente`, `obterUsuario` (`functions_usuarios.php`); `crcChecksum` + a função aninhada `charCodeAt` (`gateway/funcoes_pix.php`).

### Pendente

- [ ] Varredura de código morto no restante do site público (raiz): checar código comentado em `index.php`, `campanha.php`, instrumentação de debug (`marcar_tempo`/`registrar_debug`/`debug_esta_ativo`) usada em `campanha.php`, `processamento_pagamento.php`, `functions_campanhas.php`, `gateway/efipay_pix.php`, `functions_sistema.php` — avaliado e **adiado**: o guard `debug_esta_ativo()` já retorna cedo quando a flag `?debug_perf` não está ativa, então o custo real em produção é mínimo; risco de editar ~50 pontos de chamada em código de pagamento crítico não compensa o ganho. Decisão: manter por ora, revisitar só se aparecer perfilamento indicando custo real.
- [x] **Varredura de funções mortas em `painel/` e `afiliados/`** (2026-08-24): mesmo script grep. Único achado (`escapeCsv` em `painel/export_pedidos.php`) confirmado **falso positivo** — chamada via `array_map('escapeCsv', ...)`, não removida. Reconferidas por segurança (busca por nome entre aspas) as 15 funções já removidas anteriormente: nenhuma delas era chamada como string/callback.
- [x] **Blocos de HTML/JS comentados (código morto de UI) limpos em mais 8 arquivos** (2026-08-24): `afiliados/sidebar.php` (itens de menu para página órfã/inexistente), `painel/header.php` + `afiliados/header.php` (bloco "Botão Dark Mode" — continha uma tag `</button>` órfã sem abertura, bug de marcação junto), `painel/afiliados.php` (praticamente uma cópia de `afiliados/index.php` — mesmos blocos mortos "Status das Comissões"/"Histórico de Pagamentos"/`getStatusClass`/`$totais`/`$pagamentos`), `painel/clientes.php` (botão "Exportar Clientes"), `painel/configuracoes_afiliado.php` + `afiliados/configuracoes_afiliado.php` (bloco "Dados Bancários Tradicionais" — mesmo achado do bug de apagamento silencioso, ver abaixo), `painel/cotas_premiadas.php` e `index.php` (rótulos/ícones soltos).
- [x] **Blocos comentados em `pagamento.php`, `layout_a.php`, `layout_e.php` limpos** (2026-08-24): botão de cancelar pedido + função JS `confirmarCancelamento()` já inatingível (`pagamento.php`); botões de carrossel, resumo de pedido duplicado, mensagem de "sem compradores" com debug de filtro (`layout_a.php`); barra de progresso e chips de pacote promocional duplicados (`layout_e.php`). Todos confirmados sem efeito visual/funcional antes de remover (inclusive checando se algum JS externo dependia do elemento removido — caso do `valorPedidoLoginLayout0`, protegido por `if (elemento)` em `campanha.php`, então remoção é segura).

- [x] **`layout_b.php`, `layout_c.php`, `layout_d.php` limpos** (2026-08-24): mesmo padrão dos outros 2 layouts — botões de carrossel duplicados, mensagens de debug "sem compradores", texto estático "Info Sorteio" morto, barra de progresso duplicada (só `layout_d.php`), resumo de pedido comentado. **Os 5 arquivos de layout (`layout_a..e.php`) estão com a Fase 1 concluída.**

- [x] **Varredura sistemática de blocos de HTML comentado em todo o restante do sistema** (2026-08-24): rodada em `painel/`, `afiliados/`, raiz, `functions/`, `gateway/` (exceto vendor). Não sobrou mais nenhum bloco desse padrão específico.
- [x] **`painel/cliente.php` limpo** (2026-08-24): removidos 5 `error_log()` de debug que dumpavam dados de cliente e do `$_POST` (incluindo CPF/telefone) no log do servidor a cada request, e uma linha `use phpDocumentor\...\Var_;` órfã (resíduo de autocomplete de editor).
- [x] **`painel/ajax/ajax.php` removido** (2026-08-24): placeholder morto (switch vazio, 10 linhas), nunca referenciado por nenhum código do sistema.

### Pendente

- [ ] `painel/` — ainda não houve varredura arquivo-por-arquivo completa de todos os ~41 arquivos restantes da raiz + `ajax/` procurando por outros padrões de código morto além de comentários HTML e `error_log` de debug (ex.: variáveis nunca lidas, branches inalcançáveis). O que foi feito até aqui cobre os padrões mais prováveis (comentários mortos, debug, funções não chamadas) de forma sistemática em todo o diretório — uma segunda passada mais fina fica para quando a Fase 2 tocar cada arquivo individualmente.
- [ ] `afiliados/` — restante dos arquivos além de `header.php`/`index.php`/`sidebar.php`/`configuracoes_afiliado.php` (ex.: `afiliado_relatorio.php` órfão do menu, `renderInputLink()` duplicada em 4 arquivos — tratar na Fase 2 por ser duplicação, não código morto).
- [x] **Parâmetros não usados removidos** (2026-08-24): `$lista_cotas_premiadas_raw`/`$status_cotas` em `obter_numeros_com_premiadas()` (`functions/functions_sorteio.php`) — confirmado só 1 chamador (`processamento_pagamento.php`), atualizado junto.
- [x] **XSS refletido corrigido** (2026-08-24): `painel/mensagem.php` ecoava `$_REQUEST['mensagem']` sem escapar. Adicionado `htmlspecialchars()`. Confirmado só 1 uso legítimo no sistema, com texto puro — correção não quebra nada.

### 🔴 Achado crítico adicional e CORRIGIDO — upload de arquivo sem validação (2026-08-24)

Ao revisar o achado já conhecido "upload sem validação de MIME real" (`functions_uploads.php`), a varredura por `move_uploaded_file` em todo o sistema revelou que o problema era bem mais sério do que o documentado originalmente:

- **`painel/ajax/salvar_configuracoes.php`** — endpoint **órfão** (nada no sistema o chamava, confirmado por grep) **sem nenhuma autenticação**, que aceitava upload de arquivo com **qualquer extensão**, salvando com o nome/extensão original preservados. Ou seja: upload arbitrário de arquivo (inclusive `.php`) por qualquer visitante não autenticado, na prática um vetor de RCE completo. Como a gravação real de configurações do sistema já acontece corretamente — com autenticação — em `painel/configuracoes.php`, este arquivo foi **removido por inteiro** em vez de corrigido (era puro código morto perigoso).
- **`afiliados/configuracoes_afiliado.php`, `painel/configuracoes_afiliado.php`, `painel/usuario.php`** (uploads de avatar) — **nenhuma validação de extensão nem de conteúdo**, e o nome original do arquivo enviado era preservado no disco. Corrigido: whitelist de extensão (jpg/jpeg/png/gif) + `getimagesize()` + nome de arquivo totalmente regenerado (`uniqid()`, sem preservar o nome enviado) nos 3.
- **`painel/configuracoes.php`** (logo, imagem de login, certificado Efipay) — mesmo endpoint autenticado usado de verdade pelo admin, mas **sem whitelist de extensão nenhuma** para nenhum dos 3 uploads. Corrigido com whitelist + `getimagesize()` para logo/login_image; whitelist de extensão (p12/pfx/pem, sem `getimagesize` por não ser imagem) para o certificado.
- **`painel/imagens.php`** (imagem principal/capa/galeria de campanha) — já tinha whitelist de extensão; adicionado `getimagesize()` como camada extra.
- **`painel/processar_pagamento.php`** (comprovante de pagamento de afiliado) — sem validação nenhuma. Como aceita imagem ou PDF, corrigido com validação de tipo MIME real via `finfo` (mais apropriado que `getimagesize`, que só cobre imagens).
- **`functions/functions_uploads.php`** (upload de imagem de campanha, usado por `painel/campanha.php`) — já tinha whitelist de extensão; adicionado `getimagesize()` nas 4 funções.

Todas as correções usam `@getimagesize()`/`finfo` como camada **adicional** à whitelist de extensão já existente (quando existia) — nenhuma removeu a checagem de extensão, só reforçou. Confirmado que `atualizarUsuario()` só grava a coluna de avatar quando o valor não é `null`, então uma validação que falha simplesmente preserva o avatar existente em vez de apagá-lo.

### 🔴 Achado adicional e CORRIGIDO — IDOR nos endpoints de jogos (2026-08-24)

`consumir_jogo.php`, `registrar_resultado_jogo.php`, `resgatar_premio_jogo.php` e as ações `consumir`/`registrar`/`resgatar` de `ajax_jogos.php` tratavam o `token` do pedido como **opcional** — bastava enviar um `pedido_id` alheio (sequencial, fácil de adivinhar/enumerar) para consumir giros/raspadinhas de outro cliente, ou registrar resultado/resgate de prêmio em nome dele. Corrigido tornando o token **obrigatório** nos 6 pontos. Confirmado por grep que `pagamento.php` (único chamador real dos 3 primeiros endpoints) **já envia o token em toda chamada** (`fd.append('token', tokenPedido)`), então a correção não muda nada no fluxo legítimo. As ações de `ajax_jogos.php` não têm nenhum chamador real hoje, então a correção ali é de risco zero.

**Não corrigido, registrado para decisão futura**: `pagamento.php` (a página em si) ainda é acessível só por `order_id` na URL, sem exigir token — alguém com o ID consegue abrir a página e ver o QR code de outro pedido. Corrigir isso exigiria mudar o esquema de URL da página inteira (116 KB, muitas referências internas a `$order_id`) e coordenar com quem gera esses links hoje — risco maior, ficou fora desta rodada.

### 🔴 Achado adicional e CORRIGIDO — `get_itens_jogo_pedido.php` também tinha o mesmo IDOR (2026-08-24)

Ao ser questionado se `get_itens_jogo_pedido.php` (mencionado acima como "não corrigido") ainda estava fora do padrão, revisei de novo: esse endpoint **não tinha suporte a token nenhum** (nem opcional) — bastava `pedido_id` alheio para ler o saldo de giros/raspadinhas de outro cliente. Diferente do caso de `pagamento.php` (que é acesso de página, com tradeoff de UX legítimo para compartilhar QR code entre dispositivos), este é um endpoint JSON puro sem esse tradeoff — não havia motivo para deixá-lo sem token. Corrigido:

- `get_itens_jogo_pedido.php`: token agora obrigatório, validado contra `pedido_id` via `buscaPedidoPorToken()`.
- `pagamento.php`: as 11 chamadas `fetch()` a esse endpoint agora enviam `&token=${tokenPedido}` (variável já existia em escopo, usada pelos outros endpoints de jogo).
- `ajax_jogos.php`, ação `saldo_itens`: mesma correção aplicada por consistência (mesmo bug, mesmo arquivo já tocado nesta sessão nas ações `consumir`/`registrar`/`resgatar`); esta ação não tem chamador real hoje, então risco zero.
- `itens_jogo_pedido.php`: removido — era um proxy órfão (zero chamadores reais, confirmado por grep) que redirecionava para `ajax_jogos.php?acao=saldo_itens` via `file_get_contents()` sem esquema de URL (código já quebrado, nunca funcionou como HTTP request).

`php -l` rodado nos 3 arquivos editados: zero erros.

### Achado adicional e CORRIGIDO — JS órfão e duplicado (2026-08-24)

Durante o levantamento de escopo de JS/CSS (ver Fase 3), confirmado que `afiliados/js/campanhas_editar.js` e `afiliados/js/funcoes_imagens.js` eram cópias byte-a-byte de `painel/js/campanhas_editar.js` e `painel/js/funcoes_imagens.js`, mas **sem nenhum `<script src>` apontando pra elas em lugar nenhum do sistema** (confirmado por grep) — 1.469 linhas mortas. Removidas as cópias de `afiliados/js/`; as de `painel/js/` (as realmente usadas por `painel/campanhas.php`, `painel/sorteios.php`, `painel/desconto.php`) ficaram intactas.

Também consolidado `afiliados/logout.php` (idêntico a `painel/logout.php`) num `require` do arquivo do painel — seguro porque o redirect `header('Location: index.php')` é relativo à URL do navegador, não ao caminho físico do arquivo. `login.php` dos dois módulos, apesar de também idêntico, foi deixado como está: cada um carrega `includes/url_helpers.php` do seu próprio diretório, e as duas implementações desse helper divergem (`painel` usa `asset()`, `afiliados` monta a URL manualmente) — consolidar arriscava mudar o comportamento da tela de login.

## Marco: Fase 1 (limpeza) — cobertura ampla concluída

Nesta rodada, a varredura sistemática de código morto (arquivos órfãos, funções nunca chamadas, blocos de HTML/JS comentados, debug esquecido) foi aplicada a **100% dos módulos do sistema** (site público, `functions/`, `gateway/`, `painel/`, `afiliados/`), não apenas a uma amostra. Isso não significa que every arquivo foi lido linha a linha em profundidade — significa que os padrões de "código morto" mais prováveis foram varridos de ponta a ponta com grep + verificação manual antes de cada remoção, e `php -l` confirma zero erros de sintaxe em todo o sistema após cada lote. Trabalho fino adicional (variáveis não usadas dentro de função, branches inalcançáveis específicas) continuará aparecendo naturalmente conforme a Fase 2 abrir cada arquivo para reorganizar funções.

### Achado — RESOLVIDO (2026-08-24)

✅ ~~Bug de apagamento silencioso de dados bancários~~ — corrigido em `afiliados/configuracoes_afiliado.php` e `painel/configuracoes_afiliado.php`: o UPDATE/INSERT só grava mais `pix_chave`/`pix_tipo` (os campos reais do formulário), não tenta mais gravar `banco_nome`/`banco_agencia`/etc. que não existem no formulário. Ver Fase 2, seção de correções.

---

## Fase 2 — Organização (uma função, uma responsabilidade)

Iniciada em 2026-08-24. Candidatos identificados na análise (ordem sugerida de ataque):

- [x] **Extrair `renderInputLink()` para um helper compartilhado** (2026-08-24): estava duplicada **6 vezes** (não 4 como a análise original estimou — 3 em `afiliados/` + as mesmas 3 replicadas em `painel/`, que tem cópias completas das páginas de afiliado para visão do admin). Consolidada em `afiliados/includes/url_helpers.php` e `painel/includes/url_helpers.php` (uma por módulo, já que são includes separados por subdomínio), guardada com `function_exists()`. Chamadas nas 6 páginas originais mantidas intactas.
- [ ] `functions/functions_campanhas.php::editaCampanha()` (~50 parâmetros posicionais, múltiplas responsabilidades: dados gerais, imagens, pacotes, ranking, sorteio, gamificação) — quebrar em funções por seção.
- [ ] `functions/functions_sistema.php::atualizaConfiguracoes()` (~45 parâmetros) — quebrar por grupo (pagamento, social, SEO/pixels, textos institucionais).
- [x] **`functions/functions_pedidos.php::criarPedido()` migrada para array associativo** (2026-08-24): tinha 22 parâmetros posicionais, mas só **1 chamador** em todo o sistema (`processamento_pagamento.php`, ramo de pedido "somente jogo" roleta/raspadinha) — risco baixo por não haver outros call sites para caçar. Nova assinatura: `criarPedido($conn, array $dados)`. Verificado com script de teste isolado que a nova chamada produz exatamente os mesmos valores que a antiga antes de aplicar a mudança no código real.
- [x] **Consolidar `functions_pedidos.php::listaPedidos()` vs `listaVendasAfiliados()`** (2026-08-24): extraída `montaFiltrosComunsPedidos()` com os 8 filtros idênticos entre as duas (pedido_id, cliente_id, campanha_id, numero_cota, data_inicio, data_fim, nome_cliente, afiliado_id). Os filtros `status`/`metodo` **não foram unificados** porque cada função os trata de forma diferente hoje (ver achado abaixo) — mantidos separados, comentado no código o motivo, para não alterar comportamento silenciosamente.
- [x] ~~Consolidar as 3 funções de "números disponíveis" em `functions_campanhas.php`~~ **Resolvido como efeito colateral da Fase 1** (2026-08-24): `obterNumerosDisponiveisSequencial()` já era a função morta removida na varredura de funções não usadas. Sobraram `obterNumerosDisponiveis()` (seleciona números por amostragem aleatória) e `count_obterNumerosDisponiveis()` (só conta via agregação SQL) — não são duplicatas, resolvem problemas diferentes; nenhuma consolidação necessária.
- [x] **Extrair validadores compartilhados dos 4 endpoints de login/cadastro por telefone** (2026-08-24): `validarTelefone()`, `validarEmail()` e `verificarCampoExistente()` eram byte-idênticas entre `ajax_login.php`/`ajax_cadastro.php` (usados por `campanha.php`) e `verificar_cliente.php`/`verificar_cliente_telefone.php` (usados por `login_cliente.php`) — movidas para `functions/functions_clientes.php`, guardadas com `function_exists()`. **Unificação completa dos 4 endpoints não foi feita**: são 2 pares servindo 2 fluxos de front-end diferentes (`campanha.php` vs `login_cliente.php`), com formatos de resposta JSON e de sessão que já divergiram (`isCliente`/`isUsuarioSistema` num par, só `isCliente` no outro; chaves de sessão diferentes). Fundir os dois pares exigiria também mudar o JS consumidor dos dois fluxos — risco real de quebrar login/cadastro de clientes, o funil de vendas do sistema. Ficou só a redução de duplicação segura (helpers puros).
- [x] **Unificar os guards de autenticação do painel e de afiliados** (2026-08-24): `painel/header.php` e `afiliados/header.php` agora fazem `require_once auth_check.php` em vez de reimplementar a checagem inline. `painel/sidebar.php` e `afiliados/sidebar.php` já delegavam para `auth_check.php` (não eram uma 3ª implementação de verdade) — cada um tinha só uma checagem extra comprovadamente inalcançável, removida. Como consequência direta, removidas 4 reverificações manuais redundantes nas páginas de afiliados (`index.php`, `afiliado_relatorio.php`, `configuracoes_afiliado.php`, `afiliado_links.php`) e uma segunda checagem de admin já morta em `painel/header.php`. **Resultado**: de "3 implementações do painel + 6 do afiliados" para 1 implementação por módulo (`auth_check.php`), usada de forma consistente em todas as páginas. Mudança de comportamento aceita e documentada: usuários com `usuario_tipo` que não seja 1 nem 2 (ex.: `0`, "usuário comum") agora são redirecionados pela lógica de `auth_check.php` (que distingue admin/afiliado) em vez da lógica antiga do `header.php` (que mandava todo mundo não-admin para `../afiliados/index.php` ou `../login.php` sem distinguir) — esse é um caso de borda que na prática não deveria ocorrer (não há fluxo que crie usuário com esse tipo), mas fica registrado.
- [ ] Centralizar a lógica de confirmação de pagamento (hoje vários pontos de código diferentes fazendo `UPDATE lista_pedidos SET status=1`). Parcialmente obsoleto após a remoção do Paggue (ver abaixo) — sobra Mercado Pago, Pay2M e Efipay.

**Nota de risco para o restante da Fase 2**: itens envolvendo guards de autenticação e confirmação de pagamento tocam código de segurança/pagamento ao vivo. São feitos com o mesmo rigor da Fase 1 (grep de todos os call sites antes de mudar, `php -l` a cada lote, e teste isolado de comportamento quando possível), mas exigem mais cautela que a limpeza de código morto.

---

## Correções autorizadas pelo usuário (2026-08-24)

Após o usuário pedir explicitamente "pode corrigir tudo, assim finalizamos a fase 2", os achados abaixo — antes só documentados — foram corrigidos. Todos verificados com `php -l` (zero erros) e, quando possível, com teste isolado de comportamento antes de aplicar no código real.

- [x] **3 páginas do painel admin que estavam completamente inacessíveis**: `painel/afiliados.php`, `painel/afiliado_links.php`, `painel/configuracoes_afiliado.php` exigiam admin (`header.php`) e, logo depois, exigiam afiliado (`tipo == 2`) — nunca satisfazível, sempre redirecionava. Corrigido (na ocasião) para exigir só admin e ler o afiliado alvo via `?id=`. **Atualização (2026-08-24): as 3 foram removidas.** Ficaram redundantes com `painel/afiliado_relatorio.php` (que já cobre links + dados bancários + comissões + pagamentos) e nunca foram linkadas em nenhum menu do admin — confirmado por grep que nada no sistema as referenciava. `configuracoes_afiliado.php` tinha uma diferença real (permitia o admin *editar* o PIX do afiliado, enquanto `afiliado_relatorio.php` só exibe) — perguntei ao usuário antes de remover por não ser puro código morto, e a decisão foi remover mesmo assim: essa capacidade de edição não está em uso em lugar nenhum hoje. Não afeta o painel do próprio afiliado (pasta `afiliados/`), que continua intacto — a confusão inicial do usuário na pergunta foi justamente achar que eu ia mexer lá.
- [x] **Bug de desalinhamento de argumentos em `criarPedido()`**: corrigido — a chamada em `processamento_pagamento.php` agora passa `'tipo_jogo' => $tipo_jogo` corretamente (a coluna `tipo_jogo` passa a ser preenchida; `quantidade_giros_roleta` fica `null`, seu valor correto, para pedidos "somente jogo").
- [x] **Mistura de espaço de ID em `verificar_cliente_telefone.php`**: corrigido — agora grava a sessão por tipo de usuário (`cliente_id` para clientes, `usuario_id`/`usuario_tipo` para admin/afiliado), igual `ajax_login.php` já fazia.
- [x] **2 bugs de filtro em `listaVendasAfiliados()`**: corrigidos, alinhados com `listaPedidos()` (status=0 volta a funcionar como filtro; metodo_pagamento comparado como texto). Confirmado que nenhum dos 5 chamadores atuais passava esses valores, então não muda nada no comportamento de hoje — só destrava uso futuro correto.
- [x] **`afiliados/aprovar_pedido.php` e `painel/aprovar_pedido.php` sem autenticação**: corrigido nos dois — adicionada checagem de sessão admin (`usuario_tipo === 1`, HTTP 403 se falhar). O do painel é o que está realmente em uso (chamado por `painel/pedidos.php`/`pedido_detalhes.php`) e não tinha absolutamente nenhuma checagem antes.
- [x] **`ajax/trocar_numero_pedido.php` sem checagem de `usuario_adm_master`**: conferido — **já estava corrigido** no código atual (achado da análise original de 2026-08-23 não se aplica mais; alguém já corrigiu antes desta sessão). Nenhuma ação necessária.
- [x] **`processamento_pagamento.php` não validava `cliente_id` contra a sessão**: corrigido — adicionado `session_start()` (o arquivo não iniciava sessão nenhuma antes) e checagem de que o `cliente_id` do POST bate com `$_SESSION['usuario']['cliente_id']` antes de criar qualquer pedido. Confirmado que o fluxo legítimo (`campanha.php`) sempre preenche esse campo a partir da própria sessão do cliente, então clientes reais não são afetados — só bloqueia POST forjado.

### Item não corrigido — webhooks sem validação de assinatura

Analisado o risco real por gateway:
- **Mercado Pago**: já reconsulta a API oficial do Mercado Pago com o `payment_id` recebido antes de confiar no evento — um atacante não consegue forjar essa resposta. Risco baixo.
- **Efipay**: usa como identificador um `txid` gerado pelo próprio sistema como token aleatório de 128 bits — inviável de adivinhar. Risco baixo.
- **Paggue**: **não tinha nenhuma verificação** — confiava direto no `status`/`external_id` do payload recebido, e `external_id` é o ID sequencial do pedido (fácil de adivinhar). Qualquer POST externo podia marcar qualquer pedido como pago.

Como corrigir isso de verdade exige um segredo compartilhado configurado tanto no sistema quanto no painel do gateway, e não há como testar contra tráfego real do Paggue neste ambiente, perguntei ao usuário como proceder — implementar algo sem poder testar arriscava tanto deixar a falha aberta quanto (pior) quebrar confirmações de pagamento legítimas.

**Decisão do usuário: remover a integração com Paggue por completo.** Ver seção abaixo.

## Remoção da integração com Paggue (2026-08-24)

Removido de todo o sistema, verificado por grep que não sobrou nenhuma referência ativa:
- `processamento_pagamento.php`: `require` do gateway e bloco da cascata de pagamento removidos.
- `webhook.php`: bloco `if (isset($_GET['notify']) == 'paggue')` removido inteiro.
- `painel/configuracoes.php`: toggle + campos de Client Key/Secret removidos (eu tinha acabado de restaurá-los na correção do achado "Mercado Pago/Paggue sem UI" — revertido só a parte do Paggue).
- `painel/header.php`: chamadas JS `habilitaCampo('habilitar_paggue', ...)` removidas.
- `gateway/paggue_pix.php` e `gateway/funcoes_pix.php` **excluídos** (o segundo só era usado pelo primeiro, ambos ficaram 100% órfãos).

**Deixado intocado, de propósito**: a opção "Paggue" no dropdown de método de pagamento em `painel/pedido.php` (é só um rótulo para pedidos históricos/edição manual, não aciona a integração); os parâmetros `paggue_*` em `atualizaConfiguracoes()` (`functions/functions_sistema.php`) — inofensivos, já que o formulário não os envia mais, então sempre serão gravados como desabilitado/vazio a partir de agora.

## Fase 3 — Padronização de nomes (PT-BR)

Iniciada em 2026-08-24. Método: para cada função com nome em inglês/misto, `grep` confirma em quantos arquivos ela aparece (definição + chamadores) antes de renomear com `sed` (word-boundary, para não pegar substrings de outros identificadores); `php -l` roda em todos os arquivos tocados e depois em 100% do sistema.

### Feito

- [x] **Código morto adicional removido em `config.php`** (2026-08-24, achado durante o mapeamento de nomes): `isCorrectSubdomain()`, `getBaseUrl()` e `redirectToCorrectSubdomain()` nunca eram chamadas (fora do escopo da varredura automatizada da Fase 1, que não cobriu `config.php`). `getCurrentSubdomain()` mantida — é usada internamente por `asset()`, essa com 10 chamadores.
- [x] **~20 funções renomeadas para PT-BR** (2026-08-24), todas de baixo risco (escopo de 1-2 arquivos cada):
  - `verifica_status_pagamentos.php`: `sanitizaDadosLog`, `escreveLog`, `cancelaPedidosPendentesAntigos`, `verificaEFinalizaEfipay`, `verificaEFinalizaPay2m`, `verificaPedidoPay2m`, `verificaPedidoEfipay`, `verificaStatusPedidos`.
  - `verifica_status_pagamentos_unico.php` e `processamento_pagamento.php`: `get_client_ip` → `obterIpCliente` (definições separadas em cada arquivo, renomeadas nas duas).
  - `processamento_pagamento.php`: `date_brazil` → `dataBrasil`, `friendly_error_message` → `mensagemErroAmigavel`, `redirect_erro_campanha` → `redirecionaErroCampanha`.
  - `painel/ajax/trocar_numero_pedido.php`: `parse_cotas_pedido` → `interpretaCotasPedido`, `stringify_cotas_pedido` → `serializaCotasPedido`.
  - `painel/relatorio_premios.php`: `try_decode_json` → `tentaDecodificarJson`, `parse_cotas_premiadas` → `interpretaCotasPremiadas`.
  - `getCliente`/`getDatasFiltro`/`getNovosClientes`/`getTotalCotas`/`getTotalNumerosVendidos`/`getTotalPagamentos` → `buscaCliente`/`obtemDatasFiltro`/`obtemNovosClientes`/`obtemTotalCotas`/`obtemTotalNumerosVendidos`/`obtemTotalPagamentos` (cada par definição+chamador nos respectivos arquivos de `functions/` e `painel/`).
  - Deixados como estão, por serem termos técnicos/loanwords aceitos (ex.: "token") ou nomes de gateway (ex.: `efipay_token`, `mercadopago_generate_pix`, `pay2m_generate_pix`, `gerar_token_acesso`): não fazem parte do escopo de tradução.

- [x] **Segunda rodada de renomeações** (2026-08-24): `mercadopago_generate_pix`/`pay2m_generate_pix`/`efipay_generate_pix` → `mercadopago_gera_pix`/`pay2m_gera_pix`/`efipay_gera_pix` (gateway/*.php + chamadores). `webhook.php`: `validateWebhook()` → `validaWebhook()`; `sanitizeInput()` removida (achado de código morto: só se auto-referenciava recursivamente, nunca era chamada de fora). `getPedido()`/`getPedidoPorToken()` → `buscaPedido()`/`buscaPedidoPorToken()` (`functions_pedidos.php` + chamadores). `escapeCsv()` → `escapaCsv()` em `painel/export_pedidos.php` (incluindo a referência via string em `array_map`). `renderInputLink()` (8 arquivos, já consolidada na Fase 2) → `renderizaCampoLink()`. `resolveImageUrl()` (11 arquivos) → `obtemUrlImagem()`.
- [x] **Mais código morto achado durante o mapeamento** (2026-08-24): `getUploadErrorMessage()` em `painel/campanha.php` — definida, nunca chamada. Removida.
- [x] **Varredura final de cobertura** (2026-08-24): gerada uma lista completa de ~215 nomes de função PHP do sistema (filtrando funções JavaScript embutidas em `<script>`, que ficam fora do escopo — a convenção do `CLAUDE.md` é para código PHP). Conclusão: o sistema **já é majoritariamente PT-BR** (verbos como `buscar`, `cadastrar`, `calcular`, `criar`, `deletar`, `editar`, `enviar`, `gerar`, `listar`, `obter`, `salvar`, `validar`, `verificar` já predominam). Os poucos nomes em inglês/mistos restantes e de baixo risco já foram traduzidos nesta e na rodada anterior; o que resta identificado como PHP genuíno em inglês tem alto acoplamento com JS (contratos JSON) ou é de baixa prioridade (ex. `gerar_token_acesso`, já em PT-BR mas com casing snake_case).

### Decisão de escopo — convenção estendida a JS e CSS (2026-08-24)

Levantamento (agente Explore) sobre o volume de JS/CSS do sistema antes de decidir como aplicar a convenção nova:
- **142 arquivos .php próprios** têm ~14.700 linhas de JS embutido em `<script>` (185 funções, 586 variáveis únicas) + 5 arquivos `.js` reais (~1.567 linhas, com 2 pares 100% duplicados entre `painel/js/` e `afiliados/js/` — ver achado de duplicação abaixo).
- **Funções JS**: já ~100% camelCase (nenhuma em snake_case/PascalCase) — trabalho baixo, revisão pontual de prefixo verbal quando tocar em cada arquivo.
- **Variáveis JS**: ~99% em camelCase (só 6 de 586 já em snake_case) — decisão do usuário: só variáveis de **domínio de negócio** (`token_pedido`, `saldo_giros` etc.) precisam virar snake_case; variáveis técnicas/genéricas (iteradores, refs de DOM: `i`, `el`, `btn`) ficam como estão. Concentração em 4 arquivos (`painel/campanhas.php` 2276 linhas, `campanha.php` 1937, `pagamento.php` 1808, `painel/campanha.php` 863) — candidatos a piloto quando essa frente for atacada.
- **Classes CSS**: ~1.800 linhas de `<style>` autoral, 100% já em kebab-case — decisão do usuário: manter kebab-case (exceção deliberada, registrada em `CLAUDE.md`), não converter para snake_case. Motivo: é o padrão universal de CSS e bate com as classes utilitárias do Tailwind usadas ao lado; converter geraria inconsistência visual sem ganho real.

- [ ] Diretório `functions/` → avaliar migração de nome para `funcoes/` (nome novo criado a partir daqui segue `funcoes/`; diretório existente só é renomeado dentro do escopo de uma tarefa dedicada, conforme `CLAUDE.md`).
- [ ] Migrar acesso a banco de `mysqli` para `PDO` com prepared statements, função por função, ao mesmo tempo em que ela for tocada (não uma migração em massa isolada) — ainda não iniciado.
- [ ] Continuar identificando funções/variáveis em inglês nos módulos ainda não passados a limpo por essa fase: `gateway/mercadopago_pix.php`, `gateway/pay2m_pix.php`, `gateway/efipay_pix.php` (nomes de função mistos EN/PT, ex. `*_generate_pix`), `painel/` (restante dos ~41 arquivos), `afiliados/`, `webhook.php` (`validateWebhook`, `sanitizeInput`, `enviaEventoFacebook`/`enviaEventoUTMFY` já com nome majoritariamente PT).
- [ ] Conversão de `snake_case` para `camelCase` em funções que já têm vocabulário em português mas case errado (ex.: `listar_cotas_premiadas_da_campanha` em `painel/ajax/trocar_numero_pedido.php`, `debug_esta_ativo`/`registrar_debug`/`marcar_tempo` em `functions/functions_sistema.php` — estes últimos deliberadamente não tocados, ver nota de instrumentação de debug na Fase 1) — passada de casing ainda não feita sistematicamente, só corrigida nos arquivos já tocados acima.
- [ ] Chaves de contrato JSON consumidas por JS (`isCliente`, `isUsuarioSistema`, `success`, `need_register` etc.) — **não renomear sem also atualizar o JS correspondente em sincronia**; maior risco de quebra silenciosa da fase, tratar com o mesmo cuidado usado nos guards de autenticação da Fase 2.

---

## Reformulação da tela de criação/edição de campanha (2026-08-24, em andamento)

Fora do escopo de limpeza — é feature nova, a pedido do usuário: `painel/campanha.php` estava não só feia, mas quebrada por baixo do capô (só a aba "Dados" era alcançável; das outras 6, quase nada persistia por bugs de mapeamento de campos). Detalhes completos no plano de implementação (`C:\Users\Pichau\.claude\plans\distributed-whistling-pie.md`, aprovado pelo usuário) e no log de atualizações. Resumo do estado:

- [x] **Peças compartilhadas**: partials de seção (`painel/includes/campanha_secoes/`), JS/CSS compartilhado, 2 endpoints novos autenticados com CSRF (`painel/ajax/salvar_campanha.php`, `painel/ajax/preview_campanha.php`), preview ao vivo via overlay de sessão em `campanha.php` público (`?preview=1`, guardado atrás de sessão admin).
- [x] **Variante 1 — abas modernizadas**: `painel/campanha_novo.php`. Completa e testada no preview remoto (`rifa.stackcode.com.br`).
- [ ] **Variante 2 — wizard guiado**: `painel/campanha_novo2.php`. Pendente.
- [ ] **Variante 3 — scroll único com acordeão**: `painel/campanha_novo3.php`. Pendente.
- [ ] Decisão final do usuário sobre qual variante fica — depois disso, apagar as descartadas e decidir se `painel/campanha.php` (original) é substituído ou removido.

## Componentização dos 5 layouts de campanha (2026-08-25, em andamento)

Fora do escopo de limpeza — a pedido do usuário: `layout_a.php`..`layout_e.php` compartilhavam praticamente os mesmos componentes funcionais (só variando cor/estrutura), mas cada um tinha bugs e recursos que os outros não tinham, sinal de evolução por cópia-e-cola. Plano completo aprovado em `C:\Users\Pichau\.claude\plans\distributed-whistling-pie.md`. Novo diretório `campanha_componentes/` na raiz, partials incluídos via `require` herdando escopo de `campanha.php` (mesmo padrão já usado entre `campanha.php` e os layouts).

- [x] **Lote 1 — bugs de sintaxe/estrutura isolados**: código morto removido (seção "Pacotes de Roleta" já desativada, "Pacotes de Raspadinha" com variável inexistente), tag `</>` inválida, `<h3>` malformado, `</form>` mal posicionado/órfão, `</main></main></main>` triplo. Ver log de 2026-08-25.
- [x] **Lote 2 — componentes 100% idênticos extraídos**: `_form_comprar_hidden.php`, `_busca_cliente_ganhador.php` + `_ganhador_sorteio.php`, `_login_cadastro.php`, `_ranking_compradores.php` (com SQL convertido para prepared statement), `_compartilhamento.php`. Usados nos 5 layouts; corrigiram de brinde 3 bugs (ranking preso dentro de cotas premiadas em layout_c, borda do botão Cadastrar condicionada ao CPF em layout_c, `<div>` nunca fechado no form de login de layout_c).
- [x] **Lote 3 (parte 1) — paridade de recursos**: Adição Rápida, Cotas em Dobro e Pacotes Exclusivos agora respeitam os toggles/`?cx=` e existem nos 5 layouts (antes faltavam em b/d e c/e respectivamente); subtítulo adicionado em layout_c; layout_e: descrição da campanha e badge de porcentagem corrigidos (não dependem mais do bloco de pacote-destaque).
- [x] **Lote 3 (parte 2, parcial)**: corrigido o toggle `habilitar_pacote_promocional`/`?cx=` que faltava em layout_b/d (o grid de pacotes promocionais aparecia sempre, mesmo desligado).

### Pendente (avaliado como alto risco para fazer sem ambiente de teste visual)

- [ ] **`_pacotes_promocionais.php`**: extrair o grid de pacotes promocionais como componente único para os 5 layouts. Não feito porque a/c usam template "card", b/d usam "pílula", e layout_e usa um card de destaque único totalmente diferente — forçar os 3 em um componente sem poder testar no navegador arrisca quebrar o fluxo de compra (é o ponto mais crítico da página: `alterarQuantidadePromocional()`).
- [ ] **layout_e mostrar todos os pacotes promocionais**: hoje usa só `$pacotes_promocionais_top[0]` (ignora os demais cadastrados) — depende da decisão acima, já que envolve redesenhar a seção de destaque único para uma lista.
- [ ] **Lote 4 — carrossel**: consolidar o JS de carrossel (hoje espalhado/duplicado entre `campanha.php` e scripts locais dos layouts, com um bug de escopo em `campanha.php` — variáveis `carousel`/`index` declaradas numa closure e usadas em outra — que impede clique/arrasto/restart-autoplay de funcionar em qualquer layout hoje) numa função só, corrigindo o bug de escopo.
- [ ] **Lote 4 — `die;` em campanha encerrada**: `layout_a/c/d` (2 pontos) matam o script com `die;` ao anunciar vencedor, pulando o `require` do `footer.php` (perde dark mode e alerta via URL). Layout_e não tem esse `die` e é o comportamento correto a replicar nos outros.
- [ ] **Lote 5 — otimização de Cotas Premiadas**: `layout_d`/`layout_e` fazem 1 query por cota premiada dentro de um loop (`listaPedidos()`, N+1 confirmado) para mostrar status Disponível/Comprado — usuário decidiu manter esse diferencial (não uniformizar com a/b/c, que são estáticos), mas a query deve virar uma única consulta agregada.

Todos os itens pendentes têm risco real de quebrar visualmente ou funcionalmente sem poder abrir o navegador (sem `conexao.php` local funcional nem SSH ativo pro servidor de preview no momento) — retomar quando houver um desses ambientes disponível para checar antes/depois.

## Como este documento é usado

- Antes de iniciar um novo módulo/fase, atualizar a tabela de status.
- Ao concluir um item, mover de "Pendente" para "Feito" com a data.
- Cada mudança concreta também gera uma linha em `atualizacao/logs_atualizacao.txt` (granularidade de commit); este documento é a visão de progresso por fase/módulo (granularidade de projeto).
