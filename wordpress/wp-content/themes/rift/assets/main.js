document.addEventListener('DOMContentLoaded', () => {
  const toggles = Array.from(document.querySelectorAll('[data-toggle]'));
  function setOpen(button, open) {
    const panel = document.getElementById(button.dataset.toggle);
    if (!panel) return;
    button.setAttribute('aria-expanded', String(open));
    if (panel.id === 'rift-nav') panel.classList.toggle('is-open', open);
    else panel.hidden = !open;
    if (open && panel.id === 'rift-search') panel.querySelector('input').focus();
  }
  toggles.forEach(button => button.addEventListener('click', () => {
    const open = button.getAttribute('aria-expanded') !== 'true';
    toggles.forEach(other => setOpen(other, false));
    setOpen(button, open);
  }));
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    toggles.forEach(button => {
      if (button.getAttribute('aria-expanded') === 'true') {
        setOpen(button, false);
        button.focus();
      }
    });
  });
});