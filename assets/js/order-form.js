// SECTION III SHOWCASE, browser half of Order Entry (staff/order-new.php).
// Everything here only helps the staff member at the counter; the server checks and prices it all again.
//  1. When the contact number reaches 11 digits, ask api/customer-lookup.php whose number it is, and say so
//     under the box: a returning customer's name and account number, or "New customer — enter their name."
//  2. Count each line with its − and + buttons, and show the line amounts and the order total, which the Save
//     button repeats ([data-total-copy]: "Save order · ₱400.00"), so the amount is in view as staff save. Own
//     supplies (Own detergent, Own fabcon) take money off a load, so they count at most the order's loads.
//  3. Hand the total to the payment boxes (data-due), where app.js checks that cash + GCash equals it. On Correct
//     or void, hand them the difference from what was paid instead, and say what it means (settle()).
//  4. Say when the total is held in view above the tab bar (data-pinned), for its hairline.
//  5. Ask before leaving with an unsaved order (the leave dialog, or the browser's own question).
// Sending the form only once is data-once in app.js. The self-service sale (staff/selfservice-new.php), Edit or
// cancel (staff/order-edit.php) and Correct or void (staff/correct.php) use steps 2 to 5; they have no customer to
// look up. On the last two each line starts at the count the sale has (data-was), and only a changed count is
// unsaved.
(function () {
  'use strict';

  var form = document.querySelector('form.order-form');
  if (!form || !window.Laundry) return;
  var peso = window.Laundry.peso;

  // ---------------------------------------------------------------- Step 1. The live customer lookup

  function lookUpCustomers(contact) {
    var line = form.querySelector('#contact_no-hint');
    var nameField = form.querySelector('#name-field');
    var nameBox = form.querySelector('#customer_name');
    var startText = line.textContent;
    var asked = null;   // the digits last looked up
    var request = null; // the lookup on its way, so a newer number can cancel it

    // Writes the answer under the box. state: '' (waiting for 11 digits), 'busy', 'found', 'new' or 'error'.
    function say(state, text, more) {
      line.setAttribute('data-state', state);
      line.textContent = text;
      if (more) {
        var extra = document.createElement('span');
        extra.className = 'lookup-more';
        extra.textContent = more;
        line.appendChild(extra);
      }
    }

    // The name box is for a new customer only: a returning one already has their name on the account.
    // Hidden, it is also disabled, so it is neither sent nor checked.
    function nameBoxFor(state) {
      var show = state === 'new' || state === 'error';
      nameField.hidden = !show;
      nameBox.disabled = !show;
      nameBox.required = state === 'new';
    }

    function lookUp() {
      var digits = contact.value.replace(/\D/g, '');
      if (digits === asked) return;
      asked = digits;
      if (request) request.abort();
      request = null;

      if (digits.length < 11) {
        say('', startText);
        nameBoxFor('');
        return;
      }

      // Leaves the name box as it is while asking, so a quick answer doesn't make the form jump twice.
      say('busy', 'Checking the number…');
      request = new AbortController();
      fetch(form.dataset.lookupUrl + '?contact=' + digits, { credentials: 'same-origin', signal: request.signal })
        .then(function (response) {
          return response.json().then(function (body) { return { ok: response.ok, body: body }; });
        })
        .then(function (answer) {
          request = null;
          if (answer.ok && answer.body.found) {
            var open = answer.body.open_orders;
            say('found', 'Returning customer: ' + answer.body.name + ' · account ' + answer.body.account_no,
              open === 1 ? '1 order not yet claimed.' : open > 1 ? open + ' orders not yet claimed.' : '');
            nameBoxFor('found');
          } else if (answer.ok) {
            say('new', 'New customer — enter their name.');
            nameBoxFor('new');
          } else {
            say('error', answer.body.error || 'Enter an 11-digit mobile number starting with 09.');
            nameBoxFor('error');
          }
        })
        .catch(function (error) {
          if (error && error.name === 'AbortError') return;
          request = null;
          asked = null; // typing again asks again
          say('error', "Couldn't check the number. If they're new, enter their name.");
          nameBoxFor('error');
        });
    }

    contact.addEventListener('input', lookUp);
    lookUp(); // a form that came back refused already has the number in it
  }

  var contact = form.querySelector('#contact_no');
  if (contact && form.dataset.lookupUrl) lookUpCustomers(contact);

  // ---------------------------------------------------------------- Step 2. Counting the lines

  var boxes = Array.prototype.slice.call(form.querySelectorAll('input[data-price]'));
  var totalOut = form.querySelector('[data-total]');
  var totalCopies = form.querySelectorAll('[data-total-copy]');
  var payment = form.querySelector('fieldset[data-payment]');
  // Correct or void: what the customer has paid so far (centavos), and the line that says what a change means.
  var netPaid = form.hasAttribute('data-net-paid') ? parseInt(form.getAttribute('data-net-paid'), 10) : null;
  var differenceLine = form.querySelector('[data-difference]');

  // A box's count, 0 to 99. Anything else counts as 0 here; the browser and the server say what's wrong.
  function countOf(box) {
    var typed = box.value.trim();
    return /^\d{1,2}$/.test(typed) ? parseInt(typed, 10) : 0;
  }

  // Own supplies (data-loads-cap) take money off a load, so they never count more than the order's loads: the
  // counts of its services (data-load). When the loads drop below such a count, the count comes down with them.
  function loadsOf() {
    return boxes.reduce(function (sum, box) { return sum + (box.hasAttribute('data-load') ? countOf(box) : 0); }, 0);
  }

  function recount() {
    var total = 0;
    var loads = loadsOf();
    boxes.forEach(function (box) {
      var cap = box.hasAttribute('data-loads-cap') ? loads : 99;
      if (countOf(box) > cap) box.value = String(cap);
      var count = countOf(box);
      var price = parseInt(box.getAttribute('data-price'), 10);
      var row = box.closest('.item-row');
      total += count * price;
      row.classList.toggle('is-picked', count > 0);
      row.querySelector('[data-amount]').textContent = count === 0 || price === 0 ? '' : peso(count * price);
      row.querySelector('[data-step="-1"]').disabled = count === 0;
      row.querySelector('[data-step="1"]').disabled = count >= cap;
    });
    totalOut.textContent = peso(total);
    totalCopies.forEach(function (copy) { copy.textContent = total > 0 ? ' · ' + peso(total) : ''; });

    // Step 3. The payment boxes check cash + GCash against this total (app.js watches data-due).
    if (netPaid !== null) settle(total - netPaid);
    else if (payment) payment.setAttribute('data-due', String(total));
  }

  // Correct or void: a new total above what was paid is an added payment, with its OR number, "Paid by"; below it,
  // a refund, without one, "Refunded by". With no difference the boxes are hidden and disabled, so they are neither
  // checked nor sent.
  function settle(difference) {
    if (differenceLine) {
      differenceLine.textContent = difference > 0 ? 'The customer pays ' + peso(difference) + ' more.'
        : difference < 0 ? 'Refund ' + peso(-difference) + ' to the customer.' : 'No money changes hands.';
      differenceLine.setAttribute('data-state', difference > 0 ? 'pay' : difference < 0 ? 'refund' : '');
    }
    if (!payment) return;
    payment.hidden = difference === 0;
    payment.disabled = difference === 0;
    payment.setAttribute('data-due', String(Math.abs(difference)));
    var orField = payment.querySelector('[data-or]');
    if (orField) {
      orField.hidden = difference <= 0;
      orField.querySelectorAll('input').forEach(function (box) { box.disabled = difference <= 0; });
    }
    var legend = payment.querySelector('legend');
    if (legend) legend.textContent = difference > 0 ? 'Added payment' : 'Refund';
    var by = payment.querySelector('[data-pay-by]');
    if (by) by.textContent = difference > 0 ? 'Paid by' : 'Refunded by';
  }

  form.addEventListener('click', function (event) {
    var button = event.target instanceof Element ? event.target.closest('button[data-step]') : null;
    if (!button || button.disabled) return;
    var box = document.getElementById(button.getAttribute('aria-controls'));
    var next = countOf(box) + parseInt(button.getAttribute('data-step'), 10);
    box.value = String(Math.min(99, Math.max(0, next)));
    recount();
  });

  form.addEventListener('input', function (event) {
    if (event.target instanceof HTMLInputElement && event.target.hasAttribute('data-price')) recount();
  });

  recount(); // a refused form comes back with its counts

  // ---------------------------------------------------------------- Step 4. The total stays in view

  // The CSS holds the total just above the tab bar while the lines are counted (position: sticky), and it
  // settles in its place under the sheets once the page scrolls past it. data-pinned says which, for the CSS:
  // held, a hairline on its top edge; in its place, no ground of its own.
  var totalLine = totalOut.closest('.order-total');
  if (totalLine && 'IntersectionObserver' in window) {
    var heldAt = parseFloat(getComputedStyle(totalLine).bottom) || 0; // the tab bar's height, in px
    new IntersectionObserver(function (entries) {
      var seen = entries[0];
      // Held: cut off at the bottom of the room above the tab bar. Cut off at the top is only scrolled away.
      var held = seen.intersectionRatio < 1 && seen.boundingClientRect.bottom > seen.rootBounds.bottom;
      totalLine.setAttribute('data-pinned', String(held));
    }, { rootMargin: '0px 0px ' + -(heldAt + 1) + 'px 0px', threshold: 1 }).observe(totalLine);
  }

  // ---------------------------------------------------------------- Step 5. Not losing an unsaved order

  // While the form holds something (a number, a count, a payment, a ready time), leaving the page would lose it. A
  // tap on a link or on Sign out asks first (#leave-dialog, from leave_dialog() in app/sale-form.php); closing or
  // reloading the tab gets the browser's own question (which iPhones skip). Save order itself never asks. The day the
  // ready time starts on (Today, or Tomorrow late in the day) is the page's pick, not staff's, so an untouched form
  // leaves without asking (since 2026-12-10); a day counts once staff pick the other one.
  var leaveDialog = document.getElementById('leave-dialog');
  var sending = false; // Save was pressed: the page is leaving to save
  var leaving = false; // staff chose "Leave without saving"
  var goOn = null;     // what leaving does: open the link, or send Sign out

  function holdsEntries() {
    return Array.prototype.some.call(form.querySelectorAll('input, select, textarea'), function (field) {
      if (field.disabled || field.type === 'hidden') return false; // a closed panel isn't sent
      if (field.type === 'radio') return field.checked !== field.defaultChecked; // the day the page started on isn't an entry
      if (field.type === 'checkbox') return field.checked;
      if (field.hasAttribute('data-price')) return countOf(field) !== parseInt(field.getAttribute('data-was') || '0', 10);
      return field.value.trim() !== '';
    });
  }

  function mayLeave() {
    return sending || leaving || !holdsEntries();
  }

  form.addEventListener('submit', function (event) {
    sending = true;
    setTimeout(function () { if (event.defaultPrevented) sending = false; }, 0); // a send that was stopped
  });

  window.addEventListener('beforeunload', function (event) {
    if (mayLeave()) return;
    event.preventDefault();
    event.returnValue = ''; // older browsers ask only when this is set
  });

  if (leaveDialog && leaveDialog.showModal) {
    leaveDialog.addEventListener('close', function () {
      var then = goOn;
      goOn = null;
      if (leaveDialog.returnValue === 'leave' && then) {
        leaving = true;
        then();
      }
      leaveDialog.returnValue = '';
    });

    var ask = function (then) {
      goOn = then;
      leaveDialog.showModal(); // the first answer, Keep editing, gets the focus
    };

    document.addEventListener('click', function (event) {
      var link = event.target instanceof Element ? event.target.closest('a[href]') : null;
      if (!link || event.defaultPrevented || event.button !== 0) return;
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return; // opens in another tab
      if ((link.target && link.target !== '_self') || link.hasAttribute('download')) return;
      var here = location.href.split('#')[0];
      if (link.href.split('#')[0] === here && link.href.indexOf('#') !== -1) return; // a jump within the page
      if (mayLeave()) return;
      event.preventDefault();
      ask(function () { location.assign(link.href); });
    });

    // Sign out, or any other form on the page that isn't this one or the dialog's own. A form marked
    // data-discards (Cancel this order) drops the unsaved entries on purpose, so it goes without asking.
    document.addEventListener('submit', function (event) {
      var other = event.target;
      if (!(other instanceof HTMLFormElement) || other === form || other.method === 'dialog' || mayLeave()) return;
      if (other.hasAttribute('data-discards')) {
        leaving = true;
        return;
      }
      event.preventDefault();
      ask(function () { other.submit(); });
    });
  }
})();
