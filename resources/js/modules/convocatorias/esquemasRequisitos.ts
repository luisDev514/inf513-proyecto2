import { z } from 'zod';

export const esquemaRequisitoConvocatoria = z.object({
  id_requisito: z.number().int().positive('Seleccione un requisito del catálogo.'),
  nombre: z.string().max(160, 'El nombre no puede superar 160 caracteres.'),
  descripcion: z.string(),
  tipo_aplicacion: z.enum(['General', 'Cátedra', 'Sala de Cómputo'], {
    error: 'Seleccione el tipo de aplicación.',
  }),
  tipo_acreditacion: z.string().max(40, 'El tipo de acreditación no puede superar 40 caracteres.'),
});

export type ValoresRequisitoConvocatoria = z.infer<typeof esquemaRequisitoConvocatoria>;
