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
        <table className="w-full text-left text-sm">
          <thead>
            <tr>
              <th className="p-3">N.º</th>
              <th className="p-3">Modalidad</th>
              <th className="p-3">Detalle</th>
              <th className="p-3">Plazas</th>
              <th className="p-3">Acciones</th>
            </tr>
          </thead>
          <tbody>
            {ofertas.map((oferta) => (
              <tr className="border-t" key={oferta.id_oferta}>
                <td className="p-3">{oferta.id_oferta}</td>
                <td className="p-3">{oferta.tipo === 'Catedra' ? 'Cátedra' : 'Sala de cómputo'}</td>
                <td className="p-3">
                  {oferta.tipo === 'Catedra'
                    ? `${oferta.materia?.codigo ?? ''} ${oferta.materia?.nombre ?? 'Materia sin nombre'}`.trim()
                    : (oferta.tipo_laboratorio?.nombre ?? 'Tipo de laboratorio sin nombre')}
                </td>
                <td className="p-3">{oferta.cantidad_plazas}</td>
                <td className="p-3">
                  <div className="flex flex-wrap gap-3">
                    {puedeConsultar && (
                      <button
                        className="text-blue-700 underline"
                        onClick={() => onConsultar(oferta)}
                        type="button"
                      >
                        Consultar
                      </button>
                    )}
                    {puedeEditar && (
                      <button
                        className="text-blue-700 underline"
                        onClick={() => onEditar(oferta)}
                        type="button"
                      >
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
