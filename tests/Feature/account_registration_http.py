"""Black-box registration tests. Python 3.9+, installed Composer production dependencies,
PHP with PDO SQLite; no PHPUnit, external services or real ERP database required.
Run from any directory: python tests/Feature/account_registration_http.py
Optionally set SAMARIUM_TEST_PHP to the bundled php.exe and SAMARIUM_TEST_APP to an extracted app directory.
"""
import base64
import contextlib
import hashlib
import os
import re
import secrets
import shutil
import socket
import sqlite3
import subprocess
import tempfile
import time
import unittest
from html import unescape
from html.parser import HTMLParser
from http.cookiejar import CookieJar
from pathlib import Path
from urllib.error import HTTPError
from urllib.parse import unquote, urlencode, urlsplit
from urllib.request import (HTTPCookieProcessor, HTTPRedirectHandler, ProxyHandler,
                            Request, build_opener)

ROOT = Path(os.environ.get("SAMARIUM_TEST_APP") or Path(__file__).resolve().parents[2]).resolve()
ISSUE = "/dashboard/admin-invitations"
PASS = "Example-Only-Passphrase9!"
OWNER = "owner@example.test"
MEMBER = "member@example.test"
INVITEE = "invited@example.test"


class Inputs(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.fields = {}
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "input":
            for key in (attrs.get("id"), attrs.get("name")):
                if key:
                    self.fields[key] = attrs.get("value", "")


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


class Browser:
    def __init__(self, url):
        self.url = url
        self.cookies = CookieJar()
        self.opener = build_opener(ProxyHandler({}), HTTPCookieProcessor(self.cookies), NoRedirect())

    def fetch(self, path, data=None, referer=None):
        req = Request(self.url + path, None if data is None else urlencode(data).encode())
        if data is not None and "_token" not in data:
            token = next(c.value for c in self.cookies if c.name == "XSRF-TOKEN")
            req.add_header("X-XSRF-TOKEN", unquote(token))
        if referer:
            req.add_header("Referer", self.url + referer)
        try:
            response = self.opener.open(req, timeout=20)
        except HTTPError as ex:
            response = ex
        with response as r:
            return r.status, r.headers, r.read().decode("utf-8", "replace")

    def submit(self, path, fields, form=None):
        form = form or path
        status, _, html = self.fetch(form)
        if status != 200:
            raise AssertionError(f"Cannot load {form}: HTTP {status}")
        token = Inputs(html).fields["_token"]
        return self.fetch(path, {"_token": token, **fields}, form)

    def signup(self, email=MEMBER, **changes):
        fields = dict(name="Test account", email=email, password=PASS,
                      password_confirmation=PASS, account_type="standard")
        return self.submit("/register", {**fields, **changes})


def redirect_path(response):
    status, headers, _ = response
    if status not in (302, 303):
        raise AssertionError(f"Expected redirect; got HTTP {status}")
    return urlsplit(headers["Location"]).path


# Seed public sample configuration and a verified administrator in the *new* SQLite file only.
SEED = r"""
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$db = Illuminate\Support\Facades\DB::connection();
if ($db->getDriverName() !== 'sqlite' || realpath($db->getDatabaseName()) !== realpath(getenv('QA_DATABASE'))) {
    throw new RuntimeException('Refusing to migrate anything but the disposable fixture.');
}
if ($kernel->call('migrate', ['--force'=>true]) !== 0) { throw new RuntimeException($kernel->output()); }
$u = new App\Models\User\User();
$u->name = 'Fixture owner'; $u->email = getenv('QA_OWNER'); $u->role = 'admin';
$u->password = Illuminate\Support\Facades\Hash::make(getenv('QA_PASSWORD'));
$u->email_verified_at = now(); $u->save();
foreach (['Company','Webpage','CmsNavMenu','CmsTheme','Accounting','PaymentTypes','Team'] as $seeder) {
    $app->make('Database\\Seeders\\'.$seeder.'Seeder')->run();
}
"""


class Registration(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.tmp = tempfile.TemporaryDirectory(prefix="samarium-reg-")
        cls.addClassCleanup(cls.tmp.cleanup)
        cls.root = Path(cls.tmp.name)
        cls.seed = cls.root / "fixture.sqlite"
        cls.seed.touch()
        php = Path(os.environ.get("SAMARIUM_TEST_PHP") or shutil.which("php") or "php")
        cls.php = [str(php)]
        if (php.parent / "php.ini").is_file() and (php.parent / "ext").is_dir():
            cls.php += ["-c", str(php.parent / "php.ini"), "-d", "extension_dir=" + str(php.parent / "ext")]
        cls.php += ["-d", "variables_order=EGPCS"]
        env = cls.environment(cls.root / "seed-runtime", cls.seed)
        subprocess.run([*cls.php, "-r", SEED], cwd=ROOT, env=env,
                       check=True, timeout=120, stdout=subprocess.DEVNULL)

    @staticmethod
    def environment(work, db):
        for name in ("framework/cache/data", "framework/sessions", "framework/views", "logs"):
            (work / name).mkdir(parents=True)
        env = dict(os.environ, APP_ENV="local", APP_DEBUG="false", APP_URL="http://127.0.0.1",
                   APP_LOCALE="zh_CN", APP_KEY="base64:" + base64.b64encode(os.urandom(32)).decode(),
                   LARAVEL_STORAGE_PATH=str(work), VIEW_COMPILED_PATH=str(work / "framework/views"),
                   DB_CONNECTION="sqlite", DB_DATABASE=str(db), DATABASE_URL="",
                   SESSION_DRIVER="file", SESSION_DOMAIN="", SESSION_SECURE_COOKIE="false",
                   CACHE_DRIVER="file", CACHE_STORE="file", QUEUE_CONNECTION="sync",
                   MAIL_MAILER="log", LOG_CHANNEL="single", SAMARIUM_DESKTOP="0",
                   QA_DATABASE=str(db), QA_OWNER=OWNER, QA_PASSWORD=PASS)
        for kind in ("CONFIG", "ROUTES", "EVENTS", "PACKAGES", "SERVICES"):
            env["APP_" + kind + "_CACHE"] = os.path.relpath(work / (kind.lower() + ".php"), ROOT)
        return env

    def setUp(self):
        folder = self.root / self._testMethodName
        folder.mkdir()
        self.dbfile = folder / "copy.sqlite"
        shutil.copyfile(self.seed, self.dbfile)
        self.env = self.environment(folder / "runtime", self.dbfile)
        self.owner_before = self.query("select id,email,password,role from users where email=?", OWNER)
        self.company_before = self.query("select * from company")
        self.addCleanup(self.assert_untouched)

    def assert_untouched(self):
        self.assertEqual(self.owner_before, self.query("select id,email,password,role from users where email=?", OWNER))
        self.assertEqual(self.company_before, self.query("select * from company"))

    def query(self, sql, *args):
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db:
            return db.execute(sql, args).fetchall()

    def server(self, desktop=True):
        with contextlib.closing(socket.socket()) as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        base = f"http://127.0.0.1:{port}"
        self.env.update(APP_URL=base, SAMARIUM_DESKTOP="1" if desktop else "0")
        router = "desktop-router.php" if desktop and (ROOT / "desktop-router.php").is_file() else "server.php"
        proc = subprocess.Popen([*self.php, "-S", f"127.0.0.1:{port}", "-t", "public", router],
                                cwd=ROOT, env=self.env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                                creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0))
        self.addCleanup(lambda: (proc.terminate(), proc.wait(timeout=10)))
        for _ in range(100):
            try:
                with socket.create_connection(("127.0.0.1", port), .2):
                    break
            except OSError:
                if proc.poll() is not None:
                    self.fail("PHP server exited during startup")
                time.sleep(.05)
        return base

    def assert_no_verification_mail(self):
        log = Path(self.env["LARAVEL_STORAGE_PATH"]) / "logs/laravel.log"
        self.assertFalse(log.is_file() and "/email/verify/" in log.read_text(encoding="utf-8", errors="replace"))

    def invitation(self, base, email=INVITEE):
        owner = Browser(base)
        self.assertEqual(redirect_path(owner.submit("/login", dict(email=OWNER, password=PASS))), "/dashboard")
        status, headers, html = owner.submit(ISSUE, {"email": email})
        self.assertEqual(status, 200)
        self.assertIn("no-store", headers.get("Cache-Control", ""))
        token = Inputs(html).fields["invitation-code"]
        self.assertRegex(token, r"^[0-9a-fA-F]{64}$")
        self.assertNotIn(token, owner.fetch(ISSUE)[2])
        local = Path(self.env["LARAVEL_STORAGE_PATH"])
        for f in [*local.glob("framework/sessions/*"), *local.glob("logs/*.log")]:
            if f.is_file():
                self.assertNotIn(token.encode(), f.read_bytes())
        stored = self.query("select token_hash,created_by,used_at,(julianday(expires_at)-julianday(created_at))*24 from admin_invitations where email=?", email)
        self.assertEqual(stored[0][:3], (hashlib.sha256(token.encode()).hexdigest(), self.owner_before[0][0], None))
        self.assertAlmostEqual(stored[0][3], 24, delta=.01)
        return token

    def test_desktop_public_standard_signup_and_dashboard_boundary(self):
        b = Browser(self.server())
        self.assertEqual(redirect_path(b.fetch("/user/signup")), "/register")
        self.assertEqual(redirect_path(b.signup()), "/user/profile")
        self.assertEqual(self.query("select role,email_verified_at is not null from users where email=?", MEMBER), [("standard", 1)])
        self.assertEqual(b.fetch("/user/profile")[0], 200)
        self.assert_no_verification_mail()
        self.assertIn(b.fetch("/dashboard")[0], (302, 403))
        b2 = Browser(b.url)
        self.assertEqual(redirect_path(b2.submit("/login", dict(email=MEMBER,password=PASS))), "/user/profile")

    def test_web_registration_needs_mail_verification_for_both_roles(self):
        base = self.server(desktop=False)
        token = self.invitation(base)
        for email, role, code in [(MEMBER, "standard", ""), (INVITEE, "admin", token)]:
            with self.subTest(role=role):
                b = Browser(base)
                self.assertEqual(redirect_path(b.signup(email, account_type=role, invitation_code=code)), "/email/verify")
                self.assertEqual(self.query("select role,email_verified_at from users where email=?", email), [(role,None)])
                self.assertEqual(redirect_path(b.fetch("/user/profile")), "/email/verify")
                if role == "admin":
                    self.assertEqual(redirect_path(b.fetch(ISSUE)), "/email/verify")
                    self.assertEqual(redirect_path(b.fetch("/dashboard")), "/email/verify")
                self.assertEqual(b.fetch("/email/verify")[0], 200)
                if role == "admin":
                    self.assertEqual(redirect_path(b.fetch(ISSUE, {"email": "other@example.test"}, "/email/verify")), "/email/verify")
                    self.assertEqual(self.query("select count(*) from admin_invitations"), [(1,)])
                # Use the *test-only* log mailer to follow the actual signed verification email.
                log = Path(self.env["LARAVEL_STORAGE_PATH"]) / "logs/laravel.log"
                text = unescape(log.read_text(encoding="utf-8", errors="replace"))
                uid = self.query("select id from users where email=?", email)[0][0]
                url = re.search(rf"/email/verify/{uid}/[0-9a-f]+\?expires=\d+&signature=[0-9a-f]{{64}}", text)
                self.assertIsNotNone(url, "No usable signed link in synthetic mail")
                self.assertEqual(redirect_path(b.fetch(url.group())), "/dashboard" if role == "admin" else "/user/profile")
                self.assertEqual(self.query("select email_verified_at is not null from users where email=?", email), [(1,)])

    def test_invited_desktop_admin_can_access_dashboard(self):
        base = self.server()
        token = self.invitation(base)
        b = Browser(base)
        self.assertEqual(redirect_path(b.signup(INVITEE, account_type="admin", invitation_code=token)), "/dashboard")
        role, uid, verified = self.query("select role,id,email_verified_at is not null from users where email=?", INVITEE)[0]
        self.assertEqual((role,verified), ("admin",1))
        self.assertEqual(self.query("select used_by,used_at is not null from admin_invitations"), [(uid,1)])
        self.assertEqual(b.fetch("/dashboard")[0], 200)
        self.assertEqual(b.fetch(ISSUE)[0], 200)
        self.assert_no_verification_mail()
        # Remove the email-uniqueness obstacle to isolate the single-use condition.
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            db.execute("update users set email=? where id=?", ("renamed@example.test",uid))
        self.assertEqual(redirect_path(Browser(base).signup(INVITEE, account_type="admin", invitation_code=token)), "/register")
        self.assertEqual(self.query("select id from users where email=?", INVITEE), [])

    def test_guest_and_standard_cannot_issue(self):
        b = Browser(self.server())
        for stage, form in [("guest", "/register"), ("standard", "/user/profile")]:
            with self.subTest(stage=stage):
                if stage == "standard":
                    self.assertEqual(redirect_path(b.signup()), "/user/profile")
                self.assertEqual(b.fetch(form)[0], 200)
                self.assertIn(b.fetch(ISSUE)[0], (302, 403))
                self.assertIn(b.fetch(ISSUE, {"email":INVITEE}, form)[0], (302, 403))
                self.assertEqual(self.query("select count(*) from admin_invitations"), [(0,)])

    def test_wrong_role_code_email_and_password_do_not_create_users(self):
        base = self.server()
        token = self.invitation(base)
        for email, opts in [(MEMBER,{"account_type":"unknown"}), (MEMBER,{"role":"admin"}),
                            (INVITEE,{"account_type":"admin"}),
                            (INVITEE,{"account_type":"admin","invitation_code":secrets.token_hex(32)}),
                            (MEMBER,{"account_type":"admin","invitation_code":token}),
                            (MEMBER,{"password":"short","password_confirmation":"short"}),
                            (MEMBER,{"password_confirmation":"incorrect"}), (OWNER,{})]:
            with self.subTest(email=email,fields=list(opts)):
                self.assertEqual(redirect_path(Browser(base).signup(email, **opts)), "/register")
                self.assertEqual(self.query("select count(*) from users"), [(1,)])
                self.assertEqual(self.query("select used_at from admin_invitations"), [(None,)])

    def test_expired_code_does_not_create_admin(self):
        base = self.server()
        token = self.invitation(base)
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            db.execute("update admin_invitations set expires_at='2001-01-01 00:00:00'")
        self.assertEqual(redirect_path(Browser(base).signup(INVITEE, account_type="admin", invitation_code=token)), "/register")
        self.assertEqual(self.query("select count(*) from users"), [(1,)])
        self.assertEqual(self.query("select used_at from admin_invitations"), [(None,)])


if __name__ == "__main__":
    unittest.main(verbosity=2)
