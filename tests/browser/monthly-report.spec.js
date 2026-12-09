import { expect, test } from "@playwright/test";

test("opens and prints a private monthly report with Brazilian formatting", async ({ page, baseURL }, info) => {
    await page.addInitScript(() => {
        window.print = () => { document.body.dataset.printInvoked = "true"; };
    });
    await page.route("**/*", route => (
        new URL(route.request().url()).origin === baseURL ? route.continue() : route.abort()
    ));

    await page.goto("/register");
    await page.locator("#name").fill("Conta para teste de relatório");
    await page.locator("#email").fill(`report-${info.project.name}-${Date.now()}@example.test`);
    await page.locator("#password").fill("Disposable-browser-test!");
    await page.locator("#password_confirmation").fill("Disposable-browser-test!");
    await page.getByRole("button", { name: "Cadastrar" }).click();

    await page.getByRole("link", { name: "Registrar despesa de Viagens" }).click();
    const day = await page.locator("#date").inputValue();
    await page.locator("#date").fill(`${day.slice(0, 7)}-01`);
    await page.locator("#category_name").fill("Educação");
    await page.locator("#amount").fill("1234.56");
    await page.getByRole("button", { name: "Nova Transação" }).click();
    await expect(page.getByRole("row", { name: /Educação/ })).toContainText("1.234,56");

    await page.goto("/dashboard?period=7days");
    await page.getByRole("link", { name: "Ver comparação mensal" }).click();
    const insights = page.getByRole("region", { name: "O que mudou nos gastos" });
    await expect(insights).toContainText("Não houve despesas no período anterior");
    await expect(insights).toContainText(/Educação somou R\$ 1\.234,56, ou 100,0%/);
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
    const responsePromise = page.waitForResponse(response => new URL(response.url()).pathname === "/reports/monthly");
    await page.getByRole("link", { name: "Abrir relatório para imprimir" }).click();
    const response = await responsePromise;
    expect(response.status()).toBe(200);
    expect(response.headers()["cache-control"]).toContain("no-store");
    await expect(page.getByRole("heading", { name: "Relatório mensal comparativo" })).toBeVisible();
    await expect(page.getByRole("row", { name: /Educação/ })).toContainText("1.234,56");
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);

    const print = page.getByRole("button", { name: "Imprimir / salvar PDF" });
    await print.click();
    await expect(page.locator("body")).toHaveAttribute("data-print-invoked", "true");

    const back = page.getByRole("link", { name: "Voltar ao comparativo" });
    await page.emulateMedia({ media: "print" });
    await expect(print).toBeHidden();
    await expect(back).toBeHidden();
    await expect(page.getByRole("row", { name: /Educação/ })).toBeVisible();
    const pdf = await page.pdf({ path: info.outputPath("relatorio.pdf"), preferCSSPageSize: true });
    expect(pdf.subarray(0, 5).toString()).toBe("%PDF-");

    await page.emulateMedia({ media: "screen" });
    await back.click();
    await expect(page).toHaveURL(/period=7days&comparison=monthly#comparativo-mensal$/);
});
