import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { TurnoForm } from '../components/TurnoForm';
import type { ValoresTurno } from '../esquemas';
import {
  consultarTurno,
  editarTurno,
  listarAulasTurno,
  obtenerPermisosTurnos,
  registrarTurno,
} from '../services/turnosService';
import type { PermisosTurnos, Turno } from '../types';

interface TurnoPageProps {
  modo: 'create' | 'view' | 'edit';
}

const TurnoPage = ({ modo }: TurnoPageProps) => {
  const navigate = useNavigate();
  const { idTurno } = useParams<{ idTurno: string }>();
  const identificador = Number(idTurno);
  const [turno, setTurno] = useState<Turno | null>(null);
  const [aulas, setAulas] = useState<Awaited<ReturnType<typeof listarAulasTurno>>>([]);
  const [permisos, setPermisos] = useState<PermisosTurnos | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);

  useEffect(() => {
    const cargar = async (): Promise<void> => {
      try {
        const nuevosPermisos = await obtenerPermisosTurnos();
        setPermisos(nuevosPermisos);
        if (modo === 'create') {
          if (!nuevosPermisos.registrar) {
            setMensaje('No tiene privilegio para registrar turnos.');
            return;
          }
          setAulas(await listarAulasTurno());
          return;
        }
        if (!Number.isInteger(identificador) || identificador < 1) {
          setMensaje('El identificador de turno no es válido.');
          return;
        }
        if (!nuevosPermisos.consultar) {
          setMensaje('No tiene privilegio para consultar turnos.');
          return;
        }
        const [turnoActual, aulasDisponibles] = await Promise.all([
          consultarTurno(identificador),
          listarAulasTurno(),
        ]);
        setTurno(turnoActual);
        setAulas(aulasDisponibles);
      } catch (error: unknown) {
        setMensaje(
          error instanceof ApiError && error.status === 404
            ? 'El turno solicitado no existe.'
            : error instanceof Error
              ? error.message
              : 'No fue posible cargar el turno.',
        );
      } finally {
        setCargando(false);
      }
    };

    void cargar();
  }, [identificador, modo]);

  const guardar = async (valores: ValoresTurno): Promise<void> => {
    setMensaje(null);
    try {
      const guardado =
        modo === 'create'
          ? await registrarTurno(valores)
          : await editarTurno(identificador, valores);
      navigate(`/turnos/${guardado.id_turno}`, { replace: true });
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) {
        throw error;
      }
      setMensaje(error instanceof Error ? error.message : 'No fue posible guardar el turno.');
    }
  };

  const puedeEditar = modo === 'edit' && Boolean(permisos?.editar && turno?.editable);

  return (
    <main className="min-h-screen bg-slate-100 px-4 py-10 dark:bg-slate-950">
      <section className="mx-auto max-w-4xl rounded-3xl bg-white p-7 dark:bg-slate-900">
        <Link className="text-sm text-blue-700 underline" to="/turnos">
          Volver al catálogo
        </Link>
        <h1 className="mt-4 text-2xl font-semibold">
          {modo === 'create'
            ? 'Nuevo turno'
            : modo === 'view'
              ? 'Detalle del turno'
              : 'Editar turno'}
        </h1>
        {mensaje && (
          <p className="mt-4 text-sm text-rose-700" role="alert">
            {mensaje}
          </p>
        )}
        {modo === 'edit' && turno && !turno.editable && (
          <p className="mt-4 rounded-lg bg-amber-100 p-3 text-sm text-amber-900" role="status">
            El turno ya está asociado a una oferta y no se puede modificar.
          </p>
        )}
        {modo === 'edit' && turno && turno.editable && !permisos?.editar && (
          <p className="mt-4 text-sm text-rose-700" role="alert">
            No tiene privilegio para editar turnos.
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando turno…
          </p>
        ) : (modo === 'create' && permisos?.registrar) || turno ? (
          <TurnoForm
            modo={modo}
            turno={turno}
            aulas={aulas}
            puedeEditar={puedeEditar}
            onSubmit={modo === 'create' || puedeEditar ? guardar : undefined}
          />
        ) : null}
        {modo === 'view' && turno && permisos?.editar && turno.editable && (
          <Link
            className="mt-5 inline-block text-blue-700 underline"
            to={`/turnos/${turno.id_turno}/editar`}
          >
            Editar turno
          </Link>
        )}
      </section>
    </main>
  );
};

export { TurnoPage };
