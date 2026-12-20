import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { CarreraForm } from '../components/CarreraForm';
import { obtenerPermisosCarreras, registrarCarrera } from '../services/carrerasService';
import type { ValoresCarrera } from '../esquemas';

const CrearCarreraPage = () => {
  const navegar = useNavigate();
  const [puedeRegistrar, setPuedeRegistrar] = useState<boolean | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);

  useEffect(() => {
    let vigente = true;
    obtenerPermisosCarreras()
      .then((permisos) => {
        if (vigente) setPuedeRegistrar(permisos.registrar);
      })
      .catch((error: unknown) => {
        if (vigente) {
          setPuedeRegistrar(false);
          setMensaje(
            error instanceof Error ? error.message : 'No fue posible verificar el permiso.',
          );
        }
      });

    return () => {
      vigente = false;
    };
  }, []);

  const guardar = async (valores: ValoresCarrera): Promise<void> => {
    try {
      await registrarCarrera(valores);
      navegar('/carreras', { state: { mensaje: 'Carrera registrada.' } });
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) throw error;
      setMensaje(error instanceof Error ? error.message : 'No fue posible registrar la carrera.');
    }
  };

  return (
    <main className="page-surface px-4 py-10 dark:bg-slate-950">
      <section className="mx-auto max-w-4xl rounded-3xl card-surface p-7">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h1 className="text-2xl font-semibold text-content-primary">Registrar carrera</h1>
            <p className="mt-2 text-sm text-secondary">
              Ingrese el nombre y, si corresponde, el código de la carrera.
            </p>
          </div>
          <Link className="secondary-button dark:border-slate-700" to="/carreras">
            Volver a carreras
          </Link>
        </div>
        {mensaje && (
          <p className="mt-4 feedback-error text-sm" role="alert">
            {mensaje}
          </p>
        )}
        {puedeRegistrar === null ? (
          <p className="mt-6" role="status">
            Verificando autorización…
          </p>
        ) : puedeRegistrar ? (
          <CarreraForm modo="create" onSubmit={guardar} />
        ) : (
          <p className="mt-6 feedback-error text-sm" role="alert">
            No tiene privilegio para registrar carreras.
          </p>
        )}
      </section>
    </main>
  );
};

export { CrearCarreraPage };
