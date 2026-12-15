# Guía de demostración local

## Preparación y ejecución

La base verificada es PostgreSQL `auxiliares_desarrollo` en `127.0.0.1:5432`, con `APP_ENV=local`. Para preparar los datos, ejecutar `php artisan db:seed`. El seeder integral es idempotente y se niega a funcionar fuera de `local`/`testing`; solo utiliza identidades reservadas `DEMO-*` y correos `*.demo@example.test`. No borra ni trunca datos. No se necesita migrar el esquema existente.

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
| Postulante | `postulante.demo@example.test` | Postulante de demostración |
| Postulante 2 | `postulante2.demo@example.test` | Postulante de demostración |
| Postulante 3 | `postulante3.demo@example.test` | Postulante de demostración |

El menú se construye por privilegios. La matriz se encuentra en **Administración → Roles y privilegios** cuando la cuenta tenga autorización. Las cuentas de postulante y evaluador no tienen privilegios administrativos.

## Escenarios CU1–CU8

- **CU1:** desde **Administración → Docentes** registrar/editar docentes; luego **Administración → Usuarios → Nuevo usuario** vincula una cuenta institucional con un docente existente. La recuperación de contraseña depende de la configuración del mailer; el mailer local actual registra mensajes en el log.
- **CU2:** carrera/materia, aula, turno, tipo de laboratorio, área, tipo documental, requisito y ofertas de Cátedra y Sala de Cómputo. En el detalle, iniciar evaluación se habilita cuando vencen el periodo de postulación y la fecha de inicio configurada.
- **CU3:** **Postulaciones → Ofertas disponibles** muestra la convocatoria abierta 901; como postulante se revisan sus expedientes y postulaciones.
- **CU4:** **Postulaciones → Revisión** muestra una postulación observada con subsanación vigente, una rechazada y postulaciones pendientes.
- **CU5:** existen asignaciones a evaluador y puntajes de méritos; una oferta de Sala de Cómputo conserva una evaluación pendiente.
- **CU6:** la convocatoria histórica 903 presenta un empate pendiente de resolución externa en una oferta y una designación en otra oferta sin empate; también hay plazas vacantes.
- **CU7:** **Control y seguimiento** muestra convocatorias y auditorías de los datos demo.
- **CU8:** **Reportes y estadísticas** presenta los registros por convocatoria y oferta.

Convocatorias demo: 901 (publicada y abierta, fechas relativas), 902 (en evaluación y con plazo de subsanación vigente) y 903 (histórica, publicada y finalizada). Se conservan datos locales previos fuera de las claves demo reservadas.

## Datos y limitaciones

La preparación crea 7 cuentas demo, 1 docente, 3 postulantes, 3 convocatorias demo, 5 ofertas, 8 postulaciones, 13 documentos ficticios, 5 evaluaciones, 4 auditorías y 1 designación. La repetición de `db:seed` mantuvo estables las cantidades. Los archivos son PDFs ficticios sin datos personales.

La cuenta docente, convocatorias y expedientes son ficticios, no registros institucionales. V11 no define entidad independiente de Laboratorio ni entidad persistida de ranking. La resolución de empates es externa y manual. Para envío real de correo se requiere configurar `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION` y `MAIL_FROM_ADDRESS`.
