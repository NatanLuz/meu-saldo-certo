import { expect, test } from "@playwright/test";

test("previews a CSV without adding transactions", async ({ page, baseURL }, info) => {
    await page.route("**/*", route => (
        new URL(route.request().url()).origin === baseURL ? route.continue() : route.abort()
    ));

    await page.goto("/register");
    await page.locator("#name").fill("Conta para teste de CSV");
    await page.locator("#email").fill(`csv-preview-${info.project.name}-${Date.now()}@example.test`);
    await page.locator("#password").fill("Disposable-browser-test!");
    await page.locator("#password_confirmation").fill("Disposable-browser-test!");
    await page.getByRole("button", { name: "Cadastrar" }).click();

    await page.goto("/transactions");
    await page.getByRole("link", { name: "Prévia de importação CSV" }).click();
    await page.getByLabel("Arquivo CSV").setInputFiles({
        name: "lancamentos.csv",
        mimeType: "text/csv",
        buffer: Buffer.from([
            "\uFEFFData;Tipo;Categoria;Valor (BRL)",
            '2028-02-29;Despesa;"Educação; Aulas";20,05',
            '2028-02-29;Despesa;"Educação; Aulas";20,05',
            "2028-02-31;Receita;Bônus;30,15",
        ].join("\r\n")),
    });
    await page.getByRole("button", { name: "Gerar prévia" }).click();

    await expect(page.getByRole("heading", { name: "Resultado da prévia" })).toBeVisible();
    const results = page.getByRole("region", { name: "Registros do CSV" });
    await expect(results.getByRole("row", { name: /Educação; Aulas.*20,05.*Possível duplicata no arquivo/ })).toHaveCount(2);
    await expect(results.getByRole("row", { name: /Bônus.*30,15.*Data inválida/ })).toHaveCount(1);
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);

    await page.getByRole("link", { name: "Voltar aos lançamentos" }).click();
    await expect(page.getByRole("row", { name: /Educação|Bônus/ })).toHaveCount(0);
});
