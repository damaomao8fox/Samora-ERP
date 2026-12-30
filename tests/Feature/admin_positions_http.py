"""Isolated end-to-end tests for the administrator's position/permissions forms.
Run: python tests/Feature/admin_positions_http.py (see account_registration_http.py for PHP settings).
"""
import contextlib
import sqlite3
import unittest
from pathlib import Path
from urllib.parse import urlsplit

import account_registration_http as qa

INDEX = "/dashboard/positions"
ASSIGN = INDEX + "/assign"


class AdminPositions(unittest.TestCase):
    setUpClass = classmethod(qa.Registration.setUpClass.__func__)
    environment = staticmethod(qa.Registration.environment)
    query = qa.Registration.query
    server = qa.Registration.server
    assert_untouched = qa.Registration.assert_untouched

    def setUp(self):
        qa.Registration.setUp(self)
        self.base = self.server()
        self.admin = qa.Browser(self.base)
        self.login(self.admin, qa.OWNER)
        self.member = qa.Browser(self.base)
        self.assertIn(self.member.signup()[0], (302, 303))
        self.uid = self.scalar("select id from users where email=?", qa.MEMBER)
        self.wid = self.scalar("select id from warehouses where is_default=1")

    def login(self, browser, email):
        self.assertIn(browser.submit("/login", dict(email=email, password=qa.PASS))[0], (302, 303))

    def scalar(self, sql, *params):
        return self.query(sql, *params)[0][0]

    def check_page(self, browser, path):
        status, _, html = browser.fetch(path)
        if status != 200:
            log = Path(self.env["LARAVEL_STORAGE_PATH"]) / "logs/laravel.log"
            tail = [s[:400] for s in log.read_text(encoding="utf-8", errors="replace").splitlines() if ".ERROR" in s] if log.exists() else []
            self.fail(f"{path} => {status}; PHP errors {tail[-1:]}")
        return html

    def save(self, url, fields, form=INDEX, valid=True):
        response = self.admin.submit(url, fields, form)
        self.assertIn(response[0], (302, 303))
        dest = urlsplit(response[1]["Location"])
        self.assertEqual(dest.path, INDEX)
        page = self.check_page(self.admin, dest.path + (("?" + dest.query) if dest.query else ""))
        if valid:
            self.assertNotIn('role="alert"', page)
        else:
            self.assertIn('role="alert"', page)
        return page

    def draft(self, name="演示仓库岗"):
        return {"name": name, "owner_scope": "own", "warehouse_scope": "selected",
                "permissions[0]": "inventory.warehouses.view", "permissions[1]": "inventory.receive",
                "warehouse_ids[0]": self.wid}

    def test_admin_create_edit_assign_multi_revoke(self):
        self.assertIn(INDEX, self.check_page(self.admin, "/dashboard/users"))
        home = self.check_page(self.admin, INDEX)
        for heading in ("岗位与权限", "菜单权限", "操作权限", "数据权限", "普通账户的岗位分配"):
            self.assertIn(heading, home)
        first = self.save(INDEX, self.draft())
        self.assertIn("岗位权限已保存", first)
        a = self.scalar("select id from rbac_positions where name='演示仓库岗'")
        self.assertEqual(self.query("select warehouse_id from rbac_position_warehouses where position_id=?", a), [(self.wid,)])
        self.save(INDEX, dict(name="本人销售只读", owner_scope="own", warehouse_scope="selected",
                              **{"permissions[0]": "sales.view"}))
        b = self.scalar("select id from rbac_positions where name='本人销售只读'")
        member_form = INDEX + f"?member={self.uid}"
        saved = self.save(ASSIGN, {"user_id": self.uid, "position_ids[0]": a, "position_ids[1]": b}, member_form)
        self.assertIn("账户岗位已保存", saved)
        self.assertEqual(self.query("select position_id from rbac_user_positions where user_id=? order by position_id", self.uid),
                         [(a,), (b,)])
        self.assertIn("本人销售只读", self.check_page(self.admin, INDEX))
        # Changing an existing position's menu/action/ranges replaces old choices; an empty selection never means all.
        edit = INDEX + f"/{a}/update"
        self.save(edit, dict(name="只读仓库岗", owner_scope="own", warehouse_scope="selected",
                              **{"permissions[0]": "inventory.warehouses.view"}), INDEX + f"?edit={a}")
        self.assertEqual(self.query("select permission_key from rbac_position_permissions where position_id=?", a),
                         [("inventory.warehouses.view",)])
        self.assertEqual(self.scalar("select count(*) from rbac_position_warehouses where position_id=?", a), 0)
        self.assertEqual(self.scalar("select warehouse_scope from rbac_positions where id=?", a), "selected")
        self.save(edit, dict(name="暂停仓库", owner_scope="own", warehouse_scope="selected", is_active=0),
                  INDEX + f"?edit={a}")
        self.save(ASSIGN, {"user_id": self.uid, "position_ids[0]": a}, member_form, valid=False)
        self.assertEqual(self.scalar("select count(*) from rbac_user_positions where user_id=?", self.uid), 2)
        self.save(ASSIGN, {"user_id": self.uid, "position_ids[0]": b}, member_form)
        self.assertEqual(self.query("select position_id from rbac_user_positions where user_id=?", self.uid), [(b,)])
        revoked = self.save(ASSIGN, {"user_id": self.uid}, member_form)
        self.assertIn("已撤销此账户的所有岗位", revoked)
        self.assertEqual(self.scalar("select count(*) from rbac_user_positions"), 0)
        self.assertEqual(self.scalar("select role from users where id=?", self.uid), "standard")

    def test_reject_invalid_data_and_account_targets(self):
        for change in ({"permissions[1]": "undeclared.permission"},
                       {"permissions[0]": "sales.view"},
                       {"permissions[1]": "inventory.warehouses.create"},
                       {"owner_scope": "bad"}, {"warehouse_scope": "bad"}, {"warehouse_ids[0]": 999999}):
            with self.subTest(change=change):
                self.save(INDEX, {**self.draft(), **change}, valid=False)
                self.assertEqual(self.scalar("select count(*) from rbac_positions"), 0)
        self.save(INDEX, self.draft())
        self.save(INDEX, self.draft(), valid=False)
        target = self.scalar("select id from rbac_positions")
        for fields in ({"user_id": self.owner_before[0][0], "position_ids[0]": target},
                       {"user_id": 999999, "position_ids[0]": target},
                       {"user_id": self.uid, "position_ids[0]": 999999},
                       {"user_id": self.uid, "position_ids[0]": target, "position_ids[1]": target}):
            with self.subTest(fields=fields):
                self.save(ASSIGN, fields, valid=False)
                self.assertEqual(self.scalar("select count(*) from rbac_user_positions"), 0)

    def test_only_verified_administrator_can_read_or_change(self):
        self.save(INDEX, self.draft())
        pid = self.scalar("select id from rbac_positions")
        original = self.query("select * from rbac_positions order by id")
        guest = qa.Browser(self.base)
        self.check_page(guest, "/login")  # establish normal CSRF session
        for actor in (guest, self.member):
            self.assertIn(actor.fetch(INDEX)[0], (302, 303, 403))
            for path, form in ((INDEX, self.draft("ignored")), (INDEX+f"/{pid}/update", self.draft("ignored")),
                               (ASSIGN, {"user_id": self.uid, "position_ids[0]": pid})):
                self.assertIn(actor.fetch(path, form, "/login")[0], (302, 303, 403))
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            db.execute("update users set role='admin', email_verified_at=null where id=?", (self.uid,))
        for path, data in ((INDEX, None), (INDEX,self.draft("ignored")),
                           (INDEX+f"/{pid}/update", self.draft("ignored")), (ASSIGN,{"user_id":self.uid})):
            self.assertIn(self.member.fetch(path, data, "/login")[0], (302,303,403))
        self.assertEqual(self.query("select * from rbac_positions order by id"), original)
        self.assertEqual(self.scalar("select count(*) from rbac_user_positions"), 0)


if __name__ == "__main__":
    unittest.main(verbosity=2)
