"""Black-box module settings checks on disposable SQLite, no installed application data.
Run: python tests/Feature/module_state_http.py (SAMORA_TEST_PHP may point to bundled PHP).
"""
import contextlib
import json
import sqlite3
import unittest
from html.parser import HTMLParser
from urllib.error import HTTPError
from urllib.request import Request

import account_registration_http as qa

INDEX = "/dashboard/modules"
OPTION = INDEX + "/collaboration"
TODO = "/dashboard/todo"


class Snapshots(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.by_name = {}
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        raw = dict(attrs).get("wire:snapshot")
        if raw:
            self.by_name[json.loads(raw)["memo"]["name"]] = raw


class ModuleSettings(unittest.TestCase):
    setUpClass = classmethod(qa.Registration.setUpClass.__func__)
    environment = staticmethod(qa.Registration.environment)
    query = qa.Registration.query
    server = qa.Registration.server
    assert_untouched = qa.Registration.assert_untouched

    def setUp(self):
        qa.Registration.setUp(self)
        self.base = self.server()
        self.admin = qa.Browser(self.base)
        self.login(self.admin)

    def login(self, browser):
        self.assertIn(browser.submit("/login", dict(email=qa.OWNER, password=qa.PASS))[0], (302, 303))

    def test_switch_and_reopen_existing_data(self):
        # An upgrade may contain optional records. Their existence must never opt a site in.
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db:
            with db:
                db.execute("insert into todo (title,status,creator_id) values (?,?,?)",
                           ("Fixture task", "open", self.owner_before[0][0]))
        record = self.query("select * from todo")
        self.assertEqual(self.query("select module_key from erp_module_flags"), [])
        self.assertEqual(self.admin.fetch(TODO)[0], 404)

        for value, wanted in [(1, 200), (0, 404), (1, 200)]:
            self.assertEqual(qa.redirect_path(self.admin.submit(OPTION, {"enabled": value}, INDEX)), INDEX)
            self.assertEqual(self.query("select enabled, updated_by from erp_module_flags"), [(value, self.owner_before[0][0])])
            self.assertEqual(self.query("select * from todo"), record)
            # Same installation, separate session.
            other = qa.Browser(self.base)
            self.login(other)
            self.assertEqual(other.fetch(TODO)[0], wanted)
        # A new PHP application process reads the saved value, not the old PHP session.
        fresh = qa.Browser(self.server())
        self.login(fresh)
        self.assertEqual(fresh.fetch(TODO)[0], 200)

    def test_admin_only_and_known_option_required(self):
        member = qa.Browser(self.base)
        self.assertIn(member.signup()[0], (302, 303))
        self.assertIn(member.fetch(INDEX)[0], (302, 403))
        self.assertIn(member.fetch(OPTION, {"enabled": 1})[0], (302, 403))
        for key in ("dashboard", "nonesuch", "project"):
            self.assertEqual(self.admin.submit(INDEX + "/" + key, {"enabled": 1}, INDEX)[0], 404)
        self.assertIn(self.admin.submit(OPTION, {"enabled": "unexpected"}, INDEX)[0], (302, 422))
        self.assertEqual(self.query("select module_key from erp_module_flags"), [])

    def refresh(self, browser, before, token):
        body = json.dumps({"_token": token, "components": [
            {"snapshot": before, "updates": {}, "calls": []},
        ]}).encode()
        request = Request(self.base + "/livewire/update", body, headers={
            "Content-Type": "application/json", "Accept": "application/json", "X-Livewire": "",
        })
        try:
            response = browser.opener.open(request, timeout=20)
        except HTTPError as ex:
            response = ex
        with response as r:
            return r.status

    def test_open_tab_refresh_obeys_current_switch(self):
        # Use the normal Livewire read-only refresh of an actual rendered component.
        self.assertEqual(qa.redirect_path(self.admin.submit(OPTION, {"enabled": 1}, INDEX)), INDEX)
        status, _, html = self.admin.fetch(TODO)
        self.assertEqual(status, 200)
        before = Snapshots(html).by_name["todo.dashboard.todo-component"]
        token = qa.Inputs(self.admin.fetch(INDEX)[2]).fields["_token"]

        self.assertEqual(self.refresh(self.admin, before, token), 200)
        self.assertEqual(qa.redirect_path(self.admin.submit(OPTION, {"enabled": 0}, INDEX)), INDEX)
        self.assertEqual(self.refresh(self.admin, before, token), 404)
        self.assertEqual(self.admin.fetch("/dashboard/inventory/warehouses")[0], 200)


    def test_public_optional_widget_does_not_disable_storefront(self):
        key = INDEX + "/marketing"
        guest = qa.Browser(self.base)
        token = qa.Inputs(guest.fetch("/login")[2]).fields["_token"]
        self.assertNotIn("ecomm-website.subscribe-us", Snapshots(guest.fetch("/")[2]).by_name)
        self.assertEqual(qa.redirect_path(self.admin.submit(key, {"enabled": 1}, INDEX)), INDEX)
        status, _, public = guest.fetch("/")
        self.assertEqual(status, 200)
        before = Snapshots(public).by_name["ecomm-website.subscribe-us"]
        self.assertEqual(self.refresh(guest, before, token), 200)
        self.assertEqual(qa.redirect_path(self.admin.submit(key, {"enabled": 0}, INDEX)), INDEX)
        self.assertEqual(self.refresh(guest, before, token), 404)
        status, _, public = guest.fetch("/")
        self.assertEqual(status, 200)
        self.assertNotIn("ecomm-website.subscribe-us", Snapshots(public).by_name)
        self.assertEqual(guest.fetch("/checkout")[0], 200)


if __name__ == "__main__":
    unittest.main(verbosity=2)
