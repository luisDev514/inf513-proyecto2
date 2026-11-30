import { z } from 'zod';

export const esquemaCarrera = z.object({
  nombre: z.string().trim().min(1, 'Ingrese el nombre de la carrera.').max(120),
});

export type ValoresCarrera = z.infer<typeof esquemaCarrera>;
