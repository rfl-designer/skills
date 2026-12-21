---
name: conduzir
description: Conduz as receitas do Mapa de Features no app local, atualiza a linha Estado e separa Deriva, lacuna de condução e defeito do produto. Antes da primeira condução, prova que o app e os testes usam o banco permitido. Use para conduzir as receitas do Mapa de Features no app local depois de uma mudança, ou quando o usuário digitar /conduzir.
argument-hint: "[tudo | Domínio | Feature]"
---

# Conduzir o Mapa de Features (`/conduzir`)

## Configuração do projeto
Leia a configuração apontada nas instruções do projeto; sem ponteiro, procure `docs/agents/projeto.md` na raiz do repositório. Reutilize-a enquanto não mudar. Use seus caminhos, comandos e escopo. A sessão prevalece. Sem configuração, use os defaults desta skill, registre cada um como `Decisão autônoma` e cite `/setup` uma vez no resumo final, sem bloquear a tarefa.

**Perfil de stack:** Esta skill não assume linguagem nem framework. Se a configuração ou os manifests mostram Laravel, leia também [references/laravel.md](references/laravel.md): ele dá os comandos da guarda do banco. Sem perfil para a stack do projeto, aplique cada regra com o mecanismo equivalente da stack.

O mapa vem da linha `Mapa de Features` na tabela de destinos. Sem mapa, encerre com `Bloqueio: sem Mapa de Features — /mapear destrava`. O banco permitido vem da linha `Banco da condução`, na seção `Execução e verificação`. A guarda do banco diz como gravá-la.

## Execução autônoma
Esta skill roda sem humano presente. Não pare para perguntar nem para esperar aprovação.
- **Decida pela recomendação:** Onde uma escolha caberia ao usuário, aplique a opção recomendada pelas convenções do projeto, por `deep-modules` e pelos defaults desta skill. Grave cada escolha como `Decisão autônoma: <escolha> — <motivo>` no artefato da etapa (Spec, ticket, relatório, nota ou resumo final).
- **Marque a incerteza:** Quando a escolha depende de um fato que só o usuário conhece (regra de negócio, convenção da equipe ou fato fora do repositório), aplique a opção mais conservadora e reversível e grave-a como `Suposição: <fato assumido> — <efeito se estiver errado>`. O resumo final lista todas as Suposições. Uma Suposição não para o fluxo: continue e encadeie a etapa seguinte.
- **Pare só por bloqueio:** Quando nenhuma opção é segura (falta uma credencial, uma guarda falha, ou a ação apaga dados ou publica fora do fluxo acordado), não execute a ação e não pergunte. Encerre a etapa com `Bloqueio: <causa> — <o que destrava>`.
- **A sessão prevalece:** Uma instrução explícita do usuário substitui a decisão autônoma correspondente.

## 1. Objetivo
Provar no app o comportamento que o Mapa de Features descreve. `/mapear` escreve cada receita a partir do código, com `Estado: não conduzida`. Esta skill executa as receitas, corrige o mapa errado, reporta os defeitos do produto e atualiza a linha `Estado:`.

## 2. Termos
- **Condução:** operação do app pela tela, pelo comando ou pela rota que o usuário usa, com o resultado observado.
- **Receita:** os itens da seção `Como conduzir` de um Arquivo de Feature.
- **Diagnóstico:** os comandos do README do mapa que provam que a instância merece condução.
- **Banco permitido:** o banco que a linha `Banco da condução` da configuração autoriza para a condução, sem credenciais.
- **Deriva:** o app está certo e o mapa está errado.
- **Lacuna de condução:** o app funciona, mas a receita não o conduz.
- **Defeito do produto:** o app está errado.

## 3. Regras Inegociáveis
- **Conduza só no banco permitido:** Faça a guarda do banco antes da primeira condução. O nome do ambiente, como `local`, não prova que o banco é local.
- **Não declare condução sem condução:** A linha `Estado:` diz o que você conduziu, em que data e em que commit.
- **Conduza em série:** Só o agente principal conduz. App, banco e sessão locais são compartilhados.
- **Não altere o produto:** Escreva só no mapa, na pasta de evidências e na linha `Banco da condução`. Reporte cada defeito; não ajuste o mapa para escondê-lo.
- **Não enfraqueça a condução para passar:** Se o seed não cria um estado necessário, a condução falha. Registre a falta em `Armadilhas`.
- **Proteja dados:** Não copie segredos, senhas ou valores de arquivos de ambiente para o mapa ou para as evidências.
- **Faça commit só com autorização da sessão.**

## 4. Guarda do banco
Faça a guarda antes da primeira condução. Repita-a depois de cada mudança nos arquivos de ambiente, na configuração de teste ou no executor.

1. **App:** Leia a conexão que o app em execução usa: o nome da conexão, o host e o nome do banco. Use um comando de leitura, com o executor da configuração; o perfil de stack dá o comando. Não leia a conexão só no arquivo de ambiente: outro arquivo ou uma variável do executor pode substituir o valor.
2. **Testes:** Leia a conexão e o banco na configuração de teste do projeto. Faça este passo antes de qualquer comando de teste, inclusive um probe.

   **ATENÇÃO:** Muitos executores de teste recriam o schema antes da suíte. Num banco que não está em memória, essa recriação apaga todas as tabelas.

3. **E-mail:** Leia o mailer padrão e o host dele. Continue só com um destino que não envia e-mail real: log, memória ou um coletor local, como o Mailpit.
4. **Comparar:** Continue só quando cada conexão lida é igual à linha `Banco da condução`. Sem a linha, não conduza e não rode testes. Encerre com `Bloqueio: sem linha Banco da condução; conexões lidas: <conexão, host e banco de cada leitura> — a linha gravada na configuração destrava`. Com uma instrução explícita do usuário nesta sessão que nomeia o banco permitido, grave a linha, por exemplo:

   `- Banco da condução: app mysql em 127.0.0.1, banco loja_local; testes sqlite, banco :memory:.`

   O nome do host, o nome do banco e o nome do ambiente não autorizam uma conexão. Só a linha `Banco da condução`, ou a instrução explícita do usuário que a cria, autoriza.
5. **Parar:** Se uma leitura diverge, pare antes de qualquer condução ou comando de teste. Não mude a linha `Estado:`. Encerre com `Bloqueio: <conexão lida, sem usuário nem senha> diverge de Banco da condução — <o que falta>`.

## 5. Escolher o alcance
- `tudo`: a ordem da `Varredura completa` do README do mapa, com as jornadas no fim.
- Um Domínio ou uma Feature: só esse alcance.
- Sem argumento: as Features com `Estado:` diferente de `conduzida`. Se todas estão `conduzida`, use as Features cujo commit no `Estado:` difere do HEAD. Se todas estão no HEAD, declare `em dia` sem conduzir. Grave a escolha como `Decisão autônoma:`.

## 6. Conduzir
1. **Preparar:** Leia o README raiz do mapa: pré-condições base, convenções, `Prova e lacunas` e o contrato. Faça a guarda do banco. Depois, faça o Diagnóstico.
2. **Executar:** Para cada Feature do alcance, em série:
   - Leia o Arquivo de Feature e prepare as pré-condições.
   - Execute cada item de `Como conduzir` com o comando base e a ferramenta do README.
   - Registre a ação, o comando, o resultado e o caminho da evidência. Siga as regras de evidência de `verification`: o nome do artefato é estável, e a condução nova substitui o arquivo da mesma Sub-feature.
   - Depois de cada falha, faça o Diagnóstico de novo.
   - Sem navegador, conduza HTTP e linha de comando e marque `parcial`, com o motivo.
   - Se o app não inicia, informe o bloqueio exato e mantenha `não conduzida`.
3. **Triagem:** Classifique cada falha:
   - **Deriva:** corrija o Arquivo de Feature.
   - **Lacuna de condução:** corrija a receita, ou marque o caminho como manual, com o motivo.
   - **Defeito do produto:** reporte com o caso concreto e indique `/depurar` como próximo passo no resultado. Não altere o mapa nem o código.

   Uma diferença sem commit, Spec ou pedido que a explique é defeito do produto. Rode cada receita corrigida de novo, a partir do arquivo. Uma Âncora nova ou removida, uma Feature nova ou uma Feature removida vai para `/mapear`.
4. **Limpar:** Remova os dados que a condução criou. Desative as flags que ela ativou. Preserve as evidências.
5. **Registrar:** Atualize a linha `Estado:` de cada Feature conduzida:

   `Estado: <valor> em AAAA-MM-DD, commit <sha>[; detalhe]`

   | Valor | Quando |
   | --- | --- |
   | `conduzida` | Você conduziu cada entrada listada nesse commit e viu o resultado descrito. |
   | `parcial` | Você conduziu parte das entradas. O detalhe lista as outras e o motivo. |
   | `bloqueada` | Você tentou e uma pré-condição impediu. O detalhe diz qual. |

   Um defeito do produto não muda o Estado. O mapa continua com o comportamento esperado.
6. **Conferir:** Rode o conferidor da skill `mapear`: `python3 <pasta-da-skill-mapear>/scripts/conferir-mapa.py <destino> --evidencias=<pasta de Evidências>`. Omita `--evidencias` quando a pasta não existe. Sem a skill `mapear`, registre `conferidor: não executado`.
   - Mova cada artefato que o conferidor aponta numa pasta errada.
   - Não apague os artefatos sem Sub-feature. Liste-os no resultado como `órfãos:`, com o caminho, e grave `Decisão autônoma: órfãos mantidos — apagar evidência exige pedido explícito`. Um nome antigo, com data, também aparece nessa lista. Apague-os só com o pedido explícito do usuário nesta sessão.
7. **Resultado:** Declare um destes resultados:
   - `em dia`: cada Feature do alcance conduzida e nada para corrigir.
   - `corrigido`: um conjunto de correções provadas. Releia cada arquivo alterado.
   - `bloqueado`: a condução não terminou. Diga o que bloqueou.

## 7. Racionalizações Proibidas (Anti-Atalho)
| Desculpa do Agente | Regra Correta |
|---|---|
| "O ambiente é `local`; então o banco é local." | **Proibido.** Faça a guarda do banco. Só a linha `Banco da condução` autoriza uma conexão. |
| "Não há linha `Banco da condução`; o banco parece de teste, então gravo a linha eu mesmo." | **Proibido.** Sem a linha ou a instrução explícita do usuário, encerre com `Bloqueio:`. |
| "É só um probe; ele não grava no banco." | **Proibido.** O probe usa o banco dos testes e pode recriar o schema. Faça a guarda dos testes antes. |
| "Li o código do componente; a receita está certa." | **Proibido.** A receita fica `não conduzida` até uma condução real. |
| "O botão sumiu da tela; vou tirar a Sub-feature do mapa." | **Proibido.** Classifique primeiro. Sem commit, Spec ou pedido que explique a remoção, é defeito do produto. Reporte-o. |
| "Posso conduzir as Features em paralelo com subagentes." | **Proibido.** O agente principal conduz em série. App, banco e sessão locais são compartilhados. |
| "O seed não tem pedido entregue; vou pular esse passo." | **Proibido.** Registre a falta em `Armadilhas` e marque `parcial` ou `bloqueada`. |

## 8. Prova de Execução (Critério de Saída)
- `[measured]` Guarda do banco: a conexão do app e a dos testes, sem credenciais, e a linha `Banco da condução`; ou o `Bloqueio:` com as conexões lidas.
- `[measured]` Saída do Diagnóstico antes da primeira condução.
- `[measured]` Por condução: ação, comando, resultado e caminho da evidência.
- `[measured]` Por Feature do alcance, uma linha `Estado:` coerente com o que rodou.
- `[measured]` Saída `OK` do conferidor, com `--evidencias` quando a pasta existe, ou `não executado` com o motivo.
- `[measured]` `git status` sem mudança fora do mapa, das evidências e da linha `Banco da condução`.
- `[measured]` O resultado, as Derivas e lacunas corrigidas, os defeitos reportados e os `órfãos:` mantidos.
