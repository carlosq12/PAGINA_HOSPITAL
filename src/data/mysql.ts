import mysql from "mysql2/promise";
import type { Pool, RowDataPacket } from "mysql2/promise";
import type {
  AccesoDestacado,
  Contacto,
  Directivo,
  FacebookConfig,
  GaleriaItem,
  HeroSlide,
  InicioAcceso,
  InstagramConfig,
  Noticia,
  QuienesSomos,
  RedSocial,
  Servicio,
  VideoGaleria,
} from "./store.ts";

let pool: Pool | null = null;
let lastFailureAt = 0;
const RETRY_COOLDOWN_MS = 30_000;

export function isMysqlConfigured(): boolean {
  return Boolean(
    process.env.DB_HOST?.trim() &&
      process.env.DB_NAME?.trim() &&
      process.env.DB_USER?.trim()
  );
}

function getPool(): Pool | null {
  if (!isMysqlConfigured()) return null;
  if (lastFailureAt > 0 && Date.now() - lastFailureAt < RETRY_COOLDOWN_MS) {
    return null;
  }

  if (!pool) {
    const port = Number.parseInt(process.env.DB_PORT || "3306", 10) || 3306;
    const useSsl = process.env.DB_SSL?.trim().toLowerCase() === "true";

    pool = mysql.createPool({
      host: process.env.DB_HOST!.trim(),
      port,
      database: process.env.DB_NAME!.trim(),
      user: process.env.DB_USER!.trim(),
      password: process.env.DB_PASS ?? "",
      charset: "utf8mb4",
      waitForConnections: true,
      connectionLimit: 5,
      connectTimeout: 4000,
      ...(useSsl ? { ssl: { rejectUnauthorized: true } } : {}),
    });
  }

  return pool;
}

async function queryRows<T extends RowDataPacket>(
  sql: string,
  params: Array<string | number> = []
): Promise<T[] | null> {
  const activePool = getPool();
  if (!activePool) return null;

  try {
    const [rows] = await activePool.execute<T[]>(sql, params);
    lastFailureAt = 0;
    return rows;
  } catch (err) {
    const code =
      err && typeof err === "object" && "code" in err
        ? String((err as { code?: unknown }).code)
        : "DB_ERROR";
    if (
      code === "ETIMEDOUT" ||
      code === "ECONNREFUSED" ||
      code === "ENOTFOUND" ||
      code === "ER_ACCESS_DENIED_ERROR" ||
      code === "ER_HOST_NOT_PRIVILEGED"
    ) {
      lastFailureAt = Date.now();
    }
    return null;
  }
}

export interface HomeDbData {
  redes: RedSocial[];
  servicios: Servicio[];
  heroes: HeroSlide[];
  accesos: InicioAcceso[];
  noticias: Noticia[];
  destacados: AccesoDestacado[];
  contacto: Contacto | null;
  instagramConfig: InstagramConfig | null;
  facebookConfig: FacebookConfig | null;
}

export async function getHomeDataFromDb(): Promise<HomeDbData | null> {
  if (!getPool()) return null;

  const [
    redes,
    servicios,
    heroes,
    accesos,
    noticias,
    destacados,
    contactoRows,
    igRows,
    fbRows,
  ] = await Promise.all([
    queryRows<RedSocial & RowDataPacket>(
      "SELECT id, nombre, icono, enlace, activo FROM redes_sociales WHERE activo = 1 ORDER BY id ASC"
    ),
    queryRows<Servicio & RowDataPacket>(
      "SELECT id, titulo, descripcion, imagen, orden, activo FROM servicios WHERE activo = 1 ORDER BY orden ASC, id DESC"
    ),
    queryRows<HeroSlide & RowDataPacket>(
      "SELECT id, titulo, subtitulo, texto_boton, enlace_boton, imagen, orden, activo FROM inicio_hero WHERE activo = 1 ORDER BY orden ASC, id DESC"
    ),
    queryRows<InicioAcceso & RowDataPacket>(
      "SELECT id, titulo, descripcion, icono, imagen, enlace, orden, activo FROM inicio_accesos WHERE activo = 1 ORDER BY orden ASC, id DESC"
    ),
    queryRows<Noticia & RowDataPacket>(
      "SELECT id, titulo, resumen, contenido, imagen, categoria, color_tag, DATE_FORMAT(fecha, '%Y-%m-%d') AS fecha, activo FROM noticias WHERE activo = 1 ORDER BY fecha DESC, id DESC"
    ),
    queryRows<AccesoDestacado & RowDataPacket>(
      "SELECT id, titulo, subtitulo, imagen, enlace, orden, activo FROM accesos_destacados WHERE activo = 1 ORDER BY orden ASC, id DESC"
    ),
    queryRows<Contacto & RowDataPacket>(
      "SELECT id, nombre, direccion, telefono, correo, mapa FROM contacto ORDER BY id ASC LIMIT 1"
    ),
    queryRows<InstagramConfig & RowDataPacket>(
      "SELECT id, instagram_id, access_token, DATE_FORMAT(fecha_token, '%Y-%m-%d') AS fecha_token, activo FROM instagram_config ORDER BY id ASC LIMIT 1"
    ),
    queryRows<FacebookConfig & RowDataPacket>(
      "SELECT id, page_id, access_token, DATE_FORMAT(fecha_token, '%Y-%m-%d') AS fecha_token, activo FROM facebook_config ORDER BY id ASC LIMIT 1"
    ),
  ]);

  if (!heroes && !noticias && !redes && !servicios) {
    return null;
  }

  return {
    redes: redes ?? [],
    servicios: servicios ?? [],
    heroes: heroes ?? [],
    accesos: accesos ?? [],
    noticias: noticias ?? [],
    destacados: destacados ?? [],
    contacto: contactoRows?.[0] ?? null,
    instagramConfig: igRows?.[0] ?? null,
    facebookConfig: fbRows?.[0] ?? null,
  };
}

export async function getQuienesSomosFromDb(): Promise<{
  qs: QuienesSomos;
  directivos: Directivo[];
} | null> {
  if (!getPool()) return null;

  const [qsRows, directivos] = await Promise.all([
    queryRows<QuienesSomos & RowDataPacket>(
      "SELECT id, titulo_hero, texto_hero, historia, mision, vision, compromiso, imagen_principal FROM quienes_somos ORDER BY id ASC LIMIT 1"
    ),
    queryRows<Directivo & RowDataPacket>(
      "SELECT id, nombre, cargo, imagen, orden, activo FROM directivos WHERE activo = 1 ORDER BY orden ASC, id ASC"
    ),
  ]);

  if (!qsRows?.[0]) return null;

  return {
    qs: qsRows[0],
    directivos: directivos ?? [],
  };
}

export async function getGaleriaFromDb(): Promise<{
  galeria: GaleriaItem[];
  videos: VideoGaleria[];
} | null> {
  if (!getPool()) return null;

  const [galeria, videos] = await Promise.all([
    queryRows<GaleriaItem & RowDataPacket>(
      "SELECT id, titulo, categoria, descripcion, imagen, activo FROM galeria WHERE activo = 1 ORDER BY id DESC"
    ),
    queryRows<VideoGaleria & RowDataPacket>(
      "SELECT id, titulo, categoria, descripcion, youtube_url, youtube_id, activo FROM videos_galeria WHERE activo = 1 ORDER BY id DESC"
    ),
  ]);

  if (!galeria && !videos) return null;

  return {
    galeria: galeria ?? [],
    videos: videos ?? [],
  };
}

export async function getNoticiaByIdFromDb(id: number): Promise<Noticia | null> {
  if (!Number.isInteger(id) || id <= 0) return null;
  const rows = await queryRows<Noticia & RowDataPacket>(
    "SELECT id, titulo, resumen, contenido, imagen, categoria, color_tag, DATE_FORMAT(fecha, '%Y-%m-%d') AS fecha, activo FROM noticias WHERE id = ? AND activo = 1 LIMIT 1",
    [id]
  );
  return rows?.[0] ?? null;
}
