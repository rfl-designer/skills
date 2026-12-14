---
name: alinhar
description: Conduz entrevista pré-código (1 pergunta por vez), atualiza o vocabulário no glossário configurado e registra decisões difíceis de reverter em ADRs. Use quando o usuário digitar /alinhar.
disable-model-invocation: true
---

# Alinhar Requisitos e Domínio (`/alinhar`)

## Configuração do projeto
Leia a configuração apontada nas instruções do projeto; sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório. Reutilize-a enquanto não mudar. Use seus caminhos, comandos e escopo. A sessão prevalece. Sem configuração, pergunte só pelas escolhas necessárias ausentes e ofereça `/setup` uma vez, sem bloquear a tarefa.

## 1. Objetivo
Extrair os requisitos reais da funcionalidade através de uma entrevista estruturada (uma pergunta por vez) e alinhar os termos de negócio no glossário configurado antes de escrever código. Registrar em ADR as decisões que um leitor futuro não entenderá sem contexto.

## 2. Regras Inegociáveis
- **Leia o código antes de perguntar:** Se o schema, um modelo, uma Costura ou um componente de UI já responder à dúvida, inspecione os arquivos em silêncio. Nunca pergunte ao humano o que o repositório já informa.
- **Faça apenas uma pergunta por mensagem:** Percorra a árvore de decisão um ramo por vez.
- **Ofereça sempre uma recomendação:** Em cada pergunta, apresente a opção recomendada segundo as convenções da stack do projeto e da arquitetura `deep-modules`.
- **Resolva caminhos de domínio:** Use o glossário e a pasta de ADRs configurados. `GLOSSARY.md` e `docs/adr/` abaixo são defaults, não diretórios adicionais.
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
   - **Costura pública:** Qual interface pública já existe, quais dados recebe e quais transações ocorrem? Justifique nova Action/DTO apenas quando necessários.
   - **Efeitos Colaterais:** Há disparo de Jobs, Events, notificações ou chamadas externas?
3. **Ciclo de Entrevista (1 por vez):** Faça a pergunta de maior impacto primeiro, incluindo sua recomendação técnica.
   - **Ramo opcional Ambição e Restrições:** Quando o usuário aceita o ramo, faça estas perguntas antes dos 5 eixos, 1 por vez:
     1. Qual é a estimativa atual?
     2. Divida a estimativa por 30. O que precisa ser verdade para entregar nessa data?
     3. Qual restrição ninguém questionou? Procure em verificação, coordenação, aprovações e dependências externas.
   - Registre a resposta como data-alvo de experimento, não como promessa. `/especificar` copia a data-alvo para a seção Sucesso e Encerramento.
4. **Atualização de Glossário e ADRs:**
   - Atualize o glossário configurado com os termos de domínio acordados.
   - Para cada decisão que passa nos 3 critérios, ofereça um ADR na pasta configurada (`docs/adr/NNNN-slug.md` como fallback) com Contexto, Decisão, Alternativas Rejeitadas e Consequências.
   - Se o setup ainda não criou as pastas, crie-as ao gravar o primeiro conteúdo. Crie o glossário configurado apenas quando houver termos para registrar.
5. **Fechamento:** Quando cada ramo da árvore tem uma decisão ou foi recusado, resuma os pontos decididos em até 10 linhas, com a data-alvo quando houver, e instrua o usuário a rodar `/especificar`.

## 4. Racionalizações Proibidas (Anti-Atalho)
| Desculpa do Agente | Regra Correta |
|---|---|
| "Vou fazer 5 perguntas de uma vez para economizar tempo." | **Proibido.** Faça apenas 1 pergunta por vez para não sobrecarregar a decisão. |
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
- `[measured]` Todos os ramos críticos (Autorização, Fronteira, Costura escolhida e Efeitos Colaterais) respondidos pelo usuário.
