import crypto from "node:crypto";
import type { NextFunction, Request, Response } from "express";

const SCRYPT_KEYLEN = 64;
const MAX_LOGIN_ATTEMPTS = 8;
const LOGIN_WINDOW_MS = 15 * 60 * 1000;

const loginAttempts = new Map<string, { count: number; resetAt: number }>();

/**
 * Hashes a password with a per-user random salt using Node's scrypt.
 */
export function hashPassword(plain: string): string {
  const salt = crypto.randomBytes(16).toString("hex");
  const derived = crypto.scryptSync(plain, salt, SCRYPT_KEYLEN).toString("hex");
  return `scrypt$${salt}$${derived}`;
}

/**
 * Verifies a plaintext password against a stored scrypt hash in constant time.
 */
export function verifyPassword(plain: string, stored: string): boolean {
  if (!plain || !stored || !stored.startsWith("scrypt$")) {
    return false;
  }
  const parts = stored.split("$");
  if (parts.length !== 3) return false;
  const [, salt, storedHex] = parts;
  if (!salt || !storedHex) return false;

  try {
    const derived = crypto.scryptSync(plain, salt, SCRYPT_KEYLEN);
    const expected = Buffer.from(storedHex, "hex");
    if (derived.length !== expected.length) return false;
    return crypto.timingSafeEqual(derived, expected);
  } catch {
    return false;
  }
}

/**
 * Constant-time string comparison for CSRF tokens and OAuth state values.
 */
export function safeTokenEquals(a: string, b: string): boolean {
  if (!a || !b) return false;
  const bufA = Buffer.from(a, "utf8");
  const bufB = Buffer.from(b, "utf8");
  if (bufA.length !== bufB.length) return false;
  return crypto.timingSafeEqual(bufA, bufB);
}

/**
 * Returns or creates the per-session CSRF token used for admin actions.
 */
export function ensureAdminCsrfToken(req: Request): string {
  if (!req.session.csrf_admin) {
    req.session.csrf_admin = crypto.randomBytes(32).toString("hex");
  }
  return req.session.csrf_admin;
}

/**
 * Validates the CSRF token passed on admin state-changing GET delete links.
 */
export function verifyAdminCsrfQuery(req: Request): boolean {
  const sessionToken = req.session.csrf_admin || "";
  const queryToken = String(req.query.csrf ?? "").trim();
  return safeTokenEquals(sessionToken, queryToken);
}

/**
 * Configures session cookie flags so sessions persist inside HTTPS iframes (SameSite=None; Secure)
 * as well as local HTTP development (SameSite=Lax). Must also be called after session.regenerate().
 */
export function applySessionCookiePolicy(req: Request): void {
  const proto = String(req.headers["x-forwarded-proto"] ?? "")
    .split(",")[0]
    .trim()
    .toLowerCase();
  if (req.secure || proto === "https") {
    req.session.cookie.secure = true;
    req.session.cookie.sameSite = "none";
  } else {
    req.session.cookie.secure = false;
    req.session.cookie.sameSite = "lax";
  }
}

/**
 * Blocks cross-origin POST/PUT/PATCH/DELETE requests using Origin/Referer vs Host.
 * Compatible with legitimate same-origin requests inside embedded HTTPS iframes.
 */
export function verifySameOrigin(
  req: Request,
  res: Response,
  next: NextFunction
): void {
  const method = req.method.toUpperCase();
  if (method === "GET" || method === "HEAD" || method === "OPTIONS") {
    next();
    return;
  }

  const forwardedHost = String(req.headers["x-forwarded-host"] ?? "")
    .split(",")[0]
    .trim()
    .toLowerCase();
  const rawHost = String(req.headers.host ?? "").trim().toLowerCase();
  const allowedHosts = new Set([forwardedHost, rawHost].filter(Boolean));

  const originHeader = String(req.headers.origin ?? "").trim();
  const refererHeader = String(req.headers.referer ?? "").trim();
  const fetchSite = String(req.headers["sec-fetch-site"] ?? "").trim().toLowerCase();

  if (originHeader === "null") {
    res.status(403).send("Solicitud bloqueada por origen nulo.");
    return;
  }

  const sourceHeader = originHeader || refererHeader;
  let verifiedSameOrigin = false;

  if (sourceHeader) {
    try {
      const parsed = new URL(sourceHeader);
      const sourceHost = parsed.host.toLowerCase();
      if (allowedHosts.size > 0 && !allowedHosts.has(sourceHost)) {
        res.status(403).send("Solicitud bloqueada por validación de origen.");
        return;
      }
      verifiedSameOrigin = true;
    } catch {
      res.status(403).send("Solicitud bloqueada por origen inválido.");
      return;
    }
  }

  if (!verifiedSameOrigin && fetchSite === "cross-site") {
    res.status(403).send("Solicitud bloqueada por validación de origen.");
    return;
  }

  next();
}

/**
 * In-memory rate limiter for local administrator login attempts.
 */
export function checkLoginRateLimit(key: string): {
  allowed: boolean;
  retryAfterMinutes: number;
} {
  const now = Date.now();
  const entry = loginAttempts.get(key);
  if (!entry || now >= entry.resetAt) {
    loginAttempts.delete(key);
    return { allowed: true, retryAfterMinutes: 0 };
  }
  if (entry.count >= MAX_LOGIN_ATTEMPTS) {
    const remainingMin = Math.max(1, Math.ceil((entry.resetAt - now) / 60000));
    return { allowed: false, retryAfterMinutes: remainingMin };
  }
  return { allowed: true, retryAfterMinutes: 0 };
}

export function recordFailedLogin(key: string): void {
  const now = Date.now();
  const entry = loginAttempts.get(key);
  if (!entry || now >= entry.resetAt) {
    loginAttempts.set(key, { count: 1, resetAt: now + LOGIN_WINDOW_MS });
  } else {
    entry.count += 1;
  }
}

export function clearLoginAttempts(key: string): void {
  loginAttempts.delete(key);
}

/**
 * Ensures client-supplied image paths (e.g. imagen_actual) stay confined to local img/ paths.
 */
export function sanitizeLocalImagePath(raw?: string | null): string {
  const clean = String(raw ?? "")
    .trim()
    .replace(/\\/g, "/");
  if (!clean) return "";
  if (/^[a-zA-Z][a-zA-Z0-9+.-]*:/.test(clean) || clean.startsWith("//")) {
    return "";
  }
  const normalized = clean.replace(/^\/+/, "");
  if (normalized.includes("..")) return "";
  if (!normalized.startsWith("img/")) return "";
  if (!/^img\/[a-zA-Z0-9/_-]+\.(jpg|jpeg|png|webp)$/i.test(normalized)) {
    return "";
  }
  return normalized;
}
