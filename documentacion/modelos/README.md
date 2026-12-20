# Diagramas preliminares — Auxiliaturas FICCT-UAGRM

25 fuentes PlantUML: 8 secuencia, 8 comunicación, 9 navegación. Estilo inspirado en EA12.

El modelo conceptual V3/V4 y el físico V11/V12 permanecen intactos. V4/V12 incorporan Página y Log_Actividad. Las versiones conceptuales V5 y física V13 agregan a Carrera un código nullable, único y de hasta 30 caracteres. Son especificaciones estructurales: las migraciones incrementales correspondientes se mantienen por separado.

Nivel lógico de diseño: nombres de participantes y operaciones descriptivos, no firmas ni rutas verificadas del repositorio. Cada pareja de interacción comparte mensajes de solicitud; las respuestas se omiten en comunicación para legibilidad. Los diagramas cubren escenarios representativos, no todas las alternativas de los CU. Codex debe contrastarlos con requisitos, V11 y código, separar actores en CU5, incorporar recuperación de contraseña, subsanación y reprogramación como escenarios adicionales y ajustar guardas y fragmentos alt/opt/loop. La comunicación usa objetos y enlaces numerados como aproximación PlantUML a UML 2.5.

Navegación: adaptación de Jim Conallen, Modeling Web Application Architectures with UML (1999), páginas impresas 4–8. client page, form, link, submit y composición. API es un estereotipo local para JSON, no server page que construye HTML; build se reserva para generación real de HTML, no se inventa. Las vistas de detalle son nombres lógicos a confirmar. No se usan frameset ni targeted link porque no hay evidencia de frames.

V5/V13 agregan a Carrera un código nullable, único y de hasta 30 caracteres, siguiendo la definición de Materia. V3/V4 y V11/V12 se conservan como versiones anteriores; la migración de la aplicación es incremental.

Renderizar con PlantUML: `java -jar plantuml.jar -tsvg -charset UTF-8 -r .` desde esta carpeta. No se dispone del motor PlantUML en el entorno de creación, por lo que no se verificó el render.
