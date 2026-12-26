(function () {
  var d = document;
  var cfg = window.brewistaData || { ajaxUrl: '', nonce: '', freeShipThreshold: 500000, grindOptions: {}, bankInfo: {}, cartUrl: '' };
  var GRIND_OPTS = cfg.grindOptions || { whole: 'Nguyên hạt', phin: 'Xay pha Phin', espresso: 'Xay pha Máy (Espresso)', pourover: 'Xay Pour Over / V60' };
  var FREE_SHIP = Number(cfg.freeShipThreshold) || 500000;
  var REDUCED_MOTION = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function isSafeNavUrl(url) {
    if (typeof url !== 'string' || !url) return false;
    if (/^\/(?!\/)/.test(url)) return true;
    try {
      var u = new URL(url, window.location.origin);
      return u.protocol === 'http:' || u.protocol === 'https:';
    } catch (e) {
      return false;
    }
  }

  /* ---------- Toast Notifications ---------- */
  var toastRegion = d.getElementById('brewista-toast-region');
  function showToast(text, type) {
    if (!toastRegion || !text) return;
    var kind = type || 'info';
    var toast = d.createElement('div');
    toast.className = 'toast ' + kind;
    toast.setAttribute('role', kind === 'error' ? 'alert' : 'status');

    var span = d.createElement('span');
    span.textContent = text;
    var closeBtn = d.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'toast-close';
    closeBtn.setAttribute('aria-label', 'Đóng thông báo');
    closeBtn.textContent = '×';
    closeBtn.addEventListener('click', function () {
      if (toast.parentNode) toast.parentNode.removeChild(toast);
    });

    toast.appendChild(span);
    toast.appendChild(closeBtn);
    toastRegion.appendChild(toast);

    var durations = { success: 3000, info: 4000, warning: 5000 };
    if (durations[kind]) {
      setTimeout(function () {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
      }, durations[kind]);
    }
  }

  /* ---------- Copy to Clipboard Helper ---------- */
  function copyText(text, successMsg) {
    if (!text) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () {
        showToast(successMsg || 'Đã sao chép!', 'success');
      }).catch(function () {
        showToast('Không thể sao chép tự động, vui lòng sao chép thủ công.', 'warning');
      });
    } else {
      var ta = d.createElement('textarea');
      ta.value = text;
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      d.body.appendChild(ta);
      ta.select();
      try {
        d.execCommand('copy');
        showToast(successMsg || 'Đã sao chép!', 'success');
      } catch (e) {
        showToast('Không thể sao chép tự động.', 'warning');
      }
      d.body.removeChild(ta);
    }
  }

  d.addEventListener('click', function (e) {
    var copyBtn = e.target.closest('.js-copy-text');
    if (copyBtn) {
      copyText(copyBtn.getAttribute('data-copy') || '', 'Đã sao chép số tài khoản!');
    }
  });

  /* ---------- Accessible Focus Trap Helper ---------- */
  function getFocusable(container) {
    return Array.prototype.slice.call(
      container.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')
    ).filter(function (el) { return el.offsetParent !== null; });
  }

  function trapTabKey(e, container) {
    if (e.key !== 'Tab') return;
    var nodes = getFocusable(container);
    if (!nodes.length) return;
    var first = nodes[0];
    var last = nodes[nodes.length - 1];
    if (e.shiftKey && d.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && d.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  }

  /* ---------- Sticky Header, Helpful Links, Mega-Menus, Search Toggle, Mobile Nav, Account Dropdown ---------- */
  var head = d.querySelector('.site-header');
  function onScroll() { if (head) head.classList.toggle('scrolled', window.scrollY > 10); }
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  var helpfulTrigger = d.getElementById('helpful-links-trigger');
  var helpfulDrop = d.getElementById('helpful-links-dropdown');
  function closeHelpfulLinks() {
    if (helpfulDrop) helpfulDrop.classList.remove('open');
    if (helpfulTrigger) helpfulTrigger.setAttribute('aria-expanded', 'false');
  }
  if (helpfulTrigger && helpfulDrop) {
    helpfulTrigger.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = helpfulDrop.classList.toggle('open');
      helpfulTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  var burger = d.querySelector('.burger');
  var nav = d.getElementById('primary-nav');
  var navDrawerClose = d.getElementById('nav-drawer-close');
  function closeMobileNav() {
    if (nav) nav.classList.remove('open');
    if (burger) burger.setAttribute('aria-expanded', 'false');
  }
  if (burger && nav) {
    burger.addEventListener('click', function (e) {
      e.stopPropagation();
      var isOpen = nav.classList.toggle('open');
      burger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      if (isOpen && navDrawerClose) navDrawerClose.focus();
    });
    if (navDrawerClose) {
      navDrawerClose.addEventListener('click', function () {
        closeMobileNav();
        burger.focus();
      });
    }
    nav.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        closeMobileNav();
      });
    });
  }

  /* Mega-menu controller (#mega-menu, #mega-shop) */
  var megaItems = d.querySelectorAll('.has-mega[data-mega]');
  var megaCloseTimer = null;

  function getMegaPanel(key) {
    return key ? d.getElementById('mega-' + key) : null;
  }

  function closeAllMegaPanels() {
    megaItems.forEach(function (item) {
      item.classList.remove('mega-open');
      var btn = item.querySelector('[aria-expanded]');
      if (btn) btn.setAttribute('aria-expanded', 'false');
      var panel = getMegaPanel(item.getAttribute('data-mega'));
      if (panel) panel.hidden = true;
    });
  }

  function openMegaPanel(item) {
    if (!item) return;
    var key = item.getAttribute('data-mega');
    var panel = getMegaPanel(key);
    if (!panel) return;
    closeAllMegaPanels();
    item.classList.add('mega-open');
    var btn = item.querySelector('[aria-expanded]');
    if (btn) btn.setAttribute('aria-expanded', 'true');
    panel.hidden = false;
  }

  if (megaItems.length) {
    megaItems.forEach(function (item) {
      var key = item.getAttribute('data-mega');
      var panel = getMegaPanel(key);
      var trigger = item.querySelector('.nav-link-btn, .mega-toggle, :scope > a');

      item.addEventListener('mouseenter', function () {
        if (window.innerWidth < 1024) return;
        if (megaCloseTimer) { clearTimeout(megaCloseTimer); megaCloseTimer = null; }
        openMegaPanel(item);
      });

      item.addEventListener('mouseleave', function () {
        if (window.innerWidth < 1024) return;
        megaCloseTimer = setTimeout(closeAllMegaPanels, 160);
      });

      item.addEventListener('focusin', function () {
        if (window.innerWidth < 1024) return;
        if (megaCloseTimer) { clearTimeout(megaCloseTimer); megaCloseTimer = null; }
        openMegaPanel(item);
      });

      if (panel) {
        panel.addEventListener('mouseenter', function () {
          if (window.innerWidth < 1024) return;
          if (megaCloseTimer) { clearTimeout(megaCloseTimer); megaCloseTimer = null; }
        });
        panel.addEventListener('mouseleave', function () {
          if (window.innerWidth < 1024) return;
          megaCloseTimer = setTimeout(closeAllMegaPanels, 160);
        });
        panel.addEventListener('focusin', function () {
          if (window.innerWidth < 1024) return;
          if (megaCloseTimer) { clearTimeout(megaCloseTimer); megaCloseTimer = null; }
        });
      }

      if (trigger) {
        trigger.addEventListener('click', function (e) {
          if (!panel || window.innerWidth < 1024) return;
          var isBtn = trigger.tagName === 'BUTTON' || trigger.getAttribute('aria-haspopup') === 'true';
          if (isBtn) {
            e.preventDefault();
            e.stopPropagation();
            if (panel.hidden) openMegaPanel(item);
            else closeAllMegaPanels();
          }
        });
      }
    });

    var hdMain = d.querySelector('.hd-main');
    if (hdMain) {
      hdMain.addEventListener('focusout', function (e) {
        if (window.innerWidth < 1024) return;
        if (!e.relatedTarget || !hdMain.contains(e.relatedTarget)) {
          megaCloseTimer = setTimeout(closeAllMegaPanels, 120);
        }
      });
    }
  }

  var searchToggle = d.getElementById('search-toggle');
  var searchPanel = d.getElementById('header-search-panel');
  var searchInput = d.getElementById('header-search-input');
  if (searchToggle && searchPanel) {
    searchToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      var willOpen = searchPanel.hidden;
      searchPanel.hidden = !willOpen;
      searchToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      if (willOpen) {
        var panelIn = searchPanel.querySelector('input[type="search"]');
        if (panelIn) panelIn.focus();
        else if (searchInput) searchInput.focus();
      }
    });
  }

  var accTrigger = d.getElementById('account-trigger');
  var accDrop = d.getElementById('account-dropdown');
  if (accTrigger && accDrop) {
    accTrigger.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = accDrop.classList.toggle('open');
      accTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  d.addEventListener('click', function (e) {
    if (helpfulDrop && helpfulTrigger && !helpfulDrop.contains(e.target) && !helpfulTrigger.contains(e.target)) {
      closeHelpfulLinks();
    }
    if (accDrop && accTrigger && !accDrop.contains(e.target) && !accTrigger.contains(e.target)) {
      accDrop.classList.remove('open');
      accTrigger.setAttribute('aria-expanded', 'false');
    }
    if (nav && burger && !nav.contains(e.target) && !burger.contains(e.target)) {
      closeMobileNav();
    }
    if (megaItems.length && !e.target.closest('.has-mega') && !e.target.closest('.mega-panel')) {
      closeAllMegaPanels();
    }
    if (searchPanel && searchToggle && !searchPanel.hidden && !searchPanel.contains(e.target) && !searchToggle.contains(e.target)) {
      searchPanel.hidden = true;
      searchToggle.setAttribute('aria-expanded', 'false');
    }
  });

  /* ---------- Hero Carousel (5000ms Autoplay + Pause on Hover/Focus) ---------- */
  var heroCarousel = d.getElementById('hero-carousel');
  if (heroCarousel) {
    var heroSlides = Array.prototype.slice.call(heroCarousel.querySelectorAll('.hero-slide'));
    var heroDotsWrap = heroCarousel.querySelector('.hero-dots');
    var heroDots = heroDotsWrap ? Array.prototype.slice.call(heroDotsWrap.querySelectorAll('.hero-dot')) : [];
    var heroIdx = 0;
    var heroTimer = null;

    if (heroSlides.length > 1 && heroDotsWrap && heroDots.length === 0) {
      heroSlides.forEach(function (_, idx) {
        var dot = d.createElement('button');
        dot.type = 'button';
        dot.className = 'hero-dot' + (idx === 0 ? ' active' : '');
        dot.setAttribute('aria-label', 'Slide ' + (idx + 1));
        dot.setAttribute('data-hero-dot', String(idx));
        heroDotsWrap.appendChild(dot);
      });
      heroDots = Array.prototype.slice.call(heroDotsWrap.querySelectorAll('.hero-dot'));
    }

    function showHeroSlide(nextIdx) {
      if (!heroSlides.length) return;
      heroIdx = (nextIdx + heroSlides.length) % heroSlides.length;
      heroSlides.forEach(function (sl, i) {
        var active = i === heroIdx;
        sl.classList.toggle('active', active);
        sl.setAttribute('aria-hidden', active ? 'false' : 'true');
        sl.inert = !active;
      });
      heroDots.forEach(function (dt, i) {
        var active = i === heroIdx;
        dt.classList.toggle('active', active);
        dt.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
    }

    function stopHeroAutoplay() {
      if (heroTimer) {
        clearInterval(heroTimer);
        heroTimer = null;
      }
    }

    function startHeroAutoplay() {
      if (REDUCED_MOTION || heroSlides.length <= 1) return;
      stopHeroAutoplay();
      heroTimer = setInterval(function () {
        showHeroSlide(heroIdx + 1);
      }, 5000);
    }

    heroCarousel.querySelectorAll('[data-hero-dir]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dir = btn.getAttribute('data-hero-dir') === 'prev' ? -1 : 1;
        showHeroSlide(heroIdx + dir);
        startHeroAutoplay();
      });
    });

    heroDots.forEach(function (dt, i) {
      dt.addEventListener('click', function () {
        var attrIdx = parseInt(dt.getAttribute('data-hero-dot') || dt.getAttribute('data-slide') || '', 10);
        showHeroSlide(isNaN(attrIdx) ? i : attrIdx);
        startHeroAutoplay();
      });
    });

    heroCarousel.addEventListener('mouseenter', stopHeroAutoplay);
    heroCarousel.addEventListener('mouseleave', startHeroAutoplay);
    heroCarousel.addEventListener('focusin', stopHeroAutoplay);
    heroCarousel.addEventListener('focusout', function (e) {
      if (!heroCarousel.contains(e.relatedTarget)) startHeroAutoplay();
    });

    showHeroSlide(0);
    startHeroAutoplay();
  }

  /* ---------- Scroll Reveal, Product Carousel Dots & Parallax ---------- */
  var items = d.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && !REDUCED_MOTION) {
    function revealItem(el) {
      if (el.classList.contains('in') || !el.classList.contains('reveal')) return;
      el.classList.add('in');
      function finish() {
        el.classList.remove('reveal', 'in');
        el.removeEventListener('transitionend', ended);
      }
      function ended(ev) { if (ev.target === el && ev.propertyName === 'opacity') finish(); }
      el.addEventListener('transitionend', ended);
      // Content must also recover when transitions are disabled or interrupted.
      var delay = parseFloat(getComputedStyle(el).getPropertyValue('--d')) || 0;
      setTimeout(finish, 1000 + Math.max(0, delay) * 100);
      if (io) io.unobserve(el);
    }
    function revealReachedContent() {
      items.forEach(function (el) {
        // Include tall sections, anchors and everything skipped by a fast scroll.
        if (el.getBoundingClientRect().top <= window.innerHeight + 150) revealItem(el);
      });
    }
    var io;
    try { io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) revealItem(e.target);
      });
    }, { threshold: 0, rootMargin: '150px 0px' });
      items.forEach(function (el) { io.observe(el); });
      d.documentElement.classList.add('reveal-ready');
      revealReachedContent();
      ['scroll', 'resize', 'hashchange', 'popstate', 'pageshow'].forEach(function (event) {
        window.addEventListener(event, revealReachedContent, { passive: true });
      });
    } catch (err) {
      d.documentElement.classList.remove('reveal-ready');
      items.forEach(function (el) { el.classList.add('in'); });
    }
  } else {
    items.forEach(function (el) { el.classList.add('in'); });
  }

  d.querySelectorAll('.car').forEach(function (car) {
    var track = car.querySelector('.track');
    var dotsWrap = car.querySelector('.car-dots');
    var cards = track ? track.querySelectorAll('.card') : [];
    car.querySelectorAll('.arrow').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dir = btn.getAttribute('data-dir') === 'prev' ? -1 : 1;
        if (track) track.scrollBy({ left: dir * track.clientWidth * 0.8, behavior: REDUCED_MOTION ? 'auto' : 'smooth' });
      });
    });
    if (track && dotsWrap && cards.length > 1) {
      cards.forEach(function (_, idx) {
        var dot = d.createElement('button');
        dot.type = 'button';
        dot.className = 'car-dot' + (idx === 0 ? ' active' : '');
        dot.setAttribute('aria-label', 'Sản phẩm ' + (idx + 1));
        dot.addEventListener('click', function () {
          track.scrollTo({ left: cards[idx].offsetLeft - 8, behavior: REDUCED_MOTION ? 'auto' : 'smooth' });
        });
        dotsWrap.appendChild(dot);
      });
      var dots = dotsWrap.querySelectorAll('.car-dot');
      track.addEventListener('scroll', function () {
        var maxScroll = track.scrollWidth - track.clientWidth;
        var ratio = maxScroll > 0 ? track.scrollLeft / maxScroll : 0;
        var activeIdx = Math.min(dots.length - 1, Math.round(ratio * (dots.length - 1)));
        dots.forEach(function (dt, i) { dt.classList.toggle('active', i === activeIdx); });
      }, { passive: true });
    }
  });

  var par = d.querySelector('.par');
  if (par && !REDUCED_MOTION) {
    window.addEventListener('scroll', function () {
      par.style.setProperty('--py', Math.min(window.scrollY * 0.12, 60) + 'px');
    }, { passive: true });
  }

  /* ---------- Helper Functions & Validation ---------- */
  function fmtPrice(num) {
    var n = Number(num) || 0;
    return n.toLocaleString('vi-VN') + '₫';
  }

  function setMsg(el, text, ok) {
    if (!el) return;
    el.textContent = text || '';
    el.className = 'form-msg ' + (ok ? 'ok' : 'err');
  }

  function setBtnLoading(btn, loading, loadingLabel) {
    if (!btn) return;
    if (loading) {
      btn.setAttribute('data-orig-text', btn.textContent);
      btn.textContent = loadingLabel || 'Đang xử lý...';
      btn.disabled = true;
    } else {
      var orig = btn.getAttribute('data-orig-text');
      if (orig) btn.textContent = orig;
      btn.disabled = false;
    }
  }

  function findFieldErrorEl(input) {
    var group = input.closest('.field-group');
    if (group) return group.querySelector('.field-err');
    var labelWrap = input.closest('label');
    return labelWrap ? labelWrap.querySelector('.field-err') : null;
  }

  function ensureFieldErrorEl(input) {
    var existing = findFieldErrorEl(input);
    if (existing) return existing;
    var labelWrap = input.closest('label');
    if (!labelWrap) return null;
    var errEl = d.createElement('span');
    errEl.className = 'field-err';
    errEl.setAttribute('role', 'alert');
    labelWrap.appendChild(errEl);
    return errEl;
  }

  function ownerPriceError(input, allowEmpty) {
    var raw = input.value || '';
    if (input.validity && input.validity.badInput) return 'Giá phải là số nguyên VNĐ, chỉ gồm chữ số.';
    if (allowEmpty && raw === '') return '';
    if (!/^(0|[1-9][0-9]*)$/.test(raw) || !Number.isSafeInteger(Number(raw))) {
      return 'Giá phải là số nguyên VNĐ trong giới hạn xử lý, không có dấu phân cách hoặc khoảng trắng.';
    }
    return '';
  }

  function ownerQuantityError(input, allowEmpty) {
    if (!input) return '';
    var raw = input.value || '';
    if (allowEmpty && raw === '' && !(input.validity && input.validity.badInput)) return '';
    if ((input.validity && input.validity.badInput) || !/^(0|[1-9][0-9]*)$/.test(raw) || !Number.isSafeInteger(Number(raw))) {
      return 'Số lượng tồn phải là số nguyên không âm trong giới hạn xử lý, chỉ gồm chữ số; không được xóa kho đã thiết lập.';
    }
    return '';
  }

  function validateField(input) {
    if (!input) return true;
    var val = (input.value || '').trim();
    var msg = '';

    if (input.id === 'op-price' || input.id === 'op-sale-price') {
      msg = ownerPriceError(input, input.id === 'op-sale-price');
      if (!msg && input.id === 'op-sale-price' && Number(input.value) > 0) {
        var regularInput = d.getElementById('op-price');
        if (regularInput && !ownerPriceError(regularInput, false) && Number(input.value) >= Number(regularInput.value)) {
          msg = 'Giá khuyến mãi phải nhỏ hơn giá bán.';
        }
      }
    } else if (input.id === 'op-stock-quantity') {
      msg = ownerQuantityError(input, !input.required);
    } else if (input.hasAttribute('required') && val === '') {
      msg = 'Vui lòng nhập thông tin này.';
    } else if (val !== '' && input.type === 'tel') {
      if (input.id === 'track-phone') {
        var digits = val.replace(/[^0-9+]/g, '').replace(/^\+/, '');
        if (digits.length < 9 || digits.length > 15) {
          msg = 'Số điện thoại cần có 9–15 chữ số.';
        }
      } else {
        var cleanTel = val.replace(/[\s.\-]/g, '');
        if (!/^0\d{9}$/.test(cleanTel)) {
          msg = 'Số điện thoại phải bắt đầu bằng số 0 và có đủ 10 chữ số (VD: 0901234567).';
        }
      }
    } else if (val !== '' && input.type === 'email') {
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
        msg = 'Vui lòng nhập địa chỉ email hợp lệ.';
      }
    } else if (val !== '' && input.hasAttribute('minlength')) {
      var minL = parseInt(input.getAttribute('minlength'), 10);
      if (val.length < minL) {
        msg = 'Cần tối thiểu ' + minL + ' ký tự.';
      }
    } else if (val !== '' && input.type === 'number') {
      var num = Number(val);
      if (isNaN(num)) {
        msg = 'Vui lòng nhập số hợp lệ.';
      } else if (input.hasAttribute('min')) {
        var minV = Number(input.getAttribute('min'));
        if (!isNaN(minV) && num < minV) {
          msg = 'Giá trị phải lớn hơn hoặc bằng ' + minV + '.';
        }
      }
      if (!msg && input.id === 'om-price' && num <= 0) {
        msg = 'Giá bán phải lớn hơn 0.';
      }
      if (!msg && input.id === 'oc-amount') {
        var cTypeEl = d.getElementById('oc-type');
        var cType = cTypeEl ? cTypeEl.value : 'percent';
        if (num <= 0) {
          msg = 'Mức giảm phải lớn hơn 0.';
        } else if (cType === 'percent' && num > 100) {
          msg = 'Giảm theo phần trăm không được vượt quá 100%.';
        }
      }
    }

    input.setAttribute('aria-invalid', msg ? 'true' : 'false');
    var errEl = msg ? ensureFieldErrorEl(input) : findFieldErrorEl(input);
    if (errEl) {
      if (!errEl.id) {
        errEl.id = (input.id || 'field-' + Array.prototype.indexOf.call(d.querySelectorAll('input,textarea,select'), input)) + '-error';
      }
      var descriptions = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
      if (descriptions.indexOf(errEl.id) === -1) descriptions.push(errEl.id);
      input.setAttribute('aria-describedby', descriptions.join(' '));
      errEl.textContent = msg;
    }
    return msg === '';
  }

  function clearFormErrors(form) {
    if (!form) return;
    form.querySelectorAll('input, textarea, select').forEach(function (inp) {
      inp.removeAttribute('aria-invalid');
    });
    form.querySelectorAll('.field-err').forEach(function (er) {
      er.textContent = '';
    });
  }

  function bindBlurValidation(form) {
    if (!form) return;
    form.querySelectorAll('input, textarea, select').forEach(function (inp) {
      if (inp.type === 'hidden') return;
      inp.addEventListener('blur', function () { validateField(inp); });
    });
  }

  function validateForm(form) {
    if (!form) return true;
    var ok = true;
    var firstInvalid = null;
    form.querySelectorAll('input, textarea, select').forEach(function (inp) {
      if (inp.type === 'hidden') return;
      if (!validateField(inp)) {
        ok = false;
        if (!firstInvalid) firstInvalid = inp;
      }
    });
    if (firstInvalid) firstInvalid.focus();
    return ok;
  }

  function postAjax(action, formData) {
    formData.append('action', action);
    formData.append('nonce', cfg.nonce);
    return fetch(cfg.ajaxUrl, { method: 'POST', body: formData, credentials: 'same-origin' })
      .then(function (r) {
        return r.text().then(function (txt) {
          try {
            var parsed = JSON.parse(txt);
            if (parsed && typeof parsed === 'object') return parsed;
          } catch (e) {}
          if (!r.ok) throw new Error('HTTP ' + r.status);
          throw new Error('Invalid JSON');
        });
      });
  }

  /* ---------- Password Toggle & Strength Meter ---------- */
  d.querySelectorAll('.pw-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = d.getElementById(btn.getAttribute('data-target'));
      if (!target) return;
      var show = target.type === 'password';
      target.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Ẩn' : 'Hiện';
      btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
  });

  var regPass = d.getElementById('reg-pass');
  var regStrength = d.getElementById('reg-pw-strength');
  if (regPass && regStrength) {
    var barFill = regStrength.querySelector('.pw-bar span');
    var barText = regStrength.querySelector('small');
    var lastStrengthValue;
    function updatePasswordStrength() {
      var v = regPass.value || '';
      lastStrengthValue = v;
      regStrength.hidden = v.length === 0;
      var score = 0;
      if (v.length >= 6) score++;
      if (v.length >= 10) score++;
      if (/[A-Z]/.test(v) && /[0-9]/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      var levels = [
        { w: '0%', c: '#e4d5c3', t: '' },
        { w: '30%', c: '#b42318', t: 'Độ mạnh: Yếu' },
        { w: '60%', c: '#9a5b25', t: 'Độ mạnh: Trung bình' },
        { w: '85%', c: '#1e5a96', t: 'Độ mạnh: Khá tốt' },
        { w: '100%', c: '#1d6b42', t: 'Độ mạnh: Rất mạnh' }
      ];
      var lv = v.length === 0 ? levels[0] : levels[Math.max(1, score)];
      if (barFill) { barFill.style.width = lv.w; barFill.style.background = lv.c; }
      if (barText) barText.textContent = lv.t;
    }
    ['input', 'change', 'focus', 'animationstart'].forEach(function (event) {
      regPass.addEventListener(event, updatePasswordStrength);
    });
    window.addEventListener('pageshow', updatePasswordStrength);
    updatePasswordStrength();
    // Password managers can fill without dispatching input/change.
    setInterval(function () {
      if (lastStrengthValue !== regPass.value) updatePasswordStrength();
    }, 500);
  }

  /* ---------- Dedicated Cart & Checkout Page (#cart-page-root) ---------- */
  var CART_KEY = 'brewista_cart_v1';
  var cartPageRoot = d.getElementById('cart-page-root');
  var cartCount = d.getElementById('cart-count');
  var cartList = d.getElementById('cart-items-list');
  var cartEmptyState = d.getElementById('cart-empty-state');
  var cartSummaryPanel = d.getElementById('cart-summary-panel');
  var cartTotalEl = d.getElementById('cart-total-amount');
  var checkoutSummary = d.getElementById('cart-checkout-summary');
  var stepItems = d.getElementById('cart-step-items');
  var stepCheckout = d.getElementById('cart-step-checkout');
  var stepSuccess = d.getElementById('cart-step-success');
  var shipProgress = d.getElementById('cart-ship-progress');
  var shipText = d.getElementById('cart-ship-text');
  var shipFill = d.getElementById('cart-ship-fill');
  var orderPlaced = false;

  function getCart() {
    try {
      var raw = localStorage.getItem(CART_KEY);
      var parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
      return [];
    }
  }

  function saveCart(cart, focusItem) {
    var focused = d.activeElement;
    var focusedRow = focused && cartList ? focused.closest('.cart-item') : null;
    var rowIndex = focusedRow ? Array.prototype.indexOf.call(cartList.children, focusedRow) : -1;
    var controlIndex = focusedRow ? getFocusable(focusedRow).indexOf(focused) : -1;
    try { localStorage.setItem(CART_KEY, JSON.stringify(cart)); } catch (e) {}
    renderCart();
    if (rowIndex >= 0 && cartList) {
      var row = focusItem ? Array.prototype.find.call(cartList.children, function (candidate) {
        return candidate.getAttribute('data-cart-id') === String(focusItem.id) && candidate.getAttribute('data-cart-grind') === focusItem.grind;
      }) : null;
      if (!row) row = cartList.children[Math.min(rowIndex, cartList.children.length - 1)];
      var controls = row ? getFocusable(row) : [];
      if (controls.length) controls[Math.min(Math.max(0, controlIndex), controls.length - 1)].focus();
      else if (cartEmptyState) {
        var emptyLink = cartEmptyState.querySelector('a');
        if (emptyLink) emptyLink.focus();
      }
    }
  }

  function addItemToCart(item) {
    var cart = getCart();
    var grind = item.grind || 'whole';
    var qty = Math.max(1, Math.min(99, parseInt(item.qty, 10) || 1));
    var existing = cart.find(function (x) { return x.id === item.id && (x.grind || 'whole') === grind; });
    if (existing) {
      existing.qty = Math.min(99, existing.qty + qty);
      if (item.image && !existing.image) existing.image = item.image;
    } else {
      cart.push({
        id: item.id,
        name: item.name,
        price: item.price,
        weight: item.weight,
        image: item.image || '',
        grind: grind,
        qty: qty
      });
    }
    saveCart(cart);
    if (isSafeNavUrl(cfg.cartUrl)) {
      window.location.href = cfg.cartUrl;
    } else {
      showToast('Đã thêm "' + item.name + '" vào giỏ hàng.', 'success');
    }
  }

  function updateWooCartNotice(wcCount) {
    var host = stepItems || cartPageRoot;
    if (!host) return;
    var notice = host.querySelector('.woo-cart-notice');
    if (wcCount <= 0) {
      if (notice) notice.hidden = true;
      return;
    }
    if (!notice && isSafeNavUrl(cfg.wcCartUrl)) {
      notice = d.createElement('div');
      notice.className = 'woo-cart-notice';
      var span = d.createElement('span');
      span.appendChild(d.createTextNode('Giỏ WooCommerce hiện có '));
      var strong = d.createElement('strong');
      strong.textContent = String(wcCount);
      span.appendChild(strong);
      span.appendChild(d.createTextNode(' sản phẩm.'));
      var link = d.createElement('a');
      link.href = cfg.wcCartUrl;
      link.textContent = 'Xem giỏ & Thanh toán →';
      notice.appendChild(span);
      notice.appendChild(link);
      host.insertBefore(notice, host.firstChild);
    } else if (notice) {
      var countEl = notice.querySelector('strong');
      if (countEl) countEl.textContent = String(wcCount);
      notice.hidden = false;
    }
  }

  function syncCoLoginLink() {
    var loginLink = d.getElementById('co-login-link');
    if (loginLink && isSafeNavUrl(cfg.accountUrl)) {
      var sep = cfg.accountUrl.indexOf('?') === -1 ? '?' : '&';
      loginLink.setAttribute('href', cfg.accountUrl + sep + 'redirect_to=' + encodeURIComponent(window.location.href));
    }
  }

  function renderCart() {
    var cart = getCart();
    var totalQty = 0;
    var totalAmount = 0;
    cart.forEach(function (it) {
      totalQty += it.qty;
      totalAmount += it.price * it.qty;
    });

    var wcCount = Number(cfg.wcCartCount) || 0;
    var badgeTotal = totalQty + wcCount;
    if (cartCount) {
      cartCount.textContent = String(badgeTotal);
      cartCount.style.display = badgeTotal > 0 ? 'block' : 'none';
    }

    if (!cartPageRoot) return;
    var cartLoadState = d.getElementById('cart-load-state');
    if (cartLoadState) cartLoadState.hidden = true;
    updateWooCartNotice(wcCount);
    syncCoLoginLink();

    if (orderPlaced && stepSuccess && !stepSuccess.hidden) {
      return;
    }

    if (cartList) {
      while (cartList.firstChild) cartList.removeChild(cartList.firstChild);
    }

    if (cart.length === 0) {
      if (cartEmptyState) {
        cartEmptyState.hidden = false;
      } else if (cartList) {
        var emptyP = d.createElement('p');
        emptyP.className = 'muted-note';
        emptyP.textContent = 'Giỏ hàng đang trống. Hãy chọn loại hạt cà phê bạn yêu thích.';
        cartList.appendChild(emptyP);
      }
      if (cartSummaryPanel) cartSummaryPanel.hidden = true;
      if (stepCheckout) stepCheckout.hidden = true;
      if (shipProgress) shipProgress.hidden = true;
      return;
    }

    if (cartEmptyState) cartEmptyState.hidden = true;
    if (cartSummaryPanel) cartSummaryPanel.hidden = false;
    if (stepItems) stepItems.hidden = false;
    if (stepCheckout && !d.getElementById('cart-next-step')) {
      stepCheckout.hidden = false;
    }

    if (shipProgress && shipText && shipFill) {
      shipProgress.hidden = false;
      var remain = Math.max(0, FREE_SHIP - totalAmount);
      var pct = Math.min(100, Math.round((totalAmount / FREE_SHIP) * 100));
      shipFill.style.width = pct + '%';
      shipText.textContent = remain === 0
        ? 'Đơn hàng đã đạt mức Miễn phí giao hàng!'
        : 'Mua thêm ' + fmtPrice(remain) + ' để được Miễn phí giao hàng (từ ' + fmtPrice(FREE_SHIP) + ').';
    }

    if (cartTotalEl) cartTotalEl.textContent = fmtPrice(totalAmount);
    if (checkoutSummary) {
      checkoutSummary.textContent = 'Đơn hàng gồm ' + totalQty + ' sản phẩm · Tổng tiền: ' + fmtPrice(totalAmount);
    }

    if (!cartList) return;

    cart.forEach(function (it, idx) {
      var hasThumb = isSafeNavUrl(it.image || '');
      var row = d.createElement('div');
      row.className = 'cart-item' + (hasThumb ? '' : ' no-thumb');
      row.setAttribute('data-cart-id', String(it.id));
      row.setAttribute('data-cart-grind', it.grind || 'whole');

      if (hasThumb) {
        var thumbWrap = d.createElement('div');
        thumbWrap.className = 'cart-item-thumb';
        var thumbImg = d.createElement('img');
        thumbImg.src = it.image;
        thumbImg.alt = it.name || '';
        thumbImg.loading = 'lazy';
        thumbWrap.appendChild(thumbImg);
        row.appendChild(thumbWrap);
      }

      var info = d.createElement('div');
      info.className = 'cart-item-info';
      var title = d.createElement('strong');
      title.textContent = it.name;
      var sub = d.createElement('small');
      sub.textContent = (it.weight ? it.weight + ' · ' : '') + fmtPrice(it.price);
      info.appendChild(title);
      info.appendChild(sub);

      var grindRow = d.createElement('div');
      grindRow.className = 'cart-item-grind';
      var grindSel = d.createElement('select');
      grindSel.setAttribute('aria-label', 'Kiểu xay cho ' + it.name);
      Object.keys(GRIND_OPTS).forEach(function (gk) {
        var opt = d.createElement('option');
        opt.value = gk;
        opt.textContent = GRIND_OPTS[gk];
        if ((it.grind || 'whole') === gk) opt.selected = true;
        grindSel.appendChild(opt);
      });
      grindSel.addEventListener('change', function () {
        var c = getCart();
        if (!c[idx]) return;
        var nextGrind = grindSel.value;
        var dupIdx = c.findIndex(function (x, i) {
          return i !== idx && x.id === c[idx].id && (x.grind || 'whole') === nextGrind;
        });
        if (dupIdx !== -1) {
          c[dupIdx].qty = Math.min(99, c[dupIdx].qty + c[idx].qty);
          c.splice(idx, 1);
        } else {
          c[idx].grind = nextGrind;
        }
        saveCart(c, { id: it.id, grind: nextGrind });
      });

      var rmBtn = d.createElement('button');
      rmBtn.type = 'button';
      rmBtn.className = 'cart-remove-btn';
      rmBtn.textContent = 'Xóa';
      rmBtn.setAttribute('aria-label', 'Xóa ' + it.name + ' khỏi giỏ');
      rmBtn.addEventListener('click', function () {
        var c = getCart();
        c.splice(idx, 1);
        saveCart(c);
      });

      grindRow.appendChild(grindSel);
      grindRow.appendChild(rmBtn);
      info.appendChild(grindRow);

      var actions = d.createElement('div');
      actions.className = 'cart-item-actions';

      var subTotal = d.createElement('div');
      subTotal.className = 'cart-item-subtotal';
      subTotal.textContent = fmtPrice(it.price * it.qty);

      var ctrl = d.createElement('div');
      ctrl.className = 'qty-ctrl';

      var btnMinus = d.createElement('button');
      btnMinus.type = 'button';
      btnMinus.textContent = '−';
      btnMinus.setAttribute('aria-label', 'Giảm số lượng ' + it.name);
      btnMinus.addEventListener('click', function () {
        var c = getCart();
        if (c[idx].qty > 1) c[idx].qty -= 1;
        else c.splice(idx, 1);
        saveCart(c);
      });

      var qtySpan = d.createElement('span');
      qtySpan.textContent = String(it.qty);

      var btnPlus = d.createElement('button');
      btnPlus.type = 'button';
      btnPlus.textContent = '+';
      btnPlus.setAttribute('aria-label', 'Tăng số lượng ' + it.name);
      btnPlus.addEventListener('click', function () {
        var c = getCart();
        c[idx].qty = Math.min(99, c[idx].qty + 1);
        saveCart(c);
      });

      ctrl.appendChild(btnMinus);
      ctrl.appendChild(qtySpan);
      ctrl.appendChild(btnPlus);

      actions.appendChild(subTotal);
      actions.appendChild(ctrl);

      row.appendChild(info);
      row.appendChild(actions);
      cartList.appendChild(row);
    });
  }

  renderCart();

  function parseWcCountFromDoc(doc) {
    if (!doc) return null;
    var badge = doc.querySelector('.cart-contents-count, .woo-cart-notice strong, #cart-count');
    if (badge) {
      var n = parseInt((badge.textContent || '').replace(/[^0-9]/g, ''), 10);
      if (!isNaN(n)) return n;
    }
    if (doc.querySelector('.woocommerce-mini-cart__empty-message')) return 0;
    var qtys = doc.querySelectorAll('.woocommerce-mini-cart-item .quantity');
    if (qtys.length) {
      var sum = 0;
      qtys.forEach(function (qEl) {
        var q = parseInt((qEl.textContent || '').trim(), 10);
        if (!isNaN(q) && q > 0) sum += q;
      });
      return sum;
    }
    return null;
  }

  function extractWcCartCount(fragments) {
    var domBadge = d.querySelector('.cart-contents-count');
    if (domBadge) {
      var domNum = parseInt((domBadge.textContent || '').replace(/[^0-9]/g, ''), 10);
      if (!isNaN(domNum)) return domNum;
    }

    var fragObj = fragments;
    if ((!fragObj || typeof fragObj !== 'object') && window.wc_cart_fragments_params && window.wc_cart_fragments_params.fragment_name) {
      try {
        var rawFrag = sessionStorage.getItem(window.wc_cart_fragments_params.fragment_name);
        if (rawFrag) fragObj = JSON.parse(rawFrag);
      } catch (e) {}
    }

    if (fragObj && typeof fragObj === 'object' && typeof DOMParser !== 'undefined') {
      var parser = new DOMParser();
      var keys = Object.keys(fragObj);
      for (var i = 0; i < keys.length; i++) {
        var html = fragObj[keys[i]];
        if (typeof html !== 'string' || !html) continue;
        var parsed = parseWcCountFromDoc(parser.parseFromString(html, 'text/html'));
        if (parsed !== null) return parsed;
      }
    }
    return null;
  }

  if (window.jQuery) {
    window.jQuery(d.body).on('added_to_cart removed_from_cart wc_fragments_refreshed', function (ev, fragments, cartHash, $btn) {
      var nextCount = extractWcCartCount(fragments);
      if (nextCount === null && ev && ev.type === 'added_to_cart') {
        var addedQty = ($btn && typeof $btn.attr === 'function') ? (parseInt($btn.attr('data-quantity'), 10) || 1) : 1;
        nextCount = (Number(cfg.wcCartCount) || 0) + addedQty;
      }
      if (nextCount !== null) {
        cfg.wcCartCount = Math.max(0, nextCount);
        renderCart();
      }
    });
  }

  var coPayment = d.getElementById('co-payment');
  var coBankPreview = d.getElementById('co-bank-preview');
  if (coPayment && coBankPreview) {
    function syncBankPreview() { coBankPreview.hidden = coPayment.value !== 'bank'; }
    syncBankPreview();
    coPayment.addEventListener('change', syncBankPreview);
  }

  d.addEventListener('click', function (e) {
    var btn = e.target.closest('.js-add-cart');
    if (!btn) return;
    var id = parseInt(btn.getAttribute('data-id'), 10);
    if (!id) return;
    addItemToCart({
      id: id,
      name: btn.getAttribute('data-name') || '',
      price: parseFloat(btn.getAttribute('data-price')) || 0,
      weight: btn.getAttribute('data-weight') || '',
      image: btn.getAttribute('data-image') || '',
      grind: 'whole',
      qty: 1
    });
  });

  var checkoutForm = d.getElementById('checkout-form');
  bindBlurValidation(checkoutForm);
  if (checkoutForm) {
    checkoutForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!cfg.isLoggedIn) {
        showToast('Vui lòng đăng nhập tài khoản để đặt hàng.', 'warning');
        return;
      }
      var cart = getCart();
      if (cart.length === 0) return;
      if (!validateForm(checkoutForm)) return;

      var msg = d.getElementById('checkout-msg');
      var submitBtn = d.getElementById('place-order-btn');
      setBtnLoading(submitBtn, true, 'Đang tạo đơn hàng...');
      setMsg(msg, '', true);

      var fd = new FormData(checkoutForm);
      fd.append('items', JSON.stringify(cart.map(function (c) {
        return { id: c.id, qty: c.qty, grind: c.grind || 'whole', price: c.price };
      })));

      postAjax('brewista_place_order', fd)
        .then(function (res) {
          setBtnLoading(submitBtn, false);
          if (res.success && res.data) {
            orderPlaced = true;
            saveCart([]);
            checkoutForm.reset();
            clearFormErrors(checkoutForm);
            if (coBankPreview) coBankPreview.hidden = true;

            var codeEl = d.getElementById('co-success-code');
            var totalEl = d.getElementById('co-success-total');
            var bankBox = d.getElementById('co-success-bank');
            var bankNote = d.getElementById('co-bank-note');
            var copyCodeBtn = d.getElementById('co-copy-code');
            var copyNoteBtn = d.getElementById('co-copy-note');

            if (codeEl) codeEl.textContent = res.data.order_code;
            if (totalEl) totalEl.textContent = res.data.total;
            if (bankBox) bankBox.hidden = res.data.payment_method !== 'bank';
            if (bankNote) bankNote.textContent = res.data.order_code;

            if (copyCodeBtn) {
              copyCodeBtn.onclick = function () { copyText(res.data.order_code, 'Đã sao chép mã đơn ' + res.data.order_code); };
            }
            if (copyNoteBtn) {
              copyNoteBtn.onclick = function () { copyText(res.data.order_code, 'Đã sao chép nội dung chuyển khoản!'); };
            }

            if (stepItems) stepItems.hidden = true;
            if (stepCheckout) stepCheckout.hidden = true;
            if (cartSummaryPanel) cartSummaryPanel.hidden = true;
            if (cartEmptyState) cartEmptyState.hidden = true;
            if (stepSuccess) {
              stepSuccess.hidden = false;
              stepSuccess.setAttribute('tabindex', '-1');
              stepSuccess.focus({ preventScroll: true });
              stepSuccess.scrollIntoView({ behavior: REDUCED_MOTION ? 'auto' : 'smooth', block: 'start' });
            }
            showToast('Đặt hàng thành công! Mã đơn: ' + res.data.order_code, 'success');
          } else {
            if (res.data && res.data.code === 'cart_price_changed' && Array.isArray(res.data.items)) {
              var verified = res.data.items;
              // Update only matching rows; a response must never silently remove cart items.
              var refreshed = cart.map(function (item) {
                var match = verified.find(function (row) {
                  return String(row.id) === String(item.id) && (row.grind || 'whole') === (item.grind || 'whole');
                });
                if (match && Number.isSafeInteger(match.price) && match.price > 0) {
                  return Object.assign({}, item, { price: match.price });
                }
                return item;
              });
              saveCart(refreshed);
            }
            var errMsg = (res.data && res.data.message) || 'Không thể đặt hàng.';
            setMsg(msg, errMsg, false);
            showToast(errMsg, 'error');
          }
        })
        .catch(function () {
          setBtnLoading(submitBtn, false);
          setMsg(msg, 'Lỗi kết nối. Vui lòng thử lại.', false);
          showToast('Lỗi kết nối mạng khi đặt hàng.', 'error');
        });
    });
  }

  var coContinueBtn = d.getElementById('co-continue-btn');
  if (coContinueBtn && coContinueBtn.tagName === 'BUTTON') {
    coContinueBtn.addEventListener('click', function () {
      if (isSafeNavUrl(cfg.shopUrl)) {
        window.location.href = cfg.shopUrl;
      } else {
        orderPlaced = false;
        if (stepSuccess) stepSuccess.hidden = true;
        renderCart();
      }
    });
  }

  /* ---------- Product Quick-View Modal ---------- */
  var pModal = d.getElementById('product-modal');
  var pBackdrop = d.getElementById('product-modal-backdrop');
  var pClose = d.getElementById('pm-close');
  var pmAddBtn = d.getElementById('pm-add-btn');
  var pmGrindSel = d.getElementById('pm-grind');
  var pmGrindPills = d.querySelectorAll('#pm-grind-pills .pm-grind-pill');
  var pmQtyMinus = d.getElementById('pm-qty-minus');
  var pmQtyPlus = d.getElementById('pm-qty-plus');
  var pmQtyIn = d.getElementById('pm-qty');
  var pmAccTrigger = d.getElementById('pm-accordion-trigger');
  var pmAccPanel = d.getElementById('pm-accordion-panel');
  var currentModalProduct = null;
  var lastFocusedBeforeModal = null;

  function syncGrindPills(val) {
    if (pmGrindSel) pmGrindSel.value = val;
    pmGrindPills.forEach(function (pill) {
      var active = pill.getAttribute('data-grind') === val;
      pill.classList.toggle('active', active);
      pill.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  }

  if (pmGrindPills.length) {
    pmGrindPills.forEach(function (pill) {
      pill.addEventListener('click', function () {
        var val = pill.getAttribute('data-grind') || 'whole';
        syncGrindPills(val);
      });
    });
  }

  if (pmGrindSel) {
    pmGrindSel.addEventListener('change', function () {
      syncGrindPills(pmGrindSel.value);
    });
  }

  if (pmQtyMinus && pmQtyIn) {
    pmQtyMinus.addEventListener('click', function () {
      var cur = parseInt(pmQtyIn.value, 10) || 1;
      pmQtyIn.value = String(Math.max(1, cur - 1));
    });
  }

  if (pmQtyPlus && pmQtyIn) {
    pmQtyPlus.addEventListener('click', function () {
      var cur = parseInt(pmQtyIn.value, 10) || 1;
      pmQtyIn.value = String(Math.min(99, cur + 1));
    });
  }

  if (pmAccTrigger && pmAccPanel) {
    pmAccTrigger.addEventListener('click', function () {
      var willOpen = pmAccPanel.hidden;
      pmAccPanel.hidden = !willOpen;
      pmAccTrigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
  }

  function openProductModal(data) {
    if (!pModal || !pBackdrop || !data) return;
    currentModalProduct = data;
    lastFocusedBeforeModal = d.activeElement;

    var media = d.getElementById('pm-media');
    if (media) {
      while (media.firstChild) media.removeChild(media.firstChild);
      if (isSafeNavUrl(data.imageUrl || '')) {
        var img = d.createElement('img');
        img.src = data.imageUrl;
        img.alt = data.name || '';
        media.appendChild(img);
      } else {
        var ph = d.createElement('span');
        ph.className = 'muted-note';
        ph.textContent = 'Chưa có hình ảnh sản phẩm';
        media.appendChild(ph);
      }
    }

    var badge = d.getElementById('pm-badge');
    var title = d.getElementById('pm-title');
    var roast = d.getElementById('pm-roast');
    var notes = d.getElementById('pm-notes');
    var desc = d.getElementById('pm-desc');
    var price = d.getElementById('pm-price');
    var controls = d.getElementById('pm-controls');
    var wooLink = d.getElementById('pm-woo-link');
    var outBadge = d.getElementById('pm-out-badge');

    if (badge) badge.textContent = (data.category_label || '') + (data.weight ? ' · ' + data.weight : '');
    if (title) title.textContent = data.name || '';
    if (roast) roast.textContent = data.roast_label ? 'Độ rang: ' + data.roast_label : '';
    if (notes) {
      notes.textContent = data.notes ? 'Hương vị: ' + data.notes : '';
      notes.hidden = !data.notes;
    }
    if (desc) {
      desc.textContent = data.description || '';
      desc.hidden = !data.description;
    }
    if (price) {
      while (price.firstChild) price.removeChild(price.firstChild);
      if (data.regularPrice) {
        var del = d.createElement('del');
        del.textContent = data.regularPrice + ' ';
        price.appendChild(del);
      }
      var ins = d.createElement('span');
      ins.textContent = data.priceFormatted || '';
      price.appendChild(ins);
    }

    var specRoast = d.getElementById('pm-spec-roast');
    var specWeight = d.getElementById('pm-spec-weight');
    var specCat = d.getElementById('pm-spec-cat');
    if (specRoast) specRoast.textContent = data.roast_label || 'Rang vừa';
    if (specWeight) specWeight.textContent = data.weight || '250g';
    if (specCat) specCat.textContent = data.category_label || 'Cà phê hạt';

    if (pmQtyIn) pmQtyIn.value = '1';
    syncGrindPills('whole');
    if (pmAccPanel && pmAccTrigger) {
      pmAccPanel.hidden = true;
      pmAccTrigger.setAttribute('aria-expanded', 'false');
    }

    var canBuyBrewista = !!data.inStock && data.source === 'brewista' && Number(data.effectivePrice) > 0;
    var canBuyWoo = !!data.inStock && data.source === 'woocommerce' && /^https?:\/\//i.test(data.url || '');
    if (controls) controls.hidden = !canBuyBrewista;
    if (wooLink) {
      wooLink.hidden = !canBuyWoo;
      wooLink.setAttribute('href', canBuyWoo ? data.url : '#');
    }
    if (outBadge) outBadge.hidden = !!data.inStock;

    pModal.hidden = false;
    pBackdrop.hidden = false;
    if (pClose) pClose.focus();
  }

  function closeProductModal() {
    if (!pModal || !pBackdrop) return;
    pModal.hidden = true;
    pBackdrop.hidden = true;
    if (lastFocusedBeforeModal && typeof lastFocusedBeforeModal.focus === 'function') {
      lastFocusedBeforeModal.focus();
    }
  }

  d.addEventListener('click', function (e) {
    var qv = e.target.closest('.js-quick-view');
    if (qv) {
      e.preventDefault();
      try {
        var pData = JSON.parse(qv.getAttribute('data-product') || '{}');
        openProductModal(pData);
      } catch (err) {}
    }
  });
  if (pClose) pClose.addEventListener('click', closeProductModal);
  if (pBackdrop) pBackdrop.addEventListener('click', closeProductModal);
  if (pmAddBtn) {
    pmAddBtn.addEventListener('click', function () {
      if (!currentModalProduct) return;
      closeProductModal();
      addItemToCart({
        id: currentModalProduct.id,
        name: currentModalProduct.name,
        price: currentModalProduct.effectivePrice,
        weight: currentModalProduct.weight,
        image: currentModalProduct.imageUrl || '',
        grind: pmGrindSel ? pmGrindSel.value : 'whole',
        qty: pmQtyIn ? parseInt(pmQtyIn.value, 10) : 1
      });
    });
  }

  /* ---------- Global Keyboard Escape & Focus Trap ---------- */
  d.addEventListener('keydown', function (e) {
    if (pModal && !pModal.hidden) {
      if (e.key === 'Escape') { closeProductModal(); return; }
      trapTabKey(e, pModal);
      return;
    }
    if (e.key === 'Escape') {
      if (helpfulDrop && helpfulDrop.classList.contains('open')) {
        closeHelpfulLinks();
        if (helpfulTrigger) helpfulTrigger.focus();
      }
      megaItems.forEach(function (item) {
        var panel = getMegaPanel(item.getAttribute('data-mega'));
        if (panel && !panel.hidden && panel.contains(d.activeElement)) {
          var trigger = item.querySelector('[aria-expanded]');
          if (trigger) trigger.focus();
        }
      });
      closeAllMegaPanels();
      if (accDrop && accDrop.classList.contains('open')) {
        accDrop.classList.remove('open');
        if (accTrigger) { accTrigger.setAttribute('aria-expanded', 'false'); accTrigger.focus(); }
      }
      if (nav && nav.classList.contains('open')) {
        closeMobileNav();
        if (burger) burger.focus();
      }
      if (searchPanel && !searchPanel.hidden) {
        searchPanel.hidden = true;
        if (searchToggle) { searchToggle.setAttribute('aria-expanded', 'false'); searchToggle.focus(); }
      }
    }
    if (nav && nav.classList.contains('open') && window.innerWidth < 1024) trapTabKey(e, nav);
  });

  /* ---------- Shop Filtering ---------- */
  var shopGrid = d.getElementById('shop-grid');
  if (shopGrid) {
    var activeCat = shopGrid.getAttribute('data-initial-cat') || 'all';
    var catPills = d.querySelectorAll('#shop-cat-pills .pill');
    var activePill = d.querySelector('#shop-cat-pills .pill.active');
    if (activePill && !shopGrid.hasAttribute('data-initial-cat')) activeCat = activePill.getAttribute('data-cat') || 'all';
    catPills.forEach(function (pill) {
      var cat = pill.getAttribute('data-cat');
      pill.hidden = cat !== 'all' && !Array.prototype.some.call(shopGrid.querySelectorAll('.shop-card'), function (card) {
        return card.getAttribute('data-cat') === cat;
      });
    });

    var roastSel = d.getElementById('shop-roast-filter');
    var searchIn = d.getElementById('shop-search');
    var emptyFilter = d.getElementById('shop-empty-filter');
    var resultMeta = d.getElementById('shop-result-count');
    var resetFilterBtn = d.getElementById('shop-reset-filter');

    function applyShopFilter() {
      var cards = shopGrid.querySelectorAll('.shop-card');
      var roast = roastSel ? roastSel.value : 'all';
      var q = searchIn ? searchIn.value.trim().toLowerCase() : '';
      var visibleCount = 0;

      cards.forEach(function (card) {
        var cCat = card.getAttribute('data-cat');
        var cRoast = card.getAttribute('data-roast');
        var cSearch = card.getAttribute('data-search') || '';
        var ok = (activeCat === 'all' || cCat === activeCat) &&
                 (roast === 'all' || cRoast === roast) &&
                 (q === '' || cSearch.indexOf(q) !== -1);
        card.style.display = ok ? '' : 'none';
        if (ok) visibleCount++;
      });

      if (emptyFilter) emptyFilter.hidden = visibleCount > 0;
      if (resultMeta) {
        while (resultMeta.firstChild) resultMeta.removeChild(resultMeta.firstChild);
        resultMeta.appendChild(d.createTextNode('Hiển thị '));
        var strong = d.createElement('strong');
        strong.textContent = String(visibleCount);
        resultMeta.appendChild(strong);
        resultMeta.appendChild(d.createTextNode(' sản phẩm'));
      }
    }

    catPills.forEach(function (p) {
      p.addEventListener('click', function () {
        catPills.forEach(function (x) { x.classList.remove('active'); });
        p.classList.add('active');
        activeCat = p.getAttribute('data-cat') || 'all';
        applyShopFilter();
      });
    });
    if (roastSel) roastSel.addEventListener('change', applyShopFilter);
    if (searchIn) searchIn.addEventListener('input', applyShopFilter);
    if (resetFilterBtn) {
      resetFilterBtn.addEventListener('click', function (event) {
        event.preventDefault();
        activeCat = 'all';
        catPills.forEach(function (x) { x.classList.toggle('active', x.getAttribute('data-cat') === 'all'); });
        if (roastSel) roastSel.value = 'all';
        if (searchIn) searchIn.value = '';
        var resetUrl = new URL(window.location.href);
        resetUrl.searchParams.delete('cat');
        window.history.replaceState(null, '', resetUrl.href);
        applyShopFilter();
      });
    }
    applyShopFilter();
  }

  /* ---------- Menu & Blog Filtering ---------- */
  var menuBtns = d.querySelectorAll('[data-menu-filter]');
  if (menuBtns.length) {
    menuBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        menuBtns.forEach(function (x) { x.classList.remove('active'); });
        btn.classList.add('active');
        var target = btn.getAttribute('data-menu-filter');
        d.querySelectorAll('[data-menu-block]').forEach(function (blk) {
          blk.style.display = (target === 'all' || blk.getAttribute('data-menu-block') === target) ? '' : 'none';
        });
      });
    });
  }

  var blogBtns = d.querySelectorAll('[data-blog-cat]');
  if (blogBtns.length) {
    blogBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        blogBtns.forEach(function (x) { x.classList.remove('active'); });
        btn.classList.add('active');
        var target = btn.getAttribute('data-blog-cat');
        d.querySelectorAll('#blog-grid .blog-card[data-blog-cats]').forEach(function (card) {
          var cats = (card.getAttribute('data-blog-cats') || '').split(' ');
          card.style.display = (target === 'all' || cats.indexOf(target) !== -1) ? '' : 'none';
        });
      });
    });
  }

  /* ---------- Account Tabs & Auth ---------- */
  var accTabs = d.querySelectorAll('[data-acc-tab]');
  if (accTabs.length) {
    var selectedTab = Array.prototype.find.call(accTabs, function (t) { return t.getAttribute('aria-selected') === 'true'; }) || accTabs[0];
    function activateAccountTab(t) {
      var key = t.getAttribute('data-acc-tab');
      accTabs.forEach(function (x) {
        var active = x === t;
        x.classList.toggle('active', active);
        x.setAttribute('aria-selected', active ? 'true' : 'false');
        x.tabIndex = active ? 0 : -1;
      });
      d.querySelectorAll('[data-acc-panel]').forEach(function (p) {
        var match = p.getAttribute('data-acc-panel') === key;
        p.classList.toggle('active', match);
        p.hidden = !match;
      });
    }
    activateAccountTab(selectedTab);
    accTabs.forEach(function (t) {
      t.addEventListener('click', function () {
        activateAccountTab(t);
      });
      t.addEventListener('keydown', function (e) {
        var index = Array.prototype.indexOf.call(accTabs, t);
        if (e.key === 'ArrowRight') index = (index + 1) % accTabs.length;
        else if (e.key === 'ArrowLeft') index = (index + accTabs.length - 1) % accTabs.length;
        else if (e.key === 'Home') index = 0;
        else if (e.key === 'End') index = accTabs.length - 1;
        else return;
        e.preventDefault();
        activateAccountTab(accTabs[index]);
        accTabs[index].focus();
      });
    });
  }

  function redirectAfterAuth(form) {
    var target = form ? (form.getAttribute('data-redirect') || '') : '';
    if (target) {
      try {
        var u = new URL(target, window.location.origin);
        if (u.origin === window.location.origin) {
          window.location.href = u.href;
          return;
        }
      } catch (e) {}
    }
    window.location.reload();
  }

  var loginForm = d.getElementById('brewista-login-form');
  bindBlurValidation(loginForm);
  if (loginForm) {
    loginForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!validateForm(loginForm)) return;
      var msg = d.getElementById('login-msg');
      var btn = d.getElementById('login-submit-btn');
      setBtnLoading(btn, true, 'Đang đăng nhập...');
      postAjax('brewista_login', new FormData(loginForm))
        .then(function (res) {
          if (res.success) {
            setMsg(msg, res.data.message, true);
            redirectAfterAuth(loginForm);
          } else {
            setBtnLoading(btn, false);
            setMsg(msg, (res.data && res.data.message) || 'Đăng nhập thất bại.', false);
          }
        })
        .catch(function () {
          setBtnLoading(btn, false);
          setMsg(msg, 'Lỗi kết nối. Vui lòng thử lại.', false);
        });
    });
  }

  var regForm = d.getElementById('brewista-register-form');
  bindBlurValidation(regForm);
  if (regForm) {
    regForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!validateForm(regForm)) return;
      var msg = d.getElementById('register-msg');
      var btn = d.getElementById('reg-submit-btn');
      setBtnLoading(btn, true, 'Đang tạo tài khoản...');
      postAjax('brewista_register', new FormData(regForm))
        .then(function (res) {
          if (res.success) {
            setMsg(msg, res.data.message, true);
            redirectAfterAuth(regForm);
          } else {
            setBtnLoading(btn, false);
            setMsg(msg, (res.data && res.data.message) || 'Đăng ký thất bại.', false);
          }
        })
        .catch(function () {
          setBtnLoading(btn, false);
          setMsg(msg, 'Lỗi kết nối. Vui lòng thử lại.', false);
        });
    });
  }

  var addrForm = d.getElementById('customer-address-form');
  bindBlurValidation(addrForm);
  if (addrForm) {
    addrForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!validateForm(addrForm)) return;
      var msg = d.getElementById('addr-msg');
      var btn = d.getElementById('addr-submit-btn');
      setBtnLoading(btn, true, 'Đang lưu...');
      postAjax('brewista_save_address', new FormData(addrForm))
        .then(function (res) {
          setBtnLoading(btn, false);
          var text = (res.data && res.data.message) || 'Không thể lưu địa chỉ.';
          setMsg(msg, text, !!res.success);
          showToast(text, res.success ? 'success' : 'error');
        })
        .catch(function () {
          setBtnLoading(btn, false);
          setMsg(msg, 'Lỗi kết nối. Vui lòng thử lại.', false);
        });
    });
  }

  /* ---------- Order Tracking ---------- */
  var trackForm = d.getElementById('track-order-form');
  bindBlurValidation(trackForm);
  if (trackForm) {
    trackForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!validateForm(trackForm)) return;
      var msg = d.getElementById('track-msg');
      var btn = d.getElementById('track-submit-btn');
      var box = d.getElementById('track-result');
      setMsg(msg, '', true);
      if (box) { box.hidden = true; while (box.firstChild) box.removeChild(box.firstChild); }

      setBtnLoading(btn, true, 'Đang tra cứu...');
      postAjax('brewista_track_order', new FormData(trackForm))
        .then(function (res) {
          setBtnLoading(btn, false);
          if (!res.success || !res.data || !res.data.order) {
            setMsg(msg, (res.data && res.data.message) || 'Không tìm thấy đơn hàng.', false);
            return;
          }
          var o = res.data.order;

          var hd = d.createElement('div');
          hd.className = 'order-card-hd';
          var left = d.createElement('div');
          var codeB = d.createElement('strong');
          codeB.textContent = 'Mã đơn: ' + o.code + ' — ' + o.customer_name;
          var dt = d.createElement('div');
          dt.className = 'sub-txt';
          var payTxt = o.payment_method === 'bank' ? 'Chuyển khoản VietQR' : 'COD';
          dt.textContent = 'Ngày đặt: ' + o.date + ' · ' + payTxt + ' · Tổng: ' + o.total_fmt;
          left.appendChild(codeB);
          left.appendChild(dt);

          var st = d.createElement('span');
          st.className = 'status-pill';
          st.style.background = o.status_color || '#4a2a14';
          st.textContent = o.status_label;
          hd.appendChild(left);
          hd.appendChild(st);
          box.appendChild(hd);

          if (o.status !== 'cancelled') {
            var tl = d.createElement('div');
            tl.className = 'order-timeline';
            ['Chờ xác nhận', 'Đang rang & chuẩn bị', 'Đang giao hàng', 'Hoàn thành'].forEach(function (lbl, i) {
              var s = d.createElement('div');
              s.className = 'tl-step' + (o.step >= i + 1 ? ' done' : '');
              var dot = d.createElement('span');
              dot.className = 'tl-dot';
              dot.textContent = String(i + 1);
              var sm = d.createElement('small');
              sm.textContent = lbl;
              s.appendChild(dot);
              s.appendChild(sm);
              tl.appendChild(s);
            });
            box.appendChild(tl);
          }

          if (Array.isArray(o.items)) {
            var list = d.createElement('div');
            list.className = 'order-items-box';
            o.items.forEach(function (it) {
              var r = d.createElement('div');
              r.className = 'order-item-row';
              var nm = d.createElement('span');
              var grindSuffix = it.grind_label ? ' · ' + it.grind_label : '';
              nm.textContent = it.name + ' (' + it.weight + grindSuffix + ') × ' + it.qty;
              var pr = d.createElement('strong');
              pr.textContent = fmtPrice(it.price * it.qty);
              r.appendChild(nm);
              r.appendChild(pr);
              list.appendChild(r);
            });
            box.appendChild(list);
          }

          box.hidden = false;
          setMsg(msg, 'Đã tìm thấy đơn ' + o.code + '. Trạng thái: ' + o.status_label + '.', true);
        })
        .catch(function () {
          setBtnLoading(btn, false);
          setMsg(msg, 'Lỗi kết nối. Vui lòng thử lại.', false);
        });
    });
  }

  /* ---------- Owner Studio (Products, Pricing, Blog, Orders) ---------- */
  var studio = d.getElementById('brewista-owner-studio');
  if (studio) {
    function activateOwnerTab(key) {
      studio.querySelectorAll('.owner-tab').forEach(function (x) {
        var active = x.getAttribute('data-owner-tab') === key;
        x.classList.toggle('active', active);
        x.setAttribute('aria-selected', active ? 'true' : 'false');
        x.setAttribute('tabindex', active ? '0' : '-1');
      });
      studio.querySelectorAll('.owner-panel').forEach(function (p) {
        var match = p.getAttribute('data-owner-panel') === key;
        p.classList.toggle('active', match);
        p.hidden = !match;
      });
      try { sessionStorage.setItem('brewista_owner_tab', key); } catch (e) {}
    }

    var hashMatch = (window.location.hash || '').match(/owner-tab=(products|menu|blog|orders|coupons)/);
    var savedTab = '';
    try { savedTab = sessionStorage.getItem('brewista_owner_tab') || ''; } catch (e) {}
    if (hashMatch && hashMatch[1]) {
      activateOwnerTab(hashMatch[1]);
    } else if (savedTab && studio.querySelector('[data-owner-tab="' + savedTab + '"]')) {
      activateOwnerTab(savedTab);
    }

    studio.querySelectorAll('.owner-tab').forEach(function (tab) {
      tab.addEventListener('click', function () {
        var key = tab.getAttribute('data-owner-tab');
        activateOwnerTab(key);
        if (window.history && window.history.replaceState) {
          window.history.replaceState(null, '', '#owner-tab=' + key);
        }
      });
    });

    var activeOrderFilter = 'all';
    function applyOwnerOrderFilter() {
      studio.querySelectorAll('tr[data-order-status]').forEach(function (row) {
        var st = row.getAttribute('data-order-status') || '';
        row.style.display = (activeOrderFilter === 'all' || st === activeOrderFilter) ? '' : 'none';
      });
    }

    var pForm = d.getElementById('owner-product-form');
    var pReset = d.getElementById('op-reset-btn');
    var pQuantity = d.getElementById('op-stock-quantity');
    var pRevision = d.getElementById('op-stock-revision');
    var pQuantityBase = '';
    var pManualBase = 'in';
    var inventoryMessage = d.getElementById('owner-inventory-msg');
    var inventoryRefresh = d.getElementById('owner-inventory-refresh');
    var inventoryBusy = false;
    var inventoryPaused = false;
    var inventoryLatest = {};
    // A product's price and metadata share one write lane across both editors and archive.
    // Revisions protect stock, but cannot order two otherwise valid price-only writes.
    var productMutations = {};
    var productBusyMessage = 'Sản phẩm này đang được lưu. Bản nhập được giữ nguyên; đợi hoàn tất rồi bấm lưu lại.';
    function beginProductMutation(id) {
      var key = String(id || '0');
      if (productMutations[key]) { showToast(productBusyMessage, 'warning'); return false; }
      productMutations[key] = true;
      return true;
    }
    function endProductMutation(id) { delete productMutations[String(id || '0')]; }
    function quantityText(value) { return value === null || typeof value === 'undefined' ? '' : String(value); }
    function formStockDirty() {
      return !!pQuantity && (pQuantity.value !== pQuantityBase || d.getElementById('op-stock').value !== pManualBase);
    }
    function rowStockDirty(row) {
      var quantity = row.querySelector('.quick-quantity');
      var manual = row.querySelector('.quick-stock');
      return !!quantity && (quantity.value !== row._quantityBase || (manual && manual.value !== row._manualBase));
    }
    function rowRefreshPermission(row) {
      var quantity = row.querySelector('.quick-quantity');
      var manual = row.querySelector('.quick-stock');
      return { row: row, quantity: quantity ? quantity.value : '', manual: manual ? manual.value : '', revision: row.getAttribute('data-stock-revision') };
    }
    function formRefreshPermission() {
      return pQuantity ? { id: d.getElementById('op-id').value, quantity: pQuantity.value, manual: d.getElementById('op-stock').value, revision: pRevision ? pRevision.value : '' } : null;
    }
    function refreshMayReplaceRow(row, permission) {
      if (!permission) return false;
      var current = rowRefreshPermission(row);
      return permission.rows.some(function (before) {
        return before.row === row && before.quantity === current.quantity && before.manual === current.manual && before.revision === current.revision;
      });
    }
    function refreshMayReplaceForm(permission) {
      if (!permission || !permission.form) return false;
      var before = permission.form;
      var current = formRefreshPermission();
      return current && before.id === current.id && before.quantity === current.quantity && before.manual === current.manual && before.revision === current.revision;
    }
    studio.querySelectorAll('[data-product-row]').forEach(function (row) {
      var quantity = row.querySelector('.quick-quantity');
      var manual = row.querySelector('.quick-stock');
      row._quantityBase = quantity ? quantity.value : '';
      row._manualBase = manual ? manual.value : 'in';
    });
    function synchronizeInventory(states, force) {
      if (!Array.isArray(states)) return;
      var deferred = [];
      states.forEach(function (state) {
        if (!state || !Number.isSafeInteger(Number(state.id)) || !state.source) return;
        var key = state.source + ':' + state.id;
        if (inventoryLatest[key] && Number(state.stock_revision) < Number(inventoryLatest[key].stock_revision)) return;
        inventoryLatest[key] = state;
        var row = studio.querySelector('[data-product-row="' + Number(state.id) + '"]');
        if (!row || (row.getAttribute('data-source') && row.getAttribute('data-source') !== state.source)) return;
        var edit = row.querySelector('.js-edit-product');
        if (edit) {
          try {
            var payload = JSON.parse(edit.getAttribute('data-product') || '{}');
            Object.keys(state).forEach(function (name) { payload[name] = state[name]; });
            payload.stock = state.stock_status;
            edit.setAttribute('data-product', JSON.stringify(payload));
          } catch (err) {}
        }
        var quantity = row.querySelector('.quick-quantity');
        var manual = row.querySelector('.quick-stock');
        var display = row.querySelector('.inventory-quantity-text');
        if (display) display.textContent = state.stock_quantity === null ? 'Chưa thiết lập' : quantityText(state.stock_quantity) + ' gói/quy cách';
        var stockDisplay = row.querySelector('.inventory-stock-text');
        if (stockDisplay) stockDisplay.textContent = state.in_stock ? 'Còn hàng' : 'Hết hàng';
        var freshText = 'Sản phẩm #' + state.id + ': ' + (state.stock_quantity === null ? 'Chưa thiết lập' : state.stock_quantity + ' gói/quy cách') + (state.stock_status === 'out' ? ', tạm ngừng bán' : ', cho phép bán');
        if (!refreshMayReplaceRow(row, force) && rowStockDirty(row)) {
          if (String(state.stock_revision) !== row.getAttribute('data-stock-revision')) deferred.push(freshText);
        } else {
          if (quantity) quantity.value = quantityText(state.stock_quantity);
          if (manual) manual.value = state.stock_status;
          row._quantityBase = quantityText(state.stock_quantity);
          row._manualBase = state.stock_status;
          row.setAttribute('data-stock-revision', String(state.stock_revision));
        }
        if (pQuantity && String(d.getElementById('op-id').value) === String(state.id)) {
          if (!refreshMayReplaceForm(force) && formStockDirty()) {
            if (pRevision && String(state.stock_revision) !== pRevision.value) deferred.push(freshText);
          } else {
            pQuantity.value = quantityText(state.stock_quantity);
            pQuantity.required = state.stock_quantity !== null;
            pQuantityBase = pQuantity.value;
            d.getElementById('op-stock').value = state.stock_status;
            pManualBase = state.stock_status;
            if (pRevision) pRevision.value = String(state.stock_revision);
          }
        }
      });
      if (deferred.length) {
        var warning = 'Kho đã thay đổi. Hiện tại: ' + deferred.filter(function (v, i, all) { return all.indexOf(v) === i; }).join('; ') + '. Bản nhập chưa lưu được giữ nguyên. Chọn Làm mới kho để bỏ bản nhập kho và xem lại trước khi lưu.';
        if (inventoryMessage && inventoryMessage.textContent !== warning) setMsg(inventoryMessage, warning, false);
      } else if (force) {
        setMsg(inventoryMessage, 'Đã làm mới số lượng và trạng thái kho. Hãy kiểm tra trước khi lưu.', true);
      }
    }
    function refreshInventory(force) {
      if (inventoryBusy || d.hidden || (inventoryPaused && !force)) return;
      inventoryBusy = true;
      if (inventoryRefresh) inventoryRefresh.disabled = true;
      // Discard permission applies only to the values reviewed at dispatch. A late edit
      // or a different open form is protected just like an ordinary background refresh.
      var permission = force ? { rows: Array.prototype.map.call(studio.querySelectorAll('[data-product-row]'), rowRefreshPermission), form: formRefreshPermission() } : null;
      postAjax('brewista_owner_inventory', new FormData()).then(function (res) {
        if (!res.success || !res.data || !Array.isArray(res.data.inventory)) throw new Error('inventory');
        inventoryPaused = false;
        synchronizeInventory(res.data.inventory, permission);
      }).catch(function () {
        inventoryPaused = true;
        setMsg(inventoryMessage, 'Chưa thể làm mới kho. Tự động làm mới đã tạm dừng; chọn Làm mới kho để thử lại.', false);
      }).then(function () {
        inventoryBusy = false;
        if (inventoryRefresh) inventoryRefresh.disabled = false;
      });
    }
    if (inventoryRefresh) {
      inventoryRefresh.addEventListener('click', function () {
        var dirty = formStockDirty() || Array.prototype.some.call(studio.querySelectorAll('[data-product-row]'), rowStockDirty);
        if (dirty && !window.confirm('Bỏ các số lượng và trạng thái kho chưa lưu để lấy kho mới nhất? Các thông tin khác vẫn được giữ.')) return;
        refreshInventory(true);
      });
      window.addEventListener('focus', function () { refreshInventory(false); });
      d.addEventListener('visibilitychange', function () { if (!d.hidden) refreshInventory(false); });
      window.setInterval(function () { refreshInventory(false); }, 30000);
    }
    function inventoryConflict(res) {
      synchronizeInventory(res.data && res.data.inventory, false);
      var message = (res.data && res.data.message) || 'Không thể lưu thay đổi.';
      if (res.data && res.data.code === 'stock_conflict') {
        message += ' Bản nhập được giữ nguyên. Làm mới kho, xem lại số lượng rồi lưu lại; chưa có thay đổi nào được ghi.';
        if (inventoryMessage && !inventoryMessage.textContent) setMsg(inventoryMessage, message, false);
      }
      return message;
    }
    bindBlurValidation(pForm);
    if (pForm) {
      var opPrice = d.getElementById('op-price');
      var opSalePrice = d.getElementById('op-sale-price');
      if (opPrice && opSalePrice) {
        opPrice.addEventListener('blur', function () {
          if ((opSalePrice.value || '').trim() !== '') validateField(opSalePrice);
        });
      }
      pForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var msg = d.getElementById('op-msg');
        if (!validateForm(pForm)) {
          setMsg(msg, 'Vui lòng kiểm tra lại thông tin sản phẩm.', false);
          return;
        }
        var productData = new FormData(pForm);
        var productId = productData.get('product_id');
        if (!beginProductMutation(productId)) { setMsg(msg, productBusyMessage, false); return; }
        setMsg(msg, '', true);
        var btn = d.getElementById('op-submit-btn');
        setBtnLoading(btn, true, 'Đang lưu...');
        var savedQuantity = pQuantity ? pQuantity.value : '';
        var savedManual = productData.get('stock');
        if (pQuantity && productId && productId !== '0' && pQuantity.value === pQuantityBase) productData.delete('stock_quantity');
        postAjax('brewista_owner_save_product', productData)
          .then(function (res) {
            endProductMutation(productId);
            setBtnLoading(btn, false);
            if (res.success) {
              setMsg(msg, res.data.message, true);
              showToast(res.data.message, 'success');
              if (!productId || productId === '0') { window.location.reload(); return; }
              var savedRow = studio.querySelector('[data-product-row="' + Number(productId) + '"]');
              var savedEdit = savedRow && savedRow.querySelector('.js-edit-product');
              if (savedEdit) {
                try {
                  var savedPayload = JSON.parse(savedEdit.getAttribute('data-product') || '{}');
                  var rowPrice = savedRow.querySelector('.quick-price');
                  var rowSale = savedRow.querySelector('.quick-sale');
                  if (rowPrice && Number(rowPrice.value) === Number(savedPayload.price)) rowPrice.value = productData.get('price');
                  if (rowSale && Number(rowSale.value) === Number(savedPayload.sale_price)) rowSale.value = Number(productData.get('sale_price')) > 0 ? productData.get('sale_price') : '';
                  ['name', 'category', 'roast', 'weight', 'notes', 'description', 'image_url'].forEach(function (key) { savedPayload[key] = productData.get(key) || ''; });
                  savedPayload.price = Number(productData.get('price'));
                  savedPayload.sale_price = Number(productData.get('sale_price'));
                  if (typeof res.data.image_url === 'string') savedPayload.image_url = res.data.image_url;
                  savedEdit.setAttribute('data-product', JSON.stringify(savedPayload));
                  var rowName = savedRow.querySelector('strong');
                  if (rowName) rowName.textContent = savedPayload.name;
                  var rowDetail = savedRow.querySelector('.product-weight-roast');
                  var roastOption = Array.prototype.find.call(d.getElementById('op-roast').options, function (option) { return option.value === savedPayload.roast; });
                  if (rowDetail) rowDetail.textContent = savedPayload.weight + ' · ' + (roastOption ? roastOption.textContent : savedPayload.roast);
                  var rowCategory = savedRow.querySelector('.product-category');
                  var categoryOption = Array.prototype.find.call(d.getElementById('op-category').options, function (option) { return option.value === savedPayload.category; });
                  if (rowCategory) rowCategory.textContent = categoryOption ? categoryOption.textContent : savedPayload.category;
                } catch (err) {}
              }
              if (pQuantity && d.getElementById('op-id').value === productId) {
                pQuantityBase = savedQuantity; pManualBase = savedManual;
              }
              synchronizeInventory(res.data.inventory, false);
            } else {
              var err = inventoryConflict(res);
              setMsg(msg, err, false);
              showToast(err, 'error');
            }
          })
          .catch(function () {
            endProductMutation(productId);
            setBtnLoading(btn, false);
            setMsg(msg, 'Lỗi kết nối. Vui lòng thử lại.', false);
          });
      });
      if (pReset) {
        pReset.addEventListener('click', function () {
          pForm.reset();
          clearFormErrors(pForm);
          setMsg(d.getElementById('op-msg'), '', true);
          d.getElementById('op-id').value = '0';
          pQuantityBase = ''; pManualBase = 'in';
          if (pQuantity) { pQuantity.value = ''; pQuantity.required = true; }
          if (pRevision) pRevision.value = '0';
          d.getElementById('owner-product-form-title').textContent = 'Thêm sản phẩm hạt cà phê mới';
          pReset.style.display = 'none';
        });
      }
    }

    var bForm = d.getElementById('owner-blog-form');
    var bReset = d.getElementById('ob-reset-btn');
    bindBlurValidation(bForm);
    if (bForm) {
      bForm.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!validateForm(bForm)) return;
        var msg = d.getElementById('ob-msg');
        var btn = d.getElementById('ob-submit-btn');
        setBtnLoading(btn, true, 'Đang đăng bài...');
        postAjax('brewista_owner_save_blog', new FormData(bForm))
          .then(function (res) {
            if (res.success) {
              setMsg(msg, res.data.message, true);
              showToast(res.data.message, 'success');
              window.location.reload();
            } else {
              setBtnLoading(btn, false);
              var err = (res.data && res.data.message) || 'Lỗi lưu bài viết.';
              setMsg(msg, err, false);
              showToast(err, 'error');
            }
          })
          .catch(function () {
            setBtnLoading(btn, false);
            setMsg(msg, 'Lỗi kết nối. Vui lòng thử lại.', false);
          });
      });
      if (bReset) {
        bReset.addEventListener('click', function () {
          bForm.reset();
          clearFormErrors(bForm);
          d.getElementById('ob-id').value = '0';
          d.getElementById('owner-blog-form-title').textContent = 'Viết bài Blog mới';
          bReset.style.display = 'none';
        });
      }
    }

    var mForm = d.getElementById('owner-menu-form');
    var mReset = d.getElementById('om-reset-btn');
    var mResetDef = d.getElementById('om-reset-default-btn');
    bindBlurValidation(mForm);
    if (mForm) {
      mForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var msg = d.getElementById('om-msg');
        if (!validateForm(mForm)) {
          setMsg(msg, 'Vui lòng kiểm tra lại thông tin món.', false);
          return;
        }
        setMsg(msg, '', true);
        var btn = d.getElementById('om-submit-btn');
        setBtnLoading(btn, true, 'Đang lưu...');
        postAjax('brewista_owner_save_menu', new FormData(mForm))
          .then(function (res) {
            if (res.success) {
              setMsg(msg, res.data.message, true);
              showToast(res.data.message, 'success');
              window.location.reload();
            } else {
              setBtnLoading(btn, false);
              var err = (res.data && res.data.message) || 'Lỗi lưu món thực đơn.';
              setMsg(msg, err, false);
              showToast(err, 'error');
            }
          })
          .catch(function () {
            setBtnLoading(btn, false);
            setMsg(msg, 'Lỗi kết nối. Vui lòng thử lại.', false);
          });
      });
      if (mReset) {
        mReset.addEventListener('click', function () {
          mForm.reset();
          clearFormErrors(mForm);
          setMsg(d.getElementById('om-msg'), '', true);
          d.getElementById('om-id').value = '';
          d.getElementById('owner-menu-form-title').textContent = 'Thêm món mới vào Thực đơn';
          mReset.style.display = 'none';
        });
      }
      if (mResetDef) {
        mResetDef.addEventListener('click', function () {
          if (!window.confirm('Khôi phục toàn bộ thực đơn về danh sách mặc định?')) return;
          setBtnLoading(mResetDef, true, 'Đang khôi phục...');
          postAjax('brewista_owner_reset_menu', new FormData())
            .then(function (res) {
              if (res.success) {
                showToast(res.data.message || 'Đã khôi phục thực đơn!', 'success');
                window.location.reload();
              } else {
                setBtnLoading(mResetDef, false);
                showToast((res.data && res.data.message) || 'Không thể khôi phục thực đơn.', 'error');
              }
            })
            .catch(function () {
              setBtnLoading(mResetDef, false);
              showToast('Lỗi kết nối khi khôi phục thực đơn.', 'error');
            });
        });
      }
    }

    var cForm = d.getElementById('owner-coupon-form');
    var cReset = d.getElementById('oc-reset-btn');
    var cCodeInput = d.getElementById('oc-code');
    var cTypeInput = d.getElementById('oc-type');
    var cAmountInput = d.getElementById('oc-amount');
    function resetCouponForm() {
      if (!cForm) return;
      cForm.reset();
      clearFormErrors(cForm);
      setMsg(d.getElementById('oc-msg'), '', true);
      var cid = d.getElementById('oc-id');
      if (cid) cid.value = '0';
      var cmin = d.getElementById('oc-min');
      if (cmin) cmin.value = '0';
      var ctitle = d.getElementById('owner-coupon-form-title');
      if (ctitle) ctitle.textContent = 'Tạo mã giảm giá mới';
      var cbtn = d.getElementById('oc-submit-btn');
      if (cbtn) cbtn.textContent = 'Tạo mã giảm giá';
      if (cReset) cReset.style.display = 'none';
    }
    bindBlurValidation(cForm);
    if (cCodeInput) {
      cCodeInput.addEventListener('input', function () {
        var pos = cCodeInput.selectionStart;
        var upper = (cCodeInput.value || '').toUpperCase();
        if (cCodeInput.value !== upper) {
          cCodeInput.value = upper;
          if (typeof pos === 'number') {
            try { cCodeInput.setSelectionRange(pos, pos); } catch (err) {}
          }
        }
      });
    }
    if (cTypeInput && cAmountInput) {
      cTypeInput.addEventListener('change', function () {
        if ((cAmountInput.value || '').trim() !== '') validateField(cAmountInput);
      });
    }
    if (cForm) {
      cForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var msg = d.getElementById('oc-msg');
        if (cCodeInput) cCodeInput.value = (cCodeInput.value || '').trim().toUpperCase();
        if (!validateForm(cForm)) {
          setMsg(msg, 'Vui lòng kiểm tra lại thông tin mã giảm giá.', false);
          return;
        }
        setMsg(msg, '', true);
        var btn = d.getElementById('oc-submit-btn');
        setBtnLoading(btn, true, 'Đang lưu...');
        postAjax('brewista_owner_save_coupon', new FormData(cForm))
          .then(function (res) {
            if (res.success) {
              var okText = (res.data && res.data.message) || 'Đã lưu mã giảm giá!';
              setMsg(msg, okText, true);
              showToast(okText, 'success');
              window.location.reload();
            } else {
              setBtnLoading(btn, false);
              var err = (res.data && res.data.message) || 'Không thể lưu mã giảm giá.';
              setMsg(msg, err, false);
              showToast(err, 'error');
            }
          })
          .catch(function () {
            setBtnLoading(btn, false);
            setMsg(msg, 'Lỗi kết nối. Vui lòng thử lại.', false);
          });
      });
      if (cReset) {
        cReset.addEventListener('click', resetCouponForm);
      }
    }

    studio.addEventListener('click', function (e) {
      var ordFilterBtn = e.target.closest('[data-owner-order-filter]');
      if (ordFilterBtn) {
        activeOrderFilter = ordFilterBtn.getAttribute('data-owner-order-filter') || 'all';
        studio.querySelectorAll('[data-owner-order-filter]').forEach(function (x) {
          var isAct = x === ordFilterBtn;
          x.classList.toggle('active', isAct);
          x.setAttribute('aria-pressed', isAct ? 'true' : 'false');
        });
        applyOwnerOrderFilter();
        return;
      }

      var qBtn = e.target.closest('.js-quick-save-price');
      if (qBtn) {
        var row = qBtn.closest('tr');
        var qPriceInput = row.querySelector('.quick-price');
        var qSaleInput = row.querySelector('.quick-sale');
        var qPriceRaw = qPriceInput.value || '';
        var qSaleRaw = qSaleInput.value || '';
        var qPrice = Number(qPriceRaw);
        var qSale = qSaleRaw === '' ? 0 : Number(qSaleRaw);
        var qQuantity = row.querySelector('.quick-quantity');
        var qError = ownerPriceError(qPriceInput, false) || ownerPriceError(qSaleInput, true) || ownerQuantityError(qQuantity, row._quantityBase === '');
        if (qError) {
          showToast(qError, 'error');
          return;
        }
        if (qSale > 0 && qSale >= qPrice) {
          showToast('Giá khuyến mãi phải nhỏ hơn giá bán.', 'error');
          return;
        }
        var qProductId = qBtn.getAttribute('data-id');
        if (!beginProductMutation(qProductId)) return;
        var fd = new FormData();
        fd.append('product_id', qProductId);
        fd.append('price', qPriceRaw);
        fd.append('sale_price', qSaleRaw || '0');
        var submittedManual = row.querySelector('.quick-stock').value;
        var submittedQuantity = qQuantity ? qQuantity.value : '';
        fd.append('stock', submittedManual);
        fd.append('stock_revision', row.getAttribute('data-stock-revision') || '0');
        if (qQuantity && submittedQuantity !== row._quantityBase) fd.append('stock_quantity', submittedQuantity);
        setBtnLoading(qBtn, true, 'Đang lưu...');
        postAjax('brewista_owner_update_price', fd)
          .then(function (res) {
            endProductMutation(qProductId);
            setBtnLoading(qBtn, false);
            if (res.success) {
              row._quantityBase = submittedQuantity;
              row._manualBase = submittedManual;
              var editButton = row.querySelector('.js-edit-product');
              if (editButton) {
                try {
                  var editPayload = JSON.parse(editButton.getAttribute('data-product') || '{}');
                  editPayload.price = qPrice; editPayload.sale_price = qSale;
                  editButton.setAttribute('data-product', JSON.stringify(editPayload));
                } catch (err) {}
              }
              synchronizeInventory(res.data.inventory, false);
              showToast(res.data.message || 'Đã lưu giá và kho!', 'success');
            } else {
              showToast(inventoryConflict(res), 'error');
            }
          })
          .catch(function () {
            endProductMutation(qProductId);
            setBtnLoading(qBtn, false);
            showToast('Lỗi kết nối khi lưu giá.', 'error');
          });
      }

      var editP = e.target.closest('.js-edit-product');
      if (editP && pForm) {
        try {
          var data = JSON.parse(editP.getAttribute('data-product') || '{}');
          clearFormErrors(pForm);
          setMsg(d.getElementById('op-msg'), '', true);
          d.getElementById('op-id').value = data.id || 0;
          d.getElementById('op-name').value = data.name || '';
          d.getElementById('op-category').value = data.category || 'arabica';
          d.getElementById('op-roast').value = data.roast || 'medium';
          d.getElementById('op-weight').value = data.weight || '250g';
          d.getElementById('op-price').value = data.price || '';
          d.getElementById('op-sale-price').value = data.sale_price > 0 ? data.sale_price : '';
          d.getElementById('op-stock').value = data.stock_status || data.stock || 'in';
          pManualBase = d.getElementById('op-stock').value;
          pQuantityBase = quantityText(data.stock_quantity);
          if (pQuantity) { pQuantity.value = pQuantityBase; pQuantity.required = data.stock_quantity !== null && typeof data.stock_quantity !== 'undefined'; }
          if (pRevision) pRevision.value = String(data.stock_revision || 0);
          d.getElementById('op-notes').value = data.notes || '';
          d.getElementById('op-desc').value = data.description || '';
          d.getElementById('op-image-url').value = data.image_url || '';
          var pFile = d.getElementById('op-image-file');
          if (pFile) pFile.value = '';
          d.getElementById('owner-product-form-title').textContent = 'Chỉnh sửa sản phẩm: ' + (data.name || '');
          if (pReset) pReset.style.display = 'inline-flex';
          pForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (err) {}
      }

      var delP = e.target.closest('.js-delete-product');
      if (delP && window.confirm('Bạn có chắc muốn xóa sản phẩm này?')) {
        var deleteProductId = delP.getAttribute('data-id');
        if (!beginProductMutation(deleteProductId)) return;
        var fdDel = new FormData();
        fdDel.append('product_id', deleteProductId);
        setBtnLoading(delP, true, 'Đang xóa...');
        postAjax('brewista_owner_delete_product', fdDel)
          .then(function (res) {
            endProductMutation(deleteProductId);
            if (res.success) {
              delP.closest('tr').remove();
              showToast('Đã xóa sản phẩm.', 'success');
            } else {
              setBtnLoading(delP, false);
              showToast((res.data && res.data.message) || 'Không thể xóa sản phẩm.', 'error');
            }
          })
          .catch(function () {
            endProductMutation(deleteProductId);
            setBtnLoading(delP, false);
            showToast('Lỗi kết nối khi xóa sản phẩm.', 'error');
          });
      }

      var editB = e.target.closest('.js-edit-blog');
      if (editB && bForm) {
        try {
          var bData = JSON.parse(editB.getAttribute('data-blog') || '{}');
          clearFormErrors(bForm);
          d.getElementById('ob-id').value = bData.id || 0;
          d.getElementById('ob-title').value = bData.title || '';
          d.getElementById('ob-category').value = bData.category || '';
          d.getElementById('ob-excerpt').value = bData.excerpt || '';
          d.getElementById('ob-content').value = bData.content || '';
          d.getElementById('ob-cover-url').value = bData.cover_url || '';
          var bFile = d.getElementById('ob-cover-file');
          if (bFile) bFile.value = '';
          d.getElementById('owner-blog-form-title').textContent = 'Chỉnh sửa bài viết: ' + (bData.title || '');
          if (bReset) bReset.style.display = 'inline-flex';
          bForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (err) {}
      }

      var delB = e.target.closest('.js-delete-blog');
      if (delB && window.confirm('Bạn có chắc muốn xóa bài viết này?')) {
        var fdDelB = new FormData();
        fdDelB.append('post_id', delB.getAttribute('data-id'));
        setBtnLoading(delB, true, 'Đang xóa...');
        postAjax('brewista_owner_delete_blog', fdDelB)
          .then(function (res) {
            if (res.success) {
              delB.closest('tr').remove();
              showToast('Đã xóa bài viết.', 'success');
            } else {
              setBtnLoading(delB, false);
              showToast((res.data && res.data.message) || 'Không thể xóa bài viết.', 'error');
            }
          })
          .catch(function () {
            setBtnLoading(delB, false);
            showToast('Lỗi kết nối khi xóa bài viết.', 'error');
          });
      }

      var ordBtn = e.target.closest('.js-update-order');
      if (ordBtn) {
        var oRow = ordBtn.closest('tr');
        var nextStatus = oRow.querySelector('.order-status-select').value;
        var fdOrd = new FormData();
        fdOrd.append('order_id', ordBtn.getAttribute('data-id'));
        fdOrd.append('status', nextStatus);
        setBtnLoading(ordBtn, true, 'Đang lưu...');
        postAjax('brewista_owner_update_order', fdOrd)
          .then(function (res) {
            setBtnLoading(ordBtn, false);
            if (res.success) {
              oRow.setAttribute('data-order-status', nextStatus);
              synchronizeInventory(res.data && res.data.inventory, false);
              applyOwnerOrderFilter();
              showToast(res.data.message || 'Đã cập nhật đơn hàng!', 'success');
            } else {
              oRow.querySelector('.order-status-select').value = oRow.getAttribute('data-order-status');
              synchronizeInventory(res.data && res.data.inventory, false);
              showToast((res.data && res.data.message) || 'Lỗi cập nhật đơn hàng.', 'error');
            }
          })
          .catch(function () {
            setBtnLoading(ordBtn, false);
            oRow.querySelector('.order-status-select').value = oRow.getAttribute('data-order-status');
            showToast('Lỗi kết nối khi cập nhật đơn hàng.', 'error');
          });
      }

      var qMenuBtn = e.target.closest('.js-quick-save-menu');
      if (qMenuBtn) {
        var mRow = qMenuBtn.closest('tr');
        var mPriceRaw = (mRow.querySelector('.quick-menu-price').value || '').trim();
        var mPrice = Number(mPriceRaw);
        if (mPriceRaw === '' || isNaN(mPrice) || mPrice <= 0) {
          showToast('Giá món phải lớn hơn 0.', 'error');
          return;
        }
        var fdMenuQ = new FormData();
        fdMenuQ.append('item_id', qMenuBtn.getAttribute('data-id'));
        fdMenuQ.append('price', mPriceRaw);
        fdMenuQ.append('available', mRow.querySelector('.quick-menu-avail').value);
        setBtnLoading(qMenuBtn, true, 'Đang lưu...');
        postAjax('brewista_owner_quick_menu', fdMenuQ)
          .then(function (res) {
            setBtnLoading(qMenuBtn, false);
            if (res.success) {
              showToast(res.data.message || 'Đã lưu giá thực đơn!', 'success');
            } else {
              showToast((res.data && res.data.message) || 'Lỗi cập nhật giá thực đơn.', 'error');
            }
          })
          .catch(function () {
            setBtnLoading(qMenuBtn, false);
            showToast('Lỗi kết nối khi lưu giá thực đơn.', 'error');
          });
      }

      var editM = e.target.closest('.js-edit-menu');
      if (editM && mForm) {
        try {
          var mData = JSON.parse(editM.getAttribute('data-menu') || '{}');
          clearFormErrors(mForm);
          setMsg(d.getElementById('om-msg'), '', true);
          d.getElementById('om-id').value = mData.id || '';
          d.getElementById('om-name').value = mData.name || '';
          d.getElementById('om-section').value = mData.section_id || 'espresso';
          d.getElementById('om-price').value = mData.price || '';
          d.getElementById('om-available').value = mData.available === '0' ? '0' : '1';
          d.getElementById('om-desc').value = mData.desc || '';
          d.getElementById('owner-menu-form-title').textContent = 'Chỉnh sửa món: ' + (mData.name || '');
          if (mReset) mReset.style.display = 'inline-flex';
          mForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (err) {}
      }

      var delM = e.target.closest('.js-delete-menu');
      if (delM && window.confirm('Bạn có chắc muốn xóa món này khỏi thực đơn?')) {
        var fdDelM = new FormData();
        fdDelM.append('item_id', delM.getAttribute('data-id'));
        setBtnLoading(delM, true, 'Đang xóa...');
        postAjax('brewista_owner_delete_menu', fdDelM)
          .then(function (res) {
            if (res.success) {
              delM.closest('tr').remove();
              showToast('Đã xóa món khỏi thực đơn.', 'success');
            } else {
              setBtnLoading(delM, false);
              showToast((res.data && res.data.message) || 'Không thể xóa món.', 'error');
            }
          })
          .catch(function () {
            setBtnLoading(delM, false);
            showToast('Lỗi kết nối khi xóa món.', 'error');
          });
      }

      var editC = e.target.closest('.js-edit-coupon');
      if (editC && cForm) {
        try {
          var cData = JSON.parse(editC.getAttribute('data-coupon') || '{}');
          clearFormErrors(cForm);
          setMsg(d.getElementById('oc-msg'), '', true);
          d.getElementById('oc-id').value = cData.id || 0;
          d.getElementById('oc-code').value = (cData.code || '').toUpperCase();
          d.getElementById('oc-type').value = cData.discount_type === 'fixed_cart' ? 'fixed_cart' : 'percent';
          d.getElementById('oc-amount').value = cData.amount || '';
          d.getElementById('oc-min').value = typeof cData.min_amount !== 'undefined' && cData.min_amount !== '' ? cData.min_amount : '0';
          d.getElementById('oc-expiry').value = cData.expiry_date || '';
          d.getElementById('oc-desc').value = cData.description || '';
          d.getElementById('owner-coupon-form-title').textContent = 'Chỉnh sửa mã giảm giá: ' + (cData.code || '');
          var cSubmitBtn = d.getElementById('oc-submit-btn');
          if (cSubmitBtn) cSubmitBtn.textContent = 'Lưu thay đổi';
          if (cReset) cReset.style.display = 'inline-flex';
          cForm.scrollIntoView({ behavior: REDUCED_MOTION ? 'auto' : 'smooth', block: 'center' });
        } catch (err) {}
      }

      var toggleC = e.target.closest('.js-toggle-coupon');
      if (toggleC) {
        var cRow = toggleC.closest('tr');
        var fdTog = new FormData();
        fdTog.append('coupon_id', toggleC.getAttribute('data-id'));
        setBtnLoading(toggleC, true, 'Đang cập nhật...');
        postAjax('brewista_owner_toggle_coupon', fdTog)
          .then(function (res) {
            if (res.success) {
              var badge = cRow ? cRow.querySelector('.coupon-status-badge') : null;
              var nextActive = res.data && typeof res.data.status === 'string'
                ? res.data.status === 'publish'
                : !(badge && badge.classList.contains('is-active'));
              if (cRow) cRow.setAttribute('data-coupon-status', nextActive ? 'publish' : 'draft');
              if (badge) {
                badge.classList.toggle('is-active', nextActive);
                badge.classList.toggle('is-paused', !nextActive);
                badge.textContent = nextActive ? 'Đang hoạt động' : 'Tạm tắt';
              }
              toggleC.setAttribute('data-orig-text', nextActive ? 'Tạm tắt' : 'Bật lại');
              setBtnLoading(toggleC, false);
              showToast((res.data && res.data.message) || (nextActive ? 'Đã bật lại mã giảm giá.' : 'Đã tạm tắt mã giảm giá.'), 'success');
            } else {
              setBtnLoading(toggleC, false);
              showToast((res.data && res.data.message) || 'Không thể cập nhật trạng thái mã giảm giá.', 'error');
            }
          })
          .catch(function () {
            setBtnLoading(toggleC, false);
            showToast('Lỗi kết nối khi cập nhật mã giảm giá.', 'error');
          });
      }

      var delC = e.target.closest('.js-delete-coupon');
      if (delC && window.confirm('Bạn có chắc muốn xóa mã giảm giá này?')) {
        var delCouponId = delC.getAttribute('data-id');
        var fdDelC = new FormData();
        fdDelC.append('coupon_id', delCouponId);
        setBtnLoading(delC, true, 'Đang xóa...');
        postAjax('brewista_owner_delete_coupon', fdDelC)
          .then(function (res) {
            if (res.success) {
              var delRow = delC.closest('tr');
              if (delRow) delRow.remove();
              var curEditId = d.getElementById('oc-id');
              if (curEditId && String(curEditId.value) === String(delCouponId)) resetCouponForm();
              var cTabBtn = d.getElementById('otab-coupons');
              if (cTabBtn) {
                var remaining = studio.querySelectorAll('tr[data-coupon-row]').length;
                cTabBtn.textContent = 'Mã giảm giá (' + remaining + ')';
              }
              showToast((res.data && res.data.message) || 'Đã xóa mã giảm giá.', 'success');
            } else {
              setBtnLoading(delC, false);
              showToast((res.data && res.data.message) || 'Không thể xóa mã giảm giá.', 'error');
            }
          })
          .catch(function () {
            setBtnLoading(delC, false);
            showToast('Lỗi kết nối khi xóa mã giảm giá.', 'error');
          });
      }
    });
  }
})();
