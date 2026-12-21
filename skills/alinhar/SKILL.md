---
name: alinhar
description: Conduz entrevista pré-código em rodadas de perguntas numeradas, atualiza o vocabulário no glossário configurado e registra decisões difíceis de reverter em ADRs. Use antes de especificar uma ideia ou mudança nova, quando faltar alinhamento de vocabulário ou de decisões, ou quando o usuário digitar /alinhar.
---

# Alinhar Requisitos e Domínio (`/alinhar`)

## Configuração do projeto
Leia a configuração apontada nas instruções do projeto; sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório. Reutilize-a enquanto não mudar. Use seus caminhos, comandos e escopo. A sessão prevalece. Sem configuração, pergunte só pelas escolhas necessárias ausentes e ofereça `/setup` uma vez, sem bloquear a tarefa.

## 1. Objetivo
Extrair os requisitos reais da funcionalidade através de uma entrevista estruturada em rodadas e alinhar os termos de negócio no glossário configurado antes de escrever código. Registrar em ADR as decisões que um leitor futuro não entenderá sem contexto.

## 2. Regras Inegociáveis
- **Leia o código antes de perguntar:** Se o schema, um modelo, uma Costura ou um componente de UI já responder à dúvida, inspecione os arquivos em silêncio. Nunca pergunte ao humano o que o repositório já informa.
- **Pergunte em rodadas:** Modele a entrevista como uma árvore de decisão. A **Frente da entrevista** é o conjunto das decisões com todos os pré-requisitos já decididos. Faça todas as perguntas da Frente numa só mensagem, numeradas. Depois, espere as respostas antes da rodada seguinte.
- **Adie a pergunta dependente:** Uma pergunta cuja resposta depende de outra pergunta aberta na mesma rodada vai para uma rodada posterior. Nunca adivinhe uma resposta para adiantar uma pergunta.
- **Ofereça sempre uma recomendação:** Em cada pergunta, apresente a opção recomendada segundo as convenções da stack do projeto e da arquitetura `deep-modules`. Escreva a pergunta de modo que "sim" aceite a recomendação.
- **Resolva caminhos de domínio:** Use o glossário e a pasta de ADRs configurados. Sem configuração, use `GLOSSARY.md` na raiz e `docs/adr/`. Esses caminhos são defaults, não diretórios adicionais.
- **Sincronize o vocabulário:** Sempre que surgir um conceito novo ou ambíguo, defina o termo no glossário configurado (ou proponha sua criação no caminho configurado).
- **Investigue o problema antes da solução:** O código pode mostrar que o problema não existe, que ele já tem solução parcial ou que há uma abordagem melhor. Diga isso antes da primeira pergunta, com o caminho do arquivo.
- **Ofereça o ramo de ambição, sem impor:** Quando o pedido é grande, adiado ou tem uma estimativa longa, ofereça o ramo Ambição e Restrições do passo 3. Em pedidos pequenos, não o ofereça.
- **Ofereça ADR só quando os 3 critérios valem:** A decisão é difícil de reverter, surpreende sem contexto e resulta de uma escolha real entre alternativas. Se um critério falta, não crie ADR.

## 3. Processo
1. **Inspeção Silenciosa:** Busque o schema, os modelos, as enumerações, as Costuras e os componentes de UI relacionados ao pedido usando buscas rápidas. Confirme que o problema existe no código. Se ele não existe, ou se o código mostra uma abordagem melhor, diga ao usuário antes da entrevista.
2. **Mapeamento de Lacunas:** Liste mentalmente os pontos cegos nos 5 eixos:
   - **Domínio e Estado:** Quais Enums, transições de estado ou invariantes existem?
   - **Fronteira:** Quais valores o cliente controla e não pode alterar? Onde a entrada é validada?
   - **Autorização:** Qual regra de autorização controla o acesso, e onde o código a chama?
   - **Costura pública:** Qual interface pública já existe, quais dados recebe e quais transações ocorrem? Justifique uma Costura ou um contrato de dados novos só quando necessários.
   - **Efeitos Colaterais:** Há disparo de trabalhos em fila, eventos, notificações ou chamadas externas?
3. **Ciclo de Entrevista em rodadas:** Calcule a Frente da entrevista. Faça todas as perguntas dela numa só mensagem, da pergunta de maior impacto para a de menor impacto. Use este formato:

   ```
   ❓ **P1** - **<título da pergunta>**: <corpo da pergunta, com as opções quando existem>

   ➡️ <sua recomendação>

   ---

   ❓ **P2** - **<título da pergunta>**: <corpo da pergunta>

   ➡️ <sua recomendação>
   ```

   - O usuário pode responder por número (`P1 sim; P2 opção B`). Uma pergunta sem resposta continua aberta e volta na rodada seguinte.
   - Cada resposta muda a árvore: as decisões novas abrem perguntas que dependiam delas. Calcule a Frente de novo e faça a rodada seguinte.
   - Quando uma pergunta precisa de um fato do repositório, busque o fato antes da rodada. Os fatos são seu trabalho; as decisões são do usuário.
   - **Ramo opcional Ambição e Restrições:** Quando o usuário aceita o ramo, faça estas perguntas antes dos 5 eixos. A pergunta 2 usa a resposta da pergunta 1, então ela vai para a rodada seguinte:
     1. Qual é a estimativa atual?
     2. Divida a estimativa por 30. O que precisa ser verdade para entregar nessa data?
     3. Qual restrição ninguém questionou? Procure em verificação, coordenação, aprovações e dependências externas.
   - Registre a resposta como data-alvo de experimento, não como promessa. `/especificar` copia a data-alvo para a seção Sucesso e Encerramento.
4. **Atualização de Glossário e ADRs:**
   - Atualize o glossário configurado com os termos de domínio acordados.
   - Para cada decisão que passa nos 3 critérios, ofereça um ADR na pasta configurada (`docs/adr/NNNN-slug.md` como fallback) com Contexto, Decisão, Alternativas Rejeitadas e Consequências.
   - Se o setup ainda não criou as pastas, crie-as ao gravar o primeiro conteúdo. Crie o glossário configurado apenas quando houver termos para registrar.
5. **Fechamento:** Quando cada ramo da árvore tem uma decisão ou foi recusado, resuma só os pontos decididos, um por linha, com a data-alvo quando houver, e instrua o usuário a rodar `/especificar`.

## 4. Racionalizações Proibidas (Anti-Atalho)
| Desculpa do Agente | Regra Correta |
|---|---|
| "Vou fazer só 1 pergunta por mensagem, por segurança." | **Proibido.** Faça todas as perguntas da Frente da entrevista na mesma rodada. Uma pergunta por vez gasta uma volta para cada decisão independente. |
| "Vou perguntar tudo de uma vez, inclusive o que depende de outra resposta." | **Proibido.** Uma pergunta que depende de outra pergunta aberta vai para a rodada seguinte. |
| "O requisito parece óbvio, já vou gerar a migração e o componente." | **Proibido.** `/alinhar` não escreve código de produção. Conclua a entrevista primeiro. |
| "Vou perguntar ao usuário quais colunas existem na tabela `users`." | **Proibido.** Leia o schema e o modelo diretamente. |
| "O usuário pediu a feature; não preciso conferir se o problema existe." | **Proibido.** Investigue antes de perguntar. O código pode mostrar que o problema não existe. |
| "A data-alvo de 1/30 é uma meta; escrevo como compromisso." | **Proibido.** A data-alvo é experimento. Ela mostra as restrições, não promete a entrega. |
| "Vou criar um ADR para cada decisão da entrevista." | **Proibido.** ADR em excesso esconde as decisões importantes. Aplique os 3 critérios. |

## 5. Prova de Execução (Critério de Saída)
Antes de encerrar `/alinhar`, confirme com rótulo explícito:
- `[measured]` Arquivos de domínio existentes (modelos e schema afetados) lidos e citados por caminho.
- `[measured]` Termos novos adicionados ou verificados no glossário configurado (se aplicável).
- `[measured]` ADRs gravados por caminho, ou a declaração de que nenhuma decisão passou nos 3 critérios.
- `[measured]` A confirmação de que o problema existe no código, com o caminho, ou a declaração de que o problema é novo.
- `[measured]` Data-alvo e restrições registradas no resumo, quando o usuário aceitou o ramo de ambição.
- `[measured]` Cada rodada com só perguntas da Frente da entrevista, numeradas e com recomendação.
- `[measured]` Todos os ramos críticos (Autorização, Fronteira, Costura escolhida e Efeitos Colaterais) respondidos pelo usuário.
