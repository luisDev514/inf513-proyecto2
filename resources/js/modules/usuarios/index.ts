export { UsuarioInstitucionalForm } from './components/UsuarioInstitucionalForm';
export { UsuariosTable } from './components/UsuariosTable';
export { DocenteForm } from './components/DocenteForm';
export { DocentesTable } from './components/DocentesTable';
export { UsuariosPage } from './pages/UsuariosPage';
export { UsuarioDetallePage } from './pages/UsuarioDetallePage';
export { CrearUsuarioPage } from './pages/CrearUsuarioPage';
export { DocentesPage } from './pages/DocentesPage';
export { DocenteFormPage } from './pages/DocenteFormPage';
export {
  consultarUsuario,
  decidirCuentaPostulante,
  listarPersonasDisponibles,
  listarRolesDisponibles,
  listarUsuarios,
  listarDocentes,
  consultarDocente,
  registrarDocente,
  editarDocente,
  obtenerPermisosUsuarios,
  registrarUsuarioInstitucional,
} from './services/usuariosService';
export type {
  ListaUsuarios,
  ListaDocentes,
  DocenteGestionado,
  ValoresDocente,
  PermisosUsuarios,
  PersonaDisponible,
  RolDisponible,
  UsuarioGestionado,
} from './types';
