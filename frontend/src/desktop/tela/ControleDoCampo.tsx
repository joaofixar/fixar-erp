// O controle de um campo do formulário, escolhido pelo tipo que o contrato diz. A janela e
// a ficha desenham o mesmo campo do mesmo jeito.
import * as React from "react";
import { AreaDeTexto, Entrada } from "../componentes/Campo";
import { Data } from "../componentes/Data";
import { Escolha } from "../componentes/Escolha";
import { Procura } from "../componentes/Procura";
import { mascaraDeValor, type Mascara } from "../mascaras";
import { CampoDeBusca } from "./CampoDeBusca";
import type { CampoDoFormulario, Fonte, Opcao, TipoDeCampo } from "./contrato";

const MASCARA_DO_TIPO: Partial<Record<TipoDeCampo, Mascara>> = {
  cep: "cep",
  cnpj: "cnpj",
  cpf: "cpf",
  telefone: "telefone",
  dataHora: "dataHora",
  tempo: "tempo",
  inteiro: "inteiro",
};

// O editor de texto formatado só carrega quando a tela tem um campo html (ADR 0064).
const EditorDeTexto = React.lazy(() => import("../componentes/EditorDeTexto"));

// Acima disto a lista não cabe na tela de uma vez: a pessoa procura digitando.
const LISTA_LONGA = 30;

type Props = {
  campo: CampoDoFormulario;
  // As opções em vigor, quando não são as que vieram com o campo (campo que depende de outro).
  opcoes?: Opcao[];
  // O formulário não barra o envio: quem diz o que falta é o servidor, no campo.
  exigir?: boolean;
  placeholder?: string;
  // A fonte desta tela: a lupa abre a lista de busca.rota por ela.
  fonte?: Fonte;
  aoMudar: (valor: string) => void;
  aoSair?: (valor: string) => void;
};

// A dica do campo; no segredo de um registro gravado, avisa que em branco fica o que está. O
// segredo obrigatório não leva o aviso: em branco, o servidor recusa (a troca de senha, por exemplo).
export function dicaDoCampo(campo: CampoDoFormulario, alteracao: boolean): string | undefined {
  if (!campo.segredo || !alteracao || campo.obrigatorio) return campo.descricao;
  return [campo.descricao, "Em branco, mantém o gravado."].filter(Boolean).join(" ");
}

export function ControleDoCampo({ campo, opcoes = campo.opcoes ?? [], exigir = true, placeholder, fonte, aoMudar, aoSair }: Props) {
  const obrigatorio = exigir && campo.obrigatorio;
  if (campo.tipo === "busca" && (campo.busca || fonte)) {
    return (
      <CampoDeBusca
        nome={campo.id}
        valor={campo.valor}
        texto={campo.texto}
        rota={campo.busca?.rota ?? ""}
        rotulo={campo.rotulo}
        somenteLeitura={campo.somenteLeitura}
        fonte={fonte}
        aoMudar={aoMudar}
      />
    );
  }
  if (campo.tipo === "escolha") {
    const Lista = campo.dependeDe || opcoes.length > LISTA_LONGA ? Procura : Escolha;
    return (
      <Lista
        opcoes={opcoes}
        defaultValue={campo.valor}
        required={obrigatorio}
        readOnly={campo.somenteLeitura}
        placeholder={placeholder}
        aoMudar={aoMudar}
      />
    );
  }
  if (campo.tipo === "data") {
    return (
      <Data
        valor={campo.valor}
        required={obrigatorio}
        readOnly={campo.somenteLeitura}
        aoMudar={aoMudar}
        aoSair={aoSair}
      />
    );
  }
  if (campo.tipo === "html") {
    return (
      <React.Suspense fallback={<AreaDeTexto defaultValue="" readOnly aria-busy="true" placeholder="Carregando o editor…" />}>
        <EditorDeTexto
          nome={campo.id}
          valor={campo.valor}
          somenteLeitura={campo.somenteLeitura}
          comandoDaImagem={campo.imagens}
          fonte={fonte}
          aoMudar={aoMudar}
        />
      </React.Suspense>
    );
  }
  if (campo.tipo === "arquivo") {
    // Só nos comandos: a janela manda o File em multipart, com o id do campo (http.ts).
    return (
      <Entrada
        type="file"
        required={obrigatorio}
        disabled={campo.somenteLeitura}
        className="tw:cursor-pointer tw:py-0.5 tw:file:mr-2 tw:file:cursor-pointer tw:file:border-0 tw:file:bg-transparent tw:file:font-medium tw:file:text-current"
        onValueChange={(valor) => aoMudar(valor)}
      />
    );
  }
  if (campo.tipo === "area") {
    return (
      <AreaDeTexto
        defaultValue={campo.valor}
        required={obrigatorio}
        readOnly={campo.somenteLeitura}
        maxLength={campo.maximo}
        className={campo.maiusculas ? "tw:uppercase" : undefined}
        onValueChange={(valor) => aoMudar(valor)}
      />
    );
  }
  return (
    <Entrada
      // O segredo não vai para o preenchimento automático do navegador.
      type={campo.segredo ? "password" : undefined}
      autoComplete={campo.segredo ? "new-password" : "off"}
      defaultValue={campo.valor}
      numero={campo.tipo === "numero" || campo.tipo === "valor"}
      mascara={MASCARA_DO_TIPO[campo.tipo]}
      formato={campo.tipo === "valor" ? mascaraDeValor(campo.casas ?? 2) : undefined}
      placeholder={placeholder ?? (campo.tipo === "valor" ? "0," + "0".repeat(campo.casas ?? 2) : undefined)}
      required={obrigatorio}
      readOnly={campo.somenteLeitura}
      maxLength={campo.maximo}
      className={campo.maiusculas ? "tw:uppercase" : undefined}
      onValueChange={(valor) => aoMudar(valor)}
      onBlur={aoSair && ((evento) => aoSair(evento.currentTarget.value))}
    />
  );
}
