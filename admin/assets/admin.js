(() => {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('menuToggle');
  if (sidebar && toggle) {
    const closeSidebar = () => {
      sidebar.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
    };

    toggle.addEventListener('click', event => {
      event.stopPropagation();
      const isOpen = sidebar.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(isOpen));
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
        if (target && target.closest('a')) closeSidebar();
        return;
      }
      closeSidebar();
    };

    document.addEventListener('pointerdown', handleOutsideTap, true);
    document.addEventListener('click', handleOutsideTap, true);
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') closeSidebar();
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
    menuToggle.addEventListener('click', () => {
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

  document.querySelectorAll('[data-nav]').forEach(link => {
    link.addEventListener('click', () => {
      document.querySelectorAll('[data-nav]').forEach(item => item.classList.remove('active'));
      link.classList.add('active');
    });
  });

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

  // Copy individual application endpoints from the editor sidebar.
  document.querySelectorAll('[data-copy]').forEach(button => {
    button.addEventListener('click', async () => {
      const value = button.getAttribute('data-copy') || '';
      if (!value) return;
      const original = button.textContent;
      try {
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(value);
        } else {
          const field = document.createElement('textarea');
          field.value = value;
          field.setAttribute('readonly', '');
          field.style.position = 'fixed';
          field.style.opacity = '0';
          document.body.appendChild(field);
          field.select();
          const copied = document.execCommand('copy');
          field.remove();
          if (!copied) throw new Error('Kopyalama başarısız');
        }
        button.textContent = 'Kopyalandı';
        button.classList.add('is-copied');
      } catch (error) {
        button.textContent = 'Kopyalanamadı';
      }
      window.setTimeout(() => {
        button.textContent = original;
        button.classList.remove('is-copied');
      }, 1800);
    });
  });

})();