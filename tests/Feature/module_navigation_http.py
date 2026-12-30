"""Module menus, settings and storefront UI, via real HTTP and a disposable SQLite database."""
import re
import unittest
from pathlib import Path
from urllib.parse import urlsplit

import account_registration_http as qa


class ModuleNavigation(unittest.TestCase):
    setUpClass = classmethod(qa.Registration.setUpClass.__func__)
    environment = staticmethod(qa.Registration.environment)
    query = qa.Registration.query
    server = qa.Registration.server
    assert_untouched = qa.Registration.assert_untouched

    def setUp(self):
        qa.Registration.setUp(self)
        self.base = self.server()
        self.admin = qa.Browser(self.base)
        self.guest = qa.Browser(self.base)
        self.assertEqual(qa.redirect_path(self.admin.submit('/login', dict(email=qa.OWNER, password=qa.PASS))), '/dashboard')

    def page(self, browser, path):
        code, _, html = browser.fetch(path)
        if code != 200:
            log = Path(self.env["LARAVEL_STORAGE_PATH"]) / "logs/laravel.log"
            lines = log.read_text(encoding="utf-8", errors="replace").splitlines() if log.exists() else []
            self.fail(f"HTTP {code} for {path}: {[s[:400] for s in lines if '.ERROR' in s][-1:]}")
        return html

    def toggle(self, key, enabled):
        rsp = self.admin.submit('/dashboard/modules/' + key, {'enabled': int(enabled)}, '/dashboard/modules')
        self.assertEqual(qa.redirect_path(rsp), '/dashboard/modules')

    def menus(self):
        html = self.page(self.admin, '/dashboard')
        menus = re.findall(r'<nav[^>]*aria-label="管理后台业务菜单"[^>]*>(.*?)</nav>', html, re.S)
        self.assertEqual(len(menus), 2, "both desktop and mobile must use the same catalog")
        return [{urlsplit(href).path for href in re.findall(r'href="([^"]+)"', menu)} for menu in menus]

    def test_admin_toggling_and_reversible_navigation(self):
        keys = {'education':'/dashboard/educ/institution', 'events':'/dashboard/sponsors', 'cms':'/cms/gallery',
                'marketing':'/dashboard/contact-form', 'catering':'/dashboard/cafesale', 'recruitment':'/dashboard/vacancy',
                'appointments':'/dashboard/appointment', 'collaboration':'/dashboard/todo',
                'documents':'/dashboard/document/file', 'legacy_finance':'/dashboard/accounting'}
        settings = self.page(self.admin, '/dashboard/modules')
        self.assertEqual(settings.count('>已关闭</span>'), len(keys))
        self.assertNotIn('>已开启</span>', settings)
        core = {'/dashboard/modules','/dashboard/positions','/dashboard/product','/dashboard/customer',
                '/dashboard/purchase','/dashboard/sale','/dashboard/onlineorder','/dashboard/china-accounting',
                '/dashboard/china-vat','/dashboard/inventory/warehouses','/dashboard/report'}
        for menu in self.menus():
            self.assertTrue(core <= menu)
            self.assertFalse(set(keys.values()) & menu)
        for key, path in keys.items():
            with self.subTest(module=key):
                self.toggle(key, True)
                for menu in self.menus():
                    self.assertIn(path, menu)
                    self.assertFalse((set(keys.values())-{path}) & menu)
                self.toggle(key, False)
                for menu in self.menus():
                    self.assertNotIn(path, menu)
                    self.assertTrue(core <= menu)

    def test_public_storefront_independent_of_cms_marketing(self):
        self.assertIn('商城首页', self.page(self.guest, '/'))
        self.assertNotIn('/write-testimonial', self.page(self.guest, '/'))
        self.assertIn('/checkout', self.page(self.guest, '/'))
        self.toggle('marketing', True)
        html = self.page(self.guest, '/')
        self.assertIn('/write-testimonial', html)
        self.assertIn('ecomm-website.subscribe-us', html)
        self.toggle('cms', True)
        self.toggle('marketing', False)
        self.assertNotIn('ecomm-website.subscribe-us', self.page(self.guest, '/'))
        self.toggle('cms', False)
        self.assertIn('商城首页', self.page(self.guest, '/'))
        self.assertIn('购物车', self.page(self.guest, '/checkout'))


if __name__ == "__main__":
    unittest.main(verbosity=2)
