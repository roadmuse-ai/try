# RoadMuse

Public website for [RoadMuse](https://www.roadmuse.ai/), the route planner that turns a plain-language trip into a route and hands it to a navigator.

This repository is the company site — promotion and public introduction. The product itself stays at [roadmuse.ai](https://www.roadmuse.ai/).

## Run it

PHP 8.1 or newer:

```bash
php -S localhost:8080 -t public router.php
```

Open http://localhost:8080/

The document root is `public/`. `app/` and `storage/` stay outside it.

## Pages

- `/` — introduction
- `/product.php` — how a trip moves through the product, including what each handoff can carry
- `/about.php` — a description fit to quote
- `/contact.php` — a note form
- `/privacy.php` — what this website collects (not the app)

## Contact notes

Submissions are appended to `storage/inquiries.jsonl`, one JSON object per line. That file is ignored by git.

To also email a copy, set `CONTACT_TO` in `app/bootstrap.php` to a real address. The file remains the record either way.

`APP_URL` in the same file is the link used by every “Open the app” button.

## Deploy

Point the domain’s document root at `public/`. On Apache or nginx, unknown paths can fall through to `public/404.php`. The included `router.php` is only for PHP’s built-in server.
