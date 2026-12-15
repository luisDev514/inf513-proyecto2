import { useEffect, useState } from 'react';
import type { UseFormSetError } from 'react-hook-form';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { DocenteForm } from '../components/DocenteForm';
import {
  consultarDocente,
  editarDocente,
  obtenerPermisosUsuarios,
  registrarDocente,
} from '../services/usuariosService';
import { ApiError } from '../../../services/api';
import type { DocenteGestionado, PermisosUsuarios, ValoresDocente } from '../types';

interface DocenteFormPageProps {
  modo: 'create' | 'edit';
}

const DocenteFormPage = ({ modo }: DocenteFormPageProps) => {
  const { id } = useParams();
  const navigate = useNavigate();
  const [permisos, setPermisos] = useState<PermisosUsuarios>();
  const [docente, setDocente] = useState<DocenteGestionado>();
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let activo = true;
    const cargar = async (): Promise<void> => {
      try {
        const actuales = await obtenerPermisosUsuarios();
        if (!activo) return;
        setPermisos(actuales);
        const permitido = modo === 'create' ? actuales.registrar : actuales.editar;
        if (permitido && modo === 'edit' && id) setDocente(await consultarDocente(Number(id)));
      } catch (cause: unknown) {
        if (activo)
          setError(cause instanceof Error ? cause.message : 'No fue posible cargar el formulario.');
      } finally {
        if (activo) setCargando(false);
      }
    };
    void cargar();
    return () => {
      activo = false;
    };
  }, [id, modo]);

  const guardar = async (
    valores: ValoresDocente,
    setErrorCampo: UseFormSetError<ValoresDocente>,
  ): Promise<boolean> => {
    try {
      if (modo === 'create') await registrarDocente(valores);
      else if (id) await editarDocente(Number(id), valores);
      else return false;
      navigate('/usuarios/docentes', {
        replace: true,
        state: {
          mensaje:
            modo === 'create'
              ? 'El docente fue registrado.'
              : 'Los datos del docente fueron actualizados.',
        },
      });
      return true;
    } catch (cause: unknown) {
      if (cause instanceof ApiError && cause.validationErrors) {
        Object.entries(cause.validationErrors).forEach(([campo, mensajes]) =>
          setErrorCampo(campo as keyof ValoresDocente, { message: mensajes[0] }),
        );
      } else {
        setError(
          cause instanceof Error ? cause.message : 'No fue posible guardar los datos del docente.',
        );
      }
      return false;
    }
  };

  const permitido = modo === 'create' ? permisos?.registrar : permisos?.editar;
  const titulo = modo === 'create' ? 'Nuevo docente' : 'Editar docente';

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex items-center justify-between gap-4">
          <h1 className="page-heading">{titulo}</h1>
          <Link className="secondary-button" to="/usuarios/docentes">
            Volver a docentes
          </Link>
        </header>
        {error && (
          <p className="mt-4 feedback-error" role="alert">
            {error}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando formulario…
          </p>
        ) : permitido && (modo === 'create' || docente) ? (
          <DocenteForm
            key={`${modo}-${docente?.id_persona ?? 'nuevo'}`}
            docente={docente}
            onGuardar={guardar}
            onCancelar={() => navigate('/usuarios/docentes')}
          />
        ) : permisos ? (
          <p className="mt-6" role="alert">
            {docente
              ? 'No tiene privilegio para modificar docentes.'
              : 'No tiene privilegio o no existe el docente solicitado.'}
          </p>
        ) : null}
      </section>
    </main>
  );
};

export { DocenteFormPage };
