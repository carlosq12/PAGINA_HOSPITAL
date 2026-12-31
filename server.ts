import "dotenv/config";
import crypto from "node:crypto";
import path from "node:path";
import express from "express";
import session from "express-session";
import type { NextFunction, Request, Response } from "express";
import {
  BASE_URL,
  enlaceUrl,
  formatFecha,
  imagenUrl,
  nl2br,
  ucwords,
  urlLocal,
} from "./src/helpers.ts";
import {
  applySessionCookiePolicy,
  ensureAdminCsrfToken,
  verifySameOrigin,
} from "./src/security.ts";
import publicRoutes from "./src/routes/public.ts";
import authRoutes from "./src/routes/auth.ts";
import intranetRoutes from "./src/routes/intranet.ts";
import adminRoutes from "./src/routes/admin.ts";

const app = express();
const PORT = Number(process.env.PORT) || 3000;
const ROOT_DIR = process.cwd();
const SESSION_SECRET =
  process.env.SESSION_SECRET?.trim() || crypto.randomBytes(32).toString("hex");

app.disable("x-powered-by");
app.set("trust proxy", 1);
app.set("view engine", "ejs");
app.set("views", path.join(ROOT_DIR, "views"));

// Baseline security headers (compatible with iframe preview — intentionally omits X-Frame-Options)
app.use((_req: Request, res: Response, next: NextFunction) => {
  res.setHeader("X-Content-Type-Options", "nosniff");
  res.setHeader("Referrer-Policy", "strict-origin-when-cross-origin");
  res.setHeader("Permissions-Policy", "camera=(), microphone=(), geolocation=()");
  next();
});

app.use(express.urlencoded({ extended: true, limit: "1mb" }));
app.use(express.json({ limit: "1mb" }));

app.use(
  session({
    name: "hcurepto.sid",
    secret: SESSION_SECRET,
    resave: false,
    saveUninitialized: false,
    proxy: true,
    cookie: {
      httpOnly: true,
      maxAge: 1000 * 60 * 60 * 8,
    },
  })
);

// Ensure session cookies work seamlessly both inside HTTPS iframes and localhost HTTP
app.use((req: Request, _res: Response, next: NextFunction) => {
  applySessionCookiePolicy(req);
  next();
});

// Enforce same-origin verification on state-changing requests (POST/PUT/PATCH/DELETE)
app.use(verifySameOrigin);

// Expose template helpers matching original PHP templates
app.use((req: Request, res: Response, next: NextFunction) => {
  res.locals.BASE_URL = BASE_URL;
  res.locals.imagenUrl = imagenUrl;
  res.locals.enlaceUrl = enlaceUrl;
  res.locals.urlLocal = urlLocal;
  res.locals.formatFecha = formatFecha;
  res.locals.ucwords = ucwords;
  res.locals.nl2br = nl2br;
  res.locals.csrfToken = req.session.admin ? ensureAdminCsrfToken(req) : "";
  next();
});

// Serve original static CSS and image assets at both /src/* (original PHP paths) and root paths
const noCacheStaticOptions = {
  setHeaders: (res: Response) => {
    res.setHeader("Cache-Control", "no-cache");
  },
};
app.use("/src/css", express.static(path.join(ROOT_DIR, "css"), noCacheStaticOptions));
app.use("/src/img", express.static(path.join(ROOT_DIR, "img"), noCacheStaticOptions));
app.use("/css", express.static(path.join(ROOT_DIR, "css"), noCacheStaticOptions));
app.use("/img", express.static(path.join(ROOT_DIR, "img"), noCacheStaticOptions));

app.use(publicRoutes);
app.use(authRoutes);
app.use(intranetRoutes);
app.use(adminRoutes);

app.use((_req: Request, res: Response) => {
  res.status(404).send("Página no encontrada.");
});

app.use((err: Error, _req: Request, res: Response, _next: NextFunction) => {
  console.error("[Hospital de Curepto] Server error:", err.message);
  res.status(500).send("Error interno del servidor.");
});

app.listen(PORT, "0.0.0.0", () => {
  console.log(`Hospital de Curepto server listening on http://0.0.0.0:${PORT}`);
});
