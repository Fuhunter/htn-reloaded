import { ADMIN, expectNoPhpErrors, loadState, login, register, saveState, test, expect, visit, watchPage } from '../helpers';

test.describe.configure({ mode: 'serial' });

const RUN = Date.now().toString(36).slice(-5);

test('players can register, activate and log in', async ({ page }) => {
  const w = watchPage(page);
  const players = [];
  for (const name of ['Alice', 'Bob']) {
    const nick = `${name}${RUN}`;
    const account = await register(page, nick, `${nick.toLowerCase()}@example.org`);
    players.push(account);
  }
  saveState({ ...loadState(), players });

  for (const account of players) {
    const sid = await login(page, account);
    await expect(page.locator('body')).toContainText(account.nick);
    await visit(page, `/login.php?a=logout&sid=${sid}`);
    await expect(page).toHaveURL(/pub\.php/);
  }
  expect(w.jsErrors).toEqual([]);
});

test('registration rejects invalid input with a message instead of an error', async ({ page }) => {
  await visit(page, '/pub.php?a=register');
  await page.fill('input[name="nick"]', 'x');
  await page.fill('input[name="email"]', 'not-an-email');
  await page.click('#register-step1 input[type="submit"]');
  await expectNoPhpErrors(page);
  await expect(page.locator('.error')).toContainText('Nickname muss zwischen 3 und 20 Zeichen');
});

test('wrong password shows a message', async ({ page }) => {
  await login(page, ADMIN); // admin works
  await visit(page, '/pub.php');
  const form = page.locator('form[action*="login.php"]');
  await form.locator('input[name="nick"]').fill(ADMIN.nick);
  await form.locator('input[name="pwd"]').fill('wrong-password');
  await form.locator('input[type="submit"]').first().click();
  await expectNoPhpErrors(page);
  await expect(page.locator('body')).toContainText('Passwort für diesen Account falsch');
});
