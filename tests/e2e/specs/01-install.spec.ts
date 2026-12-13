import { ADMIN, expectNoPhpErrors, loadState, saveState, test, expect, visit, watchPage } from '../helpers';

test.describe.configure({ mode: 'serial' });

test('installer sets up the database and the admin account', async ({ page }) => {
  const w = watchPage(page);
  await visit(page, '/install.php');
  if (await page.locator('#install-done').count()) {
    test.skip(true, 'game is already installed');
  }

  // Step 1: language
  await page.click('input[type="submit"]');
  await expectNoPhpErrors(page);
  // Step 2: requirements
  await expect(page.locator('text=PHP Version')).toBeVisible();
  await expect(page.locator('.check-fail')).toHaveCount(0);
  await page.click('input[type="submit"]');
  await expectNoPhpErrors(page);
  // Step 3: database credentials (pre-filled from the environment)
  if (process.env.HTN_DB_PASSWORD) {
    await page.fill('input[name="pass"]', process.env.HTN_DB_PASSWORD);
  }
  await page.click('input[type="submit"][value*="Weiter"]');
  await expectNoPhpErrors(page);
  await expect(page.locator('#db-created')).toBeVisible();
  // Step 5: admin account
  await page.fill('input[name="admin_name"]', ADMIN.nick);
  await page.fill('input[name="admin_pass"]', ADMIN.password);
  await page.fill('input[name="admin_mail"]', ADMIN.email);
  await page.click('input[type="submit"][value*="Weiter"]');
  await expectNoPhpErrors(page);
  await expect(page.locator('#install-success')).toBeVisible();

  saveState({ ...loadState(), admin: ADMIN });

  // A second visit must not allow re-installation
  await visit(page, '/install.php');
  await expect(page.locator('#install-done')).toBeVisible();
  expect(w.jsErrors).toEqual([]);
});

test('public pages load without errors', async ({ page }) => {
  const w = watchPage(page);
  for (const url of [
    '/pub.php',
    '/pub.php?d=impressum',
    '/pub.php?d=credits',
    '/pub.php?d=stats',
    '/pub.php?d=rules',
    '/pub.php?d=faq',
    '/pub.php?d=newpwd',
    '/pub.php?a=register',
    '/index.php',
  ]) {
    await visit(page, url);
  }
  expect(w.jsErrors).toEqual([]);
  expect(w.serverErrors).toEqual([]);
});
