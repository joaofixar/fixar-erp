#!/usr/bin/env python3
"""Nomeia as comunidades do Graphify pelo caminho do código.

Roda depois de `graphify update`. Não chama LLM. Os nomes seguem o
estilo `classes/CAD002`, `banco/fotografia.sql`,
`prog/etc/etc008 · ERP.sql`, `classes (várias) · .log` e
`prog/cad + prog/fin · number_format`. Não tentam copiar o sidecar antigo
bit a bit.
"""
from __future__ import annotations

import json
import sys
from collections import Counter, defaultdict
from pathlib import Path

import networkx as nx

RAIZ = Path(__file__).resolve().parent.parent
SAIDA = RAIZ / "graphify-out"
GRAFO = SAIDA / "graph.json"
ROTULOS = SAIDA / ".graphify_labels.json"
ASSINATURA = SAIDA / ".graphify_labels.json.sig"
RELATORIO = SAIDA / "GRAPH_REPORT.md"
ANALISE = SAIDA / ".graphify_analysis.json"


def encurtar(caminho: str) -> str:
    p = (caminho or "").replace("\\", "/").strip()
    if not p:
        return ""
    if p.startswith("infra/banco/"):
        return p[len("infra/") :]
    if p.startswith("referencia/static/js/"):
        return "referencia/" + p[len("referencia/static/js/") :]
    if p.startswith("referencia/static/"):
        return "referencia/" + p[len("referencia/static/") :]
    if p.startswith("src/hardness3/bibliotecas/"):
        p = p[len("src/hardness3/bibliotecas/") :]
    elif p.startswith("src/hardness3/"):
        p = p[len("src/hardness3/") :]
    if p.startswith("classes/") and p.lower().endswith(".php"):
        p = p[:-4]
    return p


def contexto(curto: str) -> str:
    """Pasta ou arquivo que aparece à esquerda do nome."""
    partes = curto.split("/")
    if curto.startswith(("banco/", "referencia/")):
        return curto
    if curto.startswith("classes/"):
        return curto
    if curto.startswith("prog/outros/") and len(partes) >= 3:
        return "/".join(partes[:3])
    if curto.startswith("prog/") and len(partes) >= 3:
        return "/".join(partes[:3])
    if curto.startswith("configuracoes/"):
        return curto
    if "/" in curto:
        return curto.rsplit("/", 1)[0]
    return curto


def grupo(curto: str) -> str:
    """Agrupa arquivos para decidir 'várias' ou 'mod + mod'."""
    partes = curto.split("/")
    if curto.startswith("classes/"):
        return "classes"
    if curto.startswith("prog/"):
        if len(partes) >= 3 and partes[1] == "outros":
            return "/".join(partes[:3])
        if len(partes) >= 2:
            return "/".join(partes[:2])
        return "prog"
    if curto.startswith("banco/"):
        return "banco"
    if curto.startswith("referencia/"):
        return "referencia"
    return partes[0] if partes else curto


def rotulo_e_o_arquivo(rotulo: str, curto: str) -> bool:
    base = curto.rsplit("/", 1)[-1]
    tronco = base.rsplit(".", 1)[0] if "." in base else base
    candidatos = {base, tronco, tronco + "_", curto}
    if rotulo.endswith("_") and rotulo[:-1] in candidatos:
        return True
    return rotulo in candidatos


def nome_de_arquivo(curto: str, rotulo: str) -> str:
    ctx = contexto(curto)
    if rotulo_e_o_arquivo(rotulo, curto):
        return curto
    return f"{ctx} · {rotulo}" if ctx else rotulo


def escolher_hub(G: nx.Graph, membros: list[str]) -> str | None:
    presentes = [n for n in membros if n in G]
    if not presentes:
        return None
    return min(presentes, key=lambda n: (-G.degree(n), str(n)))


def rotulo_do_hub(G: nx.Graph, hub: str) -> str:
    nome = str(G.nodes[hub].get("label") or hub).strip()
    if nome.endswith("()"):
        nome = nome[:-2]
    return nome or hub


def nomear_comunidade(G: nx.Graph, membros: list[str]) -> str:
    hub = escolher_hub(G, membros)
    if hub is None:
        return "sem nós"
    rotulo = rotulo_do_hub(G, hub)
    curtos: list[str] = []
    for nid in membros:
        if nid not in G:
            continue
        curto = encurtar(str(G.nodes[nid].get("source_file") or ""))
        if curto:
            curtos.append(curto)
    if not curtos:
        return rotulo

    por_arquivo = Counter(curtos)
    por_grupo = Counter(grupo(c) for c in curtos)
    total = len(curtos)
    arquivo, n_arq = por_arquivo.most_common(1)[0]
    g1, n_g1 = por_grupo.most_common(1)[0]

    if n_arq * 2 >= total:
        return nome_de_arquivo(arquivo, rotulo)

    if list(por_grupo) == ["classes"] or (g1 == "classes" and n_g1 * 2 >= total):
        if n_arq * 2 < total:
            return f"classes (várias) · {rotulo}"
        return nome_de_arquivo(arquivo, rotulo)

    if n_g1 * 7 >= total * 5:
        if n_arq * 2 >= n_g1:
            return nome_de_arquivo(arquivo, rotulo)
        return f"{g1} · {rotulo}"

    top = [g for g, _ in por_grupo.most_common(2)]
    if len(top) == 1:
        return f"{top[0]} · {rotulo}"
    return f"{top[0]} + {top[1]} · {rotulo}"


def carregar_grafo(caminho: Path) -> tuple[dict, nx.Graph, dict[int, list[str]]]:
    bruto = json.loads(caminho.read_text(encoding="utf-8"))
    G = nx.Graph()
    for no in bruto.get("nodes", []):
        nid = no["id"]
        G.add_node(nid, **{k: v for k, v in no.items() if k != "id"})
    for aresta in bruto.get("links") or bruto.get("edges") or []:
        origem = aresta.get("source") or aresta.get("from")
        destino = aresta.get("target") or aresta.get("to")
        if origem is None or destino is None:
            continue
        dados = {k: v for k, v in aresta.items() if k not in {"source", "target", "from", "to"}}
        G.add_edge(origem, destino, **dados)
    comunidades: dict[int, list[str]] = defaultdict(list)
    for no in bruto.get("nodes", []):
        comunidades[int(no["community"])].append(no["id"])
    return bruto, G, dict(comunidades)


def gravar_rotulos(bruto: dict, rotulos: dict[int, str]) -> None:
    for no in bruto.get("nodes", []):
        cid = int(no["community"])
        if cid in rotulos:
            no["community_name"] = rotulos[cid]
    tmp = GRAFO.with_suffix(".json.tmp")
    tmp.write_text(json.dumps(bruto, ensure_ascii=False, separators=(",", ":")), encoding="utf-8")
    tmp.replace(GRAFO)
    ROTULOS.write_text(
        json.dumps({str(k): v for k, v in sorted(rotulos.items())}, ensure_ascii=False, indent=None)
        + "\n",
        encoding="utf-8",
        newline="\n",
    )


def gravar_assinatura(comunidades: dict[int, list[str]]) -> None:
    try:
        from graphify.cluster import community_member_sigs
    except ImportError:
        return
    sigs = community_member_sigs(comunidades)
    ASSINATURA.write_text(
        json.dumps({str(k): v for k, v in sorted(sigs.items())}, ensure_ascii=False) + "\n",
        encoding="utf-8",
        newline="\n",
    )


def gravar_relatorio(G: nx.Graph, comunidades: dict[int, list[str]], rotulos: dict[int, str], bruto: dict) -> None:
    try:
        from graphify.report import generate, load_learning_for_report
    except ImportError:
        return
    coesao: dict[int, float] = {}
    deuses: list[dict] = []
    surpresas: list[dict] = []
    perguntas = None
    if ANALISE.exists():
        try:
            analise = json.loads(ANALISE.read_text(encoding="utf-8"))
        except json.JSONDecodeError:
            analise = {}
        coesao = {int(k): float(v) for k, v in (analise.get("cohesion") or {}).items()}
        deuses = analise.get("gods") or []
        surpresas = analise.get("surprises") or []
        perguntas = analise.get("questions")
    relatorio = generate(
        G,
        comunidades,
        coesao,
        rotulos,
        deuses,
        surpresas,
        {"warning": "cluster-only mode — file stats not available"},
        {"input": 0, "output": 0},
        str(RAIZ),
        suggested_questions=perguntas,
        built_at_commit=bruto.get("built_at_commit"),
        learning=load_learning_for_report(GRAFO),
    )
    RELATORIO.write_text(relatorio, encoding="utf-8", newline="\n")


def main() -> int:
    if not GRAFO.exists():
        print(f"ferramentas/grafo-nomear: não achei {GRAFO}", file=sys.stderr)
        return 1
    bruto, G, comunidades = carregar_grafo(GRAFO)
    rotulos = {cid: nomear_comunidade(G, membros) for cid, membros in comunidades.items()}
    gravar_rotulos(bruto, rotulos)
    gravar_assinatura(comunidades)
    gravar_relatorio(G, comunidades, rotulos, bruto)
    amostra = [rotulos[c] for c in sorted(comunidades, key=lambda c: -len(comunidades[c]))[:12]]
    print(f"Nomeei {len(rotulos)} comunidades pelo caminho.")
    print("Maiores:", "; ".join(amostra))
    return 0


if __name__ == "__main__":
    sys.exit(main())
