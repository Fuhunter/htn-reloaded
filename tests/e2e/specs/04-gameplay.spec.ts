import { Page } from '@playwright/test';
import { ADMIN, expectNoGameError, expectNoPhpErrors, loadState, login, test, expect, visit, watchPage, Account } from '../helpers';

/**
 * Plays the game the way two players would: boost a PC, upgrade hardware,
 * rename it, write mails, found and run a cluster, transfer money and use the
 * ranking and address book. Every step must finish without PHP or JS errors.
 */

test.describe.configure({ mode: 'serial' });

let alice: Account;
let bob: Account;
/** IP addresses (without the 10.47. prefix) of the players' PCs, read in the admin PC editor. */
const ips: Record<string, string> = {};

test.beforeAll(() => {
  const state = loadState();
  expect(state.players?.length, 'players from 02-accounts.spec.ts').toBeGreaterThanOrEqual(2);
  [alice, bob] = state.players!;
});

/** Clicks the element, waits for the next page and checks it for PHP errors. */
async function submit(page: Page, selector: string, what: string) {
  await Promise.all([page.waitForLoadState(), page.locator(selector).first().click()]);
  await page.waitForLoadState();
  await expectNoPhpErrors(page, what);
}

let w: ReturnType<typeof watchPage>;

test.beforeEach(async ({ page }) => {
  w = watchPage(page);
});

test.afterEach(async () => {
  expect(w.jsErrors, 'JavaScript errors').toEqual([]);
  expect(w.serverErrors, 'HTTP 5xx responses').toEqual([]);
});

test('the game master can edit player PCs', async ({ page }) => {
  const sid = await login(page, ADMIN);
  for (const player of [alice, bob]) {
    await visit(page, `/ranking.php?m=ranking&sid=${sid}`);
    await page.fill('form[action*="m=search"] input[name="user"]', player.nick);
    await submit(page, 'form[action*="m=search"] input[type="submit"]', 'ranking search');
    await submit(page, `a[href*="a=info"]:has-text("${player.nick}")`, 'user profile as admin');
    await submit(page, 'a[href*="type=pc"]', 'admin PC editor');
    ips[player.nick] = await page.locator('input[name="ip"]').inputValue();
    // Enough money and hardware to use every part of the game.
    // Bob gets little money so his BucksBunker can take transfers.
    const values: Record<string, string> = { credits: player === alice ? '60000' : '1000', cpu: '10', ram: '9', lan: '5', mm: '5', bb: '5', fw: '3', av: '3', sdk: '4', mk: '8', ids: '2', ips: '2', trojan: '2', rh: '2' };
    for (const [field, value] of Object.entries(values)) {
      await page.fill(`input[name="${field}"]`, value);
    }
    await submit(page, 'input[type="submit"][value*="PUMP UP"]', 'saving PC');
    await expect(page).toHaveURL(/ok=GESPEICHERT/);
    await expect(page.locator('input[name="credits"]')).toHaveValue(values.credits);
  }
  // The game master's own PC (id 1) becomes the target of the distributed attack;
  // beginner protection only allows attacks on PCs with some defence.
  await visit(page, `/secret.php?m=file&type=pc&id=1&sid=${sid}`);
  // It is also equipped for every weapon (the game master has no attack cooldown).
  for (const [field, value] of Object.entries({ fw: '5', av: '5', mk: '10', sdk: '5', ips: '5', trojan: '5', rh: '5', cpu: '20', ram: '9', lan: '10' })) {
    await page.fill(`input[name="${field}"]`, value);
  }
  await submit(page, 'input[type="submit"][value*="PUMP UP"]', 'saving the target PC');
  await expect(page).toHaveURL(/ok=GESPEICHERT/);
});

test('a player can look at the PC, start and see an upgrade', async ({ page }) => {
  const sid = await login(page, alice);
  await visit(page, `/game.php?page=pc&sid=${sid}`);
  await expect(page.locator('body')).toContainText('Credits');
  await visit(page, `/game.php?page=upgradelist&sid=${sid}`);
  const upgrade = page.locator('a[href*="m=upgrade&"]').first();
  await expect(upgrade).toBeVisible();
  await submit(page, 'a[href*="m=upgrade&"]', 'starting an upgrade');
  await visit(page, `/game.php?page=upgradelist&sid=${sid}`);
  await expect(page.locator('body')).not.toContainText('Kein Upgrade am Laufen');
  for (const item of ['cpu', 'ram', 'lan', 'mm', 'bb']) {
    await visit(page, `/game.php?m=item&item=${item}&sid=${sid}`);
  }
  await visit(page, `/game.php?page=pcs&sid=${sid}`);
  await visit(page, `/game.php?page=subnet&sid=${sid}`);
});

test('a player can rename the PC', async ({ page }) => {
  const sid = await login(page, alice);
  await visit(page, `/game.php?page=renamepclist&sid=${sid}`);
  await page.locator('form[action*="renamepcs"] input[name^="pc"]').first().fill('AlicePC');
  await submit(page, 'form[action*="renamepcs"] input[type="submit"]', 'renaming PC');
  await visit(page, `/game.php?page=pc&sid=${sid}`);
  await expect(page.locator('body')).toContainText('AlicePC');
});

test('players can write, read and answer mails', async ({ page }) => {
  let sid = await login(page, alice);
  await visit(page, `/mail.php?m=newmailform&sid=${sid}`);
  await page.fill('input[name="recipient"]', bob.nick);
  await page.fill('input[name="subject"]', 'Hallo Bob');
  await page.fill('textarea[name="text"]', 'Grüße von Alice – Umlaute: äöüß');
  await submit(page, 'form[action*="sendmail"] input[type="submit"]', 'sending mail');
  await expectNoGameError(page);
  await visit(page, `/mail.php?m=outbox&sid=${sid}`);
  await expect(page.locator('body')).toContainText('Hallo Bob');

  sid = await login(page, bob);
  await visit(page, `/mail.php?m=start&sid=${sid}`);
  await expect(page.locator('body')).toContainText('Hallo Bob');
  await submit(page, 'a:has-text("Hallo Bob")', 'reading mail');
  await expect(page.locator('body')).toContainText('Umlaute: äöüß');
  const reply = page.locator('a[href*="m=reply"]');
  if (await reply.count()) {
    await submit(page, 'a[href*="m=reply"]', 'reply form');
    await page.fill('textarea[name="text"]', 'Danke!');
    await submit(page, 'form[action*="sendmail"] input[type="submit"]', 'sending reply');
  }
  await visit(page, `/mail.php?m=start&sid=${sid}`);
});

test('a player can found a cluster, post a notice and use the board', async ({ page }) => {
  const sid = await login(page, alice);
  await visit(page, `/cluster.php?page=start&sid=${sid}`);
  await page.fill('form[action*="page=found"] input[name="name"]', 'Testcluster');
  await page.fill('form[action*="page=found"] input[name="code"]', 'TST');
  await submit(page, 'form[action*="page=found"] input[type="submit"]', 'founding a cluster');
  await visit(page, `/cluster.php?page=start&sid=${sid}`);
  await expect(page.locator('body')).toContainText('Testcluster');

  await page.fill('textarea[name="notice"]', 'Willkommen im Testcluster!');
  await submit(page, 'form[action*="savenotice"] input[type="submit"]', 'saving cluster notice');
  await visit(page, `/game.php?page=start&sid=${sid}`);
  await expect(page.locator('body')).toContainText('Willkommen im Testcluster!');

  for (const sub of ['config', 'members', 'finances', 'battles', 'convents', 'req_verw', 'listmembers']) {
    await visit(page, `/cluster.php?page=${sub}&sid=${sid}`);
  }

  await visit(page, `/cboard.php?page=board&sid=${sid}`);
  await submit(page, 'a[href*="newthreadform"]', 'new thread form');
  const form = page.locator('form').first();
  await form.locator('input[name="subject"], input[name="title"]').first().fill('Erster Beitrag');
  await form.locator('textarea').first().fill('Hallo Cluster');
  await submit(page, 'form input[type="submit"]', 'posting on the cluster board');
  await visit(page, `/cboard.php?page=board&sid=${sid}`);
  await expect(page.locator('body')).toContainText('Erster Beitrag');
  await submit(page, 'a:has-text("Erster Beitrag")', 'reading a thread');
  await expect(page.locator('body')).toContainText('Hallo Cluster');
});

test('another player can ask to join the cluster and gets accepted', async ({ page }) => {
  let sid = await login(page, bob);
  await visit(page, `/ranking.php?m=ranking&type=cluster&sid=${sid}`);
  await expect(page.locator('body')).toContainText('TST');
  await submit(page, 'a:has-text("TST")', 'cluster info');
  await submit(page, 'a[href*="request1"]', 'join request form');
  await page.locator('textarea').first().fill('Darf ich mitmachen?');
  await submit(page, 'form input[type="submit"]', 'sending join request');

  sid = await login(page, alice);
  await visit(page, `/cluster.php?page=req_verw&sid=${sid}`);
  await page.locator('form[action*="savereqverw"] input[type="radio"][value="yes"]').first().check();
  await submit(page, 'form[action*="savereqverw"] input[type="submit"]', 'accepting the request');

  // The accepted player gets a system message with a link to join.
  sid = await login(page, bob);
  await visit(page, `/mail.php?m=start&sid=${sid}`);
  await expect(page.locator('body')).toContainText('wurde angenommen');
  await submit(page, 'a[href*="page=join"]', 'joining the cluster');
  await visit(page, `/cluster.php?page=start&sid=${sid}`);
  await expect(page.locator('body')).toContainText('Testcluster');
  await visit(page, `/cboard.php?page=board&sid=${sid}`);
  await expect(page.locator('body')).toContainText('Erster Beitrag');

  sid = await login(page, alice);
  await visit(page, `/cluster.php?page=members&sid=${sid}`);
  await expect(page.locator('body')).toContainText(bob.nick);
});

test('the cluster admin can change settings, tax and treaties', async ({ page }) => {
  const sid = await login(page, alice);
  await visit(page, `/cluster.php?page=config&sid=${sid}`);
  await page.fill('form[action*="savecfg"] textarea[name="about"]', 'Ein Cluster für Tests.');
  await page.fill('form[action*="savecfg"] input[name="homepage"]', 'https://example.org/');
  await submit(page, 'form[action*="savecfg"] input[type="submit"]', 'saving cluster config');
  await visit(page, `/cluster.php?page=finances&sid=${sid}`);
  await page.fill('form[action*="savefincances"] input[name="tax"]', '5');
  await submit(page, 'form[action*="savefincances"] input[type="submit"]', 'saving tax');
  await visit(page, `/cluster.php?page=info&cluster=1&sid=${sid}`);
  await visit(page, `/cluster.php?page=convents&sid=${sid}`);
  await page.fill('form[action*="saveconvents"] input[name="partner"]', '=ADM!N=');
  await submit(page, 'form[action*="saveconvents"] input[type="submit"]', 'creating a treaty');
  await visit(page, `/cluster.php?page=convents&sid=${sid}`);
});

test('a player can transfer credits to another player and to the cluster', async ({ page }) => {
  const sid = await login(page, alice);
  for (const target of ['user', 'cluster']) {
    await visit(page, `/game.php?page=transferform&sid=${sid}`);
    const form = page.locator('form[action*="a=transfer"]');
    await form.locator(`input[name="reciptype"][value="${target}"]`).check();
    if (target === 'user') await form.locator('input[name="pcip"]').fill(ips[bob.nick]);
    else await form.locator('input[name="clustercode"]').fill('TST');
    await form.locator('input[name="credits"]').fill('1000');
    await submit(page, 'form[action*="a=transfer"] input[type="submit"]', `transfer to ${target}`);
    await expectNoGameError(page);
    // Confirmation step
    const confirm = page.locator('form input[type="submit"]');
    if (await confirm.count()) await submit(page, 'form input[type="submit"]', `confirming transfer to ${target}`);
    await expectNoGameError(page);
  }
  // The cluster pays some of it out again.
  await visit(page, `/cluster.php?page=finances&sid=${sid}`);
  const cform = page.locator('form[action*="page=transfer"]');
  await cform.locator('input[name="reciptype"][value="user"]').check();
  await cform.locator('input[name="pcip"]').fill(ips[bob.nick]);
  await cform.locator('input[name="credits"]').fill('500');
  await submit(page, 'form[action*="page=transfer"] input[type="submit"]', 'cluster transfer');
  await expectNoGameError(page);
  const confirm = page.locator('form input[type="submit"]');
  if (await confirm.count()) await submit(page, 'form input[type="submit"]', 'confirming cluster transfer');
  await expectNoGameError(page);
});

/** Runs an attack script in the operation center and waits for the result page. */
async function attack(page: Page, sid: string, script: string, weapon: string | RegExp) {
  await visit(page, `/battle.php?m=opc&sid=${sid}`);
  await page.fill('textarea[name="code"]', script);
  await submit(page, 'form[action*="opc_submit"] input[type="submit"]', 'checking the attack script');
  await expectNoGameError(page, 'attack check');
  await expect(page.locator('#attacks')).toContainText(weapon);
  await submit(page, '#attacks form input[type="submit"]', 'confirming the attack');
  // The progress bar page submits itself by JavaScript once the bar is full.
  await expect(page.locator('#attacks')).toContainText('Angriff läuft');
  await page.waitForURL(/a=execute/, { timeout: 60_000 });
  await page.waitForLoadState();
  await expectNoPhpErrors(page, 'attack result');
  await expect(page.locator('#attacks')).toBeVisible();
  // A successful defacement offers a form to rewrite the victim's description.
  const text = page.locator('form[action*="chtext"] textarea[name="text"]');
  if (await text.count()) {
    await text.fill('Diese Seite wurde gehackt.');
    await submit(page, 'form[action*="chtext"] input[type="submit"]', 'saving the defaced description');
  }
}

test('players can attack each other', async ({ page }) => {
  test.setTimeout(240_000);
  let sid = await login(page, alice);
  await attack(page, sid, `TARGET 10.47.${ips[bob.nick]}\nREMOTE SCAN\nMSG { Hallo Bob }`, 'REMOTE SCAN');
  await expectNoGameError(page, 'attack result');
  await visit(page, `/cluster.php?page=battles&sid=${sid}`);
  await expect(page.locator('body')).toContainText('Remote Scan');

  sid = await login(page, bob);
  await visit(page, `/mail.php?m=start&sid=${sid}`);
  await attack(page, sid, `TARGET 10.47.${ips[alice.nick]}\nREMOTE SMASH CPU`, 'SMASH');
  await expectNoGameError(page, 'attack result');
  await visit(page, `/game.php?page=start&sid=${sid}`);

  // Only cluster officers may read the battle log.
  sid = await login(page, alice);
  await visit(page, `/cluster.php?page=battles&sid=${sid}`);
  await expect(page.locator('body')).toContainText('Remote Smash');
  await visit(page, `/mail.php?m=start&sid=${sid}`);
  await visit(page, `/game.php?page=pc&sid=${sid}`);
});

test('a cluster can run a distributed attack', async ({ page }) => {
  // The game master's PC (created by the installer) is the target.
  const target = '10.47.92.1';
  let sid = await login(page, alice);
  // The start page recalculates whether Distributed Attacks are available.
  await visit(page, `/game.php?page=start&sid=${sid}`);
  await visit(page, `/distrattack.php?page=list&sid=${sid}`);
  await submit(page, 'a[href*="page=create"]', 'new distributed attack');
  await page.fill('form[action*="create_submit"] input[name="ip"]', target);
  await page.check('form[action*="create_submit"] input[name="t"][value="cpu"]');
  await submit(page, 'form[action*="create_submit"] input[type="submit"]', 'checking the distributed attack');
  await expectNoGameError(page, 'distributed attack target');
  await submit(page, 'form[action*="create_final"] input[type="submit"]', 'creating the distributed attack');
  await visit(page, `/distrattack.php?page=list&sid=${sid}`);
  await expect(page.locator('body')).toContainText(target);

  sid = await login(page, bob);
  await visit(page, `/game.php?page=start&sid=${sid}`);
  await visit(page, `/distrattack.php?page=list&sid=${sid}`);
  await submit(page, 'a[href*="page=join&"]', 'joining form');
  await submit(page, 'form[action*="page=join2"] input[type="submit"]', 'joining the distributed attack');
  await expectNoGameError(page, 'joining the distributed attack');

  sid = await login(page, alice);
  await visit(page, `/distrattack.php?page=list&sid=${sid}`);
  await expect(page.locator('body')).toContainText(bob.nick);
  await submit(page, 'a[href*="page=exec"]', 'running the distributed attack');
  // Success depends on the strength of both sides; either result is a valid outcome.
  await expect(page.locator('#cluster')).toContainText(/Erfolg!|Fehlgeschlagen!/);
  await expect(page.locator('body')).not.toContainText('N00b-Schutz');
  await visit(page, `/distrattack.php?page=list&sid=${sid}`);
  await visit(page, `/cluster.php?page=battles&sid=${sid}`);
});

test('every weapon can be used', async ({ page }) => {
  test.setTimeout(300_000);
  // Success depends on chance and on both PCs, so only errors are checked here.
  const sid = await login(page, ADMIN);
  const target = `TARGET 10.47.${ips[bob.nick]}`;
  for (const [script, weapon] of [
    ['REMOTE BLOCK', /block/i],
    ['TROJAN TRANSFER', /trojaner/i],
    ['TROJAN DEACTIVATE FIREWALL', /trojaner/i],
    ['TROJAN DEFACEMENT', /trojaner/i],
    ['REMOTE SMASH SDK', /smash/i],
    ['REMOTE HIJACK', /hijack/i],
  ] as const) {
    await attack(page, sid, `${target}\n${script}`, weapon);
  }
  await visit(page, `/game.php?page=start&sid=${sid}`);
  await visit(page, `/game.php?page=pcs&sid=${sid}`);

  // The victim still plays normally (a hijacked player gets a new PC).
  const bobSid = await login(page, bob);
  for (const p of ['game.php?page=start', 'game.php?page=pc', 'mail.php?m=start', 'game.php?page=subnet']) {
    await visit(page, `/${p}&sid=${bobSid}`);
  }
});

test('address book, options and ranking work', async ({ page }) => {
  const sid = await login(page, alice);
  await visit(page, `/abook.php?page=admin&sid=${sid}`);
  await page.fill('form[action*="action=add"] input[name="user"]', bob.nick);
  await submit(page, 'form[action*="action=add"] input[type="submit"]', 'adding to address book');
  await visit(page, `/abook.php?page=admin&sid=${sid}`);
  await expect(page.locator('body')).toContainText(bob.nick);

  await visit(page, `/user.php?a=config&sid=${sid}`);
  await page.fill('input[name="ort"]', 'Berlin');
  await page.fill('textarea[name="aboutme"]', 'Ich spiele HackTheNet.');
  await page.check('input[name="sex"][value="w"]');
  await submit(page, 'form[action*="saveconfig"] input[type="submit"]', 'saving options');
  await visit(page, `/user.php?a=config&sid=${sid}`);
  await expect(page.locator('input[name="ort"]')).toHaveValue('Berlin');

  await visit(page, `/ranking.php?m=ranking&sid=${sid}`);
  await page.fill('form[action*="m=search"] input[name="user"]', bob.nick);
  await submit(page, 'form[action*="m=search"] input[type="submit"]', 'ranking search');
  await expect(page.locator('body')).toContainText(bob.nick);
  await submit(page, `a:has-text("${bob.nick}")`, 'user profile');
  await expect(page.locator('body')).toContainText(bob.nick);
});

