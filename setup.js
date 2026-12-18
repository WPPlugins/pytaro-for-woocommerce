// Only prefill a new installation. WordPress still requires an administrator to submit the form.
(() => {
  const match = /^#pytaro-install=([A-Za-z0-9_-]{43})$/.exec(window.location.hash);
  if (!match) return;
  const field = document.getElementById('pytaro-installation');
  if (field && field.required && !field.value) field.value = match[1];
  window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
})();
