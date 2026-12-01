<?php
session_start();

require_once "conexion.php";

// Si ya inició sesión, no necesita registrarse
if (isset($_SESSION["usuario_id"])) {
    header("Location: dashboard.php");
    exit;
}

function h($texto)
{
    return htmlspecialchars($texto, ENT_QUOTES, "UTF-8");
}

$errores = [];
$nombre = "";
$correo = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $clave = $_POST["clave"] ?? "";
    $confirmar = $_POST["confirmar"] ?? "";

    // Validaciones
    if ($nombre === "" || mb_strlen($nombre) > 100) {
        $errores[] = "Escribe tu nombre (máximo 100 caracteres).";
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 120) {
        $errores[] = "Escribe un correo válido.";
    }

    if (strlen($clave) < 8) {
        $errores[] = "La contraseña debe tener al menos 8 caracteres.";
    } elseif (strlen($clave) > 72) {
        $errores[] = "La contraseña no puede superar los 72 caracteres.";
    }

    if ($clave !== $confirmar) {
        $errores[] = "Las contraseñas no coinciden.";
    }

    // Guardar el nuevo usuario
    if (!$errores) {
        try {
            $sql = "INSERT INTO usuarios (nombre, correo, contrasena, rol)
                    VALUES (:nombre, :correo, :contrasena, 'estudiante')";

            $consulta = $conexion->prepare($sql);
            $consulta->execute([
                ":nombre" => $nombre,
                ":correo" => $correo,
                ":contrasena" => password_hash($clave, PASSWORD_DEFAULT)
            ]);

            header("Location: index.html?registro=1");
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() === "23000") {
                $errores[] = "Ya existe una cuenta con ese correo. Inicia sesión o usa otro correo.";
            } else {
                $errores[] = "No pudimos crear tu cuenta. Inténtalo de nuevo más tarde.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta - Univerxo</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>

<main class="pagina">

    <section class="marca" aria-label="Presentación de Univerxo">
        <div class="insignia" role="img" aria-label="Logo de Univerxo">
            <span class="nombre"><span class="l">U</span><span class="l">N</span><span class="l">I</span><span class="l">V</span><span class="l">E</span><span class="l">R</span><span class="l x">X</span><span class="l">O</span></span>
            <span class="orbita o1"><span class="punto"></span></span>
            <span class="orbita o2"><span class="punto"></span></span>
            <span class="orbita o3"><span class="punto"></span></span>
        </div>

        <div class="texto">
            <h1><span class="pal">Empieza</span> <span class="pal">con</span> <span class="pal">buen</span> <span class="pal">pie.</span></h1>
            <p class="lema">
                Crea tu cuenta para consultar materias y profesores
                de Ingeniería Informática y pedir u ofrecer asesorías
                a otros estudiantes.
            </p>
        </div>

        <ul class="beneficios">
            <li>Consulta qué esperar de cada materia y de cada profesor.</li>
            <li>Pregunta, responde y comparte lo que has aprendido.</li>
            <li>Avanza acompañado y con la información que necesitas.</li>
        </ul>
    </section>

    <section class="acceso">
        <div class="formulario">

            <h2>Crea tu cuenta</h2>
            <p class="ayuda">Completa tus datos para unirte a Univerxo.</p>

            <?php if ($errores): ?>
                <div class="aviso-error visible" role="alert">
                    <ul>
                        <?php foreach ($errores as $error): ?>
                            <li><?= h($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="registro.php" method="POST">

                <label for="nombre">Nombre completo</label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    placeholder="Escribe tu nombre"
                    autocomplete="name"
                    maxlength="100"
                    value="<?= h($nombre) ?>"
                    required
                >

                <label for="correo">Correo</label>
                <input
                    type="email"
                    id="correo"
                    name="correo"
                    placeholder="Escribe tu correo"
                    autocomplete="email"
                    maxlength="120"
                    value="<?= h($correo) ?>"
                    required
                >

                <label for="clave">Contraseña</label>
                <div class="campo">
                    <input
                        type="password"
                        id="clave"
                        name="clave"
                        placeholder="Crea una contraseña"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                    <button type="button" class="ver-clave" data-objetivo="clave"
                            aria-controls="clave" aria-pressed="false">Mostrar</button>
                </div>
                <p class="nota">Usa al menos 8 caracteres.</p>

                <label for="confirmar">Confirmar contraseña</label>
                <div class="campo">
                    <input
                        type="password"
                        id="confirmar"
                        name="confirmar"
                        placeholder="Repite tu contraseña"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                    <button type="button" class="ver-clave" data-objetivo="confirmar"
                            aria-controls="confirmar" aria-pressed="false">Mostrar</button>
                </div>

                <button type="submit" class="boton-ingresar">Crear cuenta</button>

            </form>

            <p class="registro">
                ¿Ya tienes cuenta?
                <a href="index.html">Inicia sesión</a>
            </p>

            <div class="pie">Univerxo &copy; 2026</div>

        </div>
    </section>

</main>

<script>
    // Mostrar u ocultar contraseñas
    document.querySelectorAll(".ver-clave").forEach(function (boton) {
        boton.addEventListener("click", function () {
            const campo = document.getElementById(boton.dataset.objetivo);
            const oculta = campo.type === "password";
            campo.type = oculta ? "text" : "password";
            campo.classList.toggle("visible-clave", oculta);
            boton.textContent = oculta ? "Ocultar" : "Mostrar";
            boton.setAttribute("aria-pressed", oculta ? "true" : "false");
        });
    });
</script>

    <script src="script.js" defer></script>
</body>
</html>
