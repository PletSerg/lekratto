document.addEventListener('DOMContentLoaded', () => {
  const trigger = document.querySelector('[data-catalog]');
  const panel = document.getElementById('lk-menu');
  if (trigger && panel) {
    const isOpen = () => trigger.getAttribute('aria-expanded') === 'true';
    const setOpen = (open, restoreFocus = false) => {
      trigger.setAttribute('aria-expanded', String(open));
      panel.hidden = !open;
      if (restoreFocus) trigger.focus();
    };
    trigger.addEventListener('click', () => setOpen(!isOpen()));
    panel.querySelector('[data-catalog-close]')?.addEventListener('click', () => setOpen(false, true));
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && isOpen()) {
        event.preventDefault();
        setOpen(false, panel.contains(document.activeElement) || document.activeElement === trigger);
      }
      if (event.key === 'ArrowDown' && document.activeElement === trigger) {
        event.preventDefault();
        setOpen(true);
        panel.querySelector('[data-mega-category]')?.focus();
      }
    });
    document.addEventListener('click', event => {
      if (isOpen() && !panel.contains(event.target) && !trigger.contains(event.target)) setOpen(false);
    });
    panel.addEventListener('click', event => {
      if (event.target.closest('a')) setOpen(false);
    });
    document.addEventListener('focusin', event => {
      if (isOpen() && !panel.contains(event.target) && !trigger.contains(event.target)) setOpen(false);
    });
    // Tab directly from the trigger into the panel, rather than through the search.
    trigger.addEventListener('keydown', event => {
      if (event.key === 'Tab' && !event.shiftKey && isOpen()) {
        event.preventDefault();
        panel.querySelector('a')?.focus();
      }
    });
    panel.addEventListener('keydown', event => {
      const elements = [...panel.querySelectorAll('a, button')];
      if (event.key === 'Tab' && event.shiftKey && document.activeElement === elements[0]) {
        event.preventDefault(); trigger.focus();
      } else if (event.key === 'Tab' && !event.shiftKey && document.activeElement === elements[elements.length - 1]) {
        event.preventDefault(); setOpen(false); document.querySelector('.lk-search input')?.focus();
      }
    });
  }
  const f = document.querySelector('[data-preview-search]');
  if (f) f.addEventListener('submit', e => {
    e.preventDefault();
    const n = document.getElementById('lk-search-status');
    if (n) n.textContent = 'Поиск станет доступен после подключения каталога.';
  });
});
