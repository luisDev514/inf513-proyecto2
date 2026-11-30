import { z } from 'zod';

export const esquemaConvocatoria = z.object({
  numero: z
    .string()
    .min(1, 'Ingrese el número de convocatoria.')
    .regex(/^\d+$/, 'Use un número entero.'),
  gestion: z.string().min(1, 'Ingrese la gestión.').regex(/^\d+$/, 'Use un año entero.'),
  fecha_apertura: z.string().optional(),
  fecha_cierre: z.string().optional(),
  fecha_inicio_evaluacion: z.string().optional(),
  fecha_publicacion_resultados: z.string().optional(),
  fecha_finalizacion: z.string().optional(),
  max_postulaciones: z.string().regex(/^\d*$/, 'Use un número entero.').optional(),
});

export type ValoresConvocatoria = z.infer<typeof esquemaConvocatoria>;
