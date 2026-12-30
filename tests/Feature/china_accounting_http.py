"""Exercise accounting through Laravel HTTP/CSRF on disposable SQLite databases.
Optional SAMARIUM_TEST_APP / SAMARIUM_TEST_PHP as in account_registration_http.py.
"""
import contextlib
import re
import sqlite3
import unittest
import uuid
from html import unescape
from pathlib import Path
from urllib.parse import urlsplit
import account_registration_http as qa

HOME = "/dashboard/china-accounting"


class ChinaAccounting(unittest.TestCase):
    setUpClass = classmethod(qa.Registration.setUpClass.__func__)
    environment = staticmethod(qa.Registration.environment)
    query = qa.Registration.query
    server = qa.Registration.server
    assert_untouched = qa.Registration.assert_untouched

    def setUp(self):
        qa.Registration.setUp(self)
        base = self.server()
        self.owner, self.checker, self.guest = (qa.Browser(base) for _ in range(3))
        self.assertIn(self.owner.submit("/login", dict(email=qa.OWNER, password=qa.PASS))[0], (302,303))
        self.assertIn(self.checker.signup()[0], (302,303))
        self.assertIn(self.checker.fetch(HOME)[0], (302,303,403))
        with contextlib.closing(sqlite3.connect(self.dbfile)) as db, db:
            db.execute("update users set role='admin',email_verified_at=CURRENT_TIMESTAMP where email=?", (qa.MEMBER,))
        self.checker=qa.Browser(base)
        self.assertIn(self.checker.submit("/login",dict(email=qa.MEMBER,password=qa.PASS))[0],(302,303))

    def assert_page(self, actor, url):
        status, _, html = actor.fetch(url)
        log = Path(self.env["LARAVEL_STORAGE_PATH"]) / "logs/laravel.log"
        if status != 200:
            tail = [s[:600] for s in log.read_text(encoding="utf-8",errors="replace").splitlines() if ".ERROR" in s] if log.exists() else []
            self.fail(f"{url}: {status}, {tail[-1:]}")
        return html

    def submit(self, actor, path, fields, form, ok=True):
        self.assert_page(actor,form)
        res=actor.submit(path,fields,form)
        self.assertIn(res[0],(302,303),str(res[0])+": "+res[2][:250])
        dest=urlsplit(res[1]["Location"])
        page=self.assert_page(actor,dest.path+(("?"+dest.query) if dest.query else ""))
        self.assertEqual('role="alert"' not in page,ok,unescape(re.sub(r"<[^>]+>"," ",page))[:2000])
        return page

    def book(self,name):
        self.submit(self.owner,HOME,dict(name=name,taxpayer_type="general",start_date="2026-12-01"),HOME)
        return self.query("select id from cn_books where name=?",name)[0][0]

    def posted(self,book,summary,lines,**extras):
        uri=HOME+"/"+str(book); form=uri+"?period=2026-12"
        fields=dict(voucher_date="2026-12-03",summary=summary,request_key=str(uuid.uuid4()),entry_mode="manual",**extras)
        for i,(code,dr,cr,partner) in enumerate(lines):
            fields.update({f"lines[{i}][account_code]":code,f"lines[{i}][debit]":dr,f"lines[{i}][credit]":cr,f"lines[{i}][partner]":partner})
        self.submit(self.owner,uri+"/vouchers",fields,form)
        self.submit(self.owner,uri+"/vouchers",fields,form)
        ids=self.query("select id from cn_vouchers where book_id=? and summary=?",book,summary)
        self.assertEqual(len(ids),1)
        v=str(ids[0][0]); self.submit(self.owner,uri+"/vouchers/"+v+"/review",{},form,False)
        self.submit(self.checker,uri+"/vouchers/"+v+"/review",{},form)
        self.submit(self.checker,uri+"/vouchers/"+v+"/post",{},form)
        return v

    def test_financial_flow_and_reports(self):
        b=self.book("独立商贸演示"); other=self.book("第二套账"); path=f"{HOME}/{b}"; form=path+"?period=2026-12"
        sale=self.posted(b,"赊销商品",[("1122","113","","客户甲"),("5001","","100",""),("22210102","","13","")])
        body=self.assert_page(self.owner,form+"&account_code=1122")
        self.assertIn("客户甲",body); self.assertIn('data-pnl="net">100.00',body); self.assertIn("赊销商品",body)
        foreign=f"{HOME}/{other}?period=2026-12&voucher={sale}"
        self.assertEqual(self.owner.fetch(foreign)[0],404)
        self.assertNotIn("客户甲",self.assert_page(self.owner,f"{HOME}/{other}?period=2026-12"))
        self.posted(b,"月底损益结转",[("5001","100","",""),("3103","","100","")])
        self.assertIn('data-pnl="net">100.00',self.assert_page(self.owner,form))
        template=dict(entry_mode="receipt",voucher_date="2026-12-04",summary="回款",source_ref="BANK-0001",amount="13.00",partner="客户甲",request_key=str(uuid.uuid4()))
        self.submit(self.owner,path+"/vouchers",template,form)
        self.submit(self.owner,path+"/vouchers",{**template,"request_key":str(uuid.uuid4())},form)
        self.assertEqual(self.query("select count(*) from cn_vouchers where summary='回款'"),[(1,)])
        v=str(self.query("select id from cn_vouchers where summary='回款'")[0][0])
        self.submit(self.checker,path+"/vouchers/"+v+"/review",{},form)
        self.submit(self.checker,path+"/vouchers/"+v+"/post",{},form)
        body=self.assert_page(self.owner,form)
        self.assertRegex(body,r'客户甲</td><td class="money">100\.00')
        self.submit(self.owner,path+"/vouchers/"+v+"/reverse",dict(reversal_date="2026-12-05",reason="收款已退回"),form)
        rv=str(self.query("select id from cn_vouchers where reversal_of_id=?",v)[0][0])
        self.submit(self.checker,path+"/vouchers/"+rv+"/review",{},form)
        self.submit(self.checker,path+"/vouchers/"+rv+"/post",{},form)
        self.assertRegex(self.assert_page(self.owner,form),r'客户甲</td><td class="money">113\.00')
        self.submit(self.owner,path+"/close",dict(period="2026-12",confirm=1),form)
        self.assertEqual(self.query("select status from cn_periods where book_id=? and period='2026-12'",b),[("closed",)])
        self.assertIn("已封账",self.assert_page(self.owner,form))
        self.assertIn(self.guest.fetch(form)[0],(302,303,403))

    def test_reject_invalid_draft_preserves_database(self):
        b=self.book("甲账"); path=f"{HOME}/{b}"; form=path+"?period=2026-12"
        f=dict(voucher_date="2026-12-11",summary="bad",entry_mode="manual",request_key=str(uuid.uuid4()),
               **{"lines[0][account_code]":"1002","lines[0][debit]":"99.999","lines[1][account_code]":"3001","lines[1][credit]":"99.99"})
        self.submit(self.owner,path+"/vouchers",f,form,False)
        self.submit(self.owner,path+"/vouchers",{**f,"lines[0][debit]":"99.98"},form,False)
        self.assertEqual(self.query("select count(*) from cn_vouchers where book_id=?",b),[(0,)])

if __name__ == "__main__":
    unittest.main(verbosity=2)
