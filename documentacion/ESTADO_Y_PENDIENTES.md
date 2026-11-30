# Estado y pendientes del proyecto

Este documento resume el avance conocido y las decisiones relevantes. `AGENTS.md`, los modelos aprobados y los requisitos consolidados siguen siendo las fuentes principales.

## 1. Estado de los casos de uso

- **CU1 – Gestión de Usuarios: parcialmente implementado.** Incluye registro público de postulantes, autenticación por sesión, consulta de cuenta y operaciones administrativas. Las pruebas automatizadas actuales pasan; no se declara CU1 completamente cerrado sin revisar de nuevo su verificación integral.
- **CU2 – Parametrización de Convocatorias: en desarrollo.** Hay gestión de convocatorias, ofertas, carreras y definición de requisitos por convocatoria. El catálogo general de turnos es un módulo transversal e independiente; no se atribuye su administración al mantenimiento de convocatorias. No se considera cerrado el ciclo de vida de convocatorias ni la verificación visual integral.
- **CU3–CU8: pendientes.** No forman parte de la implementación actual, salvo dependencias ya descritas en modelos.

## 2. Funcionalidades implementadas

- **Usuarios:** registro de postulantes con rol asignado por servidor y estado inicial pendiente; autenticación y cierre de sesión mediante Laravel Sanctum; listado, detalle, registro institucional y decisiones sobre cuentas postulantes según los privilegios existentes.
- **Convocatorias:** listado paginado, detalle y registro. El formulario de alta está separado del listado. La interfaz incluye ofertas y enlaces de configuración relacionados.
- **Ofertas de auxiliatura:** listado, detalle, registro y edición, con los tipos Cátedra y Sala de Cómputo, catálogos, áreas y bloqueo de cambios cuando la convocatoria está publicada.
- **Requisitos de convocatoria:** listado por convocatoria; alta, detalle y edición; definiciones reutilizables con copia de atributos en `Convocatoria_Requisito`; aplicación General, Cátedra o Sala de Cómputo; autorización por privilegios y bloqueo de cambios cuando la convocatoria está publicada. No se implementa eliminación ni verificación de requisitos.
- **Carreras:** listado, registro y edición.
- **Catálogo general de turnos:** listado paginado y filtrable, detalle, registro y edición de turnos todavía no asociados a ofertas. Se administra desde `/turnos`, de forma independiente de una convocatoria.
- **Frontend:** SPA React/TypeScript modular, navegación con React Router, servicios Axios y endpoints centralizados en `ApiEndpoints`; formularios con React Hook Form y Zod.

La persistencia y consulta visual satisfactoria de una convocatoria requieren una convocatoria existente. En la última revisión visual el listado estaba vacío; se comprobó el formulario y su validación, sin insertar datos de prueba.

## 3. Decisiones arquitectónicas obligatorias

Se mantienen las reglas detalladas de `AGENTS.md`, entre ellas:

- Organizar el frontend por funcionalidad y separar páginas, componentes y servicios cuando tengan responsabilidades distintas.
- Mantener separado el formulario de creación del listado y reutilizar los modos de creación, consulta y edición únicamente cuando los soporte la API y el caso de uso.
- Usar nombres de entidad en singular y colecciones en plural; los componentes usan PascalCase y sufijos descriptivos.
- Declarar componentes como funciones flecha y utilizar exportaciones nombradas.
- Centralizar las exportaciones públicas de cada módulo en su `index.ts`.
- Centralizar todas las rutas API en `ApiEndpoints`; conservar una única instancia Axios.
- Evitar fragmentar componentes sencillos y reutilizar componentes, servicios y utilidades existentes.

## 4. Decisiones de dominio confirmadas

- La convocatoria agrupa sus ofertas y configuración. Una oferta es de Cátedra o Sala de Cómputo; las áreas y ponderaciones corresponden a las ofertas de Sala de Cómputo.
- La configuración crítica se bloquea después de publicar la convocatoria.
- Los requisitos se reutilizan cuando corresponda. Cada convocatoria conserva una copia de la definición para mantener su histórico; su aplicación es general o específica por modalidad, sin crear una entidad `Modalidad` ni asignarla manualmente a cada oferta.
- La verificación de requisitos es independiente por postulación y requisito aplicable. Compartir evidencia no comparte la decisión de cumplimiento.
- La habilitación de postulantes y la revisión de expedientes pertenecen a casos de uso posteriores.
- Persona, Docente y Postulante mantienen las reglas de participación acordadas en la capa de negocio Laravel, sin triggers para esas reglas.
- La autorización utiliza `Usuario → Rol → Rol_Privilegio → Privilegio → Funcionalidad + Acción`; `Deny` prevalece y la ausencia de `Allow` explícito deniega.

Estas decisiones se contrastan con `CONTEXTO_PROYECTO.md`, el modelo conceptual disponible y el modelo físico V11. No se modifican los originales. La versión conceptual consolidada V2 referida en el contexto no se localizó; se consultó el modelo conceptual V3 disponible.

## 5. Funcionalidades pendientes y futuras

### Gestión de temas

- Requerimiento pendiente de implementar.
- No iniciar hasta contar con definición funcional y alcance aprobados.

### Menú dinámico por roles y privilegios

- Construir las opciones de navegación a partir de los privilegios efectivos del usuario.
- Ocultar opciones no autorizadas, manteniendo siempre la comprobación real en backend.
- Reutilizar el servicio y modelo de autorización actuales; no introducir un segundo mecanismo.

### Otras verificaciones pendientes

- Verificar creación persistente y consulta visual de una convocatoria real cuando haya datos disponibles, sin crear datos de prueba.
- La edición de convocatorias requiere soporte backend y privilegio correspondiente; la pantalla actual no debe fingir que puede guardar cambios.
- La consulta visual de detalle de convocatoria requiere un registro existente.
- Verificar visualmente la gestión de requisitos con una convocatoria existente; el entorno revisado no tenía convocatorias y no se añadieron datos de prueba.
- Definir si se permitirá eliminar una definición de requisito. La operación no está especificada y las verificaciones pueden referenciarla.

## 6. Próximos pasos

1. Continuar CU2 con las parametrizaciones aún pendientes propias de convocatorias y ofertas.
2. Verificar visualmente la persistencia y consulta de requisitos cuando exista una convocatoria para revisión sin insertar datos de prueba.
3. Mantener este resumen actualizado al cerrar cada bloque importante.

## 7. Verificación funcional de requisitos (2026-11-30)

### Pruebas automatizadas

- Se ejecutó `php artisan test --filter=RequisitosConvocatoriaCu2Test`: 6 pruebas aprobadas, 53 aserciones.
- `phpunit.xml` fuerza `APP_ENV=testing` y SQLite `:memory:`; estas pruebas no se consideran pruebas contra PostgreSQL.
- Los casos cubren los tres tipos de aplicación, aislamiento por convocatoria, reutilización de definiciones, validación, Allow/Deny, consulta y bloqueo tras publicación.

### Consultas funcionales de solo lectura contra PostgreSQL

- Laravel informó la conexión `pgsql` y la base `auxiliares_desarrollo`; una consulta ejecutada mediante el bootstrap de Laravel confirmó el driver y nombre de base efectivos.
- La consulta de datos encontró 0 convocatorias y 0 registros en `Convocatoria_Requisito`.
- No se registraron ni modificaron datos. Por tanto, no fue posible verificar operaciones reales de listar requisitos, registrar, consultar, editar o aislar cambios entre convocatorias en PostgreSQL.
- `php artisan db:show` mostró PostgreSQL, la base y 37 tablas, pero terminó con una excepción de presentación porque el PHP CLI no tiene habilitada la extensión `intl`. La verificación directa de conexión y datos sí se completó.

### Prueba visual en navegador

- En Chrome, con la aplicación y sesión ya abiertas en `http://127.0.0.1:8000/convocatorias`, se observó el listado vacío y sin mensaje de error; la sesión permitió cargar permisos y datos del listado.
- No se pudo abrir el detalle ni la gestión de requisitos porque no existe una convocatoria. No se verificaron visualmente las pantallas de listado, creación, consulta, edición, los tres valores del formulario, carga, validación o errores.
- No se realizaron escrituras en PostgreSQL ni se crearon datos ficticios.

### Pendientes de verificación

- Repetir el flujo visual y las operaciones de PostgreSQL cuando exista una convocatoria real adecuada y el usuario tenga privilegios explícitos de listar, consultar, registrar o editar.
- Antes de modificar registros reales, definir un procedimiento reversible aprobado: no existe una operación de eliminación de requisitos y esta verificación no alteró datos existentes.

## 8. Catálogo general de turnos

### Estructura y relaciones

- `Turno` tiene `id_turno`, `id_horario` y `id_aula`; se relaciona con `Horario` y `Aula`.
- `Oferta_Turno` relaciona turnos con ofertas de Sala de Cómputo. `Designacion` utiliza esa asociación; no se crea una relación entre turno y convocatoria ni se implementa la adjudicación.
- Las migraciones existentes crean estas tablas, claves foráneas y la unicidad del par `(id_horario, id_aula)`. No se creó una migración nueva.
- La inspección de catálogos PostgreSQL confirmó identidades `BY DEFAULT` en `Turno.id_turno`, `Horario.id_horario`, `Aula.id_aula` y `Oferta_Turno.id_oferta_turno`; las claves foráneas y la unicidad del par de Turno están presentes.
- Se detectó una diferencia de artefactos: el PUML físico marca `Aula.nombre` como único, mientras que SQL V11, la migración Laravel y PostgreSQL no tienen esa restricción. La aplicación reutiliza aulas con el mismo nombre en operaciones secuenciales; la falta de unicidad física deja un riesgo de duplicados concurrentes. No se alteró el esquema aprobado.

### Funcionalidad y reglas aplicadas

- El catálogo se mantiene global y no se crean turnos por convocatoria. La pantalla y API propias están en `/turnos` y `/api/turnos`.
- El formulario recibe hora de inicio, hora de fin y nombre del aula; Laravel crea o reutiliza las filas `Horario` y `Aula` dentro de la misma transacción, y crea la combinación `Turno`. No se agrega ningún atributo ni tabla.
- La condición confirmada para esta tarea, duración exacta de cuatro horas y ventana de disponibilidad 07:00–23:00, se valida en backend y frontend. Estas restricciones no están expresadas como CHECK en el modelo físico ni la migración.
- No se permite editar un turno que ya tenga una asociación `Oferta_Turno`, para evitar alterar retrospectivamente la franja usada por ofertas o designaciones. No se implementa eliminación.
- La autorización utiliza el servicio existente con la funcionalidad `Convocatorias` y las acciones existentes `Listar`, `Consultar`, `Registrar` y `Editar`. El catálogo actual no contiene una funcionalidad `Turnos`; no se agregaron funcionalidades, privilegios, roles ni asignaciones.

### Verificación

- `TurnosTest`: 6 pruebas aprobadas, 55 aserciones. La suite completa: 49 pruebas aprobadas, 340 aserciones. Se ejecutan en SQLite `:memory:` y cubren relaciones, reutilización, combinación duplicada, horario, validación, edición antes de asociación, bloqueo tras asociación y Allow/Deny.
- TypeScript, ESLint, Prettier, Laravel Pint, PHP lint, rutas API y build Vite aprobaron. Vite emitió advertencias no bloqueantes sobre comentarios PURE de Zod.
- Al inspeccionar PostgreSQL (`auxiliares_desarrollo`) los conteos de `Horario`, `Aula`, `Turno`, `Oferta_Turno` y `Designacion` fueron cero. No se hicieron escrituras en esa base.
- No se realizó prueba visual en navegador ni operaciones funcionales contra PostgreSQL porque los catálogos están vacíos. Las pantallas detalle/edición también quedan pendientes de registros reales. La ruta disponible es `http://127.0.0.1:8000/turnos`.
- Si se requiere que el catálogo de funcionalidades distinga `Turnos` de `Convocatorias`, esa definición de autorización debe aprobarse y configurarse aparte; esta implementación no inventa esa entrada.

## 9. Publicación de convocatorias

- R05 contempla la publicación y apertura como una operación explícita, separada del cierre por fecha, inicio de evaluación, publicación de resultados y finalización. El contexto del proyecto indica que publicar bloquea datos críticos y la configuración de ofertas y áreas.
- Se implementó `POST /api/convocatorias/{convocatoria}/publicar`. La transición permitida es únicamente desde estado vacío a `Publicada`; una repetición o cualquier otro estado no vacío recibe HTTP 409. La escritura se ejecuta en transacción y bloquea la fila de convocatoria.
- Condiciones comprobadas antes de publicar: al menos una oferta, una o más plazas por oferta, exactamente una especialización (Cátedra o Sala de Cómputo) por oferta, y ponderaciones de áreas de cada oferta de Sala de Cómputo que suman 100 %. Estas condiciones se apoyan en el modelo conceptual y en las validaciones existentes de ofertas. No se exige configurar requisitos ni fechas obligatorias porque las fuentes consultadas no establecen esas precondiciones.
- La operación requiere el privilegio explícito `Convocatorias / Publicar`; Deny sigue prevaleciendo sobre Allow y la ausencia de Allow deniega. El catálogo institucional consultado no contenía la acción `Publicar`; no se agregó al catálogo, no se crearon roles ni se asignaron privilegios. Hasta que el catálogo y un rol autorizado se configuren por el procedimiento institucional, la operación responde 403.
- La pantalla de detalle presenta la acción solo si el backend informa el permiso y el estado es vacío; pide confirmación, muestra progreso y actualiza el estado tras éxito. El backend conserva la autoridad de autorización.
- Se añadieron pruebas Feature de publicación exitosa, repetición, falta de oferta, privilegio ausente y precedencia Deny. La edición de ofertas después de publicar permanece cubierta por una prueba existente.
- No se encontró `CU2_Gestion_Convocatorias.puml` en las ubicaciones revisadas. La implementación se contrastó con el documento consolidado y los modelos conceptuales/físicos disponibles V3/V11. No se realizaron escrituras en PostgreSQL ni pruebas visuales en navegador durante esta implementación.
