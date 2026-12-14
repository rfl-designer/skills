<?php

declare(strict_types=1);

// Verificador de propriedades por estados explícitos, para PHP 8.1 ou mais novo.
// Porte do property-checker.mjs da 100x-engineer-skill (MIT, Dead Internet Studios); veja NOTICE.md nesta pasta.
// Contrato e procedimento: references/propriedades.md da skill verification.
//
// Uso num teste (Pest):
//   $resultado = \Propriedades\Verificador::verificar($modelo);
//   expect($resultado->passou())->toBeTrue($resultado->relatorio());
// Uso por linha de comando:
//   exit(\Propriedades\Verificador::rodar($modelo, $argv));
//
// Limites (variável de ambiente ou segundo argumento de verificar):
//   MAX_STATES (estados, padrão 200000), MAX_DEPTH (profundidade, sem limite), MAX_PINS (fixos, padrão 2000),
//   MAX_OFF_MODEL (foraDoModelo, padrão 2000), PROGRESS_SECONDS (progresso, padrão 15; 0 desliga).
//
// O estado é dado simples: array, string, número, booleano. Objetos são recusados, porque os estados são comparados como texto.
// Arrays em PHP passam por valor: aplicar não altera o estado que recebe. Por isso este motor não tem a verificação pure do motor JS.

namespace Propriedades;

final class ModeloInvalido extends \InvalidArgumentException
{
}

final class Resultado
{
    /**
     * @param list<array{nome: string, ok: bool, nivel: string, detalhe: string}> $verificacoes
     * @param list<string> $suposicoes
     * @param list<string> $paradas
     */
    public function __construct(
        public readonly string $modelo,
        public readonly bool $exaustivo,
        public readonly array $paradas,
        public readonly string $textoParada,
        public readonly int $estados,
        public readonly int $transicoes,
        public readonly int $profundidade,
        public readonly array $suposicoes,
        public readonly array $verificacoes,
    ) {
    }

    public function passou(): bool
    {
        foreach ($this->verificacoes as $verificacao) {
            if (!$verificacao['ok']) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> */
    public function falhas(): array
    {
        $falhas = [];
        foreach ($this->verificacoes as $verificacao) {
            if (!$verificacao['ok']) {
                $falhas[] = $verificacao['nome'];
            }
        }

        return $falhas;
    }

    public function relatorio(): string
    {
        $linhas = ['Modelo ' . $this->modelo . '. ' . $this->estados . ' estados, ' . $this->transicoes . ' transições, caminho mais longo ' . $this->profundidade . '.'];
        $linhas[] = $this->exaustivo
            ? 'Exaustivo. Todo estado alcançável foi visitado: um passe é prova para este modelo e estes limites.'
            : 'LIMITADO. ' . $this->textoParada . ' Um passe diz que nada falhou no que foi visitado; não é prova.';
        foreach ($this->suposicoes as $suposicao) {
            $linhas[] = '  supõe ' . $suposicao;
        }
        foreach ($this->verificacoes as $verificacao) {
            $linhas[] = ($verificacao['ok'] ? 'passa' : 'FALHA') . '  ' . $verificacao['nome'] . '. ' . $verificacao['detalhe'];
        }

        return implode(PHP_EOL, $linhas) . PHP_EOL;
    }

    /** @return array<string, mixed> */
    public function json(): array
    {
        return [
            'modelo' => $this->modelo,
            'motor' => Verificador::VERSAO,
            'exaustivo' => $this->exaustivo,
            'paradas' => $this->paradas,
            'estados' => $this->estados,
            'transicoes' => $this->transicoes,
            'profundidade' => $this->profundidade,
            'suposicoes' => $this->suposicoes,
            'verificacoes' => $this->verificacoes,
        ];
    }
}

final class Verificador
{
    public const VERSAO = 1;
    private const RECUSAS = ['qualquer', 'excecao', 'igual'];
    private const AMOSTRA = 8;

    /** @var array<string, mixed> */
    private array $m;
    private int|float $maxEstados;
    private int|float $maxProfundidade;
    private int $maxFixos;
    private int $maxForaDoModelo;
    private float $segundosProgresso;
    private float $inicio;
    private float $ultimoAviso;

    /** @var list<string> */
    private array $chaves = [];
    /** @var list<mixed> */
    private array $estados = [];
    /** @var list<int> */
    private array $profundidades = [];
    /** @var list<list<array{0: string, 1: int}>> */
    private array $saidas = [];
    /** @var list<array{0: int, 1: string}|null> */
    private array $pais = [];
    /** @var list<bool> */
    private array $fora = [];
    /** @var array<string, int> */
    private array $vistos = [];
    private bool $cortado = false;
    /** @var array<string, true> */
    private array $paradas = [];
    private int $contagemFora = 0;
    private int $transicoes = 0;
    /** @var array<string, array<string, mixed>> */
    private array $resultados = [];
    /** @var array<string, true> */
    private array $disparados = [];
    /** @var array<string, array<string, array{valor: mixed, permitido: bool, recusado: bool, vivo: bool}>> */
    private array $tentados = [];
    /** @var array<string, array{total: int, lista: list<array{em: int, valor: mixed, depois: mixed}>}> */
    private array $guardados = [];
    private bool $comCampos = true;

    /**
     * @param array<string, mixed> $modelo
     * @param array<string, int|float> $limites
     */
    public static function verificar(array $modelo, array $limites = []): Resultado
    {
        return (new self($modelo, $limites))->explorar();
    }

    /**
     * Imprime o relatório e devolve o código de saída: 0 passa, 1 falha, 2 modelo ilegível.
     *
     * @param array<string, mixed> $modelo
     * @param list<string> $argv
     */
    public static function rodar(array $modelo, array $argv = []): int
    {
        try {
            $resultado = self::verificar($modelo);
        } catch (ModeloInvalido $erro) {
            fwrite(STDERR, 'O modelo não pode ser lido.' . PHP_EOL . '  ' . $erro->getMessage() . PHP_EOL);

            return 2;
        }
        if (in_array('--json', $argv, true)) {
            echo json_encode($resultado->json(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION), PHP_EOL;
        } else {
            echo $resultado->relatorio();
        }

        return $resultado->passou() ? 0 : 1;
    }

    /**
     * @param array<string, mixed> $modelo
     * @param array<string, int|float> $limites
     */
    private function __construct(array $modelo, array $limites)
    {
        $this->m = $modelo;
        $problemas = [];
        $this->maxEstados = $this->limite('MAX_STATES', $limites['estados'] ?? null, 200000, 1, true, $problemas);
        $this->maxProfundidade = $this->limite('MAX_DEPTH', $limites['profundidade'] ?? null, INF, 0, true, $problemas);
        $this->maxFixos = (int) $this->limite('MAX_PINS', $limites['fixos'] ?? null, 2000, 1, true, $problemas);
        $this->maxForaDoModelo = (int) $this->limite('MAX_OFF_MODEL', $limites['foraDoModelo'] ?? null, 2000, 1, true, $problemas);
        $this->segundosProgresso = (float) $this->limite('PROGRESS_SECONDS', $limites['progresso'] ?? null, 15, 0, false, $problemas);
        if ($problemas) {
            throw new ModeloInvalido('Os limites não podem ser lidos: ' . implode('; ', $problemas));
        }
        $this->inicio = $this->ultimoAviso = microtime(true);
        $this->validar();
    }

    /** @param list<string> $problemas */
    private function limite(string $nome, int|float|null $dado, int|float $padrao, int $minimo, bool $inteiro, array &$problemas): int|float
    {
        if ($dado !== null) {
            $valor = $dado;
            $texto = (string) $dado;
        } else {
            $texto = getenv($nome);
            if ($texto === false) {
                return $padrao;
            }
            $valor = is_numeric(trim($texto)) ? 0 + trim($texto) : null;
        }
        if ($valor === INF) {
            return INF;
        }
        $ok = $valor !== null && ($inteiro ? is_int($valor) || (is_float($valor) && floor($valor) === $valor) : is_finite((float) $valor)) && $valor >= $minimo;
        if (!$ok) {
            $problemas[] = $nome . ' é um ' . ($inteiro ? 'número inteiro' : 'número') . ' a partir de ' . $minimo . ', e é ' . json_encode($texto);

            return $padrao;
        }

        return $inteiro ? (int) $valor : (float) $valor;
    }

    private function validar(): void
    {
        $m = $this->m;
        $problemas = [];
        if (!isset($m['acoes']) || !is_array($m['acoes']) || !array_is_list($m['acoes']) || $m['acoes'] === []) {
            throw new ModeloInvalido('acoes é uma lista de passos, com pelo menos um passo');
        }
        if (!isset($m['inicio']) && !isset($m['inicios'])) {
            throw new ModeloInvalido('falta inicio (um estado) ou inicios (uma lista de estados)');
        }
        if (isset($m['recusa']) && !in_array($m['recusa'], self::RECUSAS, true)) {
            $problemas[] = "recusa no modelo é 'excecao', 'igual' ou 'qualquer', e é " . self::dizer($m['recusa']);
        }
        if (array_key_exists('fixo', $m) && !self::frase($m['fixo'])) {
            $problemas[] = 'fixo no modelo recebe uma frase que diz por que os campos alterados não são perguntados. Tire a chave para manter a verificação';
        }
        $nomes = [];
        foreach ($m['acoes'] as $acao) {
            if (!is_array($acao) || !isset($acao['nome'], $acao['pre'], $acao['aplicar']) || !is_string($acao['nome'])) {
                throw new ModeloInvalido('cada passo tem nome (texto), pre e aplicar');
            }
            if (isset($nomes[$acao['nome']])) {
                $problemas[] = 'dois passos se chamam ' . $acao['nome'];
            }
            $nomes[$acao['nome']] = true;
            $em = 'o passo ' . $acao['nome'] . ': ';
            if (array_key_exists('recusa', $acao) && $acao['recusa'] !== false && !in_array($acao['recusa'], self::RECUSAS, true)) {
                $problemas[] = $em . "recusa é 'excecao', 'igual', 'qualquer' ou false, e é " . self::dizer($acao['recusa']);
            }
            if (array_key_exists('deixaFora', $acao) && !self::frase($acao['deixaFora'])) {
                $problemas[] = $em . 'deixaFora recebe uma frase que diz por que os valores ficam fora. Tire a chave para manter a verificação';
            }
            if (array_key_exists('fixo', $acao) && !self::frase($acao['fixo'])) {
                $problemas[] = $em . 'fixo recebe uma frase que diz por que os campos alterados não são perguntados. Tire a chave para manter a verificação';
            }
            if (array_key_exists('livres', $acao)) {
                $livres = $acao['livres'];
                if (!is_array($livres) || $livres === [] || array_is_list($livres) || array_filter($livres, fn ($motivo) => !self::frase($motivo))) {
                    $problemas[] = $em . "livres é ['campo' => 'motivo'], uma frase para cada campo";
                }
            }
        }
        foreach ($m['invariantes'] ?? [] as $invariante) {
            if (!is_array($invariante) || !isset($invariante['nome'], $invariante['vale'])) {
                $problemas[] = 'cada invariante tem nome e vale';
            }
        }
        foreach ($m['liveness'] ?? [] as $propriedade) {
            if (!is_array($propriedade) || !isset($propriedade['nome'], $propriedade['de'], $propriedade['ate'])) {
                $problemas[] = 'cada linha de liveness tem nome, de e ate';
            } elseif (isset($propriedade['justica']) && !in_array($propriedade['justica'], ['forte', 'nenhuma'], true)) {
                $problemas[] = "a liveness {$propriedade['nome']}: justica é 'forte' ou 'nenhuma'";
            }
        }
        if ($problemas) {
            throw new ModeloInvalido(implode('; ', $problemas));
        }
    }

    private static function frase(mixed $valor): bool
    {
        return is_string($valor) && mb_strlen(trim($valor)) >= 12;
    }

    private static function dizer(mixed $valor): string
    {
        try {
            $texto = json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $texto = get_debug_type($valor);
        }

        return mb_strlen($texto) > 150 ? mb_substr($texto, 0, 147) . '...' : $texto;
    }

    private static function lista(array $itens): string
    {
        if (count($itens) < 2) {
            return implode('', $itens);
        }
        $ultimo = array_pop($itens);

        return implode(', ', $itens) . ' e ' . $ultimo;
    }

    private static function porque(\Throwable $erro): string
    {
        return $erro->getMessage() !== '' ? $erro->getMessage() : get_class($erro);
    }

    private function canon(mixed $valor): string
    {
        try {
            return json_encode(self::ordenar($valor), JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
        } catch (\JsonException $erro) {
            throw new ModeloInvalido('um estado ou um valor não é dado simples, e os estados são comparados como texto: ' . $erro->getMessage());
        }
    }

    private static function ordenar(mixed $valor): mixed
    {
        if (is_object($valor)) {
            throw new ModeloInvalido('um estado ou um valor contém um objeto (' . get_class($valor) . '). Use arrays e escalares');
        }
        if (!is_array($valor)) {
            return $valor;
        }
        $ordenado = array_map([self::class, 'ordenar'], $valor);
        if (!array_is_list($ordenado)) {
            ksort($ordenado, SORT_STRING);
        }

        return $ordenado;
    }

    private static function veredito(mixed $valor): ?string
    {
        if ($valor === true || $valor === null) {
            return null;
        }

        return is_string($valor) ? $valor : 'é falso';
    }

    private function primeiraRuim(mixed $pos, array $argumentos): ?string
    {
        if ($pos === null) {
            return null;
        }
        $clausulas = is_array($pos) && array_is_list($pos) ? $pos : [$pos];
        foreach ($clausulas as $clausula) {
            try {
                $ruim = self::veredito($clausula(...$argumentos));
            } catch (\Throwable $erro) {
                $ruim = 'lançou: ' . self::porque($erro);
            }
            if ($ruim !== null) {
                return $ruim;
            }
        }

        return null;
    }

    private function invarianteRuim(array $invariante, mixed $estado): ?string
    {
        try {
            return self::veredito(($invariante['vale'])($estado));
        } catch (\Throwable $erro) {
            return 'lançou: ' . self::porque($erro);
        }
    }

    private function recusaDe(array $acao): string|false
    {
        $estilo = array_key_exists('recusa', $acao) ? $acao['recusa'] : ($this->m['recusa'] ?? 'qualquer');

        return $estilo === true ? 'qualquer' : $estilo;
    }

    private function registrar(string $nome): void
    {
        $this->resultados[$nome] ??= ['ok' => true, 'mais' => 0, 'contagem' => 0];
    }

    private function falhar(string $nome, string $mensagem, ?int $em, ?string $extra = null): void
    {
        $this->registrar($nome);
        if (!$this->resultados[$nome]['ok']) {
            $this->resultados[$nome]['mais']++;

            return;
        }
        $this->resultados[$nome]['ok'] = false;
        $this->resultados[$nome]['mensagem'] = $mensagem;
        $passos = $em === null ? [] : $this->caminhoAte($em);
        if ($extra !== null) {
            $passos[] = $extra;
        }
        $this->resultados[$nome]['passos'] = $passos;
    }

    /** @return list<string> */
    private function caminhoAte(int $indice): array
    {
        $passos = [];
        for ($em = $indice; $this->pais[$em] !== null; $em = $this->pais[$em][0]) {
            array_unshift($passos, $this->pais[$em][1]);
        }

        return $passos;
    }

    private function rotulo(array $acao, bool $comValor, mixed $valor): string
    {
        return $comValor ? $acao['nome'] . '(' . self::dizer($valor) . ')' : $acao['nome'];
    }

    private function progresso(callable $oque): void
    {
        if ($this->segundosProgresso <= 0) {
            return;
        }
        $agora = microtime(true);
        if ($agora - $this->ultimoAviso < $this->segundosProgresso) {
            return;
        }
        $this->ultimoAviso = $agora;
        fwrite(STDERR, 'ainda rodando depois de ' . round($agora - $this->inicio) . ' s: ' . $oque() . PHP_EOL);
    }

    private function descobrir(mixed $estado, ?int $de, ?string $rotulo): int
    {
        $chave = $this->canon($estado);
        if (isset($this->vistos[$chave])) {
            return $this->vistos[$chave];
        }
        $foraDoModelo = ($rotulo !== null && str_starts_with($rotulo, '!')) || ($de !== null && $this->fora[$de]);
        if ($foraDoModelo && $this->contagemFora >= $this->maxForaDoModelo) {
            $this->cortado = true;
            $this->paradas['fora-do-modelo'] = true;

            return -1;
        }
        if (count($this->estados) >= $this->maxEstados) {
            $this->cortado = true;
            $this->paradas['estados'] = true;

            return -1;
        }
        $indice = count($this->estados);
        $this->vistos[$chave] = $indice;
        $this->chaves[] = $chave;
        $this->estados[] = $estado;
        $this->profundidades[] = $de === null ? 0 : $this->profundidades[$de] + 1;
        $this->saidas[] = [];
        $this->fora[] = $foraDoModelo;
        if ($foraDoModelo) {
            $this->contagemFora++;
        }
        $this->pais[] = $de === null ? null : [$de, $rotulo];

        return $indice;
    }

    private static function temCampos(mixed $valor): bool
    {
        return is_array($valor) && ($valor === [] || !array_is_list($valor));
    }

    private function eEstado(mixed $valor): bool
    {
        return $valor !== null && (!$this->comCampos || self::temCampos($valor));
    }

    private function para(mixed $estado): bool
    {
        if (!isset($this->m['terminal'])) {
            return false;
        }
        try {
            return (bool) ($this->m['terminal'])($estado);
        } catch (\Throwable $erro) {
            throw new ModeloInvalido('terminal lançou em ' . self::dizer($estado) . ': ' . self::porque($erro));
        }
    }

    private function anotarTentado(string $passo, mixed $valor, bool $permitido, bool $vivo): void
    {
        $chave = $this->canon($valor);
        $linha = $this->tentados[$passo][$chave] ?? ['valor' => $valor, 'permitido' => false, 'recusado' => false, 'vivo' => false];
        if ($permitido) {
            $linha['permitido'] = true;
        } elseif ($vivo) {
            $linha['recusado'] = true;
        }
        if ($vivo) {
            $linha['vivo'] = true;
        }
        $this->tentados[$passo][$chave] = $linha;
    }

    private function guardar(string $passo, int $em, mixed $valor, mixed $depois): void
    {
        if (!$this->comCampos) {
            return;
        }
        $this->guardados[$passo] ??= ['total' => 0, 'lista' => []];
        $this->guardados[$passo]['total']++;
        if (count($this->guardados[$passo]['lista']) < $this->maxFixos) {
            $this->guardados[$passo]['lista'][] = ['em' => $em, 'valor' => $valor, 'depois' => $depois];
        }
    }

    private function explorar(): Resultado
    {
        $m = $this->m;
        try {
            $inicios = isset($m['inicios']) ? ($m['inicios'])() : [($m['inicio'])()];
        } catch (\Throwable $erro) {
            throw new ModeloInvalido('inicio lançou: ' . self::porque($erro));
        }
        if (!is_array($inicios) || !array_is_list($inicios) || $inicios === []) {
            throw new ModeloInvalido('inicios devolve uma lista de estados');
        }
        foreach ($inicios as $estado) {
            $this->descobrir($estado, null, null);
        }
        $this->comCampos = array_reduce($inicios, fn (bool $todos, $estado) => $todos && self::temCampos($estado), true);

        foreach ($m['invariantes'] ?? [] as $invariante) {
            $this->registrar('inv:' . $invariante['nome']);
        }
        foreach ($m['acoes'] as $acao) {
            $this->registrar('guard:' . $acao['nome']);
            $this->registrar('post:' . $acao['nome']);
            if ($this->comCampos) {
                $this->registrar('pinned:' . $acao['nome']);
            }
            if (array_key_exists('valores', $acao)) {
                $this->registrar('values:' . $acao['nome']);
            }
        }
        $this->registrar('deadlock');
        $this->registrar('coverage');

        for ($i = 0; $i < count($this->estados); $i++) {
            $estado = $this->estados[$i];
            if (($i & 15) === 0) {
                $this->progresso(fn () => 'visitados ' . $i . ' dos ' . count($this->estados) . ' estados achados até agora, ' . $this->transicoes . ' transições');
            }
            foreach ($m['invariantes'] ?? [] as $invariante) {
                $nome = 'inv:' . $invariante['nome'];
                $this->resultados[$nome]['contagem']++;
                $ruim = $this->invarianteRuim($invariante, $estado);
                if ($ruim !== null) {
                    $this->falhar($nome, $ruim, $i);
                }
            }
            if ($this->profundidades[$i] >= $this->maxProfundidade) {
                $this->cortado = true;
                $this->paradas['profundidade'] = true;
                continue;
            }
            $possiveis = 0;
            foreach ($m['acoes'] as $acao) {
                $possiveis += $this->tentarPasso($acao, $i, $estado);
            }
            if ($possiveis === 0 && !$this->para($estado)) {
                $this->falhar('deadlock', 'nenhum passo é possível e o modelo não chama este estado de ponto final', $i);
            }
        }

        $exaustivo = !$this->cortado;
        $nunca = [];
        foreach ($m['acoes'] as $acao) {
            if (!isset($this->disparados[$acao['nome']]) && ($acao['opcional'] ?? false) !== true) {
                $nunca[] = $acao['nome'];
            }
        }
        if ($nunca && $exaustivo) {
            $this->falhar('coverage', 'estes passos nunca foram possíveis em nenhum estado alcançável: ' . implode(', ', $nunca) . '. Confira o modelo, ou marque um passo como opcional', null);
        }

        if ($this->comCampos) {
            foreach ($m['acoes'] as $acao) {
                $this->verificarFixos($acao);
            }
        }
        foreach ($m['acoes'] as $acao) {
            if (array_key_exists('valores', $acao)) {
                $this->verificarValores($acao);
            }
        }
        foreach ($m['liveness'] ?? [] as $propriedade) {
            $this->verificarLiveness($propriedade, $exaustivo);
        }

        return $this->resultado($exaustivo);
    }

    /** @return int 1 quando o modelo permite o passo neste estado com algum valor; senão 0, somado por valor permitido */
    private function tentarPasso(array $acao, int $i, mixed $estado): int
    {
        $nome = $acao['nome'];
        $comValor = array_key_exists('valores', $acao);
        $lista = [null];
        if ($comValor) {
            try {
                $lista = is_callable($acao['valores']) ? ($acao['valores'])($estado) : $acao['valores'];
            } catch (\Throwable $erro) {
                throw new ModeloInvalido("o passo {$nome}: valores lançou em " . self::dizer($estado) . ': ' . self::porque($erro));
            }
            if (!is_array($lista) || !array_is_list($lista)) {
                throw new ModeloInvalido("o passo {$nome}: valores é uma lista, e é " . self::dizer($lista) . ' em ' . self::dizer($estado));
            }
        }
        $respostas = [];
        foreach ($lista as $valor) {
            try {
                $respostas[] = (bool) ($comValor ? ($acao['pre'])($estado, $valor) : ($acao['pre'])($estado));
            } catch (\Throwable $erro) {
                throw new ModeloInvalido("o passo {$nome}: pre lançou em " . self::dizer($estado) . ($comValor ? ' com ' . self::dizer($valor) : '') . ': ' . self::porque($erro));
            }
        }
        $vivo = in_array(true, $respostas, true);
        $permitidos = 0;
        foreach ($lista as $n => $valor) {
            $rotulo = $this->rotulo($acao, $comValor, $valor);
            $permitido = $respostas[$n];
            $args = $comValor ? [$estado, $valor] : [$estado];
            if ($comValor && !$this->fora[$i]) {
                $this->anotarTentado($nome, $valor, $permitido, $vivo);
            }
            if ($permitido) {
                $permitidos++;
                try {
                    $depois = ($acao['aplicar'])(...$args);
                } catch (\Throwable $erro) {
                    $this->falhar('guard:' . $nome, 'o modelo permite ' . $rotulo . ', mas o código recusou: ' . self::porque($erro), $i, $rotulo);
                    continue;
                }
                $this->disparados[$nome] = true;
                if (!$this->eEstado($depois)) {
                    $this->falhar('post:' . $nome, $rotulo . ' devolveu ' . self::dizer($depois) . ', e isso não é um estado' . ($this->comCampos ? ' (um array com campos)' : ''), $i, $rotulo);
                    continue;
                }
                $this->resultados['guard:' . $nome]['contagem']++;
                $this->resultados['post:' . $nome]['contagem']++;
                $ruim = $this->primeiraRuim($acao['pos'] ?? null, $comValor ? [$estado, $depois, $valor] : [$estado, $depois]);
                if ($ruim !== null) {
                    $this->falhar('post:' . $nome, $ruim, $i, $rotulo);
                }
                $alvo = $this->descobrir($depois, $i, $rotulo);
                $this->transicoes++;
                if ($alvo !== -1) {
                    $this->saidas[$i][] = [$rotulo, $alvo];
                }
                if (!$this->fora[$i]) {
                    $this->guardar($nome, $i, $valor, $depois);
                }
            } elseif (($acao['recusa'] ?? null) !== false) {
                $estilo = $this->recusaDe($acao);
                $aplicado = null;
                $lancou = false;
                try {
                    $aplicado = ($acao['aplicar'])(...$args);
                } catch (\Throwable) {
                    $lancou = true;
                }
                if ($lancou) {
                    if ($estilo === 'igual') {
                        $this->falhar('guard:' . $nome, 'o modelo proíbe ' . $rotulo . ' e espera o estado de volta igual, mas o código lançou uma exceção', $i, $rotulo);
                    } else {
                        $this->resultados['guard:' . $nome]['contagem']++;
                    }
                    continue;
                }
                if (!$this->eEstado($aplicado)) {
                    $this->falhar('guard:' . $nome, 'o modelo proíbe ' . $rotulo . ', mas o código devolveu ' . self::dizer($aplicado) . ' em vez de recusar, e isso não é um estado', $i, $rotulo);
                    continue;
                }
                if ($this->canon($aplicado) === $this->chaves[$i]) {
                    if ($estilo === 'excecao') {
                        $this->falhar('guard:' . $nome, 'o modelo proíbe ' . $rotulo . ' e espera uma exceção, mas o código devolveu o estado igual', $i, $rotulo);
                    } else {
                        $this->resultados['guard:' . $nome]['contagem']++;
                    }
                } else {
                    $this->falhar('guard:' . $nome, 'o modelo proíbe ' . $rotulo . ', mas o código aceitou e mudou o estado para ' . self::dizer($aplicado), $i, $rotulo);
                    $alvo = $this->descobrir($aplicado, $i, '!' . $rotulo);
                    $this->transicoes++;
                    if ($alvo !== -1) {
                        $this->saidas[$i][] = ['!' . $rotulo, $alvo];
                    }
                }
            }
        }

        return $permitidos;
    }

    private function verificarValores(array $acao): void
    {
        $nome = 'values:' . $acao['nome'];
        $linhas = array_values($this->tentados[$acao['nome']] ?? []);
        if ($linhas === []) {
            $this->resultados[$nome]['nota'] = 'nenhum valor foi tentado';

            return;
        }
        $mostrados = self::dizer(array_column($linhas, 'valor'));
        if (array_key_exists('deixaFora', $acao)) {
            $this->resultados[$nome]['nota'] = 'tentou ' . $mostrados . '. Alguns tipos de valor ficam fora de propósito: ' . $acao['deixaFora'];

            return;
        }
        $vivos = array_values(array_filter($linhas, fn ($linha) => $linha['vivo']));
        if ($vivos === []) {
            $this->resultados[$nome]['nota'] = 'tentou ' . $mostrados . ', mas o passo não pôde rodar em nenhum estado, e nenhuma guarda foi perguntada';

            return;
        }
        $numero = fn ($valor) => is_int($valor) || is_float($valor);
        foreach ($vivos as $linha) {
            if ($linha['permitido'] && !$numero($linha['valor'])) {
                $this->resultados[$nome]['nota'] = 'tentou ' . $mostrados . '. Nem todos são números, e zero, negativo e fração não são pedidos';

                return;
            }
        }
        $numericos = array_values(array_filter($vivos, fn ($linha) => $numero($linha['valor'])));
        $valores = array_column($numericos, 'valor');
        $aceitos = array_column(array_filter($numericos, fn ($linha) => $linha['permitido']), 'valor');
        $recusados = array_column(array_filter($numericos, fn ($linha) => $linha['recusado']), 'valor');
        $faltam = [];
        $soMortos = [];
        $tipos = [
            'zero' => fn ($valor) => $valor == 0,
            'um negativo' => fn ($valor) => $valor < 0,
            'uma fração' => fn ($valor) => is_float($valor) && is_finite($valor) && floor($valor) !== $valor,
        ];
        foreach ($tipos as $tipo => $e) {
            if (array_filter($valores, $e)) {
                continue;
            }
            $faltam[] = $tipo;
            foreach ($linhas as $linha) {
                if (!$linha['vivo'] && $numero($linha['valor']) && $e($linha['valor'])) {
                    $soMortos[] = $tipo;
                    break;
                }
            }
        }
        if ($aceitos) {
            $menor = min($aceitos);
            $maior = max($aceitos);
            if (!array_filter($recusados, fn ($valor) => $valor > $maior)) {
                $faltam[] = 'um valor acima de ' . self::dizer($maior) . ', o maior que o modelo permite';
            }
            if (!array_filter($recusados, fn ($valor) => $valor < $menor)) {
                $faltam[] = 'um valor abaixo de ' . self::dizer($menor) . ', o menor que o modelo permite';
            }
        }
        if ($faltam) {
            $so = $soMortos ? ' onde o passo pode rodar (' . self::lista($soMortos) . ' só foi tentado em estados em que pre recusa todo valor, o que não pergunta nada a nenhuma guarda)' : '';
            $this->falhar($nome, $acao['nome'] . ' foi tentado com ' . $mostrados . ' e a lista não tem ' . self::lista($faltam) . $so . '. Uma guarda contra um valor que ninguém tentou nunca é conferida, e apagá-la passaria. Ponha os valores em valores e deixe pre recusá-los, ou diga por que não chegam com deixaFora', null);

            return;
        }
        $this->resultados[$nome]['nota'] = 'tentou ' . $mostrados;
    }

    /** @return array{numeros: list<int|float>, palavras: list<string>} */
    private static function literais(mixed $funcao): array
    {
        $achados = ['numeros' => [], 'palavras' => []];
        try {
            if (is_array($funcao) && count($funcao) === 2) {
                $reflexo = new \ReflectionMethod($funcao[0], $funcao[1]);
            } elseif (is_string($funcao) && str_contains($funcao, '::')) {
                $reflexo = new \ReflectionMethod($funcao);
            } elseif ($funcao instanceof \Closure || is_string($funcao)) {
                $reflexo = new \ReflectionFunction($funcao);
            } else {
                return $achados;
            }
            $arquivo = $reflexo->getFileName();
            if ($arquivo === false || !is_readable($arquivo)) {
                return $achados;
            }
            $linhas = file($arquivo) ?: [];
            $fonte = implode('', array_slice($linhas, $reflexo->getStartLine() - 1, $reflexo->getEndLine() - $reflexo->getStartLine() + 1));
        } catch (\ReflectionException) {
            return $achados;
        }
        preg_match_all('/(?<![\w.$])\d+(?:\.\d+)?(?:[eE][+-]?\d+)?(?![\w$])/', $fonte, $numeros);
        foreach ($numeros[0] as $numero) {
            $achados['numeros'][] = preg_match('/[.eE]/', $numero) ? (float) $numero : (int) $numero;
        }
        preg_match_all('/\'((?:[^\'\\\\\n]|\\\\.)*)\'|"((?:[^"\\\\\n]|\\\\.)*)"/', $fonte, $palavras, PREG_SET_ORDER);
        foreach ($palavras as $palavra) {
            $achados['palavras'][] = ($palavra[2] ?? '') !== '' ? $palavra[2] : $palavra[1];
        }

        return $achados;
    }

    /** @return array{numeros: list<int|float>, palavras: list<string>} */
    private static function nomeadosPor(array $funcoes): array
    {
        $nomeados = ['numeros' => [], 'palavras' => []];
        foreach ($funcoes as $funcao) {
            $achados = self::literais($funcao);
            array_push($nomeados['numeros'], ...$achados['numeros']);
            array_push($nomeados['palavras'], ...$achados['palavras']);
        }

        return $nomeados;
    }

    private function percebido(array $acao, mixed $antes, mixed $depois, mixed $valor, bool $comValor): bool
    {
        if ($this->primeiraRuim($acao['pos'] ?? null, $comValor ? [$antes, $depois, $valor] : [$antes, $depois]) !== null) {
            return true;
        }
        foreach ($this->m['invariantes'] ?? [] as $invariante) {
            if ($this->invarianteRuim($invariante, $depois) !== null) {
                return true;
            }
        }

        return false;
    }

    private function verificarFixos(array $acao): void
    {
        $nome = 'pinned:' . $acao['nome'];
        $motivo = $acao['fixo'] ?? $this->m['fixo'] ?? null;
        if ($motivo !== null) {
            $this->resultados[$nome]['nota'] = 'fora de propósito: ' . $motivo;

            return;
        }
        $livro = $this->guardados[$acao['nome']] ?? null;
        if ($livro === null) {
            $this->resultados[$nome]['nota'] = 'o passo nunca rodou, e nenhum campo foi perguntado';

            return;
        }
        // A amostra de cada campo: até 8 valores do próprio campo nos estados do modelo.
        $amostra = [];
        $cortados = [];
        foreach ($this->estados as $em => $estado) {
            if ($this->fora[$em]) {
                continue;
            }
            foreach ($estado as $campo => $valor) {
                $chave = $this->canon($valor);
                if (count($amostra[$campo] ?? []) < self::AMOSTRA) {
                    $amostra[$campo][$chave] = $valor;
                } elseif (!isset($amostra[$campo][$chave])) {
                    $cortados[$campo] = true;
                }
            }
        }
        $pos = $acao['pos'] ?? [];
        $daInvariante = self::nomeadosPor(array_map(fn ($invariante) => $invariante['vale'], $this->m['invariantes'] ?? []));
        $doPasso = self::nomeadosPor(is_array($pos) && array_is_list($pos) ? $pos : [$pos]);
        $livres = $acao['livres'] ?? [];
        $comValor = array_key_exists('valores', $acao);
        $perguntados = [];
        $soltos = [];
        $rejeitados = 0;
        $maximo = 0;
        foreach ($livro['lista'] as $feitas => $transicao) {
            $antes = $this->estados[$transicao['em']];
            $depois = $transicao['depois'];
            if ((($feitas + 1) & 7) === 0) {
                $this->progresso(fn () => 'perguntando quais campos ' . $acao['nome'] . ' fixa, ' . ($feitas + 1) . ' de ' . count($livro['lista']) . ' transições');
            }
            if ($this->percebido($acao, $antes, $depois, $transicao['valor'], $comValor)) {
                $rejeitados++;
                continue;
            }
            foreach (array_unique(array_merge(array_keys($antes), array_keys($depois)), SORT_REGULAR) as $campo) {
                $igual = array_key_exists($campo, $antes) && array_key_exists($campo, $depois) && $this->canon($antes[$campo]) === $this->canon($depois[$campo]);
                if ($igual || array_key_exists($campo, $livres)) {
                    continue;
                }
                $perguntados[$campo] = true;
                if (isset($soltos[$campo])) {
                    continue;
                }
                $atual = $depois[$campo] ?? null;
                $outros = $amostra[$campo] ?? [];
                $somar = function (mixed $valor) use (&$outros): void {
                    $outros[$this->canon($valor)] = $valor;
                };
                if ((is_int($atual) || is_float($atual)) && is_finite((float) $atual)) {
                    $somar($atual + 1);
                    $somar($atual - 1);
                    foreach ([...$doPasso['numeros'], ...$daInvariante['numeros']] as $numero) {
                        $somar($numero);
                    }
                }
                if (is_string($atual)) {
                    foreach ([...$doPasso['palavras'], ...$daInvariante['palavras']] as $palavra) {
                        $somar($palavra);
                    }
                }
                unset($outros[$this->canon($atual)]);
                $maximo = max($maximo, count($outros));
                foreach ($outros as $outro) {
                    if (!$this->percebido($acao, $antes, [...$depois, $campo => $outro], $transicao['valor'], $comValor)) {
                        $soltos[$campo] = ['em' => $transicao['em'], 'rotulo' => $this->rotulo($acao, $comValor, $transicao['valor']), 'era' => $atual, 'outro' => $outro];
                        break;
                    }
                }
            }
        }
        if ($soltos) {
            $mostrados = array_slice($soltos, 0, 3, true);
            $nomes = self::lista(array_map('strval', array_keys($mostrados))) . (count($soltos) > 3 ? ' e mais ' . (count($soltos) - 3) . (count($soltos) === 4 ? ' campo' : ' campos') : '');
            $detalhes = [];
            foreach ($mostrados as $campo => $solto) {
                $detalhes[] = 'depois de ' . $solto['rotulo'] . ' ' . $campo . ' é ' . self::dizer($solto['era']) . ' e ' . self::dizer($solto['outro']) . ' também passaria';
            }
            $primeiro = reset($mostrados);
            $this->falhar($nome, 'nada diz o que ' . $nomes . (count($soltos) === 1 ? ' é' : ' são') . ' depois de ' . $acao['nome'] . ': ' . implode('; ', $detalhes) . '. Escreva uma cláusula de pos para ' . (count($soltos) === 1 ? 'ele' : 'eles') . ', ponha o campo em livres com o motivo, ou escreva fixo no passo quando ele só monta a entrada que as invariantes julgam', $primeiro['em'], $primeiro['rotulo']);

            return;
        }
        $onde = $livro['total'] > count($livro['lista']) ? ' em ' . count($livro['lista']) . ' de ' . $livro['total'] . ' transições' : '';
        $cortes = array_values(array_filter(array_keys($perguntados), fn ($campo) => isset($cortados[$campo])));
        $sobre = '. Cada um foi perguntado contra até ' . $maximo . ' outros valores, uma amostra e não uma prova' . ($cortes ? ', e o modelo tem mais valores de ' . self::lista(array_map('strval', $cortes)) . ' que os ' . self::AMOSTRA . ' perguntados' : '');
        $this->resultados[$nome]['nota'] = $perguntados
            ? implode(', ', array_map('strval', array_keys($perguntados))) . ' fixos' . $onde . $sobre
            : ($rejeitados ? 'toda transição já foi rejeitada por uma pós-condição ou uma invariante, e nenhum campo foi perguntado' : 'o passo não muda nenhum campo');
    }

    /**
     * Componentes fortemente conexos (Tarjan, sem recursão) do grafo restrito aos estados permitidos.
     *
     * @return array{0: list<int>, 1: list<list<int>>}
     */
    private function componentes(callable $permitido): array
    {
        $total = count($this->estados);
        $indice = array_fill(0, $total, -1);
        $baixo = array_fill(0, $total, 0);
        $naPilha = array_fill(0, $total, false);
        $comp = array_fill(0, $total, -1);
        $pilha = [];
        $comps = [];
        $contador = 0;
        for ($raiz = 0; $raiz < $total; $raiz++) {
            if (!$permitido($raiz) || $indice[$raiz] !== -1) {
                continue;
            }
            $indice[$raiz] = $baixo[$raiz] = $contador++;
            $pilha[] = $raiz;
            $naPilha[$raiz] = true;
            $trabalho = [[$raiz, 0]];
            while ($trabalho) {
                $topo = count($trabalho) - 1;
                $v = $trabalho[$topo][0];
                if ($trabalho[$topo][1] < count($this->saidas[$v])) {
                    $w = $this->saidas[$v][$trabalho[$topo][1]][1];
                    $trabalho[$topo][1]++;
                    if (!$permitido($w)) {
                        continue;
                    }
                    if ($indice[$w] === -1) {
                        $indice[$w] = $baixo[$w] = $contador++;
                        $pilha[] = $w;
                        $naPilha[$w] = true;
                        $trabalho[] = [$w, 0];
                    } elseif ($naPilha[$w]) {
                        $baixo[$v] = min($baixo[$v], $indice[$w]);
                    }
                } else {
                    array_pop($trabalho);
                    if ($trabalho) {
                        $u = $trabalho[count($trabalho) - 1][0];
                        $baixo[$u] = min($baixo[$u], $baixo[$v]);
                    }
                    if ($baixo[$v] === $indice[$v]) {
                        $membros = [];
                        do {
                            $w = array_pop($pilha);
                            $naPilha[$w] = false;
                            $comp[$w] = count($comps);
                            $membros[] = $w;
                        } while ($w !== $v);
                        $comps[] = $membros;
                    }
                }
            }
        }

        return [$comp, $comps];
    }

    private function verificarLiveness(array $propriedade, bool $exaustivo): void
    {
        $nome = 'live:' . $propriedade['nome'];
        $this->registrar($nome);
        if (!$exaustivo) {
            $this->resultados[$nome] = ['ok' => false, 'mais' => 0, 'contagem' => 0, 'passos' => [], 'mensagem' => 'não decidida. A exploração parou num limite, e um estado que parece preso pode só não ter sido explorado. Aumente MAX_STATES e MAX_DEPTH, ou diminua o modelo'];

            return;
        }
        $perguntar = function (string $qual, mixed $estado) use ($propriedade): bool {
            try {
                return (bool) ($propriedade[$qual])($estado);
            } catch (\Throwable $erro) {
                throw new ModeloInvalido('a liveness ' . $propriedade['nome'] . ': ' . $qual . ' lançou em ' . self::dizer($estado) . ': ' . self::porque($erro));
            }
        };
        $total = count($this->estados);
        $meta = [];
        $de = [];
        foreach ($this->estados as $estado) {
            $meta[] = $perguntar('ate', $estado);
            $de[] = $perguntar('de', $estado);
        }
        $contagem = count(array_filter($de));
        $this->resultados[$nome]['contagem'] = $contagem;
        if ($contagem === 0) {
            $this->resultados[$nome] = ['ok' => false, 'mais' => 0, 'contagem' => 0, 'passos' => [], 'mensagem' => 'vazia. Nenhum estado alcançável satisfaz de, e nada foi conferido'];

            return;
        }
        $sementes = [];
        if (($propriedade['justica'] ?? 'forte') === 'forte') {
            [$comp, $comps] = $this->componentes(fn () => true);
            foreach ($comps as $id => $membros) {
                $fechado = true;
                $semMeta = true;
                foreach ($membros as $v) {
                    foreach ($this->saidas[$v] as [, $w]) {
                        if ($comp[$w] !== $id) {
                            $fechado = false;
                        }
                    }
                    if ($meta[$v]) {
                        $semMeta = false;
                    }
                }
                if ($fechado && $semMeta) {
                    foreach ($membros as $v) {
                        $sementes[$v] = true;
                    }
                }
            }
        } else {
            [, $comps] = $this->componentes(fn ($v) => !$meta[$v]);
            foreach ($comps as $membros) {
                $laco = count($membros) > 1;
                foreach ($this->saidas[$membros[0]] as [, $w]) {
                    if ($w === $membros[0]) {
                        $laco = true;
                    }
                }
                if ($laco) {
                    foreach ($membros as $v) {
                        $sementes[$v] = true;
                    }
                }
            }
            for ($v = 0; $v < $total; $v++) {
                if (!$meta[$v] && $this->saidas[$v] === []) {
                    $sementes[$v] = true;
                }
            }
        }
        $reverso = array_fill(0, $total, []);
        for ($i = 0; $i < $total; $i++) {
            foreach ($this->saidas[$i] as [, $j]) {
                $reverso[$j][] = $i;
            }
        }
        $condenados = $sementes;
        $fila = array_keys($sementes);
        while ($fila) {
            $v = array_shift($fila);
            foreach ($reverso[$v] as $u) {
                if (!$meta[$u] && !isset($condenados[$u])) {
                    $condenados[$u] = true;
                    $fila[] = $u;
                }
            }
        }
        $ruim = -1;
        for ($i = 0; $i < $total; $i++) {
            if ($de[$i] && !$meta[$i] && isset($condenados[$i])) {
                $ruim = $i;
                break;
            }
        }
        if ($ruim === -1) {
            return;
        }
        $via = [$ruim => null];
        $caminhada = [$ruim];
        $preso = isset($sementes[$ruim]) ? $ruim : -1;
        for ($em = 0; $em < count($caminhada) && $preso === -1; $em++) {
            foreach ($this->saidas[$caminhada[$em]] as [$rotulo, $w]) {
                if ($meta[$w] || array_key_exists($w, $via)) {
                    continue;
                }
                $via[$w] = [$caminhada[$em], $rotulo];
                $caminhada[] = $w;
                if (isset($sementes[$w])) {
                    $preso = $w;
                    break;
                }
            }
        }
        $cauda = [];
        for ($em = $preso; $via[$em] !== null; $em = $via[$em][0]) {
            array_unshift($cauda, $via[$em][1]);
        }
        $this->resultados[$nome]['ok'] = false;
        $this->resultados[$nome]['mensagem'] = 'a partir de ' . self::dizer($this->estados[$ruim]) . ' a execução pode ficar longe de ate para sempre. Ela fica presa em ' . self::dizer($this->estados[$preso]);
        $this->resultados[$nome]['passos'] = [...$this->caminhoAte($ruim), ...$cauda];
    }

    private function resultado(bool $exaustivo): Resultado
    {
        $nivel = $exaustivo ? 'exaustivo' : 'limitado';
        $acoes = [];
        foreach ($this->m['acoes'] as $acao) {
            $acoes[$acao['nome']] = $acao;
        }
        $justicas = [];
        foreach ($this->m['liveness'] ?? [] as $propriedade) {
            $justicas[$propriedade['nome']] = $propriedade['justica'] ?? 'forte';
        }
        $verificacoes = [];
        foreach ($this->resultados as $nome => $entrada) {
            [$tipo, $alvo] = str_contains($nome, ':') ? explode(':', $nome, 2) : [$nome, ''];
            if (!$entrada['ok']) {
                $passos = $entrada['passos'] ?? [];
                $detalhe = $entrada['mensagem'] . ($entrada['mais'] ? ' (e mais ' . $entrada['mais'] . ')' : '') . '.' . ($passos ? ' Passos: ' . implode(', ', $passos) . '.' : '');
            } else {
                $detalhe = match ($tipo) {
                    'inv' => $entrada['contagem'] . ' estados conferidos, ' . $nivel,
                    'guard' => $entrada['contagem'] . ' casos permitidos e recusados concordam com o código'
                        . match ($this->recusaDe($acoes[$alvo])) {
                            'excecao' => ', toda recusa uma exceção',
                            'igual' => ', toda recusa o estado de volta igual',
                            default => '',
                        } . ', ' . $nivel,
                    'post' => $entrada['contagem'] . ' transições conferidas, ' . $nivel,
                    'values', 'pinned' => $entrada['nota'] ?? 'ok',
                    'deadlock' => 'todo estado tem um passo ou é ponto final, ' . $nivel,
                    'coverage' => $exaustivo
                        ? 'todo passo foi possível em algum estado, ' . count($this->disparados) . ' de ' . count($acoes)
                        : count($this->disparados) . ' de ' . count($acoes) . ' passos alcançados até agora. Não decidido numa busca limitada',
                    'live' => 'vale a partir de ' . $entrada['contagem'] . ' estados sob justiça ' . $justicas[$alvo] . ', exaustivo',
                    default => 'ok',
                };
            }
            $nivelDa = $tipo === 'live' ? $nivel : (!$exaustivo ? 'limitado' : ($tipo === 'pinned' ? 'amostra' : $nivel));
            $verificacoes[] = ['nome' => $nome, 'ok' => $entrada['ok'], 'nivel' => $nivelDa, 'detalhe' => $detalhe];
        }
        $suposicoes = array_values($this->m['suposicoes'] ?? []);
        if (isset($this->m['fixo'])) {
            $suposicoes[] = 'o modelo não pergunta quais campos os passos fixam: ' . $this->m['fixo'];
        }
        foreach ($this->m['acoes'] as $acao) {
            if (isset($acao['fixo'])) {
                $suposicoes[] = $acao['nome'] . ' não é perguntado sobre os campos que fixa: ' . $acao['fixo'];
            }
            if (isset($acao['deixaFora'])) {
                $suposicoes[] = $acao['nome'] . ' não é tentado com todo tipo de valor: ' . $acao['deixaFora'];
            }
            foreach ($acao['livres'] ?? [] as $campo => $motivo) {
                $suposicoes[] = $acao['nome'] . ' pode pôr em ' . $campo . ' qualquer valor que as invariantes aceitam: ' . $motivo;
            }
            if (($acao['recusa'] ?? null) === false) {
                $suposicoes[] = $acao['nome'] . ' não é conferido quanto a recusar o que pre proíbe';
            }
        }
        $texto = [];
        if (isset($this->paradas['estados']) || isset($this->paradas['profundidade'])) {
            $texto[] = 'A exploração parou em ' . $this->maxEstados . ' estados' . (is_finite((float) $this->maxProfundidade) ? ' ou na profundidade ' . $this->maxProfundidade : '') . '.';
        }
        if (isset($this->paradas['fora-do-modelo'])) {
            $texto[] = ($texto ? 'Ela também parou' : 'A exploração parou') . ' depois de seguir ' . $this->maxForaDoModelo . ' estados que só existem porque o código aceitou um passo que o modelo proíbe (MAX_OFF_MODEL).';
        }

        return new Resultado(
            (string) ($this->m['nome'] ?? 'sem nome'),
            $exaustivo,
            array_keys($this->paradas),
            implode(' ', $texto),
            count($this->estados),
            $this->transicoes,
            $this->profundidades ? max($this->profundidades) : 0,
            $suposicoes,
            $verificacoes,
        );
    }
}
