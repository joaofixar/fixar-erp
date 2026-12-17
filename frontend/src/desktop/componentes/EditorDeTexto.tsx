// O editor de texto formatado (campo "html" do contrato): Tiptap por baixo, a cara da bancada por
// cima (ADR 0064). O Tiptap não traz visual: a barra é o Toolbar/Toggle do ui-sdk com os ícones
// do desktop, e o texto usa os tokens do tema. Carregado sob demanda (ControleDoCampo), para o
// editor não pesar nas telas que não o usam.
//
// O valor vai num input escondido com o id do campo: o Gravar da ficha o envia como qualquer
// outro. O servidor limpa o HTML (Formulario\Html) antes de gravar.
//
// Imagem: escolhida, colada ou arrastada, o navegador reduz (até 1200 px, PNG ou JPEG, até 1 MB)
// e manda pelo comando escondido do campo (campo.imagens); a resposta traz o endereço público,
// que entra na assinatura. Sem o comando (Base sem armazenador), o botão não aparece.
import { Popover, PopoverContent, PopoverTrigger } from "@ui-sdk/react/popover";
import { Toggle } from "@ui-sdk/react/toggle";
import { Toolbar, ToolbarButton, ToolbarSeparator } from "@ui-sdk/react/toolbar";
import Image from "@tiptap/extension-image";
import TextAlign from "@tiptap/extension-text-align";
import { Color, TextStyle } from "@tiptap/extension-text-style";
import { EditorContent, useEditor, useEditorState, type Editor } from "@tiptap/react";
import StarterKit from "@tiptap/starter-kit";
import * as React from "react";
import { cx } from "../classes";
import { Icone, type NomeDoIcone } from "../icones";
import { mensagemDe, type Fonte } from "../tela/contrato";
import { Botao } from "./Botao";
import { Entrada } from "./Campo";

type Props = {
  nome: string;
  valor: string;
  somenteLeitura?: boolean;
  // O comando que recebe a imagem; sem ele, o editor não oferece imagem.
  comandoDaImagem?: string;
  fonte?: Fonte;
  aoMudar: (valor: string) => void;
};

// Cores que o e-mail mostra igual em qualquer leitor (valor literal, nada de variável do tema).
const CORES = ["#111827", "#4b5563", "#9ca3af", "#1d4ed8", "#0e7490", "#15803d", "#b45309", "#b91c1c"];
const LADO_MAXIMO = 1200;
const TAMANHO_MAXIMO = 1024 * 1024;
const LARGURAS = [
  { rotulo: "P", largura: 120 },
  { rotulo: "M", largura: 240 },
  { rotulo: "G", largura: 400 },
];

const BOTAO =
  "tw:inline-grid tw:size-6 tw:place-items-center tw:rounded-sm tw:border tw:border-transparent tw:text-ink tw:outline-none " +
  "tw:hover:bg-hover tw:focus-visible:border-accent tw:data-pressed:bg-accent-soft tw:data-pressed:text-accent " +
  "tw:data-disabled:opacity-45";

// O texto do editor: como sai no e-mail (parágrafo sem margem grande, listas com marcador). O
// fundo é branco e o texto escuro também no tema escuro: as cores escolhidas são as do e-mail,
// que abre em fundo branco, e a pessoa vê o que o cliente vai ver.
const TEXTO =
  "tw:min-h-56 tw:max-h-[32rem] tw:resize-y tw:overflow-auto tw:rounded-b-sm tw:bg-white tw:px-2 tw:py-1.5 tw:text-passo tw:text-[#111827] tw:outline-none tw:[color-scheme:light] " +
  "tw:[&_p]:my-0 tw:[&_p]:min-h-[1.25em] tw:[&_ul]:my-1 tw:[&_ul]:list-disc tw:[&_ul]:pl-5 tw:[&_ol]:my-1 tw:[&_ol]:list-decimal tw:[&_ol]:pl-5 " +
  "tw:[&_a]:text-[#1d4ed8] tw:[&_a]:underline tw:[&_img]:inline-block tw:[&_img]:max-w-full " +
  "tw:[&_img.ProseMirror-selectednode]:outline-2 tw:[&_img.ProseMirror-selectednode]:outline-accent " +
  "tw:[&_hr]:my-2 tw:[&_hr]:border-line";

export default function EditorDeTexto({ nome, valor, somenteLeitura = false, comandoDaImagem, fonte, aoMudar }: Props) {
  const [html, setHtml] = React.useState(valor);
  const [erro, setErro] = React.useState("");
  const [enviando, setEnviando] = React.useState(false);
  const arquivo = React.useRef<HTMLInputElement>(null);
  const aceitaImagem = Boolean(comandoDaImagem && fonte?.comando) && !somenteLeitura;

  const editorRef = React.useRef<Editor | null>(null);
  const jaEscreveu = React.useRef(false);
  const enviarImagens = React.useCallback(
    async (arquivos: File[]) => {
      const editor = editorRef.current;
      if (!editor || !comandoDaImagem || !fonte?.comando) return;
      setErro("");
      setEnviando(true);
      try {
        for (const original of arquivos.filter((item) => item.type.startsWith("image/"))) {
          const { arquivo: pronto, largura } = await reduzir(original);
          const resultado = await fonte.comando(comandoDaImagem, "", { imagem: pronto });
          if (!resultado.ok || !("chave" in resultado) || !resultado.chave) {
            setErro(("erros" in resultado && resultado.erros ? Object.values(resultado.erros)[0] : undefined) ?? ("geral" in resultado ? resultado.geral : undefined) ?? "A imagem não foi enviada.");
            continue;
          }
          // Sem a pessoa ter clicado no texto, a imagem vai para o fim (o logo embaixo do nome).
          editor
            .chain()
            .focus(jaEscreveu.current ? undefined : "end")
            .setImage({ src: window.location.origin + resultado.chave, alt: "", width: Math.min(largura, 240) })
            .run();
          jaEscreveu.current = true;
        }
      } catch (falha) {
        setErro(mensagemDe(falha));
      } finally {
        setEnviando(false);
      }
    },
    [comandoDaImagem, fonte],
  );

  const editor = useEditor({
    extensions: [
      StarterKit.configure({
        heading: false,
        code: false,
        codeBlock: false,
        blockquote: false,
        link: { openOnClick: false, autolink: true, defaultProtocol: "https", protocols: ["mailto", "tel"] },
      }),
      TextStyle,
      Color,
      TextAlign.configure({ types: ["paragraph"] }),
      // Arrastar o canto redimensiona; P/M/G na barra dão as larguras de sempre.
      Image.configure({
        inline: true,
        allowBase64: false,
        resize: { enabled: true, directions: ["bottom-right", "bottom-left"], minWidth: 40, alwaysPreserveAspectRatio: true },
      }),
    ],
    content: valor,
    editable: !somenteLeitura,
    immediatelyRender: true,
    editorProps: {
      attributes: { class: TEXTO, "aria-label": "Texto formatado" },
      handlePaste: (_view, evento) => {
        const imagens = Array.from(evento.clipboardData?.files ?? []).filter((item) => item.type.startsWith("image/"));
        if (!imagens.length || !aceitaImagem) return false;
        void enviarImagens(imagens);
        return true;
      },
      handleDrop: (_view, evento) => {
        const imagens = Array.from((evento as DragEvent).dataTransfer?.files ?? []).filter((item) => item.type.startsWith("image/"));
        if (!imagens.length || !aceitaImagem) return false;
        void enviarImagens(imagens);
        return true;
      },
    },
    onFocus: () => {
      jaEscreveu.current = true;
    },
    onUpdate: ({ editor: atual }) => {
      const novo = atual.isEmpty ? "" : atual.getHTML();
      setHtml(novo);
      aoMudar(novo);
    },
  });
  editorRef.current = editor;

  return (
    <div
      data-fx-editor=""
      data-readonly={somenteLeitura ? "" : undefined}
      className={cx(
        "tw:min-w-0 tw:rounded-sm tw:border tw:border-line-strong tw:bg-paper",
        "tw:focus-within:border-accent tw:focus-within:shadow-foco tw:data-readonly:bg-readonly",
      )}
    >
      <input type="hidden" name={nome} value={html} />
      {!somenteLeitura && editor && (
        <BarraDoEditor editor={editor} aceitaImagem={aceitaImagem} enviando={enviando} escolherImagem={() => arquivo.current?.click()} />
      )}
      <EditorContent editor={editor} />
      {aceitaImagem && (
        <input
          ref={arquivo}
          type="file"
          accept="image/png,image/jpeg,image/webp,image/gif"
          hidden
          onChange={(evento) => {
            const escolhidos = Array.from(evento.currentTarget.files ?? []);
            evento.currentTarget.value = "";
            void enviarImagens(escolhidos);
          }}
        />
      )}
      {erro && (
        <div role="alert" className="tw:border-0 tw:border-t tw:border-line tw:px-2 tw:py-1 tw:text-cromado-rotulo tw:text-danger">
          {erro}
        </div>
      )}
    </div>
  );
}

function BarraDoEditor({ editor, aceitaImagem, enviando, escolherImagem }: { editor: Editor; aceitaImagem: boolean; enviando: boolean; escolherImagem: () => void }) {
  const estado = useEditorState({
    editor,
    selector: ({ editor: e }) => ({
      negrito: e.isActive("bold"),
      italico: e.isActive("italic"),
      sublinhado: e.isActive("underline"),
      link: e.isActive("link"),
      lista: e.isActive("bulletList"),
      numerada: e.isActive("orderedList"),
      esquerda: e.isActive({ textAlign: "left" }),
      centro: e.isActive({ textAlign: "center" }),
      direita: e.isActive({ textAlign: "right" }),
      imagem: e.isActive("image"),
      largura: Number(e.getAttributes("image").width) || 0,
      cor: (e.getAttributes("textStyle").color as string | undefined) ?? "",
      desfazer: e.can().undo(),
      refazer: e.can().redo(),
    }),
  });
  const cadeia = () => editor.chain().focus();

  function alternar(icone: NomeDoIcone, rotulo: string, ativo: boolean, acao: () => void) {
    return (
      <Toggle aria-label={rotulo} title={rotulo} pressed={ativo} onPressedChange={acao} className={BOTAO}>
        <Icone nome={icone} />
      </Toggle>
    );
  }

  return (
    <Toolbar
      aria-label="Formatação"
      className="tw:flex tw:flex-wrap tw:items-center tw:gap-0.5 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-header tw:px-1 tw:py-0.5"
    >
      {alternar("negrito", "Negrito (Ctrl+B)", estado.negrito, () => cadeia().toggleBold().run())}
      {alternar("italico", "Itálico (Ctrl+I)", estado.italico, () => cadeia().toggleItalic().run())}
      {alternar("sublinhado", "Sublinhado (Ctrl+U)", estado.sublinhado, () => cadeia().toggleUnderline().run())}
      <EscolhaDeCor editor={editor} atual={estado.cor} />
      <ToolbarSeparator className="tw:mx-0.5 tw:h-4 tw:w-px tw:bg-line" />
      {alternar("alinhar-esquerda", "Alinhar à esquerda", estado.esquerda, () => cadeia().setTextAlign("left").run())}
      {alternar("alinhar-centro", "Centralizar", estado.centro, () => cadeia().setTextAlign("center").run())}
      {alternar("alinhar-direita", "Alinhar à direita", estado.direita, () => cadeia().setTextAlign("right").run())}
      <ToolbarSeparator className="tw:mx-0.5 tw:h-4 tw:w-px tw:bg-line" />
      {alternar("lista", "Lista", estado.lista, () => cadeia().toggleBulletList().run())}
      {alternar("lista-numerada", "Lista numerada", estado.numerada, () => cadeia().toggleOrderedList().run())}
      <EdicaoDoLink editor={editor} ativo={estado.link} />
      {aceitaImagem && (
        <ToolbarButton type="button" aria-label="Inserir imagem" title="Inserir imagem (também dá para colar ou arrastar)" disabled={enviando} onClick={escolherImagem} className={BOTAO}>
          <Icone nome={enviando ? "carregando" : "foto"} className={enviando ? "tw:animate-spin" : undefined} />
        </ToolbarButton>
      )}
      {estado.imagem &&
        LARGURAS.map((opcao) => (
          <Toggle
            key={opcao.rotulo}
            aria-label={"Imagem com " + opcao.largura + " px"}
            title={"Imagem com " + opcao.largura + " px"}
            pressed={estado.largura === opcao.largura}
            onPressedChange={() => cadeia().updateAttributes("image", { width: opcao.largura }).run()}
            className={cx(BOTAO, "tw:text-cromado-rotulo tw:font-semibold")}
          >
            {opcao.rotulo}
          </Toggle>
        ))}
      <ToolbarSeparator className="tw:mx-0.5 tw:h-4 tw:w-px tw:bg-line" />
      <ToolbarButton type="button" aria-label="Limpar formatação" title="Limpar formatação" onClick={() => cadeia().unsetAllMarks().clearNodes().run()} className={BOTAO}>
        <Icone nome="limpar-formato" />
      </ToolbarButton>
      <ToolbarButton type="button" aria-label="Desfazer (Ctrl+Z)" title="Desfazer (Ctrl+Z)" disabled={!estado.desfazer} onClick={() => cadeia().undo().run()} className={BOTAO}>
        <Icone nome="desfazer" />
      </ToolbarButton>
      <ToolbarButton type="button" aria-label="Refazer (Ctrl+Y)" title="Refazer (Ctrl+Y)" disabled={!estado.refazer} onClick={() => cadeia().redo().run()} className={BOTAO}>
        <Icone nome="refazer" />
      </ToolbarButton>
    </Toolbar>
  );
}

const PAINEL =
  "tw:z-100000 tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-2 tw:text-cromado-rotulo tw:text-ink tw:shadow-flutuante tw:outline-none";

function EscolhaDeCor({ editor, atual }: { editor: Editor; atual: string }) {
  const [aberto, setAberto] = React.useState(false);
  return (
    <Popover open={aberto} onOpenChange={setAberto}>
      <PopoverTrigger render={<ToolbarButton type="button" aria-label="Cor do texto" title="Cor do texto" className={BOTAO} />}>
        <span className="tw:relative tw:inline-grid tw:place-items-center">
          <Icone nome="cor" />
          <span aria-hidden="true" className="tw:absolute tw:-bottom-1 tw:h-0.5 tw:w-3.5 tw:rounded-full" style={{ background: atual || "currentColor" }} />
        </span>
      </PopoverTrigger>
      <PopoverContent data-fx-react="" side="bottom" align="start" sideOffset={4} className={PAINEL}>
        <div className="tw:grid tw:grid-cols-4 tw:gap-1">
          {CORES.map((cor) => (
            <button
              key={cor}
              type="button"
              aria-label={"Cor " + cor}
              title={cor}
              onClick={() => {
                editor.chain().focus().setColor(cor).run();
                setAberto(false);
              }}
              className={cx("tw:size-6 tw:rounded-sm tw:border tw:border-line tw:outline-none tw:focus-visible:shadow-foco", atual === cor && "tw:ring-2 tw:ring-accent")}
              style={{ background: cor }}
            />
          ))}
        </div>
        <Botao
          variante="discreto"
          className="tw:mt-1.5 tw:w-full"
          onClick={() => {
            editor.chain().focus().unsetColor().run();
            setAberto(false);
          }}
        >
          Cor padrão
        </Botao>
      </PopoverContent>
    </Popover>
  );
}

function EdicaoDoLink({ editor, ativo }: { editor: Editor; ativo: boolean }) {
  const [aberto, setAberto] = React.useState(false);
  const [endereco, setEndereco] = React.useState("");
  function aplicar(evento: React.FormEvent) {
    evento.preventDefault();
    evento.stopPropagation();
    const limpo = endereco.trim();
    const cadeia = editor.chain().focus().extendMarkRange("link");
    if (!limpo) cadeia.unsetLink().run();
    else cadeia.setLink({ href: /^(https?:\/\/|mailto:|tel:)/i.test(limpo) ? limpo : limpo.includes("@") ? "mailto:" + limpo : "https://" + limpo, target: "_blank" }).run();
    setAberto(false);
  }
  return (
    <Popover
      open={aberto}
      onOpenChange={(abrir) => {
        if (abrir) setEndereco((editor.getAttributes("link").href as string | undefined) ?? "");
        setAberto(abrir);
      }}
    >
      <PopoverTrigger render={<ToolbarButton type="button" aria-label="Link" title="Link" data-pressed={ativo ? "" : undefined} className={BOTAO} />}>
        <Icone nome="link" />
      </PopoverTrigger>
      <PopoverContent data-fx-react="" side="bottom" align="start" sideOffset={4} className={cx(PAINEL, "tw:w-72")}>
        {/* Não é form: estaria dentro do form da ficha. Enter aplica. */}
        <div className="tw:flex tw:flex-col tw:gap-1.5">
          <label className="tw:font-medium tw:text-muted">Endereço do link</label>
          <Entrada
            autoFocus
            placeholder="fixar.com.br ou nome@fixar.com.br"
            defaultValue={endereco}
            onValueChange={(texto) => setEndereco(texto)}
            onKeyDown={(evento) => {
              if (evento.key === "Enter") aplicar(evento);
            }}
          />
          <div className="tw:flex tw:justify-end tw:gap-1.5">
            {ativo && (
              <Botao variante="discreto" onClick={() => { editor.chain().focus().extendMarkRange("link").unsetLink().run(); setAberto(false); }}>
                Remover
              </Botao>
            )}
            <Botao variante="primario" onClick={aplicar}>
              Aplicar
            </Botao>
          </div>
        </div>
      </PopoverContent>
    </Popover>
  );
}

// Reduz a imagem para caber na assinatura: até LADO_MAXIMO, PNG se a original tem transparência
// possível (PNG/GIF/WebP), JPEG nas fotos; se ainda passar de 1 MB, JPEG com menos qualidade.
async function reduzir(original: File): Promise<{ arquivo: File; largura: number }> {
  const bitmap = await createImageBitmap(original);
  const escala = Math.min(1, LADO_MAXIMO / Math.max(bitmap.width, bitmap.height));
  const largura = Math.max(1, Math.round(bitmap.width * escala));
  const altura = Math.max(1, Math.round(bitmap.height * escala));
  const tela = document.createElement("canvas");
  tela.width = largura;
  tela.height = altura;
  const contexto = tela.getContext("2d");
  if (!contexto) throw new Error("O navegador não conseguiu preparar a imagem.");
  const foto = original.type === "image/jpeg";
  if (foto) {
    contexto.fillStyle = "#fff";
    contexto.fillRect(0, 0, largura, altura);
  }
  contexto.drawImage(bitmap, 0, 0, largura, altura);
  bitmap.close();
  const gerar = (tipo: string, qualidade?: number) =>
    new Promise<Blob | null>((resolver) => tela.toBlob(resolver, tipo, qualidade));
  let blob = await gerar(foto ? "image/jpeg" : "image/png", foto ? 0.88 : undefined);
  for (const qualidade of [0.85, 0.7, 0.55]) {
    if (blob && blob.size <= TAMANHO_MAXIMO) break;
    contexto.globalCompositeOperation = "destination-over";
    contexto.fillStyle = "#fff";
    contexto.fillRect(0, 0, largura, altura);
    blob = await gerar("image/jpeg", qualidade);
  }
  if (!blob || blob.size > TAMANHO_MAXIMO) throw new Error("A imagem ficou maior que 1 MB mesmo reduzida.");
  const jpeg = blob.type === "image/jpeg";
  const nome = (original.name.replace(/\.[^.]+$/, "") || "imagem") + (jpeg ? ".jpg" : ".png");
  return { arquivo: new File([blob], nome, { type: blob.type }), largura };
}
