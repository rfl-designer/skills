---
name: alinhar
description: Conduz uma auto-entrevista pré-código em rodadas de perguntas numeradas, decide cada pergunta pela recomendação e grava as rodadas num arquivo de alinhamento. Atualiza o vocabulário no glossário configurado e registra decisões difíceis de reverter em ADRs. Use antes de especificar uma ideia ou mudança nova, quando faltar alinhamento de vocabulário ou de decisões, ou quando o usuário digitar /alinhar.
---

# Alinhar Requisitos e Domínio (`/alinhar`)

## Configuração e autonomia
Leia a configuração do projeto pelo ponteiro das instruções locais ou em `docs/agents/projeto.md`. Sem ela, use os defaults desta skill e cite `/setup` uma vez no resumo final. Uma instrução da sessão prevalece.

Decida sem perguntar, pela opção que o repositório sustenta. Grave cada escolha relevante no artefato da etapa como `Decisão autônoma: <escolha> — <motivo>`. Quando só o usuário conhece o fato, aplique a opção mais conservadora e reversível, grave `Suposição: <fato assumido> — <efeito se estiver errado>` e continue o fluxo. Se nenhuma opção é segura, não execute a ação: encerre com `Bloqueio: <causa> — <o que destrava>`.

## 1. Objetivo
Extrair os requisitos reais da funcionalidade através de uma auto-entrevista estruturada em rodadas e alinhar os termos de negócio no glossário configurado antes de escrever código. Gravar cada pergunta e cada decisão no arquivo de alinhamento, que `/especificar` lê. Registrar em ADR as decisões que um leitor futuro não entenderá sem contexto. `/alinhar` não escreve código de produção.

## 2. Regras Inegociáveis
- **Leia o código antes de decidir:** Se o schema, um modelo, uma Costura ou um componente de UI já responder à dúvida, inspecione os arquivos em silêncio. Uma decisão que o repositório informa cita o caminho do arquivo.
- **Decida em rodadas:** Modele a entrevista como uma árvore de decisão. A **Frente da entrevista** é o conjunto das decisões com todos os pré-requisitos já decididos. Escreva todas as perguntas da Frente numa só rodada, numeradas, e decida cada uma antes da rodada seguinte.
- **Adie a pergunta dependente:** Uma pergunta cuja resposta depende de outra pergunta aberta na mesma rodada vai para uma rodada posterior. Nunca decida uma pergunta antes dos pré-requisitos dela.
- **Decida pela recomendação:** Em cada pergunta, escreva a opção recomendada segundo as convenções da stack do projeto e da arquitetura `deep-modules`. Aplique a recomendação. Grave-a como `Decisão autônoma` quando os fatos do repositório a sustentam. Grave-a como `Suposição` quando ela depende de um fato que só o usuário conhece (regra de negócio, convenção da equipe ou fato fora do repositório); nesse caso, escolha a opção mais conservadora e reversível.
- **Grave o arquivo de alinhamento:** Grave as rodadas em `<pasta de Specs>/<slug>-alinhamento.md` quando o destino de Specs configurado é uma pasta local. Nos outros casos, use `docs/specs/<slug>-alinhamento.md`. O `<slug>` é o nome curto da funcionalidade.
- **Resolva caminhos de domínio:** Use o glossário e a pasta de ADRs configurados. Sem configuração, use `GLOSSARY.md` na raiz e `docs/adr/`. Esses caminhos são defaults, não diretórios adicionais.
- **Sincronize o vocabulário:** Sempre que surgir um conceito novo ou ambíguo, defina o termo no glossário configurado (crie o arquivo no caminho configurado, se ele não existe).
- **Investigue o problema antes da solução:** O código pode mostrar que o problema não existe, que ele já tem solução parcial ou que há uma abordagem melhor. Escreva isso no topo do arquivo de alinhamento antes da primeira rodada, com o caminho do arquivo.
- **Aplique o ramo de ambição só em pedido grande:** Quando o pedido é grande, adiado ou tem uma estimativa longa, aplique o ramo Ambição e Restrições do passo 3. Em pedidos pequenos, não o aplique.
- **Grave ADR só quando os 3 critérios valem:** A decisão é difícil de reverter, surpreende sem contexto e resulta de uma escolha real entre alternativas. Se um critério falta, não crie ADR.

## 3. Processo
1. **Inspeção Silenciosa:** Busque o schema, os modelos, as enumerações, as Costuras e os componentes de UI relacionados ao pedido usando buscas rápidas. Verifique que o problema existe no código. Escreva o resultado no topo do arquivo de alinhamento, com o caminho:
   - O problema existe: siga para o passo 2.
   - O código tem solução parcial ou uma abordagem melhor: grave `Decisão autônoma: <reusar a solução ou adotar a abordagem> — <caminho e motivo>` e siga.
   - O problema não existe: encerre com `Bloqueio: o problema não existe no código (<caminho>) — um pedido que descreva um comportamento ausente`. Não invoque `/especificar`.
2. **Mapeamento de Lacunas:** Liste mentalmente os pontos cegos nos 5 eixos:
   - **Domínio e Estado:** Quais Enums, transições de estado ou invariantes existem?
   - **Fronteira:** Quais valores o cliente controla e não pode alterar? Onde a entrada é validada?
   - **Autorização:** Qual regra de autorização controla o acesso, e onde o código a chama?
   - **Costura pública:** Qual interface pública já existe, quais dados recebe e quais transações ocorrem? Justifique uma Costura ou um contrato de dados novos só quando necessários.
   - **Efeitos Colaterais:** Há disparo de trabalhos em fila, eventos, notificações ou chamadas externas?
3. **Ciclo de Auto-entrevista em rodadas:** Calcule a Frente da entrevista. Escreva todas as perguntas dela numa só rodada, da pergunta de maior impacto para a de menor impacto. Decida cada uma e grave a rodada no arquivo de alinhamento neste formato:

   ```
   ## Rodada <N>

   ❓ **P1** - **<título da pergunta>**: <corpo da pergunta, com as opções quando existem>

   ➡️ <sua recomendação>

   ✅ Decisão autônoma: <escolha> — <motivo, com o caminho do arquivo quando há>

   ---

   ❓ **P2** - **<título da pergunta>**: <corpo da pergunta>

   ➡️ <sua recomendação>

   ✅ Suposição: <fato assumido> — <efeito se estiver errado>
   ```

   - Toda pergunta da Frente recebe uma linha `Decisão autônoma` ou `Suposição` na mesma rodada. Nenhuma pergunta da Frente fica aberta.
   - Cada decisão muda a árvore: as decisões novas abrem perguntas que dependiam delas. Calcule a Frente de novo e faça a rodada seguinte.
   - Quando uma pergunta precisa de um fato do repositório, busque o fato antes de decidir. Os fatos do repositório vêm primeiro; a `Suposição` cobre só o que o repositório não informa.
   - **Ramo Ambição e Restrições:** Quando o pedido é grande, adiado ou tem uma estimativa longa, decida estas perguntas antes dos 5 eixos. A pergunta 2 usa a resposta da pergunta 1, então ela vai para a rodada seguinte:
     1. Qual é a estimativa atual? Estime pelo tamanho do código afetado e grave a estimativa como `Suposição`.
     2. Divida a estimativa por 30. O que precisa ser verdade para entregar nessa data?
     3. Qual restrição ninguém questionou? Procure em verificação, coordenação, aprovações e dependências externas.
   - Registre a resposta como data-alvo de experimento, não como promessa. `/especificar` copia a data-alvo para a seção Sucesso e Encerramento.
4. **Atualização de Glossário e ADRs:**
   - Atualize o glossário configurado com os termos de domínio decididos.
   - Para cada decisão que passa nos 3 critérios, grave um ADR na pasta configurada (`docs/adr/NNNN-slug.md` como fallback) com Contexto, Decisão, Alternativas Rejeitadas e Consequências. Cite o ADR na rodada da decisão.
   - Se o setup ainda não criou as pastas, crie-as ao gravar o primeiro conteúdo. Crie o glossário configurado apenas quando houver termos para registrar.
5. **Fechamento:** Quando cada ramo da árvore tem uma `Decisão autônoma` ou uma `Suposição`, escreva no fim do arquivo de alinhamento um resumo dos pontos decididos, um por linha, com a data-alvo quando houver, e a lista de todas as Suposições. Depois, invoque `/especificar` com o caminho do arquivo de alinhamento.

## 4. Critério de saída
Cada ramo da árvore tem uma `Decisão autônoma` ou uma `Suposição` no arquivo de alinhamento, inclusive Autorização, Fronteira, Costura e Efeitos Colaterais. O topo do arquivo cita a prova de que o problema existe, ou diz que ele é novo. `/especificar` recebeu o caminho do arquivo, ou a etapa terminou com `Bloqueio:`.
