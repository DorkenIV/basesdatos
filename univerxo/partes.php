<?php
// Piezas de HTML compartidas por las ventanas de materias.

function inicio_pagina(string $titulo): void
{ ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($titulo) ?> - Univerxo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="crud.css">
</head>
<body class="panel">
    <header class="barra">
        <a class="marca-barra" href="dashboard.php">UNIVER<span class="x">X</span>O</a>
        <details class="configuracion">
            <summary>Configuración</summary>
            <div class="configuracion-panel">
                <label class="tema-control" for="tema-switch">
                    <span>Modo oscuro</span>
                    <input class="tema-switch-input" id="tema-switch" type="checkbox" role="switch" data-theme-switch>
                    <span class="tema-switch-visual" aria-hidden="true"></span>
                </label>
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
        <div class="sesion">
            <span>Hola, <strong><?= h($_SESSION["nombre"] ?? "") ?></strong></span>
            <a class="btn-salir" href="dashboard.php">Menú</a>
            <a class="btn-salir" href="cerrar_sesion.php">Cerrar sesión</a>
        </div>
    </header>
    <main class="contenido">
<?php }

function fin_pagina(): void
{ ?>
    </main>
    <footer class="pie-panel"><p>Univerxo &copy; 2026</p></footer>
    <script src="script.js?v=<?= (int) filemtime(__DIR__ . "/script.js") ?>" defer></script>
    <script src="materias.js" defer></script>
</body>
</html>
<?php }

function banner(string $titulo, string $texto): void
{ ?>
        <section class="banner">
            <div>
                <h1><?= h($titulo) ?></h1>
                <p><?= h($texto) ?></p>
            </div>
            <img class="banner-img" src="img/materias.svg" alt="" width="150" height="120">
        </section>
<?php }

function mostrar_aviso(): void
{
    $a = $_SESSION["aviso"] ?? null;
    unset($_SESSION["aviso"]);
    if (!$a) return;
    $clase = $a[0] === "ok" ? "aviso-exito" : "aviso-error";
    echo '<div class="' . $clase . ' visible" role="status">' . h($a[1]) . '</div>';
}

// Ventana de confirmación para archivar, restaurar y eliminar.
function dialogo_confirmacion(): void
{ ?>
    <dialog id="confirmar" class="dialogo dialogo-confirmar" aria-labelledby="confirmar-titulo">
        <form method="post" action="materia_accion.php">
            <div class="dialogo-cabecera"><h2 id="confirmar-titulo">Confirmar</h2></div>
            <p id="confirmar-texto"></p>
            <input type="hidden" name="csrf" value="<?= h(token()) ?>">
            <input type="hidden" name="id" value="">
            <input type="hidden" name="accion" value="">
            <input type="hidden" name="desde" value="lista">
            <div class="dialogo-botones">
                <button type="button" class="bt bt-sec" data-cancelar>Cancelar</button>
                <button type="submit" class="bt bt-pri" id="confirmar-ok">Confirmar</button>
            </div>
        </form>
    </dialog>
<?php }
