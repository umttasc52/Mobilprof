(() => {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('menuToggle');
  if (sidebar && toggle) {
    toggle.addEventListener('click', () => {
      const isOpen = sidebar.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(isOpen));
    });
    // Close the mobile sidebar when the user taps outside it or selects a link.
    document.addEventListener('click', event => {
      if (!sidebar.classList.contains('open')) return;
      const target = event.target;
      if (!(target instanceof Element)) return;
      if (sidebar.contains(target)) {
        if (target.closest('a')) {
          sidebar.classList.remove('open');
          toggle.setAttribute('aria-expanded', 'false');
        }
        return;
      }
      if (toggle.contains(target)) return;
      sidebar.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        sidebar.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
      }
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