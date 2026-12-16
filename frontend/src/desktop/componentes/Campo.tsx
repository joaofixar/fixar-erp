// O campo de formulário: rótulo em cima, controle, e o erro embaixo, no próprio campo.
// O erro diz o que corrigir; o que foi digitado fica.
//
//   <Campo rotulo="Nome" nome="D073_Nome" erro={erros.D073_Nome} obrigatorio>
//     <Entrada defaultValue={valor} />
//   </Campo>
import { Field, FieldDescription, FieldError, FieldLabel } from "@ui-sdk/react/field";
import { Input } from "@ui-sdk/react/input";
import { Textarea } from "@ui-sdk/react/textarea";
import type { MaskitoOptions } from "@maskito/core";
import { useMaskito } from "@maskito/react";
import type * as React from "react";
import { CONTROLE, CONTROLE_SEM_ALTURA, cx } from "../classes";
import { comMascara, EXEMPLOS, MASCARAS, type Mascara } from "../mascaras";

type CampoProps = {
  rotulo: string;
  nome: string;
  // Erro que o servidor devolveu para este campo.
  erro?: string;
  descricao?: string;
  // Marca o rótulo mesmo quando o controle não barra o envio (quem confere é o servidor).
  obrigatorio?: boolean;
  // O que vem depois do erro: um aviso sobre o valor e a ação que ele oferece.
  complemento?: React.ReactNode;
  desabilitado?: boolean;
  // O rótulo ao lado do controle, alinhado à direita (o formulário compacto do modelo F, ADR 0052).
  aoLado?: boolean;
  // Com aoLado: o rótulo do tamanho do texto, colado no campo, em vez da coluna de 7,5rem
  // alinhada à direita (para uma linha de poucos campos no topo de uma janela).
  rotuloJunto?: boolean;
  className?: string;
  children: React.ReactNode;
};

export function Campo({ rotulo, nome, erro, descricao, obrigatorio, complemento, desabilitado, aoLado = false, rotuloJunto = false, className, children }: CampoProps) {
  return (
    <Field
      name={nome}
      disabled={desabilitado}
      invalid={erro ? true : undefined}
      className={cx(
        aoLado ? cx("tw:grid tw:min-w-0 tw:items-center", rotuloJunto ? "tw:grid-cols-[auto_minmax(0,1fr)]" : "tw:grid-cols-[7.5rem_minmax(0,1fr)]", " tw:gap-x-2 tw:gap-y-0.5 tw:*:not-first:col-start-2") : "tw:flex tw:min-w-0 tw:flex-col tw:gap-0.5",
        className,
      )}
    >
      <FieldLabel className={cx("tw:font-medium tw:text-muted tw:data-invalid:text-danger", aoLado ? cx("tw:truncate", !rotuloJunto && "tw:text-right") : "tw:text-cromado-rotulo")}>
        {rotulo}
        <span aria-hidden="true" className={cx("tw:text-danger", !obrigatorio && "tw:hidden tw:in-data-required:inline")}>
          {" *"}
        </span>
      </FieldLabel>
      {children}
      {descricao && <FieldDescription className="tw:text-cromado-rotulo tw:text-muted">{descricao}</FieldDescription>}
      <FieldError match="valueMissing" className="tw:text-cromado-rotulo tw:text-danger">
        Preencha este campo.
      </FieldError>
      {erro && (
        <FieldError match className="tw:text-cromado-rotulo tw:text-danger">
          {erro}
        </FieldError>
      )}
      {complemento}
    </Field>
  );
}

type EntradaProps = Omit<React.ComponentProps<typeof Input>, "className" | "defaultValue" | "ref"> & {
  defaultValue?: string;
  // Número alinha à direita, com as casas alinhadas.
  numero?: boolean;
  // O formato do dado (mascaras.ts): o campo põe a pontuação e mostra o exemplo vazio.
  mascara?: Mascara;
  // Formato que depende do campo, como as casas de um valor (mascaraDeValor).
  formato?: MaskitoOptions;
  className?: string;
};

export function Entrada({ numero, mascara, formato, defaultValue, placeholder, className, ...resto }: EntradaProps) {
  const comFormato = useMaskito({ options: mascara ? MASCARAS[mascara] : (formato ?? null) });
  return (
    <Input
      autoComplete="off"
      inputMode={numero ? "decimal" : mascara && mascara !== "cnpj" ? "numeric" : undefined}
      {...resto}
      ref={comFormato}
      defaultValue={mascara && defaultValue ? comMascara(defaultValue, mascara) : defaultValue}
      placeholder={placeholder ?? (mascara ? EXEMPLOS[mascara] || undefined : undefined)}
      className={cx(CONTROLE, numero && "tw:text-right tw:tabular-nums", mascara && "tw:tabular-nums", className)}
    />
  );
}

type AreaProps = Omit<React.ComponentProps<typeof Textarea>, "className"> & { className?: string };

export function AreaDeTexto({ className, ...resto }: AreaProps) {
  return <Textarea rows={3} {...resto} className={cx(CONTROLE_SEM_ALTURA, "tw:resize-y tw:py-1", className)} />;
}
