import type { Carrera } from '../types';

interface CarrerasTableProps {
  carreras: Carrera[];
  pagina: number;
  ultimaPagina: number;
  puedeEditar: boolean;
  onEditar: (carrera: Carrera) => void;
  onCambiarPagina: (pagina: number) => void;
}

const CarrerasTable = ({
  carreras,
  pagina,
  ultimaPagina,
  puedeEditar,
  onEditar,
  onCambiarPagina,
}: CarrerasTableProps) => (
  <section className="mt-6">
    <h2 className="mb-3 text-lg font-semibold">Carreras registradas</h2>
    {carreras.length === 0 ? (
      <p className="text-sm text-slate-600">No hay carreras registradas.</p>
    ) : (
      <ul className="divide-y divide-slate-200 dark:divide-slate-700">
        {carreras.map((carrera) => (
          <li className="flex items-center justify-between py-4" key={carrera.id_carrera}>
            <span>{carrera.nombre}</span>
            {puedeEditar && (
              <button
                className="text-blue-700 underline"
                onClick={() => onEditar(carrera)}
                type="button"
              >
                Editar
              </button>
            )}
          </li>
        ))}
      </ul>
    )}
    <div className="mt-4 flex items-center gap-3">
      <button
        className="primary-button"
        disabled={pagina <= 1}
        onClick={() => onCambiarPagina(pagina - 1)}
        type="button"
      >
        Anterior
      </button>
      <span>
        Página {pagina} de {ultimaPagina}
      </span>
      <button
        className="primary-button"
        disabled={pagina >= ultimaPagina}
        onClick={() => onCambiarPagina(pagina + 1)}
        type="button"
      >
        Siguiente
      </button>
    </div>
  </section>
);

export { CarrerasTable };
