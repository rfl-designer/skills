# Pacote de skills: instruções para agentes

Este repositório publica skills em Markdown para Claude Code, Codex e Antigravity. Outros projetos instalam as skills daqui: uma mudança na `main` chega a eles na próxima atualização. Instalação, fluxo e catálogo estão no `README.md`.

## Estrutura

- `skills/<nome>/SKILL.md`: uma skill do plugin `rfl-skills`. `references/` guarda o texto que a skill lê sob demanda, `assets/` guarda os templates e modelos, e `scripts/` guarda os programas.
- `skills/{implementar,ajustar,revisar,leitura-independente,mapear}/assets/`: os templates dos subagentes. Os projetos os copiam para `.claude/agents/`.
- `plugins/rfl-trio/`: o plugin que só roda no herdr.
- `resources/boost/skills`: um symlink para `skills/`, que o Laravel Boost lê. Não o troque por uma cópia.
- `evals/`: cenários e resultados de avaliação. `docs/adr/`: decisões. `docs/referencias.md`: a origem de cada prática.

## Regras de uma skill

- O texto da skill não cita linguagem nem framework. O vocabulário de uma stack fica no perfil, em `references/<stack>.md`. Motivo: a mesma skill roda em projetos de outras stacks.
- Um link só aponta para dentro do diretório da própria skill. Cite outra skill pelo nome. Motivo: `npx skills add --skill` instala uma skill sozinha. Pelo mesmo motivo, o bloco de configuração e autonomia se repete em cada skill de fluxo; mantenha as cópias de acordo.
- Uma skill não para para perguntar. Ela grava `Decisão autônoma:`, `Suposição:` ou `Bloqueio:`. O validador recusa `disable-model-invocation: true`.
- Preserve o número das seções. Os templates de subagente citam seções pelo número, e agentes de outros projetos (a forja) também. Se um número mudar, corrija as citações daqui e diga na PR qual número mudou.
- Escreva a regra atual, sem contar o que mudou. O que um projeto precisa refazer vai para uma seção "Migração" do `README.md`.
- Quando uma skill entra, sai ou muda de função, atualize as tabelas do `README.md` no mesmo diff.

## Verificação

```bash
python3 -m pip install -r requirements-dev.txt
python3 scripts/validate_skills.py
python3 -m unittest discover -s tests
python3 skills/mapear/scripts/conferir-mapa.py skills/mapear/references/exemplo
claude plugin validate .
php skills/verification/assets/propriedades/exemplo-pedido.php
```

- Os testes usam Node 18+ e PHP 8.1+. Sem um deles, os testes do motor correspondente ficam pulados: diga isso na PR.
- Não há CI: a sua execução local é a única prova.
- Os comandos validam a estrutura, não o comportamento do agente. Só diga que uma skill melhorou depois de executar os cenários de `evals/cenarios.md` e gravar o resultado em `evals/`.

## Limites

- Não faça merge nem push na `main`: os projetos instalam dela.
- Não edite os arquivos `evals/resultado-*.md` antigos: eles registram o que uma versão fez.

## Escrita

Escreva skills, documentação, commits e PRs em português do Brasil, com ASD-STE100 (skill `ste100-clean-code`). O corpo do commit diz por que mudou e como você provou.
