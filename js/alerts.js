// Funkcia Alert zobrazí vlastné upozornenie (modal) s fade-in a fade-out efektmi
function Alert(title, message, type = "info") {
    if (sessionStorage.getItem("alertShown")) return;

    // Vytvorenie wrapper elementu pre upozornenie a priradenie CSS triedy
    const wrapper = document.createElement("div");
    wrapper.className = "custom-alert-wrapper";

    // Nastavenie vnútorného HTML wrappera s prekrytím (overlay) a obsahom upozornenia
    wrapper.innerHTML = `
        <div class="custom-alert-overlay"></div>
        <div class="custom-alert ${type}">
            <div class="alert-header"><strong>${title}</strong></div>
            <p class="alert-message">${message}</p>
            <button class="alert-button">OK</button>
        </div>
    `;

    // Pridanie wrappera do tela dokumentu
    document.body.appendChild(wrapper);

    // Pridanie triedy "show" pre hladké zobrazenie upozornenia a prekrytia s malým oneskorením
    setTimeout(() => {
        wrapper.querySelector(".custom-alert").classList.add("show");
        wrapper.querySelector(".custom-alert-overlay").classList.add("show");
    }, 10);

    // Pridanie udalosti pre tlačidlo OK na zatvorenie upozornenia a následné obnovenie stránky
    wrapper.querySelector(".alert-button").addEventListener("click", () => {
        wrapper.querySelector(".custom-alert").classList.remove("show");
        wrapper.querySelector(".custom-alert-overlay").classList.remove("show");

        // Po uplynutí trvania prechodu (400 ms) sa upozornenie odstráni a stránka sa obnoví
        setTimeout(() => {
            wrapper.remove();
            sessionStorage.setItem("alertShown", "true");
            location.href = location.href;
        }, 400);
    });
}

// Po načítaní stránky (window.onload) odstránime flag, aby sa upozornenie pri ďalšom načítaní opäť zobrazilo
window.onload = function() {
    if (sessionStorage.getItem("alertShown")) {
        sessionStorage.removeItem("alertShown");
    }
};
