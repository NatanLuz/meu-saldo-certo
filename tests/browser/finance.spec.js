import { readFile } from "node:fs/promises";
import { expect, test } from "@playwright/test";

const password = "Disposable-browser-test!";

async function expectNoPageOverflow(page) {
    await expect.poll(() => page.evaluate(() => (
        document.documentElement.scrollWidth <= window.innerWidth + 1
    ))).toBe(true);
}

async function expectChartPixels(canvas, color) {
    await expect.poll(() => canvas.evaluate((element, [r, g, b]) => {
        const pixels = element.getContext("2d").getImageData(0, 0, element.width, element.height).data;

        const firstPlotRow = Math.ceil(element.height * 0.2);
        for (let i = firstPlotRow * element.width * 4; i < pixels.length; i += 4) {
            if (pixels[i] === r && pixels[i + 1] === g && pixels[i + 2] === b && pixels[i + 3] === 255) {
                return true;
            }
        }
        return false;
    }, color)).toBe(true);
}

test("register, sign in, log, chart, edit and delete expenses without external resources", async ({ page, baseURL, isMobile }, info) => {
    const errors = [];
    const externalScripts = [];
    page.on("pageerror", error => errors.push(error.message));
    await page.route("**/*", route => {
        const request = route.request();
        if (new URL(request.url()).origin === baseURL) return route.continue();
        if (request.resourceType() === "script") externalScripts.push(request.url());
        return route.abort();
    });

    const email = `qa-${info.project.name}-${Date.now()}@example.test`;
    await page.goto("/");
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByRole("heading", { name: "Entenda pra onde vai teu dinheiro" })).toBeVisible();
    await expect(page.locator("#password")).toHaveAttribute("type", "password");
    await expect(page.getByRole("button", { name: "Acessar minha conta" })).toBeVisible();
    await expect(page.getByText("Viagens e academia", { exact: true }).filter({ visible: true })).toHaveCount(1);
    await expectNoPageOverflow(page);
    await page.getByRole("link", { name: "Esqueceu sua senha?" }).click();
    await expect(page).toHaveURL(/\/forgot-password$/);
    await page.goBack();
    await page.getByRole("link", { name: "Criar conta" }).click();
    await expect(page).toHaveURL(/\/register$/);
    await page.locator("#name").fill("Conta de teste");
    await page.locator("#email").fill(email);
    await page.locator("#password").fill(password);
    await page.locator("#password_confirmation").fill(password);
    await page.getByRole("button", { name: "Cadastrar" }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    if (isMobile) {
        const menu = page.getByRole("button", { name: "Menu de navegação" });
        await menu.click();
        await expect(menu).toHaveAttribute("aria-expanded", "true");
    } else {
        await page.getByRole("button", { name: "Conta de teste" }).click();
    }
    await page.getByRole("link", { name: "Sair", exact: true }).click();
    await expect(page).toHaveURL(/\/login$/);
    await page.locator("#email").fill(email);
    await page.locator("#password").fill(password);
    await page.getByRole("button", { name: "Acessar minha conta" }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    await page.getByRole("link", { name: "Registrar despesa de Viagens" }).click();
    await expect(page.locator("#type")).toHaveValue("expense");
    await expect(page.locator("#category_name")).toHaveValue("Viagens");
    const day = await page.locator("#date").inputValue();
    await page.locator("#amount").fill("123.45");
    await page.getByRole("button", { name: "Nova Transação" }).click();
    await expect(page.getByRole("row", { name: /Viagens/ })).toContainText("123,45");

    await page.goto("/dashboard");
    await page.getByRole("link", { name: "Registrar despesa de Academia" }).click();
    await expect(page.locator("#category_name")).toHaveValue("Academia");
    await page.locator("#amount").fill("50.00");
    await page.getByRole("button", { name: "Nova Transação" }).click();
    await expect(page.getByRole("row", { name: /Academia/ })).toContainText("50,00");

    await expect(page.locator("#category_name")).toHaveAttribute("list", "category-options-income");
    await expect(page.locator('#category-options-expense option[value="Academia"]')).toHaveCount(1);
    await page.waitForLoadState("load");
    await page.locator("#type").selectOption("expense");
    await expect(page.locator("#category_name")).toHaveAttribute("list", "category-options-expense");
    await page.locator("#type").selectOption("income");
    await expect(page.locator("#category_name")).toHaveAttribute("list", "category-options-income");
    await page.locator("#category_name").fill("Salário");
    await page.locator("#amount").fill("500.20");
    await page.getByRole("button", { name: "Nova Transação" }).click();
    await expect(page.getByRole("row", { name: /Salário/ })).toContainText("500,20");

    await page.goto("/dashboard");
    const travel = page.getByRole("article").filter({ has: page.getByRole("heading", { name: "Viagens" }) });
    await expect(travel).toContainText("123,45");
    const fitness = page.getByRole("article").filter({ has: page.getByRole("heading", { name: "Academia" }) });
    await expect(fitness).toContainText("50,00");
    await expect(page.getByText(/326,75/)).toBeVisible();
    const chart = page.getByRole("img", { name: "Gráfico de receitas e despesas" });
    await expect(chart).toBeVisible();
    await expectChartPixels(chart, [220, 38, 38]);
    await expectChartPixels(chart, [22, 163, 74]);
    await expectNoPageOverflow(page);

    await page.getByRole("button", { name: "Alternar tema claro e escuro" }).click();
    await expect(page.locator("html")).toHaveClass(/dark/);
    await expectChartPixels(chart, [251, 113, 133]);

    await page.getByLabel("Período", { exact: true }).selectOption("custom");
    await page.getByLabel("Data Inicial").fill(day);
    await page.getByLabel("Data Final").fill(day);
    await page.getByRole("button", { name: "Aplicar", exact: true }).click();
    await expect(page).toHaveURL(/period=custom/);
    await expectChartPixels(chart, [251, 113, 133]);
    await page.getByLabel("Período", { exact: true }).selectOption("7days");
    await expect(page).toHaveURL(/period=7days/);

    const comparison = page.getByRole("region", { name: "Comparativo mensal" });
    await comparison.getByRole("link", { name: "Ver comparação mensal" }).click();
    await expect(page).toHaveURL(/period=7days&comparison=monthly#comparativo-mensal$/);
    await expect(comparison.getByText(/De 1 até o dia|Dia 1 de cada mês/)).toBeVisible();
    await expectNoPageOverflow(page);
    await comparison.getByRole("link", { name: "Ocultar comparação" }).click();
    await expect(page).toHaveURL(/period=7days#comparativo-mensal$/);
    await expect(comparison.getByText(/De 1 até o dia|Dia 1 de cada mês/)).toHaveCount(0);

    await page.getByRole("link", { name: "Ver lançamentos de Viagens" }).click();
    await expect(page).toHaveURL(/focus=viagens/);
    await expectNoPageOverflow(page);
    await page.getByRole("link", { name: "Editar" }).click();
    await expect(page.locator("#category_name")).toHaveAttribute("list", "category-options-expense");
    await expect(page.locator('#category-options-expense option[value="Viagens"]')).toHaveCount(1);
    await page.locator("#amount").fill("140.10");
    await page.getByRole("button", { name: "Salvar" }).click();
    await expect(page.getByRole("row", { name: /Viagens/ })).toContainText("140,10");

    await page.goto(`/transactions?focus=viagens&period=custom&start_date=${day}&end_date=${day}`);
    const downloadReady = page.waitForEvent("download");
    await page.getByRole("link", { name: "Exportar CSV" }).click();
    const download = await downloadReady;
    expect(download.suggestedFilename()).toBe("meu-saldo-certo-lancamentos.csv");
    const csv = await readFile(await download.path(), "utf8");
    expect(csv).toContain(`${day};Despesa;Viagens;140,10`);
    expect(csv).not.toContain("Academia");
    expect(csv).not.toContain("Salário");

    await page.goto(`/transactions?period=custom&start_date=${day}&end_date=${day}`);
    const statementReady = page.waitForEvent("download");
    await page.getByRole("link", { name: "Exportar CSV" }).click();
    const statement = await readFile(await (await statementReady).path());
    expect([...statement.subarray(0, 3)]).toEqual([0xef, 0xbb, 0xbf]);
    const lines = statement.subarray(3).toString("utf8").split("\r\n");
    expect(lines[0]).toBe('Data;Tipo;Categoria;"Valor (BRL)"');
    expect(lines).toContain(`${day};Receita;Salário;500,20`);
    expect(lines).toContain(`${day};Despesa;Academia;50,00`);
    expect(lines).toContain(`${day};Despesa;Viagens;140,10`);

    await page.getByLabel("Nome da categoria").fill("salá");
    await page.getByLabel("Valor exato (R$)").fill("500,20");
    await page.getByRole("button", { name: "Aplicar", exact: true }).click();
    await expect(page.getByRole("row", { name: /Salário/ })).toContainText("500,20");
    await expect(page.getByRole("row", { name: /Viagens/ })).toHaveCount(0);
    await expectNoPageOverflow(page);
    const searchDownload = page.waitForEvent("download");
    await page.getByRole("link", { name: "Exportar CSV" }).click();
    const searchCsv = await readFile(await (await searchDownload).path(), "utf8");
    expect(searchCsv).toContain(`${day};Receita;Salário;500,20`);
    expect(searchCsv).not.toContain("Viagens");
    await page.getByRole("link", { name: "Limpar busca" }).click();
    await expect(page.getByRole("row", { name: /Viagens/ })).toContainText("140,10");

    const invalid = await page.goto("/transactions?period=custom&start_date=2026-02-29");
    expect(invalid.status()).toBe(422);
    await expect(page.getByRole("heading", { name: "Corrija as datas do filtro" })).toBeVisible();
    await expect(page.getByText("140,10")).toHaveCount(0);

    await page.goto("/transactions");
    page.once("dialog", dialog => dialog.accept());
    await page.getByRole("row", { name: /Viagens/ }).getByRole("button", { name: "Excluir" }).click();
    await expect(page.getByText("Transação excluída com sucesso.")).toBeVisible();
    await expect(page.getByRole("row", { name: /Viagens/ })).toHaveCount(0);
    expect(errors).toEqual([]);
    expect(externalScripts).toEqual([]);
});
