import { useEffect, useState } from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { Controller, useForm } from 'react-hook-form';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { z } from 'zod';
import {
  cargarDocumento,
  consultarExpediente,
  obtenerPermisosMisPostulaciones,
} from '../services/postulacionesService';
import type { ExpedienteDigital, RequisitoExpediente } from '../types';

const esquemaDocumento = z.object({
  id_tipo_documento: z.string().optional(),
  archivo: z
    .custom<File | undefined>()
    .pipe(
      z.custom<File>(
        (valor) => typeof File !== 'undefined' && valor instanceof File,
        'Seleccione un archivo PDF, JPG o PNG.',
      ),
    )
    .refine((archivo) => archivo.size <= 10 * 1024 * 1024, 'El archivo no debe superar 10 MB.')
    .refine(
      (archivo) => ['application/pdf', 'image/jpeg', 'image/png'].includes(archivo.type),
      'Solo se permiten archivos PDF, JPG o PNG.',
    ),
});

type ValoresDocumento = z.infer<typeof esquemaDocumento>;
type EntradaDocumento = z.input<typeof esquemaDocumento>;

const CargarDocumentoPage = () => {
  const { idConvocatoria } = useParams();
  const [parametros] = useSearchParams();
  const navigate = useNavigate();
  const idTipoInicial = parametros.get('idTipoDocumento') ?? '';
  const idRequisito = Number(parametros.get('idConvocatoriaRequisito')) || undefined;
  const [expediente, setExpediente] = useState<ExpedienteDigital | null>(null);
  const [requisitoSeleccionado, setRequisitoSeleccionado] = useState<RequisitoExpediente | null>(
    null,
  );
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);
  const [enviando, setEnviando] = useState(false);
  const {
    register,
    handleSubmit,
    control,
    setError,
    watch,
    formState: { errors },
  } = useForm<EntradaDocumento, unknown, ValoresDocumento>({
    resolver: zodResolver(esquemaDocumento),
    defaultValues: { id_tipo_documento: idTipoInicial },
  });
  const idTipoSeleccionado = watch('id_tipo_documento');

  useEffect(() => {
    const controlador = new AbortController();
    const cargar = async (): Promise<void> => {
      try {
        const permisos = await obtenerPermisosMisPostulaciones(controlador.signal);
        if (!permisos.registrar) {
          setMensaje('No tiene privilegio para cargar documentos.');
          return;
        }
        if (!idConvocatoria || !Number.isInteger(Number(idConvocatoria))) {
          setMensaje('La convocatoria indicada no es válida.');
          return;
        }
        const datos = await consultarExpediente(Number(idConvocatoria), controlador.signal);
        setExpediente(datos);
        if (idRequisito) {
          const requisito = datos.postulaciones
            .flatMap((postulacion) => postulacion.requisitos)
            .find((item) => item.id_convocatoria_requisito === idRequisito);
          if (!requisito) {
            setMensaje(
              'El requisito no corresponde a una postulación propia de esta convocatoria.',
            );
          } else {
            setRequisitoSeleccionado(requisito);
          }
        }
      } catch (error: unknown) {
        if (!controlador.signal.aborted) {
          setMensaje(
            error instanceof Error ? error.message : 'No fue posible cargar el formulario.',
          );
        }
      } finally {
        if (!controlador.signal.aborted) setCargando(false);
      }
    };
    void cargar();
    return () => controlador.abort();
  }, [idConvocatoria, idRequisito, idTipoInicial]);

  const tipo = expediente?.tipos_documento.find(
    (item) => item.id_tipo_documento === Number(idTipoSeleccionado),
  );
  const guardar = async (valores: ValoresDocumento): Promise<void> => {
    if (!idConvocatoria) return;
    if (!idRequisito && !valores.id_tipo_documento) {
      setError('id_tipo_documento', { message: 'Seleccione un tipo de documento.' });
      return;
    }
    setEnviando(true);
    setMensaje(null);
    try {
      await cargarDocumento(
        Number(idConvocatoria),
        valores.id_tipo_documento ? Number(valores.id_tipo_documento) : undefined,
        valores.archivo,
        idRequisito,
      );
      navigate(`/mis-postulaciones/expediente/${idConvocatoria}`, {
        replace: true,
        state: {
          mensaje: `${tipo?.nombre ?? 'El documento'} fue cargado correctamente y queda disponible para reutilización en esta convocatoria.`,
        },
      });
    } catch (error: unknown) {
      setMensaje(error instanceof Error ? error.message : 'No fue posible cargar el documento.');
      setError('archivo', { message: 'Revise el archivo seleccionado y vuelva a intentar.' });
    } finally {
      setEnviando(false);
    }
  };

  const enlaceExpediente = `/mis-postulaciones/expediente/${idConvocatoria ?? ''}`;
  const evaluacionIniciada = Boolean(
    expediente?.convocatoria.fecha_inicio_evaluacion &&
    new Date(expediente.convocatoria.fecha_inicio_evaluacion).getTime() <= Date.now(),
  );

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <h1 className="page-heading">
            {requisitoSeleccionado
              ? `Cumplir requisito: ${requisitoSeleccionado.nombre}`
              : tipo
                ? `Cargar ${tipo.nombre}`
                : 'Cargar documento'}
          </h1>
          <Link className="secondary-button" to={enlaceExpediente}>
            Cancelar
          </Link>
        </header>
        {mensaje && (
          <p className="mt-4 feedback-error" role="alert">
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando formulario…
          </p>
        ) : evaluacionIniciada ? (
          <p className="mt-6 feedback-warning" role="status">
            La evaluación inició y los documentos están bloqueados.
          </p>
        ) : expediente ? (
          <form className="mt-6 grid max-w-2xl gap-4" onSubmit={handleSubmit(guardar)}>
            <p className="text-sm text-secondary">
              PDF, JPG o PNG, máximo 10 MB. Un documento por tipo se conserva para el postulante
              durante esta convocatoria.
            </p>
            {requisitoSeleccionado && (
              <p className="feedback-warning" role="status">
                El archivo que cargue quedará asociado a este requisito y se presentará para su
                revisión. El tipo documental solo clasifica el archivo dentro del expediente.
              </p>
            )}
            {!requisitoSeleccionado && (
              <label className="field-label">
                Tipo de documento
                <select className="field-input" {...register('id_tipo_documento')}>
                  <option value="">Seleccione el tipo documental</option>
                  {expediente.tipos_documento.map((tipoDocumento) => (
                    <option
                      key={tipoDocumento.id_tipo_documento}
                      value={tipoDocumento.id_tipo_documento}
                    >
                      {tipoDocumento.nombre}
                    </option>
                  ))}
                </select>
                {errors.id_tipo_documento && (
                  <span className="field-error">{errors.id_tipo_documento.message}</span>
                )}
              </label>
            )}
            <label className="field-label">
              Archivo
              <Controller
                control={control}
                name="archivo"
                render={({ field }) => (
                  <input
                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                    className="field-input"
                    name={field.name}
                    onBlur={field.onBlur}
                    onChange={(evento) =>
                      field.onChange(evento.currentTarget.files?.item(0) ?? undefined)
                    }
                    ref={field.ref}
                    type="file"
                  />
                )}
              />
              {errors.archivo && <span className="field-error">{errors.archivo.message}</span>}
            </label>
            <div className="flex flex-wrap gap-3">
              <button className="primary-button" disabled={enviando} type="submit">
                {enviando ? 'Cargando…' : 'Guardar documento'}
              </button>
              <Link className="secondary-button" to={enlaceExpediente}>
                Cancelar
              </Link>
            </div>
          </form>
        ) : null}
      </section>
    </main>
  );
};

export { CargarDocumentoPage };
