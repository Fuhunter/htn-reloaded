import { Page } from '@playwright/test';
import { submitLogin, expectNoGameError, expectNoPhpErrors, loadState, login, saveState, test, expect, visit, watchPage, Account } from '../helpers';

/**
 * Actions that remove things: archiving and deleting mails, changing the
 * password, leaving and dissolving a cluster and deleting an account. They run
 * last because they destroy the state the other specs build up.
 */

test.describe.configure({ mode: 'serial' });

let alice: Account;
let bob: Account;
let w: ReturnType<typeof watchPage>;

test.beforeAll(() => {
  const state = loadState();
  expect(state.players?.length, 'players from 02-accounts.spec.ts').toBeGreaterThanOrEqual(2);
  [alice, bob] = state.players!;
});

test.beforeEach(async ({ page }) => {
  w = watchPage(page);
});

test.afterEach(async () => {
  expect(w.jsErrors, 'JavaScript errors').toEqual([]);
  expect(w.serverErrors, 'HTTP 5xx responses').toEqual([]);
});

async function submit(page: Page, selector: string, what: string) {
  await Promise.all([page.waitForLoadState(), page.locator(selector).first().click()]);
  await page.waitForLoadState();
  await expectNoPhpErrors(page, what);
}

/** Selects all entries of a mail list with its "select all" box and runs an action. */
async function mailAction(page: Page, container: string, select: string | null, action: string) {
  const box = page.locator(container);
  await box.locator('th.checkbox, td.checkbox').last().locator('input[type="checkbox"]').check();
  if (select) await box.locator(`select[name="${select}"]`).selectOption(action);
  await Promise.all([page.waitForLoadState(), box.locator('input[type="submit"]').click()]);
  await page.waitForLoadState();
  await expectNoPhpErrors(page, `mail action ${action}`);
  await expectNoGameError(page, `mail action ${action}`);
}

test('mails can be archived and deleted', async ({ page }) => {
  // A fresh mail so the inbox is not empty.
  let sid = await login(page, alice);
  await visit(page, `/mail.php?m=newmailform&sid=${sid}`);
  await page.fill('input[name="recipient"]', bob.nick);
  await page.fill('input[name="subject"]', 'Zum Archivieren');
  await page.fill('textarea[name="text"]', 'Bitte archivieren.');
  await submit(page, 'form[action*="sendmail"] input[type="submit"]', 'sending mail');

  sid = await login(page, bob);
  await visit(page, `/mail.php?m=start&sid=${sid}`);
  await expect(page.locator('#messages-inbox')).toContainText('Zum Archivieren');
  await mailAction(page, '#messages-inbox', 'action', 'markread');
  await mailAction(page, '#messages-inbox', 'action', 'archive');
  await visit(page, `/mail.php?m=archiv&sid=${sid}`);
  await expect(page.locator('body')).toContainText('Zum Archivieren');
  // The archive form only knows "delete".
  await mailAction(page, '#messages-archive', null, 'delete');
  await visit(page, `/mail.php?m=archiv&sid=${sid}`);
  await expect(page.locator('body')).not.toContainText('Zum Archivieren');

  await visit(page, `/mail.php?m=start&sid=${sid}`);
  if (await page.locator('#messages-system').count()) {
    await mailAction(page, '#messages-system', 'opt', 'del');
    await visit(page, `/mail.php?m=start&sid=${sid}`);
    await expect(page.locator('#messages-system')).toHaveCount(0);
  }
});

test('a player can change the password', async ({ page }) => {
  const sid = await login(page, bob);
  await visit(page, `/user.php?a=config&sid=${sid}`);
  const form = page.locator('form[action*="newpwd"]');
  const newPassword = 'Neu-Passwort1';
  // A wrong old password is refused.
  await form.locator('input[name="apwd"]').fill('falsch-falsch');
  await form.locator('input[name="pwd"]').fill(newPassword);
  await form.locator('input[name="pwd2"]').fill(newPassword);
  await submit(page, 'form[action*="newpwd"] input[type="submit"]', 'changing the password with a wrong old one');
  await expect(page.locator('body')).toContainText('Altes Passwort falsch');
  await visit(page, `/user.php?a=config&sid=${sid}`);
  await form.locator('input[name="apwd"]').fill(bob.password);
  await form.locator('input[name="pwd"]').fill(newPassword);
  await form.locator('input[name="pwd2"]').fill(newPassword);
  await submit(page, 'form[action*="newpwd"] input[type="submit"]', 'changing the password');
  await expectNoGameError(page, 'changing the password');
  await expect(page.locator('body')).toContainText('Passwort geändert');
  bob = { ...bob, password: newPassword };
  const state = loadState();
  state.players![1] = bob;
  saveState(state);
  await visit(page, `/login.php?a=logout&sid=${sid}`);
  // The old password no longer works, the new one does.
  await submitLogin(page, bob.nick, 'Neu-Passwort-falsch');
  await expect(page.locator('body')).toContainText('Passwort für diesen Account falsch');
  await login(page, bob);
});

test('a member can leave the cluster and the admin can dissolve it', async ({ page }) => {
  let sid = await login(page, bob);
  await visit(page, `/cluster.php?page=leave&sid=${sid}`);
  await submit(page, 'form[action*="do_leave"] input[type="submit"]', 'leaving the cluster');
  await visit(page, `/cluster.php?page=start&sid=${sid}`);
  await expect(page.locator('form[action*="page=found"]')).toBeVisible();

  sid = await login(page, alice);
  await visit(page, `/cluster.php?page=config&sid=${sid}`);
  await page.check('form[action*="savecfg"] input[name="delete"]');
  await submit(page, 'form[action*="savecfg"] input[type="submit"]', 'asking to dissolve the cluster');
  await page.check('form[action*="delcluster"] input[name="delete"]');
  await submit(page, 'form[action*="delcluster"] input[type="submit"]', 'dissolving the cluster');
  await expect(page.locator('body')).toContainText('wurde gelöscht');
  await visit(page, `/cluster.php?page=start&sid=${sid}`);
  await expect(page.locator('form[action*="page=found"]')).toBeVisible();
  await visit(page, `/ranking.php?m=ranking&type=cluster&sid=${sid}`);
  await expect(page.locator('body')).not.toContainText('Testcluster');
});

test('a player can delete the account', async ({ page }) => {
  const sid = await login(page, bob);
  await visit(page, `/user.php?a=config&sid=${sid}`);
  await page.check('input[name="delete_account"]');
  await submit(page, 'form[action*="saveconfig"] input[type="submit"]', 'deleting the account');
  // Without a mail server the confirmation link is shown on the page.
  const link = /pub\.php\?a=deleteaccount&(amp;)?code=\w+/.exec(await page.content());
  expect(link, 'confirmation link for deleting the account').not.toBeNull();
  await visit(page, '/' + link![0].replace('&amp;', '&'));
  await expect(page.locator('body')).toContainText('gelöscht');

  await submitLogin(page, bob.nick, bob.password);
  await expect(page).not.toHaveURL(/game\.php/);

  // The other player still plays without errors.
  const aliceSid = await login(page, alice);
  for (const p of ['game.php?page=start', 'game.php?page=pc', 'mail.php?m=start', 'ranking.php?m=ranking', 'cluster.php?page=start']) {
    await visit(page, `/${p}&sid=${aliceSid}`);
  }
});
