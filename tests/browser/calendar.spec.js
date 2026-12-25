import { expect, test } from "@playwright/test";

test("opens the monthly calendar and navigates to a single day's transactions", async ({ page, baseURL, isMobile }, info) => {
    if (isMobile) {
        await page.setViewportSize({ width: 320, height: 740 });
    }
    await page.route("**/*", route => new URL(route.request().url()).origin === baseURL ? route.continue() : route.abort());
    await page.goto("/register");
    await page.getByLabel("Nome", { exact: true }).fill("Conta do calendário");
    await page.locator("#email").fill(`calendar-${info.project.name}-${Date.now()}@example.test`);
    await page.locator("#password").fill("Disposable-browser-test!");
    await page.locator("#password_confirmation").fill("Disposable-browser-test!");
    await page.getByRole("button", { name: "Cadastrar" }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    await page.goto("/transactions");
    await page.locator("#type").selectOption("expense");
    await page.locator("#date").fill("2028-02-29");
    await page.locator("#category_name").fill("Educação");
    await page.locator("#amount").fill("20.05");
    await page.getByRole("button", { name: "Nova Transação" }).click();
    await expect(page.getByText("Transação criada com sucesso.")).toBeVisible();
    await page.waitForLoadState("load");

    if (isMobile) {
        await page.getByRole("button", { name: "Menu de navegação" }).click();
    }
    await page.getByRole("link", { name: "Calendário", exact: true }).click();
    await expect(page.getByRole("heading", { name: "Calendário financeiro" })).toBeVisible();
    await page.getByLabel("Ir para um mês").fill("2028-02");
    await page.getByRole("button", { name: "Ver mês", exact: true }).click();
    await expect(page.getByRole("heading", { name: "fevereiro de 2028" })).toBeVisible();
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);

    await page.getByRole("link", { name: "Ver gráfico deste mês" }).click();
    const dashboard = new URL(page.url());
    expect(dashboard.pathname).toBe("/dashboard");
    expect(dashboard.hash).toBe("#financeChart");
    expect(dashboard.searchParams.get("period")).toBe("custom");
    expect(dashboard.searchParams.get("start_date")).toBe("2028-02-01");
    expect(dashboard.searchParams.get("end_date")).toBe("2028-02-29");
    await expect(page.getByRole("img", { name: "Gráfico de receitas e despesas" })).toBeVisible();
    await expect(page.getByText("Total De Despesas", { exact: true }).locator("xpath=following-sibling::p")).toHaveText("R$ 20,05");
    await page.goBack();
    await expect(page.getByRole("heading", { name: "fevereiro de 2028" })).toBeVisible();

    await page.getByRole("link", { name: "Próximo mês" }).click();
    await expect(page.getByText("Nenhum lançamento neste mês.")).toBeVisible();
    await page.getByRole("link", { name: "Mês anterior" }).click();
    await page.getByRole("link", { name: "Dia 29: 1 lançamento" }).click();
    await expect(page).toHaveURL(/#dia-2028-02-29$/);
    await expect(page.getByRole("article")).toContainText("R$ 20,05");
    await page.getByRole("link", { name: "Ver lançamentos de 29/02/2028" }).click();
    await expect(page).toHaveURL(/\/transactions\?/);
    const url = new URL(page.url());
    expect(url.pathname).toBe("/transactions");
    expect(url.searchParams.get("start_date")).toBe("2028-02-29");
    expect(url.searchParams.get("end_date")).toBe("2028-02-29");
    await expect(page.getByRole("row", { name: /Educação/ })).toContainText("20,05");

    // A second expense entered from this history page must keep the selected day.
    await expect(page.locator("#date")).toHaveValue("2028-02-29");
    await page.locator("#type").selectOption("expense");
    await page.locator("#category_name").fill("Educação");
    await page.locator("#amount").fill("0.10");
    await page.getByRole("button", { name: "Nova Transação" }).click();
    await expect(page.getByText("Transação criada com sucesso.")).toBeVisible();

    await page.goto("/calendar?month=2028-02");
    await expect(page.getByRole("link", { name: "Dia 29: 2 lançamentos" })).toBeVisible();
    await page.getByRole("link", { name: "Ver gráfico deste mês" }).click();
    await expect(page.getByText("Total De Despesas", { exact: true }).locator("xpath=following-sibling::p")).toHaveText("R$ 20,15");
});
