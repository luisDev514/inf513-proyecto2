import { useCallback, useEffect, useMemo, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { OfertaForm } from '../components/OfertaForm';
import { valoresDeOferta, valoresVacios } from '../ofertaFormulario';
import { OfertasTable } from '../components/OfertasTable';
import { esquemaOferta, type ValoresOferta } from '../esquemasOfertas';
import {
  consultarOferta,
  editarOferta,
  listarOfertas,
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

const OfertasConvocatoriaPage = () => {
  const { idConvocatoria } = useParams<{ idConvocatoria: string }>();
  const [searchParams] = useSearchParams();
  const idConvocatoriaNumero = Number(idConvocatoria);
  const ofertaSolicitada = Number(searchParams.get('oferta'));
  const [permisos, setPermisos] = useState<PermisosOfertas | null>(null);
  const [ofertas, setOfertas] = useState<OfertaConvocatoria[]>([]);
  const [catalogos, setCatalogos] = useState<CatalogosOferta | null>(null);
  const [detalle, setDetalle] = useState<OfertaConvocatoria | null>(null);
  const [ofertaEditada, setOfertaEditada] = useState<OfertaConvocatoria | null>(null);
  const [cargando, setCargando] = useState(true);
  const [cargandoCatalogos, setCargandoCatalogos] = useState(false);
  const [enviando, setEnviando] = useState(false);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [confirmacion, setConfirmacion] = useState<string | null>(null);

  const cargar = useCallback(async (): Promise<void> => {
    if (!Number.isInteger(idConvocatoriaNumero) || idConvocatoriaNumero < 1) {
      setMensaje('El identificador de convocatoria no es válido.');
      setCargando(false);
      return;
    }

    setCargando(true);
    setMensaje(null);
    try {
      const nuevosPermisos = await obtenerPermisosOfertas(idConvocatoriaNumero);
      setPermisos(nuevosPermisos);
      const solicitudes: Promise<void>[] = [];

      if (nuevosPermisos.listar) {
        solicitudes.push(
          listarOfertas(idConvocatoriaNumero).then((resultado) => setOfertas(resultado)),
        );
      } else {
        setOfertas([]);
      }

      if (nuevosPermisos.registrar || nuevosPermisos.editar) {
        setCargandoCatalogos(true);
        solicitudes.push(
          obtenerCatalogosOferta(idConvocatoriaNumero)
            .then((resultado) => setCatalogos(resultado))
            .finally(() => setCargandoCatalogos(false)),
        );
      } else {
        setCatalogos(null);
      }

      await Promise.all(solicitudes);
    } catch (error: unknown) {
      if (error instanceof ApiError && error.status === 404) {
        setPermisos(null);
        setOfertas([]);
        setCatalogos(null);
        setMensaje('La convocatoria solicitada no existe.');
      } else {
        setMensaje(error instanceof Error ? error.message : 'No fue posible cargar las ofertas.');
      }
    } finally {
      setCargando(false);
    }
  }, [idConvocatoriaNumero]);

  useEffect(() => {
    void cargar();
  }, [cargar]);

  useEffect(() => {
    if (!permisos?.consultar || !Number.isInteger(ofertaSolicitada) || ofertaSolicitada < 1) return;
    void consultarOferta(idConvocatoriaNumero, ofertaSolicitada)
      .then(setDetalle)
      .catch((error: unknown) =>
        setMensaje(error instanceof Error ? error.message : 'No fue posible consultar la oferta.'),
      );
  }, [idConvocatoriaNumero, ofertaSolicitada, permisos?.consultar]);

  const verOferta = async (oferta: OfertaConvocatoria): Promise<void> => {
    try {
      setDetalle(await consultarOferta(idConvocatoriaNumero, oferta.id_oferta));
      setMensaje(null);
    } catch (error: unknown) {
      setMensaje(error instanceof Error ? error.message : 'No fue posible consultar la oferta.');
    }
  };

  const guardar = async (valores: ValoresOferta): Promise<void> => {
    if (permisos?.configurable !== true) {
      setMensaje('La convocatoria publicada ya no permite modificar su configuración crítica.');
      return;
    }

    const resultado = esquemaOferta.safeParse(valores);
    if (!resultado.success) return;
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
    try {
      if (ofertaEditada === null) {
        await registrarOferta(idConvocatoriaNumero, datos);
        setConfirmacion('Oferta registrada correctamente.');
      } else {
        await editarOferta(idConvocatoriaNumero, ofertaEditada.id_oferta, datos);
        setConfirmacion('Oferta actualizada correctamente.');
      }
      setMensaje(null);
      setDetalle(null);
      setOfertaEditada(null);
      await cargar();
    } catch (error: unknown) {
      if (!(error instanceof ApiError && error.validationErrors)) {
        setMensaje(error instanceof Error ? error.message : 'No fue posible guardar la oferta.');
      }
      throw error;
    } finally {
      setEnviando(false);
    }
  };

  const valoresIniciales = useMemo(
    () => (ofertaEditada ? valoresDeOferta(ofertaEditada) : valoresVacios),
    [ofertaEditada],
  );
  const permisoGuardar =
    ofertaEditada === null ? permisos?.registrar === true : permisos?.editar === true;
  const formularioVisible = permisos?.configurable === true && permisoGuardar && !detalle;

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <Link className="text-sm text-blue-700 underline" to="/convocatorias">
          ← Volver a convocatorias
        </Link>
        <h1 className="mt-4 text-2xl font-semibold">
          Ofertas de la convocatoria {idConvocatoriaNumero}
        </h1>
        {permisos?.estado_convocatoria && (
          <p className="mt-2 text-sm text-slate-600 dark:text-slate-300">
            Estado de convocatoria: {permisos.estado_convocatoria}
          </p>
        )}
        {permisos?.configurable === false && (
          <p className="mt-4 rounded-lg bg-amber-100 p-3 text-sm text-amber-900" role="status">
            La convocatoria publicada bloquea la modificación de ofertas y áreas.
          </p>
        )}
        {mensaje && (
          <p className="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">
            {mensaje}
          </p>
        )}
        {confirmacion && (
          <p className="mt-4 rounded-lg bg-green-50 p-3 text-sm text-green-800" role="status">
            {confirmacion}
          </p>
        )}

        {cargando ? (
          <p className="mt-6" role="status">
            Cargando ofertas…
          </p>
        ) : permisos?.listar ? (
          <OfertasTable
            ofertas={ofertas}
            puedeConsultar={permisos.consultar}
            puedeEditar={permisos.editar && permisos.configurable}
            onConsultar={(oferta) => void verOferta(oferta)}
            onEditar={(oferta) => {
              setDetalle(null);
              setConfirmacion(null);
              setOfertaEditada(oferta);
            }}
          />
        ) : permisos ? (
          <p className="mt-6">No tiene privilegio para listar ofertas.</p>
        ) : null}

        {detalle && <OfertaForm modo="view" oferta={detalle} onCancel={() => setDetalle(null)} />}
        {formularioVisible && (
          <OfertaForm
            modo={ofertaEditada ? 'edit' : 'create'}
            oferta={ofertaEditada}
            catalogos={catalogos}
            iniciales={valoresIniciales}
            enviando={enviando}
            cargandoCatalogos={cargandoCatalogos}
            puedeGuardar={permisoGuardar}
            onSubmit={guardar}
            onCancel={ofertaEditada ? () => setOfertaEditada(null) : undefined}
            onChangeType={() => setConfirmacion(null)}
          />
        )}
        {formularioVisible && catalogos === null && !cargandoCatalogos && (
          <p className="mt-4 text-sm text-slate-600" role="status">
            {cargandoCatalogos
              ? 'Cargando catálogos…'
              : 'No hay catálogos disponibles para esta modalidad.'}
          </p>
        )}
      </section>
    </main>
  );
};

export { OfertasConvocatoriaPage };
