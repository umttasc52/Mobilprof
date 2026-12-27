(() => {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('menuToggle');
  const backdrop = document.getElementById('sidebarBackdrop');

  const setSidebarOpen = open => {
    if (!sidebar || !toggle) return;
    sidebar.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Menüyü kapat' : 'Menüyü aç');
    if (backdrop) backdrop.classList.toggle('is-visible', open);
  };

  if (sidebar && toggle) {
    toggle.addEventListener('click', event => {
      event.stopPropagation();
      setSidebarOpen(!sidebar.classList.contains('open'));
    });

    // Capture outside taps before page-level handlers can stop propagation.
    const handleOutsideTap = event => {
      if (!sidebar.classList.contains('open')) return;
      const path = typeof event.composedPath === 'function' ? event.composedPath() : [];
      const target = event.target instanceof Element ? event.target : null;
      const insideSidebar = path.includes(sidebar) || (target && sidebar.contains(target));
      const insideToggle = path.includes(toggle) || (target && toggle.contains(target));

      if (insideToggle) return;
      if (insideSidebar) {
        if (target && target.closest('a')) setSidebarOpen(false);
        return;
      }
      setSidebarOpen(false);
    };

    document.addEventListener('pointerdown', handleOutsideTap, true);
    document.addEventListener('click', handleOutsideTap, true);
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') setSidebarOpen(false);
    });
    if (backdrop) {
      backdrop.addEventListener('click', () => setSidebarOpen(false));
    }
    window.addEventListener('resize', () => {
      if (window.innerWidth > 760) setSidebarOpen(false);
    });
  }

  const menuToggle = document.getElementById('adminMenuToggle');
  const dropdown = document.getElementById('adminDropdown');
  const closeAdminMenu = () => {
    if (!menuToggle || !dropdown) return;
    dropdown.hidden = true;
    menuToggle.setAttribute('aria-expanded', 'false');
  };
  if (menuToggle && dropdown) {
    menuToggle.addEventListener('click', event => {
      event.stopPropagation();
      const open = dropdown.hidden;
      dropdown.hidden = !open;
      menuToggle.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('click', event => {
      if (!event.target.closest('.admin-menu-wrap')) closeAdminMenu();
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') closeAdminMenu();
    });
  }

  const cacheButton = document.getElementById('clearCssCache');
  if (cacheButton) {
    cacheButton.addEventListener('click', () => {
      const stylesheet = document.querySelector('link[rel="stylesheet"][href*="admin.css"]');
      if (!stylesheet) return;
      const url = new URL(stylesheet.href, window.location.href);
      url.searchParams.set('v', String(Date.now()));
      cacheButton.disabled = true;
      cacheButton.querySelector('span').textContent = 'CSS yenileniyor...';
      stylesheet.addEventListener('load', () => window.location.reload(), { once: true });
      stylesheet.addEventListener('error', () => {
        cacheButton.disabled = false;
        cacheButton.querySelector('span').textContent = 'Tekrar dene';
      }, { once: true });
      stylesheet.href = url.toString();
    });
  }

  // Filter applications by name, package or slug.
  const appSearch = document.getElementById('appSearch');
  if (appSearch) {
    const cards = Array.from(document.querySelectorAll('#appsCardList .app-card'));
    const noResults = document.getElementById('appsNoResults');
    const countLabel = document.getElementById('appListCount');
    appSearch.addEventListener('input', () => {
      const query = appSearch.value.trim().toLocaleLowerCase('tr-TR');
      let visible = 0;
      cards.forEach(card => {
        const haystack = (card.getAttribute('data-search') || '').toLocaleLowerCase('tr-TR');
        const show = !query || haystack.includes(query);
        card.hidden = !show;
        if (show) visible++;
      });
      if (noResults) noResults.hidden = visible !== 0;
      if (countLabel) countLabel.textContent = String(visible);
    });
  }

  // Add or remove custom app info rows in the editor.
  const infoRows = document.getElementById('appInfoRows');
  const addInfoRow = document.getElementById('addAppInfoRow');
  const infoTemplate = document.getElementById('appInfoRowTemplate');
  if (infoRows && addInfoRow && infoTemplate) {
    addInfoRow.addEventListener('click', () => {
      const row = infoTemplate.content.firstElementChild.cloneNode(true);
      infoRows.appendChild(row);
      const keyInput = row.querySelector('input[name="info_key[]"]');
      if (keyInput) keyInput.focus();
    });
    infoRows.addEventListener('click', event => {
      const button = event.target instanceof Element ? event.target.closest('.app-info-remove') : null;
      if (!button) return;
      const row = button.closest('.app-info-row');
      if (!row) return;
      if (infoRows.querySelectorAll('.app-info-row').length <= 1) {
        row.querySelectorAll('input').forEach(input => { input.value = ''; });
        return;
      }
      row.remove();
    });
  }

  // Copy links, keys and API identifiers.
  document.querySelectorAll('[data-copy]').forEach(button => {
    const label = button.querySelector('[data-copy-label]') || button;
    const idleLabel = label.textContent || 'Kopyala';
    let resetTimer = 0;

    button.addEventListener('click', async () => {
      const value = button.getAttribute('data-copy') || '';
      if (!value) return;
      window.clearTimeout(resetTimer);
      button.classList.remove('is-copied');
      try {
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(value);
        } else {
          const field = document.createElement('textarea');
          field.value = value;
          field.setAttribute('readonly', '');
          field.style.position = 'fixed';
          field.style.top = '-1000px';
          field.style.opacity = '0';
          document.body.appendChild(field);
          field.select();
          const copied = document.execCommand('copy');
          field.remove();
          if (!copied) throw new Error('Kopyalama başarısız');
        }
        label.textContent = 'Kopyalandı';
        button.classList.add('is-copied');
      } catch (error) {
        label.textContent = 'Kopyalanamadı';
      }
      resetTimer = window.setTimeout(() => {
        label.textContent = idleLabel;
        button.classList.remove('is-copied');
      }, 1800);
    });
  });
})();
