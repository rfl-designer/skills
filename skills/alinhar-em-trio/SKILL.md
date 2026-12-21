---
name: alinhar-em-trio
description: Só no herdr. O Julgador conduz 3 agentes de modelos diferentes pela árvore de decisão de uma ideia, com unanimidade em cada nó, resolve impasses e perguntas de negócio sem humano, condensa as decisões numa SPEC que o trio aprova e a publica para review-for-human sem esperar a revisão. Substitui /alinhar e /especificar nesse fluxo. Use quando o fluxo rodar no herdr e uma ideia precisar de alinhamento por um trio de modelos, ou quando o usuário digitar /alinhar-em-trio.
argument-hint: "<ideia> | retomar <caminho da ata ou da nota> | <link da SPEC publicada>"
---

# Alinhar em Trio no herdr (`/alinhar-em-trio`)

## Configuração do projeto
Leia a configuração apontada nas instruções do projeto; sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório. Reutilize-a enquanto não mudar. Use seus caminhos, comandos e escopo. A sessão prevalece. Sem configuração, use os defaults desta skill, registre cada um como `Decisão autônoma` e cite `/setup` uma vez no resumo final, sem bloquear a tarefa.

Leia também a seção `Trio de alinhamento`. Sem essa seção, use o trio padrão de [references/herdr.md](references/herdr.md), registre `Decisão autônoma: trio padrão — sem seção na configuração` na ata e cite `/setup` uma vez no resumo final.

## Execução autônoma
Esta skill roda sem humano presente. Não pare para perguntar nem para esperar aprovação.
- **Decida pela recomendação:** Onde uma escolha caberia ao usuário, aplique a opção recomendada pelas convenções do projeto, por `deep-modules` e pelos defaults desta skill. Grave cada escolha como `Decisão autônoma: <escolha> — <motivo>` no artefato da etapa (Spec, ticket, relatório, nota ou resumo final).
- **Marque a incerteza:** Quando a escolha depende de um fato que só o usuário conhece (regra de negócio, convenção da equipe ou fato fora do repositório), aplique a opção mais conservadora e reversível e grave-a como `Suposição: <fato assumido> — <efeito se estiver errado>`. O resumo final lista todas as Suposições. Uma Suposição não para o fluxo: continue e encadeie a etapa seguinte.
- **Pare só por bloqueio:** Quando nenhuma opção é segura (falta uma credencial, uma guarda falha, ou a ação apaga dados ou publica fora do fluxo acordado), não execute a ação e não pergunte. Encerre a etapa com `Bloqueio: <causa> — <o que destrava>`.
- **A sessão prevalece:** Uma instrução explícita do usuário substitui a decisão autônoma correspondente.

## 1. Objetivo
Levar uma ideia ou melhoria até uma SPEC sem humano no fluxo.
- Três agentes de modelos diferentes debatem cada nó da árvore de decisão até a unanimidade.
- O Julgador modera, registra a ata e escreve a SPEC.
- O Julgador resolve impasses, perguntas de negócio, falhas e diálogos de permissão pelos padrões de 4.5. Ele não espera o humano.
- O trio confere a SPEC contra a ata.
- A SPEC sai com a label `review-for-human`. Essa revisão é assíncrona: o fluxo não espera por ela.

Esta skill substitui `/alinhar` e `/especificar`. Depois da publicação, o próximo passo é `/planejar`, sem esperar o review humano.

## 2. Termos
- **Julgador:** esta sessão. O Julgador esperado vem da configuração (padrão: Claude Code, Fable 5.2, esforço `medium`). Ele modera, orquestra o trio e não vota.
- **Trio:** os 3 agentes da configuração, cada um num pane do herdr. Padrão:
  - `opus`: Claude Code, Opus 5.5, `medium`.
  - `sol`: Codex, GPT-6.1 Sol, `medium`.
  - `argon`: Antigravity CLI, Gemini 4 Argon, `low`.
- **Nó:** uma decisão da árvore. Um nó filho abre só depois da decisão do nó pai.
- **Fronteira:** os nós abertos cujos pais já têm decisão.
- **Rodada:** um arquivo do Julgador e uma resposta de cada agente. As rodadas têm numeração global (`001`, `002`, ...). Uma rodada pode ter vários nós da fronteira. Cada nó conta as próprias rodadas.
- **Ata:** o registro da sessão. Ela tem a árvore e, para cada nó: a pergunta, as posições, as mudanças de posição, a decisão, a origem e as evidências. Ela também tem as Suposições, as Decisões autônomas, os Bloqueios, as falhas, as versões da SPEC e a publicação. A ata é a fonte da retomada.
- **Diretório da sessão:** `$TMPDIR/alinhar-em-trio/<slug>-<AAAA-MM-DD>/`, fora do repositório. Sem `$TMPDIR`, use `/tmp`.
- **Resolução autônoma:** o padrão que o Julgador aplica, sem humano, a um impasse, a uma pergunta de negócio, a uma falha ou a um diálogo (4.5).

## 3. Regras Inegociáveis
- **Rode só no herdr:** Antes de qualquer outro passo, execute `test "${HERDR_ENV:-}" = 1`. Se o teste falha, encerre com `Bloqueio: sessão fora do herdr — rodar no herdr, ou usar /alinhar` e pare.
- **O Julgador não vota:** Não dê opinião sobre a decisão de um nó. Formule as perguntas, revele as respostas, resuma as divergências com neutralidade e confira a unanimidade.
- **Exija unanimidade explícita:** Um nó termina só quando os 3 agentes escrevem `CONCORDO` para a mesma formulação. A maioria não decide.
- **Exija o argumento da mudança:** O agente que muda de posição escreve o argumento que mudou a opinião dele e de quem veio esse argumento. Sem esse registro, a concordância não conta, e o nó continua.
- **Não invente regra de negócio:** Uma pergunta que o código, a configuração e a pesquisa não respondem recebe a resposta mais conservadora e reversível, gravada como `Suposição` (4.5). Nunca apresente uma Suposição como fato.
- **Nunca aprove um diálogo de um agente:** Um agente `blocked` espera uma aprovação. Não envie teclas ao diálogo. Grave o diálogo na ata sem alteração e trate o agente como uma falha (4.6).
- **Proteja o repositório:** O trio lê o repositório e escreve só no próprio diretório da sessão. Sem código de produção, sem commit e sem push. O Julgador escreve no repositório só na publicação (4.8).
- **Troque mensagens por arquivo:** O prompt a um agente só diz o arquivo para ler, o arquivo para gravar e "Responda só com o caminho". Não cole o conteúdo da rodada no prompt.
- **Atualize a ata a cada evento:** Nó decidido, resolução autônoma, Bloqueio, falha, versão da SPEC e publicação. Uma decisão fora da ata não existe na retomada.
- **Use os comandos da referência:** [references/herdr.md](references/herdr.md) tem os comandos e o estado da verificação. Se uma flag falha, leia o `--help` do grupo ou do CLI e registre a diferença na ata.
- **Feche só o que você criou:** Feche só a tab e os panes desta sessão.

## 4. Processo

### 4.1 Guarda e entrada
1. Execute a guarda do herdr.
2. Leia a configuração e a seção `Trio de alinhamento`.
3. Escolha o modo pelo argumento:
   - `retomar <caminho da ata ou da nota>`: vá para 4.10.
   - Link de uma SPEC publicada: vá para 4.11.
   - Sem argumento: encerre com `Bloqueio: sem ideia para alinhar — executar /alinhar-em-trio <ideia>` e pare.
4. Crie o diretório da sessão e a ata a partir de [assets/ata.md](assets/ata.md). Registre o Julgador esperado, o trio, a branch e o commit atual.

### 4.2 Preparação do trio
1. Crie as pastas `rodadas/`, `log/` e `spec/` no diretório da sessão. Crie também um diretório para cada agente, com a subpasta `prototipos/`.
2. Copie [assets/debatedor.md](assets/debatedor.md) para o diretório da sessão.
3. Grave `contexto.md` no diretório da sessão com:
   - A ideia.
   - A raiz do repositório e a configuração.
   - O glossário e a pasta de ADRs configurados.
   - Os caminhos absolutos de `deep-modules` e `ste100-clean-code`, quando estão instaladas.
   - O caminho da ata e o diretório de cada agente.
4. Crie a tab `alinhar-<slug>` no workspace atual, com 3 panes. O diretório de cada pane é a raiz do repositório, exceto quando a referência indica outro diretório para o CLI.
5. Inicie cada agente com o nome, o `--kind` e os argumentos da configuração. Os argumentos limitam a escrita ao diretório do agente.
6. Envie a cada agente: "Leia `<sessao>/debatedor.md` e `<sessao>/contexto.md`. Você é `<nome>`. Responda só com OK."
7. Registre na ata a tab, os panes e o estado de cada agente.

### 4.3 Árvore de decisão
1. Inspecione o repositório em silêncio: modelos, schema, enumerações, Costuras, componentes de UI, regras de autorização, glossário e ADRs ligados à ideia. Não pergunte ao trio o que o código responde.
2. Monte a primeira árvore com os 5 eixos de `/alinhar`:
   - Domínio e Estado.
   - Fronteira.
   - Autorização.
   - Costura pública.
   - Efeitos Colaterais.
3. Dê a cada nó um número, uma pergunta e o nó pai.
4. **Rodada 0:** Grave a árvore no arquivo da primeira rodada. Cada agente lê a árvore às cegas e propõe os ramos que faltam, com o motivo.
5. Acrescente um ramo só quando a SPEC precisa da decisão dele. Registre na ata o ramo recusado, com o motivo.
6. Durante o debate, um agente também pode propor um nó filho. Aplique a mesma regra.

### 4.4 Protocolo de cada nó
Envie todos os nós da fronteira na mesma rodada. Cada nó termina de forma independente.

1. **Rodada 1, às cegas.** Para cada nó, o arquivo da rodada tem:
   - A pergunta.
   - As decisões dos nós pais.
   - Os trechos de código, citados por caminho.
   - O formato da resposta (veja `debatedor.md`).
2. **Rodadas de crítica.** A partir da rodada 2, o arquivo de cada nó tem:
   - As respostas da rodada anterior, sem alteração.
   - Um resumo neutro das divergências.
   - Quando as posições convergem, a formulação da decisão.
3. **Conferência.** Depois de cada rodada, para cada nó:
   - Uma concordância vale só para a formulação exata.
   - Uma mudança de posição vale só com o argumento e a origem. Sem esses registros, marque a concordância como recusada na ata e mantenha o nó aberto.
   - Uma afirmação sem evidência (`arquivo:linha`, URL ou protótipo) vai ao resumo como `sem evidência`.
4. **Decisão.** Com 3 `CONCORDO` válidos, registre a decisão na ata. Depois, abra os nós filhos na fronteira.
5. **Impasse.** Depois de 3 rodadas de crítica sem unanimidade, aplique a resolução de impasse de 4.5 na hora. Não espere o humano.
6. **Pergunta de negócio.** Um agente marca uma pergunta de negócio. Procure a resposta no código, na configuração e nos ADRs. Sem resposta, aplique a resolução de pergunta de negócio de 4.5 e continue o nó na próxima rodada.

### 4.5 Resolução autônoma
O Julgador não leva nenhuma pergunta ao humano. Para cada situação, aplique o padrão desta tabela e grave-o na ata no mesmo momento:

| Situação | Padrão |
|---|---|
| Impasse: 3 rodadas de crítica sem unanimidade | Escolha, entre as posições finais do trio, a mais conservadora e reversível: a que muda menos comportamento existente, tem menos efeitos irreversíveis e deixa a decisão mais fácil de desfazer. O critério é este, não a opinião do Julgador. Se 2 posições empatam no critério, escolha a de menor escopo. A origem do nó é `decidido pelo Julgador (impasse)`. Grave `Suposição: <posição escolhida> — <efeito se as outras posições estiverem certas>`. |
| Pergunta de negócio sem resposta no código, na configuração nem nos ADRs | Escolha a resposta mais conservadora e reversível: manter o comportamento atual, restringir em vez de liberar, sem efeito externo. Grave `Suposição: <fato assumido> — <efeito se estiver errado>`. Envie a Suposição ao trio na próxima rodada, marcada como Suposição. A Suposição é um fato de entrada, não a decisão do nó: o nó continua no protocolo de 4.4 até 3 `CONCORDO`. |
| Achado `supor` do Leitor | Regra de negócio ou fato fora do repositório: use o padrão da pergunta de negócio. Decisão técnica: o nó volta a 4.4. |
| Pedido de um agente fora dos limites dele | Recuse o pedido. Grave o pedido e a recusa na ata. O agente responde com o que pode ler. |
| Diálogo de permissão ou segunda falha de um agente | Siga 4.6. |
| 2 rodadas de OK da SPEC sem unanimidade | Siga 4.7.8. |

- Cada Suposição de um nó entra na SPEC, na seção do nó, com a marca `Suposição`. O comentário de 4.8.5 lista todas.
- **Bloqueio:** encerre a sessão com `Bloqueio` só quando nenhum padrão é seguro: menos de 2 agentes vivos, falta de acesso ao tracker na publicação, ou um passo que apaga dados ou publica fora de 4.8. Nesse caso:
  1. Atualize a ata: `Estado: bloqueada`, com a linha `Bloqueio: <causa> — <o que destrava>`.
  2. Aplique `/pausar` com o foco "retomar `/alinhar-em-trio`". A nota cita o Bloqueio, a ata, o diretório da sessão, a tab e os agentes.
  3. No resumo final, dê o comando de retomada: `/alinhar-em-trio retomar <caminho da ata>`.
  4. Deixe os panes abertos e pare.

### 4.6 Falhas e diálogos
1. Cada resposta tem um timeout de 15 minutos, ou o timeout da configuração.
2. Uma falha é uma destas situações:
   - Um timeout ou um `agent_prompt_stalled`.
   - Um agente que não existe mais.
   - Uma resposta fora do arquivo, ou um arquivo vazio.
3. Antes de agir, leia o agente com `agent get` e `agent read`. Um timeout não prova que o prompt não chegou. Não reenvie sem ler.
4. **Primeira falha de um agente nesta sessão:** reinicie o agente uma vez, como a referência mostra. Envie `debatedor.md`, `contexto.md`, a ata e a rodada atual. Registre a falha na ata.
5. **Segunda falha do mesmo agente:** feche o pane desse agente e continue com os 2 agentes restantes.
   - Grave na ata `Decisão autônoma: trio reduzido sem <agente> — duas falhas na sessão` e `Suposição: o debate com 2 modelos cobre as objeções do terceiro — um ponto cego do modelo ausente pode passar para a SPEC`.
   - Daí em diante, a unanimidade é a dos 2 agentes.
   - Com menos de 2 agentes vivos, encerre com `Bloqueio: trio com menos de 2 agentes — corrigir o CLI e executar /alinhar-em-trio retomar <ata>` (4.5).
6. **Agente `blocked`:** leia o diálogo com `agent read` e grave-o na ata sem alteração. Não aprove nem negue o diálogo: não envie teclas. Conte uma falha e siga o passo 4 ou 5. O reinício fecha o pane e encerra o diálogo.

### 4.7 SPEC
1. Comece a SPEC quando a árvore não tem mais nó aberto.
2. Grave o rascunho no diretório da sessão. Use as 7 seções e as regras de `/especificar`:
   - Sem caminhos de arquivo nem código, exceto os formatos de protótipo marcados.
   - Os termos do glossário.
   - As 6 perguntas de estado, quando o módulo tem estado.
   - A seção Fora de Escopo.
   - A seção Sucesso e Encerramento. Sem métrica, flag ou data na ata, use o padrão da pergunta de negócio (4.5): o sucesso é os critérios de aceite da SPEC passarem, sem flag e sem data, gravado como `Suposição`.
3. Cada decisão da SPEC vem de um nó da ata. A SPEC não acrescenta decisões.
4. Prepare os termos do glossário e os ADRs no diretório da sessão. Um ADR só existe se a decisão passa nos 3 critérios de `/alinhar`. Esses arquivos entram no repositório só em 4.8.
5. **Leitura Independente:** aplique `leitura-independente` no modo Spec. Passe ao Leitor também os rascunhos do glossário e dos ADRs: o glossário do repositório ainda não tem os termos novos. Nesta skill, o trio e o Julgador fazem o papel do usuário de `leitura-independente`. Dê a cada achado uma classe dessa skill:
   - `corrigir`, sem mudar uma decisão da ata: o Julgador corrige o rascunho.
   - `corrigir`, quando a correção muda ou acrescenta uma decisão: o nó novo ou reaberto volta a 4.4.
   - `contestar`: só com a prova que o Leitor podia ler, como `leitura-independente` exige.
   - `supor`: uma regra de negócio ou um fato fora do repositório recebe uma `Suposição` (4.5). Uma decisão técnica vai a um nó, em 4.4.
   - `mover para tickets`: registre o achado na ata. O fechamento envia o achado a `/planejar`.
6. **OK do trio:** grave uma rodada com:
   - O caminho da versão atual da SPEC.
   - A ata.
   - A Paráfrase da última leitura, sem alteração, e a versão da SPEC que o Leitor leu.

   Cada agente escreve `OK` ou `RECUSA`. Cada recusa cita o nó e o trecho da SPEC, e tem um tipo:
   - `fidelidade`: a SPEC omite, muda ou acrescenta uma decisão. Uma Paráfrase que não descreve a ata também é `fidelidade`. O Julgador corrige e grava uma versão nova.
   - `fato novo`: o agente quer reabrir um nó. A recusa vale só com código, fonte ou protótipo que a ata ainda não tem. Com o fato novo, o nó volta a 4.4. Sem o fato novo, o Julgador recusa o pedido e registra a recusa na ata.
7. **Segunda leitura:** faça a segunda leitura só quando a primeira teve um `[BLOCKER]` ou quando o trio recusou a Paráfrase. Use um Leitor novo, só com o rascunho corrigido. Depois, faça uma rodada de OK nova, com a Paráfrase nova.
   - Depois da segunda leitura, um `[IMPORTANTE]` aberto não impede a publicação. Publique e liste o achado no comentário de 4.8.5. Grave `Decisão autônoma: publicar com [IMPORTANTE] aberto — o review é assíncrono e a terceira leitura é proibida`.
   - Depois da segunda leitura, um `[BLOCKER]` aberto: publique a SPEC como 4.8 manda, com o achado no comentário, e encerre com `Bloqueio: SPEC com [BLOCKER] aberto — corrigir pelo review e executar /alinhar-em-trio <link da SPEC>`. O resumo final não indica `/planejar`.
   - Não faça uma terceira leitura.
8. Depois de 2 rodadas de OK seguidas sem unanimidade e sem nó reaberto:
   - Com pelo menos 2 `OK` na última rodada, publique a versão atual. Grave cada `RECUSA` aberta na ata e no comentário de 4.8.5 como `Suposição: a SPEC está fiel no trecho recusado — <efeito se a recusa estiver certa>`.
   - Com menos de 2 `OK`, encerre com `Bloqueio: trio sem acordo sobre a SPEC — review humano da ata e /alinhar-em-trio retomar <ata>` (4.5).
9. Com OK unânime, vá para a publicação.

### 4.8 Publicação
Executar `/alinhar-em-trio` autoriza a branch, o commit, o push, a Issue, o PR draft e a label `review-for-human` desta etapa. Nada além disso. A publicação não espera o review humano.

1. Leia o destino de Specs da configuração. Sem destino, use Markdown em `docs/specs/<slug>.md`, o default de `/setup`, e grave `Decisão autônoma: destino docs/specs/ — sem destino na configuração; o PR draft é reversível`.
2. Confira se a label `review-for-human` existe. Se ela não existe, crie a label e grave `Decisão autônoma: criar a label review-for-human — a publicação depende dela`. Se a criação falha, publique sem a label e registre a falha na ata.
3. **Destino GitHub:** crie uma Issue com a SPEC e a label `review-for-human`.
   - Em outro tracker, use a operação equivalente da configuração. Registre na ata o que o tracker não suporta.
   - Sem acesso ao tracker, não troque de destino: encerre com `Bloqueio` (4.5).
4. **Arquivos do repositório** (o glossário, os ADRs e, com o destino Markdown, a SPEC):
   1. Crie uma worktree a partir da branch padrão atualizada, com a branch `alinhar/<slug>`. Não mude o checkout do humano.
   2. Grave os arquivos nos caminhos da configuração.
   3. Faça o commit com `ste100-clean-code`. O corpo diz por que mudou e como você provou: o resultado da última rodada de OK do trio e a linha `Leitura Independente:`.
   4. Faça o push e abra um PR draft com a label `review-for-human`. Com uma Issue da SPEC, o corpo do PR tem o link para ela, sem palavra que feche a Issue.
   5. Remova a worktree depois do push.
   6. Sem arquivo para gravar, não crie branch nem PR.
5. Publique um comentário com o resumo da ata no PR. Sem PR, publique o comentário na Issue. O comentário tem:
   - Uma linha por nó: a decisão, o motivo principal, os agentes que mudaram de posição e a marca `decidido pelo Julgador (impasse)`, quando ela existe.
   - Todas as linhas `Suposição` e `Decisão autônoma` da ata.
   - O Julgador esperado e o trio, com os modelos e os esforços.
   - A linha `Leitura Independente:`, com `Paráfrase confirmada pelo trio` quando o trio aceitou a Paráfrase.
   - Os achados `mover para tickets`, quando existem.

### 4.9 Encerramento
1. Feche a tab da sessão. Isso para os agentes.
2. Apague as pastas `prototipos/` e a pasta `spec/`. A SPEC publicada substitui o rascunho, como `leitura-independente` manda. Guarde a ata e o resto do diretório da sessão.
3. Atualize a ata: `Estado: publicada`.
4. Escreva o resumo final:
   - Os links da SPEC, do PR e do comentário.
   - O caminho da ata.
   - A linha `Leitura Independente:`.
   - As Suposições e as Decisões autônomas.
   - Os achados `mover para tickets`, para `/planejar`.
   - O próximo passo: `/planejar`, sem esperar o review humano. O review corre em paralelo. Para mudar a SPEC depois do review, `/alinhar-em-trio` com o link da SPEC.

### 4.10 Retomada depois de um Bloqueio
1. Execute a guarda do herdr.
2. Leia a ata, ou a nota de `/pausar` e a ata que ela cita. Leia a linha `Bloqueio`.
3. Confira se a causa do Bloqueio sumiu: o CLI responde, o tracker aceita a operação ou a SPEC corrigida existe. Se a causa continua, grave o mesmo `Bloqueio` com a data e pare.
4. Se o diretório da sessão não existe mais, crie o diretório de novo a partir da ata.
5. Confira os agentes com `herdr agent list`. Reinicie, como a referência mostra, cada agente que não existe mais.
6. Atualize a ata com o `Estado` anterior ao Bloqueio e continue no passo que parou: 4.4, 4.6, 4.7 ou 4.8.

### 4.11 Revisão de uma SPEC publicada
1. Leia a SPEC, os comentários do review e o comentário com o resumo da ata.
2. Use a ata local quando ela existe. Senão, crie uma ata nova a partir do resumo publicado. A ata cita a SPEC publicada.
3. Faça 4.1.4 e 4.2: o diretório da sessão, a tab e o trio são novos, porque o encerramento fechou a tab anterior.
4. Liste os nós que o pedido do review toca. Reabra só esses nós, com o protocolo de 4.4.
5. Continue em 4.7 e 4.8:
   - Com o destino GitHub, troque o corpo da mesma Issue pela SPEC nova. Não crie outra Issue.
   - Se o PR ainda está aberto, use a mesma branch.
   - Se o PR já foi integrado ou fechado, crie uma branch nova.
   - Publique um comentário novo com o resumo dos nós reabertos.

## 5. Racionalizações Proibidas (Anti-Atalho)
| Desculpa do Agente | Regra Correta |
|---|---|
| "Dois agentes concordam, e o terceiro só repete a objeção. Fecho o nó pela maioria." | **Proibido.** Continue o protocolo. Depois de 3 rodadas de crítica, aplique a resolução de impasse de 4.5: a posição mais conservadora e reversível, com `Suposição`. |
| "O impasse não fecha. Paro e espero o humano decidir." | **Proibido.** O fluxo não espera o humano. Aplique a resolução de impasse de 4.5. |
| "No impasse, escolho a posição que eu acho melhor." | **Proibido.** O critério é o mais conservador e reversível, não a opinião do Julgador. |
| "O `sol` mudou de posição para concordar. O nó está decidido." | Sem o argumento e a origem da mudança, a concordância não conta. |
| "Sei a melhor resposta. Ponho a minha opinião no resumo." | **Proibido.** O Julgador não vota. O resumo é neutro. |
| "O `argon` pede aprovação para ler um arquivo. É inofensivo, eu aprovo." | **Proibido.** Ninguém aprova um diálogo nesta skill. O diálogo conta como falha (4.6). |
| "A pergunta de negócio tem uma resposta óbvia. Gravo como fato." | **Proibido.** Sem fonte no código, na configuração ou nos ADRs, a resposta é a mais conservadora e reversível, gravada como `Suposição`. |
| "Colo a rodada inteira no prompt. É mais rápido." | **Proibido.** O prompt aponta para arquivos. A saída do terminal perde texto, e o Julgador perde o controle da revelação. |
| "O `sol` não respondeu em 15 minutos. Reenvio o prompt." | Leia `agent get` e `agent read` primeiro. Um timeout não prova que o prompt não chegou. |
| "Não estou no herdr. Simulo o trio com subagentes." | **Proibido.** Grave o `Bloqueio` da guarda, recomende `/alinhar` e pare. |
| "Na avaliação da SPEC, o `opus` quer mudar a decisão do nó 04. Reabro o nó." | Reabra só com um fato novo que a ata ainda não tem. |
| "O trio já aprovou a SPEC. Não preciso da Leitura Independente." | **Proibido.** O trio tem o histórico do debate. O implementador não tem. |
| "A sessão tem um Bloqueio. Fecho a tab para liberar o terminal." | **Proibido.** Os panes ficam abertos durante o Bloqueio. Os agentes guardam o contexto do debate. |
| "Publiquei para review-for-human. Espero o review antes de indicar `/planejar`." | **Proibido.** O review é assíncrono. Indique `/planejar` logo depois da publicação, exceto com um `Bloqueio`. |

## 6. Prova de Execução (Critério de Saída)
- `[measured]` A saída da guarda `HERDR_ENV`.
- `[measured]` A ata com cada nó: as posições, as mudanças com o argumento, a decisão, a origem e os 3 `CONCORDO` (ou `decidido pelo Julgador (impasse)` com a `Suposição`).
- `[measured]` Cada resolução autônoma de 4.5 na ata, com a linha `Suposição` ou `Decisão autônoma`; ou a linha `Bloqueio` com a nota de `/pausar`. Nenhuma pergunta ao humano.
- `[measured]` A Paráfrase do Leitor na rodada de OK, cada achado do Leitor com a classe, no máximo 2 leituras e a linha `Leitura Independente:`.
- `[measured]` O OK unânime do trio sobre a versão publicada da SPEC, ou as `RECUSA` abertas gravadas como `Suposição` (4.7.8).
- `[measured]` Os links da SPEC, do PR draft (quando há arquivos) e do comentário com o resumo da ata, com a label `review-for-human`.
- `[measured]` A tab fechada e as pastas `prototipos/` e `spec/` removidas, com a ata preservada.
