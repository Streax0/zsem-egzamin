(() => {
  const initialize = () => {
    const sidebar = document.getElementById('appNavigation');
    const toggle = document.getElementById('sidebarToggle');
    const close = document.getElementById('sidebarClose');
    const overlay = document.getElementById('sidebarOverlay');
    const search = document.getElementById('appNavSearch');
    const empty = document.getElementById('appNavEmpty');
    const menu = sidebar?.querySelector('.sidebar-menu');
    const main = document.querySelector('.dashboard-layout > .main-container');
    if (!sidebar || !toggle || !close || !overlay || !menu) return;
    const content = document.querySelector('main');
    if (content && !content.id) content.id = 'main-content';
    if (content?.id === 'main-content' && !content.hasAttribute('tabindex')) content.tabIndex = -1;


    const normalize = (value) => value.toLocaleLowerCase('pl')
      .normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\u0142/g, 'l').trim();
    const entries = [...menu.querySelectorAll('.sidebar-group-title, .sidebar-item')];
    const labels = new Map(entries.filter((entry) => entry.matches('.sidebar-item'))
      .map((entry) => [entry, normalize(entry.textContent)]));
    const storageKey = 'zsem.sidebar.scrollTop';
    let previousFocus = null;
    let frame = 0;
    const saveScroll = () => {
      try { sessionStorage.setItem(storageKey, String(menu.scrollTop)); } catch {}
    };
    try {
      const saved = sessionStorage.getItem(storageKey);
      if (saved !== null) menu.scrollTop = Number(saved) || 0;
    } catch {}
    menu.addEventListener('scroll', () => {
      if (search?.value.trim()) return;
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(saveScroll);
    }, { passive: true });

    const groups = [];
    let currentGroup = null;
    for (const entry of entries) {
      if (entry.matches('.sidebar-group-title')) {
        currentGroup = { title: entry, items: [] };
        groups.push(currentGroup);
      } else {
        if (!currentGroup) {
          currentGroup = { title: null, items: [] };
          groups.push(currentGroup);
        }
        currentGroup.items.push({ element: entry, label: labels.get(entry) || '' });
      }
    }
    let previousQuery = null;
    const setHidden = (element, hidden) => {
      if (element && element.hidden !== hidden) element.hidden = hidden;
    };
    const filter = () => {
      const query = normalize(search?.value || '');
      if (query === previousQuery) return;
      previousQuery = query;
      let count = 0;
      for (const group of groups) {
        let hasMatch = false;
        for (const { element, label } of group.items) {
          const matches = !query || label.includes(query);
          setHidden(element, !matches);
          if (matches) { hasMatch = true; count++; }
        }
        setHidden(group.title, !hasMatch);
      }
      setHidden(empty, count > 0);
      if (query) menu.scrollTop = 0;
    };
    search?.addEventListener('input', filter);

    const isOpen = () => sidebar.classList.contains('show');
    const openMenu = () => {
      if (isOpen()) return;
      previousFocus = document.activeElement;
      sidebar.inert = false;
      sidebar.classList.add('show');
      overlay.classList.add('show');
      document.body.classList.add('sidebar-open');
      sidebar.setAttribute('role', 'dialog');
      sidebar.setAttribute('aria-modal', 'true');
      toggle.setAttribute('aria-expanded', 'true');
      if (main) main.inert = true;
      const focusMenu = (attempt = 0) => {
        if (!isOpen() || sidebar.contains(document.activeElement)) return;
        (search || close).focus({ preventScroll: true });
        if (!sidebar.contains(document.activeElement) && attempt < 8) {
          window.setTimeout(() => focusMenu(attempt + 1), 40);
        }
      };
      window.setTimeout(focusMenu, 40);
    };
    const closeMenu = () => {
      if (!isOpen()) return;
      sidebar.classList.remove('show', 'is-opening', 'keyboard-navigation');
      sidebar.inert = true;
      overlay.classList.remove('show');
      document.body.classList.remove('sidebar-open');
      sidebar.removeAttribute('role');
      sidebar.removeAttribute('aria-modal');
      toggle.setAttribute('aria-expanded', 'false');
      if (main) main.inert = false;
      if (search?.value) { search.value = ''; filter(); }
      (previousFocus?.isConnected ? previousFocus : toggle).focus({ preventScroll: true });
    };
    toggle.addEventListener('click', openMenu);
    close.addEventListener('click', closeMenu);
    overlay.addEventListener('click', closeMenu);
    menu.addEventListener('click', (event) => {
      if (event.target.closest('a') && !search?.value.trim()) saveScroll();
    });
    document.addEventListener('keydown', (event) => {
      if (!isOpen()) return;
      if (event.key === 'Escape') { event.preventDefault(); closeMenu(); return; }
      if (event.key !== 'Tab') return;
      const focusable = [...sidebar.querySelectorAll('a[href], button:not([disabled]), input:not([disabled])')]
        .filter((element) => element.getClientRects().length && !element.hidden);
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
    });
    for (const link of menu.querySelectorAll('.sidebar-item.active')) {
      link.setAttribute('aria-current', 'page');
    }

    const backToTop = document.getElementById('appBackToTop');
    if (backToTop) {
      let scrollFrame = 0;
      const updateBackToTop = () => {
        scrollFrame = 0;
        backToTop.hidden = window.scrollY < 600;
      };
      window.addEventListener('scroll', () => {
        if (!scrollFrame) scrollFrame = requestAnimationFrame(updateBackToTop);
      }, { passive: true });
      backToTop.addEventListener('click', () => {
        content?.focus({ preventScroll: true });
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reducedMotion ? 'instant' : 'smooth' });
      });
      updateBackToTop();
    }
    window.addEventListener('pageshow', () => { if (isOpen()) closeMenu(); });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
  else initialize();
})();
