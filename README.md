# RoadMuse

Public website for [RoadMuse](https://www.roadmuse.ai/), the route planner that turns a plain-language trip into a route and hands it to a navigator.

This repository is the company site — promotion and public introduction. The product itself stays at [roadmuse.ai](https://www.roadmuse.ai/).

## Run it

PHP 8.4 or newer. Install dependencies with `composer install`, then:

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

Locally, submissions are appended to `storage/inquiries.jsonl`, one JSON object per line. That file is ignored by git. AWS deployments store inquiries in DynamoDB and use a separate expiring DynamoDB table for contact sessions.

To email a copy through Amazon SES, configure `SITE_CONTACT_TO` and `SITE_CONTACT_FROM` and verify the sender in the deployment region. Inquiries remain saved if notification fails. Email is optional.

`SITE_APP_URL` configures every “Open the app” button; it defaults to `https://www.roadmuse.ai/`. `SITE_PUBLIC_URL` configures the company website's public URL.

## Deploy

AWS infrastructure uses SST in a separate `roadmuse-site` app: CloudFront, private S3 assets, API Gateway, PHP 8.4/Bref Lambda, and DynamoDB. See [the deployment runbook](docs/deployment.md) for initial setup, GitHub OIDC, domains, verification, saved inquiries, and rollback.

```bash
npm ci
npm run check
AWS_PROFILE=roadmuse npm run deploy:staging
```

On a conventional PHP host, point the document root at `public/`. Unknown paths can fall through to `public/404.php`. The included `router.php` is only for PHP’s built-in server; `lambda.php` is the AWS entry point.
