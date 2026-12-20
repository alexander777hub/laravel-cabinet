"""End-to-end smoke test with a real HTTP session and queue worker."""
import sys
from pathlib import Path
from sample_offer import match_last_item
from playwright.sync_api import sync_playwright, expect

url = sys.argv[1] if len(sys.argv)>1 else 'http://localhost:8089'
with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_page()
    page.set_default_timeout(9000)
    errors = []
    page.on('pageerror', lambda e: errors.append(str(e)))
    page.on('response',lambda r: print(r.status,r.url) if r.status>=400 else None)
    page.goto(url)
    expect(page.locator('tbody tr:visible')).to_have_count(10)
    page.locator('nav button').last.click()
    expect(page.locator('tbody tr:visible')).to_have_count(1)
    page.locator('nav button').first.click()
    page.locator('input[type=search]').fill('Sinikon')
    expect(page.locator('tbody tr:visible')).to_have_count(1)
    page.locator('input[type=search]').fill('')
    page.locator('.payer').click()
    expect(page.locator('dialog[open]')).to_contain_text('buyer@example.com')
    page.keyboard.press('Escape')
    with page.expect_download() as response:
        page.locator('.actions a').click()
    assert response.value.path().read_bytes()==Path('invoice-demo.pdf').read_bytes()
    print('PDF, details and filters OK')
    page.locator('[name=mode]').select_option('employee')
    expect(page.locator('[name=mode]')).to_have_value('employee')
    match_last_item(page, url.rstrip("/"))
    for stage in ['received','ready','packing','shipped','processing']:
        page.locator('.demo > button').click()
        page.locator(f'a[href="?scenario={stage}"]').click()
        expect(page.locator('#offer')).to_have_attribute('data-scenario',stage)
        page.locator('.history').click()
        expect(page.locator('dialog[open]')).to_be_visible()
        page.keyboard.press('Escape')
    print('Scenarios OK')
    page.locator('.notes').click()
    page.locator('textarea').fill('Проверка')
    page.locator('dialog form button').first.click()
    expect(page.locator('.toast')).to_have_text('Заметка сохранена×')
    other = browser.new_page()
    other.goto(url)
    expect(other.locator('.notes')).to_have_count(0)
    other.locator('[name=mode]').select_option('employee')
    other.locator('.notes').click()
    assert other.request.get(url.rstrip('/')+'/notes').json()==[]
    other.close()
    page.reload()
    page.locator('.notes').click()
    expect(page.locator('.note p')).to_have_text('Проверка')
    page.locator('.note button').first.click()
    page.locator('textarea').fill('Обновлено')
    page.locator('dialog form button').first.click()
    expect(page.locator('.toast')).to_have_text('Заметка сохранена×')
    page.locator('.notes').click()
    expect(page.locator('.note p')).to_have_text('Обновлено')
    page.once('dialog',lambda d:d.accept())
    page.locator('.note button').last.click()
    expect(page.locator('.toast')).to_have_text('Заметка удалена×')
    page.locator('.notes').click()
    expect(page.locator('.note')).to_have_count(0)
    print('Notes CRUD OK')
    assert not errors,errors
    # Add an eleventh row only in this browser to exercise pagination.
    def extra_row(route):
        response = route.fetch()
        row = '<tr data-status="pending" data-text="sample" x-show="visible.includes(10)"><td>Sample</td></tr>'
        route.fulfill(response=response, body=response.text().replace('</tbody>', row + '</tbody>'))
    page.route(base_url := url.rstrip('/')+'/', extra_row)
    page.goto(base_url)
    page.locator('.pages button').last.click()
    expect(page.locator('tbody tr:visible')).to_have_count(1)
    expect(page.locator('tbody tr:visible')).to_contain_text('Sample')
    page.locator('input[type=search]').fill('Sinikon')
    expect(page.locator('tbody tr:visible')).to_contain_text('Sinikon')
    print('Product pagination OK')
    browser.close()
