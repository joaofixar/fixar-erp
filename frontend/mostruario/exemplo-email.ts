// O e-mail de exemplo: a janela Enviar por e-mail (src/desktop/livres/etc/email.tsx) com o orçamento
// de exemplo. A prévia é a que o servidor monta (Fx\Dominio\Email\Layout), gerada uma vez; o texto
// da janela entra no lugar do primeiro parágrafo, como no servidor.
import type * as z from "zod/mini";
import type { Fonte, Gravacao } from "../src/desktop";

const espera = (ms: number) => new Promise((pronto) => setTimeout(pronto, ms));

const PREVIA = "<!DOCTYPE html><html lang=\"pt-BR\"><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width\"><title>Orçamento 174688</title></head><body style=\"margin:0;padding:0;background:#f3f4f6;\"><table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"background:#f3f4f6;\"><tr><td align=\"center\" style=\"padding:24px 12px;\"><table role=\"presentation\" width=\"640\" cellpadding=\"0\" cellspacing=\"0\" style=\"width:640px;max-width:100%;background:#ffffff;border:1px solid #e3e6ea;border-radius:2px;font-family:'Segoe UI', system-ui, -apple-system, Roboto, Arial, sans-serif;font-size:14px;line-height:1.5;color:#1a1d21;\"><tr><td style=\"padding:12px 20px;background:#fafbfc;border-bottom:2px solid #2f5d9e;\"><table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\"><tr><td style=\"font-size:15px;font-weight:600;color:#1a1d21;\">FIXAR</td><td align=\"right\" style=\"font-family:Consolas, 'SFMono-Regular', Menlo, monospace;font-size:13px;color:#2f5d9e;white-space:nowrap;\">VEN 174688</td></tr></table></td></tr><tr><td style=\"padding:20px;\"><p style=\"margin:0 0 12px;\">@@TEXTO@@</p><div style=\"margin:20px 0 6px;font-size:11px;font-weight:600;letter-spacing:0.06em;text-transform:uppercase;color:#646d79;\">RESUMO</div><table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"border-collapse:collapse;border-top:1px solid #e3e6ea;\"><tr><td style=\"padding:5px 12px 5px 0;border-bottom:1px solid #e3e6ea;font-size:12px;color:#646d79;white-space:nowrap;width:30%;\">Cliente</td><td style=\"padding:5px 0;border-bottom:1px solid #e3e6ea;font-size:13px;color:#1a1d21;\">ACME INDÚSTRIA METALÚRGICA LTDA</td></tr><tr><td style=\"padding:5px 12px 5px 0;border-bottom:1px solid #e3e6ea;font-size:12px;color:#646d79;white-space:nowrap;width:30%;\">Emissão</td><td style=\"padding:5px 0;border-bottom:1px solid #e3e6ea;font-size:13px;color:#1a1d21;\">14/12/2026</td></tr><tr><td style=\"padding:5px 12px 5px 0;border-bottom:1px solid #e3e6ea;font-size:12px;color:#646d79;white-space:nowrap;width:30%;\">Validade da proposta</td><td style=\"padding:5px 0;border-bottom:1px solid #e3e6ea;font-size:13px;color:#1a1d21;\">10 DIAS</td></tr><tr><td style=\"padding:5px 12px 5px 0;border-bottom:1px solid #e3e6ea;font-size:12px;color:#646d79;white-space:nowrap;width:30%;\">Prazo de entrega</td><td style=\"padding:5px 0;border-bottom:1px solid #e3e6ea;font-size:13px;color:#1a1d21;\">5 DIAS ÚTEIS</td></tr><tr><td style=\"padding:5px 12px 5px 0;border-bottom:1px solid #e3e6ea;font-size:12px;color:#646d79;white-space:nowrap;width:30%;\">Condição de pagamento</td><td style=\"padding:5px 0;border-bottom:1px solid #e3e6ea;font-size:13px;color:#1a1d21;\">28/56</td></tr><tr><td style=\"padding:5px 12px 5px 0;border-bottom:1px solid #e3e6ea;font-size:12px;color:#646d79;white-space:nowrap;width:30%;\">Vendedor</td><td style=\"padding:5px 0;border-bottom:1px solid #e3e6ea;font-size:13px;color:#1a1d21;\">BRUNO</td></tr><tr><td style=\"padding:5px 12px 5px 0;border-bottom:1px solid #e3e6ea;font-size:12px;color:#646d79;white-space:nowrap;width:30%;\">Produtos</td><td style=\"padding:5px 0;border-bottom:1px solid #e3e6ea;font-size:13px;color:#1a1d21;\">R$ 1.200,50</td></tr><tr><td style=\"padding:5px 12px 5px 0;border-bottom:1px solid #e3e6ea;font-size:12px;color:#646d79;white-space:nowrap;width:30%;\">Frete</td><td style=\"padding:5px 0;border-bottom:1px solid #e3e6ea;font-size:13px;color:#1a1d21;\">R$ 35,00</td></tr><tr><td style=\"padding:5px 12px 5px 0;border-bottom:1px solid #e3e6ea;font-size:12px;color:#646d79;white-space:nowrap;width:30%;\">Total</td><td style=\"padding:5px 0;border-bottom:1px solid #e3e6ea;font-size:13px;color:#1a1d21;\">R$ 1.235,50</td></tr></table><div style=\"margin:20px 0 6px;font-size:11px;font-weight:600;letter-spacing:0.06em;text-transform:uppercase;color:#646d79;\">ITENS</div><table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"border-collapse:collapse;border:1px solid #e3e6ea;\"><tr><th align=\"left\" style=\"padding:5px 6px;background:#fafbfc;border-bottom:1px solid #e3e6ea;font-size:11px;font-weight:600;color:#646d79;text-transform:uppercase;letter-spacing:0.04em;\">Código</th><th align=\"left\" style=\"padding:5px 6px;background:#fafbfc;border-bottom:1px solid #e3e6ea;font-size:11px;font-weight:600;color:#646d79;text-transform:uppercase;letter-spacing:0.04em;\">Descrição</th><th align=\"left\" style=\"padding:5px 6px;background:#fafbfc;border-bottom:1px solid #e3e6ea;font-size:11px;font-weight:600;color:#646d79;text-transform:uppercase;letter-spacing:0.04em;\">Un.</th><th align=\"right\" style=\"padding:5px 6px;background:#fafbfc;border-bottom:1px solid #e3e6ea;font-size:11px;font-weight:600;color:#646d79;text-transform:uppercase;letter-spacing:0.04em;\">Qtd.</th><th align=\"right\" style=\"padding:5px 6px;background:#fafbfc;border-bottom:1px solid #e3e6ea;font-size:11px;font-weight:600;color:#646d79;text-transform:uppercase;letter-spacing:0.04em;\">Unitário</th><th align=\"right\" style=\"padding:5px 6px;background:#fafbfc;border-bottom:1px solid #e3e6ea;font-size:11px;font-weight:600;color:#646d79;text-transform:uppercase;letter-spacing:0.04em;\">Total</th></tr><tr><td align=\"left\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;\">I02103</td><td align=\"left\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;\">PARAFUSO SEXTAVADO 1/4 X 2&quot; ZINCADO</td><td align=\"left\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;\">UN</td><td align=\"right\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;white-space:nowrap;font-variant-numeric:tabular-nums;\">100</td><td align=\"right\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;white-space:nowrap;font-variant-numeric:tabular-nums;\">R$ 2,50</td><td align=\"right\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;white-space:nowrap;font-variant-numeric:tabular-nums;\">R$ 250,00</td></tr><tr><td align=\"left\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;\">I02104</td><td align=\"left\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;\">PORCA SEXTAVADA 1/4 ZINCADA</td><td align=\"left\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;\">CX</td><td align=\"right\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;white-space:nowrap;font-variant-numeric:tabular-nums;\">2,5</td><td align=\"right\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;white-space:nowrap;font-variant-numeric:tabular-nums;\">R$ 380,20</td><td align=\"right\" style=\"padding:5px 6px;border-bottom:1px solid #e3e6ea;font-size:12px;color:#1a1d21;white-space:nowrap;font-variant-numeric:tabular-nums;\">R$ 950,50</td></tr></table><div style=\"margin-top:20px;padding-top:12px;border-top:1px solid #e3e6ea;\"><p style=\"margin:0\"><strong>Bruno Henrique</strong><br>Vendas · Fixar Industrial<br>(41) 3333-4444</p></div></td></tr><tr><td style=\"padding:10px 20px;border-top:1px solid #e3e6ea;font-size:11px;color:#646d79;\">Orçamento 174688 · FIXAR</td></tr></table></td></tr></table></body></html>";

const MARCA = '<p style="margin:0 0 12px;">@@TEXTO@@</p>';

function escapar(texto: string): string {
  return texto.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
}

function comTexto(texto: string): string {
  const paragrafos = texto
    .trim()
    .split(/\n\s*\n/)
    .filter((bloco) => bloco.trim() !== "")
    .map((bloco) => '<p style="margin:0 0 12px;">' + escapar(bloco.trim()).replace(/\n/g, "<br>") + "</p>")
    .join("");
  return PREVIA.replace(MARCA, paragrafos);
}

const TEXTO = "Ana,\n\nSegue o orçamento 174688.\n\nQualquer dúvida, estou à disposição.";

export function email({ semCaixa = false }: { semCaixa?: boolean } = {}): Fonte {
  const rascunho = {
    modelo: "orcamento",
    id: "174688",
    documento: "VEN 174688",
    titulo: "Orçamento 174688",
    para: "ana@acme.com.br",
    cc: "",
    assunto: "Orçamento 174688 - FIXAR",
    texto: TEXTO,
    anexos: [] as string[],
    avisos: ["O PDF do documento ainda não está disponível: o e-mail sai com o resumo e os itens no corpo."],
    remetente: semCaixa ? null : { endereco: "bruno@fixarindustrial.com.br", nome: "Bruno" },
    semCaixa: semCaixa ? "Sua caixa de e-mail não está configurada. Configure em Meu usuário para enviar." : "",
    historico: [
      { quando: "2026-12-15 16:42:10", quem: "BRUNO", para: "ana@acme.com.br", assunto: "Orçamento 174688 - FIXAR", enviado: true, erro: "" },
      { quando: "2026-12-15 16:40:02", quem: "BRUNO", para: "compras@acme", assunto: "Orçamento 174688 - FIXAR", enviado: false, erro: "SMTP Error: Could not authenticate." },
    ],
  };
  return {
    id: "exemplo/email",
    lista: () => Promise.reject(new Error("O e-mail não tem lista.")),
    formulario: () => Promise.reject(new Error("O e-mail não tem formulário.")),
    gravar: () => Promise.reject(new Error("O e-mail não grava.")),
    async consultar<T>(nome: string, dados: Record<string, string>, esquema: z.ZodMiniType<T>): Promise<T> {
      await espera(150);
      if (nome === "previa") return esquema.parse({ html: comTexto(dados.texto ?? TEXTO) });
      return esquema.parse(rascunho);
    },
    async comando(_nome: string, chave: string, dados: Record<string, string | File> = {}): Promise<Gravacao> {
      await espera(400);
      const para = String(dados.para ?? "");
      if (!para.includes("@")) return { ok: false, erros: { para: "Informe ao menos um destinatário." } };
      return { ok: true, chave };
    },
  } as Fonte;
}
