import { Route, Routes } from 'react-router-dom';
import { CarrerasPage } from './modules/carreras';
import {
  ConvocatoriaPage,
  ConvocatoriasPage,
  CrearConvocatoriaPage,
  CrearRequisitoPage,
  OfertasConvocatoriaPage,
  RequisitoConvocatoriaPage,
  RequisitosConvocatoriaPage,
} from './modules/convocatorias';
import { AccountPage } from './pages/AccountPage';
import { LoginPage } from './pages/LoginPage';
import { RegisterPage } from './pages/RegisterPage';
import { WelcomePage } from './pages/WelcomePage';
import { PaginaUsuarios } from './pages/PaginaUsuarios';
import { TurnoPage, TurnosPage } from './modules/turnos';

const App = () => {
  return (
    <Routes>
      <Route element={<WelcomePage />} path="/" />
      <Route element={<LoginPage />} path="/login" />
      <Route element={<RegisterPage />} path="/registro" />
      <Route element={<AccountPage />} path="/cuenta" />
      <Route element={<PaginaUsuarios />} path="/usuarios" />
      <Route element={<ConvocatoriasPage />} path="/convocatorias" />
      <Route element={<CrearConvocatoriaPage />} path="/convocatorias/crear" />
      <Route element={<ConvocatoriaPage modo="view" />} path="/convocatorias/:id" />
      <Route element={<ConvocatoriaPage modo="edit" />} path="/convocatorias/:id/editar" />
      <Route element={<RequisitosConvocatoriaPage />} path="/convocatorias/:id/requisitos" />
      <Route element={<CrearRequisitoPage />} path="/convocatorias/:id/requisitos/crear" />
      <Route
        element={<RequisitoConvocatoriaPage modo="view" />}
        path="/convocatorias/:id/requisitos/:idRequisito"
      />
      <Route
        element={<RequisitoConvocatoriaPage modo="edit" />}
        path="/convocatorias/:id/requisitos/:idRequisito/editar"
      />
      <Route element={<OfertasConvocatoriaPage />} path="/convocatorias/:idConvocatoria/ofertas" />
      <Route element={<CarrerasPage />} path="/carreras" />
      <Route element={<TurnosPage />} path="/turnos" />
      <Route element={<TurnoPage modo="create" />} path="/turnos/crear" />
      <Route element={<TurnoPage modo="view" />} path="/turnos/:idTurno" />
      <Route element={<TurnoPage modo="edit" />} path="/turnos/:idTurno/editar" />
      <Route element={<WelcomePage />} path="*" />
    </Routes>
  );
};

export { App };
