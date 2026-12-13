import { Page } from '@playwright/test';
import { submitLogin, ADMIN, expectNoPhpErrors, loadState, saveState, login, test, expect, visit, watchPage, Account } from '../helpers';

/**
 * The administration area (admin/) of the game master: maintenance, news,
 * locking players, settings and filling subnets with computers.
 */

test.describe.configure({ mode: 'serial' });

let bob: Account;
let w: ReturnType<typeof watchPage>;

test.beforeAll(() => {
  const state = loadState();
  expect(state.players?.length, 'players from 02-accounts.spec.ts').toBeGreaterThanOrEqual(2);
  bob = state.players![1];
});

test.beforeEach(async ({ page }) => {
  w = watchPage(page);
});

test.afterEach(async () => {
  expect(w.jsErrors, 'JavaScript errors').toEqual([]);
  expect(w.serverErrors, 'HTTP 5xx responses').toEqual([]);
});

/** Logs in as game master and opens the administration from the game menu. */
async function openAdmin(page: Page): Promise<string> {
  const sid = await login(page, ADMIN);
  const link = page.locator('a[href*="admin/index.php"]');
  await expect(link).toBeVisible();
  await Promise.all([page.waitForLoadState(), link.click()]);
  await expectNoPhpErrors(page, 'administration start page');
  return sid;
}

async function submit(page: Page, selector: string, what: string) {
  await Promise.all([page.waitForLoadState(), page.locator(selector).first().click()]);
  await page.waitForLoadState();
  await expectNoPhpErrors(page, what);
}

test('players without admin rights cannot open the administration', async ({ page }) => {
  await login(page, bob);
  await expect(page.locator('a[href*="admin/index.php"]')).toHaveCount(0);
  await page.goto('/admin/index.php');
  await expectNoPhpErrors(page);
  await expect(page.locator('form')).toHaveCount(0);
});

test('every admin module opens', async ({ page }) => {
  const sid = await openAdmin(page);
  for (const m of ['wart', 'news', 'lock', 'opt', 'fill']) {
    await visit(page, `/admin/index.php?m=${m}&sid=${sid}`);
    await expect(page.locator('form').first()).toBeVisible();
  }
});

test('the game master can publish news', async ({ page }) => {
  const sid = await openAdmin(page);
  await visit(page, `/admin/index.php?m=news&sid=${sid}`);
  await page.fill('input[name="titel"]', 'Neues Update');
  await page.fill('textarea[name="news"]', 'Das Spiel läuft jetzt mit PHP 8.5.');
  await submit(page, 'input[type="submit"][value="Abschicken"]', 'saving news');
  await expect(page.locator('body')).toContainText('News wurde gespeichert');
  await visit(page, '/pub.php');
  await expect(page.locator('body')).toContainText('Neues Update');
});

test('the game master can change the settings', async ({ page }) => {
  const sid = await openAdmin(page);
  await visit(page, `/admin/index.php?m=opt&sid=${sid}`);
  await page.fill('input[name="ircserver"]', 'irc.example.org');
  await page.fill('input[name="pc"]', '30');
  await submit(page, 'input[type="submit"][value="Speichern"]', 'saving settings');
  await expect(page.locator('body')).toContainText('Einstellungen wurden gespeichert');
  await visit(page, `/admin/index.php?m=opt&sid=${sid}`);
  await expect(page.locator('input[name="pc"]')).toHaveValue('30');
  await expect(page.locator('input[name="ircserver"]')).toHaveValue('irc.example.org');
});

test('the game master can lock and unlock a player', async ({ page }) => {
  let sid = await openAdmin(page);
  await visit(page, `/admin/index.php?m=lock&sid=${sid}`);
  await page.fill('input[name="adminname"]', ADMIN.nick);
  await page.fill('input[name="username"]', bob.nick);
  await page.fill('input[name="locktime"]', '1');
  await page.fill('textarea[name="grund"]', 'Test der Sperre');
  await page.check('input[name="lock"][value="yes"]');
  await submit(page, 'input[type="submit"][value="Abschicken"]', 'locking a player');
  await expect(page.locator('body')).toContainText('Daten wurden gespeichert');

  // The locked player cannot log in and sees why.
  await submitLogin(page, bob.nick, bob.password);
  await expect(page).not.toHaveURL(/game\.php/);

  sid = await openAdmin(page);
  await visit(page, `/admin/index.php?m=lock&sid=${sid}`);
  await page.fill('input[name="adminname"]', ADMIN.nick);
  await page.fill('input[name="username"]', bob.nick);
  await page.check('input[name="lock"][value="no"]');
  await submit(page, 'input[type="submit"][value="Abschicken"]', 'unlocking a player');
  await login(page, bob);
});

test('the game master can set a new password for a player', async ({ page }) => {
  const sid = await login(page, ADMIN);
  // Find Bob's user id through his profile page.
  let id = 0;
  for (let i = 1; i <= 20 && !id; i++) {
    await visit(page, `/user.php?a=info&user=${i}&sid=${sid}`);
    if (await page.locator('h3, h2, th, td').filter({ hasText: bob.nick }).count()) id = i;
  }
  expect(id, `user id of ${bob.nick}`).toBeGreaterThan(0);

  await visit(page, `/secret.php?m=file&type=user&id=${id}&sid=${sid}`);
  const field = page.locator('form[action*="a=save"] input[name="password"]');
  // The stored hash is never sent to the browser.
  await expect(field).toHaveValue('');
  expect(await page.content()).not.toMatch(/\$argon2|\$2y\$/);

  const newPassword = 'Vom-Admin-gesetzt1';
  await field.fill(newPassword);
  await submit(page, 'form[action*="a=save"] input[type="submit"]', 'saving the player data');
  bob = { ...bob, password: newPassword };
  const state = loadState();
  state.players![1] = bob;
  saveState(state);
  await login(page, bob);
});

test('the game master can fill a subnet with computers and remove them', async ({ page }) => {
  const sid = await openAdmin(page);
  await visit(page, `/admin/index.php?m=fill&sid=${sid}`);
  const fill = page.locator('form').filter({ has: page.locator('select[name="pc_art"]') });
  await fill.locator('select[name="name"]').selectOption('vanuatu');
  await fill.locator('select[name="pc_art"]').selectOption('512');
  await fill.locator('select[name="bip"]').selectOption('64');
  await submit(page, 'input[name="aschick"]', 'filling a subnet');
  await expect(page.locator('body')).toContainText('PCs gefüllt');

  await visit(page, `/admin/index.php?m=fill&sid=${sid}`);
  await page.check('input[name="delja"][value="1"]');
  await submit(page, 'input[name="baschick"]', 'removing computers without owner');
  await expect(page.locator('body')).toContainText('herrenlosen PCs wurden gelöscht');
});

test('maintenance mode can be switched off', async ({ page }) => {
  const sid = await openAdmin(page);
  await visit(page, `/admin/index.php?m=wart&sid=${sid}`);
  await page.check('input[name="wartung"][value="no"]');
  await submit(page, 'input[type="submit"][value="Speichern"]', 'maintenance setting');
  await expect(page.locator('body')).toContainText('Wartung:no');
  await visit(page, '/pub.php');
});
