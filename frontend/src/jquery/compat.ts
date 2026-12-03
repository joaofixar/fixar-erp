// O que o desktop ainda pede do jQuery 1.6.2 e o jQuery novo mudou (ADR 0017). Vai emendado
// logo depois do jQuery, no mesmo arquivo: o jQuery UI 1.8.16 guarda as medidas originais
// quando carrega, e tem de achar estas.
// Cada ajuste sai quando quem depende dele sair: o jQuery UI 1.8.16 ou a tela que faz a conta.
(function (jq: JQueryStatic) {
  // $.curCSS saiu no 1.8. O jQuery UI 1.8.16 chama em medida, posição e animação.
  const antigo = jq as JQueryStatic & { curCSS?: unknown };
  if (!antigo.curCSS) antigo.curCSS = jq.css;

  // Do 1.8 em diante, medida chamada com um argumento undefined é "definir" e devolve a
  // coleção. O jQuery UI 1.8.16 repassa o que recebeu, outerWidth(undefined), e espera número:
  // sem isto a janela abre no canto de cima à esquerda em vez de centrada.
  type Medida = (this: JQuery, ...argumentos: unknown[]) => unknown;
  const medidas = jq.fn as unknown as Record<string, Medida | undefined>;
  for (const nome of ["innerWidth", "innerHeight", "outerWidth", "outerHeight"]) {
    const original = medidas[nome];
    if (!original) continue;
    medidas[nome] = function (...argumentos) {
      return argumentos[0] === undefined ? original.call(this) : original.apply(this, argumentos);
    };
  }

  // Altura ou largura negativa não mudava nada no 1.6.2, que deixava o estilo como estava; do
  // 1.8 em diante vira 0px. Há tela que passa conta negativa e contava com o valor anterior.
  type Gancho = { set?: (this: unknown, elemento: HTMLElement, valor: unknown, ...resto: unknown[]) => unknown };
  const ganchos = jq.cssHooks as unknown as Record<string, Gancho | undefined>;
  for (const nome of ["height", "width"]) {
    const gancho = ganchos[nome];
    const definir = gancho?.set;
    if (!gancho || !definir) continue;
    gancho.set = function (elemento, valor, ...resto) {
      // undefined diz ao jQuery para não gravar o estilo.
      if (parseFloat(String(valor)) < 0) return undefined;
      return definir.call(this, elemento, valor, ...resto);
    };
  }

  // $.browser como o 1.6.2 calculava. O 1.8 passou a procurar o Chrome antes do WebKit: no
  // Chrome some o `safari`, que o jQuery UI 1.8.16 lê no arrasto e no accordion, e a versão
  // passa a ser a do Chrome em vez da do WebKit.
  const agente = navigator.userAgent.toLowerCase();
  const achado =
    /(webkit)[ \/]([\w.]+)/.exec(agente) ||
    /(opera)(?:.*version)?[ \/]([\w.]+)/.exec(agente) ||
    /(msie) ([\w.]+)/.exec(agente) ||
    (agente.indexOf("compatible") < 0 ? /(mozilla)(?:.*? rv:([\w.]+))?/.exec(agente) : null);
  const navegador: Record<string, boolean | string> = {};
  if (achado?.[1]) {
    navegador[achado[1]] = true;
    navegador.version = achado[2] || "0";
  }
  if (navegador.webkit) navegador.safari = true;
  (jq as unknown as { browser: unknown }).browser = navegador;

  // .focus() e .blur() como no 1.6.2. No 1.7 e no 1.8 o disparo roda na hora os tratadores de
  // focusin/focusout, mesmo que o foco não mude de lugar: campo desabilitado, campo escondido ou
  // campo que já estava com o foco. O formulário alterna `ui-state-focus` no focusin, e o campo
  // desabilitado ficava marcado para sempre. No 1.6.2 o disparo roda os tratadores de focus, do
  // elemento até a janela, chama o focus() nativo, e o focusin só vem se o navegador mover o foco.
  // Só vale para o 1.7 e o 1.8: do 1.9 em diante o jQuery muda o foco outra vez, e isto se revê.
  // Fica diferente do 1.6.2: focus e blur delegados (.live, .delegate) só rodam quando o foco
  // muda de lugar. Nem o desktop nem as telas delegam focus ou blur.
  type Evento = {
    type: string;
    result?: unknown;
    isDefaultPrevented(): boolean;
    isPropagationStopped(): boolean;
  };
  type Disparo = (this: unknown, evento: unknown, dados?: unknown, elemento?: unknown, soTratadores?: boolean) => unknown;
  type Especial = { setup?: () => void; teardown?: () => void };
  const eventos = jq.event as unknown as {
    trigger: Disparo;
    simulate(tipo: string, elemento: unknown, evento: unknown, borbulha: boolean): void;
    fix(evento: Event): Evento;
    triggered: string | undefined;
    special: Record<string, Especial | undefined>;
  };
  const marca = (jq as unknown as { expando: string }).expando;
  const criar = jq.Event as unknown as new (tipo: string, propriedades?: object) => Evento;
  const aceita = (jq as unknown as { acceptData(elemento: unknown): boolean }).acceptData;

  // O jQuery ouve o focus e o blur nativos no documento e repassa como focusin e focusout. No 1.8
  // esse repasse é descartado enquanto um .focus() está em curso; aqui ele passa, como no 1.6.2.
  // O 1.6.2 também esquecia o disparo em curso depois do repasse, e por isso o tratador de focus
  // ligado direto no campo roda uma segunda vez quando o foco muda. Fica igual: há tela que
  // alterna estado no focus, e uma vez a menos inverteria o estado.
  for (const [nativo, borbulhante] of [["focus", "focusin"], ["blur", "focusout"]] as const) {
    if (!eventos.special[borbulhante]) continue; // navegador em que o jQuery não repassa
    let interessados = 0;
    const repassar = (evento: Event) => {
      const emCurso = eventos.triggered;
      const doador = eventos.fix(evento);
      eventos.triggered = undefined;
      try {
        eventos.simulate(borbulhante, evento.target, doador, true);
      } finally {
        // Só o repasse impedido por um tratador deixava o disparo em curso de pé.
        eventos.triggered = doador.isDefaultPrevented() ? emCurso : undefined;
      }
    };
    eventos.special[borbulhante] = {
      setup() {
        if (interessados++ === 0) document.addEventListener(nativo, repassar, true);
      },
      teardown() {
        if (--interessados === 0) document.removeEventListener(nativo, repassar, true);
      },
    };
  }

  const disparar = eventos.trigger;
  eventos.trigger = function (evento, dados, elemento, soTratadores) {
    const pedido = typeof evento === "string" ? evento : String((evento as Evento | null)?.type);
    const tipo = pedido.replace(/[.!].*$/, "");
    const alvo = elemento as (Node & Record<string, unknown>) | null | undefined;
    // Elemento ou documento. A janela e o disparo sem elemento seguem como o 1.8 faz.
    if ((tipo !== "focus" && tipo !== "blur") || soTratadores || !alvo || (alvo.nodeType !== 1 && alvo.nodeType !== 9)) {
      return disparar.call(this, evento, dados, elemento, soTratadores);
    }
    const dele = typeof evento === "object" && evento !== null;
    const ev = dele && (evento as Record<string, unknown>)[marca] ? (evento as Evento) : new criar(pedido, dele ? evento : undefined);
    // Os tratadores de focus (ou blur) do elemento e de quem está acima dele, até a janela.
    let no: Node | Window | null = alvo;
    while (no) {
      ev.type = pedido; // o disparo tira o espaço de nomes do tipo; cada nó recebe o pedido inteiro
      disparar.call(this, ev, dados, no, true);
      if (ev.isPropagationStopped() || no === window) break;
      no = (no as Node).parentNode || (no === alvo.ownerDocument ? window : null);
    }
    ev.type = tipo;
    // O focus() ou o blur() nativo. `triggered` impede que os tratadores acima rodem de novo.
    const nativo = alvo[tipo];
    if (!ev.isDefaultPrevented() && aceita(alvo) && typeof nativo === "function") {
      const naPagina = alvo["on" + tipo];
      if (naPagina) alvo["on" + tipo] = null;
      eventos.triggered = tipo;
      try {
        nativo.call(alvo);
      } catch {
        // O 1.6.2 também engolia: havia navegador que estourava ao focar elemento escondido.
      }
      eventos.triggered = undefined;
      if (naPagina) alvo["on" + tipo] = naPagina;
    }
    return ev.result;
  };
})(jQuery);
