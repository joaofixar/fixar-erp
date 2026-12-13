// A edição de um registro, sem o desenho: ler, gravar, o erro no campo, a alteração não
// gravada e o que o hóspede precisa saber. A Ficha e os desenhos livres de um registro (a
// janela do usuário) usam o mesmo ciclo; só o desenho muda.
//
// Quem diz o que está errado é o servidor, no campo: o foco vai para o primeiro campo errado,
// na ordem em que o desenho os mostra. O que foi digitado fica. Depois de gravar o registro
// continua aberto, com o que o servidor guardou.
import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import { GUARDADO, mensagemDe, type Fonte } from "./contrato";
import type { Hospede } from "./hospede";

// A lupa entra: a chave mora num input oculto e o foco é o botão.
export const EDITAVEL =
  "input:not([type='hidden']):not([readonly]):not([disabled]), textarea:not([readonly]), [data-slot='select-trigger']:not([data-readonly]), [data-fx-lupa]";

function hora(): string {
  return new Date().toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" });
}

type Opcoes = {
  fonte: Fonte;
  // Vazia na inclusão.
  chave: string;
  hospede?: Hospede;
  // Aberto numa aba ou numa janela, o registro toma o foco. Dentro de outra página, não.
  tomarFoco?: boolean;
  // Os campos na ordem em que o desenho os mostra: o foco vai para o primeiro com erro.
  ordem: () => string[];
  // O primeiro campo com erro, antes de o foco ir para ele: a Ficha abre a seção dele.
  aoPrimeiroErro?: (id: string) => void;
};

export function useEdicao({ fonte, chave: chaveInicial, hospede, tomarFoco = true, ordem, aoPrimeiroErro }: Opcoes) {
  const formulario = React.useRef<HTMLFormElement>(null);
  const idDoFormulario = React.useId();
  const guardado = useQueryClient();

  const [chave, setChave] = React.useState(chaveInicial);
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [geral, setGeral] = React.useState("");
  const [situacao, setSituacao] = React.useState("");
  const [suja, setSuja] = React.useState(false);
  const [perguntando, setPerguntando] = React.useState(false);
  // O campo que recebe o foco quando a página se acertar: depois de ler, e depois de um erro.
  const focoPendente = React.useRef<string | null>(tomarFoco ? "" : null);
  const [focos, setFocos] = React.useState(0);

  const consulta = useQuery({
    queryKey: GUARDADO.formulario(fonte, chave),
    queryFn: () => fonte.formulario(chave),
    // O registro só é lido de novo quando grava ou troca: nada some debaixo de quem edita.
    staleTime: Infinity,
    gcTime: 0,
    placeholderData: keepPreviousData,
  });
  const gravacao = useMutation({ mutationFn: (envio: FormData) => fonte.gravar(chave, envio) });
  const dados = consulta.data;
  // Enquanto o registro novo não chega fica o anterior, sem refazer os campos.
  const ultimaLeitura = React.useRef(0);
  if (!consulta.isPlaceholderData) ultimaLeitura.current = consulta.dataUpdatedAt;
  const lidoEm = ultimaLeitura.current;
  const titulo = dados?.cabecalho?.titulo ?? "";

  // O hóspede acompanha o registro: ganha o nome dele depois de incluir, e o nome novo depois
  // de alterar.
  const chaveLida = dados?.chave ?? "";
  React.useEffect(() => {
    if (chaveLida && titulo) hospede?.identificar(chaveLida, titulo);
  }, [hospede, chaveLida, titulo]);

  React.useEffect(() => {
    const pendente = focoPendente.current;
    if (pendente === null || !formulario.current) return;
    focoPendente.current = null;
    // Quem já foi para outra janela (Alterar senha) antes de a leitura chegar fica nela: o foco
    // atrás do diálogo faria o Esc seguinte fechar quem hospeda o registro.
    const dialogo = document.activeElement?.closest("[role='dialog'], [role='alertdialog']");
    if (dialogo && !dialogo.contains(formulario.current)) return;
    const campo = pendente ? formulario.current.querySelector("[data-fx-campo='" + CSS.escape(pendente) + "']") : null;
    (campo ?? formulario.current).querySelector<HTMLElement>(EDITAVEL)?.focus();
  }, [lidoEm, focos]);

  React.useEffect(
    () =>
      hospede?.aoPedirFechamento(() => {
        if (!suja) return false;
        setPerguntando(true);
        return true;
      }),
    [hospede, suja],
  );

  // Quem hospeda sabe se há o que perder aqui, sem precisar perguntar.
  React.useEffect(() => hospede?.marcarAlterada(suja), [hospede, suja]);

  function campoComFoco(): string {
    const comFoco = document.activeElement;
    return (comFoco instanceof Element && comFoco.closest("[data-fx-campo]")?.getAttribute("data-fx-campo")) || "";
  }

  async function gravar(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    if (!dados || gravacao.isPending) return;
    const comFoco = campoComFoco();
    setGeral("");
    setSituacao("");
    let resultado;
    try {
      resultado = await gravacao.mutateAsync(new FormData(evento.currentTarget));
    } catch (erro) {
      setGeral(mensagemDe(erro));
      return;
    }
    if (!resultado.ok) {
      const doCampo = resultado.erros ?? {};
      // Erro de um campo que o desenho não mostra não pode sumir: vai com o aviso geral.
      const semLugar = Object.keys(doCampo).filter(
        (id) => !formulario.current?.querySelector("[data-fx-campo='" + CSS.escape(id) + "']"),
      );
      setErros(doCampo);
      setGeral([resultado.geral, ...semLugar.map((id) => doCampo[id])].filter(Boolean).join(" "));
      const primeiro = ordem().find((id) => id in doCampo && !semLugar.includes(id));
      if (primeiro) {
        aoPrimeiroErro?.(primeiro);
        focoPendente.current = primeiro;
        setFocos((quantos) => quantos + 1);
      }
      return;
    }
    setErros({});
    setSuja(false);
    setPerguntando(false);
    setSituacao("Gravado às " + hora());
    // O foco volta para o campo em que estava. Se estava no botão, fica nele.
    focoPendente.current = comFoco || null;
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
    if (resultado.chave !== chave) setChave(resultado.chave);
    else void consulta.refetch();
  }

  function mudou(id: string) {
    setSuja(true);
    setSituacao("");
    // Quem mexe no campo já está corrigindo: o erro do servidor sai dele.
    setErros((atuais) => {
      if (!(id in atuais)) return atuais;
      const { [id]: _corrigido, ...outros } = atuais;
      return outros;
    });
  }

  // O registro que já existia ganhou o papel desta tela: a edição passa a ser a dele.
  function trocarDeRegistro(outra: string) {
    setErros({});
    setGeral("");
    setSuja(false);
    setSituacao("");
    focoPendente.current = "";
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
    setChave(outra);
  }

  function pedirFechamento() {
    if (suja) setPerguntando(true);
    else hospede?.fechar();
  }

  function continuar() {
    setPerguntando(false);
    focoPendente.current = "";
    setFocos((quantos) => quantos + 1);
  }

  return {
    formulario,
    idDoFormulario,
    consulta,
    dados,
    lidoEm,
    titulo,
    erros,
    geral,
    situacao,
    suja,
    perguntando,
    gravando: gravacao.isPending,
    gravar,
    mudou,
    trocarDeRegistro,
    pedirFechamento,
    continuar,
  };
}
