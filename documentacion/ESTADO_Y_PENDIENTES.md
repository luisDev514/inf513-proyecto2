# Estado y pendientes del proyecto

## Correcciones de funcionalidades existentes (2026-12-16)

- El selector visual incluye las paletas Clásico, Adultos, Jóvenes y Niños; se agregó un control persistente de contraste alto compatible con los modos día/noche. Las preferencias se aplican antes de montar la SPA.
- Laravel y el entorno de ejemplo utilizan español como idioma y respaldo. Se añadieron mensajes de validación comunes y nombres legibles para campos; las reglas específicas conservan los mensajes ya definidos en cada formulario.
- Verificación: TypeScript, ESLint, Pint, diff check, dos pruebas focalizadas y build aprobaron. El build reportó advertencias no bloqueantes de anotaciones de Zod y tamaño del bundle.
- Dashboard de inicio conectado a un endpoint compacto, con filtros por convocatoria, tipo y oferta; indicadores, avance y tablas se devuelven por bloques autorizados y se calculan desde datos existentes. Incluye estado vacío y enlaces a reportes/seguimiento.
- Verificación del dashboard: DashboardTest aprobó 7 pruebas y 47 aserciones; typecheck, lint, Pint y build aprobaron. El bundle excede 500 kB y Zod conserva advertencias no bloqueantes.

## Cierre visual y preparación de despliegue (2026-11-30)

- Implementadas preferencias independientes de iluminación (día/noche) y paleta (Clásico/Adultos/Niños), guardadas en `localStorage` y aplicadas antes de cargar la SPA. Las seis combinaciones conservan las variables semánticas y las clases visuales existentes.
- La guía de despliegue está en `documentacion/DESPLIEGUE.md`; describe actualización segura de una instalación existente, build Vite, Laravel, PostgreSQL y configuración SPA para Apache y Nginx. No reinicializa la base ni vuelve a sembrar datos.
- `npm run typecheck` aprobó y `npm run build` completó en Vite 7.3.8. Rollup reportó dos comentarios `@__PURE__` de Zod removidos y el chunk JS supera 500 kB; ninguno bloquea la compilación. El sandbox dio `spawn EPERM` y el build se completó mediante ejecución autorizada fuera de él.
- `git diff --check` aprobó. No se modificó la migración local pendiente ni se incluyó en estos cambios.

Este documento resume el avance conocido y las decisiones relevantes. `AGENTS.md`, los modelos aprobados y los requisitos consolidados siguen siendo las fuentes principales.

## 1. Estado de los casos de uso

- **CU1–CU8: implementación funcional amplia, con brechas y validaciones pendientes.** Las funcionalidades principales y sus pantallas están implementadas; las secciones 10–15 registran sus pruebas y limitaciones específicas. Este resumen no implica cobertura completa de todos los requisitos consolidados.
- **CU1:** recuperación de contraseña, autenticación, registro y decisiones de cuentas están implementados. El módulo permite crear y editar docentes usando las entidades `Persona` y `Docente`; no ofrece baja porque V11 no define estado ni baja lógica para docentes.
- **CU2:** edición de convocatorias, asociaciones Carrera–Materia, áreas, requisitos, ofertas y turnos están implementados. Se puede iniciar la etapa de evaluación al vencer el cierre y la fecha configurada. La cancelación está limitada a convocatorias Publicadas antes de la fecha de evaluación y sin evaluaciones registradas.
- **CU3–CU8:** las funcionalidades principales cuentan con pruebas Feature. Se completaron la programación inicial de evaluaciones, carga/consulta autorizada de evidencia de examen y baja lógica de designaciones. Persisten algunas auditorías no soportadas por V11 y verificaciones visuales integrales.

## 2. Funcionalidades implementadas

- **Usuarios:** registro público de postulantes con rol asignado por servidor; autenticación, cierre de sesión y recuperación de contraseña; listado/detalle de cuentas, alta/edición de docentes, registro de cuenta institucional para docentes existentes y decisiones sobre cuentas postulantes según privilegios.
- **Convocatorias:** listado, alta, detalle, edición protegida, publicación, inicio de evaluación sujeto a fechas y cancelación protegida; ofertas y configuraciones relacionadas en páginas independientes.
- **Ofertas de auxiliatura:** listado, detalle, registro y edición, con los tipos Cátedra y Sala de Cómputo, catálogos, áreas y bloqueo de cambios cuando la convocatoria está publicada.
- **Requisitos de convocatoria:** listado por convocatoria; alta, detalle y edición; definiciones reutilizables con copia de atributos en `Convocatoria_Requisito`; aplicación General, Cátedra o Sala de Cómputo; autorización por privilegios y bloqueo de cambios cuando la convocatoria está publicada. No se implementa eliminación ni verificación de requisitos.
- **Carreras:** listado, registro y edición.
- **Catálogo general de turnos:** listado paginado y filtrable, detalle, registro y edición de turnos todavía no asociados a ofertas. Se administra desde `/turnos`, de forma independiente de una convocatoria.
- **Frontend:** SPA React/TypeScript modular, navegación con React Router, servicios Axios y endpoints centralizados en `ApiEndpoints`; formularios con React Hook Form y Zod.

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

### Brechas funcionales identificadas

- Confirmar en R05 que la política conservadora implementada (solo estado Publicada, antes de la fecha de evaluación y sin evaluaciones registradas) coincide con la transición aprobada; R05 no estuvo disponible en el repositorio para verificarla.

### Límites que requieren decisión del modelo

- La auditoría de la transcripción inicial de méritos y la identificación del usuario que publica resultados no están soportadas por las relaciones/campos de V11 descritos en este estado. No añadir entidades ni columnas sin aprobación del modelo.
- V11 no contiene entidades de visita ni log general; V4/V12 las aprobaron. V3/V11 permanecen intactos. V12 es estructural y se implementa mediante migración incremental no destructiva.

### Verificaciones y entregables pendientes

- Completar una revisión visual de los flujos con las cuentas y escenarios locales de demostración.
- Revisar accesibilidad integral; se agregó al layout el control de tamaño de texto Normal/Grande/Muy grande, persistente por navegador.
- Completar y revisar los entregables PUDS pendientes (especificaciones textuales de CU, diagrama general, paquetes/despliegue y manuales/informe según la rúbrica). Los diagramas actuales se describen como preliminares en `documentacion/modelos/README.md`.

## 6. Próximos pasos

1. Confirmar en R05 la transición de cancelación implementada, sin alterar V11.
2. Verificar en el entorno de demostración el contador por ruta base y revisar que los eventos de autenticación y operaciones se registren en el log de actividad.
3. Completar las verificaciones visuales y los entregables académicos que exija la rúbrica.

### Contador de visitas y log de actividad (2026-12-20)

- Se añadieron las tablas `Pagina` y `Log_Actividad` conforme a V12 mediante una migración incremental; `down` solo revierte estas dos tablas. En PostgreSQL se conserva `INET` y se aplican las restricciones de V12.
- El endpoint de contador acepta únicamente rutas base configuradas, incrementa una vez por ruta y sesión y devuelve el total. El footer común de la SPA muestra el total; rutas desconocidas o con raíz no registrada no se contabilizan.
- El middleware registra consultas y operaciones API con modelo, operación, estado, fecha, IP y usuario autenticado cuando existe. Login exitoso/fallido, cierre de sesión y restablecimiento de contraseña se registran explícitamente; no se almacenan secretos ni existe una operación ordinaria para alterar/eliminar logs.
- Prueba Feature focalizada: 3 pruebas y 12 aserciones aprobadas (incremento por sesión, rechazo de ruta con ID y registro de actividad API). Falta validación visual y ejecución en PostgreSQL de demostración.

### Código de carrera (2026-12-20)

- Carrera admite `codigo` nullable, único y de hasta 30 caracteres, igual que Materia. Está integrado en API, formulario, listado, búsqueda global y datos de demostración.
- Se versionaron los modelos como conceptual V5 y físico V13 sin sobrescribir V3/V4/V12. Una migración incremental añade la columna para conservar los datos existentes.
- Pruebas focalizadas de CRUD y búsqueda: 3 aprobadas, 29 aserciones. TypeScript, ESLint, Pint, Prettier y build aprobaron; el build conserva una advertencia de bundle sobre 500 kB.
- Migración aplicada únicamente a `auxiliares_desarrollo`; estado verificado como Ran. Los códigos existentes se mantienen NULL hasta que se editen o se ejecute el seeder local idempotente.

### Búsqueda global implementada

- Disponible desde el encabezado autenticado y la página `/buscar`; normaliza espacios, exige 2–100 caracteres, agrupa resultados por entidad, limita la vista inicial a cinco por grupo y permite ver más con paginación de 15.
- Busca usuarios por nombres, apellidos y nombre de usuario; docentes por nombres y apellidos; carreras por nombre; materias por código y nombre; áreas, aulas, tipos de laboratorio y documentales por nombre; requisitos por nombre/descripción; convocatorias por número, gestión y estado; ofertas por materia/laboratorio y convocatoria; turnos por aula; y postulaciones propias o visibles para revisión por persona, oferta y estado.
- Excluye correos, teléfonos, documentos de identidad, contraseñas, documentos de expediente, notas, resultados y auditorías. Los postulantes solo reciben sus postulaciones y ofertas publicadas abiertas en las que todavía no postularon.
- Cada grupo se filtra en el backend con sus privilegios efectivos. Se usan consultas `whereLike` de Laravel para que el motor aplique la sintaxis correspondiente; las pruebas Feature ejecutan contra SQLite y la configuración de aplicación usa PostgreSQL.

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
- La operación requiere el privilegio explícito `Convocatorias / Publicar`; Deny sigue prevaleciendo sobre Allow y la ausencia de Allow deniega. R05 respalda la acción, pero no define el rol institucional que debe ejecutarla. El comando local `local:preparar-acceso-pruebas` configura esta acción y su permiso Allow exclusivamente para el rol de pruebas visuales de desarrollo; no se agrega ningún privilegio a roles institucionales.
- En la conexión de desarrollo PostgreSQL `auxiliares_desarrollo` se agregó la acción `Publicar` y un privilegio `Allow` para `Convocatorias / Publicar`, asociado únicamente al rol `Pruebas visuales local inicial` (una cuenta). La consulta posterior confirmó que el servicio de autorización concede esa operación a ese rol. No se modificaron otros roles.
- Se creó el rol `Vice Decano` y se le asignó el mismo privilegio `Allow`, sin crear ni cambiar cuentas. Una comprobación de solo lectura confirmó la relación y el servicio de autorización efectivo para un usuario representativo no persistido. No hay todavía usuarios con ese rol.
- La consulta de solo lectura en la misma base encontró 1 Persona, 0 Docentes y 1 Usuario; no hay una persona docente disponible para registrar una cuenta institucional de forma real. No se insertaron personas, docentes ni usuarios ficticios.
- La pantalla de detalle presenta la acción solo si el backend informa el permiso y el estado es vacío; pide confirmación, muestra progreso y actualiza el estado tras éxito. El backend conserva la autoridad de autorización.
- Se añadieron pruebas Feature de publicación exitosa, repetición, falta de oferta, privilegio ausente y precedencia Deny; la autorización positiva HTTP utiliza el rol `Vice Decano` en el entorno aislado de pruebas. La edición de ofertas después de publicar permanece cubierta por una prueba existente.
- No se encontró `CU2_Gestion_Convocatorias.puml` en las ubicaciones revisadas. La implementación se contrastó con el documento consolidado y los modelos conceptuales/físicos disponibles V3/V11. La configuración del privilegio local sí escribió en la base de desarrollo, como se documenta arriba; no se probaron operaciones de publicación sobre convocatorias reales ni se hizo prueba visual.
- La identidad de las cuentas institucionales a las que se asignará el rol `Vice Decano` sigue pendiente. No se probó la publicación HTTP en PostgreSQL porque no existe una cuenta con ese rol ni convocatorias reales adecuadas. La autorización HTTP está verificada en Feature tests aislados. Para validar el formulario institucional con datos reales hace falta una Persona registrada como Docente y sin Usuario asociado.

## 10. CU3 — ofertas, postulaciones y expediente digital

- El listado de postulaciones solo devuelve registros de la persona autenticada. Las ofertas muestran únicamente convocatorias publicadas cuyo periodo de postulación está vigente, y se pueden consultar en detalle.
- El registro impide repetir la misma oferta, requiere el formulario oficial de méritos, respeta el máximo de postulaciones configurado por convocatoria (por defecto 4) y serializa las altas por convocatoria. Los registros rechazados no cuentan contra el máximo; la unicidad física sigue impidiendo postular de nuevo a la misma oferta.
- Al registrar cada postulación se crea una fila `Verificacion_Requisito` independiente para cada requisito General o aplicable a la modalidad. Las filas quedan pendientes; la revisión administrativa CU4 no se implementa aquí.
- Los documentos se guardan en el disco privado `local`. `Documento_Postulacion` mantiene un archivo por postulante, convocatoria y tipo documental; reemplazar sustituye el archivo, y al comenzar la evaluación se bloquean cargas/reemplazos. La descarga comprueba pertenencia al postulante.
- Los documentos se comparten por convocatoria y tipo; se enlazan a las verificaciones de cada postulación mediante `Verificacion_documento`. El tipo documental requerido para el formulario oficial se agrega con `TipoDocumentoCu3Seeder`; se aplica con `php artisan db:seed --class=TipoDocumentoCu3Seeder`. No se ejecutó el seeder ni se modificaron datos del entorno.
- Los requisitos y documentos se consultan desde `/api/postulaciones/convocatorias/{id}/expediente`. El listado `/mis-postulaciones`, `/postulaciones/ofertas`, el detalle de oferta, expediente y carga de documentos son páginas independientes dentro del layout compartido.
- `php artisan test --filter=PostulacionesCu3Test` cubre aislamiento, permisos, publicaciones/fechas, requisitos, límite, duplicados, mérito obligatorio, reutilización, reemplazo y descarga privada. No se ejecutaron migraciones ni se hizo comprobación visual.
- El catálogo de tipos documentales adicionales debe contener los tipos que coincidan con `tipo_acreditacion` de los requisitos reales; no se inventaron tipos. La base de desarrollo no se consultó porque PsySH no pudo iniciar dentro del sandbox.

### Organización de módulos y verificación pendiente

- Las pantallas de Usuarios y Postulaciones siguen ahora la organización modular existente, con páginas, componentes, servicios, tipos e índices de exportación cuando corresponden.
- La comprobación visual y funcional de `/mis-postulaciones` con una sesión postulante queda pendiente hasta que sea posible registrar cuentas de postulante y existan datos utilizables. No se han creado postulantes ni postulaciones ficticias.

### Convenciones visuales de administración

- El alta institucional de usuarios está en página independiente; los listados de Usuarios, Carreras, Convocatorias y Turnos comparten tabla y `Pagination.tsx`.
- La navegación administrativa carga al usuario autenticado y muestra módulos conforme a los privilegios disponibles; su validación visual final queda pendiente.
- Un estado nulo de convocatoria se presenta como «No publicada», coherente con la operación existente de publicación; no se agregan estados ni cambios de esquema.

## 11. CU4 — revisión de requisitos y habilitación

- Se añadieron endpoints administrativos de consulta paginada y filtrada, expediente individual, descarga de documentos vinculados, revisión independiente de requisitos y resolución de habilitación/rechazo. La autorización requiere `Postulaciones / Validar`; `Deny` continúa prevaleciendo mediante el gate existente.
- Las decisiones se guardan en `Verificacion_Requisito`; la habilitación se registra en la postulación solo cuando todos los requisitos están cumplidos. Las postulaciones habilitadas quedan bloqueadas para revisión adicional. No se añadieron entidades ni columnas.
- La subsanación valida propiedad, estado observado, tipo documental y plazo; sustituye el documento conforme a la regla sin versionado y mantiene la decisión individual. `AUXILIARIAS_SUBSANACION_HORAS` configura el plazo; el valor por defecto es 48 horas y el vencimiento se deriva de `fecha_verificacion`.
- El postulante ve estado, observaciones y vencimiento en su expediente, y puede cargar la subsanación dentro del plazo. La navegación administrativa depende de `Postulaciones / Validar`.
- El comando local de acceso incluye `Postulaciones / Listar` y `Postulaciones / Validar` para su rol de pruebas, y crea idempotentemente el tipo documental oficial de méritos. El comando no se ejecutó; no se alteraron datos del entorno.
- El puntaje de méritos queda para CU5 conforme a R17. El modelo V11 no enumera valores del campo estado ni fija un plazo en la base; se usaron las transiciones CU4 de observación, cumplimiento, habilitación y rechazo y configuración técnica compatible con el esquema.
- Verificación CU4/CU3, TypeScript, ESLint y Pint ejecutada al cierre; la compilación frontend no se ejecutó según la restricción vigente. La verificación visual con usuarios administrativos y postulantes reales sigue pendiente.

## 12. CU5 — méritos, asignación y evaluaciones

- Se implementó consulta y descarga autorizada del formulario oficial y registro del puntaje transcrito (0–40) para postulaciones habilitadas. El mismo puntaje se replica a las postulaciones de la persona dentro de la convocatoria y se copia al registrar postulaciones posteriores.
- Se implementó asignación de titular y suplente por oferta en Cátedra y por `Area_Oferta` en Sala de Cómputo, con control de duplicados y validación de docentes existentes.
- Los docentes autenticados consultan únicamente sus asignaciones y postulantes habilitados; pueden registrar una calificación 0–100 una sola vez para cada asignación autorizada. Se registra docente, usuario y fecha conforme a `Evaluacion`.
- El servicio `CalcularPuntajeExamen` calcula Cátedra como nota × 0,60 y Sala como suma ponderada de áreas × 0,60; mientras falte una calificación o asignación de área devuelve pendiente sin grabar cero. `Postulacion.puntaje_examen` se actualiza al completar todas las unidades.
- Las páginas CU5 están integradas al layout compartido mediante privilegios de `Meritos` y `Evaluaciones`; el comando local amplía esos permisos.
- No se modifica `Auditoria_Calificacion`: la funcionalidad CU5 no permite modificar notas. La auditoría de modificaciones corresponde a CU7.
- Verificación CU5: `EvaluacionesCu5Test` (5 pruebas, 22 aserciones) aprobada. Regresión CU3: `PostulacionesCu3Test` (11 pruebas, 72 aserciones) aprobada. `npm run typecheck`, `npm run lint` y Pint aprobados; no se ejecutó build.
- Pendiente una comprobación visual/navegador con cuentas docentes y ofertas habilitadas. No se ejecutaron seeders ni se modificaron datos reales.

## 13. CU6 — resultados, ranking y designaciones

- Se implementó el cálculo del resultado final para postulaciones habilitadas, reutilizando el puntaje de examen ya ponderado por CU5 y sumando méritos (0–40). El cálculo se bloquea si hay méritos o evaluaciones pendientes; las postulaciones no habilitadas quedan excluidas.
- Los cálculos se registran en `Ejecucion_Calculo_Resultados`. El ranking se consulta por oferta a partir de los resultados guardados, se ordena por puntaje descendente y asigna la misma posición en empates; no se persisten filas de ranking ni se resuelven empates automáticamente porque V11 y los requisitos no definen esa entidad ni ese criterio.
- La publicación de resultados es explícita y única. La consulta del postulante devuelve solo sus resultados publicados.
- Se implementaron designaciones manuales y consulta de plazas/designaciones con transacciones, control de capacidad y duplicados, postulación habilitada y permisos. Cátedra no admite turno; Sala de Cómputo exige un `Oferta_Turno` perteneciente a la oferta.
- Se impide cambiar méritos o notas mediante CU5 tras publicar resultados. El comando local de preparación amplía privilegios para consultar, calcular, publicar y registrar designaciones.
- El módulo React incorpora resultados/ranking, pendientes y empates, acciones de cálculo/publicación/finalización, designaciones y consulta propia; está integrado al layout con navegación por privilegios y paginación compartida.
- Verificación: `ResultadosCu6Test` (4 pruebas, 27 aserciones), `EvaluacionesCu5Test` (5 pruebas, 22 aserciones), `PostulacionesCu3Test` (11 pruebas, 72 aserciones), `npm run typecheck`, `npm run lint` y Pint ejecutados. No se ejecutó `npm run build` ni se modificó el esquema.
- Pendiente: verificación visual del flujo en navegador con datos y cuentas locales; la resolución de empates permanece manual y externa. No se ejecutó el comando de preparación ni se escribieron datos reales.

## 14. CU7 — seguimiento del proceso y auditoría de calificaciones

- Se incorporó seguimiento paginado por convocatoria con distribución de postulaciones por estado, avance de verificación de requisitos, méritos, evaluaciones, cálculo/publicación de resultados y disponibilidad de plazas. El detalle muestra avance y pendientes por oferta; los totales se derivan de las entidades existentes.
- Se agregó consulta de auditorías de calificaciones paginada, filtrable por convocatoria y postulación, con detalle de valores anterior/nuevo, justificación, fecha y usuario responsable. La consulta está protegida por `Auditoria / Listar`; no se exponen operaciones ordinarias de edición o borrado para estas filas.
- Se habilitó una única modificación justificada de una calificación existente, bajo `Evaluaciones / Modificar`, antes de publicar resultados. La transacción actualiza la nota y registra auditoría; se invalida el resultado final para requerir nuevo cálculo.
- El menú lateral expone seguimiento y auditoría por privilegio. El comando local de preparación incorpora `Proceso / Listar`, `Auditoria / Listar` y `Evaluaciones / Modificar`.
- Verificación: `GestionProcesoCu7Test` (4 pruebas, 17 aserciones), `ResultadosCu6Test` (4/27), `EvaluacionesCu5Test` (5/22), `PostulacionesCu3Test` (11/72), `npm run typecheck`, `npm run lint`, Prettier y Pint aprobados. No se ejecutó build ni se cambió el esquema.
- Limitación V11: `Auditoria_Calificacion` solo referencia `Evaluacion`; el modelo no permite registrar en ella la transcripción inicial de méritos. La publicación solo conserva fecha en `Convocatoria`, sin actor ni bitácora asociada. No se generaron auditorías ficticias ni se añadieron columnas/entidades; ampliar esos registros requiere una decisión de modelo aprobada.
- Pendiente: validación visual en navegador con una cuenta local que tenga privilegios de proceso/auditoría y registros de auditoría reales.
- Se añadió reprogramación transaccional de evaluaciones programadas con motivo, fecha anterior/nueva y usuario en `Reprogramacion_Evaluacion`; requiere `Evaluaciones / Reprogramar` y bloquea procesos publicados/finalizados. Debe existir una fecha programada previa.

## 15. CU8 — reportes y estadísticas

- Se agregó `/api/reportes`, protegido por `Reportes / Listar`, con filtros por convocatoria, tipo de auxiliatura y oferta. Las cifras se derivan de los datos existentes; no se persisten agregados.
- El reporte separa postulantes únicos de postulaciones y muestra ofertas, plazas, estados, habilitados/rechazados, evaluaciones registradas y pendientes, promedios/rangos solo de notas registradas, plazas cubiertas/vacantes, distribuciones por tipo, carrera, materia, laboratorio y turno, designaciones y rankings por oferta.
- El ranking y los puntajes finales se ocultan hasta publicar resultados. La distribución usa conteos distintos para evitar duplicar ofertas/postulaciones por relaciones académicas; los filtros vacíos devuelven indicadores cero y tablas sin datos.
- La interfaz `/reportes` incorpora selectores, indicadores, tablas, carga/error/sin datos y paginación compartida para ofertas detalladas. El menú y el comando local incluyen el privilegio `Reportes / Listar`.
- Verificación: `ReportesCu8Test` (3 pruebas, 20 aserciones); `PostulacionesCu3Test` (11/72), `EvaluacionesCu5Test` (5/22), `ResultadosCu6Test` (4/27), `GestionProcesoCu7Test` (4/17), TypeScript, ESLint, Prettier y Pint aprobados. No se ejecutó build ni se modificó el esquema.
- Pendiente: comprobación visual con cuentas/datos del entorno. La matriz CU8 deja formatos y métricas concretas abiertos; no se agregó exportación no especificada.

## Cierre CU1–CU2 (30-11-2026)

- CU1: recuperación y restablecimiento usando el broker nativo de Laravel con tokens en cache (60 min, limitación de solicitudes, uso único), endpoint sin enumeración de correos y páginas React enlazadas desde login. El registro público de postulantes y la creación institucional restringida a personas docentes existentes se conservan; se amplió cobertura de pruebas.
- CU2: edición protegida de convocatorias en página independiente, bloqueada tras publicación/cancelación o postulaciones existentes; asociaciones paginadas Carrera–Materia con asociación repetible entre carreras; catálogo paginado de áreas con alta, consulta/edición y uso en las opciones de evaluación. No se ofrece borrado de áreas porque V11 no define desactivación y hay referencias restrictivas.
- El helper local se mantiene idempotente y completa los privilegios exactos que declara; no crea equivalencias.
- Pendiente: verificación visual con cuentas locales y configurar el transporte de correo para envío real.
- Cierre de verificación: `php artisan test --compact` aprobó 92 pruebas y 587 aserciones. También aprobaron TypeScript, ESLint sin warnings y Prettier; Pint aprobó los archivos PHP pertinentes. El build se ejecutó posteriormente y su resultado se registra en la sección de cierre visual y despliegue.
- Configuración de correo: para entrega real definir las variables estándar `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION` y `MAIL_FROM_ADDRESS` en el entorno; el flujo usa el mailer existente.

## Cobertura de navegación administrativa

- Se reorganizó la navegación en grupos por responsabilidad y perfil, ocultando grupos sin opciones permitidas y conservando las opciones de postulante/evaluador.
- Se enlazaron requisitos y ofertas mediante listas paginadas de convocatoria que proveen contexto antes de abrir sus pantallas existentes.
- Se incorporaron la matriz dinámica de roles/privilegios y catálogos administrativos para materias, aulas, tipos de laboratorio, tipos documentales y requisitos. La matriz restringe delegación de privilegios y cambios al propio rol; las ediciones de catálogos con referencias existentes se bloquean.
- La entidad “Laboratorio” independiente no existe en V11; se muestra únicamente Tipo de laboratorio. Se actualizó el mecanismo local de preparación para otorgar privilegios del rol administrador de demostración sin tocar otros roles.
- Pruebas específicas CU1/CU2: 40 pruebas y 271 aserciones aprobadas. La suite completa, pruebas frontales y build se ejecutarán a continuación.
- Verificación final de cobertura: `php artisan test --compact` aprobó 94 pruebas y 600 aserciones; las pruebas CU1/CU2 de rol, autorización, catálogo y asociación aprobaron previamente (40/271). `npm run typecheck`, `npm run lint`, Prettier de frontend y Pint aprobaron.
- `npm run build` pasó al ejecutarse fuera del sandbox después de que la ejecución sandbox devolviera `spawn EPERM`. Vite reportó warnings de anotaciones `@__PURE__` en dependencias Zod y un bundle JS >500 kB; no impidieron el build.

## Preparación integral de demostración local (30-11-2026)

- `DatabaseSeeder` ejecuta `DatosDemostracionSeeder` únicamente en local/testing. `DatosInstitucionalesSeeder` es independiente y se ejecuta explícitamente con `php artisan db:seed --class=DatosInstitucionalesSeeder` sobre su propia base preparada.
- Seeder ejecutado dos veces en PostgreSQL local; conteos estables: 7 cuentas demo, 1 docente, 3 postulantes, 3 convocatorias demo, 5 ofertas, 8 postulaciones, 13 documentos ficticios, 5 evaluaciones, 4 auditorias y 1 designacion.
- Se verificó por el Gate `privilege` que las cuentas admin demo, decano, vicedecano, evaluador y postulante acceden a sus privilegios previstos; no se cambió el rol de la cuenta administrativa previa ni de usuarios ajenos.
- Las fechas se derivan de `now()` para tener oferta abierta y plazo de subsanación vigente. La convocatoria histórica publicada incluye empate, designación y plazas vacantes; la oferta abierta de Sala de Cómputo mantiene calificación pendiente.
- No se ejecutaron migraciones. No hay pruebas automatizadas específicas del seeder; se verificó su ejecución repetida, conteos, relaciones y autorización efectiva. `git diff --check` aprobó.

### Entregables académicos pendientes

La documentación disponible contiene requisitos consolidados, modelos conceptual y físico, y artefactos SQL. No se encontraron en `documentacion/` una memoria/informe académico final, manuales de usuario/administración ni diagramas de interacción por caso de uso; su exigencia y formato deben contrastarse con la rúbrica académica vigente. No son necesarios para ejecutar la aplicación.

## Revisión rápida de consistencia de modelos y cambios recientes (21-12-2026)

- V4/V12 ya modelan los elementos usados recientemente (`Oferta_Turno`, `Turno`, `Designacion`, `Evaluacion` y fechas de convocatoria). No se modificó la estructura física y no se creó una versión física nueva.
- En designaciones, la aplicación muestra turnos globales de catálogo y materializa la relación existente `Oferta_Turno` al guardar. Esto conserva el esquema, pero permite turnos sin filtro por oferta/tipo de laboratorio.
- `fecha_publicacion_resultados` y `fecha_finalizacion` representan valores programados en formularios y se reemplazan por marcas efectivas al publicar/finalizar. V12 solo tiene un atributo para cada concepto, por lo que no conserva por separado ambas fechas.
- Las notas de evaluadores permanecen en `Evaluacion`; el examen ponderado y resultado final se persisten en `Postulacion`. No se añadió historial de notas ni entidad de resultados.
- Verificación limitada: TypeScript aprobó. Las pruebas CU6 están bloqueadas por un esquema de prueba SQLite desactualizado que omite columnas de fechas; no se declara una verificación integral.
