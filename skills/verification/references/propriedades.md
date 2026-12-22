# Propriedades e verificação de modelo

Leia este arquivo quando o portão chega à etapa de propriedades, quando a Spec tem a seção `Máquina de estados`, ou quando uma mudança toca código que o registro cobre.

Um teste prova os casos que alguém escolheu. A verificação de modelo visita **todos** os estados que um modelo pequeno alcança e chama as funções reais do projeto em cada um. Ela acha o caso que ninguém escreveu, por exemplo um pagamento de 1,5 num campo que só aceita inteiros.

A ideia e o motor vêm da [100x-engineer-skill](https://github.com/DeadInternetStudios/100x-engineer-skill) (MIT). Veja [NOTICE.md](../assets/propriedades/NOTICE.md).

## 1. Quando a etapa se aplica, e o que bloqueia

A etapa se aplica quando o projeto tem o registro (`docs/agents/propriedades.tsv`, ou o caminho da linha `Propriedades` da configuração).

- **Sem registro:** a etapa é `não aplicável`. Exceção: a Spec da entrega tem a seção `Máquina de estados`. Então crie o registro com `iniciar`; o modelo e a linha fazem parte da Fatia.
- **Bloqueia a entrega:**
  - Uma verificação do modelo que falha (o teste do modelo fica vermelho).
  - Uma linha do registro em `desatualizada`, `nova` ou `ausente`.
  - Um arquivo de produção do diff, com lógica, que `lacunas` mostra como `SEM REGRA`.
- **Não bloqueia:** a stack sem motor e sem ferramenta equivalente. Use um teste de propriedade (nível `amostra`) ou registre `não verificado`, com o motivo, na evidência e no PR.

Um arquivo sem lógica (view, migração, configuração) recebe uma linha `dispensa`. Uma dispensa pode cobrir uma pasta inteira. Ela não acompanha o código: o status dela não muda quando o arquivo muda. Por isso, o revisor confere se um arquivo dispensado ganhou regra.

## 2. As 6 propriedades

A Spec responde às 6 perguntas da seção `Máquina de estados` (`especificar`). Cada resposta tem um id curto. Cada id vira uma parte do modelo e uma linha do registro.

| Propriedade | Pergunta | Onde fica no modelo |
|---|---|---|
| estado | Quais campos descrevem a coisa? | `inicio` (ou `inicios`) e a forma do array |
| transição | Quais passos existem, com quais valores? | `acoes[]`, com `aplicar` e `valores` |
| pré-condição | Quando cada passo pode acontecer? | `acoes[].pre` |
| pós-condição | O que cada passo garante no fim? | `acoes[].pos` |
| invariante | O que vale em todo estado? | `invariantes[]` |
| liveness | O que sempre acaba acontecendo? | `liveness[]` e `terminal` |

## 3. Escolher a ferramenta

Use a primeira que serve:

1. **Motor de estados explícitos**, na suíte do projeto. Para PHP, [Verificador.php](../assets/propriedades/Verificador.php). Para JavaScript e TypeScript, [property-checker.mjs](../assets/propriedades/property-checker.mjs). Ele chama o código real. Use-o para uma Costura com estado e passos.
2. **Teste de propriedade** da stack (por exemplo, fast-check, Hypothesis, Eris). Use-o para uma função sem estado, ou para uma stack sem motor. O nível é `amostra`.
3. **TLA+** com o plugin `investigar-maquinas-de-estado`. Use-o para concorrência: 2 processos ao mesmo tempo, fila com repetição, vários servidores. O modelo TLA+ não chama o código; ele prova o desenho. Registre o comando do TLC na linha.

## 4. O motor

### Instalar no projeto
Copie o motor para a pasta de testes do projeto. Não altere o arquivo copiado. Escreva o modelo num teste próprio, que importa as funções reais. O teste falha quando `passou()` é falso e mostra o relatório. Assim a suíte executa o modelo, e a ferramenta de mutação da stack mede o modelo. O perfil de stack diz onde copiar e como carregar.

O [exemplo do pedido](../assets/propriedades/exemplo-pedido.php) mostra um modelo completo: código, modelo e a chamada.

### Contrato
Os 2 motores dão as mesmas verificações, com os mesmos ids. As chaves do modelo mudam de idioma:

| PHP | JS | Significado |
|---|---|---|
| `nome` | `name` | nome do modelo ou do passo |
| `suposicoes` | `assumptions` | o que o modelo deixa fora, em frases |
| `inicio`, `inicios` | `init` | estado inicial, ou lista de estados iniciais |
| `terminal` | `terminal` | estado final, sem passos, que não é impasse |
| `acoes` | `actions` | os passos |
| `valores` | `params` | valores para tentar; lista ou função do estado |
| `pre`, `aplicar`, `pos` | `pre`, `apply`, `post` | pré-condição, função real, pós-condição |
| `recusa`: `excecao`, `igual`, `qualquer` | `refuses`: `throw`, `unchanged`, sem chave | como o código recusa um passo proibido |
| `livres`, `fixo` | `free`, `pinned` | tira um campo ou o passo da verificação `pinned`; exige uma frase |
| `deixaFora` | `leavesOut` | tira os tipos de valor da verificação `values`; exige uma frase |
| `opcional` | `optional` | passo que pode nunca acontecer |
| `invariantes[].vale` | `invariants[].holds` | regra de todo estado |
| `liveness[]`: `de`, `ate`, `justica` (`forte`, `nenhuma`) | `liveness[]`: `from`, `to`, `fairness` (`strong`, `none`) | de todo estado com `de`, o sistema chega a `ate` |

Uma cláusula devolve `true`, ou uma frase que diz o que quebrou. `false` também falha, sem frase.

| Id | Falha quando |
|---|---|
| `inv:<nome>` | um estado alcançável quebra a invariante |
| `guard:<passo>` | o código aceita o que a pré-condição proíbe, ou recusa o que ela permite, ou recusa de outro jeito que `recusa` diz |
| `post:<passo>` | uma transição quebra a pós-condição, ou devolve algo que não é estado |
| `values:<passo>` | faltam zero, negativo, fração ou valor acima do limite nos valores |
| `pinned:<passo>` | um campo que o passo muda pode ter outro valor, e todas as cláusulas continuam passando |
| `deadlock` | um estado não tem passo e não é `terminal` |
| `coverage` | um passo nunca é possível; marque `opcional` ou corrija o modelo |
| `live:<nome>` | um caminho foge de `ate` para sempre; só decide numa busca exaustiva |
| `pure` | só no JS: `apply` altera o estado que recebe (em PHP, o array passa por valor) |

Níveis: `exaustivo` (`exhaustive`) visitou todos os estados; é uma prova para este modelo e estes limites. `limitado` (`bounded`) parou num limite; não é prova, e a liveness fica "não decidida". `amostra` (`sampled`) testou só os valores escolhidos; é o nível de `pinned`.

Saída: 0 passa, 1 falha, 2 modelo inválido ou limite ilegível. Os limites são variáveis de ambiente com os mesmos nomes nos 2 motores: `MAX_STATES`, `MAX_DEPTH`, `MAX_PINS`, `MAX_OFF_MODEL`, `PROGRESS_SECONDS`. Cada falha traz o menor caminho do início até o erro.

### Escrever o modelo
- **Valores:** a lista faz parte da Spec. Inclua zero, um negativo, uma fração e um valor acima de cada limite. Um guarda só é conferido contra um valor que alguém tentou.
- **Uma cláusula por campo:** escreva uma cláusula de `pos` para cada campo que o passo muda. A verificação `pinned` acha o campo sem cláusula.
- **Recusa:** diga como o código recusa. Use `excecao` quando toda recusa lança exceção. Um passo que devolve o estado igual, em silêncio, é defeito nesse caso.
- **Em PHP, use `?:` nas cláusulas:** `cond ?: 'frase'`. Não use `cond || 'frase'`: em PHP, essa expressão sempre dá `true`, e a cláusula nunca falha. A verificação `pinned` acusa esse erro.
- **Estado é dado simples:** array, string, número, booleano. Um objeto no estado para o motor com saída 2. Converta o modelo de domínio para array na Costura do teste.
- **Modelo pequeno:** um total de 3, não de 1000. A prova vale para os limites do modelo; diga-os em `suposicoes`.
- **Poucos testes do resultado inteiro:** o modelo prova as regras. Mantenha 1 ou 2 testes de exemplo do comportamento completo, para o leitor.
- **Leia a evidência:** um modelo que passa com 3 estados não prova nada. Confira o número de estados e transições no relatório.

### Ligar o modelo ao código
`guard:` e `post:` ligam o modelo às funções reais. Uma função que o modelo não chama não está provada. Duas formas:

- **Núcleo puro (padrão):** a regra fica numa função pura dentro da Costura: recebe o estado, devolve o estado novo ou lança exceção. O Model ou o Action chama o núcleo e grava. O modelo chama o núcleo.
- **Banco por estado:** quando a regra mora na consulta, cada estado do modelo vira linhas do banco de teste, dentro de uma transação desfeita a cada estado. É mais lento: use um modelo menor e registre o tempo.

### Concorrência e repetição
O motor explora uma sequência de passos, um por vez. Ele não prova 2 processos ao mesmo tempo. Registre essa suposição em `suposicoes` e use TLA+ quando a Spec exige concorrência.

Uma repetição (job que roda de novo, webhook que chega 2 vezes) é um passo do modelo. Exemplo: `reentregar-webhook` aplica o mesmo pagamento outra vez, e a invariante prova que o total não muda.

## 5. Mutação do modelo
Um modelo que nunca falha não protege nada. A etapa de mutação do portão roda nos arquivos de produção que o modelo cobre. Um mutante que sobrevive mostra uma regra sem cláusula. Trate-o como na etapa de mutação: escreva a cláusula, apague o código, ou registre o mutante como equivalente, com o motivo.

## 6. O registro

O registro diz qual propriedade cobre qual código, e se o código mudou depois da última leitura. Ele é um TSV, um arquivo por projeto. O script é `python3 <pasta-desta-skill>/scripts/propriedades.py`. Ele nunca executa o comando de uma linha: a suíte executa os modelos.

| Coluna | Conteúdo |
|---|---|
| `id` | o id curto da Spec, sem espaços |
| `tipo` | `estado`, `transicao`, `precondicao`, `poscondicao`, `invariante`, `liveness` ou `dispensa` |
| `propriedade` | a promessa, numa frase; na dispensa, o motivo |
| `cobre` | arquivos ou pastas, separados por vírgula |
| `hash` | hash do código coberto, gravado por `sincronizar` |
| `comando` | o comando que confere a propriedade; vazio na dispensa |
| `nivel` | `exaustivo`, `limitado` ou `amostra`; vazio na dispensa |
| `commit` | commit da última sincronização |
| `nota` | o que a pessoa leu na última sincronização |

Subcomandos:

- `iniciar`: cria o registro só com o cabeçalho.
- `status`: estado de cada linha. Sai com 1 quando alguma linha não está em `vale` nem é `dispensa`.
- `cobre <arquivos>`: as linhas que cobrem cada arquivo, ou `SEM REGRA`. Execute antes de mudar lógica.
- `lacunas <arquivos>`: arquivos sem linha nem dispensa. Sai com 1 quando há algum.
- `sincronizar <id> --nota "..."`: grava o hash atual, o commit e a nota. A nota tem pelo menos 12 caracteres.

Estados de uma linha:

| Estado | Significado | O que fazer |
|---|---|---|
| `vale` | o código coberto não mudou | nada |
| `nova` | nunca sincronizada | rode o modelo verde e sincronize |
| `desatualizada` | o código coberto mudou | siga a manutenção abaixo |
| `ausente` | um caminho de `cobre` não existe | corrija `cobre` ou retire a linha |
| `dispensa` | arquivo sem regra, por decisão | nada; o revisor confere |

### Manutenção
**Linha desatualizada:** leia o diff do código coberto. Decida uma das 4 opções:

1. A mudança não toca a promessa: rode o modelo e sincronize, com o que você leu na nota.
2. A mudança cumpre a promessa de outro jeito: atualize o modelo a partir do código, rode e sincronize.
3. A mudança quebra a promessa: corrija o código. O modelo não muda.
4. A promessa mudou: a Spec mudou antes. Mude a coluna `propriedade` e o modelo, e cite a Spec na nota.

Não sincronize sem ler o diff. Não sincronize uma linha com o modelo vermelho.

**Modelo vermelho:** reproduza o contraexemplo num teste de exemplo, com o caminho que o motor imprimiu. Corrija o código. O teste de exemplo fica como regressão.

**Promessa mais fraca:** uma mudança que enfraquece uma propriedade (cláusula retirada, valor retirado de `valores`, `livres`, `fixo`, `deixaFora`) precisa de prova na nota e no PR. Sem prova, o revisor aponta.

**Retirar uma propriedade:** apague a linha. O motivo fica na mensagem do commit.

## 7. Evidência
Para cada modelo, cite: o comando, o nível, o número de estados e transições, e as suposições. Cite o resultado de `status` e de `lacunas`. Para `amostra` e `limitado`, diga o que ficou sem prova. Não grave a saída do motor como arquivo no repositório.
