# Bugs and slow spots found while testing

These came up while this sample app was being built and tested in December 2026. None were put there on purpose, and none come from client work. Each fix is its own commit.

| What went wrong | Before | After |
| --- | --- | --- |
| Several people opening a demo at once | 3 to 6 of 10 got a 500 error | All 10 work |
| First deploy on Render | The app built but never started | Starts |
| First click in new Chrome | The page went blank | Works |
| List of sent quotes | 27 queries | 8 queries |
| Customer list, 24,000 quotes in the database | 114 ms | 4 ms |
| Opening the first demo at free-plan speed | 3.9 s | 1.5 s |

## "Database is locked"

**Cause:** Laravel's rate limiter kept its counter in the database. It reads the counter and then writes it in one transaction. SQLite only asks for the write lock at the write, and if someone else has it by then, SQLite refuses straight away instead of waiting.

**Fix:** the counter lives in a file now. On PHP 8.4, transactions also take the lock when they start, so they wait their turn. PHP 8.3 ignores that setting, so taking a call, which looks the customer up first, now does that before its transaction starts.

**Stays fixed:** `tests/browser/burst.mjs` opens eight demos at once, then takes calls in all of them, on every push.

## Blank page after the first click

**Cause:** a React effect returned the result of `window.scrollTo`. That used to be nothing. In Chrome 161 it's a promise, and React treats whatever an effect returns as a clean-up function. Calling it threw an error, and React removed the page.

**Fix:** the effect returns nothing. If any screen ever fails to draw, the app now says so and links back to the board.

**Stays fixed:** `tests/browser/flow.mjs` clicks through a whole job in Chrome.

## Built on Render, but never started

**Cause:** the FrankenPHP image marks its program as allowed to use ports below 1024. Render doesn't give containers that permission, and Linux won't run a program that asks for one it can't have. The log said "Operation not permitted". Docker on the development machine and on GitHub does allow it, so every check had passed.

**Fix:** the app uses port 10000 and never needed the permission, so the Dockerfile takes it off.

**Stays fixed:** the container check on GitHub now runs with every extra permission removed.

## One extra query for every sent quote

**Cause:** checking whether a quote has run out needs the business's time zone, and every row fetched the same business again.

**Fix:** the business is loaded once with the list. Loading a relation row by row is now an error outside production.

**Stays fixed:** a test checks that ten quotes take the same number of queries as one.

## Slow customer list

**Cause:** Laravel's `constrained()` adds a foreign key, but SQLite and Postgres don't index it. Each customer's row read the whole quotes table twice.

**Fix:** indexes on the columns the lists filter on. The first try, on the customer alone, only got to 41 ms, because SQLite picked a different index for one of the two sums. Starting with the business and then the customer fixed both.

## Slow first demo

**Cause:** mostly bcrypt, hashing a random password that nobody is ever given. Quote lines were also saved one query at a time.

**Fix:** demo users have no password, and each quote's lines go in together.

## Smaller ones

- On phones, quote lines were squeezed into the left of the page. The rows were grids inside something that was still a table.
- With more than five requests waiting, "See all" on the board opened the form for a new one. There's a proper list now, and requests can be cleared from it.

## How it was measured

Queries and times are for one request on the development machine, the middle of nine runs, with 20 businesses, 24,000 quotes and 96,000 quote lines. The demo time is from the app's container held to 0.1 of a CPU and 512 MB, which is the size of Render's free plan. A real server will give different times.
