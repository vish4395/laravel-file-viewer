import { defineConfig, devices } from '@playwright/test';

// Runs against `composer serve` (the Testbench workbench). In CI the fixtures from
// tests/Browser/fixtures are copied into workbench/samples first (see .github/workflows/tests.yml).
export default defineConfig({
    testDir: './specs',
    timeout: 60_000,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [['github'], ['list']] : 'list',
    use: { baseURL: process.env.BASE_URL || 'http://127.0.0.1:8000', trace: 'retain-on-failure' },
    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'firefox', use: { ...devices['Desktop Firefox'] } },
        { name: 'webkit', use: { ...devices['Desktop Safari'] } },
        { name: 'mobile', use: { ...devices['iPhone 13'] } },
    ],
    webServer: process.env.BASE_URL ? undefined : {
        command: 'composer serve',
        cwd: '../..',
        url: 'http://127.0.0.1:8000',
        reuseExistingServer: !process.env.CI,
        timeout: 120_000,
    },
});
