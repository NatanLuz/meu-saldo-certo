import { expect, test } from "@playwright/test";

test("plans and tracks a monthly category budget in Brazilian reais", async ({ page, baseURL, isMobile }, info) => {
    await page.route("**/*", route => new URL(route.request().url()).origin === baseURL ? route.continue() : route.abort());
    await page.goto("/register");
    await page.getByLabel("Nome", { exact: true }).fill("Conta de orçamento");
    await page.locator("#email").fill(`budget-${info.project.name}-${Date.now()}@example.test`);
    await page.locator("#password").fill("Disposable-browser-test!");
    await page.locator("#password_confirmation").fill("Disposable-browser-test!");
    await page.getByRole("button", { name: "Cadastrar" }).click();

    await expect(page).toHaveURL(/\/dashboard$/);
    await page.waitForLoadState("load");

    if (isMobile) {
        await page.getByRole("button", { name: "Menu de navegação" }).click();
    }

    await page.getByRole("link", { name: "Orçamentos" }).click();
    await expect(page.getByText(/Nenhum limite/)).toBeVisible();
    const month = await page.getByLabel("Mês do orçamento").inputValue();
    const categoryInput = page.getByLabel("Categoria da despesa");
    const limitInput = page.getByLabel("Limite em reais");

    await categoryInput.fill("Educação");
    await limitInput.fill("100,25");
    await page.getByRole("button", { name: "Salvar limite" }).click();
    await expect(page.getByRole("status")).toHaveText("Limite salvo.");
    await expect(page.getByRole("progressbar", { name: "Limite usado em Educação" })).toHaveAttribute("value", "0");
    await expect(page.getByText("Restam R$ 100,25 no limite.")).toBeVisible();

    await page.goto("/transactions");
    await page.locator("#type").selectOption("expense");
    await page.locator("#date").fill(`${month}-01`);
    await page.locator("#category_name").fill("educação");
    await page.locator("#amount").fill("80.15");
    await page.getByRole("button", { name: "Nova Transação" }).click();
    await expect(page.getByRole("row", { name: /educação/i })).toContainText("80,15");

    await page.goto("/dashboard?period=7days");
    await expect(page.getByRole("region", { name: "Avisos de orçamento" })).toHaveCount(0);

    await page.goto(`/budgets?month=${month}`);
    await expect(page.getByRole("progressbar", { name: "Limite usado em Educação" })).toHaveAttribute("value", "8015");
    await expect(page.getByText("Restam R$ 20,10 no limite.")).toBeVisible();
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);

    await page.getByRole("link", { name: "Editar limite de Educação" }).click();
    await expect(categoryInput).toHaveValue("Educação");
    await expect(limitInput).toHaveValue("100,25");
    await limitInput.fill("50,00");
    await page.getByRole("button", { name: "Salvar limite" }).click();
    await expect(page.getByText("Acima do limite em R$ 30,15.")).toBeVisible();

    await page.goto("/dashboard?period=7days");
    const alerts = page.getByRole("region", { name: "Avisos de orçamento" });
    await expect(alerts).toContainText("Educação");
    await expect(alerts).toContainText("Acima do limite em R$ 30,15.");
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
    await alerts.getByRole("link", { name: "Ver orçamentos deste mês" }).click();
    await expect(page).toHaveURL(new RegExp(`/budgets\\?month=${month}$`));

    await page.getByRole("button", { name: "Remover limite de Educação" }).click();
    await expect(page.getByRole("status")).toContainText("Os lançamentos não foram alterados.");
    await expect(page.getByText(/Nenhum limite/)).toBeVisible();
    await page.goto("/dashboard");
    await expect(alerts).toHaveCount(0);
});
