import { useEffect, useMemo, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { OfertaForm } from '../components/OfertaForm';
import { valoresDeOferta, valoresVacios } from '../ofertaFormulario';
import type { ValoresOferta } from '../esquemasOfertas';
import {
  consultarOferta,
  editarOferta,
  obtenerCatalogosOferta,
  obtenerPermisosOfertas,
  registrarOferta,
} from '../services/ofertasService';
import type {
  CatalogosOferta,
  GuardarOfertaDatos,
  OfertaConvocatoria,
  PermisosOfertas,
} from '../types';

interface OfertaConvocatoriaFormPageProps {
  modo: 'create' | 'view' | 'edit';
}

const OfertaConvocatoriaFormPage = ({ modo }: OfertaConvocatoriaFormPageProps) => {
  const { idConvocatoria, idOferta } = useParams<{ idConvocatoria: string; idOferta?: string }>();

  return (
    <OfertaConvocatoriaFormContent
      key={`${modo}-${idConvocatoria ?? ''}-${idOferta ?? ''}`}
      idConvocatoria={idConvocatoria}
      idOferta={idOferta}
      modo={modo}
    />
  );
};

interface OfertaConvocatoriaFormContentProps extends OfertaConvocatoriaFormPageProps {
  idConvocatoria?: string;
  idOferta?: string;
}

const OfertaConvocatoriaFormContent = ({
  modo,
  idConvocatoria,
  idOferta,
}: OfertaConvocatoriaFormContentProps) => {
  const navigate = useNavigate();
  const convocatoria = Number(idConvocatoria);
  const oferta = Number(idOferta);
  const [permisos, setPermisos] = useState<PermisosOfertas | null>(null);
  const [registro, setRegistro] = useState<OfertaConvocatoria | null>(null);
  const [catalogos, setCatalogos] = useState<CatalogosOferta | null>(null);
  const [cargando, setCargando] = useState(true);
  const [enviando, setEnviando] = useState(false);
  const [mensaje, setMensaje] = useState<string | null>(null);

  useEffect(() => {
    let activo = true;
    const cargar = async (): Promise<void> => {
      if (!Number.isInteger(convocatoria) || convocatoria < 1) {
        setMensaje('El identificador de convocatoria no es válido.');
        setCargando(false);
        return;
      }
      if (modo !== 'create' && (!Number.isInteger(oferta) || oferta < 1)) {
        setMensaje('El identificador de oferta no es válido.');
        setCargando(false);
        return;
      }

      try {
        const nuevosPermisos = await obtenerPermisosOfertas(convocatoria);
        if (!activo) return;
        setPermisos(nuevosPermisos);
        const autorizado =
          modo === 'create'
            ? nuevosPermisos.registrar && nuevosPermisos.configurable
            : modo === 'edit'
              ? nuevosPermisos.editar && nuevosPermisos.configurable
              : nuevosPermisos.consultar;
        if (!autorizado) {
          setMensaje(
            modo === 'create'
              ? 'No tiene privilegio para registrar ofertas en esta convocatoria.'
              : modo === 'edit'
                ? 'No tiene privilegio para editar ofertas en esta convocatoria.'
                : 'No tiene privilegio para consultar ofertas.',
          );
          return;
        }

        if (modo === 'view') {
          const ofertaActual = await consultarOferta(convocatoria, oferta);
          if (activo) setRegistro(ofertaActual);
        } else {
          const solicitudes: [Promise<CatalogosOferta>, Promise<OfertaConvocatoria>?] = [
            obtenerCatalogosOferta(convocatoria),
          ];
          if (modo === 'edit') solicitudes.push(consultarOferta(convocatoria, oferta));
          const [opciones, ofertaActual] = await Promise.all(solicitudes);
          if (activo) {
            setCatalogos(opciones);
            setRegistro(ofertaActual ?? null);
          }
        }
      } catch (error: unknown) {
        if (!activo) return;
        setMensaje(
          error instanceof ApiError && error.status === 404
            ? 'La convocatoria u oferta solicitada no existe.'
            : error instanceof Error
              ? error.message
              : 'No fue posible cargar la oferta.',
        );
      } finally {
        if (activo) setCargando(false);
      }
    };

    void cargar();
    return () => {
      activo = false;
    };
  }, [convocatoria, modo, oferta]);

  const guardar = async (valores: ValoresOferta): Promise<void> => {
    const datos: GuardarOfertaDatos = {
      tipo: valores.tipo,
      cantidad_plazas: Number(valores.cantidad_plazas),
      ...(valores.tipo === 'Catedra'
        ? { id_materia: Number(valores.id_materia) }
        : {
            id_tipo_laboratorio: Number(valores.id_tipo_laboratorio),
            areas: valores.areas.map((area) => ({
              id_area_conocimiento: Number(area.id_area_conocimiento),
              ponderacion: Number(area.ponderacion),
            })),
          }),
    };

    setEnviando(true);
    setMensaje(null);
    try {
      if (modo === 'create') await registrarOferta(convocatoria, datos);
      else if (modo === 'edit') await editarOferta(convocatoria, oferta, datos);
      navigate(`/convocatorias/${convocatoria}/ofertas`, {
        state: {
          confirmacion:
            modo === 'create'
              ? 'Oferta registrada correctamente.'
              : 'Oferta actualizada correctamente.',
        },
      });
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) {
        throw error;
      }
      setMensaje(error instanceof Error ? error.message : 'No fue posible guardar la oferta.');
    } finally {
      setEnviando(false);
    }
  };

  const titulo =
    modo === 'create' ? 'Nueva oferta' : modo === 'edit' ? 'Editar oferta' : 'Detalle de oferta';
  const volver = `/convocatorias/${convocatoria}/ofertas`;

  const valoresIniciales = useMemo(
    () => (registro ? valoresDeOferta(registro) : valoresVacios),
    [registro],
  );
  const puedeMostrarFormulario =
    modo === 'create'
      ? permisos?.registrar === true && permisos.configurable
      : modo === 'edit'
        ? permisos?.editar === true && permisos.configurable && registro !== null
        : permisos?.consultar === true && registro !== null;

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <Link className="text-link" to={volver}>
          Volver a ofertas
        </Link>
        <h1 className="page-heading mt-4">{titulo}</h1>
        <p className="mt-2 text-sm text-secondary">Convocatoria {convocatoria}</p>
        {mensaje && (
          <p className="mt-4 feedback-error" role="alert">
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando oferta…
          </p>
        ) : puedeMostrarFormulario ? (
          <OfertaForm
            modo={modo}
            oferta={registro}
            catalogos={catalogos}
            iniciales={valoresIniciales}
            enviando={enviando}
            cargandoCatalogos={false}
            puedeGuardar={modo === 'create' ? permisos?.registrar : permisos?.editar}
            onSubmit={modo === 'view' ? undefined : guardar}
            onCancel={() => navigate(volver)}
          />
        ) : null}
      </section>
    </main>
  );
};

export { OfertaConvocatoriaFormPage };
