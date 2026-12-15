"""Read-only smoke checks for an SST deployment; never submits contact inquiries."""
import json
from pathlib import Path
import re
import sys
import urllib.error
import urllib.request

outputs = json.loads(Path(sys.argv[1]).read_text())
base = outputs["siteUrl"].rstrip("/")
if not base.startswith("https://"):
    raise SystemExit("Deployment must use HTTPS")
for path in ("/", "/product.php", "/about.php", "/contact.php", "/privacy.php", "/missing", "/app/bootstrap.php", "/storage/inquiries.jsonl"):
    expected = 404 if path in ("/missing", "/app/bootstrap.php", "/storage/inquiries.jsonl") else 200
    try:
        response = urllib.request.urlopen(base + path, timeout=30)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        if response.status != expected:
            raise SystemExit(f"{path}: expected {expected}, got {response.status}")
        body = response.read().decode()
        if "no-store" not in response.headers.get("Cache-Control", ""):
            raise SystemExit(f"{path}: PHP response must not be cached")
        if path == "/contact.php":
            cookie = response.headers.get("Set-Cookie", "")
            if not all(flag.lower() in cookie.lower() for flag in ("Secure", "HttpOnly", "SameSite=Lax")):
                raise SystemExit("Contact session cookie is missing required flags")
        if path == "/":
            assets = re.findall(r'(?:href|src)="(/assets/[^"?#]+)', body)
for path in assets:
    with urllib.request.urlopen(base + path, timeout=30) as response:
        if response.status != 200 or "immutable" not in response.headers.get("Cache-Control", ""):
            raise SystemExit(f"Static asset failed: {path}")
print(f"Verified {base}: pages, private paths, cookies, and {len(assets)} assets.")
