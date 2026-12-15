<?php

session_start();

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/app.php";


function e(?string $valor): string
{
    return htmlspecialchars($valor ?? "", ENT_QUOTES, "UTF-8");
}


$error = $_SESSION["login_error"] ?? "";
unset($_SESSION["login_error"]);


if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = trim($_POST["usuario"] ?? "");
    $clave   = trim($_POST["clave"] ?? "");

    if ($usuario === "" || $clave === "") {
        $error = "Debes ingresar tu usuario y contraseña.";
    } else {
        $sql = "
            SELECT id, nombre, rol, rut
            FROM usuarios
            WHERE usuario = :usuario
              AND clave = :clave
              AND activo = 1
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ":usuario" => $usuario,
            ":clave"   => $clave
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            session_regenerate_id(true);

            $_SESSION["admin"]          = true;
            $_SESSION["usuario_id"]     = $user["id"];
            $_SESSION["usuario_nombre"] = $user["nombre"];
            $_SESSION["usuario_rol"]    = $user["rol"];
            $_SESSION["usuario_run"]    = $user["rut"] ?? "";

            header("Location: " . BASE_URL . "/admin/index_adm.php");
            exit;
        }

        $error = "Usuario o contraseña incorrectos.";
    }
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Acceso - Hospital de Curepto</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= BASE_URL ?>/src/css/login.css?v=2"
    >
</head>

<body>

<main class="login-container">

    <section
        class="login-box"
        aria-labelledby="titulo-login"
    >

        <header class="logo-area">
            <img
                src="<?= BASE_URL ?>/src/img/logo_hospital.png"
                alt="Hospital de Curepto"
            >

            <h1 id="titulo-login">Portal de Acceso</h1>

            <p>Hospital de Curepto</p>
        </header>


        <?php if ($error !== ""): ?>
            <div
                class="error"
                role="alert"
                aria-live="polite"
            >
                <?= e($error); ?>
            </div>
        <?php endif; ?>


        <div
            class="login-options"
            role="tablist"
            aria-label="Tipos de acceso"
        >
            <button
                type="button"
                id="tab-claveunica"
                class="option-btn active"
                role="tab"
                aria-selected="true"
                aria-controls="login-claveunica"
                data-panel="claveunica"
            >
                ClaveÚnica
            </button>

            <button
                type="button"
                id="tab-admin"
                class="option-btn"
                role="tab"
                aria-selected="false"
                aria-controls="login-admin"
                data-panel="admin"
            >
                Administrador
            </button>
        </div>


        <section
            id="login-claveunica"
            class="login-form-area active"
            role="tabpanel"
            aria-labelledby="tab-claveunica"
        >
            <h2>Acceso de funcionarios</h2>

            <p>
                Accede de forma segura al portal institucional.
            </p>

 <a
    href="<?= BASE_URL ?>/claveunica_login.php"
    class="btn-cu btn-m btn-color-estandar btn-fw rounded-middle"
    aria-label="Continuar con ClaveÚnica"
>
    <span
        class="cl-claveunica"
        aria-hidden="true"
    ></span>

    <span
        class="text"
        aria-hidden="true"
    >
        ClaveÚnica
    </span>
</a>

            <p class="claveunica-ayuda">
                Disponible únicamente para funcionarios autorizados
                en el sistema.
            </p>
        </section>


        <section
            id="login-admin"
            class="login-form-area"
            role="tabpanel"
            aria-labelledby="tab-admin"
            hidden
        >
            <h2>Panel Administrador</h2>

            <p>
                Acceso interno para la administración del portal web.
            </p>

            <form method="POST" autocomplete="on">

                <div class="form-group">
                    <label for="usuario">Usuario</label>

                    <input
                        type="text"
                        id="usuario"
                        name="usuario"
                        autocomplete="username"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="clave">Contraseña</label>

                    <input
                        type="password"
                        id="clave"
                        name="clave"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button
                    type="submit"
                    class="btn-admin"
                >
                    Ingresar como administrador
                </button>

            </form>
        </section>


        <a
            href="<?= BASE_URL ?>/index.php"
            class="volver"
        >
            ← Volver al inicio
        </a>

    </section>

</main>


<script>
document.addEventListener("DOMContentLoaded", () => {
    const botones = document.querySelectorAll(".option-btn");
    const paneles = document.querySelectorAll(".login-form-area");

    function mostrarPanel(botonActivo) {
        const tipo = botonActivo.dataset.panel;
        const panelActivo = document.getElementById("login-" + tipo);

        botones.forEach((boton) => {
            const activo = boton === botonActivo;

            boton.classList.toggle("active", activo);
            boton.setAttribute("aria-selected", activo ? "true" : "false");
            boton.tabIndex = activo ? 0 : -1;
        });

        paneles.forEach((panel) => {
            const activo = panel === panelActivo;

            panel.classList.toggle("active", activo);
            panel.hidden = !activo;
        });

        if (tipo === "admin") {
            document.getElementById("usuario")?.focus();
        }
    }

    botones.forEach((boton, indice) => {
        boton.addEventListener("click", () => {
            mostrarPanel(boton);
        });

        boton.addEventListener("keydown", (evento) => {
            if (
                evento.key !== "ArrowLeft" &&
                evento.key !== "ArrowRight"
            ) {
                return;
            }

            evento.preventDefault();

            const desplazamiento =
                evento.key === "ArrowRight" ? 1 : -1;

            const siguienteIndice =
                (indice + desplazamiento + botones.length) %
                botones.length;

            botones[siguienteIndice].focus();
            mostrarPanel(botones[siguienteIndice]);
        });
    });
});
</script>

</body>
</html>