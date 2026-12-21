/* DentoGroup homepage (2026 redesign) */
(function () {
  'use strict';
  var cfg = window.dgHome || {};
  var t = cfg.i18n || {};

  // "Open today 09:00–20:00" chip in the header, in Tbilisi time.
  var chip = document.querySelector('[data-hp-open]');
  if (chip && cfg.hours) {
    try {
      var day = new Intl.DateTimeFormat('en-US', { weekday: 'long', timeZone: 'Asia/Tbilisi' }).format(new Date()).toLowerCase();
      var h = cfg.hours[day];
      chip.textContent = h && +h.enabled ? (t.openToday + ' ' + h.open + '–' + h.close) : t.closed;
      chip.classList.toggle('is-closed', !(h && +h.enabled));
      chip.hidden = false;
    } catch (e) { /* leave hidden */ }
  }

  // Callback form → dentogroup-booking plugin (same endpoint as the booking form).
  var form = document.getElementById('callback');
  if (!form) return;
  var status = form.querySelector('.hp-callback__status');
  var btn = form.querySelector('button[type="submit"]');

  function show(msg, type) {
    status.textContent = msg;
    status.className = 'hp-callback__status is-' + type;
    status.hidden = false;
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var name = form.elements['name'].value.trim();
    var phone = form.elements['phone'].value.trim();
    if (!name || phone.replace(/\D/g, '').length < 6) { show(t.required, 'error'); return; }

    var now = new Date();
    var fmtDate = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Tbilisi' }); // YYYY-MM-DD
    var time = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Tbilisi', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(now);

    btn.disabled = true;
    var label = btn.textContent;
    btn.textContent = t.sending;

    // A callback needs no visit date, but the booking API requires one on an open day.
    // Start with today; if the API rejects the day (e.g. clinic closed), try the next days.
    function send(offset) {
      var date = fmtDate.format(new Date(now.getTime() + offset * 86400000));
      return fetch(cfg.bookUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({
          patient_name: name,
          phone: phone,
          date: date,
          time: time,
          service: t.callback,
          note: t.callback,
          lang: cfg.lang,
          nonce: cfg.nonce
        })
      }).then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (d) { return { ok: r.ok, status: r.status, d: d }; });
      }).then(function (res) {
        if (!res.ok && res.status === 422 && res.d && res.d.code === 'validation' && offset < 6 && /date|day|დღე|თარიღ|день|дат/i.test(res.d.message || '')) {
          return send(offset + 1);
        }
        return res;
      });
    }

    send(0).then(function (res) {
      if (res.ok && res.d.success !== false) {
        show(t.success, 'success');
        form.reset();
        if (window.gtag) window.gtag('event', 'generate_lead', { method: 'callback_form' });
      } else {
        show((res.d && res.d.message) || t.error, 'error');
      }
    }).catch(function () {
      show(t.error, 'error');
    }).then(function () {
      btn.disabled = false;
      btn.textContent = label;
    });
  });
})();
