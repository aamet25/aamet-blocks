
document.addEventListener('click', function (e) {
  var btn = e.target.closest('[data-open-equip]');
  if (btn && window.AAMET_UI && typeof window.AAMET_UI.openModal === 'function') {
    var title = btn.getAttribute('data-equip-title') || '';
    var body = btn.getAttribute('data-equip-body') || '';
    window.AAMET_UI.openModal(title, '<p class="tbc">' + body + '</p>', false);
  }
});
