# Estudo: verificação formal nas skills

Data: 14/12/2026. Fonte principal: [100x-engineer-skill](https://github.com/DeadInternetStudios/100x-engineer-skill), versão 0.1.8, licença MIT.

## Pergunta

Como acrescentar a este pacote a verificação formal por bloco da 100x, sem perder a neutralidade de stack e sem duplicar o que `verification`, `tdd-seams` e `/especificar` já fazem?

## Recomendação

1. O verificador é **um teste da suíte do projeto**, não uma CLI externa. Ele chama a Costura real. Assim, a ferramenta de mutação da stack (Pest `--mutate`, Infection, Stryker) mede a força do modelo sem ferramenta nova.
2. O pacote entrega **um motor por perfil de stack**, com um contrato neutro na skill. O primeiro motor é em PHP, no perfil Laravel.
3. O pacote entrega **um registro de propriedades** (`docs/agents/propriedades.tsv`) e um script Python que detecta deriva por hash: `status`, `cobre` e `lacunas`.
4. A fonte do modelo é a seção "Máquina de estados" da Spec, que já existe. O modelo nasce antes do código, como RED.
5. A concorrência entre processos fica com `investigar-maquinas-de-estado` (TLA+). O motor cobre um processo de cada vez, mais a nova tentativa como passo do modelo.

## O que a 100x faz

| Peça | Função |
|---|---|
| 6 propriedades por bloco | Estado, transições, pré-condições, pós-condições, invariantes e liveness. Cada uma tem de poder ser falsa. |
| `property-checker.mjs` | Verificador de estados explícito, sem dependências, com 726 linhas. Visita todo estado alcançável de um modelo pequeno. Os passos chamam as funções reais do projeto. |
| Ligação ao código (`guard`) | Em cada estado e valor, o motor compara a pré-condição da Spec com o que o código faz. Falha quando o código aceita o que a Spec proíbe, ou recusa o que ela permite. |
| `refuses` | Diz como a recusa aparece: exceção ou estado igual. Sem isso, um no-op silencioso passa como recusa. |
| `values:<passo>` | Falha quando a lista de valores não tem zero, negativo, fração e valor acima do limite. |
| `pinned:<passo>` | Falha quando um campo alterado aceita outro valor e todas as verificações continuam verdes. Nível `sampled`. |
| Deadlock, passo impossível, liveness | Liveness só é decidida com busca exaustiva, sob justiça forte. |
| Contraexemplo | A menor sequência de passos até a falha. |
| Níveis | `exhaustive` (todos os estados do modelo), `bounded` (parou num limite) e `sampled` (casos escolhidos). Nunca "verificado" para `bounded` ou `sampled`. |
| Ledger (`verify/ledger.tsv`) | Uma linha por propriedade: `covers`, hash do código coberto, comando, nível, estado. Código coberto mudou: a linha fica `stale` até alguém ler a mudança e fazer `sync` com nota. |
| `verify mutate` | Planta defeitos de uma edição em cópias e conta os mortos. Uma propriedade só vale depois de falhar uma vez. |
| `verify cover` e `gaps` | Antes de mudar código com lógica, o agente pergunta qual regra o cobre. `NO RULE` inicia o procedimento. Layout e texto recebem `waive` com motivo. |
| Blocos e sistema | Cada bloco tem a sua linha. As costuras entre blocos viram pré-condições no modelo do sistema, que tem a sua linha e cobre todos os blocos. |

Uma auditoria externa plantou 92 defeitos numa execução da 100x. O verificador pegou 85. Os 7 sobreviventes tinham 3 causas: valor nunca testado, campo sem pós-condição e no-op contado como recusa. `values`, `pinned` e `refuses` nasceram dessas 3 causas ([issue 26](https://github.com/DeadInternetStudios/100x-engineer-skill/issues/26)). A lição: um motor escrito à mão pelo agente em cada projeto repete esses buracos. O pacote deve entregar o motor pronto e testado.

## O que este pacote já tem

| Peça da 100x | Equivalente local | Lacuna |
|---|---|---|
| 6 propriedades | `/especificar`, seção 4: as 6 perguntas, em lista | São prosa. Nada as executa contra o código. |
| Prova de falha | `verification`: mutação e CRAP nos arquivos do diff | Mede os testes, não um modelo. Funciona sem mudança se o modelo for um teste. |
| Teste que não pode falhar | `tdd-seams`: "apague o teste que passa com a Costura vazia" | Já é a mesma ideia. |
| Concorrência | `investigar-maquinas-de-estado` (TLA+, TLC), recomendada em `/especificar` | É auditoria; não fica no repo como regressão. |
| Repetição e um só escritor | `deep-modules`: teste de 2 execuções | Sem exploração dos estados intermediários. |
| Revisão independente | `/revisar` com outro modelo | Não confere deriva entre modelo e código. |
| Deriva | Linha `Estado:` do Mapa de Features | Por data e commit, sem hash do código coberto. |
| `cover` e `gaps` | — | Falta. |

## Decisões de desenho

### D1. Onde o verificador roda

| Opção | A favor | Contra |
|---|---|---|
| **Teste da suíte do projeto** (recomendada) | Chama a Costura real. Roda no portão sem passo novo. A mutação da stack mede o modelo. Respeita `tdd-seams`: banco real, sem mock. | Um motor por linguagem. |
| CLI externa, como a 100x | Um só motor. | Só JavaScript. A mutação da 100x só lê JS e TS. |
| Motor Python e adaptador por stack (JSON por stdin) | Um motor, testado em `tests/`. | A mutação da stack não roda o verificador. Custo de IPC por transição. |

A 3ª opção perde a vantagem principal: a mutação que já está no portão. Por isso, a 1ª.

### D2. O motor

- A skill `verification` ganha `references/propriedades.md` com o contrato do motor: as verificações da tabela acima, os níveis e o formato da saída (`FAIL <tipo>:<nome> <trilha>` e a linha final com o nível e o número de estados).
- O perfil Laravel ganha o motor em PHP como asset, para copiar em `tests/Propriedades/`. Ele roda dentro de um teste Pest.
- Para JavaScript e TypeScript, o caminho mais barato é copiar o motor da 100x, com o aviso de licença MIT num `NOTICE`.
- O pacote testa o motor com os casos da 100x: o exemplo do pedido e o defeito da issue 26.

### D3. Estado com banco

A 100x exige funções puras e estado em JSON. No Laravel, a Costura grava no banco. Há 2 caminhos:

1. **Núcleo puro dentro da Costura.** A Costura lê, chama uma função de decisão pura e grava. O motor verifica a função pura. É rápido e combina com `deep-modules`. A gravação fica com o teste comum da Costura.
2. **Estado como retrato do banco.** Para cada estado: abrir transação, montar o retrato com as fábricas, chamar a Costura, ler o retrato novo, desfazer. Prova a Costura inteira. Custa milissegundos por transição: serve para centenas de estados, não para centenas de milhares.

Recomendação: o caminho 1 por padrão, o caminho 2 quando a regra está na consulta (trava de linha, `WHERE status = ?`).

### D4. Concorrência

O motor modela um processo de cada vez. Ele cobre a nova tentativa e o webhook repetido como passos do modelo: "o job roda de novo" é uma transição, e a invariante prova o mesmo estado final. Intercalação real entre 2 processos fica com TLA+, pela skill `investigar-maquinas-de-estado`. O registro aceita qualquer comando, então o TLC também vira uma linha, com nível `exhaustive` ou `bounded`.

### D5. O registro de propriedades

`verification` diz: "não grave a prova de estado como arquivo no repositório". O registro não é prova de estado. Ele é o contrato: qual propriedade cobre qual código e com qual comando. O resultado de cada execução continua no portão e no PR.

Colunas propostas: `id`, `tipo` (uma das 6), `propriedade` (uma frase), `cobre` (arquivos), `hash`, `comando`, `nível`, `commit`, `nota`. O estado é calculado, não gravado:

- `vale`: hash igual ao código atual.
- `nova`: a linha nunca foi sincronizada.
- `desatualizada`: o código coberto mudou depois do último `sincronizar`.
- `ausente`: um caminho de `cobre` não existe.
- `dispensa`: código sem regra (layout, texto), com motivo. A dispensa não acompanha o hash: uma pasta dispensada (views, migrações) mudaria a cada commit e bloquearia o portão sem motivo. O revisor confere se um arquivo dispensado ganhou regra.

Script: `skills/verification/scripts/propriedades.py`, em Python, como `crap.py`, com testes em `tests/`. Subcomandos: `status`, `cobre <arquivo>`, `lacunas <arquivos do diff>`, `sincronizar <id> --nota`. Nenhum subcomando executa o comando de uma linha: o portão executa a suíte.

### D6. Prova de falha

A 100x grava `verify/red/<id>.txt`. Aqui, a mutação da stack já faz esse papel. Um mutante vivo num arquivo coberto por uma propriedade é um buraco no modelo. O tratamento é o mesmo da seção "Qualidade dos testes" de `verification`. No Pest, a mutação exige `covers()` ou `mutates()` no topo do arquivo de teste (a confirmar na documentação da versão do projeto). O teste do modelo declara a Costura que ele cobre.

## Encaixe no fluxo

| Skill | Mudança |
|---|---|
| `/especificar` | Cada item das 6 perguntas recebe um id curto e o nível esperado. A seção vira a fonte do modelo. |
| `/planejar` | A fatia que toca uma máquina de estados tem um critério de aceite: o modelo e a linha no registro. A Fatia de Risco pode ser o modelo. |
| `tdd-seams` | O modelo é o RED da Costura com estado. Contra a Costura vazia, ele falha em `guard`. |
| `/implementar` | Antes de mudar código com lógica, `propriedades.py cobre <arquivo>`. Sem regra: escrever a propriedade ou a dispensa. |
| `verification` | Nova etapa no portão, antes dos testes: `propriedades.py status` e `lacunas` nos arquivos do diff. A mutação existente mede o modelo. |
| `/revisar` | Achado novo: código coberto mudou e a linha não foi sincronizada com nota. Achado novo: propriedade enfraquecida no diff sem evidência. |
| `/ajustar` | Uma linha `desatualizada`: ler a mudança, atualizar o modelo pelo código, nunca pelo resultado, e sincronizar. |
| `deep-modules` | O teste de 2 execuções pode virar um passo "nova tentativa" no modelo. |

## Prova de conceito

Escrevi um motor mínimo em PHP 8.3, com cerca de 60 linhas: busca em largura, invariantes, `guard` nos 2 sentidos com `refuses: throw`, pós-condições, deadlock, `values` e a menor trilha. Modelo: o pedido da 100x (pagar, enviar, cancelar, estornar; total 3). Ele não tem liveness nem `pinned`.

| Caso | Resultado | Saída |
|---|---|---|
| Código correto | passou, `exhaustive`, 12 estados | exit 0 |
| Defeito da issue 26 (sem o teste de inteiro em `pagar`) | falhou | `FAIL guard:pagar o código aceita o que a Spec proíbe: pagar(1.5)`, exit 1 |
| O mesmo defeito, lista de valores sem fração | falhou | `FAIL values:pagar falta fração`, exit 1 |

Conclusão `[measured]`: o motor em PHP é pequeno e pega o defeito que passou na 100x 0.1.4. O caso 3 mostra por que `values` é obrigatório: sem ele, o defeito passaria em silêncio. A prova de conceito não está no repositório.

## Riscos e limites

- **O agente escreve o modelo e o código.** O modelo pode só repetir o código. Defesas: o modelo vem da Spec, que um Leitor novo leu; `guard` nos 2 sentidos; a mutação; o revisor com outro modelo.
- **Modelo pequeno.** `exhaustive` vale para os limites escolhidos (total 3, por exemplo). Os limites e o que o modelo deixa fora vão na saída, como suposições.
- **Custo em CRUD.** A verificação vale para máquinas de estado, dinheiro, permissões e protocolos. CRUD recebe dispensa com motivo. O gatilho é a seção "Máquina de estados" da Spec.
- **Manutenção do motor.** A 100x precisou de várias versões e de uma auditoria externa. O motor do pacote precisa dos mesmos testes de força.
- **Liveness e `pinned`** são as partes mais difíceis de portar. Podem ficar para uma 2ª fatia.

## Plano em fatias

1. **Contrato e motor PHP.** `verification/references/propriedades.md`, motor no perfil Laravel com invariantes, `guard`, `refuses`, pós-condições, deadlock, `values` e trilha. Testes com o exemplo do pedido e o defeito da issue 26.
2. **Registro.** `propriedades.py` com `status`, `cobre`, `lacunas` e `sincronizar`, e testes em `tests/`.
3. **Fluxo.** Mudanças em `/especificar`, `tdd-seams`, `verification` e `/revisar`. Um cenário novo em `evals/cenarios.md`.
4. **Força do motor.** `pinned`, liveness sob justiça forte, retrato do banco (D3, caminho 2).
5. **Outras stacks.** Motor JS a partir da 100x (MIT), ADR da decisão D1.

## Decisões do usuário

As 3 perguntas abertas tiveram resposta em 14/12/2026:

1. **Lugar do registro:** `docs/agents/propriedades.tsv`, perto da configuração. A linha `Propriedades` da configuração pode mudar o caminho.
2. **Bloqueio:** a política recomendada.
   - Sem registro, a etapa é `não aplicável`. Exceção: a Spec da entrega tem a seção "Máquina de estados"; então o registro nasce na Fatia.
   - Bloqueiam o commit: um modelo vermelho, uma linha `desatualizada`, `nova` ou `ausente`, e um arquivo do diff com lógica em `SEM REGRA`.
   - Não bloqueia: a stack sem motor e sem teste de propriedade. A etapa fica `não verificado`, com o motivo, como a mutação.
3. **Motor JS:** entra na 1ª entrega, como cópia sem mudança do motor da 100x.

## 1ª entrega

As fatias 1, 2 e 3 e o motor JS da fatia 5 estão nesta entrega. `pinned` e liveness saíram da fatia 4 e entraram no motor PHP. Ficam para depois: o retrato do banco (D3, caminho 2) como recurso do motor e a ADR da decisão D1.

| Peça | Caminho |
|---|---|
| Contrato e procedimento | `skills/verification/references/propriedades.md` |
| Motor PHP (porte completo, mesmos ids) | `skills/verification/assets/propriedades/Verificador.php` |
| Motor JS (cópia da 100x) e licença | `skills/verification/assets/propriedades/property-checker.mjs`, `NOTICE.md` |
| Exemplo do pedido | `skills/verification/assets/propriedades/exemplo-pedido.php` |
| Registro | `skills/verification/scripts/propriedades.py` |
| Testes | `tests/test_propriedades_motor.py`, `tests/test_propriedades_registro.py` |

Prova `[measured]`, com PHP 8.3 e Node 22:
- O exemplo passa, `exaustivo`, com 13 estados e 15 transições.
- 20 defeitos plantados, cada um com uma edição no código ou no modelo: o motor PHP acusa os 20 (saída 1).
- Uma cláusula `cond || 'frase'` em PHP sempre passa; `pinned` a acusa. Por isso a referência manda usar `?:`.
- O exemplo do motor JS passa, e os ids de verificação do PHP estão todos no JS.

## Fontes

- 100x: `docs/verification.md`, `skills/100x/references/properties.md`, `skills/100x/assets/property-checker.mjs`, `verify/ledger.tsv`.
- [Auditoria da Plain Reckoner](https://plainreckoner.com/blog/100x-engineer-skill-formal-verification-test/), citada pela 100x (não verificado: não li a página).
- Plugin `investigar-maquinas-de-estado`, instalado nesta sessão.
- Este pacote: `skills/verification`, `skills/tdd-seams`, `skills/deep-modules`, `skills/especificar`.
