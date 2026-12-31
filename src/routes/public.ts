import { Router } from "express";
import type { Request, Response } from "express";
import { store } from "../data/store.ts";
import type { FacebookConfig, InstagramConfig } from "../data/store.ts";
import {
  getGaleriaFromDb,
  getHomeDataFromDb,
  getNoticiaByIdFromDb,
  getQuienesSomosFromDb,
} from "../data/mysql.ts";
import { isSafeHttpUrl } from "../helpers.ts";

const router = Router();

interface InstagramPost {
  id?: string;
  caption?: string;
  media_url?: string;
  permalink?: string;
}

interface FacebookPost {
  id?: string;
  message?: string;
  permalink_url?: string;
  full_picture?: string;
}

async function fetchSocialFeeds(
  instagramConfig: InstagramConfig,
  facebookConfig: FacebookConfig
): Promise<{
  publicacionesInstagram: InstagramPost[];
  publicacionesFacebook: FacebookPost[];
}> {
  let publicacionesInstagram: InstagramPost[] = [];
  let publicacionesFacebook: FacebookPost[] = [];

  const cleanIgId = String(instagramConfig.instagram_id ?? "").trim();
  if (
    instagramConfig.activo === 1 &&
    instagramConfig.access_token &&
    /^\d{5,30}$/.test(cleanIgId)
  ) {
    try {
      const params = new URLSearchParams({
        fields: "id,caption,media_url,permalink,timestamp,media_type",
        limit: "6",
        access_token: instagramConfig.access_token.trim(),
      });
      const res = await fetch(
        `https://graph.facebook.com/v23.0/${cleanIgId}/media?${params.toString()}`,
        { signal: AbortSignal.timeout(3000) }
      );
      if (res.ok) {
        const json = (await res.json()) as { data?: InstagramPost[] };
        if (Array.isArray(json.data)) {
          publicacionesInstagram = json.data.map((post) => ({
            ...post,
            permalink: post.permalink && isSafeHttpUrl(post.permalink) ? post.permalink : "#",
            media_url: post.media_url && isSafeHttpUrl(post.media_url) ? post.media_url : "",
          }));
        }
      }
    } catch {
      // Ignore transient social API errors
    }
  }

  const cleanPageId = String(facebookConfig.page_id ?? "").trim();
  if (
    facebookConfig.activo === 1 &&
    facebookConfig.access_token &&
    /^\d{5,30}$/.test(cleanPageId)
  ) {
    try {
      const params = new URLSearchParams({
        fields: "id,message,created_time,permalink_url,full_picture",
        limit: "6",
        access_token: facebookConfig.access_token.trim(),
      });
      const res = await fetch(
        `https://graph.facebook.com/v25.0/${cleanPageId}/posts?${params.toString()}`,
        { signal: AbortSignal.timeout(3000) }
      );
      if (res.ok) {
        const json = (await res.json()) as { data?: FacebookPost[] };
        if (Array.isArray(json.data)) {
          publicacionesFacebook = json.data.map((post) => ({
            ...post,
            permalink_url:
              post.permalink_url && isSafeHttpUrl(post.permalink_url)
                ? post.permalink_url
                : "#",
            full_picture:
              post.full_picture && isSafeHttpUrl(post.full_picture)
                ? post.full_picture
                : "",
          }));
        }
      }
    } catch {
      // Ignore transient social API errors
    }
  }

  return { publicacionesInstagram, publicacionesFacebook };
}

async function renderHome(_req: Request, res: Response) {
  const dbHome = await getHomeDataFromDb();

  const redes = dbHome
    ? dbHome.redes
    : store.redes_sociales
        .filter((r) => r.activo === 1)
        .sort((a, b) => a.id - b.id);

  const servicios = dbHome
    ? dbHome.servicios
    : store.servicios
        .filter((s) => s.activo === 1)
        .sort((a, b) => a.orden - b.orden || b.id - a.id);

  const heroes = dbHome
    ? dbHome.heroes
    : store.inicio_hero
        .filter((h) => h.activo === 1)
        .sort((a, b) => a.orden - b.orden || b.id - a.id);

  const accesos = dbHome
    ? dbHome.accesos
    : store.inicio_accesos
        .filter((a) => a.activo === 1)
        .sort((a, b) => a.orden - b.orden || b.id - a.id);

  const noticias = dbHome
    ? dbHome.noticias
    : store.noticias
        .filter((n) => n.activo === 1)
        .sort((a, b) => b.fecha.localeCompare(a.fecha) || b.id - a.id);

  const destacados = dbHome
    ? dbHome.destacados
    : store.accesos_destacados
        .filter((d) => d.activo === 1)
        .sort((a, b) => a.orden - b.orden || b.id - a.id);

  const contacto = dbHome?.contacto ?? store.contacto;
  const igConfig = dbHome?.instagramConfig ?? store.instagram_config;
  const fbConfig = dbHome?.facebookConfig ?? store.facebook_config;

  const { publicacionesInstagram, publicacionesFacebook } = await fetchSocialFeeds(
    igConfig,
    fbConfig
  );

  res.render("index", {
    redes,
    servicios,
    heroes,
    accesos,
    noticias,
    destacados,
    contacto,
    publicacionesInstagram,
    publicacionesFacebook,
  });
}

router.get("/", renderHome);
router.get("/index.php", renderHome);

router.get("/quienessomos.php", async (_req: Request, res: Response) => {
  const dbQs = await getQuienesSomosFromDb();

  const qs = dbQs?.qs ?? store.quienes_somos;
  const directivos = dbQs
    ? dbQs.directivos
    : store.directivos
        .filter((d) => d.activo === 1)
        .sort((a, b) => a.orden - b.orden);

  res.render("quienessomos", {
    qs,
    directivos,
  });
});

router.get("/galeria.php", async (_req: Request, res: Response) => {
  const dbGal = await getGaleriaFromDb();

  const galeria = (
    dbGal
      ? dbGal.galeria
      : store.galeria
          .filter((g) => g.activo === 1)
          .sort((a, b) => b.id - a.id)
  ).map((item) => ({
    ...item,
    vistas: typeof item.vistas === "number" ? item.vistas : 0,
  }));

  const topMasVistas = [...galeria]
    .sort((a, b) => (b.vistas ?? 0) - (a.vistas ?? 0) || b.id - a.id)
    .slice(0, 5);

  const videos = dbGal
    ? dbGal.videos
    : store.videos_galeria
        .filter((v) => v.activo === 1)
        .sort((a, b) => b.id - a.id);

  const catSet = new Set<string>();
  for (const item of galeria) {
    if (item.categoria?.trim()) catSet.add(item.categoria.trim());
  }
  for (const video of videos) {
    if (video.categoria?.trim()) catSet.add(video.categoria.trim());
  }
  const categorias = Array.from(catSet).sort((a, b) => a.localeCompare(b));

  res.render("galeria", {
    galeria,
    topMasVistas,
    videos,
    categorias,
  });
});

router.post("/api/galeria/:id/vista", (req: Request, res: Response) => {
  const id = Number.parseInt(String(req.params.id ?? "0"), 10);
  if (!Number.isInteger(id) || id <= 0) {
    res.status(400).json({ error: "Identificador inválido." });
    return;
  }

  const item = store.galeria.find((g) => g.id === id && g.activo === 1);
  if (!item) {
    res.status(404).json({ error: "Imagen no encontrada." });
    return;
  }

  item.vistas = (item.vistas ?? 0) + 1;
  res.json({ id: item.id, vistas: item.vistas });
});

router.get("/noticia.php", async (req: Request, res: Response) => {
  const hasIdParam =
    req.query.id !== undefined && String(req.query.id).trim() !== "";
  const id = Number.parseInt(String(req.query.id ?? "0"), 10);

  const dbHome = await getHomeDataFromDb();
  const todasActivas = (
    dbHome
      ? dbHome.noticias
      : store.noticias.filter((n) => n.activo === 1)
  )
    .slice()
    .sort((a, b) => b.fecha.localeCompare(a.fecha) || b.id - a.id);

  let noticia = null;
  if (hasIdParam) {
    const dbNoticia = await getNoticiaByIdFromDb(id);
    noticia =
      dbNoticia ?? todasActivas.find((n) => n.id === id) ?? null;
  } else {
    noticia = todasActivas[0] ?? null;
  }

  if (!noticia) {
    res.status(404).send("La noticia no existe o no está disponible.");
    return;
  }

  const textoCompleto = `${noticia.resumen || ""} ${noticia.contenido || ""}`.trim();
  const totalPalabras = textoCompleto ? textoCompleto.split(/\s+/).length : 0;
  const tiempoLectura = Math.max(1, Math.ceil(totalPalabras / 190));

  const currentIdx = todasActivas.findIndex((n) => n.id === noticia.id);
  const noticiaAnterior =
    currentIdx >= 0 && currentIdx + 1 < todasActivas.length
      ? todasActivas[currentIdx + 1]
      : null;
  const noticiaSiguiente =
    currentIdx > 0 ? todasActivas[currentIdx - 1] : null;

  const relacionadas = todasActivas
    .filter((n) => n.id !== noticia.id)
    .sort((a, b) => {
      const sameCatA =
        (a.categoria || "").toLowerCase() ===
        (noticia.categoria || "").toLowerCase()
          ? 1
          : 0;
      const sameCatB =
        (b.categoria || "").toLowerCase() ===
        (noticia.categoria || "").toLowerCase()
          ? 1
          : 0;
      if (sameCatB !== sameCatA) return sameCatB - sameCatA;
      return b.fecha.localeCompare(a.fecha) || b.id - a.id;
    })
    .slice(0, 3);

  const contacto = dbHome?.contacto ?? store.contacto;

  res.render("noticia", {
    noticia,
    tiempoLectura,
    relacionadas,
    noticiaAnterior,
    noticiaSiguiente,
    contacto,
  });
});

export default router;
