<?php
// Archivo común: sesión, conexión, permisos, token CSRF y avisos.
session_start();
require_once __DIR__ . "/conexion.php";

// true  = solo los usuarios con rol "admin" pueden crear, editar, archivar y eliminar.
// false = cualquier usuario con sesión iniciada puede hacerlo.
const SOLO_ADMIN_EDITA = true;

if (!isset($_SESSION["usuario_id"])) {
    header("Location: index.html");
    exit;
}

function h($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, "UTF-8");
}

function puede_editar(): bool
{
    return !SOLO_ADMIN_EDITA || (($_SESSION["rol"] ?? "") === "admin");
}

function exigir_edicion(): void
{
    if (!puede_editar()) {
        http_response_code(403);
        exit("No tienes permiso para realizar esta acción.");
    }
}

function token(): string
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function verificar_token(): void
{
    if (!hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
        http_response_code(400);
        exit("Solicitud no válida. Recarga la página e inténtalo de nuevo.");
    }
}

function aviso(string $tipo, string $mensaje): void
{
    $_SESSION["aviso"] = [$tipo, $mensaje];
}
