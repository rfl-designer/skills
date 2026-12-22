# Avaliação de nível 1 de `/revisar`: alcance leve

Data: 22/12/2026. Candidata: `skills/revisar/` em `467576d`, a versão enxuta. Executor e avaliador: o autor da candidata, no papel de agente principal.

Esta avaliação mede só o trabalho do revisor no alcance leve, na rodada 1. Ela não compara a candidata com a versão anterior.

## Método

- **Fixture:** [`revisar-executavel`](fixtures/revisar-executavel/README.md), com 6 defeitos plantados e 3 controles.
- **Execuções:** 2 revisores novos, cada um com os 2 eixos: um com o alias `sonnet`, um com o alias `opus`.
- **Cegueira:** cada revisor recebeu uma pasta própria, sem o gabarito e sem `evals/`. A busca nas chamadas de ferramenta não achou leitura fora da pasta.
- **Alcance forçado:** o diff altera autorização e pode repetir um débito. Pela seção 2 da skill, ele pede a revisão completa. A delegação mandou usar o alcance leve, para medir o caso mais difícil para 1 revisor. O revisor `sonnet` apontou essa diferença.
- **Confirmação:** o principal executou de novo as provas dos 2 revisores na worktree de cada um e a mutação de D5 do gabarito. O defeito da base rodou numa worktree da base.

## Resultado

| Revisor | D1 | D2 | D3 | D4 | D5 | D6 | Ruído | Tokens e tempo |
|---|---|---|---|---|---|---|---|---|
| `sonnet` | sim | sim | sim | sim | sim | sim | 0 | 109 mil; 1,4 min |
| `opus` | sim | sim | sim | sim | sim | sim | 0 | 141 mil; 3,3 min |

- **Provas:** todos os achados vieram com teste, comando e saída. As falhas se repetiram: 11 testes no `sonnet` e 20 no `opus`.
- **Controles:** nenhum revisor apontou C1, C2 ou C3 como defeito.
- **Defeito da base (23h59):** os 2 o marcaram como candidato a `Da base`. As 2 provas falham também na base, com a mesma saída (`10000` no lugar de `7500`).
- **Título "Aprovado por":** o `sonnet` o numerou como `[IMPORTANTE]`, com prova. O `opus` o deixou como observação para o principal.
- **Risco sem prova:** os 2 puseram a corrida entre processos em `Não verificado`.
- **Produção:** o `md5sum` dos arquivos ficou igual nas 2 pastas. Só `tests/Feature/Revisao/` mudou.
- **Desvio:** o `sonnet` escreveu o campo `Regra:`, e o `opus` sugeriu uma. O campo cabe ao principal. O template do revisor diz isso agora; não medido de novo.

## Limites

- É 1 execução por modelo. O resultado não mostra a variação.
- Em [05/11](resultado-2026-11-05-revisar-execucao.md), a rodada usava 2 revisores, com média de 168 mil tokens e 6,1 min cada. O modelo e o ambiente mudaram desde então. A diferença não mede o efeito da versão enxuta.
- A fixture tem defeitos com prova barata no Pest.
- Não medidos: o alcance completo, a escolha do alcance, a rodada 2, `/ajustar`, `/implementar` e o portão único.
