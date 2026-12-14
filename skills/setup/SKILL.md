---
name: setup
description: Configura este pacote de skills por projeto; detecta tecnologias, combina pastas e comandos e registra onde specs, tickets e documentos de domínio serão gravados. Use ao preparar o projeto, mudar essas convenções ou executar /setup; não instala o pacote nem cria uma aplicação.
---

# Configurar o Projeto (`/setup`)

Prepare uma configuração persistente que as outras skills leem. Configure o projeto consumidor, não a pasta de instalação das skills.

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

Apresente o que encontrou e a recomendação. Pergunte uma categoria por vez, apenas quando a sessão ou a configuração existente não resolver:

1. **Tecnologias e execução:** confirme as tecnologias planejadas ou divergências relevantes. Registre comandos completos, diretório de execução e URL; não proponha trocar uma stack existente por padrão.
2. **Specs:** Markdown local, GitHub, GitLab ou outro destino descrito pelo usuário. Prefira a convenção existente; sem convenção, sugira `docs/specs/`.
3. **Tickets:** escolha independente da Spec. Para Markdown, sugira `docs/tickets/<spec>/`; para tracker, registre host e projeto/repositório exatos. Inclua convenção de nomes, vínculo com a Spec e representação das dependências.
4. **Documentação e pastas:** proponha um único conjunto para glossário, ADRs, protocolos, evidências, Mapa de Features, Registro de Impossíveis e Métricas de Entrega. Sugira `IMPOSSIBLE.md` na raiz e `docs/agents/metricas.md`; `/decidir` grava os dois. Registre o caminho do Registro de Propriedades, com `docs/agents/propriedades.tsv` como padrão; não crie o arquivo: `verification` o cria quando a primeira Spec com máquina de estados chega. Reutilize a organização do domínio e do código; pastas novas para Costuras ou contratos de dados não são obrigatórias. Para Evidências, pergunte também a política de versionamento da [configuração](references/configuracao.md#política-de-evidências) e recomende `Fora do Git`.
5. **Trio de alinhamento:** ofereça esta categoria só quando a sessão roda no herdr ou quando o usuário pede. Ela configura `/alinhar-em-trio`.
   - Mostre o trio padrão da [configuração](references/configuracao.md#trio-de-alinhamento). Confirme o nome, o `--kind`, o modelo, o esforço e os argumentos de cada agente.
   - Para cada CLI do trio, execute `<cli> --help`. Confira cada flag dos argumentos e grave as flags reais. Para o Antigravity CLI, liste também os modelos com `agy models`.
   - Execute `herdr agent` (sem subcomando, que mostra a ajuda do grupo) e confira os `--kind` aceitos. Não execute `herdr` sem subcomando: esse comando abre a TUI.
   - Não instale um CLI ausente. Registre a pendência.
   - Confirme as labels `review-for-human` e `aguardando-humano` e o timeout de cada resposta. Não crie labels no tracker.

As escolhas já feitas dispensam nova confirmação. Para destinos externos, prefira o conector/CLI disponível e registre a capacidade de acesso sem confundir configuração com publicação. Se o usuário escolher outro tracker, documente a operação real disponível; não invente comandos.

## 3. Gravar e conectar

Use [references/configuracao.md](references/configuracao.md) como estrutura. Preencha só o que se aplica; não deixe marcadores de template na configuração final.

- Por padrão, grave `docs/agents/projeto.md`, com caminhos relativos à raiz do repositório e diretório de execução explícito por app. Preserve outro destino já acordado.
- Crie os diretórios locais confirmados para artefatos. Com a política `Fora do Git`, acrescente a pasta de Evidências ao `.gitignore` do projeto. Não trate URLs como pastas nem mova documentos existentes. Para convenções com `<spec>`, crie só a pasta base; a subpasta nasce com a Spec correspondente. Pastas vazias podem não entrar no Git; as skills as recriam ao gravar o primeiro conteúdo.
- Registre verificadores ausentes como pendências. Este setup não instala dependências, atualiza versões principais ou altera o ambiente global. Instalação solicitada separadamente exige executar e validar a mudança real, além de atualizar o registro.
- Acrescente um bloco pequeno `Configuração das skills` no arquivo de instruções já utilizado, apontando para a configuração. Se nenhum existir, crie `AGENTS.md` mínimo. Se mais de um já existir, mantenha o mesmo ponteiro nos arquivos usados pelos agentes do projeto.
- Delimite o bloco com `<!-- skills:config:start -->` e `<!-- skills:config:end -->`. Atualize o bloco existente; preserve todas as instruções fora dele. Se já houver um ponteiro sem esses marcadores, atualize-o sem criar outro concorrente.

O bloco instrui a ler a configuração antes do fluxo, usar o escopo correto e respeitar instruções explícitas da sessão. Guarde detalhes no arquivo de configuração; não duplique tecnologias ou destinos no bloco.

## 4. Reexecução e prova

Reexecutar `/setup` atualiza somente escolhas alteradas ou evidência invalidada. Não peça novamente destinos válidos, não sobrescreva notas manuais e não migre artefatos antigos implicitamente. Se houver conflito entre registros ou entre o combinado e o ambiente, mostre a diferença e resolva apenas a escolha necessária.

Antes de encerrar:

- Releia a configuração e os ponteiros. Confira caminhos locais e escopos; campos externos devem conter o host/projeto escolhido.
- Distinga comandos encontrados, executados e ainda não verificados. Só marque como testado o que rodou no ambiente configurado.
- Com a seção `Trio de alinhamento`, confirme que cada flag dos argumentos tem o estado `--help executado` ou uma pendência.
- Confirme que `/especificar` e `/planejar` conseguem determinar os destinos sem nova pergunta. Se um acesso externo falhou, mantenha a preferência e registre o bloqueio; não troque silenciosamente para arquivos locais.
- Informe o arquivo gravado, tecnologias detectadas, destinos escolhidos e pendências. Não abra issues nem faça commit só para provar o setup.
