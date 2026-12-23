// Opens several demos at the same moment, then takes a call in each of them at
// the same moment. Every one has to work.
// Usage: node tests/browser/burst.mjs http://localhost:8000 [how many]
const [base = 'http://localhost:8000', count = '8'] = process.argv.slice(2);

async function visitor() {
    const page = await fetch(base);
    const cookies = cookiesFrom(page);
    const token = cookies.find((cookie) => cookie.startsWith('XSRF-TOKEN=')).slice('XSRF-TOKEN='.length);

    return { Accept: 'application/json', Cookie: cookies.join('; '), 'X-XSRF-TOKEN': decodeURIComponent(token) };
}

const cookiesFrom = (response) => response.headers.getSetCookie().map((cookie) => cookie.split(';')[0]);
const post = (headers, path, body) => fetch(`${base}/api/${path}`, {
    method: 'POST', headers: { ...headers, 'Content-Type': 'application/json' }, body: JSON.stringify(body),
});
const report = (what, answers) => {
    const statuses = answers.map((answer) => answer.status);
    console.log(`${what}: ${statuses.join(' ')}`);
    if (statuses.some((status) => status !== 201)) process.exitCode = 1;
};

const visitors = await Promise.all(Array.from({ length: Number(count) }, visitor));
const demos = await Promise.all(visitors.map((headers) => post(headers, 'demo', {})));
report('demos', demos);

const signedIn = demos.filter((demo) => demo.ok).map((demo) => {
    const cookies = cookiesFrom(demo);
    const token = cookies.find((cookie) => cookie.startsWith('XSRF-TOKEN=')).slice('XSRF-TOKEN='.length);
    return { Accept: 'application/json', Cookie: cookies.join('; '), 'X-XSRF-TOKEN': decodeURIComponent(token) };
});
const call = (n) => ({ customer_name: `Caller ${n}`, title: 'Test call', source: 'phone' });
report('calls', await Promise.all(signedIn.flatMap((headers) => [1, 2, 3].map((n) => post(headers, 'enquiries', call(n))))));
