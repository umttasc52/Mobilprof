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
})();