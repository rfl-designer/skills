---
name: pausar
description: Para o trabalho numa fronteira segura e grava uma nota de handoff para que um agente novo retome sem refazer nada. Use quando a sessão precisar parar (contexto perto do limite, fim de etapa ou troca de agente) e outro agente for retomar, ou quando o usuário digitar /pausar.
argument-hint: "[foco da próxima sessão]"
---

# Pausar e Passar o Trabalho (`/pausar`)

## Configuração e autonomia
Leia a configuração do projeto pelo ponteiro das instruções locais ou em `docs/agents/projeto.md`. Sem ela, use os defaults desta skill e cite `/setup` uma vez no resumo final. Uma instrução da sessão prevalece.

Decida sem perguntar, pela opção que o repositório sustenta. Grave cada escolha relevante no artefato da etapa como `Decisão autônoma: <escolha> — <motivo>`. Quando só o usuário conhece o fato, aplique a opção mais conservadora e reversível, grave `Suposição: <fato assumido> — <efeito se estiver errado>` e continue o fluxo. Se nenhuma opção é segura, não execute a ação: encerre com `Bloqueio: <causa> — <o que destrava>`.

## 1. Objetivo
Parar o trabalho num ponto seguro e gravar uma nota de handoff. Um agente novo, sem o histórico do chat, lê a nota e continua do ponto exato. Ele não refaz investigação, teste ou decisão já concluída.

## 2. Regras Inegociáveis
- **Pare numa fronteira segura:** Termine o passo atômico atual ou desfaça-o. Não comece trabalho novo. Cancele os subagentes em execução.
- **Não faça ação irreversível para pausar:** Sem commit, sem push e sem PR. Registre na nota que as alterações ficam sem commit no working tree.
- **Preserve a configuração na retomada:** Cite o arquivo de configuração e o escopo da aplicação na nota. Specs e tickets podem estar em destinos diferentes.
- **Aponte para os artefatos, não os copie:** Spec, tickets, ADRs, glossário configurado, commits e diffs já guardam o conteúdo. Cite cada um por caminho ou URL.
- **Separe fato de suposição:** Cada afirmação sobre o estado leva o rótulo `[measured]`, `[inferred]` ou `[guess]`. Uma decisão do usuário só entra como decidida se ele a declarou nesta sessão ou se um artefato a registra.
- **Remova dados sensíveis:** Tire da nota chaves de API, senhas, tokens, dados de `.env` e dados pessoais. Confira com uma busca por `KEY`, `SECRET`, `PASSWORD` e `TOKEN`.
- **Grave a nota fora do repositório:** Use o diretório temporário do sistema (`$TMPDIR`, senão `/tmp`).

## 3. Processo
1. **Fronteira:** Conclua ou desfaça o passo atual. Remova a instrumentação temporária (logs e despejos de valores) ou registre na nota onde ela está.
2. **Estado do repositório:** Execute `git status`, `git branch --show-current` e `git log --oneline -5`. Aplique o modo pausa de `verification`: registre resultados existentes e o estado que cobrem; marque os invalidados como `desatualizado`. Não execute a suíte completa apenas para pausar.
3. **Foco:** Com argumento, use-o como foco da próxima sessão. Sem argumento, derive o foco do próximo passo pendente: o passo atual da skill em execução, senão o primeiro item aberto do plano ou do ticket, senão o próximo passo que o resumo da etapa indica. Grave `Decisão autônoma: foco <foco> — <fonte>` na nota. Corte da nota o que não serve ao foco. Não peça confirmação.
4. **Nota:** Normalize a branch para um nome de arquivo (troque `/` e caracteres especiais por `-`). Grave `$TMPDIR/handoff-<branch>-<AAAA-MM-DD>.md` com estas seções, nesta ordem:
   - **Objetivo:** O que o usuário quer, em 1 a 3 frases.
   - **Feito:** O que está pronto e qual verificação provou isso (comando e resultado).
   - **Estado atual:** Branch, arquivos alterados sem commit e o resultado do portão de verificação.
   - **Próximo passo:** A primeira ação concreta na retomada.
   - **Pendências:** Riscos, linhas `Suposição` e `Bloqueio` ainda abertas, com o que destrava cada Bloqueio.
   - **Armadilhas:** O que o agente novo não descobre lendo o código: hipóteses refutadas, caminhos sem saída, convenções não escritas.
   - **Artefatos:** Caminhos e URLs da Spec, dos tickets, dos ADRs e de outros arquivos-chave. Um relatório de `/revisar` ou `/ajustar` que existe só no chat vai sem alteração para `$TMPDIR/relatorio-<skill>-<branch>-<AAAA-MM-DD>.md`; cite o caminho aqui. Cite também o rascunho de `leitura-independente` ainda não gravado no destino.
   - **Skills sugeridas:** As skills que o agente novo deve carregar (por exemplo `/implementar` e `verification`).
   - **Decisões autônomas:** As linhas `Decisão autônoma` da sessão, ou "nenhuma".
   - **Para retomar:** Copie as 4 instruções do passo 5.
5. **Instruções de retomada (vão dentro da nota):**
   1. Leia esta nota e os artefatos citados antes de agir.
   2. Execute `git status` e `git log --oneline -5`. Se o repositório diverge da nota, o repositório vale. Registre a diferença no resumo da retomada.
   3. Não refaça o trabalho da seção Feito. Execute de novo só a verificação que o próximo passo exige ou que o código alterado invalidou.
   4. Trate cada `Suposição` da nota como provisória: aplique-a, mas não a apresente como fato. Uma instrução nova do usuário substitui a Suposição correspondente.
6. **Resposta:** No resumo final, dê o caminho da nota, o estado do working tree e o próximo passo. Não cole a nota no chat. Não espere resposta: a pausa termina aqui.
