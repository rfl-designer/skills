---
name: especificar
description: Sintetiza o alinhamento em uma Especificação (Spec) com Fronteiras e contratos nas Costuras existentes ou propostas, usando o destino configurado ou o Markdown local como padrão. Antes de gravar, um Leitor novo lê o rascunho. Use depois do alinhamento para gravar a Spec, ou quando o usuário digitar /especificar.
---

# Especificar Funcionalidade e Fronteiras (`/especificar`)

## Configuração do projeto
Leia a configuração apontada nas instruções do projeto; sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório. Reutilize-a enquanto não mudar. Use seus caminhos, comandos e escopo. A sessão prevalece. Sem configuração, use os defaults desta skill, registre cada um como `Decisão autônoma` e cite `/setup` uma vez no resumo final, sem bloquear a tarefa.

## Execução autônoma
Esta skill roda sem humano presente. Não pare para perguntar nem para esperar aprovação.
- **Decida pela recomendação:** Onde uma escolha caberia ao usuário, aplique a opção recomendada pelas convenções do projeto, por `deep-modules` e pelos defaults desta skill. Grave cada escolha como `Decisão autônoma: <escolha> — <motivo>` no artefato da etapa (Spec, ticket, relatório, nota ou resumo final).
- **Marque a incerteza:** Quando a escolha depende de um fato que só o usuário conhece (regra de negócio, convenção da equipe ou fato fora do repositório), aplique a opção mais conservadora e reversível e grave-a como `Suposição: <fato assumido> — <efeito se estiver errado>`. O resumo final lista todas as Suposições. Uma Suposição não para o fluxo: continue e encadeie a etapa seguinte.
- **Pare só por bloqueio:** Quando nenhuma opção é segura (falta uma credencial, uma guarda falha, ou a ação apaga dados ou publica fora do fluxo acordado), não execute a ação e não pergunte. Encerre a etapa com `Bloqueio: <causa> — <o que destrava>`.
- **A sessão prevalece:** Uma instrução explícita do usuário substitui a decisão autônoma correspondente.

## 1. Objetivo
Congelar as decisões de produto e os contratos técnicos (Fronteira, dados de entrada e Costura pública) em uma Especificação concisa antes de planejar os tickets.

## 2. Regras Inegociáveis
- **Carregue a disciplina `deep-modules`:** Descreva o módulo, a Costura e os dados que ela recebe e devolve. Não escreva a implementação interna.
- **Não ponha caminhos de arquivo nem código na Spec:** Caminhos e trechos de código ficam desatualizados rápido. Descreva contratos em prosa e listas. Exceção: um formato de tipo, Enum ou máquina de estados que veio de um protótipo e é mais preciso que prosa. Marque a origem.
- **Escolha as Costuras pela recomendação:** Prefira Costuras que já existem. Escolha a Costura mais alta possível e o menor número de Costuras. Grave a escolha na seção 4 como `Decisão autônoma: <Costura> — <motivo>`.
- **Use os termos do glossário configurado (`GLOSSARY.md` como fallback):** Nomes de classes, métodos, tabelas e propriedades devem refletir o glossário do projeto.
- **Use o destino acordado:** Leia o destino de Specs da sessão ou da configuração; a sessão prevalece. Sem destino registrado, ou com destinos em conflito na configuração, use o Markdown local do passo 4. Não troque de destino por falha de acesso; encerre com `Bloqueio:`.
- **Declare o que fica fora de escopo:** Toda Spec deve listar explicitamente o que não será feito nesta entrega.
- **Torne explícita a máquina de estados:** Quando o módulo tem estado (status, etapa, ciclo de vida), responda às 6 perguntas da seção 4 em lista. Uma máquina de estados implícita esconde a transição dupla e a transição sem guarda.
- **Defina o sucesso antes de construir:** Toda Spec tem a métrica de sucesso, a feature flag e a data de encerramento. Sem esses dados, `/decidir` não tem como escolher entre publicar e descartar.
- **Passe o rascunho por um Leitor novo antes de gravar:** O implementador lê a Spec sem o histórico do chat. Aplique `leitura-independente` no modo Spec: um subagente novo lê o rascunho nas mesmas condições.

## 3. Processo
1. **Revisão de Contexto:** Leia o arquivo de alinhamento de `/alinhar` (o caminho recebido; sem caminho, `<pasta de Specs>/<slug>-alinhamento.md` ou `docs/specs/<slug>-alinhamento.md`) e os arquivos-alvo do projeto. Copie para a Spec cada `Suposição` que afeta o contrato. Sem arquivo de alinhamento, use o pedido original e grave `Suposição: o pedido original basta como alinhamento — decisões de Fronteira e de autorização podem divergir da intenção`.
2. **Redação da Spec (Padrão ASD-STE100):** Monte a estrutura contendo:
   - **1. Problema e Comportamento Observável** (máximo 4 frases).
   - **2. Vocabulário de Domínio** (enumerações e termos do glossário configurado).
   - **3. Fronteira do Sistema:** O ponto de entrada (handler HTTP, componente de UI, comando ou job), a validação da entrada, cada valor que o cliente controla e não pode alterar, e a regra de autorização.
   - **4. Módulo Profundo e Costura (Seam):** Costura pública existente ou proposta, dados de entrada, retorno e invariantes. Justifique Costura ou contrato de dados novos, ou o uso de CRUD simples na Fronteira. Escreva em lista, não em código.
     - **Máquina de estados, quando há estado:** responda às 6 perguntas, em lista. Dê a cada item um id curto e estável, sem espaços (ex.: `pago-ate-total`). O id vira a parte do modelo e a linha do registro de propriedades de `verification`:
       1. **Estado:** os valores possíveis e onde ficam gravados.
       2. **Transições:** cada mudança permitida, com o evento que a dispara.
       3. **Pré-condições:** o que deve ser verdade antes de cada transição.
       4. **Pós-condições:** o que é verdade depois de cada transição.
       5. **Invariantes:** o que é sempre verdade, em qualquer estado.
       6. **Liveness:** o estado final que o fluxo sempre alcança, e o que acontece quando um passo nunca chega (timeout, nova tentativa).
       - Em cada transição com um valor, liste os valores que o modelo tenta: zero, um negativo, uma fração e um valor acima de cada limite. Diga o que a Costura faz com cada um.
       - Diga como a Costura recusa um passo proibido: exceção, ou o estado igual.
     - Quando 2 processos podem disparar a mesma transição (job, webhook, nova tentativa, duplo clique), aplique a skill `investigar-maquinas-de-estado`, se ela está instalada. Ela modela a máquina em TLA+ e procura contraexemplos antes do código. Copie cada contraexemplo para o Plano de Testes. Sem a skill, registre a transição concorrente no Plano de Testes como teste de 2 execuções.
   - **5. Plano de Testes na Costura:** Cenários testados na Costura escolhida e na Fronteira; navegador quando houver comportamento de UI.
   - **6. Fora de Escopo:** Itens excluídos desta entrega.
   - **7. Sucesso e Encerramento:**
     - **Métrica:** o valor observável que prova o sucesso, a fonte que o mede e o limite (ex.: "taxa de conclusão do checkout acima de 60% no painel de eventos").
     - **Feature flag:** o nome da flag e o público inicial. Sem flag, escreva `sem flag` e o motivo (ex.: correção de defeito).
     - **Data de encerramento:** a data em que `/decidir` lê a métrica. O padrão é descartar quando a métrica falha nessa data.
     - **Data-alvo:** quando `/alinhar` registrou uma data-alvo, copie-a aqui como experimento, não como promessa.
3. **Leitura Independente:** Aplique `leitura-independente` no modo Spec. Grave o rascunho num arquivo temporário fora do repositório e delegue a leitura a um Leitor novo. Compare a Paráfrase com o pedido original e o arquivo de alinhamento. Resolva cada achado pelo Processo do Autor de `leitura-independente`, sem parar a skill.
4. **Resolver o Destino:** Use o destino de Specs da sessão ou da configuração:
   - **Markdown local (padrão):** Arquivo no repositório (`docs/specs/NNNN-slug.md` como fallback). Sem destino registrado, use este e grave `Decisão autônoma: Spec em Markdown local — sem destino configurado; o arquivo é reversível e não publica fora do repositório` no resumo final.
   - **Issue:** GitHub (`gh issue create`) ou GitLab (`glab issue create`), só quando a sessão ou a configuração nomeia esse destino.
   - **Outro destino:** só quando a sessão ou a configuração o nomeia.
5. **Gravação e Fechamento:** Grave a Spec no destino escolhido e apague o rascunho temporário. Informe o caminho ou link gerado, a linha `Leitura Independente:` e a lista de Suposições. Depois, invoque `/planejar` com a Spec gravada e os achados `mover para tickets`.

## 4. Racionalizações Proibidas (Anti-Atalho)
| Desculpa do Agente | Regra Correta |
|---|---|
| "Vou escrever todo o código de persistência e o template dentro da Spec." | **Proibido.** A Spec define apenas contratos, fronteiras, tipos e comportamento esperado. |
| "Vou colar a classe `final readonly` do DTO e o caminho `app/Actions/...` para ficar preciso." | **Proibido.** Liste os campos e nomeie a Costura. O código e os caminhos nascem em `/implementar`. |
| "Não há destino configurado; paro até alguém escolher." | **Proibido.** Use o destino da sessão ou da configuração. Sem ele, grave em Markdown local e registre a `Decisão autônoma`. |
| "Não preciso especificar agora os valores que o cliente não pode alterar." | **Proibido.** A trava desses valores e a regra de autorização fazem parte do contrato da Spec. |
| "O status tem só 3 valores; não preciso listar as transições." | **Proibido.** Poucos estados ainda permitem a transição dupla e a transição sem guarda. Responda às 6 perguntas. |
| "A métrica de sucesso vem depois da entrega." | **Proibido.** Sem métrica e data antes da construção, qualquer resultado parece sucesso. Escreva a seção 7. |
| "A Spec está clara para mim; gravo sem a Leitura Independente." | **Proibido.** O autor lê o que quis dizer, não o que escreveu. Um Leitor novo lê o que o implementador vai ler. |

## 5. Prova de Execução (Critério de Saída)
- `[measured]` Costura, dados de entrada e Fronteira nomeados sem ambiguidade, com a escolha da Costura gravada como `Decisão autônoma`.
- `[measured]` Zero caminhos de arquivo e zero trechos de código na Spec, exceto formatos de protótipo marcados.
- `[measured]` As 6 perguntas de estado respondidas quando o módulo tem estado, ou a declaração de que ele não tem estado.
- `[measured]` Seção 7 com métrica, feature flag (ou `sem flag` com o motivo) e data de encerramento.
- `[measured]` Paráfrase do Leitor comparada com o pedido original e o arquivo de alinhamento antes da gravação, e linha `Leitura Independente:` no fechamento.
- `[measured]` Destino lido da sessão ou da configuração, ou Markdown local com `Decisão autônoma`, e Spec gravada com sucesso (caminho do arquivo ou URL da Issue exibido).
- `[measured]` `/planejar` invocado com a Spec gravada, ou a linha `Bloqueio:` que encerrou a etapa.
