// O acordo entre o desktop e o servidor: o que uma tela recebe para ser desenhada e o que
// devolve ao gravar. A tela não conhece módulo nem tabela: desenha o que a definição diz,
// com os componentes do desktop.
//
// Cada formato é um esquema (zod) e o tipo sai dele: a resposta do servidor é conferida
// contra o mesmo texto que o TypeScript confere nas telas. Quem entrega os dados é uma
// Fonte: a do servidor (http.ts) ou a de exemplo do mostruário. As rotas e o porquê estão
// em docs/adr/0020.
// zod/mini: o mesmo zod, sem o que a tela não usa (o completo pesava um terço do pacote).
import * as z from "zod/mini";

export const Opcao = z.object({ valor: z.string(), rotulo: z.string() });
export type Opcao = z.infer<typeof Opcao>;

// Uma ação que a pessoa pode não ter: o motivo aparece na dica do botão desabilitado.
export const Permissao = z.object({ permitido: z.boolean(), motivo: z.optional(z.string()) });
export type Permissao = z.infer<typeof Permissao>;

// O tipo diz o controle e o formato: cep, cnpj, cpf, telefone, dataHora, tempo, inteiro e
// valor têm máscara. data abre o calendário.
export const TipoDeCampo = z.enum([
  "texto",
  "numero",
  "inteiro",
  "data",
  "escolha",
  "area",
  "oculto",
  "cep",
  "cnpj",
  "cpf",
  "telefone",
  "dataHora",
  "tempo",
  // Número com casas decimais, mostrado como 1.234,56 (o "moeda" do legado).
  "valor",
  // Lupa: escolhe um registro na lista de outra tela (busca.rota); grava a chave da linha e
  // mostra o título dela.
  "busca",
  // Só nos campos do comando: o arquivo vai em multipart/form-data, com o id do campo.
  "arquivo",
  // Texto formatado (o editor Tiptap): o valor é HTML, que o servidor limpa antes de gravar.
  "html",
]);
export type TipoDeCampo = z.infer<typeof TipoDeCampo>;

export const Coluna = z.object({
  // Estável: não muda quando o rótulo ou a consulta mudam.
  id: z.string(),
  rotulo: z.string(),
  tipo: z.enum(["texto", "numero", "data"]),
  estreita: z.optional(z.boolean()),
  // A lista aceita ordem={id} (ou -{id}, decrescente) por esta coluna.
  ordenavel: z.optional(z.boolean()),
  // A soma da coluna com o filtro, em todas as páginas, para o rodapé ("1234.50").
  total: z.optional(z.string()),
  // A célula é uma caixa S/N que grava ao marcar (Fonte.marcar): "S" marcada, o resto não.
  marcacao: z.optional(z.boolean()),
  // O texto da célula, em minúsculas => o tom da etiqueta. "apagado" também esmaece a linha.
  tons: z.optional(z.record(z.string(), z.enum(["sucesso", "perigo", "atencao", "info", "neutro", "apagado", "andamento"]))),
  // Data que vence (validade, vencimento): a que já passou sai em vermelho.
  vence: z.optional(z.boolean()),
  // A aba da lista cujos registros os números da célula abrem (a coluna Pedidos do orçamento).
  abreAba: z.optional(z.string()),
  // A célula se edita na lista (ADR 0025), com o controle do campo da ficha. todos: a coluna
  // também tem o editar todos (ainda sem uso no desktop).
  editavel: z.optional(
    z.object({
      tipo: TipoDeCampo,
      opcoes: z.optional(z.array(Opcao)),
      casas: z.optional(z.number()),
      maximo: z.optional(z.number()),
      maiusculas: z.optional(z.boolean()),
      todos: z.boolean(),
    }),
  ),
});
export type Coluna = z.infer<typeof Coluna>;

export const CampoDoFiltro = z.object({
  id: z.string(),
  rotulo: z.string(),
  tipo: z.enum(["texto", "numero", "escolha", "data", "busca"]),
  opcoes: z.optional(z.array(Opcao)),
  // Só na busca: a tela cuja lista se abre. O filtro manda a chave escolhida.
  busca: z.optional(z.object({ rota: z.string() })),
  // A coluna da grade em que a caixa do filtro mora (ADR 0059). Sem ela, vai para Mais filtros.
  coluna: z.optional(z.string()),
  // A busca rápida procura nele.
  rapida: z.optional(z.boolean()),
});
export type CampoDoFiltro = z.infer<typeof CampoDoFiltro>;

export const Linha = z.object({
  // O que identifica o registro para abrir a edição.
  chave: z.string(),
  // Como o registro se chama: o título da ficha dele.
  titulo: z.optional(z.string()),
  // Uma célula por coluna, na ordem das colunas, já formatada para ler.
  celulas: z.array(z.string()),
  // A linha é de outro registro (um contato) e abre a ficha deste, não a da chave.
  abre: z.optional(z.string()),
});
export type Linha = z.infer<typeof Linha>;

export const CampoDoFormulario = z.object({
  id: z.string(),
  rotulo: z.string(),
  tipo: TipoDeCampo,
  valor: z.string(),
  // Só na busca: a tela cuja lista se abre (/fx/{modulo}/{tela}/; vazia se não existe) e o nome
  // do registro gravado em valor.
  busca: z.optional(z.object({ rota: z.string() })),
  texto: z.optional(z.string()),
  opcoes: z.optional(z.array(Opcao)),
  obrigatorio: z.optional(z.boolean()),
  somenteLeitura: z.optional(z.boolean()),
  descricao: z.optional(z.string()),
  // Quantos caracteres cabem.
  maximo: z.optional(z.number()),
  // As casas decimais do valor.
  casas: z.optional(z.number()),
  // O servidor grava em maiúsculas: o campo já mostra assim.
  maiusculas: z.optional(z.boolean()),
  // Quantas das 12 colunas da grade do formulário o campo ocupa.
  largura: z.optional(z.int().check(z.minimum(1), z.maximum(12))),
  // O campo de que as opções deste dependem: mudou lá, as opções são pedidas de novo.
  dependeDe: z.optional(z.string()),
  // O campo só aparece enquanto o outro tem um destes valores.
  quando: z.optional(z.object({ campo: z.string(), valores: z.array(z.string()) })),
  // A consulta que confere o valor quando a pessoa sai do campo.
  confere: z.optional(z.string()),
  // Só no html: o comando escondido que recebe a imagem e devolve o endereço dela em chave.
  imagens: z.optional(z.string()),
  // Ao sair do campo, o servidor calcula outros a partir do que foi digitado (o func-js do legado).
  calcula: z.optional(z.boolean()),
  // No arquivo: as extensões aceitas, sem o ponto (csv). Vazio: qualquer uma.
  extensoes: z.optional(z.array(z.string())),
  // Senha ou token: o campo não mostra o que se digita e vem vazio. Na alteração, em branco,
  // o servidor mantém o gravado.
  segredo: z.optional(z.boolean()),
});
export type CampoDoFormulario = z.infer<typeof CampoDoFormulario>;

export const Secao = z.object({
  id: z.string(),
  rotulo: z.string(),
  // Os campos da seção, por assunto. Grupo sem rótulo não ganha título.
  grupos: z.array(z.object({ rotulo: z.string(), campos: z.array(z.string()) })),
});
export type Secao = z.infer<typeof Secao>;

export const Cabecalho = z.object({
  titulo: z.string(),
  resumo: z.array(z.object({ rotulo: z.string(), valor: z.string() })),
  selos: z.array(z.string()),
});
export type Cabecalho = z.infer<typeof Cabecalho>;

// Um comando da barra da ficha ou da lista. Com campos, a tela os pede numa janela antes de
// enviar. onde: na ficha (sem onde), na lista sem registro, ou nas linhas marcadas da lista.
export const Comando = z.object({
  nome: z.string(),
  rotulo: z.string(),
  permitido: Permissao,
  // Apaga ou junta: o botão avisa pela cor.
  perigo: z.optional(z.boolean()),
  onde: z.optional(z.enum(["lista", "selecao"])),
  // Destino na faixa desta tela: o botão traz esse item ao painel, em vez de abrir o comando.
  aba: z.optional(z.string()),
  // O texto que a janela do comando mostra acima dos campos (o layout esperado do CSV).
  descricao: z.optional(z.string()),
  // Devolve arquivo: só este abre a aba no clique (o navegador barra a aberta depois da resposta).
  arquivo: z.optional(z.boolean()),
  // Sem botão na barra: outra parte da tela o chama (o envio de foto pelo inspetor da ficha).
  escondido: z.optional(z.boolean()),
  // Só lê (a simulação da renegociação): fechar mantém as linhas marcadas e não recarrega a lista.
  leitura: z.optional(z.boolean()),
  campos: z.optional(z.array(CampoDoFormulario)),
});
export type Comando = z.infer<typeof Comando>;

// A escolha do usuário sobre a lista: ordem das linhas, ordem das colunas (incluindo as
// escondidas), as colunas escondidas, a largura das colunas que a pessoa ajustou e a
// coluna congelada. A ordem das linhas, quando vem, é a que esta resposta usou ("-Id"
// é decrescente). A largura, quando vem, é o id da coluna para um inteiro positivo, em
// pixels. A congelada, quando vem, é o id de uma coluna; a ordem das colunas não muda.
export const Arranjo = z.object({
  ordem: z.optional(z.string()),
  colunas: z.array(z.string()),
  escondidas: z.array(z.string()),
  larguras: z.optional(z.record(z.string(), z.int().check(z.minimum(1)))),
  congelada: z.optional(z.string()),
});
export type Arranjo = z.infer<typeof Arranjo>;

export const GravacaoDoArranjo = z.union([
  z.object({ ok: z.literal(true) }),
  z.object({ ok: z.literal(false), geral: z.optional(z.string()) }),
]);
export type GravacaoDoArranjo = z.infer<typeof GravacaoDoArranjo>;

export const Lista = z.object({
  // Como a tela se chama, no termo do GLOSSARY.md.
  titulo: z.string(),
  colunas: z.array(Coluna),
  filtros: z.array(CampoDoFiltro),
  linhas: z.array(Linha),
  total: z.number(),
  pagina: z.number(),
  porPagina: z.number(),
  incluir: Permissao,
  // Uma fila (as análises): a lista não mostra o botão Incluir.
  semIncluir: z.optional(z.boolean()),
  // A faixa de indicadores da tela (modelo F, ADR 0053): toma o lugar da contagem por status.
  // aba: a lista que o clique abre.
  indicadores: z.optional(
    z.array(
      z.object({
        rotulo: z.string(),
        quantidade: z.number(),
        soma: z.optional(z.string()),
        tom: z.optional(z.enum(["sucesso", "perigo", "atencao", "info", "neutro", "apagado", "andamento"])),
        aba: z.optional(z.string()),
      }),
    ),
  ),
  // Quantos registros há em cada valor de um filtro de escolha, com o resto do filtro aplicado.
  // A barra acima da lista mostra um por valor; o clique filtra por ele.
  contagem: z.optional(
    z.object({
      filtro: z.string(),
      valores: z.array(
        z.object({
          valor: z.string(),
          rotulo: z.string(),
          quantidade: z.number(),
          // A soma de valor do grupo, já formatada ("58.230,75"): vira o número grande da faixa.
          soma: z.optional(z.string()),
          tom: z.optional(z.enum(["sucesso", "perigo", "atencao", "info", "neutro", "apagado", "andamento"])),
        }),
      ),
    }),
  ),
  // Onde o registro abre: numa janela sobre a lista, numa ficha em aba própria, ou numa
  // janela com desenho próprio (livre), registrado pela rota em livres/registro.ts.
  // nenhuma: a tela só de lista (sem formulário); a linha não abre janela.
  edicao: z.optional(z.enum(["janela", "ficha", "livre", "nenhuma"])),
  // Títulos da inclusão e da edição, e a largura quando é janela.
  janela: z.object({ incluir: z.string(), editar: z.string(), largura: z.optional(z.number()) }),
  // Só na principal: a faixa da lista. A primeira é a principal, com id vazio.
  // Sem rota, o item é outra lista desta tela. Com rota, monta essa tela no miolo.
  abas: z.optional(z.array(z.object({ id: z.string(), rotulo: z.string(), rota: z.optional(z.string()) }))),
  // Os comandos da barra da lista: sem registro, ou sobre as linhas marcadas.
  comandos: z.optional(z.array(Comando)),
  // A ordem em que as linhas vieram, como foi pedida; sem ela, a ordem é a da tela.
  ordem: z.optional(z.string()),
  // A escolha desta conta nesta lista. Sem ela, vale o padrão da tela. As colunas e as
  // células acima continuam na ordem da tela; a escondida continua aqui para voltar.
  arranjo: z.optional(Arranjo),
  // A lista só consulta com filtro. Sem ele, as linhas vêm vazias e o vazio é sempre o mesmo.
  pedeFiltro: z.optional(z.boolean()),
  // O banco interrompeu a consulta que passou do tempo limite da tela. As linhas vêm vazias.
  tempoEsgotado: z.optional(z.boolean()),
});
export type Lista = z.infer<typeof Lista>;

// Uma lista de outra tela presa ao registro (Contatos do cliente). A rota responde como uma
// tela inteira (lista, form/, comando/...), já recortada pelo registro.
export const FilhaDoRegistro = z.object({
  id: z.string(),
  rotulo: z.string(),
  rota: z.string(),
  habilitada: z.boolean(),
  edicao: z.enum(["janela", "aoLado"]),
});

export const Formulario = z.object({
  // Vazia na inclusão.
  chave: z.string(),
  campos: z.array(CampoDoFormulario),
  gravar: Permissao,
  // Sem seções, os campos vão na ordem em que vieram.
  secoes: z.optional(z.array(Secao)),
  cabecalho: z.optional(Cabecalho),
  comandos: z.optional(z.array(Comando)),
  // Listas de outra tela presas a este registro (Contatos do cliente). A rota responde como uma
  // tela inteira (lista, form/, comando/...), já recortada pelo registro. Na inclusão vêm
  // desabilitadas e sem rota: só existem depois de gravar. edicao: 'janela' abre o registro filho
  // numa janela; 'aoLado' põe o formulário ao lado da lista e o esvazia depois de gravar (itens).
  filhas: z.optional(z.array(FilhaDoRegistro)),
});
export type Formulario = z.infer<typeof Formulario>;

// O que o inspetor da bancada mostra da linha focada (GET inspetor/{chave}/, ADR 0049): o
// cabeçalho da tela e as listas filhas com a quantidade de linhas. As células da linha a lista
// já tem; isto é o que só o servidor sabe.
// Uma seção do inspetor do modelo F (ADR 0052): título em maiúsculas e linhas rótulo/valor, com o
// valor à direita. tom pinta o valor; destaque é a linha de total (Saldo), maior e com fio acima.
export const SecaoDoInspetor = z.object({
  titulo: z.string(),
  linhas: z.array(
    z.object({
      rotulo: z.string(),
      valor: z.string(),
      tom: z.optional(z.enum(["sucesso", "perigo", "atencao", "info", "neutro"])),
      destaque: z.optional(z.boolean()),
    }),
  ),
});
export type SecaoDoInspetor = z.infer<typeof SecaoDoInspetor>;

export const Inspetor = z.object({
  chave: z.string(),
  cabecalho: z.optional(Cabecalho),
  // Quando a tela manda as seções, elas tomam o lugar das células da linha.
  secoes: z.optional(z.array(SecaoDoInspetor)),
  // As tabelas do painel inferior (MOVIMENTOS, SIMULAÇÃO): só leitura, uma aba cada, antes das filhas.
  tabelas: z.optional(
    z.array(
      z.object({
        id: z.string(),
        titulo: z.string(),
        colunas: z.array(z.object({ rotulo: z.string(), numero: z.optional(z.boolean()) })),
        linhas: z.array(z.array(z.string())),
        // A coluna cujo valor pinta a linha (a operação do histórico: E entrada, S saída).
        tons: z.optional(
          z.object({
            coluna: z.number(),
            valores: z.record(z.string(), z.enum(["sucesso", "perigo", "atencao", "info", "neutro"])),
          }),
        ),
      }),
    ),
  ),
  // As fotos do registro (o produto): a primeira aparece grande no topo do inspetor.
  // id: a foto guardada no bucket do ERP, que a pessoa pode remover; sem id, a do legado.
  imagens: z.optional(z.array(z.object({ id: z.optional(z.string()), url: z.string(), titulo: z.string() }))),
  // O envio de fotos pela ficha: os comandos e se a pessoa pode (motivo quando não pode).
  fotos: z.optional(
    z.object({ enviar: z.string(), remover: z.string(), permitido: z.boolean(), motivo: z.optional(z.string()) }),
  ),
  filhas: z.optional(z.array(z.extend(FilhaDoRegistro, { total: z.optional(z.number()) }))),
});
export type Inspetor = z.infer<typeof Inspetor>;

export const Gravacao = z.union([
  // atualizarPai: gravou ou excluiu numa lista filha, e o pai mudou com isso (os totais do
  // pedido): a ficha do pai se recarrega.
  // arquivo: o comando gerou um arquivo (PDF, planilha). A rota o entrega uma vez só: o PDF abre
  // numa aba do navegador, o resto baixa (o servidor diz qual pelo Content-Disposition).
  z.object({
    ok: z.literal(true),
    chave: z.string(),
    atualizarPai: z.optional(z.boolean()),
    arquivo: z.optional(z.object({ nome: z.string(), rota: z.string() })),
    // abrir: o comando criou um registro de outra tela (a OC gerada pela cotação) e ele abre na ficha dela.
    abrir: z.optional(z.object({ chave: z.string(), titulo: z.string(), rota: z.string() })),
    // continuar: o comando segue no navegador (livres/registro.ts, CONTINUACOES), com estas chaves.
    continuar: z.optional(z.object({ nome: z.string(), chaves: z.array(z.string()) })),
    // mensagem: o que o comando fez (o resumo da importação); a janela mostra antes de fechar.
    mensagem: z.optional(z.string()),
  }),
  // erros: uma mensagem por campo, pelo id. geral: o que não é de um campo só. confirmar: o
  // servidor conferiu e pergunta antes de gravar; quem confirma envia de novo com confirmado=S.
  z.object({
    ok: z.literal(false),
    erros: z.optional(z.record(z.string(), z.string())),
    geral: z.optional(z.string()),
    confirmar: z.optional(z.string()),
    // Na importação: um erro por linha do arquivo, para a janela listar e a pessoa copiar.
    linhas: z.optional(z.array(z.object({ linha: z.number(), mensagem: z.string() }))),
  }),
]);
export type Gravacao = z.infer<typeof Gravacao>;

// A célula gravada sem ler a lista de novo: o texto novo dela, ou o motivo da recusa.
export const CelulaGravada = z.union([
  z.object({ ok: z.literal(true), chave: z.string(), celula: z.string() }),
  z.object({ ok: z.literal(false), erro: z.string() }),
]);
export type CelulaGravada = z.infer<typeof CelulaGravada>;

// O que o servidor diz de um valor conferido. Com registro, o valor já é de outro cadastro,
// e a ação é o que a tela oferece: sem comando, abrir esse cadastro; com comando, pedir o
// comando para ele.
export const Conferencia = z.object({
  tom: z.enum(["ok", "erro", "atencao"]),
  mensagem: z.optional(z.string()),
  registro: z.optional(z.object({ chave: z.string(), titulo: z.string() })),
  acao: z.optional(z.object({ comando: z.optional(z.string()), rotulo: z.string() })),
});
export type Conferencia = z.infer<typeof Conferencia>;

// O que o servidor calculou ao sair de um campo: valores a trocar, pelo id, e um aviso.
export const Calculo = z.object({
  valores: z.record(z.string(), z.string()),
  aviso: z.optional(z.string()),
});
export type Calculo = z.infer<typeof Calculo>;

export const Opcoes = z.object({ opcoes: z.array(Opcao) });

export type ValoresDoFiltro = Record<string, string>;

export type Fonte = {
  // O que distingue esta tela das outras: a rota dela. É a chave do que fica guardado.
  id: string;
  // aba: a lista de uma aba ao lado da principal; vazia, a principal.
  // ordem: a coluna pela qual ordenar ("-id" é decrescente). Vazia, esta leitura pede a
  // ordem da tela. Sem ela, vale o arranjo.
  // tamanho: as linhas que cabem na grade da tela; sem ele, o padrão do servidor (20).
  lista(filtro: ValoresDoFiltro, pagina: number, aba?: string, ordem?: string, tamanho?: number): Promise<Lista>;
  // A fonte atende o tamanho: a lista mede a altura da grade e pede as linhas que cabem.
  ajustaTamanho?: boolean;
  // A URL da lista inteira em csv ou pdf, com o filtro e a ordem deste pedido. A aba vazia é a
  // principal. A lista filha usa a rota dela. Sem isto, a barra não oferece a exportação.
  exportar?(formato: "csv" | "pdf", filtro: ValoresDoFiltro, aba?: string, ordem?: string): string;
  // Grava o arranjo inteiro desta conta, ou apaga quando restaurar. A conta é a da sessão.
  gravarArranjo?(aba: string, arranjo: Arranjo | { restaurar: true }): Promise<GravacaoDoArranjo>;
  formulario(chave: string): Promise<Formulario>;
  gravar(chave: string, dados: FormData): Promise<Gravacao>;
  // As opções de um campo para o valor do campo de que ele depende.
  opcoes?(campo: string, valor: string): Promise<Opcao[]>;
  conferir?(consulta: string, dados: Record<string, string>): Promise<Conferencia>;
  // Uma pergunta da tela (GET consulta/{nome}/), com o formato da resposta dito por quem pergunta:
  // a tela livre declara os dela.
  consultar?<T>(nome: string, dados: Record<string, string>, esquema: z.ZodMiniType<T>): Promise<T>;
  // campo: de onde a pessoa saiu; valores: o formulário como está; chave: vazia na inclusão.
  calcular?(campo: string, valores: Record<string, string>, chave: string): Promise<Calculo>;
  // chaves: as linhas marcadas, no comando da lista; dados.aba diz de que aba ele é. O valor
  // File é o campo arquivo do comando: o envio vai em multipart/form-data, com o nome do arquivo.
  comando?(nome: string, chave: string, dados?: Record<string, string | File>, chaves?: string[]): Promise<Gravacao>;
  // A fonte de outra rota servida por este mesmo lugar (a lista filha da ficha).
  daRota?(rota: string): Fonte;
  // Liga (S) ou desliga (N) a caixa da coluna de marcação na linha {chave}.
  marcar?(chave: string, valor: "S" | "N"): Promise<CelulaGravada>;
  // Grava uma célula editável da linha {chave}; campo é o id da coluna. Sem isto, a célula não se edita.
  celula?(chave: string, campo: string, valor: string, aba?: string): Promise<CelulaGravada>;
  // O inspetor da bancada para o registro {chave} da lista {aba} (ADR 0049).
  inspetor?(chave: string, aba?: string): Promise<Inspetor>;
};

// Onde o que está guardado de uma tela mora (react-query). Gravar um registro invalida a
// lista da mesma fonte, em qualquer aba em que ela esteja aberta.
export const GUARDADO = {
  lista: (fonte: Fonte) => [fonte.id, "lista"] as const,
  formulario: (fonte: Fonte, chave: string) => [fonte.id, "formulario", chave] as const,
  inspetor: (fonte: Fonte, aba: string, chave: string) => [fonte.id, "inspetor", aba, chave] as const,
};

export function mensagemDe(erro: unknown): string {
  return erro instanceof Error ? erro.message : String(erro);
}
