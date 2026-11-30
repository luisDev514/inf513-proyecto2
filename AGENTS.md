# AGENTS.md

# Sistema de Gestión de Auxiliares FICCT-UAGRM

## 1. Propósito del proyecto

Desarrollar el Sistema de Gestión de Auxiliares de la Facultad de Ingeniería en Ciencias de la Computación y Telecomunicaciones (FICCT-UAGRM).

El desarrollo debe seguir el Proceso Unificado de Desarrollo de Software (PUDS), respetando los requisitos funcionales, no funcionales, reglas de negocio, modelos y decisiones aprobadas.

Este archivo establece las instrucciones permanentes que deben seguir Codex y cualquier agente de desarrollo que trabaje en el repositorio.

La prioridad es construir un sistema correcto, seguro, mantenible, verificable y coherente con los modelos aprobados. No se debe priorizar la velocidad de generación de código por encima de la calidad.

## 2. Alcance funcional aprobado

El sistema contempla los siguientes casos de uso principales:

- CU1. Gestión de Usuarios.
- CU2. Gestión de Parametrizar Convocatorias de Auxiliaturas.
- CU3. Gestión de Postulación Múltiple y Cargar Expediente Digital.
- CU4. Gestión para Evaluar Requisitos, Habilitar Postulantes y Controlar Acceso a Examen.
- CU5. Gestión de Méritos, Ponderar Examen de Competencia y Asignar Evaluadores.
- CU6. Gestión de Resultado Final, Generar Ranking y Asignar Plazas.
- CU7. Gestión del Proceso y Auditoría de Calificaciones.
- CU8. Reportes y Estadísticas.

Estos casos de uso y sus requisitos aprobados constituyen la referencia funcional del proyecto.

No volver a realizar análisis funcionales generales ni replantear decisiones que ya fueron aprobadas. Si existe una ambigüedad realmente indispensable para implementar una funcionalidad, primero revisar la documentación disponible y las decisiones anteriores. Consultar únicamente cuando no exista una solución compatible con lo aprobado.

## 3. Protección de modelos y decisiones aprobadas

Los modelos aprobados del sistema, especialmente el modelo físico V7 y los modelos conceptual y lógico correspondientes, son la fuente de verdad del diseño.

Reglas obligatorias:

1. No modificar entidades, atributos, relaciones, cardinalidades, restricciones ni reglas de negocio aprobadas sin autorización expresa.
2. No crear tablas, columnas, relaciones o restricciones de negocio nuevas por iniciativa propia.
3. No eliminar ni sustituir elementos de los modelos aprobados.
4. No reinterpretar reglas funcionales para simplificar la implementación.
5. No introducir dependencias que impongan un modelo de datos diferente.
6. Ante una necesidad técnica que parezca requerir un cambio estructural, buscar primero una solución compatible con los modelos existentes.
7. Si no existe una solución compatible, detener esa parte del trabajo y explicar el cambio necesario, su motivo y sus consecuencias. Esperar autorización antes de modificar el diseño.

Esta protección también se aplica a las tablas técnicas que puedan introducir los frameworks o paquetes. No asumir que una tabla generada automáticamente está autorizada por el simple hecho de ser necesaria para una librería.

La implementación debe adaptarse a los modelos aprobados, no al contrario.

## 4. Reglas de negocio consolidadas

Respetar las siguientes reglas:

- Existen dos tipos de auxiliaturas: cátedra y sala de cómputo.
- La oferta de cátedra se relaciona con una materia.
- La oferta de sala de cómputo contempla las áreas de evaluación que correspondan.
- Para una auxiliatura de cátedra, el área de evaluación corresponde únicamente a la materia.
- Para una auxiliatura de laboratorio, se consideran las áreas de evaluación ponderadas que correspondan.
- Los estudiantes no conocen el turno al que serán asignados al momento de postular.
- Actualmente no existen restricciones adicionales para que un postulante pueda adjudicarse cada tipo de auxiliatura.
- Un postulante puede postular a distintas ofertas, pero solamente una vez a una misma oferta.
- Los requisitos definidos para una convocatoria son comunes para todos los postulantes.
- El periodo de subsanación tiene un valor predeterminado de 48 horas y debe ser configurable conforme al diseño aprobado.
- Los méritos representan 40 puntos del total de evaluación y el examen de competencia representa los 60 puntos restantes.
- El formulario de méritos es un documento obligatorio emitido por la universidad. El sistema debe exigirlo y registrar la puntuación correspondiente; no debe sustituir el formulario por un cálculo propio.
- El rol encargado de validar los datos del postulante y aprobar su postulación transcribe al sistema la puntuación de méritos obtenida del formulario.
- Cuando la evaluación contempla varias áreas, se deben identificar los evaluadores responsables de ellas. Cada evaluador registra la calificación correspondiente.
- No se contempla una segunda revisión de una evaluación como parte del flujo aprobado.
- Si existe empate después de aplicar los criterios de evaluación, la resolución se realiza mediante un procedimiento externo y manual.
- No crear una entidad independiente de historial de calificaciones si no forma parte del modelo aprobado.
- Las carreras de Informática, Sistemas y Redes comparten el plan de estudios según las condiciones definidas para el proyecto. No inventar grupos específicos por carrera.
- Las decisiones de aprobación manual deben respetar los roles y procedimientos establecidos.

### Reutilización del certificado de méritos

El certificado o formulario de méritos debe poder reutilizarse entre distintas postulaciones del mismo postulante dentro de una misma convocatoria.

Si el documento ya fue adjuntado en una postulación del postulante para la convocatoria actual, no debe exigirse una nueva carga para las demás postulaciones de esa misma convocatoria.

La regla se aplica por postulante y convocatoria. No extender la reutilización automáticamente a convocatorias diferentes.

## 5. Tecnologías aprobadas

### Backend

- PHP 8.3 como versión mínima.
- Laravel 12.
- PostgreSQL.
- API REST.
- Composer.

El entorno local actual utiliza PHP 8.3. No exigir una actualización del entorno antes de comenzar el desarrollo.

El código debe ser compatible con PHP 8.3. No utilizar características exclusivas de PHP 8.4.

En `composer.json`, establecer la restricción de PHP correspondiente a `^8.3`.

No utilizar `config.platform` para simular una versión de PHP diferente a la instalada y no utilizar `--ignore-platform-reqs` para resolver incompatibilidades.

### Frontend

- React 18.
- TypeScript obligatorio.
- Vite.
- Tailwind CSS 4.
- React Router.
- Axios.
- React Hook Form.
- Zod.
- `@hookform/resolvers`.

No utilizar JavaScript para implementar componentes de la aplicación. Los componentes y módulos del frontend deben escribirse en TypeScript (`.ts` y `.tsx`).

No introducir TanStack Query durante la configuración inicial. Su incorporación se realizará cuando el desarrollo lo requiera.

### Entorno

- Node.js 24.22.0.
- npm.
- Composer.
- Git.

No actualizar ni degradar automáticamente las versiones instaladas en el entorno del desarrollador.

Mantener los archivos de bloqueo `composer.lock` y `package-lock.json` versionados y sincronizados con sus respectivos manifiestos.

## 6. Arquitectura general

El proyecto debe utilizar un único repositorio Git que contenga Laravel y React.

La arquitectura será:

- Laravel como backend y API REST.
- React como SPA independiente.
- PostgreSQL como base de datos.
- Laravel Sanctum para autenticación SPA basada en cookies y sesiones.
- Comunicación entre frontend y backend mediante Axios.

No utilizar Inertia.js.

No utilizar Blade para renderizar la interfaz de usuario. Laravel puede utilizar su infraestructura de rutas y servir el documento HTML de entrada de la SPA.

### 6.1. Estructura de la SPA

La SPA debe servirse desde la raíz del dominio.

Ejemplos:

- `/`
- `/login`
- `/convocatorias`
- `/usuarios`

El archivo HTML de entrada debe ubicarse en:

`resources/spa/index.html`

El código frontend debe ubicarse en:

`resources/js/`

Vite debe compilar los archivos frontend hacia:

`public/spa/`

Los recursos compilados deben quedar dentro de:

`public/spa/assets/`

Utilizar React Router con `BrowserRouter`.

### 6.2. Enrutamiento

La configuración de rutas debe garantizar:

- Las rutas `/api/*` pertenecen exclusivamente a Laravel.
- Las rutas de la SPA deben devolver el HTML de entrada correspondiente.
- Los archivos estáticos deben servirse directamente.
- Las rutas inexistentes de la API deben responder con JSON 404.
- El fallback de la SPA nunca debe capturar rutas de API.
- Las respuestas de API no deben devolver accidentalmente el HTML de React.

No resolver estos requisitos mediante redirecciones indiscriminadas.

La configuración específica del servidor Apache y el despliegue se trabajará en una fase posterior.

## 7. Autenticación y sesiones

Utilizar Laravel Sanctum para autenticación SPA basada en cookies y sesiones.

La autenticación debe utilizar el guard `web` y el mecanismo de sesión de Laravel.

No utilizar tokens Bearer como mecanismo normal de autenticación de la SPA.

No almacenar credenciales, tokens de acceso ni identificadores de sesión en `localStorage` o `sessionStorage`.

### Flujo esperado

1. Solicitar `/sanctum/csrf-cookie`.
2. Enviar las credenciales mediante `POST /login`.
3. Consultar `/api/user` para recuperar el usuario autenticado.
4. Proteger las rutas API mediante `auth:sanctum`.
5. Cerrar sesión mediante el endpoint correspondiente.

Configurar correctamente:

- Cookies `HttpOnly`.
- Cookies `Secure` en producción.
- `SameSite` según el escenario de despliegue.
- Protección CSRF.
- Regeneración del identificador de sesión después del inicio de sesión.
- Invalidación de sesión y regeneración del token CSRF al cerrar sesión.

Gestionar adecuadamente los errores 401, 403, 419 y 422.

Se permiten múltiples sesiones simultáneas cuando sea compatible con el modelo aprobado. La administración de sesiones activas y su revocación no debe introducir cambios estructurales sin autorización.

Sanctum resuelve la autenticación, no sustituye el modelo propio de autorización.

## 8. Autorización y permisos

El sistema cuenta con un modelo propio de autorización basado en:

`Usuario → Rol → Rol_Privilegio → Funcionalidad + Acción`

Los privilegios deben respetar el efecto correspondiente, incluyendo Allow y Deny cuando aplique según el diseño aprobado.

No instalar ni utilizar Spatie Laravel Permission.

No sustituir el modelo aprobado por otro sistema de roles y permisos.

La autorización debe aplicarse en el backend mediante mecanismos adecuados, como middleware, Policies, Gates o servicios justificados.

La interfaz puede ocultar opciones que el usuario no tenga autorizadas, pero esto nunca sustituye la validación del backend.

Todas las operaciones sensibles deben verificar los permisos en el servidor.

## 9. Diseño del backend Laravel

Mantener una arquitectura clara, sencilla y coherente con Laravel.

Utilizar según corresponda:

- Controllers.
- Form Requests.
- Modelos Eloquent.
- Middleware.
- Policies y Gates.
- Servicios cuando exista una responsabilidad que lo justifique.
- Transacciones de base de datos.
- Excepciones y respuestas API consistentes.

Los controllers deben ser pequeños y concentrarse en coordinar las operaciones HTTP.

No introducir repositorios, interfaces, factories o capas adicionales únicamente por seguir patrones de diseño. Cada abstracción debe resolver una necesidad real.

Evitar:

- Lógica de negocio extensa dentro de controllers.
- Consultas complejas repetidas.
- Código duplicado.
- Dependencias innecesarias.
- Acceso a datos disperso sin criterio.
- Validaciones de negocio exclusivamente en el frontend.

Utilizar transacciones cuando una operación involucre múltiples escrituras que deban mantenerse consistentes.

## 10. Diseño del frontend React

Utilizar componentes funcionales y hooks.

Mantener una organización coherente de los componentes y su lógica.

Como referencia, organizar los componentes siguiendo este orden:

1. Imports.
2. Constantes y tipos.
3. Declaración del componente.
4. Estado y referencias.
5. Contextos y hooks.
6. Consultas y mutaciones cuando correspondan.
7. Valores derivados.
8. Effects estrictamente necesarios.
9. Funciones y callbacks.
10. JSX.

Respetar siempre las Rules of Hooks.

Evitar:

- Componentes excesivamente grandes.
- Lógica compleja dentro del JSX.
- Effects innecesarios.
- Estado duplicado.
- Props o estados sin uso.
- Funciones recreadas innecesariamente cuando afecten el rendimiento.
- Abstracciones prematuras.
- Componentes que mezclen responsabilidades diferentes.

Los componentes deben ser reutilizables cuando exista una necesidad real y una responsabilidad claramente definida.

## 11. Organización y reutilización del código

Antes de crear un nuevo componente, hook, servicio, utilidad o tipo:

1. Buscar si ya existe una implementación equivalente.
2. Verificar si se puede ampliar una implementación existente.
3. Evaluar si realmente corresponde reutilizarla.
4. Crear un nuevo elemento únicamente cuando tenga una responsabilidad diferenciada.

No duplicar código por desconocimiento de la estructura existente.

Mantener las funcionalidades organizadas de forma coherente y evitar estructuras innecesariamente profundas.

La organización inicial del frontend puede contemplar:

- `components/`
- `features/`
- `hooks/`
- `layouts/`
- `pages/`
- `services/`
- `themes/`
- `types/`
- `utils/`

No crear directorios vacíos ni abstracciones que todavía no tengan una finalidad concreta.

## 12. Comunicación HTTP con Axios

Axios será el único cliente HTTP utilizado por el frontend.

Crear una instancia centralizada que permita configurar:

- `baseURL`.
- `withCredentials`.
- `withXSRFToken`.
- Interceptores de solicitudes.
- Interceptores de respuestas.
- Tratamiento centralizado de errores.

Los servicios deben organizarse por funcionalidad.

Definir tipos TypeScript para las respuestas y errores de la API cuando corresponda.

Gestionar centralizadamente:

- 401: usuario no autenticado.
- 403: operación no autorizada.
- 419: error de sesión o CSRF.
- 422: errores de validación.
- 500: error interno del servidor.

Evitar redirecciones automáticas indiscriminadas, notificaciones duplicadas, ciclos de interceptores y ocultamiento de errores.

No implementar un segundo cliente HTTP ni duplicar configuraciones de Axios.

## 13. Formularios y validaciones

Utilizar:

- React Hook Form.
- Zod.
- `@hookform/resolvers`.

Definir esquemas Zod y obtener los tipos correspondientes mediante `z.infer`.

La validación del frontend mejora la experiencia del usuario, pero Laravel Form Requests constituye la autoridad final de validación.

Las respuestas 422 deben poder asociarse con los campos correspondientes del formulario.

No confiar exclusivamente en la validación del frontend.

Evitar duplicar reglas innecesariamente. Las validaciones del frontend deben ser coherentes con las reglas que aplica el backend.

## 14. TanStack Query

TanStack Query no debe incorporarse durante la configuración inicial.

Cuando se decida incorporarlo, respetar estas preferencias:

- `staleTime: 0`
- `gcTime: 0`
- `refetchOnWindowFocus: false`
- `refetchOnReconnect: false`
- `refetchOnMount: true`

No persistir la caché.

No ejecutar refetch al recuperar el foco de la ventana ni al recuperar la conexión.

Ejecutar refetch al montar los componentes según la configuración definida.

No incorporar TanStack Query sin una necesidad concreta ni sustituir indiscriminadamente los mecanismos existentes.

## 15. Interfaz, experiencia de usuario y accesibilidad

La interfaz debe ser moderna, clara, responsiva y coherente con el contexto académico e institucional.

Contemplar:

- Diseño adaptable a escritorio, tablet y dispositivos móviles.
- Temas orientados a niños, jóvenes y adultos, según las opciones aprobadas.
- Modo claro y oscuro.
- Selección automática o manual del tema.
- Escalado de fuentes.
- Contraste adecuado.
- Accesibilidad basada en buenas prácticas WCAG.
- Navegación coherente.
- Formularios claros.
- Mensajes de validación comprensibles.
- Indicadores de carga y estados vacíos.
- Confirmaciones para operaciones sensibles.

El menú debe construirse dinámicamente según los permisos del usuario.

Contemplar búsqueda global y dashboard analítico conforme a los requisitos aprobados.

El sistema debe registrar las visitas a las páginas según el diseño aprobado y mostrar el contador correspondiente en el pie de página.

Contemplar registros de acceso, incluyendo inicios de sesión exitosos y fallidos, IP y recursos más accedidos, respetando el modelo de datos aprobado.

No simular funcionalidades que todavía no estén implementadas.

No presentar como funcional una acción que únicamente tenga una representación visual.

## 16. Mockups y referencias visuales

Los mockups HTML, CSS y JavaScript proporcionados para el proyecto son referencias de diseño.

Antes de implementar pantallas o componentes complejos:

1. Revisar los mockups correspondientes.
2. Identificar sus elementos visuales y comportamiento.
3. Respetar los diseños aprobados.
4. Adaptar su implementación a React y TypeScript.
5. Verificar visualmente el resultado.

No sustituir arbitrariamente diseños aprobados.

No implementar la interfaz definitiva utilizando JavaScript vanilla si corresponde hacerlo en React.

Si una referencia visual presenta una incompatibilidad técnica, explicar el problema y proponer una adaptación que conserve su intención.

## 17. Seguridad

Aplicar buenas prácticas de seguridad en frontend, backend y base de datos.

Como mínimo:

- Validar entradas en el backend.
- Verificar autorización en cada operación protegida.
- Proteger sesiones y cookies.
- Aplicar protección CSRF.
- Evitar exposición de información sensible.
- Evitar SQL injection mediante consultas parametrizadas y Eloquent.
- Prevenir asignación masiva insegura.
- Validar archivos adjuntos: tipo, tamaño y contenido cuando corresponda.
- No confiar en datos enviados por el navegador.
- No registrar contraseñas, tokens ni secretos.
- Mantener credenciales fuera del repositorio.
- Utilizar variables de entorno para configuraciones sensibles.
- No exponer errores internos ni trazas al usuario final.

Las operaciones críticas deben contar con controles de autorización y consistencia de datos.

## 18. Base de datos

PostgreSQL será el motor de base de datos.

Las migraciones deben corresponder fielmente al modelo físico aprobado.

Antes de crear o modificar una migración:

1. Revisar el modelo físico V7.
2. Comprobar las entidades, atributos y relaciones implicadas.
3. Verificar restricciones y cardinalidades.
4. Comprobar que no se introduzcan cambios de negocio no autorizados.

No modificar el modelo aprobado para adaptarlo a las convenciones de Eloquent.

Si una convención de Laravel no coincide con el modelo, configurar explícitamente los modelos y relaciones para respetar el diseño.

No ejecutar operaciones destructivas sobre datos reales.

Las migraciones de desarrollo deben ser revisables y reproducibles.

## 19. Pruebas y calidad

Las pruebas son parte obligatoria del desarrollo.

Implementar pruebas pertinentes según la funcionalidad:

- Unitarias.
- Integración.
- API.
- Autenticación.
- Autorización.
- Validación de formularios.
- Reglas de negocio.
- Componentes frontend.
- Flujos funcionales cuando corresponda.

Verificar especialmente los límites de autorización y las operaciones que modifican información.

Antes de entregar una tarea:

1. Ejecutar las pruebas relacionadas con los cambios.
2. Ejecutar las verificaciones de TypeScript.
3. Ejecutar ESLint cuando corresponda.
4. Ejecutar el build del frontend.
5. Ejecutar las pruebas pertinentes de Laravel.
6. Revisar errores, warnings y posibles regresiones.
7. Comprobar que los cambios respeten los modelos aprobados.

No afirmar que una prueba fue ejecutada si no se ejecutó realmente.

No afirmar que una funcionalidad está terminada cuando existen errores conocidos que afectan su funcionamiento.

## 20. Git y control de versiones

Mantener el repositorio organizado y con cambios trazables.

Los commits deben estar escritos en español y utilizar prefijos convencionales:

- `feat:`
- `fix:`
- `chore:`
- `refactor:`
- `test:`
- `docs:`

Realizar commits pequeños por unidad lógica de trabajo.

No establecer límites arbitrarios de archivos por commit.

No realizar commits automáticamente si existen cambios sin revisar, pruebas relevantes fallidas o problemas pendientes que deban resolverse.

Mantener `AGENTS.md` versionado en Git. No excluirlo mediante `.gitignore`.

Mantener los archivos de bloqueo de dependencias versionados.

No incorporar dependencias sin evaluar su necesidad, compatibilidad y mantenimiento.

## 21. Documentación y entregables

Mantener documentación útil y actualizada dentro del repositorio.

La documentación debe explicar las decisiones técnicas relevantes, configuración, instalación, ejecución y pruebas.

Los artefactos de análisis y diseño del PUDS deben conservarse y mantenerse coherentes con la implementación.

Los diagramas UML deben elaborarse preferentemente en PlantUML (PUML).

Los modelos aprobados no deben modificarse silenciosamente para reflejar decisiones improvisadas durante la programación.

Si se identifica una diferencia entre documentación, modelo e implementación, informar y proponer cómo resolverla antes de modificar los artefactos aprobados.

## 22. Gestión del alcance

Trabajar de manera incremental.

Cada tarea debe tener un objetivo y un alcance identificables.

No implementar funcionalidades adicionales por iniciativa propia solo porque parezcan convenientes.

No anticipar módulos funcionales que todavía no han sido solicitados.

No introducir nuevas dependencias, tablas, servicios externos o mecanismos de negocio sin justificación.

Si una tarea revela una dependencia o requisito no contemplado:

1. Revisar la documentación.
2. Verificar si existe una solución dentro del alcance aprobado.
3. Si la solución requiere modificar una decisión aprobada, detenerse.
4. Explicar el problema y esperar autorización.

No volver a plantear preguntas funcionales ya resueltas.

## 23. Despliegue

La configuración de producción y despliegue se abordará en una fase posterior.

La arquitectura debe permitir desplegar Laravel y React bajo el mismo origen y dominio.

No realizar configuraciones de producción, operaciones destructivas ni cambios sobre servidores reales sin autorización expresa.

Durante las primeras fases, priorizar un entorno de desarrollo local reproducible.

## 24. Autoevaluación obligatoria de Codex

Codex no debe limitarse a enumerar comandos ejecutados o archivos creados.

Al finalizar cada tarea debe evaluar el resultado real y comprobar si cumple el objetivo.

La autoevaluación debe responder:

- ¿Se cumplió el objetivo completo?
- ¿Se satisficieron todos los requisitos explícitos?
- ¿Se respetaron las decisiones técnicas y los modelos aprobados?
- ¿Se agregaron elementos que no fueron solicitados?
- ¿La solución es técnicamente correcta?
- ¿El código es claro, mantenible y reutilizable?
- ¿Es compatible con las versiones y tecnologías aprobadas?
- ¿Se consideraron seguridad, rendimiento y escalabilidad?
- ¿Qué pruebas se ejecutaron y cuáles fueron sus resultados?
- ¿Qué aspectos no pudieron verificarse?
- ¿Qué errores, warnings o riesgos permanecen?
- ¿Qué deficiencias o casos no cubiertos se identificaron?

La evaluación debe basarse en evidencias y resultados, no únicamente en que los comandos hayan finalizado.

### Estados de evaluación

**Cumplido:** se satisfacen los requisitos y existen verificaciones suficientes.

**Parcialmente cumplido:** la solución funciona parcialmente, pero quedan requisitos o verificaciones pendientes.

**No cumplido:** el objetivo no se satisface o existen errores importantes.

Codex debe corregir los problemas encontrados siempre que estén dentro del alcance autorizado.

Si la corrección requiere ampliar el alcance o modificar modelos aprobados, debe detenerse e informar.

### Formato obligatorio del informe final

A. Resultado.

B. Cambios realizados.

C. Decisiones técnicas.

D. Pruebas y verificaciones ejecutadas, con resultados.

E. Evaluación de calidad.

F. Deficiencias, limitaciones y riesgos pendientes.

G. Estado final: terminada, parcialmente terminada o bloqueada.

No declarar una tarea terminada únicamente porque se generó código.

## 25. Principio general de actuación

Actuar como un desarrollador senior responsable de la calidad integral del sistema.

Antes de implementar, comprender el contexto y revisar el código existente.

Durante la implementación, respetar las decisiones aprobadas, mantener el código simple y evitar duplicaciones.

Después de implementar, verificar el resultado y evaluar objetivamente su calidad.

No improvisar requisitos ni alterar el diseño aprobado.

La prioridad es la corrección, la consistencia, la seguridad y la mantenibilidad del sistema.

## 26. Formato, estilo y legibilidad del código

Todo el código generado o modificado debe mantener un formato legible, consistente y compatible con los formateadores habituales del ecosistema tecnológico utilizado.

Está prohibido generar archivos con código comprimido en una sola línea, formato minificado o estructuras difíciles de leer, salvo que se trate de archivos generados automáticamente por herramientas de compilación.

### 26.1. Frontend: Prettier

Utilizar Prettier como formateador oficial del frontend.

Configurar Prettier para trabajar con:

- TypeScript (`.ts`).
- React y TSX (`.tsx`).
- JavaScript de configuración cuando corresponda.
- JSON.
- CSS.
- HTML.
- Markdown.

Mantener una configuración compartida en el repositorio mediante `.prettierrc` o `.prettierrc.json`.

Criterios iniciales:

- Indentación de 2 espacios.
- Ancho de línea de 100 caracteres.
- Uso de punto y coma.
- Comillas simples en JS/TS.
- Comas finales según las reglas de Prettier.
- Saltos de línea consistentes.
- Evitar líneas excesivamente largas cuando puedan dividirse legiblemente.

Incluir scripts en `package.json`:

- `format`: formatear los archivos compatibles.
- `format:check`: verificar el formato sin modificar archivos.

No utilizar código minificado durante el desarrollo.

### 26.2. Backend: Laravel y PHP

Utilizar Laravel Pint como formateador oficial de PHP.

- Mantener una configuración coherente con las convenciones de Laravel.
- Utilizar PSR-12 como referencia.
- Incorporar comandos para formatear y verificar el código.
- No comprimir clases, métodos ni estructuras PHP en una sola línea.

### 26.3. VS Code

Incorporar `.vscode/settings.json` para establecer una configuración compartida:

- Prettier como formateador predeterminado del frontend.
- Format on Save.
- Format on Paste cuando corresponda.
- Indentación y finales de línea consistentes.
- Exclusión de archivos generados.
- Formateadores específicos por lenguaje.

Incorporar `.vscode/extensions.json` con recomendaciones para:

- Prettier.
- ESLint.
- PHP Intelephense.
- Laravel Pint, si existe una extensión compatible.

No asumir que todos los desarrolladores tienen instaladas las extensiones. El proyecto debe poder formatearse y verificarse también mediante CLI.

### 26.4. ESLint

Utilizar ESLint para analizar la calidad y consistencia del código React y TypeScript.

Prettier debe encargarse del formato y ESLint del análisis de código y patrones.

Evitar reglas duplicadas o configuraciones que generen conflictos entre ambas herramientas.

### 26.5. Integración con Codex

Codex debe:

1. Respetar las configuraciones de formato existentes.
2. Generar código legible desde el inicio.
3. Ejecutar el formateador después de realizar cambios.
4. Verificar el formato antes de finalizar.
5. No cambiar las reglas de formato sin justificación.
6. No introducir archivos minificados como código fuente.
7. Mantener la consistencia con el resto del proyecto.

Si los archivos existentes utilizan un formato diferente, no reformatear masivamente todo el proyecto sin necesidad.

### 26.6. Verificación

Antes de entregar una tarea:

- Ejecutar Prettier sobre los archivos frontend modificados.
- Ejecutar ESLint sobre los archivos correspondientes.
- Ejecutar Laravel Pint sobre el código PHP modificado.
- Verificar el formato mediante los comandos de comprobación.
- Corregir los problemas detectados.

El informe final debe indicar qué verificaciones de formato se ejecutaron y si fueron satisfactorias.

El código debe ser legible en VS Code y en editores compatibles.

## 27. Convenciones de módulos React y API

Estas reglas complementan las convenciones de organización y nomenclatura anteriores:

- Organizar las funcionalidades del frontend por módulo en `resources/js/modules/<dominio>/`, separando `pages/`, `components/` y `services/` cuando tengan responsabilidades distintas.
- Mantener un `index.ts` en la raíz de cada módulo para sus exportaciones públicas. Importar desde ese índice fuera del módulo; dentro del módulo se permiten rutas relativas entre sus archivos.
- Nombrar componentes con PascalCase y sufijos descriptivos como `Page`, `Form` y `Table`. Usar singular para una entidad y plural para una colección, conservando los nombres del dominio en español.
- Declarar componentes como funciones flecha asignadas a constantes y exportarlos con exportaciones nombradas. No introducir exportaciones `default` para componentes.
- Mantener formularios separados de listados y páginas. Reutilizar el formulario en modos `create`, `view` y `edit` cuando esas operaciones estén respaldadas por el caso de uso y la API; no crear modos u operaciones sin soporte funcional.
- Centralizar las rutas de API en el enum `ApiEndpoints` de `resources/js/services/apiEndpoints.ts`. Antes de añadir una ruta, ampliar ese enum; no escribir literales de endpoints en páginas, componentes o servicios, ni crear enums o centralizadores alternativos. Preservar el prefijo y la configuración de `apiClient` vigentes.
- Mantener TypeScript estricto y tipos explícitos para las respuestas y los parámetros de los servicios. Evitar `any`, duplicación y fragmentación de componentes sencillos.

### 27.1. Convenciones de listados, formularios y navegación

- Mantener los listados y los formularios de creación/edición en páginas independientes.
- Alinear el título a la izquierda y la acción principal a la derecha en una misma fila.
- Usar el estilo compartido de tablas, tomando Usuarios como referencia, y paginar exclusivamente con `Pagination.tsx`.
- Aplicar estilos compartidos existentes a botones y enlaces; no definir variantes visuales por módulo.
- Controlar el ancho uniforme de los listados desde el layout, sin máximos locales distintos.
- Mostrar etiquetas visibles en todos los campos de formulario.
- Construir la navegación según los privilegios existentes y mostrar solo rutas implementadas.
- Aplicar estas convenciones a todos los módulos futuros.

## 28. Navegación administrativa y catálogos

- Organizar la navegación autenticada en grupos; mostrar únicamente opciones autorizadas por los privilegios consultados al backend y mantener visible el grupo de la ruta activa.
- Los módulos que requieren una convocatoria u oferta deben ofrecer una lista/selector de contexto; no repetir enlaces equivalentes ni crear destinos sin pantalla funcional.
- La administración de roles consulta dinámicamente Funcionalidad, Acción, Privilegio y Rol_Privilegio. El backend impide delegar privilegios fuera del alcance autorizado del operador y modificar su propio rol.
- Los catálogos deben usar exclusivamente entidades de V11 y privilegios propios del módulo. No agregar catálogos para entidades que el modelo no contempla ni eliminar datos referenciados.
