document.addEventListener('submit', (event) => {
  const form = event.target.closest('form[data-confirm-submit]');
  if (!form) return;
  if (!window.confirm(form.dataset.confirmSubmit || 'از انجام این کار مطمئن هستید؟')) {
    event.preventDefault();
  }
});
