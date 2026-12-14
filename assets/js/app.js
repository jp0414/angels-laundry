// Small helpers every page loads (deferred, so the page is already parsed).
//  - <form data-once>: after the first submit its submit buttons are disabled, so a double tap sends once.
//  - <input type="checkbox" data-toggle="#id">: shows #id, and enables the inputs inside it, only while ticked.
//  - <body data-private>: a signed-in page restored by Back is reloaded, so the server decides what to show.
//  - The owner's phone menu closes on Escape or a tap outside it.
//  - The clock in the top bar ([data-clock]) stays current in Manila time.
//  - <fieldset data-payment data-due="41500">: the payment's parts for the "Paid by" picked, the check that
//    Cash + GCash equals the amount due, and that amount sent back with the form.
//  - <input data-order-code="29-07">: the basket-code check on the release page.
//  - <form data-confirm="dialog-id">: asks first in that <dialog> (confirm_dialog() in app/sale-form.php).
//  - The owner's weekly chart (<svg class="chart">): a tap on a day keeps its amount shown.
//  - <form class="search">: a search box emptied while it shows what it found goes back to the whole list.
// window.Laundry.peso() writes money the way app/format.php does, for the page scripts.
(function () {
  'use strict';

  // 41500 centavos → "₱415.00", like peso() in app/format.php.
  function peso(centavos) {
    var abs = Math.abs(centavos);
    return (centavos < 0 ? '−' : '') + '₱' + Math.floor(abs / 100).toLocaleString('en-US') + '.' + String(abs % 100).padStart(2, '0');
  }

  // Typed pesos ("440", "1,200.50", "0.5") → centavos, like parse_money(): a comma only between groups of three
  // digits, so "200,50" is refused. A blank box is 0; anything else, null.
  function centavos(text) {
    var clean = String(text).replace(/\s/g, '');
    if (clean === '') return 0;
    if (clean.indexOf(',') !== -1) {
      if (!/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/.test(clean)) return null;
      clean = clean.replace(/,/g, '');
    }
    var m = /^(\d{1,7})(?:\.(\d{1,2}))?$/.exec(clean);
    return m ? parseInt(m[1], 10) * 100 + parseInt((m[2] || '0').padEnd(2, '0'), 10) : null;
  }

  window.Laundry = { peso: peso };

  var clocks = document.querySelectorAll('[data-clock]');
  if (clocks.length && window.Intl) {
    var day = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Manila', weekday: 'short', month: 'short', day: 'numeric' });
    var time = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Manila', hour: 'numeric', minute: '2-digit' });
    var tick = function () {
      var now = new Date();
      clocks.forEach(function (clock) {
        var parts = clock.querySelectorAll('span');
        if (parts.length !== 2) return;
        parts[0].textContent = day.format(now);
        parts[1].textContent = time.format(now);
      });
    };
    tick();
    setInterval(tick, 20000);
  }

  var SUBMITS = 'button[type="submit"], button:not([type]), input[type="submit"]';

  // Disable after the browser has read the form: a disabled button would drop its own name and value.
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-once')) return;
    setTimeout(function () {
      if (event.defaultPrevented) return;
      form.setAttribute('aria-busy', 'true');
      form.querySelectorAll(SUBMITS).forEach(function (button) {
        if (button.disabled) return;
        button.disabled = true;
        button.setAttribute('data-once-off', '');
      });
    }, 0);
  });

  function unlock(form) {
    form.removeAttribute('aria-busy');
    form.querySelectorAll('[data-once-off]').forEach(function (button) {
      button.disabled = false;
      button.removeAttribute('data-once-off');
    });
  }

  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) return;
    if (document.body.hasAttribute('data-private')) {
      window.location.reload();
      return;
    }
    document.querySelectorAll('form[data-once]').forEach(unlock);
  });

  function syncToggle(box) {
    var target = document.querySelector(box.getAttribute('data-toggle'));
    if (!target) return;
    target.hidden = !box.checked;
    target.querySelectorAll('input, select, textarea, button').forEach(function (field) {
      field.disabled = !box.checked;
    });
  }

  document.querySelectorAll('input[data-toggle]').forEach(syncToggle);
  document.addEventListener('change', function (event) {
    var box = event.target;
    if (box instanceof HTMLInputElement && box.hasAttribute('data-toggle')) syncToggle(box);
  });

  // The payment boxes inside <fieldset data-payment data-due="<centavos>"> (payment_fieldset() in
  // app/sale-form.php): staff pick "Paid by" (paid_by: cash, gcash or both). Paid all one way, the amount is the
  // amount due and nothing is typed. Cash + GCash shows the two boxes ([data-pay-both]): there are no partial
  // payments, so they must add up to the amount due, and the line [data-pay-check] keeps count ("Cash + GCash: ₱x
  // of ₱y"); the form can't be sent until they match. GCash, or a GCash part, needs its reference ([data-pay-ref]).
  // A part that is hidden asks nothing, and what is left in it isn't saved. The server checks the same rules again
  // (check_payment() in app/payments.php).
  function checkPayment(set) {
    var cashBox = set.querySelector('[name="cash"]');
    var gcashBox = set.querySelector('[name="gcash"]');
    var ref = set.querySelector('[name="gcash_ref"]');
    if (!cashBox || !gcashBox || !ref) return;
    var picked = set.querySelector('[name="paid_by"]:checked');
    var by = picked ? picked.value : '';
    var split = by === 'both';
    set.querySelector('[data-pay-both]').hidden = !split;
    set.querySelector('[data-pay-ref]').hidden = by !== 'gcash' && !split;

    var due = parseInt(set.getAttribute('data-due'), 10) || 0;
    set.querySelector('[name="due"]').value = String(due); // the server holds a Cash or GCash pick to the amount shown
    var cash = centavos(cashBox.value);
    var gcash = centavos(gcashBox.value);
    var sum = (cash || 0) + (gcash || 0);
    var exact = cash !== null && gcash !== null && sum === due;
    var line = set.querySelector('[data-pay-check]');
    line.textContent = 'Cash + GCash: ' + peso(sum) + ' of ' + peso(due);
    line.classList.toggle('is-exact', exact && due > 0);
    cashBox.setCustomValidity(!split ? '' : cash === null ? 'Enter the cash amount in pesos, like 150 or 150.50.'
      : exact || gcash === null ? '' : 'Cash plus GCash must equal ' + peso(due) + '.');
    gcashBox.setCustomValidity(split && gcash === null ? 'Enter the GCash amount in pesos, like 150 or 150.50.' : '');
    ref.required = by === 'gcash' || (split && gcash !== null && gcash > 0);
    ref.setCustomValidity(ref.required && ref.value.trim() === '' ? 'Enter the GCash reference number.' : '');
  }

  document.querySelectorAll('fieldset[data-payment]').forEach(function (set) {
    checkPayment(set);
    set.addEventListener('input', function () { checkPayment(set); });
    set.addEventListener('change', function () { checkPayment(set); }); // a pick, in a browser that sends no input for it
    // A page script may change the amount due as the order changes (order-form.js does).
    new MutationObserver(function () { checkPayment(set); }).observe(set, { attributes: true, attributeFilter: ['data-due'] });
  });

  // A typed order code in its stored form ("29-07"), or null, like normalize_order_code() in app/orders.php:
  // with a space or a dash the day and the number are as typed ("29 7"); without one the first two digits are
  // the day ("2907").
  function orderCode(text) {
    var typed = String(text).trim();
    var m = /^([0-9]{1,2})[\s\p{Z}\p{Pd}]+([0-9]{1,3})$/u.exec(typed) || /^([0-9]{2})([0-9]{1,3})$/.exec(typed);
    if (!m) return null;
    var day = parseInt(m[1], 10);
    var number = parseInt(m[2], 10);
    if (day < 1 || day > 31 || number < 1) return null;
    return String(day).padStart(2, '0') + '-' + String(number).padStart(2, '0');
  }

  // The basket code on the release page (<input data-order-code="29-07">, its line #<id>-hint): staff types the
  // code from the basket slip, and the line says as soon as it is this order's. Another order's code is pointed
  // out once staff leave the box (a code typed halfway can read as another order's: "291" is 29-01), and from then
  // on as they fix it. The form can't be sent with it. release_order() in app/status.php checks again.
  document.querySelectorAll('input[data-order-code]').forEach(function (box) {
    var want = box.getAttribute('data-order-code');
    var line = document.getElementById(box.id + '-hint');
    var hint = line.textContent;
    var told = false; // the line is pointing out a problem

    function check(leaving) {
      var typed = box.value.trim();
      var code = orderCode(typed);
      var problem = typed === '' || code === want ? ''
        : code === null ? 'Type the code on the basket slip, like 2907 or 29-07.'
        : 'You typed ' + code + ', but this order is ' + want + '. Check the code on the basket slip.';
      box.setCustomValidity(problem);
      // The server's message under the box (#<id>-error) says it until staff change the code.
      if (document.getElementById(box.id + '-error')) return;
      told = problem !== '' && (told || leaving);
      line.setAttribute('data-state', code === want ? 'found' : told ? 'error' : '');
      line.textContent = code === want ? 'Matches order ' + want + '.' : told ? problem : hint;
      if (told) box.setAttribute('aria-invalid', 'true');
      else box.removeAttribute('aria-invalid');
    }

    check(false);
    box.addEventListener('input', function () {
      var said = document.getElementById(box.id + '-error');
      if (said) {
        said.remove();
        box.setAttribute('aria-describedby', line.id);
        told = true; // it was already pointed out, so keep saying it until it's fixed
      }
      check(false);
    });
    box.addEventListener('change', function () { check(true); });
  });

  // An action that can't be undone (<form data-confirm="dialog-id">) asks first in its dialog, and is sent, with the
  // button that was pressed, only on the dialog's "go" answer. Without a dialog element it is sent as it is.
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;
    if (form.hasAttribute('data-confirmed')) {
      form.removeAttribute('data-confirmed');
      return;
    }
    var dialog = document.getElementById(form.getAttribute('data-confirm'));
    if (!dialog || typeof dialog.showModal !== 'function') return;
    event.preventDefault();
    var pressed = event.submitter || null;
    dialog.returnValue = '';
    dialog.addEventListener('close', function () {
      if (dialog.returnValue !== 'go') {
        if (pressed) pressed.focus();
        return;
      }
      form.setAttribute('data-confirmed', '');
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit(pressed);
        return;
      }
      if (pressed && pressed.name) { // an older browser: keep the pressed button's value, which submit() drops
        var keep = document.createElement('input');
        keep.type = 'hidden';
        keep.name = pressed.name;
        keep.value = pressed.value;
        form.appendChild(keep);
      }
      form.submit();
    }, { once: true });
    dialog.showModal();
  });

  // A search box (Orders, Order history, Customers) emptied while the page shows what it found goes back to the whole
  // list, as "Show all" does (since 2026-12-10): the form is sent again without it, so Order history keeps its
  // day. It waits a moment, so someone clearing the box to type another name can carry on, and on the page that opens
  // the box has the focus again. The box came with the search in it (defaultValue); on a page with none, it waits for
  // Enter as before.
  var SEARCH_FOCUS = 'laundry-search-focus';
  try {
    if (sessionStorage.getItem(SEARCH_FOCUS) !== null) {
      sessionStorage.removeItem(SEARCH_FOCUS);
      var searchAgain = document.querySelector('form.search input[type="search"]');
      if (searchAgain) searchAgain.focus();
    }
  } catch (error) { /* storage turned off: the box just isn't focused */ }

  document.querySelectorAll('form.search input[type="search"]').forEach(function (box) {
    if (box.defaultValue.trim() === '') return;
    var wait = null;
    box.addEventListener('input', function () {
      clearTimeout(wait);
      if (box.value.trim() !== '') return;
      wait = setTimeout(function () {
        var params = new URLSearchParams();
        Array.prototype.forEach.call(box.form.elements, function (field) {
          if (field !== box && field.name && !field.disabled && field.value.trim() !== '') params.append(field.name, field.value.trim());
        });
        try { sessionStorage.setItem(SEARCH_FOCUS, '1'); } catch (error) { /* see above */ }
        location.assign(box.form.action + (params.toString() === '' ? '' : '?' + params.toString()));
      }, 400);
    });
  });

  // The owner's weekly chart (app/chart.php): a tap on a day's column keeps its amount shown, as the pointer over
  // it does on a laptop; a tap on another day moves it there, and a second tap on the same day hides it. Days
  // still to come have no amount, so a tap there does nothing.
  document.querySelectorAll('svg.chart').forEach(function (chart) {
    chart.addEventListener('click', function (event) {
      var col = event.target instanceof Element ? event.target.closest('.chart-col') : null;
      if (!col || !col.querySelector('.tip')) return;
      var picked = col.classList.contains('is-picked');
      chart.querySelectorAll('.chart-col.is-picked').forEach(function (other) { other.classList.remove('is-picked'); });
      if (!picked) col.classList.add('is-picked');
    });
  });

  function closeMenus(except) {
    document.querySelectorAll('details.menu[open]').forEach(function (menu) {
      if (menu !== except) menu.open = false;
    });
  }

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    var open = document.querySelector('details.menu[open]');
    if (!open) return;
    open.open = false;
    open.querySelector('summary').focus();
  });
  document.addEventListener('click', function (event) {
    closeMenus(event.target instanceof Element ? event.target.closest('details.menu') : null);
  });
})();
