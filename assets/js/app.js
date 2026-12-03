// Toggle favorites / comparison selection without leaving the page. Selections are saved per tenant on the server.
(function () {
  var csrf = (document.querySelector('meta[name=csrf]') || {}).content, base = (document.querySelector('meta[name=base]') || {}).content || '';
  function refreshBar(count) {
    document.querySelectorAll('.cmp-count').forEach(function (n) { n.textContent = count; });
    document.querySelectorAll('.cmp-go').forEach(function (a) { a.classList.toggle('disabled', count < 2); a.setAttribute('aria-disabled', count < 2); if (count < 2) a.removeAttribute('href'); else a.setAttribute('href', base + '/tenant/compare.php'); });
    document.querySelectorAll('.compare-bar').forEach(function (b) { b.style.display = count > 0 ? 'flex' : 'none'; });
  }
  function setState(btn, on) { btn.classList.toggle('on', on); var l = on ? btn.dataset.onLabel : btn.dataset.offLabel; if (l) btn.querySelector('span').textContent = l; }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-toggle]'); if (!b) return; e.preventDefault();
    var fd = new FormData(); fd.append('csrf', csrf); fd.append('action', b.dataset.toggle); fd.append('property_id', b.dataset.id || 0);
    fetch(base + '/api/toggle.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok) { alert(j.error || 'Something went wrong.'); return; }
      if (b.dataset.toggle === 'clear_compare') { document.querySelectorAll('[data-toggle=compare]').forEach(function (x) { setState(x, false); }); }
      else document.querySelectorAll('[data-toggle=' + b.dataset.toggle + '][data-id="' + b.dataset.id + '"]').forEach(function (x) { setState(x, j.on); });
      refreshBar(j.compare_count);
    }).catch(function () { alert('Could not reach the server. Try again.'); });
  });
})();
