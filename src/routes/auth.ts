import crypto from "node:crypto";
import { Router } from "express";
import type { Request, Response } from "express";
import { store } from "../data/store.ts";
import { BASE_URL, normalizarRun } from "../helpers.ts";
import {
  applySessionCookiePolicy,
  checkLoginRateLimit,
  clearLoginAttempts,
  ensureAdminCsrfToken,
  hashPassword,
  recordFailedLogin,
  safeTokenEquals,
  verifyPassword,
} from "../security.ts";

const router = Router();

const CLAVEUNICA_AUTHORIZE_URL =
  "https://accounts.claveunica.gob.cl/openid/authorize/";
const CLAVEUNICA_TOKEN_URL = "https://accounts.claveunica.gob.cl/openid/token/";
const CLAVEUNICA_USERINFO_URL =
  "https://accounts.claveunica.gob.cl/openid/userinfo/";
const CLAVEUNICA_LOGOUT_URL =
  "https://accounts.claveunica.gob.cl/api/v1/accounts/app/logout";

function needsAdminSetup(): boolean {
  if ((process.env.ADMIN_PASSWORD || "").trim()) {
    return false;
  }
  const hasConfiguredAdmin = store.usuarios.some(
    (u) => u.rol === "admin" && u.activo === 1 && u.clave.startsWith("scrypt$")
  );
  return !hasConfiguredAdmin;
}

function regenerateAndSaveSession(
  req: Request,
  assign: () => void,
  onDone: () => void
): void {
  req.session.regenerate((err) => {
    if (err) {
      applySessionCookiePolicy(req);
      assign();
      req.session.save(() => onDone());
      return;
    }
    applySessionCookiePolicy(req);
    assign();
    req.session.save(() => onDone());
  });
}

router.get("/login.php", (req: Request, res: Response) => {
  const error = req.session.login_error || "";
  delete req.session.login_error;
  res.render("login", {
    error,
    needsAdminSetup: needsAdminSetup(),
    activeTab: "claveunica",
  });
});

router.post("/login.php", (req: Request, res: Response) => {
  const accion = String(req.body.accion ?? "").trim();

  // One-time first-run administrator password setup (locks automatically once claimed or when ADMIN_PASSWORD env is set)
  if (accion === "setup_admin") {
    if (!needsAdminSetup()) {
      res.status(403).render("login", {
        error: "La cuenta de administrador ya está configurada. Inicia sesión normalmente.",
        needsAdminSetup: false,
        activeTab: "admin",
      });
      return;
    }

    const claveNueva = String(req.body.clave_nueva ?? "").trim();
    const claveConfirmar = String(req.body.clave_confirmar ?? "").trim();

    if (claveNueva.length < 8) {
      res.render("login", {
        error: "La contraseña de administrador debe tener al menos 8 caracteres.",
        needsAdminSetup: true,
        activeTab: "admin",
      });
      return;
    }

    if (!safeTokenEquals(claveNueva, claveConfirmar)) {
      res.render("login", {
        error: "Las contraseñas ingresadas no coinciden.",
        needsAdminSetup: true,
        activeTab: "admin",
      });
      return;
    }

    const adminUser = store.usuarios.find((u) => u.rol === "admin" && u.activo === 1);
    if (!adminUser) {
      res.status(500).render("login", {
        error: "No existe una cuenta administrativa activa para configurar.",
        needsAdminSetup: false,
        activeTab: "admin",
      });
      return;
    }

    adminUser.clave = hashPassword(claveNueva);

    regenerateAndSaveSession(
      req,
      () => {
        req.session.admin = true;
        req.session.usuario_id = adminUser.id;
        req.session.usuario_nombre = adminUser.nombre;
        req.session.usuario_rol = adminUser.rol;
        req.session.usuario_run = adminUser.rut || "";
        req.session.autenticado_con = "local";
        ensureAdminCsrfToken(req);
      },
      () => {
        res.redirect(`${BASE_URL}/admin/index_adm.php`);
      }
    );
    return;
  }

  if (needsAdminSetup()) {
    res.render("login", {
      error: "Primero configura la contraseña inicial de administrador.",
      needsAdminSetup: true,
      activeTab: "admin",
    });
    return;
  }

  const usuario = String(req.body.usuario ?? "").trim();
  const clave = String(req.body.clave ?? "").trim();

  if (!usuario || !clave) {
    res.render("login", {
      error: "Debes ingresar tu usuario y contraseña.",
      needsAdminSetup: false,
      activeTab: "admin",
    });
    return;
  }

  const rateKey = `${req.ip || "unknown"}:${usuario.toLowerCase()}`;
  const limit = checkLoginRateLimit(rateKey);
  if (!limit.allowed) {
    res.status(429).render("login", {
      error: `Demasiados intentos fallidos. Intenta nuevamente en ${limit.retryAfterMinutes} minutos.`,
      needsAdminSetup: false,
      activeTab: "admin",
    });
    return;
  }

  const user = store.usuarios.find(
    (u) => u.usuario === usuario && u.activo === 1
  );

  const envAdminPass = (process.env.ADMIN_PASSWORD || "").trim();
  let passwordMatches = false;

  if (user && user.rol === "admin") {
    if (envAdminPass && user.usuario === "admin") {
      // Configured ADMIN_PASSWORD environment secret always takes precedence for primary admin
      passwordMatches = safeTokenEquals(clave, envAdminPass);
    } else {
      passwordMatches = verifyPassword(clave, user.clave);
    }
  }

  if (user && user.rol === "admin" && passwordMatches) {
    clearLoginAttempts(rateKey);
    regenerateAndSaveSession(
      req,
      () => {
        req.session.admin = true;
        req.session.usuario_id = user.id;
        req.session.usuario_nombre = user.nombre;
        req.session.usuario_rol = user.rol;
        req.session.usuario_run = user.rut || "";
        req.session.autenticado_con = "local";
        ensureAdminCsrfToken(req);
      },
      () => {
        res.redirect(`${BASE_URL}/admin/index_adm.php`);
      }
    );
    return;
  }

  recordFailedLogin(rateKey);
  res.status(401).render("login", {
    error: "Usuario o contraseña incorrectos.",
    needsAdminSetup: false,
    activeTab: "admin",
  });
});

router.get("/claveunica_login.php", (req: Request, res: Response) => {
  const clientId = (process.env.CLAVEUNICA_CLIENT_ID || "").trim();
  const redirectUri = (
    process.env.CLAVEUNICA_REDIRECT_URI ||
    "https://hospitaldecurepto.gob.cl/claveunica_callback.php"
  ).trim();

  // Preview-only demo funcionario fallback when ClaveÚnica is not configured (disabled in production)
  if (!clientId) {
    if (process.env.NODE_ENV === "production") {
      req.session.login_error =
        "El acceso con ClaveÚnica aún no está configurado en este servidor.";
      res.redirect(`${BASE_URL}/login.php`);
      return;
    }

    const demoUser = store.usuarios.find(
      (u) => u.rol === "funcionario" && u.activo === 1
    );

    if (demoUser) {
      regenerateAndSaveSession(
        req,
        () => {
          req.session.usuario_id = demoUser.id;
          req.session.usuario_nombre = demoUser.nombre;
          req.session.usuario_run = demoUser.rut;
          req.session.usuario_rol = "funcionario";
          req.session.usuario_correo = demoUser.correo;
          req.session.usuario_cargo = demoUser.cargo;
          req.session.usuario_unidad = demoUser.unidad;
          req.session.autenticado_con = "demo_claveunica";
          delete req.session.admin;
        },
        () => {
          res.redirect(`${BASE_URL}/intranet.php`);
        }
      );
      return;
    }
  }

  const state = crypto.randomBytes(32).toString("hex");
  req.session.claveunica_state = state;
  req.session.claveunica_state_creado = Math.floor(Date.now() / 1000);

  const params = new URLSearchParams({
    client_id: clientId,
    response_type: "code",
    scope: "openid run name",
    redirect_uri: redirectUri,
    state,
  });

  res.redirect(`${CLAVEUNICA_AUTHORIZE_URL}?${params.toString()}`);
});

router.get("/claveunica_callback.php", async (req: Request, res: Response) => {
  const code = String(req.query.code ?? "").trim();
  const stateRecibido = String(req.query.state ?? "").trim();
  const stateSesion = req.session.claveunica_state || "";
  const stateCreado = req.session.claveunica_state_creado || 0;

  const volverAlLogin = (mensaje: string) => {
    req.session.login_error = mensaje;
    res.redirect(`${BASE_URL}/login.php`);
  };

  if (!code || !stateRecibido) {
    volverAlLogin("ClaveÚnica no entregó una respuesta válida. Intenta nuevamente.");
    return;
  }

  if (!stateSesion || !safeTokenEquals(stateSesion, stateRecibido)) {
    delete req.session.claveunica_state;
    delete req.session.claveunica_state_creado;
    volverAlLogin("La validación de seguridad de ClaveÚnica no fue correcta.");
    return;
  }

  const nowSec = Math.floor(Date.now() / 1000);
  if (stateCreado <= 0 || nowSec - stateCreado > 600) {
    delete req.session.claveunica_state;
    delete req.session.claveunica_state_creado;
    volverAlLogin("La solicitud de autenticación expiró. Intenta nuevamente.");
    return;
  }

  delete req.session.claveunica_state;
  delete req.session.claveunica_state_creado;

  const clientId = (process.env.CLAVEUNICA_CLIENT_ID || "").trim();
  const clientSecret = (process.env.CLAVEUNICA_CLIENT_SECRET || "").trim();
  const redirectUri = (
    process.env.CLAVEUNICA_REDIRECT_URI ||
    "https://hospitaldecurepto.gob.cl/claveunica_callback.php"
  ).trim();

  if (!clientId || !clientSecret) {
    res
      .status(500)
      .send("No fue posible completar la autenticación. La configuración de ClaveÚnica no está disponible.");
    return;
  }

  try {
    const tokenRes = await fetch(CLAVEUNICA_TOKEN_URL, {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
        Accept: "application/json",
      },
      body: new URLSearchParams({
        client_id: clientId,
        client_secret: clientSecret,
        redirect_uri: redirectUri,
        grant_type: "authorization_code",
        code,
        state: stateRecibido,
      }),
    });

    const tokenData = (await tokenRes.json()) as { access_token?: string };
    if (!tokenRes.ok || !tokenData.access_token) {
      volverAlLogin("No fue posible obtener el token de acceso de ClaveÚnica.");
      return;
    }

    const userRes = await fetch(CLAVEUNICA_USERINFO_URL, {
      method: "POST",
      headers: {
        Authorization: `Bearer ${tokenData.access_token}`,
        Accept: "application/json",
      },
    });

    const userData = (await userRes.json()) as {
      RolUnico?: { numero?: string | number; DV?: string };
      name?: { nombres?: string[]; apellidos?: string[] };
    };

    if (!userRes.ok || !userData.RolUnico?.numero || userData.RolUnico.DV === undefined) {
      volverAlLogin("ClaveÚnica no entregó un RUN válido.");
      return;
    }

    const runClaveUnica = `${String(userData.RolUnico.numero).trim()}-${String(userData.RolUnico.DV).trim().toUpperCase()}`;
    const runNormalizado = normalizarRun(runClaveUnica);

    const nombreClaveUnica = [
      ...(userData.name?.nombres || []),
      ...(userData.name?.apellidos || []),
    ]
      .join(" ")
      .trim();

    const usuarioAutorizado = store.usuarios.find(
      (u) => u.activo === 1 && normalizarRun(u.rut) === runNormalizado
    );

    if (!usuarioAutorizado) {
      volverAlLogin("Tu RUN no está registrado o no se encuentra activo en el sistema.");
      return;
    }

    regenerateAndSaveSession(
      req,
      () => {
        req.session.usuario_id = usuarioAutorizado.id;
        req.session.usuario_nombre = usuarioAutorizado.nombre || nombreClaveUnica;
        req.session.usuario_run = usuarioAutorizado.rut;
        req.session.usuario_rol = usuarioAutorizado.rol;
        req.session.usuario_correo = usuarioAutorizado.correo || "";
        req.session.usuario_cargo = usuarioAutorizado.cargo || "";
        req.session.usuario_unidad = usuarioAutorizado.unidad || "";
        req.session.autenticado_con = "claveunica";
        req.session.claveunica_nombre = nombreClaveUnica;
        req.session.claveunica_run = runClaveUnica;
        req.session.admin = usuarioAutorizado.rol === "admin";
        if (req.session.admin) {
          ensureAdminCsrfToken(req);
        }
      },
      () => {
        res.redirect(`${BASE_URL}/intranet.php`);
      }
    );
  } catch {
    volverAlLogin("No fue posible comunicarse con ClaveÚnica. Intenta nuevamente.");
  }
});

router.all("/logout.php", (req: Request, res: Response) => {
  const autenticadoCon = req.session.autenticado_con || "";
  const logoutUri = (
    process.env.CLAVEUNICA_LOGOUT_URI || `${BASE_URL}/logout.php`
  ).trim();

  req.session.destroy(() => {
    res.clearCookie("hcurepto.sid");
    if (autenticadoCon === "claveunica") {
      const params = new URLSearchParams({ redirect: logoutUri });
      res.redirect(`${CLAVEUNICA_LOGOUT_URL}?${params.toString()}`);
      return;
    }
    res.redirect(`${BASE_URL}/login.php`);
  });
});

export default router;
