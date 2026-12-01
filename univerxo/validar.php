<?php
session_start();

require_once "conexion.php";

$respuestaJson = strpos($_SERVER["HTTP_ACCEPT"] ?? "", "application/json") !== false;

function responder_login(bool $respuestaJson, ?string $error = null, string $destino = "index.html"): void
{
    if ($respuestaJson) {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(
            $error === null
                ? ["ok" => true, "redirect" => $destino]
                : ["ok" => false, "error" => $error]
        );
        exit;
    }

    if ($error !== null) {
        header("Location: index.html?error=" . rawurlencode($error));
    } else {
        header("Location: " . $destino);
    }
    exit;
}

// Verificar que el formulario fue enviado
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responder_login($respuestaJson, "campos");
}

// Obtener los datos del formulario
$correo = trim($_POST["correo"] ?? "");
$clave = $_POST["clave"] ?? "";

// Validar que los campos no estén vacíos
if ($correo === "" || $clave === "") {
    responder_login($respuestaJson, "campos");
}

try {
    // Buscar primero al usuario por correo, sin mezclar "no existe" con "contraseña incorrecta".
    $sql = "SELECT id_usuario, nombre, correo, contrasena, rol, activo
            FROM usuarios
            WHERE correo = :correo
            LIMIT 1";

    $consulta = $conexion->prepare($sql);
    $consulta->execute([":correo" => $correo]);
    $datos = $consulta->fetch();

    if (!$datos) {
        responder_login($respuestaJson, "usuario");
    }

    if ((int) ($datos["activo"] ?? 1) !== 1) {
        responder_login($respuestaJson, "inactivo");
    }

    // Verificar la contraseña solo cuando el correo sí existe.
    if (password_verify($clave, $datos["contrasena"])) {

        session_regenerate_id(true);

        $_SESSION["usuario_id"] = $datos["id_usuario"];
        $_SESSION["nombre"] = $datos["nombre"];
        $_SESSION["correo"] = $datos["correo"];
        $_SESSION["rol"] = $datos["rol"];

        responder_login($respuestaJson, null, "dashboard.php");

    } else {
        responder_login($respuestaJson, "clave");
    }

} catch (PDOException $e) {
    if ($respuestaJson) {
        http_response_code(500);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["ok" => false, "error" => "servidor"]);
        exit;
    }

    http_response_code(500);
    exit("Ocurrió un error al validar el inicio de sesión.");
}
?>
