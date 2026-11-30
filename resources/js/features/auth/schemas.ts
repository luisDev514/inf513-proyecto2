import { z } from 'zod';

export const loginSchema = z.object({
  nombre_usuario: z.string().min(1, 'Ingrese su nombre de usuario.').max(80),
  password: z.string().min(1, 'Ingrese su contraseña.').max(255),
});

export const solicitarRecuperacionSchema = z.object({
  correo_acceso: z.string().email('Ingrese un correo válido.').max(180),
});

export const restablecerContrasenaSchema = z
  .object({
    password: z.string().min(8, 'La contraseña debe tener al menos 8 caracteres.').max(255),
    password_confirmation: z.string().min(1, 'Confirme la contraseña.'),
  })
  .refine((values) => values.password === values.password_confirmation, {
    message: 'Las contraseñas no coinciden.',
    path: ['password_confirmation'],
  });

export const registrationSchema = z
  .object({
    numero_documento: z.string().min(1, 'Ingrese su número de documento.').max(30),
    nombres: z.string().min(1, 'Ingrese sus nombres.').max(120),
    apellidos: z.string().min(1, 'Ingrese sus apellidos.').max(120),
    correo: z.string().email('Ingrese un correo válido.').max(180),
    telefono: z.string().min(1, 'Ingrese su teléfono.').max(30),
    nombre_usuario: z.string().min(1, 'Ingrese un nombre de usuario.').max(80),
    password: z.string().min(8, 'La contraseña debe tener al menos 8 caracteres.').max(255),
    password_confirmation: z.string().min(1, 'Confirme su contraseña.'),
  })
  .refine((values) => values.password === values.password_confirmation, {
    message: 'Las contraseñas no coinciden.',
    path: ['password_confirmation'],
  });

export const esquemaUsuarioInstitucional = z.object({
  id_persona: z.string().min(1, 'Seleccione una persona docente.'),
  id_rol: z.string().min(1, 'Seleccione un rol existente.'),
  nombre_usuario: z.string().min(1).max(80),
  correo_acceso: z.string().email().max(180),
  password: z.string().min(8).max(255),
});

export type ValoresUsuarioInstitucional = z.infer<typeof esquemaUsuarioInstitucional>;

export type LoginFormValues = z.infer<typeof loginSchema>;
export type SolicitarRecuperacionValues = z.infer<typeof solicitarRecuperacionSchema>;
export type RestablecerContrasenaValues = z.infer<typeof restablecerContrasenaSchema>;
export type RegistrationFormValues = z.infer<typeof registrationSchema>;

export interface AuthUser {
  id: string;
  nombre_usuario: string;
  correo_acceso: string;
  estado: string;
  persona: {
    nombres: string | null;
    apellidos: string | null;
    correo: string | null;
  };
  rol: string | null;
}
