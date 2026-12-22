---
name: desbravar
description: Planeja um esforço grande demais para uma sessão de agente como uma Carta de Tickets de Decisão no rastreador configurado e resolve um ticket por sessão, sem esperar o usuário; escolhe o próximo ticket desbloqueado de maior impacto e decide cada um pela recomendação gravada nele, até o caminho ao Destino ficar claro. Use quando um esforço for grande ou incerto demais para uma sessão de agente, ou quando o usuário digitar /desbravar.
---

# Desbravar um Esforço Grande (`/desbravar`)

## Configuração e autonomia
Leia a configuração do projeto pelo ponteiro das instruções locais ou em `docs/agents/projeto.md`. Sem ela, use os defaults desta skill e cite `/setup` uma vez no resumo final. Uma instrução da sessão prevalece.

Decida sem perguntar, pela opção que o repositório sustenta. Grave cada escolha relevante no artefato da etapa como `Decisão autônoma: <escolha> — <motivo>`. Quando só o usuário conhece o fato, aplique a opção mais conservadora e reversível, grave `Suposição: <fato assumido> — <efeito se estiver errado>` e continue o fluxo. Se nenhuma opção é segura, não execute a ação: encerre com `Bloqueio: <causa> — <o que destrava>`.

## 1. Objetivo
Uma ideia solta é grande demais para uma sessão de agente, e o caminho até o fim ainda não está visível. `/desbravar` encontra esse caminho; ele não constrói o resultado. A skill desenha o caminho como uma **Carta** no rastreador de Tickets configurado. Depois, resolve os **Tickets de Decisão** da Carta, um por sessão, até nenhuma decisão faltar antes da execução.

Use `/alinhar` quando o pedido cabe numa sessão e todas as decisões já têm pergunta precisa. Use `/desbravar` quando o esforço precisa de mais de uma sessão, ou quando há Neblina: decisões que ainda não têm pergunta precisa.

## 2. Termos
- **Destino:** o que o fim da Carta entrega. Por exemplo: uma Spec para `/especificar`, uma decisão travada antes de `/planejar`, ou uma mudança no lugar, como uma migração de estrutura de dados. O Destino fixa o escopo.
- **Carta:** uma issue (ou um arquivo, no rastreador local) com a label `desbravar:carta`. A Carta é um índice, não um depósito. Ela não é o Mapa de Features de `/mapear`.
- **Ticket de Decisão:** uma issue filha da Carta. O corpo tem uma pergunta, do tamanho de uma sessão de agente. A resposta é uma decisão, não uma fatia de código. Cada ticket tem uma label `desbravar:<tipo>`.
- **Recomendação:** a seção `## Recomendação` do corpo do ticket. Ela tem a opção recomendada, o motivo e o fato que a refutaria. Quem cria o ticket escreve a Recomendação.
- **Impacto:** o número de tickets abertos que o ticket bloqueia, direta ou indiretamente.
- **Reivindicar:** atribuir o ticket a quem conduz a Carta. A atribuição é a reivindicação: um ticket aberto e sem responsável está livre.
- **Frente da Carta:** os tickets abertos, sem bloqueio aberto e sem responsável. Um ticket fica desbloqueado quando todos os tickets que o bloqueiam estão fechados.
- **Neblina:** as decisões que você vê chegar, mas não consegue ainda escrever como pergunta precisa. A seção `Ainda não especificado` da Carta guarda a Neblina.

## 3. Regras Inegociáveis
- **Planeje, não execute:** Cada ticket resolve uma decisão. A Carta termina quando nenhuma decisão falta antes da execução. A vontade de fazer o trabalho mostra, em geral, a borda da Carta: é a hora da passagem para a próxima skill do Destino (Modo B, passo 6). Só a seção `Notas` da Carta pode autorizar execução dentro da Carta.
- **Resolva um ticket por sessão:** Nunca resolva mais de um ticket na mesma sessão. Os tickets `pesquisa` são a exceção: subagentes os resolvem em paralelo.
- **Reivindique antes de trabalhar:** No Modo B, a primeira escrita da sessão é a atribuição do ticket. No Modo A, o subagente de um ticket `pesquisa` atribui o ticket antes de trabalhar. Outras sessões podem editar a Carta ao mesmo tempo.
- **Chame pelo nome:** Em todo texto de saída (resumo final, comentários e Carta), cite a Carta e os tickets pelo título, com o link dentro do título. Nunca escreva só `#42, #43, #44`.
- **Guarde cada decisão num só lugar:** A decisão fica no ticket, no comentário de resolução. A Carta só dá o resumo em 1 linha e o link.
- **Use o bloqueio nativo do rastreador:** O bloqueio nativo mostra a Frente na interface do rastreador. Use uma linha `Bloqueado por:` no corpo só quando o rastreador não tem bloqueio nativo.
- **Não desenhe o que você não vê:** Escreva um ticket quando a pergunta já é precisa, mesmo se ela está bloqueada. Quando a pergunta não é precisa, ela fica na Neblina. Não divida a Neblina em pedaços do tamanho de um ticket.
- **Decida pela Recomendação:** Cada ticket nasce com uma Recomendação. A resolução aplica a Recomendação, exceto quando a sessão acha o fato que a refuta: aí aplique a opção que o fato sustenta e cite o fato. Grave a escolha como `Decisão autônoma: <opção> — <motivo>` no comentário de resolução. Não espere o usuário escolher.
- **Não invente regra de negócio:** Uma regra de negócio sem fonte no repositório, nos ADRs ou num ticket `pesquisa` fechado recebe a opção mais conservadora e reversível, gravada como `Suposição: <fato assumido> — <efeito se estiver errado>` no comentário de resolução. Nunca grave uma Suposição como fato.
- **Leia antes de decidir:** Busque os fatos no repositório antes de cada decisão. Um fato técnico fora do repositório vem de um subagente novo, como num ticket `pesquisa`, e o subagente cita a fonte. Sem subagente, aplique a Recomendação e grave o fato que faltou como `Suposição`.

## 4. Tipos de Ticket
Todos os tipos se resolvem sem humano. Nenhum tipo pergunta ao usuário nem espera uma resposta dele.

| Label | Tipo | Como resolver |
|---|---|---|
| `desbravar:pesquisa` | Fato | Um subagente novo lê documentação, APIs de terceiros ou bases de conhecimento e traz o fato de que uma decisão depende. Ele prefere fontes primárias e cita cada fonte. Use quando o conhecimento está fora do repositório. |
| `desbravar:prototipo` | Decisão | Siga a skill de protótipo instalada no ambiente; sem ela, faça um protótipo descartável fora do repositório, com uma pergunta declarada, `prototype` no nome e estado em memória. Use quando a pergunta principal é "como deve ficar" ou "como deve funcionar". Ligue o protótipo ao ticket como ativo. Decida pela Recomendação, a menos que o resultado observado no protótipo a refute. |
| `desbravar:entrevista` | Decisão | O caso padrão. O nome da label fica por compatibilidade: não há entrevista com o usuário. Siga a inspeção, a decisão autônoma, o glossário e os ADRs de `/alinhar`: leia o `SKILL.md` de `alinhar`, instalado ao lado desta skill. O escopo é a pergunta do ticket: os 5 eixos, o Fechamento e o Critério de saída de `/alinhar` não valem. Decida pela Recomendação. No fim, registre a resolução no ticket, não mande para `/especificar`. |
| `desbravar:tarefa` | Ação | Trabalho manual que precisa acontecer antes de uma decisão: criar uma conta para avaliar uma API, dar acesso, mover dados para ver a forma deles. É o único tipo que faz, em vez de decidir. Faça sozinho quando puder. Quando um passo exige algo que só o humano tem (uma conta, uma credencial, um acesso), não espere: comente no ticket `Bloqueio: <causa> — <lista exata de passos que destrava>`, tire a atribuição, deixe o ticket aberto e encerre a sessão. A resolução registra o que foi feito e os fatos que os tickets seguintes usam, como a localização da credencial (nunca o valor), URLs novas e contagens. |

As labels `desbravar:` são as únicas labels da Carta e dos tickets. Nunca use uma label de fila de implementação: os tickets são decisões, não trabalho de implementação.

## 5. A Carta
Grave a Carta no destino de Tickets da configuração. Para as operações de cada rastreador (criar a Carta, ligar o ticket filho, bloquear, consultar a Frente, reivindicar e resolver), leia [references/rastreadores.md](references/rastreadores.md). Sem destino de Tickets na configuração, use o rastreador local e grave `Decisão autônoma: rastreador local — sem destino de Tickets na configuração` em `Notas`.

Corpo da Carta. Ele não lista os tickets abertos: uma consulta ao rastreador os encontra.

```markdown
## Destino

<1 ou 2 linhas: a Spec, a decisão ou a mudança que o fim desta Carta entrega. Cada sessão lê o Destino antes de escolher um ticket.>

## Notas

<domínio; skills que cada sessão deve consultar; preferências fixas deste esforço>

## Decisões até agora

<!-- o índice: 1 linha por ticket fechado; abra o link para o detalhe -->

- [<título do ticket fechado>](link): <resumo da resposta em 1 linha>

## Ainda não especificado

<!-- a Neblina: decisões dentro do escopo que ainda não têm pergunta precisa -->

## Fora de escopo

<!-- trabalho além do Destino; nunca volta para a Carta -->
```

Corpo de cada ticket. A resposta não fica no corpo: ela vai no comentário de resolução. Ligue ao ticket os ativos criados na resolução; não cole o conteúdo deles.

```markdown
## Pergunta

<a decisão ou a investigação que este ticket resolve>

## Recomendação

<a opção recomendada; o motivo, com a evidência; o fato que refutaria a recomendação. Num ticket `pesquisa`, o fato procurado e a fonte primária esperada.>
```

**Neblina ou ticket:** o teste é se você consegue escrever a pergunta com precisão agora, não se você consegue responder agora. A seção `Ainda não especificado` não repete o que já está em `Decisões até agora`, nos tickets abertos ou em `Fora de escopo`.

**Fora de escopo:** o Destino fixa o escopo. O trabalho além do Destino não é Neblina. Quando um ticket existente fica além do Destino, feche-o e escreva 1 linha em `Fora de escopo`, com o resumo, o motivo e o link. Essa linha não vai para `Decisões até agora`, que registra só o caminho percorrido. O trabalho fora de escopo só volta se o Destino muda, e então como um esforço novo.

## 6. Processo
Há dois modos.

### Modo A: Desenhar a Carta (`/desbravar <ideia>`)
1. **Inspeção Silenciosa:** Leia o código, o glossário e os ADRs relacionados à ideia. Confirme que o problema existe. Se o código mostra que o problema não existe, encerre sem Carta e grave `Decisão autônoma: sem Carta — <motivo, com o caminho do arquivo>` no resumo final. Se o código mostra uma abordagem melhor, use essa abordagem no Destino e grave `Decisão autônoma`, com o caminho do arquivo.
2. **Nomeie o Destino:** Derive o Destino da ideia e da inspeção. O Destino vem primeiro, porque ele fixa o escopo. Quando a ideia não nomeia o Destino, use o padrão: uma Spec para `/especificar`. Grave `Decisão autônoma: Destino <destino> — <motivo>` em `Notas`.
3. **Desenhe a Frente:** Percorra o espaço inteiro, em largura, em vez de descer num só ramo. Use os 5 eixos de `/alinhar` como lista de conferência. Encontre as decisões abertas e os primeiros passos possíveis agora. Para cada decisão, escreva a Recomendação. Se não aparece Neblina e o esforço inteiro cabe numa sessão, a Carta não é necessária: não crie a Carta, grave `Decisão autônoma: sem Carta — cabe numa sessão` e invoque `/alinhar` com a ideia e as Recomendações da Frente.
4. **Confira o alvo:** Antes da primeira escrita no rastreador, confira o repositório ou a pasta de destino como a [referência](references/rastreadores.md) manda. Crie as labels `desbravar:` ausentes e grave `Decisão autônoma: labels criadas — a Carta depende delas`. Se o alvo não passa na conferência, siga a referência: rastreador local ou `Bloqueio`.
5. **Crie a Carta:** Preencha `Destino` e `Notas`, deixe `Decisões até agora` vazia e escreva a Neblina em `Ainda não especificado`.
6. **Crie os tickets que você já consegue especificar,** como filhos da Carta, cada um com a Pergunta e a Recomendação. Depois, numa segunda passagem, ligue os bloqueios: uma issue precisa de id antes de outra a citar. Escreva as referências cruzadas nessa passagem, com ids reais. Um marcador como `#<n>` liga a uma issue sem relação.
7. **Dispare as pesquisas:** Para cada ticket `pesquisa` novo, delegue a um subagente novo, sem o histórico do chat. Os subagentes trabalham em paralelo. Cada um atribui o seu ticket, grava os achados como a [referência](references/rastreadores.md#pesquisa) manda, comenta a resolução no ticket e o fecha. Sem subagentes, deixe os tickets `pesquisa` na Frente para sessões futuras.
8. **Pare:** Desenhar a Carta é o trabalho de uma sessão. Ela não resolve nenhum ticket, exceto `pesquisa`. No resumo final, mostre a Carta pelo nome, a Frente pelos títulos e as Decisões autônomas. O próximo passo é `/desbravar <Carta>` numa sessão nova.

### Modo B: Percorrer a Carta (`/desbravar <link ou número da Carta> [ticket]`)
1. **Carregue a Carta:** Leia só o corpo da Carta, não o corpo de cada ticket.
2. **Escolha o ticket:** Use o ticket do argumento, quando existe. Sem argumento, não espere uma escolha: consulte a Frente da Carta e pegue o ticket de maior Impacto. No empate, pegue o primeiro na ordem da Carta. Grave `Decisão autônoma: <título do ticket> — Impacto <n>` no comentário de resolução. **Reivindique-o** antes de qualquer outro trabalho.
   - Pule um ticket cujo último comentário é um `Bloqueio` enquanto a causa continua. Confira a causa antes de pular: se ela sumiu, o ticket entra na escolha.
   - Com a Frente vazia e tickets abertos, não reivindique um ticket de outra pessoa. Encerre com `Bloqueio: Frente vazia — <tickets reivindicados ou bloqueados, por quem e por qual ticket>`.
3. **Resolva pelo tipo:** Leia a label `desbravar:<tipo>`; o corpo não diz o tipo. Abra o corpo de um ticket relacionado ou fechado só quando precisar. Chame as skills que a seção `Notas` cita. Na dúvida, resolva como `entrevista`. Ticket antigo sem Recomendação: escreva a Recomendação no corpo antes de decidir, com a evidência da inspeção.
4. **Registre a resolução:** Comente a resposta no ticket, com as linhas `Decisão autônoma` e `Suposição` da sessão, feche-o e acrescente 1 linha em `Decisões até agora`, com o título, o link e o resumo.
5. **Atualize a Carta:**
   - Crie os tickets novos, cada um com a Recomendação (crie primeiro, ligue depois).
   - Transforme em ticket a Neblina que a resposta deixou precisa, e apague esse trecho de `Ainda não especificado`.
   - Se a resposta mostra que um ticket fica além do Destino, mova-o para `Fora de escopo`.
   - Se a decisão invalida outra parte da Carta, atualize ou feche os tickets afetados, com o motivo.
6. **Fechamento:** No resumo final, mostre o ticket resolvido pelo nome, a Frente nova pelos títulos e as Suposições. Com Frente, o próximo passo é `/desbravar <Carta>` numa sessão nova. Quando não há ticket aberto e a Neblina está vazia, o caminho está claro: feche a Carta, grave `Decisão autônoma: Carta fechada — caminho claro` no último comentário dela e indique a próxima skill pelo Destino: `/especificar` para uma Spec, `/planejar` para uma Spec pronta, ou `/implementar` para uma mudança já planejada.

## 7. Critério de saída
- **Modo A:** a Carta existe com `Destino`, `Notas` e `Ainda não especificado`. Cada ticket tem uma pergunta, a Recomendação, o tipo e os bloqueios com ids reais. Nenhum ticket foi resolvido, exceto `pesquisa`.
- **Modo B:** um ticket está resolvido e fechado, com 1 linha em `Decisões até agora`, ou tem o comentário `Bloqueio`. O resumo final mostra a Frente nova, ou a próxima skill quando o caminho está claro.
