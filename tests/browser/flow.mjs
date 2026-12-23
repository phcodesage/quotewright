// Uses the app the way a person would, on a computer and on a phone:
// take a call, quote it, accept it as the customer, then book and finish the job.
// Usage: node tests/browser/flow.mjs http://localhost:8000
import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const base = process.argv[2] ?? 'http://localhost:8000';
const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || undefined, args: process.env.CHROME_ARGS?.split(' ') });

async function flow(name, device) {
    // A device in Manila, so any time shown in the wrong zone would be caught.
    const context = await browser.newContext({ ...device, timezoneId: 'Asia/Manila', locale: 'en-AU' });
    const page = await context.newPage();
    const problems = [];
    page.on('pageerror', (error) => problems.push(String(error)));
    page.on('response', (response) => response.status() >= 500 && problems.push(`${response.status()} ${response.url()}`));
    context.on('page', (other) => other.on('pageerror', (error) => problems.push(String(error))));

    const fits = async (where, on = page) => {
        const extra = await on.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        assert.equal(extra, 0, `${where} is ${extra}px too wide on ${name}`);
    };

    await page.goto(base);
    await page.getByRole('button', { name: 'Open the demo' }).click();
    await page.getByRole('heading', { name: 'With customers' }).waitFor();
    await fits('the board');

    // Take a call and quote it
    await page.getByRole('link', { name: 'Take a call' }).click();
    await page.getByRole('button', { name: 'Save request' }).click();
    await page.getByText('Enter a name.').waitFor();
    await page.getByLabel('Customer').fill('Wren Halloran');
    await page.getByLabel('Suburb').fill('Mayfield');
    await page.getByLabel('What do they need?').fill('Workshop lights');
    await page.getByRole('button', { name: 'Save and quote it' }).click();

    await page.getByLabel('Description').fill('LED batten');
    await page.getByLabel('Qty').fill('4');
    await page.getByLabel('Price').fill('112.50');
    await page.getByRole('button', { name: 'Add a line' }).click();
    await page.getByLabel('Description').nth(1).fill('Dimmer');
    await page.getByLabel('Price').nth(1).fill('80');
    await page.getByLabel('Optional extra').nth(1).check();
    await page.locator('.sums').getByText('$495.00').waitFor(); // 450 + GST, without the extra
    await fits('the quote form');
    await page.getByRole('button', { name: 'Save draft' }).click();

    await page.getByRole('button', { name: 'Mark as sent' }).click();
    const opened = context.waitForEvent('page');
    await page.getByRole('link', { name: "Open the customer's page" }).click();
    const customer = await opened;

    // The customer adds the extra and accepts
    await customer.getByLabel('Add Dimmer').check();
    assert.equal(await customer.locator('#total').innerText(), '$583.00');
    await fits("the customer's page", customer);
    await customer.getByLabel('Your name').fill('Wren');
    await customer.getByRole('button', { name: 'Accept' }).click();
    await customer.getByText('Thanks, Wren.').waitFor();
    assert.match(await customer.locator('#total').innerText(), /\$583\.00/);

    // Book it, then see it through
    await page.reload();
    await page.getByRole('link', { name: 'Book the job' }).click();
    const day = await page.evaluate(async () => (await (await fetch('/api/board')).json()).data.monday);
    await page.getByLabel('Starts').fill(`${day}T05:15`);
    await page.getByLabel("Who's going").fill('Asha');
    await page.getByRole('button', { name: 'Book it' }).click();
    const job = page.locator('.week li').first().getByRole('button', { name: /Workshop lights/ });
    await job.waitFor();
    assert.match(await job.innerText(), /5:15 am/);
    await fits('jobs');
    await job.click();
    await page.getByRole('button', { name: 'Start job' }).click();
    await job.getByText('On site').waitFor();
    await job.click();
    await page.getByRole('button', { name: 'Mark as done' }).click();
    await job.getByText('Done').waitFor();

    // Search, a missing page, and signing out in another tab
    await page.getByRole('link', { name: 'Quotes', exact: true }).click();
    await page.getByLabel('Search quotes').fill('wren');
    await page.locator('.ledger li').filter({ hasText: 'Workshop lights' }).waitFor();
    await page.waitForFunction(() => document.querySelectorAll('.ledger li').length === 1);
    await page.goto(`${base}/quotes/999999`);
    await page.getByRole('alert').waitFor();
    await context.clearCookies();
    await page.goto(`${base}/quotes`);
    await page.getByRole('button', { name: 'Open the demo' }).waitFor();

    assert.deepEqual(problems, []);
    await context.close();
    console.log(`${name}: ok`);
}

try {
    await Promise.all([
        flow('computer', { viewport: { width: 1366, height: 860 } }),
        flow('phone', { viewport: { width: 360, height: 740 }, isMobile: true, hasTouch: true }),
    ]);
} finally {
    await browser.close();
}
