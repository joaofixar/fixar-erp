// O layout único das telas de lista: barra de ações, filtro, grade, rodapé com o total e as
// páginas, e a inclusão e edição. A barra também abre o CSV e o PDF da lista que está na
// tela, com o filtro e a ordem deste pedido. O que muda de uma tela para outra é só o que a
// Fonte entrega (contrato.ts). O registro abre numa janela sobre a lista ou, quando a lista pede
// ficha e a tela tem hóspede, numa aba própria.
//
// A lista fica guardada pela fonte (react-query): quando uma ficha grava, toda lista da
// mesma fonte lê de novo, na aba em que estiver.
//
// O percurso inteiro se faz pelo teclado: a tela abre com o foco no filtro, Enter filtra e
// leva o foco para a grade, as setas andam, Enter abre a linha, Ctrl+S grava e o foco
// volta para a célula. Com comando nas linhas marcadas, Espaço marca a linha; a marcação
// vale para a página à vista e some quando o filtro, a página ou a ordem das linhas mudam.
// O arranjo (ordem das linhas, ordem das colunas, colunas escondidas, largura e a coluna
// congelada) fica nesta grade enquanto ela está aberta: esconder, mostrar, mover, soltar,
// ajustar a largura e congelar desenham na hora e gravam sem outra consulta. Congelar não
// muda a ordem: a presa é desenhada na esquerda. Ordenar grava e pede a lista de novo, na página 1.
// A coluna de marcação grava a caixa na hora (Fonte.marcar) e troca só a célula guardada.
import { keepPreviousData, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button } from "@ui-sdk/react/button";
import { getCoreRowModel, useReactTable, type ColumnDef, type ColumnSizingState, type VisibilityState } from "@tanstack/react-table";
import * as React from "react";
import { cx } from "../classes";
import { ATALHOS, LugarDosAtalhosProvider, useAtalho, useEscopoDaTela } from "../atalhos";
import { Abas } from "../componentes/Abas";
import { Aviso } from "../componentes/Aviso";
import { EsqueletoDaLista } from "../componentes/Esqueleto";
import { Barra } from "../componentes/Barra";
import { Botao } from "../componentes/Botao";
import { CaixaDaBarra, ItemDaBarra, MenuDaBarra, SeparadorDaBarra } from "../componentes/MenuDaBarra";
import { registrarListaDaBusca } from "./CampoDeBusca";
import { BUSCA, BuscaRapida, CaixaDoFiltro, FiltrosAplicados, MaisFiltros, VisoesDaLista } from "./FiltroDaLista";
import { validar } from "./formulas";
import { Grade, pontoDoTom, tomDoTexto, type AcoesDaColuna, type ColunaDaGrade, type ControleDaGrade } from "../componentes/Grade";
import { Paginacao } from "../componentes/Paginacao";
import { Vazio } from "../componentes/Vazio";
import { iconeDoComando } from "../icones";
import { TELAS_LIVRES, type CargaDaJanelaLivre } from "../livres/registro";
import { CelulaEditavel } from "./CelulaEditavel";
import { alternarOrdem, arranjoInicial, congelarColuna, definirLargura, descongelarColuna, esconderColuna, larguraDaTela, mostrarColuna, moverColuna, soltarColuna, type ArranjoLocal } from "./arranjo";
import { GUARDADO, mensagemDe, type Coluna, type Comando, type Fonte, type Linha, type Lista, type ValoresDoFiltro } from "./contrato";
import type { Hospede } from "./hospede";
import { SessaoTerminada } from "./http";
import { JanelaDoComando, reservarAbaDoComando } from "./JanelaDoComando";
import { EdicaoNoInspetor, JanelaDoFormulario } from "./JanelaDoFormulario";
import { JanelaLivre } from "./JanelaLivre";
import { RegioesDaLinha, useRegiao } from "./RegioesDaLinha";
import { TelaLivre } from "./TelaLivre";

// aba: a janela abre o registro de outra aba da lista (o número do pedido na lista de orçamentos).
type Janela = { chave: string; titulo: string; aba?: string };

// De quanto em quanto tempo a lista com algo andando se atualiza sozinha.
const INTERVALO_DO_ANDAMENTO = 4000;

function temAndamento(lista: Lista | undefined | null): boolean {
  if (!lista) return false;
  return lista.colunas.some(
    (coluna, indice) =>
      coluna.tons !== undefined && lista.linhas.some((linha) => tomDoTexto(coluna.tons, linha.celulas[indice] ?? "") === "andamento"),
  );
}

function colunaDaGrade(coluna: Coluna): ColunaDaGrade {
  return {
    id: coluna.id,
    rotulo: coluna.rotulo,
    alinhar: coluna.tipo === "numero" ? "direita" : "esquerda",
    estreita: coluna.estreita,
    tons: coluna.tons,
    apagarZero: coluna.tipo === "numero",
    vence: coluna.vence,
  };
}

// A barra de contagem acima da lista: um botão por valor do filtro de escolha (o status), com
// quantos registros há nele. O clique filtra por ele; de novo, ou em Todos, tira o filtro.
function BarraDeContagem({
  contagem: dados,
  ativo,
  rotuloDoAtivo,
  aoEscolher,
}: {
  contagem: NonNullable<Lista["contagem"]>;
  ativo: string;
  rotuloDoAtivo: string;
  aoEscolher: (valor: string) => void;
}) {
  const soma = dados.valores.reduce((total, item) => total + item.quantidade, 0);
  // O valor escolhido sem nenhum registro não vem na contagem: entra com zero, para a pessoa ver e desfazer.
  const doAtivo = ativo !== "" && !dados.valores.some((item) => item.valor === ativo) ? [{ valor: ativo, rotulo: rotuloDoAtivo || ativo, quantidade: 0, soma: undefined, tom: undefined }] : [];
  const itens = [{ valor: "", rotulo: "Todos", quantidade: soma, soma: undefined, tom: undefined }, ...dados.valores, ...doAtivo];
  return (
    // A faixa de indicadores do modelo F (ADR 0052): uma célula por valor, de ponta a ponta.
    <FaixaDeIndicadores rotulo="Quantos em cada status">
      {itens.map((item) => {
        const escolhido = item.valor === ativo;
        return (
          <CelulaDeIndicador
            key={item.valor || "todos"}
            escolhido={escolhido}
            dado={{ ...item, contagem: item.valor }}
            aoEscolher={() => aoEscolher(escolhido && item.valor !== "" ? "" : item.valor)}
          />
        );
      })}
    </FaixaDeIndicadores>
  );
}

function FaixaDeIndicadores({ rotulo, children }: { rotulo: string; children: React.ReactNode }) {
  return (
    <div role="toolbar" aria-label={rotulo} className="tw:flex tw:shrink-0 tw:overflow-x-auto tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-paper">
      {children}
    </div>
  );
}

// O número grande é a soma de valor quando a tela manda (soma), senão a quantidade.
function CelulaDeIndicador({
  dado,
  escolhido,
  aoEscolher,
}: {
  dado: { rotulo: string; quantidade: number; soma?: string | undefined; tom?: string | undefined; contagem?: string; indicador?: string };
  escolhido: boolean;
  aoEscolher: () => void;
}) {
  return (
    <Button
      aria-pressed={escolhido}
      data-fx-contagem={dado.contagem}
      data-fx-indicador={dado.indicador}
      onClick={aoEscolher}
      className={cx(
        "tw:flex tw:min-w-32 tw:flex-1 tw:flex-col tw:items-start tw:gap-0 tw:border-0 tw:border-r tw:border-b-2 tw:border-solid tw:border-r-line tw:px-2.5 tw:py-1 tw:text-left tw:outline-none tw:last:border-r-0",
        "tw:focus-visible:shadow-foco",
        // O indicador que não leva a uma fila (7 dias, 30 dias) só informa.
        dado.indicador === "" ? "tw:cursor-default" : "tw:cursor-pointer",
        escolhido ? "tw:border-b-accent tw:bg-accent-soft" : "tw:border-b-transparent tw:bg-paper tw:hover:bg-hover",
      )}
    >
      <span className="tw:flex tw:items-center tw:gap-1.5 tw:text-cromado-rotulo tw:text-muted">
        {dado.tom && <span aria-hidden className={cx("tw:size-1.5 tw:shrink-0 tw:rounded-full", pontoDoTom(dado.tom as Parameters<typeof pontoDoTom>[0]))} />}
        {dado.rotulo + (dado.soma !== undefined ? " · " + dado.quantidade.toLocaleString("pt-BR") : "")}
      </span>
      <span className={cx("tw:text-cromado-titulo tw:font-semibold tw:tabular-nums", textoDoTom(dado.tom))}>
        {dado.soma ?? dado.quantidade.toLocaleString("pt-BR")}
      </span>
    </Button>
  );
}

// A cor do número na faixa de indicadores: vencido em vermelho, hoje em âmbar, recebido em verde.
function textoDoTom(tom: string | undefined): string {
  if (tom === "perigo") return "tw:text-danger";
  if (tom === "atencao") return "tw:text-atencao";
  if (tom === "sucesso") return "tw:text-success";
  return "tw:text-ink";
}

function contagem(total: number): string {
  return total === 1 ? "1 registro" : total.toLocaleString("pt-BR") + " registros";
}

// A lista só marca que pede filtro. O vazio é o mesmo em toda tela; a frase que uma tela
// mandava deixou de existir.
function vazioDaLista(pedeFiltro: boolean | undefined, tempoEsgotado: boolean | undefined, filtrado: boolean, limpar: () => void) {
  if (tempoEsgotado) {
    return <Vazio titulo="A consulta passou do tempo limite" texto="Escolha um período menor ou filtre mais e tecle Enter." />;
  }
  if (pedeFiltro && !filtrado) {
    return (
      <Vazio titulo="Utilize o filtro" texto="Digite na busca (F3) ou numa caixa de filtro e tecle Enter para ver os registros." />
    );
  }
  if (filtrado) {
    return (
      <Vazio titulo="Nenhum registro com este filtro" texto="Mude o filtro ou limpe para ver todos.">
        <Botao onClick={limpar}>Limpar filtro</Botao>
      </Vazio>
    );
  }
  return <Vazio titulo="Nenhum registro" texto="O primeiro aparece aqui depois de incluído." />;
}

/** Um atalho da lista: mora dentro do lugar dos atalhos da tela, como o botão. */
function AtalhoDaLista({ tecla, rotulo, aoApertar }: { tecla: string; rotulo: string; aoApertar: () => void }) {
  const ultimo = React.useRef(aoApertar);
  ultimo.current = aoApertar;
  useAtalho(tecla, () => ultimo.current(), rotulo);
  return null;
}

// A linha de filtro aberta ou fechada vale para todas as listas (Ctrl+F3), entre uma visita e outra.
const CHAVE_DA_LINHA = "fx:linha-de-filtro";
function linhaGuardada(): boolean {
  try {
    return window.localStorage.getItem(CHAVE_DA_LINHA) !== "0";
  } catch {
    return true;
  }
}
function guardarLinha(aberta: boolean): void {
  try {
    window.localStorage.setItem(CHAVE_DA_LINHA, aberta ? "1" : "0");
  } catch {
    // Sem armazenamento, vale só nesta visita.
  }
}


type Props = {
  fonte: Fonte;
  // A lista de uma aba ao lado da principal; vazia, a principal.
  aba?: string;
  // O filtro com que a lista abre (o painel do cliente no C.R.M.).
  filtroInicial?: ValoresDoFiltro;
  // Aviso curto à direita da barra, como "Dados de exemplo".
  selo?: string;
  // A tela aberta numa aba toma o foco. Dentro de outra página, não.
  tomarFoco?: boolean;
  hospede?: Hospede;
  // O registro das janelas livres (edicao "livre"); o mostruário passa o dele.
  janelas?: Record<string, CargaDaJanelaLivre>;
  // Quem abre o registro é quem usa a lista (a filha com o formulário ao lado). Vazia é inclusão.
  aoAbrir?: (chave: string) => void;
  // A lupa: a linha escolhida devolve a chave e o título. Não abre a ficha do destino.
  aoEscolher?: (linha: { chave: string; titulo: string }) => void;
  // A fonte e o hóspede de outra tela, pela rota. O item com rota monta essa tela no miolo.
  outraTela?: (rota: string) => { fonte: Fonte; hospede?: Hospede };
  // Já está no miolo de uma faixa. A folga da página inteira não entra de novo.
  naFaixa?: boolean;
  // A tela da faixa que está à vista (o padrão). Só ela alimenta o inspetor e o painel.
  aVista?: boolean;
};

// A principal diz quais abas a tela tem. Cada aba carrega quando é aberta pela primeira vez e
// fica montada depois: o filtro e a página dela continuam lá na volta.
export function TelaDeLista(props: Props) {
  // A lupa escolhe a linha. A faixa da tela de destino não entra: é a lista da escolha.
  if (props.aoEscolher) return <ListaDaAba {...props} aba="" />;
  return <FaixaDaLista {...props} />;
}

function FaixaDaLista(props: Props) {
  const { fonte } = props;
  // A mesma consulta da primeira página da principal: a resposta vem do que já está guardado.
  const principal = useQuery({
    queryKey: [...GUARDADO.lista(fonte), "", {}, 1, "", 0],
    queryFn: () => fonte.lista({}, 1, ""),
  });
  const abas = principal.data?.abas ?? [];
  const [atual, setAtual] = React.useState("");
  const [abertas, setAbertas] = React.useState<string[]>([""]);
  // Uma fonte por rota enquanto a tela está aberta: a lista da aba é guardada por ela.
  const outras = React.useRef(new Map<string, { fonte: Fonte; hospede?: Hospede }>());
  const daRota = (rota: string) => {
    if (!outras.current.has(rota)) outras.current.set(rota, props.outraTela!(rota));
    return outras.current.get(rota)!;
  };
  function escolher(id: string) {
    setAtual(id);
    setAbertas((antes) => (antes.includes(id) ? antes : [...antes, id]));
  }
  // O Ir para só entrega o registro depois de a faixa decidir se tem abas: a principal sem abas
  // dá lugar a outra quando as abas chegam, e a janela aberta na primeira sumiria com ela.
  if (abas.length < 2) return <ListaDaAba {...props} aba="" naAba={props.naFaixa === true} faixaDecidida={principal.data !== undefined} />;
  return (
    <div data-fx-react="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper">
      <Abas
        plana
        rotulo="Listas da tela"
        // O componente de abas não aceita id vazio.
        valor={"aba:" + atual}
        manterMontadas
        aoMudar={(id) => escolher(id.slice(4))}
        abas={abas.map((aba) => ({
          id: "aba:" + aba.id,
          rotulo: aba.rotulo,
          conteudo: !abertas.includes(aba.id) ? null : aba.rota && props.outraTela ? (
            <TelaMontadaDaFaixa
              rota={aba.rota}
              tela={daRota(aba.rota)}
              janelas={props.janelas}
              outraTela={props.outraTela}
              tomarFoco={aba.id === atual}
              aVista={aba.id === atual && props.aVista !== false}
            />
          ) : (
            <ListaDaAba {...props} aba={aba.id} naAba ativa={aba.id === atual} aoEscolherAba={escolher} tomarFoco={aba.id !== "" || props.tomarFoco} />
          ),
        }))}
      />
    </div>
  );
}

// A tela que o item da faixa aponta. A livre ocupa o painel sem faixa; a de lista traz a faixa dela.
function TelaMontadaDaFaixa({
  rota,
  tela,
  janelas,
  outraTela,
  tomarFoco,
  aVista,
}: {
  rota: string;
  tela: { fonte: Fonte; hospede?: Hospede };
  janelas?: Record<string, CargaDaJanelaLivre>;
  outraTela?: (rota: string) => { fonte: Fonte; hospede?: Hospede };
  tomarFoco?: boolean;
  aVista?: boolean;
}) {
  if (TELAS_LIVRES[rota]) return <TelaLivre rota={rota} fonte={tela.fonte} hospede={tela.hospede} />;
  return (
    <TelaDeLista fonte={tela.fonte} hospede={tela.hospede} janelas={janelas} outraTela={outraTela} tomarFoco={tomarFoco} naFaixa aVista={aVista} />
  );
}

// A ordenação e o restaurar trocam as linhas. A próxima abertura usa outro número na chave
// da consulta, para não reaproveitar a página que foi pedida antes dessa gravação.
const versaoDaLista = new Map<string, number>();

// As linhas por página que a última abertura de cada lista mediu: a próxima abertura já pede
// esse tamanho, sem a leitura de 20 antes da medida.
const tamanhoDaLista = new Map<string, number>();
const TAMANHO_MINIMO = 5;
const TAMANHO_MAXIMO = 100;

/**
 * Quantas linhas cabem na grade: a altura da área menos a cabeça (e o rodapé de totais), pela
 * altura de uma linha. Sem linha desenhada ainda, null (a medida espera a primeira página).
 */
function linhasQueCabem(area: HTMLElement): number | null {
  const linha = area.querySelector("tbody tr");
  if (!(linha instanceof HTMLElement) || linha.offsetHeight === 0) return null;
  const cabeca = area.querySelector("thead")?.getBoundingClientRect().height ?? 0;
  const pe = area.querySelector("tfoot")?.getBoundingClientRect().height ?? 0;
  // A barra de rolagem horizontal, quando aparece, também come altura.
  const rolagem = area.firstElementChild;
  const barra = rolagem instanceof HTMLElement ? rolagem.offsetHeight - rolagem.clientHeight : 0;
  const cabem = Math.floor((area.clientHeight - cabeca - pe - barra - 2) / linha.getBoundingClientRect().height);
  return Math.min(TAMANHO_MAXIMO, Math.max(TAMANHO_MINIMO, cabem));
}

function versaoAtual(fonte: Fonte, aba: string): number {
  return versaoDaLista.get(fonte.id + "\0" + aba) ?? 0;
}

function avancarVersao(fonte: Fonte, aba: string): void {
  versaoDaLista.set(fonte.id + "\0" + aba, versaoAtual(fonte, aba) + 1);
}

// A pré-leitura da principal usa "". A terceira ativação pede a ordem da tela e não
// reaproveita a página lida com a ordem gravada, então a chave dela é outra.
const CHAVE_DA_ORDEM_DA_TELA = "ordem-da-tela";

function chaveDaOrdem(ordem: string | undefined): string {
  if (ordem === undefined) return "";
  if (ordem === "") return CHAVE_DA_ORDEM_DA_TELA;
  return ordem;
}

function mesmasLarguras(um: Record<string, number>, outro: Record<string, number>): boolean {
  const chaves = Object.keys(um);
  return chaves.length === Object.keys(outro).length && chaves.every((chave) => um[chave] === outro[chave]);
}

async function textoDaFalha(resposta: Response): Promise<string> {
  const tipo = resposta.headers.get("content-type") ?? "";
  if (tipo.includes("json")) {
    const dados: unknown = await resposta.json().catch(() => null);
    if (typeof dados === "object" && dados !== null && "erro" in dados && typeof dados.erro === "string") return dados.erro;
  }
  const texto = await resposta.text().catch(() => "");
  return texto.trim() || "O servidor respondeu " + resposta.status + ".";
}

function nomeDoArquivo(resposta: Response, reserva: string): string {
  const disposicao = resposta.headers.get("content-disposition") ?? "";
  const estrela = /filename\*=UTF-8''([^;]+)/i.exec(disposicao);
  if (estrela?.[1]) return decodeURIComponent(estrela[1]);
  const simples = /filename="([^"]+)"/.exec(disposicao);
  return simples?.[1] || reserva;
}

function baixar(blob: Blob, nome: string): void {
  const url = URL.createObjectURL(blob);
  const ancora = document.createElement("a");
  ancora.href = url;
  ancora.download = nome;
  ancora.click();
  URL.revokeObjectURL(url);
}

function mesmoArranjo(um: ArranjoLocal | null, outro: ArranjoLocal): boolean {
  return (
    um !== null &&
    um.ordem === outro.ordem &&
    um.colunas.join("\0") === outro.colunas.join("\0") &&
    um.escondidas.join("\0") === outro.escondidas.join("\0") &&
    mesmasLarguras(um.larguras, outro.larguras) &&
    um.congelada === outro.congelada
  );
}

function ListaDaAba({ fonte, aba = "", filtroInicial, naFaixa = false, faixaDecidida = true, ativa = true, aVista = true, selo, tomarFoco = true, hospede, janelas, aoAbrir, aoEscolher, aoEscolherAba }: Props & { naAba?: boolean; faixaDecidida?: boolean; ativa?: boolean; aoEscolherAba?: (id: string) => void }) {
  const raiz = React.useRef<HTMLDivElement>(null);
  const { lugar, aoFocar, aoDesfocar } = useEscopoDaTela(raiz, !!hospede?.regiao && !aoEscolher && tomarFoco);
  const buscaRapida = React.useRef<HTMLInputElement>(null);
  const grade = React.useRef<ControleDaGrade>(null);
  // Para onde o foco vai quando a consulta em andamento chegar.
  const focoAoChegar = React.useRef<"filtro" | "grade" | null>(tomarFoco ? "filtro" : null);

  const [filtro, setFiltro] = React.useState<ValoresDoFiltro>(filtroInicial ?? {});
  // O que está digitado nas caixas e ainda não foi aplicado (Enter aplica).
  const [rascunho, setRascunho] = React.useState<ValoresDoFiltro>({});
  React.useEffect(() => setRascunho(filtro), [filtro]);
  const [linhaAberta, setLinhaAberta] = React.useState(linhaGuardada);
  const [maisAberto, setMaisAberto] = React.useState(false);
  const [pagina, setPagina] = React.useState(1);
  // As linhas por página: as que cabem na altura da grade (medidas pela área abaixo).
  const chaveDoTamanho = fonte.id + "|" + aba;
  const [tamanho, setTamanho] = React.useState<number | undefined>(() => tamanhoDaLista.get(chaveDoTamanho));
  const areaDaGrade = React.useRef<HTMLDivElement>(null);
  // undefined: o pedido não traz ordem, e vale a gravada ou a da tela. "" pede a ordem da
  // tela nesta leitura (a terceira ativação). Com coluna, o pedido usa essa.
  const [ordemPedida, setOrdemPedida] = React.useState<string | undefined>(undefined);
  // A coluna que agrupa as linhas. Vale enquanto a lista ordena por ela.
  // shortcut: fica na memória da tela e some ao fechar; gravar no arranjo (como a congelada) se pedirem.
  const [agrupada, setAgrupada] = React.useState("");
  const [versao, setVersao] = React.useState(() => versaoAtual(fonte, aba));
  const [arranjo, setArranjo] = React.useState<ArranjoLocal | null>(null);
  const [erroDoArranjo, setErroDoArranjo] = React.useState("");
  const [erroDaCelula, setErroDaCelula] = React.useState("");
  const filaDoArranjo = React.useRef(Promise.resolve());
  // Enquanto for falso, a resposta do servidor manda no arranjo. A primeira mudança da pessoa trava.
  const mexeu = React.useRef(false);
  // A gravação que a pessoa pediu por último. Uma anterior que termina depois não pede a lista de novo.
  const geracao = React.useRef(0);
  const [janela, setJanela] = React.useState<Janela | null>(null);
  const [aberta, setAberta] = React.useState(false);
  const [marcadas, setMarcadas] = React.useState<ReadonlySet<string>>(new Set());
  const [comandoAberto, setComandoAberto] = React.useState<Comando | null>(null);
  // Aba em branco do comando sem campos: nasce no clique, a janela aponta a rota ou a fecha.
  const [abaDoArquivo, setAbaDoArquivo] = React.useState<Window | null>(null);
  const [errosDaExportacao, setErrosDaExportacao] = React.useState<Partial<Record<"csv" | "pdf", string>>>({});
  const guardado = useQueryClient();
  // As caixas da coluna de marcação gravando, com o valor pedido, e a última recusa.
  const [pendentes, setPendentes] = React.useState<ReadonlyMap<string, boolean>>(new Map());
  const [erroDaMarcacao, setErroDaMarcacao] = React.useState("");

  // Outro filtro, outra página ou outra ordem das linhas: o que estava marcado não está mais à vista.
  React.useEffect(() => setMarcadas(new Set()), [filtro, pagina, ordemPedida, arranjo?.ordem]);

  function marcar(chaves: string[], marcar: boolean) {
    setMarcadas((antes) => {
      const depois = new Set(antes);
      for (const chave of chaves) {
        if (marcar) depois.add(chave);
        else depois.delete(chave);
      }
      return depois;
    });
  }

  const consulta = useQuery({
    queryKey: [...GUARDADO.lista(fonte), aba, filtro, pagina, chaveDaOrdem(ordemPedida), versao, tamanho ?? 0],
    queryFn: () => fonte.lista(filtro, pagina, aba, ordemPedida, tamanho),
    // Enquanto a página nova não chega, a anterior continua na tela.
    placeholderData: keepPreviousData,
    // Linha com algo andando (a nota indo para a Sefaz): a lista pede de novo sozinha.
    refetchInterval: (query) => (temAndamento(query.state.data) ? INTERVALO_DO_ANDAMENTO : false),
  });
  const lista = consulta.data ?? null;
  // Mede a área da grade e pede de novo quando cabe outro número de linhas (abrir, redimensionar,
  // trocar a densidade). A página muda para continuar mostrando a primeira linha que estava à vista.
  const porPaginaAtual = lista?.porPagina ?? 0;
  const paginaAtual = lista?.pagina ?? 1;
  React.useEffect(() => {
    const area = areaDaGrade.current;
    if (!area || porPaginaAtual === 0 || !fonte.ajustaTamanho) return;
    // A fonte que não atende o tamanho pedido (as de exemplo) fica com o dela.
    if (tamanho !== undefined && porPaginaAtual !== tamanho) return;
    let espera = 0;
    const medir = () => {
      window.clearTimeout(espera);
      espera = window.setTimeout(() => {
        const cabem = linhasQueCabem(area);
        if (cabem === null || cabem === porPaginaAtual) return;
        tamanhoDaLista.set(chaveDoTamanho, cabem);
        const primeira = (paginaAtual - 1) * porPaginaAtual;
        setTamanho(cabem);
        setPagina(Math.floor(primeira / cabem) + 1);
      }, 150);
    };
    medir();
    const observador = new ResizeObserver(medir);
    observador.observe(area);
    return () => {
      window.clearTimeout(espera);
      observador.disconnect();
    };
  }, [porPaginaAtual, paginaAtual, chaveDoTamanho, tamanho, fonte.ajustaTamanho, lista !== null]);
  // Antes da pessoa mexer, a resposta manda: uma abertura reaproveita o que está guardado
  // e, se essa página estiver velha, a leitura nova corrige. Depois, a grade aberta manda.
  if (lista && !mexeu.current) {
    const proximo = arranjoInicial(lista);
    if (!mesmoArranjo(arranjo, proximo)) setArranjo(proximo);
  }
  const vigente = arranjo ?? (lista ? arranjoInicial(lista) : null);
  const ordemEmUso = mexeu.current ? (vigente?.ordem ?? "") : (ordemPedida ?? (vigente?.ordem || lista?.ordem || ""));
  // A página anterior fica no lugar enquanto a nova não chega. Ela não conta como chegada:
  // senão o Enter do filtro gasta a ida à grade na lista vazia que ainda está na tela.
  // A leitura automática do andamento não acende o carregando: a etiqueta já gira.
  const carregando = (consulta.isFetching && !temAndamento(lista)) || consulta.isPlaceholderData;
  const falha = consulta.error ? mensagemDe(consulta.error) : "";
  const atualizar = () => void consulta.refetch();

  // O foco anda depois que as linhas novas estão na página. Sem linha nessa página, vai
  // para o filtro: a tela continua em uso e os atalhos dela continuam valendo.
  const [retomadas, setRetomadas] = React.useState(0);
  React.useEffect(() => {
    if (carregando || !lista) return;
    const destino = focoAoChegar.current;
    focoAoChegar.current = null;
    if (destino === "grade" && lista.linhas.length > 0) grade.current?.focar();
    else if (destino) {
      // Sem busca rápida (a lista sem filtro), o foco vai para a grade.
      const campo = buscaRapida.current;
      if (campo) campo.focus();
      else if (lista.linhas.length > 0) grade.current?.focar();
    }
  }, [carregando, lista, retomadas]);

  // Quem fechou a ficha volta para a linha em que estava.
  React.useEffect(
    () =>
      hospede?.aoRetomar(() => {
        focoAoChegar.current = "grade";
        setRetomadas((quantas) => quantas + 1);
        // O documento ou a ficha que fechou pode ter mudado a linha (status, total).
        void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
      }),
    [hospede, guardado, fonte],
  );

  // Aplica as caixas (a busca rápida, a linha de filtro, Mais filtros). A fórmula que não fecha
  // segura o filtro: a caixa fica vermelha e o foco vai para ela.
  function aplicarFiltro(valores: ValoresDoFiltro) {
    const limpo: ValoresDoFiltro = {};
    for (const [nome, valor] of Object.entries(valores)) {
      if (valor.trim() !== "") limpo[nome] = valor.trim();
    }
    const errada = (lista?.filtros ?? []).find((campo) => validar(campo.tipo, limpo[campo.id] ?? "") !== "");
    if (errada) {
      raiz.current?.querySelector<HTMLElement>("[data-fx-caixa-de-filtro=\"" + CSS.escape(errada.id) + "\"]")?.focus();
      return;
    }
    focoAoChegar.current = "grade";
    // Aplicar de novo o mesmo filtro também consulta: é o que a pessoa pediu.
    if (pagina === 1 && JSON.stringify(limpo) === JSON.stringify(filtro)) atualizar();
    setFiltro(limpo);
    setPagina(1);
  }

  function limpar() {
    focoAoChegar.current = "filtro";
    setFiltro({});
    setRascunho({});
    setPagina(1);
  }

  function abrir(chave: string) {
    if (!lista) return;
    if (aoAbrir) {
      aoAbrir(chave);
      return;
    }
    // A tela só de lista: a linha mostra o que traz no inspetor, e não abre "Não encontrado".
    if (lista.edicao === "nenhuma" && chave) return;
    const titulo = chave ? lista.janela.editar + " " + chave : lista.janela.incluir;
    if (lista.edicao === "ficha" && hospede) {
      const nome = lista.linhas.find((linha) => (linha.abre ?? linha.chave) === chave)?.titulo;
      hospede.abrirFicha(chave, nome || titulo);
      return;
    }
    if (lista.edicao === "livre") {
      abrirLivre(chave, lista.linhas.find((linha) => (linha.abre ?? linha.chave) === chave)?.titulo || titulo);
      return;
    }
    setJanela({ chave, titulo });
    setAberta(true);
  }

  // A janela livre: na bancada o documento abre numa aba própria (ADR 0051); fora dela, por cima.
  function abrirLivre(chave: string, titulo: string, daAba?: string) {
    if (hospede?.abrirDocumento && hospede.regiao) {
      hospede.abrirDocumento(chave, titulo, daAba ?? aba);
      return;
    }
    setJanela({ chave, titulo, aba: daAba });
    setAberta(true);
  }

  // O Ir para (ADR 0048) abre o registro pela lista principal da tela que o menu abriu: só ela
  // pega o pedido, e não a de outra tela montada na faixa nem a lupa. O pedido fica com o hóspede
  // até haver lista: a principal que remonta enquanto carrega (a faixa de abas chegando) o acha lá.
  const principal = aba === "" && !naFaixa && !aoEscolher;
  const [registrosPedidos, setRegistrosPedidos] = React.useState(0);
  React.useEffect(() => {
    if (!principal || !hospede?.aoPedirRegistro) return;
    return hospede.aoPedirRegistro(() => setRegistrosPedidos((quantos) => quantos + 1));
  }, [principal, hospede]);
  React.useEffect(() => {
    if (!principal || !lista || !faixaDecidida) return;
    const pedido = hospede?.pegarRegistroPedido?.();
    if (!pedido) return;
    // A janela livre abre o documento da aba do código (o pedido, no C.R.M.).
    if (lista.edicao === "livre" && !aoAbrir) {
      abrirLivre(pedido.chave, lista.janela.editar + " " + pedido.chave, pedido.aba || undefined);
      return;
    }
    abrir(pedido.chave);
    // abrir lê a lista do render: a dependência é o pedido e a chegada da lista.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [registrosPedidos, lista, principal, faixaDecidida]);

  // A bancada (ADR 0049): a linha focada alimenta o inspetor e o painel inferior da aba. Só a
  // lista à vista os usa: a da tela que o menu abriu ou a da tela da faixa que está aberta (as
  // listas do S.R.M.). A lupa, não.
  const naVista = ativa && aVista;
  const inspeciona = naVista && !aoEscolher && !!hospede?.regiao && !!fonte.inspetor;
  const [focada, setFocada] = React.useState("");
  React.useEffect(() => {
    if (!inspeciona || !lista) return;
    // A linha que saiu da página (outro filtro, outra página) dá lugar à primeira.
    if (!lista.linhas.some((linha) => linha.chave === focada)) setFocada(lista.linhas[0]?.chave ?? "");
  }, [inspeciona, lista, focada]);

  // A janela do PDF abre no clique, antes da espera: o navegador aceita porque a pessoa pediu.
  // A Promise volta ao botão: ele fica pendente e o resto da lista continua usável.
  function exportar(tipo: "csv" | "pdf"): Promise<void> | undefined {
    if (!lista || !fonte.exportar) return;
    if (lista.pedeFiltro && Object.keys(filtro).length === 0) return;
    const ordem = ordemPedida !== undefined ? ordemPedida : ordemEmUso || undefined;
    const url = fonte.exportar(tipo, filtro, aba, ordem);
    if (!url) return;
    const janela = tipo === "pdf" ? window.open("", "_blank") : null;
    if (tipo === "pdf" && !janela) {
      setErrosDaExportacao((antes) => ({ ...antes, pdf: "O navegador bloqueou a abertura do PDF." }));
      return;
    }
    setErrosDaExportacao((antes) => ({ ...antes, [tipo]: undefined }));
    return fetch(url, { credentials: "same-origin" })
      .then(async (resposta) => {
        if (!resposta.ok) throw new Error(await textoDaFalha(resposta));
        const blob = await resposta.blob();
        if (tipo === "pdf" && janela) {
          const endereco = URL.createObjectURL(blob);
          janela.location.href = endereco;
          window.setTimeout(() => URL.revokeObjectURL(endereco), 60_000);
          return;
        }
        baixar(blob, nomeDoArquivo(resposta, lista.titulo + "." + tipo));
      })
      .catch((erro: unknown) => {
        janela?.close();
        setErrosDaExportacao((antes) => ({ ...antes, [tipo]: mensagemDe(erro) }));
      });
  }

  function lembrar(corpo: ArranjoLocal | { restaurar: true }) {
    guardado.setQueriesData<Lista>({ queryKey: [...GUARDADO.lista(fonte), aba] }, (atual) => {
      if (!atual) return atual;
      if ("restaurar" in corpo) {
        const copia = { ...atual };
        delete copia.arranjo;
        delete copia.ordem;
        return copia;
      }
      return {
        ...atual,
        ordem: corpo.ordem || undefined,
        arranjo: {
          colunas: corpo.colunas,
          escondidas: corpo.escondidas,
          ...(corpo.ordem ? { ordem: corpo.ordem } : {}),
          ...(Object.keys(corpo.larguras).length > 0 ? { larguras: corpo.larguras } : {}),
          ...(corpo.congelada ? { congelada: corpo.congelada } : {}),
        },
      };
    });
  }

  // A célula gravada mostra o texto que o servidor devolveu, sem ler a lista de novo.
  function trocarCelula(chave: string, coluna: string, texto: string) {
    guardado.setQueriesData<Lista>({ queryKey: [...GUARDADO.lista(fonte), aba] }, (atual) => {
      const posicao = atual?.colunas.findIndex((item) => item.id === coluna) ?? -1;
      if (!atual || posicao < 0) return atual;
      return {
        ...atual,
        linhas: atual.linhas.map((linha) =>
          linha.chave === chave ? { ...linha, celulas: linha.celulas.map((celula, i) => (i === posicao ? texto : celula)) } : linha,
        ),
      };
    });
  }

  async function marcarCelula(coluna: string, chave: string, valor: boolean) {
    const pedido = fonte.marcar;
    if (!pedido) return;
    setPendentes((antes) => new Map(antes).set(chave, valor));
    setErroDaMarcacao("");
    try {
      const resposta = await pedido(chave, valor ? "S" : "N");
      if (!resposta.ok) {
        setErroDaMarcacao(resposta.erro);
        return;
      }
      // A célula fica com o que o servidor devolveu, sem ler a lista de novo.
      trocarCelula(resposta.chave, coluna, resposta.celula);
    } catch (erro) {
      setErroDaMarcacao(mensagemDe(erro));
    } finally {
      setPendentes((antes) => {
        const depois = new Map(antes);
        depois.delete(chave);
        return depois;
      });
    }
  }

  // buscarDeNovo: ordenar e restaurar mudam as linhas. A próxima abertura não reusa a página anterior.
  function gravar(corpo: ArranjoLocal | { restaurar: true }, buscarDeNovo = false): Promise<boolean> {
    const pedido = fonte.gravarArranjo;
    const execucao = filaDoArranjo.current.then(async () => {
      if (!pedido) {
        if (buscarDeNovo) avancarVersao(fonte, aba);
        return true;
      }
      try {
        const resposta = await pedido(aba, corpo);
        if (!resposta.ok) {
          setErroDoArranjo(resposta.geral ?? "Não foi possível gravar o arranjo.");
          return false;
        }
        setErroDoArranjo("");
        lembrar(corpo);
        if (buscarDeNovo) avancarVersao(fonte, aba);
        return true;
      } catch (erro) {
        setErroDoArranjo(mensagemDe(erro));
        return false;
      }
    });
    filaDoArranjo.current = execucao.then(
      () => undefined,
      () => undefined,
    );
    return execucao;
  }

  function aplicar(proximo: ArranjoLocal | null) {
    if (!proximo) return;
    mexeu.current = true;
    geracao.current += 1;
    setArranjo(proximo);
    void gravar(proximo);
  }

  function ordenar(id: string) {
    if (!vigente || !lista?.colunas.some((coluna) => coluna.id === id && coluna.ordenavel)) return;
    const proximo = { ...vigente, ordem: alternarOrdem(ordemEmUso, id) };
    mexeu.current = true;
    geracao.current += 1;
    setArranjo(proximo);
    setOrdemPedida(proximo.ordem);
    setPagina(1);
    focoAoChegar.current = "grade";
    void gravar(proximo, true);
  }

  async function restaurar() {
    if (!lista) return;
    const esta = ++geracao.current;
    mexeu.current = true;
    setArranjo({ ordem: "", colunas: lista.colunas.map((coluna) => coluna.id), escondidas: [], larguras: {}, congelada: "" });
    focoAoChegar.current = "grade";
    const ok = await gravar({ restaurar: true }, true);
    if (!ok || geracao.current !== esta) return;
    setOrdemPedida(undefined);
    setPagina(1);
    setVersao(versaoAtual(fonte, aba));
  }

  const definicoes = React.useMemo<ColumnDef<Linha>[]>(
    () =>
      (lista?.colunas ?? []).map((coluna, indice) => ({
        id: coluna.id,
        accessorFn: (linha: Linha) => linha.celulas[indice] ?? "",
      })),
    [lista],
  );
  const visibilidade = React.useMemo<VisibilityState>(() => {
    const mapa: VisibilityState = {};
    for (const id of vigente?.colunas ?? []) mapa[id] = !vigente?.escondidas.includes(id);
    return mapa;
  }, [vigente]);
  const ordenacao = React.useMemo(
    () => (ordemEmUso ? [{ id: ordemEmUso.replace(/^-/, ""), desc: ordemEmUso.startsWith("-") }] : []),
    [ordemEmUso],
  );
  const dimensionamento = React.useMemo<ColumnSizingState>(() => vigente?.larguras ?? {}, [vigente]);
  const tabela = useReactTable({
    data: lista?.linhas ?? [],
    columns: definicoes,
    state: { columnOrder: vigente?.colunas ?? [], columnVisibility: visibilidade, sorting: ordenacao, columnSizing: dimensionamento },
    manualSorting: true,
    getCoreRowModel: getCoreRowModel(),
  });

  // A bancada (ADR 0050): o registro da janela padrão abre no inspetor, e não numa janela por cima.
  const noDaEdicao = useRegiao(hospede, "inspetor", inspeciona && lista?.edicao !== "ficha" && lista?.edicao !== "livre" && lista?.edicao !== "nenhuma");
  const editaNoInspetor = noDaEdicao !== null;
  React.useEffect(() => {
    if (aberta && editaNoInspetor) hospede?.mostrarRegiao?.("inspetor");
  }, [aberta, editaNoInspetor, hospede]);
  // A bancada (ADR 0049): a seleção soma as colunas de valor na barra de status, como numa planilha.
  const somaDaSelecao = lista && naVista && !aoEscolher ? textoDaSoma(lista, marcadas) : "";
  React.useEffect(() => {
    if (!hospede?.status) return;
    hospede.status(somaDaSelecao);
  }, [hospede, somaDaSelecao]);
  React.useEffect(() => () => hospede?.status?.(""), [hospede]);
  if (!lista || !vigente) {
    return (
      <div data-fx-react="" aria-busy={carregando} className="tw:flex tw:h-full tw:flex-col tw:bg-paper">
        {falha ? (
          <>
            <Aviso tom="erro">{falha}</Aviso>
            <div>
              {consulta.error instanceof SessaoTerminada ? (
                <Botao variante="primario" onClick={() => window.location.assign("/login")}>
                  Entrar de novo
                </Botao>
              ) : (
                <Botao onClick={atualizar}>
                  Tentar de novo
                </Botao>
              )}
            </div>
          </>
        ) : (
          <EsqueletoDaLista />
        )}
      </div>
    );
  }

  const filtrado = Object.keys(filtro).length > 0;
  function mudarCaixa(id: string, valor: string) {
    setRascunho((antes) => ({ ...antes, [id]: valor }));
  }
  // valor: a escolha e a busca aplicam o que acabaram de receber, sem esperar o rascunho.
  function aplicarCaixa(id?: string, valor?: string) {
    aplicarFiltro(id === undefined || valor === undefined ? rascunho : { ...rascunho, [id]: valor });
  }
  function alternarLinha() {
    setLinhaAberta((antes) => {
      guardarLinha(!antes);
      return !antes;
    });
  }
  function focarBusca() {
    buscaRapida.current?.focus();
    buscaRapida.current?.select();
  }
  const folhas = tabela.getVisibleLeafColumns();
  const idsVisiveis = folhas.map((folha) => folha.id);
  // A presa sai da ordem só no desenho. As que rolam ficam na ordem gravada.
  const rolando = idsVisiveis.filter((id) => id !== vigente.congelada);
  const ordemVisual = idsVisiveis.includes(vigente.congelada) ? [vigente.congelada, ...rolando] : idsVisiveis;
  const porFolha = new Map(folhas.map((folha) => [folha.id, folha]));
  const folhasVisuais = ordemVisual.flatMap((id) => {
    const folha = porFolha.get(id);
    return folha ? [folha] : [];
  });
  const colunasDoPainel = vigente.colunas.flatMap((id) => {
    const coluna = lista.colunas.find((item) => item.id === id);
    return coluna ? [{ id, rotulo: coluna.rotulo, visivel: !vigente.escondidas.includes(id) }] : [];
  });
  const agrupando = agrupada !== "" && ordemEmUso.replace(/^-/, "") === agrupada ? agrupada : "";
  const colunasDaGrade: ColunaDaGrade[] = folhasVisuais.flatMap((folha) => {
    const coluna = lista.colunas.find((item) => item.id === folha.id);
    if (!coluna) return [];
    const indice = rolando.indexOf(folha.id);
    const sentido = ordenacao.find((item) => item.id === folha.id);
    const acoes: AcoesDaColuna = {
      ordenavel: coluna.ordenavel === true,
      ordenada: sentido ? (sentido.desc ? "desc" : "asc") : undefined,
      aoOrdenar: () => ordenar(folha.id),
      podeEsconder: idsVisiveis.length > 1,
      aoEsconder: () => aplicar(esconderColuna(vigente, folha.id)),
      colunas: colunasDoPainel,
      aoAlternar: (id, visivel) => aplicar(visivel ? mostrarColuna(vigente, id) : esconderColuna(vigente, id)),
      podeMoverEsquerda: indice > 0,
      podeMoverDireita: indice >= 0 && indice < rolando.length - 1,
      aoMover: (direcao) => aplicar(moverColuna(vigente, folha.id, direcao)),
      aoCongelar: () => aplicar(congelarColuna(vigente, folha.id)),
      aoDescongelar: () => aplicar(descongelarColuna(vigente)),
      aoRestaurar: () => void restaurar(),
      agrupada: agrupando === folha.id,
      aoAgrupar: coluna.ordenavel
        ? () => {
            if (agrupando === folha.id) return setAgrupada("");
            setAgrupada(folha.id);
            if (ordemEmUso.replace(/^-/, "") !== folha.id) ordenar(folha.id);
          }
        : undefined,
      aoAjustarLargura: (pixels) =>
        aplicar(pixels === null ? larguraDaTela(vigente, folha.id) : definirLargura(vigente, folha.id, pixels)),
    };
    const { editavel } = coluna;
    const pedir = fonte.celula;
    const editor: ColunaDaGrade["editor"] =
      editavel && pedir
        ? (linha, sair) => (
            <CelulaEditavel
              pedir={pedir}
              aba={aba}
              coluna={{ ...coluna, editavel }}
              chave={linha.chave}
              texto={linha.celulas[folhasVisuais.indexOf(folha)] ?? ""}
              sair={sair}
              aoGravar={(texto) => {
                trocarCelula(linha.chave, coluna.id, texto);
                setErroDaCelula("");
                sair();
              }}
              aoFalhar={(erro) => {
                setErroDaCelula(coluna.rotulo + ": " + erro);
                sair();
              }}
            />
          )
        : undefined;
    const marcacao = coluna.marcacao && fonte.marcar ? { aoMarcar: (chave: string, valor: boolean) => void marcarCelula(coluna.id, chave, valor), pendentes } : undefined;
    // Só a janela livre sabe abrir o registro de outra aba pela chave (o documento do C.R.M.).
    const destino = coluna.abreAba;
    const aoAbrirNumero =
      destino !== undefined && lista.edicao === "livre" && !aoEscolher
        ? (numero: string) => {
            abrirLivre(numero, numero, destino);
          }
        : undefined;
    const campoDaColuna = lista.filtros.find((campo) => campo.coluna === folha.id && campo.tipo !== "busca");
    const filtroDaColuna: ColunaDaGrade["filtro"] = campoDaColuna
      ? {
          aplicado: (filtro[campoDaColuna.id] ?? "") !== "",
          caixa: (
            <CaixaDoFiltro
              campo={campoDaColuna}
              valor={rascunho[campoDaColuna.id] ?? ""}
              aplicado={filtro[campoDaColuna.id] ?? ""}
              fonte={fonte}
              aoMudar={(valor) => mudarCaixa(campoDaColuna.id, valor)}
              aoAplicar={(valor) => aplicarCaixa(campoDaColuna.id, valor)}
            />
          ),
        }
      : undefined;
    return [{ ...colunaDaGrade(coluna), total: coluna.total, largura: vigente.larguras[folha.id], congelada: folha.id === vigente.congelada, acoes, editor, marcacao, aoAbrirNumero, filtro: filtroDaColuna }];
  });
  const linhasDaGrade = tabela.getRowModel().rows.map((row) => ({
    chave: row.original.chave,
    celulas: folhasVisuais.map((folha) => String(row.getValue(folha.id) ?? "")),
    // O status "apagado" (cancelado) esmaece a linha, mesmo com a coluna escondida.
    apagada: lista.colunas.some((coluna, indice) => tomDoTexto(coluna.tons, row.original.celulas[indice] ?? "") === "apagado"),
  }));
  // As caixas que moram na linha de filtro; o resto vai para Mais filtros.
  const naLinha = new Set(colunasDaGrade.flatMap((coluna) => (coluna.filtro ? [coluna.id] : [])));
  const nasCaixas = lista.filtros.filter((campo) => campo.coluna !== undefined && naLinha.has(campo.coluna) && campo.tipo !== "busca");
  const foraDaLinha = lista.filtros.filter((campo) => !nasCaixas.includes(campo));
  const comLinha = nasCaixas.length > 0;
  const linhaVisivel = comLinha && (linhaAberta || (!!lista.pedeFiltro && !filtrado));
  // O chip leva à caixa dele: na linha (abrindo-a), em Mais filtros ou na busca.
  function irParaCaixa(id: string) {
    if (id === BUSCA) {
      focarBusca();
      return;
    }
    if (nasCaixas.some((campo) => campo.id === id)) {
      if (!linhaVisivel) alternarLinha();
      window.requestAnimationFrame(() => raiz.current?.querySelector<HTMLElement>("[data-fx-caixa-de-filtro=\"" + CSS.escape(id) + "\"]")?.focus());
      return;
    }
    setMaisAberto(true);
  }
  // Na lupa a linha só escolhe. Incluir e os comandos ficam visíveis e desabilitados: abririam a ficha.
  const motivoDaLupa = aoEscolher ? "A lupa só escolhe." : "";
  const comandos = lista.comandos ?? [];
  const marca = !motivoDaLupa && comandos.some((comando) => comando.onde === "selecao");
  // Só o que está na página que chegou: a linha que saiu numa atualização não vai junto.
  const marcadasAVista = lista.linhas.filter((linha) => marcadas.has(linha.chave)).map((linha) => linha.chave);

  return (
    <LugarDosAtalhosProvider value={lugar}>
      <div
        ref={raiz}
        data-fx-react=""
        data-fx-tela-de-lista=""
        aria-label={lista.titulo}
        role="region"
        onFocus={aoFocar}
        onBlur={aoDesfocar}
        className="tw:relative tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper"
      >
        <Barra ladoDireito={selo && <span className="tw:rounded-sm tw:bg-accent-soft tw:px-1.5 tw:text-cromado-rotulo tw:text-accent">{selo}</span>}>
          {lista.semIncluir !== true && (
            <Botao
              variante="comandoPrimario"
              icone="incluir"
              atalho={ATALHOS.incluir}
              disabled={!!motivoDaLupa || !lista.incluir.permitido}
              motivo={motivoDaLupa || lista.incluir.motivo}
              onClick={() => abrir("")}
            >
              Incluir
            </Botao>
          )}
          {comandos.map((comando) => {
            const naSelecao = comando.onde === "selecao";
            const semLinha = naSelecao && marcadasAVista.length === 0;
            return (
              <Botao
                key={comando.nome}
                variante={comando.perigo ? "comandoPerigo" : "comando"}
                icone={iconeDoComando(comando.nome, comando.rotulo)}
                disabled={!!motivoDaLupa || !comando.permitido.permitido || semLinha}
                motivo={motivoDaLupa || (!comando.permitido.permitido ? comando.permitido.motivo : "Marque as linhas na grade (Espaço).")}
                onClick={() => {
                  if (comando.aba !== undefined && aoEscolherAba) {
                    aoEscolherAba(comando.aba);
                    return;
                  }
                  setAbaDoArquivo(reservarAbaDoComando(comando));
                  setComandoAberto(comando);
                }}
              >
                {comando.rotulo + (naSelecao && marcadasAVista.length > 0 ? " (" + marcadasAVista.length + ")" : "")}
              </Botao>
            );
          })}
          <SeparadorDaBarra />
          {lista.filtros.length > 0 && (
            <>
              <AtalhoDaLista tecla={ATALHOS.filtro} rotulo="Busca rápida" aoApertar={focarBusca} />
              <BuscaRapida
                entrada={buscaRapida}
                campos={lista.filtros}
                valor={rascunho[BUSCA] ?? ""}
                aplicado={filtro[BUSCA] ?? ""}
                aoMudar={(valor) => mudarCaixa(BUSCA, valor)}
                aoAplicar={(valor) => aplicarCaixa(BUSCA, valor)}
              />
              {comLinha && (
                <>
                  <AtalhoDaLista tecla={ATALHOS.linhaDeFiltro} rotulo="Linha de filtro" aoApertar={alternarLinha} />
                  <Botao
                    variante="comando"
                    icone="filtro"
                    aria-pressed={linhaVisivel}
                    aria-keyshortcuts="Control+F3"
                    title="Caixas de filtro embaixo dos títulos (Ctrl+F3)"
                    data-fx-comando-filtro=""
                    onClick={alternarLinha}
                    className={linhaVisivel ? "tw:bg-accent-soft! tw:text-accent!" : undefined}
                  >
                    Filtros
                  </Botao>
                </>
              )}
              {foraDaLinha.length > 0 && (
                <MaisFiltros
                  campos={foraDaLinha}
                  rascunho={rascunho}
                  filtro={filtro}
                  fonte={fonte}
                  aberto={maisAberto}
                  aoAbrir={setMaisAberto}
                  aoMudar={mudarCaixa}
                  aoAplicar={(id, valor) => {
                    aplicarCaixa(id, valor);
                    if (id === undefined) setMaisAberto(false);
                  }}
                />
              )}
              {!aoEscolher && <VisoesDaLista lista={fonte.id + "|" + aba} filtro={filtro} aoAplicar={aplicarFiltro} />}
            </>
          )}
          {colunasDoPainel.length > 1 && (
            <MenuDaBarra rotulo="Colunas" icone="colunas" dica="Mostrar ou esconder colunas" data-fx-comando-colunas="">
              {colunasDoPainel.map((coluna) => {
                const ultima = coluna.visivel && colunasDoPainel.filter((item) => item.visivel).length <= 1;
                return (
                  <CaixaDaBarra
                    key={coluna.id}
                    marcada={coluna.visivel}
                    disabled={ultima}
                    motivo={ultima ? "A grade precisa de uma coluna à mostra." : undefined}
                    aoMudar={(visivel) => aplicar(visivel ? mostrarColuna(vigente, coluna.id) : esconderColuna(vigente, coluna.id))}
                  >
                    {coluna.rotulo}
                  </CaixaDaBarra>
                );
              })}
            </MenuDaBarra>
          )}
          {fonte.exportar && !aoEscolher && (
            <MenuDaBarra rotulo="Exportar" icone="exportar" data-fx-comando-exportar="">
              <ItemDaBarra
                icone="exportar"
                atalho={ATALHOS.csv}
                disabled={!!lista.pedeFiltro && !filtrado}
                motivo="Preencha um campo do filtro e filtre para exportar."
                aoEscolher={() => void exportar("csv")}
              >
                Planilha (CSV)
              </ItemDaBarra>
              <ItemDaBarra
                icone="imprimir"
                atalho={ATALHOS.pdf}
                disabled={!!lista.pedeFiltro && !filtrado}
                motivo="Preencha um campo do filtro e filtre para exportar."
                aoEscolher={() => void exportar("pdf")}
              >
                Relatório (PDF)
              </ItemDaBarra>
            </MenuDaBarra>
          )}
          <Botao variante="comando" icone="atualizar" atalho={ATALHOS.atualizar} teclaOculta aria-label="Atualizar" onClick={atualizar}>
            <span className="tw:sr-only">Atualizar</span>
          </Botao>
        </Barra>

        {lista.filtros.length > 0 && filtrado && (
          <FiltrosAplicados
            campos={lista.filtros}
            filtro={filtro}
            aoAbrir={irParaCaixa}
            aoTirar={(id) => {
              const novo: ValoresDoFiltro = { ...filtro };
              delete novo[id];
              setFiltro(novo);
              setPagina(1);
            }}
            aoLimpar={limpar}
          />
        )}

        {lista.indicadores && lista.indicadores.length > 0 && (
          <FaixaDeIndicadores rotulo="Indicadores">
            {lista.indicadores.map((indicador) => (
              <CelulaDeIndicador
                key={indicador.rotulo}
                dado={{ ...indicador, indicador: indicador.aba ?? "" }}
                escolhido={indicador.aba !== undefined && indicador.aba === aba}
                aoEscolher={() => {
                  if (indicador.aba !== undefined && aoEscolherAba) aoEscolherAba(indicador.aba);
                }}
              />
            ))}
          </FaixaDeIndicadores>
        )}

        {!lista.indicadores?.length && lista.contagem && lista.contagem.valores.length > 0 && (
          <BarraDeContagem
            contagem={lista.contagem}
            ativo={filtro[lista.contagem.filtro] ?? ""}
            rotuloDoAtivo={
              lista.filtros.find((campo) => campo.id === lista.contagem?.filtro)?.opcoes?.find((opcao) => opcao.valor === filtro[lista.contagem?.filtro ?? ""])?.rotulo ?? ""
            }
            aoEscolher={(valor) => {
              const id = lista.contagem?.filtro ?? "";
              const novo: ValoresDoFiltro = { ...filtro };
              if (valor === "") delete novo[id];
              else novo[id] = valor;
              setFiltro(novo);
              setPagina(1);
            }}
          />
        )}

        {falha && <Aviso tom="erro">{falha}</Aviso>}
        {erroDoArranjo && <Aviso tom="erro">{erroDoArranjo}</Aviso>}
        {erroDaCelula && <Aviso tom="erro">{erroDaCelula}</Aviso>}
        {erroDaMarcacao && <Aviso tom="erro">{erroDaMarcacao}</Aviso>}
        {errosDaExportacao.csv && <Aviso tom="erro">{"CSV: " + errosDaExportacao.csv}</Aviso>}
        {errosDaExportacao.pdf && <Aviso tom="erro">{"PDF: " + errosDaExportacao.pdf}</Aviso>}

        <div ref={areaDaGrade} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
        <Grade
          controle={grade}
          rotulo={lista.titulo}
          colunas={colunasDaGrade}
          linhas={linhasDaGrade}
          total={lista.total}
          primeira={(lista.pagina - 1) * lista.porPagina}
          ocupada={carregando}
          aoAbrir={(linha) => {
            if (aoEscolher) {
              const lida = lista.linhas.find((item) => item.chave === linha.chave);
              aoEscolher({ chave: linha.chave, titulo: lida?.titulo ?? "" });
              return;
            }
            abrir(lista.linhas.find((lida) => lida.chave === linha.chave)?.abre ?? linha.chave);
          }}
          marcadas={marca ? marcadas : undefined}
          aoMarcar={marca ? marcar : undefined}
          aoSoltar={(id, indice) => aplicar(soltarColuna(vigente, id, indice))}
          vazio={vazioDaLista(lista.pedeFiltro, lista.tempoEsgotado, filtrado, limpar)}
          linhaDeFiltro={linhaVisivel}
          aoFocarLinha={inspeciona ? (linha) => setFocada(linha.chave) : undefined}
          focada={inspeciona ? focada : undefined}
          agrupar={agrupando || undefined}
        />
        {inspeciona && (
          <RegioesDaLinha
            fonte={fonte}
            hospede={hospede}
            lista={lista}
            aba={aba}
            chave={focada}
            ordem={lista.linhas.map((linha) => linha.chave)}
            aoAbrir={abrir}
            editando={aberta && editaNoInspetor}
          />
        )}
        </div>

        <div className="tw:flex tw:min-h-(--fx-campo) tw:shrink-0 tw:items-center tw:justify-between tw:gap-3 tw:bg-header tw:px-2 tw:text-cromado-rotulo tw:text-muted">
          <span role="status" className="tw:tabular-nums tw:text-muted">
            {contagem(lista.total)}
          </span>
          {lista.total > lista.porPagina && (
            <Paginacao
              total={lista.total}
              porPagina={lista.porPagina}
              pagina={pagina}
              aoMudar={setPagina}
            />
          )}
        </div>

        <JanelaDoComando
          fonte={fonte}
          chave=""
          chaves={comandoAberto?.onde === "selecao" ? marcadasAVista : undefined}
          aba={aba}
          abaDoArquivo={abaDoArquivo}
          comando={comandoAberto}
          // O comando que leva a outra tela (o Abrir conta da projeção): a ficha abre na bancada.
          aoAbrir={(destino) => hospede?.abrirFicha(destino.chave, destino.titulo, destino.rota)}
          aoFechar={() => {
            setAbaDoArquivo(null);
            setComandoAberto(null);
          }}
          aoConcluir={() => {
            const soLeu = comandoAberto?.leitura === true;
            setAbaDoArquivo(null);
            setComandoAberto(null);
            if (soLeu) return;
            setMarcadas(new Set());
            focoAoChegar.current = "grade";
            // Todas as listas da tela: o que saiu desta aba pode entrar em outra.
            void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
          }}
        />

        {lista.edicao === "livre" ? (
          // A janela livre monta a própria Janela, então só entra na página enquanto está aberta.
          aberta &&
          janela && (
            <JanelaLivre
              rota={fonte.id}
              fonte={fonte}
              chave={janela.chave}
              aba={janela.aba ?? aba}
              titulo={janela.titulo}
              aoFechar={() => setAberta(false)}
              janelas={janelas}
            />
          )
        ) : editaNoInspetor ? (
          aberta && noDaEdicao && (
            <EdicaoNoInspetor
              key={janela?.chave ?? ""}
              fonte={fonte}
              no={noDaEdicao}
              chave={janela?.chave ?? ""}
              titulo={janela?.titulo ?? ""}
              aoFechar={() => setAberta(false)}
              aoGravar={() => {
                setAberta(false);
                atualizar();
              }}
            />
          )
        ) : (
          <JanelaDoFormulario
            fonte={fonte}
            aberta={aberta}
            chave={janela?.chave ?? ""}
            titulo={janela?.titulo ?? ""}
            largura={lista.janela.largura}
            aoFechar={() => setAberta(false)}
            aoGravar={() => {
              setAberta(false);
              atualizar();
            }}
          />
        )}
      </div>
    </LugarDosAtalhosProvider>
  );
}

registrarListaDaBusca(({ fonte, aoEscolher }) => <TelaDeLista fonte={fonte} tomarFoco aoEscolher={aoEscolher} />);

// "1.234,50" ou "1234.50" => 1234.5. O que não é número fica de fora da soma.
function numeroDaCelula(texto: string): number {
  const limpo = texto.trim().replace(/\s|R\$/g, "");
  const numero = Number(limpo.includes(",") ? limpo.replace(/\./g, "").replace(",", ".") : limpo);
  return Number.isFinite(numero) ? numero : 0;
}

function casasDaCelula(texto: string): number {
  const separador = texto.includes(",") ? "," : ".";
  const decimais = texto.includes(separador) ? texto.slice(texto.lastIndexOf(separador) + 1) : "";
  return /^\d+$/.test(decimais) ? decimais.length : 0;
}

// "3 marcadas · Total 1.234,50 · Saldo 100,00": só as colunas que a lista soma no rodapé.
export function textoDaSoma(lista: Lista, marcadas: ReadonlySet<string>): string {
  const linhas = lista.linhas.filter((linha) => marcadas.has(linha.chave));
  if (linhas.length === 0) return "";
  const somas = lista.colunas.flatMap((coluna, indice) => {
    if (coluna.total === undefined) return [];
    const casas = Math.max(0, ...linhas.map((linha) => casasDaCelula(linha.celulas[indice] ?? "")));
    const soma = linhas.reduce((total, linha) => total + numeroDaCelula(linha.celulas[indice] ?? ""), 0);
    return [coluna.rotulo + " " + soma.toLocaleString("pt-BR", { minimumFractionDigits: casas, maximumFractionDigits: casas })];
  });
  return [linhas.length + (linhas.length === 1 ? " marcada" : " marcadas"), ...somas].join(" · ");
}

