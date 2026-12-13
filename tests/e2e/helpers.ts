import { expect, Page, test } from '@playwright/test';
import * as fs from 'fs';
import * as path from 'path';

/** Text PHP prints for errors when display_errors is on, plus the game's own SQL error page. */
const PHP_ERROR_PATTERNS: RegExp[] = [
  /<b>(Warning|Notice|Deprecated|Fatal error|Parse error|Strict Standards|Recoverable fatal error)<\/b>:/i,
  /\b(Warning|Notice|Deprecated|Fatal error|Parse error):\s.+ in \/.+ on line \d+/i,
  /Uncaught (Error|Exception|TypeError|ValueError|ArgumentCountError|PDOException)/,
  /caused an error:<br/,
  /Datenbankzugriff gescheitert/,
];

/** Returns every PHP error message found in the HTML of the current page. */
export function findPhpErrors(html: string): string[] {
  const errors: string[] = [];
  for (const pattern of PHP_ERROR_PATTERNS) {
    const global = new RegExp(pattern.source, pattern.flags.includes('g') ? pattern.flags : pattern.flags + 'g');
    for (const m of html.matchAll(global)) {
      const start = Math.max(0, (m.index ?? 0) - 20);
      errors.push(html.substring(start, (m.index ?? 0) + 300).replace(/<[^>]+>/g, '').replace(/\s+/g, ' ').trim());
    }
  }
  return errors;
}

/** Fails the test if the current page shows a PHP error. */
export async function expectNoPhpErrors(page: Page, context = '') {
  const html = await page.content();
  const errors = findPhpErrors(html);
  expect(errors, `PHP errors on ${context || page.url()}`).toEqual([]);
}

/**
 * Collects JavaScript errors and browser dialogs (alert/confirm) while a test
 * runs. Confirm dialogs are accepted, as a player would.
 */
export function watchPage(page: Page) {
  const jsErrors: string[] = [];
  const dialogs: string[] = [];
  const serverErrors: string[] = [];
  page.on('pageerror', (err) => jsErrors.push(`${page.url()}: ${err.message}`));
  page.on('dialog', async (dialog) => {
    dialogs.push(`${dialog.type()}: ${dialog.message()}`);
    await dialog.accept();
  });
  page.on('response', (res) => {
    if (res.status() >= 500) serverErrors.push(`${res.status()} ${res.url()}`);
  });
  return { jsErrors, dialogs, serverErrors };
}

/** Navigate and check the page is free of PHP errors. */
export async function visit(page: Page, url: string) {
  const res = await page.goto(url);
  expect(res, `no response for ${url}`).not.toBeNull();
  expect(res!.status(), `HTTP status of ${url}`).toBeLessThan(500);
  await expectNoPhpErrors(page, url);
  return res!;
}

/** Shared state between the spec files (accounts created during the run). */
const STATE_FILE = path.join(__dirname, 'test-results', 'state.json');

export interface Account {
  nick: string;
  email: string;
  password: string;
}

export interface State {
  admin?: Account;
  players?: Account[];
}

export function loadState(): State {
  if (!fs.existsSync(STATE_FILE)) return {};
  return JSON.parse(fs.readFileSync(STATE_FILE, 'utf8'));
}

export function saveState(state: State) {
  fs.mkdirSync(path.dirname(STATE_FILE), { recursive: true });
  fs.writeFileSync(STATE_FILE, JSON.stringify(state, null, 2));
}

export const ADMIN: Account = { nick: 'Spielleitung', email: 'admin@example.org', password: 'adminpass' };

/**
 * Fills in and sends the login form on the start page. If the server is busy
 * recalculating the ranking, it shows an intermediate page whose "Ignorieren"
 * button continues the login; that page is passed here as a player would.
 */
export async function submitLogin(page: Page, nick: string, password: string) {
  await visit(page, '/pub.php');
  const form = page.locator('form[action*="login.php"]');
  await form.locator('input[name="nick"]').fill(nick);
  await form.locator('input[name="pwd"]').fill(password);
  await Promise.all([page.waitForLoadState(), form.locator('input[type="submit"]').first().click()]);
  await page.waitForLoadState();
  await expectNoPhpErrors(page, 'after login');
  const ignore = page.locator('input[type="submit"][value="Ignorieren"]');
  if (await ignore.count()) {
    await Promise.all([page.waitForLoadState(), ignore.click()]);
    await page.waitForLoadState();
    await expectNoPhpErrors(page, 'after ranking calculation');
  }
}

/** Logs in through the start page form and returns the session id. */
export async function login(page: Page, account: Account): Promise<string> {
  await submitLogin(page, account.nick, account.password);
  await expect(page).toHaveURL(/game\.php/);
  const sid = new URL(page.url()).searchParams.get('sid');
  expect(sid, 'session id after login').toBeTruthy();
  return sid!;
}

/** Registers a new account and activates it; returns the generated password. */
export async function register(page: Page, nick: string, email: string): Promise<Account> {
  await visit(page, '/pub.php?a=register');
  await page.fill('input[name="nick"]', nick);
  await page.fill('input[name="email"]', email);
  await page.click('#register-step1 input[type="submit"]');
  await page.waitForLoadState();
  await expectNoPhpErrors(page, 'registration step 2');
  await expect(page).toHaveURL(/regsubmit2/);
  const text = await page.locator('#register-step3').innerText();
  const pw = /Passwort:\s*(\S+)/.exec(text);
  expect(pw, 'generated password shown after registration').not.toBeNull();
  await page.click('#register-step3 a:has-text("aktivieren")');
  await page.waitForLoadState();
  await expectNoPhpErrors(page, 'account activation');
  return { nick, email, password: pw![1] };
}

export function sidUrl(url: string, sid: string) {
  return url + (url.includes('?') ? '&' : '?') + 'sid=' + sid;
}

export { test, expect };

/** Fails with the message text if the game shows one of its red error boxes. */
export async function expectNoGameError(page: Page, context = '') {
  const messages = await page.locator('.error').allInnerTexts();
  expect(messages.map((m) => m.replace(/\s+/g, ' ').trim()), `game error message ${context}`).toEqual([]);
}
