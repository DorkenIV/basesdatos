<?php
require_once "auth.php";

$datosAcademicos = ["materias" => [], "profesores" => [], "error" => ""];
try {
    $datosAcademicos["materias"] = $conexion->query(
        "SELECT id_materia, codigo, nombre, semestre
         FROM materias
         WHERE activo = 1
         ORDER BY semestre, nombre"
    )->fetchAll();

    $datosAcademicos["profesores"] = $conexion->query(
        "SELECT p.id_profesor, p.nombre, p.correo, p.descripcion,
                GROUP_CONCAT(DISTINCT m.nombre ORDER BY m.nombre SEPARATOR ', ') AS materias
         FROM profesores p
         LEFT JOIN materia_profesor mp ON mp.id_profesor = p.id_profesor
         LEFT JOIN materias m ON m.id_materia = mp.id_materia AND m.activo = 1
         GROUP BY p.id_profesor, p.nombre, p.correo, p.descripcion
         ORDER BY p.nombre"
    )->fetchAll();
} catch (PDOException $e) {
    $datosAcademicos["error"] = "No pudimos cargar las materias y profesores.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu principal - Univerxo</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body class="panel">
    <header class="barra">
        <a class="marca-barra" href="index.html">UNIVER<span class="x">X</span>O</a>
        <details class="configuracion">
            <summary>Configuración</summary>
            <div class="configuracion-panel">
                <label class="tema-control" for="tema-switch">
                    <span>Modo oscuro</span>
                    <input class="tema-switch-input" id="tema-switch" type="checkbox" role="switch" data-theme-switch>
                    <span class="tema-switch-visual" aria-hidden="true"></span>
                </label>
                <!-- El selector usa las mismas opciones que index.html y licencias.html. -->
                <label class="tamano-letra-control" for="tamano-letra">
                    Tamaño de letra 
                    <select id="tamano-letra" data-font-size>
                        <option value="14">Pequeño</option>
                        <option value="16">Normal</option>
                        <option value="18">Grande</option>
                        <option value="20">Muy grande</option>
                        <option value="22">Extra grande</option>
                    </select>
                </label>
            </div>
        </details>
        <a class="btn-salir" href="cerrar_sesion.php">Cerrar sesión</a>
    </header>

    <main class="contenido">
        <section class="banner">
            <div>
                <h1>Hola, <?= h($_SESSION["nombre"] ?? "") ?></h1>
                <p>Explora recursos para acompañar tu recorrido universitario.</p>
            </div>
            <div class="insignia mediana" role="img" aria-label="Logo animado de Univerxo">
                <span class="nombre"><span class="l">U</span><span class="l">N</span><span class="l">I</span><span class="l">V</span><span class="l">E</span><span class="l">R</span><span class="l x">X</span><span class="l">O</span></span>
                <span class="orbita o1"><span class="punto"></span></span>
                <span class="orbita o2"><span class="punto"></span></span>
                <span class="orbita o3"><span class="punto"></span></span>
            </div>
        </section>

        <nav class="menu-grid" aria-label="Secciones principales">
            <button type="button" class="menu-card active" data-section="profesores" aria-pressed="true">
                <span class="menu-numero">01</span>
                <span class="menu-titulo">Profesores</span>
                <span class="menu-descripcion">Informacion y horarios de atencion.</span>
            </button>
            <a class="menu-card menu-card-link" href="materias.php">
                <span class="menu-numero">02</span>
                <span class="menu-titulo">Materias</span>
                <span class="menu-descripcion">Consulta, registra, actualiza y archiva materias.</span>
            </a>
            <button type="button" class="menu-card" data-section="tips" aria-pressed="false">
                <span class="menu-numero">03</span>
                <span class="menu-titulo">Tips</span>
                <span class="menu-descripcion">Consejos para organizar tus estudios.</span>
            </button>
            <button type="button" class="menu-card" data-section="semestres" aria-pressed="false">
                <span class="menu-numero">04</span>
                <span class="menu-titulo">Semestres</span>
                <span class="menu-descripcion">Revisa las etapas de tu recorrido.</span>
            </button>
            <a class="menu-card menu-card-link" href="licencias.html">
                <span class="menu-numero">05</span>
                <span class="menu-titulo">Membresías</span>
                <span class="menu-descripcion">Conoce los planes y métodos de pago.</span>
            </a>
        </nav>
        <p class="nota-tabla"><a class="volver" href="inicio.php">Ver usuarios registrados</a></p>

        <section class="tarjeta-tabla" aria-live="polite">
            <div class="tarjeta-cabecera">
                <h2 id="section-title">Profesores</h2>
                <?php if (puede_editar()): ?>
                    <a class="bt bt-pri" href="profesores.php">Gestionar profesores</a>
                <?php endif; ?>
            </div>
            <div id="section-content" class="seccion-contenido">
                <p class="vacio">Cargando materias y profesores...</p>
            </div>
        </section>
    </main>

    <footer class="pie-panel">
        <p>Univerxo &copy; 2026</p>
    </footer>

    <script type="application/json" id="datos-academicos"><?= json_encode($datosAcademicos, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
    <script src="script.js?v=<?= (int) filemtime(__DIR__ . "/script.js") ?>" defer></script>
</body>
</html>
