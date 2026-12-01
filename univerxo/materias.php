<?php
// Ventanas 2 y 3: consulta general de la tabla principal (materias) y acceso a la consulta por ID.
require_once "auth.php";
require_once "partes.php";

$q = trim($_GET["q"] ?? "");
$sem = filter_input(INPUT_GET, "semestre", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 10]]);
$ver = in_array($_GET["ver"] ?? "", ["archivadas", "todas"], true) ? $_GET["ver"] : "activas";
$materias = [];
$error = "";

try {
    $sql = "SELECT id_materia, codigo, nombre, semestre, prerrequisitos, activo FROM materias WHERE 1=1";
    $p = [];
    if ($q !== "") {
        $sql .= " AND (nombre LIKE :q1 OR codigo LIKE :q2)";
        $p[":q1"] = $p[":q2"] = "%" . $q . "%";
    }
    if ($sem) {
        $sql .= " AND semestre = :sem";
        $p[":sem"] = $sem;
    }
    if ($ver === "activas") $sql .= " AND activo = 1";
    if ($ver === "archivadas") $sql .= " AND activo = 0";
    $sql .= " ORDER BY semestre, nombre";

    $c = $conexion->prepare($sql);
    $c->execute($p);
    $materias = $c->fetchAll();
} catch (PDOException $e) {
    $error = "No pudimos cargar las materias. Verifica que la columna «activo» exista (ejecuta migracion.sql).";
}

inicio_pagina("Materias");
banner("Materias", "Consulta, registra, actualiza y archiva las materias de Ingeniería Informática.");
mostrar_aviso();
?>
        <section class="tarjeta-tabla bloque">
            <div class="tarjeta-cabecera"><h2>Consulta por identificación</h2></div>
            <form class="fila-form" action="materia.php" method="get" data-validar>
                <div class="campo-f">
                    <label for="buscar-id">ID de la materia</label>
                    <input id="buscar-id" name="id" type="number" min="1" step="1" placeholder="Ej. 4" required>
                </div>
                <button type="submit" class="bt bt-pri">Consultar</button>
            </form>
        </section>

        <section class="tarjeta-tabla bloque">
            <div class="tarjeta-cabecera">
                <h2>Todas las materias</h2>
                <?php if (!$error): ?>
                    <span class="total"><?= count($materias) ?> <?= count($materias) === 1 ? "materia" : "materias" ?></span>
                <?php endif; ?>
                <?php if (puede_editar()): ?>
                    <a class="bt bt-sec" href="profesores.php">Gestionar profesores</a>
                    <a class="bt bt-pri" href="materia_form.php">+ Nueva materia</a>
                <?php endif; ?>
            </div>

            <form class="fila-form filtros" method="get" action="materias.php">
                <div class="campo-f">
                    <label for="q">Buscar por nombre o código</label>
                    <input id="q" name="q" type="search" maxlength="120" value="<?= h($q) ?>" placeholder="Ej. Cálculo o MAT101">
                </div>
                <div class="campo-f">
                    <label for="semestre">Semestre</label>
                    <select id="semestre" name="semestre">
                        <option value="">Todos</option>
                        <?php for ($i = 1; $i <= 10; $i++): ?>
                            <option value="<?= $i ?>" <?= $sem === $i ? "selected" : "" ?>>Semestre <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="campo-f">
                    <label for="ver">Mostrar</label>
                    <select id="ver" name="ver">
                        <option value="activas" <?= $ver === "activas" ? "selected" : "" ?>>Activas</option>
                        <option value="archivadas" <?= $ver === "archivadas" ? "selected" : "" ?>>Archivadas</option>
                        <option value="todas" <?= $ver === "todas" ? "selected" : "" ?>>Todas</option>
                    </select>
                </div>
                <button type="submit" class="bt bt-sec">Filtrar</button>
            </form>

            <?php if ($error): ?>
                <p class="vacio"><?= h($error) ?></p>
            <?php elseif (!$materias): ?>
                <div class="vacio-img">
                    <img src="img/materias.svg" alt="" width="120" height="96">
                    <p class="vacio">No hay materias que coincidan con la búsqueda.</p>
                </div>
            <?php else: ?>
                <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Código</th>
                                <th scope="col">Materia</th>
                                <th scope="col">Semestre</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($materias as $m): $archivada = !(int) $m["activo"]; ?>
                            <tr>
                                <td><?= (int) $m["id_materia"] ?></td>
                                <td><?= h($m["codigo"]) ?></td>
                                <td><?= h($m["nombre"]) ?></td>
                                <td><span class="sem-chip"><?= (int) $m["semestre"] ?></span></td>
                                <td><span class="estado <?= $archivada ? "estado-archivada" : "estado-activa" ?>"><?= $archivada ? "Archivada" : "Activa" ?></span></td>
                                <td>
                                    <div class="acciones">
                                        <a class="bt bt-sec bt-sm" href="materia.php?id=<?= (int) $m["id_materia"] ?>">Ver</a>
                                        <?php if (puede_editar()): ?>
                                            <a class="bt bt-sec bt-sm" href="materia_form.php?id=<?= (int) $m["id_materia"] ?>">Editar</a>
                                            <button type="button" class="bt bt-sec bt-sm" data-accion="<?= $archivada ? "restaurar" : "archivar" ?>" data-id="<?= (int) $m["id_materia"] ?>" data-nombre="<?= h($m["nombre"]) ?>"><?= $archivada ? "Restaurar" : "Archivar" ?></button>
                                            <button type="button" class="bt bt-peligro bt-sm" data-accion="eliminar" data-id="<?= (int) $m["id_materia"] ?>" data-nombre="<?= h($m["nombre"]) ?>">Eliminar</button>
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
<?php
if (puede_editar()) dialogo_confirmacion();
fin_pagina();
