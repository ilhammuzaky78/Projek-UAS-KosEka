document.addEventListener('DOMContentLoaded', function () {
  var el = document.querySelector('script[data-admin-avatar]');
  var img = document.querySelector('.nav-avatar img');
  var src = el ? el.getAttribute('data-admin-avatar') : '';
  if (img && src) img.src = src;
});
