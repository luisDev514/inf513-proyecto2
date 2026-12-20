import { useEffect, useState } from 'react';
import { Link, useLocation, useNavigate, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { CarreraForm } from '../components/CarreraForm';
import { editarCarrera, obtenerPermisosCarreras } from '../services/carrerasService';
import type { ValoresCarrera } from '../esquemas';
import type { Carrera } from '../types';

const EditarCarreraPage = () => {
  const { id } = useParams();
  const location = useLocation();
  const navigate = useNavigate();
  const carrera = (location.state as { carrera?: Carrera } | null)?.carrera;
  const [puedeEditar, setPuedeEditar] = useState<boolean | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);

  useEffect(() => {
    obtenerPermisosCarreras()
      .then((permisos) => setPuedeEditar(permisos.editar))
      .catch((error: unknown) => {
        setPuedeEditar(false);
        setMensaje(error instanceof Error ? error.message : 'No fue posible verificar el permiso.');
      });
  }, []);

  const guardar = async (valores: ValoresCarrera): Promise<void> => {
    if (!id) return;
    try {
      await editarCarrera(Number(id), valores);
      navigate('/carreras', { replace: true, state: { mensaje: 'Carrera actualizada.' } });
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) throw error;
      setMensaje(error instanceof Error ? error.message : 'No fue posible actualizar la carrera.');
    }
  };

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <h1 className="text-2xl font-semibold">Editar carrera</h1>
          <Link className="secondary-button" to="/carreras">
            Cancelar
          </Link>
        </header>
        {mensaje && (
          <p className="mt-4 feedback-error" role="alert">
            {mensaje}
          </p>
        )}
        {!carrera ? (
          <p className="mt-6" role="alert">
            No se recibió la carrera seleccionada. Regrese al listado y seleccione Editar
            nuevamente.
          </p>
        ) : puedeEditar === null ? (
          <p className="mt-6" role="status">
            Verificando autorización…
          </p>
        ) : puedeEditar ? (
          <CarreraForm
            modo="edit"
            codigoInicial={carrera.codigo}
            nombreInicial={carrera.nombre}
            onSubmit={guardar}
            onCancel={() => navigate('/carreras')}
          />
        ) : (
          <p className="mt-6" role="alert">
            No tiene privilegio para editar carreras.
          </p>
        )}
      </section>
    </main>
  );
};

export { EditarCarreraPage };
