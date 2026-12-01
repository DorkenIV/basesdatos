<?php
session_start();

require_once "conexion.php";

// Verificar que el usuario haya iniciado sesión
if (!isset($_SESSION["usuario_id"])) {
    header("Location: index.html");
    exit;
}

function h($texto)
{
    return htmlspecialchars($texto, ENT_QUOTES, "UTF-8");
}

$nombre = $_SESSION["nombre"] ?? "";
$usuarios = [];
$error = "";

try {
    $sql = "SELECT id_usuario, nombre, correo, fecha_registro
            FROM usuarios
            WHERE activo = 1
            ORDER BY fecha_registro DESC, id_usuario DESC";

    $usuarios = $conexion->query($sql)->fetchAll();

} catch (PDOException $e) {
    $error = "No pudimos cargar la lista de usuarios.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - Univerxo</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body class="panel">

    <header class="barra">
        <a class="marca-barra" href="dashboard.php">UNIVER<span class="x">X</span>O</a>

        <div class="sesion">
            <span>Hola, <strong><?= h($nombre) ?></strong></span>
            <a href="cerrar_sesion.php" class="btn-salir">Cerrar sesión</a>
        </div>
    </header>

    <main class="contenido">

        <section class="banner">
            <div>
                <h1>Hola, <?= h($nombre) ?></h1>
                <p>
                    Esta es la comunidad de Univerxo: estudiantes de
                    Ingeniería Informática que se apoyan para avanzar
                    en sus primeros semestres.
                </p>
            </div>

            <div class="insignia mediana" role="img" aria-label="Logo de Univerxo">
                <span class="nombre"><span class="l">U</span><span class="l">N</span><span class="l">I</span><span class="l">V</span><span class="l">E</span><span class="l">R</span><span class="l x">X</span><span class="l">O</span></span>
                <span class="orbita o1"><span class="punto"></span></span>
                <span class="orbita o2"><span class="punto"></span></span>
                <span class="orbita o3"><span class="punto"></span></span>
            </div>
        </section>

        <section class="tarjeta-tabla">
            <div class="tarjeta-cabecera">
                <h2>Usuarios registrados</h2>
                <?php if (!$error): ?>
                    <span class="total">
                        <?= count($usuarios) ?>
                        <?= count($usuarios) === 1 ? "usuario" : "usuarios" ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($error): ?>
                <p class="vacio"><?= h($error) ?></p>

            <?php elseif (!$usuarios): ?>
                <p class="vacio">Aún no hay usuarios registrados.</p>

            <?php else: ?>
                <p class="nota-tabla">Haz clic en un usuario para ver todos sus detalles.</p>

                <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Nombre</th>
                                <th scope="col">Correo</th>
                                <th scope="col">Fecha de registro</th>
                                <th scope="col"><span class="sr-only">Detalle</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $u): ?>
                                <tr class="fila-click" data-href="usuario.php?id=<?= (int) $u["id_usuario"] ?>">
                                    <td>
                                        <div class="persona">
                                            <span class="avatar av<?= $u["id_usuario"] % 3 ?>" aria-hidden="true">
                                                <?= h(mb_strtoupper(mb_substr($u["nombre"], 0, 1))) ?>
                                            </span>
                                            <?= h($u["nombre"]) ?>
                                        </div>
                                    </td>
                                    <td><?= h($u["correo"]) ?></td>
                                    <td><?= h((new DateTime($u["fecha_registro"]))->format("d/m/Y H:i")) ?></td>
                                    <td>
                                        <a class="enlace-ver" href="usuario.php?id=<?= (int) $u["id_usuario"] ?>">
                                            Ver perfil
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

    </main>

    <div class="pie-panel">Univerxo &copy; 2026</div>

    <script>
        // Hacer clic en cualquier parte de la fila abre el perfil
        document.querySelectorAll(".fila-click").forEach(function (fila) {
            fila.addEventListener("click", function (e) {
                if (e.target.closest("a")) return;
                window.location.href = fila.dataset.href;
            });
        });
    </script>

    <script src="script.js" defer></script>
</body>
</html>
