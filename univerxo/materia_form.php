<?php
// Ventanas 7 y 8: ingreso de una materia nueva (sin ?id) y actualización (con ?id=N).
require_once "auth.php";
require_once "partes.php";
exigir_edicion();

$editar = isset($_GET["id"]);
$id = $editar ? filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT) : null;
$materia = ["codigo" => "", "nombre" => "", "semestre" => "", "descripcion" => "", "prerrequisitos" => ""];
$profesorId = "";
$periodo = "";
$profesores = [];
$errores = [];
$errorCarga = "";
$noExiste = false;

try {
    $profesores = $conexion->query(
        "SELECT id_profesor, nombre, correo FROM profesores ORDER BY nombre"
    )->fetchAll();
} catch (PDOException $e) {
    $errorCarga = "No pudimos cargar la lista de profesores.";
}

if ($editar) {
    if (!$id) {
        $noExiste = true;
    } elseif (!$errorCarga) {
        try {
            $c = $conexion->prepare("SELECT * FROM materias WHERE id_materia = :id LIMIT 1");
            $c->execute([":id" => $id]);
            $fila = $c->fetch();
            if ($fila) {
                $materia = $fila;
                $c = $conexion->prepare(
                    "SELECT id_profesor, periodo
                     FROM materia_profesor
                     WHERE id_materia = :id
                     ORDER BY periodo DESC, id_materia_profesor DESC
                     LIMIT 1"
                );
                $c->execute([":id" => $id]);
                $asignacion = $c->fetch();
                if ($asignacion) {
                    $profesorId = (string) $asignacion["id_profesor"];
                    $periodo = $asignacion["periodo"];
                }
            } else {
                $noExiste = true;
            }
        } catch (PDOException $e) {
            $errorCarga = "No pudimos cargar los datos de la materia.";
        }
    }
}

if (!$noExiste && !$errorCarga && $_SERVER["REQUEST_METHOD"] === "POST") {
    verificar_token();

    $materia["codigo"] = strtoupper(trim($_POST["codigo"] ?? ""));
    $materia["nombre"] = trim($_POST["nombre"] ?? "");
    $materia["semestre"] = trim($_POST["semestre"] ?? "");
    $materia["descripcion"] = trim($_POST["descripcion"] ?? "");
    $materia["prerrequisitos"] = trim($_POST["prerrequisitos"] ?? "");
    $profesorId = filter_var($_POST["id_profesor"] ?? null, FILTER_VALIDATE_INT);
    $periodo = trim($_POST["periodo"] ?? "");

    // Validación en el servidor (la del navegador se puede saltar)
    if ($materia["codigo"] === "" || mb_strlen($materia["codigo"]) > 20 || !preg_match('/^[A-Z0-9-]+$/', $materia["codigo"])) {
        $errores[] = "El código es obligatorio (máximo 20 caracteres: letras, números y guiones).";
    }
    if ($materia["nombre"] === "" || mb_strlen($materia["nombre"]) > 120) {
        $errores[] = "El nombre es obligatorio (máximo 120 caracteres).";
    }
    if (!ctype_digit($materia["semestre"]) || (int) $materia["semestre"] < 1 || (int) $materia["semestre"] > 10) {
        $errores[] = "Selecciona un semestre entre 1 y 10.";
    }
    if ($materia["descripcion"] === "") {
        $errores[] = "La descripción es obligatoria.";
    }
    if (mb_strlen($materia["prerrequisitos"]) > 255) {
        $errores[] = "Los prerrequisitos no pueden superar 255 caracteres.";
    }
    if (!$profesorId || !in_array((int) $profesorId, array_map("intval", array_column($profesores, "id_profesor")), true)) {
        $errores[] = "Selecciona un profesor registrado.";
    }
    if ($periodo === "" || mb_strlen($periodo) > 10) {
        $errores[] = "El periodo es obligatorio y no puede superar 10 caracteres.";
    }

    if (!$errores) {
        $datos = [
            ":codigo" => $materia["codigo"],
            ":nombre" => $materia["nombre"],
            ":semestre" => (int) $materia["semestre"],
            ":descripcion" => $materia["descripcion"],
            ":prerreq" => $materia["prerrequisitos"] !== "" ? $materia["prerrequisitos"] : "Ninguno",
        ];
        try {
            $conexion->beginTransaction();
            if ($editar) {
                $datos[":id"] = $id;
                $conexion->prepare(
                    "UPDATE materias SET codigo = :codigo, nombre = :nombre, semestre = :semestre,
                     descripcion = :descripcion, prerrequisitos = :prerreq WHERE id_materia = :id"
                )->execute($datos);
                $idMateria = (int) $id;
            } else {
                $conexion->prepare(
                    "INSERT INTO materias (codigo, nombre, semestre, descripcion, prerrequisitos)
                     VALUES (:codigo, :nombre, :semestre, :descripcion, :prerreq)"
                )->execute($datos);
                $idMateria = (int) $conexion->lastInsertId();
            }

            $consulta = $conexion->prepare(
                "SELECT id_materia_profesor
                 FROM materia_profesor
                 WHERE id_materia = :id_materia
                   AND id_profesor = :id_profesor
                   AND periodo = :periodo
                 LIMIT 1"
            );
            $consulta->execute([
                ":id_materia" => $idMateria,
                ":id_profesor" => $profesorId,
                ":periodo" => $periodo
            ]);
            if (!$consulta->fetchColumn()) {
                $conexion->prepare(
                    "INSERT INTO materia_profesor (id_materia, id_profesor, periodo)
                     VALUES (:id_materia, :id_profesor, :periodo)"
                )->execute([
                    ":id_materia" => $idMateria,
                    ":id_profesor" => $profesorId,
                    ":periodo" => $periodo
                ]);
            }

            $conexion->commit();
            if ($editar) {
                aviso("ok", "La materia se actualizó correctamente.");
                header("Location: materia.php?id=" . $idMateria);
            } else {
                aviso("ok", "La materia se registró correctamente.");
                header("Location: materia.php?id=" . $idMateria);
            }
            exit;
        } catch (PDOException $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            $errores[] = $e->getCode() === "23000"
                ? "Ya existe una materia con el código " . $materia["codigo"] . "."
                : "No pudimos guardar la materia. Inténtalo de nuevo más tarde.";
        }
    }
}

$titulo = $editar ? "Actualizar materia" : "Ingresar materia";
inicio_pagina($titulo);
?>
        <a class="volver" href="<?= $editar && $id ? "materia.php?id=" . (int) $id : "materias.php" ?>">Volver</a>

<?php if ($errorCarga || $noExiste): ?>
        <section class="tarjeta-tabla">
            <div class="tarjeta-cabecera"><h2><?= $noExiste ? "Materia no encontrada" : "No se pudo cargar" ?></h2></div>
            <p class="vacio"><?= h($errorCarga ?: "No existe la materia que intentas actualizar.") ?></p>
        </section>
<?php else: ?>
        <section class="tarjeta-tabla">
            <div class="tarjeta-cabecera">
                <h2><?= h($titulo) ?></h2>
                <span class="total">Los campos con * son obligatorios</span>
            </div>

            <form class="form-materia" method="post" data-validar novalidate
                  action="materia_form.php<?= $editar ? "?id=" . (int) $id : "" ?>">
                <?php if ($errores): ?>
                    <div class="aviso-error visible" role="alert">
                        <ul><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <input type="hidden" name="csrf" value="<?= h(token()) ?>">

                <div class="form-grid">
                    <div class="campo-f">
                        <label for="id-profesor">Profesor *</label>
                        <select id="id-profesor" name="id_profesor" required <?= !$profesores ? "disabled" : "" ?>>
                            <option value="">Selecciona un profesor</option>
                            <?php foreach ($profesores as $profesor): ?>
                                <option value="<?= (int) $profesor["id_profesor"] ?>" <?= (string) $profesorId === (string) $profesor["id_profesor"] ? "selected" : "" ?>>
                                    <?= h($profesor["nombre"]) ?><?= $profesor["correo"] ? " — " . h($profesor["correo"]) : "" ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="msg-error" data-error-de="id-profesor"></small>
                        <a href="profesor_form.php">Registrar un profesor</a>
                    </div>
                    <div class="campo-f">
                        <label for="periodo">Periodo de asignación *</label>
                        <input id="periodo" name="periodo" type="text" maxlength="10" required
                               placeholder="Ej. 2026-2" value="<?= h($periodo) ?>" <?= !$profesores ? "disabled" : "" ?>>
                        <small class="msg-error" data-error-de="periodo"></small>
                    </div>
                    <div class="campo-f">
                        <label for="codigo">Código *</label>
                        <input id="codigo" name="codigo" type="text" maxlength="20" required <?= !$profesores ? "disabled" : "" ?>
                               pattern="[A-Za-z0-9\-]+" placeholder="Ej. MAT101" value="<?= h($materia["codigo"]) ?>">
                        <small class="msg-error" data-error-de="codigo"></small>
                    </div>
                    <div class="campo-f">
                        <label for="semestre-f">Semestre *</label>
                        <select id="semestre-f" name="semestre" required <?= !$profesores ? "disabled" : "" ?>>
                            <option value="">Selecciona un semestre</option>
                            <?php for ($i = 1; $i <= 10; $i++): ?>
                                <option value="<?= $i ?>" <?= (string) $materia["semestre"] === (string) $i ? "selected" : "" ?>>Semestre <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                        <small class="msg-error" data-error-de="semestre-f"></small>
                    </div>
                    <div class="campo-f campo-ancho">
                        <label for="nombre">Nombre de la materia *</label>
                        <input id="nombre" name="nombre" type="text" maxlength="120" required <?= !$profesores ? "disabled" : "" ?>
                               placeholder="Ej. Cálculo diferencial" value="<?= h($materia["nombre"]) ?>">
                        <small class="msg-error" data-error-de="nombre"></small>
                    </div>
                    <div class="campo-f campo-ancho">
                        <label for="descripcion">Descripción *</label>
                        <textarea id="descripcion" name="descripcion" rows="4" maxlength="2000" required <?= !$profesores ? "disabled" : "" ?>
                                  placeholder="¿Qué se estudia en esta materia?"><?= h($materia["descripcion"]) ?></textarea>
                        <small class="msg-error" data-error-de="descripcion"></small>
                    </div>
                    <div class="campo-f campo-ancho">
                        <label for="prerrequisitos">Prerrequisitos</label>
                        <input id="prerrequisitos" name="prerrequisitos" type="text" maxlength="255" <?= !$profesores ? "disabled" : "" ?>
                               placeholder="Si lo dejas vacío se guarda «Ninguno»" value="<?= h($materia["prerrequisitos"]) ?>">
                    </div>
                </div>

                <div class="acciones acciones-pie">
                    <button type="submit" class="bt bt-pri" <?= !$profesores ? "disabled" : "" ?>><?= $editar ? "Guardar cambios" : "Registrar materia" ?></button>
                    <a class="bt bt-sec" href="materias.php">Cancelar</a>
                </div>
                <?php if (!$profesores): ?>
                    <p class="aviso-error visible" role="alert">
                        Primero debes <a href="profesor_form.php">registrar un profesor</a> para poder guardar la materia.
                    </p>
                <?php endif; ?>
            </form>
        </section>
<?php endif;
fin_pagina();
