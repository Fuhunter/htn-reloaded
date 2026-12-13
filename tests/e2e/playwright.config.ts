import { defineConfig } from '@playwright/test';

/**
 * End-to-end tests for HackTheNet.
 *
 * Expects the game to be reachable at HTN_BASE_URL (default http://127.0.0.1:8080)
 * with an empty database, e.g. started with `docker compose up -d` in the
 * repository root. The tests share game state (accounts, PCs, clusters), so
 * they run one after another in a fixed order.
 */
export default defineConfig({
  testDir: './specs',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 120_000,
  expect: { timeout: 10_000 },
  reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
  use: {
    actionTimeout: 15_000,
    navigationTimeout: 30_000,
    baseURL: process.env.HTN_BASE_URL ?? 'http://127.0.0.1:8080',
    trace: 'off',
    screenshot: 'only-on-failure',
    locale: 'de-DE',
    timezoneId: 'Europe/Berlin',
  },
});
