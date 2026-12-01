<?php
// Ventana de eliminación / archivado: procesa lo que se confirma en el diálogo.
require_once "auth.php";
exigir_edicion();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: materias.php");
    exit;
}
verificar_token();

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$accion = $_POST["accion"] ?? "";
$destino = "materias.php";

if (!$id || !in_array($accion, ["archivar", "restaurar", "eliminar"], true)) {
    aviso("error", "La solicitud no es válida.");
    header("Location: materias.php");
    exit;
}

try {
    $c = $conexion->prepare("SELECT nombre FROM materias WHERE id_materia = :id");
    $c->execute([":id" => $id]);
    $nombre = $c->fetchColumn();

    if ($nombre === false) {
        aviso("error", "La materia ya no existe.");
    } elseif ($accion === "eliminar") {
        $conexion->prepare("DELETE FROM materias WHERE id_materia = :id")->execute([":id" => $id]);
        aviso("ok", "La materia «$nombre» se eliminó definitivamente.");
    } else {
        $activo = $accion === "restaurar" ? 1 : 0;
        $conexion->prepare("UPDATE materias SET activo = :a WHERE id_materia = :id")
                 ->execute([":a" => $activo, ":id" => $id]);
        aviso("ok", $activo ? "La materia «$nombre» se restauró." : "La materia «$nombre» se archivó.");
        if (($_POST["desde"] ?? "") === "detalle") $destino = "materia.php?id=" . $id;
    }
} catch (PDOException $e) {
    aviso("error", "No pudimos completar la acción. Inténtalo de nuevo.");
}

header("Location: " . $destino);
exit;
