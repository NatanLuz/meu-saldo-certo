import { test, expect } from "@playwright/test";
import { randomUUID } from "node:crypto";

test("CSV preview leaves dashboard, calendar, and history totals unchanged", async ({ page, baseURL, isMobile }) => {
    if (isMobile) {
        await page.setViewportSize({ width: 320, height: 740 });
    }

    const expectNoHorizontalPageScroll = () => expect.poll(() => page.evaluate(() => (
        document.documentElement.scrollWidth <= innerWidth + 1
    ))).toBe(true);

    await page.route("**/*", route => new URL(route.request().url()).origin === baseURL ? route.continue() : route.abort());
    await page.goto("/register");
    await page.locator("#name").fill("Conta fictícia");
    await page.locator("#email").fill(`combined-${randomUUID()}@example.test`);
    const password = randomUUID();
    await page.locator("#password").fill(password);
    await page.locator("#password_confirmation").fill(password);
    await page.getByRole("button", { name: "Cadastrar" }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    async function createExpense(date, category, amount) {
        await page.goto("/transactions");
        await page.locator("#type").selectOption("expense");
        await page.locator("#date").fill(date);
        await page.locator("#category_name").fill(category);
        await page.locator("#amount").fill(amount);
        await page.getByRole("button", { name: "Nova Transação" }).click();
        await expect(page.getByText("Transação criada com sucesso.")).toBeVisible();
    }

    async function expectDashboardBaseline() {
        await page.goto("/dashboard");
        await page.getByLabel("Período", { exact: true }).selectOption("custom");
        await page.getByLabel("Data Inicial").fill("2028-02-01");
        await page.getByLabel("Data Final").fill("2028-02-29");
        await page.getByRole("button", { name: "Aplicar", exact: true }).click();

        const metrics = [
            ["Saldo", "R$ -20,05"],
            ["Total De Receitas", "R$ 0,00"],
            ["Total De Despesas", "R$ 20,05"],
        ];
        for (const [label, value] of metrics) {
            const metric = page.getByText(label, { exact: true }).locator("xpath=following-sibling::p");
            await expect(metric).toHaveText(value);
        }
    }

    await createExpense("2028-02-29", "Educação", "20.05");
    await createExpense("2028-03-01", "Março", "99.99");
    await expectDashboardBaseline();

    const day = page.getByRole("link", { name: "Dia 29: 1 lançamento" });
    const monthlySummary = page.locator('dl[aria-label="Resumo do mês"] dd');

    async function expectCalendarBaseline() {
        await expect(day).toBeVisible();
        await expect(monthlySummary).toHaveText(["R$ 0,00", "R$ 20,05", "R$ -20,05"]);
        await expectNoHorizontalPageScroll();
    }

    await page.goto("/transactions");
    if (isMobile) {
        await page.getByRole("button", { name: "Menu de navegação" }).click();
    }
    await page.getByRole("link", { name: "Calendário", exact: true }).click();
    await page.getByLabel("Ir para um mês").fill("2028-02");
    await page.getByRole("button", { name: "Ver mês", exact: true }).click();
    await expect(page.getByRole("heading", { name: "fevereiro de 2028" })).toBeVisible();
    await expectCalendarBaseline();

    await page.goto("/transactions");
    await page.getByRole("link", { name: "Prévia de importação CSV" }).click();
    await page.getByLabel("Arquivo CSV").setInputFiles({
        name: "ficticio.csv",
        mimeType: "text/csv",
        buffer: Buffer.from([
            "\uFEFFData;Tipo;Categoria;Valor (BRL)",
            "2028-02-29;Despesa;Educação;20,05",
            "2028-02-29;Receita;Bônus;30,15",
            "2028-02-31;Receita;Ajuste inválido;1,00",
        ].join("\r\n")),
    });
    await page.getByRole("button", { name: "Gerar prévia" }).click();
    await expect(page.getByRole("heading", { name: "Resultado da prévia" })).toBeVisible();
    const preview = page.getByRole("region", { name: "Registros do CSV" });
    await expect(preview.getByRole("row", { name: /Educação.*20,05.*[Dd]uplicata/ })).toHaveCount(1);
    await expect(preview.getByRole("row", { name: /Bônus.*30,15/ })).toHaveCount(1);

    await expect(preview.getByRole("row", { name: /Ajuste inválido.*Data inválida/ })).toHaveCount(1);
    await expectNoHorizontalPageScroll();

    await expectDashboardBaseline();
    await page.goto("/calendar?month=2028-02");
    await expectCalendarBaseline();
    await day.click();
    await expect(page.getByRole("article")).toContainText("R$ 20,05");
    await expect(page.getByRole("article")).not.toContainText("R$ 30,15");
    await page.getByRole("link", { name: "Ver lançamentos de 29/02/2028" }).click();
    await expect(page.getByLabel("Data Inicial")).toHaveValue("2028-02-29");
    await expect(page.getByLabel("Data Final")).toHaveValue("2028-02-29");
    await expect(page.locator("tbody tr")).toHaveCount(1);
    await expect(page.getByRole("row", { name: /Educação.*20,05/ })).toHaveCount(1);
    await expect(page.getByRole("row", { name: /Bônus/ })).toHaveCount(0);
    await expectNoHorizontalPageScroll();
});
