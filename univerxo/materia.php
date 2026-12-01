<?php
// Ventana 3: consulta de una materia por identificación (ID).
require_once "auth.php";
require_once "partes.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$m = null;
$profesores = [];
$error = "";

if ($id) {
    try {
        $c = $conexion->prepare("SELECT * FROM materias WHERE id_materia = :id LIMIT 1");
        $c->execute([":id" => $id]);
        $m = $c->fetch();

        if ($m) {
            $c = $conexion->prepare(
                "SELECT p.nombre, p.correo, mp.periodo
                 FROM materia_profesor mp
                 INNER JOIN profesores p ON p.id_profesor = mp.id_profesor
                 WHERE mp.id_materia = :id
                 ORDER BY mp.periodo DESC, p.nombre"
            );
            $c->execute([":id" => $id]);
            $profesores = $c->fetchAll();
        }
    } catch (PDOException $e) {
        $error = "No pudimos cargar esta materia.";
    }
}

inicio_pagina($m ? $m["nombre"] : "Materia");
?>
        <a class="volver" href="materias.php">Volver a materias</a>
<?php
mostrar_aviso();

if ($error): ?>
        <section class="tarjeta-tabla"><p class="vacio"><?= h($error) ?></p></section>

<?php elseif (!$m): ?>
        <section class="tarjeta-tabla">
            <div class="tarjeta-cabecera"><h2>Materia no encontrada</h2></div>
            <div class="vacio-img">
                <img src="img/materias.svg" alt="" width="120" height="96">
                <p class="vacio">No existe ninguna materia con el ID <?= $id ? (int) $id : "indicado" ?>. Revisa el número e inténtalo de nuevo.</p>
            </div>
        </section>

<?php else: $archivada = !(int) ($m["activo"] ?? 1); ?>
        <section class="perfil">
            <img class="banner-img" src="img/materias.svg" alt="" width="110" height="88">
            <div>
                <h1><?= h($m["nombre"]) ?></h1>
                <p class="perfil-correo">Código <?= h($m["codigo"]) ?> · Semestre <?= (int) $m["semestre"] ?></p>
                <span class="estado <?= $archivada ? "estado-archivada" : "estado-activa" ?>"><?= $archivada ? "Archivada" : "Activa" ?></span>
            </div>
        </section>

        <section class="tarjeta-tabla bloque">
            <div class="tarjeta-cabecera"><h2>Datos de la materia</h2></div>
            <dl class="detalles">
                <div><dt>ID</dt><dd><?= (int) $m["id_materia"] ?></dd></div>
                <div><dt>Código</dt><dd><?= h($m["codigo"]) ?></dd></div>
                <div><dt>Nombre</dt><dd><?= h($m["nombre"]) ?></dd></div>
                <div><dt>Semestre</dt><dd><?= (int) $m["semestre"] ?></dd></div>
                <div><dt>Prerrequisitos</dt><dd><?= h($m["prerrequisitos"] ?: "Ninguno") ?></dd></div>
                <div><dt>Descripción</dt><dd><?= h($m["descripcion"] ?: "Sin descripción") ?></dd></div>
            </dl>
        </section>

        <section class="tarjeta-tabla bloque">
            <div class="tarjeta-cabecera"><h2>Profesores asignados</h2></div>
            <?php if ($profesores): ?>
                <div class="tabla-scroll">
                    <table>
                        <thead><tr><th scope="col">Profesor</th><th scope="col">Correo</th><th scope="col">Periodo</th></tr></thead>
                        <tbody>
                        <?php foreach ($profesores as $p): ?>
                            <tr><td><?= h($p["nombre"]) ?></td><td><?= h($p["correo"]) ?></td><td><?= h($p["periodo"]) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="vacio">Esta materia aún no tiene profesores asignados.</p>
            <?php endif; ?>
        </section>

        <?php if (puede_editar()): ?>
        <div class="acciones acciones-pie">
            <a class="bt bt-pri" href="materia_form.php?id=<?= (int) $m["id_materia"] ?>">Editar materia</a>
            <button type="button" class="bt bt-sec" data-desde="detalle" data-accion="<?= $archivada ? "restaurar" : "archivar" ?>" data-id="<?= (int) $m["id_materia"] ?>" data-nombre="<?= h($m["nombre"]) ?>"><?= $archivada ? "Restaurar" : "Archivar" ?></button>
            <button type="button" class="bt bt-peligro" data-accion="eliminar" data-id="<?= (int) $m["id_materia"] ?>" data-nombre="<?= h($m["nombre"]) ?>">Eliminar</button>
        </div>
        <?php dialogo_confirmacion(); endif; ?>
<?php endif;
fin_pagina();
