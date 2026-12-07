// Run: node wp-content/themes/brewista/tests/frontend-regressions.cjs
const { test, before, after } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { createRequire } = require('node:module');
let playwright;
try { playwright = require('playwright'); }
catch {
  const bundled = process.env.BREWISTA_NODE_MODULES;
  if (!bundled) throw new Error('Install playwright or set BREWISTA_NODE_MODULES to the bundled node_modules directory.');
  playwright = createRequire(path.join(bundled, 'package.json'))('playwright');
}
const theme = path.resolve(__dirname, '..');
let browser;
before(async () => { browser = await playwright.chromium.launch({ channel: 'chrome', headless: true }); });
after(async () => { await browser?.close(); });

// Exercise the actual theme assets against their public DOM hooks, with no WordPress/database dependency.
async function fixture(t, body = '', { cart = [], reducedMotion = 'reduce', script = true, width = 1280, url = '/', noObserver = false } = {}) {
  const context = await browser.newContext({ viewport: { width, height: 800 }, reducedMotion });
  t.after(() => context.close());
  const page = await context.newPage();
  page.setDefaultTimeout(5000);
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  const shared = `<header class="site-header"><div class="hd-main"><button class="burger" aria-expanded="false">Menu</button><nav class="nav" id="primary-nav"><button id="nav-drawer-close">Đóng</button><ul><li class="has-mega" data-mega="menu"><a href="/menu/" aria-controls="mega-menu" aria-expanded="false">Thực đơn</a></li><li class="has-mega" data-mega="shop"><a href="/shop/" aria-controls="mega-shop" aria-expanded="false">Cửa hàng</a></li></ul></nav><div id="mega-menu" class="mega-panel" hidden><a href="/menu/">Xem thực đơn</a></div><div id="mega-shop" class="mega-panel" hidden><a href="/shop/">Xem cửa hàng</a></div></div></header><main id="main-content">${body}</main>`;
  await page.route('http://brewista.test/**', route => {
    const pathname = new URL(route.request().url()).pathname;
    if (pathname === '/style.css') return route.fulfill({ contentType: 'text/css', body: fs.readFileSync(path.join(theme, 'style.css'), 'utf8') });
    if (pathname === '/main.js') return route.fulfill({ contentType: 'text/javascript; charset=utf-8', body: fs.readFileSync(path.join(theme, 'assets/main.js'), 'utf8') });
    return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html class="js" lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>MedBrew regression</title><link rel="stylesheet" href="/style.css"><style>main { padding-top: 200px; }</style></head><body>${shared}${script ? '<script src="/main.js"></script>' : ''}</body></html>` });
  });
  await page.addInitScript(({ cart, noObserver }) => {
    if (noObserver) delete window.IntersectionObserver;
    localStorage.setItem('brewista_cart_v1', JSON.stringify(cart));
    window.brewistaData = { cartUrl: '', isLoggedIn: true, ajaxUrl: '/ajax', nonce: 'test' };
  }, { cart, noObserver });
  await page.goto('http://brewista.test' + url);
  t.after(() => { if (errors.length) t.diagnostic(JSON.stringify(errors)); });
  return { page, errors };
}

test('mega menu does not abort initialization of cart and account controls', async t => {
  const { page, errors } = await fixture(t, '<div id="cart-page-root"><div id="cart-items-list"></div><div id="cart-empty-state" hidden>Giỏ hàng đang trống</div></div>');
  assert.deepEqual(errors, []);
  assert.equal(await page.locator('#cart-empty-state').isVisible(), true);
});

test('page content remains visible when the main script is unavailable', async t => {
  const { page } = await fixture(t, '<section class="reveal">Cửa hàng tại nhà</section>', { script: false, reducedMotion: 'no-preference' });
  assert.equal(await page.locator('.reveal').evaluate(el => getComputedStyle(el).opacity), '1');
});

test('inactive menu underlines are hidden and current route is marked', async t => {
  const { page } = await fixture(t);
  const link = page.locator('.has-mega a').first();
  assert.equal(await link.evaluate(el => parseFloat(getComputedStyle(el, '::after').width)), 0);
  await link.evaluate(el => el.setAttribute('aria-current', 'page'));
  await page.waitForFunction(() => parseFloat(getComputedStyle(document.querySelector('.has-mega a'), '::after').width) > 0);
});

const tabs = '<div role="tablist"><button role="tab" data-acc-tab="auth" aria-selected="true" aria-controls="auth">Đăng nhập</button><button role="tab" data-acc-tab="track" aria-selected="false" aria-controls="track">Tra cứu</button></div><section id="auth" data-acc-panel="auth">Đăng nhập</section><section id="track" data-acc-panel="track" hidden>Tra cứu đơn hàng</section>';
test('account tabs support ArrowRight, Home and a single tab stop', async t => {
  const { page, errors } = await fixture(t, tabs);
  const auth = page.locator('[data-acc-tab="auth"]');
  const track = page.locator('[data-acc-tab="track"]');
  await auth.focus();
  await page.keyboard.press('ArrowRight');
  assert.equal(await track.getAttribute('aria-selected'), 'true');
  assert.equal(await track.evaluate(el => el === document.activeElement), true);
  assert.equal(await auth.getAttribute('tabindex'), '-1');
  assert.equal(await page.locator('#track').isVisible(), true);
  await page.keyboard.press('Home');
  assert.equal(await auth.getAttribute('aria-selected'), 'true');
  assert.deepEqual(errors, []);
});

test('form validation connects error messages without replacing existing descriptions', async t => {
  const { page } = await fixture(t, '<form id="brewista-login-form" novalidate><div class="field-group"><label for="login-user">Email</label><input id="login-user" name="login" required aria-describedby="login-help"><span id="login-help">Email đã đăng ký</span><span class="field-err" role="alert"></span></div><button type="submit">Đăng nhập</button></form>');
  await page.locator('form button').click();
  const input = page.locator('#login-user');
  assert.equal(await input.getAttribute('aria-invalid'), 'true');
  const ids = (await input.getAttribute('aria-describedby')).split(/\s+/);
  assert.ok(ids.includes('login-help'));
  assert.ok(ids.length > 1);
  assert.equal(await page.locator('#' + ids.find(id => id !== 'login-help')).textContent(), 'Vui lòng nhập thông tin này.');
  assert.equal(await input.evaluate(el => el === document.activeElement), true);
});

test('password visibility control changes input type and accessible name', async t => {
  const { page } = await fixture(t, '<label for="password">Mật khẩu</label><input id="password" type="password"><button class="pw-toggle" data-target="password">Hiện</button>');
  await page.locator('.pw-toggle').click();
  assert.equal(await page.locator('#password').getAttribute('type'), 'text');
  assert.equal(await page.locator('.pw-toggle').getAttribute('aria-label'), 'Ẩn mật khẩu');
});

test('cart quantity and grind changes update totals and preserve keyboard focus', async t => {
  const { page, errors } = await fixture(t, '<div id="cart-page-root"><div id="cart-step-items"><div id="cart-items-list"></div></div><div id="cart-empty-state" hidden></div><aside id="cart-summary-panel" hidden><div id="cart-step-checkout"><strong id="cart-total-amount"></strong></div></aside></div>', { cart: [{ id: 1, name: 'Arabica', price: 150000, qty: 1, weight: '250g', grind: 'whole' }] });
  await page.getByRole('button', { name: 'Tăng số lượng Arabica' }).click();
  assert.match(await page.locator('#cart-total-amount').textContent(), /300/);
  assert.equal(await page.getByRole('button', { name: 'Tăng số lượng Arabica' }).evaluate(el => el === document.activeElement), true);
  await page.getByRole('combobox', { name: 'Kiểu xay cho Arabica' }).selectOption('phin');
  assert.equal(await page.getByRole('combobox', { name: 'Kiểu xay cho Arabica' }).inputValue(), 'phin');
  assert.deepEqual(errors, []);
});

test('Escape from mega panel restores focus to its trigger and closes it', async t => {
  const { page } = await fixture(t);
  await page.locator('.has-mega a').first().focus();
  await page.locator('#mega-menu a').focus();
  await page.keyboard.press('Escape');
  assert.equal(await page.locator('#mega-menu').isVisible(), false);
  assert.equal(await page.locator('.has-mega a').first().evaluate(el => el === document.activeElement), true);
});

test('hero hides inactive slide controls from keyboard navigation', async t => {
  const { page } = await fixture(t, '<div class="hero" id="hero-carousel"><div class="hero-slide active"><div class="hero-in"><a href="/shop/">Mua hạt</a></div></div><div class="hero-slide"><div class="hero-in"><a href="/menu/">Thực đơn quán</a></div></div><div class="hero-dots"><button class="hero-dot" data-hero-dot="0">1</button><button class="hero-dot" data-hero-dot="1">2</button></div></div>');
  assert.equal(await page.locator('.hero-slide').nth(1).evaluate(el => el.inert), true);
  await page.locator('.hero-dot').nth(1).click();
  assert.equal(await page.locator('.hero-slide').first().evaluate(el => el.inert), true);
});

test('shop and menu filters work after header initialization', async t => {
  const { page, errors } = await fixture(t, '<div id="shop-cat-pills"><button class="pill active" data-cat="all">Tất cả</button><button class="pill" data-cat="arabica">Arabica</button></div><div id="shop-grid"><article class="shop-card" data-cat="arabica">Arabica</article><article class="shop-card" data-cat="robusta">Robusta</article></div><button data-menu-filter="coffee">Cà phê</button><button data-menu-filter="tea">Trà</button><div data-menu-block="coffee">Cà phê phin</div><div data-menu-block="tea">Trà đào</div>');
  await page.locator('[data-cat="arabica"]').first().click();
  assert.equal(await page.locator('.shop-card[data-cat="robusta"]').isVisible(), false);
  await page.locator('[data-menu-filter="tea"]').click();
  assert.equal(await page.locator('[data-menu-block="coffee"]').isVisible(), false);
  assert.deepEqual(errors, []);
});

for (const width of [375, 768, 1440]) {
  test(`navigation and content work at ${width}px`, async t => {
    const { page, errors } = await fixture(t, '<section class="reveal">Nội dung cửa hàng</section>', { width });
    assert.equal(await page.locator('.reveal').evaluate(el => getComputedStyle(el).opacity), '1');
    if (width < 1024) {
      const nav = page.locator('#primary-nav');
      assert.equal(await nav.evaluate(el => getComputedStyle(el).visibility), 'hidden');
      await page.locator('.burger').click();
      assert.equal(await page.locator('.burger').getAttribute('aria-expanded'), 'true');
      assert.equal(await page.locator('#nav-drawer-close').evaluate(el => el === document.activeElement), true);
      await page.keyboard.press('Shift+Tab');
      assert.equal(await nav.locator('a').last().evaluate(el => el === document.activeElement), true);
      await page.keyboard.press('Escape');
      assert.equal(await page.locator('.burger').getAttribute('aria-expanded'), 'false');
      assert.equal(await page.locator('.burger').evaluate(el => el === document.activeElement), true);
    }
    assert.deepEqual(errors, []);
  });
}

for (const method of ['cod', 'bank']) {
  test(`${method} checkout shows confirmation after a simulated server response`, async t => {
    const { page, errors } = await fixture(t, '<div id="cart-page-root"><div id="cart-step-items"><div id="cart-items-list"></div></div><div id="cart-empty-state" hidden></div><aside id="cart-summary-panel"><div id="cart-step-checkout"><form id="checkout-form" novalidate><label for="co-name">Họ tên</label><input id="co-name" name="customer_name" value="Khách kiểm thử" required><label for="co-payment">Thanh toán</label><select id="co-payment" name="payment_method"><option value="cod">COD</option><option value="bank">VietQR</option></select><button id="place-order-btn" type="submit">Đặt hàng</button><p id="checkout-msg"></p></form></div></aside><section id="cart-step-success" hidden><h2>Đặt hàng thành công</h2><strong id="co-success-code"></strong><strong id="co-success-total"></strong><div id="co-success-bank" hidden><span id="co-bank-note"></span></div></section></div>', { cart: [{ id: 1, name: 'Arabica', price: 150000, qty: 1, grind: 'whole' }] });
    let posted;
    await page.route('http://brewista.test/ajax', route => {
      posted = route.request().postData();
      return route.fulfill({ json: { success: true, data: { order_code: 'BRW-TEST-001', total: '150.000₫', payment_method: method } } });
    });
    await page.locator('#co-payment').selectOption(method);
    await page.locator('#place-order-btn').click();
    await page.locator('#cart-step-success').waitFor({ state: 'visible' });
    assert.equal(await page.locator('#co-success-code').textContent(), 'BRW-TEST-001');
    assert.equal(await page.locator('#cart-step-success').evaluate(el => el === document.activeElement), true);
    assert.equal(await page.locator('#co-success-bank').isVisible(), method === 'bank');
    assert.ok(posted.includes('brewista_place_order'));
    assert.equal(await page.evaluate(() => localStorage.getItem('brewista_cart_v1')), '[]');
    assert.deepEqual(errors, []);
  });
}

test('merging grind variants keeps focus on the same product', async t => {
  const { page } = await fixture(t, '<div id="cart-page-root"><div id="cart-items-list"></div><div id="cart-empty-state" hidden></div></div>', { cart: [
    { id: 1, name: 'Arabica', price: 150000, qty: 1, grind: 'whole' },
    { id: 2, name: 'Robusta', price: 120000, qty: 1, grind: 'whole' },
    { id: 1, name: 'Arabica', price: 150000, qty: 1, grind: 'phin' }
  ] });
  await page.getByRole('combobox', { name: 'Kiểu xay cho Arabica' }).first().focus();
  await page.getByRole('combobox', { name: 'Kiểu xay cho Arabica' }).first().selectOption('phin');
  assert.equal(await page.getByRole('combobox', { name: 'Kiểu xay cho Arabica' }).evaluate(el => el === document.activeElement), true);
});

test('order tracking announces a successful lookup after a simulated response', async t => {
  const { page, errors } = await fixture(t, '<form id="track-order-form" novalidate><label for="track-order-code">Mã đơn</label><input id="track-order-code" name="order_code" value="BRW-TEST-001" required><label for="track-phone">Số điện thoại</label><input id="track-phone" name="phone" type="tel" value="0901234567" required><button id="track-submit-btn" type="submit">Tra cứu</button></form><p id="track-msg" role="status" aria-live="polite"></p><div id="track-result" hidden></div>');
  await page.route('http://brewista.test/ajax', route => route.fulfill({ json: { success: true, data: { order: { code: 'BRW-TEST-001', customer_name: 'Khách kiểm thử', payment_method: 'cod', total_fmt: '150.000₫', status: 'pending', status_label: 'Chờ xác nhận', step: 1, items: [] } } } }));
  await page.locator('#track-submit-btn').click();
  await page.locator('#track-result').waitFor({ state: 'visible' });
  assert.equal(await page.locator('#track-msg').textContent(), 'Đã tìm thấy đơn BRW-TEST-001. Trạng thái: Chờ xác nhận.');
  assert.deepEqual(errors, []);
});

const strengthMarkup = '<input id="reg-pass" type="password"><div id="reg-pw-strength" class="pw-strength" aria-live="polite"><div class="pw-bar"><span></span></div><small></small></div>';
test('password strength hides the whole empty block and follows fill, clear and autofill change', async t => {
  const { page } = await fixture(t, strengthMarkup);
  const meter = page.locator('#reg-pw-strength');
  assert.equal(await meter.isVisible(), false);
  await page.locator('#reg-pass').fill('Abc1234567!');
  assert.equal(await meter.isVisible(), true);
  await page.locator('#reg-pass').fill('');
  assert.equal(await meter.isVisible(), false);
  await page.locator('#reg-pass').evaluate(el => { el.value = 'SavedPassword12!'; el.dispatchEvent(new Event('change', { bubbles: true })); });
  assert.equal(await meter.isVisible(), true);
});

test('direct empty category shows recovery and reset restores counts at initialization', async t => {
  const { page } = await fixture(t, '<div id="shop-cat-pills"><button class="pill active" data-cat="all">Tất cả</button><button class="pill" data-cat="gift">Quà tặng</button></div><p id="shop-result-count"></p><div id="shop-grid" data-initial-cat="gift"><article class="shop-card" data-cat="arabica">Arabica</article></div><div id="shop-empty-filter" hidden><button id="shop-reset-filter">Xóa bộ lọc</button></div>', { url: '/?cat=gift' });
  assert.equal(await page.locator('[data-cat="gift"]').isVisible(), false);
  assert.equal(await page.locator('#shop-empty-filter').isVisible(), true);
  assert.match(await page.locator('#shop-result-count').textContent(), /0/);
  await page.locator('#shop-reset-filter').click();
  assert.equal(await page.locator('.shop-card').isVisible(), true);
  assert.match(await page.locator('#shop-result-count').textContent(), /1/);
});

for (const width of [375, 768, 1440]) {
  test(`hero dots stay centered within two CSS pixels at ${width}px`, async t => {
    const { page } = await fixture(t, '<div class="hero" id="hero-carousel"><div class="hero-slide active"><div class="wrap hero-in"><div class="hero-copy"><h1>Cà phê rang mộc</h1><p class="lead">Hạt rang mới mỗi tuần</p><div class="hero-ctas"><a class="btn" href="/shop/">Mua hạt</a></div></div><div class="hero-art">Cà phê</div></div></div><div class="hero-dots"><button class="hero-dot">1</button><button class="hero-dot">2</button></div></div>', { width });
    const geometry = await page.evaluate(() => {
      const hero = document.querySelector('.hero').getBoundingClientRect(), dots = document.querySelector('.hero-dots').getBoundingClientRect(), cta = document.querySelector('.hero .btn').getBoundingClientRect();
      return { offset: Math.abs(hero.x + hero.width / 2 - dots.x - dots.width / 2), overlap: dots.left < cta.right && dots.right > cta.left && dots.top < cta.bottom && dots.bottom > cta.top };
    });
    assert.ok(geometry.offset <= 2, JSON.stringify(geometry));
    assert.equal(geometry.overlap, false);
  });
}

for (const noObserver of [false, true]) {
  test(`reveal recovers direct anchors, tall blocks and scroll restoration (observer ${!noObserver})`, async t => {
    const { page } = await fixture(t, '<section id="above" class="reveal" style="height:1800px">Tall section</section><section id="anchor" class="reveal" style="height:200px">Anchor</section><div style="height:1800px"></div><section id="below" class="reveal">Below</section>', { reducedMotion: 'no-preference', url: '/#anchor', noObserver });
    await page.waitForFunction(() => getComputedStyle(document.querySelector('#above')).opacity === '1');
    await page.waitForFunction(() => getComputedStyle(document.querySelector('#anchor')).opacity === '1');
    await page.evaluate(() => { location.hash = 'below'; });
    await page.waitForFunction(() => getComputedStyle(document.querySelector('#below')).opacity === '1');
    await page.goBack();
    await page.waitForFunction(() => getComputedStyle(document.querySelector('#anchor')).opacity === '1');
    await page.evaluate(() => { window.scrollTo(0, 4500); window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })); });
    assert.equal(await page.locator('#above').evaluate(el => getComputedStyle(el).opacity), '1');
  });
}

test('reveal starts 150px before the viewport and finishes without transition events', async t => {
  const { page } = await fixture(t, '<div style="height:550px"></div><section id="near" class="reveal" style="transition:none">Ready before scrolling</section><div style="height:1800px"></div>', { reducedMotion: 'no-preference' });
  const top = await page.locator('#near').evaluate(el => el.getBoundingClientRect().top);
  assert.ok(top > 800 && top < 950, `prefetch target top: ${top}`);
  await page.waitForFunction(() => getComputedStyle(document.querySelector('#near')).opacity === '1', null, { timeout: 2500 });
  await page.waitForFunction(() => !document.querySelector('#near').classList.contains('reveal'), null, { timeout: 2500 });
});

test('updated server prices require a second explicit checkout submission and preserve customer data', async t => {
  const { page } = await fixture(t, '<div id="cart-page-root"><div id="cart-items-list"></div><div id="cart-empty-state" hidden></div><aside id="cart-summary-panel"><strong id="cart-total-amount"></strong><div id="cart-step-checkout"><form id="checkout-form"><input name="customer_name" value="Khách kiểm thử"><button id="place-order-btn">Đặt hàng</button><p id="checkout-msg"></p></form></div></aside><section id="cart-step-success" hidden><strong id="co-success-code"></strong></section></div>', { cart: [{ id: 1, name: 'Arabica', price: 150000, qty: 2, grind: 'whole', weight: '250g' }] });
  const requests = [];
  await page.route('http://brewista.test/ajax', route => {
    requests.push(route.request().postData());
    return route.fulfill({ json: requests.length === 1 ? { success: false, data: { code: 'cart_price_changed', message: 'Giá đã thay đổi. Vui lòng xem lại tổng và đặt hàng lần nữa.', items: [{ id: 1, name: 'Arabica', price: 185000, qty: 2, grind: 'whole', weight: '250g' }], total_raw: 370000 } } : { success: true, data: { order_code: 'BRW-REVIEWED', total: '370.000₫', payment_method: 'cod' } } });
  });
  await page.locator('#place-order-btn').click();
  await page.waitForFunction(() => document.querySelector('#checkout-msg').textContent.includes('Giá đã thay đổi'));
  assert.equal(requests.length, 1);
  assert.equal(JSON.parse(requests[0].match(/name="items"\r\n\r\n([^\r]+)/)[1])[0].price, 150000);
  assert.match(await page.locator('#cart-total-amount').textContent(), /370/);
  assert.equal(await page.locator('[name="customer_name"]').inputValue(), 'Khách kiểm thử');
  assert.equal(await page.locator('#cart-step-success').isVisible(), false);
  assert.equal(await page.evaluate(() => JSON.parse(localStorage.getItem('brewista_cart_v1'))[0].price), 185000);
  await page.locator('#place-order-btn').click();
  await page.locator('#cart-step-success').waitFor({ state: 'visible' });
  assert.equal(JSON.parse(requests[1].match(/name="items"\r\n\r\n([^\r]+)/)[1])[0].price, 185000);
});

test('silent password-manager fill and clear update the entire strength block', async t => {
  const { page } = await fixture(t, strengthMarkup.replace('type="password"', 'type="password" value="Password123!"'));
  assert.equal(await page.locator('#reg-pw-strength').isVisible(), true);
  await page.locator('#reg-pass').evaluate(el => { el.value = ''; });
  await page.waitForFunction(() => document.querySelector('#reg-pw-strength').hidden);
  await page.locator('#reg-pass').evaluate(el => { el.value = 'Autofilled123!'; });
  await page.waitForFunction(() => !document.querySelector('#reg-pw-strength').hidden);
  assert.match(await page.locator('#reg-pw-strength small').textContent(), /Rất mạnh/);
});

test('failed checkout with partial price data preserves every local cart row', async t => {
  const cart = [{ id: 1, name: 'Arabica', price: 150000, qty: 1, grind: 'whole' }, { id: 2, name: 'Robusta', price: 120000, qty: 1, grind: 'phin' }];
  const { page } = await fixture(t, '<div id="cart-page-root"><div id="cart-items-list"></div><div id="cart-empty-state" hidden></div><aside id="cart-summary-panel"><div id="cart-step-checkout"><form id="checkout-form"><button id="place-order-btn">Đặt hàng</button><p id="checkout-msg"></p></form></div></aside></div>', { cart });
  await page.route('http://brewista.test/ajax', route => route.fulfill({ json: { success: false, data: { code: 'cart_price_changed', message: 'Vui lòng kiểm tra giỏ hàng.', items: [{ id: 1, grind: 'whole', price: 185000 }] } } }));
  await page.locator('#place-order-btn').click();
  await page.waitForFunction(() => document.querySelector('#checkout-msg').textContent.length > 0);
  const stored = await page.evaluate(() => JSON.parse(localStorage.getItem('brewista_cart_v1')));
  assert.equal(stored.length, 2);
  assert.equal(stored[0].price, 185000);
  assert.deepEqual(stored[1], cart[1]);
  assert.equal(await page.locator('.cart-item').count(), 2);
});

function ownerPriceMarkup(mode) {
  return mode === 'form' ? '<div id="brewista-owner-studio"><form id="owner-product-form" novalidate><label>Giá<input id="op-price" name="price" type="number" min="0" required></label><label>Giảm giá<input id="op-sale-price" name="sale_price" type="number" min="0"></label><button id="op-submit-btn">Lưu sản phẩm</button><p id="op-msg"></p></form></div>' : '<div id="brewista-owner-studio"><table><tbody><tr><td><input class="quick-price" type="number" min="0"></td><td><input class="quick-sale" type="number" min="0"></td><td><select class="quick-stock"><option value="in">Còn</option></select><button class="js-quick-save-price" data-id="1">Lưu giá</button></td></tr></tbody></table></div>';
}
const multipartValue = (body, key) => (body.match(new RegExp('name="' + key + '"\\r\\n\\r\\n([^\\r]*)')) || [])[1];
for (const mode of ['form', 'quick']) {
  test(`owner ${mode} accepts contact price and canonical integer boundaries without changing input`, async t => {
    const { page } = await fixture(t, ownerPriceMarkup(mode));
    const price = page.locator(mode === 'form' ? '#op-price' : '.quick-price');
    const sale = page.locator(mode === 'form' ? '#op-sale-price' : '.quick-sale');
    const save = page.locator(mode === 'form' ? '#op-submit-btn' : '.js-quick-save-price');
    const requests = [];
    await page.route('http://brewista.test/ajax', route => { requests.push(route.request().postData()); return route.fulfill({ json: { success: false, data: { message: 'Fixture response: saved data deliberately not persisted' } } }); });
    for (const [regular, discounted] of [['0', ''], ['0', '0'], ['185001', '0'], ['185001', '185000'], ['9007199254740991', '']]) {
      await price.fill(regular); await sale.fill(discounted);
      const count = requests.length;
      await save.click();
      await page.waitForFunction(() => !document.querySelector('#op-submit-btn, .js-quick-save-price').disabled);
      assert.equal(requests.length, count + 1, `${regular}/${discounted} must be submitted`);
      assert.equal(multipartValue(requests[count], 'price'), regular);
      assert.equal(multipartValue(requests[count], 'sale_price'), discounted === '' && mode === 'quick' ? '0' : discounted);
      assert.equal(await price.inputValue(), regular);
    }
  });
  test(`owner ${mode} rejects malformed and unsafe regular and sale prices before a request`, async t => {
    const { page } = await fixture(t, ownerPriceMarkup(mode));
    const price = page.locator(mode === 'form' ? '#op-price' : '.quick-price');
    const sale = page.locator(mode === 'form' ? '#op-sale-price' : '.quick-sale');
    const save = page.locator(mode === 'form' ? '#op-submit-btn' : '.js-quick-save-price');
    // Preserve raw malformed strings to exercise validation independently of native number sanitization.
    await price.evaluate(el => { el.type = 'text'; }); await sale.evaluate(el => { el.type = 'text'; });
    let requests = 0;
    await page.route('http://brewista.test/ajax', route => { requests++; return route.fulfill({ json: { success: false, data: { message: 'Unexpected submission' } } }); });
    const invalid = ['1e3', '185.000', '185,000', '1.5', '-1', 'NaN', 'Infinity', '9007199254740992', ' 185000', '185000 ', '01'];
    for (const field of ['regular', 'sale']) {
      for (const value of invalid) {
        await price.fill(field === 'regular' ? value : '185000'); await sale.fill(field === 'sale' ? value : '');
        await save.click();
        await page.waitForTimeout(25);
        assert.equal(requests, 0, `${field}: ${JSON.stringify(value)} must not reach the server`);
        if (mode === 'form') assert.equal(await (field === 'regular' ? price : sale).getAttribute('aria-invalid'), 'true', `${field}: ${value}`);
      }
    }
    await price.fill('0'); await sale.fill('1'); await save.click();
    assert.equal(requests, 0, 'positive sale cannot accompany contact pricing');
  });
}

for (const mode of ['form', 'quick']) {
  test(`owner ${mode} rejects an incomplete native number instead of treating sale as empty`, async t => {
    const { page } = await fixture(t, ownerPriceMarkup(mode));
    const price = page.locator(mode === 'form' ? '#op-price' : '.quick-price');
    const sale = page.locator(mode === 'form' ? '#op-sale-price' : '.quick-sale');
    await price.fill('185000');
    await sale.pressSequentially('e');
    assert.equal(await sale.evaluate(el => el.validity.badInput), true);
    let requests = 0;
    await page.route('http://brewista.test/ajax', route => { requests++; return route.fulfill({ json: { success: false, data: {} } }); });
    await page.locator(mode === 'form' ? '#op-submit-btn' : '.js-quick-save-price').click();
    await page.waitForTimeout(25);
    assert.equal(requests, 0);
    if (mode === 'form') assert.equal(await sale.getAttribute('aria-invalid'), 'true');
  });
}

function inventoryMarkup({ quantity = 20, stock = 'in', revision = 4 } = {}) {
  const product = { id: 1, source: 'brewista', name: 'Arabica', category: 'arabica', roast: 'medium', weight: '250g', price: 185000, sale_price: 0, stock, stock_status: stock, stock_quantity: quantity, stock_revision: revision, notes: '', description: '', image_url: '' };
  const fields = [['id','product_id','0'],['name','name','Arabica'],['weight','weight','250g'],['price','price','185000'],['sale-price','sale_price',''],['notes','notes',''],['image-url','image_url',''],['stock-revision','stock_revision','0']].map(([id,name,value]) => `<label>${name}<input id="op-${id}" name="${name}" value="${value}"></label>`).join('');
  return `<div id="brewista-toast-region"></div><div id="brewista-owner-studio"><h3 id="owner-product-form-title">Thêm</h3><form id="owner-product-form" novalidate>${fields}<select id="op-category" name="category"><option value="arabica">Arabica</option></select><select id="op-roast" name="roast"><option value="medium">Vừa</option></select><select id="op-stock" name="stock"><option value="in">Cho phép bán</option><option value="out">Tạm ngừng bán</option></select><label>Số lượng tồn (gói/quy cách)<input id="op-stock-quantity" name="stock_quantity" type="text" required></label><textarea id="op-desc" name="description"></textarea><button id="op-submit-btn">Lưu sản phẩm</button><button type="button" id="op-reset-btn">Hủy sửa</button><p id="op-msg"></p></form><button id="owner-inventory-refresh" type="button">Làm mới kho</button><p id="owner-inventory-msg" role="status"></p><table class="owner-table responsive-table"><tbody><tr data-product-row="1" data-source="brewista" data-stock-revision="${revision}"><td data-label="Giá"><input class="quick-price" value="185000"></td><td><input class="quick-sale" value=""></td><td><input class="quick-quantity" value="${quantity === null ? '' : quantity}" placeholder="Chưa thiết lập"></td><td><select class="quick-stock"><option value="in" ${stock === 'in' ? 'selected' : ''}>Bán</option><option value="out" ${stock === 'out' ? 'selected' : ''}>Ngừng</option></select></td><td><button class="js-quick-save-price" data-id="1">Lưu giá</button><button class="js-edit-product" data-product='${JSON.stringify(product)}'>Sửa</button></td></tr><tr data-order-row="2" data-order-status="pending"><td><select class="order-status-select"><option value="pending">Chờ</option><option value="cancelled">Hủy</option></select><button class="js-update-order" data-id="2">Cập nhật</button></td></tr></tbody></table></div>`;
}
const inventoryState = (quantity, revision, stock = 'in') => ({ id: 1, source: 'brewista', stock_quantity: quantity, stock_revision: revision, stock_status: stock, stock_managed: quantity !== null, in_stock: stock === 'in' && (quantity === null || quantity > 0) });
async function inventoryRoute(page, handle) {
  const requests = [];
  await page.route('http://brewista.test/ajax', async route => {
    const body = route.request().postData(); requests.push(body);
    const result = handle(body, requests.length);
    await route.fulfill({ status: result.status || 200, json: result.json || result });
  });
  return requests;
}
for (const quantity of ['20', '0']) {
  test(`owner new product submits stock quantity ${quantity} and revision`, async t => {
    const { page } = await fixture(t, inventoryMarkup());
    const requests = await inventoryRoute(page, () => ({ success: false, data: { message: 'Fixture' } }));
    await page.locator('#op-stock-quantity').fill(quantity); await page.locator('#op-submit-btn').click();
    await page.waitForFunction(() => !document.querySelector('#op-submit-btn').disabled);
    assert.equal(multipartValue(requests[0], 'stock_quantity'), quantity);
    assert.equal(multipartValue(requests[0], 'stock_revision'), '0');
    await page.locator('.js-edit-product').click();
    assert.equal(await page.locator('#op-stock-quantity').inputValue(), '20');
    assert.equal(await page.locator('#op-stock-revision').inputValue(), '4');
    await page.locator('#op-reset-btn').click();
    assert.equal(await page.locator('#op-stock-quantity').inputValue(), '');
    assert.equal(await page.locator('#op-stock-revision').inputValue(), '0');
    assert.equal(await page.locator('#op-stock-quantity').getAttribute('required'), '');
  });
}
for (const mode of ['form', 'quick']) {
  test(`owner ${mode} rejects invalid quantities and clearing initialized stock`, async t => {
    const { page } = await fixture(t, inventoryMarkup());
    const requests = await inventoryRoute(page, () => ({ success: false, data: {} }));
    if (mode === 'form') await page.locator('.js-edit-product').click();
    const input = page.locator(mode === 'form' ? '#op-stock-quantity' : '.quick-quantity');
    for (const value of ['', '-1', '1.5', '1e3', '01', ' 2', '9007199254740992']) {
      await input.fill(value); await page.locator(mode === 'form' ? '#op-submit-btn' : '.js-quick-save-price').click();
      assert.equal(requests.length, 0, JSON.stringify(value));
    }
  });
  test(`owner ${mode} price-only save omits stock quantity; untracked stays blank`, async t => {
    const { page } = await fixture(t, inventoryMarkup({ quantity: null }));
    const requests = await inventoryRoute(page, () => ({ success: false, data: {} }));
    if (mode === 'form') await page.locator('.js-edit-product').click();
    await page.locator(mode === 'form' ? '#op-price' : '.quick-price').fill('190000');
    await page.locator(mode === 'form' ? '#op-submit-btn' : '.js-quick-save-price').click();
    await page.waitForFunction(() => !document.querySelector('#op-submit-btn').disabled && !document.querySelector('.js-quick-save-price').disabled);
    assert.equal(requests.length, 1);
    assert.equal(multipartValue(requests[0], 'stock_quantity'), undefined);
    assert.equal(multipartValue(requests[0], 'stock_revision'), '4');
  });
  test(`owner ${mode} conflict preserves stock entry and expected revision without resubmit`, async t => {
    const { page } = await fixture(t, inventoryMarkup());
    const requests = await inventoryRoute(page, () => ({ status: 409, json: { success: false, data: { code: 'stock_conflict', message: 'Kho đã đổi; kiểm tra lại.', inventory: [inventoryState(17, 5)] } } }));
    if (mode === 'form') await page.locator('.js-edit-product').click();
    await page.locator(mode === 'form' ? '#op-stock-quantity' : '.quick-quantity').fill('25');
    await page.locator(mode === 'form' ? '#op-submit-btn' : '.js-quick-save-price').click();
    await page.waitForFunction(() => !document.querySelector('#op-submit-btn').disabled && !document.querySelector('.js-quick-save-price').disabled);
    assert.equal(await page.locator(mode === 'form' ? '#op-stock-quantity' : '.quick-quantity').inputValue(), '25');
    assert.equal(mode === 'form' ? await page.locator('#op-stock-revision').inputValue() : await page.locator('[data-product-row]').getAttribute('data-stock-revision'), '4');
    await page.waitForTimeout(100); assert.equal(requests.length, 1);
    assert.match(await page.locator('#owner-inventory-msg').textContent(), /17/);
    assert.equal(JSON.parse(await page.locator('.js-edit-product').getAttribute('data-product')).stock_quantity, 17);
  });
}
test('quick success updates edit payload, manual flag and zero without changing manual sale permission', async t => {
  const { page } = await fixture(t, inventoryMarkup());
  const requests = await inventoryRoute(page, () => ({ success: true, data: { message: 'Đã lưu', inventory: [inventoryState(0, 5)] } }));
  await page.locator('.quick-price').fill('190000'); await page.locator('.quick-quantity').fill('0');
  await page.locator('.js-quick-save-price').click();
  await page.waitForFunction(() => !document.querySelector('.js-quick-save-price').disabled);
  assert.equal(multipartValue(requests[0], 'stock_quantity'), '0');
  const payload = JSON.parse(await page.locator('.js-edit-product').getAttribute('data-product'));
  assert.equal(payload.price, 190000); assert.equal(payload.stock_quantity, 0); assert.equal(payload.stock_revision, 5);
  assert.equal(await page.locator('.quick-stock').inputValue(), 'in');
  await page.locator('.js-edit-product').click();
  assert.equal(await page.locator('#op-stock-quantity').inputValue(), '0');
});
test('snapshot refresh protects dirty entries and controlled refresh discards only stock after review', async t => {
  const { page } = await fixture(t, inventoryMarkup());
  await inventoryRoute(page, () => ({ success: true, data: { inventory: [inventoryState(17, 5)] } }));
  await page.locator('.js-edit-product').click(); await page.locator('#op-stock-quantity').fill('25');
  await page.locator('.quick-quantity').fill('30');
  await page.evaluate(() => window.dispatchEvent(new Event('focus')));
  await page.waitForFunction(() => document.querySelector('#owner-inventory-msg').textContent.includes('17'));
  assert.equal(await page.locator('#op-stock-quantity').inputValue(), '25');
  assert.equal(await page.locator('.quick-quantity').inputValue(), '30');
  assert.equal(await page.locator('#op-stock-revision').inputValue(), '4');
  page.once('dialog', dialog => dialog.accept());
  await page.locator('#owner-inventory-refresh').click();
  await page.waitForFunction(() => document.querySelector('.quick-quantity').value === '17');
  assert.equal(await page.locator('#op-stock-quantity').inputValue(), '17');
  assert.equal(await page.locator('#op-stock-revision').inputValue(), '5');
});
for (const success of [true, false]) {
  test(`order status ${success ? 'success refreshes stock' : 'failure restores previous status'}`, async t => {
    const { page } = await fixture(t, inventoryMarkup());
    await inventoryRoute(page, () => ({ success, data: { message: 'Fixture', inventory: [inventoryState(23, 5)] } }));
    await page.locator('.order-status-select').selectOption('cancelled'); await page.locator('.js-update-order').click();
    await page.waitForFunction(() => !document.querySelector('.js-update-order').disabled);
    assert.equal(await page.locator('.order-status-select').inputValue(), success ? 'cancelled' : 'pending');
    if (success) assert.equal(await page.locator('.quick-quantity').inputValue(), '23');
  });
}

test('full product save synchronizes inventory and edit payload without discarding another dirty row', async t => {
  const { page } = await fixture(t, inventoryMarkup());
  await inventoryRoute(page, () => ({ success: true, data: { message: 'Đã lưu', inventory: [inventoryState(17, 5)] } }));
  await page.locator('.js-edit-product').click();
  await page.locator('#op-price').fill('190000');
  await page.locator('.quick-quantity').fill('22');
  await page.locator('#op-submit-btn').click();
  await page.waitForFunction(() => !document.querySelector('#op-submit-btn').disabled);
  assert.equal(await page.locator('.quick-quantity').inputValue(), '22');
  assert.equal(await page.locator('#op-stock-quantity').inputValue(), '17');
  assert.equal(await page.locator('#op-stock-revision').inputValue(), '5');
  const payload = JSON.parse(await page.locator('.js-edit-product').getAttribute('data-product'));
  assert.equal(payload.price, 190000); assert.equal(payload.stock_quantity, 17); assert.equal(payload.stock_revision, 5);
});
for (const mode of ['form', 'quick']) {
  test(`owner ${mode} unchanged initialized stock is omitted and manual flag sends revision`, async t => {
    const { page } = await fixture(t, inventoryMarkup());
    const requests = await inventoryRoute(page, () => ({ success: false, data: { message: 'Fixture' } }));
    if (mode === 'form') await page.locator('.js-edit-product').click();
    await page.locator(mode === 'form' ? '#op-stock' : '.quick-stock').selectOption('out');
    await page.locator(mode === 'form' ? '#op-submit-btn' : '.js-quick-save-price').click();
    await page.waitForFunction(() => !document.querySelector('#op-submit-btn').disabled && !document.querySelector('.js-quick-save-price').disabled);
    assert.equal(multipartValue(requests[0], 'stock'), 'out');
    assert.equal(multipartValue(requests[0], 'stock_quantity'), undefined);
    assert.equal(multipartValue(requests[0], 'stock_revision'), '4');
  });
}
test('inventory polling serializes focus requests and pauses after an error until explicit refresh', async t => {
  const { page, errors } = await fixture(t, inventoryMarkup());
  let count = 0;
  let release;
  await page.route('http://brewista.test/ajax', async route => {
    count++;
    if (count === 1) await new Promise(resolve => { release = resolve; });
    await route.fulfill({ json: count === 1 ? { success: false, data: {} } : { success: true, data: { inventory: [inventoryState(17, 5)] } } });
  });
  await page.evaluate(() => { window.dispatchEvent(new Event('focus')); window.dispatchEvent(new Event('focus')); });
  await page.waitForFunction(() => document.querySelector('#owner-inventory-refresh').disabled);
  assert.equal(count, 1); release();
  await page.waitForFunction(() => !document.querySelector('#owner-inventory-refresh').disabled);
  await page.evaluate(() => window.dispatchEvent(new Event('focus')));
  await page.waitForTimeout(40); assert.equal(count, 1);
  await page.locator('#owner-inventory-refresh').click();
  await page.waitForFunction(() => document.querySelector('.quick-quantity').value === '17');
  assert.equal(count, 2); assert.deepEqual(errors, []);
});

for (const width of [375, 768, 1440]) {
  test(`owner inventory controls fit ${width}px and quantity is keyboard reachable`, async t => {
    const body = process.env.BREWISTA_OWNER_FIXTURE ? fs.readFileSync(process.env.BREWISTA_OWNER_FIXTURE, 'utf8') : inventoryMarkup().replace('<td><input class="quick-quantity"', '<td class="inventory-quantity-cell" data-label="Số lượng tồn (gói/quy cách)"><input class="quick-quantity"');
    const { page, errors } = await fixture(t, body, { width });
    await page.locator('#op-stock-quantity').focus();
    assert.equal(await page.locator('#op-stock-quantity').evaluate(el => el === document.activeElement), true);
    await page.keyboard.press('Tab');
    assert.notEqual(await page.evaluate(() => document.activeElement.tagName), 'BODY');
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'No horizontal page overflow');
    if (width === 375) {
      const cell = page.locator('.quick-quantity').first().locator('..');
      assert.ok(await cell.evaluate(el => el.scrollWidth <= el.clientWidth + 1), 'Quantity label and control fit mobile cell');
    }
    if (process.env.BREWISTA_SCREENSHOT_DIR) await page.screenshot({ path: path.join(process.env.BREWISTA_SCREENSHOT_DIR, `inventory-owner-${width}.png`), fullPage: true });
    assert.deepEqual(errors, []);
  });
}

test('an earlier product save cannot change the stock baseline of a newly opened edit form', async t => {
  const { page } = await fixture(t, inventoryMarkup());
  const requests = []; let release;
  await page.route('http://brewista.test/ajax', async route => {
    requests.push(route.request().postData());
    if (requests.length === 1) await new Promise(resolve => { release = resolve; });
    await route.fulfill({ json: requests.length === 1 ? { success: true, data: { message: 'Đã lưu', inventory: [inventoryState(17, 5)] } } : { success: false, data: {} } });
  });
  await page.locator('.js-edit-product').click(); await page.locator('#op-submit-btn').click();
  await page.waitForFunction(() => document.querySelector('#op-submit-btn').disabled);
  await page.locator('.js-edit-product').evaluate(el => { const p = JSON.parse(el.dataset.product); p.id = 2; p.stock_quantity = 30; p.stock_revision = 9; el.dataset.product = JSON.stringify(p); });
  await page.locator('.js-edit-product').click(); release();
  await page.waitForFunction(() => !document.querySelector('#op-submit-btn').disabled);
  await page.locator('#op-submit-btn').click();
  await page.waitForFunction(() => !document.querySelector('#op-submit-btn').disabled);
  assert.equal(multipartValue(requests[1], 'product_id'), '2');
  assert.equal(multipartValue(requests[1], 'stock_quantity'), undefined);
  assert.equal(multipartValue(requests[1], 'stock_revision'), '9');
});

for (const first of ['form', 'quick']) {
  test(`same-product ${first} save blocks the other editor until response and preserves newer typed price`, async t => {
    const { page } = await fixture(t, inventoryMarkup());
    const requests = []; let release; let begin;
    const began = new Promise(resolve => { begin = resolve; });
    let price = 185000; let active = 0; let maxActive = 0;
    await page.route('http://brewista.test/ajax', async route => {
      const body = route.request().postData(); requests.push(body);
      const index = requests.length; active++; maxActive = Math.max(maxActive, active);
      if (multipartValue(body, 'price') !== undefined) price = Number(multipartValue(body, 'price'));
      if (index === 1) await new Promise(resolve => { release = resolve; begin(); });
      active--;
      await route.fulfill({ json: { success: true, data: { message: 'Đã lưu', inventory: [inventoryState(20, 4)] } } });
    });
    t.after(() => release?.());
    await page.locator('.js-edit-product').click();
    const firstInput = page.locator(first === 'form' ? '#op-price' : '.quick-price');
    const firstButton = page.locator(first === 'form' ? '#op-submit-btn' : '.js-quick-save-price');
    const secondInput = page.locator(first === 'form' ? '.quick-price' : '#op-price');
    const secondButton = page.locator(first === 'form' ? '.js-quick-save-price' : '#op-submit-btn');
    await firstInput.fill('190000'); await firstButton.click(); await began;
    await secondInput.fill('200000'); await secondButton.click();
    await page.waitForTimeout(40);
    assert.equal(requests.length, 1, 'Same-product mutation cannot reach server while previous response is pending');
    release(); await page.waitForFunction(() => !document.querySelector('#op-submit-btn').disabled && !document.querySelector('.js-quick-save-price').disabled);
    assert.equal(await secondInput.inputValue(), '200000', 'Typed price survives the first response');
    await page.waitForTimeout(40); assert.equal(requests.length, 1, 'Blocked save is never auto-submitted');
    await secondButton.click();
    await page.waitForFunction(() => !document.querySelector('#op-submit-btn').disabled && !document.querySelector('.js-quick-save-price').disabled);
    assert.equal(price, 200000); assert.equal(maxActive, 1);
    assert.equal(JSON.parse(await page.locator('.js-edit-product').getAttribute('data-product')).price, 200000);
    await page.locator('.quick-quantity').fill('21'); await page.locator('.js-quick-save-price').click();
    await page.waitForFunction(() => !document.querySelector('.js-quick-save-price').disabled);
    assert.equal(multipartValue(requests[2], 'price'), '200000', 'Later stock save cannot restore an older price');
  });
}
function twoProductInventoryMarkup() {
  const markup = inventoryMarkup();
  const second = inventoryMarkup({ quantity: 30, revision: 9 }).match(/<tr data-product-row="1".*?<\/tr>/s)[0]
    .replace('data-product-row="1"', 'data-product-row="2"').replaceAll('data-id="1"', 'data-id="2"').replace('"id":1,', '"id":2,');
  return markup.replace('</tr>', '</tr>' + second);
}
test('product mutation gate allows different IDs and prevents same-product archive overlap', async t => {
  const markup = twoProductInventoryMarkup().replace('<button class="js-edit-product"', '<button class="js-delete-product" data-id="1">Xóa</button><button class="js-edit-product"');
  const { page } = await fixture(t, markup);
  const requests = []; let release; let begin; const began = new Promise(resolve => { begin = resolve; });
  await page.route('http://brewista.test/ajax', async route => {
    const body = route.request().postData(); requests.push(body);
    const id = multipartValue(body, 'product_id');
    if (requests.length === 1) await new Promise(resolve => { release = resolve; begin(); });
    await route.fulfill({ json: { success: true, data: { message: 'Đã lưu', inventory: [inventoryState(id === '1' ? 20 : 30, id === '1' ? 4 : 9)] } } });
  });
  t.after(() => release?.());
  await page.locator('.js-edit-product').first().click(); await page.locator('#op-submit-btn').click(); await began;
  page.on('dialog', dialog => dialog.accept());
  await page.locator('.js-delete-product').click();
  await page.waitForTimeout(30); assert.equal(requests.length, 1, 'Archive must not race a pending save');
  await page.locator('[data-product-row="2"] .js-quick-save-price').click();
  await page.waitForFunction(() => !document.querySelector('[data-product-row="2"] .js-quick-save-price').disabled);
  assert.equal(requests.length, 2); assert.equal(multipartValue(requests[1], 'product_id'), '2');
  release(); await page.waitForFunction(() => !document.querySelector('#op-submit-btn').disabled);
});
test('delayed explicit refresh preserves quantity and manual edits made after dispatch in row and form', async t => {
  const { page } = await fixture(t, inventoryMarkup());
  let release; let begin; const began = new Promise(resolve => { begin = resolve; });
  await page.route('http://brewista.test/ajax', async route => {
    await new Promise(resolve => { release = resolve; begin(); });
    await route.fulfill({ json: { success: true, data: { inventory: [inventoryState(17, 5)] } } });
  });
  t.after(() => release?.());
  await page.locator('.js-edit-product').click(); await page.locator('#owner-inventory-refresh').click(); await began;
  await page.locator('#op-stock-quantity').fill('30'); await page.locator('#op-stock').selectOption('out');
  await page.locator('.quick-quantity').fill('31'); await page.locator('.quick-stock').selectOption('out');
  release(); await page.waitForFunction(() => !document.querySelector('#owner-inventory-refresh').disabled);
  assert.equal(await page.locator('#op-stock-quantity').inputValue(), '30');
  assert.equal(await page.locator('#op-stock').inputValue(), 'out');
  assert.equal(await page.locator('.quick-quantity').inputValue(), '31');
  assert.equal(await page.locator('.quick-stock').inputValue(), 'out');
  assert.equal(await page.locator('#op-stock-revision').inputValue(), '4');
  assert.equal(await page.locator('[data-product-row]').getAttribute('data-stock-revision'), '4');
  assert.match(await page.locator('#owner-inventory-msg').textContent(), /17/);
});
test('delayed refresh updates clean rows but protects a different product form opened and edited during the request', async t => {
  const { page } = await fixture(t, twoProductInventoryMarkup());
  let release; let begin; const began = new Promise(resolve => { begin = resolve; });
  await page.route('http://brewista.test/ajax', async route => {
    await new Promise(resolve => { release = resolve; begin(); });
    await route.fulfill({ json: { success: true, data: { inventory: [inventoryState(17, 5), { ...inventoryState(10, 10), id: 2 }] } } });
  });
  t.after(() => release?.());
  await page.locator('[data-product-row="1"] .js-edit-product').click();
  await page.locator('#owner-inventory-refresh').click(); await began;
  await page.locator('[data-product-row="2"] .js-edit-product').click();
  await page.locator('#op-stock-quantity').fill('31'); await page.locator('#op-stock').selectOption('out');
  release(); await page.waitForFunction(() => !document.querySelector('#owner-inventory-refresh').disabled);
  assert.equal(await page.locator('#op-id').inputValue(), '2');
  assert.equal(await page.locator('#op-stock-quantity').inputValue(), '31');
  assert.equal(await page.locator('#op-stock').inputValue(), 'out');
  assert.equal(await page.locator('#op-stock-revision').inputValue(), '9');
  assert.equal(await page.locator('[data-product-row="1"] .quick-quantity').inputValue(), '17');
  assert.equal(await page.locator('[data-product-row="2"] .quick-quantity').inputValue(), '10');
});
