import { zodResolver } from '@hookform/resolvers/zod';
import { useEffect, useMemo } from 'react';
import { useFieldArray, useForm, useWatch, type FieldPath } from 'react-hook-form';
import { ApiError } from '../../../services/api';
import { valoresDeOferta, valoresVacios } from '../ofertaFormulario';
import { esquemaOferta, type ValoresOferta } from '../esquemasOfertas';
import type { CatalogosOferta, OfertaConvocatoria } from '../types';

type ModoFormulario = 'create' | 'view' | 'edit';

interface OfertaFormProps {
  modo: ModoFormulario;
  oferta?: OfertaConvocatoria | null;
  catalogos?: CatalogosOferta | null;
  iniciales?: ValoresOferta;
  enviando?: boolean;
  cargandoCatalogos?: boolean;
  puedeGuardar?: boolean;
  onSubmit?: (valores: ValoresOferta) => Promise<void>;
  onCancel?: () => void;
  onChangeType?: () => void;
}

const OfertaForm = ({
  modo,
  oferta,
  catalogos,
  iniciales,
  enviando = false,
  cargandoCatalogos = false,
  puedeGuardar = false,
  onSubmit,
  onCancel,
  onChangeType,
}: OfertaFormProps) => {
  const soloLectura = modo === 'view';
  const valoresIniciales = useMemo(
    () => (oferta ? valoresDeOferta(oferta) : (iniciales ?? valoresVacios)),
    [iniciales, oferta],
  );
  const {
    control,
    register,
    handleSubmit,
    reset,
    setValue,
    setError,
    clearErrors,
    formState: { errors },
  } = useForm<ValoresOferta>({
    resolver: zodResolver(esquemaOferta),
    defaultValues: valoresIniciales,
  });
  const { fields, append, remove } = useFieldArray({ control, name: 'areas' });
  const tipoActual = useWatch({ control, name: 'tipo' });
  const areasActuales = useWatch({ control, name: 'areas' }) ?? [];
  const sumaPonderaciones = areasActuales.reduce((suma, area) => {
    const numero = Number(area?.ponderacion);
    return suma + (Number.isFinite(numero) ? Math.round(numero * 100) : 0);
  }, 0);
  const catalogosDisponibles =
    catalogos != null &&
    (tipoActual === 'Catedra'
      ? catalogos.materias.length > 0
      : catalogos.tipos_laboratorio.length > 0 && catalogos.areas_conocimiento.length > 0);

  const guardar = async (valores: ValoresOferta): Promise<void> => {
    clearErrors('root.formulario');
    try {
      await onSubmit?.(valores);
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) {
        setError('root.formulario', { message: error.message });
        Object.entries(error.validationErrors).forEach(([campo, mensajes]) => {
          setError(campo as FieldPath<ValoresOferta>, { message: mensajes[0] });
        });
      }
    }
  };

  const envioInvalido = (): void => {
    setError('root.formulario', {
      message: 'Revise los campos marcados antes de guardar la oferta.',
    });
  };

  useEffect(() => {
    reset(valoresIniciales);
  }, [reset, valoresIniciales]);

  if (soloLectura && oferta) {
    return (
      <aside className="mt-6 rounded-xl bg-slate-100 p-4 dark:bg-slate-800" aria-live="polite">
        <h2 className="font-semibold">Detalle de oferta {oferta.id_oferta}</h2>
        <p className="mt-2">
          Modalidad: {oferta.tipo === 'Catedra' ? 'Cátedra' : 'Sala de cómputo'}
        </p>
        <p>Plazas: {oferta.cantidad_plazas}</p>
        {oferta.tipo === 'Catedra' ? (
          <p>
            Materia: {oferta.materia?.codigo ?? ''} {oferta.materia?.nombre ?? 'Sin nombre'}
          </p>
        ) : (
          <>
            <p>Tipo de laboratorio: {oferta.tipo_laboratorio?.nombre ?? 'Sin nombre'}</p>
            <ul className="mt-2 list-disc pl-5">
              {(oferta.areas ?? []).map((area) => (
                <li key={area.id_area_oferta}>
                  {area.nombre ?? 'Área sin nombre'}: {area.ponderacion.toFixed(2)} %
                </li>
              ))}
            </ul>
          </>
        )}
        {onCancel && (
          <button className="mt-3 text-blue-700 underline" onClick={onCancel} type="button">
            Cerrar detalle
          </button>
        )}
      </aside>
    );
  }

  return (
    <form
      className="mt-6 grid gap-4 sm:grid-cols-2"
      onSubmit={handleSubmit(guardar, envioInvalido)}
    >
      <h2 className="sm:col-span-2 text-lg font-semibold">
        {modo === 'edit' ? `Editar oferta ${oferta?.id_oferta ?? ''}` : 'Nueva oferta'}
      </h2>
      <label className="field-label">
        Modalidad
        <select
          className="field-input"
          disabled={modo === 'edit'}
          {...register('tipo', {
            onChange: (evento) => {
              onChangeType?.();
              if (evento.target.value === 'Catedra') {
                setValue('areas', []);
                setValue('id_tipo_laboratorio', '');
              } else {
                setValue('id_materia', '');
              }
            },
          })}
        >
          <option value="Catedra">Cátedra</option>
          <option value="SalaComputo">Sala de cómputo</option>
        </select>
      </label>
      <label className="field-label">
        Cantidad de plazas
        <input
          className="field-input"
          max="32767"
          min="1"
          type="number"
          {...register('cantidad_plazas')}
        />
        {errors.cantidad_plazas && (
          <span className="field-error">{errors.cantidad_plazas.message}</span>
        )}
      </label>
      {tipoActual === 'Catedra' ? (
        <label className="field-label sm:col-span-2">
          Materia
          <select className="field-input" {...register('id_materia')}>
            <option value="">Seleccione una materia</option>
            {catalogos?.materias.map((materia) => (
              <option key={materia.id_materia} value={materia.id_materia}>
                {[materia.codigo, materia.nombre].filter(Boolean).join(' — ')}
              </option>
            ))}
          </select>
          {errors.id_materia && <span className="field-error">{errors.id_materia.message}</span>}
          {catalogos?.materias.length === 0 && (
            <span className="field-error">No hay materias disponibles en el catálogo.</span>
          )}
        </label>
      ) : (
        <>
          <label className="field-label sm:col-span-2">
            Tipo de laboratorio
            <select className="field-input" {...register('id_tipo_laboratorio')}>
              <option value="">Seleccione un tipo de laboratorio</option>
              {catalogos?.tipos_laboratorio.map((tipo) => (
                <option key={tipo.id_tipo_laboratorio} value={tipo.id_tipo_laboratorio}>
                  {tipo.nombre}
                </option>
              ))}
            </select>
            {errors.id_tipo_laboratorio && (
              <span className="field-error">{errors.id_tipo_laboratorio.message}</span>
            )}
            {catalogos?.tipos_laboratorio.length === 0 && (
              <span className="field-error">No hay tipos de laboratorio disponibles.</span>
            )}
          </label>
          <fieldset className="sm:col-span-2 rounded-xl border border-slate-200 p-4">
            <legend className="px-2 font-semibold">Áreas y ponderaciones</legend>
            {fields.map((campo, indice) => (
              <div className="mt-3 grid gap-3 sm:grid-cols-[1fr_10rem_auto]" key={campo.id}>
                <label className="field-label">
                  Área de conocimiento
                  <select
                    className="field-input"
                    {...register(`areas.${indice}.id_area_conocimiento`)}
                  >
                    <option value="">Seleccione un área</option>
                    {catalogos?.areas_conocimiento.map((area) => (
                      <option key={area.id_area_conocimiento} value={area.id_area_conocimiento}>
                        {area.nombre}
                      </option>
                    ))}
                  </select>
                  {errors.areas?.[indice]?.id_area_conocimiento && (
                    <span className="field-error">
                      {errors.areas[indice]?.id_area_conocimiento?.message}
                    </span>
                  )}
                </label>
                <label className="field-label">
                  Ponderación (%)
                  <input
                    className="field-input"
                    max="100"
                    min="0"
                    step="0.01"
                    type="number"
                    {...register(`areas.${indice}.ponderacion`)}
                  />
                  {errors.areas?.[indice]?.ponderacion && (
                    <span className="field-error">
                      {errors.areas[indice]?.ponderacion?.message}
                    </span>
                  )}
                </label>
                <button
                  className="self-end text-red-700 underline"
                  onClick={() => remove(indice)}
                  type="button"
                >
                  Quitar
                </button>
              </div>
            ))}
            <div className="mt-4 flex flex-wrap items-center gap-4">
              <button
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                disabled={catalogos?.areas_conocimiento.length === 0}
                onClick={() => append({ id_area_conocimiento: '', ponderacion: '' })}
                type="button"
              >
                Agregar área
              </button>
              <span
                className={sumaPonderaciones === 10000 ? 'text-green-700' : 'text-slate-700'}
                role="status"
              >
                Total: {(sumaPonderaciones / 100).toFixed(2)} %
              </span>
            </div>
            {errors.areas?.message && <p className="field-error mt-2">{errors.areas.message}</p>}
            {catalogos?.areas_conocimiento.length === 0 && (
              <p className="field-error mt-2">No hay áreas de conocimiento disponibles.</p>
            )}
          </fieldset>
        </>
      )}
      <div className="sm:col-span-2 flex flex-wrap gap-3">
        <button
          className="primary-button"
          disabled={enviando || cargandoCatalogos || !puedeGuardar || !catalogosDisponibles}
          type="submit"
        >
          {enviando ? 'Guardando…' : modo === 'edit' ? 'Guardar cambios' : 'Guardar oferta'}
        </button>
        {modo === 'edit' && onCancel && (
          <button
            className="rounded-lg border border-slate-300 px-4"
            onClick={onCancel}
            type="button"
          >
            Cancelar edición
          </button>
        )}
      </div>
      {errors.root?.formulario && (
        <p className="field-error sm:col-span-2" role="alert">
          {errors.root.formulario.message}
        </p>
      )}
      {!catalogosDisponibles && !cargandoCatalogos && (
        <p className="field-error sm:col-span-2" role="status">
          No es posible guardar: faltan materias o catálogos requeridos para esta modalidad.
        </p>
      )}
    </form>
  );
};

export { OfertaForm };
