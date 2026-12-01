<?php
require_once "auth.php";
require_once "partes.php";

$profesores = [];
$error = "";

try {
    $consulta = $conexion->query(
        "SELECT p.id_profesor, p.nombre, p.correo, p.descripcion,
                GROUP_CONCAT(DISTINCT m.nombre ORDER BY m.nombre SEPARATOR ', ') AS materias
         FROM profesores p
         LEFT JOIN materia_profesor mp ON mp.id_profesor = p.id_profesor
         LEFT JOIN materias m ON m.id_materia = mp.id_materia
         GROUP BY p.id_profesor, p.nombre, p.correo, p.descripcion
         ORDER BY p.nombre"
    );
    $profesores = $consulta->fetchAll();
} catch (PDOException $e) {
    $error = "No pudimos cargar los profesores.";
}

inicio_pagina("Profesores");
banner("Profesores", "Consulta y administra la información de los profesores.");
mostrar_aviso();
?>
        <section class="tarjeta-tabla bloque">
            <div class="tarjeta-cabecera">
                <h2>Profesores registrados</h2>
                <?php if (!$error): ?>
                    <span class="total"><?= count($profesores) ?> <?= count($profesores) === 1 ? "profesor" : "profesores" ?></span>
                <?php endif; ?>
                <?php if (puede_editar()): ?>
                    <a class="bt bt-pri" href="profesor_form.php">+ Nuevo profesor</a>
                <?php endif; ?>
            </div>

            <?php if ($error): ?>
                <p class="vacio"><?= h($error) ?></p>
            <?php elseif (!$profesores): ?>
                <p class="vacio">Aún no hay profesores registrados.</p>
            <?php else: ?>
                <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Profesor</th>
                                <th scope="col">Correo</th>
                                <th scope="col">Materias asignadas</th>
                                <th scope="col">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($profesores as $profesor): ?>
                            <tr>
                                <td><?= h($profesor["nombre"]) ?></td>
                                <td><?= h($profesor["correo"] ?: "—") ?></td>
                                <td><?= h($profesor["materias"] ?: "Sin materias asignadas") ?></td>
                                <td>
                                    <div class="acciones">
                                        <a class="bt bt-sec bt-sm" href="profesor.php?id=<?= (int) $profesor["id_profesor"] ?>">Ver</a>
                                        <?php if (puede_editar()): ?>
                                            <a class="bt bt-sec bt-sm" href="profesor_form.php?id=<?= (int) $profesor["id_profesor"] ?>">Editar</a>
                                            <form method="post" action="profesor_accion.php"
                                                  onsubmit="return confirm('¿Eliminar este profesor? También se borrarán sus asignaciones y calificaciones relacionadas.');">
                                                <input type="hidden" name="csrf" value="<?= h(token()) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $profesor["id_profesor"] ?>">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <button type="submit" class="bt bt-peligro bt-sm">Eliminar</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
<?php fin_pagina(); ?>
