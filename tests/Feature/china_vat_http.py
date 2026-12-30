"""VAT auxiliary register: isolated SQLite, actual admin login + CSRF-backed HTTP, no real ERP data."""
import contextlib
import sqlite3
import unittest
from urllib.parse import urlsplit
from pathlib import Path

import account_registration_http as qa

INDEX = "/dashboard/china-vat"
RECORD = INDEX + "/records"
RULE = INDEX + "/rules"


class ChinaVat(unittest.TestCase):
    setUpClass = classmethod(qa.Registration.setUpClass.__func__)
    environment = staticmethod(qa.Registration.environment)
    query = qa.Registration.query
    server = qa.Registration.server
    assert_untouched = qa.Registration.assert_untouched

    def setUp(self):
        qa.Registration.setUp(self)
        self.base = self.server()
        self.admin = qa.Browser(self.base)
        self.assertIn(self.admin.submit("/login", dict(email=qa.OWNER, password=qa.PASS))[0], (302, 303))
        with contextlib.closing(sqlite3.connect(self.dbfile)) as c:
            books = [(name, "CN_SMALL_2013", "CNY", kind, "2026-01-01") for name, kind in [("QA-S", "small"), ("QA-G", "general")]]
            c.executemany("INSERT INTO cn_books(name,standard_code,currency,taxpayer_type,start_date) VALUES(?,?,?,?,?)",books)
            c.commit()
        self.small, self.general = [x[0] for x in self.query("select id from cn_books where name like 'QA-%' order by id")]
        self.q = lambda sql, *p: self.query(sql,*p)[0][0]
        self.g13 = self.q("select id from cn_vat_rules where book_id is null and rate_bp=1300")
        self.s1 = self.q("select id from cn_vat_rules where book_id is null and rate_bp=100")
        self.s3 = self.q("select id from cn_vat_rules where book_id is null and rate_bp=300")

    def page(self,b,path):
        status,_,html = b.fetch(path)
        if status != 200:
            logs = Path(self.env["LARAVEL_STORAGE_PATH"]) / "logs" / "laravel.log"
            detail = [s[:350] for s in logs.read_text(encoding="utf-8",errors="replace").splitlines() if ".ERROR" in s] if logs.exists() else []
            self.fail(f"{path} -> {status}; {detail[-2:]}")
        return html

    def submit(self, path, d, good=True):
        form=INDEX+f"?book_id={d['book_id']}&month=2026-12"
        status,headers,_=self.admin.submit(path,d,form)
        self.assertIn(status,(302,303))
        dest=urlsplit(headers["Location"])
        self.assertEqual(dest.path,INDEX)
        page=self.page(self.admin,dest.path+"?"+dest.query)
        self.assertEqual('role="alert"' not in page,good)
        return page

    def rec(self,**kw):
        d=dict(book_id=self.general,direction="sale",reference="A/1",rule_id=self.g13,tax_date="2026-12-01",
               amount="113.00",price_mode="gross",invoice_type="none")
        return dict(d,**{}) | kw

    def test_general_and_reversal(self):
        self.submit(RECORD,self.rec())
        self.submit(RECORD,self.rec(),False)
        purchase=self.rec(reference="P/1",direction="purchase",rule_id=self.g13,amount="100.00",price_mode="net",invoice_type="special",invoice_no="QA-0001")
        self.submit(RECORD,dict(purchase,eligible=1),False)
        self.submit(RECORD,dict(purchase,eligible=1,document_tax="12.00"),False)
        self.submit(RECORD,dict(purchase,invoice_type="ordinary",eligible=1,document_tax="13.00"),False)
        self.submit(RECORD,dict(purchase,eligible=1,document_tax="13.00"))
        self.assertEqual(self.query("select net_fen,tax_fen,gross_fen,deductible_fen from cn_vat_records order by id"),[(10000,1300,11300,0),(10000,1300,11300,1300)])
        rid=self.q("select id from cn_vat_records where reference='P/1'")
        reverse=RECORD+f"/{rid}/reverse"
        data=dict(book_id=self.general,reverse_date="2027-01-01",reason="QA correction")
        self.submit(reverse,dict(data,book_id=self.small),False)
        self.submit(reverse,dict(data,reverse_date="2026-11-01"),False)
        page=self.submit(reverse,data)
        self.assertIn("-13.00",page)
        self.submit(reverse,data,False)
        self.assertEqual(self.query("select tax_fen,deductible_fen from cn_vat_records where reversal_of=? ",rid),[(-1300,-1300)])
        self.assertEqual(self.q("select count(*) from cn_vouchers"),0)

    def test_small_policy_dates_and_crossbook(self):
        d=self.rec(book_id=self.small,rule_id=self.s1,amount="101.00")
        self.submit(RECORD,d,False)
        self.submit(RECORD,dict(d,policy_ack=1,tax_date="2028-01-01"),False)
        self.submit(RECORD,dict(d,policy_ack=1,tax_date="2025-12-31"),False)
        self.submit(RECORD,dict(d,policy_ack=1,tax_date="2027-12-31"))
        self.assertEqual(self.query("select net_fen,tax_fen,gross_fen from cn_vat_records"),[(10000,100,10100)])
        self.submit(RECORD,dict(d,reference="S-2",rule_id=self.g13),False)
        p=dict(d,direction="purchase",rule_id=self.g13,invoice_type="special",invoice_no="QA",document_tax="13.00",amount="113.00")
        self.submit(RECORD,dict(p,eligible=1),False)
        self.submit(RECORD,p)
        self.assertEqual(self.q("select deductible_fen from cn_vat_records where direction='purchase'"),0)
        r=dict(book_id=self.small,label="测试版本",percent="3.00",seller_type="small",starts_on="2026-12-01",ends_on="2026-12-31",basis="QA isolated only")
        self.submit(RULE,r); self.submit(RULE,r,False)
        rule=self.q("select id from cn_vat_rules where book_id=?",self.small)
        self.submit(RECORD,self.rec(direction="purchase",rule_id=rule,policy_ack=1),False)
        self.submit(RECORD,dict(d,reference="S-3",rule_id=rule,policy_ack=1,tax_date="2027-01-01"),False)
        self.submit(RECORD,dict(d,reference="S-3",rule_id=rule,policy_ack=1,amount="0.50",price_mode="net"))
        self.assertEqual(self.q("select tax_fen from cn_vat_records where reference='S-3'"),2)
        self.submit(RECORD,dict(d,reference="S-4",amount="-1.00",policy_ack=1),False)
        self.submit(RECORD,dict(d,reference="S-4",amount="1.005",policy_ack=1),False)
        with contextlib.closing(sqlite3.connect(self.dbfile)) as c:
            c.execute("insert into cn_periods(book_id,period,status) values(?,?,?)",(self.small,'2026-12','closed'))
            c.commit()
        self.submit(RECORD,dict(d,reference="S-4",policy_ack=1),False)

    def test_admin_only(self):
        public=qa.Browser(self.base)
        self.assertNotEqual(public.fetch(INDEX)[0],200)
        member=qa.Browser(self.base)
        self.assertIn(member.signup()[0],(302,303))
        self.assertNotEqual(member.fetch(INDEX)[0],200)
        self.assertIn(member.fetch(RECORD,self.rec(),"/")[0],(302,303,401,403,419))
        self.assertEqual(self.q('select count(*) from cn_vat_records'),0)

if __name__=="__main__":
    unittest.main(verbosity=2)
