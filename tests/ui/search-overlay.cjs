const assert = require('node:assert/strict');
const path = require('node:path');
const { default: AxeBuilder } = require('@axe-core/playwright');

// Uji peningkatan yang sama pada formulir GET asli yang dirender server untuk setiap peran.
module.exports = async function checkSearchOverlay(page, label, out) {
  const originalUrl = page.url();
  const opener = page.getByRole('button', { name: label, exact: true });
  const dialog = page.getByRole('dialog', { name: label, exact: true });
  const form = page.locator('form[data-search-overlay]');
  assert.equal(await dialog.count(), 0, 'Search starts collapsed');
  await opener.focus(); await page.keyboard.press('Enter');
  await dialog.waitFor();
  assert(await form.evaluate(el => el.contains(document.activeElement)), 'Primary search control receives focus');
  const keyword = form.locator('[name=q]');
  const saved = await keyword.count() ? await keyword.inputValue() : null;
  if (saved !== null) await keyword.fill('Belum dikirim');
  for (let i = 0; i < 18; i++) {
    await page.keyboard.press('Tab');
    assert(await page.evaluate(() => document.activeElement === document.body || !!document.activeElement.closest('dialog')), 'Keyboard cannot reach background controls');
  }
  if (saved !== null) await keyword.focus();
  await page.keyboard.press('Escape'); await dialog.waitFor({ state: 'hidden' });
  assert(await opener.evaluate(el => el === document.activeElement));
  assert.equal(page.url(), originalUrl);
  await opener.click();
  if (saved !== null) { assert.equal(await keyword.inputValue(), 'Belum dikirim'); await keyword.fill(saved); }
  await dialog.getByRole('button', { name: 'Tutup', exact: true }).click();
  await dialog.waitFor({ state: 'hidden' });
  assert(await opener.evaluate(el => el === document.activeElement));
  await opener.click();
  const axe = await new AxeBuilder({ page }).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa','best-practice']).analyze();
  assert.deepEqual(axe.violations.map(v => ({ id: v.id, targets: v.nodes.map(n => n.target) })), [], label);
  for (const width of [320, 390, 768, 1280]) {
    await page.setViewportSize({ width, height: width === 320 ? 480 : 844 });
    for (const zoom of [false, true]) {
      const style = zoom ? await page.addStyleTag({ content: 'html {font-size:200%;}' }) : null;
      assert(await dialog.evaluate(el => { const b = el.getBoundingClientRect(); return b.left >= 0 && b.right <= innerWidth && b.top >= 0 && b.bottom <= innerHeight; }), 'Dialog fits viewport');
      assert(await form.evaluate(el => el.scrollWidth <= el.clientWidth), 'Search form does not overflow');
      const submit = form.locator('button[type=submit]'); await submit.scrollIntoViewIfNeeded(); await submit.focus();
      assert(await submit.evaluate(el => { const b = el.getBoundingClientRect(); return b.top >= 0 && b.bottom <= innerHeight && el.contains(document.elementFromPoint(b.x+b.width/2,b.y+b.height/2)); }), label + ' submit is visible above sidebar: ' + width + ' / zoom ' + zoom);
      if (style) await style.evaluate(el => el.remove());
    }
  }
  await page.setViewportSize({ width: 390, height: 844 });
  assert.equal(await dialog.evaluate(el => getComputedStyle(el).overscrollBehaviorY), 'contain');
  assert.equal(await dialog.evaluate(el => getComputedStyle(el, '::backdrop').overflowY), 'hidden');
  await page.screenshot({ path: path.join(out, 'search-overlay-mobile.png') });
  await page.mouse.click(2, 2); await dialog.waitFor({ state: 'hidden' });

  // Formulir yang hanya memakai daftar pilihan tetap harus terkirim tanpa JavaScript, termasuk kolom tersembunyi activity_id.
  const select = form.locator('select');
  if (await select.count()) {
    await opener.click();
    const value = await select.locator('option').last().getAttribute('value');
    await select.selectOption(value);
    const activityId = await form.locator('[name=activity_id]').count() ? await form.locator('[name=activity_id]').inputValue() : null;
    await form.locator('button[type=submit]').click();
    await page.waitForURL(url => url.searchParams.get('filter') === value);
    if (activityId) assert.equal(new URL(page.url()).searchParams.get('activity_id'), activityId);
    await page.reload(); await opener.click(); assert.equal(await select.inputValue(), value);
    await dialog.getByRole('button', { name: 'Tutup', exact: true }).click();
    await page.goBack(); await page.goForward();
    assert.equal(new URL(page.url()).searchParams.get('filter'), value);
    await page.goto(originalUrl);
  }

  const native = await page.context().browser().newContext({ javaScriptEnabled: false, storageState: await page.context().storageState() });
  try {
    const np = await native.newPage(); await np.goto(originalUrl);
    const nf = np.locator('form[data-search-overlay]');
    assert(await nf.isVisible()); assert.equal(await np.locator('dialog').count(), 0);
    if (await nf.locator('select').count()) {
      const value = await nf.locator('select option').last().getAttribute('value');
      await nf.locator('select').selectOption(value);
    }
    const expected = await nf.evaluate(el => Array.from(new FormData(el).entries()));
    await nf.locator('button[type=submit]').click(); await np.waitForLoadState('load');
    for (const [key, value] of expected) assert.equal(new URL(np.url()).searchParams.get(key), value, 'Native GET retains ' + key);
  } finally { await native.close(); }
};
