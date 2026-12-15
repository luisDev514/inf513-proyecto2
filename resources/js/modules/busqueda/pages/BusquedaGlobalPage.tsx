import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import { ApiError } from '../../../services/api';
import { buscarGlobalmente } from '../services/busquedaGlobalService';
import type { GrupoResultadosBusqueda, RespuestaBusquedaGlobal } from '../types';

const BusquedaGlobalPage = () => {
  const [parametros, setParametros] = useSearchParams();
  const consulta = (parametros.get('q') ?? '').trim().replace(/\s+/g, ' ');
  const tipo = parametros.get('tipo') as GrupoResultadosBusqueda['tipo'] | null;
  const pagina = Math.max(1, Number(parametros.get('page') ?? 1));
  const [respuesta, setRespuesta] = useState<RespuestaBusquedaGlobal | null>(null);
  const [error, setError] = useState('');
  const [cargando, setCargando] = useState(false);

  useEffect(() => {
    if (consulta.length < 2) {
      setError('La búsqueda debe contener al menos 2 caracteres.');
      setRespuesta(null);
      return;
    }
    if (consulta.length > 100) {
      setError('La búsqueda admite hasta 100 caracteres.');
      setRespuesta(null);
      return;
    }

    let activa = true;
    setCargando(true);
    setError('');
    void buscarGlobalmente(consulta, tipo ?? undefined, pagina)
      .then((resultado) => {
        if (activa) setRespuesta(resultado);
      })
      .catch((causa: unknown) => {
        if (!activa) return;
        const mensaje =
          causa instanceof ApiError && causa.status === 403
            ? 'No tienes permiso para consultar esta categoría.'
            : causa instanceof Error
              ? causa.message
              : 'No fue posible completar la búsqueda.';
        setError(mensaje);
        setRespuesta(null);
      })
      .finally(() => {
        if (activa) setCargando(false);
      });

    return () => {
      activa = false;
    };
  }, [consulta, pagina, tipo]);

  const cambiarPagina = (nuevaPagina: number): void => {
    setParametros((actuales) => {
      const siguientes = new URLSearchParams(actuales);
      siguientes.set('page', String(nuevaPagina));
      return siguientes;
    });
  };

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="page-heading">Búsqueda global</h1>
            <p className="mt-2 text-sm text-content-secondary">Coincidencias para “{consulta}”</p>
          </div>
          {tipo && (
            <Link className="secondary-button" to={`/buscar?q=${encodeURIComponent(consulta)}`}>
              Ver todas las categorías
            </Link>
          )}
        </header>

        {error && (
          <p className="mt-5 feedback-error" role="alert">
            {error}
          </p>
        )}
        {cargando && (
          <p className="mt-5 text-sm" role="status">
            Buscando…
          </p>
        )}
        {!cargando && respuesta && respuesta.data.length === 0 && (
          <p className="mt-5 text-sm text-content-secondary" role="status">
            No se encontraron registros accesibles que coincidan con la búsqueda.
          </p>
        )}
        {!cargando && respuesta && respuesta.data.length > 0 && (
          <div className="mt-6 space-y-6" aria-live="polite">
            {respuesta.data.map((grupo) => (
              <section className="space-y-3" key={grupo.tipo}>
                <h2 className="text-lg font-semibold">
                  {grupo.etiqueta}
                  {tipo && respuesta.meta.total > 0 && (
                    <span className="ml-2 text-sm font-normal text-content-secondary">
                      ({respuesta.meta.total})
                    </span>
                  )}
                </h2>
                <ul className="grid gap-3 md:grid-cols-2">
                  {grupo.resultados.map((resultado) => (
                    <li
                      className="rounded-xl border border-line-default p-4"
                      key={`${grupo.tipo}-${resultado.id}`}
                    >
                      <p className="font-medium">{resultado.titulo}</p>
                      <p className="mt-1 text-sm text-content-secondary">{resultado.detalle}</p>
                      <Link className="mt-3 inline-block text-link" to={resultado.ruta}>
                        Ver
                      </Link>
                    </li>
                  ))}
                </ul>
                {!tipo && grupo.hay_mas && (
                  <Link
                    className="text-link"
                    to={`/buscar?q=${encodeURIComponent(consulta)}&tipo=${grupo.tipo}`}
                  >
                    Ver más en {grupo.etiqueta.toLocaleLowerCase()}
                  </Link>
                )}
              </section>
            ))}
          </div>
        )}
        {tipo && respuesta?.meta.ultima_pagina && respuesta.meta.ultima_pagina > 1 && (
          <Pagination
            onCambiarPagina={cambiarPagina}
            pagina={respuesta.meta.pagina ?? pagina}
            ultimaPagina={respuesta.meta.ultima_pagina}
          />
        )}
      </section>
    </main>
  );
};

export { BusquedaGlobalPage };
