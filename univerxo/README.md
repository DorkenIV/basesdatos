# Univerxo (proyecto unificado)

Sitio estático (landing, membresías, temas) + PHP/MySQL (login, usuarios, materias).

## Instalación (XAMPP)
1. Copia esta carpeta a `htdocs/univerxo/`.
2. En phpMyAdmin importa `univerxo.sql` (si ya tenías la base, ejecuta solo `migracion.sql`).
3. Abre `http://localhost/univerxo/index.html`.

## Ventanas
| Requisito | Archivo |
|---|---|
| Login | `index.html` → `validar.php` |
| Consulta general (tabla `materias`) | `materias.php` |
| Consulta por identificación | `materia.php?id=N` |
| Ingreso y actualización de materias | `materia_form.php` |
| Asignación de profesor a materia | `materia_form.php` → `materia_profesor` |
| Confirmación + archivado/eliminación de materias | diálogo en `materias.js` → `materia_accion.php` |
| CRUD de profesores | `profesores.php`, `profesor.php`, `profesor_form.php` y `profesor_accion.php` |
| Validación obligatoria | `required` + `materias.js` + validación en servidor |

## Dónde se guarda la información
- Las materias se guardan en la tabla MySQL `materias`.
- Los profesores se guardan en `profesores` y su asignación a una materia en `materia_profesor`.
- Los tips del dashboard están escritos directamente en `script.js`; actualmente no se guardan en MySQL ni tienen un formulario CRUD.
- El dashboard consulta las tablas de materias y profesores, por eso muestra los registros nuevos después de guardarlos.

## Permisos
Solo el rol `admin` puede crear, editar, archivar y eliminar (`SOLO_ADMIN_EDITA` en `auth.php`).
Para volver admin a tu usuario: `UPDATE usuarios SET rol='admin' WHERE correo='tu@correo.com';`
