import json
import os
import shutil
import subprocess
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
ASSETS = ROOT / "skills" / "verification" / "assets" / "propriedades"
EXEMPLO = (ASSETS / "exemplo-pedido.php").read_text(encoding="utf-8")
CORTE = EXEMPLO.index("// ---- O modelo.")

# Defeitos de uma edição no código sob teste. O motor tem de pegar todos.
DEFEITOS = [
    ("!is_int($valor) || $valor < 1", "$valor < 1", "fração aceita (issue 26 da 100x)"),
    ("$valor < 1)", "$valor < 0)", "zero aceito"),
    ("$valor < 1)", "$valor <= 1)", "1 recusado"),
    ("$valor > $pedido['total']", "$valor >= $pedido['total']", "pagamento total recusado"),
    ("? 'pago' : 'aberto'];", "? 'aberto' : 'pago'];", "status trocado"),
    ("$pago = $pedido['pago'] + $valor;", "$pago = $valor;", "soma perdida"),
    ("throw new DomainException('o pagamento passa do que falta');", "return $pedido;", "excesso vira no-op"),
    ("if ($pedido['status'] !== 'aberto') {", "if ($pedido['status'] === 'enviado') {", "pagar fora de aberto"),
    ("$pedido['status'] !== 'pago') {", "$pedido['status'] === 'pago') {", "enviar invertido"),
    ("'status' => 'enviado']", "'status' => 'entregue']", "enviar pula etapa"),
    ("throw new DomainException('só um pedido enviado é entregue');", "return $pedido;", "entregar no-op"),
    ("'status' => 'entregue']", "'status' => 'enviado']", "entregar não muda"),
    ("'aberto' && $pedido['status'] !== 'pago'", "'aberto' || $pedido['status'] !== 'pago'", "cancelar com || no lugar de &&"),
    ("'aberto' && $pedido['status'] !== 'pago'", "'aberto'", "cancelar perde pago"),
    ("'status' => 'cancelado']", "'status' => 'aberto']", "cancelar não cancela"),
    ("$pedido['estornado'] >= $pedido['pago']", "$pedido['estornado'] > $pedido['pago']", "estorno duplo"),
    ("'estornado' => $pedido['pago']]", "'estornado' => $pedido['pago'] - 1]", "estorno parcial"),
    ("if ($pedido['status'] !== 'cancelado') {", "if (false) {", "estorno sem cancelar"),
    ("throw new DomainException('não resta nada para estornar');", "return $pedido;", "estorno no-op"),
    ("'status' => 'cancelado'];", "'status' => 'cancelado', 'pago' => 0];", "cancelar zera pago"),
]


def com_edicao(antigo, novo, no_modelo=False):
    inicio, fim = (CORTE, len(EXEMPLO)) if no_modelo else (0, CORTE)
    trecho = EXEMPLO[inicio:fim]
    if antigo not in trecho:
        raise AssertionError(f"trecho ausente: {antigo}")
    return EXEMPLO[:inicio] + trecho.replace(antigo, novo, 1) + EXEMPLO[fim:]


@unittest.skipUnless(shutil.which("php"), "php ausente")
class MotorPhpTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        shutil.copy(ASSETS / "Verificador.php", self.temp.name)

    def rodar(self, texto=EXEMPLO, *args, env=None):
        arquivo = Path(self.temp.name) / "modelo.php"
        arquivo.write_text(texto, encoding="utf-8")
        ambiente = {**os.environ, "PROGRESS_SECONDS": "0", **(env or {})}
        return subprocess.run(["php", str(arquivo), *args], capture_output=True, text=True, env=ambiente)

    def falhas(self, resultado):
        return {linha.split()[1].rstrip(".") for linha in resultado.stdout.splitlines() if linha.startswith("FALHA")}

    def test_exemplo_passa_exaustivo(self):
        resultado = self.rodar()
        self.assertEqual(resultado.returncode, 0, resultado.stdout + resultado.stderr)
        self.assertIn("Exaustivo.", resultado.stdout)
        self.assertIn("passa  live:todo-pedido-iniciado-se-resolve", resultado.stdout)
        self.assertIn("passa  pinned:pagar", resultado.stdout)

    def test_json_traz_niveis(self):
        resultado = self.rodar(EXEMPLO, "--json")
        dados = json.loads(resultado.stdout)
        self.assertTrue(dados["exaustivo"])
        niveis = {v["nome"]: v["nivel"] for v in dados["verificacoes"]}
        self.assertEqual(niveis["inv:dinheiro-nos-limites"], "exaustivo")
        self.assertEqual(niveis["pinned:pagar"], "amostra")

    def test_pega_cada_defeito_plantado(self):
        for antigo, novo, motivo in DEFEITOS:
            with self.subTest(motivo):
                resultado = self.rodar(com_edicao(antigo, novo))
                self.assertEqual(resultado.returncode, 1, resultado.stdout + resultado.stderr)

    def test_fracao_aceita_aponta_guard_e_trilha(self):
        resultado = self.rodar(com_edicao(*DEFEITOS[0][:2]))
        self.assertIn("guard:pagar", self.falhas(resultado))
        self.assertIn("pagar(1.5)", resultado.stdout)

    def test_lista_sem_fracao_falha_em_values(self):
        texto = com_edicao("[-1, 0, 0.5, 1, 1.5, 2, 3, 4]", "[-1, 0, 1, 2, 3, 4]", no_modelo=True)
        resultado = self.rodar(texto)
        self.assertEqual(self.falhas(resultado), {"values:pagar"})
        self.assertIn("uma fração", resultado.stdout)

    def test_deixa_fora_exige_frase_e_vira_suposicao(self):
        sem_fracao = com_edicao("[-1, 0, 0.5, 1, 1.5, 2, 3, 4]", "[-1, 0, 1, 2, 3, 4], 'deixaFora' => 'a Fronteira só entrega inteiros'", no_modelo=True)
        resultado = self.rodar(sem_fracao)
        self.assertEqual(resultado.returncode, 0, resultado.stdout)
        self.assertIn("supõe pagar não é tentado com todo tipo de valor: a Fronteira só entrega inteiros", resultado.stdout)
        curta = sem_fracao.replace("'a Fronteira só entrega inteiros'", "true")
        self.assertEqual(self.rodar(curta).returncode, 2)

    def test_campo_sem_pos_falha_em_pinned(self):
        texto = com_edicao(
            "fn (array $antes, array $depois) => $depois['status'] === ($depois['pago'] === $depois['total'] ? 'pago' : 'aberto') ?: 'o pedido fica pago exatamente quando nada falta',",
            "",
            no_modelo=True,
        )
        resultado = self.rodar(texto)
        self.assertIn("pinned:pagar", self.falhas(resultado))
        self.assertIn("status", resultado.stdout)

    def test_clausula_com_ou_nunca_falha_e_pinned_avisa(self):
        texto = com_edicao("=== 'enviado' ?: 'enviar termina em enviado'", "=== 'enviado' || 'enviar termina em enviado'", no_modelo=True)
        self.assertIn("pinned:enviar", self.falhas(self.rodar(texto)))

    def test_sem_recusa_excecao_no_op_passa(self):
        no_op = com_edicao("throw new DomainException('só um pedido enviado é entregue');", "return $pedido;")
        sem_recusa = no_op.replace("'recusa' => 'excecao',", "")
        self.assertEqual(self.rodar(sem_recusa).returncode, 0)
        self.assertEqual(self.falhas(self.rodar(no_op)), {"guard:entregar"})

    def test_limite_deixa_liveness_nao_decidida(self):
        resultado = self.rodar(env={"MAX_STATES": "5"})
        self.assertEqual(resultado.returncode, 1)
        self.assertIn("LIMITADO.", resultado.stdout)
        self.assertIn("não decidida", resultado.stdout)

    def test_limite_ilegivel_sai_com_2(self):
        resultado = self.rodar(env={"MAX_STATES": "muitos"})
        self.assertEqual(resultado.returncode, 2)
        self.assertIn("MAX_STATES", resultado.stderr)

    def test_estado_com_objeto_sai_com_2(self):
        texto = com_edicao("'estornado' => 0]", "'estornado' => 0, 'quando' => new DateTimeImmutable('2026-01-01')]", no_modelo=True)
        resultado = self.rodar(texto)
        self.assertEqual(resultado.returncode, 2)
        self.assertIn("objeto", resultado.stderr)

    def test_deadlock_e_coverage(self):
        texto = com_edicao("'terminal' => $resolvido,", "'terminal' => fn () => false,", no_modelo=True)
        self.assertIn("deadlock", self.falhas(self.rodar(texto)))

    def test_justica_nenhuma_pega_laco(self):
        consultar = (
            "        [\n            'nome' => 'consultar',\n"
            "            'pre' => fn (array $p): bool => $p['status'] === 'enviado',\n"
            "            'aplicar' => fn (array $p): array => $p['status'] === 'enviado' ? $p : throw new DomainException('x'),\n"
            "            'fixo' => 'consultar não muda nenhum campo do pedido',\n"
            "        ],\n"
        )
        laco = com_edicao("        [\n            'nome' => 'entregar',", consultar + "        [\n            'nome' => 'entregar',", no_modelo=True)
        self.assertEqual(self.rodar(laco).returncode, 0, "com justiça forte o laço sai")
        nenhuma = laco.replace("'ate' => $resolvido]", "'ate' => $resolvido, 'justica' => 'nenhuma']")
        self.assertIn("live:todo-pedido-iniciado-se-resolve", self.falhas(self.rodar(nenhuma)))


@unittest.skipUnless(shutil.which("node"), "node ausente")
class MotorJsTest(unittest.TestCase):
    def test_exemplo_da_100x_passa(self):
        resultado = subprocess.run(["node", str(ASSETS / "property-checker.mjs")], capture_output=True, text=True,
                                   env={**os.environ, "PROGRESS_SECONDS": "0"})
        self.assertEqual(resultado.returncode, 0, resultado.stdout + resultado.stderr)
        self.assertIn("Exhaustive.", resultado.stdout)

    def test_mesmos_ids_que_o_motor_php(self):
        resultado = subprocess.run(["node", str(ASSETS / "property-checker.mjs"), "--json"], capture_output=True, text=True,
                                   env={**os.environ, "PROGRESS_SECONDS": "0"})
        tipos = {check["name"].split(":")[0] for check in json.loads(resultado.stdout)["checks"]}
        self.assertTrue({"inv", "guard", "post", "values", "pinned", "deadlock", "coverage", "live"} <= tipos)


if __name__ == "__main__":
    unittest.main()
