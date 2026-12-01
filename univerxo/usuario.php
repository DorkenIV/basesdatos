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

$nombreSesion = $_SESSION["nombre"] ?? "";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

$perfil = null;
$asesorias = [];
$totalCalificaciones = 0;
$totalAsesorias = 0;
$error = "";

if ($id) {
    try {
        // Datos del usuario (nunca se consulta la contraseña)
        $consulta = $conexion->prepare(
            "SELECT id_usuario, nombre, correo, rol, activo, fecha_registro
             FROM usuarios
             WHERE id_usuario = :id AND activo = 1
             LIMIT 1"
        );
        $consulta->execute([":id" => $id]);
        $perfil = $consulta->fetch();

        if ($perfil) {
            // Cantidad de calificaciones realizadas
            $consulta = $conexion->prepare(
                "SELECT COUNT(*) FROM calificaciones WHERE id_usuario = :id"
            );
            $consulta->execute([":id" => $id]);
            $totalCalificaciones = (int) $consulta->fetchColumn();

            // Asesorías publicadas
            $consulta = $conexion->prepare(
                "SELECT a.titulo, a.tipo, a.estado, a.fecha, m.nombre AS materia
                 FROM asesorias a
                 INNER JOIN materias m ON m.id_materia = a.id_materia
                 WHERE a.id_usuario = :id
                 ORDER BY a.fecha DESC"
            );
            $consulta->execute([":id" => $id]);
            $asesorias = $consulta->fetchAll();
            $totalAsesorias = count($asesorias);
        }

    } catch (PDOException $e) {
        $error = "No pudimos cargar este perfil.";
    }
}

$roles = ["admin" => "Administrador", "estudiante" => "Estudiante"];
$tipos = ["ofrezco" => "Ofrece asesoría", "busco" => "Busca asesoría"];
$estados = ["abierta" => "Abierta", "cerrada" => "Cerrada"];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $perfil ? h($perfil["nombre"]) . " - Univerxo" : "Perfil - Univerxo" ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body class="panel">

    <header class="barra">
        <a class="marca-barra" href="dashboard.php">UNIVER<span class="x">X</span>O</a>

        <div class="sesion">
            <span>Hola, <strong><?= h($nombreSesion) ?></strong></span>
            <a href="cerrar_sesion.php" class="btn-salir">Cerrar sesión</a>
        </div>
    </header>

    <main class="contenido">

        <a class="volver" href="inicio.php">Volver a usuarios</a>

        <?php if ($error): ?>

            <section class="tarjeta-tabla">
                <p class="vacio"><?= h($error) ?></p>
            </section>

        <?php elseif (!$perfil): ?>

            <section class="tarjeta-tabla">
                <div class="tarjeta-cabecera"><h2>Usuario no encontrado</h2></div>
                <p class="vacio">
                    Este usuario no existe o ya no está activo.
                    Vuelve a la lista para elegir otro.
                </p>
            </section>

        <?php else: ?>

            <section class="perfil">
                <span class="avatar grande av<?= $perfil["id_usuario"] % 3 ?>" aria-hidden="true">
                    <?= h(mb_strtoupper(mb_substr($perfil["nombre"], 0, 1))) ?>
                </span>

                <div>
                    <h1><?= h($perfil["nombre"]) ?></h1>
                    <p class="perfil-correo"><?= h($perfil["correo"]) ?></p>
                    <span class="rol rol-<?= h($perfil["rol"]) ?>">
                        <?= h($roles[$perfil["rol"]] ?? $perfil["rol"]) ?>
                    </span>
                </div>
            </section>

            <section class="tarjeta-tabla bloque">
                <div class="tarjeta-cabecera"><h2>Datos de la cuenta</h2></div>

                <dl class="detalles">
                    <div>
                        <dt>Nombre completo</dt>
                        <dd><?= h($perfil["nombre"]) ?></dd>
                    </div>
                    <div>
                        <dt>Correo</dt>
                        <dd><?= h($perfil["correo"]) ?></dd>
                    </div>
                    <div>
                        <dt>Rol</dt>
                        <dd><?= h($roles[$perfil["rol"]] ?? $perfil["rol"]) ?></dd>
                    </div>
                    <div>
                        <dt>Estado</dt>
                        <dd>Cuenta activa</dd>
                    </div>
                    <div>
                        <dt>Fecha de registro</dt>
                        <dd><?= h((new DateTime($perfil["fecha_registro"]))->format("d/m/Y H:i")) ?></dd>
                    </div>
                    <div>
                        <dt>Código de usuario</dt>
                        <dd><?= (int) $perfil["id_usuario"] ?></dd>
                    </div>
                </dl>
            </section>

            <section class="tarjeta-tabla bloque">
                <div class="tarjeta-cabecera"><h2>Actividad</h2></div>

                <dl class="detalles">
                    <div>
                        <dt>Calificaciones realizadas</dt>
                        <dd><?= $totalCalificaciones ?></dd>
                    </div>
                    <div>
                        <dt>Asesorías publicadas</dt>
                        <dd><?= $totalAsesorias ?></dd>
                    </div>
                </dl>

                <?php if ($asesorias): ?>
                    <div class="tabla-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Asesoría</th>
                                    <th scope="col">Materia</th>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Fecha</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($asesorias as $a): ?>
                                    <tr>
                                        <td><?= h($a["titulo"]) ?></td>
                                        <td><?= h($a["materia"]) ?></td>
                                        <td><?= h($tipos[$a["tipo"]] ?? $a["tipo"]) ?></td>
                                        <td><?= h($estados[$a["estado"]] ?? $a["estado"]) ?></td>
                                        <td><?= h((new DateTime($a["fecha"]))->format("d/m/Y")) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="vacio">Este usuario aún no ha publicado asesorías.</p>
                <?php endif; ?>
            </section>

        <?php endif; ?>

    </main>

    <div class="pie-panel">Univerxo &copy; 2026</div>

    <script src="script.js" defer></script>
</body>
</html>
