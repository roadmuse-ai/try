"""Exercise the deployed dispatcher and form through real HTTP, using temporary local state."""
import http.cookiejar
import json
import os
from pathlib import Path
import re
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[1]


def run():
    with tempfile.TemporaryDirectory(prefix="roadmuse-http-") as directory:
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        environment = os.environ.copy()
        for name in ("SITE_INQUIRIES_TABLE", "SITE_SESSIONS_TABLE", "AWS_LAMBDA_FUNCTION_NAME", "SITE_CONTACT_TO", "SITE_CONTACT_FROM"):
            environment.pop(name, None)
        environment.update(SITE_STORAGE_PATH=directory, SITE_SECURE_COOKIES="0", SITE_ENV="test")
        with tempfile.TemporaryFile() as log:
            server = subprocess.Popen(
                ["php", "-d", "session.save_path=" + directory, "-S", f"127.0.0.1:{port}", "-t", "public", "lambda.php"],
                cwd=ROOT, env=environment, stdout=log, stderr=log,
            )
            try:
                base = f"http://127.0.0.1:{port}"
                browser = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
                def request(path, data=None):
                    body = urllib.parse.urlencode(data).encode() if data is not None else None
                    try:
                        return browser.open(base + path, body, timeout=5)
                    except urllib.error.HTTPError as error:
                        return error
                for _ in range(50):
                    try:
                        urllib.request.urlopen(base + "/", timeout=1).close()
                        break
                    except (OSError, urllib.error.URLError):
                        time.sleep(0.1)
                else:
                    raise AssertionError("PHP server did not start")
                for path in ("/", "/index.php", "/product.php", "/about.php", "/privacy.php"):
                    with request(path) as response:
                        assert response.status == 200, path
                        assert "no-store" in response.headers.get("Cache-Control", ""), path
                        assert not response.headers.get("Set-Cookie"), "Content pages should not create sessions"
                for path in ("/missing", "/app/bootstrap.php", "/storage/inquiries.jsonl", "/vendor/autoload.php", "/%2e%2e/app/bootstrap.php"):
                    with request(path) as response:
                        assert response.status == 404, path
                with request("/about.php", {"test": "value"}) as response:
                    assert response.status == 405
                with request("/contact.php") as response:
                    html = response.read().decode()
                    cookie = response.headers.get("Set-Cookie", "")
                    assert "HttpOnly" in cookie and "SameSite=Lax" in cookie
                    token = re.search(r'name="csrf" value="([^"]+)"', html).group(1)
                form = {"name": "HTTP Test", "email": "test@example.com", "organization": "", "topic": "product", "message": "HTTP smoke test contact message.", "website": "", "csrf": "wrong"}
                with request("/contact.php", form) as response:
                    assert "This form expired" in response.read().decode()
                time.sleep(2.1)
                form["csrf"] = token
                with request("/contact.php", form) as response:
                    assert response.url.endswith("/contact.php?sent=1"), response.url
                    assert "Your note is in." in response.read().decode()
                records = [json.loads(line) for line in (Path(directory) / "inquiries.jsonl").read_text().splitlines()]
                assert len(records) == 1 and records[0]["message"] == form["message"]
                with request("/contact.php", form) as response:
                    assert "This form expired" in response.read().decode(), "Replaying the consumed token must fail"
                assert len((Path(directory) / "inquiries.jsonl").read_text().splitlines()) == 1
                print("Passed HTTP page, routing, session, CSRF, persistence, and replay checks.")
            except Exception:
                log.seek(0)
                print(log.read().decode())
                raise
            finally:
                server.terminate()
                server.wait(timeout=5)


if __name__ == "__main__":
    run()
