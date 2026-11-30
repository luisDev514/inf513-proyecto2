import { useCallback, useEffect, useState, type FormEvent } from 'react';
import { Link } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { listarTurnos, obtenerPermisosTurnos } from '../services/turnosService';
import type { PermisosTurnos, Turno } from '../types';
import { TurnosTable } from '../components/TurnosTable';

const TurnosPage = () => {
  const [turnos, setTurnos] = useState<Turno[]>([]);
  const [permisos, setPermisos] = useState<PermisosTurnos | null>(null);
  const [busqueda, setBusqueda] = useState('');
  const [termino, setTermino] = useState('');
  const [pagina, setPagina] = useState(1);
  const [ultimaPagina, setUltimaPagina] = useState(1);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);

  const cargar = useCallback(async (): Promise<void> => {
    setCargando(true);
    setMensaje(null);
    try {
      const nuevosPermisos = await obtenerPermisosTurnos();
      setPermisos(nuevosPermisos);
      if (!nuevosPermisos.listar) {
        setTurnos([]);
        return;
      }
      const respuesta = await listarTurnos(pagina, termino);
      setTurnos(respuesta.data);
      setUltimaPagina(respuesta.last_page);
    } catch (error: unknown) {
      setMensaje(
        error instanceof ApiError && error.status === 401
          ? 'Inicie sesión para consultar el catálogo de turnos.'
          : error instanceof Error
            ? error.message
            : 'No fue posible cargar los turnos.',
      );
    } finally {
      setCargando(false);
    }
  }, [pagina, termino]);

  useEffect(() => {
    void cargar();
  }, [cargar]);

  const buscar = (evento: FormEvent<HTMLFormElement>): void => {
    evento.preventDefault();
    setPagina(1);
    setTermino(busqueda.trim());
  };

  return (
    <main className="min-h-screen bg-slate-100 px-4 py-10 dark:bg-slate-950">
      <section className="mx-auto max-w-6xl rounded-3xl bg-white p-7 dark:bg-slate-900">
        <Link className="text-sm text-blue-700 underline" to="/">
          Volver al inicio
        </Link>
        <div className="mt-4 flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-semibold">Catálogo general de turnos</h1>
            <p className="mt-2 text-sm text-slate-600 dark:text-slate-300">
              Horarios de trabajo de cuatro horas en aulas disponibles para ofertas de Sala de
              Cómputo.
            </p>
          </div>
          {permisos?.registrar && (
            <Link className="primary-button" to="/turnos/crear">
              Nuevo turno
            </Link>
          )}
        </div>

        <form className="mt-6 flex flex-wrap gap-3" onSubmit={buscar}>
          <label className="field-label min-w-64 flex-1">
            Buscar por aula
            <input
              className="field-input"
              maxLength={100}
              onChange={(evento) => setBusqueda(evento.target.value)}
              value={busqueda}
            />
          </label>
          <button className="secondary-button self-end" type="submit">
            Buscar
          </button>
        </form>

        {mensaje && (
          <p className="mt-4 text-sm text-rose-700" role="alert">
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando turnos…
          </p>
        ) : permisos?.listar ? (
          <TurnosTable
            turnos={turnos}
            pagina={pagina}
            ultimaPagina={ultimaPagina}
            puedeConsultar={permisos.consultar}
            puedeEditar={permisos.editar}
            onCambiarPagina={setPagina}
          />
        ) : permisos ? (
          <p className="mt-6" role="alert">
            No tiene privilegio para listar turnos.
          </p>
        ) : null}
      </section>
    </main>
  );
};

export { TurnosPage };
