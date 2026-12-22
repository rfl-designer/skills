---
name: ajustar
description: Corrige os achados de um relatório de /revisar com subagentes Ajustadores. Agrupa os achados em Lotes, prova cada correção pelo tipo do achado, segue cada valor alterado até os consumidores e verifica o estado integrado uma vez. Use quando um relatório de /revisar tiver achados para corrigir, ou quando o usuário digitar /ajustar.
argument-hint: "[números dos achados, ex.: 2 5]"
---

# Corrigir os Achados da Revisão (`/ajustar`)

## Configuração e autonomia
Leia a configuração do projeto pelo ponteiro das instruções locais ou em `docs/agents/projeto.md`. Sem ela, use os defaults desta skill e cite `/setup` uma vez no resumo final. Uma instrução da sessão prevalece.

**Perfil de stack:** Se a configuração ou os manifests mostram Laravel, leia também [references/laravel.md](references/laravel.md) e passe o caminho dele a cada Ajustador. Ele dá a configuração dos verificadores, os marcadores de exceção e o lugar de cada `Regra:`. Em outra stack, use o mecanismo equivalente dela.

Decida sem perguntar, pela opção que o repositório sustenta. Grave cada escolha relevante no relatório como `Decisão autônoma: <escolha> — <motivo>`. Quando só o usuário conhece o fato, aplique a opção mais conservadora e reversível, grave `Suposição: <fato assumido> — <efeito se estiver errado>` e continue o fluxo. Se nenhuma opção é segura, não execute a ação: encerre com `Bloqueio: <causa> — <o que destrava>`.

## 1. Objetivo
Corrija os achados escolhidos do relatório de `/revisar` e prove cada correção. O principal agrupa os achados em Lotes, delega cada Lote a um Ajustador, integra os Lotes e verifica o estado integrado.

Aplique `deep-modules`, `tdd-seams`, `verification` e `ste100-clean-code`.

## 2. Termos
- **Lote:** grupo de achados que um só Ajustador corrige.
- **Valor alterado:** o que a correção muda e outro código lê: chave, ID, coluna, status, flag, regra, assinatura ou formato de retorno.
- **Regra:** verificação determinística que impede a classe de erro do achado de voltar: trava do framework, teste de arquitetura, análise estática ou lint. O campo `Regra:` do achado dá o mecanismo, a proibição e a mensagem com a correção.
- **Ocorrência antiga:** um local fora dos locais do achado que a regra pega.
- **Correção do humano:** pedido do usuário que corrige uma classe de erro do diff sem um achado do relatório, como "não use `DB::` em componente Livewire".
- **Configuração dos verificadores:** os arquivos que dizem o que os testes, a análise estática e o lint verificam: suítes, nível, baseline e regras.

## 3. Regras

**Escopo**
- **Corrija os achados escolhidos:** O argumento ou a mensagem do usuário escolhe. Sem escolha, use os achados do `Veredito:`. Um achado não escolhido continua aberto; só uma instrução explícita do usuário para não corrigir o torna aceito. Registre o motivo dela ou `motivo não informado`, sem perguntar.
- **Mande o resto à skill certa:** Um requisito que pede uma Fatia nova (tela, rota, Costura ou tabela) vai para `/implementar`. Um defeito sem causa localizada vai para `/depurar`.
- **Corrija a mesma causa em todos os locais:** Busque com `rg` o padrão do caso concreto no repositório inteiro. Um local com o mesmo defeito e a mesma correção entra no achado. Um local que pede outra correção, ou um defeito sem relação, volta como achado novo, sem correção nesta rodada.
- **Não refatore o trecho ao lado.** Aplique a menor correção que resolve o caso. Prefira a que apaga código.
- **Não mude a Spec nem um contrato externo:** Marque o achado `bloqueado`, com `Bloqueio: <mudança> — <decisão na Spec que destrava>`, e siga com os outros.
- **Decida o vaivém pela evidência:** No achado com `(vaivém do achado N)`, escolha antes de delegar a direção que a Spec ou o relatório sustenta e grave `Decisão autônoma: <direção> no vaivém do achado N — <trecho>`. Sem sustentação, aplique a mais reversível e grave a `Suposição`.

**Prova por tipo de achado**
- **Com comportamento:** parta do arquivo de prova do achado. O teste falha antes da correção pelo motivo do achado (RED) e passa depois (GREEN).
- **Teste ausente:** escreva o teste, quebre a lógica de propósito, veja o teste falhar e desfaça a quebra.
- **Mapa desatualizado:** rode o conferidor de `/mapear` e conduza a entrada afetada, segundo `verification`.
- **Propriedade enfraquecida:** restaure a cláusula ou o valor, ou registre a prova na nota. Rode o modelo e sincronize a linha.
- **Sem teste viável** (corrida, carga): registre o motivo e a prova mais próxima, marcada `parcial`.
- **Não reproduz:** se o teste passa antes da correção, altere a linha do achado de propósito. Se o teste falha, desfaça a alteração e registre `não reproduz`, com as duas saídas e a produção sem mudança. Se não falha, reescreva o teste para o caso concreto.

**Verificadores e regras**
- **Não escape de um verificador para obter verde:** nem com marcador de exceção novo, nem por outro caminho. Se a correção só fica verde assim, marque o achado `bloqueado`, com o verificador e a saída vermelha.
- **Prove cada `Regra:`:** a regra falha no código com o defeito e a saída nomeia o alvo proibido (RED); ela passa depois da correção (GREEN); e o repositório inteiro fica verde com ela. Rode a ferramenta da regra sem filtro de caminho. Uma trava da aplicação inteira só aparece na suíte: rode a suíte uma vez para essa regra.
- **A regra entra no Lote** só com o repositório verde, sem mudar a configuração dos verificadores e sem marcador de exceção. Senão, desfaça-a e devolva-a em `Regras propostas:`. Não corrija as ocorrências antigas. Sem o campo `Regra:`, não escreva regra.
- **Leve a correção do humano à regra:** Registre-a como achado `H1`, `H2` etc., com o caso concreto e os locais do diff. Escreva o campo `Regra:` quando 3 condições valem: uma ferramenta determinística detecta a classe do erro sem executar o caso; a regra não dá falso positivo no repositório depois da correção; e a mensagem dela diz a correção.

**Trabalho em paralelo**
- Use até 2 Ajustadores ao mesmo tempo, só em Lotes independentes e worktrees separados. Um worktree não isola banco, portas nem app local: isole-os ou serialize o uso.
- Cada worktree precisa do diff revisado. Com o diff sem commit, transfira-o de forma revisável ou use um Ajustador por vez no checkout atual. Não crie commit para fabricar a base.
- O Ajustador não faz commit. Com autorização da sessão, o principal faz 1 commit por Lote depois do portão integrado verde.

## 4. Preparar e delegar (principal)
1. **Relatório:** Use o relatório mais recente de `/revisar` para o mesmo alvo, da conversa ou do handoff. Os números valem só nele. Sem relatório, ou com achados sem prova, encerre com `Bloqueio: sem relatório válido de /revisar — uma rodada de /revisar destrava` e encadeie `/revisar`. Uma correção do humano não precisa de relatório.
2. **Seleção:** Registre número, nível e título de cada achado escolhido e, à parte, os que vão para outra skill. Informe um número que o relatório não tem. Com a seleção vazia, registre isso e encerre.
3. **Estado:** Confira `git status` e a linha `Alvo:`. Com outra branch no checkout, não troque de branch: encerre com `Bloqueio: checkout em <branch>, relatório de <Alvo> — o checkout na branch do Alvo destrava`. Se o código mudou depois do relatório, localize o trecho de novo; sem o trecho, marque o achado `desatualizado`.
4. **Lotes:** Junte os achados que tocam o mesmo valor, o mesmo Fluxo ou os mesmos arquivos. Delegue primeiro os Lotes com `[BLOCKER]`.
5. **Contrato:** Envie a cada Ajustador, sem o histórico do chat:
   - Os achados do Lote, copiados do relatório, com a prova e o campo `Regra:`, e os Fluxos que passam por eles.
   - Os caminhos da Spec, da configuração, das instruções locais, do perfil de stack e das 4 disciplinas.
   - O diretório de execução com o diff revisado, os arquivos sob sua responsabilidade e os comandos de verificação.
   - O formato de retorno da seção 5.

Sem subagentes, corrija um Lote por vez no agente principal e informe a limitação.

## 5. Corrigir um Lote (Ajustador)
Confirme o diretório, a base e o diff revisado. Para cada achado, obtenha a prova antes, corrija em todos os locais e obtenha a prova depois. Siga cada valor alterado até os consumidores com `rg` e confira cada um. Corrija a regressão nos seus arquivos; fora deles, devolva o local ao principal.

Depois de 2 correções com a mesma premissa sem GREEN, aplique "Ataque a premissa" de `tdd-seams`. Se a premissa vem da Correção do achado, marque-o `bloqueado`, com a prova.

Termine com o ciclo rápido de `verification` no Lote. O portão completo é do principal, no estado integrado.

Devolva neste formato, sem colar os arquivos:

```markdown
Lote: A (achados 2, 5 e 6)
Achado 2: corrigido. RED: o teste focado `agrupa itens por chave` falhou com "esperado 3 itens, recebido 4". GREEN: passou. Locais: pedidos/agrupar_itens:31, pdf/termos:18, jobs/enviar_resumo:19 (mesmo defeito, achado na busca).
Achado 5: não reproduz. O teste focado `exige assinatura` passou antes da correção. Com pedidos/exigir_assinatura:12 alterada de propósito, o teste falhou; alteração desfeita. Produção sem alteração.
Achado 6: bloqueado. Bloqueio: a correção muda o PDF dos pedidos já assinados, e a Spec não diz se ele mostra a chave antiga ou a nova — uma decisão na Spec destrava.
Regra do achado 2: testes/arquitetura/pedidos. RED: no código com o defeito, a regra `os itens não usam a chave do produto: agrupe pela chave do item` falhou com "pedidos/agrupar_itens usa produto.chave" (pedidos/agrupar_itens:31, do achado). GREEN: passou depois da correção. Repositório: verde.
Regras propostas:
- Achado 5: lint que proíbe ler a assinatura fora de pedidos/exigir_assinatura. Motivo: a regra pega 2 ocorrências antigas. Mensagem: "Leia a assinatura por exigirAssinatura()". Ocorrências antigas: pdf/termos:40, jobs/lembrete:12. Esboço: a regra, com o caminho onde ela mora.
Valores alterados: `agruparItens()` agora devolve um mapa de chave para Item. Consumidores conferidos: pedidos/detalhe:44, jobs/gerar_pdf:27.
Regressão fora do Lote: exportacoes/pedidos:52 lê o retorno antigo de `agruparItens()`.
Achados novos: cupons/aplicar:30 aceita cupom vencido; caso: cupom vencido ontem dá desconto hoje.
Ciclo rápido: teste focado 14 aprovados, formatação ok, análise estática dos arquivos alterados ok; diretório ../wt-lote-a, diff sem commit.
Pendências: achado 6.
```

## 6. Integrar e fechar (principal)
1. **Conferência:** Cada achado tem status (`corrigido`, `não reproduz` ou `bloqueado`) e a prova do seu tipo. Com prova faltante, retome o mesmo Ajustador e preserve o trabalho válido. Um achado `bloqueado` continua aberto e não para os outros.
2. **Integração:** Integre um Lote por vez. Busque de novo com `rg`, no estado integrado, os consumidores de cada valor alterado: dois Lotes podem mudar o mesmo Fluxo de formas incompatíveis. Atribua cada regressão ao Lote dono do arquivo ou a um Lote novo.
3. **Portão:** Rode uma vez o portão completo de `verification` no estado integrado.
4. **Limpeza:** Antes de remover um worktree deste fluxo, confira com `git -C <worktree> status` e o diff que todo o delta dele está integrado. Preserve o worktree com mudança não integrada e liste o caminho e o delta pendente no relatório.
5. **Relatório:** `/revisar` e `/decidir` leem estes campos pelo nome. Omita os vazios.
   - 1 linha por achado, inclusive os `H`: número, título, status (`corrigido`, `não reproduz`, `bloqueado` ou `desatualizado`) e prova.
   - `Regra do achado N: <arquivo>. RED: … GREEN: … Repositório: verde.`, só para a regra no Lote.
   - `Regras propostas:` 1 item por regra fora do Lote, com o mecanismo, o motivo, a mensagem, as ocorrências antigas com `arquivo:linha` e o esboço.
   - `Valores alterados:` 1 linha por valor, com os consumidores conferidos.
   - `Achados novos:` caso concreto e `arquivo:linha`, com a indicação de `/depurar`.
   - `Enviados a outra skill:`, `Bloqueios:` e `Aceitos:`, 1 linha por achado, com o motivo.
   - As `Decisões autônomas` e as `Suposições`.
   - `Portão:` comandos, escopo e resultado no estado integrado.
6. **Encadeamento:** Depois da rodada 1 de `/revisar`, escreva `Próximo passo: /revisar, rodada 2.` e encadeie `/revisar` no mesmo alvo. Depois da rodada 2, escreva `Próximo passo: /decidir.` e encadeie `/decidir`. Uma correção do humano sobre um diff já aprovado conta como rodada 1.

## 7. No Claude Code
Use o agente `ajustador`, com `model: sonnet` e `effort: medium`. O principal mantém o próprio modelo.

1. Copie o [template](assets/ajustador.md) para `.claude/agents/ajustador.md` no projeto consumidor. Se o arquivo já existe, preserve as customizações. Instale as 4 disciplinas, que o template pré-carrega.
2. Delegue com `subagent_type: ajustador`, sem override de modelo. Com 2 Lotes independentes, envie os 2 na mesma mensagem.
3. `CLAUDE_CODE_EFFORT_LEVEL` e políticas de modelo podem substituir o template. Se `/tasks` mostra outro modelo ou esforço, continue e registre o valor efetivo.
4. O isolamento nativo pode partir da branch padrão e não leva o diff sem commit. Confira o commit-base e o diff revisado em cada worktree.
5. Sem o agente registrado, use o subagente geral com o mesmo contrato; ele herda o modelo do principal. Criar o primeiro diretório de agentes durante a sessão pode exigir reiniciar o Claude Code.

Em outros ambientes, use os subagentes e os modelos autorizados. Não traduza nomes de modelo da Anthropic para outro provedor.

Fonte: [subagentes do Claude Code](https://code.claude.com/docs/en/sub-agents).
