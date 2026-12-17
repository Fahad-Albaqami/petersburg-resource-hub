# Petersburg Resource Hub

A website that helps people in Petersburg, Virginia find food, housing, health care, money help, jobs and places to volunteer.

I first built this in 2022 as my senior project for my Computer Science degree at Virginia State University. The idea came from my professor; the code and documents were mine. In December 2026 I rebuilt it in modern PHP with the help of Claude, an AI assistant, to fix its security problems and finish the parts that were incomplete.

![The home page: a street of six colored rowhouses, one for each kind of help](docs/home.png)

## What it does

- **Visitors** pick a kind of help or search, then call or visit the website of a service. No account is needed.
- **Members** can create an account, sign in and see their profile.
- **Admins** read contact messages, add, edit and delete resources (with pictures), and choose who else is an admin. They can also start a listing from a website address: the crawler suggests the name, description, phone, email and street address, and the admin checks them before adding it.

![The admin page that lists resources](docs/admin.png)

## Run it

With Docker:

```sh
docker compose up --build
```

Open http://localhost:8080. To create your admin account, run this in a second terminal:

```sh
docker compose exec app php bin/create-admin.php
```

Without Docker, you need PHP 8.3 with the `curl`, `dom`, `gd`, `mbstring` and `pdo_sqlite` extensions. This uses a small SQLite file instead of MySQL:

```sh
php bin/setup.php
php bin/create-admin.php
php -S localhost:8080 -t public public/index.php
```

## What changed from 2022

| 2022 version | This version |
| --- | --- |
| Anyone could delete resources and messages without signing in | One check in `App::dispatch()` protects every admin page |
| Form input was pasted into SQL (SQL injection) | Every value goes through a prepared statement |
| Passwords stored as MD5 | Passwords stored with bcrypt, at least 10 characters |
| Text from visitors printed as HTML (script injection) | All output is escaped, with a Content Security Policy as a second layer |
| No protection against forged forms | Every form that saves or changes something carries a secret token |
| Unlimited password guesses | Five wrong tries, then a 15 minute wait |
| "Add resource" did not save, and editing erased a field | Both work and have tests |
| The Users page was empty | Lists users and manages admin access |
| No database file, so nobody else could run it | Tables and sample listings are created for you |
| The crawler saved raw HTML, could read the server's own files, and anyone could start it | Admins only, one site, five pages, no private addresses, follows `robots.txt`, and returns facts to check |
| Showed other websites' pages inside this one | Links to them instead |
| Stock photos and a dashboard template | Original drawings and styles |

## How it is built

Plain PHP 8.3 with no framework, so each part is easy to see.

```
public/       The only folder the web server shares. index.php receives every request.
src/App.php   The list of pages, plus the admin and form-token checks.
src/Crawler/  Reads a website and suggests details for a listing
src/Controller, src/Data, src/Service, src/Http
templates/    The HTML
database/     Tables for MySQL and SQLite, and the sample listings
tests/        Each test sends a request through the whole app
```

## Tests

```sh
composer install
composer test
```

The tests use SQLite in memory. Set `TEST_DB_DSN`, `TEST_DB_USER` and `TEST_DB_PASSWORD` to run them on MySQL, using an empty database because the tests delete its tables. GitHub Actions runs both, and checks that the Docker version starts.

`tests/OldSecurityHolesTest.php` covers the security problems listed above.

## Before putting it online

- Use HTTPS, and set your own `DB_PASSWORD` (see `.env.example`).
- Check every listing. The sample details were looked up in December 2026 and can go out of date.
- Behind a proxy, configure the web server to pass on the visitor's real IP address. The sign-in and contact limits depend on it.
- The crawler finds US phone numbers and Virginia street addresses. It does not run JavaScript, so it finds little on sites that need it.
- There is no password reset by email yet.

## Credits

Fonts: [Zilla Slab](https://fonts.google.com/specimen/Zilla+Slab) and [Public Sans](https://public-sans.digital.gov), both under the SIL Open Font License (copies in `public/assets/fonts`).

This is an independent student project. It is not run by the City of Petersburg or by any organization it lists.
