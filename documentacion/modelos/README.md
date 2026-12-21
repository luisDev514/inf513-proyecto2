# Diagramas preliminares — Auxiliaturas FICCT-UAGRM

25 fuentes PlantUML: 8 secuencia, 8 comunicación, 9 navegación. Estilo inspirado en EA12.

El modelo conceptual V3/V4 y el físico V11/V12 permanecen intactos. V4/V12 incorporan Página y Log_Actividad. Las versiones conceptuales V5 y física V13 agregan a Carrera un código nullable, único y de hasta 30 caracteres. Son especificaciones estructurales: las migraciones incrementales correspondientes se mantienen por separado.

Nivel lógico de diseño: nombres de participantes y operaciones descriptivos, no firmas ni rutas verificadas del repositorio. Cada pareja de interacción comparte mensajes de solicitud; las respuestas se omiten en comunicación para legibilidad. Los diagramas cubren escenarios representativos, no todas las alternativas de los CU. Codex debe contrastarlos con requisitos, V11 y código, separar actores en CU5, incorporar recuperación de contraseña, subsanación y reprogramación como escenarios adicionales y ajustar guardas y fragmentos alt/opt/loop. La comunicación usa objetos y enlaces numerados como aproximación PlantUML a UML 2.5.

Navegación: adaptación de Jim Conallen, Modeling Web Application Architectures with UML (1999), páginas impresas 4–8. client page, form, link, submit y composición. API es un estereotipo local para JSON, no server page que construye HTML; build se reserva para generación real de HTML, no se inventa. Las vistas de detalle son nombres lógicos a confirmar. No se usan frameset ni targeted link porque no hay evidencia de frames.

V5/V13 agregan a Carrera un código nullable, único y de hasta 30 caracteres, siguiendo la definición de Materia. V3/V4 y V11/V12 se conservan como versiones anteriores; la migración de la aplicación es incremental.

Renderizar con PlantUML: `java -jar plantuml.jar -tsvg -charset UTF-8 -r .` desde esta carpeta. No se dispone del motor PlantUML en el entorno de creación, por lo que no se verificó el render.

## Revisión rápida de cambios recientes (21-12-2026)

- No se detectaron cambios de tablas o atributos respecto de V12 por los ajustes recientes; no corresponde emitir un modelo físico nuevo. V4/V12 ya contienen `Turno`, `Oferta_Turno`, `Designacion`, `Evaluacion` y los tres campos de fecha de convocatoria.
- Diferencia de flujo: la pantalla de designación muestra turnos del catálogo y crea `Oferta_Turno` al asignar. El modelo permite la asociación, aunque su creación ya no exige configuración previa por oferta. La disponibilidad de turnos no se filtra por tipo de laboratorio ni por oferta.
- Diferencia semántica de fechas: la implementación usa `fecha_publicacion_resultados` como fecha programada de disponibilidad y la sobrescribe con la hora efectiva al publicar; `fecha_finalizacion` también sirve como fecha prevista y luego se sobrescribe al finalizar. V12 no distingue fecha prevista de fecha efectiva. Se conserva el esquema; esta limitación debe considerarse si posteriormente se necesita preservar ambas fechas.
- El cálculo final usa puntaje de méritos más examen ponderado (por área en Sala de Cómputo). La vista expone las calificaciones individuales para diagnóstico y el modelo ya soporta las relaciones por asignación/área; no se agregaron campos.
- Verificación de esta revisión: TypeScript aprobó en los cambios recientes. `ResultadosCu6Test` no pudo validar la modificación de fechas porque su esquema SQLite de prueba no contiene las columnas correspondientes; queda pendiente alinear el fixture. No se ejecutó suite completa ni build.
