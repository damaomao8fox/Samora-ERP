"""Black-box inventory tests. Set SAMARIUM_TEST_PHP if PHP is not on PATH.
Uses a throwaway SQLite database and the loopback HTTP server from registration QA.
"""
import contextlib
import json
import sqlite3
import unittest
from urllib.parse import urlencode, urlsplit
from pathlib import Path

import account_registration_http as qa

PAGE = "/dashboard/inventory/warehouses"
POST = "/dashboard/inventory/movements"


class WarehouseHTTP(unittest.TestCase):
    setUpClass = classmethod(qa.Registration.setUpClass.__func__)
    environment = staticmethod(qa.Registration.environment)
    query = qa.Registration.query
    server = qa.Registration.server
    assert_untouched = qa.Registration.assert_untouched

    def setUp(self):
        qa.Registration.setUp(self)
        with contextlib.closing(sqlite3.connect(self.dbfile)) as conn, conn:
            self.product = conn.execute(
                "insert into product (name,description,selling_price,stock_count,stock_applicable,inventory_unit,featured_product)"
                " values ('QA商品','isolated',1,0,'yes','pcs','no')").lastrowid
        self.main = self.query("select id from warehouses where is_default=1")[0][0]
        self.base = self.server()
        self.admin = qa.Browser(self.base)
        self.assertEqual(qa.redirect_path(self.admin.submit("/login", dict(email=qa.OWNER, password=qa.PASS))), "/dashboard")

    def html(self, path):
        status, _, html = self.admin.fetch(path)
        if status != 200:
            log = Path(self.env["LARAVEL_STORAGE_PATH"]) / "logs" / "laravel.log"
            errors = [line[:500] for line in log.read_text(encoding="utf-8", errors="replace").splitlines() if ".ERROR" in line] if log.exists() else []
            self.fail(f"HTTP {status} on {path}: {errors[-1:]}")
        return html

    def form(self, kind, warehouse=None):
        path = PAGE + "?" + urlencode(dict(warehouse_id=warehouse or self.main, item=self.product, mode=kind))
        fields = qa.Inputs(self.html(path)).fields
        self.assertIn("operation_key", fields)
        return path, {k: fields[k] for k in ("_token", "warehouse_id", "product_id", "kind", "operation_key", "expected_quantity") if k in fields}

    def send(self, form, **extra):
        path, fields = form
        response = self.admin.fetch(POST, {**fields, "quantity":"1", "reason":"测试单据", **extra}, path)
        target = urlsplit(response[1].get("Location", ""))
        self.assertEqual(qa.redirect_path(response), PAGE)
        return self.html(target.path + "?" + target.query)

    def test_dashboard_business_flow(self):
        self.assertIn(PAGE, self.html("/dashboard/inventory"))
        home = self.html(PAGE)
        self.assertIn("仓库作业台", home)
        self.assertIn("QA商品", home)
        self.assertIn("按原单退货", home)
        create = {"code":"sh-02", "name":"上海测试仓"}
        self.assertEqual(qa.redirect_path(self.admin.submit(PAGE, create)), PAGE)
        other = self.query("select id from warehouses where code='SH-02'")[0][0]
        self.assertIn("上海测试仓", self.html(PAGE))
        self.assertEqual(qa.redirect_path(self.admin.submit(PAGE, create)), PAGE)
        self.assertIn("此仓库编码已存在", self.html(PAGE))

        receive = self.form("receive")
        self.assertIn("已记账", self.send(receive, quantity="10.50"))
        self.assertIn("已记账", self.send(receive, quantity="10.50"))
        self.assertEqual(self.query("select count(*) from stock_movements where type='receive'"), [(1,)])
        self.assertIn("已记账", self.send(self.form("issue"), quantity="1.25"))
        self.assertIn("已记账", self.send(self.form("transfer"), quantity="4.25", to_warehouse_id=other))
        stale = self.form("count")
        self.assertEqual(float(stale[1]["expected_quantity"]), 5)
        self.assertIn("已记账", self.send(self.form("receive"), quantity="0.50"))
        self.assertIn("账面库存已经变化", self.send(stale, quantity="3.75"))
        self.assertIn("已记账", self.send(self.form("count"), quantity="3.75"))
        self.assertIn("已记账", self.send(self.form("count", other), quantity="0"))
        self.assertEqual(self.query("select warehouse_id,quantity from warehouse_stocks where product_id=? order by warehouse_id", self.product),
                         [(self.main, 3.75), (other, 0)])
        self.assertEqual(self.query("select stock_count from product where product_id=?", self.product), [(3.75,)])
        self.assertEqual(self.query("select before_quantity,delta,after_quantity from stock_movements where type='count' order by id"),
                         [(5.5, -1.75, 3.75), (4.25, -4.25, 0)])
        self.assertNotIn("QA商品", self.html(PAGE+"?q=no-match"))
        self.assertIn("没有符合条件", self.html(PAGE+"?q=no-match"))
        self.assertIn("-1.75", self.html(PAGE+"?type=count"))

    def test_legacy_product_detail_links_to_warehouse_ledger(self):
        class Snapshots(qa.HTMLParser):
            def __init__(self, html):
                super().__init__()
                self.values = []
                self.feed(html)
            def handle_starttag(self, tag, attrs):
                attrs = dict(attrs)
                if "wire:snapshot" in attrs:
                    self.values.append(attrs["wire:snapshot"])

        for with_opening, expected in [(False, "查看分仓结存及库存流水"), (True, "以下为历史采购")]:
            with self.subTest(with_opening=with_opening):
                if with_opening:
                    with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
                        db.execute("update product set opening_stock_timestamp='2024-01-01 00:00:00',opening_stock_count=0 where product_id=?", (self.product,))
                html = self.html("/dashboard/inventory")
                snapshot = next(s for s in Snapshots(html).values if json.loads(s)["memo"]["name"] == "inventory.inventory-component")
                component = dict(snapshot=snapshot, updates={}, calls=[dict(path="", method="displayProductDetail", params=[self.product])])
                token = qa.Inputs(html).fields["_token"]
                req = qa.Request(self.base + "/livewire/update", json.dumps({"_token":token,"components":[component]}).encode(),
                                 {"Content-Type":"application/json","Accept":"application/json","X-Livewire":"true"})
                with self.admin.opener.open(req, timeout=20) as response:
                    body = json.load(response)["components"][0]["effects"]["html"]
                    self.assertIn(expected, body)
                    self.assertIn(PAGE, body)

    def test_rejections_leave_stock_unchanged(self):
        for payload in [dict(quantity="-1"), dict(quantity="0"), dict(quantity="0.001"), dict(quantity="wrong"),
                        dict(reason=""), dict(operation_key="not-a-key")]:
            with self.subTest(payload=payload):
                self.assertIn("本次操作未记账", self.send(self.form("receive"), **payload))
        self.assertIn("库存不足", self.send(self.form("issue"), quantity="1"))
        self.assertEqual(self.query("select count(*) from stock_movements where type!='opening'"), [(0,)])
        self.assertEqual(self.query("select stock_count from product where product_id=?", self.product), [(0,)])
        # A valid session does not bypass Laravel's CSRF middleware.
        path, fields = self.form("receive")
        self.assertEqual(self.admin.fetch(POST, {**fields, "_token":"invalid", "reason":"测试", "quantity":"5"}, path)[0], 419)

    def test_guest_and_standard_cannot_write_or_read(self):
        outsider = qa.Browser(self.base)
        for role in ("guest", "standard"):
            with self.subTest(role=role):
                if role == "guest":
                    outsider.fetch("/login")
                else:
                    self.assertEqual(qa.redirect_path(outsider.signup()), "/user/profile")
                self.assertIn(outsider.fetch(PAGE)[0], (302, 403))
                self.assertIn(outsider.fetch(PAGE, {"code":"NO", "name":"禁止"})[0], (302, 403))
                self.assertIn(outsider.fetch(POST, {"warehouse_id":self.main, "product_id":self.product})[0], (302, 403))
        self.assertEqual(self.query("select count(*) from warehouses where code='NO'"), [(0,)])
        self.assertEqual(self.query("select count(*) from stock_movements"), [(0,)])


if __name__ == "__main__":
    unittest.main(verbosity=2)
