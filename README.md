# Skills

Pacote de skills para desenvolvimento com agentes de IA. As skills não assumem linguagem nem framework: os princípios ficam no texto de cada skill, e os comandos vêm da configuração do projeto. O pacote funciona em Claude Code, Codex e Antigravity.

Um [perfil de stack](#perfis-de-stack) opcional traduz os princípios para uma stack. Hoje há perfil para Laravel, Livewire e Pest.

O pacote adapta práticas de Addy Osmani (`agent-skills`), Matt Pocock (`skills`), Lauren Tan, poteto (`pstack`), e Robert C. Martin (`ub-mode`). A estrutura do fluxo se aproxima sobretudo de Matt. A [matriz de referências](docs/referencias.md) distingue práticas compartilhadas, correspondências e escolhas locais; não presume consenso em cada regra.

## Instalação

Instale todas as skills no projeto atual:

```bash
npx skills add rfl-designer/skills
```

Instale para todos os projetos (escopo global):

```bash
npx skills add rfl-designer/skills -g
```

Instale para um agente específico:

```bash
npx skills add rfl-designer/skills -a claude-code
npx skills add rfl-designer/skills -a codex
npx skills add rfl-designer/skills -a antigravity
```

Instale uma skill só:

```bash
npx skills add rfl-designer/skills --skill revisar
```

`npx skills add` lista também `alinhar-em-trio`, que só roda no herdr. Se você não usa o herdr, retire-a da seleção.

Veja as skills disponíveis sem instalar:

```bash
npx skills add rfl-designer/skills --list
```

### Plugin do Claude

O repositório também é um marketplace de plugins do Claude, com 2 plugins: `rfl-skills`, com o fluxo, e `rfl-trio`, com `/alinhar-em-trio` para o [herdr](#trio-no-herdr). No Claude AI, abra **Customize > Plugins > Add > Add marketplace**, informe `rfl-designer/skills` e instale `rfl-skills`.

No Claude Code:

```bash
claude plugin marketplace add rfl-designer/skills
claude plugin install rfl-skills@rfl-designer
```

Só para quem usa o herdr (a instalação traz também `rfl-skills`):

```bash
claude plugin install rfl-trio@rfl-designer
```

As skills do plugin têm prefixo, como `/rfl-skills:revisar`. O nome curto, como `/revisar`, também funciona quando nenhum outro comando o usa. Para não carregar cada skill duas vezes, use o plugin ou `npx skills add`, não os dois.

### Plugins de outras áreas

Cada plugin ativo acrescenta as descrições das skills dele a toda sessão. Plugins de vendas ou finanças só ocupam contexto numa sessão de código, e outras skills de depuração, TDD e revisão disputam os mesmos pedidos com este pacote. Desative-os por projeto em `.claude/settings.json`:

```json
{
  "enabledPlugins": {
    "sales@synced": false,
    "engineering@synced": false
  }
}
```

`claude plugin list` mostra os nomes, e `claude plugin details <nome>@<marketplace>` mostra o custo de cada um. O sufixo `@synced` identifica os plugins que vêm da sua conta do claude.ai. A mudança vale nas sessões novas. Mantenha `investigar-maquinas-de-estado` ativo: `/especificar` o usa. O [arquivo deste repositório](.claude/settings.json) serve de exemplo.

### Laravel Boost

Num projeto Laravel com o [Laravel Boost](https://laravel.com/docs/boost), o pacote também se instala como dependência Composer. Ele não está no Packagist, então registre o repositório antes:

```bash
composer config repositories.rfl-skills vcs https://github.com/rfl-designer/skills
composer require --dev rfl-designer/skills:dev-main
php artisan boost:install
```

Selecione `rfl-designer/skills` na lista de pacotes de terceiros. O Boost copia as skills de `rfl-skills` para os agentes escolhidos; `/alinhar-em-trio` não vai junto. Depois de `composer update rfl-designer/skills`, execute `php artisan boost:update`.

O Boost lê `resources/boost/skills`, um symlink para `skills/`. Se o pacote não aparecer na lista, o Composer extraiu o symlink como arquivo comum, o que ocorre sem o comando `unzip`. Instale o `unzip` e reinstale o pacote, ou adicione as skills sem Composer:

```bash
php artisan boost:add-skill rfl-designer/skills
```

## Atualização

Para atualizar as skills num projeto que já usa o pacote, abra o Claude Code na raiz do projeto e cole este prompt:

```text
Atualize as skills do pacote rfl-designer/skills neste projeto. Quero a versão
atual instalada, os agentes e a configuração de acordo com ela, e o diff no
working tree para eu revisar.

1. Preparação
- Confira o git status. Se há mudança sem commit em .claude/, .agents/,
  skills-lock.json ou docs/agents/, pare e me mostre: a atualização
  sobrescreve esses arquivos.
- Descubra como o pacote foi instalado: npx skills (skills-lock.json), plugin
  do Claude (claude plugin list) ou Laravel Boost (composer.json).
- A atualização apaga edições locais nas skills. Procure-as no histórico do
  git antes de atualizar e guarde a lista para o relatório.

2. Atualização, só pelo caminho já instalado
- npx skills:
  npx skills update -p -y --prune --source rfl-designer/skills
- Plugin:
  claude plugin marketplace update rfl-designer
  claude plugin update rfl-skills@rfl-designer
- Laravel Boost:
  composer update rfl-designer/skills
  php artisan boost:update
- Remova só as pastas de skills deste pacote que ele não tem mais. Não toque
  em skills de outras origens nem em instalações globais do npx skills.

3. Migração
- Leia as seções "Migração" em
  https://raw.githubusercontent.com/rfl-designer/skills/main/README.md e
  aplique só os passos que ainda valem para este projeto.
- Em .claude/agents/, atualize os agentes deste pacote que já existem
  (implementador, ajustador, revisor, leitor, mapeador) com o template novo,
  em assets/ da skill de cada um. Compare o agente com o template antigo, no
  git, e mantenha as personalizações do projeto. Não crie agentes novos.
- Em docs/agents/projeto.md, CLAUDE.md e AGENTS.md, corrija só os nomes e os
  comandos que mudaram.

4. Limites
- Não altere código de produção nem testes. Não faça commit nem push.
- Não desative plugins. Se outros plugins têm skills de depuração, TDD ou
  revisão que disputam com estas, só liste-os.

5. Conferência
- Nenhum arquivo do projeto cita uma skill que saiu do pacote.
- Cada nome no campo skills dos agentes existe na instalação.

Termine com um relatório curto: versão instalada (commit), skills removidas,
agentes e configuração alterados, edições locais que a atualização apagou e o
que depende de mim. Lembre-me de abrir uma sessão nova, porque a atual ainda
usa a versão antiga.
```

O prompt não atualiza instalações globais. Para elas, execute `npx skills update -g -y --source rfl-designer/skills` e remova as skills que saíram do pacote com `npx skills remove <nome> -g`.

## Fluxo

Execute `/setup` uma vez no projeto consumidor para combinar tecnologias, pastas e destinos. Reexecute quando essas escolhas mudarem. Depois, cada etapa do fluxo produz a entrada da próxima.

```
/alinhar → /especificar → /planejar → /implementar → /revisar ⇄ /ajustar → /decidir
                                                            ↑
                                                          /depurar
```

No [herdr](https://github.com/herdrdev/herdr), `/alinhar-em-trio` substitui `/alinhar` e `/especificar`. A SPEC sai com a label `review-for-human`, e o fluxo não espera essa revisão:

```
/alinhar-em-trio → /planejar → ...
```

Para um esforço grande demais para uma sessão, `/desbravar` vem antes de `/alinhar` ou no lugar dele. Ele desenha uma Carta de Tickets de Decisão no rastreador e resolve um ticket por sessão. Quando o caminho fica claro, a Carta recomenda a próxima skill pelo Destino: `/especificar`, `/planejar` ou `/implementar`.

Antes de gravar, `/especificar` e `/planejar` passam o rascunho por um Leitor novo, sem o histórico do chat, com `leitura-independente`. `/ajustar` corrige os achados do `Veredito:` de `/revisar`. Há no máximo 2 rodadas: a segunda confere só as correções e o que elas tocam. Um achado fica aceito só por instrução explícita do usuário. Um achado que continua aberto depois da rodada 2 leva `/decidir` a registrar a tentativa. Com a revisão fechada, `/decidir` escolhe o desfecho por uma regra objetiva (Veredito, portões e métrica da Spec): publicar atrás de feature flag, descartar ou registrar a tentativa no Registro de Impossíveis. Ele grava uma linha por entrega nas Métricas de Entrega. Na data de encerramento da Spec, `/decidir encerrar` lê a métrica; `/decidir revisitar` lista as tentativas para repetir com modelos novos. `/pausar` vale em qualquer etapa, ao trocar de sessão ou de agente. `/ensine-me` também vale em qualquer etapa, para entender um tema ou o código. `/diagramar-slice` mostra a slice de uma branch antes de `/revisar` ou do PR.

Execute `/mapear` depois do `/setup` para criar o Mapa de Features: um índice e um arquivo por Feature, com entradas do usuário, receitas de condução e prova. `/mapear` lê o código e não opera o app. Execute `/conduzir` para provar as receitas no app local. Antes da primeira condução, `/conduzir` prova que o app e os testes usam o banco permitido; sem essa prova, registra `Bloqueio:` e não conduz. Depois, `verification` lê o Arquivo de Feature afetado e o atualiza no mesmo diff da mudança. Execute `/mapear` de novo para reconciliar mudanças acumuladas e `/mapear auditar` para comparar o mapa com o código.

O portão completo de `verification` roda uma vez por entrega, no estado integrado: depois da última Fatia de `/implementar` e, quando há correções, depois dos Lotes de `/ajustar`. Durante o trabalho, cada Fatia e cada Lote usam o ciclo rápido: teste focado, formatação e análise estática dos arquivos alterados.

## Skills de fluxo

O modelo pode invocar todas as skills sozinho, pela descrição de cada uma, e nenhuma skill para para perguntar ou esperar aprovação. Isso permite um fluxo autônomo. Onde uma escolha caberia ao usuário, a skill aplica a recomendação e grava `Decisão autônoma: <escolha> — <motivo>`. Quando só o usuário conhece o fato, ela aplica a opção mais conservadora e reversível e grava `Suposição:`. Quando nenhuma opção é segura, ela não executa a ação e grava `Bloqueio: <causa> — <o que destrava>`. Cada skill encadeia a próxima etapa do fluxo. Você também pode digitar os comandos abaixo. Nenhuma skill usa `disable-model-invocation: true`; o validador recusa esse campo com valor `true`.

| Skill | Função |
| --- | --- |
| `/setup` | Detecta tecnologias e comandos; configura pastas e destinos independentes de Specs e Tickets, persistidos por projeto. |
| `/alinhar` | Auto-entrevista antes do código, em rodadas: cada rodada decide, pela recomendação, todas as perguntas que não dependem de outra decisão aberta, e grava cada decisão como `Decisão autônoma` ou `Suposição` num arquivo de alinhamento. Atualiza o `GLOSSARY.md`, registra ADRs e encadeia `/especificar`. |
| `/desbravar` | Planeja um esforço grande demais para uma sessão como uma Carta: uma issue com Destino, Decisões até agora, Neblina e Fora de escopo, e Tickets de Decisão filhos (`pesquisa`, `prototipo`, `entrevista`, `tarefa`) com bloqueio nativo. Resolve um ticket por sessão, exceto pesquisas em paralelo por subagentes, até nenhuma decisão faltar antes da execução. Usa o destino de Tickets configurado: GitHub, GitLab ou Markdown local. |
| `/alinhar-em-trio` | Plugin `rfl-trio`, só no herdr. O Julgador conduz 3 agentes de modelos diferentes pela árvore de decisão, com unanimidade em cada nó. Resolve sem humano as perguntas de negócio, os impasses e os diálogos de permissão: cada resolução vira `Suposição`, `Decisão autônoma` ou `Bloqueio` na ata. Condensa as decisões numa SPEC: um Leitor novo lê a SPEC, e o trio confere a fidelidade dela à ata. Publica a SPEC com a label `review-for-human` e encadeia `/planejar` sem esperar o review. |
| `/especificar` | Escreve a Especificação com fronteiras, DTOs e Costuras, sem caminhos nem código. Um Leitor novo lê o rascunho e devolve a Paráfrase antes da gravação. Usa o destino configurado de Specs. |
| `/planejar` | Divide a Especificação em fatias verticais (expand–contract para refactor amplo). Um Leitor novo aponta cada decisão de design deixada ao implementador antes da gravação. Usa o destino configurado de Tickets. |
| `/implementar` | Implementa os tickets de `/planejar`; sem tickets, registra `Bloqueio:` e encadeia `/planejar`. Coordena um subagente por Fatia, com TDD na Costura; integra as Fatias e roda um portão completo no fim. |
| `/depurar` | Reproduz o bug num teste, testa de 3 a 5 hipóteses e corrige na raiz. Depois de 2 correções com a mesma premissa sem GREEN, prova a premissa antes da 3ª. |
| `/revisar` | Revisão adversarial (Standards, Spec e segurança): segue cada valor alterado até os consumidores e prova cada achado por execução. É leve por padrão, com 1 revisor novo. É completa, com 1 revisor por eixo e cada prova repetida numa worktree limpa, quando o diff altera autenticação, autorização, dinheiro, migração de dados ou concorrência. Faz no máximo 2 rodadas. Estilo e estrutura ficam com `/implementar`. Só relatório, prova do fato de segurança e resumo de PR. |
| `/ajustar` | Corrige os achados escolhidos de `/revisar` com subagentes Ajustadores: Lotes por Fluxo, prova por tipo de achado (RED e GREEN quando há comportamento), busca dos consumidores de cada valor alterado e portão no estado integrado. Registra os achados aceitos por instrução explícita e decide o vaivém pela direção que a Spec sustenta. Encaminha requisito de Fatia nova a `/implementar` e defeito sem causa a `/depurar`. |
| `/decidir` | Decide o desfecho depois de `/revisar`: publicar atrás de feature flag, descartar ou registrar a tentativa no Registro de Impossíveis. Grava uma linha por entrega nas Métricas de Entrega e compara as rodadas das últimas entregas. Os modos `encerrar` e `revisitar` leem a métrica na data da Spec e repetem as tentativas registradas. |
| `/pausar` | Para numa fronteira segura e grava uma nota de handoff fora do repositório, sem commit, com as instruções de retomada. |
| `/ensine-me` | Ensina um tema ou explica código em Lições HTML curtas, em ASD-STE100, com fontes citadas e prática. Grava a Lição num arquivo local; gera artefato Claude só por pedido explícito. |
| `/mapear` | Cria, atualiza e audita o Mapa de Features contra o código, sem operar o app. Em aplicações com vários Domínios, delega cada Domínio a um subagente Mapeador. |
| `/conduzir` | Conduz as receitas do Mapa de Features no app local, em série. Antes, prova que o app e os testes usam o banco permitido. Atualiza a linha `Estado:` e separa Deriva, lacuna de condução e defeito do produto. |
| `/diagramar-slice` | Gera um diagrama HTML descartável da slice de uma branch: arquivos do diff `base...alvo` por camada, com o diff de cada arquivo num modal. Sem git, gera um artefato Claude a partir do diff colado. Deixa o HTML na pasta temporária e informa o caminho, sem esperar resposta. |

### Implementação com subagentes no Claude Code

O agente principal coordena `/implementar` e delega cada Fatia a um implementador com o modelo `sonnet` e esforço `medium`. O alias segue a versão atual do Sonnet. Um ticket pequeno, em arquivos que o principal já leu, não precisa de subagente. Até dois implementadores podem trabalhar em paralelo quando os tickets são independentes e usam worktrees separados. Tickets com arquivos compartilhados seguem em sequência. O principal confere os diffs, integra as Fatias e roda o portão completo uma vez, no estado final.

Depois de instalar a skill e as quatro disciplinas de modelo abaixo, copie [o template do implementador](skills/implementar/assets/implementador.md) para `.claude/agents/implementador.md` no projeto consumidor. Preserve customizações caso esse arquivo já exista. A instalação via `npx skills add` não registra o agente automaticamente. Consulte [a configuração no Claude Code](skills/implementar/references/claude-code.md) para conferir modelo, esforço e isolamento.

Em outros ambientes, a skill usa subagentes e modelos autorizados disponíveis. Sem subagentes, executa o ciclo diretamente e informa a limitação.

### Ajustadores no Claude Code

`/ajustar` delega cada Lote de achados a um Ajustador com o modelo `sonnet` e esforço `medium`, até 2 ao mesmo tempo em worktrees separados. Achados que tocam o mesmo valor ou os mesmos arquivos ficam no mesmo Lote. O principal integra os Lotes, busca regressões nos valores alterados e roda o portão completo uma vez.

Copie [o template do ajustador](skills/ajustar/assets/ajustador.md) para `.claude/agents/ajustador.md` no projeto consumidor e instale as quatro disciplinas de modelo. Sem o agente registrado, `/ajustar` usa o subagente geral, que herda o modelo do principal.

### Leitores no Claude Code

`/especificar` e `/planejar` delegam cada leitura a um Leitor novo, com `model: inherit` e só as ferramentas `Read, Grep, Glob`. O Leitor lê nas condições do implementador: sem o histórico do chat, com as instruções do projeto. Cada leitura usa um Leitor novo, nunca um `fork`.

Copie [o template do leitor](skills/leitura-independente/assets/leitor.md) para `.claude/agents/leitor.md` no projeto consumidor e instale `leitura-independente` e `ste100-clean-code`. Sem o agente registrado, as skills usam o subagente geral, que tem todas as ferramentas; a regra "só lê" fica só na instrução. Sem subagentes, o autor não lê o próprio rascunho no lugar do Leitor: ele grava o documento com `Leitura Independente: não executada (sem subagentes)` e uma `Suposição`, sem perguntar.

### Revisores no Claude Code

`/revisar` delega a revisão a um revisor novo (2, um por eixo, no alcance completo), com `model: inherit` e as ferramentas `Read, Grep, Glob, Bash`. O revisor usa um modelo diferente do implementador: com o principal em Sonnet, `/revisar` passa outro modelo na delegação. Com o mesmo modelo, o relatório declara `Independência: mesmo modelo`. Cada revisor trabalha numa worktree própria e executa só os testes, com a configuração de teste. O principal faz a guarda do ambiente de teste, cria as worktrees, confirma cada prova e prova o fato de segurança. Ele reutiliza o portão completo que já cobre o mesmo estado.

Copie [o template do revisor](skills/revisar/assets/revisor.md) para `.claude/agents/revisor.md` no projeto consumidor e instale `deep-modules`, `tdd-seams` e `ste100-clean-code`. Sem o agente registrado, `/revisar` usa o subagente geral, com as regras "só na sua worktree" e "só no ambiente de teste" só na instrução.

### Mapeadores no Claude Code

Em aplicações com 3 ou mais Domínios e mais de 12 Features, `/mapear` delega cada Domínio a um Mapeador com o modelo `sonnet` e esforço `medium`, até 4 ao mesmo tempo. Cada Mapeador grava só a pasta do seu Domínio e não conduz o app. O principal reconcilia o índice e roda o conferidor. Depois, `/conduzir` conduz as Features em série.

Copie [o template do mapeador](skills/mapear/assets/mapeador.md) para `.claude/agents/mapeador.md` no projeto consumidor e instale `ste100-clean-code`. Sem o agente registrado, `/mapear` usa o subagente geral, que herda o modelo do principal. Consulte [os Mapeadores](skills/mapear/references/mapeadores.md) para o contrato de delegação.

### Trio no herdr

`/alinhar-em-trio` fica no plugin `rfl-trio` e usa as skills de `rfl-skills`. Ele roda só dentro de um pane do herdr (`HERDR_ENV=1`). Fora do herdr, a skill recusa a execução e recomenda `/alinhar`.

- **Julgador:** a sessão do humano, de preferência Claude Code com Fable 5.2 e esforço `medium`. Ele orquestra o trio, modera, grava a ata e escreve a SPEC. Ele não vota. Inicie o Julgador num pane do herdr com `claude --model claude-fable-5-2 --effort medium` e depois digite `/alinhar-em-trio <ideia>`.
- **Trio padrão:** cada agente roda no seu pane:
  - `opus`: Claude Code, Opus, esforço `medium`.
  - `sol`: Codex, GPT-6.1 Sol, esforço `medium`.
  - `argon`: Antigravity CLI, Gemini 4 Argon, esforço `low`.
- **Limites:** cada agente lê o repositório e pesquisa na web. Ele escreve só no seu diretório, fora do repositório. O Julgador nunca aprova nem nega um diálogo de permissão de um agente: ele grava o diálogo na ata e conta uma falha do agente. O `sol` roda com `--ask-for-approval never` para não abrir diálogos; o sandbox continua a limitar a escrita.
- **Impasse e bloqueio:** depois de 3 rodadas de crítica sem unanimidade, o Julgador escolhe, entre as posições do trio, a mais conservadora e reversível e grava `Suposição`. Só um `Bloqueio` para a sessão (menos de 2 agentes, sem acesso ao tracker ou passo que apaga dados). Nesse caso, o Julgador grava a ata e uma nota de `/pausar`. Para continuar, use `/alinhar-em-trio retomar <caminho da ata ou da nota>`.

Requisitos: herdr 0.9.5 ou mais novo e os 3 CLIs instalados e autenticados. Execute `/setup` dentro do herdr para gravar a seção `Trio de alinhamento`. O `/setup` confere as flags de cada CLI com o `--help`. A [referência de comandos](plugins/rfl-trio/skills/alinhar-em-trio/references/herdr.md) mostra como cada flag foi verificada. A execução completa do trio ainda não está verificada.

## Skills de modelo

O agente carrega estas skills quando a tarefa exige.

| Skill | Função |
| --- | --- |
| `deep-modules` | Costuras existentes e módulos profundos; Costura e contrato de dados novos quando úteis, CRUD simples quando suficiente. Estado inválido impossível de escrever, validação só na entrada, estado do cliente sem confiança, operação repetível e um só escritor. |
| `tdd-seams` | TDD nas Costuras e nas Fronteiras, sem mocks da persistência, com testes de arquitetura quando a stack os tem. Apaga o teste que passa com a Costura vazia. Depois de 2 correções com a mesma premissa sem GREEN, prova a premissa antes da 3ª. |
| `verification` | Ciclo rápido durante o trabalho e um portão completo por entrega: formatação, análise estática, propriedades, testes, qualidade dos testes e navegador. Verifica as máquinas de estado da Spec com um modelo que visita todos os estados e chama o código real (motor PHP e JS), e mantém um registro que mostra a propriedade cujo código mudou. Mede mutação e CRAP < 10 nos arquivos do diff. É a única fonte da ordem do portão. Cada evidência tem destino e validade; o artefato tem nome estável e a condução nova o substitui. |
| `leitura-independente` | Um Leitor novo lê o rascunho da Spec ou dos tickets antes da gravação: Paráfrase comparada com a intenção registrada, Prontidão e resolução de cada achado, sem pausa: o que só o usuário saberia vira `Suposição:`. |
| `ste100-clean-code` | Escrita técnica ASD-STE100 em português, sem comentários narrativos. O corpo do commit diz por que mudou e como você provou. |

## Configuração por projeto

`/setup` detecta a stack existente, aplica defaults às escolhas faltantes e grava `docs/agents/projeto.md` (ou o arquivo já acordado). Um ponteiro nas instruções do projeto permite reutilizar a configuração em outras sessões e agentes.

O registro inclui versões e fontes da detecção, executor, comandos, URL local e pastas de domínio, protocolos e evidências. Para as evidências, ele registra também a política de versionamento: fora do Git (padrão), Git com substituição ou Git LFS. Specs e tickets têm destinos separados: Markdown local, GitHub, GitLab ou outro fluxo disponível. Por exemplo, Specs em `docs/specs/` e Tickets em Issues do GitHub.

As skills usam as escolhas salvas sem perguntar. Sem configuração, continuam com seus defaults, registram cada um como `Decisão autônoma` e citam `/setup` no resumo. Uma instrução explícita da sessão prevalece. Reexecutar o setup preserva conteúdo manual e atualiza apenas escolhas alteradas; configurar um tracker não publica issues nem instala tecnologias.

## Perfis de stack

O texto de cada skill usa só termos neutros: Costura, Fronteira, contrato de dados, teste focado e portão. Um perfil é um arquivo em `references/` que traduz esses termos para uma stack. O agente lê o perfil só quando a linha `Perfis de stack` da configuração, ou os manifests do projeto, mostram essa stack.

| Skill | Perfil Laravel | Conteúdo |
| --- | --- | --- |
| `deep-modules` | [laravel.md](skills/deep-modules/references/laravel.md) | `strict_types`, Action e DTO, `#[Locked]`, PHPStan, idempotência e travas. |
| `tdd-seams` | [laravel.md](skills/tdd-seams/references/laravel.md) | Pest, `Livewire::test()`, Factories, fakes e Arch Tests. |
| `verification` | [laravel.md](skills/verification/references/laravel.md) | Pint com Blade, PHPStan, Pest, motor de propriedades no Pest, mutação, Clover e Pest Agent. |
| `/revisar` | [laravel.md](skills/revisar/references/laravel.md) | Guarda do ambiente de teste, worktrees com `vendor/`, suspeitas e provas. |
| `/conduzir` | [laravel.md](skills/conduzir/references/laravel.md) | Comandos da guarda do banco. |
| `/mapear` | [inventario-laravel.md](skills/mapear/references/inventario-laravel.md) | Comando de cada fonte do inventário. |
| `/setup` | [laravel.md](skills/setup/references/laravel.md) | Pontos de detecção da stack. |

Numa stack sem perfil, `/setup` grava os comandos na tabela `Execução e verificação`, e cada skill aplica as regras com o mecanismo equivalente da stack. Para acrescentar um perfil, crie o arquivo `references/<stack>.md` em cada skill da tabela e cite-o no parágrafo `Perfil de stack` da skill.

## Requisitos do projeto

- Um executor de testes, com um comando de teste focado e um de suíte completa.
- Recomendado: formatador e analisador estático. Sem eles, `verification` registra a etapa como `não verificado`.
- Opcional, para a qualidade dos testes: medição de cobertura, ferramenta de mutação e um relatório Clover com complexidade por método. Sem eles, `verification` registra mutação e CRAP como `não verificado`.
- Recomendado: uma ferramenta de navegador, como o Playwright, para a verificação da interface.
- Opcional, para as propriedades: PHP 8.1+ para o motor PHP, ou Node 18+ para o motor JS. Numa stack sem motor, `verification` usa o teste de propriedade da stack ou registra `não verificado`.
- Python 3 para os scripts do pacote: o conferidor do mapa, o cálculo de CRAP, o registro de propriedades e o diagrama de slice.

Os requisitos de um projeto Laravel estão no [perfil de `verification`](skills/verification/references/laravel.md).

## Migração para a versão enxuta

Esta versão corta passos repetidos para os modelos atuais. O prompt de [Atualização](#atualização) aplica estes passos. Num projeto que usa a versão anterior:

1. Copie de novo os templates de `implementador`, `ajustador`, `revisor` e `mapeador` para `.claude/agents/`. Os antigos fixam uma versão antiga do Sonnet e rodam o portão completo em cada worktree.
2. Remova a pasta da skill `implmentar-em-par`, que saiu do pacote. Use `/implementar`.
3. Se você usa o herdr, instale o plugin `rfl-trio`. Na seção `Trio de alinhamento` da configuração, troque o modelo do `opus` por `--model opus`.
4. `/revisar` agora faz no máximo 2 rodadas. Peça `/revisar completa` quando quiser a revisão completa num diff que não a exige.

## Migração da versão com Laravel no nome

Esta versão muda nomes e formatos. Num projeto que usa a versão anterior:

1. Reinstale as skills. `laravel-deep-modules`, `laravel-tdd-seams` e `laravel-verification` agora são `deep-modules`, `tdd-seams` e `verification`. Remova as 3 pastas antigas.
2. Copie de novo os templates de agente para `.claude/agents/`, ou troque os 3 nomes no campo `skills` de cada arquivo.
3. Em `docs/agents/projeto.md`, troque os 3 nomes e acrescente a linha `- Perfis de stack: laravel.` na seção `Execução e verificação`. `/setup` também faz essa mudança.
4. Os scripts agora são Python 3: `scripts/crap.py` e `scripts/conferir-mapa.py`. Troque `php .../crap.php` e `php .../conferir-mapa.php` nas receitas e no README do Mapa de Features.
5. A Âncora de componente agora usa o prefixo `componente:`. O conferidor ainda aceita `livewire:`. Para migrar um mapa, troque o prefixo nos Arquivos de Feature e gere o inventário de novo.

## Verificação e manutenção

Durante a edição e antes de cada commit, use o ciclo rápido de `verification`. Antes do PR ou da entrega de código, rode o portão completo uma vez, no estado final. Ao pausar, registre o estado das provas sem repetir a suíte por rotina. Mudanças só de documentação usam os verificadores do pacote.

Valide o pacote com Python 3.10+, Node 18+ e PHP 8.1+. Sem Node, os testes do núcleo do diagrama de `/diagramar-slice` e do motor JS ficam pulados. Sem PHP, os testes do motor PHP ficam pulados:

```bash
python3 -m pip install -r requirements-dev.txt
python3 scripts/validate_skills.py
python3 -m unittest discover -s tests -v
python3 skills/mapear/scripts/conferir-mapa.py skills/mapear/references/exemplo
claude plugin validate .
php skills/verification/assets/propriedades/exemplo-pedido.php
```

Os [cenários de avaliação](evals/cenarios.md) verificam decisões do agente. Validação estrutural não comprova eficácia; registre execução e comparação com a versão anterior antes de alegar melhoria.
