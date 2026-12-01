const paymentFields = document.querySelector("#payment-fields");

if (paymentFields) {
    const planInputs = document.querySelectorAll('input[name="plan"]');
    const installmentInput = paymentFields.querySelector("#numero-cuotas");
    const totalOutput = document.querySelector("#total-plan");
    const installmentOutput = document.querySelector("#valor-cuota");
    const nameInput = paymentFields.querySelector("#nombre-completo");
    const cardNumberInput = paymentFields.querySelector("#numero-tarjeta");
    const securityCodeInput = paymentFields.querySelector("#codigo-seguridad");
    const expirationMonth = paymentFields.querySelector("#mes-expiracion");
    const expirationYear = paymentFields.querySelector("#anio-expiracion");
    const payButton = paymentFields.querySelector("#pagar-button");
    const cardBrandName = document.querySelector("#nombre-franquicia");
    const cardBrandImageTitle = document.querySelector("#titulo-franquicia");
    const cardBrandImageText = document.querySelector("#texto-franquicia");
    const summaryDialog = document.querySelector("#resumen-compra");
    const currencyFormat = new Intl.NumberFormat("es-CO", {
        style: "currency",
        currency: "COP",
        maximumFractionDigits: 2
    });
    const planNames = {
        sencilla: "Sencilla",
        medium: "Medium",
        express: "Express"
    };
    const cardBrands = {
        "3": { name: "American Express", imageText: "AMEX" },
        "4": { name: "Visa", imageText: "VISA" },
        "5": { name: "Mastercard", imageText: "MASTERCARD" },
        "7": { name: "Diners Club", imageText: "DINERS CLUB" }
    };

    function formatCurrency(amount) {
        return `${currencyFormat.format(amount)} COP`;
    }

    function getSelectedPlan() {
        return document.querySelector('input[name="plan"]:checked');
    }

    function updateTotals() {
        const selectedPlan = getSelectedPlan();
        const total = Number(selectedPlan.dataset.total);
        const installments = Number(installmentInput.value);
        totalOutput.textContent = formatCurrency(total);
        installmentOutput.textContent = installments > 0
            ? formatCurrency(total / installments)
            : "—";
    }

    function updateCardBrand() {
        const digits = cardNumberInput.value.replace(/\D/g, "");
        const brand = cardBrands[digits[0]];
        const brandName = brand ? brand.name : "Franquicia no detectada";

        cardBrandName.textContent = brandName;
        cardBrandImageTitle.textContent = brand
            ? `Franquicia de tarjeta: ${brand.name}`
            : "Franquicia de tarjeta no detectada";
        cardBrandImageText.textContent = brand ? brand.imageText : "TARJETA";
        cardNumberInput.setCustomValidity(
            digits.length === 16 && !brand
                ? "La franquicia de la tarjeta no es reconocida."
                : ""
        );
    }

    function validateExpiration() {
        const month = Number(expirationMonth.value);
        const year = Number(expirationYear.value);
        const currentDate = new Date();
        const isExpired = month && year && (
            year < currentDate.getFullYear() ||
            (year === currentDate.getFullYear() && month < currentDate.getMonth() + 1)
        );
        const message = isExpired ? "La tarjeta está vencida." : "";

        expirationMonth.setCustomValidity(message);
        expirationYear.setCustomValidity(message);
    }

    planInputs.forEach((planInput) => {
        planInput.addEventListener("change", updateTotals);
    });
    installmentInput.addEventListener("input", updateTotals);

    cardNumberInput.addEventListener("input", () => {
        const digits = cardNumberInput.value.replace(/\D/g, "").slice(0, 16);
        cardNumberInput.value = digits.match(/.{1,4}/g)?.join("-") || "";
        updateCardBrand();
    });

    securityCodeInput.addEventListener("input", () => {
        securityCodeInput.value = securityCodeInput.value.replace(/\D/g, "").slice(0, 4);
    });

    nameInput.addEventListener("input", () => {
        nameInput.setCustomValidity(nameInput.value.trim() ? "" : "Ingresa tu nombre completo.");
    });
    expirationMonth.addEventListener("change", validateExpiration);
    expirationYear.addEventListener("change", validateExpiration);

    payButton.addEventListener("click", () => {
        updateCardBrand();
        validateExpiration();
        nameInput.setCustomValidity(nameInput.value.trim() ? "" : "Ingresa tu nombre completo.");

        const fieldsAreValid = Array.from(paymentFields.querySelectorAll("input, select"))
            .every((field) => field.reportValidity());
        if (!fieldsAreValid) return;

        const selectedPlan = getSelectedPlan();
        const total = Number(selectedPlan.dataset.total);
        const installments = Number(installmentInput.value);
        const digits = cardNumberInput.value.replace(/\D/g, "");
        const brand = cardBrands[digits[0]];

        document.querySelector("#resumen-plan").textContent = planNames[selectedPlan.value];
        document.querySelector("#resumen-total").textContent = formatCurrency(total);
        document.querySelector("#resumen-cuotas").textContent = String(installments);
        document.querySelector("#resumen-valor-cuota").textContent =
            formatCurrency(total / installments);
        document.querySelector("#resumen-nombre").textContent = nameInput.value.trim();
        document.querySelector("#resumen-franquicia").textContent = brand.name;
        document.querySelector("#resumen-ultimos-digitos").textContent = digits.slice(-4);
        summaryDialog.showModal();

        cardNumberInput.value = "";
        securityCodeInput.value = "";
        expirationMonth.value = "";
        expirationYear.value = "";
        updateCardBrand();
    });

    document.querySelector("[data-cerrar-resumen]").addEventListener("click", () => {
        summaryDialog.close();
    });

    updateTotals();
    updateCardBrand();
}
