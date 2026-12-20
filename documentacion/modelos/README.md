# Diagramas preliminares — Auxiliaturas FICCT-UAGRM

25 fuentes PlantUML: 8 secuencia, 8 comunicación, 9 navegación. Estilo inspirado en EA12.

El modelo conceptual V3 y el modelo físico V11 permanecen intactos. El modelo conceptual V4 y el físico modelo_fisico_postgresql_auxiliares_v12.puml incorporan Página y Log_Actividad. V12 describe estructura, no es un script de reconstrucción; no se han creado migraciones ni aplicado cambios en el sistema. También corrige en la representación física la unicidad de Aula.nombre, que no existe en SQL V11.

Nivel lógico de diseño: nombres de participantes y operaciones descriptivos, no firmas ni rutas verificadas del repositorio. Cada pareja de interacción comparte mensajes de solicitud; las respuestas se omiten en comunicación para legibilidad. Los diagramas cubren escenarios representativos, no todas las alternativas de los CU. Codex debe contrastarlos con requisitos, V11 y código, separar actores en CU5, incorporar recuperación de contraseña, subsanación y reprogramación como escenarios adicionales y ajustar guardas y fragmentos alt/opt/loop. La comunicación usa objetos y enlaces numerados como aproximación PlantUML a UML 2.5.

Navegación: adaptación de Jim Conallen, Modeling Web Application Architectures with UML (1999), páginas impresas 4–8. client page, form, link, submit y composición. API es un estereotipo local para JSON, no server page que construye HTML; build se reserva para generación real de HTML, no se inventa. Las vistas de detalle son nombres lógicos a confirmar. No se usan frameset ni targeted link porque no hay evidencia de frames.

Renderizar con PlantUML: `java -jar plantuml.jar -tsvg -charset UTF-8 -r .` desde esta carpeta. No se dispone del motor PlantUML en el entorno de creación, por lo que no se verificó el render.
