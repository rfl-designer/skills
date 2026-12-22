---
name: setup
description: Configura este pacote de skills por projeto sem perguntar; detecta tecnologias, pastas e comandos e grava onde specs, tickets e documentos de domínio ficam, com um default registrado para cada escolha não detectada. Use ao preparar o projeto, mudar essas convenções ou executar /setup; não instala o pacote nem cria uma aplicação.
---

# Configurar o Projeto (`/setup`)

Prepare uma configuração persistente que as outras skills leem. Configure o projeto consumidor, não a pasta de instalação das skills.

## Execução autônoma
Esta skill roda sem humano presente. Não pare para perguntar nem para esperar aprovação.
- **Decida pela recomendação:** Onde uma escolha caberia ao usuário, aplique a opção recomendada pelas convenções do projeto, por `deep-modules` e pelos defaults desta skill. Grave cada escolha como `Decisão autônoma: <escolha> — <motivo>` no artefato da etapa (Spec, ticket, relatório, nota ou resumo final).
- **Marque a incerteza:** Quando a escolha depende de um fato que só o usuário conhece (regra de negócio, convenção da equipe ou fato fora do repositório), aplique a opção mais conservadora e reversível e grave-a como `Suposição: <fato assumido> — <efeito se estiver errado>`. O resumo final lista todas as Suposições. Uma Suposição não para o fluxo: continue e encadeie a etapa seguinte.
- **Pare só por bloqueio:** Quando nenhuma opção é segura (falta uma credencial, uma guarda falha, ou a ação apaga dados ou publica fora do fluxo acordado), não execute a ação e não pergunte. Encerre a etapa com `Bloqueio: <causa> — <o que destrava>`.
- **A sessão prevalece:** Uma instrução explícita do usuário substitui a decisão autônoma correspondente.

## 1. Descobrir o estado existente

- Leia as instruções do projeto (`AGENTS.md`, `CLAUDE.md` ou arquivo nativo já usado). Siga o ponteiro de configuração existente; o destino padrão é `docs/agents/projeto.md`.
- Inspecione manifests, lockfiles, scripts, configuração de testes e estrutura de código/documentação. Detecte linguagem, framework, executor de testes e versões pelos arquivos do projeto; não presuma nenhuma stack.
- Separe versão resolvida no lockfile, instalação confirmada, restrição declarada e tecnologia planejada. Sem prova da instalação/runtime, registre `não confirmado`; o lockfile sozinho não prova instalação.
- Detecte executor (local, contêiner, wrapper do projeto ou outro), comandos de teste, análise estática, formatação, build e navegador. Reutilize scripts existentes e a URL local já definida. Não inicie servidor quando o ambiente já serve o app.
- Detecte o mecanismo de feature flag do projeto: biblioteca no lockfile, serviço externo ou tabela própria. Sem mecanismo, registre `ausente`; `/decidir` publica então sem flag, com o aviso.
- Inspecione remotes para sugerir tracker, sem publicar nada. Detecte diretórios existentes de specs, tickets, glossário, ADRs, verificação e Mapa de Features antes de sugerir novos.
- Execute `test "${HERDR_ENV:-}" = 1` para saber se a sessão roda no herdr. O resultado decide a categoria 5 da etapa 2.
- Se houver mais de um app, identifique o escopo afetado. Guarde uma seção por escopo no mesmo arquivo; não aplique comandos de um app aos demais.

Não leia nem copie credenciais para a configuração. Para capacidades condicionais, como o formatador de templates ou uma ferramenta de probe, use lockfiles/help quando disponíveis; ausência da ferramenta é uma pendência, não autorização para instalá-la.

Para a qualidade dos testes de `verification`, detecte também:
- A medição de cobertura da stack e o comando que gera um relatório Clover.
- A ferramenta de mutação, no lockfile ou no help do executor de testes.
- A lista de arquivos de origem na configuração de cobertura, que define os arquivos medidos.

**Perfil de stack:** As skills deste pacote não assumem linguagem nem framework. Algumas trazem um perfil opcional em `references/` com os comandos de uma stack. Hoje há perfil para Laravel. Se a detecção mostra Laravel, leia [references/laravel.md](references/laravel.md) para os pontos de detecção dessa stack e registre `laravel` na linha `Perfis de stack`. Para outra stack, registre `nenhum`: a tabela `Execução e verificação` dá os comandos às skills.

## 2. Completar as escolhas

Não pergunte. Resolva cada categoria nesta ordem de fontes: instrução da sessão, configuração existente, detecção da etapa 1, default desta skill. Grave cada default que não veio da sessão, da configuração nem da detecção como `Decisão autônoma: <escolha> — <motivo>` na seção `Decisões e pendências` da configuração. Os defaults locais não publicam nada; por isso, eles são os padrões.

1. **Tecnologias e execução:** registre as tecnologias e os comandos detectados, com o diretório de execução e a URL. Registre tecnologia planejada só quando a sessão ou um documento do projeto a declara; sem declaração, escreva `nenhuma registrada`. Não troque uma stack existente.
2. **Specs:** use a convenção existente. Sem convenção, use Markdown local em `docs/specs/`. Um remote GitHub ou GitLab detectado não muda o default: registre-o como alternativa em `Decisões e pendências`.
3. **Tickets:** escolha independente da Spec. Use a convenção existente; sem convenção, use Markdown em `docs/tickets/<spec>/`, com nome `NN-<slug>.md`, a linha `Spec:` com o caminho da Spec e a linha `Bloqueado por:` para as dependências. Com tracker vindo da sessão ou da configuração, registre host e projeto/repositório exatos.
4. **Documentação e pastas:** use as pastas existentes; para cada uma que falta, use o default: um único conjunto para glossário, ADRs, protocolos, evidências, Mapa de Features (`docs/features/`), Registro de Impossíveis e Métricas de Entrega. Use `IMPOSSIBLE.md` na raiz e `docs/agents/metricas.md`; `/decidir` grava os dois. Registre o caminho do Registro de Propriedades, com `docs/agents/propriedades.tsv` como padrão; não crie o arquivo: `verification` o cria quando a primeira Spec com máquina de estados chega. Reutilize a organização do domínio e do código; pastas novas para Costuras ou contratos de dados não são obrigatórias. Para Evidências, use a política `Fora do Git` da [configuração](references/configuracao.md#política-de-evidências), exceto quando o repositório já versiona evidências: aí registre a política que o repositório mostra.
5. **Trio de alinhamento:** grave esta categoria só quando a sessão roda no herdr ou quando o usuário pede. Ela configura `/alinhar-em-trio`, do plugin `rfl-trio`.
   - Use o trio padrão da [configuração](references/configuracao.md#trio-de-alinhamento): o nome, o `--kind`, o modelo, o esforço e os argumentos de cada agente.
   - Para cada CLI do trio, execute `<cli> --help`. Confira cada flag dos argumentos e grave as flags reais. Para o Antigravity CLI, liste também os modelos com `agy models` e procure no `--help` uma flag que libere a leitura fora do workspace; grave-a nos argumentos do `argon` quando ela existe.
   - Execute `herdr agent` (sem subcomando, que mostra a ajuda do grupo) e confira os `--kind` aceitos. Não execute `herdr` sem subcomando: esse comando abre a TUI.
   - Não instale um CLI ausente. Registre a pendência.
   - Registre a label `review-for-human` e o timeout de 15 minutos de cada resposta. Não crie labels no tracker.
6. **Plugins concorrentes (só no Claude Code):** execute `claude plugin list`. Cada plugin ativo acrescenta as descrições das skills dele a toda sessão. Registre em `Decisões e pendências` os plugins sem relação com o projeto e os que disputam os gatilhos deste pacote (depuração, TDD ou revisão), com o bloco pronto para `.claude/settings.json`: `{"enabledPlugins": {"<nome>@<marketplace>": false}}`. Grave o bloco só com pedido do usuário, porque ele muda as ferramentas da sessão.

As escolhas já gravadas valem sem nova decisão. Para destinos externos, prefira o conector/CLI disponível e registre a capacidade de acesso sem confundir configuração com publicação. Se a sessão ou a configuração indica outro tracker, documente a operação real disponível; não invente comandos.

## 3. Gravar e conectar

Use [references/configuracao.md](references/configuracao.md) como estrutura. Preencha só o que se aplica; não deixe marcadores de template na configuração final.

- Por padrão, grave `docs/agents/projeto.md`, com caminhos relativos à raiz do repositório e diretório de execução explícito por app. Preserve outro destino já acordado.
- Crie os diretórios locais da configuração para artefatos. Com a política `Fora do Git`, acrescente a pasta de Evidências ao `.gitignore` do projeto. Não trate URLs como pastas nem mova documentos existentes. Para convenções com `<spec>`, crie só a pasta base; a subpasta nasce com a Spec correspondente. Pastas vazias podem não entrar no Git; as skills as recriam ao gravar o primeiro conteúdo.
- Registre verificadores ausentes como pendências. Este setup não instala dependências, atualiza versões principais ou altera o ambiente global. Instalação solicitada separadamente exige executar e validar a mudança real, além de atualizar o registro.
- Acrescente um bloco pequeno `Configuração das skills` no arquivo de instruções já utilizado, apontando para a configuração. Se nenhum existir, crie `AGENTS.md` mínimo. Se mais de um já existir, mantenha o mesmo ponteiro nos arquivos usados pelos agentes do projeto.
- Delimite o bloco com `<!-- skills:config:start -->` e `<!-- skills:config:end -->`. Atualize o bloco existente; preserve todas as instruções fora dele. Se já houver um ponteiro sem esses marcadores, atualize-o sem criar outro concorrente.

O bloco instrui a ler a configuração antes do fluxo, usar o escopo correto e respeitar instruções explícitas da sessão. Guarde detalhes no arquivo de configuração; não duplique tecnologias ou destinos no bloco.

## 4. Reexecução e prova

Reexecutar `/setup` atualiza somente escolhas alteradas ou evidência invalidada. Não troque destinos válidos, não sobrescreva notas manuais e não migre artefatos antigos implicitamente. Num conflito entre registros, use o registro que o ponteiro das instruções do projeto indica e grave `Decisão autônoma` com a diferença. Num conflito entre o registro e o ambiente (por exemplo, uma ferramenta registrada que não existe mais), mantenha a preferência e grave uma pendência com a diferença.

Antes de encerrar:

- Releia a configuração e os ponteiros. Confira caminhos locais e escopos; campos externos devem conter o host/projeto escolhido.
- Distinga comandos encontrados, executados e ainda não verificados. Só marque como testado o que rodou no ambiente configurado.
- Com a seção `Trio de alinhamento`, confira que cada flag dos argumentos tem o estado `--help executado` ou uma pendência.
- Confira que `/especificar` e `/planejar` conseguem determinar os destinos só pela configuração. Se um acesso externo falhou, mantenha a preferência e registre o bloqueio; não troque silenciosamente para arquivos locais.
- No resumo final, dê o arquivo gravado, as tecnologias detectadas, os destinos, as linhas `Decisão autônoma` e as pendências. Não abra issues nem faça commit só para provar o setup.
