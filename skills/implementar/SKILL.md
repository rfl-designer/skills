---
name: implementar
description: Orquestra a implementação dos tickets planejados de uma Especificação com subagentes por fatia, TDD na Costura e o portão de verificação, em qualquer linguagem ou framework. Use quando os tickets planejados de uma Spec estiverem prontos para implementação, ou quando o usuário digitar /implementar.
---

# Implementar Fatia Vertical com TDD (`/implementar`)

## Configuração do projeto
Leia a configuração apontada nas instruções do projeto; sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório. Reutilize-a enquanto não mudar. Use seus caminhos, comandos e escopo. A sessão prevalece. Sem configuração, use os defaults desta skill, registre cada um como `Decisão autônoma` e cite `/setup` uma vez no resumo final, sem bloquear a tarefa.

## Execução autônoma
Esta skill roda sem humano presente. Não pare para perguntar nem para esperar aprovação.
- **Decida pela recomendação:** Onde uma escolha caberia ao usuário, aplique a opção recomendada pelas convenções do projeto, por `deep-modules` e pelos defaults desta skill. Grave cada escolha como `Decisão autônoma: <escolha> — <motivo>` no artefato da etapa (Spec, ticket, relatório, nota ou resumo final).
- **Marque a incerteza:** Quando a escolha depende de um fato que só o usuário conhece (regra de negócio, convenção da equipe ou fato fora do repositório), aplique a opção mais conservadora e reversível e grave-a como `Suposição: <fato assumido> — <efeito se estiver errado>`. O resumo final lista todas as Suposições. Uma Suposição não para o fluxo: continue e encadeie a etapa seguinte.
- **Pare só por bloqueio:** Quando nenhuma opção é segura (falta uma credencial, uma guarda falha, ou a ação apaga dados ou publica fora do fluxo acordado), não execute a ação e não pergunte. Encerre a etapa com `Bloqueio: <causa> — <o que destrava>`.
- **A sessão prevalece:** Uma instrução explícita do usuário substitui a decisão autônoma correspondente.

## 1. Objetivo
O agente principal coordena os tickets planejados e delega cada Fatia Vertical completa a um implementador. Cada implementador aplica Red-Green-Refactor na Costura pública escolhida e na Fronteira. O principal confere e integra as entregas, validando o estado integrado antes de commit ou entrega.

## 2. Regras Inegociáveis
- **Exija tickets planejados:** A unidade de trabalho é o ticket. A Spec dá o contexto. Com uma Spec sem tickets, não implemente e não crie tickets. Encerre com `Bloqueio: Spec sem tickets planejados — /planejar cria os tickets` e encadeie `/planejar` com a Spec.
- **Carregue as disciplinas de modelo:** Aplique `deep-modules`, `tdd-seams`, `verification` e `ste100-clean-code`.
- **Siga o ciclo Red-Green-Refactor:** Escreva o teste falhando antes de escrever o código de produção da fatia.
- **Delegue a fatia inteira:** O mesmo implementador escreve o teste, confirma RED, implementa GREEN e refatora. Não separe teste e produção entre agentes. O principal mantém a coordenação; não configure esta skill inteira com `context: fork`.
- **Proteja a janela de contexto ao delegar:** Passe ponteiros e um contrato curto de execução, sem o histórico bruto do chat. Cada agente precisa carregar as disciplinas de modelo; não presuma que herdou as skills do principal.
- **Limite a concorrência:** Use até dois implementadores simultâneos, apenas em fatias independentes e worktrees separados. Arquivos compartilhados ou dependências exigem sequência. Sem isolamento, use um implementador por vez e não edite o mesmo escopo enquanto ele trabalha.
- **Faça commits quando autorizados pela sessão:** Cada fatia verde pode gerar um commit atômico (~100 linhas). Se o usuário pedir entrega sem commit, mantenha o diff no working tree e registre o checkpoint.

## 3. Preparar e delegar (agente principal)

1. Leia a Spec, os tickets e suas dependências. Confira o estado inicial do repositório e preserve alterações existentes. Selecione uma fatia desbloqueada; selecione duas apenas quando não compartilham arquivos, contratos em mudança ou recursos de verificação incompatíveis.
2. No Claude Code, siga [references/claude-code.md](references/claude-code.md): use o agente `implementador` com **Sonnet 5.5 / medium**, mantendo o modelo do principal. Em outros ambientes, use o mecanismo e os modelos autorizados disponíveis; não traduza IDs da Anthropic para outro provedor. Se não houver subagentes, execute o ciclo diretamente e informe essa limitação.
3. Defina a base e o diretório de cada implementador. Worktrees devem partir do estado de integração escolhido, incluindo dependências já integradas; não presuma que o isolamento automático usa o HEAD atual. Se mudanças locais forem necessárias, prepare uma transferência revisável para a área isolada ou execute sequencialmente no checkout atual, sem commit implícito.
4. Envie este contrato, com caminhos válidos no diretório do agente e URLs acessíveis quando os documentos forem externos:
   - Spec, ticket, critérios de aceite e decisões da sessão ainda não registradas.
   - Configuração do projeto, instruções locais e caminhos das quatro disciplinas de modelo.
   - Base de integração, diretório de execução, arquivos/módulos sob sua responsabilidade e limites de escopo.
   - Comandos e recursos de verificação: se banco, portas ou app local forem compartilhados, isole-os ou serialize as verificações. Um worktree sozinho não isola esses recursos.
   - Autorização de commits e formato de retorno descrito abaixo.

Avise cada implementador que há outros agentes no repositório: não reverta mudanças alheias e ajuste sua implementação às alterações já integradas. Mudança necessária fora do escopo volta ao principal para replanejar. O implementador não delega novamente.

## 4. Processo (implementador, por Fatia Vertical)
1. **Confirmar a Fatia Atribuída:** Leia o ticket recebido e siga seu vínculo para a Spec, mesmo quando ela estiver em outro sistema. Confira critérios, escopo e dependências indicados pelo principal. Use os comandos e diretório de execução do escopo afetado. Não selecione outro ticket. Quando o projeto tem o registro de propriedades, execute o subcomando `cobre` do script de propriedades de `verification` nos arquivos que a fatia vai mudar. Leia o modelo de cada linha que aparece antes de mudar a lógica.
2. **Passo RED (Teste Falhando na Costura e Fronteira):**
   - Crie ou atualize o teste que exercita a Costura (módulo existente ou Fronteira simples) e/ou a superfície (teste de componente no servidor ou teste HTTP).
   - Quando o ticket cita um modelo de propriedades, escreva ou atualize o modelo primeiro e acrescente as linhas novas ao registro (`tdd-seams`).
   - Execute o teste focado, com o comando da configuração, e confirme que falha pelo motivo esperado.
3. **Passo GREEN (Implementação Mínima Profunda):**
   - Reutilize a Costura acordada. Crie enumeração, contrato de dados ou Costura nova apenas quando justificam a complexidade encapsulada. Preserve validação, autorização e proteção do estado que o cliente controla.
   - Durante as edições, use o ciclo rápido de `verification`; probes são opcionais quando disponíveis.
   - Execute o teste focado até ficar verde.
   - Depois de 2 correções com a mesma premissa sem GREEN, aplique "Ataque a premissa" de `tdd-seams`. Se a premissa vem da Spec ou do ticket, pare e devolva a premissa e a prova ao principal. O principal encerra essa fatia com `Bloqueio: premissa da Spec ou do ticket refutada — <prova>; corrigir a Spec ou o ticket`, preserva o trabalho e segue com as fatias que não dependem dela.
4. **Passo REFACTOR & PORTÃO DE VERIFICAÇÃO:**
   - Remova código morto, imports e opções sem uso e comentários desnecessários (`ste100-clean-code`).
   - Enxugue o próprio diff: reutilize o helper ou o módulo que o repositório já tem; use o que a linguagem e o framework já resolvem; tire a interface com uma só implementação e a configuração que ninguém altera; junte quase-cópias que mudam juntas; separe a função com várias responsabilidades. Aceite CRUD simples e Costuras existentes (`deep-modules`). `/revisar` não aponta estilo nem estrutura: esta é a etapa deles.
   - Antes do commit ou entrega da fatia, aplique o portão completo de `verification`. Reutilize resultados que ainda cobrem o estado atual.
5. **Retorno ao principal:** Entregue ticket, critérios atendidos, arquivos alterados, diretório/worktree e diff ou commits autorizados. Inclua comandos, evidência RED e GREEN, portão completo, estado coberto e bloqueios. Distinga teste focado de suíte completa. Preserve mudanças e artefatos até a integração; não avance para outro ticket por conta própria.

## 5. Integrar e avançar (agente principal)

1. Receba o retorno e confira o diff contra a Spec, os critérios de aceite e o escopo atribuído. Um retorno parcial, sem RED esperado ou com verificação bloqueada não conclui a fatia. Retome o mesmo agente com a pendência e preserve o trabalho válido.
2. Integre uma fatia por vez, por diff ou commits quando autorizados. Resolva conflitos sem descartar trabalho alheio. Se a resolução alterar comportamento, retorne ao ciclo de teste da fatia afetada.
3. Execute o portão completo de `verification` sobre o estado integrado antes de commit ou entrega. Evidência de worktrees isolados não prova a combinação. Reutilize resultados apenas quando ainda cobrem exatamente o código, configuração e dependências relevantes; mudanças posteriores invalidam a cobertura afetada. Uma linha do registro de propriedades que a integração deixa `desatualizada` é sua: leia o diff integrado, rode o modelo e sincronize com uma nota.
4. Com o portão aprovado (`[measured]`), faça commit atômico se autorizado; caso contrário, registre o checkpoint no working tree. A mensagem do commit segue `ste100-clean-code`. Atualize dependências e selecione a próxima fatia desbloqueada. A evidência de um worktree é temporária: ela serve só para conferir o retorno. Grave na pasta de Evidências só os artefatos do estado integrado, segundo `verification`. Depois, limpe apenas os worktrees criados por este fluxo. Antes de remover um worktree, confira com `git -C <worktree> status` e o diff que todo o delta dele está integrado. Não remova um worktree com mudança não integrada: preserve-o e liste no resumo final o caminho e o delta pendente.
5. Ao concluir todos os tickets, registre as provas do estado integrado no resumo final e encadeie `/revisar` no mesmo alvo. Uma fatia com `Bloqueio:` fica fora do alvo e aparece no resumo final.

## 6. Racionalizações Proibidas (Anti-Atalho)
| Desculpa do Agente | Regra Correta |
|---|---|
| "A Spec é pequena; implemento direto, sem tickets." | **Proibido.** Sem tickets planejados, registre o `Bloqueio:` e encadeie `/planejar`. Não crie tickets por conta própria. |
| "Vou implementar os 4 tickets de uma vez e rodar os testes apenas no final." | **Proibido.** Cada implementador testa e verifica sua fatia completa antes de retornar; o principal verifica a integração. Faça commits por fatia quando autorizados. |
| "O teste da Costura passou, não preciso testar a Fronteira." | **Proibido.** Teste regras na Costura escolhida e integração/autorização na Fronteira. CRUD simples pode usar o teste de Fronteira sem Costura artificial. |
| "Vou commitar agora e corrigir os erros de análise estática e de formatação no último commit." | **Proibido.** Nenhum commit entra na branch com erro de tipo ou formatação pendente. |
| "Os dois agentes passaram nos testes, então a integração está verde." | **Proibido.** Verifique o estado integrado antes de commit ou entrega. |

## 7. Prova de Execução (Critério de Saída)
Para cada fatia entregue e para o estado integrado, apresente evidência medida, com comando, diretório e estado coberto:
- `[measured]` Cada etapa do portão completo de `verification`, com o escopo efetivamente verificado.
- `[measured]` Worktrees removidos só com o delta integrado; os outros, preservados e listados no resumo final com o delta pendente.
- `[measured]` `/revisar` encadeado sobre o estado integrado, com as Decisões autônomas, Suposições e Bloqueios no resumo final.
