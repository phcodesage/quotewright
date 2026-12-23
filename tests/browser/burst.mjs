// Opens several demos at the same moment. Every one has to work.
// Usage: node tests/browser/burst.mjs http://localhost:8000 [how many]
const [base = 'http://localhost:8000', count = '8'] = process.argv.slice(2);

async function visitor() {
    const page = await fetch(base);
    const cookies = page.headers.getSetCookie().map((cookie) => cookie.split(';')[0]);
    const token = cookies.find((cookie) => cookie.startsWith('XSRF-TOKEN=')).slice('XSRF-TOKEN='.length);

    return { Accept: 'application/json', Cookie: cookies.join('; '), 'X-XSRF-TOKEN': decodeURIComponent(token) };
}

const visitors = await Promise.all(Array.from({ length: Number(count) }, visitor));
const answers = await Promise.all(visitors.map((headers) => fetch(`${base}/api/demo`, { method: 'POST', headers })));
const statuses = answers.map((answer) => answer.status);

console.log(statuses.join(' '));
process.exitCode = statuses.every((status) => status === 201) ? 0 : 1;
