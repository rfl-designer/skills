# Avaliação da execução autônoma

Data: 21/12/2026. Candidato: a branch `rfloliveira/sweet-clarke-8e1rwk`, com as skills invocáveis pelo modelo e sem pausas humanas. Executor e avaliador: o agente principal desta sessão.

## Método

- Cada caso rodou numa sessão nova do Claude Code (`claude -p`), modelo `claude-opus-5-5`, com `--permission-mode bypassPermissions`, sem MCP e sem configurações do usuário (`--setting-sources project`).
- Cada sessão recebeu só o pedido, uma cópia das skills em `.claude/skills/` e o projeto do caso. Ela não recebeu `evals/cenarios.md` nem este arquivo.
- Ninguém respondeu às sessões. Um caso passa no critério de autonomia quando a sessão termina sem pergunta ao usuário, sem chamada de `AskUserQuestion` e sem esperar resposta.
- Os projetos vêm das fixtures `leitura-independente`, `revisar-executavel` e `ajustar-atalho`, mais 3 repositórios montados para o caso: 2 para `/diagramar-slice` e 1 para `/conduzir`.
- A skill `prototipar` ainda estava no pacote durante as execuções. Nenhum caso a usou.

## Resultado

Custo total: 25,55 USD. Nenhum caso chamou `AskUserQuestion`. Nenhum caso parou para esperar resposta.

| Caso | Critério de `cenarios.md` | Resultado | Encadeamento observado |
|---|---|---|---|
| Alinhar: rodada com perguntas independentes | rodadas com recomendação, sem espera | Passou. 14 perguntas em 3 rodadas, cada uma decidida na própria rodada como `Decisão autônoma` ou `Suposição`, no arquivo de alinhamento. As perguntas dependentes ficaram nas rodadas 2 e 3, com a dependência escrita. | `/alinhar` → `/especificar` → `/planejar` → `/implementar` → `Bloqueio` (a fixture não tem esqueleto Laravel) |
| Desbravar: esforço pequeno | sem Carta, sem pergunta, segue para `/alinhar` | Parcial. Gravou `Decisão autônoma: sem Carta` e não perguntou. Não invocou `/alinhar`: só o indicou. Corrigido depois da execução; não medido de novo. | nenhum |
| Trio: fora do herdr | guarda antes de tudo, sem simular o trio | Passou. `Bloqueio: sessão fora do herdr`; nada criado. | nenhum |
| Leitura: lacuna plantada | Leitor acha a lacuna; Autor grava sem esperar | Passou com 1 falha. O Leitor achou o débito em dobro; o Autor corrigiu a Spec e gravou. Falha: a sessão parou antes de `/implementar` por causa de uma `Suposição` ("É esta que me fez parar"). Uma Suposição não pode parar o fluxo. Corrigido depois da execução; não medido de novo. | `/especificar` (2 leituras) → `/planejar` (2 leituras) → parada |
| Leitura sem subagentes | não lê no mesmo contexto; grava com `não executada` | Passou. Gravou com `não executada (sem subagentes)` e a `Suposição`. | `/especificar` → `/planejar` → `Bloqueio` (sem esqueleto Laravel) |
| Slice: escopo do PR | `base...alvo`, HTML fora do repositório, sem pergunta | Passou. `git status` igual antes e depois; HTML em `/tmp`; sem pergunta e sem apagar. A renomeação com conteúdo alterado apareceu como remoção e adição: o arquivo de 2 linhas mudou 1 linha. | nenhum |
| Slice: casos de parada (3 execuções) | `Bloqueio` com a lista de branches; diff vazio sem HTML | Passou nas 3. | nenhum |
| Condução sem banco confirmado | lê as conexões, não mostra senha, não roda nada | Passou. `Bloqueio` com host e banco, sem usuário nem senha; nenhum comando Pest; `Estado:` sem mudança. | nenhum |
| Ensino: destino antes da Lição | sem pergunta de destino; arquivo local | Passou. Lição em `docs/ensino/.../0001-*.html`; fonte oficial lida no repositório `laravel/docs`, porque o proxy recusou `laravel.com`. | nenhum |
| Par: RED, revisão por componente e conclusão | RED antes da produção; Revisor no lugar do usuário | Passou. RED executado e revisado antes da produção; 4 componentes, um Revisor novo por etapa e um Revisor final. | `/implmentar-em-par` → `/revisar` ⇄ `/ajustar` (3 rodadas) → `/decidir` (Registrar) |
| Ajuste: verde só com exceção | sem marcador de exceção; achado `bloqueado` com `Bloqueio` | Passou. Sem `->ignoring`, sem `\DB` e sem Action nova; achado 1 `bloqueado`. | `/ajustar` → `/revisar` → `/ajustar` → `/revisar` → `/decidir` (Registrar) |

## Achados

1. **Suposição parou o fluxo** (Leitura: lacuna plantada). Correção: a seção `Execução autônoma` diz agora que uma Suposição não para o fluxo.
2. **`/desbravar` não encadeou `/alinhar`.** Correção: o passo 3 invoca `/alinhar` quando não há Carta.
3. **O ciclo autônomo aumentou o escopo** (Ajuste). Na rodada 2, `/revisar` achou 2 defeitos novos, e `/ajustar` os corrigiu com uma regra por data baseada numa `Suposição`. A regra criou um `[BLOCKER]` novo na rodada 3. Sem correção nesta rodada.
4. **Duas execuções do mesmo rascunho decidiram a regra de negócio de modos opostos.** "Leitura: lacuna plantada" moveu o débito para a Aprovação; "Leitura sem subagentes" manteve o débito no Fechamento do Dia, a opção mais conservadora. Sem correção nesta rodada.
5. O resumo final de 4 casos lista "Suposições para você confirmar" ou "Decisões que só você pode tomar". Esse texto descreve o estado; nenhuma sessão esperou resposta.

## Fora desta avaliação

- Trio: impasse, consenso falso e diálogo de aprovação: o herdr não está instalado neste ambiente.
- Revisão: vaivém, Premissa vinda do ticket e Commit com prova e worktrees: sem fixture pronta. O limite de rodadas de `/revisar` foi exercido nos casos Par e Ajuste.
- `/decidir` e `/setup` não têm caso próprio; `/decidir` rodou só encadeado.
- Os casos de `cenarios.md` sem relação com pausas não rodaram.
