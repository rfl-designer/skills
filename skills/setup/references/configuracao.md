# Estrutura da configuração do projeto

Use este formato em `docs/agents/projeto.md` ou no destino existente. Os marcadores `{{...}}` são instruções de preenchimento, não valores finais. Omita campos que não se aplicam; pendências reais levam `não confirmado` e uma ação concreta.

```markdown
# Configuração do projeto

## Escopo
- Raiz dos caminhos: raiz do repositório.
- Aplicação: {{nome e diretório relativo; ponto para a raiz}}.
- Instruções locais: {{arquivos já usados}}.

## Tecnologias
| Tecnologia | Versão resolvida/declarada | Fonte e estado da instalação | Planejado ou pendente |
| --- | --- | --- | --- |
| {{tecnologia do projeto}} | {{versão ou restrição declarada}} | {{lockfile/manifest; instalação confirmada ou não}} | {{decisão da sessão ou `Decisão autônoma`, se houver}} |

## Execução e verificação
- Diretório de execução: {{caminho relativo à raiz}}.
- Executor: {{local, contêiner, wrapper do projeto ou outro}}.
- Perfis de stack: {{`laravel`, ou `nenhum`; as skills leem o perfil em `references/` só quando esta linha o registra}}.
- URL local: {{URL existente, ou não aplicável}}.
- Feature flag: {{biblioteca, serviço ou tabela do projeto, com o comando ou a Costura que liga a flag; ou ausente}}.

| Operação | Comando ou ferramenta | Estado da prova |
| --- | --- | --- |
| Teste focado | {{comando; use <Teste> como parâmetro quando necessário}} | {{encontrado, executado ou pendente}} |
| Suíte completa | {{comando}} | {{estado}} |
| Análise estática | {{comando ou ausente}} | {{estado}} |
| Formatação | {{comando em modo de conferência; como os templates são cobertos}} | {{estado}} |
| Build | {{comando ou não aplicável}} | {{estado}} |
| Navegador | {{comando ou ferramenta disponível}} | {{estado}} |
| Mutação | {{comando da ferramenta de mutação, limitado aos arquivos do diff, ou ausente}} | {{estado}} |
| Propriedades | {{comando que executa os modelos de propriedade, por exemplo a pasta tests/Propriedades; ou ausente}} | {{estado}} |
| Relatório Clover para CRAP | {{comando que grava o relatório fora do repositório, ou ausente}} | {{estado}} |
| Probe | {{ferramenta de probe, ou ausente}} | {{estado}} |

- Capacidades condicionais: {{probe, teste de navegador, formatador de templates, medição de cobertura; detectadas ou não disponíveis}}.
- Banco da condução: {{gravada por `/conduzir`; sem credenciais}}.
- Ordem do portão: a de `verification`. Registre aqui só as exceções do projeto.

## Destinos
| Artefato | Tipo | Destino exato | Convenção |
| --- | --- | --- | --- |
| Specs | {{local, GitHub, GitLab ou outro}} | {{pasta ou host/projeto}} | {{nome ou título; como localizar a Spec}} |
| Tickets | {{escolha independente}} | {{pasta ou host/projeto}} | {{nome/título, relação com Spec e dependências}} |
| Glossário | local | {{caminho do arquivo}} | {{termos de domínio}} |
| ADRs | local | {{pasta}} | {{convenção existente ou NNNN-slug.md}} |
| Protocolos | local | {{pasta}} | {{por feature}} |
| Evidências | local | {{pasta durável}} | {{nome <domínio>/<feature>/<id-da-sub-feature>.<extensão>, sem data; política de versionamento; sem segredos}} |
| Mapa de Features | local | {{pasta; docs/features/ como sugestão}} | {{criado por /mapear; atualizar o Arquivo de Feature no mesmo diff da mudança de comportamento}} |
| Registro de Impossíveis | local | {{arquivo; IMPOSSIBLE.md na raiz como sugestão}} | {{gravado por /decidir; 1 entrada por tentativa que falhou, com a data da próxima tentativa}} |
| Registro de Propriedades | local | {{arquivo; docs/agents/propriedades.tsv como padrão}} | {{gravado pelo script de propriedades de `verification`; 1 linha por propriedade ou dispensa}} |
| Métricas de Entrega | local | {{arquivo; docs/agents/metricas.md como sugestão}} | {{gravado por /decidir; 1 linha por entrega}} |

## Acesso ao tracker
- Ferramenta: {{conector ou CLI real disponível; omita se tudo for local}}.
- Alvo: {{host e projeto/repositório exatos}}.
- Localizar, criar e atualizar: {{operações disponíveis e campos/convenções}}.
- Bloqueios de acesso: {{nenhum observado ou pendência; nunca credenciais}}.

## Organização do código
- {{pastas existentes por responsabilidade; não criar camadas por obrigação}}.

## Decisões e pendências
- {{escolhas da sessão; cada default não detectado como `Decisão autônoma: <escolha> — <motivo>`; cada pendência com a ação concreta que a resolve}}.
```

Se houver vários apps, repita as seções de tecnologias, execução e destinos dentro de cada escopo identificado por caminho. Declare destinos compartilhados uma vez e registre exceções por app. Um caminho de artefato continua relativo à raiz, mesmo quando o comando roda numa subpasta.

Exemplo de bloco nas instruções do projeto (substitua o caminho se necessário):

```markdown
<!-- skills:config:start -->
## Configuração das skills
Antes de usar o fluxo de skills, leia `docs/agents/projeto.md`.
Use o escopo da aplicação afetada e seus comandos e destinos.
Instruções explícitas da sessão prevalecem; não regrave preferências sem pedido.
<!-- skills:config:end -->
```

Uma escolha de destino da Spec nunca determina automaticamente o destino dos tickets. Configurar GitHub/GitLab não cria issues. Se faltarem informações de acesso, registre-as como pendentes. A skill que publica encerra a etapa com `Bloqueio` quando o acesso falta; ela não troca de destino.

## Política de Evidências

Registre uma política na linha `Evidências`. Recomende a primeira:

| Política | Quando usar | O que fazer |
| --- | --- | --- |
| Fora do Git | padrão | Acrescente a pasta ao `.gitignore` do projeto. Para um PR, publique os artefatos no CI com retenção limitada, por exemplo `retention-days` no GitHub Actions, ou anexe-os ao PR. A linha `Estado:` e a receita guardam o registro durável. |
| Git com substituição | o time revisa as provas no PR | Versione texto e poucas imagens. A condução nova substitui o arquivo. Cada substituição de binário aumenta o histórico do repositório. |
| Git LFS | o time precisa do histórico das imagens | Configure o LFS para os tipos binários da pasta antes do primeiro artefato. Sem LFS instalado, registre a pendência; este setup não o instala. |

Em todas as políticas, o nome do artefato é estável e sem data, e a condução nova substitui o arquivo. Não mova nem renomeie artefatos antigos sem pedido; liste no resumo final os nomes fora da convenção.

## Trio de alinhamento

Grave esta seção só quando a sessão roda no herdr ou quando o usuário pede. `/alinhar-em-trio` lê esta seção. Sem ela, a skill usa o trio padrão abaixo.

```markdown
## Trio de alinhamento
- Julgador esperado: Claude Code, `claude-fable-5-2`, esforço `medium`. Só registro: a configuração não escolhe o modelo da sessão do humano. O humano inicia o Julgador com `claude --model claude-fable-5-2 --effort medium`.
- Timeout de cada resposta: 15 minutos.
- Label: `review-for-human` (SPEC para o review assíncrono; o fluxo não espera esse review).
- Versões conferidas: {{versão do herdr e de cada CLI, com a data do `--help`}}.

| Nome | `--kind` | Diretório do pane | Argumentos depois de `--` | Estado da prova |
| --- | --- | --- | --- | --- |
| opus | claude | raiz do repositório | `--model claude-opus-5-5 --effort medium --permission-mode dontAsk --add-dir <dir-do-agente> --allowedTools "Read Grep Glob WebSearch WebFetch Write(/<dir-do-agente>/**) Edit(/<dir-do-agente>/**)"` | {{`--help` executado em AAAA-MM-DD, ou pendência}} |
| sol | codex | raiz do repositório | `-m gpt-6.1-sol -c model_reasoning_effort=medium --sandbox workspace-write -C <dir-do-agente> --ask-for-approval never --search` | {{estado}} |
| argon | agy | `<dir-do-agente>` | `--model gemini-4-argon --effort low --mode accept-edits --sandbox` | {{estado}} |
```

`<dir-do-agente>` não é um marcador de template. `/alinhar-em-trio` troca esse texto pelo caminho absoluto do diretório do agente em cada sessão. Mantenha-o na configuração final.

Os argumentos limitam a escrita de cada agente ao seu diretório e evitam diálogos de aprovação, que `/alinhar-em-trio` conta como falha. Não troque esses limites por um modo sem permissões. Se um CLI não aceita uma flag, registre a flag real que o `--help` mostra, ou a pendência.
