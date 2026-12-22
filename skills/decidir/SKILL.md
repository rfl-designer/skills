---
name: decidir
description: Decide por regra objetiva o desfecho de uma entrega depois de /revisar (publicar atrás de feature flag, descartar ou registrar a tentativa no Registro de Impossíveis), a partir do Veredito, dos portões e dos critérios da Spec, e grava uma linha nas Métricas de Entrega. Também encerra uma entrega publicada na data da Spec e revisita as tentativas registradas. Use depois de /revisar para decidir o desfecho de uma entrega, na data de encerramento de uma Spec publicada, ou quando o usuário digitar /decidir.
argument-hint: "[encerrar <Spec> | revisitar]"
---

# Decidir o Desfecho (`/decidir`)

## Configuração e autonomia
Leia a configuração do projeto pelo ponteiro das instruções locais ou em `docs/agents/projeto.md`. Sem ela, use os defaults desta skill e cite `/setup` uma vez no resumo final. Uma instrução da sessão prevalece.

Decida sem perguntar, pela opção que o repositório sustenta. Grave cada escolha relevante no artefato da etapa como `Decisão autônoma: <escolha> — <motivo>`. Quando só o usuário conhece o fato, aplique a opção mais conservadora e reversível, grave `Suposição: <fato assumido> — <efeito se estiver errado>` e continue o fluxo. Se nenhuma opção é segura, não execute a ação: encerre com `Bloqueio: <causa> — <o que destrava>`.

## 1. Objetivo
Construir código ficou barato. Publicar código ruim continua caro. Esta skill fecha o fluxo com uma decisão explícita e objetiva para cada entrega: **Publicar**, **Descartar** ou **Registrar**. Ela grava uma linha por entrega nas Métricas de Entrega. A taxa de retrabalho dessas linhas mostra se a verificação acompanha a velocidade.

A skill tem 3 modos:
- **Desfecho** (`/decidir`, sem argumento): depois de `/revisar`, decide o destino da entrega.
- **Encerrar** (`/decidir encerrar <Spec>`): na data de encerramento da Spec, lê a métrica e decide entre manter e remover.
- **Revisitar** (`/decidir revisitar`): lista as tentativas do Registro de Impossíveis com a data de nova tentativa vencida.

## 2. Termos
- **Registro de Impossíveis:** o arquivo da linha `Registro de Impossíveis` da configuração (`IMPOSSIBLE.md` na raiz como fallback). Cada entrada guarda uma tentativa que falhou, para repetir mais tarde com modelos novos.
- **Métricas de Entrega:** o arquivo da linha `Métricas de Entrega` da configuração (`docs/agents/metricas.md` como fallback). Uma linha por entrega.
- **Retrabalho:** as rodadas de `/revisar` ⇄ `/ajustar` e os achados corrigidos de uma entrega. Retrabalho alto mostra checks que faltaram no início do fluxo.

## 3. Regras Inegociáveis
- **Decida pela regra de desfecho:** Aplique a primeira linha da tabela da seção 4 que a evidência satisfaz. Grave `Decisão autônoma: <desfecho> — <linha da regra e evidência>` no relatório e na coluna `Observação` da métrica. Não escolha pelo gosto e não espere uma escolha externa.
- **Não faça ação irreversível sem pedido:** Não apague branch nem worktree, não faça merge, não faça push e não ligue a flag em produção sem o pedido explícito do usuário nesta sessão. Sem esse pedido, mantenha a branch e entregue o resto do desfecho.
- **Exija a revisão:** O modo Desfecho começa só com uma **revisão fechada**: `Veredito: pode entregar.`; ou a rodada 2 de `/revisar` com o relatório de `/ajustar` em que cada achado do veredito está `corrigido` ou `não reproduz`. Um achado em `Aceitos:`, com o motivo, não reabre a revisão. Sem relatório de `/revisar`, encerre com `Bloqueio: sem relatório de /revisar — uma rodada de /revisar destrava`. A exceção é Registrar: uma tentativa que parou antes da revisão também entra no Registro de Impossíveis.
- **Use a Spec como critério:** Leia a seção Sucesso e Encerramento da Spec. Sem essa seção, derive a métrica dos critérios de aceite da Spec, use uma flag nova desligada com o nome da Spec e a data de encerramento 30 dias depois de hoje. Grave cada valor como `Suposição: <valor> — <efeito se estiver errado>` e registre na linha de métrica `critério definido depois da construção`.
- **Publique atrás da flag:** Com mecanismo de feature flag na configuração, confira no diff que o comportamento novo fica atrás da flag, desligada por padrão. Se não fica, não publique: encerre com `Bloqueio: comportamento novo sem flag em <arquivo:linha> — /ajustar com esse caminho destrava`. Sem mecanismo, ou com `sem flag` na Spec, publique só com o aviso no PR.
- **Grave uma linha de métrica por desfecho:** Cada desfecho, inclusive Descartar, grava uma linha nas Métricas de Entrega. Uma entrega descartada sem registro esconde o custo real.
- **Remova dados sensíveis:** O Registro de Impossíveis e as métricas não guardam chaves, senhas, tokens, valores de `.env` nem dados pessoais.

## 4. Processo — modo Desfecho
1. **Leitura:** Leia o último relatório de `/revisar` (`Rodada:`, `Alcance:`, `Veredito:`, `Aceitos:`, `Modelos:`), o relatório de `/ajustar` posterior a ele, quando há, a Spec, os tickets e o briefing de PR. Conte as fatias e os achados corrigidos em todas as rodadas.
2. **Regra de desfecho:** Leia também o último portão completo de `verification` no estado final. Aplique a primeira linha que a evidência satisfaz:

   | Evidência | Desfecho |
   |---|---|
   | Achado do veredito ainda `bloqueado` ou aberto depois do `/ajustar` da rodada 2; ou uma premissa da Spec refutada com prova; ou um portão vermelho que esse `/ajustar` não resolveu; ou uma tentativa que parou antes da revisão por limite do modelo ou da verificação | **Registrar** |
   | `Veredito: corrija ...` sem o `/ajustar` correspondente, ou `/ajustar` da rodada 1 sem a rodada 2 | Nenhum desfecho. Encerre com `Bloqueio: achados abertos <números> na rodada <N> — <a etapa que falta> destrava`. |
   | Revisão fechada, portão completo verde, e nenhuma fonte capaz de medir a métrica da Spec (nem comando, nem painel, nem evento na Spec ou na configuração) | **Descartar** |
   | Revisão fechada, portão completo verde, e métrica com fonte e limite | **Publicar** |
   | Portão completo ausente ou com etapa vermelha, sem as condições de Registrar | Nenhum desfecho. Encerre com `Bloqueio: portão completo <ausente ou vermelho na etapa X> — o portão verde no estado final destrava`. |

   Uma etapa `não verificado` do portão, com o motivo, não o torna vermelho. Cite-a na `Observação`.
3. **Publicar:**
   - Confira a flag no diff, segundo a regra da seção 3.
   - Atualize o briefing de PR de `/revisar` com as correções que `/ajustar` fez depois dele. Acrescente a seção **Desfecho**: a flag e o público inicial, a métrica com a fonte e o limite, e a data de encerramento.
   - Com autorização, abra o PR segundo as instruções do projeto. Sem autorização, entregue o briefing pronto para colar.
   - Registre a data de encerramento no tracker configurado, quando ele existe. Escreva no resumo final `Próximo: /decidir encerrar <Spec> em <data>`.
4. **Descartar:**
   - Escreva o motivo em 1 frase, a partir da linha da regra que decidiu.
   - Mantenha a branch local e os worktrees deste fluxo. Confira com `git status` que nenhuma mudança fica sem destino. Grave `Decisão autônoma: branch <nome> mantida — apagar exige pedido explícito` na `Observação`. Apague só com o pedido explícito do usuário nesta sessão.
   - Se o motivo é um limite do modelo ou da verificação, e não do valor, aplique Registrar.
5. **Registrar:** Acrescente uma entrada ao Registro de Impossíveis neste formato. Crie o arquivo com o título `# Registro de Impossíveis` se ele não existe.
   ```markdown
   ## <título curto> — <AAAA-MM-DD>
   - **Spec:** <caminho ou link>
   - **Pedido:** <o objetivo original, em 1 a 3 frases>
   - **Contexto:** <modelos do implementador e dos revisores, skills usadas, commit base e branch>
   - **Check que falhou:** <comando e saída curta, ou o achado de /revisar com a prova>
   - **Por que parou:** <achado sem correção na rodada 2, premissa refutada ou outro motivo>
   - **Próxima tentativa:** <data; o padrão é 3 meses depois>
   - **Tentativas:** <AAAA-MM-DD, modelo, resultado>
   ```
   A branch fica para referência. Escreva `branch <nome> mantida para referência` em **Contexto**. Apague-a só com o pedido explícito do usuário nesta sessão.
6. **Métrica:** Acrescente 1 linha às Métricas de Entrega. Crie o arquivo com este cabeçalho se ele não existe:
   ```markdown
   # Métricas de Entrega

   | Data | Spec | Fatias | Rodadas | Achados corrigidos | Aceitos | Desfecho | Observação |
   |---|---|---|---|---|---|---|---|
   ```
7. **Leitura das métricas:** Com 10 linhas ou mais, compare a média de `Rodadas` das 5 últimas entregas com a média das 5 anteriores. Mostre também quantas das 10 últimas entregas tiveram `Publicar`. Essa é a vazão real: o código que o time publicou de verdade.
   - Se as rodadas sobem, escreva no resumo final que faltam checks no início do fluxo. Procure nos achados das últimas entregas a classe de erro que mais se repete. Recomende o check que a pega antes de `/revisar`: uma `Regra:` via `/ajustar`, um teste de arquitetura ou uma pergunta nova em `/alinhar`.
   - Não reduza o portão para baixar as rodadas.

## 5. Processo — modo Encerrar
1. Leia a seção Sucesso e Encerramento da Spec. Execute o comando de leitura que a Spec ou a configuração dão, ou use o valor medido que a sessão fornece. Não invente o valor. Sem comando e sem valor, encerre com `Bloqueio: métrica sem valor medido — um comando de leitura na Spec ou na configuração destrava`.
2. Compare o valor com o limite. Decida:
   - **Manter:** a métrica passou. Escreva como próximo passo `/planejar` para remover a flag com expand–contract: o código antigo sai, e a flag sai.
   - **Remover:** a métrica falhou. O padrão da Spec é descartar. Escreva como próximo passo `/planejar` para remover o código novo e a flag.
   Grave `Decisão autônoma: <Manter ou Remover> — <valor> contra <limite>`.
3. Atualize a linha da entrega nas Métricas de Entrega: escreva o valor medido e a decisão na coluna `Observação`.

## 6. Processo — modo Revisitar
1. Leia o Registro de Impossíveis. Liste as entradas com **Próxima tentativa** igual ou anterior a hoje.
2. Para cada entrada, mostre o Pedido, o Check que falhou e os modelos da última tentativa. Diga se há um modelo mais novo disponível no ambiente.
3. Recomende uma nova tentativa numa sessão nova, a partir de `/alinhar` com o Pedido. Não execute a tentativa nesta skill.
4. Depois de uma nova tentativa, acrescente a linha em **Tentativas**. Com sucesso, mova a entrada para a seção `## Resolvidos` no fim do arquivo. Com falha, defina a próxima data.

## 7. Critério de saída
A entrega tem um só desfecho, com a linha da tabela que decidiu e a evidência, ou termina com `Bloqueio:`. As Métricas de Entrega têm 1 linha nova. Nenhuma branch foi apagada e nenhum merge, push ou flag aconteceu sem o pedido explícito do usuário.
