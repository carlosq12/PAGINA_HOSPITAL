import fs from "node:fs";
import path from "node:path";
import multer from "multer";
import { Router } from "express";
import type { NextFunction, Request, Response } from "express";
import { store } from "../data/store.ts";
import { BASE_URL, obtenerYoutubeId } from "../helpers.ts";
import {
  ensureAdminCsrfToken,
  hashPassword,
  sanitizeLocalImagePath,
  verifyAdminCsrfQuery,
} from "../security.ts";

const router = Router();

const ALLOWED_EXTS = new Set([".jpg", ".jpeg", ".png", ".webp"]);
const ALLOWED_IMG_MIMES = new Set([
  "image/jpeg",
  "image/png",
  "image/webp",
]);
const ALLOWED_DOC_EXTS = new Set([
  ".pdf",
  ".doc",
  ".docx",
  ".xls",
  ".xlsx",
  ".ppt",
  ".pptx",
  ".odt",
  ".ods",
  ".csv",
  ".rtf",
  ".txt",
]);
const VALID_ROLES = new Set(["admin", "editor", "funcionario"]);

function formatFileSize(bytes: number): string {
  if (!Number.isFinite(bytes) || bytes <= 0) return "1 KB";
  if (bytes >= 1024 * 1024) {
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
  }
  return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

function isAllowedImageUpload(file: Express.Multer.File): boolean {
  const ext = path.extname(file.originalname).toLowerCase();
  return ALLOWED_EXTS.has(ext) && ALLOWED_IMG_MIMES.has(file.mimetype);
}

function createUploader(subdir: string, prefix: string) {
  const dest = path.resolve(process.cwd(), "img", subdir);
  const storage = multer.diskStorage({
    destination: (_req, _file, cb) => {
      fs.mkdirSync(dest, { recursive: true });
      cb(null, dest);
    },
    filename: (_req, file, cb) => {
      const ext = path.extname(file.originalname).toLowerCase();
      const safeExt = ALLOWED_EXTS.has(ext) ? ext : ".png";
      cb(null, `${prefix}_${Date.now()}${safeExt}`);
    },
  });

  return multer({
    storage,
    limits: { fileSize: 10 * 1024 * 1024 },
    fileFilter: (_req, file, cb) => {
      cb(null, isAllowedImageUpload(file));
    },
  });
}

const uploadIntranetMixed = multer({
  limits: { fileSize: 15 * 1024 * 1024 },
  storage: multer.diskStorage({
    destination: (_req, file, cb) => {
      const dest =
        file.fieldname === "archivo"
          ? path.resolve(process.cwd(), "documentos", "intranet")
          : path.resolve(process.cwd(), "img", "intranet");
      fs.mkdirSync(dest, { recursive: true });
      cb(null, dest);
    },
    filename: (_req, file, cb) => {
      const ext = path.extname(file.originalname).toLowerCase();
      if (file.fieldname === "archivo") {
        const safeExt = ALLOWED_DOC_EXTS.has(ext) ? ext : ".pdf";
        cb(null, `doc_${Date.now()}${safeExt}`);
      } else {
        const safeExt = ALLOWED_EXTS.has(ext) ? ext : ".png";
        cb(null, `intranet_${Date.now()}${safeExt}`);
      }
    },
  }),
  fileFilter: (_req, file, cb) => {
    const ext = path.extname(file.originalname).toLowerCase();
    if (file.fieldname === "archivo") {
      cb(null, ALLOWED_DOC_EXTS.has(ext));
      return;
    }
    cb(null, isAllowedImageUpload(file));
  },
});

const uploadInicio = createUploader("inicio", "inicio");
const uploadNoticias = createUploader("noticias", "inicio");
const uploadServicios = createUploader("servicios", "inicio");
const uploadQs = createUploader("", "qs");
const uploadDirectivos = createUploader("directivos", "directivo");
const uploadGaleria = createUploader("galeria", "galeria");
const uploadCampusMixed = multer({
  limits: { fileSize: 15 * 1024 * 1024 },
  storage: multer.diskStorage({
    destination: (_req, file, cb) => {
      const dest =
        file.fieldname === "archivo"
          ? path.resolve(process.cwd(), "documentos", "cursos")
          : path.resolve(process.cwd(), "img", "campus");
      fs.mkdirSync(dest, { recursive: true });
      cb(null, dest);
    },
    filename: (_req, file, cb) => {
      const ext = path.extname(file.originalname).toLowerCase();
      if (file.fieldname === "archivo") {
        const safeExt = ALLOWED_DOC_EXTS.has(ext) ? ext : ".pdf";
        cb(null, `curso_doc_${Date.now()}${safeExt}`);
      } else {
        const safeExt = ALLOWED_EXTS.has(ext) ? ext : ".png";
        cb(null, `campus_${Date.now()}${safeExt}`);
      }
    },
  }),
  fileFilter: (_req, file, cb) => {
    const ext = path.extname(file.originalname).toLowerCase();
    if (file.fieldname === "archivo") {
      cb(null, ALLOWED_DOC_EXTS.has(ext));
      return;
    }
    cb(null, isAllowedImageUpload(file));
  },
});

function requireAdmin(req: Request, res: Response, next: NextFunction) {
  if (!req.session.admin || req.session.usuario_rol !== "admin") {
    res.redirect(`${BASE_URL}/login.php`);
    return;
  }
  ensureAdminCsrfToken(req);
  next();
}

router.use("/admin", requireAdmin);

router.get("/admin", (_req: Request, res: Response) => {
  res.redirect(`${BASE_URL}/admin/index_adm.php`);
});

/* ========================
   1. USUARIOS (index_adm)
======================== */
router.get("/admin/index_adm.php", (req: Request, res: Response) => {
  if (req.query.eliminar) {
    if (!verifyAdminCsrfQuery(req)) {
      req.session.mensaje_usuario = "Solicitud de eliminación no autorizada. Recarga la página e intenta nuevamente.";
      req.session.tipo_mensaje_usuario = "error";
      res.redirect(`${BASE_URL}/admin/index_adm.php`);
      return;
    }
    const idEliminar = Number.parseInt(String(req.query.eliminar), 10);
    if (req.session.usuario_id && idEliminar === req.session.usuario_id) {
      req.session.mensaje_usuario = "Error: No puedes eliminar tu propia cuenta.";
      req.session.tipo_mensaje_usuario = "error";
    } else {
      store.usuarios = store.usuarios.filter((u) => u.id !== idEliminar);
      req.session.mensaje_usuario = "Usuario eliminado correctamente.";
      req.session.tipo_mensaje_usuario = "success";
    }
    res.redirect(`${BASE_URL}/admin/index_adm.php`);
    return;
  }

  const mensaje = req.session.mensaje_usuario || "";
  const tipo_mensaje = req.session.tipo_mensaje_usuario || "success";
  delete req.session.mensaje_usuario;
  delete req.session.tipo_mensaje_usuario;

  let usuario_modo_edicion = null;
  if (req.query.editar) {
    const idEditar = Number.parseInt(String(req.query.editar), 10);
    usuario_modo_edicion = store.usuarios.find((u) => u.id === idEditar) || null;
  }

  const usuarios = [...store.usuarios].sort((a, b) => b.id - a.id);

  res.render("admin/index_adm", {
    mensaje,
    tipo_mensaje,
    usuario_modo_edicion,
    usuarios,
    total_usuarios: usuarios.length,
    total_noticias: store.noticias.length,
    total_galeria: store.galeria.length,
  });
});

router.post("/admin/index_adm.php", (req: Request, res: Response) => {
  if (req.body.cerrar_sesion) {
    req.session.destroy(() => res.redirect(`${BASE_URL}/login.php`));
    return;
  }

  const nombre = String(req.body.nombre ?? "").trim();
  const usuario = String(req.body.usuario ?? "").trim();
  const rut = String(req.body.rut ?? "").trim();
  const correo = String(req.body.correo ?? "").trim();
  const cargo = String(req.body.cargo ?? "").trim();
  const unidad = String(req.body.unidad ?? "").trim();
  const rawRol = String(req.body.rol ?? "funcionario").trim();
  const rol = (VALID_ROLES.has(rawRol) ? rawRol : "funcionario") as
    | "admin"
    | "editor"
    | "funcionario";
  const activo = req.body.activo ? 1 : 0;
  const clave = String(req.body.clave ?? "").trim();

  if (req.body.usuario_id) {
    const idEditar = Number.parseInt(String(req.body.usuario_id), 10);
    const existing = store.usuarios.find((u) => u.id === idEditar);
    if (existing) {
      const isSelf = req.session.usuario_id && existing.id === req.session.usuario_id;
      existing.nombre = nombre || existing.nombre;
      existing.usuario = usuario || existing.usuario;
      existing.rut = rut || existing.rut;
      existing.correo = correo;
      existing.cargo = cargo;
      existing.unidad = unidad;
      existing.rol = isSelf ? "admin" : rol;
      existing.activo = isSelf ? 1 : activo;
      if (clave) existing.clave = hashPassword(clave);
    }
    req.session.mensaje_usuario = "Usuario actualizado correctamente.";
    req.session.tipo_mensaje_usuario = "success";
    res.redirect(`${BASE_URL}/admin/index_adm.php`);
    return;
  }

  if (nombre && usuario && rut && clave) {
    const duplicado = store.usuarios.some(
      (u) => u.usuario.toLowerCase() === usuario.toLowerCase()
    );
    if (duplicado) {
      req.session.mensaje_usuario = "Ya existe un usuario registrado con ese nombre de acceso.";
      req.session.tipo_mensaje_usuario = "error";
      res.redirect(`${BASE_URL}/admin/index_adm.php`);
      return;
    }

    store.usuarios.push({
      id: store.nextId(store.usuarios),
      nombre,
      usuario,
      rut,
      correo,
      cargo,
      unidad,
      clave: hashPassword(clave),
      rol,
      activo,
    });
    req.session.mensaje_usuario = "Nuevo usuario registrado correctamente.";
    req.session.tipo_mensaje_usuario = "success";
  } else {
    req.session.mensaje_usuario = "Complete nombre, usuario, RUN y contraseña.";
    req.session.tipo_mensaje_usuario = "error";
  }

  res.redirect(`${BASE_URL}/admin/index_adm.php`);
});

/* ========================
   2. INICIO (inicio_adm)
======================== */
router.get("/admin/inicio_adm.php", (req: Request, res: Response) => {
  const hashByTipo: Record<string, string> = {
    hero: "#carrusel",
    acceso: "#accesos",
    destacado: "#destacados",
    noticia: "#noticias",
    servicio: "#servicios",
  };

  if (req.query.eliminar && req.query.tipo) {
    const tipo = String(req.query.tipo);
    const hash = hashByTipo[tipo] || "";
    if (!verifyAdminCsrfQuery(req)) {
      req.session.mensaje_inicio = "Solicitud de eliminación no autorizada. Recarga la página e intenta nuevamente.";
      res.redirect(`${BASE_URL}/admin/inicio_adm.php${hash}`);
      return;
    }
    const id = Number.parseInt(String(req.query.eliminar), 10);

    if (tipo === "hero") {
      store.inicio_hero = store.inicio_hero.filter((i) => i.id !== id);
    } else if (tipo === "acceso") {
      store.inicio_accesos = store.inicio_accesos.filter((i) => i.id !== id);
    } else if (tipo === "destacado") {
      store.accesos_destacados = store.accesos_destacados.filter((i) => i.id !== id);
    } else if (tipo === "noticia") {
      store.noticias = store.noticias.filter((i) => i.id !== id);
    } else if (tipo === "servicio") {
      store.servicios = store.servicios.filter((i) => i.id !== id);
    }

    req.session.mensaje_inicio = "Registro eliminado correctamente.";
    res.redirect(`${BASE_URL}/admin/inicio_adm.php${hash}`);
    return;
  }

  const mensaje = req.session.mensaje_inicio || "";
  delete req.session.mensaje_inicio;

  const tipoEditar = req.query.tipo ? String(req.query.tipo) : "";
  const idEditar = req.query.editar ? Number.parseInt(String(req.query.editar), 10) : 0;

  const heroEditar =
    tipoEditar === "hero" && idEditar > 0
      ? store.inicio_hero.find((i) => i.id === idEditar) || null
      : null;
  const accesoEditar =
    tipoEditar === "acceso" && idEditar > 0
      ? store.inicio_accesos.find((i) => i.id === idEditar) || null
      : null;
  const destacadoEditar =
    tipoEditar === "destacado" && idEditar > 0
      ? store.accesos_destacados.find((i) => i.id === idEditar) || null
      : null;
  const noticiaEditar =
    tipoEditar === "noticia" && idEditar > 0
      ? store.noticias.find((i) => i.id === idEditar) || null
      : null;
  const servicioEditar =
    tipoEditar === "servicio" && idEditar > 0
      ? store.servicios.find((i) => i.id === idEditar) || null
      : null;

  const heroes = [...store.inicio_hero].sort((a, b) => a.orden - b.orden || b.id - a.id);
  const accesos = [...store.inicio_accesos].sort((a, b) => a.orden - b.orden || b.id - a.id);
  const destacados = [...store.accesos_destacados].sort((a, b) => a.orden - b.orden || b.id - a.id);
  const noticias = [...store.noticias].sort((a, b) => b.fecha.localeCompare(a.fecha) || b.id - a.id);
  const servicios = [...store.servicios].sort((a, b) => a.orden - b.orden || b.id - a.id);
  const redes = [...store.redes_sociales].sort((a, b) => a.id - b.id);

  res.render("admin/inicio_adm", {
    mensaje,
    heroes,
    accesos,
    destacados,
    noticias,
    servicios,
    redes,
    heroEditar,
    accesoEditar,
    destacadoEditar,
    noticiaEditar,
    servicioEditar,
    contacto: store.contacto,
    instagramConfig: store.instagram_config,
    facebookConfig: store.facebook_config,
  });
});

router.post(
  "/admin/inicio_adm.php",
  (req: Request, res: Response, next: NextFunction) => {
    const contentType = req.headers["content-type"] || "";
    if (contentType.includes("multipart/form-data")) {
      uploadInicio.single("imagen")(req, res, (err) => {
        if (err) {
          next(err);
          return;
        }
        next();
      });
      return;
    }
    next();
  },
  (req: Request, res: Response) => {
    if (req.body.cerrar_sesion) {
      req.session.destroy(() => res.redirect(`${BASE_URL}/login.php`));
      return;
    }

    const accion = String(req.body.accion ?? "");
    const uploadedRelPath = req.file ? `img/inicio/${req.file.filename}` : "";
    const idPost = Number.parseInt(String(req.body.id ?? "0"), 10) || 0;

    if (
      accion === "guardar_hero" ||
      accion === "actualizar_hero" ||
      req.body.guardar_hero ||
      req.body.actualizar_hero
    ) {
      const esAct = (accion === "actualizar_hero" || Boolean(req.body.actualizar_hero)) && idPost > 0;
      if (esAct) {
        const item = store.inicio_hero.find((h) => h.id === idPost);
        if (item) {
          item.titulo = String(req.body.titulo ?? "").trim();
          item.subtitulo = String(req.body.subtitulo ?? "").trim();
          item.texto_boton = String(req.body.texto_boton ?? "").trim();
          item.enlace_boton = String(req.body.enlace_boton ?? "").trim();
          if (uploadedRelPath) {
            item.imagen = uploadedRelPath;
          }
          item.orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
          item.activo = req.body.activo ? 1 : 0;
          req.session.mensaje_inicio = "Slide actualizado correctamente.";
        }
      } else {
        store.inicio_hero.push({
          id: store.nextId(store.inicio_hero),
          titulo: String(req.body.titulo ?? "").trim(),
          subtitulo: String(req.body.subtitulo ?? "").trim(),
          texto_boton: String(req.body.texto_boton ?? "").trim(),
          enlace_boton: String(req.body.enlace_boton ?? "").trim(),
          imagen:
            uploadedRelPath ||
            sanitizeLocalImagePath(req.body.imagen_actual) ||
            "img/hospital1.jpg",
          orden: Number.parseInt(String(req.body.orden ?? "0"), 10) || 0,
          activo: req.body.activo ? 1 : 0,
        });
        req.session.mensaje_inicio = "Slide agregado correctamente.";
      }
      res.redirect(`${BASE_URL}/admin/inicio_adm.php#carrusel`);
      return;
    }

    if (
      accion === "guardar_acceso" ||
      accion === "actualizar_acceso" ||
      req.body.guardar_acceso ||
      req.body.actualizar_acceso
    ) {
      const esAct = (accion === "actualizar_acceso" || Boolean(req.body.actualizar_acceso)) && idPost > 0;
      if (esAct) {
        const item = store.inicio_accesos.find((a) => a.id === idPost);
        if (item) {
          item.titulo = String(req.body.titulo ?? "").trim();
          item.descripcion = String(req.body.descripcion ?? "").trim();
          item.icono = String(req.body.icono ?? "").trim();
          item.enlace = String(req.body.enlace ?? "#").trim() || "#";
          if (req.body.eliminar_imagen) {
            item.imagen = "";
          }
          if (uploadedRelPath) {
            item.imagen = uploadedRelPath;
          }
          item.orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
          item.activo = req.body.activo ? 1 : 0;
          req.session.mensaje_inicio = "Acceso rápido actualizado correctamente.";
        }
      } else {
        store.inicio_accesos.push({
          id: store.nextId(store.inicio_accesos),
          titulo: String(req.body.titulo ?? "").trim(),
          descripcion: String(req.body.descripcion ?? "").trim(),
          icono: String(req.body.icono ?? "").trim(),
          imagen: uploadedRelPath,
          enlace: String(req.body.enlace ?? "#").trim() || "#",
          orden: Number.parseInt(String(req.body.orden ?? "0"), 10) || 0,
          activo: req.body.activo ? 1 : 0,
        });
        req.session.mensaje_inicio = "Acceso rápido agregado correctamente.";
      }
      res.redirect(`${BASE_URL}/admin/inicio_adm.php#accesos`);
      return;
    }

    if (
      accion === "guardar_destacado" ||
      accion === "actualizar_destacado" ||
      req.body.guardar_destacado ||
      req.body.actualizar_destacado
    ) {
      const esAct = (accion === "actualizar_destacado" || Boolean(req.body.actualizar_destacado)) && idPost > 0;
      if (esAct) {
        const item = store.accesos_destacados.find((d) => d.id === idPost);
        if (item) {
          item.titulo = String(req.body.titulo ?? "").trim();
          item.subtitulo = String(req.body.subtitulo ?? "").trim();
          item.enlace = String(req.body.enlace ?? "#").trim() || "#";
          if (req.body.eliminar_imagen) {
            item.imagen = "";
          }
          if (uploadedRelPath) {
            item.imagen = uploadedRelPath;
          }
          item.orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
          item.activo = req.body.activo ? 1 : 0;
          req.session.mensaje_inicio = "Acceso destacado actualizado correctamente.";
        }
      } else {
        store.accesos_destacados.push({
          id: store.nextId(store.accesos_destacados),
          titulo: String(req.body.titulo ?? "").trim(),
          subtitulo: String(req.body.subtitulo ?? "").trim(),
          imagen: uploadedRelPath,
          enlace: String(req.body.enlace ?? "#").trim() || "#",
          orden: Number.parseInt(String(req.body.orden ?? "0"), 10) || 0,
          activo: req.body.activo ? 1 : 0,
        });
        req.session.mensaje_inicio = "Acceso destacado agregado correctamente.";
      }
      res.redirect(`${BASE_URL}/admin/inicio_adm.php#destacados`);
      return;
    }

    if (
      accion === "guardar_noticia" ||
      accion === "actualizar_noticia" ||
      req.body.guardar_noticia ||
      req.body.actualizar_noticia
    ) {
      let imagen = uploadedRelPath;
      if (req.file) {
        const destDir = path.resolve(process.cwd(), "img", "noticias");
        fs.mkdirSync(destDir, { recursive: true });
        const destFile = path.join(destDir, req.file.filename);
        fs.renameSync(req.file.path, destFile);
        imagen = `img/noticias/${req.file.filename}`;
      }
      const esAct = (accion === "actualizar_noticia" || Boolean(req.body.actualizar_noticia)) && idPost > 0;
      if (esAct) {
        const item = store.noticias.find((n) => n.id === idPost);
        if (item) {
          item.titulo = String(req.body.titulo ?? "").trim();
          item.resumen = String(req.body.resumen ?? "").trim();
          item.contenido = String(req.body.contenido ?? "").trim();
          item.categoria = String(req.body.categoria ?? "General").trim() || "General";
          item.color_tag = String(req.body.color_tag ?? "primary");
          item.fecha = String(req.body.fecha ?? item.fecha);
          item.activo = req.body.activo ? 1 : 0;
          if (imagen) {
            item.imagen = imagen;
          }
          req.session.mensaje_inicio = "Noticia actualizada correctamente.";
        }
      } else {
        store.noticias.push({
          id: store.nextId(store.noticias),
          titulo: String(req.body.titulo ?? "").trim(),
          resumen: String(req.body.resumen ?? "").trim(),
          contenido: String(req.body.contenido ?? "").trim(),
          imagen,
          categoria: String(req.body.categoria ?? "General").trim() || "General",
          color_tag: String(req.body.color_tag ?? "primary"),
          fecha: String(req.body.fecha ?? new Date().toISOString().slice(0, 10)),
          activo: req.body.activo ? 1 : 0,
        });
        req.session.mensaje_inicio = "Noticia agregada correctamente.";
      }
      res.redirect(`${BASE_URL}/admin/inicio_adm.php#noticias`);
      return;
    }

    if (
      accion === "guardar_servicio" ||
      accion === "actualizar_servicio" ||
      req.body.guardar_servicio ||
      req.body.actualizar_servicio
    ) {
      let imagen = uploadedRelPath;
      if (req.file) {
        const destDir = path.resolve(process.cwd(), "img", "servicios");
        fs.mkdirSync(destDir, { recursive: true });
        const destFile = path.join(destDir, req.file.filename);
        fs.renameSync(req.file.path, destFile);
        imagen = `img/servicios/${req.file.filename}`;
      }
      const esAct = (accion === "actualizar_servicio" || Boolean(req.body.actualizar_servicio)) && idPost > 0;
      if (esAct) {
        const item = store.servicios.find((s) => s.id === idPost);
        if (item) {
          item.titulo = String(req.body.titulo ?? "").trim();
          item.descripcion = String(req.body.descripcion ?? "").trim();
          item.orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
          item.activo = req.body.activo ? 1 : 0;
          if (req.body.eliminar_imagen) {
            item.imagen = "";
          }
          if (imagen) {
            item.imagen = imagen;
          }
          req.session.mensaje_inicio = "Servicio actualizado correctamente.";
        }
      } else {
        store.servicios.push({
          id: store.nextId(store.servicios),
          titulo: String(req.body.titulo ?? "").trim(),
          descripcion: String(req.body.descripcion ?? "").trim(),
          imagen,
          orden: Number.parseInt(String(req.body.orden ?? "0"), 10) || 0,
          activo: req.body.activo ? 1 : 0,
        });
        req.session.mensaje_inicio = "Servicio agregado correctamente.";
      }
      res.redirect(`${BASE_URL}/admin/inicio_adm.php#servicios`);
      return;
    }

    if (accion === "guardar_contacto" || req.body.guardar_contacto) {
      store.contacto.nombre = String(req.body.nombre ?? "");
      store.contacto.direccion = String(req.body.direccion ?? "");
      store.contacto.telefono = String(req.body.telefono ?? "");
      store.contacto.correo = String(req.body.correo ?? "");
      store.contacto.mapa = String(req.body.mapa ?? "");
      req.session.mensaje_inicio = "Contacto actualizado correctamente.";
      res.redirect(`${BASE_URL}/admin/inicio_adm.php#contacto`);
      return;
    }

    if (accion === "guardar_redes" || req.body.guardar_redes) {
      const redesBody = req.body.redes as Record<
        string,
        { enlace?: string; activo?: string }
      > | undefined;
      if (redesBody) {
        for (const red of store.redes_sociales) {
          const entry = redesBody[String(red.id)];
          if (entry) {
            red.enlace = String(entry.enlace ?? "").trim();
            red.activo = entry.activo ? 1 : 0;
          }
        }
      }
      req.session.mensaje_inicio = "Redes sociales actualizadas correctamente.";
      res.redirect(`${BASE_URL}/admin/inicio_adm.php`);
      return;
    }

    if (accion === "guardar_instagram" || req.body.guardar_instagram) {
      const igId = String(req.body.instagram_id ?? "").trim();
      const newToken = String(req.body.access_token ?? "").trim();
      if (igId && /^\d{5,30}$/.test(igId)) {
        store.instagram_config.instagram_id = igId;
      }
      if (newToken) {
        store.instagram_config.access_token = newToken;
      }
      store.instagram_config.fecha_token = String(
        req.body.fecha_token ?? new Date().toISOString().slice(0, 10)
      ).trim();
      store.instagram_config.activo = req.body.activo ? 1 : 0;
      req.session.mensaje_inicio =
        "Configuración de Instagram actualizada correctamente.";
      res.redirect(`${BASE_URL}/admin/inicio_adm.php#instagram`);
      return;
    }

    if (accion === "guardar_facebook" || req.body.guardar_facebook) {
      const pageId = String(req.body.page_id ?? "").trim();
      const newToken = String(req.body.access_token ?? "").trim();
      if (pageId && /^\d{5,30}$/.test(pageId)) {
        store.facebook_config.page_id = pageId;
      }
      if (newToken) {
        store.facebook_config.access_token = newToken;
      }
      store.facebook_config.fecha_token = String(
        req.body.fecha_token ?? new Date().toISOString().slice(0, 10)
      ).trim();
      store.facebook_config.activo = req.body.activo ? 1 : 0;
      req.session.mensaje_inicio =
        "Configuración de Facebook actualizada correctamente.";
      res.redirect(`${BASE_URL}/admin/inicio_adm.php#facebook`);
      return;
    }

    res.redirect(`${BASE_URL}/admin/inicio_adm.php`);
  }
);

/* ========================
   3. QUIÉNES SOMOS (quienessomos_adm)
======================== */
router.get("/admin/quienessomos_adm.php", (req: Request, res: Response) => {
  if (req.query.eliminar_directivo) {
    if (!verifyAdminCsrfQuery(req)) {
      req.session.mensaje_qs = "Solicitud de eliminación no autorizada. Recarga la página e intenta nuevamente.";
      res.redirect(`${BASE_URL}/admin/quienessomos_adm.php`);
      return;
    }
    const id = Number.parseInt(String(req.query.eliminar_directivo), 10);
    store.directivos = store.directivos.filter((d) => d.id !== id);
    req.session.mensaje_qs = "Directivo eliminado correctamente.";
    res.redirect(`${BASE_URL}/admin/quienessomos_adm.php`);
    return;
  }

  const mensaje = req.session.mensaje_qs || "";
  delete req.session.mensaje_qs;

  let directivoEditar = null;
  if (req.query.editar_directivo) {
    const idEditar = Number.parseInt(String(req.query.editar_directivo), 10);
    directivoEditar = store.directivos.find((d) => d.id === idEditar) || null;
  }

  const directivos = [...store.directivos].sort((a, b) => a.orden - b.orden);

  res.render("admin/quienessomos_adm", {
    mensaje,
    qs: store.quienes_somos,
    directivos,
    directivoEditar,
  });
});

router.post(
  "/admin/quienessomos_adm.php",
  (req: Request, res: Response, next: NextFunction) => {
    const contentType = req.headers["content-type"] || "";
    if (contentType.includes("multipart/form-data")) {
      uploadQs.fields([
        { name: "imagen_principal", maxCount: 1 },
        { name: "imagen_directivo", maxCount: 1 },
      ])(req, res, (err) => {
        if (err) {
          next(err);
          return;
        }
        next();
      });
      return;
    }
    next();
  },
  (req: Request, res: Response) => {
    if (req.body.cerrar_sesion) {
      req.session.destroy(() => res.redirect(`${BASE_URL}/login.php`));
      return;
    }

    const files = (req.files || {}) as Record<string, Express.Multer.File[]>;
    const accion = String(req.body.accion ?? "");

    if (accion === "guardar_qs" || req.body.guardar_qs) {
      store.quienes_somos.titulo_hero = String(req.body.titulo_hero ?? "").trim();
      store.quienes_somos.texto_hero = String(req.body.texto_hero ?? "").trim();
      store.quienes_somos.historia = String(req.body.historia ?? "").trim();
      store.quienes_somos.mision = String(req.body.mision ?? "").trim();
      store.quienes_somos.vision = String(req.body.vision ?? "").trim();
      store.quienes_somos.compromiso = String(req.body.compromiso ?? "").trim();

      const imgFile = files.imagen_principal?.[0];
      if (imgFile) {
        store.quienes_somos.imagen_principal = `img/${imgFile.filename}`;
      } else if (req.body.imagen_actual) {
        const safeImg = sanitizeLocalImagePath(req.body.imagen_actual);
        if (safeImg) store.quienes_somos.imagen_principal = safeImg;
      }

      req.session.mensaje_qs = "Información actualizada correctamente.";
      res.redirect(`${BASE_URL}/admin/quienessomos_adm.php`);
      return;
    }

    if (accion === "guardar_directivo" || req.body.guardar_directivo) {
      const id = Number.parseInt(String(req.body.directivo_id ?? "0"), 10);
      const dir = store.directivos.find((d) => d.id === id);
      if (dir) {
        dir.nombre = String(req.body.nombre ?? "").trim();
        dir.cargo = String(req.body.cargo ?? "").trim();
        dir.orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
        dir.activo = req.body.activo ? 1 : 0;

        const dirFile = files.imagen_directivo?.[0];
        if (dirFile) {
          const destDir = path.resolve(process.cwd(), "img", "directivos");
          fs.mkdirSync(destDir, { recursive: true });
          const destFile = path.join(destDir, dirFile.filename);
          fs.renameSync(dirFile.path, destFile);
          dir.imagen = `img/directivos/${dirFile.filename}`;
        }
      }
      req.session.mensaje_qs = "Directivo actualizado correctamente.";
      res.redirect(`${BASE_URL}/admin/quienessomos_adm.php`);
      return;
    }

    res.redirect(`${BASE_URL}/admin/quienessomos_adm.php`);
  }
);

/* ========================
   4. GALERÍA (galeria_adm)
======================== */
router.get("/admin/galeria_adm.php", (req: Request, res: Response) => {
  if (req.query.eliminar_img) {
    if (!verifyAdminCsrfQuery(req)) {
      req.session.mensaje_galeria = "Solicitud de eliminación no autorizada. Recarga la página e intenta nuevamente.";
      res.redirect(`${BASE_URL}/admin/galeria_adm.php?tab=fotos`);
      return;
    }
    const id = Number.parseInt(String(req.query.eliminar_img), 10);
    store.galeria = store.galeria.filter((g) => g.id !== id);
    req.session.mensaje_galeria = "Imagen eliminada correctamente.";
    res.redirect(`${BASE_URL}/admin/galeria_adm.php?tab=fotos`);
    return;
  }

  if (req.query.eliminar_video) {
    if (!verifyAdminCsrfQuery(req)) {
      req.session.mensaje_galeria = "Solicitud de eliminación no autorizada. Recarga la página e intenta nuevamente.";
      res.redirect(`${BASE_URL}/admin/galeria_adm.php?tab=videos`);
      return;
    }
    const id = Number.parseInt(String(req.query.eliminar_video), 10);
    store.videos_galeria = store.videos_galeria.filter((v) => v.id !== id);
    req.session.mensaje_galeria = "Video eliminado correctamente.";
    res.redirect(`${BASE_URL}/admin/galeria_adm.php?tab=videos`);
    return;
  }

  let tab_activa = String(req.query.tab ?? "fotos");
  if (tab_activa !== "fotos" && tab_activa !== "videos") {
    tab_activa = "fotos";
  }

  let img_edicion = null;
  if (req.query.editar_img) {
    tab_activa = "fotos";
    const id = Number.parseInt(String(req.query.editar_img), 10);
    img_edicion = store.galeria.find((g) => g.id === id) || null;
  }

  let video_edicion = null;
  if (req.query.editar_video) {
    tab_activa = "videos";
    const id = Number.parseInt(String(req.query.editar_video), 10);
    video_edicion = store.videos_galeria.find((v) => v.id === id) || null;
  }

  const mensaje = req.session.mensaje_galeria || "";
  delete req.session.mensaje_galeria;

  const imagenes = [...store.galeria].sort((a, b) => b.id - a.id);
  const videos = [...store.videos_galeria].sort((a, b) => b.id - a.id);

  const categoriasFotos = Array.from(
    new Set(imagenes.map((i) => i.categoria.trim()).filter(Boolean))
  ).sort();
  const categoriasVideos = Array.from(
    new Set(videos.map((v) => v.categoria.trim()).filter(Boolean))
  ).sort();

  res.render("admin/galeria_adm", {
    mensaje,
    tipo_mensaje: "success",
    tab_activa,
    img_edicion,
    video_edicion,
    imagenes,
    videos,
    categoriasFotos,
    categoriasVideos,
  });
});

router.post(
  "/admin/galeria_adm.php",
  (req: Request, res: Response, next: NextFunction) => {
    const contentType = req.headers["content-type"] || "";
    if (contentType.includes("multipart/form-data")) {
      uploadGaleria.single("imagen")(req, res, (err) => {
        if (err) {
          next(err);
          return;
        }
        next();
      });
      return;
    }
    next();
  },
  (req: Request, res: Response) => {
    if (req.body.cerrar_sesion) {
      req.session.destroy(() => res.redirect(`${BASE_URL}/login.php`));
      return;
    }

    if (req.body.subir_imagen) {
      const titulo = String(req.body.titulo ?? "").trim();
      const categoria = String(req.body.categoria ?? "").trim();
      const descripcion = String(req.body.descripcion ?? "").trim();
      const activo = req.body.activo ? 1 : 0;
      const idEditar = Number.parseInt(String(req.body.imagen_id ?? "0"), 10);

      if (titulo) {
        if (idEditar > 0) {
          const item = store.galeria.find((g) => g.id === idEditar);
          if (item) {
            item.titulo = titulo;
            item.categoria = categoria;
            item.descripcion = descripcion;
            item.activo = activo;
            if (req.file) {
              item.imagen = `img/galeria/${req.file.filename}`;
            }
          }
          req.session.mensaje_galeria = "Imagen actualizada correctamente.";
        } else if (req.file) {
          store.galeria.push({
            id: store.nextId(store.galeria),
            titulo,
            categoria,
            descripcion,
            imagen: `img/galeria/${req.file.filename}`,
            activo,
            vistas: 0,
          });
          req.session.mensaje_galeria = "Imagen subida correctamente.";
        }
      }
      res.redirect(`${BASE_URL}/admin/galeria_adm.php?tab=fotos`);
      return;
    }

    if (req.body.subir_video) {
      const titulo = String(req.body.video_titulo ?? "").trim();
      const categoria = String(req.body.video_categoria ?? "").trim();
      const descripcion = String(req.body.video_descripcion ?? "").trim();
      const youtubeUrl = String(req.body.youtube_url ?? "").trim();
      const activo = req.body.video_activo ? 1 : 0;
      const idEditar = Number.parseInt(String(req.body.video_id ?? "0"), 10);
      const youtubeId = obtenerYoutubeId(youtubeUrl);

      if (titulo && youtubeUrl && youtubeId) {
        if (idEditar > 0) {
          const item = store.videos_galeria.find((v) => v.id === idEditar);
          if (item) {
            item.titulo = titulo;
            item.categoria = categoria;
            item.descripcion = descripcion;
            item.youtube_url = youtubeUrl;
            item.youtube_id = youtubeId;
            item.activo = activo;
          }
        } else {
          store.videos_galeria.push({
            id: store.nextId(store.videos_galeria),
            titulo,
            categoria,
            descripcion,
            youtube_url: youtubeUrl,
            youtube_id: youtubeId,
            activo,
          });
        }
        req.session.mensaje_galeria = "Video procesado correctamente.";
      }
      res.redirect(`${BASE_URL}/admin/galeria_adm.php?tab=videos`);
      return;
    }

    res.redirect(`${BASE_URL}/admin/galeria_adm.php`);
  }
);

/* ========================
   5. INTRANET (intranet_adm)
======================== */
router.get("/admin/intranet_adm.php", (req: Request, res: Response) => {
  if (req.query.eliminar && req.query.tipo) {
    if (!verifyAdminCsrfQuery(req)) {
      req.session.mensaje_intranet = "Solicitud de eliminación no autorizada. Recarga la página e intenta nuevamente.";
      res.redirect(`${BASE_URL}/admin/intranet_adm.php`);
      return;
    }
    const tipo = String(req.query.tipo);
    const id = Number.parseInt(String(req.query.eliminar), 10);
    if (tipo === "rapido") {
      store.intranet_accesos_rapidos = store.intranet_accesos_rapidos.filter(
        (i) => i.id !== id
      );
    } else if (tipo === "modulo") {
      store.intranet_modulos = store.intranet_modulos.filter((i) => i.id !== id);
    } else if (tipo === "documento") {
      const docEliminar = store.intranet_documentos.find((d) => d.id === id);
      if (docEliminar?.archivo) {
        const docsRoot = path.resolve(process.cwd(), "documentos", "intranet");
        const absPath = path.resolve(process.cwd(), docEliminar.archivo);
        if (absPath.startsWith(`${docsRoot}${path.sep}`) && fs.existsSync(absPath)) {
          try {
            fs.unlinkSync(absPath);
          } catch {
            // Ignorar si no se puede borrar del disco
          }
        }
      }
      store.intranet_documentos = store.intranet_documentos.filter((d) => d.id !== id);
    }
    req.session.mensaje_intranet = "Registro eliminado correctamente.";
    res.redirect(`${BASE_URL}/admin/intranet_adm.php`);
    return;
  }

  let itemEditar = null;
  let docEditar = null;
  let tipoEditar = "";
  if (req.query.editar && req.query.tipo) {
    tipoEditar = String(req.query.tipo);
    const idEditar = Number.parseInt(String(req.query.editar), 10);
    if (tipoEditar === "rapido") {
      itemEditar =
        store.intranet_accesos_rapidos.find((i) => i.id === idEditar) || null;
    } else if (tipoEditar === "modulo") {
      itemEditar = store.intranet_modulos.find((i) => i.id === idEditar) || null;
    } else if (tipoEditar === "documento") {
      docEditar = store.intranet_documentos.find((d) => d.id === idEditar) || null;
    }
  }

  const mensaje = req.session.mensaje_intranet || "";
  delete req.session.mensaje_intranet;

  const accesos = [...store.intranet_accesos_rapidos].sort(
    (a, b) => a.orden - b.orden || b.id - a.id
  );
  const documentos = [...store.intranet_documentos].sort(
    (a, b) => a.orden - b.orden || b.id - a.id
  );
  const modulos = [...store.intranet_modulos].sort(
    (a, b) => a.orden - b.orden || b.id - a.id
  );

  res.render("admin/intranet_adm", {
    mensaje,
    itemEditar,
    docEditar,
    tipoEditar,
    accesos,
    documentos,
    modulos,
  });
});

router.post(
  "/admin/intranet_adm.php",
  (req: Request, res: Response, next: NextFunction) => {
    const contentType = req.headers["content-type"] || "";
    if (contentType.includes("multipart/form-data")) {
      uploadIntranetMixed.fields([
        { name: "imagen", maxCount: 1 },
        { name: "archivo", maxCount: 1 },
      ])(req, res, (err) => {
        if (err) {
          req.session.mensaje_intranet =
            "No se pudo subir el archivo. Verifica que el formato sea permitido y pese máximo 15 MB.";
          res.redirect(`${BASE_URL}/admin/intranet_adm.php`);
          return;
        }
        next();
      });
      return;
    }
    next();
  },
  (req: Request, res: Response) => {
    if (req.body.cerrar_sesion) {
      req.session.destroy(() => res.redirect(`${BASE_URL}/login.php`));
      return;
    }

    const filesMap = (req.files || {}) as Record<string, Express.Multer.File[]>;
    const imgFile = filesMap.imagen?.[0];
    const docFile = filesMap.archivo?.[0];
    const accion = String(req.body.accion ?? "");
    const uploadedRelPath = imgFile ? `img/intranet/${imgFile.filename}` : "";

    if (accion === "guardar_documento" || req.body.guardar_documento) {
      const titulo = String(req.body.titulo ?? "").trim();
      const descripcion = String(req.body.descripcion ?? "").trim();
      const categoria = String(req.body.categoria ?? "General").trim() || "General";
      const orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
      const activo = req.body.activo ? 1 : 0;

      if (!titulo || !docFile) {
        req.session.mensaje_intranet =
          "Debes ingresar un título y seleccionar un archivo válido (PDF, Word, Excel, PowerPoint, CSV o TXT).";
        res.redirect(`${BASE_URL}/admin/intranet_adm.php`);
        return;
      }

      const ext = path.extname(docFile.originalname).replace(".", "").toUpperCase() || "DOC";
      const hoy = new Date().toISOString().slice(0, 10);

      store.intranet_documentos.push({
        id: store.nextId(store.intranet_documentos),
        titulo,
        descripcion,
        categoria,
        archivo: `documentos/intranet/${docFile.filename}`,
        nombre_original: docFile.originalname,
        formato: ext,
        tamano: formatFileSize(docFile.size),
        fecha_actualizacion: hoy,
        orden,
        activo,
      });

      req.session.mensaje_intranet = "Documento agregado y disponible para descarga en Intranet.";
      res.redirect(`${BASE_URL}/admin/intranet_adm.php`);
      return;
    }

    if (accion === "actualizar_documento" || req.body.actualizar_documento) {
      const id = Number.parseInt(String(req.body.id ?? "0"), 10);
      const doc = store.intranet_documentos.find((d) => d.id === id);

      if (doc) {
        doc.titulo = String(req.body.titulo ?? doc.titulo).trim() || doc.titulo;
        doc.descripcion = String(req.body.descripcion ?? "").trim();
        doc.categoria = String(req.body.categoria ?? "General").trim() || "General";
        doc.orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
        doc.activo = req.body.activo ? 1 : 0;
        doc.fecha_actualizacion = new Date().toISOString().slice(0, 10);

        if (docFile) {
          doc.archivo = `documentos/intranet/${docFile.filename}`;
          doc.nombre_original = docFile.originalname;
          doc.formato =
            path.extname(docFile.originalname).replace(".", "").toUpperCase() || "DOC";
          doc.tamano = formatFileSize(docFile.size);
        }
      }

      req.session.mensaje_intranet = "Documento actualizado correctamente.";
      res.redirect(`${BASE_URL}/admin/intranet_adm.php`);
      return;
    }

    if (accion === "guardar_acceso_rapido" || req.body.guardar_acceso_rapido) {
      store.intranet_accesos_rapidos.push({
        id: store.nextId(store.intranet_accesos_rapidos),
        titulo: String(req.body.titulo ?? ""),
        descripcion: String(req.body.descripcion ?? ""),
        icono: String(req.body.icono ?? ""),
        imagen: uploadedRelPath,
        enlace: String(req.body.enlace ?? "#"),
        orden: Number.parseInt(String(req.body.orden ?? "0"), 10) || 0,
        activo: req.body.activo ? 1 : 0,
      });
      req.session.mensaje_intranet = "Acceso rápido agregado correctamente.";
      res.redirect(`${BASE_URL}/admin/intranet_adm.php`);
      return;
    }

    if (accion === "guardar_modulo" || req.body.guardar_modulo) {
      store.intranet_modulos.push({
        id: store.nextId(store.intranet_modulos),
        titulo: String(req.body.titulo ?? ""),
        descripcion: String(req.body.descripcion ?? ""),
        icono: String(req.body.icono ?? ""),
        imagen: uploadedRelPath,
        enlace: String(req.body.enlace ?? "#"),
        orden: Number.parseInt(String(req.body.orden ?? "0"), 10) || 0,
        activo: req.body.activo ? 1 : 0,
      });
      req.session.mensaje_intranet = "Módulo de intranet agregado correctamente.";
      res.redirect(`${BASE_URL}/admin/intranet_adm.php`);
      return;
    }

    if (accion === "actualizar_item" || req.body.actualizar_item) {
      const tipo = String(req.body.tipo ?? "");
      const id = Number.parseInt(String(req.body.id ?? "0"), 10);
      const list =
        tipo === "rapido"
          ? store.intranet_accesos_rapidos
          : tipo === "modulo"
            ? store.intranet_modulos
            : null;
      const item = list?.find((i) => i.id === id);

      if (item) {
        let imagen = sanitizeLocalImagePath(req.body.imagen_actual) || item.imagen;
        if (uploadedRelPath) imagen = uploadedRelPath;
        if (req.body.eliminar_imagen) imagen = "";

        item.titulo = String(req.body.titulo ?? "");
        item.descripcion = String(req.body.descripcion ?? "");
        item.icono = String(req.body.icono ?? "");
        item.imagen = imagen;
        item.enlace = String(req.body.enlace ?? "#");
        item.orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
        item.activo = req.body.activo ? 1 : 0;
      }

      req.session.mensaje_intranet = "Registro actualizado correctamente.";
      res.redirect(`${BASE_URL}/admin/intranet_adm.php`);
      return;
    }

    res.redirect(`${BASE_URL}/admin/intranet_adm.php`);
  }
);

/* ========================
   6. CAMPUS VIRTUAL (campus_adm)
======================== */
router.get("/admin/campus_adm.php", (req: Request, res: Response) => {
  const VALID_PASOS = new Set(["cursos", "documentos", "preguntas", "categorias"]);
  const queryCursoId = Number.parseInt(
    String(req.query.curso_id ?? req.query.filtro_curso ?? "0"),
    10
  );

  if (req.query.eliminar && req.query.tipo) {
    if (!verifyAdminCsrfQuery(req)) {
      req.session.mensaje_campus = "Solicitud de eliminación no autorizada. Recarga la página e intenta nuevamente.";
      res.redirect(`${BASE_URL}/admin/campus_adm.php?paso=cursos`);
      return;
    }
    const tipo = String(req.query.tipo);
    const id = Number.parseInt(String(req.query.eliminar), 10);

    let redirectUrl = `${BASE_URL}/admin/campus_adm.php?paso=cursos`;
    if (tipo === "categoria") {
      store.campus_categorias = store.campus_categorias.filter((c) => c.id !== id);
      req.session.mensaje_campus = "Categoría eliminada correctamente.";
      redirectUrl = `${BASE_URL}/admin/campus_adm.php?paso=categorias`;
    } else if (tipo === "curso") {
      const courseDocsRoot = path.resolve(process.cwd(), "documentos", "cursos");
      store.campus_curso_documentos
        .filter((d) => d.curso_id === id)
        .forEach((doc) => {
          const absPath = path.resolve(process.cwd(), doc.archivo);
          if (absPath.startsWith(`${courseDocsRoot}${path.sep}`) && fs.existsSync(absPath)) {
            try {
              fs.unlinkSync(absPath);
            } catch {
              // Ignorar si no se puede borrar
            }
          }
        });
      store.campus_curso_documentos = store.campus_curso_documentos.filter(
        (d) => d.curso_id !== id
      );
      store.campus_cursos = store.campus_cursos.filter((c) => c.id !== id);
      req.session.mensaje_campus = "Curso eliminado correctamente.";
      redirectUrl = `${BASE_URL}/admin/campus_adm.php?paso=cursos`;
    } else if (tipo === "documento_curso") {
      const docEliminar = store.campus_curso_documentos.find((d) => d.id === id);
      const docCursoId = docEliminar?.curso_id || queryCursoId || 0;
      if (docEliminar?.archivo) {
        const courseDocsRoot = path.resolve(process.cwd(), "documentos", "cursos");
        const absPath = path.resolve(process.cwd(), docEliminar.archivo);
        if (absPath.startsWith(`${courseDocsRoot}${path.sep}`) && fs.existsSync(absPath)) {
          try {
            fs.unlinkSync(absPath);
          } catch {
            // Ignorar si no se puede borrar del disco
          }
        }
      }
      store.campus_curso_documentos = store.campus_curso_documentos.filter(
        (d) => d.id !== id
      );
      req.session.mensaje_campus = "Documento del curso eliminado correctamente.";
      redirectUrl = `${BASE_URL}/admin/campus_adm.php?paso=documentos${docCursoId ? `&curso_id=${docCursoId}` : ""}`;
    } else if (tipo === "pregunta") {
      const pregEliminar = store.campus_preguntas.find((p) => p.id === id);
      const pregCursoId = pregEliminar?.curso_id || queryCursoId || 0;
      store.campus_respuestas = store.campus_respuestas.filter(
        (r) => r.pregunta_id !== id
      );
      store.campus_preguntas = store.campus_preguntas.filter((p) => p.id !== id);
      req.session.mensaje_campus = "Pregunta eliminada correctamente.";
      redirectUrl = `${BASE_URL}/admin/campus_adm.php?paso=preguntas${pregCursoId ? `&curso_id=${pregCursoId}` : ""}`;
    }

    res.redirect(redirectUrl);
    return;
  }

  const mensaje = req.session.mensaje_campus || "";
  delete req.session.mensaje_campus;

  let pasoActivo = VALID_PASOS.has(String(req.query.paso ?? ""))
    ? String(req.query.paso)
    : "cursos";
  let cursoSeleccionadoId = Number.isFinite(queryCursoId) && queryCursoId > 0
    ? String(queryCursoId)
    : "";

  const viewModel = {
    mensaje,
    form_curso_action: "guardar_curso",
    curso_id_val: "",
    cat_id_val: "",
    titulo_val: "",
    desc_val: "",
    img_val: "",
    tipo_cont_val: "video",
    v_url_val: "",
    d_url_val: "",
    cont_val: "",
    dur_val: "",
    punt_val: "70",
    orden_curso_val: "0",
    activo_curso_val: "checked",
    titulo_modulo_curso: "Crear Nuevo Curso",

    form_cat_action: "guardar_categoria",
    cat_id_editar: "",
    nombre_cat_val: "",
    desc_cat_val: "",
    icono_cat_val: "📁",
    orden_cat_val: "0",
    activo_cat_val: "checked",
    titulo_modulo_cat: "Crear Categoría del Campus",

    form_action: "guardar_pregunta",
    pregunta_id_val: "",
    curso_id_select_val: cursoSeleccionadoId,
    pregunta_txt_val: "",
    tipo_val: "alternativa",
    orden_val: "0",
    activo_val: "checked",
    respuestas_val: ["", "", "", "", ""],
    correcta_indice_val: 0,
    titulo_formulario: "Crear Pregunta de Evaluación",
    texto_boton: "Guardar pregunta completa",
  };

  let docCursoEditar = null;

  if (req.query.editar && req.query.tipo) {
    const idEditar = Number.parseInt(String(req.query.editar), 10);
    const tipo = String(req.query.tipo);

    if (tipo === "categoria") {
      pasoActivo = "categorias";
      const cat = store.campus_categorias.find((c) => c.id === idEditar);
      if (cat) {
        viewModel.form_cat_action = "actualizar_categoria";
        viewModel.cat_id_editar = String(cat.id);
        viewModel.nombre_cat_val = cat.nombre;
        viewModel.desc_cat_val = cat.descripcion;
        viewModel.icono_cat_val = cat.icono;
        viewModel.orden_cat_val = String(cat.orden);
        viewModel.activo_cat_val = cat.activo ? "checked" : "";
        viewModel.titulo_modulo_cat = "Editar Categoría Existente";
      }
    } else if (tipo === "curso") {
      pasoActivo = "cursos";
      const cur = store.campus_cursos.find((c) => c.id === idEditar);
      if (cur) {
        cursoSeleccionadoId = String(cur.id);
        viewModel.form_curso_action = "actualizar_curso";
        viewModel.curso_id_val = String(cur.id);
        viewModel.cat_id_val = cur.categoria_id ? String(cur.categoria_id) : "";
        viewModel.titulo_val = cur.titulo;
        viewModel.desc_val = cur.descripcion;
        viewModel.img_val = cur.imagen;
        viewModel.tipo_cont_val = cur.tipo_contenido;
        viewModel.v_url_val = cur.video_url;
        viewModel.d_url_val = cur.documento_url;
        viewModel.cont_val = cur.contenido;
        viewModel.dur_val = cur.duracion;
        viewModel.punt_val = String(cur.puntaje_aprobacion);
        viewModel.orden_curso_val = String(cur.orden);
        viewModel.activo_curso_val = cur.activo ? "checked" : "";
        viewModel.titulo_modulo_curso = "Editar Curso Existente";
      }
    } else if (tipo === "documento_curso") {
      pasoActivo = "documentos";
      docCursoEditar =
        store.campus_curso_documentos.find((d) => d.id === idEditar) || null;
      if (docCursoEditar) {
        cursoSeleccionadoId = String(docCursoEditar.curso_id);
      }
    } else if (tipo === "pregunta") {
      pasoActivo = "preguntas";
      const preg = store.campus_preguntas.find((p) => p.id === idEditar);
      if (preg) {
        cursoSeleccionadoId = String(preg.curso_id);
        viewModel.form_action = "actualizar_pregunta";
        viewModel.pregunta_id_val = String(preg.id);
        viewModel.curso_id_select_val = String(preg.curso_id);
        viewModel.pregunta_txt_val = preg.pregunta;
        viewModel.tipo_val = preg.tipo;
        viewModel.orden_val = String(preg.orden);
        viewModel.activo_val = preg.activo ? "checked" : "";
        viewModel.titulo_formulario = "Editar Pregunta y Alternativas";
        viewModel.texto_boton = "Actualizar Pregunta";

        const resps = store.campus_respuestas
          .filter((r) => r.pregunta_id === preg.id)
          .sort((a, b) => a.orden - b.orden);
        resps.slice(0, 5).forEach((r, idx) => {
          viewModel.respuestas_val[idx] = r.respuesta;
          if (r.correcta === 1) {
            viewModel.correcta_indice_val = idx;
          }
        });
      }
    }
  } else if (req.query.filtro_curso && !req.query.paso) {
    pasoActivo = "preguntas";
  }

  const categorias = [...store.campus_categorias]
    .sort((a, b) => a.orden - b.orden || b.id - a.id)
    .map((catItem) => ({
      ...catItem,
      total_cursos: store.campus_cursos.filter((c) => c.categoria_id === catItem.id)
        .length,
    }));

  const cursos = [...store.campus_cursos]
    .sort((a, b) => a.orden - b.orden || b.id - a.id)
    .map((c) => {
      const cat = store.campus_categorias.find((catItem) => catItem.id === c.categoria_id);
      const totalDocs = store.campus_curso_documentos.filter(
        (d) => d.curso_id === c.id
      ).length;
      const totalPreguntas = store.campus_preguntas.filter(
        (p) => p.curso_id === c.id
      ).length;
      return {
        ...c,
        categoria_nombre: cat?.nombre ?? "",
        categoria_icono: cat?.icono ?? "",
        total_documentos: totalDocs,
        total_preguntas: totalPreguntas,
      };
    });

  const preguntas = store.campus_preguntas
    .map((p) => {
      const cur = store.campus_cursos.find((c) => c.id === p.curso_id);
      return {
        ...p,
        curso_titulo: cur?.titulo ?? "Curso",
      };
    })
    .sort(
      (a, b) =>
        a.curso_titulo.localeCompare(b.curso_titulo) ||
        a.orden - b.orden ||
        b.id - a.id
    );

  const respuestasPorPregunta: Record<number, typeof store.campus_respuestas> = {};
  for (const p of preguntas) {
    respuestasPorPregunta[p.id] = store.campus_respuestas
      .filter((r) => r.pregunta_id === p.id)
      .sort((a, b) => a.orden - b.orden);
  }

  const documentosCurso = store.campus_curso_documentos
    .map((d) => {
      const cur = store.campus_cursos.find((c) => c.id === d.curso_id);
      return {
        ...d,
        curso_titulo: cur?.titulo ?? "Curso",
      };
    })
    .sort(
      (a, b) =>
        a.curso_titulo.localeCompare(b.curso_titulo) ||
        a.orden - b.orden ||
        b.id - a.id
    );

  if (!viewModel.curso_id_select_val && cursoSeleccionadoId) {
    viewModel.curso_id_select_val = cursoSeleccionadoId;
  }

  res.render("admin/campus_adm", {
    ...viewModel,
    paso_activo: pasoActivo,
    curso_seleccionado_id: cursoSeleccionadoId,
    categorias,
    cursos,
    documentosCurso,
    docCursoEditar,
    preguntas,
    respuestasPorPregunta,
  });
});

router.post(
  "/admin/campus_adm.php",
  (req: Request, res: Response, next: NextFunction) => {
    const contentType = req.headers["content-type"] || "";
    if (contentType.includes("multipart/form-data")) {
      uploadCampusMixed.fields([
        { name: "imagen", maxCount: 1 },
        { name: "archivo", maxCount: 1 },
      ])(req, res, (err) => {
        if (err) {
          req.session.mensaje_campus =
            "No se pudo subir el archivo. Verifica que el formato sea permitido y pese máximo 15 MB.";
          res.redirect(`${BASE_URL}/admin/campus_adm.php?paso=documentos`);
          return;
        }
        next();
      });
      return;
    }
    next();
  },
  (req: Request, res: Response) => {
    if (req.body.cerrar_sesion) {
      req.session.destroy(() => res.redirect(`${BASE_URL}/login.php`));
      return;
    }

    const filesMap = (req.files || {}) as Record<string, Express.Multer.File[]>;
    const imgFile = filesMap.imagen?.[0];
    const docFile = filesMap.archivo?.[0];
    const accion = String(req.body.accion ?? "");
    const uploadedRelPath = imgFile ? `img/campus/${imgFile.filename}` : "";

    if (accion === "guardar_documento_curso" || req.body.guardar_documento_curso) {
      const cursoId = Number.parseInt(String(req.body.curso_id ?? "0"), 10);
      const titulo = String(req.body.titulo ?? "").trim();
      const descripcion = String(req.body.descripcion ?? "").trim();
      const orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
      const activo = req.body.activo ? 1 : 0;

      if (!cursoId || !titulo || !docFile) {
        req.session.mensaje_campus =
          "Debes seleccionar un curso, ingresar un título y adjuntar un archivo válido (PDF, Word, Excel, PowerPoint, CSV o TXT).";
        res.redirect(
          `${BASE_URL}/admin/campus_adm.php?paso=documentos${cursoId ? `&curso_id=${cursoId}` : ""}`
        );
        return;
      }

      const ext =
        path.extname(docFile.originalname).replace(".", "").toUpperCase() || "DOC";
      const hoy = new Date().toISOString().slice(0, 10);

      store.campus_curso_documentos.push({
        id: store.nextId(store.campus_curso_documentos),
        curso_id: cursoId,
        titulo,
        descripcion,
        archivo: `documentos/cursos/${docFile.filename}`,
        nombre_original: docFile.originalname,
        formato: ext,
        tamano: formatFileSize(docFile.size),
        fecha_actualizacion: hoy,
        orden,
        activo,
      });

      req.session.mensaje_campus =
        "Documento agregado al catálogo del curso correctamente.";
      res.redirect(
        `${BASE_URL}/admin/campus_adm.php?paso=documentos&curso_id=${cursoId}`
      );
      return;
    }

    if (
      accion === "actualizar_documento_curso" ||
      req.body.actualizar_documento_curso
    ) {
      const id = Number.parseInt(String(req.body.id ?? "0"), 10);
      const cursoId = Number.parseInt(String(req.body.curso_id ?? "0"), 10);
      const doc = store.campus_curso_documentos.find((d) => d.id === id);

      if (doc) {
        if (cursoId > 0) doc.curso_id = cursoId;
        doc.titulo = String(req.body.titulo ?? doc.titulo).trim() || doc.titulo;
        doc.descripcion = String(req.body.descripcion ?? "").trim();
        doc.orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
        doc.activo = req.body.activo ? 1 : 0;
        doc.fecha_actualizacion = new Date().toISOString().slice(0, 10);

        if (docFile) {
          doc.archivo = `documentos/cursos/${docFile.filename}`;
          doc.nombre_original = docFile.originalname;
          doc.formato =
            path.extname(docFile.originalname).replace(".", "").toUpperCase() || "DOC";
          doc.tamano = formatFileSize(docFile.size);
        }
      }

      const targetCursoId = cursoId || doc?.curso_id || 0;
      req.session.mensaje_campus = "Documento del curso actualizado correctamente.";
      res.redirect(
        `${BASE_URL}/admin/campus_adm.php?paso=documentos${targetCursoId ? `&curso_id=${targetCursoId}` : ""}`
      );
      return;
    }

    if (accion === "guardar_categoria" || req.body.guardar_categoria) {
      store.campus_categorias.push({
        id: store.nextId(store.campus_categorias),
        nombre: String(req.body.nombre ?? ""),
        descripcion: String(req.body.descripcion ?? ""),
        icono: String(req.body.icono ?? "📁"),
        orden: Number.parseInt(String(req.body.orden ?? "0"), 10) || 0,
        activo: req.body.activo ? 1 : 0,
      });
      req.session.mensaje_campus = "Categoría agregada correctamente.";
      res.redirect(`${BASE_URL}/admin/campus_adm.php?paso=categorias`);
      return;
    }

    if (accion === "actualizar_categoria" || req.body.actualizar_categoria) {
      const id = Number.parseInt(String(req.body.id ?? "0"), 10);
      const cat = store.campus_categorias.find((c) => c.id === id);
      if (cat) {
        cat.nombre = String(req.body.nombre ?? "");
        cat.descripcion = String(req.body.descripcion ?? "");
        cat.icono = String(req.body.icono ?? "📁");
        cat.orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
        cat.activo = req.body.activo ? 1 : 0;
      }
      req.session.mensaje_campus = "Categoría actualizada correctamente.";
      res.redirect(`${BASE_URL}/admin/campus_adm.php?paso=categorias`);
      return;
    }

    if (accion === "guardar_curso" || req.body.guardar_curso) {
      const nuevoCursoId = store.nextId(store.campus_cursos);
      store.campus_cursos.push({
        id: nuevoCursoId,
        categoria_id: req.body.categoria_id
          ? Number.parseInt(String(req.body.categoria_id), 10)
          : null,
        titulo: String(req.body.titulo ?? ""),
        descripcion: String(req.body.descripcion ?? ""),
        imagen: uploadedRelPath,
        tipo_contenido: String(req.body.tipo_contenido ?? "video"),
        video_url: String(req.body.video_url ?? ""),
        documento_url: String(req.body.documento_url ?? ""),
        contenido: String(req.body.contenido ?? ""),
        duracion: String(req.body.duracion ?? ""),
        puntaje_aprobacion:
          Number.parseInt(String(req.body.puntaje_aprobacion ?? "70"), 10) || 70,
        intentos_maximos: 3,
        orden: Number.parseInt(String(req.body.orden ?? "0"), 10) || 0,
        activo: req.body.activo ? 1 : 0,
      });

      if (req.body.ir_a_materiales) {
        req.session.mensaje_campus =
          "Curso creado correctamente. Ahora agrega la documentación y materiales de apoyo.";
        res.redirect(
          `${BASE_URL}/admin/campus_adm.php?paso=documentos&curso_id=${nuevoCursoId}`
        );
        return;
      }

      req.session.mensaje_campus = "Curso agregado correctamente.";
      res.redirect(
        `${BASE_URL}/admin/campus_adm.php?paso=cursos&curso_id=${nuevoCursoId}`
      );
      return;
    }

    if (accion === "actualizar_curso" || req.body.actualizar_curso) {
      const id = Number.parseInt(String(req.body.id ?? "0"), 10);
      const cur = store.campus_cursos.find((c) => c.id === id);
      if (cur) {
        let imagen = sanitizeLocalImagePath(req.body.imagen_actual) || cur.imagen;
        if (uploadedRelPath) imagen = uploadedRelPath;
        if (req.body.eliminar_imagen) imagen = "";

        cur.categoria_id = req.body.categoria_id
          ? Number.parseInt(String(req.body.categoria_id), 10)
          : null;
        cur.titulo = String(req.body.titulo ?? "");
        cur.descripcion = String(req.body.descripcion ?? "");
        cur.imagen = imagen;
        cur.tipo_contenido = String(req.body.tipo_contenido ?? "video");
        cur.video_url = String(req.body.video_url ?? "");
        cur.documento_url = String(req.body.documento_url ?? "");
        cur.contenido = String(req.body.contenido ?? "");
        cur.duracion = String(req.body.duracion ?? "");
        cur.puntaje_aprobacion =
          Number.parseInt(String(req.body.puntaje_aprobacion ?? "70"), 10) || 70;
        cur.orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
        cur.activo = req.body.activo ? 1 : 0;
      }

      if (req.body.ir_a_materiales && id > 0) {
        req.session.mensaje_campus =
          "Curso actualizado. Puedes gestionar ahora sus documentos y materiales.";
        res.redirect(
          `${BASE_URL}/admin/campus_adm.php?paso=documentos&curso_id=${id}`
        );
        return;
      }

      req.session.mensaje_campus = "Curso actualizado correctamente.";
      res.redirect(
        `${BASE_URL}/admin/campus_adm.php?paso=cursos${id > 0 ? `&curso_id=${id}` : ""}`
      );
      return;
    }

    if (
      accion === "guardar_pregunta" ||
      accion === "actualizar_pregunta" ||
      req.body.guardar_pregunta ||
      req.body.actualizar_pregunta
    ) {
      const isUpdate =
        accion === "actualizar_pregunta" || Boolean(req.body.actualizar_pregunta);
      const cursoId = Number.parseInt(String(req.body.curso_id ?? "0"), 10);
      let preguntaId = Number.parseInt(String(req.body.id ?? "0"), 10);

      if (isUpdate && preguntaId > 0) {
        const preg = store.campus_preguntas.find((p) => p.id === preguntaId);
        if (preg) {
          preg.curso_id = cursoId;
          preg.pregunta = String(req.body.pregunta ?? "");
          preg.tipo = String(req.body.tipo ?? "alternativa");
          preg.orden = Number.parseInt(String(req.body.orden ?? "0"), 10) || 0;
          preg.activo = req.body.activo ? 1 : 0;
        }
        store.campus_respuestas = store.campus_respuestas.filter(
          (r) => r.pregunta_id !== preguntaId
        );
      } else {
        preguntaId = store.nextId(store.campus_preguntas);
        store.campus_preguntas.push({
          id: preguntaId,
          curso_id: cursoId,
          pregunta: String(req.body.pregunta ?? ""),
          tipo: String(req.body.tipo ?? "alternativa"),
          orden: Number.parseInt(String(req.body.orden ?? "0"), 10) || 0,
          activo: req.body.activo ? 1 : 0,
        });
      }

      const rawRespuestas = req.body.respuestas ?? req.body["respuestas[]"];
      const respuestasArr: string[] = Array.isArray(rawRespuestas)
        ? rawRespuestas.map((r) => String(r ?? ""))
        : typeof rawRespuestas === "string"
          ? [rawRespuestas]
          : [];
      const correctaIdx = Number.parseInt(
        String(req.body.correcta_indice ?? "0"),
        10
      );

      respuestasArr.forEach((texto, idx) => {
        if (!texto.trim()) return;
        store.campus_respuestas.push({
          id: store.nextId(store.campus_respuestas),
          pregunta_id: preguntaId,
          respuesta: texto.trim(),
          correcta: correctaIdx === idx ? 1 : 0,
          orden: idx + 1,
        });
      });

      req.session.mensaje_campus = isUpdate
        ? "Pregunta actualizada correctamente."
        : "Pregunta guardada correctamente.";
      res.redirect(
        `${BASE_URL}/admin/campus_adm.php?paso=preguntas&curso_id=${cursoId}`
      );
      return;
    }

    res.redirect(`${BASE_URL}/admin/campus_adm.php?paso=cursos`);
  }
);

export default router;
