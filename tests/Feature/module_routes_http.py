"""HTTP route matrix for optional ERP modules, using only disposable SQLite + files."""
import contextlib
import sqlite3
import subprocess
import unittest
from urllib.parse import quote
from pathlib import Path

import account_registration_http as qa


class ModuleRoutes(unittest.TestCase):
    setUpClass = classmethod(qa.Registration.setUpClass.__func__)
    environment = staticmethod(qa.Registration.environment)
    server = qa.Registration.server
    query = qa.Registration.query
    assert_untouched = qa.Registration.assert_untouched

    def setUp(self):
        qa.Registration.setUp(self)
        # Many migrated installations retain the original CMS site type.
        self.env["SITE_TYPE"] = "cms"
        self.base = self.server()
        self.guest, self.admin = qa.Browser(self.base), qa.Browser(self.base)
        self.assertEqual(qa.redirect_path(self.admin.submit("/login", {"email": qa.OWNER, "password": qa.PASS})), "/dashboard")

    def response(self, session, path, expected):
        status, headers, body = session.fetch(path)
        detail = ""
        if status == 500:
            log = Path(self.env["LARAVEL_STORAGE_PATH"]) / "logs/laravel.log"
            if log.exists():
                detail = str([line[:500] for line in log.read_text("utf-8", errors="replace").splitlines() if ".ERROR:" in line][-1:])
        self.assertEqual(status, expected, (path, status, detail))
        return headers, body

    def switch(self, key, enabled):
        response = self.admin.fetch("/dashboard/modules/" + key, {"enabled": str(int(enabled))})
        self.assertEqual(qa.redirect_path(response), "/dashboard/modules")

    def test_default_off_and_core_routes(self):
        optional_admin = {
            "education": ["educ/institution"], "events": ["quick-contacts", "sponsors", "organizing-committee"],
            "catering": ["cafesale", "takeaway"], "appointments": ["team", "appointment"],
            "recruitment": ["vacancy"], "collaboration": ["todo", "calendar/calendar", "calendar/calendar-group"],
            "documents": ["document/file", "document/url-link", "document/file/display/999"],
            "legacy_finance": ["accounting", "vat"], "marketing": ["testimonial", "contact-form", "newsletter-subscription"],
        }
        for paths in optional_admin.values():
            for path in paths:
                self.response(self.admin, "/dashboard/" + path, 404)
        for path in ("theme", "gallery", "post", "navMenu", "webpage"):
            self.response(self.admin, "/cms/" + path, 404)
        for path in ("/about-us", "/calendar", "/noticeboard", "/gallery", "/contact-us", "/document/file/display/1",
                     "/write-testimonial", "/book-appointment/9999", "/vacancy/9999/demo", "/o/table/9999/demo"):
            self.response(self.guest, path, 404)
        for path in ("/", "/products", "/checkout", "/product/search", "/login", "/register"):
            self.response(self.guest, path, 200)
        for path in ("", "/modules", "/sale", "/purchase", "/expense", "/product", "/customer", "/vendor",
                     "/inventory/warehouses", "/inventory/returns", "/onlineorder", "/daybook", "/weekbook",
                     "/china-accounting", "/china-vat", "/positions", "/report"):
            self.response(self.admin, "/dashboard" + path, 200)

    def test_independent_toggles_and_private_pages(self):
        for key, sample in (("education", "/dashboard/educ/institution"), ("events", "/dashboard/sponsors"),
                            ("marketing", "/dashboard/testimonial"), ("catering", "/dashboard/cafesale"),
                            ("appointments", "/dashboard/appointment"), ("recruitment", "/dashboard/vacancy"),
                            ("collaboration", "/dashboard/todo"), ("documents", "/dashboard/document/file"),
                            ("legacy_finance", "/dashboard/accounting")):
            self.switch(key, True)
            self.response(self.admin, sample, 200)
            self.response(self.guest, sample, 302)
            self.switch(key, False)
            self.response(self.admin, sample, 404)
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            for title, path, visibility in (("Nested", "/articles/local/news", "public"), ("Not shared", "/private-demo", "private"),
                                            ("Nested Unicode", "/articles/本地 动态", "public"), ("Shadowed", "/dashboard/modules", "public")):
                db.execute("insert into webpage(name,permalink,visibility) values(?,?,?)", (title,path,visibility))
        self.switch("cms", True)
        self.response(self.guest, "/about-us", 200)
        self.response(self.guest, "/articles/local/news", 200)
        self.response(self.guest, quote("/articles/本地 动态"), 200)
        self.response(self.guest, "/private-demo", 404)
        self.response(self.guest, "/unknown", 404)
        self.response(self.guest, "/dashboard/modules", 302)
        self.response(self.guest, "/calendar", 404)
        self.response(self.guest, "/contact-us", 404)
        self.switch("collaboration", True)
        self.response(self.guest, "/calendar", 200)
        self.switch("marketing", True)
        self.response(self.guest, "/contact-us", 200)
        self.switch("cms", False)
        self.response(self.guest, "/calendar", 404)
        self.response(self.admin, "/dashboard/todo", 200)
        self.response(self.guest, "/articles/local/news", 404)
        self.response(self.guest, "/", 200)

    def test_public_module_detail_pages(self):
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            db.execute("insert into seat_table(seat_table_id,name) values(82,'QA counter')")
            db.execute("insert into team_member(team_member_id,name,team_id,position) values(83,'QA adviser',1,1)")
            db.execute("insert into vacancy(vacancy_id,title,description,status,job_location) values(84,'QA vacancy','Test','open','Demo')")
        routes = [("catering", "/o/table/82/qa", "QA counter", "/o/table/9999/sample"),
                  ("appointments", "/book-appointment/83", "QA adviser", "/book-appointment/9999"),
                  ("recruitment", "/vacancy/84/demo", "QA vacancy", "/vacancy/9999/sample"),
                  ("marketing", "/write-testimonial", None, None)]
        for key, path, marker, missing in routes:
            with self.subTest(module=key):
                self.response(self.guest, path, 404)
                self.switch(key, True)
                _, body = self.response(self.guest, path, 200)
                if marker:
                    self.assertIn(marker, body)
                if missing:
                    self.response(self.guest, missing, 404)
                self.switch(key, False)
                self.response(self.guest, path, 404)

    def test_document_route_keeps_group_scope_and_data(self):
        storage = Path(self.env["LARAVEL_STORAGE_PATH"]) / "app/public/documentFile"
        storage.mkdir(parents=True)
        (storage / "sample.pdf").write_bytes(b"%PDF-1.5\nfixture\n")
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            db.execute("insert into document_file(document_file_id,name,file_path,description,creator_id) values(7,'Fixture','documentFile/sample.pdf','Demo file',1)")
        path = "/document/file/display/7"
        self.response(self.guest, path, 404)
        self.switch("documents", True)
        headers, body = self.response(self.guest, path, 200)
        self.assertTrue(body.startswith("%PDF"))
        self.assertIn("no-store", headers["Cache-Control"])
        headers, _ = self.response(self.guest, path+"?download=1", 200)
        self.assertIn("attachment", headers["Content-Disposition"])
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            db.execute("insert into user_group(user_group_id,name,description) values(1,'Fixture group','Demo')")
            db.execute("insert into document_file__user_group(document_file_id,user_group_id) values(7,1)")
        self.response(self.guest, path, 404)
        self.response(self.admin, path, 404)
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            db.execute("insert into user__user_group(user_id,user_group_id) values(1,1)")
        self.response(self.admin, path, 200)
        self.switch("documents", False)
        self.response(self.admin, path, 404)
        self.assertTrue((storage / "sample.pdf").is_file())
        self.assertEqual(self.query("select count(*) from document_file where document_file_id=7"), [(1,)])

    def test_cached_routes_keep_runtime_module_state(self):
        subprocess.run([*self.php, "artisan", "route:cache"], cwd=qa.ROOT, env=self.env,
                       timeout=60, check=True, stdout=subprocess.DEVNULL)
        self.response(self.guest, "/about-us", 404)
        self.switch("cms", True)
        self.response(self.guest, "/about-us", 200)
        self.switch("cms", False)
        self.response(self.guest, "/about-us", 404)
        self.response(self.guest, "/products", 200)


if __name__ == "__main__":
    unittest.main(verbosity=2)
