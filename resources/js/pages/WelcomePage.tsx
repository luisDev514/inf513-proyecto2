import { Link } from 'react-router-dom';

const WelcomePage = () => {
  return (
    <main className="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-12 dark:bg-slate-950">
      <section className="w-full max-w-2xl rounded-3xl bg-white p-8 shadow-xl shadow-slate-900/5 dark:bg-slate-900 sm:p-12">
        <p className="text-sm font-semibold uppercase tracking-[0.18em] text-blue-700 dark:text-blue-300">
          FICCT · UAGRM
        </p>
        <h1 className="mt-4 text-3xl font-semibold tracking-tight text-slate-950 dark:text-white sm:text-4xl">
          Sistema de Gestión de Auxiliares
        </h1>
        <p className="mt-4 max-w-xl text-base leading-7 text-slate-600 dark:text-slate-300">
          Inicie sesión o solicite una cuenta de postulante. Las solicitudes quedan pendientes de
          validación.
        </p>
        <div className="mt-8 flex flex-col gap-3 sm:flex-row">
          <Link className="primary-button" to="/login">
            Iniciar sesión
          </Link>
          <Link
            className="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-5 font-medium text-slate-800 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:text-slate-100 dark:hover:bg-slate-800"
            to="/registro"
          >
            Solicitar cuenta de postulante
          </Link>
        </div>
      </section>
    </main>
  );
};

export { WelcomePage };
