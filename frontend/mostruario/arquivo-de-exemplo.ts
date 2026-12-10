// O arquivo que a fonte de exemplo abre no lugar do servidor: a lista inteira, não a página.
// O CSV usa vírgula, como o da grade. O PDF leva o título e a data, para a revisão ver o que o
// botão entrega sem a Base.

const ALTURA = 12;
const MARGEM = 36;
const LARGURA = 842;
const ALTURA_PAGINA = 595;
const LINHAS_NA_PAGINA = Math.floor((ALTURA_PAGINA - MARGEM * 2) / ALTURA);
const DADOS_POR_PAGINA = LINHAS_NA_PAGINA - 3;

function celulaCsv(valor: string): string {
  if (valor.includes('"') || valor.includes(",") || valor.includes("\n")) return '"' + valor.replace(/"/g, '""') + '"';
  return valor;
}

function csv(colunas: readonly string[], linhas: readonly (readonly string[])[]): string {
  const corpo = linhas.map((linha) => linha.map((valor) => celulaCsv(valor)).join(","));
  return [colunas.map((coluna) => celulaCsv(coluna)).join(","), ...corpo].join("\n");
}

function escaparPdf(valor: string): string {
  let saida = "";
  for (let i = 0; i < valor.length; i++) {
    const code = valor.charCodeAt(i);
    const char = valor[i] ?? "";
    if (char === "\\") saida += "\\\\";
    else if (char === "(") saida += "\\(";
    else if (char === ")") saida += "\\)";
    else if (code === 10 || code === 13) saida += " ";
    else if (code >= 32 && code <= 126) saida += char;
    else if (code >= 160 && code <= 255) saida += "\\" + code.toString(8).padStart(3, "0");
    else saida += "?";
  }
  return saida;
}

function agora(): string {
  const data = new Date();
  const dois = (numero: number) => String(numero).padStart(2, "0");
  return dois(data.getDate()) + "/" + dois(data.getMonth() + 1) + "/" + data.getFullYear() + " " + dois(data.getHours()) + ":" + dois(data.getMinutes());
}

function pdf(titulo: string, colunas: readonly string[], linhas: readonly (readonly string[])[]): string {
  const quando = agora();
  const cabecalho = colunas.join(" | ");
  const dados = linhas.map((linha) => linha.join(" | "));
  const total = Math.max(1, Math.ceil(dados.length / DADOS_POR_PAGINA));
  const paginas: string[][] = [];
  for (let pagina = 0; pagina < total; pagina++) {
    paginas.push([
      titulo,
      quando + " · " + linhas.length + " registro(s) · página " + (pagina + 1) + "/" + total,
      cabecalho,
      ...dados.slice(pagina * DADOS_POR_PAGINA, (pagina + 1) * DADOS_POR_PAGINA),
    ]);
  }

  const objetos: string[] = [];
  const ids: number[] = [];
  let proximo = 4;
  for (const linhasDaPagina of paginas) {
    const idPagina = proximo++;
    const idConteudo = proximo++;
    ids.push(idPagina);
    const comandos = linhasDaPagina
      .map((linha, indice) => "BT /F1 9 Tf " + MARGEM + " " + (ALTURA_PAGINA - MARGEM - indice * ALTURA) + " Td (" + escaparPdf(linha) + ") Tj ET")
      .join("\n");
    objetos[idPagina] =
      idPagina +
      " 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 " +
      LARGURA +
      " " +
      ALTURA_PAGINA +
      "] /Contents " +
      idConteudo +
      " 0 R /Resources << /Font << /F1 3 0 R >> >> >>\nendobj\n";
    objetos[idConteudo] = idConteudo + " 0 obj\n<< /Length " + comandos.length + " >>\nstream\n" + comandos + "\nendstream\nendobj\n";
  }
  objetos[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
  objetos[2] = "2 0 obj\n<< /Type /Pages /Kids [" + ids.map((id) => id + " 0 R").join(" ") + "] /Count " + ids.length + " >>\nendobj\n";
  objetos[3] = "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

  let pdf = "%PDF-1.4\n";
  const offsets = [0];
  for (let numero = 1; numero < objetos.length; numero++) {
    offsets.push(pdf.length);
    pdf += objetos[numero] ?? "";
  }
  const xref = pdf.length;
  pdf += "xref\n0 " + objetos.length + "\n";
  pdf += "0000000000 65535 f \n";
  for (let numero = 1; numero < offsets.length; numero++) {
    pdf += String(offsets[numero]).padStart(10, "0") + " 00000 n \n";
  }
  pdf += "trailer\n<< /Size " + objetos.length + " /Root 1 0 R >>\nstartxref\n" + xref + "\n%%EOF";
  return pdf;
}

export function arquivoDeExemplo(formato: "csv" | "pdf", titulo: string, colunas: readonly string[], linhas: readonly (readonly string[])[]): string {
  const blob =
    formato === "csv"
      ? new Blob([csv(colunas, linhas)], { type: "text/csv;charset=utf-8" })
      : new Blob([pdf(titulo, colunas, linhas)], { type: "application/pdf" });
  const url = URL.createObjectURL(blob);
  window.setTimeout(() => URL.revokeObjectURL(url), 60000);
  return url;
}
