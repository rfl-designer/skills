#!/usr/bin/env python3
"""Registro de propriedades: qual propriedade cobre qual código, e se o código mudou depois da última leitura.

Subcomandos:
  iniciar                       cria o registro só com o cabeçalho
  status                        estado de cada linha; sai com 1 se alguma não vale nem é dispensa
  cobre <arquivo>...            quais linhas cobrem cada arquivo, ou SEM REGRA
  lacunas <arquivo>...          arquivos sem linha nem dispensa; sai com 1 se há algum
  sincronizar <id> --nota "..." grava o hash atual do código coberto, o commit e a nota

Nenhum subcomando executa o comando de uma linha: o portão de verification executa a suíte.
Código de saída 2: o registro não pode ser lido.
"""

import argparse
import csv
import hashlib
import subprocess
import sys
from pathlib import Path, PurePosixPath

COLUNAS = ["id", "tipo", "propriedade", "cobre", "hash", "comando", "nivel", "commit", "nota"]
TIPOS = {"estado", "transicao", "precondicao", "poscondicao", "invariante", "liveness", "dispensa"}
NIVEIS = {"exaustivo", "limitado", "amostra"}
REGISTRO_PADRAO = "docs/agents/propriedades.tsv"
NOTA_MINIMA = 12


class RegistroInvalido(Exception):
    pass


def raiz_padrao():
    try:
        saida = subprocess.run(["git", "rev-parse", "--show-toplevel"], capture_output=True, text=True, check=True)
        return Path(saida.stdout.strip())
    except (OSError, subprocess.CalledProcessError):
        return Path.cwd()


def commit_atual(raiz):
    try:
        saida = subprocess.run(["git", "-C", str(raiz), "rev-parse", "--short", "HEAD"], capture_output=True, text=True, check=True)
        return saida.stdout.strip()
    except (OSError, subprocess.CalledProcessError):
        return ""


def relativo(raiz, caminho):
    alvo = Path(caminho)
    if alvo.is_absolute():
        try:
            alvo = alvo.resolve().relative_to(raiz.resolve())
        except ValueError as erro:
            raise RegistroInvalido(f"{caminho} fica fora da raiz {raiz}") from erro
    partes = [parte for parte in PurePosixPath(alvo.as_posix()).parts if parte not in ("", ".")]
    if ".." in partes:
        raise RegistroInvalido(f"{caminho} sai da raiz com ..")
    return "/".join(partes)


def ler(registro):
    if not registro.exists():
        return None
    linhas = []
    with registro.open(encoding="utf-8", newline="") as arquivo:
        leitor = csv.reader(arquivo, delimiter="\t")
        cabecalho = next(leitor, None)
        if cabecalho != COLUNAS:
            esperado = " | ".join(COLUNAS)
            raise RegistroInvalido(f"o cabeçalho de {registro} é {esperado}, separado por tabulação, e é {cabecalho!r}")
        vistos = set()
        for numero, campos in enumerate(leitor, start=2):
            if not any(campo.strip() for campo in campos):
                continue
            if len(campos) != len(COLUNAS):
                raise RegistroInvalido(f"linha {numero}: {len(COLUNAS)} colunas separadas por tabulação, e tem {len(campos)}")
            linha = dict(zip(COLUNAS, (campo.strip() for campo in campos)))
            validar(linha, numero, vistos)
            linhas.append(linha)
    return linhas


def validar(linha, numero, vistos):
    em = f"linha {numero} ({linha['id'] or 'sem id'})"
    if not linha["id"] or any(c.isspace() for c in linha["id"]):
        raise RegistroInvalido(f"{em}: id é uma palavra sem espaços")
    if linha["id"] in vistos:
        raise RegistroInvalido(f"{em}: id repetido")
    vistos.add(linha["id"])
    if linha["tipo"] not in TIPOS:
        raise RegistroInvalido(f"{em}: tipo é um de {', '.join(sorted(TIPOS))}, e é {linha['tipo']!r}")
    if not linha["propriedade"]:
        raise RegistroInvalido(f"{em}: propriedade é uma frase; numa dispensa, o motivo")
    if not linha["cobre"]:
        raise RegistroInvalido(f"{em}: cobre lista os arquivos ou pastas, separados por vírgula")
    if linha["tipo"] == "dispensa":
        if linha["comando"] or linha["nivel"]:
            raise RegistroInvalido(f"{em}: uma dispensa não tem comando nem nível")
    else:
        if not linha["comando"]:
            raise RegistroInvalido(f"{em}: falta o comando que confere a propriedade")
        if linha["nivel"] not in NIVEIS:
            raise RegistroInvalido(f"{em}: nível é um de {', '.join(sorted(NIVEIS))}, e é {linha['nivel']!r}")


def escrever(registro, linhas):
    registro.parent.mkdir(parents=True, exist_ok=True)
    with registro.open("w", encoding="utf-8", newline="") as arquivo:
        escritor = csv.writer(arquivo, delimiter="\t", lineterminator="\n")
        escritor.writerow(COLUNAS)
        for linha in linhas:
            escritor.writerow([linha[coluna] for coluna in COLUNAS])


def cobertos(linha):
    return [parte.strip().strip("/") for parte in linha["cobre"].split(",") if parte.strip()]


def arquivos_de(raiz, caminho):
    alvo = raiz / caminho
    if alvo.is_file():
        return [caminho]
    if alvo.is_dir():
        return sorted(
            item.relative_to(raiz).as_posix()
            for item in alvo.rglob("*")
            if item.is_file() and not any(parte.startswith(".") for parte in item.relative_to(alvo).parts)
        )
    return None


def hash_de(raiz, linha):
    """Hash do conteúdo coberto, ou None e os caminhos ausentes."""
    soma = hashlib.sha256()
    ausentes = []
    for caminho in sorted(cobertos(linha)):
        arquivos = arquivos_de(raiz, caminho)
        if arquivos is None:
            ausentes.append(caminho)
            continue
        for arquivo in arquivos:
            soma.update(arquivo.encode("utf-8") + b"\0")
            soma.update((raiz / arquivo).read_bytes() + b"\0")
    if ausentes:
        return None, ausentes
    return soma.hexdigest()[:16], []


def estado_de(raiz, linha):
    atual, ausentes = hash_de(raiz, linha)
    if ausentes:
        return "ausente", "não existe: " + ", ".join(ausentes)
    if linha["tipo"] == "dispensa":
        return "dispensa", linha["propriedade"]
    if not linha["hash"]:
        return "nova", "nunca sincronizada"
    if atual != linha["hash"]:
        return "desatualizada", "o código coberto mudou depois do commit " + (linha["commit"] or "sem commit")
    return "vale", linha["commit"]


def cobre_arquivo(linha, arquivo):
    return any(arquivo == caminho or arquivo.startswith(caminho + "/") for caminho in cobertos(linha))


def exigir(linhas, registro):
    if linhas is None:
        raise RegistroInvalido(f"sem registro em {registro}. Crie-o com: propriedades.py iniciar")
    return linhas


def cmd_iniciar(raiz, registro, _args):
    if registro.exists():
        print(f"o registro já existe: {registro}")
        return 0
    escrever(registro, [])
    print(f"registro criado: {registro}")
    return 0


def cmd_status(raiz, registro, _args):
    linhas = ler(registro)
    if linhas is None:
        print(f"sem registro em {registro}")
        return 0
    if not linhas:
        print(f"registro vazio: {registro}")
        return 0
    contagem = {}
    for linha in linhas:
        estado, detalhe = estado_de(raiz, linha)
        contagem[estado] = contagem.get(estado, 0) + 1
        nivel = linha["nivel"] or "dispensa"
        print(f"{estado:<13} {linha['id']}  ({linha['tipo']}, {nivel})  {detalhe}")
    print("total: " + ", ".join(f"{quantos} {estado}" for estado, quantos in sorted(contagem.items())))
    return 0 if set(contagem) <= {"vale", "dispensa"} else 1


def cmd_cobre(raiz, registro, args):
    linhas = exigir(ler(registro), registro)
    for arquivo in args.arquivos:
        relativo_ = relativo(raiz, arquivo)
        ids = [f"{linha['id']} ({linha['tipo']})" for linha in linhas if cobre_arquivo(linha, relativo_)]
        print(f"{relativo_}: " + (", ".join(ids) if ids else "SEM REGRA"))
    return 0


def cmd_lacunas(raiz, registro, args):
    linhas = exigir(ler(registro), registro)
    lacunas = []
    for arquivo in args.arquivos:
        relativo_ = relativo(raiz, arquivo)
        if not any(cobre_arquivo(linha, relativo_) for linha in linhas):
            lacunas.append(relativo_)
    for lacuna in lacunas:
        print(f"SEM REGRA  {lacuna}")
    if not lacunas:
        print(f"todos os {len(args.arquivos)} arquivos têm propriedade ou dispensa")
    return 1 if lacunas else 0


def cmd_sincronizar(raiz, registro, args):
    linhas = exigir(ler(registro), registro)
    if len(args.nota.strip()) < NOTA_MINIMA:
        raise RegistroInvalido(f"a nota diz o que você leu na mudança, com pelo menos {NOTA_MINIMA} caracteres")
    if "\t" in args.nota or "\n" in args.nota:
        raise RegistroInvalido("a nota é uma linha, sem tabulação")
    for linha in linhas:
        if linha["id"] == args.id:
            if linha["tipo"] == "dispensa":
                raise RegistroInvalido(f"{args.id}: uma dispensa não acompanha o código; mude o motivo na coluna propriedade")
            atual, ausentes = hash_de(raiz, linha)
            if ausentes:
                raise RegistroInvalido(f"{args.id}: não existe: {', '.join(ausentes)}")
            linha.update(hash=atual, commit=commit_atual(raiz), nota=args.nota.strip())
            escrever(registro, linhas)
            print(f"sincronizada {args.id}: hash {atual}, commit {linha['commit'] or 'sem commit'}")
            return 0
    raise RegistroInvalido(f"não há linha com id {args.id}")


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("--raiz", type=Path, help="raiz do repositório (padrão: a do git, ou a pasta atual)")
    parser.add_argument("--registro", help=f"caminho do registro, relativo à raiz (padrão: {REGISTRO_PADRAO})")
    sub = parser.add_subparsers(dest="comando", required=True)
    sub.add_parser("iniciar").set_defaults(funcao=cmd_iniciar)
    sub.add_parser("status").set_defaults(funcao=cmd_status)
    for nome, funcao in (("cobre", cmd_cobre), ("lacunas", cmd_lacunas)):
        parte = sub.add_parser(nome)
        parte.add_argument("arquivos", nargs="+")
        parte.set_defaults(funcao=funcao)
    sincronizar = sub.add_parser("sincronizar")
    sincronizar.add_argument("id")
    sincronizar.add_argument("--nota", required=True)
    sincronizar.set_defaults(funcao=cmd_sincronizar)
    args = parser.parse_args(argv)

    raiz = (args.raiz or raiz_padrao()).resolve()
    registro = Path(args.registro) if args.registro else Path(REGISTRO_PADRAO)
    registro = registro if registro.is_absolute() else raiz / registro
    try:
        return args.funcao(raiz, registro, args)
    except RegistroInvalido as erro:
        print(f"o registro não pode ser lido: {erro}", file=sys.stderr)
        return 2


if __name__ == "__main__":
    sys.exit(main())
