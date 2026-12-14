<?php

declare(strict_types=1);

// Exemplo: o ciclo de um pedido. Rode com `php exemplo-pedido.php`; ele sai com 0.
// Num projeto, as funções abaixo são a Costura real, e o modelo vem da seção "Máquina de estados" da Spec.

require_once __DIR__ . '/Verificador.php';

use Propriedades\Verificador;

// ---- O código sob teste. No projeto, chame a Costura ou o seu núcleo puro. ----
function pagar(array $pedido, mixed $valor): array
{
    if ($pedido['status'] !== 'aberto') {
        throw new DomainException('o pedido não está aberto');
    }
    if (!is_int($valor) || $valor < 1) {
        throw new DomainException('o valor é um número inteiro positivo');
    }
    if ($pedido['pago'] + $valor > $pedido['total']) {
        throw new DomainException('o pagamento passa do que falta');
    }
    $pago = $pedido['pago'] + $valor;

    return [...$pedido, 'pago' => $pago, 'status' => $pago === $pedido['total'] ? 'pago' : 'aberto'];
}

function enviar(array $pedido): array
{
    if ($pedido['status'] !== 'pago') {
        throw new DomainException('só um pedido pago é enviado');
    }

    return [...$pedido, 'status' => 'enviado'];
}

function entregar(array $pedido): array
{
    if ($pedido['status'] !== 'enviado') {
        throw new DomainException('só um pedido enviado é entregue');
    }

    return [...$pedido, 'status' => 'entregue'];
}

function cancelar(array $pedido): array
{
    if ($pedido['status'] !== 'aberto' && $pedido['status'] !== 'pago') {
        throw new DomainException('este pedido não pode mais ser cancelado');
    }

    return [...$pedido, 'status' => 'cancelado'];
}

function estornar(array $pedido): array
{
    if ($pedido['status'] !== 'cancelado') {
        throw new DomainException('só um pedido cancelado é estornado');
    }
    if ($pedido['estornado'] >= $pedido['pago']) {
        throw new DomainException('não resta nada para estornar');
    }

    return [...$pedido, 'estornado' => $pedido['pago']];
}

// ---- O modelo. ----
$resolvido = fn (array $p): bool => $p['status'] === 'entregue' || ($p['status'] === 'cancelado' && $p['estornado'] === $p['pago']);

$modelo = [
    'nome' => 'ciclo do pedido, total 3',
    'suposicoes' => [
        'o total é 3, e um pagamento é um inteiro de 1 a 3: zero, negativo e fração são recusados',
        'um pedido por vez, sem chamadas concorrentes',
        'todo passo que continua possível acaba acontecendo (justiça forte)',
    ],
    // Toda recusa deste código é uma exceção: um passo que devolve o pedido igual, em silêncio, é defeito.
    'recusa' => 'excecao',
    'inicio' => fn (): array => ['total' => 3, 'status' => 'aberto', 'pago' => 0, 'estornado' => 0],
    'terminal' => $resolvido,
    'acoes' => [
        [
            'nome' => 'pagar',
            // Os valores fazem parte da Spec: zero, negativo, fração e um valor acima do limite.
            'valores' => [-1, 0, 0.5, 1, 1.5, 2, 3, 4],
            'pre' => fn (array $p, mixed $v): bool => $p['status'] === 'aberto' && is_int($v) && $v >= 1 && $p['pago'] + $v <= $p['total'],
            'aplicar' => 'pagar',
            // Uma cláusula para cada campo que o passo muda: pago e status.
            'pos' => [
                fn (array $antes, array $depois, mixed $v) => $depois['pago'] === $antes['pago'] + $v ?: 'pago cresce exatamente o valor',
                fn (array $antes, array $depois) => $depois['status'] === ($depois['pago'] === $depois['total'] ? 'pago' : 'aberto') ?: 'o pedido fica pago exatamente quando nada falta',
            ],
        ],
        [
            'nome' => 'enviar',
            'pre' => fn (array $p): bool => $p['status'] === 'pago',
            'aplicar' => 'enviar',
            'pos' => [
                fn (array $antes, array $depois) => $depois['status'] === 'enviado' ?: 'enviar termina em enviado',
                fn (array $antes, array $depois) => $depois['pago'] === $antes['pago'] ?: 'enviar não muda o dinheiro',
            ],
        ],
        [
            'nome' => 'entregar',
            'pre' => fn (array $p): bool => $p['status'] === 'enviado',
            'aplicar' => 'entregar',
            'pos' => fn (array $antes, array $depois) => $depois['status'] === 'entregue' ?: 'entregar termina em entregue',
        ],
        [
            'nome' => 'cancelar',
            'pre' => fn (array $p): bool => $p['status'] === 'aberto' || $p['status'] === 'pago',
            'aplicar' => 'cancelar',
            'pos' => [
                fn (array $antes, array $depois) => $depois['status'] === 'cancelado' ?: 'cancelar termina em cancelado',
                fn (array $antes, array $depois) => $depois['pago'] === $antes['pago'] ?: 'cancelar não muda o que foi pago',
            ],
        ],
        [
            'nome' => 'estornar',
            'pre' => fn (array $p): bool => $p['status'] === 'cancelado' && $p['estornado'] < $p['pago'],
            'aplicar' => 'estornar',
            'pos' => fn (array $antes, array $depois) => $depois['estornado'] === $antes['pago'] ?: 'o estorno devolve exatamente o que foi pago',
        ],
    ],
    'invariantes' => [
        ['nome' => 'dinheiro-nos-limites', 'vale' => fn (array $p) => ($p['estornado'] >= 0 && $p['estornado'] <= $p['pago'] && $p['pago'] <= $p['total']) ?: 'estornado <= pago <= total quebrou'],
        ['nome' => 'enviado-esta-pago', 'vale' => fn (array $p) => !in_array($p['status'], ['enviado', 'entregue'], true) || $p['pago'] === $p['total'] ?: 'um pedido saiu sem o pagamento completo'],
        ['nome' => 'estorno-so-apos-cancelar', 'vale' => fn (array $p) => $p['estornado'] === 0 || $p['status'] === 'cancelado' ?: 'houve estorno num pedido que não está cancelado'],
    ],
    'liveness' => [
        ['nome' => 'todo-pedido-iniciado-se-resolve', 'de' => fn (array $p) => $p['pago'] > 0 || $p['status'] !== 'aberto', 'ate' => $resolvido],
        ['nome' => 'pedido-cancelado-e-estornado', 'de' => fn (array $p) => $p['status'] === 'cancelado' && $p['pago'] > 0, 'ate' => fn (array $p) => $p['estornado'] === $p['pago']],
    ],
];

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(Verificador::rodar($modelo, $argv));
}

return $modelo;
