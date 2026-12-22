# Perfil Laravel de `verification`

Leia este perfil só quando o projeto usa PHP com Laravel. Ele dá os comandos padrão de cada etapa do portão; a ordem continua a da skill. Os comandos da configuração do projeto prevalecem sobre estes.

## Preparar o projeto
`composer.lock`, `tests/Pest.php` e `phpunit.xml` são as referências. Respeite o executor existente, por exemplo o Sail. Confira `./vendor/bin/pint --help` e `./vendor/bin/pest --help` antes de usar opções condicionais.

Para o Pint cobrir Blade, mescle esta linha no objeto `rules` do `pint.json` do projeto, preservando as demais regras:

```json
{
    "rules": {
        "Pint/laravel_blade": true
    }
}
```

Essa configuração exige Pint com suporte a Blade e suas dependências Node/Prettier. Use `--blade` em uma execução isolada como alternativa. Se a versão não suporta Blade, use o formatador Blade já configurado ou registre o bloqueio.

## Comandos padrão do portão

No ciclo rápido, use `./vendor/bin/pint --dirty --test` com Blade habilitado, `./vendor/bin/phpstan analyse <arquivos alterados>` e o teste focado: `./vendor/bin/pest --filter=<NomeDoTeste>`.

No portão completo, uma vez no estado final:

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --memory-limit=2G
./vendor/bin/pest
```

Se Pint falhar, formate o escopo alterado e repita os checks que a edição invalidou.

## Propriedades
Use o motor PHP, [Verificador.php](../assets/propriedades/Verificador.php), com PHP 8.1 ou mais novo. O procedimento está em [propriedades.md](propriedades.md).

1. Copie `Verificador.php` para `tests/Propriedades/Verificador.php`, sem alterar o arquivo.
2. Carregue-o pelo `composer.json`, em `autoload-dev.files`, e rode `composer dump-autoload`. Sem acesso ao `composer.json`, use `require_once __DIR__.'/Propriedades/Verificador.php';` no `tests/Pest.php`.
3. Escreva um teste por máquina, em `tests/Propriedades/<Maquina>Test.php`. O modelo chama o núcleo puro da Costura, como no [exemplo do pedido](../assets/propriedades/exemplo-pedido.php).
4. Declare a Costura coberta com `mutates()` ou `covers()` no topo do arquivo (confira na documentação do Pest instalado). Assim, `--mutate` muta o código que o modelo prova.

```php
use Propriedades\Verificador;

mutates(App\Pedidos\CicloDoPedido::class);

it('o ciclo do pedido cumpre as propriedades', function () {
    $resultado = Verificador::verificar(require __DIR__.'/modelos/pedido.php');

    expect($resultado->passou())->toBeTrue($resultado->relatorio());
});
```

- O comando da linha do registro é o teste focado: `./vendor/bin/pest tests/Propriedades/<Maquina>Test.php`.
- Para ver o relatório completo fora da suíte, execute o arquivo do modelo com `php`, quando ele termina com `Verificador::rodar($modelo, $argv)`.
- Os limites (`MAX_STATES` e os outros) são variáveis de ambiente. Não os coloque no `phpunit.xml` para obter verde.
- Para o caminho do banco por estado, use `RefreshDatabase` e uma transação por estado. Mantenha o modelo pequeno.

## Qualidade dos testes
As duas medidas exigem driver de cobertura (PCOV ou Xdebug): `php -m` mostra o driver.

- **Mutação:**
  - Pest com `--mutate` no help: `./vendor/bin/pest --mutate --path=<arquivos do diff, separados por vírgula>`.
  - Infection instalado: `./vendor/bin/infection --git-diff-filter=AM --git-diff-base=<base>`.
  - Não baixe `--min` para obter verde.
- **CRAP:** `./vendor/bin/pest --coverage-clover=<arquivo fora do repositório>`. Depois, execute o `scripts/crap.py` da skill sobre esse arquivo. O relatório do PHPUnit já traz o atributo `crap`.
  - Um `match` ou `switch` com braços simples pode ficar acima do limite. Registre o motivo.
  - Para um arquivo `fora do relatório:`, confira o `<source>` do `phpunit.xml`.

## Navegador
A interface inclui Blade, Livewire, Alpine, CSS e JavaScript. `Livewire::test()` comprova a Fronteira no servidor; não executa o navegador.

- **Probe Pest Agent:** leia [pest-agent.md](pest-agent.md) se `--agent` aparece no help do Pest.
- **Regressão permanente:** use testes em `tests/Feature` ou `tests/Browser`. Confirme que a configuração do Pest inclui os testes de navegador.
- O `screenshot()` do plugin Browser grava na pasta do plugin. Mova o arquivo de prova para a pasta de Evidências, com o nome estável.
- Não grave valores de `.env` em artefatos.

## Requisitos e opcionais
- Pest, Larastan ou PHPStan e Laravel Pint.
- Para propriedades: PHP 8.1 ou mais novo. O motor não tem dependências.
- Opcional: `pestphp/pest-plugin-agent`, detectado por `pest --help`. Pest 5 exige PHP 8.4+; estas skills não o atualizam.
- Recomendado: `pestphp/pest-plugin-browser`, numa versão compatível com o Pest instalado, e Playwright.
