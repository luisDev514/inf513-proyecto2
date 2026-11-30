interface PaginationProps {
  pagina: number;
  ultimaPagina: number;
  onCambiarPagina: (pagina: number) => void;
}

const Pagination = ({ pagina, ultimaPagina, onCambiarPagina }: PaginationProps) => (
  <nav className="pagination-controls" aria-label="Paginación">
    <button
      className="pagination-button"
      disabled={pagina <= 1}
      onClick={() => onCambiarPagina(pagina - 1)}
      type="button"
    >
      Anterior
    </button>
    <span className="text-sm text-secondary" aria-live="polite">
      Página {pagina} de {ultimaPagina}
    </span>
    <button
      className="pagination-button"
      disabled={pagina >= ultimaPagina}
      onClick={() => onCambiarPagina(pagina + 1)}
      type="button"
    >
      Siguiente
    </button>
  </nav>
);

export { Pagination };
