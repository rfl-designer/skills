# Operações da Carta por rastreador

Use o rastreador do destino de Tickets da configuração. Pegue o repositório do `git remote -v`. Antes da primeira criação da sessão, confira o alvo. Num fork, `gh` pode usar o repositório pai: passe sempre `--repo <dono>/<repo>` (ou `-R` no `glab`) com o alvo da configuração. Sem alvo na configuração, use o repositório do remote `origin`. Se esse repositório é de terceiros (o remote só lê, ou o `gh repo view` mostra outro dono sem permissão de escrita), use o rastreador Markdown local e grave `Decisão autônoma: rastreador local — o remote é de terceiros`. Se o alvo da configuração recusa a escrita, não troque de destino: encerre com `Bloqueio: sem escrita em <alvo> — dar acesso ou mudar o destino com /setup`.

Labels: `desbravar:carta`, `desbravar:pesquisa`, `desbravar:prototipo`, `desbravar:entrevista` e `desbravar:tarefa`. Crie as labels ausentes no alvo conferido e grave `Decisão autônoma: labels criadas` em `Notas` da Carta.

## GitHub

- **Labels:** `gh label list --search desbravar`. Para criar: `gh label create "desbravar:carta"`.
- **Carta:** `gh issue create --label desbravar:carta --title "..." --body-file <arquivo>`.
- **Ticket filho:** `gh issue create --parent <carta> --label desbravar:<tipo> ...` (`gh` 2.94 ou mais novo). Com `gh` mais antigo: `gh api --method POST repos/<dono>/<repo>/issues/<carta>/sub_issues -F sub_issue_id=<id-do-filho>`. O `<id-do-filho>` é o id numérico do banco (`gh api repos/<dono>/<repo>/issues/<n> --jq .id`), não o `#número` nem o `node_id`. Sem sub-issues, ponha o filho numa lista de tarefas no corpo da Carta e escreva `Parte de #<carta>` no topo do corpo do filho.
- **Bloqueio:** `gh issue edit <filho> --add-blocked-by <bloqueador>` (`gh` 2.94 ou mais novo). Com `gh` mais antigo: `gh api --method POST repos/<dono>/<repo>/issues/<filho>/dependencies/blocked_by -F issue_id=<id-do-bloqueador>`, com o id numérico do banco. Sem dependências de issue, escreva `Bloqueado por: #<n>, #<n>` no topo do corpo do filho.
- **Frente:** `gh api repos/<dono>/<repo>/issues/<carta>/sub_issues?per_page=100 --jq '.[] | select(.state == "open" and (.assignees | length) == 0 and .issue_dependencies_summary.blocked_by == 0) | "#\(.number) \(.title)"'`. Ganha o de maior Impacto; no empate, o primeiro na ordem da Carta. Para o Impacto, conte os tickets abertos que cada candidato bloqueia, direta ou indiretamente (`gh api repos/<dono>/<repo>/issues/<n>/dependencies/blocking`). Sem sub-issues, leia os filhos na lista de tarefas da Carta e tire os que têm responsável ou uma issue aberta na linha `Bloqueado por:`.
- **Reivindicar:** `gh issue edit <n> --add-assignee @me`, a primeira escrita da sessão no Modo B.
- **Resolver:** `gh issue comment <n> --body-file <arquivo>`, depois `gh issue close <n>`, depois a linha em `## Decisões até agora` da Carta (`gh issue edit <carta> --body-file <arquivo>`). Releia o corpo da Carta logo antes da edição: outra sessão pode tê-lo mudado.

## GitLab

- **Labels:** `glab label list`. Para criar: `glab label create --name "desbravar:carta"`.
- **Carta:** `glab issue create --label desbravar:carta --title "..." --description "..."`. Num plano com épicos nativos, um épico pode guardar a Carta; uma issue com label funciona em todos os planos.
- **Ticket filho:** `glab issue create --label desbravar:<tipo> --linked-issues <carta> --link-type relates_to`, com `Parte de #<carta>` no topo da descrição.
- **Bloqueio:** a ligação nativa de bloqueio: `glab issue note <filho> --message "/blocked_by #<bloqueador>"`. Ela existe só nos planos Premium e Ultimate. Sem ela, escreva `Bloqueado por: #<n>, #<n>` no topo da descrição.
- **Frente:** liste os filhos com `glab api projects/:id/issues/<carta>/links`. Mantenha as issues abertas com label `desbravar:<tipo>`. Tire as que têm responsável ou um bloqueador aberto: uma ligação `blocked_by` a uma issue aberta (`glab api projects/:id/issues/<filho>/links`) ou uma issue aberta na linha `Bloqueado por:`. Ganha o de maior Impacto (as ligações `blocks` a issues abertas, direta ou indiretamente); no empate, o primeiro na ordem da Carta.
- **Reivindicar:** `glab issue update <n> --assignee @me`, a primeira escrita da sessão no Modo B.
- **Resolver:** `glab issue note <n> --message "<resposta>"`, depois `glab issue close <n>`, depois a linha em `## Decisões até agora` da Carta.

## Markdown local

Pasta da Carta: `<pasta de Tickets>/desbravar-<esforço>/` quando o destino de Tickets é local; senão, `docs/desbravar/<esforço>/`.

- **Carta:** `carta.md`, com a linha `Label: desbravar:carta` no topo.
- **Ticket filho:** `tickets/NN-<slug>.md`, numerado a partir de `01`. Linhas no topo: `Tipo: <tipo>`, `Estado: aberto`, `Responsável: nenhum`.
- **Bloqueio:** a linha `Bloqueado por: NN, NN`. O ticket fica desbloqueado quando cada arquivo da lista tem `Estado: resolvido`.
- **Frente:** os arquivos de `tickets/` com `Estado: aberto`, `Responsável: nenhum` e sem bloqueador aberto. Ganha o de maior Impacto (os tickets abertos que citam o candidato em `Bloqueado por:`, direta ou indiretamente); no empate, o menor número.
- **Reivindicar:** grave `Responsável: <nome>` e `Estado: reivindicado` antes de qualquer outro trabalho.
- **Resolver:** acrescente a resposta sob o título `## Resposta`, grave `Estado: resolvido` e acrescente a linha em `## Decisões até agora` de `carta.md`.

## Pesquisa

O subagente de um ticket `pesquisa` grava os achados num arquivo Markdown, com cada fonte citada:
- **GitHub ou GitLab:** numa branch descartável `pesquisa/<slug>`. Envie a branch, sem PR: ela nunca entra na branch principal. O comentário de resolução tem o resumo e o link do arquivo na branch.
- **Markdown local:** em `pesquisa/<slug>.md`, na pasta da Carta. A seção `## Resposta` do ticket tem o resumo e o link.

Sem permissão de envio para o repositório, grave os achados no próprio comentário de resolução.
