# AWS website deployment

The website is a separate SST app named `roadmuse-site`. Its state and resources are separate from the product app named `roadmuse`. Production uses `roadmuse.io`; the product link defaults to `https://www.roadmuse.ai/`.

## Resources and behavior

- CloudFront routes `/assets/*` to a private S3 bucket using origin access control. Assets have content hashes in their filenames and immutable cache headers.
- All other paths go through API Gateway HTTP API to PHP 8.4 on the Composer-pinned Bref 3 runtime. `lambda.php` allows only the public pages. PHP source, dependencies, and inquiries are never uploaded to the assets bucket.
- PHP pages use CloudFront's managed caching-disabled policy and send `Cache-Control: private, no-store`. Cookies and query strings are forwarded to PHP. Only the contact page starts a session.
- Inquiries use an on-demand DynamoDB table with point-in-time recovery. The production table has deletion protection. Sessions use a separate table, shared across Lambda instances, with the SDK's locking session handler and one-hour expiration. DynamoDB TTL removes expired records asynchronously; the handler rejects expired sessions immediately.
- Email is optional. SES sends from a configured verified identity after the inquiry has been saved. Failed notifications are logged without inquiry content; saved inquiries remain available through DynamoDB.
- The API has a 10-request/second throttle and a burst limit of 20. This is a service-wide limit, not a per-person spam filter. Existing CSRF, timing, validation, and honeypot checks remain active.
- Lambda logs expire after one month. CloudWatch alarms track Lambda errors and API 5xx responses. Attach an SNS action to the alarms in AWS if proactive notifications are required. Review storage and notification failure logs as part of operations; those handled failures do not necessarily increment the Lambda Errors metric.

## Local checks and package

Use PHP 8.4+, Composer 2, Node 22, and Python 3. The deployed PHP runtime is 8.4; CI runs the checks with that version.

```bash
composer install --no-interaction --prefer-dist
npm ci
npm run check
npx sst install --stage ci
npm run typecheck:infra
```

`npm run check` runs PHP syntax checks, inquiry and session tests, real HTTP routing/contact tests with temporary state, and the packaging build. `scripts/build.php` produces `build/lambda` and `build/assets`. It includes only the application, public PHP pages, Composer dependencies, and the asset manifest in the Lambda package. Local messages, tests, credentials, and `.env` files are excluded. Docker is not needed for deployment.

The AWS SDK tests use mocked service responses. They do not certify live AWS permissions or Lambda performance. Complete the staging checks below before production.

## First staging deployment

```bash
aws sso login --profile roadmuse
aws sts get-caller-identity --profile roadmuse
AWS_PROFILE=roadmuse AWS_REGION=us-east-1 npm run deploy:staging
python3 scripts/verify_deployment.py .sst/outputs.json
```

Confirm that the returned account is the intended RoadMuse account before deploying. Stage `staging` starts with the generated CloudFront hostname and requires no custom certificate. Other stages are supported, but only `production` enables resource retention, stack protection, and inquiry-table deletion protection. Non-production responses include `X-Robots-Tag: noindex, nofollow`.

SST writes `siteUrl`, `cloudFrontDomain`, `apiUrl`, `functionName`, `inquiriesTable`, `sessionsTable`, `assetsBucket`, `region`, and `accountId` to `.sst/outputs.json`. Outputs are identifiers, not credentials. Keep a deployment record with the Git commit and these outputs. The default metadata URL is `https://roadmuse.io`; set `SITE_PUBLIC_URL` to the staging hostname on a later deployment when staging-specific Open Graph URLs are wanted.

## GitHub Actions and OIDC

The GitHub repository is `roadmuse-ai/try`. Create GitHub environments `staging` and `production`. Configure the following environment variables:

| Variable | Purpose |
| --- | --- |
| `AWS_REGION` | Deployment region, normally `us-east-1` |
| `AWS_DEPLOY_ROLE_ARN` | Dedicated deployment role for this website repository |
| `SITE_DOMAIN` | Empty for initial staging; `roadmuse.io` in production |
| `SITE_CERTIFICATE_ARN` | Issued ACM certificate in `us-east-1`, required with a custom domain |
| `SITE_PUBLIC_URL` | Optional public metadata URL override |
| `SITE_APP_URL` | Optional product URL override |
| `SITE_CONTACT_TO` | Optional fixed destination for notifications |
| `SITE_CONTACT_FROM` | Optional verified SES sender; required together with `SITE_CONTACT_TO` |

Use the existing AWS account OIDC provider for `https://token.actions.githubusercontent.com`, audience `sts.amazonaws.com`. A separate website deployment role must have an exact repository/environment trust condition, for example:

```json
{
  "Version": "2012-10-17",
  "Statement": [{
    "Effect": "Allow",
    "Principal": {"Federated": "arn:aws:iam::ACCOUNT_ID:oidc-provider/token.actions.githubusercontent.com"},
    "Action": "sts:AssumeRoleWithWebIdentity",
    "Condition": {"StringEquals": {
      "token.actions.githubusercontent.com:aud": "sts.amazonaws.com",
      "token.actions.githubusercontent.com:sub": "repo:roadmuse-ai/try:environment:staging"
    }}
  }]
}
```

Use a production-specific role and subject ending in `environment:production` for production. Configure allowed deployment branches for each GitHub environment. Start from the existing RoadMuse deployment permission policy, audit it against this site's resources, and grant the required SST bootstrap/state, Lambda/layer, IAM execution-role, API Gateway, DynamoDB, S3, CloudFront, ACM, CloudWatch, Logs, and SSM permissions. The site needs no map builders, EFS, EC2, ECR, or VPC provisioning. Do not add this repository to the product deployment role's trust policy merely to bypass setup.

Pull requests run checks and infrastructure type-checking without AWS credentials. Relevant pushes to `main` deploy staging. Production is selected using **Deploy website → Run workflow → production**, after the production domain and certificate variables are configured. Each deployment runs checks, deploys through OIDC, and verifies public pages, private-path rejection, cookies, and assets. A failed post-deployment check fails the workflow; it does not automatically undo the deployment.

## Domain, certificates, and SES

Confirm the authoritative DNS provider for `roadmuse.io`; the product's DNS provider does not establish who manages `.io`.

```bash
aws acm request-certificate --profile roadmuse --region us-east-1 \
  --domain-name roadmuse.io --subject-alternative-names www.roadmuse.io \
  --validation-method DNS --idempotency-token roadmusesite
aws acm describe-certificate --profile roadmuse --region us-east-1 \
  --certificate-arn CERTIFICATE_ARN
```

Check for an existing matching issued or pending certificate first. Publish every ACM validation CNAME at the authoritative DNS provider and retain the records for renewal. Wait for `ISSUED`, then configure `SITE_DOMAIN` and `SITE_CERTIFICATE_ARN` and deploy production. SST is configured with external DNS (`dns: false`), so it prints/provisions targets but does not alter DNS records.

Point the apex ALIAS/ANAME (or Route 53 alias) at the primary CloudFront distribution. `www.roadmuse.io` redirects to the apex through a separate redirect distribution; obtain its DNS target from the CloudFront distribution aliases in the AWS console. Do not point `www` at the primary distribution, which only owns the apex alias. For staging on a custom hostname, request a matching certificate and set that environment's domain variables explicitly.

For optional email, verify the sender identity in the deployment region and publish its DKIM records. Check SES sandbox restrictions: a fixed verified recipient can receive notifications while the account is in the sandbox; sending to unverified recipients requires production access. Both contact addresses are configuration, never browser inputs. The visitor's email is used only as `Reply-To`.

References: [Bref PHP-FPM](https://bref.sh/docs/runtimes/fpm-runtime), [AWS DynamoDB PHP sessions](https://docs.aws.amazon.com/sdk-for-php/v3/developer-guide/service_dynamodb-session-handler.html), [CloudFront certificate requirements](https://docs.aws.amazon.com/AmazonCloudFront/latest/DeveloperGuide/cnames-and-https-requirements.html), and [SES sandbox](https://docs.aws.amazon.com/ses/latest/dg/request-production-access.html).

## Live acceptance

1. Run the read-only verification script against the deployed outputs, then inspect desktop and mobile layouts.
2. Open `/contact.php`, wait at least two seconds, and send a clearly labeled test inquiry. Confirm the success redirect and the corresponding DynamoDB record. Delete that test record afterward.
3. Reject invalid fields and invalid/consumed CSRF tokens. Confirm that the honeypot creates no record and that PHP/session responses are never cached or shared between two browsers.
4. Verify session continuity across separate Lambda execution environments and confirm saved inquiries remain after a redeployment. Mocked local tests alone do not prove those AWS checks.
5. When email is configured, verify delivery and confirm the stored inquiry remains available if SES is denied or unavailable.
6. Verify HTTPS, `www` redirection, all product buttons, and domain behavior after DNS cutover. Check logs and alarms for failures. Record the deployed commit and observed results.

## Inquiries and recovery

Use a human/operator AWS identity for review; the website execution role can only insert inquiries. Obtain the actual table name from deployment outputs. Contact data should not be copied into build logs or committed files.

```bash
aws dynamodb scan --profile roadmuse --region us-east-1 --table-name INQUIRIES_TABLE
aws dynamodb get-item --profile roadmuse --region us-east-1 \
  --table-name INQUIRIES_TABLE --key '{"id":{"S":"INQUIRY_ID"}}'
aws dynamodb delete-item --profile roadmuse --region us-east-1 \
  --table-name INQUIRIES_TABLE --key '{"id":{"S":"INQUIRY_ID"}}'
```

Inquiries have no automatic TTL, matching the website's stated retention until operator deletion. Deletion requests should remove the matching inquiry and any notification email copies. Session TTL is separate. DynamoDB point-in-time recovery retains historical data for its recovery window; consider that window when responding to deletion requests.

If a pre-AWS host has existing `storage/inquiries.jsonl`, export it privately and import each record into the new table with `attribute_not_exists(id)` before retiring that host. Do not upload the JSONL file as a public asset.

To roll back code, check out the previous recorded deployment commit in a separate checkout, install its locked dependencies, build it, and deploy to the same stage with the same domain and email configuration. Confirm `sst diff` preserves the existing inquiry table before deploying, then rerun live verification. Do not use `sst remove` as rollback. Restore data through DynamoDB point-in-time recovery into a new table if needed; restoration is an explicit operator operation. Retention and deletion protection preserve production data but do not replace an application verification step.
