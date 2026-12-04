// Páginas da grade: anterior, os números e próxima.
import {
  Pagination,
  PaginationEllipsis,
  PaginationItem,
  PaginationLink,
  PaginationList,
  PaginationNext,
  PaginationPrevious,
} from "@ui-sdk/react/pagination";

const ITEM =
  "tw:inline-flex tw:h-campo tw:min-w-(--fx-campo) tw:items-center tw:justify-center tw:rounded-md tw:border tw:border-transparent tw:px-1.5 " +
  "tw:text-passo tw:tabular-nums tw:text-ink tw:outline-none tw:hover:bg-hover tw:focus-visible:border-accent tw:focus-visible:shadow-foco " +
  "tw:data-current:border-line-strong tw:data-current:bg-paper tw:data-current:font-semibold tw:data-disabled:opacity-55";

type Props = {
  total: number;
  porPagina: number;
  pagina: number;
  aoMudar: (pagina: number) => void;
};

export function Paginacao({ total, porPagina, pagina, aoMudar }: Props) {
  return (
    <Pagination aria-label="Páginas" total={total} pageSize={porPagina} page={pagina} onPageChange={aoMudar}>
      <PaginationList className="tw:flex tw:items-center tw:gap-0.5">
        {({ items }) => (
          <>
            <PaginationItem>
              <PaginationPrevious className={ITEM}>Anterior</PaginationPrevious>
            </PaginationItem>
            {items.map((item) => (
              <PaginationItem key={item}>
                {typeof item === "number" ? (
                  <PaginationLink page={item} className={ITEM} />
                ) : (
                  <PaginationEllipsis className="tw:px-1 tw:text-muted" />
                )}
              </PaginationItem>
            ))}
            <PaginationItem>
              <PaginationNext className={ITEM}>Próxima</PaginationNext>
            </PaginationItem>
          </>
        )}
      </PaginationList>
    </Pagination>
  );
}
