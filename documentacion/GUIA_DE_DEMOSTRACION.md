# Guía de demostración local

## Preparación y ejecución

La base verificada es PostgreSQL `auxiliares_desarrollo` en `127.0.0.1:5432`, con `APP_ENV=local`. Para preparar o completar los datos, ejecutar `php artisan db:seed`. El seeder integral es idempotente y se niega a funcionar fuera de `local`/`testing`; solo utiliza identidades reservadas `DEMO-*` y correos `*.demo@example.test`. No borra ni trunca datos. No se necesita migrar el esquema existente.

Iniciar backend y frontend en terminales separadas:

```sh
php artisan serve
npm run dev
```

Abrir `http://127.0.0.1:8000/login`.

## Cuentas locales de demostración

Todas las cuentas demostrativas usan la contraseña `DemoLocal2026!`. Son credenciales ficticias exclusivas del entorno local y no deben reutilizarse fuera de él.

| Usuario | Correo de acceso | Rol |
|---|---|---|
| Administrador | `admin.demo@example.test` | Administrador de demostración (50 privilegios administrativos explícitos) |
| Decano | `decano.demo@example.test` | Decano de demostración (seguimiento, auditoría y reportes) |
| Vicedecano | `vicedecano.demo@example.test` | Vicedecano de demostración (gestión del proceso) |
| Evaluador | `evaluador.demo@example.test` | Evaluador de demostración (2 privilegios de evaluación) |
| Postulante de demostración | `postulante.demo@example.test` | Postulante de demostración |
| Postulante 2 | `postulante2.demo@example.test` | Postulante de demostración |
| Postulante 3 | `postulante3.demo@example.test` | Postulante de demostración |

El menú se construye por privilegios. La matriz de privilegios se encuentra en **Administración → Roles y privilegios** cuando la cuenta tenga autorización. El seeder no asigna permisos de administración a las cuentas de postulante o evaluador.

## Escenarios CU1–CU8

- **CU1:** cuentas institucionales y acceso al módulo de usuarios; la recuperación de contraseña depende de la configuración del mailer. El mailer local actual registra mensajes en el log.
- **CU2:** catálogo demo de carrera/materia, aula, turno, tipo de laboratorio, área, tipo documental, requisito, ofertas de Cátedra y Sala de Cómputo.
- **CU3:** en **Postulaciones → Ofertas disponibles** se consulta la convocatoria abierta 901, y como postulante se revisan los expedientes y postulaciones existentes.
- **CU4:** en **Postulaciones → Revisión** se encuentra una postulación observada con vencimiento vigente, una rechazada y postulaciones pendientes de revisión.
- **CU5:** hay asignaciones a evaluador y puntajes de méritos; la oferta de Sala de Cómputo conserva una evaluación pendiente.
- **CU6:** la convocatoria histórica 903 tiene resultados publicados, ranking con empate sin resolución automática, una designación y plazas vacantes.
- **CU7:** **Control y seguimiento** muestra convocatorias y auditorías de calificaciones de los datos demo.
- **CU8:** **Reportes y estadísticas** presenta los registros por convocatoria/oferta.

Convocatorias demo: 901 (publicada y abierta, fechas relativas), 902 (en evaluación y con subsanación vigente) y 903 (histórica, publicada y finalizada). También se conserva cualquier dato local previo que no use las claves demo reservadas.

## Datos y limitaciones

La preparación crea 7 cuentas demo, 1 docente, 3 postulantes, 3 convocatorias demo, 4 ofertas, 7 postulaciones, 13 documentos ficticios, 4 evaluaciones, 3 auditorías, 1 designación y asociaciones de evaluadores. Los documentos usan un PDF sintético sin datos personales. La repetición de `db:seed` fue comprobada: las cantidades permanecen estables.

La cuenta docente, las convocatorias y los expedientes son identidades/datos ficticios, no registros institucionales. El modelo V11 no incluye entidad independiente de Laboratorio ni entidad persistida de ranking. La resolución de empates continúa siendo externa y manual. Para correo real se requiere configurar `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION` y `MAIL_FROM_ADDRESS`.
