import "express-session";

declare module "express-session" {
  interface SessionData {
    admin?: boolean;
    usuario_id?: number;
    usuario_nombre?: string;
    usuario_rol?: string;
    usuario_run?: string;
    usuario_correo?: string;
    usuario_cargo?: string;
    usuario_unidad?: string;
    autenticado_con?: string;
    claveunica_nombre?: string;
    claveunica_run?: string;
    fecha_inicio_sesion?: string;
    login_error?: string;
    claveunica_state?: string;
    claveunica_state_creado?: number;
    csrf_evaluacion?: string;
    csrf_admin?: string;
    mensaje_usuario?: string;
    tipo_mensaje_usuario?: string;
    mensaje_inicio?: string;
    mensaje_qs?: string;
    mensaje_galeria?: string;
    mensaje_intranet?: string;
    mensaje_campus?: string;
  }
}
