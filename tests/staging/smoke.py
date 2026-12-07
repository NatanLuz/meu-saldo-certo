"""End-to-end checks for a disposable, loopback-only compose lab."""
import http.client
import json
import re
import ssl
import sys
import time
from datetime import date
from html.parser import HTMLParser
from http.cookiejar import CookieJar
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode, urljoin, urlsplit
from urllib.request import HTTPCookieProcessor, HTTPSHandler, build_opener, urlopen

BASE = "https://127.0.0.1:18443"
MAIL = "http://127.0.0.1:18025/api/v1/"
EMAIL = "fixture@example.test"
ORIGINAL = "Staging-original-2026!"
UPDATED = "Staging-updated-2026!"
CATEGORY = "Viagens"
CA, PHASE = sys.argv[1:]


class Inputs(HTMLParser):
    def __init__(self, body):
        super().__init__()
        self.fields = {}
        self.feed(body)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "input" and attrs.get("type") == "hidden" and attrs.get("name"):
            self.fields[attrs["name"]] = attrs.get("value", "")


def session():
    return build_opener(
        HTTPSHandler(context=ssl.create_default_context(cafile=CA)),
        HTTPCookieProcessor(CookieJar()),
    )


def request(client, path, fields=None):
    url = urljoin(BASE, path)
    assert urlsplit(url).netloc == urlsplit(BASE).netloc, "Not the test server"
    data = None if fields is None else urlencode(fields).encode()
    with client.open(url, data=data, timeout=8) as response:
        dest = urlsplit(response.geturl())
        assert (dest.scheme, dest.netloc) == ("https", urlsplit(BASE).netloc)
        return dest.path, response.headers, response.read().decode()


def form(client, path, fields, target=None):
    _, _, body = request(client, path)
    token = Inputs(body).fields["_token"]
    return request(client, target or path, {"_token": token, **fields})


def ready():
    client = session()
    for _ in range(60):
        try:
            path, _, body = request(client, "/healthz")
            if path == "/healthz" and json.loads(body) == {"status": "ok"}:
                return
        except (OSError, URLError, json.JSONDecodeError):
            pass
        time.sleep(2)
    raise AssertionError("HTTPS readiness check did not pass")


def verify_transport():
    redirect = http.client.HTTPConnection("127.0.0.1", 18080, timeout=8)
    try:
        redirect.request("GET", "/login")
        response = redirect.getresponse()
        assert response.status == 308
        assert response.getheader("Location") == f"{BASE}/login"
    finally:
        redirect.close()

    _, headers, _ = request(session(), "/login")
    cookies = headers.get_all("Set-Cookie", [])
    signed_session = [
        c.lower() for c in cookies if "xsrf-token=" not in c.lower() and "httponly" in c.lower()
    ]
    assert signed_session and any(re.search(r";\s*secure(?:;|$)", c) for c in signed_session)
    print("HTTPS redirect, certificate verification, and secure session cookie passed.")


def verify_transaction(client):
    path, _, body = request(client, "/transactions")
    assert path == "/transactions" and CATEGORY in body and "123,45" in body


def verify_invalid_period(client):
    query = urlencode({"period": "custom", "start_date": "2026-02-29", "end_date": "2026-03-01"})
    for page in ("/dashboard", "/transactions"):
        try:
            request(client, f"{page}?{query}")
        except HTTPError as exc:
            assert exc.code == 422 and urlsplit(exc.geturl()).path == page
            with exc:
                body = exc.read().decode()
            assert "Corrija as datas do filtro" in body
            assert 'value="2026-03-01"' in body
            assert "123,45" not in body
        else:
            raise AssertionError(f"{page} did not reject the invalid date")
    print("Invalid custom dates were rejected without exposing unfiltered results.")


def login(client):
    path, _, _ = form(client, "/login", {"email": EMAIL, "password": UPDATED})
    assert path == "/dashboard", "Login with the reset password did not reach the dashboard"


def mail_json(path):
    with urlopen(urljoin(MAIL, path), timeout=8) as response:
        return json.load(response)


def password_reset():
    client = session()
    form(client, "/forgot-password", {"email": EMAIL})
    for _ in range(15):
        messages = mail_json("messages").get("messages", [])
        if messages:
            break
        time.sleep(1)
    else:
        raise AssertionError("Mailpit got no SMTP message")

    message = mail_json(f"message/{messages[0]['ID']}")
    assert any(recipient["Address"] == EMAIL for recipient in message["To"])
    match = re.search(r'https://[^\s<>"()]+/reset-password/[^\s<>"()]+', message.get("Text", ""))
    assert match, "Reset email did not contain an HTTPS link"
    reset = urlsplit(match.group())
    assert (reset.scheme, reset.netloc) == ("https", urlsplit(BASE).netloc)
    reset_path = f"{reset.path}?{reset.query}"
    _, _, page = request(client, reset_path)
    token = Inputs(page).fields["token"]
    path, _, _ = form(client, reset_path, {
        "email": EMAIL, "token": token,
        "password": UPDATED, "password_confirmation": UPDATED,
    }, target="/reset-password")
    assert path == "/login", "Password reset did not redirect to login"
    login(client)
    verify_transaction(client)
    print("SMTP was captured in Mailpit; password reset and login with the new password passed.")


ready()
if PHASE == "source":
    verify_transport()
    user = session()
    path, _, _ = form(user, "/register", {
        "name": "Staging Fixture", "email": EMAIL,
        "password": ORIGINAL, "password_confirmation": ORIGINAL,
    })
    assert path == "/dashboard", "Fixture registration did not reach the dashboard"
    form(user, "/transactions", {
        "type": "expense", "amount": "123.45",
        "category_name": CATEGORY, "date": date.today().isoformat(),
    })
    verify_transaction(user)
    verify_invalid_period(user)
    password_reset()
elif PHASE == "restored":
    user = session()
    login(user)
    verify_transaction(user)
    print("MySQL dump restored into a separate database; reset account and expense verified over HTTPS.")
else:
    raise SystemExit(f"Unknown phase: {PHASE}")
