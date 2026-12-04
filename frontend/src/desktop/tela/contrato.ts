// O que uma tela de lista precisa receber para ser desenhada. A tela não conhece módulo
// nem tabela: desenha o que a definição diz, com os componentes do desktop.
//
// Quem entrega isto é uma Fonte. Hoje a única é a de exemplo do mostruário
// (frontend/mostruario/exemplo.ts). A do servidor entra quando o backend responder em
// JSON; os nomes abaixo são a proposta do desktop para esse acordo.

export type Opcao = { valor: string; rotulo: string };

// Uma ação que a pessoa pode não ter: o motivo aparece na dica do botão desabilitado.
export type Permissao = { permitido: boolean; motivo?: string };

export type TipoDeCampo = "texto" | "numero" | "data" | "escolha" | "area" | "oculto";

export type Coluna = {
  // Estável: não muda quando o rótulo ou a consulta mudam.
  id: string;
  rotulo: string;
  tipo: "texto" | "numero" | "data";
  estreita?: boolean;
};

export type CampoDoFiltro = {
  id: string;
  rotulo: string;
  tipo: "texto" | "numero" | "escolha";
  opcoes?: Opcao[];
};

export type Linha = {
  // O que identifica o registro para abrir a edição.
  chave: string;
  // Uma célula por coluna, na ordem das colunas, já formatada para ler.
  celulas: string[];
};

export type Lista = {
  // Como a tela se chama, no termo do GLOSSARY.md.
  titulo: string;
  colunas: Coluna[];
  filtros: CampoDoFiltro[];
  linhas: Linha[];
  total: number;
  pagina: number;
  porPagina: number;
  incluir: Permissao;
  // Títulos e largura da janela de inclusão e edição.
  janela: { incluir: string; editar: string; largura?: number };
};

export type CampoDoFormulario = {
  id: string;
  rotulo: string;
  tipo: TipoDeCampo;
  valor: string;
  opcoes?: Opcao[];
  obrigatorio?: boolean;
  somenteLeitura?: boolean;
  descricao?: string;
};

export type Formulario = {
  // Vazia na inclusão.
  chave: string;
  campos: CampoDoFormulario[];
  gravar: Permissao;
};

export type Gravacao =
  | { ok: true; chave: string }
  // erros: uma mensagem por campo, pelo id. geral: o que não é de um campo só.
  | { ok: false; erros: Record<string, string>; geral?: string };

export type ValoresDoFiltro = Record<string, string>;

export type Fonte = {
  lista(filtro: ValoresDoFiltro, pagina: number): Promise<Lista>;
  formulario(chave: string): Promise<Formulario>;
  gravar(chave: string, dados: FormData): Promise<Gravacao>;
};

export function mensagemDe(erro: unknown): string {
  return erro instanceof Error ? erro.message : String(erro);
}
