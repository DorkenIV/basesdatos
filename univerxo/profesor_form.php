<?php
require_once "auth.php";
require_once "partes.php";
exigir_edicion();

$editar = isset($_GET["id"]);
$id = $editar ? filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT) : null;
$profesor = ["nombre" => "", "correo" => "", "descripcion" => ""];
$errores = [];
$errorCarga = "";
$noExiste = false;

if ($editar) {
    if (!$id) {
        $noExiste = true;
    } else {
        try {
            $consulta = $conexion->prepare(
                "SELECT nombre, correo, descripcion
                 FROM profesores
                 WHERE id_profesor = :id
                 LIMIT 1"
            );
            $consulta->execute([":id" => $id]);
            $fila = $consulta->fetch();
            if ($fila) {
                $profesor = $fila;
            } else {
                $noExiste = true;
            }
        } catch (PDOException $e) {
            $errorCarga = "No pudimos cargar los datos del profesor.";
        }
    }
}

if (!$noExiste && !$errorCarga && $_SERVER["REQUEST_METHOD"] === "POST") {
    verificar_token();
    $profesor["nombre"] = trim($_POST["nombre"] ?? "");
    $profesor["correo"] = trim($_POST["correo"] ?? "");
    $profesor["descripcion"] = trim($_POST["descripcion"] ?? "");

    if ($profesor["nombre"] === "" || mb_strlen($profesor["nombre"]) > 100) {
        $errores[] = "El nombre es obligatorio y no puede superar 100 caracteres.";
    }
    if ($profesor["correo"] !== "" &&
        (!filter_var($profesor["correo"], FILTER_VALIDATE_EMAIL) || mb_strlen($profesor["correo"]) > 120)) {
        $errores[] = "Escribe un correo válido de máximo 120 caracteres.";
    }
    if (mb_strlen($profesor["descripcion"]) > 2000) {
        $errores[] = "La descripción no puede superar 2000 caracteres.";
    }

    if (!$errores) {
        try {
            if ($editar) {
                $conexion->prepare(
                    "UPDATE profesores
                     SET nombre = :nombre, correo = :correo, descripcion = :descripcion
                     WHERE id_profesor = :id"
                )->execute([
                    ":nombre" => $profesor["nombre"],
                    ":correo" => $profesor["correo"] !== "" ? $profesor["correo"] : null,
                    ":descripcion" => $profesor["descripcion"] !== "" ? $profesor["descripcion"] : null,
                    ":id" => $id
                ]);
                aviso("ok", "El profesor se actualizó correctamente.");
                header("Location: profesor.php?id=" . $id);
            } else {
                $conexion->prepare(
                    "INSERT INTO profesores (nombre, correo, descripcion)
                     VALUES (:nombre, :correo, :descripcion)"
                )->execute([
                    ":nombre" => $profesor["nombre"],
                    ":correo" => $profesor["correo"] !== "" ? $profesor["correo"] : null,
                    ":descripcion" => $profesor["descripcion"] !== "" ? $profesor["descripcion"] : null
                ]);
                $idNuevo = (int) $conexion->lastInsertId();
                aviso("ok", "El profesor se registró correctamente.");
                header("Location: profesor.php?id=" . $idNuevo);
            }
            exit;
        } catch (PDOException $e) {
            $errores[] = $e->getCode() === "23000"
                ? "Ya existe un profesor con ese correo."
                : "No pudimos guardar el profesor. Inténtalo de nuevo más tarde.";
        }
    }
}

$titulo = $editar ? "Actualizar profesor" : "Registrar profesor";
inicio_pagina($titulo);
?>
        <a class="volver" href="<?= $editar && $id ? "profesor.php?id=" . (int) $id : "profesores.php" ?>">Volver</a>

        <?php if ($errorCarga || $noExiste): ?>
            <section class="tarjeta-tabla">
                <div class="tarjeta-cabecera"><h2><?= $noExiste ? "Profesor no encontrado" : "No se pudo cargar" ?></h2></div>
                <p class="vacio"><?= h($errorCarga ?: "No existe el profesor que intentas actualizar.") ?></p>
            </section>
        <?php else: ?>
            <section class="tarjeta-tabla">
                <div class="tarjeta-cabecera">
                    <h2><?= h($titulo) ?></h2>
                    <span class="total">Nombre obligatorio; correo y descripción opcionales</span>
                </div>

                <form class="form-materia" method="post" data-validar novalidate
                      action="profesor_form.php<?= $editar ? "?id=" . (int) $id : "" ?>">
                    <?php if ($errores): ?>
                        <div class="aviso-error visible" role="alert">
                            <ul><?php foreach ($errores as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul>
                        </div>
                    <?php endif; ?>

                    <input type="hidden" name="csrf" value="<?= h(token()) ?>">

                    <div class="form-grid">
                        <div class="campo-f campo-ancho">
                            <label for="nombre">Nombre completo *</label>
                            <input id="nombre" name="nombre" type="text" maxlength="100" required
                                   value="<?= h($profesor["nombre"]) ?>">
                            <small class="msg-error" data-error-de="nombre"></small>
                        </div>
                        <div class="campo-f campo-ancho">
                            <label for="correo">Correo</label>
                            <input id="correo" name="correo" type="email" maxlength="120"
                                   value="<?= h($profesor["correo"]) ?>">
                        </div>
                        <div class="campo-f campo-ancho">
                            <label for="descripcion">Descripción</label>
                            <textarea id="descripcion" name="descripcion" rows="5" maxlength="2000"><?= h($profesor["descripcion"]) ?></textarea>
                        </div>
                    </div>

                    <div class="acciones acciones-pie">
                        <button type="submit" class="bt bt-pri"><?= $editar ? "Guardar cambios" : "Registrar profesor" ?></button>
                        <a class="bt bt-sec" href="profesores.php">Cancelar</a>
                    </div>
                </form>
            </section>
        <?php endif; ?>
<?php fin_pagina(); ?>
