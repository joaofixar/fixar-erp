// O mostruário do desktop: os design tokens, cada componente nos seus estados e a tela de
// lista inteira, com dados de exemplo. É onde se confere um componente antes de usá-lo
// numa tela, nos três passos de densidade. Não entra na base: roda com npm run mostruario.
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import * as React from "react";
import { createRoot } from "react-dom/client";
import {
  Abas,
  AreaDeTexto,
  Aviso,
  Barra,
  Botao,
  Campo,
  Carregando,
  Entrada,
  EsqueletoDaFicha,
  EsqueletoDaLista,
  Escolha,
  Ficha,
  Grade,
  Icone,
  ICONES,
  Janela,
  MASCARAS,
  Paginacao,
  Procura,
  LinhaDoTempo,
  Tecla,
  TelaDeLista,
  TelaLivre,
  useJanela,
  Vazio,
  type Fonte,
  type Hospede,
  type Mascara,
  type NomeDoIcone,
} from "../src/desktop";
import { centrosDeCusto, clientes, conteiner, fora, itens, usuarios } from "./exemplo";
import { produtos } from "./exemplo-produto";
import { acessos } from "./exemplo-acessos";
import { equipe, perfil } from "./exemplo-perfil";
import JanelaDoPerfil from "../src/desktop/livres/cad/perfil";
import JanelaDaEquipe from "../src/desktop/livres/cad/equipe";
import { auditoria } from "./exemplo-auditoria";
import { email } from "./exemplo-email";
import { JanelaDeEmail } from "../src/desktop/livres/etc/email";
import { marcas } from "./exemplo-celula";
import { condicoes } from "./exemplo-condicoes";
import { analiseDeOrcamento } from "./exemplo-analise";
import { crm } from "./exemplo-crm";
import { usuario } from "./exemplo-usuario";
import { titulo } from "./exemplo-titulo";
import JanelaDoTitulo from "../src/desktop/livres/fin/receber";
import { JanelaNaAbaProvider } from "../src/desktop/componentes/Janela";
import { CampoDeBusca } from "../src/desktop/tela/CampoDeBusca";
import { configuracaoDaFaixa, fornecedoresDaLupa, marcasDaFaixa, ROTA_DAS_MARCAS, ROTA_DOS_FORNECEDORES } from "./exemplo-faixa";

const espera = (ms: number) => new Promise((resolver) => window.setTimeout(resolver, ms));

// --- Tokens, lidos do CSS que a página carregou: o mostruário não repete nenhum valor.

type Token = { nome: string; valor: string };

function lerTokens(): Token[] {
  const achados = new Map<string, string>();
  const visitar = (regras: CSSRuleList) => {
    for (const regra of regras) {
      if (regra instanceof CSSStyleRule && regra.selectorText.includes(":root")) {
        for (const nome of regra.style) {
          if (nome.startsWith("--tw-")) achados.set(nome, regra.style.getPropertyValue(nome).trim());
        }
      } else if ("cssRules" in regra) {
        visitar((regra as CSSGroupingRule).cssRules);
      }
    }
  };
  for (const folha of document.styleSheets) {
    try {
      visitar(folha.cssRules);
    } catch {
      // Folha de outra origem não deixa ler as regras.
    }
  }
  return [...achados].map(([nome, valor]) => ({ nome, valor }));
}

function doGrupo(tokens: Token[], prefixo: string): Token[] {
  return tokens.filter((token) => token.nome.startsWith(prefixo) && !token.nome.endsWith("--line-height"));
}

function Tokens() {
  const [tokens, setTokens] = React.useState<Token[]>([]);
  React.useEffect(() => setTokens(lerTokens()), []);
  const nome = (token: Token, prefixo: string) => token.nome.slice(prefixo.length);

  return (
    <div className="tw:flex tw:flex-col tw:gap-4">
      <div>
        <Subtitulo>Cor por papel</Subtitulo>
        <ul className="tw:grid tw:grid-cols-[repeat(auto-fill,minmax(11rem,1fr))] tw:gap-x-3 tw:gap-y-1.5">
          {doGrupo(tokens, "--tw-color-").map((token) => (
            <li key={token.nome} className="tw:flex tw:items-center tw:gap-2">
              <span
                className="tw:size-6 tw:shrink-0 tw:rounded-sm tw:border tw:border-line"
                style={{ background: "var(" + token.nome + ")" }}
              />
              <span className="tw:min-w-0 tw:truncate">{nome(token, "--tw-color-")}</span>
            </li>
          ))}
        </ul>
      </div>
      <div className="tw:grid tw:grid-cols-3 tw:gap-4">
        <div>
          <Subtitulo>Tipo</Subtitulo>
          <ul className="tw:flex tw:flex-col tw:gap-1">
            {doGrupo(tokens, "--tw-text-").map((token) => (
              <li key={token.nome} style={{ fontSize: "var(" + token.nome + ")" }}>
                {nome(token, "--tw-text-")} <span className="tw:text-muted">{token.valor}</span>
              </li>
            ))}
            <li className="tw:text-passo">
              passo <span className="tw:text-muted">a fonte do passo de densidade</span>
            </li>
          </ul>
        </div>
        <div>
          <Subtitulo>Raio</Subtitulo>
          <ul className="tw:flex tw:flex-wrap tw:gap-2">
            {doGrupo(tokens, "--tw-radius-").map((token) => (
              <li
                key={token.nome}
                className="tw:flex tw:h-10 tw:items-center tw:border tw:border-line-strong tw:bg-header tw:px-2"
                style={{ borderRadius: "var(" + token.nome + ")" }}
              >
                {nome(token, "--tw-radius-")}
              </li>
            ))}
          </ul>
        </div>
        <div>
          <Subtitulo>Sombra</Subtitulo>
          <ul className="tw:flex tw:flex-wrap tw:gap-3">
            {doGrupo(tokens, "--tw-shadow-").map((token) => (
              <li
                key={token.nome}
                className="tw:flex tw:h-10 tw:items-center tw:rounded-md tw:bg-paper tw:px-2"
                style={{ boxShadow: "var(" + token.nome + ")" }}
              >
                {nome(token, "--tw-shadow-")}
              </li>
            ))}
          </ul>
        </div>
      </div>
    </div>
  );
}

// --- Componentes

function Botoes() {
  const [vezes, setVezes] = React.useState(0);
  return (
    <div className="tw:flex tw:flex-col tw:gap-2">
      <div className="tw:flex tw:flex-wrap tw:items-center tw:gap-2">
        <Botao variante="primario">Primário</Botao>
        <Botao>Padrão</Botao>
        <Botao variante="perigo">Perigo</Botao>
        <Botao variante="discreto">Discreto</Botao>
      </div>
      <div className="tw:flex tw:flex-wrap tw:items-center tw:gap-2">
        <Botao atalho="alt+b" onClick={() => setVezes((atual) => atual + 1)}>
          Com atalho
        </Botao>
        <span className="tw:text-muted">apertado {vezes} vezes</span>
        <Botao onClick={() => espera(1500)}>Ação demorada</Botao>
        <Botao disabled motivo="Selecione um registro para excluir.">
          Indisponível, com motivo
        </Botao>
        <span className="tw:flex tw:items-center tw:gap-1 tw:text-muted">
          Tecla solta: <Tecla atalho="mod+k" />
        </span>
      </div>
    </div>
  );
}

function Campos() {
  const [erro, setErro] = React.useState("Já existe um cliente com este CNPJ.");
  return (
    <form
      onSubmit={(evento) => evento.preventDefault()}
      className="tw:grid tw:max-w-3xl tw:grid-cols-3 tw:gap-x-3 tw:gap-y-2"
    >
      <Campo rotulo="Texto, obrigatório" nome="texto">
        <Entrada required />
      </Campo>
      <Campo rotulo="Número" nome="numero">
        <Entrada numero defaultValue="1.234,56" />
      </Campo>
      <Campo rotulo="Data" nome="data">
        <Entrada placeholder="dd/mm/aaaa" />
      </Campo>
      <Campo rotulo="Escolha" nome="escolha">
        <Escolha
          defaultValue="CT"
          opcoes={[
            { valor: "CT", rotulo: "Cento" },
            { valor: "KG", rotulo: "Quilo" },
            { valor: "PC", rotulo: "Peça" },
          ]}
        />
      </Campo>
      <Campo rotulo="Procura, para lista longa" nome="procura" descricao="Digite um pedaço do nome, com ou sem acento.">
        <Procura
          defaultValue="sp"
          opcoes={[
            { valor: "fl", rotulo: "FLORIANÓPOLIS" },
            { valor: "jv", rotulo: "JOINVILLE" },
            { valor: "sj", rotulo: "SÃO JOSÉ" },
            { valor: "sp", rotulo: "SÃO PAULO" },
          ]}
        />
      </Campo>
      <Campo rotulo="Procura no servidor" nome="procura-servidor" descricao="A lista é a resposta da busca. Sem casar, diz que nada casou.">
        <Procura
          aoBuscar={async (texto) => {
            const pedaco = texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
            return [
              { valor: "fl", rotulo: "FLORIANÓPOLIS" },
              { valor: "jv", rotulo: "JOINVILLE" },
              { valor: "sj", rotulo: "SÃO JOSÉ" },
              { valor: "sp", rotulo: "SÃO PAULO" },
            ].filter((opcao) => opcao.rotulo.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().includes(pedaco));
          }}
          opcoes={[]}
          placeholder="Cidade"
          semResultado="Nada casou."
        />
      </Campo>
      <Campo rotulo="Procura desabilitada" nome="procura-off" desabilitado>
        <Procura disabled defaultValue="sp" opcoes={[{ valor: "sp", rotulo: "SÃO PAULO" }]} />
      </Campo>
      <Campo rotulo="Somente leitura" nome="leitura" descricao="O valor vai no envio, mas não muda.">
        <Entrada readOnly defaultValue="FIXAR INDUSTRIAL" />
      </Campo>
      <Campo rotulo="Desabilitado" nome="desabilitado" desabilitado>
        <Entrada defaultValue="Não se aplica" />
      </Campo>
      <Campo rotulo="Com erro do servidor" nome="erro" erro={erro}>
        <Entrada defaultValue="12.345.678/0001-90" onValueChange={() => setErro("")} />
      </Campo>
      <Campo rotulo="Área de texto" nome="area" className="tw:col-span-2">
        <AreaDeTexto />
      </Campo>
      {(Object.keys(MASCARAS) as Mascara[]).map((mascara) => (
        <Campo key={mascara} rotulo={"Máscara: " + mascara} nome={"mascara-" + mascara}>
          <Entrada mascara={mascara} />
        </Campo>
      ))}
      <div className="tw:col-span-3">
        <Botao type="submit">Validar</Botao>
      </div>
    </form>
  );
}

const COLUNAS = [
  { id: "pedido", rotulo: "Pedido", alinhar: "direita" as const, estreita: true },
  { id: "cliente", rotulo: "Cliente" },
  { id: "valor", rotulo: "Valor", alinhar: "direita" as const },
  { id: "situacao", rotulo: "Situação", estreita: true },
];

const LINHAS = [
  { chave: "1", celulas: ["10.482", "METALÚRGICA ALVORADA LTDA", "18.940,00", "Faturado"] },
  { chave: "2", celulas: ["10.483", "CONSTRUTORA HORIZONTE S.A.", "2.315,70", "Em separação"] },
  { chave: "3", celulas: ["10.484", "ELETRO NORTE COMÉRCIO", "745,12", "Aberto"] },
  { chave: "4", celulas: ["10.485", "AGRO SUL IMPLEMENTOS", "104.300,00", "Aberto"] },
  { chave: "5", celulas: ["10.486", "ESTRUTURAS PAINEIRA", "9,90", "Cancelado"] },
];

// Os quatro estados do cabeçalho, para julgar o desenho sem percorrer a lista.
function CabecalhosDaGrade() {
  const painel = [
    { id: "pedido", rotulo: "Pedido", visivel: true },
    { id: "cliente", rotulo: "Cliente", visivel: true },
    { id: "situacao", rotulo: "Situação", visivel: true },
  ];
  const escondida = painel.map((item) => (item.id === "situacao" ? { ...item, visivel: false } : item));
  const acoes = (
    colunas: { id: string; rotulo: string; visivel: boolean }[],
    opcoes: { ordenada?: "asc" | "desc"; podeEsquerda?: boolean; podeDireita?: boolean; podeEsconder?: boolean } = {},
  ) => ({
    ordenavel: true,
    ...(opcoes.ordenada ? { ordenada: opcoes.ordenada } : {}),
    aoOrdenar: () => {},
    podeEsconder: opcoes.podeEsconder !== false,
    aoEsconder: () => {},
    colunas,
    aoAlternar: () => {},
    podeMoverEsquerda: opcoes.podeEsquerda === true,
    podeMoverDireita: opcoes.podeDireita !== false,
    aoMover: () => {},
    aoCongelar: () => {},
    aoDescongelar: () => {},
    aoRestaurar: () => {},
    aoAjustarLargura: () => {},
  });
  const linha = [{ chave: "1", celulas: ["10.482", "METALÚRGICA ALVORADA"] }];
  const pedido = { id: "pedido", rotulo: "Pedido", alinhar: "direita" as const, estreita: true };
  const cliente = { id: "cliente", rotulo: "Cliente" };
  const estados = [
    { rotulo: "Cabeçalho sem ordem", legenda: "Sem ordem", colunas: painel, ordenada: undefined, unica: false },
    { rotulo: "Cabeçalho em crescente", legenda: "Crescente", colunas: painel, ordenada: "asc" as const, unica: false },
    { rotulo: "Cabeçalho em decrescente", legenda: "Decrescente", colunas: painel, ordenada: "desc" as const, unica: false },
    { rotulo: "Cabeçalho com coluna escondida", legenda: "Coluna escondida", colunas: escondida, ordenada: undefined, unica: false },
    { rotulo: "Cabeçalho da última coluna", legenda: "Última coluna", colunas: [{ id: "cliente", rotulo: "Cliente", visivel: true }], ordenada: undefined, unica: true, largura: undefined },
    { rotulo: "Cabeçalho com largura ajustada", legenda: "Largura ajustada", colunas: painel, ordenada: undefined, unica: false, largura: 240 },
    { rotulo: "Cabeçalho com coluna congelada", legenda: "Coluna congelada", colunas: painel, ordenada: undefined, unica: false, congelada: "cliente" },
  ];
  return (
    <div className="tw:mt-4 tw:grid tw:grid-cols-2 tw:gap-3">
      {estados.map((estado) => (
        <div key={estado.rotulo} role="group" aria-label={estado.rotulo} className="tw:flex tw:h-28 tw:flex-col tw:gap-1">
          <span className="tw:text-muted">{estado.legenda}</span>
          <Grade
            rotulo={estado.rotulo}
            colunas={
              estado.unica
                ? [{ ...cliente, acoes: acoes(estado.colunas, { podeEsconder: false, podeDireita: false }) }]
                : estado.congelada === "cliente"
                  ? [
                      {
                        ...cliente,
                        congelada: true,
                        acoes: acoes(estado.colunas, { ordenada: estado.ordenada, podeEsquerda: true }),
                      },
                      { ...pedido, acoes: acoes(estado.colunas) },
                    ]
                  : [
                      { ...pedido, acoes: acoes(estado.colunas) },
                      {
                        ...cliente,
                        ...(estado.largura ? { largura: estado.largura } : {}),
                        acoes: acoes(estado.colunas, { ordenada: estado.ordenada, podeEsquerda: true }),
                      },
                    ]
            }
            linhas={linha}
          />
        </div>
      ))}
    </div>
  );
}

function Esperas() {
  return (
    <div className="tw:flex tw:flex-col tw:gap-4">
      <p className="tw:text-muted">O texto entra depois de 300 ms; a carga rápida não pisca. A lista e a ficha começam pelo esqueleto.</p>
      <Carregando />
      <div className="tw:flex tw:h-32 tw:rounded-lg tw:border tw:border-line">
        <Carregando area />
      </div>
      <div className="tw:flex tw:h-72 tw:flex-col">
        <EsqueletoDaLista linhas={6} />
      </div>
      <EsqueletoDaFicha campos={4} />
    </div>
  );
}

function GradeSolta() {
  const [aberta, setAberta] = React.useState("");
  const [pagina, setPagina] = React.useState(3);
  return (
    <div className="tw:flex tw:flex-col tw:gap-2">
      <div className="tw:flex tw:h-44 tw:flex-col">
        <Grade rotulo="Pedidos de exemplo" colunas={COLUNAS} linhas={LINHAS} aoAbrir={(linha) => setAberta(linha.celulas[0] ?? "")} />
      </div>
      <div className="tw:flex tw:items-center tw:justify-between">
        <span className="tw:text-muted">{aberta ? "Aberto o pedido " + aberta : "Setas andam, Enter abre a linha."}</span>
        <Paginacao total={480} porPagina={20} pagina={pagina} aoMudar={setPagina} />
      </div>
      <div className="tw:flex tw:h-44 tw:flex-col">
        <Grade
          rotulo="Grade vazia"
          colunas={COLUNAS}
          linhas={[]}
          vazio={
            <Vazio titulo="Nenhum registro com este filtro" texto="Mude o filtro ou limpe para ver todos.">
              <Botao>Limpar filtro</Botao>
            </Vazio>
          }
        />
      </div>
    </div>
  );
}

function CancelarDaJanela() {
  const janela = useJanela();
  return <Botao onClick={janela.pedirFechamento}>Cancelar</Botao>;
}

function JanelaSolta() {
  const [aberta, setAberta] = React.useState(false);
  const [alta, setAlta] = React.useState(false);
  const [suja, setSuja] = React.useState(false);
  const fechar = () => {
    setAberta(false);
    setSuja(false);
  };
  return (
    <div data-fx-moldura="" className="tw:relative tw:h-72 tw:rounded-lg tw:border tw:border-line tw:bg-canvas tw:p-3">
      <Botao onClick={() => setAberta(true)}>Abrir janela</Botao>
      <p className="tw:mt-2 tw:max-w-prose tw:text-muted">
        A janela abre dentro desta moldura, como abre dentro da aba da tela. Digite algo e aperte Esc: ela pergunta
        antes de fechar.
      </p>
      <Janela
        aberta={aberta}
        titulo="Janela de exemplo"
        largura={380}
        suja={suja}
        aoFechar={fechar}
        rodape={
          <>
            <CancelarDaJanela />
            <Botao variante="primario" atalho="mod+s" onClick={fechar}>
              Gravar
            </Botao>
          </>
        }
      >
        <Campo rotulo="Observação" nome="observacao">
          <Entrada onValueChange={() => setSuja(true)} />
        </Campo>
      </Janela>
      <Botao className="tw:mt-3" onClick={() => setAlta(true)}>
        Abrir janela alta
      </Botao>
      <Janela aberta={alta} alta titulo="Janela alta" largura={420} aoFechar={() => setAlta(false)} rodape={<Botao onClick={() => setAlta(false)}>Fechar</Botao>}>
        <p>A janela ocupa a altura da moldura. O que sobra rola no miolo.</p>
      </Janela>
    </div>
  );
}

function Icones() {
  return (
    <ul className="tw:grid tw:grid-cols-[repeat(auto-fill,minmax(9rem,1fr))] tw:gap-x-3 tw:gap-y-1.5">
      {(Object.keys(ICONES) as NomeDoIcone[]).map((nome) => (
        <li key={nome} className="tw:flex tw:items-center tw:gap-2">
          <Icone nome={nome} />
          {nome}
        </li>
      ))}
    </ul>
  );
}

// A lista que abre ficha, como no desktop: aqui a ficha toma o lugar da lista (lá, é uma
// aba nova) e fechar volta para a linha.
function ListaComFicha({ fonte, tomarFoco }: { fonte: Fonte; tomarFoco: boolean }) {
  const [ficha, setFicha] = React.useState<string | null>(null);
  const retomar = React.useRef(new Set<() => void>());
  const hospede = React.useMemo<Hospede>(
    () => ({
      abrirFicha: (chave) => setFicha(chave),
      identificar: () => {},
      fechar: () => {
        setFicha(null);
        window.setTimeout(() => retomar.current.forEach((ouvinte) => ouvinte()));
      },
      aoRetomar: (ouvinte) => {
        retomar.current.add(ouvinte);
        return () => void retomar.current.delete(ouvinte);
      },
      // Aqui ninguém fecha a ficha por fora dela.
      aoPedirFechamento: () => () => {},
      marcarAlterada: () => {},
    }),
    [],
  );
  return (
    <>
      <div hidden={ficha !== null} className="tw:h-full">
        <TelaDeLista fonte={fonte} selo="Dados de exemplo" tomarFoco={tomarFoco} hospede={hospede} />
      </div>
      {ficha !== null && <Ficha key={ficha} fonte={fonte} chave={ficha} hospede={hospede} />}
    </>
  );
}

// A lista na bancada (ADR 0049): o inspetor à direita e o painel inferior seguem a linha
// focada, e a soma da seleção vai para a barra de status. Com ?tela=bancada.
function ListaNaBancada({ fonte: crua }: { fonte: Fonte }) {
  // A lista sem inspetor próprio mostra só as células da linha.
  const fonte = React.useMemo<Fonte>(() => (crua.inspetor ? crua : { ...crua, inspetor: async (chave) => ({ chave }) }), [crua]);
  const [ficha, setFicha] = React.useState<string | null>(null);
  const [status, setStatus] = React.useState("");
  const inspetor = React.useRef<HTMLDivElement>(null);
  const painel = React.useRef<HTMLDivElement>(null);
  const hospede = React.useMemo<Hospede>(
    () => ({
      abrirFicha: (chave) => setFicha(chave),
      identificar: () => {},
      fechar: () => setFicha(null),
      aoRetomar: () => () => {},
      aoPedirFechamento: () => () => {},
      marcarAlterada: () => {},
      regiao: (qual) => (qual === "inspetor" ? inspetor.current : painel.current),
      status: setStatus,
    }),
    [],
  );
  return (
    <div data-fx-react="" className="tw:flex tw:h-screen tw:flex-col">
      <div className="tw:flex tw:min-h-0 tw:flex-1">
        <div className="tw:min-w-0 tw:flex-1">
          {ficha !== null ? <Ficha key={ficha} fonte={fonte} chave={ficha} hospede={hospede} /> : <TelaDeLista fonte={fonte} selo="Dados de exemplo" hospede={hospede} />}
        </div>
        <aside ref={inspetor} data-fx-regiao="inspetor" className="tw:flex tw:w-72 tw:flex-col tw:border-0 tw:border-l tw:border-solid tw:border-divisa" />
      </div>
      <div ref={painel} data-fx-regiao="painel" className="tw:flex tw:h-56 tw:flex-col tw:border-0 tw:border-t tw:border-solid tw:border-divisa" />
      <footer data-fx-status-da-tela="" className="tw:h-6 tw:px-2 tw:text-cromado-rotulo">{status}</footer>
    </div>
  );
}

// A ficha do produto na bancada (modelo F, ADR 0057): blocos com o rótulo ao lado, a foto e os
// quadros no inspetor, o histórico de movimentações no painel. ?tela=bancada-produto.
function FichaNaBancada({ fonte }: { fonte: Fonte }) {
  const inspetor = React.useRef<HTMLDivElement>(null);
  const painel = React.useRef<HTMLDivElement>(null);
  const [pronto, setPronto] = React.useState(false);
  React.useEffect(() => setPronto(true), []);
  const hospede = React.useMemo<Hospede>(
    () => ({
      abrirFicha: () => {},
      identificar: () => {},
      fechar: () => {},
      aoRetomar: () => () => {},
      aoPedirFechamento: () => () => {},
      marcarAlterada: () => {},
      regiao: (qual) => (qual === "inspetor" ? inspetor.current : painel.current),
      status: () => {},
    }),
    [],
  );
  return (
    <div data-fx-react="" className="tw:flex tw:h-screen tw:flex-col">
      <div className="tw:flex tw:min-h-0 tw:flex-1">
        <div className="tw:min-w-0 tw:flex-1">{pronto && <Ficha fonte={fonte} chave="1" hospede={hospede} />}</div>
        <aside ref={inspetor} data-fx-regiao="inspetor" className="tw:flex tw:w-80 tw:flex-col tw:border-0 tw:border-l tw:border-solid tw:border-divisa tw:bg-header" />
      </div>
      <div ref={painel} data-fx-regiao="painel" className="tw:flex tw:h-56 tw:flex-col tw:border-0 tw:border-t tw:border-solid tw:border-divisa" />
    </div>
  );
}

// O orçamento na bancada (modelo F, ADR 0054): a barra de comandos no topo, o cabeçalho em três
// colunas, e TOTAIS/ITEM/ALÇADA/FLUXO no inspetor, PARCELAS/FRETE/... no painel. ?tela=bancada-crm.
const JanelaDoCrm = React.lazy(() => import("../src/desktop/livres/ven/crm"));

function DocumentoNaBancada({ fonte }: { fonte: Fonte }) {
  const inspetor = React.useRef<HTMLDivElement>(null);
  const painel = React.useRef<HTMLDivElement>(null);
  const [pronto, setPronto] = React.useState(false);
  React.useEffect(() => setPronto(true), []);
  const hospede = React.useMemo<Hospede>(
    () => ({
      abrirFicha: () => {},
      identificar: () => {},
      fechar: () => {},
      aoRetomar: () => () => {},
      aoPedirFechamento: () => () => {},
      marcarAlterada: () => {},
      regiao: (qual) => (qual === "inspetor" ? inspetor.current : painel.current),
      status: () => {},
    }),
    [],
  );
  return (
    <div data-fx-react="" className="tw:flex tw:h-screen tw:flex-col">
      <div className="tw:flex tw:min-h-0 tw:flex-1">
        <div className="tw:min-w-0 tw:flex-1">
          {pronto && (
            <React.Suspense fallback={null}>
              <JanelaNaAbaProvider value={{ hospede, chave: "40" }}>
                <JanelaDoCrm fonte={fonte} chave="40" aba="" aoFechar={() => {}} />
              </JanelaNaAbaProvider>
            </React.Suspense>
          )}
        </div>
        <aside ref={inspetor} data-fx-regiao="inspetor" className="tw:flex tw:w-72 tw:flex-col tw:border-0 tw:border-l tw:border-solid tw:border-divisa" />
      </div>
      <div ref={painel} data-fx-regiao="painel" className="tw:flex tw:h-56 tw:flex-col tw:border-0 tw:border-t tw:border-solid tw:border-divisa" />
    </div>
  );
}

function Lupas() {
  const fornecedores = React.useMemo(() => fornecedoresDaLupa(), []);
  const fonte = React.useMemo<Fonte>(
    () => ({
      id: "exemplo/lupa/",
      lista: fornecedores.lista.bind(fornecedores),
      formulario: fornecedores.formulario.bind(fornecedores),
      gravar: fornecedores.gravar.bind(fornecedores),
      daRota: () => fornecedores,
    }),
    [fornecedores],
  );
  return (
    <div className="tw:grid tw:max-w-3xl tw:grid-cols-2 tw:gap-3">
      <Campo rotulo="Vazia, abre a lista" nome="lupa-vazia">
        <CampoDeBusca nome="vazia" rotulo="Fornecedor" valor="" rota={ROTA_DOS_FORNECEDORES} fonte={fonte} aoMudar={() => {}} />
      </Campo>
      <Campo rotulo="Com o título do registro" nome="lupa-titulo">
        <CampoDeBusca nome="titulo" rotulo="Fornecedor escolhido" valor="1" texto="ALFA" rota={ROTA_DOS_FORNECEDORES} fonte={fonte} aoMudar={() => {}} />
      </Campo>
      <Campo rotulo="Somente leitura" nome="lupa-leitura">
        <CampoDeBusca nome="leitura" rotulo="Fornecedor leitura" valor="2" texto="BETA" rota={ROTA_DOS_FORNECEDORES} fonte={fonte} somenteLeitura aoMudar={() => {}} />
      </Campo>
      <Campo rotulo="Sem lista para abrir" nome="lupa-sem" descricao="A tela de destino não existe, ou esta conta não pode abri-la.">
        <CampoDeBusca nome="sem" rotulo="Fornecedor sem lista" valor="" rota="" aoMudar={() => {}} />
      </Campo>
    </div>
  );
}

function Avisos() {
  return (
    <div className="tw:flex tw:max-w-3xl tw:flex-col tw:gap-1.5">
      <Aviso tom="erro">O servidor não respondeu. Confira a conexão e tente de novo.</Aviso>
      <Aviso tom="atencao">Há alterações não gravadas.</Aviso>
      <Aviso tom="sucesso">Pedido 10.486 gravado.</Aviso>
      <Aviso tom="info">A consulta mostra os primeiros 500 registros. Filtre para ver os demais.</Aviso>
    </div>
  );
}

// --- Página

function Subtitulo({ children }: { children: React.ReactNode }) {
  return <h3 className="tw:mb-1.5 tw:text-cromado-rotulo tw:font-semibold tw:tracking-wide tw:text-muted tw:uppercase">{children}</h3>;
}

function Secao({ id, titulo, children }: { id: string; titulo: string; children: React.ReactNode }) {
  return (
    <section id={id} aria-labelledby={id + "-titulo"} className="tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:p-4">
      <h2 id={id + "-titulo"} className="tw:mb-3 tw:text-cromado-titulo tw:font-semibold">
        {titulo}
      </h2>
      {children}
    </section>
  );
}

// A tela dentro de uma moldura com a altura de uma aba do desktop.
function Moldura({ titulo, children, alta = false }: { titulo: string; children: React.ReactNode; alta?: boolean }) {
  return (
    <div>
      <Subtitulo>{titulo}</Subtitulo>
      <div
        data-fx-moldura=""
        className={
          alta
            ? "tw:h-168 tw:overflow-hidden tw:rounded-lg tw:border tw:border-line"
            : "tw:h-120 tw:overflow-hidden tw:rounded-lg tw:border tw:border-line"
        }
      >
        {children}
      </div>
    </div>
  );
}

const PASSOS = ["12", "13", "14"];

function Mostruario() {
  const [passo, setPasso] = React.useState(() => document.body.getAttribute("data-fx-passo") ?? "12");
  const fontes = React.useMemo(() => {
    const edicao = itens({ podeIncluir: true });
    return {
      centros: centrosDeCusto(),
      usuarios: usuarios(),
      consulta: itens(),
      edicao,
      // A aba Itens usa a mesma fonte da moldura "perfil que edita": gravar numa atualiza a outra.
      conteiner: conteiner(edicao, "Itens"),
      fora: fora(),
      clientes: clientes(),
      crm: crm(),
      usuario: usuario(),
      faixa: configuracaoDaFaixa(),
      marcasFaixa: marcasDaFaixa(),
      fornecedores: fornecedoresDaLupa(),
      acessos: acessos(),
      marcas: marcas(),
    };
  }, []);

  React.useEffect(() => {
    document.body.setAttribute("data-fx-passo", passo);
  }, [passo]);

  return (
    <div data-fx-react="" className="tw:mx-auto tw:flex tw:max-w-6xl tw:flex-col tw:gap-4 tw:p-4">
      <header className="tw:flex tw:items-center tw:gap-3">
        <h1 className="tw:text-cromado-titulo tw:font-semibold">Mostruário do desktop do FX ERP</h1>
        <span className="tw:text-muted">Dados de exemplo. Nada é gravado.</span>
        <Barra rotulo="Passo de densidade">
          <span className="tw:text-muted">Passo</span>
          {PASSOS.map((valor) => (
            <Botao key={valor} variante={valor === passo ? "primario" : "padrao"} aria-pressed={valor === passo} onClick={() => setPasso(valor)}>
              {valor}
            </Botao>
          ))}
        </Barra>
      </header>

      <Secao id="tokens" titulo="Design tokens">
        <Tokens />
      </Secao>
      <Secao id="botoes" titulo="Botão e tecla">
        <Botoes />
      </Secao>
      <Secao id="campos" titulo="Campos">
        <Campos />
      </Secao>
      <Secao id="lupa" titulo="Lupa">
        <Lupas />
      </Secao>
      <Secao id="icones" titulo="Ícones, por estado">
        <Icones />
      </Secao>
      <Secao id="avisos" titulo="Aviso">
        <Avisos />
      </Secao>
      <Secao id="carregando" titulo="Carregando e esqueleto">
        <Esperas />
      </Secao>
      <Secao id="grade" titulo="Grade, paginação e vazio">
        <GradeSolta />
        <CabecalhosDaGrade />
      </Secao>
      <Secao id="janela" titulo="Janela">
        <JanelaSolta />
      </Secao>
      <Secao id="linha-do-tempo" titulo="Linha do tempo">
        <LinhaDoTempo
          eventos={[
            { quando: "04/12/2026 10:40", quem: "ANA", texto: "Gerou o Pedido Nº 9." },
            { quando: "04/12/2026 09:12", quem: "ANA", texto: "Incluiu o Orçamento." },
          ]}
        />
      </Secao>
      <Secao id="abas" titulo="Abas">
        <Abas
          rotulo="Cadastro de exemplo"
          abas={[
            { id: "cadastro", rotulo: "Cadastro", conteudo: <p>Os campos do cadastro.</p> },
            { id: "enderecos", rotulo: "Endereços", conteudo: <p>Os endereços do cliente.</p> },
            { id: "contatos", rotulo: "Contatos", conteudo: <p>Os contatos do cliente.</p> },
            { id: "historico", rotulo: "Histórico", conteudo: <p>Indisponível.</p>, desabilitada: true },
          ]}
        />
      </Secao>
      <Secao id="telas" titulo="Tela de lista">
        <div className="tw:flex tw:flex-col tw:gap-4">
          <Moldura titulo="Centros de custo: inclui, edita, erro no campo (nome repetido), a lupa do grupo no filtro, na janela e em Definir grupo, e Abrir arquivo e Gerar arquivo">
            <TelaDeLista fonte={fontes.centros} selo="Dados de exemplo" tomarFoco={false} />
          </Moldura>
          <Moldura titulo="Usuários: senha escondida no formulário (em branco na alteração, mantém) e no Alterar senha das linhas marcadas">
            <TelaDeLista fonte={fontes.usuarios} selo="Dados de exemplo" tomarFoco={false} />
          </Moldura>
          <Moldura titulo="Itens: grade larga, perfil que só consulta">
            <TelaDeLista fonte={fontes.consulta} selo="Dados de exemplo" tomarFoco={false} />
          </Moldura>
          <Moldura titulo="Itens: perfil que edita">
            <TelaDeLista fonte={fontes.edicao} selo="Dados de exemplo" tomarFoco={false} />
          </Moldura>
          <Moldura titulo="Contêiner: a aba Itens é a lista de outra tela, com o filtro, a edição e a inclusão dela">
            <TelaDeLista
              fonte={fontes.conteiner}
              selo="Dados de exemplo"
              tomarFoco={false}
              outraTela={(rota) => ({ fonte: rota === fontes.edicao.id ? fontes.edicao : fontes.fora })}
            />
          </Moldura>
          <Moldura titulo="Acessos: coluna de marcação grava ao clicar ou com Espaço na célula (Usuários/Perfis recusa)">
            <TelaDeLista fonte={fontes.acessos} selo="Dados de exemplo" tomarFoco={false} />
          </Moldura>
          <Moldura titulo="Marcas: célula editável de texto, escolha e valor (duplo clique, Enter ou F2; Esc sai; marca vazia ou desconto acima de 100 dá erro)">
            <TelaDeLista fonte={fontes.marcas} selo="Dados de exemplo" tomarFoco={false} />
          </Moldura>
          <Moldura titulo="Servidor fora do ar">
            <TelaDeLista fonte={fontes.fora} tomarFoco={false} />
          </Moldura>
          <Moldura titulo="Filtro inicial: a lista abre já recortada (o painel do cliente no C.R.M.)">
            <TelaDeLista fonte={fontes.centros} selo="Dados de exemplo" tomarFoco={false} filtroInicial={{ nome: "Almox" }} />
          </Moldura>
          <Moldura titulo="Faixa: outra lista, outra tela, lupa no filtro e o botão que traz o item">
            <TelaDeLista
              fonte={fontes.faixa}
              selo="Dados de exemplo"
              tomarFoco={false}
              outraTela={(rota) => ({ fonte: rota === ROTA_DAS_MARCAS ? fontes.marcasFaixa : fontes.fornecedores })}
            />
          </Moldura>
        </div>
      </Secao>
      <Secao id="crm" titulo="C.R.M.">
        <Moldura alta titulo="Orçamentos e pedidos: a lista abre o documento numa janela livre">
          <TelaDeLista
            fonte={fontes.crm}
            selo="Dados de exemplo"
            tomarFoco={false}
            janelas={{ "exemplo/crm": () => import("../src/desktop/livres/ven/crm") }}
          />
        </Moldura>
      </Secao>
      <Secao id="usuario" titulo="Janela do usuário">
        <Moldura alta titulo="O próprio cadastro, com desenho livre: nome obrigatório, CPF de 11 números e senha da caixa ao trocar o e-mail (Alterar senha aceita a atual Segredo1)">
          <TelaLivre rota="/fx/cad/usuario/" fonte={fontes.usuario} chave="7" tomarFoco={false} />
        </Moldura>
      </Secao>
      <Secao id="ficha" titulo="Lista que abre ficha">
        <Moldura titulo="Clientes: seções, máscara, cidade pela UF e CNPJ conferido ao sair do campo (tente 33.000.167/0001-01); as abas Contatos (janela) e E-mails (ao lado) são listas filhas. Abrir arquivo, na ficha e no e-mail ao lado, abre o arquivo na aba">
          <ListaComFicha fonte={fontes.clientes} tomarFoco={false} />
        </Moldura>
      </Secao>
    </div>
  );
}

// Com ?tela=centros (ou consulta, edicao, fora) a página é só a tela, do tamanho da janela,
// como ela fica numa aba do desktop: abre com o foco no filtro. O mesmo vale para
// data-tela no nó de montagem, que é como a prova põe a tela dentro do desktop do Hardness.
function TelaInteira({ qual }: { qual: string }) {
  const fonte = React.useMemo(() => {
    if (qual === "email" || qual === "email-sem-caixa") return email({ semCaixa: qual === "email-sem-caixa" });
    if (qual === "consulta") return itens();
    if (qual === "edicao") return itens({ podeIncluir: true });
    if (qual === "fora") return fora();
    if (qual === "clientes" || qual === "bancada") return clientes();
    if (qual === "auditoria" || qual === "livre-sem-desenho") return auditoria();
    if (qual === "crm" || qual === "bancada-crm") return crm();
    if (qual === "produto" || qual === "bancada-produto") return produtos();
    if (qual === "bancada-produto-sem-foto") return produtos({ semFoto: true });
    if (qual === "analise") return analiseDeOrcamento();
    if (qual === "condicoes") return condicoes();
    if (qual === "centros-ajusta") return centrosDeCusto({ ajusta: true });
    if (qual === "usuario") return usuario();
    if (qual === "titulo") return titulo();
    if (qual === "faixa") return configuracaoDaFaixa();
    if (qual === "acessos") return acessos();
    if (qual === "perfil") return perfil();
    if (qual === "equipe") return equipe();
    return centrosDeCusto();
  }, [qual]);
  // A tela livre acha o desenho pela rota, como no desktop; a sem desenho mostra o erro.
  if (qual === "auditoria" || qual === "livre-sem-desenho") {
    const rota = qual === "auditoria" ? "/fx/etc/auditoria/" : "/fx/nada/nada/";
    return (
      <div className={no?.hasAttribute("data-tela") ? "tw:h-full" : "tw:h-screen"}>
        <TelaLivre rota={rota} fonte={fonte} />
      </div>
    );
  }
  // A janela Enviar por e-mail, com o orçamento de exemplo. ?tela=email ou email-sem-caixa.
  if (qual === "email" || qual === "email-sem-caixa") {
    return (
      <div data-fx-react="" className="tw:relative tw:h-screen">
        <JanelaDeEmail fonte={fonte} modelo="orcamento" id="174688" aoFechar={() => {}} />
      </div>
    );
  }
  if (qual === "bancada" || qual === "bancada-centros") return <ListaNaBancada fonte={fonte} />;
  if (qual === "bancada-crm") return <DocumentoNaBancada fonte={fonte} />;
  if (qual === "bancada-produto" || qual === "bancada-produto-sem-foto") return <FichaNaBancada fonte={fonte} />;
  if (qual === "usuario") return <JanelaDoUsuarioDeExemplo fonte={fonte} />;
  // O perfil e a equipe de vendas (revisão de 16/12/2026), nas janelas da bancada.
  if (qual === "perfil") return <div data-fx-react="" className="tw:relative tw:h-screen"><JanelaDoPerfil fonte={fonte} chave="59" aba="" aoFechar={() => {}} /></div>;
  if (qual === "equipe") return <div data-fx-react="" className="tw:relative tw:h-screen"><JanelaDaEquipe fonte={fonte} chave="3" aba="" aoFechar={() => {}} /></div>;
  // A janela do título do financeiro, com o título de exemplo.
  if (qual === "titulo") return <div data-fx-react="" className="tw:h-screen"><JanelaDoTitulo fonte={fonte} chave="177891" aba="" aoFechar={() => {}} /></div>;
  // O C.R.M. é a lista padrão com a janela livre: o registro aqui aponta pela fonte de exemplo.
  if (qual === "crm") {
    return (
      <div className={no?.hasAttribute("data-tela") ? "tw:h-full" : "tw:h-screen"}>
        <TelaDeLista fonte={fonte} selo="Dados de exemplo" janelas={{ "exemplo/crm": () => import("../src/desktop/livres/ven/crm") }} />
      </div>
    );
  }
  if (qual === "analise") {
    return (
      <div className={no?.hasAttribute("data-tela") ? "tw:h-full" : "tw:h-screen"}>
        <TelaDeLista fonte={fonte} selo="Dados de exemplo" janelas={{ "exemplo/analise": () => import("../src/desktop/livres/ven/crm").then((m) => ({ default: m.JanelaDaAnaliseDeOrcamento })) }} />
      </div>
    );
  }
  if (qual === "condicoes") {
    return (
      <div className={no?.hasAttribute("data-tela") ? "tw:h-full" : "tw:h-screen"}>
        <TelaDeLista fonte={fonte} selo="Dados de exemplo" janelas={{ "exemplo/condicoes": () => import("../src/desktop/livres/ven/condicoes") }} />
      </div>
    );
  }
  if (qual === "faixa") {
    const marcas = marcasDaFaixa();
    const fornecedores = fornecedoresDaLupa();
    return (
      <div className={no?.hasAttribute("data-tela") ? "tw:h-full" : "tw:h-screen"}>
        <TelaDeLista
          fonte={fonte}
          selo="Dados de exemplo"
          outraTela={(rota) => ({ fonte: rota === ROTA_DAS_MARCAS ? marcas : fornecedores })}
        />
      </div>
    );
  }
  return (
    <div className={no?.hasAttribute("data-tela") ? "tw:h-full" : "tw:h-screen"}>
      {qual === "clientes" ? <ListaComFicha fonte={fonte} tomarFoco /> : <TelaDeLista fonte={fonte} selo="Dados de exemplo" />}
    </div>
  );
}

// A janela do usuário como o shell a mostra: a moldura sobre a página, sem véu, e um hóspede
// que fecha. Esc pede o fechamento ao desenho, que pergunta quando há alteração pendente.
function JanelaDoUsuarioDeExemplo({ fonte }: { fonte: Fonte }) {
  const [aberta, setAberta] = React.useState(true);
  const pedidos = React.useRef(new Set<() => boolean>());
  const hospede = React.useMemo<Hospede>(
    () => ({
      abrirFicha() {},
      identificar() {},
      fechar: () => setAberta(false),
      aoRetomar: () => () => {},
      aoPedirFechamento(ouvinte) {
        pedidos.current.add(ouvinte);
        return () => pedidos.current.delete(ouvinte);
      },
      marcarAlterada() {},
    }),
    [],
  );
  if (!aberta) {
    return (
      <p data-fx-janela-fechada="" className="tw:p-4 tw:text-muted">
        Janela fechada. <button type="button" onClick={() => setAberta(true)}>Abrir de novo</button>
      </p>
    );
  }
  return (
    <div className="tw:flex tw:h-screen tw:justify-center tw:bg-canvas tw:p-6">
      <section
        role="dialog"
        aria-label="Usuário"
        className="tw:flex tw:max-h-full tw:w-full tw:max-w-190 tw:flex-col tw:self-start tw:overflow-hidden tw:rounded-xl tw:border tw:border-line tw:bg-paper tw:shadow-flutuante"
        onKeyDown={(evento) => {
          if (evento.key !== "Escape" || (evento.target as Element).closest("[role='dialog']") !== evento.currentTarget) return;
          evento.preventDefault();
          if (![...pedidos.current].some((ouvinte) => ouvinte())) setAberta(false);
        }}
      >
        <TelaLivre rota="/fx/cad/usuario/" fonte={fonte} hospede={hospede} chave="7" />
      </section>
    </div>
  );
}

// Um só para a página: a lista de uma fonte lê de novo quando a ficha da mesma fonte grava.
const guardado = new QueryClient({ defaultOptions: { queries: { retry: false, refetchOnWindowFocus: false } } });

const no = document.getElementById("mostruario");
const tela = no?.getAttribute("data-tela") ?? new URLSearchParams(location.search).get("tela");
if (no) {
  createRoot(no).render(
    <QueryClientProvider client={guardado}>{tela ? <TelaInteira qual={tela} /> : <Mostruario />}</QueryClientProvider>,
  );
}
