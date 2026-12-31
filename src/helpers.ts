export const BASE_URL = (process.env.BASE_URL || "").replace(/\/+$/, "");

function stripControlChars(input: string): string {
  return input.replace(/[\u0000-\u001F\u007F]+/g, "").trim();
}

export function isSafeHttpUrl(url: string): boolean {
  try {
    const parsed = new URL(url);
    return parsed.protocol === "https:" || parsed.protocol === "http:";
  } catch {
    return false;
  }
}

export function imagenUrl(ruta?: string | null, fallbackSubdir = ""): string {
  let clean = stripControlChars(String(ruta ?? ""));
  if (!clean) return "";

  // Allow only verified http/https external URLs; block data:, javascript:, vbscript:, //
  if (/^[a-zA-Z][a-zA-Z0-9+.-]*:/.test(clean)) {
    return isSafeHttpUrl(clean) ? clean : "";
  }
  if (clean.startsWith("//")) {
    return "";
  }

  clean = clean.replace(/\\/g, "/");
  clean = clean.replace(/^(\.\/|\.\.\/)+/, "");
  clean = clean.replace(/^\/+/, "");
  if (clean.includes("..")) return "";

  if (clean.startsWith("src/img/")) {
    return `${BASE_URL}/${clean}`;
  }

  if (clean.startsWith("img/")) {
    return `${BASE_URL}/src/${clean}`;
  }

  const idx = clean.indexOf("img/");
  if (idx !== -1) {
    return `${BASE_URL}/src/${clean.slice(idx)}`;
  }

  const fileName = clean.split("/").pop() || clean;
  if (fallbackSubdir) {
    return `${BASE_URL}/src/img/${fallbackSubdir}/${fileName}`;
  }
  return `${BASE_URL}/src/img/${fileName}`;
}

export function enlaceUrl(enlace?: string | null): string {
  const clean = stripControlChars(String(enlace ?? ""));
  if (!clean) return "#";

  if (clean.startsWith("#")) {
    return clean;
  }

  // Block protocol-relative URLs (//evil.com)
  if (clean.startsWith("//")) {
    return "#";
  }

  // If a scheme is present, allow ONLY http: or https: (blocks javascript:, data:, vbscript:, etc.)
  if (/^[a-zA-Z][a-zA-Z0-9+.-]*:/.test(clean)) {
    return isSafeHttpUrl(clean) ? clean : "#";
  }

  return `${BASE_URL}/${clean.replace(/^\/+/, "")}`;
}

export function urlLocal(ruta?: string | null): string {
  const clean = stripControlChars(String(ruta ?? ""));
  if (!clean) return `${BASE_URL}/`;
  if (clean.startsWith("#")) return clean;
  if (clean.startsWith("//")) return `${BASE_URL}/`;
  if (/^[a-zA-Z][a-zA-Z0-9+.-]*:/.test(clean)) {
    return isSafeHttpUrl(clean) ? clean : `${BASE_URL}/`;
  }
  return `${BASE_URL}/${clean.replace(/^\/+/, "")}`;
}

export function formatFecha(fecha?: string | null): string {
  if (!fecha) return "";
  const isoDate = fecha.includes("T") ? fecha : `${fecha}T12:00:00`;
  const d = new Date(isoDate);
  if (Number.isNaN(d.getTime())) return fecha;
  const day = String(d.getDate()).padStart(2, "0");
  const month = String(d.getMonth() + 1).padStart(2, "0");
  const year = d.getFullYear();
  return `${day}/${month}/${year}`;
}

export function ucwords(texto?: string | null): string {
  return String(texto ?? "")
    .toLowerCase()
    .replace(/(^|\s)\S/g, (l) => l.toUpperCase());
}

export function escapeHtml(valor?: string | number | null): string {
  return String(valor ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

export function nl2br(valor?: string | null): string {
  return escapeHtml(valor).replace(/\r?\n/g, "<br>");
}

export function normalizarRun(run?: string | null): string {
  return String(run ?? "")
    .trim()
    .replace(/[.\s\t\n\r]/g, "")
    .toUpperCase();
}

export function obtenerYoutubeId(url?: string | null): string {
  const text = stripControlChars(String(url ?? ""));
  if (!text) return "";
  const m1 = text.match(/youtu\.be\/([a-zA-Z0-9_-]{6,20})/);
  if (m1) return m1[1];
  const m2 = text.match(/[?&]v=([a-zA-Z0-9_-]{6,20})/);
  if (m2) return m2[1];
  const m3 = text.match(/embed\/([a-zA-Z0-9_-]{6,20})/);
  if (m3) return m3[1];
  return "";
}

export function convertirYoutubeEmbed(url?: string | null): string {
  const id = obtenerYoutubeId(url);
  if (!id) return "";
  return `https://www.youtube.com/embed/${encodeURIComponent(id)}`;
}

export function getSaludoSantiago(): { saludo: string; fechaActual: string } {
  const now = new Date();
  const santiagoHour = Number(
    new Intl.DateTimeFormat("es-CL", {
      timeZone: "America/Santiago",
      hour: "numeric",
      hour12: false,
    }).format(now)
  );
  const saludo =
    santiagoHour < 12
      ? "Buenos días"
      : santiagoHour < 20
        ? "Buenas tardes"
        : "Buenas noches";

  const parts = new Intl.DateTimeFormat("es-CL", {
    timeZone: "America/Santiago",
    day: "2-digit",
    month: "2-digit",
    year: "numeric",
  }).formatToParts(now);

  const day = parts.find((p) => p.type === "day")?.value ?? "01";
  const month = parts.find((p) => p.type === "month")?.value ?? "01";
  const year = parts.find((p) => p.type === "year")?.value ?? "2026";

  return { saludo, fechaActual: `${day}/${month}/${year}` };
}
