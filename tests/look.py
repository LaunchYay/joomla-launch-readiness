"""tests/look.py ADDRESS USER PASSWORD : reads the module on the dashboard as an administrator does; pictures in shots/"""
import os, re, subprocess, sys
from playwright.sync_api import sync_playwright
at, user, word = sys.argv[1:]; os.makedirs("shots", exist_ok=True)
def sh(s): print(subprocess.run(["docker", "exec", "jo", "sh", "-c", s], capture_output=True, text=True).stdout[-300:])
with sync_playwright() as pw:
    p = pw.chromium.launch().new_page(viewport={"width": 1280, "height": 900}); p.set_default_timeout(30000)
    def read():
        p.goto(at + "/administrator/index.php"); p.wait_for_timeout(3000)
        for b in p.locator(".shepherd-cancel-icon:visible, .btn-close:visible").all(): b.click(timeout=2000)
        return re.sub(r"\s+", " ", p.locator(".mod-launchreadiness").inner_text())
    def line(t, what):  # one line of the list
        return p.locator(".mod-launchreadiness > ul > li", has=p.locator(f"strong:text-is('{what}')")).inner_text().replace("\n", " ")
    try:
        p.goto(at + "/administrator/"); p.fill("#mod-login-username", user); p.fill("#mod-login-password", word); p.press("#mod-login-password", "Enter"); p.wait_for_timeout(5000)
        t = read(); print(t); p.screenshot(path="shots/01-dashboard.png")
        p.locator(".mod-launchreadiness").screenshot(path="shots/02-module.png")
        w = line(t, "Unfinished words"); assert "Mend" in w and "Our prices (lorem ipsum)" in w and "How we work" not in w, w
        l = line(t, "Links in articles"); assert "Mend" in l and "Welcome (to article 1)" in l and "Welcome (images/shop-front.jpg)" in l and "joomla_black" not in l, l
        assert "Mend" in line(t, "Menu") and "Offer" in line(t, "Menu"); assert "Offer" in line(t, "Pages kept from search engines")
        assert "Opening offer" in line(t, "Articles that visitors don't see"); b = line(t, "Articles without a description"); assert "Our prices" in b and "Welcome" not in b, b
        assert "OK" in line(t, "Open to visitors") and "OK" in line(t, "Search engines") and "OK" in line(t, "robots.txt") and "OK" in line(t, "Sample articles")
        p.locator(".mod-launchreadiness a", has_text="Our prices (lorem ipsum)").click(); p.wait_for_timeout(4000); assert "Our prices" in p.locator("#jform_title").input_value(); p.screenshot(path="shots/03-article.png")
        sh("cd /var/www/html && chmod 644 configuration.php && sed -i \"s/robots = '.*'/robots = 'noindex, nofollow'/; s/offline = .*;/offline = true;/; s/debug = .*;/debug = false;/\" configuration.php && printf 'User-agent: *\\nDisallow: /\\n' > robots.txt && grep -n 'robots\\|offline =' configuration.php")
        p.wait_for_timeout(3000); t = read(); assert all("Mend" in line(t, x) for x in ("Open to visitors", "Search engines", "robots.txt")), t; p.screenshot(path="shots/04-shut.png", full_page=True)
        print("the module is right")
    except Exception as x:
        p.screenshot(path="shots/99-error.png", full_page=True); print(repr(x)[:1500]); sys.exit(1)
