import sys
from playwright.sync_api import sync_playwright, expect

base = (sys.argv[1] if len(sys.argv)>1 else 'http://localhost:8089').rstrip('/')
with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_page()
    page.set_default_timeout(8000)
    errors = []
    page.on("pageerror", lambda error: errors.append(str(error)))
    page.goto(base)
    for path in ['/', '/orders', '/']:
        if page.url != base + path:
            page.locator(f'.main-nav a[href="{path}"]').click()
        expect(page).to_have_url(base + path)
        expect(page.locator('.main-nav [aria-current]')).to_have_attribute('href', path)
        for width in (320, 390, 760, 761, 850, 1081, 1440):
            page.set_viewport_size({'width':width, 'height':900})
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), (path,width)
            if width in (320,1440):
                page.screenshot(path=f'/tmp/nav{width}.png',clip={'x':0,'y':0,'width':width,'height':220})
        page.locator('header .account').click()
        expect(page.locator('dialog[open]')).to_contain_text('buyer@example.com')
        page.keyboard.press('Escape')
        page.set_viewport_size({'width':390, 'height':850})
    assert not errors, errors
    print('Navigation and payer details OK')
