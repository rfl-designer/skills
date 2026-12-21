---
name: decidir
description: Decide o desfecho de uma entrega depois de /revisar (publicar atrás de feature flag, descartar ou registrar a tentativa no Registro de Impossíveis) e grava uma linha nas Métricas de Entrega. Também encerra uma entrega publicada na data da Spec e revisita as tentativas registradas. Use depois de /revisar para decidir o desfecho de uma entrega, na data de encerramento de uma Spec publicada, ou quando o usuário digitar /decidir.
argument-hint: "[encerrar <Spec> | revisitar]"
---

# Decidir o Desfecho (`/decidir`)

## Configuração do projeto
Leia a configuração apontada nas instruções do projeto; sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório. Reutilize-a enquanto não mudar. Use seus caminhos, comandos e escopo. A sessão prevalece. Sem configuração, pergunte só pelas escolhas necessárias ausentes e ofereça `/setup` uma vez, sem bloquear a tarefa.

## 1. Objetivo
Construir código ficou barato. Publicar código ruim continua caro. Esta skill fecha o fluxo com uma decisão explícita para cada entrega: **Publicar**, **Descartar** ou **Registrar**. Ela grava uma linha por entrega nas Métricas de Entrega. A taxa de retrabalho dessas linhas mostra se a verificação acompanha a velocidade.

A skill tem 3 modos:
- **Desfecho** (`/decidir`, sem argumento): depois de `/revisar`, decide o destino da entrega.
- **Encerrar** (`/decidir encerrar <Spec>`): na data de encerramento da Spec, lê a métrica e decide entre manter e remover.
- **Revisitar** (`/decidir revisitar`): lista as tentativas do Registro de Impossíveis com a data de nova tentativa vencida.

## 2. Termos
- **Registro de Impossíveis:** o arquivo da linha `Registro de Impossíveis` da configuração (`IMPOSSIBLE.md` na raiz como fallback). Cada entrada guarda uma tentativa que falhou, para repetir mais tarde com modelos novos.
- **Métricas de Entrega:** o arquivo da linha `Métricas de Entrega` da configuração (`docs/agents/metricas.md` como fallback). Uma linha por entrega.
- **Retrabalho:** as rodadas de `/revisar` ⇄ `/ajustar` e os achados corrigidos de uma entrega. Retrabalho alto mostra checks que faltaram no início do fluxo.

## 3. Regras Inegociáveis
- **O usuário decide:** Recomende um desfecho, com o motivo em 1 frase. Faça só o desfecho que o usuário escolhe.
- **Não faça ação irreversível sem pedido:** Não apague branch, não faça merge, não faça push e não ligue a flag em produção sem o pedido explícito do usuário nesta sessão.
- **Exija a revisão:** O modo Desfecho começa só com o relatório final de `/revisar`: `Veredito: pode entregar.`, ou achados abertos que o usuário aceitou com o motivo. Sem esse relatório, pare e recomende `/revisar`. A exceção é Registrar: uma tentativa que parou antes da revisão também entra no Registro de Impossíveis.
- **Use a Spec como critério:** Leia a seção Sucesso e Encerramento da Spec. Sem essa seção, pergunte a métrica, a flag e a data antes de Publicar. Registre na linha de métrica `critério definido depois da construção`.
- **Publique atrás da flag:** Com mecanismo de feature flag na configuração, confira no diff que o comportamento novo fica atrás da flag, desligada por padrão. Se não fica, não publique: mostre o caminho sem flag e ofereça `/ajustar`. Sem mecanismo, ou com `sem flag` na Spec, publique só com o aviso no PR.
- **Grave uma linha de métrica por desfecho:** Cada desfecho, inclusive Descartar, grava uma linha nas Métricas de Entrega. Uma entrega descartada sem registro esconde o custo real.
- **Remova dados sensíveis:** O Registro de Impossíveis e as métricas não guardam chaves, senhas, tokens, valores de `.env` nem dados pessoais.

## 4. Processo — modo Desfecho
1. **Leitura:** Leia o relatório final de `/revisar` (`Rodada:`, `Veredito:`, `Aceitos:`, `Modelos:`), a Spec, os tickets e o briefing de PR. Conte as fatias e os achados corrigidos em todas as rodadas.
2. **Recomendação:** Apresente os 3 desfechos com a sua recomendação:
   - **Publicar:** a revisão aprovou, e a métrica da Spec pode ser medida.
   - **Descartar:** a entrega funciona, mas o valor não justifica o código, ou a métrica não pode ser medida.
   - **Registrar:** o fluxo não convergiu. Exemplos: a rodada 3 de `/revisar` sem `pode entregar`, uma premissa refutada da Spec ou um check que o modelo atual não passa.
   Faça uma só pergunta: qual desfecho?
3. **Publicar:**
   - Confira a flag no diff, segundo a regra da seção 3.
   - Acrescente ao briefing de PR de `/revisar` a seção **Desfecho**: a flag e o público inicial, a métrica com a fonte e o limite, e a data de encerramento.
   - Com autorização, abra o PR segundo as instruções do projeto. Sem autorização, entregue o briefing pronto para colar.
   - Registre a data de encerramento no tracker configurado, quando ele existe. Diga ao usuário para executar `/decidir encerrar <Spec>` nessa data.
4. **Descartar:**
   - Pergunte o motivo em 1 frase.
   - Com o sim do usuário, apague a branch local e os worktrees deste fluxo. Antes, confira com `git status` que nenhuma mudança fica sem destino.
   - Se o motivo é um limite do modelo ou da verificação, e não do valor, recomende Registrar.
5. **Registrar:** Acrescente uma entrada ao Registro de Impossíveis neste formato. Crie o arquivo com o título `# Registro de Impossíveis` se ele não existe.
   ```markdown
   ## <título curto> — <AAAA-MM-DD>
   - **Spec:** <caminho ou link>
   - **Pedido:** <o objetivo original, em 1 a 3 frases>
   - **Contexto:** <modelos do implementador e dos revisores, skills usadas, commit base e branch>
   - **Check que falhou:** <comando e saída curta, ou o achado de /revisar com a prova>
   - **Por que parou:** <rodada 3 sem convergir, premissa refutada ou outro motivo>
   - **Próxima tentativa:** <data; o padrão é 3 meses depois>
   - **Tentativas:** <AAAA-MM-DD, modelo, resultado>
   ```
   Pergunte se a branch fica para referência ou se sai. Registre a resposta em **Contexto**.
6. **Métrica:** Acrescente 1 linha às Métricas de Entrega. Crie o arquivo com este cabeçalho se ele não existe:
   ```markdown
   # Métricas de Entrega

   | Data | Spec | Fatias | Rodadas | Achados corrigidos | Aceitos | Desfecho | Observação |
   |---|---|---|---|---|---|---|---|
   ```
7. **Leitura das métricas:** Com 10 linhas ou mais, compare a média de `Rodadas` das 5 últimas entregas com a média das 5 anteriores. Mostre também quantas das 10 últimas entregas tiveram `Publicar`. Essa é a vazão real: o código que o time publicou de verdade.
   - Se as rodadas sobem, diga ao usuário que faltam checks no início do fluxo. Procure nos achados das últimas entregas a classe de erro que mais se repete. Recomende o check que a pega antes de `/revisar`: uma `Regra:` via `/ajustar`, um teste de arquitetura ou uma pergunta nova em `/alinhar`.
   - Não reduza o portão para baixar as rodadas.

## 5. Processo — modo Encerrar
1. Leia a seção Sucesso e Encerramento da Spec. Peça ao usuário o valor medido da métrica, ou execute o comando de leitura que a Spec ou a configuração dão. Não invente o valor.
2. Compare o valor com o limite. Recomende:
   - **Manter:** a métrica passou. Ofereça `/planejar` para remover a flag com expand–contract: o código antigo sai, e a flag sai.
   - **Remover:** a métrica falhou. O padrão da Spec é descartar. Ofereça `/planejar` para remover o código novo e a flag.
3. Atualize a linha da entrega nas Métricas de Entrega: escreva o valor medido e a decisão na coluna `Observação`.

## 6. Processo — modo Revisitar
1. Leia o Registro de Impossíveis. Liste as entradas com **Próxima tentativa** igual ou anterior a hoje.
2. Para cada entrada, mostre o Pedido, o Check que falhou e os modelos da última tentativa. Diga se há um modelo mais novo disponível no ambiente.
3. Recomende uma nova tentativa numa sessão nova, a partir de `/alinhar` com o Pedido. Não execute a tentativa nesta skill.
4. Depois de uma nova tentativa, acrescente a linha em **Tentativas**. Com sucesso, mova a entrada para a seção `## Resolvidos` no fim do arquivo. Com falha, defina a próxima data.

## 7. Racionalizações Proibidas (Anti-Atalho)
| Desculpa do Agente | Regra Correta |
|---|---|
| "A revisão aprovou; publico sem perguntar." | **Proibido.** O usuário escolhe o desfecho. Recomende e pergunte. |
| "A Spec não tem métrica; publico e medimos depois." | **Proibido.** Pergunte a métrica, a flag e a data antes. Marque `critério definido depois da construção`. |
| "A flag é detalhe; o código já está bom." | **Proibido.** Sem flag, a reversão exige um deploy novo. Confira a flag no diff, ou publique com o aviso. |
| "A entrega foi descartada; não vale registrar." | **Proibido.** Cada desfecho grava uma linha. O descarte sem registro esconde o custo real. |
| "O modelo não conseguiu; apago tudo e esqueço." | **Proibido.** Um limite do modelo de hoje pode não existir em 3 meses. Registre a tentativa com o check que falhou. |
| "As rodadas subiram; afrouxo o portão para entregar mais rápido." | **Proibido.** Acelere só na velocidade que a verificação acompanha. Acrescente o check que falta. |
| "A métrica deve ter passado; mantenho a feature." | **Proibido.** Leia o valor medido. Sem valor, a decisão espera. |

## 8. Prova de Execução (Critério de Saída)
- `[measured]` Relatório final de `/revisar` lido e citado (rodada e veredito), ou o motivo da exceção de Registrar.
- `[measured]` Desfecho escolhido pelo usuário nesta sessão.
- `[measured]` Em Publicar: a flag conferida no diff, ou o aviso `sem flag`; seção Desfecho no briefing de PR.
- `[measured]` Em Registrar: entrada completa no Registro de Impossíveis, com o caminho do arquivo.
- `[measured]` Linha nova nas Métricas de Entrega, com o caminho do arquivo.
- `[measured]` Nenhuma branch apagada, merge, push ou flag ligada sem o pedido explícito do usuário.
