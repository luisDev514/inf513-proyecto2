import { Link } from 'react-router-dom';
import type { RequisitoConvocatoria } from '../types';

interface RequisitosConvocatoriaTableProps {
  requisitos: RequisitoConvocatoria[];
  idConvocatoria: number;
  puedeConsultar: boolean;
  puedeEditar: boolean;
}

const RequisitosConvocatoriaTable = ({
  requisitos,
  idConvocatoria,
  puedeConsultar,
  puedeEditar,
}: RequisitosConvocatoriaTableProps) => (
  <section className="mt-6 overflow-x-auto">
    <h2 className="mb-3 text-lg font-semibold">Requisitos definidos</h2>
    {requisitos.length === 0 ? (
      <p className="text-sm text-slate-600 dark:text-slate-300">
        Esta convocatoria todavía no tiene requisitos definidos.
      </p>
    ) : (
      <table className="w-full text-left text-sm">
        <thead>
          <tr>
            <th className="p-3">Nombre</th>
            <th className="p-3">Tipo de aplicación</th>
            <th className="p-3">Tipo de acreditación</th>
            <th className="p-3">Acciones</th>
          </tr>
        </thead>
        <tbody>
          {requisitos.map((requisito) => (
            <tr className="border-t" key={requisito.id_convocatoria_requisito}>
              <td className="p-3">{requisito.nombre ?? '—'}</td>
              <td className="p-3">{requisito.tipo_aplicacion}</td>
              <td className="p-3">{requisito.tipo_acreditacion ?? '—'}</td>
              <td className="p-3">
                <div className="flex gap-3">
                  {puedeConsultar && (
                    <Link
                      className="text-blue-700 underline"
                      to={`/convocatorias/${idConvocatoria}/requisitos/${requisito.id_convocatoria_requisito}`}
                    >
                      Consultar
                    </Link>
                  )}
                  {puedeEditar && (
                    <Link
                      className="text-blue-700 underline"
                      to={`/convocatorias/${idConvocatoria}/requisitos/${requisito.id_convocatoria_requisito}/editar`}
                    >
                      Editar
                    </Link>
                  )}
                </div>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    )}
  </section>
);

export { RequisitosConvocatoriaTable };
