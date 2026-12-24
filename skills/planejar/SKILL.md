---
name: planejar
description: Decompõe uma Especificação (Spec) gravada em um grafo de Fatias Verticais com Throughput Checkpoint, usando o destino de tickets configurado ou o Markdown local como padrão. Antes de gravar, um Leitor novo lê os tickets. Use quando uma Spec gravada precisar virar tickets, ou quando o usuário digitar /planejar.
---

# Planejar Grafo de Fatias Verticais (`/planejar`)

## Configuração e autonomia
Leia a configuração do projeto pelo ponteiro das instruções locais ou em `docs/agents/projeto.md`. Sem ela, use os defaults desta skill e cite `/setup` uma vez no resumo final. Uma instrução da sessão prevalece.

Decida sem perguntar, pela opção que o repositório sustenta. Grave cada escolha relevante no artefato da etapa como `Decisão autônoma: <escolha> — <motivo>`. Quando só o usuário conhece o fato, aplique a opção mais conservadora e reversível, grave `Suposição: <fato assumido> — <efeito se estiver errado>` e continue o fluxo. Se nenhuma opção é segura, não execute a ação: encerre com `Bloqueio: <causa> — <o que destrava>`.

## 1. Objetivo
Transformar uma Especificação (Spec) gravada em tickets pequenos de Fatias Verticais (*Tracer Bullets*) com relações de bloqueio explícitas e um *Throughput Checkpoint* antes da execução.

## 2. Regras Inegociáveis
- **Proíba fatiamento horizontal:** Nunca separe tarefas por camada técnica isolada (ex.: "Ticket 1: Criar todas as migrações", "Ticket 2: Criar todas as Costuras"). Cada ticket entrega uma fatia vertical verificável de ponta a ponta e inclui o próprio teste.
- **Use expand–contract para refactor amplo:** Uma mudança mecânica que quebra muitos pontos de chamada de uma vez (renomear coluna, mudar o tipo de um Enum ou contrato de dados compartilhado) não cabe numa fatia vertical. Sequencie em 3 etapas:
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
   - **Objetivo, não roteiro:** O ticket fixa o contrato (tabela, coluna, assinatura, regra de erro) e o critério de aceite. Ele não lista os passos internos da implementação nem cola código.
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

## 4. Critério de saída
Os tickets estão no destino, cada um vertical, com teste e `Bloqueado por:`. O resumo final traz o Throughput Checkpoint, a linha `Leitura Independente:` e as Suposições. `/implementar` recebeu a Spec e os tickets, ou a etapa terminou com `Bloqueio:`.
