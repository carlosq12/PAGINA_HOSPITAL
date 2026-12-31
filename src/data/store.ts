import { hashPassword } from "../security.ts";

export interface Usuario {
  id: number;
  nombre: string;
  usuario: string;
  rut: string;
  correo: string;
  cargo: string;
  unidad: string;
  clave: string;
  rol: "admin" | "editor" | "funcionario";
  activo: number;
}

export interface HeroSlide {
  id: number;
  titulo: string;
  subtitulo: string;
  texto_boton: string;
  enlace_boton: string;
  imagen: string;
  orden: number;
  activo: number;
}

export interface InicioAcceso {
  id: number;
  titulo: string;
  descripcion: string;
  icono: string;
  imagen: string;
  enlace: string;
  orden: number;
  activo: number;
}

export interface AccesoDestacado {
  id: number;
  titulo: string;
  subtitulo: string;
  imagen: string;
  enlace: string;
  orden: number;
  activo: number;
}

export interface Noticia {
  id: number;
  titulo: string;
  resumen: string;
  contenido: string;
  imagen: string;
  categoria: string;
  color_tag: "primary" | "secondary" | "tertiary" | string;
  fecha: string;
  activo: number;
}

export interface Servicio {
  id: number;
  titulo: string;
  descripcion: string;
  imagen: string;
  orden: number;
  activo: number;
}

export interface Contacto {
  id: number;
  nombre: string;
  direccion: string;
  telefono: string;
  correo: string;
  mapa: string;
}

export interface RedSocial {
  id: number;
  nombre: string;
  icono: string;
  enlace: string;
  activo: number;
}

export interface InstagramConfig {
  id: number;
  instagram_id: string;
  access_token: string;
  fecha_token: string;
  activo: number;
}

export interface FacebookConfig {
  id: number;
  page_id: string;
  access_token: string;
  fecha_token: string;
  activo: number;
}

export interface QuienesSomos {
  id: number;
  titulo_hero: string;
  texto_hero: string;
  historia: string;
  mision: string;
  vision: string;
  compromiso: string;
  imagen_principal: string;
}

export interface Directivo {
  id: number;
  nombre: string;
  cargo: string;
  imagen: string;
  orden: number;
  activo: number;
}

export interface GaleriaItem {
  id: number;
  titulo: string;
  categoria: string;
  descripcion: string;
  imagen: string;
  activo: number;
  vistas?: number;
}

export interface VideoGaleria {
  id: number;
  titulo: string;
  categoria: string;
  descripcion: string;
  youtube_url: string;
  youtube_id: string;
  activo: number;
}

export interface IntranetItem {
  id: number;
  titulo: string;
  descripcion: string;
  icono: string;
  imagen: string;
  enlace: string;
  orden: number;
  activo: number;
}

export interface IntranetDocumento {
  id: number;
  titulo: string;
  descripcion: string;
  categoria: string;
  archivo: string;
  nombre_original: string;
  formato: string;
  tamano: string;
  fecha_actualizacion: string;
  orden: number;
  activo: number;
}

export interface CampusCategoria {
  id: number;
  nombre: string;
  descripcion: string;
  icono: string;
  orden: number;
  activo: number;
}

export interface CampusCurso {
  id: number;
  categoria_id: number | null;
  titulo: string;
  descripcion: string;
  imagen: string;
  tipo_contenido: string;
  video_url: string;
  documento_url: string;
  contenido: string;
  duracion: string;
  puntaje_aprobacion: number;
  intentos_maximos: number;
  orden: number;
  activo: number;
}

export interface CampusCursoDocumento {
  id: number;
  curso_id: number;
  titulo: string;
  descripcion: string;
  archivo: string;
  nombre_original: string;
  formato: string;
  tamano: string;
  fecha_actualizacion: string;
  orden: number;
  activo: number;
}

export interface CampusPregunta {
  id: number;
  curso_id: number;
  pregunta: string;
  tipo: string;
  orden: number;
  activo: number;
}

export interface CampusRespuesta {
  id: number;
  pregunta_id: number;
  respuesta: string;
  correcta: number;
  orden: number;
}

export interface CampusResultado {
  id: number;
  curso_id: number;
  usuario_run: string;
  usuario_nombre: string;
  puntaje: number;
  aprobado: number;
  fecha_realizacion: string;
}

export interface CampusCertificado {
  id: number;
  curso_id: number;
  usuario_run: string;
  usuario_nombre: string;
  codigo_certificado: string;
  fecha_emision: string;
}

// In-memory data store replacing MySQL/PDO for AI Studio runtime
const envAdminPassword = (process.env.ADMIN_PASSWORD || "").trim();

export const store = {
  nextId(collection: Array<{ id: number }>): number {
    return collection.reduce((max, item) => Math.max(max, item.id), 0) + 1;
  },

  usuarios: [
    {
      id: 1,
      nombre: "Administrador Hospital de Curepto",
      usuario: "admin",
      rut: "11.111.111-1",
      correo: "admin@hospitaldecurepto.gob.cl",
      cargo: "Encargado TIC",
      unidad: "Unidad TIC",
      clave: envAdminPassword ? hashPassword(envAdminPassword) : "",
      rol: "admin",
      activo: 1,
    },
    {
      id: 2,
      nombre: "María José González Rojas",
      usuario: "mgonzalez",
      rut: "16.482.910-4",
      correo: "mgonzalez@hospitaldecurepto.gob.cl",
      cargo: "Enfermera Clínica",
      unidad: "Atención Abierta",
      clave: "",
      rol: "funcionario",
      activo: 1,
    },
    {
      id: 3,
      nombre: "Carlos Andrés Muñoz Pérez",
      usuario: "cmunoz",
      rut: "15.239.412-K",
      correo: "cmunoz@hospitaldecurepto.gob.cl",
      cargo: "Profesional de Calidad",
      unidad: "Calidad y Seguridad del Paciente",
      clave: "",
      rol: "editor",
      activo: 1,
    },
  ] as Usuario[],

  inicio_hero: [
    {
      id: 1,
      titulo: "PORTAL PACIENTE",
      subtitulo: "",
      texto_boton: "INGRESAR",
      enlace_boton: "https://portalpaciente.ssmaule.cl/",
      imagen: "img/inicio/inicio_6a2813da11c62.png",
      orden: 1,
      activo: 1,
    },
    {
      id: 2,
      titulo: "SOLICITUD OIRS",
      subtitulo: "",
      texto_boton: "INGRESAR",
      enlace_boton: "https://oirs.minsal.cl/",
      imagen: "img/inicio/inicio_6a2812eac72c8.png",
      orden: 2,
      activo: 1,
    },
    {
      id: 3,
      titulo: "TELESALUD",
      subtitulo: "",
      texto_boton: "INGRESAR",
      enlace_boton: "https://telesalud.gob.cl/",
      imagen: "img/inicio/inicio_6a2833eb5072c.png",
      orden: 3,
      activo: 1,
    },
  ] as HeroSlide[],

  inicio_accesos: [] as InicioAcceso[],

  accesos_destacados: [
    {
      id: 1,
      titulo: "",
      subtitulo: "",
      imagen: "img/inicio/inicio_6a638d338681b.png",
      enlace: "https://oirs.minsal.cl/",
      orden: 1,
      activo: 1,
    },
    {
      id: 2,
      titulo: "",
      subtitulo: "",
      imagen: "img/inicio/inicio_6a5f6ef0a5ef2.png",
      enlace: "https://www.leylobby.gob.cl/",
      orden: 2,
      activo: 1,
    },
    {
      id: 3,
      titulo: "",
      subtitulo: "",
      imagen: "img/inicio/inicio_6a6383f74e457.png",
      enlace: "https://www.portaltransparencia.cl/",
      orden: 3,
      activo: 1,
    },
    {
      id: 4,
      titulo: "",
      subtitulo: "",
      imagen: "img/inicio/inicio_6a28397a4d817.png",
      enlace: "https://www.portaltransparencia.cl/",
      orden: 4,
      activo: 1,
    },
    {
      id: 5,
      titulo: "",
      subtitulo: "",
      imagen: "img/inicio/inicio_6a2aa77ac5c0c.png",
      enlace: "/login.php",
      orden: 5,
      activo: 1,
    },
  ] as AccesoDestacado[],

  noticias: [
    {
      id: 1,
      titulo: "Informe Anual de Incidencia y Análisis Epidemiológico de Eventos Adversos y Centinelas 2025",
      resumen:
        "La Unidad de Calidad y Seguridad del Paciente del Hospital de Curepto publica el reporte anual correspondiente al período 2025.",
      contenido:
        "La Unidad de Calidad y Seguridad del Paciente del Hospital de Curepto, perteneciente al Servicio de Salud Maule, pone a disposición de la comunidad y equipos clínicos el Informe Anual de Incidencia y Análisis Epidemiológico de Eventos Adversos y Eventos Centinelas – Año 2025.\n\nEste documento consolida la vigilancia epidemiológica institucional, las acciones de mejora continua implementadas durante el año y los indicadores orientados a fortalecer la seguridad clínica en todas las unidades asistenciales del establecimiento.\n\nLa publicación reafirma el compromiso del Hospital de Curepto con la transparencia, la acreditación en calidad y el cuidado seguro centrado en las personas.",
      imagen: "img/noticias/inicio_6b073277697ea.png",
      categoria: "SERVICIO DE SALUD MAULE, HOSPITAL DE CUREPTO – UNIDAD DE CALIDAD Y SEGURIDAD DEL PACIENTE.",
      color_tag: "primary",
      fecha: "2026-07-28",
      activo: 1,
    },
    {
      id: 2,
      titulo: "Hospital Amigo: Atención centrada en las personas, sus familias y personas significativas",
      resumen:
        "Reafirmamos nuestro compromiso con el trato digno y respetuoso, información clara y oportuna, acompañamiento y entorno seguro.",
      contenido:
        "A través de la estrategia Hospital Amigo, el Hospital de Curepto impulsa una atención cercana y humanizada que integra activamente a cada paciente junto a su familia y personas significativas.\n\nNuestros cuatro pilares son:\n- Trato digno y respetuoso en cada punto de atención.\n- Información clara y oportuna sobre diagnósticos, cuidados y horarios.\n- Participación y acompañamiento durante la estadía hospitalaria.\n- Entorno acogedor y seguro para usuarios y visitantes.",
      imagen: "img/noticias/inicio_6a79dcd76e126.png",
      categoria: "Hospital Amigo",
      color_tag: "primary",
      fecha: "2026-07-25",
      activo: 1,
    },
    {
      id: 3,
      titulo: "Ley MILA (Ley N° 21.372): Acompañamiento digno y humanizado en la atención de salud",
      resumen:
        "Garantizamos el derecho al acompañamiento respetuoso para niños, niñas, adolescentes y personas gestantes en nuestro establecimiento.",
      contenido:
        "En cumplimiento de la Ley N° 21.372 (Ley MILA), el Hospital de Curepto resguarda el derecho de niños, niñas, adolescentes y mujeres o personas gestantes a contar con un acompañamiento digno y humanizado durante sus atenciones y procesos de hospitalización.\n\nNuestros equipos de salud están capacitados para orientar a las familias sobre las condiciones y horarios de acompañamiento, asegurando bienestar emocional y seguridad clínica.",
      imagen: "img/noticias/inicio_6a67b9faccde2.png",
      categoria: "Derechos en Salud",
      color_tag: "secondary",
      fecha: "2026-07-24",
      activo: 1,
    },
    {
      id: 4,
      titulo: "Campaña de Vacunación Influenza 2026: ¡Ahora es para toda la población!",
      resumen:
        "Desde el 23 de julio de 2026 la vacuna contra la influenza está disponible para toda la comunidad. Acércate a tu vacunatorio con tu cédula de identidad.",
      contenido:
        "¡Vacunarse es una forma de cuidarte y cuidar a quienes te rodean! Desde el 23 de julio de 2026, la Campaña de Vacunación contra la Influenza 2026 se amplía a toda la población.\n\nBeneficios clave de vacunarse:\n- Previene enfermedades graves durante la temporada de enfermedades respiratorias.\n- Reduce hospitalizaciones y complicaciones.\n- Protege a quienes más lo necesitan y ayuda a reducir la circulación del virus.\n\nAcércate al vacunatorio del Hospital de Curepto con tu cédula de identidad y consulta nuestros horarios de atención.",
      imagen: "img/noticias/inicio_6a638f52d2051.png",
      categoria: "Vacunación 2026",
      color_tag: "primary",
      fecha: "2026-07-23",
      activo: 1,
    },
    {
      id: 5,
      titulo: "Homenaje a la Lactancia Materna en el Hospital de Curepto",
      resumen:
        "Reconocimos a 16 madres que con amor y dedicación promueven la lactancia materna junto a sus familias y nuestro equipo de salud.",
      contenido:
        "En una emotiva ceremonia realizada en el Hospital de Curepto, autoridades y equipos clínicos rindieron homenaje a 16 madres de la comuna por su compromiso con la lactancia materna exclusiva.\n\nLa jornada contó con la participación del Director Cristian Pardo Rivero, profesionales de salud familiar y familias beneficiarias, reforzando la importancia de la lactancia para el desarrollo integral de niños y niñas.",
      imagen: "img/galeria/galeria_6a79fe81bb5a8.jpg",
      categoria: "Comunidad",
      color_tag: "secondary",
      fecha: "2026-07-18",
      activo: 1,
    },
    {
      id: 6,
      titulo: "Hospital de Curepto realiza exitosa Cuenta Pública Participativa 2026",
      resumen:
        "Junto a dirigentes sociales, vecinos y funcionarios se presentaron los principales hitos asistenciales y compromisos del establecimiento.",
      contenido:
        "Con una amplia convocatoria ciudadana se desarrolló la Cuenta Pública Participativa 2026 del Hospital de Curepto, encabezada por el Director Cristian Pardo Rivero.\n\nDurante la exposición se detallaron los avances en prestaciones clínicas, acreditación en calidad, trabajo comunitario y metas sanitarias junto al Servicio de Salud Maule.",
      imagen: "img/galeria/galeria_6a63be5599cfe.jpg",
      categoria: "Institucional",
      color_tag: "tertiary",
      fecha: "2026-07-10",
      activo: 1,
    },
  ] as Noticia[],

  servicios: [
    {
      id: 1,
      titulo: "Servicio de Urgencia 24 Horas",
      descripcion:
        "Atención permanente de emergencias médicas y estabilización de pacientes los 365 días del año.",
      imagen: "",
      orden: 1,
      activo: 1,
    },
    {
      id: 2,
      titulo: "Atención Abierta y Salud Familiar",
      descripcion:
        "Controles médicos, enfermería, matronería, odontología, nutrición, TeleSalud y programas comunitarios como Renueva-T.",
      imagen: "",
      orden: 2,
      activo: 1,
    },
    {
      id: 3,
      titulo: "Hospitalización, Farmacia y Laboratorio",
      descripcion:
        "Atención cerrada con enfoque Hospital Amigo y Ley MILA, dispensación de fármacos, vacunatorio y toma de muestras.",
      imagen: "",
      orden: 3,
      activo: 1,
    },
  ] as Servicio[],

  contacto: {
    id: 1,
    nombre: "Hospital de Curepto",
    direccion: "Calle Manuel Rodríguez N° 80, Curepto, Región del Maule",
    telefono: "+56 75 2 565200",
    correo: "oirs@hospitaldecurepto.gob.cl",
    mapa: "-35.0956,-72.0186",
  } as Contacto,

  redes_sociales: [
    {
      id: 1,
      nombre: "Instagram",
      icono: "◉",
      enlace: "https://www.instagram.com/hcurepto/",
      activo: 1,
    },
    {
      id: 2,
      nombre: "WhatsApp",
      icono: "☎",
      enlace: "https://wa.me/56752565200",
      activo: 1,
    },
    {
      id: 3,
      nombre: "Facebook",
      icono: "f",
      enlace: "https://www.facebook.com/",
      activo: 1,
    },
    {
      id: 4,
      nombre: "YouTube",
      icono: "▶",
      enlace: "https://www.youtube.com/",
      activo: 1,
    },
  ] as RedSocial[],

  instagram_config: {
    id: 1,
    instagram_id: "17841444825972434",
    access_token: "",
    fecha_token: "2026-07-01",
    activo: 0,
  } as InstagramConfig,

  facebook_config: {
    id: 1,
    page_id: "159239901174764",
    access_token: "",
    fecha_token: "2026-07-01",
    activo: 0,
  } as FacebookConfig,

  quienes_somos: {
    id: 1,
    titulo_hero: "¿Quiénes Somos?",
    texto_hero:
      "Somos el Hospital de Curepto, establecimiento comunitario acreditado dependiente del Servicio de Salud Maule, dedicado a entregar atención integral, oportuna y humanizada a cada habitante de nuestra comuna.",
    historia:
      "El Hospital de Curepto ha acompañado por décadas el crecimiento y bienestar de las familias de la comuna y sus sectores rurales. Integrado a la red asistencial del Servicio de Salud Maule, ha fortalecido continuamente su modelo de atención familiar y comunitaria, combinando cercanía territorial con estándares acreditados de calidad y seguridad clínica.\n\nHoy cuenta con equipos multidisciplinarios comprometidos con la promoción de la salud, prevención de enfermedades, atención de urgencia las 24 horas y hospitalización comunitaria.",
    mision:
      "Entregar una atención de salud integral, oportuna, segura y humanizada a la comunidad de Curepto, promoviendo estilos de vida saludables y trabajando de manera articulada con la red del Servicio de Salud Maule.",
    vision:
      "Ser un hospital comunitario referente en el Maule por la calidad de sus prestaciones, la calidez en el trato usuario, la innovación en sus procesos y la participación activa de la comunidad.",
    compromiso:
      "Trabajamos cada día guiados por el respeto, el compromiso público, la calidad asistencial y la humanización de los cuidados, poniendo siempre a las personas y sus familias en el centro de nuestra labor.",
    imagen_principal: "img/qs_6a283c081decb.jpg",
  } as QuienesSomos,

  directivos: [
    {
      id: 1,
      nombre: "Cristian Pardo Rivero",
      cargo: "Director del Establecimiento",
      imagen: "img/directivos/directivo_6a2864cc77e66.png",
      orden: 1,
      activo: 1,
    },
    {
      id: 2,
      nombre: "Subdirección Médica",
      cargo: "Subdirector Médico",
      imagen: "img/directivos/directivo_6a286ec348ef9.png",
      orden: 2,
      activo: 1,
    },
    {
      id: 3,
      nombre: "Gestión del Cuidado",
      cargo: "Subdirección de Gestión del Cuidado",
      imagen: "img/directivos/directivo_6a28712c9fb30.png",
      orden: 3,
      activo: 1,
    },
    {
      id: 4,
      nombre: "Calidad y Seguridad del Paciente",
      cargo: "Unidad de Calidad y Seguridad",
      imagen: "img/directivos/directivo_6a28727f4c618.png",
      orden: 4,
      activo: 1,
    },
    {
      id: 5,
      nombre: "Subdirección Administrativa",
      cargo: "Gestión Administrativa y Operaciones",
      imagen: "img/directivos/directivo_6a29bbf179609.png",
      orden: 5,
      activo: 1,
    },
    {
      id: 6,
      nombre: "Gestión de las Personas",
      cargo: "Recursos Humanos y Desarrollo Organizacional",
      imagen: "img/directivos/directivo_6a3442386aeb4.png",
      orden: 6,
      activo: 1,
    },
  ] as Directivo[],

  galeria: [
    {
      id: 1,
      titulo: "Cuenta Pública 2026 – Hospital de Curepto",
      categoria: "Cuenta Pública 2026",
      descripcion: "Presentación de la Cuenta Pública Participativa 2026 del Hospital de Curepto.",
      imagen: "img/galeria/galeria_6a63be5599cfe.jpg",
      activo: 1,
      vistas: 325,
    },
    {
      id: 2,
      titulo: "Cuenta Pública 2026 – Exposición Institucional",
      categoria: "Cuenta Pública 2026",
      descripcion: "Autoridades, equipo directivo y comunidad en la Cuenta Pública 2026.",
      imagen: "img/galeria/galeria_6a63c403ae322.jpg",
      activo: 1,
      vistas: 184,
    },
    {
      id: 3,
      titulo: "Cuenta Pública 2026 – Balance de Gestión",
      categoria: "Cuenta Pública 2026",
      descripcion: "Principales hitos asistenciales y compromisos del Hospital de Curepto.",
      imagen: "img/galeria/galeria_6a63c6339c44d.jpg",
      activo: 1,
      vistas: 152,
    },
    {
      id: 4,
      titulo: "Cuenta Pública 2026 – Participación Ciudadana",
      categoria: "Cuenta Pública 2026",
      descripcion: "Dirigentes sociales y vecinos asistentes a la jornada institucional.",
      imagen: "img/galeria/galeria_6a63c6cebb492.jpg",
      activo: 1,
      vistas: 168,
    },
    {
      id: 5,
      titulo: "Cuenta Pública 2026 – Diálogo Comunitario",
      categoria: "Cuenta Pública 2026",
      descripcion: "Espacio de encuentro junto a la comunidad de Curepto.",
      imagen: "img/galeria/galeria_6a63c8cd49c15.jpg",
      activo: 1,
      vistas: 139,
    },
    {
      id: 6,
      titulo: "Cuenta Pública 2026 – Equipo Hospitalario",
      categoria: "Cuenta Pública 2026",
      descripcion: "Funcionarios y asistentes durante la rendición de cuentas 2026.",
      imagen: "img/galeria/galeria_6a63c90b795f1.jpg",
      activo: 1,
      vistas: 214,
    },
    {
      id: 7,
      titulo: "Cuenta Pública 2026 – Presentación en Auditorio",
      categoria: "Cuenta Pública 2026",
      descripcion: "Exposición junto al Director Cristian Pardo Rivero y equipo de salud.",
      imagen: "img/galeria/galeria_6a675c3f9873d.jpg",
      activo: 1,
      vistas: 247,
    },
    {
      id: 8,
      titulo: "Cuenta Pública 2026 – Jornada de Transparencia",
      categoria: "Cuenta Pública 2026",
      descripcion: "Revisión de avances clínicos y proyectos de salud en Curepto.",
      imagen: "img/galeria/galeria_6a6763b22e024.jpg",
      activo: 1,
      vistas: 126,
    },
    {
      id: 9,
      titulo: "Cuenta Pública 2026 – Representantes Locales",
      categoria: "Cuenta Pública 2026",
      descripcion: "Asistencia de organizaciones territoriales y funcionarios del hospital.",
      imagen: "img/galeria/galeria_6a67642435d12.jpg",
      activo: 1,
      vistas: 118,
    },
    {
      id: 10,
      titulo: "Cuenta Pública 2026 – Compromisos en Salud",
      categoria: "Cuenta Pública 2026",
      descripcion: "Metas y desafíos sanitarios junto al Servicio de Salud Maule.",
      imagen: "img/galeria/galeria_6a67650743480.jpg",
      activo: 1,
      vistas: 131,
    },
    {
      id: 11,
      titulo: "Cuenta Pública 2026 – Registro Institucional",
      categoria: "Cuenta Pública 2026",
      descripcion: "Momentos destacados de la Cuenta Pública Participativa 2026.",
      imagen: "img/galeria/galeria_6a67654300829.jpg",
      activo: 1,
      vistas: 109,
    },
    {
      id: 12,
      titulo: "Cuenta Pública 2026 – Trabajo en Red",
      categoria: "Cuenta Pública 2026",
      descripcion: "Articulación del Hospital de Curepto con la red asistencial del Maule.",
      imagen: "img/galeria/galeria_6a6765c7e9bfe.jpg",
      activo: 1,
      vistas: 145,
    },
    {
      id: 13,
      titulo: "Cuenta Pública 2026 – Intervenciones",
      categoria: "Cuenta Pública 2026",
      descripcion: "Consultas y propuestas recogidas durante la jornada comunitaria.",
      imagen: "img/galeria/galeria_6a676b7804c27.jpg",
      activo: 1,
      vistas: 96,
    },
    {
      id: 14,
      titulo: "Cuenta Pública 2026 – Reconocimientos",
      categoria: "Cuenta Pública 2026",
      descripcion: "Agradecimiento a quienes fortalecen la salud pública en Curepto.",
      imagen: "img/galeria/galeria_6a676ddaded23.jpg",
      activo: 1,
      vistas: 203,
    },
    {
      id: 15,
      titulo: "Cuenta Pública 2026 – Cierre de Jornada",
      categoria: "Cuenta Pública 2026",
      descripcion: "Cierre de la Cuenta Pública 2026 junto a la comunidad asistente.",
      imagen: "img/galeria/galeria_6a676e5f27e17.jpg",
      activo: 1,
      vistas: 164,
    },
    {
      id: 16,
      titulo: "Cuenta Pública 2026 – Autoridades y Comunidad",
      categoria: "Cuenta Pública 2026",
      descripcion: "Fotografía grupal de la jornada de Cuenta Pública Participativa.",
      imagen: "img/galeria/galeria_6a676ed13a375.jpg",
      activo: 1,
      vistas: 412,
    },
    {
      id: 17,
      titulo: "Cuenta Pública 2026 – Equipos Clínicos",
      categoria: "Cuenta Pública 2026",
      descripcion: "Representación de los distintos estamentos del Hospital de Curepto.",
      imagen: "img/galeria/galeria_6a676f7196018.jpg",
      activo: 1,
      vistas: 191,
    },
    {
      id: 18,
      titulo: "Cuenta Pública 2026 – Encuentro Comunitario",
      categoria: "Cuenta Pública 2026",
      descripcion: "Compartiendo logros y desafíos con las familias de Curepto.",
      imagen: "img/galeria/galeria_6a676ff46ba6c.jpg",
      activo: 1,
      vistas: 175,
    },
    {
      id: 19,
      titulo: "Encuentro Adulto Mayor en Plaza de Curepto",
      categoria: "Comunidad",
      descripcion: "Actividad recreativa y saludable junto a personas mayores de nuestra comuna.",
      imagen: "img/galeria/galeria_6a677846272cf.jpg",
      activo: 1,
      vistas: 368,
    },
    {
      id: 20,
      titulo: "Jornada Comunitaria de Promoción de la Salud",
      categoria: "Comunidad",
      descripcion: "Participación activa de agrupaciones locales en la Plaza de Curepto.",
      imagen: "img/galeria/galeria_6a677bbe898d2.jpg",
      activo: 1,
      vistas: 294,
    },
    {
      id: 21,
      titulo: "Actividad Saludable al Aire Libre",
      categoria: "Comunidad",
      descripcion: "Promoviendo estilos de vida saludables junto al equipo de salud familiar.",
      imagen: "img/galeria/galeria_6a677c11a21dc.jpg",
      activo: 1,
      vistas: 229,
    },
    {
      id: 22,
      titulo: "Encuentro Comunitario – Programa Adulto Mayor",
      categoria: "Comunidad",
      descripcion: "Vecinas y vecinos compartiendo una jornada de bienestar y alegría.",
      imagen: "img/galeria/galeria_6a677c7eadfae.jpg",
      activo: 1,
      vistas: 218,
    },
    {
      id: 23,
      titulo: "Caminata y Bienestar Comunitario",
      categoria: "Comunidad",
      descripcion: "Fortaleciendo el vínculo entre el Hospital de Curepto y la comunidad.",
      imagen: "img/galeria/galeria_6a677ceda7965.jpg",
      activo: 1,
      vistas: 263,
    },
    {
      id: 24,
      titulo: "Homenaje a la Lactancia Materna",
      categoria: "Lactancia Materna",
      descripcion: "Reconocimiento a 16 madres que con amor y dedicación promueven la lactancia materna.",
      imagen: "img/galeria/galeria_6a79fe81bb5a8.jpg",
      activo: 1,
      vistas: 486,
    },
    {
      id: 25,
      titulo: "Homenaje a la Lactancia Materna – Familias",
      categoria: "Lactancia Materna",
      descripcion: "Madres, bebés y equipo de salud celebrando la semana de la lactancia materna.",
      imagen: "img/galeria/galeria_6a79fee79d7f4.jpg",
      activo: 1,
      vistas: 279,
    },
    {
      id: 26,
      titulo: "Homenaje a la Lactancia Materna – Reconocimiento",
      categoria: "Lactancia Materna",
      descripcion: "Entrega de reconocimientos en el auditorio del Hospital de Curepto.",
      imagen: "img/galeria/galeria_6a79ff61bb03c.jpg",
      activo: 1,
      vistas: 256,
    },
    {
      id: 27,
      titulo: "Homenaje a la Lactancia Materna – Equipo de Salud",
      categoria: "Lactancia Materna",
      descripcion: "Acompañamiento integral a madres y familias durante los primeros meses de vida.",
      imagen: "img/galeria/galeria_6a79ffab99a8f.jpg",
      activo: 1,
      vistas: 241,
    },
  ] as GaleriaItem[],

  videos_galeria: [
    {
      id: 1,
      titulo: "Bienvenida al Hospital de Curepto",
      categoria: "Institucional",
      descripcion: "Conoce nuestros servicios y el compromiso diario con la comunidad.",
      youtube_url: "https://www.youtube.com/watch?v=aqz-KE-bpKQ",
      youtube_id: "aqz-KE-bpKQ",
      activo: 1,
    },
  ] as VideoGaleria[],

  intranet_accesos_rapidos: [
    {
      id: 1,
      titulo: "Campus Virtual",
      descripcion: "Cursos, evaluaciones y certificados funcionarios",
      icono: "🎓",
      imagen: "img/intranet/intranet_6a319a77025cd.png",
      enlace: "campus.php",
      orden: 1,
      activo: 1,
    },
    {
      id: 2,
      titulo: "Autoatención SIRH",
      descripcion: "Sistema de Información de Recursos Humanos",
      icono: "📄",
      imagen: "img/intranet/intranet_6a3197755ac68.png",
      enlace: "#documentos",
      orden: 2,
      activo: 1,
    },
  ] as IntranetItem[],

  intranet_documentos: [
    {
      id: 1,
      titulo: "Solicitud de Permiso Administrativo",
      descripcion: "Formato oficial para solicitar días o medias jornadas de permiso administrativo ante Gestión de las Personas.",
      categoria: "Recursos Humanos",
      archivo: "documentos/intranet/formato_permiso_administrativo.doc",
      nombre_original: "Formato_Permiso_Administrativo_H_Curepto.doc",
      formato: "DOC",
      tamano: "1 KB",
      fecha_actualizacion: "2026-07-15",
      orden: 1,
      activo: 1,
    },
    {
      id: 2,
      titulo: "Solicitud de Feriado Legal",
      descripcion: "Formulario tipo para programación y autorización de feriado legal anual con firma de jefatura directa.",
      categoria: "Recursos Humanos",
      archivo: "documentos/intranet/formato_feriado_legal.doc",
      nombre_original: "Formato_Feriado_Legal_H_Curepto.doc",
      formato: "DOC",
      tamano: "1 KB",
      fecha_actualizacion: "2026-07-15",
      orden: 2,
      activo: 1,
    },
    {
      id: 3,
      titulo: "Notificación de Evento Adverso e Incidente Clínico",
      descripcion: "Formato estandarizado de la Unidad de Calidad y Seguridad del Paciente para reporte confidencial de incidentes.",
      categoria: "Calidad y Seguridad",
      archivo: "documentos/intranet/formato_evento_adverso.doc",
      nombre_original: "Formato_Evento_Adverso_H_Curepto.doc",
      formato: "DOC",
      tamano: "1 KB",
      fecha_actualizacion: "2026-07-20",
      orden: 3,
      activo: 1,
    },
    {
      id: 4,
      titulo: "Planilla Tipo de Programación de Turnos",
      descripcion: "Plantilla editable compatible con Excel para informar turnos mensuales por unidad o servicio clínico.",
      categoria: "Administración",
      archivo: "documentos/intranet/formato_planilla_turnos.csv",
      nombre_original: "Planilla_Programacion_Turnos_H_Curepto.csv",
      formato: "CSV",
      tamano: "1 KB",
      fecha_actualizacion: "2026-07-22",
      orden: 4,
      activo: 1,
    },
  ] as IntranetDocumento[],

  intranet_modulos: [
    {
      id: 1,
      titulo: "Campus Virtual",
      descripcion: "Capacitación en línea, evaluaciones y descarga de certificados.",
      icono: "🎓",
      imagen: "",
      enlace: "campus.php",
      orden: 1,
      activo: 1,
    },
    {
      id: 2,
      titulo: "Calidad y Seguridad",
      descripcion: "Protocolos institucionales, IAAS y documentos de acreditación.",
      icono: "✅",
      imagen: "",
      enlace: "campus.php",
      orden: 2,
      activo: 1,
    },
    {
      id: 3,
      titulo: "Autoatención SIRH",
      descripcion: "Sistema de Información de Recursos Humanos y documentos laborales.",
      icono: "👥",
      imagen: "",
      enlace: "quienessomos.php",
      orden: 3,
      activo: 1,
    },
    {
      id: 4,
      titulo: "Portal Público",
      descripcion: "Volver a la portada ciudadana del Hospital de Curepto.",
      icono: "🌐",
      imagen: "",
      enlace: "index.php",
      orden: 4,
      activo: 1,
    },
  ] as IntranetItem[],

  campus_categorias: [
    {
      id: 1,
      nombre: "Calidad y Seguridad del Paciente",
      descripcion: "Protocolos de acreditación, IAAS y prácticas clínicas seguras.",
      icono: "🛡️",
      orden: 1,
      activo: 1,
    },
    {
      id: 2,
      nombre: "Trato Usuario y Humanización",
      descripcion: "Herramientas de comunicación efectiva, Hospital Amigo y Ley MILA.",
      icono: "🤝",
      orden: 2,
      activo: 1,
    },
    {
      id: 3,
      nombre: "Seguridad de la Información",
      descripcion: "Buenas prácticas digitales, protección de datos y uso de ClaveÚnica.",
      icono: "🔐",
      orden: 3,
      activo: 1,
    },
  ] as CampusCategoria[],

  campus_cursos: [
    {
      id: 1,
      categoria_id: 1,
      titulo: "Curso Personal: Prevención y Control de IAAS e Higiene de Manos",
      descripcion:
        "Conoce los 5 momentos de la higiene de manos y las precauciones estándar para prevenir infecciones asociadas a la atención en salud.",
      imagen: "img/campus/campus_6a32bedb11249.png",
      tipo_contenido: "texto",
      video_url: "",
      documento_url: "",
      contenido:
        "Módulo 1: Importancia de la prevención de IAAS.\nLas Infecciones Asociadas a la Atención en Salud (IAAS) constituyen un evento adverso prevenible mediante el cumplimiento estricto de las precauciones estándar.\n\nMódulo 2: Los 5 momentos para la higiene de manos (OMS).\n1. Antes de tocar al paciente.\n2. Antes de realizar una tarea limpia o aséptica.\n3. Después del riesgo de exposición a líquidos corporales.\n4. Después de tocar al paciente.\n5. Después del contacto con el entorno del paciente.\n\nMódulo 3: Uso correcto de Elementos de Protección Personal (EPP).\nLa selección y retiro adecuado de guantes, mascarilla, pechera y protección ocular reduce significativamente el riesgo de transmisión cruzada.",
      duracion: "2 horas",
      puntaje_aprobacion: 70,
      intentos_maximos: 3,
      orden: 1,
      activo: 1,
    },
    {
      id: 2,
      categoria_id: 2,
      titulo: "Hospital Amigo y Ley de Derechos y Deberes de los Pacientes (Ley 20.584)",
      descripcion:
        "Revisión práctica de los principios de trato digno, acompañamiento familiar (Ley MILA) y confidencialidad de la ficha clínica.",
      imagen: "img/noticias/inicio_6a79dcd76e126.png",
      tipo_contenido: "texto",
      video_url: "",
      documento_url: "",
      contenido:
        "La Ley N° 20.584 regula los derechos y deberes que tienen las personas en relación con acciones vinculadas a su atención en salud, complementada por la estrategia Hospital Amigo y la Ley MILA (Ley N° 21.372).\n\nPrincipios clave:\n- Trato digno y respetuoso en todo momento.\n- Reserva y confidencialidad de la información contenida en la ficha clínica.\n- Derecho a recibir información oportuna y comprensible sobre diagnóstico y tratamientos.\n- Acompañamiento digno y consentimiento informado previo a procedimientos invasivos.",
      duracion: "1.5 horas",
      puntaje_aprobacion: 70,
      intentos_maximos: 3,
      orden: 2,
      activo: 1,
    },
  ] as CampusCurso[],

  campus_preguntas: [
    {
      id: 1,
      curso_id: 1,
      pregunta: "¿Cuántos momentos para la higiene de manos establece la Organización Mundial de la Salud (OMS)?",
      tipo: "alternativa",
      orden: 1,
      activo: 1,
    },
    {
      id: 2,
      curso_id: 1,
      pregunta: "¿Cuál es la medida más efectiva y sencilla para prevenir la transmisión cruzada de IAAS?",
      tipo: "alternativa",
      orden: 2,
      activo: 1,
    },
    {
      id: 3,
      curso_id: 1,
      pregunta: "La higiene de manos debe realizarse también después del contacto con el entorno del paciente.",
      tipo: "verdadero_falso",
      orden: 3,
      activo: 1,
    },
    {
      id: 4,
      curso_id: 2,
      pregunta: "¿Qué ley regula los derechos y deberes de las personas en su atención de salud en Chile?",
      tipo: "alternativa",
      orden: 1,
      activo: 1,
    },
    {
      id: 5,
      curso_id: 2,
      pregunta: "La información contenida en la ficha clínica es confidencial y reservada.",
      tipo: "verdadero_falso",
      orden: 2,
      activo: 1,
    },
  ] as CampusPregunta[],

  campus_respuestas: [
    { id: 1, pregunta_id: 1, respuesta: "3 momentos", correcta: 0, orden: 1 },
    { id: 2, pregunta_id: 1, respuesta: "5 momentos", correcta: 1, orden: 2 },
    { id: 3, pregunta_id: 1, respuesta: "7 momentos", correcta: 0, orden: 3 },
    { id: 4, pregunta_id: 2, respuesta: "Higiene de manos oportuna y correcta", correcta: 1, orden: 1 },
    { id: 5, pregunta_id: 2, respuesta: "Uso exclusivo de guantes sin lavado previo", correcta: 0, orden: 2 },
    { id: 6, pregunta_id: 2, respuesta: "Ventilar la sala una vez al día", correcta: 0, orden: 3 },
    { id: 7, pregunta_id: 3, respuesta: "Verdadero", correcta: 1, orden: 1 },
    { id: 8, pregunta_id: 3, respuesta: "Falso", correcta: 0, orden: 2 },
    { id: 9, pregunta_id: 4, respuesta: "Ley N° 20.584", correcta: 1, orden: 1 },
    { id: 10, pregunta_id: 4, respuesta: "Ley N° 18.834", correcta: 0, orden: 2 },
    { id: 11, pregunta_id: 4, respuesta: "Ley N° 19.628", correcta: 0, orden: 3 },
    { id: 12, pregunta_id: 5, respuesta: "Verdadero", correcta: 1, orden: 1 },
    { id: 13, pregunta_id: 5, respuesta: "Falso", correcta: 0, orden: 2 },
  ] as CampusRespuesta[],

  campus_curso_documentos: [
    {
      id: 1,
      curso_id: 1,
      titulo: "Guía Clínica: Los 5 Momentos de la Higiene de Manos (OMS)",
      descripcion: "Manual de estudio oficial con tiempos de lavado, fricción con alcohol gel y recomendaciones IAAS.",
      archivo: "documentos/cursos/guia_higiene_manos_iaas.pdf",
      nombre_original: "Guia_Higiene_Manos_IAAS_H_Curepto.pdf",
      formato: "PDF",
      tamano: "2 KB",
      fecha_actualizacion: "2026-08-01",
      orden: 1,
      activo: 1,
    },
    {
      id: 2,
      curso_id: 1,
      titulo: "Pauta de Observación de Uso Correcto de EPP",
      descripcion: "Formato Word editable para supervisión clínica de colocación y retiro de Elementos de Protección Personal.",
      archivo: "documentos/cursos/pauta_observacion_epp.doc",
      nombre_original: "Pauta_Observacion_EPP_H_Curepto.doc",
      formato: "DOC",
      tamano: "1 KB",
      fecha_actualizacion: "2026-08-01",
      orden: 2,
      activo: 1,
    },
    {
      id: 3,
      curso_id: 1,
      titulo: "Lista de Chequeo de Precauciones Estándar",
      descripcion: "Planilla descargable para verificación periódica de cumplimiento en unidades clínicas.",
      archivo: "documentos/cursos/lista_chequeo_precauciones_estandar.csv",
      nombre_original: "Lista_Chequeo_Precauciones_Estandar.csv",
      formato: "CSV",
      tamano: "1 KB",
      fecha_actualizacion: "2026-08-01",
      orden: 3,
      activo: 1,
    },
    {
      id: 4,
      curso_id: 2,
      titulo: "Resumen Práctico: Ley N° 20.584 y Ley MILA",
      descripcion: "Síntesis de lectura obligatoria sobre derechos y deberes del paciente y reserva de ficha clínica.",
      archivo: "documentos/cursos/resumen_ley_20584_derechos_deberes.pdf",
      nombre_original: "Resumen_Ley_20584_Derechos_Deberes.pdf",
      formato: "PDF",
      tamano: "2 KB",
      fecha_actualizacion: "2026-08-01",
      orden: 1,
      activo: 1,
    },
    {
      id: 5,
      curso_id: 2,
      titulo: "Protocolo de Acompañamiento Hospital Amigo",
      descripcion: "Documento Word con orientaciones prácticas de acogida familiar y canales OIRS.",
      archivo: "documentos/cursos/protocolo_acompanamiento_hospital_amigo.doc",
      nombre_original: "Protocolo_Hospital_Amigo_H_Curepto.doc",
      formato: "DOC",
      tamano: "1 KB",
      fecha_actualizacion: "2026-08-01",
      orden: 2,
      activo: 1,
    },
  ] as CampusCursoDocumento[],

  campus_resultados: [] as CampusResultado[],
  campus_certificados: [] as CampusCertificado[],
};
