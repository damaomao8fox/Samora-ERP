"""Position authorization on real ERP HTTP routes with disposable SQLite fixtures only."""
import contextlib
import sqlite3
import unittest
import uuid
from pathlib import Path

import account_registration_http as qa

WAREHOUSE = "/dashboard/inventory/warehouses"
MOVES = "/dashboard/inventory/movements"
RETURNS = "/dashboard/inventory/returns"
WM = "inventory.warehouses.view"
RM = "inventory.returns.view"
RW = "inventory.returns.create"


class PositionInventoryHTTP(unittest.TestCase):
    setUpClass = classmethod(qa.Registration.setUpClass.__func__)
    environment = staticmethod(qa.Registration.environment)
    server = qa.Registration.server
    query = qa.Registration.query
    assert_untouched = qa.Registration.assert_untouched

    def setUp(self):
        qa.Registration.setUp(self)
        self.base = self.server()
        self.staff = qa.Browser(self.base)
        self.admin = qa.Browser(self.base)
        self.assertEqual(qa.redirect_path(self.admin.submit("/login", dict(email=qa.OWNER, password=qa.PASS))), "/dashboard")
        self.assertEqual(self.staff.signup()[0], 302)
        self.uid = self.query("select id from users where email=?", qa.MEMBER)[0][0]
        self.main = self.query("select id from warehouses where is_default=1")[0][0]
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            self.alt = db.execute("insert into warehouses(code,name,is_default) values('A','乙仓示例',0)").lastrowid
            self.hidden = db.execute("insert into warehouses(code,name,is_default) values('S','秘密仓库实例',0)").lastrowid
            db.execute("""insert into product(product_id,name,description,stock_count,stock_applicable,selling_price,featured_product)
                       values(91,'回归商品','合成测试商品',0,'yes',8,'no')""")
            db.execute("""insert into product(product_id,name,description,stock_count,stock_applicable,selling_price,featured_product)
                       values(92,'仅秘密仓商品','合成测试商品',12,'yes',8,'no')""")
            db.execute("insert into warehouse_stocks(warehouse_id,product_id,quantity) values(?,92,12)",(self.hidden,))
            for doc, line, owner in ((701, 901, self.uid), (702, 902, 1), (703, 903, None)):
                db.execute("""insert into sale_invoice(sale_invoice_id,sale_invoice_date,payment_status,total_amount,creation_status,creator_id)
                           values(?,'2026-01-02','paid',80,'closed',?)""", (doc, owner))
                db.execute("""insert into sale_invoice_item(sale_invoice_item_id,sale_invoice_id,product_id,quantity,unit,price_per_unit)
                           values(?,?,91,10,'件',8)""", (line, doc))
                db.execute("insert into purchase(purchase_id,creation_status,creator_id) values(?,'created',?)", (doc, owner))
                db.execute("""insert into purchase_item(purchase_item_id,purchase_id,product_id,quantity,unit,purchase_price_per_unit,purchase_price_total)
                           values(?,?,91,10,'件',8,80)""", (line, doc))

    def position(self, name, keys, warehouses=(), owners="own", scope="selected"):
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            p = db.execute("insert into rbac_positions(name,owner_scope,warehouse_scope) values(?,?,?)", (name, owners, scope)).lastrowid
            db.execute("insert into rbac_user_positions(user_id,position_id) values(?,?)", (self.uid, p))
            db.executemany("insert into rbac_position_permissions(position_id,permission_key) values(?,?)", [(p, k) for k in keys])
            db.executemany("insert into rbac_position_warehouses(position_id,warehouse_id) values(?,?)", [(p, w) for w in warehouses])
            return p

    def status(self, response, expected):
        code, _, html = response
        if code == 500:
            log = Path(self.env["LARAVEL_STORAGE_PATH"]) / "logs/laravel.log"
            self.fail("HTTP 500: "+str([s[:300] for s in log.read_text("utf-8", errors="replace").splitlines() if ".ERROR" in s][-1:]))
        self.assertEqual(code, expected)
        return html

    def movement(self, kind="receive", note="本人常规作业", warehouse=None, quantity=1, **extra):
        return dict(dict(kind=kind, warehouse_id=warehouse or self.main, product_id=91,
                         quantity=quantity, reason=note, operation_key=str(uuid.uuid4())), **extra)

    def entry(self, warehouse=None, doc=701, line=901, reason="本人退货", kind="sale", quantity=1):
        return dict(kind=kind, warehouse_id=warehouse or self.main, document_id=doc, line_id=line,
                    quantity=quantity, reason=reason, operation_key=str(uuid.uuid4()))

    def test_inventory_menu_exact_operations_and_cross_warehouse_transfer(self):
        self.status(self.staff.fetch(WAREHOUSE),403)
        self.position("入库及单仓调拨",[WM,"inventory.receive","inventory.transfer"],[self.main])
        self.position("另仓单独调拨",[WM,"inventory.transfer"],[self.alt])
        self.position("只有操作没有菜单",["inventory.issue"],[self.main])
        self.status(self.admin.fetch(MOVES,self.movement(note="管理员私有备注",quantity=23)),302)
        self.status(self.admin.fetch(MOVES,self.movement(warehouse=self.hidden,quantity=4961)),302)
        self.status(self.staff.fetch(MOVES,self.movement()),302)
        html = self.status(self.staff.fetch(f"{WAREHOUSE}?warehouse_id={self.main}&item=91"),200)
        for hidden in ("秘密仓库实例","仅秘密仓商品","全仓合计","管理员私有备注","新建仓库","4985"):
            self.assertNotIn(hidden,html)
        for visible in ("本人常规作业","确认入库并记账"):
            self.assertIn(visible,html)
        self.status(self.staff.fetch(f"{WAREHOUSE}?warehouse_id={self.hidden}"),404)
        self.status(self.staff.fetch(f"{WAREHOUSE}?warehouse_id={self.main}&item=91&mode=count"),403)
        self.status(self.staff.fetch(WAREHOUSE,dict(code="NOP",name="未授权仓")),403)
        self.status(self.staff.fetch(MOVES,self.movement(product_id=92)),403)
        self.status(self.staff.fetch(MOVES,self.movement("issue")),403)
        self.status(self.staff.fetch(MOVES,self.movement("count",expected_quantity=24)),403)
        self.status(self.staff.fetch(MOVES,self.movement("receive",warehouse=self.hidden)),403)
        self.status(self.staff.fetch(MOVES,self.movement("transfer",to_warehouse_id=self.alt)),403)
        self.assertEqual(self.query("select count(*) from stock_movements where type='transfer_out'"),[(0,)])
        self.position("双仓调拨",[WM,"inventory.transfer"],[self.main,self.alt])
        self.status(self.staff.fetch(MOVES,self.movement("transfer",to_warehouse_id=self.alt, note="受限调拨关联备注")),302)
        self.assertEqual(self.query("select count(*) from stock_movements where type in ('transfer_in','transfer_out')"),[(2,)])
        self.assertNotIn("受限调拨关联备注",self.status(self.staff.fetch(WAREHOUSE),200))
        self.status(self.staff.fetch(MOVES,self.movement("transfer",to_warehouse_id=self.hidden)),403)
        self.status(self.staff.fetch(RETURNS),403)

    def test_return_lookup_history_and_post_use_one_position_with_creator(self):
        # First position can act on own documents at MAIN+ALT. The other can view/act on
        # ALL creators at MAIN, not ALT. Their data scopes must not form a Cartesian product.
        self.position("本人双仓",[RM,RW],[self.main,self.alt])
        self.position("默认仓所有单据",[RM,RW],[self.main],owners="all")
        self.status(self.admin.fetch(RETURNS,self.entry(warehouse=self.alt,doc=702,line=902,reason="他人退货内容")),302)
        self.status(self.admin.fetch(RETURNS,self.entry(warehouse=self.hidden,reason="另一仓退货内容",quantity=3)),302)
        self.status(self.staff.fetch(RETURNS,self.entry(warehouse=self.alt,reason="本人乙仓记录")),302)
        html = self.status(self.staff.fetch(f"{RETURNS}?warehouse_id={self.alt}&kind=sale&document_id=701"),200)
        for hidden in ("秘密仓库实例","他人退货内容","另一仓退货内容","document_id=702","document_id=703","本仓已退 4"):
            self.assertNotIn(hidden,html)
        for visible in ("本人乙仓记录","本仓已退 1","确认退货入库"):
            self.assertIn(visible,html)
        for kind in ("sale","purchase"):
            for doc,line in ((702,902),(703,903)):
                html = self.status(self.staff.fetch(f"{RETURNS}?warehouse_id={self.alt}&kind={kind}&document_id={doc}"),200)
                self.assertIn("未找到已完成的原单",html)
                self.assertNotIn('name="line_id"',html)
                self.status(self.staff.fetch(RETURNS,self.entry(self.alt,doc,line,kind=kind)),403)
        self.status(self.staff.fetch(f"{RETURNS}?warehouse_id={self.hidden}"),403)
        self.status(self.staff.fetch(RETURNS,self.entry(warehouse=self.hidden)),403)
        before=self.query("select count(*) from inventory_returns")
        self.status(self.staff.fetch(RETURNS,self.entry(self.alt,701,902)),302)
        self.assertEqual(before,self.query("select count(*) from inventory_returns"))
        self.status(self.staff.fetch(RETURNS,self.entry(self.main,702,902)),302)
        self.assertEqual(self.query("select count(*) from inventory_returns where warehouse_id=? and actor_id=?",self.main,self.uid),[(1,)])
        self.status(self.staff.fetch(WAREHOUSE),403)

    def test_readonly_return_and_role_revocation(self):
        self.position("仅异地退货",[RM,RW],[self.alt],owners="all")
        self.status(self.staff.fetch(f"{RETURNS}?warehouse_id={self.alt}"),403)
        self.status(self.staff.fetch(RETURNS,self.entry(warehouse=self.alt)),403)
        view = self.position("原单只读",[RM],[self.main,self.alt])
        html=self.status(self.staff.fetch(f"{RETURNS}?warehouse_id={self.alt}&document_id=701"),200)
        self.assertIn("明细 #901",html)
        self.assertNotIn("确认退货入库",html)
        self.status(self.staff.fetch(RETURNS,self.entry(warehouse=self.alt)),403)
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db,db:
            db.execute("update rbac_positions set is_active=0 where id=?",(view,))
        self.status(self.staff.fetch(RETURNS),403)
        self.assertEqual(self.query("select count(*) from inventory_returns"),[(0,)])


if __name__ == "__main__":
    unittest.main(verbosity=2)
