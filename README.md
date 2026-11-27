# Social Listening

Laravel app for the social listening task. It searches public Bluesky posts about a new baby, buying a house, losing a parent, or starting a business, then suggests a reply. Replies stay in the app until someone reviews them. Nothing is posted to Bluesky. Bluesky search does not need an API key.

## Requirements

- PHP 8.3 or newer
- Composer
- Node 22.18 or newer
- MySQL

## Setup

```bash
composer setup
```

That installs PHP and Node dependencies, copies `.env` when it is missing, generates the app key, runs migrations, and builds the frontend.

Create the MySQL database named in `.env` (`social_listening` by default), then run the migrations again if setup ran before the database existed:

```bash
php artisan migrate
```

A local account:

```bash
php artisan db:seed
```

Email `test@example.com`, password `password`. Run the seeder once. A second run fails because the account already exists.

### Drafted replies

Add an OpenAI key to `.env` to have a reply drafted from each post's text:

```
OPENAI_API_KEY=
OPENAI_STORE=false
```

Without a key, replies come from the templates in `app/Listening/SuggestReply.php`. Each account can also turn drafting off under Settings, Listening.

## Running

Run these in two terminals:

```bash
php artisan serve
php artisan queue:work
```

Open the URL printed by the server and sign in. A search saves the posts right away. The queue worker then writes a reply for each new post, and the page shows them as they are ready. Without the worker, posts are saved but no reply appears.

Restart both after changing `.env`. A running worker keeps the settings it started with.

With only those two running, a frontend change needs `npm run build` before a reload. For local frontend work, run `npm run dev` in a third terminal. Vite then reloads the page for you.

## Settings

Under Settings, Listening, each account chooses:

- whether replies are drafted or come from the templates
- how many posts a search returns: 5, 10, 20, or 50
- how far back a search looks: 1, 3, 7, or 30 days, or any time

Fewer posts make a search faster and send fewer drafting requests.

## Tests

```bash
composer test
```

That clears the config cache, formats PHP, runs PHPStan, and runs the Pest suite. The tests use SQLite in memory and never call Bluesky or OpenAI.

Use `composer test` rather than `php artisan test`. If the config is cached, `php artisan test` reads your `.env` and runs the tests against your MySQL database, which empties it. Run `php artisan optimize:clear` after `php artisan optimize` or `config:cache`.
