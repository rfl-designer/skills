---
name: ensine-me
description: Ensina um tema ou explica código do repositório em Lições HTML curtas, em português ASD-STE100, com fontes citadas. Grava a Lição como arquivo HTML local por padrão; publica como artefato Claude só por instrução explícita. Use quando o usuário pedir para aprender um tema ou entender código do repositório, ou quando digitar /ensine-me.
argument-hint: "O que você quer aprender?"
---

# Ensinar em Lições Curtas (`/ensine-me`)

## Configuração do projeto
Leia a configuração apontada nas instruções do projeto; sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório. Reutilize-a enquanto não mudar. Use seus caminhos, comandos e escopo. A sessão prevalece. Sem configuração, use os defaults desta skill, registre cada um como `Decisão autônoma` e cite `/setup` uma vez no resumo final, sem bloquear a tarefa.

## Execução autônoma
Esta skill roda sem humano presente. Não pare para perguntar nem para esperar aprovação.
- **Decida pela recomendação:** Onde uma escolha caberia ao usuário, aplique a opção recomendada pelas convenções do projeto, por `deep-modules` e pelos defaults desta skill. Grave cada escolha como `Decisão autônoma: <escolha> — <motivo>` no artefato da etapa (Spec, ticket, relatório, nota ou resumo final).
- **Marque a incerteza:** Quando a escolha depende de um fato que só o usuário conhece (regra de negócio, convenção da equipe ou fato fora do repositório), aplique a opção mais conservadora e reversível e grave-a como `Suposição: <fato assumido> — <efeito se estiver errado>`. O resumo final lista todas as Suposições. Uma Suposição não para o fluxo: continue e encadeie a etapa seguinte.
- **Pare só por bloqueio:** Quando nenhuma opção é segura (falta uma credencial, uma guarda falha, ou a ação apaga dados ou publica fora do fluxo acordado), não execute a ação e não pergunte. Encerre a etapa com `Bloqueio: <causa> — <o que destrava>`.
- **A sessão prevalece:** Uma instrução explícita do usuário substitui a decisão autônoma correspondente.

## 1. Objetivo
Fazer o usuário entender e reter um tema ou um trecho do código. A unidade de ensino é a **Lição**: um HTML autocontido que ensina uma coisa só. O resultado é o entendimento do usuário, não uma mudança no código.

## 2. Regras Inegociáveis
- **Use arquivo local por padrão:** O destino padrão é o arquivo HTML local `docs/ensino/<tema>/licoes/NNNN-<nome>.html`. Publique como artefato Claude só quando o argumento ou uma instrução explícita da sessão pede artefato. `NOTAS.md` só registra o destino usado; ele não autoriza artefato.
- **Escreva em ASD-STE100:** Aplique `ste100-clean-code` à Lição e às respostas. Use voz ativa e uma instrução por frase. Limite instruções a 20 palavras e descrições a 25.
- **Use um termo para cada conceito:** Defina o termo novo no primeiro uso e mantenha-o em todas as Lições. Termos de domínio vêm do glossário configurado do projeto.
- **Não ensine da memória:** Apoie cada afirmação técnica numa fonte verificada: documentação oficial, código da versão instalada ou commit. Marque com `[inferred]` o que não tem fonte.
- **Ensine uma coisa por Lição:** A Lição cabe em cerca de 10 minutos e entrega um ganho concreto, ligado ao motivo do usuário.
- **Mostre o mecanismo concreto:** Diga o problema que a ideia resolve e como ela funciona. Uma analogia só complementa o mecanismo. Uma lista de funções é referência, não ensino.
- **Monte diagramas em série:** Com 3 ou mais partes, cada figura repete a anterior e acrescenta uma parte. Para antes e depois, use duas figuras lado a lado. Use até 6 caixas por figura e até 4 palavras por caixa.
- **Não encene:** Não escreva "TL;DR", "o ponto-chave", "esta é a parte difícil" ou "Pausa". Diga o fato.
- **Separe cobertura de aprendizagem:** Uma Lição lida não prova aprendizagem. Registre um aprendizado só com evidência.
- **Proteja dados sensíveis:** Tire da Lição chaves, senhas, tokens, dados de `.env` e dados pessoais. O artefato sai do ambiente local.
- **Não altere o projeto:** Leia o código e escreva só na pasta de ensino. Sem commit, salvo pedido explícito.

## 3. Processo
1. **Alvo e modo:** Identifique o alvo pelo argumento ou pela conversa. Se ele é ambíguo, declare sua interpretação em uma frase e continue. Escolha o modo:
   - **Explicar:** uma Lição sobre código deste repositório (subsistema, mudança, PR ou arquivo) ou sobre um conceito pontual. Sem Missão. Leia na conversa por que o usuário pergunta: vai alterar, revisar, depurar ou é novo no código. Não o interrogue. Sem motivo na conversa, escreva para quem vai ler ou alterar o código.
   - **Curso:** o usuário quer aprender um tema em várias sessões, ou a pasta do tema já tem `MISSAO.md`. Use a Missão e os Registros.
2. **Pasta de ensino:** Leia `docs/ensino/<tema>/` antes de escrever. Escreva `<tema>` e `<nome>` em kebab-case, sem acento. No código, `<tema>` é o nome do subsistema ou da mudança. Siga os [formatos](references/formatos.md). Crie cada arquivo só ao gravar o primeiro conteúdo. Uma pasta indicada pelo usuário substitui `docs/ensino/`.
3. **Destino:** Decida sem pausa, nesta ordem:
   - **Artefato Claude:** só com pedido explícito de artefato no argumento ou na sessão. A ferramenta de artefato do ambiente publica a Lição. Sem a ferramenta, informe o limite em uma frase e use arquivo local.
   - **Arquivo local:** o padrão. Grave em `docs/ensino/<tema>/licoes/NNNN-<nome>.html`, ou em `licoes/` da pasta que o usuário indicou. Ele funciona em todos os agentes e fica com o projeto.
   - **Conversa:** sem sistema de arquivos e sem pedido de artefato, ou quando o usuário recusa os dois destinos, ensine na conversa com as mesmas regras.
   - Grave a escolha como `Decisão autônoma: destino <destino> — <motivo>`.
4. **Missão (Curso):** Sem `MISSAO.md`, escreva a Missão a partir do argumento, da conversa e do código. Escreva o motivo concreto e o sucesso observável. Para cada parte que a conversa não declara, use a hipótese mais provável e grave-a como `Suposição: <hipótese> — <efeito se estiver errada>` em `MISSAO.md`. Grave sem pausa. Se a conversa muda a Missão depois, atualize `MISSAO.md` e grave um Registro.
5. **Foco da Lição:** Atenda o pedido explícito. Sem pedido, leia `REGISTROS.md` e escolha o item mais útil para a Missão. Escolha um passo além do que o usuário já domina. Pule o que ele já sabe. Trate primeiro os Registros com `Status: aberto`.
6. **Conhecimento:**
   - **Código:** Leia o código, os chamadores e os testes. Para o motivo, leia `git log`, `git blame`, PRs, ADRs e a Spec. O commit prova o que mudou e quando. O motivo é fato só quando um texto o declara. Sem esse texto, marque `[inferred]` e liste as hipóteses concorrentes.
   - **Tema:** Detecte a versão instalada no lockfile (`composer.lock`, `package-lock.json`). Leia a página oficial da série instalada, como `12.x`. Confira no changelog se o recurso existe na versão do lockfile.
   - **Ordem de autoridade:** documentação oficial, código em `vendor/` ou `node_modules/` da versão instalada, blog ou changelog oficial e referência de padrão web (MDN). Tutorial, blog pessoal e Stack Overflow não são fonte primária.
   - Registre as fontes em `FONTES.md`. Sem acesso à documentação, use o código instalado e informe o bloqueio. Não apresente memória como fato verificado.
7. **Lição:** Comece pelo [modelo](assets/licao.html). Mantenha o CSS e o JS do modelo em todas as Lições. Não carregue recurso externo. Omita a seção que não se aplica. Escreva estas seções, nesta ordem:
   1. **Pergunta:** a pergunta que a Lição responde e por que ela importa ao usuário, em até 2 frases.
   2. **Definição:** o nome comum da ideia ou do padrão e o que ele é em termos gerais. Depois, onde ele aparece neste projeto.
   3. **Mecanismo:** o problema e o funcionamento, em camadas, com a série de diagramas. Se ajudar, siga o que acontece quando o usuário faz a ação.
   4. **No projeto:** o trecho real com `arquivo:linha`.
   5. **Prática:** obrigatória no Curso. No Explicar, escreva só a pedido. Escreva de 2 a 4 questões com retorno imediato. Prefira recordação de memória a reconhecimento. Intercale um tema de Lição anterior quando existe.
   6. **Leia a seguir:** a fonte primária de maior confiança e a lista de fontes citadas. No código, a fonte primária é o arquivo ou o teste que melhor mostra o comportamento.
   7. **Próximo passo:** links para Lições anteriores do mesmo tema, o foco recomendado da próxima Lição e o lembrete de que o agente responde dúvidas na conversa.
8. **Questões:** Dê às opções de múltipla escolha o mesmo número de palavras. Varie a posição da opção correta. No erro, mostre uma pista que leva ao mecanismo, sem a resposta. Dê a cada questão copiada um `name` novo.
9. **Entrega:** Numere a Lição pelo índice de `REGISTROS.md`. Sem índice, comece em `0001`. Acrescente a Lição ao índice e grave o destino em `NOTAS.md`.
   - **Arquivo local:** Grave a Lição em `licoes/NNNN-<nome>.html`. Informe o caminho. Abra o arquivo com `open` ou `xdg-open` só em máquina local com interface gráfica.
   - **Artefato Claude:** Siga as regras da ferramenta de artefato do ambiente. Elas prevalecem sobre o modelo. Use o nome da Lição como título, em 2 a 4 palavras. Informe o link e grave-o no índice.
   - Na conversa, dê a resposta mínima completa em 1 ou 2 frases e o caminho ou o link. Não cole a Lição.
10. **Fechamento:** Termine sem esperar resposta. As questões de checagem ficam na Prática da Lição. Escreva o foco da próxima Lição no Próximo passo. Atualize só o que já tem evidência nesta conversa:
    - **Evidência:** o resumo da Prática, uma resposta na conversa ou uma declaração do usuário, já presentes. Escreva a origem no Registro. Sem evidência, declare "nenhum Registro novo".
    - `REGISTROS.md`: um Registro para cada aprendizado com evidência e para cada erro de entendimento ainda aberto.
    - `GLOSSARIO.md`: o termo do tema que o usuário já usa corretamente.
    - `NOTAS.md`: as preferências de ensino.
    - Sem sistema de arquivos, como no chat do claude.ai, entregue esses documentos na resposta como blocos Markdown. Informe no resumo que eles entram no conhecimento do projeto.
11. **Comunidade:** Quando a dúvida pede julgamento, não fato, responda e indique uma comunidade de alta reputação. Se o usuário recusa comunidades, registre em `NOTAS.md` e não indique mais.

## 4. Racionalizações Proibidas (Anti-Atalho)
| Desculpa do Agente | Regra Correta |
|---|---|
| "Conheço bem o framework; não preciso abrir a documentação." | **Proibido.** Detecte a versão instalada e cite a página oficial da série ou o código instalado. |
| "Vou esperar o usuário escolher entre arquivo e artefato." | **Proibido.** Use arquivo local. Publique artefato só com pedido explícito. |
| "`NOTAS.md` diz artefato; publico de novo como artefato." | **Proibido.** `NOTAS.md` não autoriza publicação. Sem pedido explícito nesta sessão, use arquivo local. |
| "Vou entrevistar o usuário sobre a Missão antes de começar." | **Proibido.** Escreva a Missão a partir da conversa e marque cada hipótese como `Suposição:`. Um conceito pontual usa o modo Explicar, sem Missão. |
| "Um diagrama completo no fim resume tudo." | **Proibido.** Um diagrama completo é referência. Monte a série, uma parte por figura. |
| "O usuário leu a Lição, então aprendeu." | **Proibido.** Cobertura não é aprendizagem. Registre só com evidência. |
| "A opção certa pode ser a mais detalhada." | **Proibido.** O tamanho revela a resposta. Iguale o número de palavras das opções. |
| "Vou trocar 'Costura' por 'ponto de extensão' para variar o texto." | **Proibido.** Use um termo para cada conceito, o mesmo do glossário. |
| "O commit diz 'fix: bloqueia aprovação duplicada'; o motivo deve ser concorrência." | Marque `[inferred]` e liste as hipóteses. O commit prova o que mudou, não por quê. |
| "A ferramenta de artefato falhou; vou dizer que publiquei." | **Proibido.** Informe a falha e grave a Lição como arquivo local. |
| "Vou fazer commit da Lição para não perder." | **Proibido.** Commit só com pedido explícito. |

## 5. Prova de Execução (Critério de Saída)
- `[measured]` Destino: `Decisão autônoma:` com o destino e o motivo (padrão local, pedido explícito de artefato citado ou limite do ambiente).
- `[measured]` Caminho da Lição gravada ou link do artefato publicado, com a Lição no índice de `REGISTROS.md`.
- `[measured]` Fonte para cada afirmação técnica: página oficial com série, `arquivo:linha` ou commit. O resto marcado `[inferred]`.
- `[measured]` Lição autocontida: busca por `src="http`, `<link rel=`, `url(http` e `@import` sem resultado.
- `[measured]` Questões de múltipla escolha com opções de mesmo número de palavras.
- `[measured]` Nenhum segredo na Lição: busca por `key`, `secret`, `password` e `token`, sem distinção de maiúsculas, com cada resultado revisado.
- `[measured]` `git status` sem mudança nova fora da pasta de ensino.
- `[measured]` No fechamento, sem esperar resposta: cada Registro novo com a origem da evidência, ou a declaração "nenhum Registro novo".
