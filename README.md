# Quotewright

A sample app for a small trade business: take a call, write the quote, let the customer accept it on their own page, and book the job.

It's built with Laravel 13, React 19 and a little jQuery. The business, customers and prices are made up.

## What it does

- **Board:** requests to quote, drafts, quotes with customers, jobs to book, and the week ahead.
- **Quotes:** line items, optional extras, GST and a total that updates as you type.
- **The customer's page:** a private link where they tick the extras they want, then accept or decline. No sign-in.
- **Jobs:** accepted quotes become jobs. Give each one a day, a time and a crew.
- **Demo:** each visitor gets their own copy of the sample data, so nobody sees anyone else's changes. Copies older than a day are cleared.

Once a quote is marked as sent, its customer page can be opened. The app doesn't send email.

## Run it

You need PHP 8.3 or newer with SQLite, Composer, and Node 22.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
npm run build
php artisan serve
```

Open http://localhost:8000 and choose **Open the demo**.

## Check it

```sh
php artisan test     # the API, the customer's page, dates and money
npm test             # the money maths again, in JavaScript
vendor/bin/pint --test

# with the app running
node tests/browser/burst.mjs http://localhost:8000    # eight visitors at once
node tests/browser/flow.mjs http://localhost:8000     # a whole job, on a computer and a phone
```

The last one needs `npx playwright install chromium` once.

GitHub runs all of these on every push, with the last two against the finished container on 512 MB of memory.

[docs/fixes.md](docs/fixes.md) lists the bugs and slow spots that testing turned up, with the cause, the fix and the numbers before and after.

## Where things are

| Part | Place |
| --- | --- |
| API routes | `routes/api.php` |
| Saving quotes, customer answers, demo data | `app/Services` |
| Money, in whole cents | `app/Support/QuoteTotals.php` and `resources/js/lib/money.js`, tested against the same cases |
| Keeping businesses apart | `app/Models/Concerns/BelongsToBusiness.php` |
| React screens | `resources/js/screens` |
| Customer's page (Blade and jQuery) | `resources/views/customer-quote.blade.php`, `resources/js/customer-quote.js` |

## Put it on Render

1. In the Render dashboard, choose **New**, then **Web Service**.
2. Connect this repository and choose **Docker** as the language.
3. Pick the **Free** plan and deploy.

There's nothing to fill in. The app makes its own key when it starts, and reads its own address from Render. If your dashboard offers **Blueprint**, `render.yaml` sets up the same service.

On the free plan the app sleeps after 15 minutes without visitors and takes about a minute to wake. Its database is made fresh each time it starts, so demos don't outlast a restart. That's fine for a demo. For real customers, use a paid plan with Postgres.
