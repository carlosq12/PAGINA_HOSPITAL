<?php
require_once __DIR__ . "/../config/db.php";

require_once __DIR__ . "/../config/app.php";

function e($valor) {
    return htmlspecialchars($valor ?? "", ENT_QUOTES, "UTF-8");
}

function imagen_url($ruta) {
    $ruta = trim((string)($ruta ?? ""));

    if ($ruta === "") {
        return "";
    }

    if (
        str_starts_with($ruta, "http://") ||
        str_starts_with($ruta, "https://") ||
        str_starts_with($ruta, "data:")
    ) {
        return $ruta;
    }

    $ruta = str_replace("\\", "/", $ruta);
    $ruta = preg_replace('#^(\./|\.\./)+#', '', $ruta);
    $ruta = ltrim($ruta, "/");

    $base = rtrim((string) BASE_URL, "/");

    if (str_starts_with($ruta, "src/img/")) {
        return $base . "/" . $ruta;
    }

    if (str_starts_with($ruta, "img/")) {
        return $base . "/src/" . $ruta;
    }

    $posicion = strpos($ruta, "img/");

    if ($posicion !== false) {
        $ruta = substr($ruta, $posicion);

        return $base . "/src/" . $ruta;
    }

    return $base . "/src/img/" . basename($ruta);
}

$galeria = $pdo->query("
    SELECT *
    FROM galeria
    WHERE activo = 1
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$videos = $pdo->query("
    SELECT *
    FROM videos_galeria
    WHERE activo = 1
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$categorias = [];

foreach ($galeria as $item) {
    if (!empty($item["categoria"])) {
        $categorias[] = trim($item["categoria"]);
    }
}

foreach ($videos as $video) {
    if (!empty($video["categoria"])) {
        $categorias[] = trim($video["categoria"]);
    }
}

$categorias = array_unique($categorias);
sort($categorias);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galería - Hospital de Curepto</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/hospital.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/galeria.css">
    
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/hospital.css?v=6">
<link rel="stylesheet" href="<?= BASE_URL ?>/src/css/galeria.css?v=3">

    <style>
        .galeria-filtros {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 26px;
            margin-top: 70px;
            margin-bottom: 55px;
            box-shadow: 0 16px 40px rgba(10,19,45,.08);
            display: grid;
            grid-template-columns: 1fr 1.4fr auto;
            gap: 18px;
            align-items: end;
            position: relative;
            z-index: 1;
        }

        .filtro-grupo label {
            display: block;
            font-weight: 800;
            color: #0A132D;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .filtro-grupo select,
        .filtro-grupo input {
            width: 100%;
            border: 1px solid #d5dbe7;
            border-radius: 14px;
            padding: 14px 16px;
            font-size: 15px;
            outline: none;
            background: #fff;
        }

        .filtro-grupo select:focus,
        .filtro-grupo input:focus {
            border-color: #D92E5E;
            box-shadow: 0 0 0 3px rgba(217,46,94,.12);
        }

        .contador-galeria {
            background: #0A132D;
            color: #fff;
            padding: 14px 22px;
            border-radius: 14px;
            font-weight: 800;
            white-space: nowrap;
            text-align: center;
        }

        .categoria-chip {
            display: inline-block;
            background: rgba(255,255,255,.95);
            color: #D92E5E;
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .video-info .categoria-chip {
            background: #eef3f9;
            color: #0A132D;
        }

        .galeria-vacio {
            display: none;
            background: #fff;
            padding: 35px;
            border-radius: 20px;
            text-align: center;
            color: #4A4A4A;
            box-shadow: 0 10px 25px rgba(10,19,45,.08);
        }

        .ver-mas-wrap {
            text-align: center;
            margin-top: 10px;
            margin-bottom: 60px;
        }

        .btn-ver-mas {
            border: none;
            background: #0A132D;
            color: #fff;
            padding: 14px 28px;
            border-radius: 999px;
            font-weight: 800;
            cursor: pointer;
            font-size: 15px;
            box-shadow: 0 12px 25px rgba(10,19,45,.16);
        }

        .btn-ver-mas:hover {
            transform: translateY(-1px);
        }

        @media (max-width: 850px) {
            .galeria-filtros {
                grid-template-columns: 1fr;
                margin-top: 40px;
            }

            .contador-galeria {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<header class="topbar">
    <div class="container nav-container">

    <a href="<?= BASE_URL ?>/index.php" class="brand">
        <img class="brand-img"
             src="<?= BASE_URL ?>/src/img/logo_hospital.png"
             alt="Hospital de Curepto">
    </a>

    <!-- Botón hamburguesa (solo celular) -->
    <button class="menu-toggle"
            id="menuToggle"
            aria-label="Abrir menú">
        ☰
    </button>

   <nav class="menu" id="menuPrincipal">
    <a href="<?= BASE_URL ?>/index.php">Inicio</a>
    <a href="<?= BASE_URL ?>/quienessomos.php">¿Quiénes somos?</a>
    <a href="<?= BASE_URL ?>/index.php#noticias">Noticias</a>
    <a href="<?= BASE_URL ?>/galeria.php">Galería</a>
    <a href="<?= BASE_URL ?>/index.php#contacto">Contacto</a>
    <a href="<?= BASE_URL ?>/login.php"
       class="login-icon"
       aria-label="Panel de Administración">
        👤
    </a>
</nav>
</div>
</header>

<main>

    <section class="galeria-hero">
        <div class="container">
            <span>Hospital de Curepto</span>
            <h1>Galería</h1>
            <p>Registro visual de nuestras actividades, campañas e hitos institucionales.</p>
        </div>
    </section>

    <section class="container">
        <div class="galeria-filtros">
            <div class="filtro-grupo">
                <label>Filtrar por categoría / evento</label>
                <select id="filtroCategoria">
                    <option value="todas">Todas las categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= e(mb_strtolower($cat)); ?>"><?= e($cat); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filtro-grupo">
                <label>Buscar</label>
                <input type="text" id="buscadorGaleria" placeholder="Buscar por título o descripción...">
            </div>

            <div class="contador-galeria">
                <span id="contadorItems">0</span> elementos
            </div>
        </div>
    </section>

    <section class="container galeria-section">
        <div class="section-header">
            <h2>Imágenes destacadas</h2>
        </div>

        <div class="galeria-grid" id="gridFotos">
            <?php foreach ($galeria as $item): ?>
                <?php
                    $imgGaleria = imagen_url($item["imagen"]);
                    $categoria = trim($item["categoria"] ?? "Sin categoría");
                    $textoBusqueda = mb_strtolower(($item["titulo"] ?? "") . " " . ($item["descripcion"] ?? "") . " " . $categoria);
                ?>

                <article class="galeria-card item-filtrable"
                         data-categoria="<?= e(mb_strtolower($categoria)); ?>"
                         data-search="<?= e($textoBusqueda); ?>"
                         onclick="abrirImagen('<?= e($imgGaleria); ?>')">

                    <img src="<?= e($imgGaleria); ?>" alt="<?= e($item["titulo"]); ?>">

                    <div class="galeria-info">
                        <span class="categoria-chip">📁 <?= e($categoria); ?></span>
                        <h3><?= e($item["titulo"]); ?></h3>

                        <?php if (!empty($item["descripcion"])): ?>
                            <p><?= e($item["descripcion"]); ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="container galeria-section">
        <div class="section-header">
            <h2>Videos destacados</h2>
        </div>

        <div class="videos-grid" id="gridVideos">
            <?php foreach ($videos as $video): ?>
                <?php
                    $categoriaVideo = trim($video["categoria"] ?? "Sin categoría");
                    $textoBusquedaVideo = mb_strtolower(($video["titulo"] ?? "") . " " . ($video["descripcion"] ?? "") . " " . $categoriaVideo);
                ?>

                <article class="video-card item-filtrable"
                         data-categoria="<?= e(mb_strtolower($categoriaVideo)); ?>"
                         data-search="<?= e($textoBusquedaVideo); ?>">

                    <a href="https://www.youtube.com/watch?v=<?= e($video["youtube_id"]); ?>" target="_blank">
                        <img src="https://img.youtube.com/vi/<?= e($video["youtube_id"]); ?>/hqdefault.jpg"
                             alt="<?= e($video["titulo"]); ?>">
                    </a>

                    <div class="video-info">
                        <span class="categoria-chip">📁 <?= e($categoriaVideo); ?></span>
                        <h3><?= e($video["titulo"]); ?></h3>
                        <p><?= e($video["descripcion"]); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="container galeria-section">
        <div class="galeria-vacio" id="mensajeVacio">
            <h3>No se encontraron resultados</h3>
            <p>Prueba con otra categoría o cambia el texto de búsqueda.</p>
        </div>
    </section>

    <section class="container ver-mas-wrap">
        <button id="btnVerMas" class="btn-ver-mas" type="button">
            Ver más
        </button>
    </section>

</main>

<footer class="footer">
    <div class="container footer-content">
        <div>
            <h3>Hospital de Curepto</h3>
            <p>Servicio de Salud Maule</p>
        </div>

        <p>© 2026 Hospital de Curepto. Todos los derechos reservados.</p>
    </div>
</footer>

<div id="modalImagen" class="modal-img" onclick="cerrarImagen()">
    <span>&times;</span>
    <img id="imagenGrande" src="" alt="Imagen ampliada">
</div>

<script>
function abrirImagen(src) {
    document.getElementById("modalImagen").style.display = "flex";
    document.getElementById("imagenGrande").src = src;
}

function cerrarImagen() {
    document.getElementById("modalImagen").style.display = "none";
}

const filtroCategoria = document.getElementById("filtroCategoria");
const buscadorGaleria = document.getElementById("buscadorGaleria");
const items = document.querySelectorAll(".item-filtrable");
const contadorItems = document.getElementById("contadorItems");
const mensajeVacio = document.getElementById("mensajeVacio");
const btnVerMas = document.getElementById("btnVerMas");

const porPagina = 12;
let paginaActual = 1;

function filtrarGaleria() {
    const categoria = filtroCategoria.value.toLowerCase();
    const busqueda = buscadorGaleria.value.toLowerCase().trim();

    let filtrados = [];

    items.forEach(item => {
        const itemCategoria = item.dataset.categoria || "";
        const itemSearch = item.dataset.search || "";

        const coincideCategoria = categoria === "todas" || itemCategoria === categoria;
        const coincideBusqueda = busqueda === "" || itemSearch.includes(busqueda);

        item.style.display = "none";

        if (coincideCategoria && coincideBusqueda) {
            filtrados.push(item);
        }
    });

    const total = filtrados.length;
    const fin = paginaActual * porPagina;

    filtrados.slice(0, fin).forEach(item => {
        item.style.display = "";
    });

    contadorItems.textContent = total;
    mensajeVacio.style.display = total === 0 ? "block" : "none";
    btnVerMas.style.display = fin < total ? "inline-flex" : "none";
}

btnVerMas.addEventListener("click", function() {
    paginaActual++;
    filtrarGaleria();
});

filtroCategoria.addEventListener("change", function() {
    paginaActual = 1;
    filtrarGaleria();
});

buscadorGaleria.addEventListener("input", function() {
    paginaActual = 1;
    filtrarGaleria();
});

filtrarGaleria();
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("menuToggle");
    const menu = document.getElementById("menuPrincipal");

    if (!menuToggle || !menu) {
        return;
    }

    function cerrarMenu() {
        menu.classList.remove("menu-open");

        menuToggle.textContent = "☰";
        menuToggle.setAttribute("aria-label", "Abrir menú");
        menuToggle.setAttribute("aria-expanded", "false");
    }

    menuToggle.addEventListener("click", function (e) {

        e.stopPropagation();

        const abierto = menu.classList.toggle("menu-open");

        menuToggle.textContent = abierto ? "✕" : "☰";

        menuToggle.setAttribute(
            "aria-label",
            abierto ? "Cerrar menú" : "Abrir menú"
        );

        menuToggle.setAttribute(
            "aria-expanded",
            abierto ? "true" : "false"
        );
    });

    document.querySelectorAll("#menuPrincipal a").forEach(function (item) {
        item.addEventListener("click", cerrarMenu);
    });

    menu.addEventListener("click", function (e) {
        e.stopPropagation();
    });

    document.addEventListener("click", cerrarMenu);

    window.addEventListener("resize", function () {
        if (window.innerWidth > 768) {
            cerrarMenu();
        }
    });

});
</script>
</body>
</html>