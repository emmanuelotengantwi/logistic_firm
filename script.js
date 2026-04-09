/* ── YEAR ───────────────────────────────────────────────────── */
const yearEl = document.getElementById('year');
if (yearEl) {
  yearEl.textContent = new Date().getFullYear();
}

const siteHeader = document.getElementById('siteHeader');
if (siteHeader) {
  const syncHeader = () => {
    siteHeader.classList.toggle('is-scrolled', window.scrollY > 4);
  };
  syncHeader();
  window.addEventListener('scroll', syncHeader, { passive: true });
}

/* ── PORTAL: SIDEBAR + SEARCH ─────────────────────────────────── */
(function initPortalChrome() {
  const toggle = document.querySelector('[data-sidebar-toggle]');
  const backdrop = document.querySelector('[data-sidebar-backdrop]');

  function setOpen(open) {
    document.body.classList.toggle('sidebar-open', open);
  }

  if (toggle) {
    toggle.addEventListener('click', () => {
      setOpen(!document.body.classList.contains('sidebar-open'));
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', () => setOpen(false));
  }

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (!document.body.classList.contains('sidebar-open')) return;
    setOpen(false);
  });

  const fullscreenBtn = document.querySelector('[data-action="fullscreen"]');
  if (fullscreenBtn) {
    fullscreenBtn.addEventListener('click', async () => {
      try {
        if (!document.fullscreenElement) {
          await document.documentElement.requestFullscreen();
        } else {
          await document.exitFullscreen();
        }
      } catch {
        // ignore
      }
    });
  }

  document.querySelectorAll('[data-table-filter]').forEach((input) => {
    const selector = input.getAttribute('data-table-filter');
    const table = selector ? document.querySelector(selector) : null;
    if (!table) return;

    const tbody = table.querySelector('tbody');
    if (!tbody) return;

    input.addEventListener('input', () => {
      const q = String(input.value || '').trim().toLowerCase();
      const rows = Array.from(tbody.querySelectorAll('tr'));
      rows.forEach((row) => {
        const text = row.textContent ? row.textContent.toLowerCase() : '';
        row.style.display = q === '' || text.includes(q) ? '' : 'none';
      });
    });
  });
})();

/* ── MOBILE NAV ─────────────────────────────────────────────── */
const menuToggle = document.getElementById('menuToggle');
const siteNav    = document.getElementById('siteNav');

if (menuToggle && siteNav) {
  function closeNav() {
    siteNav.classList.remove('open');
    menuToggle.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('nav-open');
  }

  menuToggle.addEventListener('click', () => {
    const isOpen = siteNav.classList.toggle('open');
    menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    document.body.classList.toggle('nav-open', isOpen);
  });

  siteNav.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      closeNav();
    });
  });

  document.addEventListener('click', (e) => {
    if (!siteNav.classList.contains('open')) return;
    if (siteHeader && siteHeader.contains(e.target)) return;
    closeNav();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (!siteNav.classList.contains('open')) return;
    closeNav();
    menuToggle.focus();
  });
}

/* ── CONTACT FORM ───────────────────────────────────────────── */
const form        = document.getElementById('quoteForm');
const formMessage = document.getElementById('formMessage');

if (form && formMessage && 'fetch' in window) {
  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    formMessage.classList.remove('is-success', 'is-error');
    formMessage.textContent = 'Sending…';

    try {
      const res = await fetch(form.action || window.location.href, {
        method: 'POST',
        body: new FormData(form),
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'fetch',
        },
      });

      const data = await res.json().catch(() => null);
      const ok = Boolean(res.ok && data && data.ok);
      const message = (data && data.message) || (ok
        ? 'Thanks — we received your request.'
        : 'Sorry, something went wrong. Please try again.');

      formMessage.classList.add(ok ? 'is-success' : 'is-error');
      formMessage.textContent = message;
      if (ok) form.reset();
    } catch {
      formMessage.classList.add('is-error');
      formMessage.textContent = 'Network error. Please try again.';
    }
  });
}

/* â”€â”€ SHIPPING MARK GENERATOR â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
(function initShippingMarkGenerator() {
  const wrappers = document.querySelectorAll('[data-shipping-mark]');
  if (!wrappers.length) return;

  function clean(value) {
    return String(value || '').replace(/\s+/g, ' ').trim();
  }

  function buildMark(clientName, phone) {
    const name = clean(clientName) || 'Client Name';
    const tel  = clean(phone);
    return `Amooksco-${name}${tel ? ` (TEL: ${tel})` : ''}`;
  }

  function buildMarkLine(mark, phone) {
    const safeMark = clean(mark) || 'Amooksco-Client Name';
    const tel  = clean(phone);
    return `唛头 ${safeMark} (电话):${tel ? ` ${tel}` : ''}`;
  }

  function buildAddress(method, airType, mark, clientName, phone) {
    const displayName = clean(clientName) || clean(mark) || 'Client Name';
    const safeMark = clean(mark) || buildMark(displayName, phone);

    if (method === 'sea') {
      const tel = clean(phone);
      return [
        `Amooksco - ${displayName}`,
        '17612045049 / 13250714180',
        '佛山市南海区里水镇洲村深坑工业区自编23号 里德仓',
        `收件人 AMOOKSCO - ${displayName}`,
        '',
        '唛头',
        safeMark,
        `(电话):${tel ? ` ${tel}` : ''}`,
      ].join('\n');
    }

    if (airType === 'battery') {
      return [
        '广东省广州市越秀区广园西路101号通通商贸城AB103档',
        `(${displayName}): 13236479501`,
        buildMarkLine(safeMark, phone),
      ].join('\n');
    }

    return [
      '广东省广州市越秀区广园西路101号通通商贸城AB110档麦克专线',
      `Acc002(${safeMark})`,
      '13236479501',
      buildMarkLine(safeMark, phone),
    ].join('\n');
  }

  async function copyToClipboard(text) {
    if (!text) return false;
    try {
      await navigator.clipboard.writeText(text);
      return true;
    } catch {
      return false;
    }
  }

  function fallbackCopy(text) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.inset = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    ta.setSelectionRange(0, ta.value.length);
    let ok = false;
    try {
      ok = document.execCommand('copy');
    } catch {
      ok = false;
    }
    document.body.removeChild(ta);
    return ok;
  }

  function flashButton(btn, label = 'Copied') {
    if (!btn) return;
    const original = btn.textContent;
    btn.textContent = label;
    btn.disabled = true;
    setTimeout(() => {
      btn.textContent = original;
      btn.disabled = false;
    }, 900);
  }

  function openPrintWindow(title, mark, address) {
    const w = window.open('', '_blank', 'width=720,height=600');
    if (!w) return;

    const doc = w.document;
    doc.open();
    doc.write(`<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>${title}</title>
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;margin:24px;color:#111}
    .label{border:2px solid #111;border-radius:12px;padding:18px;max-width:720px}
    h1{font-size:18px;margin:0 0 10px}
    pre{white-space:pre-wrap;word-break:break-word;margin:0;font-size:14px;line-height:1.4}
    .muted{opacity:.7;font-size:12px;margin-top:12px}
  </style>
</head>
<body>
  <div class="label">
    <h1>${mark.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</h1>
    <pre>${address.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</pre>
    <div class="muted">Print and attach to at least 2 sides of the carton.</div>
  </div>
  <script>window.print();<\/script>
</body>
</html>`);
    doc.close();
  }

  wrappers.forEach((wrap) => {
    const nameEl    = wrap.querySelector('[data-sm="name"]');
    const phoneEl   = wrap.querySelector('[data-sm="phone"]');
    const methodEl  = wrap.querySelector('[data-sm="method"]');
    const airTypeEl = wrap.querySelector('[data-sm="airType"]');
    const airWrap   = wrap.querySelector('[data-sm-air]');
    const markOut   = wrap.querySelector('[data-sm="mark"]');
    const addrOut   = wrap.querySelector('[data-sm="address"]');
    const presetAirMark = wrap.getAttribute('data-sm-air-mark') || '';
    const presetSeaMark = wrap.getAttribute('data-sm-sea-mark') || '';

    const btnCopyMark    = wrap.querySelector('[data-sm-action="copyMark"]');
    const btnCopyAddress = wrap.querySelector('[data-sm-action="copyAddress"]');
    const btnPrint       = wrap.querySelector('[data-sm-action="print"]');

    function update() {
      const method  = methodEl ? methodEl.value : 'air';
      const airType = airTypeEl ? airTypeEl.value : 'normal';
      const name    = nameEl ? nameEl.value : '';
      const phone   = phoneEl ? phoneEl.value : '';

      if (airWrap) airWrap.style.display = method === 'air' ? '' : 'none';

      const presetMark = method === 'sea' ? presetSeaMark : presetAirMark;
      const mark    = clean(presetMark) || buildMark(name, phone);
      const address = buildAddress(method, airType, mark, name, phone);

      if (markOut) markOut.value = mark;
      if (addrOut) addrOut.value = address;
    }

    [nameEl, phoneEl, methodEl, airTypeEl].forEach((el) => {
      if (!el) return;
      el.addEventListener('input', update);
      el.addEventListener('change', update);
    });

    if (btnCopyMark) {
      btnCopyMark.addEventListener('click', async () => {
        const text = markOut ? markOut.value : '';
        const ok = (await copyToClipboard(text)) || fallbackCopy(text);
        if (ok) flashButton(btnCopyMark);
      });
    }

    if (btnCopyAddress) {
      btnCopyAddress.addEventListener('click', async () => {
        const text = addrOut ? addrOut.value : '';
        const ok = (await copyToClipboard(text)) || fallbackCopy(text);
        if (ok) flashButton(btnCopyAddress);
      });
    }

    if (btnPrint) {
      btnPrint.addEventListener('click', () => {
        const mark = markOut ? markOut.value : '';
        const address = addrOut ? addrOut.value : '';
        openPrintWindow('Shipping Mark', mark, address);
      });
    }

    update();
  });
})();

/* â”€â”€ COPY TEXT BUTTONS â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
(function initCopyTextButtons() {
  const buttons = document.querySelectorAll('[data-copy-text]');
  if (!buttons.length) return;

  async function copy(text) {
    if (!text) return false;
    try {
      await navigator.clipboard.writeText(text);
      return true;
    } catch {
      return false;
    }
  }

  function fallbackCopy(text) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.inset = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    ta.setSelectionRange(0, ta.value.length);
    let ok = false;
    try {
      ok = document.execCommand('copy');
    } catch {
      ok = false;
    }
    document.body.removeChild(ta);
    return ok;
  }

  function flash(el) {
    const original = el.textContent;
    el.textContent = 'Copied';
    el.disabled = true;
    setTimeout(() => {
      el.textContent = original;
      el.disabled = false;
    }, 900);
  }

  buttons.forEach((btn) => {
    btn.addEventListener('click', async () => {
      const text = btn.getAttribute('data-copy-text') || '';
      const ok = (await copy(text)) || fallbackCopy(text);
      if (ok) flash(btn);
    });
  });
})();

/* ── ACCORDION ──────────────────────────────────────────────── */
document.querySelectorAll('.accordion-btn').forEach((btn) => {
  btn.addEventListener('click', () => {
    const item     = btn.closest('.accordion-item');
    const body     = item.querySelector('.accordion-body');
    const isOpen   = btn.getAttribute('aria-expanded') === 'true';

    // Close all siblings in the same accordion group
    const accordion = item.closest('.accordion');
    accordion.querySelectorAll('.accordion-btn').forEach((sibling) => {
      if (sibling !== btn) {
        sibling.setAttribute('aria-expanded', 'false');
        const sibBody = sibling.closest('.accordion-item').querySelector('.accordion-body');
        if (sibBody) sibBody.classList.remove('open');
      }
    });

    btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
    body.classList.toggle('open', !isOpen);
  });
});

/* ── TESTIMONIAL CAROUSEL ───────────────────────────────────── */
(function initTestimonials() {
  const slides   = document.querySelectorAll('.testimonial-slide');
  const dotsWrap = document.getElementById('tDots');
  const prevBtn  = document.getElementById('tPrev');
  const nextBtn  = document.getElementById('tNext');

  if (!slides.length || !dotsWrap) return;

  let current  = 0;
  let autoplay = null;

  // Build dots
  slides.forEach((_, i) => {
    const dot = document.createElement('button');
    dot.className = 'tnav-dot' + (i === 0 ? ' active' : '');
    dot.setAttribute('aria-label', 'Go to testimonial ' + (i + 1));
    dot.addEventListener('click', () => goTo(i));
    dotsWrap.appendChild(dot);
  });

  function goTo(index) {
    slides[current].classList.remove('active');
    dotsWrap.children[current].classList.remove('active');
    current = (index + slides.length) % slides.length;
    slides[current].classList.add('active');
    dotsWrap.children[current].classList.add('active');
  }

  function startAutoplay() {
    autoplay = setInterval(() => goTo(current + 1), 5000);
  }

  function stopAutoplay() {
    clearInterval(autoplay);
  }

  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      stopAutoplay();
      goTo(current - 1);
      startAutoplay();
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      stopAutoplay();
      goTo(current + 1);
      startAutoplay();
    });
  }

  // Pause on hover
  const slider = document.getElementById('testimonialSlider');
  if (slider) {
    slider.addEventListener('mouseenter', stopAutoplay);
    slider.addEventListener('mouseleave', startAutoplay);
  }

  startAutoplay();
})();

/* ── SCROLL REVEAL ──────────────────────────────────────────── */
const revealTargets = document.querySelectorAll(
  '.section, .hero-copy, .hero-visual, .feature-card, .accordion-item, .approach-copy, .approach-visual, .contact-copy, .contact-form'
);

if (revealTargets.length && 'IntersectionObserver' in window) {
  revealTargets.forEach((el) => el.classList.add('reveal'));

  const observer = new IntersectionObserver(
    (entries, obs) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          obs.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.1 }
  );

  revealTargets.forEach((el) => observer.observe(el));
} else {
  revealTargets.forEach((el) => {
    el.classList.add('reveal', 'is-visible');
  });
}
