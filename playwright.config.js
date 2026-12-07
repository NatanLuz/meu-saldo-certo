import { defineConfig, devices } from "@playwright/test";

const baseURL = "http://127.0.0.1:8123";

export default defineConfig({
    testDir: "./tests/browser",
    reporter: "list",
    use: {
        baseURL,
        trace: "retain-on-failure",
        channel: process.env.PLAYWRIGHT_CHROME_CHANNEL || undefined,
        launchOptions: { executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE },
    },
    projects: [
        { name: "desktop", use: { ...devices["Desktop Chrome"] } },
        { name: "mobile", use: { ...devices["Pixel 7"] } },
    ],
    webServer: {
        command: "bash tests/browser/serve.sh",
        url: `${baseURL}/up`,
        reuseExistingServer: false,
        stderr: "ignore",
        gracefulShutdown: { signal: "SIGTERM", timeout: 3000 },
        timeout: 30000,
    },
});
