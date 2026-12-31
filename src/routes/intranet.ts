import crypto from "node:crypto";
import fs from "node:fs";
import path from "node:path";
import { Router } from "express";
import type { NextFunction, Request, Response } from "express";
import { store } from "../data/store.ts";
import {
  BASE_URL,
  convertirYoutubeEmbed,
  formatFecha,
  getSaludoSantiago,
} from "../helpers.ts";
import { safeTokenEquals } from "../security.ts";

const router = Router();
const DOCS_ROOT = path.resolve(process.cwd(), "documentos", "intranet");
const COURSE_DOCS_ROOT = path.resolve(process.cwd(), "documentos", "cursos");

function requireUser(req: Request, res: Response, next: NextFunction) {
  if (!req.session.usuario_nombre) {
    res.redirect(`${BASE_URL}/login.php`);
    return;
  }
  next();
}

router.get("/intranet.php", requireUser, (req: Request, res: Response) => {
  const nombreUsuario = req.session.usuario_nombre || "";
  const runUsuario = req.session.usuario_run || "No disponible";
  const { saludo, fechaActual } = getSaludoSantiago();

  const accesosRapidos = store.intranet_accesos_rapidos
    .filter((a) => a.activo === 1)
    .sort((a, b) => a.orden - b.orden || b.id - a.id);

  const documentos = store.intranet_documentos
    .filter((d) => d.activo === 1)
    .sort((a, b) => a.orden - b.orden || b.id - a.id);

  const categoriasDocumentos = Array.from(
    new Set(documentos.map((d) => d.categoria.trim()).filter(Boolean))
  );

  res.render("intranet", {
    nombreUsuario,
    runUsuario,
    saludo,
    fechaActual,
    accesosRapidos,
    documentos,
    categoriasDocumentos,
  });
});

router.get("/intranet_documento.php", (req: Request, res: Response) => {
  if (!req.session.usuario_nombre && !req.session.admin) {
    res.redirect(`${BASE_URL}/login.php`);
    return;
  }

  const id = Number.parseInt(String(req.query.id ?? "0"), 10);
  if (!Number.isInteger(id) || id <= 0) {
    res.status(404).send("Documento no encontrado.");
    return;
  }

  const doc = store.intranet_documentos.find(
    (d) => d.id === id && (d.activo === 1 || Boolean(req.session.admin))
  );
  if (!doc || !doc.archivo) {
    res.status(404).send("Documento no encontrado.");
    return;
  }

  const absPath = path.resolve(process.cwd(), doc.archivo);
  const rootPrefix = DOCS_ROOT.endsWith(path.sep) ? DOCS_ROOT : `${DOCS_ROOT}${path.sep}`;
  if (!absPath.startsWith(rootPrefix) || !fs.existsSync(absPath)) {
    res.status(404).send("El archivo del documento no está disponible.");
    return;
  }

  const safeName = (doc.nombre_original || path.basename(absPath)).replace(/[^\w.\-() ]+/g, "_");
  res.setHeader("Cache-Control", "private, no-store");
  res.download(absPath, safeName);
});

router.get("/campus.php", requireUser, (req: Request, res: Response) => {
  const nombreUsuario = req.session.usuario_nombre || "";
  const runUsuario = req.session.usuario_run || "No disponible";
  const { fechaActual } = getSaludoSantiago();

  const cursos = store.campus_cursos
    .filter((c) => c.activo === 1)
    .sort((a, b) => a.orden - b.orden || b.id - a.id)
    .map((c) => {
      const cat = store.campus_categorias.find((catItem) => catItem.id === c.categoria_id);
      return {
        ...c,
        categoria_nombre: cat?.nombre ?? null,
        categoria_icono: cat?.icono ?? null,
      };
    });

  const categorias = store.campus_categorias
    .filter((c) => c.activo === 1)
    .sort((a, b) => a.orden - b.orden || b.id - a.id)
    .map((cat) => ({
      ...cat,
      total_cursos: cursos.filter((c) => c.categoria_id === cat.id).length,
    }));

  const resultados = store.campus_resultados
    .filter((r) => r.usuario_run === runUsuario)
    .sort((a, b) => b.fecha_realizacion.localeCompare(a.fecha_realizacion));

  const certificados = store.campus_certificados
    .filter((cert) => cert.usuario_run === runUsuario)
    .sort((a, b) => b.fecha_emision.localeCompare(a.fecha_emision))
    .map((cert) => {
      const curso = store.campus_cursos.find((c) => c.id === cert.curso_id);
      return {
        ...cert,
        titulo: curso?.titulo ?? "Curso Campus Virtual",
      };
    });

  const cursosAprobadosIds = new Set(
    resultados.filter((r) => r.aprobado === 1).map((r) => r.curso_id)
  );

  const cursosActivos = cursos.filter((c) => !cursosAprobadosIds.has(c.id));

  const totalCursos = cursos.length;
  const totalActivos = cursosActivos.length;
  const totalAprobados = cursosAprobadosIds.size;
  const totalCertificados = certificados.length;
  const avanceGeneral =
    totalCursos > 0 ? Math.round((totalAprobados / totalCursos) * 100) : 0;

  res.render("campus", {
    nombreUsuario,
    runUsuario,
    fechaActual,
    categorias,
    cursosActivos,
    certificados,
    totalActivos,
    totalAprobados,
    totalCertificados,
    avanceGeneral,
  });
});

router.get("/curso.php", requireUser, (req: Request, res: Response) => {
  const nombreUsuario = req.session.usuario_nombre || "";
  const runUsuario = req.session.usuario_run || "No disponible";
  const idCurso = Number.parseInt(String(req.query.id ?? "0"), 10);

  if (!idCurso || idCurso <= 0) {
    res.redirect(`${BASE_URL}/campus.php`);
    return;
  }

  const found = store.campus_cursos.find((c) => c.id === idCurso && c.activo === 1);
  if (!found) {
    res.redirect(`${BASE_URL}/campus.php`);
    return;
  }

  const cat = store.campus_categorias.find((c) => c.id === found.categoria_id);
  const curso = {
    ...found,
    categoria_nombre: cat?.nombre ?? null,
    categoria_icono: cat?.icono ?? null,
  };

  const documentosCurso = store.campus_curso_documentos
    .filter((d) => d.curso_id === found.id && d.activo === 1)
    .sort((a, b) => a.orden - b.orden || b.id - a.id);

  res.render("curso", {
    nombreUsuario,
    runUsuario,
    curso,
    documentosCurso,
    videoEmbed: convertirYoutubeEmbed(curso.video_url),
    tipoContenido: curso.tipo_contenido || "",
  });
});

router.get("/curso_documento.php", (req: Request, res: Response) => {
  if (!req.session.usuario_nombre && !req.session.admin) {
    res.redirect(`${BASE_URL}/login.php`);
    return;
  }

  const id = Number.parseInt(String(req.query.id ?? "0"), 10);
  if (!Number.isInteger(id) || id <= 0) {
    res.status(404).send("Documento del curso no encontrado.");
    return;
  }

  const doc = store.campus_curso_documentos.find(
    (d) => d.id === id && (d.activo === 1 || Boolean(req.session.admin))
  );
  if (!doc || !doc.archivo) {
    res.status(404).send("Documento del curso no encontrado.");
    return;
  }

  const absPath = path.resolve(process.cwd(), doc.archivo);
  const rootPrefix = COURSE_DOCS_ROOT.endsWith(path.sep)
    ? COURSE_DOCS_ROOT
    : `${COURSE_DOCS_ROOT}${path.sep}`;
  if (!absPath.startsWith(rootPrefix) || !fs.existsSync(absPath)) {
    res.status(404).send("El archivo del documento no está disponible.");
    return;
  }

  const safeName = (doc.nombre_original || path.basename(absPath)).replace(
    /[^\w.\-() ]+/g,
    "_"
  );
  res.setHeader("Cache-Control", "private, no-store");
  res.download(absPath, safeName);
});

function loadEvaluacionContext(req: Request, idCurso: number) {
  const nombreUsuario = (req.session.usuario_nombre || "").trim();
  const runUsuario = (req.session.usuario_run || "").trim() || "No disponible";

  const found = store.campus_cursos.find((c) => c.id === idCurso && c.activo === 1);
  if (!found) return null;

  const cat = store.campus_categorias.find((c) => c.id === found.categoria_id);
  const curso = {
    ...found,
    categoria_nombre: cat?.nombre ?? null,
    categoria_icono: cat?.icono ?? null,
  };

  const resultadosUsuario = store.campus_resultados.filter(
    (r) => r.curso_id === idCurso && r.usuario_run === runUsuario
  );
  const intentosUsados = resultadosUsuario.length;
  const intentosMaximos = Math.max(1, found.intentos_maximos || 3);
  const yaAprobado = resultadosUsuario.some((r) => r.aprobado === 1);
  const bloqueado = intentosUsados >= intentosMaximos;

  const preguntas = store.campus_preguntas
    .filter((p) => p.curso_id === idCurso && p.activo === 1)
    .sort((a, b) => a.orden - b.orden || a.id - b.id);

  const respuestasPorPregunta: Record<number, typeof store.campus_respuestas> = {};
  for (const p of preguntas) {
    respuestasPorPregunta[p.id] = store.campus_respuestas
      .filter((r) => r.pregunta_id === p.id)
      .sort((a, b) => a.orden - b.orden || a.id - b.id);
  }

  return {
    nombreUsuario,
    runUsuario,
    curso,
    intentosUsados,
    intentosMaximos,
    yaAprobado,
    bloqueado,
    preguntas,
    respuestasPorPregunta,
  };
}

router.get("/evaluacion.php", requireUser, (req: Request, res: Response) => {
  const idCurso = Number.parseInt(String(req.query.curso ?? "0"), 10);
  if (!idCurso || idCurso <= 0) {
    res.redirect(`${BASE_URL}/campus.php`);
    return;
  }

  const ctx = loadEvaluacionContext(req, idCurso);
  if (!ctx) {
    res.redirect(`${BASE_URL}/campus.php`);
    return;
  }

  if (!req.session.csrf_evaluacion) {
    req.session.csrf_evaluacion = crypto.randomBytes(32).toString("hex");
  }

  res.render("evaluacion", {
    ...ctx,
    idCurso,
    csrfToken: req.session.csrf_evaluacion,
    errorSistema: "",
    resultado: null,
    puntajeAprobacion: ctx.curso.puntaje_aprobacion || 70,
  });
});

router.post("/evaluacion.php", requireUser, (req: Request, res: Response) => {
  const idCurso = Number.parseInt(String(req.query.curso ?? "0"), 10);
  if (!idCurso || idCurso <= 0) {
    res.redirect(`${BASE_URL}/campus.php`);
    return;
  }

  const ctx = loadEvaluacionContext(req, idCurso);
  if (!ctx) {
    res.redirect(`${BASE_URL}/campus.php`);
    return;
  }

  const csrfToken = req.session.csrf_evaluacion || "";
  const tokenRecibido = String(req.body.csrf_token ?? "");

  let errorSistema = "";
  let resultado: {
    total: number;
    correctas: number;
    puntaje: number;
    aprobado: number;
    detalle: Array<{
      pregunta: string;
      respuesta_usuario: string;
      respuesta_correcta: string;
      correcta: boolean;
    }>;
  } | null = null;

  if (!tokenRecibido || !csrfToken || !safeTokenEquals(tokenRecibido, csrfToken)) {
    errorSistema =
      "La sesión del formulario expiró. Vuelve a cargar la evaluación.";
  } else if (ctx.bloqueado) {
    errorSistema = "Ya utilizaste todos los intentos disponibles.";
  } else if (ctx.yaAprobado) {
    errorSistema = "Este curso ya fue aprobado.";
  } else if (ctx.preguntas.length === 0) {
    errorSistema = "Este curso todavía no tiene preguntas disponibles.";
  } else {
    const totalPreguntas = ctx.preguntas.length;
    let correctas = 0;
    const detalle: Array<{
      pregunta: string;
      respuesta_usuario: string;
      respuesta_correcta: string;
      correcta: boolean;
    }> = [];

    for (const pregunta of ctx.preguntas) {
      const respuestaUsuarioId = Number.parseInt(
        String(req.body[`pregunta_${pregunta.id}`] ?? "0"),
        10
      );
      const opciones = ctx.respuestasPorPregunta[pregunta.id] || [];

      let respuestaCorrectaTexto = "";
      let respuestaUsuarioTexto = "Sin respuesta";
      let esCorrecta = false;

      for (const opcion of opciones) {
        if (opcion.correcta === 1) {
          respuestaCorrectaTexto = opcion.respuesta;
        }
        if (opcion.id === respuestaUsuarioId) {
          respuestaUsuarioTexto = opcion.respuesta;
          esCorrecta = opcion.correcta === 1;
        }
      }

      if (esCorrecta) correctas++;

      detalle.push({
        pregunta: pregunta.pregunta,
        respuesta_usuario: respuestaUsuarioTexto,
        respuesta_correcta: respuestaCorrectaTexto,
        correcta: esCorrecta,
      });
    }

    const puntaje =
      totalPreguntas > 0 ? Math.round((correctas / totalPreguntas) * 100) : 0;
    const puntajeMinimo = ctx.curso.puntaje_aprobacion || 70;
    const aprobado = puntaje >= puntajeMinimo ? 1 : 0;

    store.campus_resultados.push({
      id: store.nextId(store.campus_resultados),
      curso_id: idCurso,
      usuario_run: ctx.runUsuario,
      usuario_nombre: ctx.nombreUsuario,
      puntaje,
      aprobado,
      fecha_realizacion: new Date().toISOString(),
    });

    if (aprobado === 1) {
      const existe = store.campus_certificados.find(
        (c) => c.curso_id === idCurso && c.usuario_run === ctx.runUsuario
      );
      if (!existe) {
        const runCodigo = ctx.runUsuario.replace(/[^0-9Kk]/g, "").toUpperCase();
        const stamp = new Date()
          .toISOString()
          .replace(/[-:TZ.]/g, "")
          .slice(0, 14);
        store.campus_certificados.push({
          id: store.nextId(store.campus_certificados),
          curso_id: idCurso,
          usuario_run: ctx.runUsuario,
          usuario_nombre: ctx.nombreUsuario,
          codigo_certificado: `CERT-${idCurso}-${runCodigo}-${stamp}`,
          fecha_emision: new Date().toISOString(),
        });
      }
    }

    ctx.intentosUsados += 1;
    ctx.yaAprobado = aprobado === 1;
    ctx.bloqueado = ctx.intentosUsados >= ctx.intentosMaximos;

    resultado = {
      total: totalPreguntas,
      correctas,
      puntaje,
      aprobado,
      detalle,
    };

    req.session.csrf_evaluacion = crypto.randomBytes(32).toString("hex");
  }

  res.render("evaluacion", {
    ...ctx,
    idCurso,
    csrfToken: req.session.csrf_evaluacion || "",
    errorSistema,
    resultado,
    puntajeAprobacion: ctx.curso.puntaje_aprobacion || 70,
  });
});

router.get("/certificado.php", requireUser, (req: Request, res: Response) => {
  const runUsuario = req.session.usuario_run || "No disponible";
  const idCert = Number.parseInt(String(req.query.id ?? "0"), 10);
  const idCurso = Number.parseInt(String(req.query.curso ?? "0"), 10);

  let cert = null;
  if (idCert > 0) {
    cert = store.campus_certificados.find(
      (c) => c.id === idCert && c.usuario_run === runUsuario
    );
  } else if (idCurso > 0) {
    cert = store.campus_certificados.find(
      (c) => c.curso_id === idCurso && c.usuario_run === runUsuario
    );
  }

  if (!cert) {
    res.redirect(`${BASE_URL}/campus.php`);
    return;
  }

  const curso = store.campus_cursos.find((c) => c.id === cert.curso_id);

  res.render("certificado", {
    certificado: {
      ...cert,
      titulo: curso?.titulo ?? "Curso Campus Virtual",
      descripcion: curso?.descripcion ?? "",
    },
    fechaEmision: formatFecha(cert.fecha_emision),
    codigo: cert.codigo_certificado || "SIN-CODIGO",
  });
});

export default router;
