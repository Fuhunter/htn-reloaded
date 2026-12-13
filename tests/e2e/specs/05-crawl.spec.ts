import { findPhpErrors, loadState, login, test, expect, watchPage } from '../helpers';

/**
 * Logs in as a player and follows every in-game link that does not log out or
 * delete something. Every page must render without PHP errors, server errors or
 * JavaScript errors.
 */

// Links the crawler must not follow (they end the session or destroy data).
const SKIP = [
  /logout/i,
  /[?&](a|m|action|mode|page)=[a-z0-9_]*(del|lock|kill|leave|quit|rem|move|drop|abort|cancel|dissolve|reset|clear|inactives|save)/i,
  /admin\//,
  /derefer\.php/,
  /\.(png|gif|jpg|css|js|ico)(\?|$)/,
];

async function crawl(page, startUrl: string, maxPages: number) {
  const origin = new URL(startUrl).origin;
  const seen = new Set<string>();
  const queue = [startUrl];
  const problems: string[] = [];
  const key = (u: string) => {
    const url = new URL(u);
    url.searchParams.delete('sid');
    url.searchParams.delete('rnd');
    url.searchParams.delete('ok');
    url.searchParams.delete('error');
    url.hash = '';
    return url.toString();
  };
  while (queue.length && seen.size < maxPages) {
    const url = queue.shift()!;
    const k = key(url);
    if (seen.has(k)) continue;
    seen.add(k);
    const res = await page.goto(url);
    if (!res) continue;
    if (res.status() >= 500) problems.push(`${res.status()} ${url}`);
    const html = await page.content();
    for (const e of findPhpErrors(html)) problems.push(`${url}\n    ${e}`);
    const hrefs: string[] = await page.$$eval('a[href]', (as) => as.map((a) => (a as HTMLAnchorElement).href));
    for (const href of hrefs) {
      if (!href.startsWith(origin) || !href.includes('.php')) continue;
      if (SKIP.some((re) => re.test(href))) continue;
      if (!seen.has(key(href))) queue.push(href);
    }
  }
  return { problems, visited: seen.size };
}

test('every in-game page reachable by links renders without errors', async ({ page }) => {
  test.setTimeout(600_000);
  const state = loadState();
  const player = state.players![0];
  const w = watchPage(page);
  const sid = await login(page, player);
  const { problems, visited } = await crawl(page, page.url(), 400);
  console.log(`crawled ${visited} pages as ${player.nick} (sid ${sid})`);
  expect(problems, problems.join('\n')).toEqual([]);
  expect(w.jsErrors).toEqual([]);
});

test('every admin-reachable in-game page renders without errors', async ({ page }) => {
  test.setTimeout(600_000);
  const state = loadState();
  const w = watchPage(page);
  await login(page, state.admin!);
  const { problems, visited } = await crawl(page, page.url(), 400);
  console.log(`crawled ${visited} pages as admin`);
  expect(problems, problems.join('\n')).toEqual([]);
  expect(w.jsErrors).toEqual([]);
});
