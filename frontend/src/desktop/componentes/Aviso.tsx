// Mensagem dentro da tela. A cor diz o que ela é: erro, atenção, sucesso ou informação.
import type * as React from "react";
import { cx } from "../classes";
import { Icone } from "../icones";

export type TomDoAviso = "erro" | "atencao" | "sucesso" | "info";

const TONS: Record<TomDoAviso, string> = {
  erro: "tw:border-danger-line tw:bg-danger-soft tw:text-danger",
  atencao: "tw:border-line tw:bg-header tw:text-atencao",
  sucesso: "tw:border-success-line tw:bg-success-soft tw:text-success",
  info: "tw:border-line tw:bg-accent-soft tw:text-accent",
};

export function Aviso({ tom = "info", children }: { tom?: TomDoAviso; children: React.ReactNode }) {
  return (
    <div
      role={tom === "erro" ? "alert" : "status"}
      data-tom={tom}
      className={cx("tw:flex tw:items-start tw:gap-2 tw:rounded-md tw:border tw:px-2.5 tw:py-1.5 tw:text-passo", TONS[tom])}
    >
      <Icone nome={tom} className="tw:mt-[0.15em]" />
      <div className="tw:min-w-0 tw:flex-1">{children}</div>
    </div>
  );
}
