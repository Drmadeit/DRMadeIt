// When a new version of the site goes live, open pages pick it up on their own.
// Checks every minute while the page is showing, and when you come back to the tab.
// If you've started typing in a form, it asks instead of reloading, so nothing you typed is lost.
(function () {
  var mine = document.documentElement.getAttribute('data-v');
  if (!mine || !window.fetch) return;
  var typed = false, asked = false;
  document.addEventListener('input', function () { typed = true; }, true);
  function check() {
    if (document.hidden || asked) return;
    fetch('/version', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d.v || d.v === mine) return;
      if (!typed) { location.reload(); return; }
      asked = true;
      var bar = document.createElement('button');
      bar.className = 'new-version';
      bar.textContent = 'New version. Tap to refresh';
      bar.onclick = function () { location.reload(); };
      document.body.appendChild(bar);
    }).catch(function () {});
  }
  setInterval(check, 60000);
  document.addEventListener('visibilitychange', check);
})();
