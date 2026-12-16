// O que uma tela pede a quem a hospeda, e o acordo entre o shell e o pacote das telas.
// No desktop o hóspede é a aba do shell; no mostruário, a própria página.

// O que a tela recebe. Sem hóspede ela funciona sozinha: a edição abre em janela e a
// ficha não tem para onde fechar.
export type Hospede = {
  /**
   * Abre a ficha de um registro, em aba própria. Chave vazia é inclusão.
   * rota: a tela do registro, quando ele não é da aba que o menu abriu (a faixa montou outra).
   */
  abrirFicha(chave: string, titulo: string, rota?: string): void;
  /**
   * Abre o documento da janela livre (o orçamento do C.R.M., o título) numa aba própria da
   * bancada, no centro (ADR 0051). aba: a aba da lista de onde ele veio (pedidos).
   */
  abrirDocumento?(chave: string, titulo: string, aba: string): void;
  /** A ficha passou a ser deste registro, com este nome: a aba dela acompanha. */
  identificar(chave: string, titulo: string): void;
  /** Fecha a aba da tela e volta para quem a abriu. */
  fechar(): void;
  /** A aba voltou a ser a visível depois de fechar o que a tela abriu. Devolve o desligar. */
  aoRetomar(ouvinte: () => void): () => void;
  /**
   * Alguém pediu para fechar a aba por fora da tela. O ouvinte devolve true quando a tela
   * segura o fechamento (tem alteração não gravada e vai perguntar). Devolve o desligar.
   */
  aoPedirFechamento(ouvinte: () => boolean): () => void;
  /**
   * A tela passou a ter, ou deixou de ter, alteração não gravada. Quem hospeda usa para
   * avisar antes de fechar várias telas de uma vez (a troca de empresa).
   */
  marcarAlterada(alterada: boolean): void;
  /** A tela trocou ou removeu o avatar de quem está na sessão: o shell pede o endereço de novo. */
  avatarMudou?(): void;
  /**
   * O nó da região da bancada (ADR 0047) em que a tela desenha o inspetor ou o painel inferior.
   * A região só aparece para a aba da tela, e só depois deste pedido. Sem bancada, null.
   */
  regiao?(qual: "inspetor" | "painel"): HTMLElement | null;
  /** Abre a região que a pessoa tinha fechado (a edição no inspetor, ADR 0050). */
  mostrarRegiao?(qual: "inspetor" | "painel"): void;
  /** O texto da tela na barra de status, como a soma da seleção. Vazio tira. */
  status?(texto: string): void;
  /**
   * O Ir para (ADR 0048) pediu um registro desta tela. O hóspede guarda o pedido até a lista
   * principal o pegar (pegarRegistroPedido), quando ela já tem as linhas: a lista que remonta
   * enquanto carrega (a faixa de abas chegando) não perde o pedido. O ouvinte só avisa que há
   * pedido. Devolve o desligar.
   */
  aoPedirRegistro?(ouvinte: () => void): () => void;
  /** O registro pedido e a aba da lista em que ele está; pegar tira o pedido. Sem pedido, null. */
  pegarRegistroPedido?(): { chave: string; aba: string } | null;
};

// O que o shell oferece ao pacote das telas. O nó é o [data-fx-tela] em que a tela está.
// A rota da ficha, quando vem, é a de outra tela (a aba com rota); sem ela, a do nó.
export type DesktopDasTelas = {
  abrirFicha(no: HTMLElement, chave: string, titulo: string, rota?: string): void;
  identificar(no: HTMLElement, chave: string, titulo: string): void;
  abrirDocumento?(no: HTMLElement, chave: string, titulo: string, aba: string): void;
  fechar(no: HTMLElement): void;
  avatarMudou?(no: HTMLElement): void;
  regiao?(no: HTMLElement, qual: "inspetor" | "painel"): HTMLElement | null;
  mostrarRegiao?(no: HTMLElement, qual: "inspetor" | "painel"): void;
  status?(no: HTMLElement, texto: string): void;
};

// O que o pacote (backend/publico/telas.js) deixa em window.fxTelas para o shell.
export type TelasDoDesktop = {
  /** Monta a tela que o nó pede: data-fx-tela é a rota; com data-fx-ficha, a ficha do registro. */
  montar(no: HTMLElement, desktop: DesktopDasTelas): void;
  desmontar(no: HTMLElement): void;
  retomar(no: HTMLElement): void;
  /** true: a tela segurou o fechamento e está perguntando. */
  seguraFechamento(no: HTMLElement): boolean;
  /** true: a tela tem alteração não gravada. Só responde; não pergunta nada a ninguém. */
  alterada(no: HTMLElement): boolean;
  /** Pede à tela montada no nó que abra o registro (o Ir para, ADR 0048). */
  abrirRegistro?(no: HTMLElement, chave: string, aba: string): void;
};
