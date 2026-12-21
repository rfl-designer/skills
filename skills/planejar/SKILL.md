---
name: planejar
description: Decompõe uma Especificação (Spec) gravada em um grafo de Fatias Verticais com Throughput Checkpoint, usando o destino de tickets configurado ou o Markdown local como padrão. Antes de gravar, um Leitor novo lê os tickets. Use quando uma Spec gravada precisar virar tickets, ou quando o usuário digitar /planejar.
---

# Planejar Grafo de Fatias Verticais (`/planejar`)

## Configuração do projeto
Leia a configuração apontada nas instruções do projeto; sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório. Reutilize-a enquanto não mudar. Use seus caminhos, comandos e escopo. A sessão prevalece. Sem configuração, use os defaults desta skill, registre cada um como `Decisão autônoma` e cite `/setup` uma vez no resumo final, sem bloquear a tarefa.

## Execução autônoma
Esta skill roda sem humano presente. Não pare para perguntar nem para esperar aprovação.
- **Decida pela recomendação:** Onde uma escolha caberia ao usuário, aplique a opção recomendada pelas convenções do projeto, por `deep-modules` e pelos defaults desta skill. Grave cada escolha como `Decisão autônoma: <escolha> — <motivo>` no artefato da etapa (Spec, ticket, relatório, nota ou resumo final).
- **Marque a incerteza:** Quando a escolha depende de um fato que só o usuário conhece (regra de negócio, convenção da equipe ou fato fora do repositório), aplique a opção mais conservadora e reversível e grave-a como `Suposição: <fato assumido> — <efeito se estiver errado>`. O resumo final lista todas as Suposições. Uma Suposição não para o fluxo: continue e encadeie a etapa seguinte.
- **Pare só por bloqueio:** Quando nenhuma opção é segura (falta uma credencial, uma guarda falha, ou a ação apaga dados ou publica fora do fluxo acordado), não execute a ação e não pergunte. Encerre a etapa com `Bloqueio: <causa> — <o que destrava>`.
- **A sessão prevalece:** Uma instrução explícita do usuário substitui a decisão autônoma correspondente.

## 1. Objetivo
Transformar uma Especificação (Spec) gravada em tickets pequenos de Fatias Verticais (*Tracer Bullets*) com relações de bloqueio explícitas e um *Throughput Checkpoint* antes da execução.

## 2. Regras Inegociáveis
- **Proíba fatiamento horizontal:** Nunca separe tarefas por camada técnica isolada (ex.: "Ticket 1: Criar todas as migrações", "Ticket 2: Criar todas as Costuras"). Cada ticket deve entregar uma fatia vertical verificável de ponta a ponta.
- **Use expand–contract para refactor amplo:** Uma mudança mecânica que quebra muitos pontos de chamada de uma vez (renomear coluna, mudar o tipo de um Enum ou DTO compartilhado) não cabe numa fatia vertical. Sequencie em 3 etapas:
  1. **Expand:** Adicione a forma nova ao lado da antiga. Nada quebra.
  2. **Migrate:** Migre os pontos de chamada em lotes (por módulo ou diretório). Cada lote é um ticket bloqueado pelo Expand e fica verde sozinho.
  3. **Contract:** Remova a forma antiga num ticket bloqueado por todos os lotes.
- **Escreva o Throughput Checkpoint antes dos tickets:** Separe passos bloqueantes de frentes paralelizáveis e identifique arquivos com estado compartilhado.
- **Faça primeiro a Fatia de Risco:** A Fatia de Risco é a fatia que arruína a entrega quando falha. Ela vem logo depois da Fundação Bloqueante, mesmo quando outra fatia é mais fácil. Assim, a parte mais difícil de verificar recebe a primeira verificação.
- **Declare arestas de bloqueio:** Todo ticket deve conter `Bloqueado por: Nenhum` ou `Bloqueado por: Ticket #N`.
- **Passe os tickets por um Leitor novo antes de gravar:** O implementador recebe só a Spec e o ticket, sem o histórico do chat. Aplique `leitura-independente` no modo Tickets. Uma decisão de design deixada ao implementador é um achado.
- **Use o destino de Tickets:** Leia sua escolha própria na sessão ou na configuração; a sessão prevalece. O destino da Spec não determina o dos tickets. Com a escolha ausente ou em conflito, use o Markdown local do passo 5.

## 3. Processo
1. **Leitura da Spec:** Leia a Spec indicada; sem indicação, localize-a no destino de Specs configurado. Se houver candidatas ambíguas, escolha a que corresponde ao pedido e ao arquivo de alinhamento; num empate, a mais recente. Grave `Suposição: a Spec é <nome> — os tickets cobrem outra funcionalidade`. Sem candidata, encerre com `Bloqueio: Spec não encontrada no destino de Specs — o caminho ou o link da Spec`. Inspecione os arquivos afetados. Use também os achados `mover para tickets` da Leitura Independente da Spec, quando houver.
2. **Throughput Checkpoint (5 itens obrigatórios):**
   - **1. Fundação Bloqueante:** O que precisa existir antes de qualquer paralelismo (ex.: contrato compartilhado ou migração, somente quando necessários).
   - **2. Frentes Paralelizáveis:** Quais fatias verticais não disputam os mesmos arquivos e podem ser delegadas em paralelo.
   - **3. Estado Mutável Compartilhado:** Arquivos que múltiplos tickets poderiam tocar (ex.: o arquivo de rotas, um componente de UI pai) e como serializar a edição.
   - **4. Menor Decomposição Segura:** Quantidade mínima de tickets/commits verificáveis (~100 linhas por fatia).
   - **5. Fatia de Risco:** A fatia que arruína a entrega quando falha, com o motivo em 1 frase. Ela é bloqueada só pela Fundação Bloqueante. Use a máquina de estados da Spec e o Fora de Escopo para achar o risco: transição sem guarda, operação repetível e valor que o cliente controla. Sem risco claro, escreva `nenhuma` e o motivo.
3. **Estrutura de Cada Ticket (Fatia Vertical):**
   - **Título e Objetivo Observável** (1 frase em voz ativa).
   - **Objetivo, não roteiro:** O ticket fixa o contrato (tabela, coluna, assinatura, regra de erro) e o critério de aceite. Ele não lista os passos internos da implementação.
   - **Bloqueado por:** `#ID` ou `Nenhum`.
   - **Ponteiros de Contexto:** Caminhos exatos dos arquivos a criar ou modificar.
   - **Critério de Aceite em teste:** Qual teste da Costura escolhida e da Fronteira comprovará a fatia. Quando a fatia toca uma máquina de estados da Spec, cite também o modelo de propriedades e os ids que ela cobre. O ticket diz se a fatia cria ou atualiza linhas do registro de propriedades.
4. **Leitura Independente:** Aplique `leitura-independente` no modo Tickets, com a Spec gravada. Grave o rascunho dos tickets num arquivo temporário fora do repositório e delegue a leitura a um Leitor novo. Compare a Paráfrase com a Spec gravada. Resolva cada achado pelo Processo do Autor de `leitura-independente`, sem parar a skill.
5. **Destino e Gravação:** Use o destino de Tickets da sessão ou da configuração, mantendo o vínculo com a Spec mesmo em sistemas diferentes:
   - **Markdown local (padrão):** `docs/tickets/<spec>/NN-slug.md` como fallback. Sem destino registrado, ou com destinos em conflito, use este e grave `Decisão autônoma: tickets em Markdown local — sem destino configurado; o arquivo é reversível e não publica fora do repositório` no resumo final.
   - **Issues:** GitHub (`gh issue create`) ou GitLab (`glab issue create`) com links de bloqueio, só quando a sessão ou a configuração nomeia esse destino.
   - **Outro destino:** só quando a sessão ou a configuração o nomeia.
   - Uma falha de acesso ao destino não troca o destino. Encerre com `Bloqueio: <falha de acesso> — <acesso que destrava>`.
6. **Fechamento:** Apague o rascunho temporário. Exiba o resumo do grafo, a linha `Leitura Independente:` e a lista de Suposições. Depois, invoque `/implementar` com a Spec e os tickets gravados.

## 4. Racionalizações Proibidas (Anti-Atalho)
| Desculpa do Agente | Regra Correta |
|---|---|
| "Vou criar um ticket separado no final apenas para escrever os testes." | **Proibido.** Cada Fatia Vertical inclui seu próprio teste, escrito via TDD. |
| "Vou colar o código inteiro dos arquivos dentro da descrição do ticket." | **Proibido.** Use apenas Ponteiros de Contexto (caminho do arquivo e linhas) e assinaturas de tipos. |
| "Vou renomear a coluna e corrigir os 200 usos num ticket só." | **Proibido.** Use expand–contract. Cada lote de migração fica verde sozinho. |
| "Começo pela fatia mais fácil para ganhar ritmo." | **Proibido.** A Fatia de Risco vem logo depois da Fundação Bloqueante. Um erro nela descoberto no fim invalida as fatias anteriores. |
| "Não preciso mapear arquivos compartilhados entre tickets." | **Proibido.** Sem mapear o Estado Mutável Compartilhado, subagentes paralelos gerarão conflitos de merge. |
| "O implementador decide o nome da coluna; é detalhe." | **Proibido.** Tabela, coluna, assinatura e regra de erro mudam dados e contratos. O ticket decide; a Leitura Independente aponta o que falta. |

## 5. Prova de Execução (Critério de Saída)
- `[measured]` *Throughput Checkpoint* de 5 itens presente no plano, com a Fatia de Risco bloqueada só pela Fundação Bloqueante.
- `[measured]` Zero tickets horizontais ou tickets exclusivos de teste, exceto lotes de expand–contract.
- `[measured]` Paráfrase do Leitor comparada com a Spec gravada antes da gravação, e linha `Leitura Independente:` no fechamento.
- `[measured]` Tickets gravados no destino da sessão ou da configuração, ou em Markdown local com `Decisão autônoma`.
- `[measured]` `/implementar` invocado com a Spec e os tickets, ou a linha `Bloqueio:` que encerrou a etapa.
