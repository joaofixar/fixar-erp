// O hexágono do FX ERP (o mesmo do favicon), na cor do acento. Fica na porta e no topo da bancada.
import { cx } from "../classes";

export function MarcaFx({ className, ...resto }: { className?: string } & Record<`data-${string}`, string>) {
  return (
    <svg viewBox="0 0 64 64" aria-hidden="true" className={cx("tw:shrink-0", className)} {...resto}>
      <polygon className="tw:fill-accent" points="32,0.5 59.3,16.3 59.3,47.8 32,63.5 4.7,47.8 4.7,16.3" />
      <g className="tw:fill-on-accent">
        <polygon points="14,19 30,19 30,25 21,25 21,29.5 28.5,29.5 28.5,35.5 21,35.5 21,45 14,45" />
        <polygon points="31,19 38,19 51,45 44,45" />
        <polygon points="44,19 51,19 38,45 31,45" />
      </g>
    </svg>
  );
}
