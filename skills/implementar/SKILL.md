---
name: implementar
description: Orquestra a implementação dos tickets planejados de uma Especificação, com um subagente por Fatia, TDD na Costura e um portão completo no estado integrado, em qualquer linguagem ou framework. A opção em par troca a delegação por um Revisor nos pontos de decisão da Fatia. Use quando os tickets planejados de uma Spec estiverem prontos para implementação, ou quando o usuário digitar /implementar.
argument-hint: "[Spec ou ticket] [em par]"
---

# Implementar Fatias Verticais com TDD (`/implementar`)

## Configuração e autonomia
Leia a configuração do projeto pelo ponteiro das instruções locais ou em `docs/agents/projeto.md`. Sem ela, use os defaults desta skill e cite `/setup` uma vez no resumo final. Uma instrução da sessão prevalece.

Decida sem perguntar, pela opção que o repositório sustenta. Grave cada escolha relevante no artefato da etapa como `Decisão autônoma: <escolha> — <motivo>`. Quando só o usuário conhece o fato, aplique a opção mais conservadora e reversível, grave `Suposição: <fato assumido> — <efeito se estiver errado>` e continue o fluxo. Se nenhuma opção é segura, não execute a ação: encerre com `Bloqueio: <causa> — <o que destrava>`.

## 1. Objetivo
O agente principal coordena os tickets planejados e delega cada Fatia Vertical a um implementador. O implementador aplica Red-Green-Refactor na Costura e na Fronteira. O principal integra as Fatias e roda um portão completo no estado final.

Aplique `deep-modules`, `tdd-seams`, `verification` e `ste100-clean-code`.

## 2. Regras
- **Exija tickets planejados:** A unidade de trabalho é o ticket; a Spec dá o contexto. Com uma Spec sem tickets, não implemente e não crie tickets. Encerre com `Bloqueio: Spec sem tickets planejados — /planejar cria os tickets` e encadeie `/planejar` com a Spec.
- **Delegue a Fatia inteira:** O mesmo implementador escreve o teste, confirma o RED, implementa e refatora. Não separe teste e produção entre agentes.
- **Faça você mesmo quando a delegação custa mais:** Um só ticket pequeno, em poucos arquivos que você já leu, não precisa de subagente. Siga a seção 4 no principal e grave a `Decisão autônoma`.
- **Limite a concorrência:** Use até 2 implementadores ao mesmo tempo, só em Fatias independentes e worktrees separados. Arquivos compartilhados ou dependências exigem sequência. Um worktree não isola banco, portas nem app local: isole-os ou serialize o uso.
- **Faça commit só com autorização da sessão:** 1 commit atômico por Fatia verde (cerca de 100 linhas). Sem autorização, mantenha o diff no working tree.

## 3. Preparar e delegar (principal)
1. Leia a Spec, os tickets e as dependências. Confira o estado do repositório e preserve as alterações existentes. Escolha uma Fatia desbloqueada, ou 2 independentes.
2. No Claude Code, siga [references/claude-code.md](references/claude-code.md): agente `implementador`, com `sonnet` e esforço `medium`. Em outros ambientes, use os subagentes e os modelos autorizados. Sem subagentes, execute a seção 4 no principal e informe a limitação.
3. Defina a base e o diretório de cada implementador. O worktree parte do estado de integração, com as dependências já integradas; o isolamento automático pode usar outro commit. Se ele precisa de mudanças locais, transfira-as de forma revisável ou use o checkout atual, em sequência. Não crie commit para fabricar a base.
4. Envie este contrato, com ponteiros e sem o histórico do chat:
   - A Spec, o ticket, os critérios de aceite e as decisões da sessão ainda não registradas.
   - Os caminhos da configuração, das instruções locais e das 4 disciplinas.
   - A base, o diretório de execução, os arquivos sob sua responsabilidade e os limites de escopo.
   - Os comandos e os recursos de verificação.
   - A autorização de commits e o formato de retorno da seção 4.

## 4. Implementar uma Fatia (implementador)
1. **Fatia:** Leia o ticket e a Spec. Confira os critérios, o escopo e as dependências. Se o projeto tem o registro de propriedades, execute `cobre` (script de `verification`) nos arquivos que a Fatia vai mudar e leia o modelo de cada linha que aparece.
2. **RED:** Escreva o teste na Costura, na Fronteira ou nas duas, segundo `tdd-seams`. Se o ticket cita um modelo de propriedades, escreva o modelo primeiro e acrescente as linhas ao registro. Execute o teste focado e confirme que ele falha pelo motivo esperado.
3. **GREEN:** Escreva a menor implementação que passa. Reutilize a Costura acordada. Preserve a validação, a autorização e a proteção do estado que o cliente controla. Depois de 2 correções com a mesma premissa sem GREEN, aplique "Ataque a premissa" de `tdd-seams`. Se a premissa vem da Spec ou do ticket, pare e devolva a premissa e a prova ao principal.
4. **REFACTOR:** Enxugue o próprio diff. `/revisar` não aponta estilo nem estrutura: esta é a etapa deles.
   - Reutilize o que o repositório, a linguagem e o framework já têm.
   - Apague código morto, imports e opções sem uso, comentários desnecessários e a interface com uma só implementação.
   - Junte quase-cópias que mudam juntas e separe a função com várias responsabilidades.
5. **Ciclo rápido:** Rode o ciclo rápido de `verification` na Fatia. O portão completo é do principal.
6. **Retorno:** Ticket e critérios atendidos, arquivos alterados, worktree e base, diff ou commits autorizados, pendências. Para o RED, o GREEN e o ciclo rápido: comando, diretório e resultado. Uma mudança necessária fora do escopo volta ao principal. Não avance para outro ticket.

## 5. Integrar e avançar (principal)
1. Confira o diff contra a Spec, os critérios e o escopo. Um retorno sem o RED esperado ou com verificação bloqueada não conclui a Fatia: retome o mesmo agente com a pendência e preserve o trabalho válido.
2. Integre uma Fatia por vez. Se a resolução de um conflito muda o comportamento, volte ao ciclo de teste da Fatia afetada.
3. Rode no estado integrado os testes focados da Fatia e dos consumidores que ela toca. Dois worktrees verdes não provam a combinação. Com verde, faça o commit autorizado, segundo `ste100-clean-code`, e siga para a próxima Fatia desbloqueada.
4. Uma premissa da Spec ou do ticket refutada encerra a Fatia com `Bloqueio: premissa da Spec ou do ticket refutada — <prova>; corrigir a Spec ou o ticket`. Preserve o trabalho e siga com as Fatias que não dependem dela.
5. **Portão:** Depois da última Fatia, rode uma vez o portão completo de `verification` no estado integrado. Uma linha do registro de propriedades que a integração deixa `desatualizada` é sua: leia o diff integrado, rode o modelo e sincronize com uma nota. Grave na pasta de Evidências só os artefatos desse estado.
6. **Limpeza:** Remova só os worktrees que este fluxo criou. Antes, confira com `git -C <worktree> status` e o diff que todo o delta está integrado. Preserve o worktree com mudança não integrada e liste o caminho e o delta pendente no resumo final.
7. **Encadeamento:** Registre no resumo final as provas do estado integrado, as Decisões autônomas, as Suposições e os Bloqueios. Encadeie `/revisar` no mesmo alvo. Uma Fatia com `Bloqueio:` fica fora do alvo.

## 6. Opção em par
Com `em par` no argumento ou no pedido, leia [references/em-par.md](references/em-par.md). O principal escreve a Fatia, e um Revisor novo confere o RED e a Fatia pronta. Use em Fatias de alto risco ou quando o usuário quer acompanhar o raciocínio de cada etapa.

## 7. Critério de saída
Cada ticket do alvo tem os critérios de aceite atendidos ou um `Bloqueio:`. O portão completo passou no estado integrado, com comando e resultado citados. `/revisar` recebeu o mesmo alvo.
