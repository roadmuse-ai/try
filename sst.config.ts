/// <reference path="./.sst/platform/config.d.ts" />

export default $config({
  app(input) {
    return {
      name: "roadmuse-site",
      home: "aws",
      protect: input.stage === "production",
      removal: input.stage === "production" ? "retain" : "remove",
      providers: {
        aws: { region: process.env.AWS_REGION ?? "us-east-1", version: "7.20.0" },
      },
    };
  },
  async run() {
    const { readFileSync, readdirSync } = await import("node:fs");
    const { createHash } = await import("node:crypto");
    const { join } = await import("node:path");
    const { asset } = await import("@pulumi/pulumi");
    const region = aws.getRegionOutput().name;
    const account = aws.getCallerIdentityOutput().accountId;
    const configuredRegion = process.env.AWS_REGION ?? "us-east-1";
    // Bref's Composer lock pins the layer version and PHP runtime together.
    const layers = JSON.parse(readFileSync("vendor/bref/bref/layers.json", "utf8"));
    const layerVersion = layers["php-84"]?.[configuredRegion];
    if (!layerVersion) throw new Error(`Bref PHP 8.4 is unavailable in ${configuredRegion}`);

    const domain = process.env.SITE_DOMAIN?.trim() ||
      ($app.stage === "production" ? "roadmuse.io" : undefined);
    const certificate = process.env.SITE_CERTIFICATE_ARN?.trim();
    if (domain && !certificate) throw new Error("SITE_CERTIFICATE_ARN is required when SITE_DOMAIN is set");
    const contactTo = process.env.SITE_CONTACT_TO?.trim() ?? "";
    const contactFrom = process.env.SITE_CONTACT_FROM?.trim() ?? "";
    if (Boolean(contactTo) !== Boolean(contactFrom)) {
      throw new Error("Set both SITE_CONTACT_TO and SITE_CONTACT_FROM to enable email");
    }

    const inquiries = new sst.aws.Dynamo("Inquiries", {
      fields: { id: "string" },
      primaryIndex: { hashKey: "id" },
      deletionProtection: $app.stage === "production",
    });
    const sessions = new sst.aws.Dynamo("Sessions", {
      fields: { id: "string" },
      primaryIndex: { hashKey: "id" },
      ttl: "expires",
      transform: { table: { pointInTimeRecovery: { enabled: false } } },
    });
    const backend = new sst.aws.Function("PhpWebsite", {
      runtime: "provided.al2023",
      handler: "lambda.php",
      bundle: "build/lambda",
      dev: false,
      architecture: "x86_64",
      layers: [`arn:aws:lambda:${configuredRegion}:873528684822:layer:php-84:${layerVersion}`],
      memory: "512 MB",
      timeout: "20 seconds",
      logging: { retention: "1 month" },
      environment: {
        BREF_RUNTIME: "Bref\\FpmRuntime\\Main",
        SITE_ENV: $app.stage,
        SITE_SECURE_COOKIES: "1",
        SITE_APP_URL: process.env.SITE_APP_URL || "https://www.roadmuse.ai/",
        SITE_PUBLIC_URL: process.env.SITE_PUBLIC_URL || (domain ? `https://${domain}` : "https://roadmuse.io"),
        SITE_INQUIRIES_TABLE: inquiries.name,
        SITE_SESSIONS_TABLE: sessions.name,
        SITE_CONTACT_TO: contactTo,
        SITE_CONTACT_FROM: contactFrom,
      },
      permissions: [
        { actions: ["dynamodb:PutItem"], resources: [inquiries.arn] },
        {
          actions: ["dynamodb:GetItem", "dynamodb:PutItem", "dynamodb:UpdateItem", "dynamodb:DeleteItem"],
          resources: [sessions.arn],
        },
        ...(contactFrom ? [{
          actions: ["ses:SendEmail"],
          resources: [
            $interpolate`arn:aws:ses:${region}:${account}:identity/${contactFrom}`,
            $interpolate`arn:aws:ses:${region}:${account}:identity/${contactFrom.split("@")[1]}`,
          ],
        }] : []),
      ],
    });
    const api = new sst.aws.ApiGatewayV2("WebsiteApi", {
      transform: {
        stage: {
          defaultRouteSettings: { throttlingBurstLimit: 20, throttlingRateLimit: 10 },
        },
      },
    });
    api.route("$default", backend.arn);

    const assets = new sst.aws.Bucket("Assets", { access: "cloudfront" });
    const contentTypes: Record<string, string> = {
      css: "text/css; charset=utf-8",
      js: "text/javascript; charset=utf-8",
      svg: "image/svg+xml",
    };
    function uploadAssets(directory: string, prefix = "") {
      for (const entry of readdirSync(directory, { withFileTypes: true })) {
        const key = prefix + entry.name;
        const source = join(directory, entry.name);
        if (entry.isDirectory()) {
          uploadAssets(source, `${key}/`);
        } else {
          const hash = createHash("sha256").update(readFileSync(source)).digest("hex");
          new aws.s3.BucketObjectv2(`Asset${createHash("sha256").update(key).digest("hex").slice(0, 16)}`, {
            bucket: assets.name,
            key,
            source: new asset.FileAsset(source),
            sourceHash: hash,
            contentType: contentTypes[key.split(".").at(-1)!] ?? "application/octet-stream",
            cacheControl: "public, max-age=31536000, immutable",
          });
        }
      }
    }
    uploadAssets("build/assets");

    // Inline routes explicitly assign different CloudFront cache policies.
    const web = new sst.aws.Router("Website", {
      domain: domain ? {
        name: domain,
        ...(domain === "roadmuse.io" ? { redirects: ["www.roadmuse.io"] } : {}),
        dns: false,
        cert: certificate,
      } : undefined,
      routes: {
        "/*": { url: api.url, cachePolicy: "4135ea2d-6df8-44a3-9df3-4b5a84be39ad" },
        "/assets/*": { bucket: assets },
      },
      transform: {
        cdn: {
          transform: {
            distribution: {
              customErrorResponses: [403, 404, 500, 502, 503, 504].map((errorCode) => ({ errorCode, errorCachingMinTtl: 0 })),
            },
          },
        },
      },
    });
    new aws.cloudwatch.MetricAlarm("WebsiteErrors", {
      namespace: "AWS/Lambda",
      metricName: "Errors",
      dimensions: { FunctionName: backend.name },
      statistic: "Sum",
      period: 300,
      evaluationPeriods: 1,
      threshold: 1,
      comparisonOperator: "GreaterThanOrEqualToThreshold",
      treatMissingData: "notBreaching",
    });
    new aws.cloudwatch.MetricAlarm("WebsiteHttpErrors", {
      namespace: "AWS/ApiGateway",
      metricName: "5xx",
      dimensions: { ApiId: api.nodes.api.id },
      statistic: "Sum",
      period: 300,
      evaluationPeriods: 1,
      threshold: 1,
      comparisonOperator: "GreaterThanOrEqualToThreshold",
      treatMissingData: "notBreaching",
    });
    return {
      siteUrl: web.url,
      cloudFrontDomain: web.nodes.cdn.apply((cdn) => cdn.nodes.distribution.domainName),
      apiUrl: api.url,
      functionName: backend.name,
      inquiriesTable: inquiries.name,
      sessionsTable: sessions.name,
      assetsBucket: assets.name,
      region,
      accountId: account,
    };
  },
});
