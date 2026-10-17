/* AMPON — progressive enhancement. The site works fully without this file. */
(() => {
  const doc = document.documentElement;
  const header = document.querySelector('[data-header]');
  const toggle = document.querySelector('[data-nav-toggle]');
  const desktop = window.matchMedia('(min-width: 1241px)');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Header: solid once the page scrolls. */
  const onScroll = () => header && header.classList.toggle('is-scrolled', window.scrollY > 24);
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* Mobile menu. */
  const setMenu = (open) => {
    header.classList.toggle('is-open', open);
    document.body.classList.toggle('nav-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
  };
  toggle?.addEventListener('click', () => setMenu(!header.classList.contains('is-open')));
  desktop.addEventListener?.('change', () => setMenu(false));

  /* Dropdowns: click/keyboard everywhere, hover on desktop. */
  const dropdowns = [...document.querySelectorAll('.has-dropdown')];
  const setDropdown = (li, open) => {
    li.classList.toggle('is-open', open);
    li.querySelector('button').setAttribute('aria-expanded', String(open));
  };
  const closeAll = (except) => dropdowns.forEach((li) => li !== except && setDropdown(li, false));
  dropdowns.forEach((li) => {
    const btn = li.querySelector('button');
    btn.addEventListener('click', () => {
      const open = !li.classList.contains('is-open');
      closeAll(li);
      setDropdown(li, open);
    });
    li.addEventListener('mouseenter', () => desktop.matches && (closeAll(li), setDropdown(li, true)));
    li.addEventListener('mouseleave', () => desktop.matches && setDropdown(li, false));
    li.addEventListener('focusout', (e) => desktop.matches && !li.contains(e.relatedTarget) && setDropdown(li, false));
  });
  document.addEventListener('click', (e) => !e.target.closest('.has-dropdown') && closeAll());
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const open = dropdowns.find((li) => li.classList.contains('is-open'));
    if (open) { setDropdown(open, false); open.querySelector('button').focus(); }
    else if (header?.classList.contains('is-open')) { setMenu(false); toggle.focus(); }
  });
  /* Close the mobile menu when following an in-page link. */
  document.querySelectorAll('.primary-nav a').forEach((a) => a.addEventListener('click', () => setMenu(false)));

  /* Reveal on scroll + number counters. */
  const countUp = (el) => {
    const end = Number(el.dataset.count);
    if (reduceMotion || !end) return;
    const start = performance.now();
    const dur = 1400;
    const fmt = new Intl.NumberFormat('en-NG');
    const tick = (now) => {
      const p = Math.min(1, (now - start) / dur);
      el.textContent = fmt.format(Math.round(end * (1 - Math.pow(1 - p, 3))));
      if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  };
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        entry.target.querySelectorAll('[data-count]').forEach(countUp);
        if (entry.target.matches('[data-count]')) countUp(entry.target);
        io.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    document.querySelectorAll('.reveal, .reveal-stagger, [data-count]').forEach((el) => io.observe(el));
  } else {
    document.querySelectorAll('.reveal, .reveal-stagger').forEach((el) => el.classList.add('is-visible'));
  }

  /* Copy to clipboard (bank account number). */
  document.querySelectorAll('[data-copy]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(btn.dataset.copy);
        const label = btn.querySelector('span');
        const old = label.textContent;
        label.textContent = 'Copied';
        setTimeout(() => { label.textContent = old; }, 2000);
      } catch { /* clipboard unavailable: number is visible to copy manually */ }
    });
  });

  /* Forms: submit in place, fall back to a normal POST + redirect. */
  document.querySelectorAll('form[data-ajax-form]').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      if (!window.fetch) return;
      e.preventDefault();
      const status = form.querySelector('.form-status');
      form.classList.add('is-busy');
      try {
        const res = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        status.hidden = false;
        status.className = 'form-status ' + (data.ok ? 'is-ok' : 'is-error');
        status.textContent = data.message;
        if (data.ok) form.reset();
      } catch {
        status.hidden = false;
        status.className = 'form-status is-error';
        status.textContent = 'Network error — please try again, or e-mail us directly.';
      } finally {
        form.classList.remove('is-busy');
      }
    });
  });

  /* Confirmation prompts on destructive buttons. */
  document.addEventListener('click', (e) => {
    const el = e.target.closest('[data-confirm]');
    if (el && !window.confirm(el.dataset.confirm)) { e.preventDefault(); e.stopImmediatePropagation(); }
  }, true);

  doc.classList.add('js-ready');
})();
