---
name: prototipar
description: Constrói um protótipo descartável para responder uma pergunta de design (modelo de estado ou layout de tela) antes da Especificação. Use quando uma pergunta de design sobre modelo de estado ou layout bloquear a Spec, ou quando o usuário digitar /prototipar.
---

# Protótipo Descartável (`/prototipar`)

## Configuração do projeto
Leia a configuração apontada nas instruções do projeto; sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório. Reutilize-a enquanto não mudar. Use seus caminhos, comandos e escopo. A sessão prevalece. Sem configuração, use os defaults desta skill, registre cada um como `Decisão autônoma` e cite `/setup` uma vez no resumo final, sem bloquear a tarefa.

## Execução autônoma
Esta skill roda sem humano presente. Não pare para perguntar nem para esperar aprovação.
- **Decida pela recomendação:** Onde uma escolha caberia ao usuário, aplique a opção recomendada pelas convenções do projeto, por `deep-modules` e pelos defaults desta skill. Grave cada escolha como `Decisão autônoma: <escolha> — <motivo>` no artefato da etapa (Spec, ticket, relatório, nota ou resumo final).
- **Marque a incerteza:** Quando a escolha depende de um fato que só o usuário conhece (regra de negócio, convenção da equipe ou fato fora do repositório), aplique a opção mais conservadora e reversível e grave-a como `Suposição: <fato assumido> — <efeito se estiver errado>`. O resumo final lista todas as Suposições.
- **Pare só por bloqueio:** Quando nenhuma opção é segura (falta uma credencial, uma guarda falha, ou a ação apaga dados ou publica fora do fluxo acordado), não execute a ação e não pergunte. Encerre a etapa com `Bloqueio: <causa> — <o que destrava>`.
- **A sessão prevalece:** Uma instrução explícita do usuário substitui a decisão autônoma correspondente.

## 1. Objetivo
Responder uma pergunta de design com o menor custo possível, antes de `/especificar`. O protótipo é um instrumento descartável. O resultado é a decisão, não o código.

## 2. Regras Inegociáveis
- **Declare a pergunta primeiro:** Escreva em uma frase qual decisão o protótipo responde. Sem pergunta, não há protótipo: volte para `/alinhar` ou `/especificar`.
- **Escolha um ramo pela pergunta:**
  - **Lógica** ("Este modelo de estado está certo?"): um arquivo HTML único, sem build e sem servidor, que abre no navegador com clique duplo.
  - **Tela** ("Como esta tela deve ficar?"): variantes na rota que já existe, trocadas por `?variant=`.
  - Se a pergunta é ambígua, escolha pelo código vizinho (Costura ou modelo → Lógica; página ou componente de UI → Tela) e escreva `Suposição: <ramo> — <efeito se estiver errado>` no topo do protótipo.
- **Marque o código como protótipo:** Coloque `prototype` no nome do arquivo, da classe ou da view. Um leitor casual identifica o protótipo sem abrir o arquivo.
- **Corte o polimento:** Sem testes, sem tratamento de erro além do necessário para rodar, sem abstrações. As disciplinas `tdd-seams` e `verification` não se aplicam ao protótipo.
- **Mantenha o estado em memória:** Sem migrações e sem gravação no banco. Se a pergunta é sobre persistência, use um SQLite descartável com `prototype` no nome.
- **Mostre o estado:** Depois de cada ação (Lógica) ou de cada troca de variante (Tela), mostre o estado relevante completo.
- **Escolha a vencedora por critério objetivo:** A vencedora atende o maior número de critérios do arquivo de alinhamento (sem arquivo, os critérios da pergunta declarada). Num empate, vence a de menor complexidade: menos estado, menos ações e menos componentes. Grave a escolha como `Decisão autônoma`, com a evidência.
- **Não commite:** O protótipo fica no working tree até a Captura da decisão. Commit numa branch descartável só com pedido explícito.

## 3. Processo
1. **Pergunta:** Escreva a pergunta e o ramo em até 3 linhas, no topo do protótipo.
2. **Construção, ramo Lógica:**
   - Escreva a regra num módulo puro (reducer `(estado, acao) => estado`, máquina de estados ou funções puras), num único `<script>`, sem acesso ao DOM.
   - Na página, mostre de cima para baixo: título e pergunta, painel do estado atual com rótulos legíveis, um botão por ação e abas com cenários guiados (caminho feliz, caso de borda, ação que deve ser ilegal). Cada cenário começa do mesmo estado inicial.
   - Escreva rótulos e botões na linguagem do domínio (glossário configurado), não nos nomes do código.
3. **Construção, ramo Tela:**
   - Crie de 3 a 5 variantes como templates ou componentes de UI da stack do projeto (`VariantA`, `VariantB`, ...) na página real, com os dados reais da página.
   - Faça variantes estruturalmente diferentes: layout, hierarquia de informação e ação principal. Variantes que só mudam cor ou texto não contam.
   - Adicione uma barra flutuante com seta anterior, rótulo da variante e seta seguinte. As setas atualizam `?variant=`. As teclas `←` e `→` também trocam, exceto com foco em `input`, `textarea` ou `[contenteditable]`.
   - Mostre a barra só em ambiente local, com a checagem de ambiente da stack. Ligue mutações a um stub, não à Costura real.
4. **Observação:** Para Tela, capture uma screenshot de cada variante no navegador. Para Lógica, execute cada cenário e registre o estado final.
5. **Comparação:** Para cada variante ou cenário, registre a evidência, os critérios atendidos e não atendidos, e as vantagens e desvantagens. Informe o caminho ou a URL do protótipo.
   - **Tela:** Aplique o critério da seção 2 às variantes.
   - **Lógica:** Um cenário que termina fora do estado esperado, ou uma ação ilegal que o modelo aceita, é um critério não atendido. Corrija o modelo e execute os cenários de novo uma vez. Compare os modelos pelo mesmo critério; num empate, vence o modelo com menos estados e transições.
6. **Captura da decisão:** Escolha a vencedora pelo critério da seção 2:
   - Grave a pergunta e `Decisão autônoma: <variante ou modelo vencedor> — <critérios atendidos; caminho da screenshot ou do estado final>` no arquivo de alinhamento (`<pasta de Specs>/<slug>-alinhamento.md` ou `docs/specs/<slug>-alinhamento.md`), que `/especificar` lê. Grave cada critério que a vencedora não atende como `Suposição`. Quando a decisão passa nos 3 critérios de ADR de `/alinhar`, grave também um ADR.
   - Converta cada cenário validado do ramo Lógica num caso de teste para a Costura pública escolhida. Esses casos entram na Especificação.
   - Remova do código de produção as variantes perdedoras, a barra e as rotas de protótipo. A variante vencedora é reescrita do zero em `/implementar`, com TDD.
   - Invoque `/especificar` com o caminho do arquivo de alinhamento.

## 4. Racionalizações Proibidas (Anti-Atalho)
| Desculpa do Agente | Regra Correta |
|---|---|
| "Vou escrever testes para o protótipo ficar confiável." | **Proibido.** Teste no protótipo custa tempo e não responde a pergunta. Os testes vêm em `/implementar`. |
| "A variante B ficou boa, vou só mover para produção." | **Proibido.** O protótipo não tem testes nem autorização. Reescreva a variante em `/implementar`. |
| "Três variantes com o mesmo grid de cards e cores diferentes bastam." | **Proibido.** Variantes precisam discordar na estrutura. Refaça a variante parecida com outro layout. |
| "Vou criar uma migração para o protótipo usar dados reais." | **Proibido.** O estado fica em memória. Persistência só entra se ela for a pergunta. |
| "Vou prototipar para ver o que surge." | **Proibido.** Sem pergunta declarada, o protótipo não tem critério de parada. |
| "A variante B me parece mais bonita; ela vence." | **Proibido.** Aplique o critério objetivo da seção 2 e cite a evidência na `Decisão autônoma`. |

## 5. Prova de Execução (Critério de Saída)
- `[measured]` A pergunta declarada e o ramo escolhido.
- `[measured]` Screenshot de cada variante (Tela) ou estado final de cada cenário (Lógica).
- `[measured]` A `Decisão autônoma` com os critérios e a evidência, gravada no arquivo de alinhamento, com o caminho citado.
- `[measured]` `git status` sem arquivos de protótipo no código de produção, ou o pedido explícito da sessão para mantê-los.
- `[measured]` `/especificar` invocado com o caminho do arquivo de alinhamento.
