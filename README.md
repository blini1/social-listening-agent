# Social Listening

Laravel app for the social listening task. It searches public Bluesky posts about a new baby, buying a house, losing a parent, or starting a business, then suggests a reply. Replies stay in the app until someone reviews them. Bluesky search does not need an API key.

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

Email `test@example.com`, password `password`.

## Running

```bash
php artisan serve
```

Open the URL printed by the server and sign in. With only that server running, a frontend change needs `npm run build` before a reload.

For local frontend work, run `npm run dev` in a second terminal. Vite then reloads the page for you, so you do not build on every change.

## Tests

```bash
composer test
```

That formats PHP, runs PHPStan, and runs the Pest suite. The tests use SQLite in memory.
