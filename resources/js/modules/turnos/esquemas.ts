import { z } from 'zod';

const aMinutos = (hora: string): number => {
  const [horas, minutos] = hora.split(':').map(Number);

  return horas * 60 + minutos;
};

export const esquemaTurno = z
  .object({
    hora_inicio: z.string().regex(/^\d{2}:\d{2}$/, 'Indique la hora en formato HH:MM.'),
    hora_fin: z.string().regex(/^\d{2}:\d{2}$/, 'Indique la hora en formato HH:MM.'),
    aula: z.string().trim().min(1, 'Indique el aula.').max(100, 'Máximo 100 caracteres.'),
  })
  .superRefine((valores, contexto) => {
    if (!/^\d{2}:\d{2}$/.test(valores.hora_inicio) || !/^\d{2}:\d{2}$/.test(valores.hora_fin)) {
      return;
    }

    const inicio = aMinutos(valores.hora_inicio);
    const fin = aMinutos(valores.hora_fin);
    if (inicio < 7 * 60 || fin > 23 * 60) {
      contexto.addIssue({
        code: 'custom',
        path: ['hora_inicio'],
        message: 'El turno debe estar comprendido entre las 07:00 y las 23:00.',
      });
    }
    if (fin - inicio !== 4 * 60) {
      contexto.addIssue({
        code: 'custom',
        path: ['hora_fin'],
        message: 'El turno debe tener una duración exacta de cuatro horas.',
      });
    }
  });

export type ValoresTurno = z.infer<typeof esquemaTurno>;
