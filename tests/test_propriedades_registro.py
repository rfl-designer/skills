import shutil
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
SCRIPT = ROOT / "skills" / "verification" / "scripts" / "propriedades.py"
CABECALHO = "id\ttipo\tpropriedade\tcobre\thash\tcomando\tnivel\tcommit\tnota\n"


class RegistroTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.raiz = Path(self.temp.name).resolve()
        (self.raiz / "app" / "Pedidos").mkdir(parents=True)
        (self.raiz / "app" / "Pedidos" / "PagarPedido.php").write_text("<?php // pagar\n")
        (self.raiz / "app" / "Pedidos" / "EstornarPedido.php").write_text("<?php // estornar\n")
        (self.raiz / "resources").mkdir()
        (self.raiz / "resources" / "pedido.blade.php").write_text("<div></div>\n")
        (self.raiz / "app" / "Avulso.php").write_text("<?php\n")
        self.registro = self.raiz / "docs" / "agents" / "propriedades.tsv"

    def rodar(self, *args):
        return subprocess.run([sys.executable, str(SCRIPT), "--raiz", str(self.raiz), *args],
                              capture_output=True, text=True)

    def gravar(self, *linhas):
        self.registro.parent.mkdir(parents=True, exist_ok=True)
        self.registro.write_text(CABECALHO + "".join(linha + "\n" for linha in linhas), encoding="utf-8")

    def linhas_padrao(self):
        self.gravar(
            "pagamento-ate-total\tinvariante\tpago nunca passa do total\tapp/Pedidos\t\t./vendor/bin/pest tests/Propriedades\texaustivo\t\t",
            "estorno-integral\tposcondicao\to estorno devolve o que foi pago\tapp/Pedidos/EstornarPedido.php\t\t./vendor/bin/pest tests/Propriedades\texaustivo\t\t",
            "tela-do-pedido\tdispensa\tsó layout, sem regra\tresources/pedido.blade.php\t\t\t\t\t",
        )

    def test_iniciar_cria_cabecalho_e_status_diz_vazio(self):
        self.assertEqual(self.rodar("iniciar").returncode, 0)
        self.assertEqual(self.registro.read_text(), CABECALHO)
        resultado = self.rodar("status")
        self.assertEqual(resultado.returncode, 0)
        self.assertIn("registro vazio", resultado.stdout)

    def test_sem_registro(self):
        self.assertIn("sem registro", self.rodar("status").stdout)
        resultado = self.rodar("lacunas", "app/Avulso.php")
        self.assertEqual(resultado.returncode, 2)
        self.assertIn("iniciar", resultado.stderr)

    def test_linha_nova_ate_sincronizar(self):
        self.linhas_padrao()
        resultado = self.rodar("status")
        self.assertEqual(resultado.returncode, 1)
        self.assertIn("nova", resultado.stdout)
        for linha in ("pagamento-ate-total", "estorno-integral"):
            self.assertEqual(self.rodar("sincronizar", linha, "--nota", "li o modelo e o código inteiros").returncode, 0)
        resultado = self.rodar("status")
        self.assertEqual(resultado.returncode, 0, resultado.stdout)
        self.assertIn("total: 1 dispensa, 2 vale", resultado.stdout)

    def test_dispensa_nao_acompanha_o_codigo(self):
        self.linhas_padrao()
        resultado = self.rodar("sincronizar", "tela-do-pedido", "--nota", "li o modelo e o código inteiros")
        self.assertEqual(resultado.returncode, 2)
        self.assertIn("dispensa", resultado.stderr)
        (self.raiz / "resources" / "pedido.blade.php").write_text("<div>outro layout</div>\n")
        self.assertIn("dispensa      tela-do-pedido", self.rodar("status").stdout)

    def test_mudanca_no_codigo_desatualiza_so_quem_cobre(self):
        self.linhas_padrao()
        for linha in ("pagamento-ate-total", "estorno-integral"):
            self.rodar("sincronizar", linha, "--nota", "li o modelo e o código inteiros")
        (self.raiz / "app" / "Pedidos" / "PagarPedido.php").write_text("<?php // pagar com desconto\n")
        resultado = self.rodar("status")
        self.assertEqual(resultado.returncode, 1)
        estados = {linha.split()[1]: linha.split()[0] for linha in resultado.stdout.splitlines() if not linha.startswith("total")}
        self.assertEqual(estados, {"pagamento-ate-total": "desatualizada", "estorno-integral": "vale", "tela-do-pedido": "dispensa"})

    def test_arquivo_novo_na_pasta_desatualiza(self):
        self.linhas_padrao()
        self.rodar("sincronizar", "pagamento-ate-total", "--nota", "li o modelo e o código inteiros")
        (self.raiz / "app" / "Pedidos" / "CancelarPedido.php").write_text("<?php\n")
        self.assertIn("desatualizada pagamento-ate-total", " ".join(self.rodar("status").stdout.split()))

    def test_caminho_ausente(self):
        self.linhas_padrao()
        (self.raiz / "app" / "Pedidos" / "EstornarPedido.php").unlink()
        resultado = self.rodar("status")
        self.assertIn("ausente", resultado.stdout)
        self.assertEqual(self.rodar("sincronizar", "estorno-integral", "--nota", "li o modelo e o código inteiros").returncode, 2)

    def test_cobre_e_lacunas(self):
        self.linhas_padrao()
        resultado = self.rodar("cobre", "app/Pedidos/EstornarPedido.php", str(self.raiz / "app" / "Avulso.php"))
        self.assertIn("app/Pedidos/EstornarPedido.php: pagamento-ate-total (invariante), estorno-integral (poscondicao)", resultado.stdout)
        self.assertIn("app/Avulso.php: SEM REGRA", resultado.stdout)
        resultado = self.rodar("lacunas", "app/Pedidos/PagarPedido.php", "resources/pedido.blade.php", "app/Avulso.php")
        self.assertEqual(resultado.returncode, 1)
        self.assertEqual(resultado.stdout.strip(), "SEM REGRA  app/Avulso.php")
        self.assertEqual(self.rodar("lacunas", "app/Pedidos/PagarPedido.php").returncode, 0)

    def test_prefixo_de_pasta_nao_engana(self):
        self.gravar("p\tinvariante\tuma frase qualquer\tapp/Pedido\t\tcmd\texaustivo\t\t")
        (self.raiz / "app" / "Pedido").mkdir()
        self.assertIn("SEM REGRA", self.rodar("cobre", "app/Pedidos/PagarPedido.php").stdout)

    def test_nota_curta_e_id_inexistente(self):
        self.linhas_padrao()
        self.assertEqual(self.rodar("sincronizar", "estorno-integral", "--nota", "ok").returncode, 2)
        self.assertEqual(self.rodar("sincronizar", "nenhuma", "--nota", "li o modelo e o código inteiros").returncode, 2)

    def test_sincronizar_grava_nota_e_preserva_as_outras_linhas(self):
        self.linhas_padrao()
        self.rodar("sincronizar", "estorno-integral", "--nota", "li o modelo e o código inteiros")
        conteudo = self.registro.read_text().splitlines()
        self.assertEqual(len(conteudo), 4)
        campos = conteudo[2].split("\t")
        self.assertEqual(len(campos[4]), 16)
        self.assertEqual(campos[8], "li o modelo e o código inteiros")
        self.assertEqual(conteudo[1].split("\t")[4], "")

    def test_registro_invalido_sai_com_2(self):
        casos = {
            "tipo errado": "a\tregra\tfrase\tapp\t\tcmd\texaustivo\t\t",
            "nivel errado": "a\tinvariante\tfrase\tapp\t\tcmd\tverificado\t\t",
            "sem comando": "a\tinvariante\tfrase\tapp\t\t\texaustivo\t\t",
            "dispensa com comando": "a\tdispensa\tmotivo\tapp\t\tcmd\t\t\t",
            "colunas a menos": "a\tinvariante\tfrase",
        }
        for motivo, linha in casos.items():
            with self.subTest(motivo):
                self.gravar(linha)
                self.assertEqual(self.rodar("status").returncode, 2)
        self.gravar("a\tinvariante\tfrase\tapp\t\tcmd\texaustivo\t\t", "a\tinvariante\tfrase\tapp\t\tcmd\texaustivo\t\t")
        self.assertIn("repetido", self.rodar("status").stderr)

    def test_caminho_fora_da_raiz(self):
        self.linhas_padrao()
        self.assertEqual(self.rodar("cobre", "../fora.php").returncode, 2)

    @unittest.skipUnless(shutil.which("git"), "git ausente")
    def test_commit_vem_do_git(self):
        subprocess.run(["git", "init", "-q"], cwd=self.raiz, check=True)
        subprocess.run(["git", "-c", "user.name=t", "-c", "user.email=t@t", "commit", "-q", "--allow-empty", "-m", "x"], cwd=self.raiz, check=True)
        self.linhas_padrao()
        self.rodar("sincronizar", "estorno-integral", "--nota", "li o modelo e o código inteiros")
        commit = subprocess.run(["git", "rev-parse", "--short", "HEAD"], cwd=self.raiz, capture_output=True, text=True).stdout.strip()
        self.assertEqual(self.registro.read_text().splitlines()[2].split("\t")[7], commit)


if __name__ == "__main__":
    unittest.main()
