<?php
require_once "auth.php";
exigir_edicion();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: profesores.php");
    exit;
}

verificar_token();
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$accion = $_POST["accion"] ?? "";

if (!$id || $accion !== "eliminar") {
    aviso("error", "La solicitud no es válida.");
    header("Location: profesores.php");
    exit;
}

try {
    $consulta = $conexion->prepare("SELECT nombre FROM profesores WHERE id_profesor = :id");
    $consulta->execute([":id" => $id]);
    $nombre = $consulta->fetchColumn();

    if ($nombre === false) {
        aviso("error", "El profesor ya no existe.");
    } else {
        $conexion->prepare("DELETE FROM profesores WHERE id_profesor = :id")->execute([":id" => $id]);
        aviso("ok", "El profesor y sus asignaciones y calificaciones relacionadas se eliminaron.");
    }
} catch (PDOException $e) {
    aviso("error", "No pudimos eliminar el profesor. Inténtalo de nuevo.");
}

header("Location: profesores.php");
exit;
