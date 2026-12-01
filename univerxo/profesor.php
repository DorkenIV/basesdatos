<?php
require_once "auth.php";
require_once "partes.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$profesor = null;
$materias = [];
$error = "";

if ($id) {
    try {
        $consulta = $conexion->prepare(
            "SELECT id_profesor, nombre, correo, descripcion
             FROM profesores
             WHERE id_profesor = :id
             LIMIT 1"
        );
        $consulta->execute([":id" => $id]);
        $profesor = $consulta->fetch();

        if ($profesor) {
            $consulta = $conexion->prepare(
                "SELECT m.id_materia, m.nombre, m.codigo, m.semestre, mp.periodo
                 FROM materia_profesor mp
                 INNER JOIN materias m ON m.id_materia = mp.id_materia
                 WHERE mp.id_profesor = :id
                 ORDER BY mp.periodo DESC, m.semestre, m.nombre"
            );
            $consulta->execute([":id" => $id]);
            $materias = $consulta->fetchAll();
        }
    } catch (PDOException $e) {
        $error = "No pudimos cargar este profesor.";
    }
}

inicio_pagina($profesor ? $profesor["nombre"] : "Profesor");
?>
        <a class="volver" href="profesores.php">Volver a profesores</a>
        <?php mostrar_aviso(); ?>

        <?php if ($error): ?>
            <section class="tarjeta-tabla"><p class="vacio"><?= h($error) ?></p></section>
        <?php elseif (!$profesor): ?>
            <section class="tarjeta-tabla">
                <div class="tarjeta-cabecera"><h2>Profesor no encontrado</h2></div>
                <p class="vacio">No existe el profesor indicado.</p>
            </section>
        <?php else: ?>
            <section class="perfil">
                <span class="avatar grande av<?= (int) $profesor["id_profesor"] % 3 ?>" aria-hidden="true">
                    <?= h(mb_strtoupper(mb_substr($profesor["nombre"], 0, 1))) ?>
                </span>
                <div>
                    <h1><?= h($profesor["nombre"]) ?></h1>
                    <p class="perfil-correo"><?= h($profesor["correo"] ?: "Sin correo registrado") ?></p>
                </div>
            </section>

            <section class="tarjeta-tabla bloque">
                <div class="tarjeta-cabecera"><h2>Información del profesor</h2></div>
                <dl class="detalles">
                    <div><dt>Nombre</dt><dd><?= h($profesor["nombre"]) ?></dd></div>
                    <div><dt>Correo</dt><dd><?= h($profesor["correo"] ?: "Sin correo registrado") ?></dd></div>
                    <div><dt>Descripción</dt><dd><?= nl2br(h($profesor["descripcion"] ?: "Sin descripción")) ?></dd></div>
                </dl>
            </section>

            <section class="tarjeta-tabla bloque">
                <div class="tarjeta-cabecera"><h2>Materias asignadas</h2></div>
                <?php if ($materias): ?>
                    <div class="tabla-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Materia</th>
                                    <th scope="col">Código</th>
                                    <th scope="col">Semestre</th>
                                    <th scope="col">Periodo</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($materias as $materia): ?>
                                <tr>
                                    <td><a href="materia.php?id=<?= (int) $materia["id_materia"] ?>"><?= h($materia["nombre"]) ?></a></td>
                                    <td><?= h($materia["codigo"]) ?></td>
                                    <td><?= (int) $materia["semestre"] ?></td>
                                    <td><?= h($materia["periodo"]) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="vacio">Este profesor aún no tiene materias asignadas.</p>
                <?php endif; ?>
            </section>

            <?php if (puede_editar()): ?>
                <div class="acciones acciones-pie">
                    <a class="bt bt-pri" href="profesor_form.php?id=<?= (int) $profesor["id_profesor"] ?>">Editar profesor</a>
                    <form method="post" action="profesor_accion.php"
                          onsubmit="return confirm('¿Eliminar este profesor? También se borrarán sus asignaciones y calificaciones relacionadas.');">
                        <input type="hidden" name="csrf" value="<?= h(token()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $profesor["id_profesor"] ?>">
                        <input type="hidden" name="accion" value="eliminar">
                        <button type="submit" class="bt bt-peligro">Eliminar profesor</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>
<?php fin_pagina(); ?>
