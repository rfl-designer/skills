---
name: revisar
description: Revisa o diff de uma entrega com um revisor novo, em contexto limpo (Standards, Spec e segurança), em qualquer linguagem ou framework. Prova cada achado por execução e gera o resumo de PR com Raio de Explosão. A revisão é leve por padrão e completa quando o diff altera autenticação, autorização, dinheiro, migração de dados ou concorrência. Use depois de implementar e antes de abrir ou atualizar um PR, ou quando o usuário digitar /revisar.
argument-hint: "[alvo] [leve | completa]"
---

# Revisão Adversarial e Briefing de Entrega (`/revisar`)

## Configuração e autonomia
Leia a configuração do projeto pelo ponteiro das instruções locais ou em `docs/agents/projeto.md`. Sem ela, use os defaults desta skill e cite `/setup` uma vez no resumo final. Uma instrução da sessão prevalece.

**Perfil de stack:** Se a configuração ou os manifests mostram Laravel, leia também [references/laravel.md](references/laravel.md) e passe o caminho dele ao revisor. Ele dá a guarda do ambiente de teste, a preparação das worktrees, as suspeitas, as provas e os mecanismos de `Regra:`. Em outra stack, use o mecanismo equivalente dela.

Decida sem perguntar, pela opção que o repositório sustenta. Grave cada escolha relevante no relatório como `Decisão autônoma: <escolha> — <motivo>`. Quando só o usuário conhece o fato, aplique a opção mais conservadora e reversível, grave `Suposição: <fato assumido> — <efeito se estiver errado>` e continue o fluxo. Se nenhuma opção é segura, não execute a ação: encerre com `Bloqueio: <causa> — <o que destrava>`.

## 1. Objetivo
Ache o que quebra em produção e prove cada achado por execução. Revise como o desenvolvedor que recebe o alerta. Priorize nesta ordem: correto, seguro, aguenta a carga esperada, testado, rápido. Depois, escreva um briefing de PR conciso.

`/revisar` só reporta; não edita o código do alvo. `/ajustar` corrige os achados do `Veredito:`. `/implementar` recebe o requisito que pede uma Fatia nova. `/depurar` recebe o defeito sem causa localizada.

## 2. Alcance e rodadas

| | Leve (padrão) | Completa |
|---|---|---|
| **Quando** | os outros diffs | o diff altera autenticação, autorização, dinheiro, migração de dados existentes ou escrita concorrente; ou o usuário pede |
| **Revisores** | 1, com os 2 eixos | 2 em paralelo, um por eixo |
| **Confirmação pelo principal** | confere a prova e a saída contra o código e a Spec | executa cada prova de novo, numa worktree limpa |

- Um argumento `leve` ou `completa` prevalece. Escreva a escolha e o motivo na linha `Alcance:`.
- **Faça no máximo 2 rodadas.** A rodada 1 revisa o diff inteiro. A rodada 2 revisa só as correções, os Fluxos dos `Valores alterados:` e os achados anteriores. Rodadas a mais aumentam o escopo e o custo sem fechar a entrega.

## 3. Regras
- **Sem execução, não há achado:** Cada achado tem um caso concreto, os arquivos de prova, o comando, a saída obtida e a saída que a Spec exige. A falha vem da asserção do caso, não do setup nem do ambiente. Estilo, nomes, estrutura e risco que só importa numa mudança futura ficam fora: `/implementar` cuida deles.
- **Execute só no ambiente de teste:** A prova é um teste ou um script com a configuração de teste, numa worktree de revisão. Não use os arquivos de ambiente do usuário nem o banco de desenvolvimento. Não rode migração fora dos testes e não chame serviço externo.
- **Use um revisor novo:** O autor e quem herda o contexto dele repetem os mesmos pontos cegos. Não use `fork` nem retome um revisor anterior. Passe só ponteiros, sem o histórico. Prefira um modelo diferente do modelo do implementador; com o mesmo, escreva `Independência: mesmo modelo`. Sem subagentes, revise você mesmo na worktree e escreva `Independência: mesmo contexto`.
- **Siga cada valor até os consumidores:** Um **Fluxo** é o caminho de um valor que o diff altera (chave, ID, coluna, status, flag, regra, assinatura ou formato de retorno), da entrada até cada consumidor. Busque com `rg` também fora do diff. Um consumidor correto, um teste verde ou um revisor sem achados não prova os outros consumidores.
- **Reporte tudo numa vez:** Um `[BLOCKER]` não encerra a busca.
- **Separe o defeito da base:** O defeito é da base quando a linha que causa a falha está fora do diff e a mesma falha acontece na base, por um caminho que já existia. Ele vai para `Da base:`, fora do `Veredito:`.
- **Registre o risco que o teste não executa:** Corrida entre processos, memória com tabela grande, tarefa repetida em vários servidores e estado estático em processo longo vão para `Não verificado:`, com caso concreto, `arquivo:linha` e motivo. Os outros riscos têm prova: execute-a.
- **Separe decisão de suspeita:** Um atalho com limite documentado em ADR, na Spec ou num comentário que já existia na base é uma decisão; reporte-o só se a carga esperada já passa do limite. Um comentário novo no diff que justifica um atalho é suspeita: prove-a.
- **Respeite o aceite:** Só uma instrução explícita do usuário para não corrigir aceita um achado. Ele fica fora do `Veredito:` e só volta com um caso concreto novo que o motivo do aceite não cobre.
- **Severidade, em cada eixo:**
  - `[BLOCKER]`: bug, falha de segurança, perda de dados ou quebra com a carga esperada.
  - `[IMPORTANTE]`: lógica de risco sem teste que falhe quando ela quebra, teste que a Spec pede e falta, ou lentidão medida.

## 4. Processo
1. **Preparar (principal):**
   - **Alvo:** o do usuário; sem alvo, o diff contra a branch base, com as mudanças locais; sem diferença, o último commit. Registre a referência, o commit e a base (`git merge-base`). Grave o diff num arquivo fora do repositório, como `$TMPDIR/diff-<branch>-<AAAA-MM-DD>.patch`.
   - **Guarda do ambiente de teste:** Leia, na configuração de teste, a conexão e o nome do banco, o destino dos e-mails e o driver da fila. Continue só com um banco em memória, ou com um banco de teste que a configuração do projeto ou uma instrução do usuário declara, e com e-mail e fila que não saem do ambiente de teste. **ATENÇÃO:** Muitos executores de teste recriam o schema antes da suíte. Num banco que não está em memória, isso apaga todas as tabelas; por isso, cada worktree precisa então de um banco próprio, declarado da mesma forma. Se a guarda falha, não execute nenhuma prova. Encerre com `Bloqueio: <conexão que falhou na guarda> — banco em memória ou banco de teste próprio declarado na configuração do projeto`.
   - **Worktrees:** Crie fora do repositório, com `git worktree add --detach <pasta> <commit>`, 1 worktree por revisor e aplique as mudanças locais do alvo. No alcance completo, crie também 1 limpa. Crie a da base só quando um achado é candidato a `Da base:`. Instale ou copie as dependências. Não use link simbólico para a pasta de dependências: o carregador pode seguir o caminho real e carregar o código da outra pasta. Confirme que o teste focado roda.
   - **Pasta de provas:** uma pasta nova que o executor de testes já descobre, como `<pasta de testes>/revisao/`.
   - **Portão:** Reutilize o portão completo de `verification` do mesmo estado. Rode-o só se ele não existe.
   - **Rodada 2:** Com um relatório de `/revisar` para o mesmo alvo, leia os achados anteriores, as provas e o relatório de `/ajustar`.
2. **Mapa de Fluxos (principal):** Liste os valores que o diff altera; na rodada 2, os `Valores alterados:` de `/ajustar`. Registre cada Fluxo como `valor: entrada → consumidor → saída`, com `arquivo:linha`, a partir da busca, não da memória.
3. **Revisar (revisor):** Leia o código conectado ao diff, complete o Mapa e dê a cada arquivo do diff e a cada Fluxo um status: `verificado`, `achado` ou `não verificado`, com o motivo.
   - **Eixo Standards:** declare a carga presumida, a partir do repositório. Procure: valor do cliente sem trava e ação sem autorização; erro engolido, escritas sem transação, job antes do commit e operação que grava em dobro na 2ª execução; N+1, criação condicional sem índice único, tabela grande lida inteira e estado local que devia ser compartilhado; marcador novo que manda um verificador ignorar um trecho.
   - **Eixo Spec:** compare requisito a requisito. Procure: requisito faltante e escopo extra; caso de borda (vazio, zero, último item, arredondamento, fuso horário); chamador quebrado pela mudança; lógica de risco sem teste que falhe quando ela quebra; Arquivo de Feature sem a mudança de comportamento, com Mapa de Features configurado; cláusula, valor ou invariante retirado de um modelo de propriedades sem prova.
   - **Provas que não são um teste direto:** para um teste fraco ou ausente, quebre a linha de propósito e mostre que a suíte continua verde; para um marcador de exceção, retire-o e mostre o erro que ele escondia; para uma propriedade enfraquecida, aplique o modelo da base ao código do diff. Desfaça cada mudança na produção antes de devolver.
   - **Correção proposta:** a menor que funciona. Prefira a que apaga código e não acrescente camadas, pacotes nem configuração.
4. **Confirmar (principal):**
   - Confirme cada achado segundo o alcance. Descarte o que não mostra a falha do caso ou não contradiz a Spec nem a intenção, com o motivo. Junte os achados com a mesma causa.
   - Execute na worktree da base a prova do achado cuja causa está fora do diff.
   - Siga o valor de cada achado em todos os consumidores do Mapa e inclua cada local com o mesmo defeito.
   - Um revisor que falha ou para antes do fim não revisou: dispare um novo uma vez. Na segunda falha, marque o que falta `não verificado`.
   - Resolva por execução cada afirmação oposta entre os eixos.
   - Confirme cada item de `Achados novos:` de `/ajustar` e numere o confirmado.
   - Escreva o campo `Regra:` no achado que cumpre 3 condições: uma ferramenta determinística detecta a classe do erro sem executar o caso; a regra não dá falso positivo no repositório depois da correção; e a mensagem dela diz a correção. Sem uma delas, omita o campo.
   - Copie as provas mantidas para `$TMPDIR/provas-<branch>-<AAAA-MM-DD>/`, com o mesmo caminho relativo. Remova só as worktrees que você criou, com `git worktree remove --force`.
5. **Relatar:** Use o formato da seção 5.
6. **Encadear, sem perguntar:**
   - `Veredito: pode entregar.` ou sem achados: `/decidir`.
   - `Veredito: corrija ...` na rodada 1: `/ajustar`, com os números, e depois a rodada 2.
   - `Veredito: corrija ...` na rodada 2: `/ajustar`, com os números, e depois `/decidir`. Não há rodada 3: a prova de `/ajustar` e o portão integrado fecham a entrega. Se só restam achados `bloqueado` com a mesma causa, encadeie `/decidir` direto.

## 5. Relatório
`/ajustar` e `/decidir` leem estes campos pelo nome. Omita os campos opcionais vazios.

1. `Alvo:` referência, branch e commit, como `main...HEAD` em `feature/pedidos@3f9c2ab`. `Rodada:` 1 ou 2. `Alcance:` leve ou completa, com o motivo. `Modelos:` implementador e revisores. `Independência:` só quando há limite. `O que a mudança faz:` em 2 ou 3 frases.
2. Na rodada 2, `Achados anteriores:`, 1 linha por achado: `corrigido`, `corrigido em parte`, `não corrigido`, `não reproduz`, `bloqueado` ou `aceito`, com a prova ou o motivo. Execute de novo a prova de cada um. `corrigido em parte`, `não corrigido` e `bloqueado` voltam numerados. `não reproduz` volta só com um caso concreto novo.
3. `## Standards` e `## Spec`, cada um com seus `[BLOCKER]` e depois `[IMPORTANTE]`. Numere em sequência contínua entre os eixos, para `/ajustar` citar os números. Um eixo sem achados não compensa o outro. Explique cada termo técnico na primeira vez. Formato de cada achado:

   ```markdown
   2. [BLOCKER] **Pedido entra no dia errado** (`pedidos/fechar_dia:40-52`)
      - **O que é:** À meia-noite, esta Costura fecha o dia e fatura os pedidos desse dia.
      - **Problema:** A Costura lê a hora atual no fuso UTC da aplicação. Um pedido feito às 22h em São Paulo já é 01h do dia seguinte em UTC.
      - **Prova:** `<comando de teste focado> <pasta de provas>/pedido_dia_errado` imprime `esperado '2026-03-10', recebido '2026-03-11'`. A Spec exige `2026-03-10`.
      - **Correção:** Calcule o dia uma vez no fuso da loja, `America/Sao_Paulo`. Nada mais muda.
      - **Se não corrigir:** Pedidos da noite saem com a data errada, e o financeiro corrige à mão.
      - **Regra:** (opcional) <mecanismo>, <o que proíbe>, <mensagem com a correção>.
   ```

   Marque `(perdido na rodada anterior)` o achado em código que a rodada 1 já revisava. Marque `(vaivém do achado N)` o achado que desfazer uma correção de `/ajustar` resolveria: escreva na **Correção** as 2 direções e o trecho da Spec ou do relatório que sustenta cada uma.
4. No fim:
   - `Fluxos rastreados:` 1 linha por Fluxo, com os consumidores e o status.
   - `Carga presumida:` a carga do eixo Standards.
   - `Da base:` 1 linha por defeito, com a prova e a indicação de `/depurar`.
   - `Descartados:` quantos achados saíram na confirmação e por quê.
   - `Aceitos:` 1 linha por achado, com o motivo do usuário ou `motivo não informado`. Não pergunte o motivo.
   - `Não verificado:` 1 linha por item, com o motivo.
   - `Provas:` a pasta das provas mantidas.
   - `Veredito: pode entregar.` ou `Veredito: corrija 1 e 3 antes.`

## 6. Fato de segurança e briefing de PR
Escreva esta parte quando o veredito é `pode entregar` e sempre na rodada 2.

- **Fato de segurança:** o único fato que torna a mudança segura, como "a migração só adiciona uma coluna que aceita nulo". Prove-o com um teste ou um script que executa o código real, ou escreva `não provado`.
- **Briefing, para quem decide o merge sem ler o relatório:**
  - **Por que:** 1 ou 2 frases sobre o problema resolvido.
  - **O que mudou:** as Fronteiras e as Costuras. Não liste cada arquivo: o Git já mostra.
  - **Porta de Decisão e Raio de Explosão:** **Porta de 2 Vias** (reversível sem perda de dados) ou **Porta de 1 Via** (como migração destrutiva ou mudança de contrato externo). Liste as rotas, as tabelas e os componentes que a mudança pode afetar, o fato de segurança e os **Riscos aceitos**.
  - **Prova de Execução (`[measured]`):** resumo do portão completo, com comandos e resultados.

## 7. No Claude Code
Use o agente `revisor`, com `model: inherit` e as ferramentas `Read, Grep, Glob, Bash`. O implementador usa `sonnet`; se o principal também roda Sonnet, passe `model: opus` na delegação.

1. Copie o [template](assets/revisor.md) para `.claude/agents/revisor.md` no projeto consumidor. Se o arquivo já existe, preserve as customizações. Instale `deep-modules`, `tdd-seams` e `ste100-clean-code`, que o template pré-carrega.
2. Delegue com `subagent_type: revisor`. Passe o eixo ou os 2 eixos, a rodada, a worktree, a pasta de provas, o caminho deste SKILL.md, o arquivo do diff, o Mapa de Fluxos, a Spec, o glossário, a configuração e o perfil de stack. No alcance completo, envie os 2 revisores na mesma mensagem.
3. Sem o agente registrado, use o subagente geral com o mesmo contrato e registre a `Decisão autônoma`. As regras "só na sua worktree" e "só no ambiente de teste" ficam então só na instrução. Criar o primeiro diretório de agentes durante a sessão pode exigir reiniciar o Claude Code.

Fonte: [subagentes do Claude Code](https://code.claude.com/docs/en/sub-agents).

## 8. Critério de saída
Cada arquivo do diff e cada Fluxo têm status. Cada achado do relatório tem a prova confirmada. As worktrees de revisão foram removidas, e o código do alvo não mudou. A próxima etapa está encadeada, ou o `Bloqueio:` da guarda encerrou a revisão.
