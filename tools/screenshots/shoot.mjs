// Takes the screenshots for the README and the finals write-up: every screen as a phone
// (390 × 844 at scale 2), and the owner's screens and the reports as a laptop (1366 × 768) too.
// It drives the installed Chrome through puppeteer-core and signs in as each role with the demo logins. It finds the
// orders it shows through the pages' own links, so it works on any run of database/demo-data.php.
//
// Usage, with Apache and MySQL running and the demo data loaded:
//   cd tools/screenshots
//   npm install
//   node shoot.mjs               every screen, into docs/screenshots/
//   node shoot.mjs staff-pay     only the screens whose name contains "staff-pay"
// CHROME overrides Chrome's path, and BASE the app's address.
// It only reads: the forms it fills in (New order, the self-service sale) are never sent.

import puppeteer from 'puppeteer-core';
import { mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const CHROME = process.env.CHROME || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const BASE = (process.env.BASE || 'http://localhost/angel-laundry/').replace(/\/?$/, '/');
const OUT = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'docs', 'screenshots');
const only = process.argv[2] || '';

const PHONE = { width: 390, height: 844, deviceScaleFactor: 2, isMobile: true, hasTouch: true };
const LAPTOP = { width: 1366, height: 768, deviceScaleFactor: 1 };

// The demo logins (README, "Demo logins"). Liza Manalo is one of the two fixed demo customers.
const LOGINS = {
  owner: { username: 'owner', password: 'angel-owner-2026' },
  staff: { username: 'staff', password: 'angel-staff-2026' },
  customer: { account_no: 'WASH-2345', pin: '0123', contact: '09175550123' },
};

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
let failed = 0;

// Signs a role in, in its own browser context, so each role keeps its own cookies.
async function signIn(browser, role) {
  const context = await browser.createBrowserContext();
  const page = await context.newPage();
  if (role === 'customer') {
    await page.goto(BASE);
    await page.type('[name=account_no]', LOGINS.customer.account_no);
    await page.type('[name=pin]', LOGINS.customer.pin);
  } else {
    await page.goto(BASE + 'login.php');
    await page.type('[name=username]', LOGINS[role].username);
    await page.type('[name=password]', LOGINS[role].password);
  }
  await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
  if (!page.url().startsWith(BASE + role + '/')) {
    throw new Error(`Couldn't sign in as ${role} (ended on ${page.url()}). Is the demo data loaded?`);
  }
  await page.close();
  return context;
}

// Saves one screen as <name>-phone.png, and as <name>-laptop.png too when laptop is true. prepare(page) runs
// after the page loads, to fill in a form or wait for something.
async function shoot(context, name, path, { laptop = false, prepare = null } = {}) {
  if (!name.includes(only)) return;
  if (path === null) {
    console.log(`SKIP ${name}: no order fits this screen in the data.`);
    return;
  }
  const sizes = laptop ? [['phone', PHONE], ['laptop', LAPTOP]] : [['phone', PHONE]];
  for (const [size, viewport] of sizes) {
    const file = `${name}-${size}.png`;
    const page = await context.newPage();
    try {
      await page.setViewport(viewport);
      await page.emulateMediaFeatures([{ name: 'prefers-reduced-motion', value: 'reduce' }]);
      await page.goto(BASE + path, { waitUntil: 'networkidle0' });
      if (prepare) await prepare(page);
      await page.evaluate(() => document.fonts.ready);
      await sleep(250); // let the page settle: the clock, the held total
      await page.screenshot({ path: join(OUT, file) });
      console.log(`saved ${file}  <-  ${path}`);
    } catch (error) {
      failed++;
      console.log(`FAIL ${file}: ${error.message}`);
    } finally {
      await page.close(); // closing skips the page's "leave without saving?" question
    }
  }
}

// Sets a counted line to n, as n taps on its + button would: order-form.js recounts on the box's input event.
// Setting the box, rather than clicking, leaves no button showing a hover tint in the picture.
async function count(page, itemName, n) {
  await page.evaluate((itemName, n) => {
    const label = [...document.querySelectorAll('.item-row .item-name')].find((l) => l.textContent.trim() === itemName);
    if (!label) throw new Error(`No line named ${itemName}.`);
    const box = document.getElementById(label.htmlFor);
    box.value = String(n);
    box.dispatchEvent(new Event('input', { bubbles: true }));
  }, itemName, n);
}

// The orders on the staff home's tabs: each one's group (overdue, in-progress, ready-for-pickup, unclaimed) and
// which actions its details page offers. The Overdue tab is read first, so a late order counts as overdue rather
// than in progress, as when the home showed one list (before the tabs of 2026-12-10). The details pages are fetched
// in the signed-in page, so they come back as staff see them.
async function staffOrders(context) {
  const page = await context.newPage();
  const groups = new Map(); // id => its group, from the first tab it is on
  for (const tab of ['?show=overdue', '', '?show=ready-for-pickup', '?show=unclaimed']) {
    await page.goto(BASE + 'staff/' + tab);
    const onTab = await page.evaluate(() => [...document.querySelectorAll('a[href*="orders/view.php?id="]')]
      .map((a) => [Number(new URL(a.href).searchParams.get('id')), a.closest('section.order-group')?.id ?? '']));
    for (const [id, group] of onTab) {
      if (!groups.has(id)) groups.set(id, group);
    }
  }
  const orders = await page.evaluate(async (pairs) => {
    const offers = (html, page, id) => new RegExp(`staff/${page}\\.php\\?id=${id}(?!\\d)`).test(html);
    const found = [];
    for (const [id, group] of pairs) {
      const html = await (await fetch(`../orders/view.php?id=${id}`)).text();
      found.push({ id, group, pay: offers(html, 'pay', id), release: offers(html, 'release', id),
        edit: offers(html, 'order-edit', id), correct: offers(html, 'correct', id) });
    }
    return found;
  }, [...groups]);
  await page.close();
  return orders;
}

// The first link on a page that matches selector, as a path inside the app, or null.
async function firstLink(context, path, selector) {
  const page = await context.newPage();
  await page.goto(BASE + path);
  const href = await page.$eval(selector, (a) => a.href).catch(() => null);
  await page.close();
  return href === null ? null : href.slice(BASE.length);
}

mkdirSync(OUT, { recursive: true });
const browser = await puppeteer.launch({ executablePath: CHROME, headless: true, args: ['--hide-scrollbars'] });
try {
  // Before signing in: the two sign-in pages, and the shop's rules and reminders.
  const visitor = await browser.createBrowserContext();
  await shoot(visitor, 'public-customer-signin', '');
  await shoot(visitor, 'public-staff-signin', 'login.php');
  await shoot(visitor, 'public-rules', 'rules.php');

  // The customer: their laundry, and the e-receipt of the newest order in their history, so it agrees with the home
  // shot and shows a payment (an active order may still be unpaid).
  const customer = await signIn(browser, 'customer');
  await shoot(customer, 'customer-home', 'customer/');
  await shoot(customer, 'customer-receipt', await firstLink(customer, 'customer/', 'section[aria-labelledby="past-title"] a[href*="customer/receipt.php"]'));

  // The staff member at the counter. Each screen that needs an order takes the first one on the staff home that
  // fits its usual moment, else any that offers the action: a paid order Ready for Pickup to release (and for
  // Details), an unpaid one Ready for Pickup to pay, and an order In Progress to edit (unpaid) or correct (paid).
  const staff = await signIn(browser, 'staff');
  const orders = await staffOrders(staff);
  const pick = (...tests) => {
    for (const fits of tests) {
      const order = orders.find(fits);
      if (order) return order.id;
    }
    return null;
  };
  const ready = (o) => o.group === 'ready-for-pickup';
  const inProgress = (o) => o.group === 'in-progress';
  const newest = orders.length === 0 ? null : Math.max(...orders.map((o) => o.id));
  const releasable = pick((o) => ready(o) && o.release && !o.pay, (o) => o.release && !o.pay, (o) => o.release);
  const payable = pick((o) => ready(o) && o.pay, (o) => o.pay);
  const editable = pick((o) => inProgress(o) && o.edit, (o) => o.edit);
  const correctable = pick((o) => inProgress(o) && o.correct, (o) => o.correct);
  const at = (page, id) => (id === null ? null : `${page}?id=${id}`);

  await shoot(staff, 'staff-home', 'staff/');
  await shoot(staff, 'staff-order-new', 'staff/order-new.php', {
    // A returning customer's number, the lookup's answer, and two loads of Regular Full Service.
    prepare: async (page) => {
      await page.type('#contact_no', LOGINS.customer.contact);
      await page.waitForSelector('#contact_no-hint[data-state="found"]');
      await count(page, 'Regular Full Service', 2);
      await page.evaluate(() => document.activeElement.blur());
    },
  });
  await shoot(staff, 'staff-order-new-ready', 'staff/order-new.php', {
    // The same order further down: its promised ready time, Tomorrow at 9:00 AM.
    prepare: async (page) => {
      await page.type('#contact_no', LOGINS.customer.contact);
      await page.waitForSelector('#contact_no-hint[data-state="found"]');
      await count(page, 'Regular Full Service', 2);
      await page.click('input[name="ready_day"][value="tomorrow"]');
      await page.select('#ready_time', '09:00');
      await page.evaluate(() => {
        document.activeElement.blur();
        document.getElementById('more-title').scrollIntoView({ block: 'start' });
        window.scrollBy(0, -16);
      });
    },
  });
  await shoot(staff, 'staff-receipt', at('staff/receipt.php', newest));
  await shoot(staff, 'staff-receipt-conditions', at('staff/receipt.php', newest), {
    // The same e-receipt further down: the conditions the SRS puts on it (p.6).
    prepare: async (page) => {
      await page.evaluate(() => {
        document.getElementById('receipt-conditions-title').scrollIntoView({ block: 'start' });
        window.scrollBy(0, -16);
      });
    },
  });
  await shoot(staff, 'staff-order-details', at('orders/view.php', releasable));
  await shoot(staff, 'staff-pay', at('staff/pay.php', payable));
  await shoot(staff, 'staff-release', at('staff/release.php', releasable));
  await shoot(staff, 'staff-order-edit', at('staff/order-edit.php', editable));
  await shoot(staff, 'staff-correct', at('staff/correct.php', correctable));
  await shoot(staff, 'staff-selfservice', 'staff/selfservice-new.php', {
    prepare: async (page) => {
      await count(page, 'Regular Wash', 1);
      await count(page, 'Regular Dry', 1);
    },
  });
  await shoot(staff, 'staff-customers', `staff/customers.php?contact=${LOGINS.customer.contact}`);
  await shoot(staff, 'staff-history', 'orders/');
  await shoot(staff, 'staff-daily-report', 'reports/daily.php');
  await shoot(staff, 'staff-weekly-report', 'reports/weekly.php');

  // The owner, on a phone and on a laptop. The order shown is the latest one on the dashboard's list of
  // corrections, voids and cancellations, so its details carry a reason.
  const owner = await signIn(browser, 'owner');
  const changed = await firstLink(owner, 'owner/', '.dash-changes a[href*="orders/view.php?id="]');
  await shoot(owner, 'owner-dashboard', 'owner/', { laptop: true });
  await shoot(owner, 'owner-open-orders', 'owner/open.php', { laptop: true });
  await shoot(owner, 'owner-prices', 'owner/prices.php', { laptop: true });
  await shoot(owner, 'owner-staff-account', 'owner/staff.php', { laptop: true });
  await shoot(owner, 'owner-history', 'orders/', { laptop: true });
  await shoot(owner, 'owner-order-details', changed ?? at('orders/view.php', releasable), { laptop: true });
  await shoot(owner, 'owner-daily-report', 'reports/daily.php', { laptop: true });
  await shoot(owner, 'owner-weekly-report', 'reports/weekly.php', { laptop: true });
} finally {
  await browser.close();
}

console.log(failed === 0 ? `Done: the screenshots are in ${OUT}` : `${failed} screenshot(s) failed.`);
process.exit(failed === 0 ? 0 : 1);
