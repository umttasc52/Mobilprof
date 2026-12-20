(() => {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('menuToggle');
  if (sidebar && toggle) {
    toggle.addEventListener('click', () => {
      const isOpen = sidebar.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(isOpen));
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        sidebar.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
      }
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
      stylesheet.href = url.toString();
      stylesheet.addEventListener('load', () => window.location.reload(), { once: true });
      stylesheet.addEventListener('error', () => {
        cacheButton.disabled = false;
        cacheButton.querySelector('span').textContent = 'Tekrar dene';
      }, { once: true });
    });
  }

  document.querySelectorAll('[data-nav]').forEach(link => {
    link.addEventListener('click', () => {
      document.querySelectorAll('[data-nav]').forEach(item => item.classList.remove('active'));
      link.classList.add('active');
    });
  });
})();