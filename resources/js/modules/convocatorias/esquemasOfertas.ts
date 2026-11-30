import { z } from 'zod';

const areaOferta = z.object({
  id_area_conocimiento: z.string().min(1, 'Seleccione un área de conocimiento.'),
  ponderacion: z
    .string()
    .regex(/^\d+(\.\d{1,2})?$/, 'Ingrese una ponderación con hasta dos decimales.')
    .refine((valor) => Number(valor) >= 0 && Number(valor) <= 100, 'Use un valor entre 0 y 100.'),
});

export const esquemaOferta = z
  .object({
    tipo: z.enum(['Catedra', 'SalaComputo']),
    cantidad_plazas: z
      .string()
      .regex(/^\d+$/, 'Ingrese un número entero de plazas.')
      .refine(
        (valor) => Number(valor) >= 1 && Number(valor) <= 32767,
        'Use entre 1 y 32767 plazas.',
      ),
    id_materia: z.string().optional(),
    id_tipo_laboratorio: z.string().optional(),
    areas: z.array(areaOferta),
  })
  .superRefine((valores, contexto) => {
    if (valores.tipo === 'Catedra') {
      if (!valores.id_materia) {
        contexto.addIssue({
          code: 'custom',
          path: ['id_materia'],
          message: 'Seleccione una materia.',
        });
      }
      if (valores.areas.length > 0) {
        contexto.addIssue({
          code: 'custom',
          path: ['areas'],
          message: 'Las ofertas de Cátedra no llevan áreas ponderadas.',
        });
      }
      return;
    }

    if (!valores.id_tipo_laboratorio) {
      contexto.addIssue({
        code: 'custom',
        path: ['id_tipo_laboratorio'],
        message: 'Seleccione un tipo de laboratorio.',
      });
    }
    if (valores.areas.length === 0) {
      contexto.addIssue({
        code: 'custom',
        path: ['areas'],
        message: 'Agregue al menos un área de conocimiento.',
      });
      return;
    }

    const areasElegidas = new Set<string>();
    let sumaCentimos = 0;

    valores.areas.forEach((area, indice) => {
      if (areasElegidas.has(area.id_area_conocimiento)) {
        contexto.addIssue({
          code: 'custom',
          path: ['areas', indice, 'id_area_conocimiento'],
          message: 'No repita un área de conocimiento.',
        });
      }
      areasElegidas.add(area.id_area_conocimiento);

      if (Number.isFinite(Number(area.ponderacion))) {
        sumaCentimos += Math.round(Number(area.ponderacion) * 100);
      }
    });

    if (sumaCentimos !== 10000) {
      contexto.addIssue({
        code: 'custom',
        path: ['areas'],
        message: 'La suma de las ponderaciones debe ser exactamente 100 %.',
      });
    }
  });

export type ValoresOferta = z.infer<typeof esquemaOferta>;
