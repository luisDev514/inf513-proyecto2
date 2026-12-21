import { Route, Routes } from 'react-router-dom';
import { CarrerasPage, CrearCarreraPage, EditarCarreraPage } from './modules/carreras';
import {
  ConvocatoriaPage,
  ConvocatoriasPage,
  CrearConvocatoriaPage,
  CrearRequisitoPage,
  OfertasConvocatoriaPage,
  OfertaConvocatoriaFormPage,
  RequisitoConvocatoriaPage,
  RequisitosConvocatoriaPage,
} from './modules/convocatorias';
import { DashboardPage } from './modules/dashboard';
import { LoginPage } from './pages/LoginPage';
import { RegisterPage } from './pages/RegisterPage';
import { WelcomePage } from './pages/WelcomePage';
import {
  CrearUsuarioPage,
  DocenteFormPage,
  DocentesPage,
  UsuarioDetallePage,
  UsuariosPage,
} from './modules/usuarios';
import { TurnoPage, TurnosPage } from './modules/turnos';
import {
  CargarDocumentoPage,
  ExpedientePage,
  MisPostulacionesPage,
  OfertaDisponiblePage,
  OfertasDisponiblesPage,
  RevisionPostulacionesPage,
  RevisionPostulacionPage,
  SubsanarRequisitoPage,
} from './modules/postulaciones';
import { NavegacionModulos } from './layouts/NavegacionModulos';
import {
  AsignacionesPage,
  AsignarEvaluadorPage,
  AvanceEvaluacionesPage,
  CalificarPage,
  EvaluacionesMiasPage,
  MeritoFormPage,
  MeritosPage,
} from './modules/evaluaciones';
import {
  DesignacionesPage,
  DesignarPage,
  DetalleResultadosPage,
  ResultadosOfertasPage,
  ResultadosPropiosPage,
} from './modules/resultados';
import {
  AuditoriaDetallePage,
  AuditoriasPage,
  ProcesoDetallePage,
  ProcesoPage,
} from './modules/proceso';
import { ReportesPage } from './modules/reportes';
import { SolicitarRecuperacionPage } from './pages/SolicitarRecuperacionPage';
import { RestablecerContrasenaPage } from './pages/RestablecerContrasenaPage';
import { AreasConocimientoPage, AreaConocimientoFormPage } from './modules/convocatorias';
import { MateriasCarreraPage } from './modules/carreras';
import { RolesPrivilegiosPage } from './modules/roles';
import { CatalogosPage } from './modules/catalogos';
import { ConvocatoriaContextPage } from './modules/convocatorias';
import { BusquedaGlobalPage } from './modules/busqueda';
import { ContadorVisitasFooter } from './components/ContadorVisitasFooter';

const App = () => {
  return (
    <div className="flex min-h-screen flex-col">
      <Routes>
        <Route element={<WelcomePage />} path="/" />
        <Route element={<LoginPage />} path="/login" />
        <Route element={<RegisterPage />} path="/registro" />
        <Route element={<SolicitarRecuperacionPage />} path="/recuperar-contrasena" />
        <Route element={<RestablecerContrasenaPage />} path="/restablecer-contrasena" />
        <Route element={<NavegacionModulos />}>
          <Route element={<BusquedaGlobalPage />} path="/buscar" />
          <Route element={<DashboardPage />} path="/cuenta" />
          <Route element={<UsuariosPage />} path="/usuarios" />
          <Route element={<RolesPrivilegiosPage />} path="/roles-privilegios" />
          <Route element={<CrearUsuarioPage />} path="/usuarios/crear" />
          <Route element={<UsuarioDetallePage />} path="/usuarios/:id" />
          <Route element={<DocentesPage />} path="/usuarios/docentes" />
          <Route element={<DocenteFormPage modo="create" />} path="/usuarios/docentes/crear" />
          <Route element={<DocenteFormPage modo="edit" />} path="/usuarios/docentes/:id/editar" />
          <Route element={<MisPostulacionesPage />} path="/mis-postulaciones" />
          <Route element={<RevisionPostulacionesPage />} path="/postulaciones/gestion" />
          <Route
            element={<RevisionPostulacionPage />}
            path="/postulaciones/gestion/:idPostulacion"
          />
          <Route element={<MeritosPage />} path="/evaluaciones/meritos" />
          <Route element={<MeritoFormPage />} path="/evaluaciones/meritos/:idPostulacion" />
          <Route element={<AsignacionesPage />} path="/evaluaciones/asignaciones" />
          <Route element={<AsignarEvaluadorPage />} path="/evaluaciones/asignaciones/crear" />
          <Route element={<EvaluacionesMiasPage />} path="/evaluaciones/mias" />
          <Route
            element={<CalificarPage />}
            path="/evaluaciones/calificar/:idPostulacion/:idAsignacion"
          />
          <Route element={<AvanceEvaluacionesPage />} path="/evaluaciones/avance" />
          <Route element={<ResultadosOfertasPage />} path="/resultados" />
          <Route element={<DetalleResultadosPage />} path="/resultados/ofertas/:idOferta" />
          <Route element={<DesignarPage />} path="/resultados/designar" />
          <Route element={<DesignacionesPage />} path="/resultados/designaciones" />
          <Route element={<ResultadosPropiosPage />} path="/mis-resultados" />
          <Route element={<ProcesoPage />} path="/proceso" />
          <Route element={<ProcesoDetallePage />} path="/proceso/convocatorias/:id" />
          <Route element={<AuditoriasPage />} path="/auditoria-calificaciones" />
          <Route element={<AuditoriaDetallePage />} path="/auditoria-calificaciones/:id" />
          <Route element={<ReportesPage />} path="/reportes" />
          <Route element={<CatalogosPage />} path="/catalogos/:catalogo" />
          <Route element={<CatalogosPage modo="create" />} path="/catalogos/:catalogo/crear" />
          <Route element={<CatalogosPage modo="view" />} path="/catalogos/:catalogo/:id" />
          <Route element={<CatalogosPage modo="edit" />} path="/catalogos/:catalogo/:id/editar" />
          <Route element={<ConvocatoriaContextPage destino="ofertas" />} path="/gestion-ofertas" />
          <Route
            element={<ConvocatoriaContextPage destino="requisitos" />}
            path="/gestion-requisitos"
          />
          <Route
            element={<SubsanarRequisitoPage />}
            path="/mis-postulaciones/:idPostulacion/subsanar/:idVerificacion"
          />
          <Route element={<OfertasDisponiblesPage />} path="/postulaciones/ofertas" />
          <Route element={<OfertaDisponiblePage />} path="/postulaciones/ofertas/:idOferta" />
          <Route
            element={<ExpedientePage />}
            path="/mis-postulaciones/expediente/:idConvocatoria"
          />
          <Route
            element={<CargarDocumentoPage />}
            path="/mis-postulaciones/expediente/:idConvocatoria/documentos/cargar"
          />
          <Route element={<ConvocatoriasPage />} path="/convocatorias" />
          <Route element={<AreasConocimientoPage />} path="/areas-conocimiento" />
          <Route
            element={<AreaConocimientoFormPage modo="create" />}
            path="/areas-conocimiento/crear"
          />
          <Route
            element={<AreaConocimientoFormPage modo="edit" />}
            path="/areas-conocimiento/:id/editar"
          />
          <Route
            element={<AreaConocimientoFormPage modo="view" />}
            path="/areas-conocimiento/:id"
          />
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
          <Route
            element={<OfertasConvocatoriaPage />}
            path="/convocatorias/:idConvocatoria/ofertas"
          />
          <Route
            element={<OfertaConvocatoriaFormPage modo="create" />}
            path="/convocatorias/:idConvocatoria/ofertas/crear"
          />
          <Route
            element={<OfertaConvocatoriaFormPage modo="view" />}
            path="/convocatorias/:idConvocatoria/ofertas/:idOferta"
          />
          <Route
            element={<OfertaConvocatoriaFormPage modo="edit" />}
            path="/convocatorias/:idConvocatoria/ofertas/:idOferta/editar"
          />
          <Route element={<CarrerasPage />} path="/carreras" />
          <Route element={<MateriasCarreraPage />} path="/carreras/:id/materias" />
          <Route element={<CrearCarreraPage />} path="/carreras/crear" />
          <Route element={<EditarCarreraPage />} path="/carreras/:id/editar" />
          <Route element={<TurnosPage />} path="/turnos" />
          <Route element={<TurnoPage modo="create" />} path="/turnos/crear" />
          <Route element={<TurnoPage modo="view" />} path="/turnos/:idTurno" />
          <Route element={<TurnoPage modo="edit" />} path="/turnos/:idTurno/editar" />
        </Route>
        <Route element={<WelcomePage />} path="*" />
      </Routes>
      <ContadorVisitasFooter />
    </div>
  );
};

export { App };
