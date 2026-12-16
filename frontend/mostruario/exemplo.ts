// Fontes de exemplo do mostruário: registros inventados, guardados na memória da página.
// Nada vem do banco e nada é gravado. Servem para ver os componentes com volume, espera e
// erro do servidor, sem depender do backend.
import type { CampoDoFormulario, Fonte, Gravacao, Lista, ValoresDoFiltro } from "../src/desktop";
import { arquivoDeExemplo } from "./arquivo-de-exemplo";

export { clientes } from "./exemplo-clientes";

const espera = (ms: number) => new Promise((resolver) => window.setTimeout(resolver, ms));

// ordem vazia devolve a lista como veio. Com ordem, ordena por aquele campo ("-id" é decrescente).
function aplicarOrdem<T>(itens: T[], ordem: string, valor: (item: T, campo: string) => string | number | undefined): { itens: T[]; ordem: string } {
  const decrescente = ordem.startsWith("-");
  const campo = decrescente ? ordem.slice(1) : ordem;
  if (!campo || itens.some((item) => valor(item, campo) === undefined)) return { itens, ordem: "" };
  const ordenados = itens.slice().sort((a, b) => {
    const esquerda = valor(a, campo);
    const direita = valor(b, campo);
    if (esquerda === undefined || direita === undefined) return 0;
    const comparado = typeof esquerda === "number" && typeof direita === "number" ? esquerda - direita : String(esquerda).localeCompare(String(direita), "pt-BR");
    return decrescente ? -comparado : comparado;
  });
  return { itens: ordenados, ordem };
}

function pagina<T>(itens: T[], numero: number, tamanho: number): T[] {
  return itens.slice((numero - 1) * tamanho, numero * tamanho);
}

// --- Grupos: a lista que a lupa dos centros de custo abre. Nada se inclui daqui.

const NOMES_DE_GRUPO = [
  "Administração", "Fábrica", "Comercial", "Logística", "Fiscal", "Financeiro",
  "Engenharia", "Qualidade", "Manutenção", "Suprimentos", "Diretoria", "Projetos",
];

function nomeDoGrupo(id: string): string {
  return NOMES_DE_GRUPO[Number(id) - 1] ?? "";
}

function fonteDosGrupos(): Fonte {
  const porPagina = 5;
  const grupos = NOMES_DE_GRUPO.map((nome, indice) => ({ id: indice + 1, nome }));
  return {
    id: "exemplo/grupos",
    async lista(filtro: ValoresDoFiltro, numero: number): Promise<Lista> {
      await espera(120);
      const procurado = (filtro["nome"] ?? "").toLocaleLowerCase("pt-BR");
      const achados = grupos.filter((grupo) => grupo.nome.toLocaleLowerCase("pt-BR").includes(procurado));
      return {
        titulo: "Grupos",
        colunas: [
          { id: "id", rotulo: "Id", tipo: "numero", estreita: true },
          { id: "nome", rotulo: "Grupo", tipo: "texto" },
        ],
        filtros: [{ id: "nome", rotulo: "Grupo", tipo: "texto" }],
        linhas: pagina(achados, numero, porPagina).map((grupo) => ({
          chave: String(grupo.id),
          titulo: grupo.nome,
          celulas: [String(grupo.id), grupo.nome],
        })),
        total: achados.length,
        pagina: numero,
        porPagina,
        incluir: { permitido: false, motivo: "A lupa só escolhe um grupo." },
        janela: { incluir: "Grupo", editar: "Grupo" },
      };
    },
    async formulario(chave: string) {
      return { chave, campos: [], gravar: { permitido: false, motivo: "A lupa só escolhe um grupo." } };
    },
    async gravar(): Promise<Gravacao> {
      return { ok: false, geral: "A lupa só escolhe um grupo." };
    },
  };
}

// --- Centros de custo: a tela mais simples, com a lupa do grupo.

type Centro = { id: number; nome: string; ativo: string; grupo: string };

const NOMES = [
  "Administrativo", "Almoxarifado", "Assistência técnica", "Compras", "Comercial interno",
  "Comercial externo", "Contabilidade", "Controladoria", "Corte e dobra", "Diretoria",
  "Engenharia", "Estamparia", "Expedição", "Faturamento", "Ferramentaria", "Financeiro",
  "Fiscal", "Frota", "Galvanização", "Jurídico", "Laboratório", "Limpeza", "Logística",
  "Manutenção elétrica", "Manutenção mecânica", "Manutenção predial", "Marketing",
  "Montagem", "Obras", "Pesquisa e desenvolvimento", "Pintura", "Planejamento",
  "Portaria", "Produção linha 1", "Produção linha 2", "Produção linha 3", "Qualidade",
  "Recebimento", "Recursos humanos", "Refeitório", "Segurança do trabalho", "Solda",
  "Suprimentos", "Tecnologia da informação", "Tesouraria", "Trefilação", "Usinagem",
  "Vendas exportação", "Vendas região norte", "Vendas região sul", "Zincagem",
];

// ajusta: a fonte atende o tamanho pedido, como a do servidor (a lista enche a altura).
const PAGINA_DOS_CENTROS = 20;

export function centrosDeCusto({ ajusta = false }: { ajusta?: boolean } = {}): Fonte {
  const grupos = fonteDosGrupos();
  const centros: Centro[] = NOMES.map((nome, indice) => ({
    id: indice + 1,
    nome: nome.toUpperCase(),
    ativo: "S",
    grupo: String((indice % NOMES_DE_GRUPO.length) + 1),
  }));
  const colunas = ["Id", "Centro de custo", "Grupo"];

  function selecionados(filtro: ValoresDoFiltro, ordem: string) {
    // A busca rápida procura no nome, como a caixa da coluna.
    const procurado = (filtro["nome"] ?? filtro["fx_busca"] ?? "").toUpperCase();
    const grupo = filtro["grupo"] ?? "";
    const achados = centros.filter(
      (centro) => centro.ativo === "S" && centro.nome.includes(procurado) && (grupo === "" || centro.grupo === grupo),
    );
    const pedida = aplicarOrdem(achados, ordem, (centro, campo) => (campo === "id" ? centro.id : campo === "nome" ? centro.nome : undefined));
    const ordenados = pedida.ordem ? pedida.itens : achados.slice().sort((a, b) => a.nome.localeCompare(b.nome, "pt-BR"));
    return { ordenados, ordem: pedida.ordem };
  }

  return {
    id: "exemplo/centros",
    ajustaTamanho: ajusta,
    async lista(filtro: ValoresDoFiltro, numero: number, _aba = "", ordem = "", tamanho?: number): Promise<Lista> {
      const porPagina = ajusta && tamanho !== undefined ? tamanho : PAGINA_DOS_CENTROS;
      await espera(150);
      const pedida = selecionados(filtro, ordem);
      return {
        titulo: "Centros de custo",
        colunas: [
          { id: "id", rotulo: "Id", tipo: "numero", estreita: true, ordenavel: true },
          { id: "nome", rotulo: "Centro de custo", tipo: "texto", ordenavel: true },
          { id: "grupo", rotulo: "Grupo", tipo: "texto" },
        ],
        filtros: [
          { id: "nome", rotulo: "Centro de custo", tipo: "texto", coluna: "nome", rapida: true },
          { id: "grupo", rotulo: "Grupo", tipo: "busca", busca: { rota: grupos.id } },
        ],
        linhas: pagina(pedida.ordenados, numero, porPagina).map((centro) => ({
          chave: String(centro.id),
          celulas: [String(centro.id), centro.nome, nomeDoGrupo(centro.grupo)],
        })),
        total: pedida.ordenados.length,
        ...(pedida.ordem ? { ordem: pedida.ordem } : {}),
        pagina: numero,
        porPagina,
        incluir: { permitido: true },
        janela: { incluir: "Incluir centro de custo", editar: "Centro de custo", largura: 420 },
        comandos: [
          {
            nome: "grupo",
            rotulo: "Definir grupo",
            permitido: { permitido: true },
            onde: "selecao",
            campos: [{ id: "grupo", rotulo: "Grupo", tipo: "busca", valor: "", busca: { rota: grupos.id } }],
          },
          { nome: "abrir", rotulo: "Abrir arquivo", permitido: { permitido: true }, onde: "lista" },
          {
            nome: "gerar",
            rotulo: "Gerar arquivo",
            permitido: { permitido: true },
            onde: "lista",
            campos: [{ id: "titulo", rotulo: "Título", tipo: "texto", valor: "", obrigatorio: true }],
          },
        ],
      };
    },
    async formulario(chave: string) {
      await espera(100);
      const centro = centros.find((item) => String(item.id) === chave);
      if (chave && !centro) throw new Error("Registro não encontrado.");
      const grupo = centro?.grupo ?? "";
      const campos: CampoDoFormulario[] = [
        { id: "nome", rotulo: "Nome", tipo: "texto", valor: centro?.nome ?? "", obrigatorio: true },
        {
          id: "grupo",
          rotulo: "Grupo",
          tipo: "busca",
          valor: grupo,
          ...(nomeDoGrupo(grupo) ? { texto: nomeDoGrupo(grupo) } : {}),
          busca: { rota: grupos.id },
        },
        {
          id: "grupoTravado",
          rotulo: "Grupo travado",
          tipo: "busca",
          valor: grupo,
          ...(nomeDoGrupo(grupo) ? { texto: nomeDoGrupo(grupo) } : {}),
          busca: { rota: grupos.id },
          somenteLeitura: true,
        },
        {
          id: "semLista",
          rotulo: "Sem lista",
          tipo: "busca",
          valor: grupo || "9",
          busca: { rota: "" },
        },
        {
          id: "ativo",
          rotulo: "Ativo",
          tipo: "escolha",
          valor: centro?.ativo ?? "S",
          opcoes: [
            { valor: "S", rotulo: "Sim" },
            { valor: "N", rotulo: "Não" },
          ],
        },
      ];
      return { chave, campos, gravar: { permitido: true } };
    },
    async gravar(chave: string, dados: FormData): Promise<Gravacao> {
      await espera(300);
      const nome = String(dados.get("nome") ?? "").trim().toUpperCase();
      const ativo = String(dados.get("ativo") ?? "S");
      const grupo = String(dados.get("grupo") ?? "");
      const erros: Record<string, string> = {};
      const repetido = centros.find((item) => item.nome === nome && String(item.id) !== chave);
      if (repetido) erros["nome"] = "Já existe um centro de custo com este nome (id " + repetido.id + ").";
      if (grupo !== "" && !nomeDoGrupo(grupo)) erros["grupo"] = "Registro não encontrado.";
      if (Object.keys(erros).length) return { ok: false, erros };
      const centro = centros.find((item) => String(item.id) === chave);
      if (centro) {
        centro.nome = nome;
        centro.ativo = ativo;
        centro.grupo = grupo;
        return { ok: true, chave };
      }
      const id = Math.max(0, ...centros.map((item) => item.id)) + 1;
      centros.push({ id, nome, ativo, grupo });
      return { ok: true, chave: String(id) };
    },
    exportar(formato, filtro, _aba = "", ordem = "") {
      const pedida = selecionados(filtro, ordem);
      return arquivoDeExemplo(
        formato,
        "Centros de custo",
        colunas,
        pedida.ordenados.map((centro) => [String(centro.id), centro.nome, nomeDoGrupo(centro.grupo)]),
      );
    },
    async comando(nome: string, _chave: string, dados: Record<string, string> = {}, chaves: string[] = []): Promise<Gravacao> {
      await espera(200);
      if (nome === "abrir") return { ok: true, chave: "", arquivo: { nome: "Centro de custo.txt", rota: rotaDeExemplo("Centro de custo\n") } };
      if (nome === "gerar") {
        const titulo = (dados["titulo"] ?? "").trim();
        if (!titulo) return { ok: false, erros: { titulo: "Informe o título." } };
        return { ok: true, chave: "", arquivo: { nome: titulo + ".txt", rota: rotaDeExemplo(titulo + "\n") } };
      }
      if (nome !== "grupo") return { ok: false, geral: "Comando desconhecido." };
      const grupo = dados["grupo"] ?? "";
      if (grupo !== "" && !nomeDoGrupo(grupo)) return { ok: false, erros: { grupo: "Registro não encontrado." } };
      if (chaves.length === 0) return { ok: false, geral: "Marque um centro de custo." };
      for (const marcada of chaves) {
        const centro = centros.find((item) => String(item.id) === marcada);
        if (centro) centro.grupo = grupo;
      }
      return { ok: true, chave: chaves[0] ?? "" };
    },
    daRota(rota: string) {
      if (rota === grupos.id) return grupos;
      throw new Error("Sem permissão para abrir esta lista.");
    },
  };
}

// O mostruário não tem a rota de uso único do servidor: o texto abre na aba, como o arquivo abriria.
function rotaDeExemplo(texto: string): string {
  return URL.createObjectURL(new Blob([texto], { type: "text/plain;charset=utf-8" }));
}

// --- Contêiner: os centros de custo com uma aba que é a lista de outra tela, pela rota dela.

export function conteiner(outra: Fonte, rotulo: string): Fonte {
  const centros = centrosDeCusto();
  return {
    ...centros,
    id: "exemplo/conteiner",
    async lista(filtro, numero, aba, ordem) {
      const lista = await centros.lista(filtro, numero, aba, ordem);
      return { ...lista, abas: [{ id: "", rotulo: lista.titulo }, { id: "outra", rotulo, rota: outra.id }] };
    },
  };
}

// --- Usuários: senha no formulário e no comando (campo segredo). A senha nunca volta para a tela.

type Usuario = { id: number; nome: string; senha: string; senhaSmtp: string };

export function usuarios(): Fonte {
  const todos: Usuario[] = ["ANA", "BRUNO", "CARLA"].map((nome, indice) => ({ id: indice + 1, nome, senha: "1234", senhaSmtp: "smtp" }));
  return {
    id: "exemplo/usuarios",
    async lista(): Promise<Lista> {
      await espera(100);
      return {
        titulo: "Usuários",
        colunas: [
          { id: "id", rotulo: "Id", tipo: "numero", estreita: true },
          { id: "nome", rotulo: "Usuário", tipo: "texto" },
          { id: "smtp", rotulo: "Senha do SMTP gravada", tipo: "texto" },
        ],
        filtros: [],
        linhas: todos.map((usuario) => ({ chave: String(usuario.id), celulas: [String(usuario.id), usuario.nome, usuario.senhaSmtp ? "Sim" : "Não"] })),
        total: todos.length,
        pagina: 1,
        porPagina: 20,
        incluir: { permitido: true },
        janela: { incluir: "Incluir usuário", editar: "Usuário", largura: 420 },
        comandos: [
          {
            nome: "senha",
            rotulo: "Alterar senha",
            permitido: { permitido: true },
            onde: "selecao",
            campos: [
              { id: "nova", rotulo: "Nova senha", tipo: "texto", valor: "", obrigatorio: true, segredo: true },
              { id: "confirmacao", rotulo: "Confirmação", tipo: "texto", valor: "", obrigatorio: true, segredo: true },
            ],
          },
        ],
      };
    },
    async formulario(chave: string) {
      await espera(100);
      const usuario = todos.find((item) => String(item.id) === chave);
      if (chave && !usuario) throw new Error("Registro não encontrado.");
      const campos: CampoDoFormulario[] = [
        { id: "nome", rotulo: "Usuário", tipo: "texto", valor: usuario?.nome ?? "", obrigatorio: true, maiusculas: true },
        { id: "senha", rotulo: "Senha inicial", tipo: "texto", valor: "", obrigatorio: !usuario, segredo: true },
        { id: "smtp", rotulo: "Senha do SMTP", tipo: "texto", valor: "", segredo: true },
      ];
      return { chave, campos, gravar: { permitido: true } };
    },
    async gravar(chave: string, dados: FormData): Promise<Gravacao> {
      await espera(200);
      const nome = String(dados.get("nome") ?? "").trim().toUpperCase();
      const senha = String(dados.get("senha") ?? "");
      const smtp = String(dados.get("smtp") ?? "");
      const usuario = todos.find((item) => String(item.id) === chave);
      if (!usuario && !senha) return { ok: false, erros: { senha: "Informe a senha inicial." } };
      // Segredo em branco mantém o gravado, como no servidor.
      if (usuario) {
        usuario.nome = nome;
        if (senha) usuario.senha = senha;
        if (smtp) usuario.senhaSmtp = smtp;
        return { ok: true, chave };
      }
      const id = Math.max(0, ...todos.map((item) => item.id)) + 1;
      todos.push({ id, nome, senha, senhaSmtp: smtp });
      return { ok: true, chave: String(id) };
    },
    async comando(_nome: string, _chave: string, dados: Record<string, string> = {}, chaves: string[] = []): Promise<Gravacao> {
      await espera(200);
      if (chaves.length !== 1) return { ok: false, geral: "Marque um usuário só." };
      if (!dados["nova"]) return { ok: false, erros: { nova: "Informe a nova senha." } };
      if (dados["nova"] !== dados["confirmacao"]) return { ok: false, erros: { confirmacao: "A confirmação não confere." } };
      const usuario = todos.find((item) => String(item.id) === chaves[0]);
      if (usuario) usuario.senha = dados["nova"];
      return { ok: true, chave: "" };
    },
    exportar(formato) {
      return arquivoDeExemplo(
        formato,
        "Usuários",
        ["Id", "Usuário", "Senha do SMTP gravada"],
        todos.map((usuario) => [String(usuario.id), usuario.nome, usuario.senhaSmtp ? "Sim" : "Não"]),
      );
    },
  };
}

// --- Itens: grade larga, com número, data e situação, para ver a densidade.

type Item = { codigo: string; descricao: string; unidade: string; grupo: string; preco: number; saldo: number; revisao: string; situacao: string };

const GRUPOS = ["Parafusos", "Porcas", "Arruelas", "Chumbadores", "Rebites", "Barras roscadas"];
const MEDIDAS = ["M4", "M5", "M6", "M8", "M10", "M12", "M16", "M20"];
const ACABAMENTOS = ["zincado", "bicromatizado", "inox A2", "galvanizado a fogo", "oxidado"];

function itensDeExemplo(): Item[] {
  const itens: Item[] = [];
  let numero = 1000;
  for (const grupo of GRUPOS) {
    for (const medida of MEDIDAS) {
      for (const acabamento of ACABAMENTOS) {
        numero += 7;
        itens.push({
          codigo: String(numero),
          descricao: (grupo.slice(0, -1) + " " + medida + " " + acabamento).toUpperCase(),
          unidade: grupo === "Barras roscadas" ? "BR" : "CT",
          grupo,
          preco: ((numero * 37) % 48000) / 100 + 1.5,
          saldo: (numero * 13) % 9000,
          revisao: String((numero % 27) + 1).padStart(2, "0") + "/" + String((numero % 12) + 1).padStart(2, "0") + "/2026",
          situacao: numero % 11 === 0 ? "Inativo" : "Ativo",
        });
      }
    }
  }
  return itens;
}

const dinheiro = new Intl.NumberFormat("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const inteiro = new Intl.NumberFormat("pt-BR");

export function itens(opcoes: { podeIncluir: boolean } = { podeIncluir: false }): Fonte {
  const todos = itensDeExemplo();
  const porPagina = 50;
  const rotulos = ["Código", "Descrição", "Un.", "Grupo", "Preço", "Saldo", "Revisão", "Situação"];

  function selecionados(filtro: ValoresDoFiltro, ordem: string) {
    const descricao = (filtro["descricao"] ?? filtro["fx_busca"] ?? "").toUpperCase();
    const achados = todos.filter(
      (item) =>
        item.descricao.includes(descricao) &&
        (!filtro["grupo"] || item.grupo === filtro["grupo"]) &&
        (!filtro["situacao"] || item.situacao === filtro["situacao"]),
    );
    const pedida = aplicarOrdem(achados, ordem, (item, campo) => (campo in item ? item[campo as keyof Item] : undefined));
    return { achados, pedida };
  }

  function celulas(item: Item): string[] {
    return [item.codigo, item.descricao, item.unidade, item.grupo, dinheiro.format(item.preco), inteiro.format(item.saldo), item.revisao, item.situacao];
  }

  return {
    id: "exemplo/itens/" + (opcoes.podeIncluir ? "edicao" : "consulta"),
    async lista(filtro: ValoresDoFiltro, numero: number, _aba = "", ordem = ""): Promise<Lista> {
      await espera(250);
      const { achados, pedida } = selecionados(filtro, ordem);
      const soma = achados.reduce((total, item) => total + item.preco, 0);
      return {
        titulo: "Itens",
        colunas: [
          { id: "codigo", rotulo: "Código", tipo: "numero", estreita: true, ordenavel: true },
          { id: "descricao", rotulo: "Descrição", tipo: "texto", ordenavel: true },
          // A tela não deixa ordenar esta coluna (colunaOrdenar false no servidor).
          { id: "unidade", rotulo: "Un.", tipo: "texto", estreita: true },
          { id: "grupo", rotulo: "Grupo", tipo: "texto", ordenavel: true },
          { id: "preco", rotulo: "Preço", tipo: "numero", ordenavel: true, total: soma.toFixed(2) },
          { id: "saldo", rotulo: "Saldo", tipo: "numero", ordenavel: true },
          { id: "revisao", rotulo: "Revisão", tipo: "data", estreita: true, ordenavel: true },
          { id: "situacao", rotulo: "Situação", tipo: "texto", estreita: true, ordenavel: true },
        ],
        filtros: [
          { id: "descricao", rotulo: "Descrição", tipo: "texto", coluna: "descricao", rapida: true },
          { id: "grupo", rotulo: "Grupo", tipo: "escolha", opcoes: [{ valor: "", rotulo: "Todos" }, ...GRUPOS.map((grupo) => ({ valor: grupo, rotulo: grupo }))] },
          {
            id: "situacao",
            rotulo: "Situação",
            tipo: "escolha",
            opcoes: [
              { valor: "", rotulo: "Todas" },
              { valor: "Ativo", rotulo: "Ativo" },
              { valor: "Inativo", rotulo: "Inativo" },
            ],
          },
        ],
        linhas: pagina(pedida.itens, numero, porPagina).map((item) => ({
          chave: item.codigo,
          celulas: celulas(item),
        })),
        total: achados.length,
        pagina: numero,
        porPagina,
        ...(pedida.ordem ? { ordem: pedida.ordem } : {}),
        incluir: opcoes.podeIncluir
          ? { permitido: true }
          : { permitido: false, motivo: "Seu perfil só consulta os itens." },
        janela: { incluir: "Incluir item", editar: "Item", largura: 560 },
      };
    },
    async formulario(chave: string) {
      await espera(120);
      const item = todos.find((candidato) => candidato.codigo === chave);
      if (chave && !item) throw new Error("Registro não encontrado.");
      const campos: CampoDoFormulario[] = [
        { id: "descricao", rotulo: "Descrição", tipo: "texto", valor: item?.descricao ?? "", obrigatorio: true },
        { id: "grupo", rotulo: "Grupo", tipo: "escolha", valor: item?.grupo ?? "", obrigatorio: true, opcoes: GRUPOS.map((grupo) => ({ valor: grupo, rotulo: grupo })) },
        { id: "unidade", rotulo: "Unidade", tipo: "texto", valor: item?.unidade ?? "", somenteLeitura: Boolean(item), descricao: item ? "Não muda depois do primeiro movimento." : undefined },
        { id: "preco", rotulo: "Preço", tipo: "numero", valor: item ? dinheiro.format(item.preco) : "" },
        { id: "revisao", rotulo: "Revisão", tipo: "data", valor: item?.revisao ?? "" },
        { id: "observacao", rotulo: "Observação", tipo: "area", valor: "" },
      ];
      return {
        chave,
        campos,
        gravar: opcoes.podeIncluir ? { permitido: true } : { permitido: false, motivo: "Seu perfil só consulta os itens." },
      };
    },
    async gravar(chave: string, dados: FormData): Promise<Gravacao> {
      await espera(400);
      const erros: Record<string, string> = {};
      const preco = String(dados.get("preco") ?? "").trim();
      if (preco && !/^\d{1,3}(\.\d{3})*(,\d{1,2})?$|^\d+(,\d{1,2})?$/.test(preco)) {
        erros["preco"] = "Escreva o preço com vírgula, como 12,50.";
      }
      const revisao = String(dados.get("revisao") ?? "").trim();
      if (revisao && !/^\d{2}\/\d{2}\/\d{4}$/.test(revisao)) {
        erros["revisao"] = "Escreva a data como dd/mm/aaaa.";
      }
      if (Object.keys(erros).length) return { ok: false, erros };
      const item = todos.find((candidato) => candidato.codigo === chave);
      if (item) {
        item.descricao = String(dados.get("descricao") ?? "").trim().toUpperCase();
        item.grupo = String(dados.get("grupo") ?? item.grupo);
        return { ok: true, chave };
      }
      return { ok: false, erros: {}, geral: "O exemplo de itens não inclui registro novo." };
    },
    exportar(formato, filtro, _aba = "", ordem = "") {
      const { pedida } = selecionados(filtro, ordem);
      return arquivoDeExemplo(formato, "Itens", rotulos, pedida.itens.map((item) => celulas(item)));
    },
  };
}

// Uma fonte que sempre falha, para ver a tela quando o servidor não responde.
export function fora(): Fonte {
  const falhar = async (): Promise<never> => {
    await espera(200);
    throw new Error("O servidor não respondeu. Confira a conexão e tente de novo.");
  };
  return { id: "exemplo/fora", lista: falhar, formulario: falhar, gravar: falhar };
}
