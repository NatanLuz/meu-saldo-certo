import Alpine from "alpinejs";

window.Alpine = Alpine;

document.addEventListener("alpine:init", () => {
    Alpine.store("theme", {
        mode: null,

        init() {
            try {
                const stored = localStorage.getItem("theme");
                this.mode = stored === "dark" ? "dark" : "light";

                if (this.mode === "dark") {
                    document.documentElement.classList.add("dark");
                } else {
                    document.documentElement.classList.remove("dark");
                }
            } catch (e) {
                this.mode = "light";
            }
        },

        toggle() {
            try {
                this.mode = this.mode === "dark" ? "light" : "dark";
                if (this.mode === "dark") {
                    document.documentElement.classList.add("dark");
                } else {
                    document.documentElement.classList.remove("dark");
                }
                localStorage.setItem("theme", this.mode);
                window.dispatchEvent(new CustomEvent("theme-changed"));
            } catch (e) {
                this.mode = "light";
            }
        },

        isDark() {
            return this.mode === "dark";
        },
    });
});

Alpine.start();

const printReport = document.querySelector("[data-print-report]");

if (printReport) {
    printReport.addEventListener("click", () => window.print());
    printReport.hidden = false;
}


const dashboardPeriod = document.querySelector("[data-dashboard-period]");

dashboardPeriod?.addEventListener("change", () => {
    const isCustom = dashboardPeriod.value === "custom";
    dashboardPeriod.form.classList.toggle("hidden", !isCustom);
    dashboardPeriod.form.classList.toggle("grid", isCustom);

    if (!isCustom) {
        dashboardPeriod.form.requestSubmit();
    }
});

const financeCanvas = document.querySelector("[data-finance-chart]");

if (financeCanvas) {
    import("./finance-chart.js").then(({ mountFinanceChart }) => mountFinanceChart(financeCanvas));
}

const categoryForm = document.querySelector("[data-category-form]");
if (categoryForm) {
    const type = categoryForm.elements.namedItem("type");
    const categoryName = categoryForm.elements.namedItem("category_name");
    type.addEventListener("change", () => {
        categoryName.setAttribute("list", `category-options-${type.value}`);
    });
}
