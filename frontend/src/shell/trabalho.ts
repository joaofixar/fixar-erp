// Com a faixa vazia, a área mostra o cartão do certificado quando ele existe, os avisos e
// as notas da mais nova à mais antiga. Uma aba visível tira os três. Versão, cobrança,
// últimas atualizações, logo de fundo e notificação de vídeo ficam de fora.
import { estado } from "./estado";

function dataDaNota(nota: Element): string {
  return nota.querySelector("time")?.getAttribute("datetime") || "";
}

function blocoCertificado(desktop: HTMLElement): HTMLElement | null {
  for (const img of Array.from(desktop.getElementsByTagName("img"))) {
    const src = img.getAttribute("src") || "";
    if (!src.includes("certificadoDigital")) continue;
    const card = img.parentElement;
    if (!card || card === desktop) return null;
    return card;
  }
  return null;
}

export function montarTrabalho(): void {
  const desktop = document.getElementById("desktop");
  if (!desktop || document.getElementById("fx-trabalho")) return;
  const certificado = blocoCertificado(desktop);
  const avisos = Array.from(desktop.querySelectorAll("[data-fx-aviso]"));
  const notas = Array.from(desktop.querySelectorAll("[data-fx-nota]"));
  notas.sort((a, b) => {
    const da = dataDaNota(a);
    const db = dataDaNota(b);
    if (da === db) return 0;
    return da < db ? 1 : -1;
  });
  const trabalho = document.createElement("div");
  trabalho.id = "fx-trabalho";
  if (certificado) {
    certificado.setAttribute("data-fx-certificado", "");
    trabalho.appendChild(certificado);
  }
  for (const aviso of avisos) trabalho.appendChild(aviso);
  for (const nota of notas) {
    for (const midia of Array.from(nota.querySelectorAll("video, iframe"))) midia.remove();
    trabalho.appendChild(nota);
  }
  desktop.appendChild(trabalho);
  // O resto do que o Hardness põe no #desktop some; as janelas ficam.
  for (const filho of Array.from(desktop.children) as HTMLElement[]) {
    if (filho === trabalho) continue;
    if (filho.classList && filho.classList.contains("ui-dialog")) continue;
    filho.hidden = true;
  }
}

export function atualizarTrabalho(): void {
  const trabalho = document.getElementById("fx-trabalho");
  if (!trabalho) return;
  trabalho.hidden = estado.visivel != null;
}
