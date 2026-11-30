import { useEffect, useMemo, useState } from 'react';
import { apiClient } from '../../services/api';
import { ApiEndpoints, endpointConParametros } from '../../services/apiEndpoints';

interface Role {
  id_rol: number;
  nombre: string;
  descripcion: string | null;
}
interface Privilege {
  id_privilegio: number;
  funcionalidad: string;
  accion: string;
  efecto: string;
  asignado: boolean;
  delegable: boolean;
}
interface Matrix {
  rol: Role;
  privilegios: Privilege[];
}

const RolesPrivilegiosPage = () => {
  const [roles, setRoles] = useState<Role[]>([]);
  const [rol, setRol] = useState('');
  const [matriz, setMatriz] = useState<Matrix | null>(null);
  const [seleccion, setSeleccion] = useState<number[]>([]);
  const [error, setError] = useState('');
  const [guardando, setGuardando] = useState(false);
  const [puedeEditar, setPuedeEditar] = useState(false);

  useEffect(() => {
    void Promise.all([
      apiClient.get<{ data: Role[] }>(ApiEndpoints.ROLES),
      apiClient.get<{ data: { listar: boolean; editar: boolean } }>(ApiEndpoints.ROLES_PERMISOS),
    ])
      .then(([rolesResponse, permissionsResponse]) => {
        setRoles(rolesResponse.data.data);
        setPuedeEditar(permissionsResponse.data.data.editar);
        if (rolesResponse.data.data[0]) setRol(String(rolesResponse.data.data[0].id_rol));
      })
      .catch((cause: unknown) =>
        setError(cause instanceof Error ? cause.message : 'No fue posible consultar roles.'),
      );
  }, []);

  useEffect(() => {
    if (!rol) return;
    void apiClient
      .get<{ data: Matrix }>(endpointConParametros(ApiEndpoints.ROL_PRIVILEGIOS, { id: rol }))
      .then(({ data }) => {
        setMatriz(data.data);
        setSeleccion(data.data.privilegios.filter((p) => p.asignado).map((p) => p.id_privilegio));
      })
      .catch((cause: unknown) =>
        setError(cause instanceof Error ? cause.message : 'No fue posible consultar privilegios.'),
      );
  }, [rol]);

  const grupos = useMemo(
    () =>
      matriz?.privilegios.reduce<Record<string, Privilege[]>>((acc, privilege) => {
        (acc[privilege.funcionalidad] ??= []).push(privilege);
        return acc;
      }, {}) ?? {},
    [matriz],
  );

  const guardar = async (): Promise<void> => {
    setGuardando(true);
    setError('');
    try {
      const response = await apiClient.put<{ data: Matrix }>(
        endpointConParametros(ApiEndpoints.ROL_PRIVILEGIOS, { id: rol }),
        { privilegios: seleccion },
      );
      setMatriz(response.data.data);
      setSeleccion(
        response.data.data.privilegios.filter((p) => p.asignado).map((p) => p.id_privilegio),
      );
    } catch (cause: unknown) {
      setError(cause instanceof Error ? cause.message : 'No fue posible guardar privilegios.');
    } finally {
      setGuardando(false);
    }
  };

  return (
    <main className="page-surface">
      <section className="w-full card-surface rounded-3xl p-7">
        <header>
          <h1 className="page-heading">Roles y privilegios</h1>
          <p className="page-description">
            La matriz refleja el catálogo de funcionalidades y acciones configurado en el sistema.
          </p>
        </header>
        <div className="mt-5 max-w-xl">
          <label className="field-label" htmlFor="rol-privilegios">
            Rol
          </label>
          <select
            className="field-input"
            id="rol-privilegios"
            value={rol}
            onChange={(event) => setRol(event.target.value)}
          >
            <option value="">Seleccione un rol</option>
            {roles.map((item) => (
              <option key={item.id_rol} value={item.id_rol}>
                {item.nombre}
              </option>
            ))}
          </select>
        </div>
        {error && (
          <p className="feedback-error mt-4" role="alert">
            {error}
          </p>
        )}
        {matriz && (
          <div className="mt-6 space-y-5">
            {Object.entries(grupos).map(([funcionalidad, privilegios]) => (
              <section className="overflow-x-auto" key={funcionalidad}>
                <h2 className="mb-2 font-semibold">{funcionalidad}</h2>
                <table className="data-table">
                  <thead>
                    <tr>
                      <th>Acción</th>
                      <th>Efecto</th>
                      <th>Asignado</th>
                    </tr>
                  </thead>
                  <tbody>
                    {privilegios.map((p) => (
                      <tr key={p.id_privilegio}>
                        <td>{p.accion}</td>
                        <td>{p.efecto}</td>
                        <td>
                          <input
                            aria-label={`${funcionalidad}: ${p.accion} (${p.efecto})`}
                            checked={seleccion.includes(p.id_privilegio)}
                            disabled={!puedeEditar || (!p.asignado && !p.delegable)}
                            onChange={(event) =>
                              setSeleccion((prev) =>
                                event.target.checked
                                  ? [...prev, p.id_privilegio]
                                  : prev.filter((value) => value !== p.id_privilegio),
                              )
                            }
                            type="checkbox"
                          />
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </section>
            ))}
            {puedeEditar && (
              <button
                className="primary-button"
                disabled={guardando}
                onClick={() => void guardar()}
                type="button"
              >
                {guardando ? 'Guardando…' : 'Guardar privilegios'}
              </button>
            )}
          </div>
        )}
      </section>
    </main>
  );
};

export { RolesPrivilegiosPage };
