---
name: implmentar-em-par
description: Implementa uma Fatia Vertical em par com um subagente Revisor em contexto limpo. Confirma e explica RED antes da produção; implementa um componente por etapa e submete cada etapa ao Revisor. Use quando uma Fatia pedir revisão a cada etapa, ou quando o usuário digitar /implmentar-em-par.
---

# Implementar em par (`/implmentar-em-par`)

## Execução autônoma
Esta skill roda sem humano presente. Não pare para perguntar nem para esperar aprovação.
- **Decida pela recomendação:** Onde uma escolha caberia ao usuário, aplique a opção recomendada pelas convenções do projeto, por `deep-modules` e pelos defaults desta skill. Grave cada escolha como `Decisão autônoma: <escolha> — <motivo>` no artefato da etapa (Spec, ticket, relatório, nota ou resumo final).
- **Marque a incerteza:** Quando a escolha depende de um fato que só o usuário conhece (regra de negócio, convenção da equipe ou fato fora do repositório), aplique a opção mais conservadora e reversível e grave-a como `Suposição: <fato assumido> — <efeito se estiver errado>`. O resumo final lista todas as Suposições. Uma Suposição não para o fluxo: continue e encadeie a etapa seguinte.
- **Pare só por bloqueio:** Quando nenhuma opção é segura (falta uma credencial, uma guarda falha, ou a ação apaga dados ou publica fora do fluxo acordado), não execute a ação e não pergunte. Encerre a etapa com `Bloqueio: <causa> — <o que destrava>`.
- **A sessão prevalece:** Uma instrução explícita do usuário substitui a decisão autônoma correspondente.

## 1. Objetivo e disciplinas

Use a disciplina técnica de `/implementar` com um ponto de revisão entre etapas. Conduza uma Fatia Vertical por vez na conversa principal.
Não invoque `/implementar` como orquestrador nem delegue a implementação completa. Isso eliminaria os pontos de revisão.
O agente principal escreve o teste e a produção. O Revisor só revisa: ele não edita arquivos.

Carregue `deep-modules`, `tdd-seams`, `verification` e `ste100-clean-code` antes de implementar.
Localize essas skills no ambiente; se alguma faltar, informe a dependência ausente antes do trabalho dependente.

Leia a configuração indicada nas instruções do projeto. Sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório.
Use os caminhos, executor, comandos e convenções configurados. A sessão prevalece.
Sem configuração, use os defaults desta skill, registre cada um como `Decisão autônoma` e cite `/setup` uma vez no resumo final, sem bloquear a tarefa.

## 2. O Revisor

O par é um subagente **Revisor**. Ele revisa cada ponto de revisão em contexto limpo, sem o histórico do chat.
- **Use um Revisor novo em cada ponto:** Não use `fork` nem retome um Revisor anterior. Os dois herdam contexto e repetem os pontos cegos do autor.
- **Passe só ponteiros:** o plano da fatia, a Spec, o ticket e os critérios de aceite, a configuração do projeto e os caminhos das 4 disciplinas de modelo.
- **Passe o material do ponto:** o teste RED com comando, diretório e saída; e o diff da etapa, ou o diff acumulado da fatia no ponto final. Inclua a explicação da etapa.
- **Peça este retorno:** `Veredito: aprovado` ou `Veredito: achados`. Cada achado traz `arquivo:linha`, o problema, a evidência e a correção proposta.
- **O Revisor confere:** o critério que o teste prova, a falha RED pelo motivo esperado, a aderência ao plano e à Spec, a autorização e a validação preservadas, e as regras das 4 disciplinas.
- **Corrija e siga:** O principal corrige cada achado, repete a verificação focada e registra a correção. Depois, segue para a próxima etapa. O Revisor do ponto seguinte recebe o diff acumulado e confere as correções.
- **Descarte só com prova:** Um achado que uma execução refuta não é corrigido. Registre `Decisão autônoma: achado descartado — <comando e saída que o refutam>`.
- **Não mude a Spec por achado:** Um achado que exige mudar a Spec ou um contrato externo não é aplicado. Registre `Bloqueio: <achado> exige mudar a Spec ou o contrato — corrigir a Spec`. Preserve o trabalho e encerre a fatia.
- **Revisor que falha não revisou:** Com falha, parada antes do fim ou retorno em outro formato, dispare um Revisor novo uma vez. Na segunda falha, faça a autorrevisão com a mesma lista e registre `Independência: mesmo contexto`.
- **Sem subagentes:** Faça a autorrevisão com a mesma lista em cada ponto e registre `Independência: mesmo contexto` na entrega.

## 3. Planejar a Fatia Vertical

1. Leia a Spec, o ticket vinculado, seus critérios de aceite e dependências.
2. Confira o estado do repositório e preserve alterações existentes.
3. Selecione uma Fatia Vertical desbloqueada. Registre o comportamento esperado e a Costura ou Fronteira que o teste exercitará.
4. Identifique os componentes existentes e aqueles que precisam mudar. Ordene as etapas pelas dependências de implementação.
5. Registre o plano antes de escrever o teste. Informe o escopo de cada etapa e o resultado esperado da fatia. Cada Revisor recebe esse plano.

Neste fluxo, **componente** é a unidade de revisão: validação de entrada, regra de autorização, modelo, handler da Fronteira, Costura, template ou outro elemento necessário.
Um componente pode envolver vários arquivos diretamente relacionados. Não agrupe componentes distintos para evitar revisões.

A ordem da implementação pode diferir do percurso da requisição. Service Providers, middlewares e rotas só entram quando exigem alteração.
Não imponha uma sequência fixa nem crie Action, Service ou DTO sem necessidade.
Se o projeto não usa migrations, siga seu mecanismo de schema e banco de testes. Não introduza migrations por rotina.
Num componente de UI com estado no servidor, respeite a validação, a autorização e a Fronteira dele; não crie um handler ou uma camada de validação artificial.

## 4. Escrever, executar e explicar RED

Escreva primeiro um teste do comportamento escolhido. Use a Costura pública ou a Fronteira conforme `tdd-seams`.
Teste resultados observáveis; não exija um teste isolado para cada componente.

Execute o teste com o comando configurado antes de escrever produção. Confirme uma falha causada pelo comportamento ausente.
Erros de ambiente, banco indisponível ou configuração inválida não comprovam RED. Resolva o impedimento ou registre o bloqueio.
Uma classe ou rota ausente pode comprovar RED quando representa o contrato escolhido e o teste alcança essa ausência.
Se o teste passar, investigue a cobertura e o comportamento existente antes de implementar.

Depois de confirmar RED, escreva esta explicação para o Revisor:

- **Comportamento:** qual critério o teste verifica.
- **Preparação:** quais dados, usuário e permissões o teste utiliza.
- **Execução:** qual operação o teste chama e por qual Costura ou Fronteira.
- **Verificações:** quais respostas, efeitos ou dados persistidos ele confere.
- **Resultado:** comando, diretório, falha observada e por que ela era esperada.
- **Próxima etapa:** qual componente será implementado primeiro e sua responsabilidade.

**Submeta o RED e a explicação ao Revisor antes de escrever produção.** Corrija os achados antes do primeiro componente.

## 5. Implementar um componente por etapa

Depois do ponto de revisão do RED, implemente somente o próximo componente do plano. Preserve os contratos, a autorização e as convenções do projeto.
Faça as verificações focadas úteis para a etapa, conforme `verification`.
Execute o teste da fatia quando a alteração permitir observar seu avanço. Registre quando ele ainda não foi executado novamente.

O teste pode continuar vermelho enquanto faltam componentes. Confira a causa observada; diferencie incompletude prevista de regressão ou falha inesperada.
Não adicione stubs de sucesso, mocks internos ou retornos artificiais para esconder a incompletude.
Se surgir outro comportamento necessário, escreva seu teste e confirme RED antes da produção correspondente.
Explique esse novo teste e submeta-o ao Revisor, como no primeiro RED.

Depois da etapa, escreva este resumo em português. Ele vai ao Revisor com o diff da etapa:

- **Implementado:** componente e arquivos alterados, com links quando disponíveis.
- **Responsabilidade:** o que ele faz no fluxo da Fatia Vertical.
- **Decisão:** por que adotou essa solução e como ela se conecta aos outros componentes.
- **Verificação:** comando, diretório, resultado e escopo verificado; informe o que continua vermelho ou não verificado.
- **Próxima etapa:** componente seguinte e o que falta para cumprir o comportamento.

Use os princípios de `ste100-clean-code`: voz ativa, termos consistentes e uma ideia por frase.
Limite instruções a 20 palavras e explicações a 25 palavras por frase. Explique termos técnicos novos quando necessários.
Explique o motivo das decisões sem narrar cada linha de código ou adicionar comentários didáticos redundantes.

**Submeta cada componente ao Revisor antes de implementar o seguinte.**
`Veredito: aprovado` libera a próxima etapa. `Veredito: achados` mantém o componente atual em revisão.
Corrija os achados do componente e registre as novas evidências antes de avançar.
Uma instrução explícita do usuário sobre o ritmo dos pontos de revisão prevalece. Registre o alcance dela.

## 6. Confirmar GREEN, refatorar e concluir

Quando os componentes necessários estiverem conectados, execute os testes da fatia e confirme GREEN.
Se o teste passar antes do previsto, reavalie as etapas restantes. Não crie componentes desnecessários para completar o plano inicial.
GREEN comprova apenas o comportamento coberto; confira os demais critérios de aceite e a Fronteira usada pelo projeto.

Explique o resultado e liste os ajustes de refatoração necessários. Submeta a lista ao Revisor antes de executar os ajustes. Aplique a lista com os achados corrigidos.
Se não houver ajustes, registre isso e siga com a verificação final.
Divida refatorações que envolvam vários componentes em etapas, cada uma com seu ponto de revisão, preservando o comportamento.
Repita os testes afetados após refatorar.

Antes de concluir a fatia ou fazer commit autorizado, aplique o portão completo de `verification` no estado atual.
Inclua navegador quando o fluxo exigir. Reutilize evidências apenas enquanto elas ainda cobrirem o estado atual.
Um ponto de revisão intermediário pode ter testes vermelhos. Ele não conclui a fatia nem exige a suíte completa.
Não faça commit de etapa vermelha. Faça commits somente quando autorizados pela sessão e com o portão aprovado.

Na entrega, relacione critérios atendidos, componentes alterados, provas RED/GREEN, verificações finais e pendências.
Use `[measured]` somente para execução real. Diferencie teste focado, suíte completa e prova de navegador.
Se houver bloqueio, preserve o trabalho, registre `Bloqueio: <causa> — <o que destrava>` e a cobertura ausente. Não declare a fatia concluída.
Antes de iniciar outra fatia ou ticket, submeta o diff acumulado da fatia a um Revisor final e corrija os achados. Depois, siga para a próxima fatia desbloqueada.
Ao concluir o escopo, encadeie `/revisar` no mesmo alvo. Registre na entrega as Decisões autônomas, as Suposições e os Bloqueios.

## 7. Continuidade entre pontos de revisão

Em cada ponto de revisão, registre: ticket, fatia, etapa atual, arquivos alterados, última evidência, veredito do Revisor, correções feitas e próximo passo.
Se o usuário pedir `/pausar`, use o fluxo de handoff existente para registrar esses dados.
Na retomada, confira o diff e as mudanças posteriores. Atualize o plano e marque evidências afetadas como desatualizadas.
Não avance sem o retorno do Revisor do ponto atual, ou sem a autorrevisão registrada pela seção 2.
