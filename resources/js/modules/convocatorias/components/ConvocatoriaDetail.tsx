import { Link } from 'react-router-dom';
import type { Convocatoria } from '../types';

interface ConvocatoriaDetailProps {
  convocatoria: Convocatoria;
}

const ConvocatoriaDetail = ({ convocatoria }: ConvocatoriaDetailProps) => (
  <aside className="mt-5 rounded-xl bg-slate-100 p-4" aria-live="polite">
    Convocatoria {convocatoria.numero}/{convocatoria.gestion}; estado:{' '}
    {convocatoria.estado ?? 'sin definir'}
    <Link
      className="ml-4 text-blue-700 underline"
      to={`/convocatorias/${convocatoria.id_convocatoria}/ofertas`}
    >
      Gestionar ofertas
    </Link>
  </aside>
);

export { ConvocatoriaDetail };
