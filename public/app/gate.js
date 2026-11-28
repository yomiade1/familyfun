/* "Who's playing?", PINs and invitation links: a toast after arriving, and
   the first error message gets focus so it is read out. */
(() => {
  'use strict';
  let data = {};
  try { data = JSON.parse(document.getElementById('ff-data').textContent) || {}; } catch (e) {}
  if (data.toast) {
    const box = document.getElementById('toasts');
    const el = document.createElement('div'); el.className = 'toast'; el.textContent = data.toast;
    if (box) { box.append(el); setTimeout(() => el.remove(), 4200); }
  }
  const error = document.querySelector('[role="alert"]');
  if (error) {
    const field = error.getAttribute('id') === 'pin-error' && document.getElementById('pin');
    (field || error).focus();
  }
})();
