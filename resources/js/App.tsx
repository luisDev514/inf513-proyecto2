import { Route, Routes } from 'react-router-dom';

export default function App() {
  return (
    <Routes>
      <Route
        path="*"
        element={
          <main className="min-h-screen bg-slate-50 px-6 py-16 text-slate-950 dark:bg-slate-950 dark:text-slate-50">
            <div className="mx-auto max-w-3xl space-y-4">
              <h1 className="text-3xl font-semibold tracking-tight">
                Sistema de Gestión de Auxiliares FICCT-UAGRM
              </h1>
              <p className="text-base text-slate-600 dark:text-slate-300">
                La base técnica está lista. Las funcionalidades del sistema se implementarán en sus
                siguientes fases.
              </p>
            </div>
          </main>
        }
      />
    </Routes>
  );
}
