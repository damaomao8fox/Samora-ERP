"""Real Laravel HTTP/CSRF/SQLite tests. Uses private fixtures only.
SAMARIUM_TEST_PHP may point at the desktop php.exe. Run: python tests/Feature/inventory_returns_http.py
"""
import contextlib
import sqlite3
import unittest
import uuid

import account_registration_http as harness

ROUTE = "/dashboard/inventory/returns"


class Returns(unittest.TestCase):
    # Reuse the isolated Laravel application/bootstrap/HTTP server without collecting registration tests.
    setUpClass = classmethod(harness.Registration.setUpClass.__func__)
    environment = staticmethod(harness.Registration.environment)
    server = harness.Registration.server
    query = harness.Registration.query
    assert_untouched = harness.Registration.assert_untouched

    def setUp(self):
        harness.Registration.setUp(self)
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            db.executescript("""
                INSERT INTO warehouses(code,name,is_default) VALUES('RT','退货仓',0);
                INSERT INTO product(product_id,name,description,selling_price,stock_count,stock_applicable,featured_product)
                    VALUES(91,'样品零件','合成数据',30,10,'yes','no');
                INSERT INTO product(product_id,name,description,selling_price,base_product_id,inventory_unit_consumption,featured_product)
                    VALUES(92,'样品整盒','合成数据',60,91,2,'no');
                INSERT INTO sale_invoice(sale_invoice_id,sale_invoice_date,payment_status,total_amount,creation_status)
                    VALUES(81,'2026-01-01','paid',120,'closed'),(82,'2026-01-01','pending',35,'progress');
                INSERT INTO sale_invoice_item(sale_invoice_item_id,sale_invoice_id,product_id,quantity,unit,price_per_unit)
                    VALUES(71,81,92,2,'盒',60),(72,82,91,1,'件',35);
                INSERT INTO purchase(purchase_id,creation_status) VALUES(61,'created');
                INSERT INTO purchase_item(purchase_item_id,purchase_id,product_id,quantity,unit,purchase_price_per_unit,purchase_price_total)
                    VALUES(51,61,91,12.5,'件',11.2,140);
            """)
        self.main = self.query("select id from warehouses where is_default=1")[0][0]
        self.alt = self.query("select id from warehouses where code='RT'")[0][0]
        self.base = self.server()
        self.b = harness.Browser(self.base)
        self.assertEqual(harness.redirect_path(self.b.submit("/login", dict(email=harness.OWNER, password=harness.PASS))), "/dashboard")

    def entry(self, kind="sale", **change):
        return dict(dict(kind=kind, document_id=81 if kind == "sale" else 61, line_id=71 if kind == "sale" else 51,
                         warehouse_id=self.alt, quantity="1", reason="合成测试", operation_key=str(uuid.uuid4())), **change)

    def post(self, entry, valid=True, browser=None):
        form = ROUTE + "?kind={kind}&document_id={document_id}".format(**entry)
        b = browser or self.b
        status, _, html = b.fetch(form)
        self.assertEqual(status, 200, html[:200])
        self.assertIn("退货", html)
        status, _, _ = b.fetch(ROUTE, entry, form)
        if status != 302:
            from pathlib import Path
            path = Path(self.env["LARAVEL_STORAGE_PATH"]) / "logs/laravel.log"
            msg = path.read_text("utf-8", errors="replace") if path.exists() else ""
            self.fail(f"HTTP {status}: " + "\n".join(s for s in msg.splitlines() if "ERROR" in s)[:1500])
        html = b.fetch(form)[2]
        self.assertIn("库存已过账" if valid else 'role="alert"', html)

    def test_sales_purchase_replay_atomicity_and_preserved_history(self):
        original = self.query("select * from sale_invoice_item")
        invoice = self.query("select * from sale_invoice")
        purchase = self.query("select * from purchase_item")
        e = self.entry()
        self.post(e)
        self.post(e)  # identical retry, same return, no double posting
        self.post({**e, "reason":"另一次操作"}, False)
        self.assertEqual(self.query("select quantity from warehouse_stocks where warehouse_id=? and product_id=91", self.alt), [(2,)])
        self.post(self.entry(quantity="2"), False)  # only one box remains
        self.post(self.entry())
        self.post(self.entry(kind="purchase", quantity="1.25"))
        self.post(self.entry(kind="purchase", quantity="4.00"), False)  # 2.75 in this warehouse
        self.post(self.entry(kind="purchase", warehouse_id=self.main, quantity="9"))
        self.post(self.entry(kind="purchase", warehouse_id=self.main, quantity="3"), False)  # exceeds original cumulative qty
        self.assertEqual(self.query("select quantity from warehouse_stocks where warehouse_id=? and product_id=91", self.alt), [(2.75,)])
        self.assertEqual(self.query("select stock_count from product where product_id=91"), [(3.75,)])
        self.assertEqual(self.query("select delta from stock_movements where reference_type='inventory_return' order by id"),
                         [(2,), (2,), (-1.25,), (-9,)])
        self.assertEqual(self.query("select kind,product_id,unit_price from inventory_returns order by id"),
                         [("sale",92,60),("sale",92,60),("purchase",91,11.2),("purchase",91,11.2)])
        self.assertEqual(original, self.query("select * from sale_invoice_item"))
        self.assertEqual(invoice, self.query("select * from sale_invoice"))
        self.assertEqual(purchase, self.query("select * from purchase_item"))
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db:
            for sql in ("DELETE FROM inventory_returns","UPDATE inventory_returns SET quantity=55",
                        "UPDATE sale_invoice_item SET quantity=9 WHERE sale_invoice_id=81",
                        "UPDATE sale_invoice_item SET deleted_at='2026-01-01' WHERE sale_invoice_id=81",
                        "UPDATE sale_invoice SET deleted_at='2026-01-01' WHERE sale_invoice_id=81",
                        "DELETE FROM purchase WHERE purchase_id=61",
                        "UPDATE purchase_item SET purchase_price_total=1 WHERE purchase_item_id=51"):
                with self.subTest(sql=sql), self.assertRaises(sqlite3.IntegrityError):
                    db.execute(sql)
        self.assertIn("另行核对财务", self.b.fetch(ROUTE)[2])

    def test_real_sale_then_return_checks_original_conversion(self):
        import subprocess
        program = r"""
require 'vendor/autoload.php'; $app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (realpath(Illuminate\Support\Facades\DB::connection()->getDatabaseName()) !== realpath(getenv('QA_DATABASE'))) {
    throw new RuntimeException('Not using the isolated test database.');
}
Illuminate\Support\Facades\Auth::loginUsingId(1);
app(App\Services\Inventory\TradeStockService::class)->addSale(82,92,2);
Illuminate\Support\Facades\DB::table('sale_invoice')->where('sale_invoice_id',82)->update(['creation_status'=>'closed']);
"""
        subprocess.run([*self.php, "-r", program], cwd=harness.ROOT, env=self.env, check=True, timeout=30)
        line = self.query("select sale_invoice_item_id from sale_invoice_item where sale_invoice_id=82 and product_id=92")[0][0]
        self.assertEqual(self.query("select product_id,delta from stock_movements where reference_type='sale_item' and reference_id=?", line), [(91,-4)])
        self.post(self.entry(document_id=82, line_id=line))
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            db.execute("update product set inventory_unit_consumption=3 where product_id=92")
        self.post(self.entry(document_id=82, line_id=line), False)
        self.assertEqual(self.query("select product_id,delta from stock_movements where reference_type='inventory_return'"), [(91,2)])

    def test_invalid_sources_and_permissions(self):
        for override in (dict(line_id=72), dict(document_id=82, line_id=72), dict(warehouse_id=999),
                         dict(document_id=404), dict(quantity="0.001"), dict(quantity="0"), dict(quantity="-1"),
                         dict(kind="purchase", document_id=61, line_id=51, quantity="0.01")):
            self.post(self.entry(**override), False)
        guest = harness.Browser(self.base)
        self.assertEqual(harness.redirect_path(guest.fetch(ROUTE)), "/login")
        standard = harness.Browser(self.base)
        self.assertEqual(harness.redirect_path(standard.signup()), "/user/profile")
        code = standard.fetch(ROUTE)[0]
        self.assertIn(code, (302, 403))
        self.assertIn(standard.fetch(ROUTE, self.entry())[0], (302, 403))
        self.assertEqual(self.query("select count(*) from inventory_returns"), [(0,)])
        self.assertEqual(self.query("select count(*) from stock_movements where reference_type='inventory_return'"), [(0,)])


if __name__ == "__main__":
    unittest.main(verbosity=2)
