from playwright.sync_api import expect


def match_last_item(page, base):
    page.goto(base + '/products/10?scenario=processing')
    page.locator('.price-jump').click()
    page.locator('[name=supplierName]').fill('Тройник DN160/110 45°')
    page.locator('[name=price]').fill('100')
    page.locator('.item-page [type=submit]').click()
    expect(page.locator('[role=status]')).to_have_text('Изменения сохранены')
    page.locator('.return').click()
