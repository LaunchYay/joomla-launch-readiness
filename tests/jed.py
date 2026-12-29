"""tests/jed.py ADDRESS USER PASSWORD ZIP : puts the package through the JED Checker and prints what it says"""
import os, sys
from playwright.sync_api import sync_playwright
at, user, word, package = sys.argv[1:]; os.makedirs("shots", exist_ok=True)
with sync_playwright() as pw:
    p = pw.chromium.launch().new_page(viewport={"width": 1280, "height": 900}); p.set_default_timeout(30000)
    try:
        p.goto(at + "/administrator/"); p.fill("#mod-login-username", user); p.fill("#mod-login-password", word); p.press("#mod-login-password", "Enter"); p.wait_for_timeout(5000)
        hide = p.get_by_role("button", name="Hide Forever")
        if hide.count(): hide.first.click(); p.wait_for_timeout(3000)
        links = p.evaluate("[...document.querySelectorAll('a')].map(a => a.href).filter(h => h.includes('jedchecker'))"); print(links)
        p.goto(links[0] if links else at + "/administrator/index.php?option=com_jedchecker&view=uploads"); p.wait_for_timeout(4000); print(p.url)
        p.set_input_files("input[type=file]", package); p.wait_for_timeout(1500); p.screenshot(path="shots/1.png", full_page=True)
        b = p.locator("button:visible, a.btn:visible", has_text="Submit"); print([x.inner_text() for x in p.locator("button:visible, a.btn:visible").all()][:20])
        if b.count(): b.first.click()
        p.wait_for_timeout(6000); p.locator("button:visible, a.btn:visible", has_text="Check").first.click()
        p.wait_for_timeout(20000); p.screenshot(path="shots/2.png", full_page=True)
        t = p.inner_text("main, #content, body"); print(t[t.find("JED Checker"):][-5000:])
    except Exception as x:
        p.screenshot(path="shots/9.png", full_page=True); print(repr(x)[:900]); sys.exit(1)
