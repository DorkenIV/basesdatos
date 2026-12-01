// Ventana de confirmación (archivar / restaurar / eliminar) y validación de campos obligatorios.

const dialogo = document.querySelector("#confirmar");

if (dialogo) {
    const form = dialogo.querySelector("form");
    const titulo = dialogo.querySelector("#confirmar-titulo");
    const texto = dialogo.querySelector("#confirmar-texto");
    const aceptar = dialogo.querySelector("#confirmar-ok");

    const acciones = {
        archivar: {
            titulo: "Archivar materia",
            boton: "Archivar",
            clase: "bt-pri",
            texto: (n) => `¿Archivar «${n}»? Dejará de aparecer en la lista principal, pero podrás restaurarla cuando quieras.`
        },
        restaurar: {
            titulo: "Restaurar materia",
            boton: "Restaurar",
            clase: "bt-pri",
            texto: (n) => `¿Restaurar «${n}»? Volverá a aparecer en la lista principal.`
        },
        eliminar: {
            titulo: "Eliminar materia",
            boton: "Sí, eliminar",
            clase: "bt-peligro",
            texto: (n) => `¿Eliminar definitivamente «${n}»? Esta acción no se puede deshacer y también borra sus asesorías, calificaciones y profesores asignados. Si solo quieres ocultarla, mejor archívala.`
        }
    };

    document.querySelectorAll("[data-accion]").forEach((boton) => {
        boton.addEventListener("click", () => {
            const a = acciones[boton.dataset.accion];
            if (!a) return;
            form.elements.id.value = boton.dataset.id;
            form.elements.accion.value = boton.dataset.accion;
            form.elements.desde.value = boton.dataset.desde || "lista";
            titulo.textContent = a.titulo;
            texto.textContent = a.texto(boton.dataset.nombre);
            aceptar.textContent = a.boton;
            aceptar.className = `bt ${a.clase}`;
            dialogo.showModal();
        });
    });

    dialogo.querySelector("[data-cancelar]").addEventListener("click", () => dialogo.close());
    dialogo.addEventListener("click", (e) => {
        const r = dialogo.getBoundingClientRect();
        const dentro = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
        if (!dentro) dialogo.close();
    });
}

// Validación de campos obligatorios: también rechaza los que solo tienen espacios.
document.querySelectorAll("form[data-validar]").forEach((formulario) => {
    const campos = formulario.querySelectorAll("input[required], textarea[required], select[required]");

    function mensajeDe(campo) {
        const v = campo.value.trim();
        if (v === "") return "Este campo es obligatorio.";
        if (campo.validity.patternMismatch) return "Usa solo letras, números y guiones.";
        if (campo.validity.rangeUnderflow) return "Ingresa un número mayor o igual a 1.";
        return "";
    }

    function mostrar(campo) {
        campo.setCustomValidity("");
        const mensaje = mensajeDe(campo);
        campo.setCustomValidity(mensaje);
        campo.classList.toggle("invalido", mensaje !== "");
        const caja = formulario.querySelector(`[data-error-de="${campo.id}"]`);
        if (caja) caja.textContent = mensaje;
        return mensaje === "";
    }

    campos.forEach((campo) => {
        campo.addEventListener("blur", () => mostrar(campo));
        campo.addEventListener("input", () => { if (campo.classList.contains("invalido")) mostrar(campo); });
    });

    formulario.addEventListener("submit", (e) => {
        let primero = null;
        campos.forEach((campo) => {
            if (!mostrar(campo) && !primero) primero = campo;
        });
        if (primero) {
            e.preventDefault();
            primero.focus();
            primero.reportValidity();
        }
    });
});
