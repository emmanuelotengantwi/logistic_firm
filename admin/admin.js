(() => {
  function debounce(fn, waitMs) {
    let timeout = null;
    return (...args) => {
      clearTimeout(timeout);
      timeout = setTimeout(() => fn(...args), waitMs);
    };
  }

  function el(tag, attrs = {}, text = '') {
    const node = document.createElement(tag);
    Object.entries(attrs).forEach(([key, value]) => {
      if (value === null || value === undefined) return;
      node.setAttribute(key, String(value));
    });
    if (text) node.textContent = text;
    return node;
  }

  function initCustomerLookup() {
    const root = document.querySelector('[data-customer-lookup]');
    if (!root) return;

    const endpoint = root.getAttribute('data-endpoint') || '';
    const input = root.querySelector('[data-customer-input]');
    const hidden = root.querySelector('[data-customer-hidden]');
    const list = root.querySelector('[data-customer-list]');
    const hint = root.querySelector('[data-customer-hint]');

    if (!endpoint || !input || !hidden || !list) return;

    let activeIndex = -1;
    let results = [];
    let selectedLabel = '';

    function closeList() {
      list.innerHTML = '';
      list.hidden = true;
      activeIndex = -1;
      results = [];
    }

    function openList() {
      if (document.activeElement !== input) return;
      list.hidden = false;
    }

    function setHint(message, type = '') {
      if (!hint) return;
      hint.textContent = message || '';
      hint.classList.toggle('is-error', type === 'error');
    }

    function render(items) {
      list.innerHTML = '';
      results = items || [];
      activeIndex = -1;

      if (!results.length) {
        closeList();
        return;
      }

      results.forEach((u, idx) => {
        const option = el('button', {
          type: 'button',
          class: 'combo-option',
          role: 'option',
          'aria-selected': 'false',
          'data-idx': idx,
        });

        const title = el('div', { class: 'combo-title' }, u.full_name || 'Unknown');
        const meta = el(
          'div',
          { class: 'combo-meta' },
          `${u.email || ''}${u.air_mark || u.sea_mark ? ` • ${u.air_mark || '-'} | ${u.sea_mark || '-'}` : ''}`
        );

        option.appendChild(title);
        option.appendChild(meta);
        option.addEventListener('click', () => select(idx));
        list.appendChild(option);
      });

      openList();
    }

    function markActive() {
      const nodes = Array.from(list.querySelectorAll('.combo-option'));
      nodes.forEach((n, i) => {
        n.classList.toggle('active', i === activeIndex);
        n.setAttribute('aria-selected', i === activeIndex ? 'true' : 'false');
      });
      if (activeIndex >= 0 && nodes[activeIndex]) {
        nodes[activeIndex].scrollIntoView({ block: 'nearest' });
      }
    }

    function select(idx) {
      const u = results[idx];
      if (!u) return;

      selectedLabel = `${u.full_name || ''} — ${u.email || ''}`.trim();
      input.value = selectedLabel;
      hidden.value = String(u.id || '');
      setHint(`Selected: ${u.full_name || 'Customer'} (ID: ${u.id})`);
      closeList();
    }

    const fetchUsers = debounce(async () => {
      const q = input.value.trim();

      // If admin edits after selection, allow raw email/mark/id fallback.
      if (selectedLabel && q !== selectedLabel) {
        selectedLabel = '';
        hidden.value = q;
      } else if (!selectedLabel) {
        hidden.value = q;
      }

      try {
        setHint(q ? 'Searching…' : 'Loading customers…');
        const res = await fetch(`${endpoint}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
        if (res.status === 401) {
          throw new Error('unauthorized');
        }
        if (!res.ok) throw new Error('Request failed');
        const data = await res.json();
        render(Array.isArray(data) ? data : []);
        if (!results.length) {
          setHint('No matches found. You can still paste Email / Shipping Mark / ID.', 'error');
        } else {
          setHint(q ? 'Select a customer from the results.' : 'Select a customer from the list, or type to search.');
        }
      } catch (e) {
        closeList();
        if (String(e && e.message) === 'unauthorized') {
          setHint('Session expired. Refresh the page and log in again.', 'error');
        } else {
          setHint('Search failed. You can still paste Email / Shipping Mark / ID.', 'error');
        }
      }
    }, 180);

    input.addEventListener('input', () => {
      const q = input.value.trim();
      if (selectedLabel && q !== selectedLabel) {
        selectedLabel = '';
      }
      hidden.value = q;
      fetchUsers();
    });
    input.addEventListener('focus', () => {
      if (results.length) {
        openList();
        return;
      }
      fetchUsers();
    });

    input.addEventListener('keydown', (e) => {
      if (list.hidden) return;

      if (e.key === 'ArrowDown') {
        e.preventDefault();
        activeIndex = Math.min(results.length - 1, activeIndex + 1);
        markActive();
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        activeIndex = Math.max(0, activeIndex - 1);
        markActive();
      } else if (e.key === 'Enter') {
        if (activeIndex >= 0) {
          e.preventDefault();
          select(activeIndex);
        }
      } else if (e.key === 'Escape') {
        closeList();
      }
    });

    document.addEventListener('click', (e) => {
      if (!root.contains(e.target)) closeList();
    });

    setHint('Click to choose a customer, or type to search.');
    closeList();
    // Warm the dropdown list from the database (kept hidden until focus).
    fetchUsers();
  }

  function initCustomerSelectFilter() {
    const select = document.querySelector('[data-customer-select]');
    const filter = document.querySelector('[data-customer-filter]');
    if (!select || !filter) return;

    const placeholder = select.options.length ? select.options[0].cloneNode(true) : null;
    const allOptions = Array.from(select.options)
      .slice(1)
      .map((opt) => ({ value: opt.value, text: opt.text }));

    function render(list) {
      const current = select.value;
      select.innerHTML = '';
      if (placeholder) select.appendChild(placeholder.cloneNode(true));
      list.forEach((o) => {
        const opt = document.createElement('option');
        opt.value = o.value;
        opt.textContent = o.text;
        select.appendChild(opt);
      });

      // Restore selection if still present.
      const stillExists = Array.from(select.options).some((o) => o.value === current);
      if (stillExists) select.value = current;
    }

    function applyFilter() {
      const q = filter.value.trim().toLowerCase();
      if (!q) {
        render(allOptions);
        return;
      }
      const filtered = allOptions.filter((o) => o.text.toLowerCase().includes(q));
      render(filtered);
    }

    filter.addEventListener('input', applyFilter);
    filter.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        select.focus();
      }
    });

    applyFilter();
  }

  function initIntakeModeToggle() {
    const modeSelect = document.querySelector('[data-shipping-mode]');
    if (!modeSelect) return;

    const form = modeSelect.closest('form') || document;
    const airFields = Array.from(form.querySelectorAll('[data-mode-field="air"]'));
    const seaFields = Array.from(form.querySelectorAll('[data-mode-field="sea"]'));

    function apply() {
      const mode = String(modeSelect.value || 'air').toLowerCase();
      const isAir = mode === 'air';

      airFields.forEach((el) => el.classList.toggle('is-hidden', !isAir));
      seaFields.forEach((el) => el.classList.toggle('is-hidden', isAir));
    }

    modeSelect.addEventListener('change', apply);
    apply();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      initCustomerLookup();
      initCustomerSelectFilter();
      initIntakeModeToggle();
    });
  } else {
    initCustomerLookup();
    initCustomerSelectFilter();
    initIntakeModeToggle();
  }
})();
