---
name: revisar
description: Executa Revisão Adversarial em contexto limpo (Standards + Spec + Segurança), em qualquer linguagem ou framework, com cada achado provado por execução, e gera o resumo de PR com Raio de Explosão. Use depois de implementar e antes de abrir ou atualizar um PR, ou quando o usuário digitar /revisar.
---

# Revisão Adversarial e Briefing de Entrega (`/revisar`)

## Configuração do projeto
Leia a configuração apontada nas instruções do projeto; sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório. Reutilize-a enquanto não mudar. Use seus caminhos, comandos e escopo. A sessão prevalece. Sem configuração, use os defaults desta skill, registre cada um como `Decisão autônoma` e cite `/setup` uma vez no resumo final, sem bloquear a tarefa.

**Perfil de stack:** Esta skill não assume linguagem nem framework. Se a configuração ou os manifests mostram Laravel, leia também [references/laravel.md](references/laravel.md): ele dá a guarda do ambiente de teste, a preparação das worktrees, as suspeitas e provas de Laravel e Livewire e os mecanismos de `Regra:`. Passe o caminho do perfil a cada revisor. Sem perfil para a stack do projeto, aplique cada regra com o mecanismo equivalente da stack.

## Execução autônoma
Esta skill roda sem humano presente. Não pare para perguntar nem para esperar aprovação.
- **Decida pela recomendação:** Onde uma escolha caberia ao usuário, aplique a opção recomendada pelas convenções do projeto, por `deep-modules` e pelos defaults desta skill. Grave cada escolha como `Decisão autônoma: <escolha> — <motivo>` no artefato da etapa (Spec, ticket, relatório, nota ou resumo final).
- **Marque a incerteza:** Quando a escolha depende de um fato que só o usuário conhece (regra de negócio, convenção da equipe ou fato fora do repositório), aplique a opção mais conservadora e reversível e grave-a como `Suposição: <fato assumido> — <efeito se estiver errado>`. O resumo final lista todas as Suposições. Uma Suposição não para o fluxo: continue e encadeie a etapa seguinte.
- **Pare só por bloqueio:** Quando nenhuma opção é segura (falta uma credencial, uma guarda falha, ou a ação apaga dados ou publica fora do fluxo acordado), não execute a ação e não pergunte. Encerre a etapa com `Bloqueio: <causa> — <o que destrava>`.
- **A sessão prevalece:** Uma instrução explícita do usuário substitui a decisão autônoma correspondente.

## 1. Objetivo
Revise o diff da entrega numa só rodada, em 2 eixos isolados: Standards (padrões e segurança) e Spec. Fica só o achado que uma execução prova. Depois, escreva um briefing de PR conciso, com o Raio de Explosão.

Revise como o desenvolvedor que recebe o alerta quando a mudança quebra. Em cada eixo, priorize nesta ordem: correto, seguro, aguenta a carga esperada, testado, rápido.

## 2. Regras Inegociáveis
- **Use revisores novos, cada um na sua worktree:** Com subagentes, dispare 2 revisores paralelos e isolados, um por eixo. Cada revisor recebe uma worktree própria, com o estado revisado. Use revisores novos a cada rodada e a cada lacuna. Não use `fork` nem retome um revisor anterior: os dois herdam contexto, e o autor tem viés de confirmação. Passe só Ponteiros de Contexto: a worktree, o arquivo do diff e a referência, o Mapa de Fluxos, o caminho da Spec, o glossário e a configuração. No Claude Code, siga a seção 4.
- **Use um modelo diferente do implementador:** O modelo que escreveu o código tende a aceitar os próprios erros. Dê aos revisores um modelo diferente do modelo do implementador (o modelo do agente `implementador` ou de `/implmentar-em-par`). Se o único modelo disponível é o mesmo, continue e escreva `Independência: mesmo modelo` no relatório.
- **Sem subagentes, declare:** A revisão no mesmo contexto não é independente. Revise numa worktree de revisão, escreva `Independência: mesmo contexto` no relatório e registre `Decisão autônoma: revisão no mesmo contexto — sem subagentes; uma sessão nova, sem o histórico da implementação, dá independência`.
- **Só reporte:** `/revisar` não edita o código do alvo. As provas ficam fora do checkout do usuário. O `Veredito:` define os achados que `/ajustar` corrige. `/ajustar` faz a correção localizada; `/implementar`, o requisito que pede uma Fatia nova; `/depurar`, o defeito sem causa localizada.
- **Prove cada achado por execução:** Todo achado tem um caso concreto e a sua prova: os arquivos de prova, o comando exato, a saída que ele imprimiu e a saída que a Spec exige. Sem execução, não há achado. A leitura encontra a suspeita; a execução a prova. Ficam fora da revisão estilo, nomes, estrutura e risco que só importa depois de uma mudança futura.
- **Execute só no ambiente de teste:** A prova é um teste, ou um script que usa a configuração de teste. Não use o ambiente local do usuário (arquivos de ambiente e banco de desenvolvimento), não rode migração fora dos testes e não chame serviço externo. A guarda da etapa 1 vem antes da primeira prova.
- **Registre o risco que o teste não executa:** Alguns riscos não têm prova no ambiente de teste: corrida entre 2 processos ao mesmo tempo, memória com uma tabela grande, tarefa repetida em vários servidores e estado estático num servidor de processo longo. Com caso concreto e `arquivo:linha`, eles vão para `Não verificado:`, com o motivo, fora do `Veredito:`. Os outros riscos têm prova: execute-a.
- **Separe o defeito da base:** Uma falha que já existe na base do diff não é do diff. Ela vai para `Da base:`, fora do `Veredito:`. A etapa 5 diz como decidir.
- **Siga cada valor de ponta a ponta:** Um Fluxo é o caminho de um valor que o diff altera (chave, ID, coluna, status, flag, regra, assinatura ou formato de retorno), da entrada até cada consumidor: consulta, lista, detalhe, texto exibido, regra, decisão, documento gerado, export, job, notificação e API. Leia o código conectado, não só o diff: os chamadores das funções alteradas, as funções chamadas, os testes e o README. Quando uma assinatura, um retorno ou um comportamento muda, busque todos os chamadores com `rg`. Um consumidor verificado não prova os outros. Um teste verde prova só os caminhos que executa; a aprovação de um revisor, só o código que ele leu. Nenhum dos dois substitui o rastreio dos Fluxos.
- **Entregue uma rodada completa:** A rodada termina só no Critério de Fim da etapa 5. Um `[BLOCKER]` não encerra a busca: registre-o e continue.
- **Limite o ciclo com `/ajustar`:** Um achado aceito sai do `Veredito:`. Só uma instrução explícita do usuário para não corrigir aceita um achado. Uma correção que desfaz outra é vaivém: as duas puxam o código em direções opostas. `/ajustar` escolhe a direção que a Spec e o relatório sustentam. Na rodada 3 sem `pode entregar`, pare o ciclo pelo limite de rodadas da etapa 6.
- **Mantenha os eixos separados:** Standards e Spec ficam em seções próprias. Não junte nem reordene achados entre eixos. Um eixo aprovado não compensa o outro.
- **Classifique por severidade, em cada eixo:**
  - `[BLOCKER]`: bug, falha de segurança, perda de dados ou quebra com a carga esperada.
  - `[IMPORTANTE]`: lógica de risco sem teste que falhe quando ela quebra, teste que a Spec pede e falta, ou lentidão medida.

## 3. Processo
1. **Diff, portão e worktrees:**
   - Use o alvo do usuário: mudanças locais, staged, branch, PR ou arquivos. Sem alvo, use o diff contra a branch base, com as mudanças locais. Sem diferença, use o último commit.
   - Inspecione `git status` e o diff do alvo. Registre a referência exata (ex.: `main...HEAD`), o commit revisado e a base (`git merge-base`). Grave o diff num arquivo temporário fora do repositório, como `$TMPDIR/diff-<branch>-<AAAA-MM-DD>.patch`. Passe o caminho e a referência aos 2 revisores. O revisor não executa git.
   - **Guarda do ambiente de teste:** Leia, na configuração de teste do projeto, a conexão e o nome do banco, o destino dos e-mails e o driver da fila. Continue só com um banco em memória ou com um banco de teste que a configuração do projeto ou uma instrução do usuário declara, e com e-mail e fila que não saem do ambiente de teste. **ATENÇÃO:** Muitos executores de teste recriam o schema antes da suíte. Num banco que não está em memória, essa recriação apaga todas as tabelas. Com um banco que não está em memória, cada worktree precisa de um banco próprio, declarado da mesma forma. Se a guarda falha, não execute nenhuma prova. Encerre com `Bloqueio: <conexão que falhou na guarda> — banco em memória ou banco de teste próprio declarado na configuração do projeto`.
   - **Worktrees:** Fora do repositório, crie 4 worktrees: 1 por revisor, 1 limpa no estado revisado e 1 na base. Use `git worktree add --detach <pasta> <commit>`. Nas 3 primeiras, aplique as mudanças locais do alvo. Instale as dependências em cada worktree com o gerenciador de pacotes do projeto, ou copie a pasta de dependências. Uma cópia com links físicos (`cp -al`) é rápida, mas não rode o gerenciador de pacotes nessa worktree: ele reescreve arquivos que as outras compartilham. Não use link simbólico para a pasta de dependências sem prova de que a stack o suporta: o carregador pode seguir o caminho real e carregar o código da outra pasta. Confirme que o comando de teste focado roda em cada worktree.
   - **Pasta de provas:** Escolha uma pasta nova dentro da pasta de testes que o executor já descobre, como `<pasta de testes>/revisao/`. Passe esse caminho aos revisores.
   - **Rodada seguinte:** Com relatório anterior de `/revisar` para o mesmo alvo, na conversa ou no handoff, esta é uma rodada seguinte. Revise o diff completo, não só o delta. A `Rodada:` é a anterior mais 1. Liste os achados anteriores para a etapa 6, com as suas provas. Com relatório de `/ajustar`, leia também o status de cada achado, `Valores alterados:`, `Achados novos:` e `Aceitos:`. Um achado que uma instrução explícita do usuário mandou não corrigir nesta conversa também conta como aceito, com o motivo da instrução ou `motivo não informado`.
   - Aplique o portão completo de `verification`, ou reutilize evidência válida para o mesmo estado. Não repita a suíte apenas por entrar na revisão.
2. **Mapa de Fluxos:** Antes dos revisores:
   - Liste os valores que o diff altera. Na rodada seguinte, inclua os valores que cada correção alterou; o relatório de `/ajustar` os lista em `Valores alterados:`.
   - Para cada valor, busque com `rg` todos os pontos que o leem ou gravam, também fora do diff: modelos, Costuras, Fronteiras, templates, regras de autorização, jobs, listeners, exports, documentos gerados, e-mail, API e testes. A lista vem da busca, não da memória.
   - Registre cada Fluxo como `valor: entrada → consumidor → saída`, com `arquivo:linha` de cada ponto.
3. **Revisão em 2 eixos:** Cada revisor lê o código conectado, completa o Mapa com os consumidores que achar e rastreia cada Fluxo até a saída. Para cada suspeita, ele escreve e executa a prova na sua worktree. Ele ordena os achados pela prioridade da seção 1. Ele devolve o status de cada arquivo do diff e de cada Fluxo no seu eixo: `verificado`, `achado` (com o título) ou `não verificado` (com o motivo). Ele termina só quando tudo tem status. Um `[BLOCKER]` não encerra o trabalho do revisor.
   - **Eixo Standards (padrões e segurança):** O perfil de stack dá os nomes de cada suspeita na stack do projeto.
     - **Carga esperada:** Procure a carga no repositório (README, filas, servidor de aplicação, agendador, deploy). Declare a carga presumida.
     - **Segurança:** Valor sensível ou ID que passa pelo cliente, sem trava e sem nova autorização no servidor. Ação mutável sem autorização.
     - **Perda de dados:** Erro engolido num bloco de captura. Várias escritas sem transação. Job ou evento disparado antes do commit da transação. Operação que, executada 2 vezes, grava, cobra ou envia em dobro: job com nova tentativa, webhook, tarefa agendada, duplo clique.
     - **Escala:** N+1 (falta de carregamento antecipado das relações). Corrida entre leitura e escrita: criação condicional sem índice único, falta de trava de linha ou de incremento atômico. Tarefa repetida em cada processo: falta de trava de servidor único, de não sobreposição ou de job único. Memória que só cresce: leitura de uma tabela grande inteira no lugar de leitura em lotes. Algoritmo O(n²) sobre entrada grande. Estado local que devia ser compartilhado: variável estática num servidor de processo longo, disco local com vários servidores.
     - **Velocidade:** Lentidão medida é `[IMPORTANTE]`. A prova mede consultas ou tempo, com o volume da carga presumida.
     - **Verificador enfraquecido:** Uma linha que o diff acrescenta com um marcador de exceção de um verificador: o comentário ou a chamada que manda a análise estática, o teste de arquitetura ou o lint ignorar um trecho.
   - **Eixo Spec e comportamento:**
     - Compare o diff com a Especificação de `/especificar`, requisito a requisito. Aponte requisito faltante. Aponte escopo extra (*scope creep*) quando uma execução mostra um comportamento que a Spec não pede ou exclui.
     - **Bug:** Resultado errado e caso de borda (vazio, zero, último item, arredondamento, fuso horário). Chamador quebrado pela mudança. Correção num só chamador, com a função compartilhada ainda errada.
     - **Teste ausente:** Lógica de risco sem teste que falhe quando ela quebra: ramo, parser, dinheiro, segurança, escrita de dados ou correção de bug. Teste que ainda passa com a Costura a devolver vazio, sem gravar nada. Peça um teste bom, não cobertura.
     - **Mapa desatualizado:** Com Mapa de Features configurado, comportamento visível alterado sem atualização do Arquivo de Feature no mesmo diff.
     - **Propriedade enfraquecida ou sem leitura:** Com registro de propriedades, uma cláusula, um valor ou uma invariante que o diff tira do modelo sem prova na nota ou no PR; um `livres`, `fixo` ou `deixaFora` novo; uma linha sincronizada cuja nota não corresponde ao diff do código coberto; um arquivo dispensado que ganhou regra.
   - **Formas de prova:**

     | Suspeita | Prova |
     |---|---|
     | Ação sem autorização | Teste na Fronteira com um usuário sem permissão: a ação passa e grava |
     | Valor do cliente sem trava | Teste na Fronteira que altera o valor e chama a ação |
     | Operação executada 2 vezes | 2 chamadas em sequência; conte gravações e envios com os fakes de e-mail, notificação e fila |
     | N+1 | Teste com 2 ou mais registros e a contagem de consultas, ou o modo da stack que proíbe o carregamento preguiçoso |
     | Erro engolido ou escrita sem transação | Falha forçada no meio da operação e conferência do que ficou gravado |
     | Bug, caso de borda ou chamador quebrado | Teste com a entrada do caso concreto |
     | Requisito faltante ou escopo extra | Teste do caso da Spec |
     | Teste ausente ou que não prova | Mutação: quebre a linha de propósito, rode o teste e mostre que ele continua verde |
     | Mapa desatualizado | Execução do comportamento e a linha do Arquivo de Feature que a contradiz |
     | Propriedade enfraquecida ou sem leitura | O modelo da base aplicado ao código do diff, ou o caso que a cláusula retirada barrava, executado e aceito |
     | Marcador de exceção novo | Mutação: remova o marcador, rode o verificador e mostre o erro que ele escondia; desfaça. Se o erro esconde um comportamento errado, prove-o também com um teste |
     | Atalho com comentário de porquê novo | Teste do caso que o atalho deixa passar |
4. **Prova (revisor):** Antes de reportar, o revisor, para cada achado:
   1. Escreve o caso concreto.
   2. Grava a prova na sua worktree, na pasta de provas, um arquivo por achado. A mutação vai num script que quebra a linha, roda o teste, mostra a saída e desfaz a quebra.
   3. Executa o comando e copia a saída. Confirma que a falha vem do caso: a asserção do caso falha, não o setup, a fábrica de dados ou o ambiente.
   4. Trata como decisão, não como achado, o atalho com limite documentado em ADR, Spec ou num comentário de porquê que já existia na base. Reporta o atalho só se a carga esperada já passa desse limite. O comentário que o diff acrescenta para justificar um atalho é suspeita, não decisão: prove o atalho como as outras suspeitas. Um limite novo se documenta em ADR ou na Spec.
   5. Propõe a menor correção que funciona e prefere a que apaga código. Não acrescenta camadas, pacotes ou configuração que o problema não exige.
   6. Descarta o que não executou: estilo, nomes, estrutura, "considere...", preocupação vaga e risco que só importa depois de uma mudança futura. Põe em `não verificado`, com o motivo, só os riscos sem prova no ambiente de teste da seção 2.
   7. Marca como `candidato a Da base`, com a prova, a falha cuja linha de causa está fora do diff. O principal decide na etapa 5.
   8. Deixa o código de produção da worktree igual ao alvo: desfaz toda mutação. Só os arquivos de prova ficam.
5. **Consolidação (agente principal):** Antes do relatório:
   1. **Reexecução:** Para cada achado, copie os arquivos de prova para a worktree limpa e execute o comando. Mantenha o achado só quando a saída mostra a falha do caso concreto, e essa falha contradiz a Spec ou a intenção. Descarte os outros, com o motivo. Junte os achados com a mesma causa raiz. Depois de cada execução, apague as provas da worktree limpa.
   2. **Base:** Execute a mesma prova na worktree da base. O defeito é da base quando as 2 condições valem: a linha que causa a falha está fora do diff, e a mesma falha acontece na base, por um caminho que já existia. A prova que não roda na base porque usa código novo não mostra a falha na base: procure o mesmo defeito por um caminho que já existia. O defeito da base sai do eixo e vai para `Da base:`.
   3. **Cobertura:** Confira se cada arquivo do diff e cada Fluxo têm status nos 2 eixos. Devolva cada lacuna a um revisor novo do mesmo eixo. Um revisor que falha, para antes do fim ou devolve outro formato não revisou: dispare um novo uma vez. Na segunda falha, marque o que falta `não verificado` e cite o eixo em `Não verificado:`. Sem subagentes, cubra a lacuna você mesmo.
   4. **Propagação:** Siga o valor de cada achado em todos os consumidores do Mapa. Inclua no achado cada local com o mesmo defeito, com a sua prova. Com correção diferente, abra outro achado.
   5. **Divergência:** Investigue até resolver, por execução: os eixos afirmam fatos opostos sobre o mesmo trecho; um consumidor aparece num eixo e falta no outro; o teste citado como prova não executa o consumidor.
   6. **Achados novos:** Aplique as etapas 4, 5.1 e 5.2 e ponha cada achado novo no eixo do seu tema. Na rodada seguinte, marque com `(perdido na rodada anterior)` o achado em código que a rodada anterior já revisava, e rastreie de novo o Fluxo inteiro desse valor. Confirme cada item de `Achados novos:` de `/ajustar` e numere o confirmado no eixo do seu tema.
   7. **Vaivém:** Na rodada seguinte, marque com `(vaivém do achado N)` o achado no trecho de uma correção de `/ajustar` que desfazer essa correção resolveria. Na **Correção**, escreva as 2 direções e, para cada uma, o trecho da Spec ou do relatório que a sustenta. `/ajustar` escolhe a direção.
   8. **Provas:** Copie as provas mantidas para `$TMPDIR/provas-<branch>-<AAAA-MM-DD>/`, com o mesmo caminho relativo. Remova as 4 worktrees com `git worktree remove --force`.
   9. **Regra:** Para cada achado mantido, confira 3 condições:
      1. O defeito é uma classe de erro que uma ferramenta determinística detecta sem executar o caso: trava do framework, teste de arquitetura, análise estática ou lint.
      2. A regra não dá falso positivo no repositório depois da correção, até onde a busca com `rg` mostra: cada ponto que ela pegaria tem o mesmo defeito.
      3. A mensagem da regra diz a correção, não só a proibição.

      Com as 3, escreva no achado `- **Regra:** <mecanismo>, <o que proíbe>, <mensagem com a correção>`. Sem uma delas, não escreva o campo. O perfil de stack dá os mecanismos, em ordem de preferência. A regra é sobre a causa raiz, que só a Consolidação junta: o revisor não escreve o campo. Sem achado, não há `Regra:`; a estrutura sem prova por execução continua fora da revisão.
   - **Critério de Fim:** Todos os arquivos e Fluxos têm status nos 2 eixos, sem lacuna nem divergência aberta, e cada achado tem a Reexecução e a execução na base. Só então escreva o relatório.
6. **Relatório:**
   - Comece com `Alvo:` (referência, branch e commit, ex.: `main...HEAD` em `feature/pedidos@3f9c2ab`). Na linha seguinte, escreva `Rodada: N`; a primeira é 1. Escreva `Modelos:` com o modelo do implementador e o dos revisores. Sem subagentes, escreva `Independência: mesmo contexto`; com o mesmo modelo, `Independência: mesmo modelo`. Depois, `O que a mudança faz:` em 2 ou 3 frases.
   - Na rodada seguinte, escreva em seguida `Achados anteriores:`, 1 linha por achado: `corrigido`, `corrigido em parte`, `não corrigido`, `não reproduz` ou `aceito`, com a prova ou o motivo. Execute de novo a prova de cada achado anterior na worktree limpa: a prova que agora passa indica `corrigido`; a que ainda falha, `não corrigido`.
     - `corrigido em parte` ou `não corrigido`: volta numerado no seu eixo e entra no `Veredito:`.
     - `não reproduz` de `/ajustar`, com a prova de que o teste executa o caso: fica fora do `Veredito:`. Só volta numerado com um caso concreto novo que o refuta.
     - `aceito`: uma instrução explícita do usuário mandou não corrigir. Fica fora do `Veredito:`, com o motivo da instrução ou `motivo não informado`. Só volta numerado com um caso concreto novo que o motivo do aceite não cobre. Não pergunte o motivo.
   - Apresente os achados sob `## Standards` e `## Spec`, cada um com seus `[BLOCKER]` e `[IMPORTANTE]`, nesta ordem. Omita o nível sem achados. Numere em sequência contínua entre os eixos, sem reordenar, para `/ajustar` citar os achados pelo número ("corrija 2 e 5"). Explique cada termo técnico na primeira vez: o leitor pode não conhecer o código.
   - Escreva cada achado neste formato, com 1 ou 2 frases curtas por parte:
     ```markdown
     2. [BLOCKER] **Pedido entra no dia errado** (`pedidos/fechar_dia:40-52`)
        - **O que é:** À meia-noite, esta Costura fecha o dia e fatura os pedidos desse dia.
        - **Problema:** A Costura lê a hora atual no fuso UTC da aplicação. Um pedido feito às 22h em São Paulo já é 01h do dia seguinte em UTC.
        - **Prova:** `<comando de teste focado> <pasta de provas>/pedido_dia_errado` imprime `esperado '2026-03-10', recebido '2026-03-11'`. A Spec exige `2026-03-10`.
        - **Correção:** Calcule o dia uma vez no fuso da loja, `America/Sao_Paulo`. Nada mais muda.
        - **Se não corrigir:** Pedidos da noite saem com a data errada, e o financeiro corrige à mão.
     ```
   - O campo `Regra:` é opcional e vem depois de **Se não corrigir**, só no achado que cumpre as 3 condições da etapa 5.9. Exemplo do campo: `- **Regra:** trava de atributo descartado no início da aplicação, proíbe gravar um atributo que o modelo descarta em silêncio, mensagem "Acrescente <atributo> aos atributos graváveis de <modelo>".`
   - Termine com:
     - 1 linha por eixo: total por nível e o pior achado.
     - `Fluxos rastreados:` 1 linha por Fluxo, com os consumidores e o status.
     - `Carga presumida:` a carga do eixo Standards.
     - `Da base:` 1 linha por defeito da base, com a prova, quando houver. Indique `/depurar` para cada um; ele não entra no encadeamento desta rodada.
     - `Descartados:` 1 linha por revisor: quantos achados saíram na Reexecução e por quê.
     - `Aceitos:` 1 linha por achado aceito, com o motivo, quando houver.
     - Sem `[BLOCKER]` nem `[IMPORTANTE]`: `Veredito: pode entregar.` Caso contrário: `Veredito: corrija 1 e 3 antes.`, com os números.
     - `Não verificado:` 1 linha por item, quando algo importante ficou sem verificação, e 1 por risco sem prova no ambiente de teste, com o motivo.
     - `Provas:` a pasta das provas mantidas.
   - Sem achados nos 2 eixos: `Alvo:`, `Rodada:`, `Modelos:`, `O que a mudança faz:`, `Sem achados. Pode entregar.`, `Fluxos rastreados:`, `Descartados:`, `Da base:` e `Aceitos:` quando houver e 1 linha com o que foi verificado.
   - Com `[BLOCKER]`, entregue o relatório completo e não execute as etapas 7 e 8.
   - **Encadeamento:** No fim da rodada, depois das etapas 7 e 8 quando elas rodam, siga sem perguntar:
     - Com `Veredito: corrija ...` antes da rodada 3: encadeie `/ajustar` com os números do veredito.
     - Com `Veredito: pode entregar.` ou `Sem achados.`: encadeie `/decidir` depois do briefing de PR.
     - **Limite de rodadas:** Na rodada 3 com `Veredito: corrija ...`, não encadeie `/ajustar`. Liste os achados abertos por nível e encadeie `/decidir`: ele registra a tentativa que não convergiu. Três rodadas sem convergir indicam, em geral, uma Spec ou um desenho errado. Não aceite achados por conta própria.
7. **Fato de segurança:** Identifique o único fato que torna a mudança segura (ex.: "a migração só adiciona uma coluna que aceita nulo"). Prove-o com um teste ou um script que executa o código real. Sem prova, escreva `não provado`.
8. **Briefing de PR (no máximo 40 linhas de alto sinal, ASD-STE100):**
   - **Por que (Why):** 1 ou 2 frases sobre o problema resolvido.
   - **O que mudou (What changed):** bullets curtos sobre as Fronteiras e as Costuras. Não liste cada arquivo: o Git já mostra.
   - **Porta de Decisão e Raio de Explosão (Blast Radius):** Classifique a mudança como **Porta de 2 Vias** (reversível sem perda de dados) ou **Porta de 1 Via** (ex.: migração destrutiva, alteração de contrato externo). Liste exatamente as rotas, tabelas e componentes que a mudança pode afetar: toda mudança toca algum. Inclua o fato de segurança com a prova ou `não provado`. Liste os achados `aceito` como **Riscos aceitos**, com o motivo.
   - **Prova de Execução (`[measured]`):** resumo do portão completo de `verification`.

## 4. No Claude Code
Use o agente customizado `revisor`, com `model: inherit` e as ferramentas `Read, Grep, Glob, Bash`. O template do implementador usa Sonnet 5.5. Se o principal também roda Sonnet, passe outro modelo (ex.: `opus`) no parâmetro `model` da delegação. Em outros ambientes, use um modelo de outro fornecedor quando o mecanismo de subagentes o oferece.

1. Copie o [template](assets/revisor.md) para `.claude/agents/revisor.md` na raiz do projeto consumidor. Se o arquivo já existe, preserve as customizações.
2. Instale `deep-modules`, `tdd-seams` e `ste100-clean-code` para o Claude Code. O campo `skills` do template pré-carrega essas disciplinas.
3. Delegue com `subagent_type: revisor`, um por eixo, na mesma mensagem. Passe o eixo, o caminho deste SKILL.md, a worktree do revisor e os Ponteiros de Contexto. Não use o tipo `fork`.
4. O revisor lê e executa só na sua worktree. Ele não executa git e grava só na pasta de provas, além da mutação que ele desfaz. O principal cria as worktrees e executa a guarda, o portão, a Reexecução, a execução na base e a prova do fato de segurança.
5. Sem o agente registrado, use o subagente geral com o mesmo contrato. Registre no relatório `Decisão autônoma: subagente geral — agente revisor não registrado; as regras "só na sua worktree" e "só no ambiente de teste" ficam só na instrução`. Criar o primeiro diretório de agentes durante a sessão pode exigir reiniciar o Claude Code.

Fonte: [subagentes do Claude Code](https://code.claude.com/docs/en/sub-agents).

## 5. Racionalizações Proibidas (Anti-Atalho)
| Desculpa do Agente | Regra Correta |
|---|---|
| "Achei um `[BLOCKER]`; paro e reporto agora." | **Proibido.** Conclua os 2 eixos e a Consolidação. Reporte todos os achados juntos. |
| "Os revisores aprovaram e os testes passam; a revisão acabou." | **Proibido.** Teste e revisor provam só o que executam ou leem. A revisão acaba no Critério de Fim. |
| "Li o código; o defeito é óbvio e não preciso executar." | **Proibido.** Sem execução, não há achado. A leitura encontra a suspeita; a execução a prova. |
| "O teste de prova falhou; o achado está provado." | **Proibido.** Confirme que a asserção do caso falhou, não o setup, a fábrica de dados ou o ambiente. |
| "O revisor provou; não preciso executar de novo." | **Proibido.** Execute cada prova na worktree limpa e na base. |
| "A mesma falha existe na base, mas é grave; ponho no `Veredito:`." | **Proibido.** O defeito da base vai para `Da base:`, com a indicação de `/depurar`. |
| "Não consigo provar; ponho em `Não verificado`." | **Proibido.** Só os riscos sem prova no ambiente de teste da seção 2 vão para `Não verificado:`. Os outros têm prova: execute-a. |
| "A função está longa e duplicada; reporto como `[IMPORTANTE]`." | **Proibido.** Estilo e estrutura ficam fora da revisão. O refactor de `/implementar` cuida deles. |
| "Rodo a prova no checkout do usuário; é mais rápido." | **Proibido.** Prove só nas worktrees de revisão. |
| "Uso o banco de desenvolvimento; os dados já estão lá." | **Proibido.** Faça a guarda e prove só no ambiente de teste. |
| "Deixo a mutação na worktree; o principal desfaz." | **Proibido.** Desfaça toda mutação antes de devolver. |
| "A lista elimina chaves repetidas; a chave está certa." | **Proibido.** Um consumidor não prova os outros. Siga a mesma chave no detalhe, nos termos, nas decisões e nos documentos. |
| "Nesta rodada, basta revisar o delta da correção." | **Proibido.** Revise o diff completo e os Fluxos que a correção toca. |
| "O diff está correto; o resto do código não mudou." | **Proibido.** Uma assinatura, um retorno ou um comportamento novo quebra chamadores fora do diff. Busque todos. |
| "O `[BLOCKER]` é simples; corrijo durante a revisão." | **Proibido.** Corrigir mistura autor e revisor e tira o achado do ciclo de prova de `/ajustar`. |
| "Junto os achados dos 2 eixos numa lista por prioridade." | **Proibido.** Um eixo mascararia o outro. |
| "Não há impacto nenhum no Raio de Explosão." | **Proibido.** Toda mudança toca alguma rota, tabela ou componente. Nomeie cada um. |
| "O raio de explosão está claro; não preciso rodar nada." | **Proibido.** Execute código que prove o fato de segurança, ou escreva `não provado`. |
| "Escrevo um PR de 200 linhas com cada arquivo modificado." | **Proibido.** O briefing tem no máximo 40 linhas de alto sinal. |
| "A correção certa é um Service, uma Interface e uma configuração nova." | **Proibido.** Proponha a menor correção. Prefira a que apaga código. |
| "O diff explica o atalho num comentário; é uma decisão documentada." | **Proibido.** Só o comentário de porquê que já existia na base vale como decisão. O comentário novo é suspeita: prove o atalho. |
| "O marcador desliga o verificador numa linha só; não é achado." | **Proibido.** O marcador novo é suspeita de verificador enfraquecido. Remova-o, rode o verificador e mostre o erro. |
| "Esta correção vale uma regra rígida para sempre." | **Proibido** sem as 3 condições da etapa 5.9. Uma regra a mais trava código correto e vira ruído. |
| "Não há subagente; reviso aqui e entrego como revisão normal." | **Proibido.** Registre a `Decisão autônoma` da revisão no mesmo contexto e escreva `Independência: mesmo contexto`. |
| "O revisor usa o mesmo modelo do implementador; é mais simples." | **Proibido** quando há outro modelo disponível. O mesmo modelo repete os mesmos pontos cegos. Sem outro modelo, escreva `Independência: mesmo modelo`. |
| "Uso um `fork` ou o revisor da rodada anterior; ele já conhece o código." | **Proibido.** Os dois herdam contexto. Use um revisor novo. |
| "O revisor do eixo Spec falhou; o eixo está sem achados." | **Proibido.** Um revisor que falha não revisou. Dispare um novo; na segunda falha, marque `não verificado`. |
| "O achado aceito apareceu de novo; numero outra vez." | **Proibido.** Ele só volta com um caso concreto novo que o motivo do aceite não cobre. |
| "A correção nova desfaz a anterior; proponho só a nova." | **Proibido.** Marque o vaivém e escreva as 2 direções, com o trecho que sustenta cada uma, para `/ajustar` escolher. |
| "Na rodada 4 ainda há achados; encadeio mais um `/ajustar`." | **Proibido.** Na rodada 3, pare o ciclo e encadeie `/decidir` pelo limite de rodadas. |

## 6. Prova de Execução (Critério de Saída)
- `[measured]` Relatório com `Alvo:` e `Rodada:`, eixos em seções próprias, sem edição do código do alvo.
- `[measured]` Guarda do ambiente de teste antes da primeira prova, com as conexões lidas.
- `[measured]` Revisores novos, cada um na sua worktree, com o diff em arquivo; ou a linha `Independência: mesmo contexto`.
- `[measured]` Linha `Modelos:` no relatório, com um modelo de revisor diferente do modelo do implementador, ou a linha `Independência: mesmo modelo`.
- `[measured]` Mapa de Fluxos por busca; status de cada arquivo e Fluxo nos 2 eixos.
- `[measured]` Consolidação concluída antes do relatório: cada prova reexecutada na worktree limpa e na base, lacunas devolvidas, achados propagados aos consumidores do mesmo valor e divergências resolvidas.
- `[measured]` Um só relatório com todos os achados provados da rodada, também com `[BLOCKER]`, e com `Descartados:` e `Da base:`.
- `[measured]` Cada achado com caso concreto, `arquivo:linha`, as 4 partes e a **Prova**, com comando e saída; busca de chamadores citada para cada assinatura, retorno ou comportamento alterado.
- `[measured]` `Regra:` só no achado que cumpre as 3 condições da etapa 5.9, escrita pelo principal.
- `[measured]` Achado `aceito` fora do `Veredito:`, com o motivo. Na rodada seguinte: diff completo, status de cada achado anterior pela prova executada de novo, Fluxos das correções rastreados e vaivém marcado com as 2 direções e o trecho que sustenta cada uma. Na rodada 3 sem `pode entregar`: `/decidir` encadeado, sem `/ajustar`.
- `[measured]` Carga presumida declarada e fato de segurança provado por execução, ou `não provado`.
- `[measured]` Portão completo de `verification` aprovado para o estado revisado, com comandos, escopos e resultados citados.
- `[measured]` Provas mantidas copiadas para a pasta de `Provas:` e worktrees removidas.
- `[measured]` Briefing de PR com o Raio de Explosão no relatório, quando as etapas 7 e 8 rodam.
- `[measured]` Encadeamento feito: `/ajustar` com os números do `Veredito:`, `/decidir` sem achados ou na rodada 3, ou o `Bloqueio:` da guarda.
