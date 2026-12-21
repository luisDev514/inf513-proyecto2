import type { OfertaConvocatoria } from '../types';

interface OfertasTableProps {
  ofertas: OfertaConvocatoria[];
  puedeConsultar: boolean;
  puedeEditar: boolean;
  onConsultar: (oferta: OfertaConvocatoria) => void;
  onEditar: (oferta: OfertaConvocatoria) => void;
}

const OfertasTable = ({
  ofertas,
  puedeConsultar,
  puedeEditar,
  onConsultar,
  onEditar,
}: OfertasTableProps) => (
  <section className="mt-7">
    <h2 className="text-lg font-semibold">Ofertas registradas</h2>
    {ofertas.length === 0 ? (
      <p className="mt-3 text-sm text-slate-600">Todavía no hay ofertas en esta convocatoria.</p>
    ) : (
      <div className="mt-3 overflow-x-auto">
        <table className="data-table">
          <thead>
            <tr>
              <th className="p-3">N.º</th>
              <th>Modalidad</th>
              <th>Detalle</th>
              <th>Plazas</th>
              <th className="p-3">Acciones</th>
            </tr>
          </thead>
          <tbody>
            {ofertas.map((oferta) => (
              <tr className="border-t" key={oferta.id_oferta}>
                <td>{oferta.id_oferta}</td>
                <td className="p-3">{oferta.tipo === 'Catedra' ? 'Cátedra' : 'Sala de cómputo'}</td>
                <td>
                  {oferta.tipo === 'Catedra'
                    ? `${oferta.materia?.codigo ?? ''} ${oferta.materia?.nombre ?? 'Materia sin nombre'}`.trim()
                    : (oferta.tipo_laboratorio?.nombre ?? 'Tipo de laboratorio sin nombre')}
                </td>
                <td>{oferta.cantidad_plazas}</td>
                <td>
                  <div className="flex flex-wrap gap-3">
                    {puedeConsultar && (
                      <button
                        className="text-link"
                        onClick={() => onConsultar(oferta)}
                        type="button"
                      >
                        Consultar
                      </button>
                    )}
                    {puedeEditar && (
                      <button className="text-link" onClick={() => onEditar(oferta)} type="button">
                        Editar
                      </button>
                    )}
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    )}
  </section>
);

export { OfertasTable };
