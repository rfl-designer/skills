# Implementadores no Claude Code

O principal executa `/implementar`, coordena as Fatias e mantém o próprio modelo.
Use o agente customizado `implementador`, com `model: sonnet` e `effort: medium`.
O alias segue a versão atual do Sonnet; não fixe um número de versão. Não use
`fork`: ele herda o modelo e o histórico do principal.

## Esforço
Comece em `medium`. Baixe para `low` quando o resultado é fácil de conferir, como
um texto ou um CRUD com teste. Suba só quando a mesma Fatia falha no esforço menor.

## Registrar uma vez no projeto consumidor
1. Copie o [template](../assets/implementador.md) para `.claude/agents/implementador.md`
   na raiz do projeto consumidor. `npx skills add` instala a skill, mas não registra
   o agente. Se o arquivo já existe, preserve as customizações.
2. Instale `deep-modules`, `tdd-seams`, `verification` e `ste100-clean-code`: o campo
   `skills` do template as pré-carrega.
3. Criar o primeiro diretório de agentes durante a sessão pode exigir reiniciar o
   Claude Code.

## Delegar
- Use `subagent_type: implementador`, sem override de modelo. Cada chamada recebe uma
  Fatia e o contrato da skill.
- `CLAUDE_CODE_EFFORT_LEVEL` e políticas de modelo podem substituir o template. Se
  `/tasks` mostra outro modelo ou esforço, continue e registre o valor efetivo no
  resumo final. Não altere a variável nem a política.
- Sem o agente, ou se a conta não aceita o modelo, execute a Fatia no principal e
  registre `Decisão autônoma: ciclo no principal — <causa>`.

## Isolamento
O template não fixa `isolation: worktree`, porque o isolamento nativo pode partir da
branch padrão em vez do HEAD da sessão. Confira o commit-base e as dependências de
cada worktree antes de implementar. Não ponha 2 agentes a escrever no mesmo checkout.

Fonte: [subagentes do Claude Code](https://code.claude.com/docs/en/sub-agents).
