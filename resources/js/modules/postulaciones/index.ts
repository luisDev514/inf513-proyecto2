export { MisPostulacionesPage } from './pages/MisPostulacionesPage';
export { PostulacionesTable } from './components/PostulacionesTable';
export { OfertasDisponiblesPage } from './pages/OfertasDisponiblesPage';
export { OfertaDisponiblePage } from './pages/OfertaDisponiblePage';
export { ExpedientePage } from './pages/ExpedientePage';
export { CargarDocumentoPage } from './pages/CargarDocumentoPage';
export { RevisionPostulacionesPage } from './pages/RevisionPostulacionesPage';
export { RevisionPostulacionPage } from './pages/RevisionPostulacionPage';
export { SubsanarRequisitoPage } from './pages/SubsanarRequisitoPage';
export { OfertasDisponiblesTable } from './components/OfertasDisponiblesTable';
export {
  listarMisPostulaciones,
  listarOfertasDisponibles,
  consultarOfertaDisponible,
  registrarPostulacion,
  consultarExpediente,
  cargarDocumento,
  rutaArchivoDocumento,
  obtenerPermisosMisPostulaciones,
} from './services/postulacionesService';
export type {
  DocumentoExpediente,
  ExpedienteDigital,
  ListaPaginada,
  OfertaDisponible,
  PermisosMisPostulaciones,
  PostulacionExpediente,
  PostulacionPropia,
  RequisitoExpediente,
  RequisitoOferta,
  TipoDocumentoPostulacion,
} from './types';
