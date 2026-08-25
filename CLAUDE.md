# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## O que é este projeto

Sistema de rifas/sorteios online (PHP puro, sem framework) rodando sobre XAMPP/Apache + MySQL/MariaDB. Administrador cria "campanhas" (rifas), clientes compram cotas via PIX (3 gateways: Mercado Pago, Pay2M, Efipay — integração com Paggue foi removida por falha de segurança, ver [documentacao/PLANO_REFATORACAO_V2.md](documentacao/PLANO_REFATORACAO_V2.md)), com programa de afiliados e gamificação (roleta/raspadinha como bônus de compra).

**Antes de qualquer trabalho de refatoração ou mudança estrutural, leia [ANALISE_SISTEMA_V1.md](ANALISE_SISTEMA_V1.md)** — é um levantamento completo e atualizado (2026-08-23) de todas as ~320 páginas PHP do sistema, com propósito de cada arquivo, regras de negócio, e uma lista priorizada de bugs conhecidos, falhas de segurança e duplicações. Não repita esse levantamento; consulte-o.

**A refatoração v2.0 está em andamento por etapas — antes de continuar, leia [documentacao/PLANO_REFATORACAO_V2.md](documentacao/PLANO_REFATORACAO_V2.md)** para ver o que já foi feito, em que módulo/fase o trabalho está, e o que vem a seguir. Atualize esse documento (tabela de status + checklist) ao concluir cada item.

O sistema está em processo de atualização para a v2.0. As seções abaixo ("Idioma", "Stack alvo", "Convenções obrigatórias") descrevem o **padrão a seguir daqui para frente**, mesmo que boa parte do código legado (documentado em `ANALISE_SISTEMA_V1.md`) ainda não siga esse padrão. Sempre que for tocar em um trecho que está fora do padrão, ajuste-o para se encaixar — mas sem exceder o escopo do que foi pedido (ver "Regra de alteração mínima" abaixo).

## Idioma

**Todo o código é sempre em português (PT-BR)** — nomes de funções, variáveis, classes, páginas, comentários. Se encontrar algo em outro idioma (inglês ou qualquer outro) no código legado, ao mexer naquele trecho, traduza para PT-BR (função, variável, classe — o que estiver no escopo da alteração). Exceções: termos técnicos consagrados sem tradução natural (`dashboard`, `token`, `login`, `status`, nomes de bibliotecas/APIs externas).

## Stack alvo (v2.0)

- **PHP puro** (sem framework)
- **MySQL via PDO**, sempre com prepared statements — não `mysqli`, não concatenação de SQL
- **jQuery** para tudo no front (sem React/Vue)
- **HTML + Tailwind CSS** (via CDN)

Não introduza dependências novas (Composer, libs JS extras) sem necessidade real.

> Nota: o código legado atual usa `mysqli` (procedural e OO misturados), não PDO — ver `ANALISE_SISTEMA_V1.md`. Ao criar código novo ou refatorar um trecho existente, use PDO com prepared statements. Não é necessário migrar arquivos inteiros só por causa disso, a menos que seja o objetivo da tarefa.

## Convenções obrigatórias

### Funções (PHP e JavaScript)
- **camelCase**, sempre começando com verbo que diz a ação: `atualiza`, `insere`, `deleta`, `lista`, `busca`, `valida`. Vale para função PHP e para função JS (inclusive as embutidas em `<script>` dentro das páginas).
- **Uma função, uma responsabilidade** (SRP). Se a função faz duas coisas, são duas funções.
- **Reutilizar via parâmetros, nunca duplicar.** Se duas telas precisam listar usuários com filtros diferentes, é a mesma `listaUsuarios($filtro)`, não duas funções.
- Exemplos (PHP):
  - `insereUsuario($dados)`
  - `buscaUsuarioPorTelefone($telefone)`
  - `atualizaUsuario($id, $dados)`
  - `listaUsuarios($filtro = [])`
  - `deletaEvento($id)`
  - `listaEventosPendentesLembrete()`
- Exemplos (JS): `function consultaSaldoJogo(pedidoId) {}`, `function atualizaContadorRegressivo() {}`.

### Variáveis (PHP e JavaScript)
- **PHP**: sempre snake_case, nome claro em português: `$nome_usuario`, `$token_google`, `$data_evento`, `$id_usuario`.
- **JS — variáveis de domínio/negócio**: snake_case em português (`let token_pedido`, `const saldo_giros`, `let quantidade_cotas`) — são os nomes que carregam significado de negócio (pedido, pagamento, cliente, campanha).
- **JS — variáveis técnicas/genéricas**: ficam como estão (iteradores, referências de DOM: `i`, `el`, `btn`, `form`), mesmo padrão comum em código PT-BR de deixar esses nomes curtos/técnicos em inglês. Não é necessário caçar e renomear essas.
- Ao criar JS novo, já escreva direto seguindo essa distinção; não é obrigatório reescrever de uma vez o JS legado — vale a "regra de alteração mínima" (renomeia o que a tarefa já está tocando).

### Classes CSS
- **Exceção deliberada**: classes CSS autorais (`<style>` do projeto) continuam em **kebab-case** (`.modal-premio-card`, `.status-pago`), não snake_case. É o padrão universal de CSS e evita inconsistência visual com as classes utilitárias do Tailwind (também kebab-case) usadas ao lado. Motivo registrado em [documentacao/PLANO_REFATORACAO_V2.md](documentacao/PLANO_REFATORACAO_V2.md).

### Páginas
- Nome diz o que a página faz: `dashboard.php`, `usuarios.php`, `onboarding.php`. Em português (exceto termos consagrados como "dashboard").

### Código
- **Mínimo necessário.** Sem abstração prematura, sem classe onde uma função resolve, sem comentário óbvio.
- Funções de dados ficam em `funcoes/` (ou `functions/`, nome atual do diretório — ver nota abaixo). Páginas só chamam funções e montam HTML.
- Nunca SQL solto dentro de uma página. SQL só dentro das funções da camada de dados.

> Nota: o diretório atual se chama `functions/` (inglês). Ao criar arquivos novos de funções, prefira `funcoes/` seguindo o padrão PT-BR; não é necessário renomear o diretório existente fora do escopo de uma tarefa específica de padronização.

## Prioridades ao editar

- **Escalabilidade e performance sempre em primeiro lugar** — este é um sistema de vendas de alto volume/alta concorrência (picos de tráfego em campanhas, muitos pedidos simultâneos). Evite N+1 queries, iteração em PHP do que poderia ser agregação em SQL, e locks desnecessários; mas também não sacrifique corretude (ex.: mantenha locks como `SELECT ... FOR UPDATE` onde já existem para evitar race conditions).
- **Regra de alteração mínima**: ao implementar uma mudança, altere o mínimo de código necessário para resolver o que foi pedido. Não aproveite a tarefa para refatorar, renomear ou "melhorar" trechos não relacionados ao pedido — mesmo que estejam fora do padrão acima. Ajustes de padrão (idioma, PDO, nomenclatura) são feitos apenas no código que a tarefa já está tocando, não em arquivos vizinhos.

## Log de atualizações (obrigatório a cada mudança)

Sempre que uma mudança for feita a pedido do usuário (código, config, doc — qualquer alteração real no repositório), adicione **uma frase simples** descrevendo o que foi feito em `atualizacao/logs_atualizacao.txt`, uma linha por mudança, no formato:

```
[AAAA-MM-DD] Descrição curta do que foi feito.
```

Isso é complementar ao histórico do git (que mostra o diff completo) — o log serve como resumo legível e cronológico do que foi entregue, sem precisar ler commits um a um. Adicione a linha ao final do arquivo (append), nunca reescreva entradas antigas. Não é necessário logar leituras/análises que não alteraram nada no repositório.

## Stack e como rodar

- PHP procedural/misto, `mysqli` (procedural e OO misturados), sem Composer/autoload (exceto o SDK vendor do Mercado Pago em `gateway/mercadopago/`).
- Sem build step, sem bundler, sem testes automatizados, sem linter configurado neste repositório.
- Ambiente local: XAMPP servindo `c:\xampp\htdocs\rifa` diretamente (`http://localhost/rifa/`). Não há comando de build/lint/test a rodar — para verificar uma mudança, é preciso acessar a página no navegador via Apache local ou revisar o código manualmente.
- Schema do banco: dump de referência em `Rifa Atual.sql` (7 tabelas: `campanhas`, `clientes`, `configuracoes`, `configuracoes_afiliados`, `historico_sorteios`, `lista_pedidos`, `pagamentos_afiliados`, `usuarios`).
- Credenciais de banco estão hardcoded em `conexao.php` (aponta para produção por padrão, com um bloco comentado para ambiente local `root`/vazio) — confirme qual bloco está ativo antes de rodar localmente.

## Arquitetura — as 4 áreas do sistema

O mesmo código-base serve 3 subdomínios diferentes via detecção em `config.php` (domínio principal, `painel.`, `afiliados.`), mais a camada de lógica compartilhada:

| Área | Local | Serve |
|---|---|---|
| Site público / loja | raiz (`*.php`) | Visitantes e clientes compradores |
| Painel administrativo | `painel/` | Admins (`usuario_tipo=1`) |
| Área de afiliados | `afiliados/` + `afiliados.php` (raiz, arquivo solto e diferente da pasta) | Afiliados (`usuario_tipo=2`) |
| Lógica de negócio / integrações | `functions/` (14 arquivos) + `gateway/` (5 arquivos próprios + SDKs vendor) | Usada pelas 3 áreas acima |

**Sessão única compartilhada**: `$_SESSION['usuario']` serve tanto clientes quanto usuários do sistema, diferenciando pela presença de `cliente_id` vs. `usuario_id`/`usuario_tipo` dentro do mesmo array. Não há separação de namespace entre os dois.

**Modelo de permissão do painel/afiliados**: dois níveis — `usuario_tipo` (1=admin, 2=afiliado) e um flag adicional `usuario_adm_master` para ações extra-sensíveis (ex.: cotas premiadas, troca manual de número de pedido). O segundo nível **não é checado de forma consistente no backend** em todos os endpoints — verifique isso ao tocar em qualquer ação sensível.

## Fluxo de compra (ponta a ponta)

```
index.php → campanha.php?id=X (+ layout_a..e.php conforme campanhas.layout)
   → POST #formComprar → processamento_pagamento.php (cria lista_pedidos, gera PIX em cascata: MP→Pay2M→Efipay)
   → pagamento.php?order_id=Y (QR/copia-cola, roleta/raspadinha)
        confirmação via: webhook.php (push do gateway — único caminho real p/ Mercado Pago)
                          verifica_status_pagamentos_unico.php (polling, só Pay2M/Efipay)
                          verifica_status_pagamentos.php (cron em lote, só Pay2M/Efipay)
   → meus_titulos.php (cliente consulta histórico, exige sessão)
```

Existem **3 caminhos concorrentes** de confirmação de pagamento sem trava de idempotência forte — qualquer mudança nessa área precisa considerar os três.

## Pontos que exigem cuidado extra (não redescubra do zero — já mapeados)

- **`afiliados/aprovar_pedido.php` não tem autenticação nenhuma** — qualquer request marca qualquer pedido como pago. Se for mexer em fluxo de aprovação de pedido, isso precisa ser corrigido junto.
- **`ajax/trocar_numero_pedido.php`** (painel) não valida `usuario_adm_master` no backend, só no front.
- **`processamento_pagamento.php`** confia no `cliente_id` vindo do POST sem revalidar contra a sessão.
- **Webhooks (`webhook.php`) não validam assinatura/HMAC** de nenhum gateway — `validaWebhook()` só checa se token/corpo não estão vazios. Risco mitigado na prática: Mercado Pago reconsulta a API oficial com o `payment_id` antes de confiar no evento, e Efipay usa um `txid` de 128 bits gerado pelo próprio sistema (inviável de adivinhar). Integração com Paggue (que não tinha nenhuma mitigação) foi removida.
- **4 implementações diferentes de login/cadastro por telefone** no site público (`ajax_login.php`, `ajax_cadastro.php`, `verificar_cliente.php`, `verificar_cliente_telefone.php`) com validação de CPF divergente entre elas — não adicione uma 5ª, prefira consolidar.
- **5 layouts de campanha** (`layout_a.php` .. `layout_e.php`) compartilham toda a lógica de negócio via escopo de variáveis do `campanha.php` — mudança de regra de negócio precisa ser replicada nos 5 (ou, melhor, extraída antes de mexer).
- **Dados modelados como CSV/JSON em colunas de texto** em vez de tabelas relacionais: cotas premiadas (`campanhas.cotas_premiadas`), itens de roleta/raspadinha (`itens_roleta`/`itens_raspadinha`), pacotes promocionais, e o estado de jogos por pedido (`lista_pedidos.jogos`).
- **DDL embutido em código de runtime**: `garantirColunasEfipayConfiguracoes()` e `garantirColunaJogosPedidos()` (em `functions/`) rodam `ALTER TABLE` a cada chamada — não é migration versionada.
- **Funções de gravação com dezenas de parâmetros posicionais**: `editaCampanha()` (~50), `atualizaConfiguracoes()` (~45), `criarPedido()` (22). Ordem importa e é fácil errar — confira a assinatura antes de chamar.
- ~~`functions_servicos.php` + `searchServ.php`~~ — removidos (2026-08-24): eram um módulo órfão de outro produto (marketplace de "serviços"), não relacionado ao domínio de rifas.
- ~~Arquivos de debug/manutenção publicamente acessíveis sem autenticação~~ — removidos (2026-08-24): `phpinfo.php`, `debug_assets.php`, `debug_tema.php`, `painel/debug_sidebar.php`, `apply_auth_protection.php`, `afiliados/aplicar_correcoes_urls.php` (estes dois últimos reescreviam arquivos do projeto via regex se acessados).

Para detalhes arquivo-por-arquivo, regras de negócio completas e a lista integral de duplicações/débito técnico, sempre volte a [ANALISE_SISTEMA_V1.md](ANALISE_SISTEMA_V1.md).
