// O arranjo que a grade segura enquanto está aberta. Esconder, mostrar, mover, soltar,
// ajustar a largura e congelar devolvem o arranjo novo; quem grava é a tela. A ordem
// das colunas inclui as escondidas. A largura é só da coluna que a pessoa ajustou.
// Congelar não muda essa ordem: a grade desenha a presa na esquerda.

import type { Lista } from "./contrato";

export type ArranjoLocal = {
  ordem: string;
  colunas: string[];
  escondidas: string[];
  larguras: Record<string, number>;
  // Vazio quando nenhuma está presa. Uma só.
  congelada: string;
};

export type Direcao = "esquerda" | "direita";

// A primeira leitura monta o arranjo. Sem um gravado, a ordem das colunas é a da tela.
export function arranjoInicial(lista: Lista): ArranjoLocal {
  if (lista.arranjo) {
    return {
      ordem: lista.arranjo.ordem ?? "",
      colunas: lista.arranjo.colunas,
      escondidas: lista.arranjo.escondidas,
      larguras: lista.arranjo.larguras ?? {},
      congelada: lista.arranjo.congelada ?? "",
    };
  }
  return { ordem: lista.ordem ?? "", colunas: lista.colunas.map((coluna) => coluna.id), escondidas: [], larguras: {}, congelada: "" };
}

// Prende esta coluna. Outra presa é solta. A ordem das colunas fica.
export function congelarColuna(arranjo: ArranjoLocal, id: string): ArranjoLocal | null {
  if (arranjo.congelada === id || !arranjo.colunas.includes(id) || arranjo.escondidas.includes(id)) return null;
  return { ...arranjo, congelada: id };
}

export function descongelarColuna(arranjo: ArranjoLocal): ArranjoLocal | null {
  if (arranjo.congelada === "") return null;
  return { ...arranjo, congelada: "" };
}

// As que rolam. A presa fica de fora: não entra no mover nem no arraste.
function colunasQueRolam(arranjo: ArranjoLocal): string[] {
  return arranjo.colunas.filter((coluna) => !arranjo.escondidas.includes(coluna) && coluna !== arranjo.congelada);
}

// Crescente, decrescente, e a terceira ativação da mesma coluna devolve a ordem da tela.
// Outra coluna recomeça crescente. Vazio é a ordem da tela, sem ícone.
export function alternarOrdem(atual: string, id: string): string {
  if (atual === id) return "-" + id;
  if (atual === "-" + id) return "";
  return id;
}

export function esconderColuna(arranjo: ArranjoLocal, id: string): ArranjoLocal | null {
  const visiveis = arranjo.colunas.filter((coluna) => !arranjo.escondidas.includes(coluna));
  if (visiveis.length <= 1 || !visiveis.includes(id)) return null;
  return { ...arranjo, escondidas: [...arranjo.escondidas, id] };
}

export function mostrarColuna(arranjo: ArranjoLocal, id: string): ArranjoLocal {
  return { ...arranjo, escondidas: arranjo.escondidas.filter((coluna) => coluna !== id) };
}

// Troca com a próxima que rola naquela direção, pulando as escondidas. A congelada não entra.
export function moverColuna(arranjo: ArranjoLocal, id: string, direcao: Direcao): ArranjoLocal | null {
  if (id === arranjo.congelada) return null;
  const visiveis = colunasQueRolam(arranjo);
  const indice = visiveis.indexOf(id);
  const vizinho = indice + (direcao === "esquerda" ? -1 : 1);
  if (indice < 0 || vizinho < 0 || vizinho >= visiveis.length) return null;
  const colunas = arranjo.colunas.slice();
  const aqui = colunas.indexOf(id);
  const ali = colunas.indexOf(visiveis[vizinho] ?? "");
  const outra = visiveis[vizinho];
  if (aqui < 0 || ali < 0 || outra === undefined) return null;
  colunas[aqui] = outra;
  colunas[ali] = id;
  return { ...arranjo, colunas };
}

// Leva a coluna ao índice entre as que rolam, um passo de cada vez: a mesma troca do mover.
// A escondida fica no lugar dela. A congelada não entra. A primeira não anda para a esquerda
// e a última não anda para a direita.
export function soltarColuna(arranjo: ArranjoLocal, id: string, indice: number): ArranjoLocal | null {
  const visiveis = colunasQueRolam(arranjo);
  const origem = visiveis.indexOf(id);
  if (origem < 0 || indice < 0 || indice >= visiveis.length || indice === origem) return null;
  const direcao: Direcao = indice < origem ? "esquerda" : "direita";
  let atual: ArranjoLocal = arranjo;
  for (let passo = 0; passo < Math.abs(indice - origem); passo++) {
    const proximo = moverColuna(atual, id, direcao);
    if (!proximo) return null;
    atual = proximo;
  }
  return atual;
}

// A largura é o que a pessoa ajustou, em pixels. As outras colunas não entram.
export function definirLargura(arranjo: ArranjoLocal, id: string, pixels: number): ArranjoLocal | null {
  if (!Number.isInteger(pixels) || pixels < 1 || !arranjo.colunas.includes(id) || arranjo.larguras[id] === pixels) return null;
  return { ...arranjo, larguras: { ...arranjo.larguras, [id]: pixels } };
}

// O duplo clique na borda: esta coluna volta ao tamanho da tela.
export function larguraDaTela(arranjo: ArranjoLocal, id: string): ArranjoLocal | null {
  if (arranjo.larguras[id] === undefined) return null;
  const larguras = { ...arranjo.larguras };
  delete larguras[id];
  return { ...arranjo, larguras };
}
