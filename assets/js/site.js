(() => {
  document.documentElement.classList.add('js');

  const copyText = async value => {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(value);
      return;
    }
    const field = document.createElement('textarea');
    field.value = value;
    field.setAttribute('readonly', '');
    field.style.position = 'fixed';
    field.style.top = '-1000px';
    field.style.opacity = '0';
    document.body.appendChild(field);
    field.select();
    let copied = false;
    try {
      copied = document.execCommand('copy');
    } finally {
      field.remove();
    }
    if (!copied) throw new Error('copy failed');
  };

  const bindCopy = (button, getValue) => {
    const label = button.querySelector('[data-copy-label]') || button;
    const idleLabel = label.textContent || 'Kopyala';
    let resetTimer = 0;

    button.addEventListener('click', async () => {
      const value = getValue();
      if (!value) return;
      window.clearTimeout(resetTimer);
      button.classList.remove('is-copied', 'is-error');
      try {
        await copyText(value);
        label.textContent = 'Kopyalandı';
        button.classList.add('is-copied');
      } catch (error) {
        label.textContent = 'Kopyalanamadı';
        button.classList.add('is-error');
      }
      resetTimer = window.setTimeout(() => {
        label.textContent = idleLabel;
        button.classList.remove('is-copied', 'is-error');
      }, 1800);
    });
  };

  /* Header: scroll state + mobile navigation ------------------------------ */
  const header = document.querySelector('[data-site-header]');
  const navToggle = document.querySelector('[data-nav-toggle]');
  const nav = document.getElementById('siteNav');

  const setNavOpen = open => {
    if (!header || !navToggle) return;
    header.classList.toggle('is-nav-open', open);
    navToggle.setAttribute('aria-expanded', String(open));
    navToggle.setAttribute('aria-label', open ? 'Menüyü kapat' : 'Menüyü aç');
  };

  if (header) {
    const updateHeader = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });
  }

  if (header && navToggle && nav) {
    navToggle.addEventListener('click', event => {
      event.stopPropagation();
      setNavOpen(!header.classList.contains('is-nav-open'));
    });
    nav.querySelectorAll('a').forEach(link => link.addEventListener('click', () => setNavOpen(false)));
    document.addEventListener('click', event => {
      if (!header.contains(event.target)) setNavOpen(false);
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') setNavOpen(false);
    });
    window.addEventListener('resize', () => {
      if (window.innerWidth > 860) setNavOpen(false);
    });
  }

  /* Interactive code tabs on the landing page ------------------------------ */
  document.querySelectorAll('[data-tabs]').forEach(root => {
    const tabs = Array.from(root.querySelectorAll('[role="tab"]'));
    if (!tabs.length) return;

    const panels = tabs.map(tab => document.getElementById(tab.getAttribute('aria-controls') || ''));

    const activate = (index, focus) => {
      tabs.forEach((tab, i) => {
        const selected = i === index;
        tab.classList.toggle('is-active', selected);
        tab.setAttribute('aria-selected', String(selected));
        tab.tabIndex = selected ? 0 : -1;
        if (panels[i]) panels[i].hidden = !selected;
      });
      if (focus) tabs[index].focus();
    };

    tabs.forEach((tab, index) => {
      tab.addEventListener('click', () => activate(index, false));
      tab.addEventListener('keydown', event => {
        let next = null;
        if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
        if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
        if (event.key === 'Home') next = 0;
        if (event.key === 'End') next = tabs.length - 1;
        if (next !== null) {
          event.preventDefault();
          activate(next, true);
        }
      });
    });
  });

  /* Copy buttons ----------------------------------------------------------- */
  document.querySelectorAll('[data-copy]').forEach(button => {
    bindCopy(button, () => button.getAttribute('data-copy') || '');
  });

  /* Add a copy bar to every code block that isn't part of the hero console - */
  document.querySelectorAll('pre.code-block').forEach(pre => {
    if (pre.closest('.console') || pre.closest('.code-shell') || pre.hasAttribute('data-no-copy')) return;

    const shell = document.createElement('div');
    shell.className = 'code-shell';

    const bar = document.createElement('div');
    bar.className = 'code-shell-bar';

    const lang = document.createElement('span');
    lang.className = 'code-lang';
    lang.textContent = pre.getAttribute('data-label') || 'Kod';

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'code-copy';
    button.setAttribute('aria-label', 'Kodu kopyala');
    const label = document.createElement('span');
    label.setAttribute('data-copy-label', '');
    label.textContent = 'Kopyala';
    button.appendChild(label);

    bindCopy(button, () => pre.textContent || '');
    bar.append(lang, button);

    pre.parentNode.insertBefore(shell, pre);
    shell.append(bar, pre);
  });

  /* Documentation table of contents scroll spy ----------------------------- */
  const tocLinks = Array.from(document.querySelectorAll('.docs-nav a[href^="#"]'));
  if (tocLinks.length) {
    const entries = tocLinks
      .map(link => ({ link, section: document.getElementById(decodeURIComponent(link.hash.slice(1))) }))
      .filter(entry => entry.section);

    const setActive = id => {
      entries.forEach(({ link, section }) => {
        link.classList.toggle('is-active', section.id === id);
      });
    };

    if ('IntersectionObserver' in window && entries.length) {
      const visible = new Set();
      const observer = new IntersectionObserver(observed => {
        observed.forEach(entry => {
          if (entry.isIntersecting) visible.add(entry.target.id);
          else visible.delete(entry.target.id);
        });
        if (!visible.size) return;
        const first = entries.find(({ section }) => visible.has(section.id));
        if (first) setActive(first.section.id);
      }, { rootMargin: '-18% 0px -68% 0px', threshold: 0 });
      entries.forEach(({ section }) => observer.observe(section));
    }

    entries.forEach(({ link, section }) => {
      link.addEventListener('click', () => setActive(section.id));
    });
  }
})();
