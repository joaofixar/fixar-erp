// Clientes de exemplo: a lista que abre ficha. Seções, grupos, máscara, cidade que depende
// da UF e o CNPJ conferido ao sair do campo, nas três situações: já é cliente, é só
// fornecedor, está inativo. Tudo na memória da página.
import type { Calculo, CampoDoFormulario, Conferencia, Fonte, Formulario, Gravacao, Lista, Opcao, ValoresDoFiltro } from "../src/desktop";
import { arquivoDeExemplo } from "./arquivo-de-exemplo";

const espera = (ms: number) => new Promise((resolver) => window.setTimeout(resolver, ms));

// O mostruário não tem a rota de uso único do servidor: o texto abre na aba, como o arquivo abriria.
function rotaDeExemplo(texto: string): string {
  return URL.createObjectURL(new Blob([texto], { type: "text/plain;charset=utf-8" }));
}

type Cliente = {
  id: number;
  nome: string;
  fantasia: string;
  cnpj: string;
  uf: string;
  cidade: string;
  telefone: string;
  observacao: string;
  lista: string;
  cliente: boolean;
  fornecedor: boolean;
  ativo: boolean;
};

const CIDADES: Record<string, string[]> = {
  PR: ["Cascavel", "Curitiba", "Londrina", "Maringá", "Ponta Grossa"],
  SC: ["Blumenau", "Chapecó", "Florianópolis", "Itajaí", "Joinville", "São José"],
  SP: ["Campinas", "Guarulhos", "Santos", "São Bernardo do Campo", "São Paulo", "Sorocaba"],
};

const opcoesDe = (valores: string[]): Opcao[] => [
  { valor: "", rotulo: "" },
  ...valores.map((valor) => ({ valor, rotulo: valor.toUpperCase() })),
];

const semPontuacao = (texto: string) => texto.replace(/\W/g, "").toUpperCase();

function novo(id: number, nome: string, fantasia: string, cnpj: string, uf: string, cidade: string, papeis: string): Cliente {
  return {
    id,
    nome,
    fantasia,
    cnpj,
    uf,
    cidade,
    telefone: "3433-1000",
    observacao: "",
    lista: "1",
    cliente: papeis.includes("c"),
    fornecedor: papeis.includes("f"),
    ativo: !papeis.includes("i"),
  };
}

// --- As listas filhas da ficha: Contatos abre o registro numa janela; E-mails põe o
// formulário ao lado da lista. Gravar devolve atualizarPai, e o resumo do cliente conta os contatos.

type Contato = { id: number; nome: string };

function filhaDeExemplo(rota: string, titulo: string, contatos: Contato[]): Fonte {
  return {
    id: rota,
    async lista(_filtro: ValoresDoFiltro, numero: number): Promise<Lista> {
      await espera(120);
      return {
        titulo,
        colunas: [
          { id: "id", rotulo: "Id", tipo: "numero", estreita: true },
          { id: "nome", rotulo: "Nome", tipo: "texto" },
        ],
        filtros: [],
        linhas: contatos.map((contato) => ({ chave: String(contato.id), celulas: [String(contato.id), contato.nome] })),
        total: contatos.length,
        pagina: numero,
        porPagina: 20,
        incluir: { permitido: true },
        janela: { incluir: "Incluir " + titulo.toLowerCase(), editar: titulo, largura: 420 },
      };
    },
    async formulario(chave: string) {
      await espera(80);
      const contato = contatos.find((item) => String(item.id) === chave);
      return {
        chave,
        campos: [{ id: "nome", rotulo: "Nome", tipo: "texto", valor: contato?.nome ?? "", obrigatorio: true, maiusculas: true }],
        gravar: { permitido: true },
        // No formulário ao lado, o comando do registro entrega o arquivo. A janela não leva comando.
        ...(titulo === "E-mails" && chave
          ? { comandos: [{ nome: "abrir", rotulo: "Abrir arquivo", permitido: { permitido: true } }] }
          : {}),
      };
    },
    exportar(formato) {
      return arquivoDeExemplo(
        formato,
        titulo,
        ["Id", "Nome"],
        contatos.map((contato) => [String(contato.id), contato.nome]),
      );
    },
    async comando(nome: string, chave: string): Promise<Gravacao> {
      await espera(120);
      if (nome !== "abrir") return { ok: false, geral: "Comando desconhecido." };
      const contato = contatos.find((item) => String(item.id) === chave);
      if (!contato) return { ok: false, geral: "Arquivo não encontrado. Por favor, contate o suporte tecnico." };
      return { ok: true, chave, arquivo: { nome: contato.nome + ".txt", rota: rotaDeExemplo(contato.nome + "\n") } };
    },
    async gravar(chave: string, dados: FormData): Promise<Gravacao> {
      await espera(200);
      const nome = String(dados.get("nome") ?? "").trim().toUpperCase();
      if (!nome) return { ok: false, erros: { nome: "Preencha o campo." } };
      const contato = contatos.find((item) => String(item.id) === chave);
      if (contato) {
        contato.nome = nome;
        return { ok: true, chave, atualizarPai: true };
      }
      const id = Math.max(0, ...contatos.map((item) => item.id)) + 1;
      contatos.push({ id, nome });
      return { ok: true, chave: String(id), atualizarPai: true };
    },
  };
}

export function clientes(): Fonte {
  // Pela rota da filha: a mesma rota, a mesma lista, enquanto a página estiver aberta.
  const filhas = new Map<string, { fonte: Fonte; contatos: Contato[] }>();
  function filha(rota: string) {
    let achada = filhas.get(rota);
    if (!achada) {
      const contatos: Contato[] = [];
      achada = { fonte: filhaDeExemplo(rota, rota.includes("/emails/") ? "E-mails" : "Contatos", contatos), contatos };
      filhas.set(rota, achada);
    }
    return achada;
  }
  const rotaDaFilha = (nome: string, cliente: Cliente) => "exemplo/clientes/filha/" + nome + "/" + cliente.id + "/";

  const todos: Cliente[] = [
    novo(101, "METALÚRGICA ALVORADA LTDA", "ALVORADA", "11.222.333/0001-81", "SC", "Joinville", "c"),
    novo(102, "CONSTRUTORA HORIZONTE S.A.", "HORIZONTE", "45.723.174/0001-10", "SP", "São Paulo", "cf"),
    novo(103, "AÇOS PAINEIRA LTDA", "PAINEIRA", "33.000.167/0001-01", "PR", "Curitiba", "f"),
    novo(104, "ELETRO NORTE COMÉRCIO", "ELETRO NORTE", "60.701.190/0001-04", "SC", "Blumenau", "ci"),
  ];

  function formulario(cliente: Cliente | undefined): Formulario {
    const campos: CampoDoFormulario[] = [
      { id: "cnpj", rotulo: "CNPJ", tipo: "cnpj", valor: cliente?.cnpj ?? "", largura: 3, confere: "documento" },
      { id: "nome", rotulo: "Razão social", tipo: "texto", valor: cliente?.nome ?? "", largura: 5, obrigatorio: true, maximo: 60, maiusculas: true, calcula: true },
      { id: "fantasia", rotulo: "Nome fantasia", tipo: "texto", valor: cliente?.fantasia ?? "", largura: 4, maximo: 40, maiusculas: true },
      { id: "uf", rotulo: "UF", tipo: "escolha", valor: cliente?.uf ?? "", largura: 2, obrigatorio: true, opcoes: opcoesDe(Object.keys(CIDADES)) },
      {
        id: "cidade",
        rotulo: "Cidade",
        tipo: "escolha",
        valor: cliente?.cidade ?? "",
        largura: 4,
        obrigatorio: true,
        dependeDe: "uf",
        opcoes: opcoesDe(CIDADES[cliente?.uf ?? ""] ?? []),
      },
      { id: "telefone", rotulo: "Telefone", tipo: "telefone", valor: cliente?.telefone ?? "", largura: 3 },
      { id: "observacao", rotulo: "Observação", tipo: "area", valor: cliente?.observacao ?? "", largura: 12, maiusculas: true },
      {
        id: "lista",
        rotulo: "Lista de preço",
        tipo: "escolha",
        valor: cliente?.lista ?? "1",
        largura: 3,
        obrigatorio: true,
        opcoes: [
          { valor: "1", rotulo: "Preço 1" },
          { valor: "2", rotulo: "Preço 2" },
        ],
      },
    ];
    return {
      chave: cliente ? String(cliente.id) : "",
      campos,
      gravar: { permitido: true },
      secoes: [
        {
          id: "cadastro",
          rotulo: "Cadastro",
          grupos: [
            { rotulo: "Identificação", campos: ["cnpj", "nome", "fantasia"] },
            { rotulo: "Endereço e contato", campos: ["uf", "cidade", "telefone", "observacao"] },
          ],
        },
        { id: "comercial", rotulo: "Comercial", grupos: [{ rotulo: "", campos: ["lista"] }] },
      ],
      filhas: [
        { id: "contatos", rotulo: "Contatos", rota: cliente ? rotaDaFilha("contatos", cliente) : "", habilitada: !!cliente, edicao: "janela" },
        { id: "emails", rotulo: "E-mails", rota: cliente ? rotaDaFilha("emails", cliente) : "", habilitada: !!cliente, edicao: "aoLado" },
      ],
      comandos: cliente ? [{ nome: "abrir", rotulo: "Abrir arquivo", permitido: { permitido: true } }] : undefined,
      cabecalho: cliente
        ? {
            titulo: cliente.nome,
            resumo: [
              { rotulo: "Código", valor: String(cliente.id) },
              { rotulo: "Cidade", valor: cliente.cidade.toUpperCase() },
              { rotulo: "UF", valor: cliente.uf },
              { rotulo: "Contatos", valor: String(filha(rotaDaFilha("contatos", cliente)).contatos.length) },
            ],
            selos: ["Cliente", ...(cliente.fornecedor ? ["Fornecedor"] : [])],
          }
        : { titulo: "Novo cliente", resumo: [], selos: [] },
    };
  }

  function dono(cnpj: string, chave: string): Cliente | undefined {
    return todos.find((item) => semPontuacao(item.cnpj) === semPontuacao(cnpj) && String(item.id) !== chave);
  }

  function selecionados(filtro: ValoresDoFiltro, ordem: string) {
    const procurado = (filtro["nome"] ?? "").toUpperCase();
    const achados = todos.filter((item) => item.cliente && item.ativo && item.nome.includes(procurado));
    const decrescente = ordem.startsWith("-");
    const campo = decrescente ? ordem.slice(1) : ordem;
    const ler: Record<string, (item: Cliente) => string | number> = {
      id: (item) => item.id,
      nome: (item) => item.nome,
      cnpj: (item) => item.cnpj,
      cidade: (item) => item.cidade,
      uf: (item) => item.uf,
    };
    const valor = ler[campo];
    const ordenados = valor
      ? achados.slice().sort((a, b) => {
          const esquerda = valor(a);
          const direita = valor(b);
          const comparado = typeof esquerda === "number" && typeof direita === "number" ? esquerda - direita : String(esquerda).localeCompare(String(direita), "pt-BR");
          return decrescente ? -comparado : comparado;
        })
      : achados;
    return { achados, ordenados, ordem: valor ? ordem : "" };
  }

  function celulas(item: Cliente): string[] {
    return [String(item.id), item.nome, item.cnpj, item.cidade.toUpperCase(), item.uf];
  }

  return {
    id: "exemplo/clientes",
    async lista(filtro: ValoresDoFiltro, numero: number, _aba = "", ordem = ""): Promise<Lista> {
      await espera(150);
      const pedida = selecionados(filtro, ordem);
      return {
        titulo: "Clientes",
        colunas: [
          { id: "id", rotulo: "Código", tipo: "numero", estreita: true, ordenavel: true },
          { id: "nome", rotulo: "Razão social", tipo: "texto", ordenavel: true },
          { id: "cnpj", rotulo: "CNPJ", tipo: "texto", ordenavel: true },
          { id: "cidade", rotulo: "Cidade", tipo: "texto", ordenavel: true },
          { id: "uf", rotulo: "UF", tipo: "texto", estreita: true, ordenavel: true },
        ],
        filtros: [{ id: "nome", rotulo: "Nome", tipo: "texto" }],
        linhas: pedida.ordenados.slice((numero - 1) * 20, numero * 20).map((item) => ({
          chave: String(item.id),
          titulo: item.nome,
          celulas: celulas(item),
        })),
        total: pedida.achados.length,
        ...(pedida.ordem ? { ordem: pedida.ordem } : {}),
        pagina: numero,
        porPagina: 20,
        incluir: { permitido: true },
        edicao: "ficha",
        janela: { incluir: "Novo cliente", editar: "Cliente" },
        comandos: [{ nome: "inativar", rotulo: "Inativar", permitido: { permitido: true }, perigo: true, onde: "selecao" }],
      };
    },
    // A bancada (ADR 0049): o cabeçalho do registro e as listas filhas com a quantidade.
    async inspetor(chave: string) {
      const achado = todos.find((item) => String(item.id) === chave);
      if (!achado) throw new Error("Registro inexistente.");
      const ficha = formulario(achado);
      return {
        chave,
        cabecalho: ficha.cabecalho,
        filhas: (ficha.filhas ?? []).map((item) => ({ ...item, total: filha(item.rota).contatos.length })),
      };
    },
    async formulario(chave: string) {
      await espera(100);
      const cliente = todos.find((item) => String(item.id) === chave);
      if (chave && !cliente) throw new Error("Registro não encontrado.");
      return formulario(cliente);
    },
    async gravar(chave: string, dados: FormData): Promise<Gravacao> {
      await espera(300);
      const texto = (nome: string) => String(dados.get(nome) ?? "").trim();
      const erros: Record<string, string> = {};
      for (const nome of ["nome", "uf", "cidade", "lista"]) {
        if (texto(nome) === "") erros[nome] = "Preencha o campo.";
      }
      const repetido = texto("cnpj") ? dono(texto("cnpj"), chave) : undefined;
      if (repetido) erros["cnpj"] = "Já cadastrado: " + repetido.nome + " (" + repetido.id + ").";
      if (Object.keys(erros).length) return { ok: false, erros };
      let cliente = todos.find((item) => String(item.id) === chave);
      if (!cliente) {
        cliente = novo(Math.max(...todos.map((item) => item.id)) + 1, "", "", "", "", "", "c");
        todos.push(cliente);
      }
      Object.assign(cliente, {
        nome: texto("nome").toUpperCase(),
        fantasia: texto("fantasia").toUpperCase(),
        cnpj: texto("cnpj"),
        uf: texto("uf"),
        cidade: texto("cidade"),
        telefone: texto("telefone"),
        observacao: texto("observacao").toUpperCase(),
        lista: texto("lista"),
      });
      return { ok: true, chave: String(cliente.id) };
    },
    async opcoes(_campo: string, valor: string) {
      await espera(120);
      return opcoesDe(CIDADES[valor] ?? []);
    },
    // O nome fantasia vazio recebe a razão social (Regras::calcular da d024).
    async calcular(_campo: string, valores: Record<string, string>): Promise<Calculo> {
      await espera(120);
      const nome = (valores["nome"] ?? "").trim().toUpperCase();
      return (valores["fantasia"] ?? "").trim() === "" && nome !== "" ? { valores: { fantasia: nome } } : { valores: {} };
    },
    async conferir(_consulta: string, dados: Record<string, string>): Promise<Conferencia> {
      await espera(120);
      const valor = dados["valor"] ?? "";
      if (semPontuacao(valor).length !== 14) return { tom: "erro", mensagem: "O CNPJ é inválido." };
      const achado = dono(valor, dados["chave"] ?? "");
      if (!achado) return { tom: "ok" };
      const registro = { chave: String(achado.id), titulo: achado.nome };
      const quem = achado.nome + " (" + achado.id + ").";
      if (!achado.ativo) {
        return {
          tom: "atencao",
          mensagem: "Já cadastrado e inativo: " + quem,
          registro,
          acao: { comando: "reativar", rotulo: "Reativar como cliente" },
        };
      }
      if (achado.cliente) {
        return { tom: "erro", mensagem: "Já cadastrado como cliente: " + quem, registro, acao: { rotulo: "Abrir cadastro" } };
      }
      return {
        tom: "atencao",
        mensagem: "Já cadastrado como fornecedor: " + quem,
        registro,
        acao: { comando: "tornar", rotulo: "Tornar também cliente" },
      };
    },
    async comando(nome: string, chave: string, dados: Record<string, string> = {}, chaves: string[] = []): Promise<Gravacao> {
      await espera(200);
      if (nome === "abrir") {
        const cliente = todos.find((item) => String(item.id) === chave);
        if (!cliente) return { ok: false, geral: "Registro não encontrado." };
        return { ok: true, chave, arquivo: { nome: cliente.nome + ".txt", rota: rotaDeExemplo("Ficha de " + cliente.nome + "\n") } };
      }
      if (nome === "inativar") {
        const marcados = todos.filter((item) => chaves.includes(String(item.id)));
        if (marcados.length === 0) return { ok: false, geral: "Marque ao menos uma linha." };
        if (dados["confirmado"] !== "S") return { ok: false, confirmar: "Inativar " + marcados.length + " cliente(s)? Eles saem da lista." };
        for (const item of marcados) item.ativo = false;
        return { ok: true, chave: "" };
      }
      const cliente = todos.find((item) => String(item.id) === chave);
      if (!cliente) return { ok: false, geral: "Registro não encontrado." };
      cliente.cliente = true;
      cliente.ativo = true;
      return { ok: true, chave };
    },
    exportar(formato, filtro, _aba = "", ordem = "") {
      const pedida = selecionados(filtro, ordem);
      return arquivoDeExemplo(
        formato,
        "Clientes",
        ["Código", "Razão social", "CNPJ", "Cidade", "UF"],
        pedida.ordenados.map((item) => celulas(item)),
      );
    },
    daRota: (rota: string) => filha(rota).fonte,
  };
}
