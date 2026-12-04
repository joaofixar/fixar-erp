// As máscaras do desktop, num lugar só: o mesmo dado se digita do mesmo jeito em toda tela.
// O campo aceita só o que cabe no formato e põe a pontuação sozinho; colar um valor sem
// pontuação dá no mesmo. A máscara não valida: quem diz se o CNPJ existe é o servidor.
import { maskitoTransform, type MaskitoOptions } from "@maskito/core";

const DIGITO = /\d/;
// O CNPJ passou a aceitar letras nas doze primeiras posições (julho de 2026). Os dois
// dígitos verificadores continuam números.
const LETRA_OU_DIGITO = /[A-Za-z\d]/;

function vezes(parte: RegExp, quantas: number): RegExp[] {
  return Array.from({ length: quantas }, () => parte);
}

const MAIUSCULAS: NonNullable<MaskitoOptions["postprocessors"]>[number] = ({ value, selection }) => ({
  value: value.toUpperCase(),
  selection,
});

export const MASCARAS = {
  cnpj: {
    mask: [
      ...vezes(LETRA_OU_DIGITO, 2),
      ".",
      ...vezes(LETRA_OU_DIGITO, 3),
      ".",
      ...vezes(LETRA_OU_DIGITO, 3),
      "/",
      ...vezes(LETRA_OU_DIGITO, 4),
      "-",
      ...vezes(DIGITO, 2),
    ],
    postprocessors: [MAIUSCULAS],
  },
  cpf: {
    mask: [...vezes(DIGITO, 3), ".", ...vezes(DIGITO, 3), ".", ...vezes(DIGITO, 3), "-", ...vezes(DIGITO, 2)],
  },
  cep: { mask: [...vezes(DIGITO, 5), "-", ...vezes(DIGITO, 3)] },
  // Sem o DDD, que fica em campo próprio: oito dígitos, ou nove no celular.
  telefone: {
    mask: ({ value }) =>
      value.replace(/\D/g, "").length > 8
        ? [...vezes(DIGITO, 5), "-", ...vezes(DIGITO, 4)]
        : [...vezes(DIGITO, 4), "-", ...vezes(DIGITO, 4)],
  },
  data: { mask: [...vezes(DIGITO, 2), "/", ...vezes(DIGITO, 2), "/", ...vezes(DIGITO, 4)] },
  dataHora: {
    mask: [...vezes(DIGITO, 2), "/", ...vezes(DIGITO, 2), "/", ...vezes(DIGITO, 4), " ", ...vezes(DIGITO, 2), ":", ...vezes(DIGITO, 2)],
  },
  tempo: { mask: [...vezes(DIGITO, 2), ":", ...vezes(DIGITO, 2)] },
  inteiro: { mask: /^\d*$/ },
} as const satisfies Record<string, MaskitoOptions>;

export type Mascara = keyof typeof MASCARAS;

// O que aparece no campo vazio, para a pessoa ver o formato antes de digitar.
export const EXEMPLOS: Record<Mascara, string> = {
  cnpj: "00.000.000/0000-00",
  cpf: "000.000.000-00",
  cep: "00000-000",
  telefone: "0000-0000",
  data: "dd/mm/aaaa",
  dataHora: "dd/mm/aaaa hh:mm",
  tempo: "hh:mm",
  inteiro: "",
};

/**
 * O valor (o "moeda" do legado): o servidor manda 1.234,56 e entende o que vier com ou sem o
 * ponto de milhar. O campo só não deixa passar das casas nem digitar o que não é número.
 */
export function mascaraDeValor(casas: number): MaskitoOptions {
  return { mask: new RegExp(String.raw`^-?[\d.]*` + (casas > 0 ? String.raw`(,\d{0,` + casas + "})?" : "") + "$") };
}

/** O valor que veio do servidor (com ou sem pontuação) no formato da máscara. */
export function comMascara(valor: string, mascara: Mascara): string {
  return valor === "" ? "" : maskitoTransform(valor, MASCARAS[mascara]);
}
