import type { UsuarioGestionado } from '../types';

interface UsuariosTableProps {
  usuarios: UsuarioGestionado[];
  puedeConsultar: boolean;
  puedeValidar: boolean;
  onConsultar: (id: string) => void;
  onDecidir: (id: string, decision: 'Habilitado' | 'Descartado') => void;
}

const UsuariosTable = ({
  usuarios,
  puedeConsultar,
  puedeValidar,
  onConsultar,
  onDecidir,
}: UsuariosTableProps) => (
  <div className="mt-6 overflow-x-auto">
    <table className="data-table">
      <thead>
        <tr>
          <th className="p-3">Persona</th>
          <th className="p-3">Usuario</th>
          <th className="p-3">Rol</th>
          <th className="p-3">Estado</th>
          <th className="p-3">Acciones</th>
        </tr>
      </thead>
      <tbody>
        {usuarios.map((usuario) => (
          <tr className="border-t border-line-default" key={usuario.id}>
            <td className="p-3">
              {usuario.persona.nombres} {usuario.persona.apellidos}
            </td>
            <td className="p-3">{usuario.nombre_usuario}</td>
            <td className="p-3">{usuario.rol}</td>
            <td className="p-3">{usuario.estado}</td>
            <td className="p-3">
              <div className="flex flex-wrap items-center gap-2">
                {puedeConsultar && (
                  <button
                    className="text-link"
                    onClick={() => onConsultar(usuario.id)}
                    type="button"
                  >
                    Detalle
                  </button>
                )}
                {puedeValidar && usuario.rol === 'Postulante' && usuario.estado === 'Pendiente' && (
                  <>
                    <button
                      className="primary-button"
                      onClick={() => onDecidir(usuario.id, 'Habilitado')}
                      type="button"
                    >
                      Habilitar
                    </button>
                    <button
                      className="secondary-button"
                      onClick={() => onDecidir(usuario.id, 'Descartado')}
                      type="button"
                    >
                      Descartar
                    </button>
                  </>
                )}
              </div>
            </td>
          </tr>
        ))}
      </tbody>
    </table>
    {usuarios.length === 0 && <p className="mt-4 text-sm">No hay usuarios para mostrar.</p>}
  </div>
);

export { UsuariosTable };
