
const themeSwitches = document.querySelectorAll("[data-theme-switch]");
const savedTheme = localStorage.getItem("univerxo-theme");
const isDarkTheme = savedTheme === "dark";

document.documentElement.dataset.theme = isDarkTheme ? "dark" : "light";

themeSwitches.forEach((themeSwitch) => {
    themeSwitch.checked = isDarkTheme;
    themeSwitch.addEventListener("change", () => {
        const theme = themeSwitch.checked ? "dark" : "light";
        document.documentElement.dataset.theme = theme;
        localStorage.setItem("univerxo-theme", theme);
        themeSwitches.forEach((item) => {
            item.checked = theme === "dark";
        });
    });
});

// El tamaño base se guarda por visitante y se aplica a todas las páginas.
// Mantén los tamaños de texto de style.css en rem para que respondan al ajuste.
const fontSizeControls = document.querySelectorAll("[data-font-size]");
const validFontSizes = new Set(["14", "16", "18", "20", "22"]);
const savedFontSize = localStorage.getItem("univerxo-font-size");
const initialFontSize = validFontSizes.has(savedFontSize) ? savedFontSize : "16";

function applyFontSize(size) {
    document.documentElement.style.setProperty("--font-size-base", `${size}px`);
    fontSizeControls.forEach((control) => {
        control.value = size;
    });
}

applyFontSize(initialFontSize);

fontSizeControls.forEach((control) => {
    control.addEventListener("change", () => {
        if (!validFontSizes.has(control.value)) return;
        localStorage.setItem("univerxo-font-size", control.value);
        applyFontSize(control.value);
    });
});

const passwordField = document.querySelector("#clave");
const passwordToggle = document.querySelector("#ver-clave");

if (passwordField && passwordToggle) {
    passwordToggle.addEventListener("click", () => {
        const isHidden = passwordField.type === "password";
        passwordField.type = isHidden ? "text" : "password";
        passwordField.classList.toggle("visible-clave", isHidden);
        passwordToggle.textContent = isHidden ? "Ocultar" : "Mostrar";
        passwordToggle.setAttribute("aria-pressed", String(isHidden));
    });
}

const menuCards = document.querySelectorAll(".menu-card");
const sectionTitle = document.querySelector("#section-title");
const sectionContent = document.querySelector("#section-content");
const academicDataElement = document.querySelector("#datos-academicos");
const academicData = academicDataElement
    ? JSON.parse(academicDataElement.textContent)
    : { materias: [], profesores: [], error: "" };

const semesterButtons = Array.from({ length: 10 }, (_, index) =>
    `<button type="button" class="semestre-boton" data-semester="${index + 1}">Semestre ${index + 1}</button>`
).join("");

function escapeHtml(value) {
    const element = document.createElement("div");
    element.textContent = value == null ? "" : String(value);
    return element.innerHTML;
}

function materiasContent() {
    return semestreContent("Materias disponibles por semestre.");
}

function profesoresContent() {
    const professorRows = academicData.profesores.length
        ? academicData.profesores.map((profesor) => `
            <li class="profesor-fila">
                <div>
                    <strong>${escapeHtml(profesor.nombre)}</strong>
                    ${profesor.correo ? `<span class="dato-meta">${escapeHtml(profesor.correo)}</span>` : ""}
                    ${profesor.materias ? `<span class="dato-meta">Materias: ${escapeHtml(profesor.materias)}</span>` : ""}
                    <a class="enlace-ver" href="profesor.php?id=${encodeURIComponent(profesor.id_profesor)}">Ver perfil</a>
                </div>
            </li>
        `).join("")
        : '<li class="dato-vacio">Sin profesores registrados.</li>';

    return `<ul class="profesores-lista">${professorRows}</ul>`;
}

function semestreContent(intro) {
    return `
        <p>${intro} Selecciona un semestre para consultar sus materias.</p>
        <div class="semestres-grid">${semesterButtons}</div>
        <div id="semester-details" class="semestre-detalle" role="status">
            Elige un semestre para verlo.
        </div>
    `;
}

const sections = {
    profesores: {
        title: "Profesores",
        content: profesoresContent()
    },
    materias: {
        title: "Materias",
        content: materiasContent()
    },
    tips: {
        title: "Tips para estudiar",
        content: "<ul><li>Divide tus tareas grandes en pasos pequeños.</li><li>Estudia en bloques cortos y toma descansos.</li><li>Repasa tus apuntes con regularidad, no solo antes de un examen.</li></ul>"
    },
    semestres: {
        title: "Semestres",
        content: semestreContent("Consulta las materias registradas.")
    }
};

if (sectionTitle && sectionContent) {
    if (academicData.error) {
        sectionContent.innerHTML = `<p class="vacio">${escapeHtml(academicData.error)}</p>`;
    } else {
        sectionContent.innerHTML = sections.profesores.content;
    }

    menuCards.forEach((card) => {
        card.addEventListener("click", () => {
            const section = sections[card.dataset.section];
            if (!section) return;

            menuCards.forEach((item) => {
                const isSelected = item === card;
                item.classList.toggle("active", isSelected);
                item.setAttribute("aria-pressed", String(isSelected));
            });

            sectionTitle.textContent = section.title;
            sectionContent.innerHTML = section.content;
        });
    });

    sectionContent.addEventListener("click", (event) => {
        const button = event.target.closest(".semestre-boton");
        if (!button) return;

        const semestre = Number(button.dataset.semester);
        sectionContent.querySelectorAll(".semestre-boton").forEach((item) => {
            item.classList.toggle("active", item === button);
        });

        const materias = academicData.materias.filter((materia) => Number(materia.semestre) === semestre);
        const detalles = sectionContent.querySelector("#semester-details");
        if (detalles) {
            detalles.innerHTML = materias.length
                ? `<h3>Materias del semestre ${semestre}</h3><div class="materias-semestre-grid">${materias.map((materia) => `
                    <article class="materia-card">
                        <h4><a href="materia.php?id=${encodeURIComponent(materia.id_materia)}">${escapeHtml(materia.nombre)}</a></h4>
                        <span class="dato-meta">Código: ${escapeHtml(materia.codigo)}</span>
                    </article>
                `).join("")}</div>`
                : `<p>Aún no hay materias registradas en el semestre ${semestre}.</p>`;
        }
    });
}
