"""Browser regression with a disposable session, a real worker and a recalculated PDF."""
from playwright.sync_api import sync_playwright, expect
from pathlib import Path
import sys
import pymupdf

base = (sys.argv[1] if len(sys.argv)>1 else 'http://localhost:8089').rstrip('/')
with sync_playwright() as pw:
    browser=pw.chromium.launch()
    page=browser.new_page(viewport={'width':390,'height':900})
    page.set_default_timeout(12000)
    expect.set_options(timeout=15000)
    errors=[]
    page.on('pageerror',lambda error:errors.append(str(error)))
    page.on('response',lambda r:print(r.status,r.url) if r.status>=400 or r.status==202 else None)
    page.goto(base)
    page.locator('[name=mode]').select_option('employee')
    expect(page.locator('.employee-tools')).to_be_visible()
    page.locator('.pages select').select_option('5')
    expect(page.locator('tbody tr:visible')).to_have_count(5)
    page.locator('.pages button').last.click()
    page.locator('a.product').last.click()
    expect(page.locator('[name=status]')).to_have_value('pending')
    expect(page.locator('.price-jump')).to_be_in_viewport()
    page.locator('.price-jump').click()
    expect(page.locator('[name=status]')).to_have_value('matched')
    expect(page.locator('[name=price]')).to_be_focused()
    expect(page.locator('[name=price]')).to_be_in_viewport()
    client_name=page.locator('[name=clientName]').input_value()
    assert client_name=='Тройник DN160/110 45°'
    fields={'supplierName':'test','supplierSku':'SKU-10','quantity':'5','unit':'шт.','price':'123,45','shippingEta':'3 дня'}
    for name,value in fields.items():
        page.locator(f'[name={name}]').fill(value)
    assert page.evaluate('document.documentElement.scrollWidth<=innerWidth')
    page.locator('button[type=submit]').click()
    expect(page.locator('[role=status]')).to_have_text('Изменения сохранены')
    expect(page.locator('h1')).to_have_text(client_name)
    expect(page.locator('[name=clientName]')).to_have_value(client_name)
    expect(page.locator('[name=supplierName]')).to_have_value(fields['supplierName'])
    page.locator('.return').click()
    expect(page.locator('.summary strong')).to_have_text('132 403,25 ₽')
    expect(page.locator('tbody tr:visible')).to_have_count(5)
    expect(page.locator('a.product').last).to_be_visible()
    expect(page.locator('a.product').last.locator('b')).to_have_text(client_name)
    expect(page.locator('a.product').last.locator('small')).to_have_text('Товар поставщика: test')
    with page.expect_download() as response:
        page.locator('.actions a').click()
    pdf=pymupdf.open(response.value.path(),filetype='pdf')
    text=' '.join(p.get_text() for p in pdf)
    print(text[-220:])
    assert '132 403,25' in text and '617,25' in text
    pdf[0].get_pixmap().save('/tmp/invoice-test.png')
    other=browser.new_page()
    other.goto(base)
    expect(other.locator('.summary strong')).to_have_text('131 786 ₽')
    other.close()
    page.locator('a.product').last.click()
    expect(page.locator('h1')).to_have_text(client_name)
    expect(page.locator('[name=clientName]')).to_have_value(client_name)
    expect(page.locator('[name=supplierName]')).to_have_value('test')
    page.locator('.restore').click()
    page.locator('button[type=submit]').click()
    expect(page.locator('[role=status]')).to_have_text('Изменения сохранены')
    expect(page.locator('[name=status]')).to_have_value('pending')
    assert page.request.get(base+'/invoice').body()==Path('invoice-demo.pdf').read_bytes()
    assert not errors,errors
    print('Item edit, PDF, pagination, isolation and restore OK')
