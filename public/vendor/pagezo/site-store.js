/* Pagezo storefront client (loaded by published seller sites from the platform domain).
 * Hydrates the dynamic sections BlockRenderer leaves as placeholders:
 *   [data-pz-store]    live product cards + buy modal (online checkout or WhatsApp)
 *   [data-pz-booking]  live services + availability + booking form
 *   assistant widget   floating chat when the seller enables it
 * No dependencies, no emojis; works with the site's design tokens.
 */
(function () {
    'use strict';

    var script = document.querySelector('script[src*="site-store.js"]');
    var ORIGIN = script && script.dataset.origin ? script.dataset.origin : '';
    var WA = script && script.dataset.wa ? script.dataset.wa : '';

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function money(minor) {
        var sym = window.__pzSymbol || 'N';
        return sym + (minor / 100).toFixed(2).replace(/\.00$/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }
    function post(path, body) {
        return fetch(path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(body)
        }).then(function (r) {
            return r.json().then(function (j) { return { ok: r.ok, body: j }; });
        });
    }
    function el(html) {
        var t = document.createElement('template');
        t.innerHTML = html.trim();
        return t.content.firstChild;
    }
    function modal(title, bodyHtml, onMount) {
        var wrap = el('<div class="pz-modal"><div class="pz-modal-box" role="dialog" aria-modal="true" aria-label="' + esc(title) + '">'
            + '<div class="pz-modal-head"><strong>' + esc(title) + '</strong><button type="button" class="pz-modal-x" aria-label="Close">X</button></div>'
            + '<div class="pz-modal-body"></div></div></div>');
        wrap.querySelector('.pz-modal-body').innerHTML = bodyHtml;
        wrap.querySelector('.pz-modal-x').addEventListener('click', function () { wrap.remove(); });
        wrap.addEventListener('click', function (e) { if (e.target === wrap) { wrap.remove(); } });
        document.body.appendChild(wrap);
        if (onMount) { onMount(wrap); }
        return wrap;
    }

    // ---------------- store --------------------------------------------------

    function loadStore() {
        var holder = document.querySelector('[data-pz-store]');
        if (! holder) return;
        var limit = holder.dataset.limit || '12';
        fetch('/_pz/products?limit=' + limit, { credentials: 'omit' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                var items = j.items || [];
                if (! items.length) {
                    holder.innerHTML = '<p class="pz-store-empty">The shop opens soon.</p>';
                    return;
                }
                var cards = items.map(function (p) {
                    var img = p.image ? '<img class="pb-img" src="' + esc(p.image) + '" alt="' + esc(p.name) + '" loading="lazy">' : '<div class="pb-img pz-store-ph" aria-hidden="true"></div>';
                    var opt = '';
                    if (p.options && p.options.length) {
                        opt = '<div class="pz-store-opts">' + p.options.map(function (o) {
                            return '<label class="pz-store-opt"><span>' + esc(o.name) + '</span><select data-opt="' + esc(o.name) + '">'
                                + o.choices.map(function (c) { return '<option value="' + esc(c.label) + '" data-delta="' + (c.delta_minor || 0) + '">' + esc(c.label) + (c.delta_minor ? ' (+' + money(c.delta_minor) + ')' : '') + '</option>'; }).join('')
                                + '</select></label>';
                        }).join('') + '</div>';
                    }
                    var waBtn = WA ? '<button type="button" class="pb-btn pz-btn-wa" data-wa-order="' + esc(p.id) + '">Order on WhatsApp</button>' : '';
                    var buy = p.available ? '<button type="button" class="pb-btn" data-buy="' + esc(p.id) + '">' + esc(holder.dataset.buyLabel || 'Buy now') + '</button>'
                        : '<button type="button" class="pb-btn" disabled>Sold out</button>';
                    return '<div class="pb-card pb-prod" data-product="' + esc(p.id) + '">' + img
                        + '<h3>' + esc(p.name) + '</h3><div class="pb-price" data-price-for="' + esc(p.id) + '">' + money(p.price_minor) + '</div>'
                        + opt + '<div class="pz-store-actions">' + buy + waBtn + '</div></div>';
                }).join('');
                holder.innerHTML = '<div class="pb-cards pb-cards-3 pz-store-grid">' + cards + '</div>';
                bindStore(holder);
            })
            .catch(function () { holder.innerHTML = ''; });
    }

    function productData(id) {
        return window.__pzProducts ? window.__pzProducts[id] : null;
    }

    function bindStore(holder) {
        holder.addEventListener('change', function (e) {
            var sel = e.target.closest('select[data-opt]');
            if (! sel) return;
            var card = sel.closest('[data-product]');
            var p = productData(card.getAttribute('data-product'));
            if (! p) return;
            var total = p.price_minor;
            card.querySelectorAll('select[data-opt]').forEach(function (s) {
                var ch = s.selectedOptions[0];
                if (ch && ch.dataset.delta) { total += parseInt(ch.dataset.delta, 10); }
            });
            var priceEl = card.querySelector('[data-price-for]');
            if (priceEl) { priceEl.textContent = money(total); }
        });

        holder.addEventListener('click', function (e) {
            var buy = e.target.closest('[data-buy]');
            if (buy) { return buyModal(buy.getAttribute('data-buy')); }
            var wa = e.target.closest('[data-wa-order]');
            if (wa) { return waOrder(wa.getAttribute('data-wa-order'), wa); }
        });
    }

    function chosenOptions(card) {
        var out = [];
        if (! card) return out;
        card.querySelectorAll('select[data-opt]').forEach(function (s) {
            out.push({ name: s.dataset.opt, choice: s.value, delta_minor: parseInt((s.selectedOptions[0].dataset.delta || '0'), 10) });
        });
        return out;
    }

    function buyModal(id) {
        var p = productData(id);
        if (! p) return;
        var card = document.querySelector('[data-product="' + id + '"]');
        var zones = window.__pzZones || [];
        var canPay = window.__pzCanPay;
        var liveRates = (window.__pzShipbubble || window.__pzCarriers) && ! p.digital;
        var variants = p.variants || [];

        var variantField = variants.length
            ? '<label>Choose option<select class="pz-input" name="variant">' + variants.map(function (v) {
                var d = v.price_delta_minor ? (v.price_delta_minor > 0 ? ' (+' : ' (') + money(Math.abs(v.price_delta_minor)) + ')' : '';
                return '<option value="' + esc(v.id) + '"' + (v.available ? '' : ' disabled') + '>' + esc(v.name) + d + (v.available ? '' : ' - sold out') + '</option>';
            }).join('') + '</select></label>' : '';

        var zoneField = zones.length
            ? '<label>Delivery area<select class="pz-input" name="shipping_method">' + zones.map(function (z) {
                return '<option value="zone:' + esc(z.id) + '" data-fee="' + z.fee_minor + '">' + esc(z.name) + ' - ' + money(z.fee_minor) + '</option>';
            }).join('') + '</select></label>' : '';

        var addressField = liveRates
            ? '<label>Delivery address<textarea class="pz-input" name="address" rows="2" maxlength="500" placeholder="Street, area, city, state"></textarea></label>'
            + (window.__pzCarriers ? '<div class="pz-row"><label>Country (2 letters)<input class="pz-input" name="dest_country" maxlength="2" value="' + esc(window.__pzCountry || '') + '" placeholder="US"></label><label>City<input class="pz-input" name="dest_city" maxlength="120"></label><label>Postcode<input class="pz-input" name="dest_postcode" maxlength="20"></label></div>' : '')
            + '<button type="button" class="pz-link" data-ship-quote>Check delivery options (live couriers)</button>'
            + '<div data-ship-out></div>'
            : zoneField;

        modal(p.name, '<form class="pz-checkout">'
            + '<div class="pz-reviews-box" data-reviews-for="' + esc(id) + '" hidden></div>'
            + '<label>Name<input class="pz-input" name="name" required maxlength="190"></label>'
            + '<label>Email<input class="pz-input" type="email" name="email" maxlength="190"></label>'
            + '<label>Phone (WhatsApp)<input class="pz-input" name="phone" required maxlength="40"></label>'
            + variantField
            + addressField
            + '<div class="pz-checkout-total">Total: <strong data-total>' + money(p.price_minor) + '</strong></div>'
            + '<div class="pz-checkout-msg" hidden></div>'
            + '<button class="pb-btn" type="submit">' + (canPay ? 'Pay now' : 'Place order') + '</button>'
            + '<div class="pz-checkout-alt">Or order on WhatsApp: <button type="button" class="pz-link" data-wa-order="' + esc(id) + '">WhatsApp</button></div>'
            + '</form>', function (wrap) {
            loadReviews(id, wrap.querySelector('[data-reviews-for]'));
            var form = wrap.querySelector('form');
            var totalEl = wrap.querySelector('[data-total]');
            var msg = wrap.querySelector('.pz-checkout-msg');

            function variantDelta() {
                var sel = form.querySelector('select[name="variant"]');
                if (! sel || ! sel.selectedOptions[0]) return 0;
                var v = variants.filter(function (x) { return x.id === sel.value; })[0];
                return v ? (v.price_delta_minor || 0) : 0;
            }
            function variantName() {
                var sel = form.querySelector('select[name="variant"]');
                if (! sel) return '';
                var v = variants.filter(function (x) { return x.id === sel.value; })[0];
                return v ? v.name : '';
            }
            function methodFee() {
                var sel = form.querySelector('select[name="shipping_method"]');
                if (! sel || ! sel.selectedOptions[0]) return 0;
                return parseInt(sel.selectedOptions[0].dataset.fee || '0', 10) || 0;
            }
            function recalc() {
                var card = document.querySelector('[data-product="' + id + '"]');
                var total = p.price_minor + variantDelta()
                    + chosenOptions(card).reduce(function (a, o) { return a + o.delta_minor; }, 0)
                    + methodFee();
                if (totalEl) totalEl.textContent = money(total);
            }
            form.addEventListener('change', recalc);

            var shipBtn = form.querySelector('[data-ship-quote]');
            if (shipBtn) {
                shipBtn.addEventListener('click', function () {
                    var out = form.querySelector('[data-ship-out]');
                    var fd = new FormData(form);
                    var addr = (fd.get('address') || '').trim();
                    if (! addr) { msg.hidden = false; msg.textContent = 'Type your delivery address first.'; return; }
                    msg.hidden = true;
                    shipBtn.disabled = true;
                    shipBtn.textContent = 'Checking...';
                    post('/_pz/shipping', {
                        product_id: id, name: fd.get('name') || '', email: fd.get('email') || '',
                        phone: fd.get('phone') || '', address: addr,
                        dest_country: fd.get('dest_country') || '', dest_city: fd.get('dest_city') || '', dest_postcode: fd.get('dest_postcode') || ''
                    }).then(function (r) {
                        shipBtn.disabled = false;
                        shipBtn.textContent = 'Check delivery options (live couriers)';
                        if (! r.ok) { throw new Error(r.body.message || 'Could not check delivery.'); }
                        var opts = (r.body.couriers || []).concat(r.body.zones || []);
                        if (! opts.length) { out.innerHTML = '<p class="pz-small">No delivery options found for that address. Message the shop on WhatsApp.</p>'; return; }
                        out.innerHTML = '<label>Delivery method<select class="pz-input" name="shipping_method">' + opts.map(function (o) {
                            var eta = o.eta ? ' (' + esc(String(o.eta).slice(0, 24)) + ')' : '';
                            return '<option value="' + esc(o.id) + '" data-fee="' + (o.fee_minor || 0) + '">' + esc(o.name) + ' - ' + money(o.fee_minor) + eta + '</option>';
                        }).join('') + '</select></label>';
                        recalc();
                    }).catch(function (ex) { msg.hidden = false; msg.textContent = ex.message; });
                });
            }

            form.addEventListener('submit', function (ev) {
                ev.preventDefault();
                var fd = new FormData(form);
                post('/_pz/checkout', {
                    product_id: id,
                    options: chosenOptions(card),
                    variant_id: fd.get('variant') || '',
                    shipping_method: fd.get('shipping_method') || '',
                    address: fd.get('address') || '',
                    dest_country: fd.get('dest_country') || '', dest_city: fd.get('dest_city') || '', dest_postcode: fd.get('dest_postcode') || '',
                    name: fd.get('name') || '',
                    email: fd.get('email') || '',
                    phone: fd.get('phone') || '',
                    zone_id: ''
                }).then(function (r) {
                    if (! r.ok) { throw new Error(r.body.message || 'Could not place the order.'); }
                    if (r.body.redirect) {
                        window.location.href = r.body.redirect;
                        return;
                    }
                    wrap.querySelector('.pz-modal-body').innerHTML = '<h3>Order received</h3><p>Order <strong>' + esc(r.body.number) + '</strong>. '
                        + (r.body.instructions || 'We will contact you on WhatsApp to confirm.') + '</p>'
                        + (WA ? '<a class="pb-btn" target="_blank" rel="noopener" href="https://wa.me/' + esc(WA) + '?text=' + encodeURIComponent(waText(p, chosenOptions(card), variantName(), fd.get('address') || '') + ' Order ' + r.body.number + '. My name is ' + (fd.get('name') || '') + '.')
                            + '">Send WhatsApp confirmation</a>' : '');
                }).catch(function (ex) {
                    msg.hidden = false; msg.textContent = ex.message;
                });
            });
            wrap.querySelector('[data-wa-order]').addEventListener('click', function () {
                var fd = new FormData(form);
                window.open('https://wa.me/' + WA + '?text=' + encodeURIComponent(waText(p, chosenOptions(card), variantName(), fd.get('address') || '')), '_blank', 'noopener');
            });
        });
    }

    function waText(p, opts, variantName, address) {
        var text = 'Hi! I want to order: ' + p.name
            + (variantName ? ' - ' + variantName.trim() : '') + ' (' + money(p.price_minor) + ')'
            + (opts.length ? ' - ' + opts.map(function (o) { return o.name + ': ' + o.choice; }).join(', ') : '');
        if (address) { text += '. Deliver to: ' + address; }
        return text;
    }

    function waOrder(id, btn, options) {
        var p = productData(id);
        if (! p || ! WA) return;
        var card = btn ? btn.closest('[data-product]') : document.querySelector('[data-product="' + id + '"]');
        window.open('https://wa.me/' + WA + '?text=' + encodeURIComponent(waText(p, options || chosenOptions(card), '', '')), '_blank', 'noopener');
    }

    // ---------------- donations ------------------------------------------------

    function loadDonate() {
        var holder = document.querySelector('[data-pz-donate]');
        if (! holder) return;
        fetch('/_pz/donate', { credentials: 'omit' })
            .then(function (r) { if (! r.ok) { throw new Error('off'); } return r.json(); })
            .then(function (j) {
                var sym = j.symbol || '';
                function fmt(minor) { return sym + (minor / 100).toLocaleString(undefined, {maximumFractionDigits: 2}); }
                var camps = j.campaigns || [];
                var campHtml = camps.length
                    ? '<label>I want to support<select class="pz-input" name="campaign_id"><option value="">Where it is needed most</option>' + camps.map(function (c) { return '<option value="' + esc(c.id) + '">' + esc(c.title) + '</option>'; }).join('') + '</select></label>'
                    : '';
                var progress = camps.filter(function (c) { return c.goal_minor; }).map(function (c) {
                    var pct = Math.min(100, Math.round(c.raised_minor / c.goal_minor * 100));
                    return '<div class="pz-don-camp"><strong>' + esc(c.title) + '</strong>' + (c.description ? '<p>' + esc(c.description) + '</p>' : '')
                        + '<div class="pz-don-bar"><span style="width:' + pct + '%"></span></div><div class="pz-small">' + fmt(c.raised_minor) + ' raised of ' + fmt(c.goal_minor) + ' (' + pct + '%)</div></div>';
                }).join('');
                var amounts = (j.amounts_minor || []).map(function (a, i) {
                    return '<button type="button" class="pb-btn pz-don-amt' + (i === 1 ? ' is-on' : '') + '" data-amt="' + a + '">' + fmt(a) + '</button>';
                }).join('');
                var wall = (j.wall || []).length
                    ? '<div class="pz-don-wall"><h4>Recent supporters</h4>' + j.wall.map(function (w) { return '<div>' + esc(w.name) + ' gave ' + fmt(w.amount_minor) + (w.message ? ' - "' + esc(w.message) + '"' : '') + '</div>'; }).join('') + '</div>'
                    : '';
                var canBank = !! j.bank, canOnline = !! j.online;
                if (! canBank && ! canOnline) { holder.innerHTML = '<p class="pz-store-empty">Giving online opens soon.</p>'; return; }
                var method = (canOnline && canBank)
                    ? '<label>How would you like to give?<select class="pz-input" name="method"><option value="online">Card or online payment</option><option value="bank">Bank transfer</option></select></label>'
                    : '<input type="hidden" name="method" value="' + (canOnline ? 'online' : 'bank') + '">';
                holder.innerHTML = '<div class="pb-wrap"><h2>' + esc(holder.getAttribute('data-heading') || 'Make a gift') + '</h2><p>' + esc(holder.getAttribute('data-intro') || '') + '</p>'
                    + progress
                    + '<form class="pz-checkout pz-don-form"><div class="pz-don-amts">' + amounts + '</div>'
                    + '<label>Or type an amount (' + esc(sym) + ')<input class="pz-input" name="amount" type="number" min="1" step="any" value="' + ((j.amounts_minor || [])[1] ? (j.amounts_minor[1] / 100) : '') + '"></label>'
                    + campHtml
                    + '<label>Your name<input class="pz-input" name="name" required maxlength="190"></label>'
                    + '<label>Email (for your receipt)<input class="pz-input" name="email" type="email" required maxlength="190"></label>'
                    + '<label>A message (optional)<input class="pz-input" name="message" maxlength="500"></label>'
                    + method
                    + '<label class="pz-check"><input type="checkbox" name="monthly" value="1"> Remind me to give each month</label>'
                    + '<label class="pz-check"><input type="checkbox" name="anonymous" value="1"> Keep my name off the supporters list</label>'
                    + '<p class="pz-small" data-don-msg hidden></p><button class="pb-btn" type="submit">Give now</button></form>' + wall + '</div>';

                var form = holder.querySelector('form'), msg = holder.querySelector('[data-don-msg]');
                holder.addEventListener('click', function (e) {
                    var b = e.target.closest('[data-amt]');
                    if (! b) return;
                    holder.querySelectorAll('[data-amt]').forEach(function (x) { x.classList.remove('is-on'); });
                    b.classList.add('is-on');
                    form.elements.amount.value = (parseInt(b.getAttribute('data-amt'), 10) / 100);
                });
                form.addEventListener('submit', function (ev) {
                    ev.preventDefault();
                    var fd = new FormData(form), minor = Math.round(parseFloat(fd.get('amount') || '0') * 100);
                    msg.hidden = true;
                    if (! minor || minor < (j.min_minor || 100)) { msg.hidden = false; msg.textContent = 'The smallest gift is ' + fmt(j.min_minor || 100) + '.'; return; }
                    post('/_pz/donate', {
                        amount_minor: minor, name: fd.get('name') || '', email: fd.get('email') || '', message: fd.get('message') || '',
                        campaign_id: fd.get('campaign_id') || '', method: fd.get('method') || 'online',
                        frequency: fd.get('monthly') ? 'monthly' : 'once', anonymous: fd.get('anonymous') ? true : false
                    }).then(function (r) {
                        if (! r.ok) { throw new Error(r.body.message || 'Could not start your gift.'); }
                        if (r.body.redirect) { window.location.href = r.body.redirect; return; }
                        form.innerHTML = '<h3>Thank you</h3><p>Please send your gift by bank transfer. Use the reference <strong>' + esc(r.body.reference) + '</strong>.</p><pre class="pz-small" style="white-space:pre-wrap">' + esc(r.body.instructions || '') + '</pre><p class="pz-small">We will email you once it arrives.</p>';
                    }).catch(function (ex) { msg.hidden = false; msg.textContent = ex.message; });
                });
            }).catch(function () { holder.innerHTML = ''; });
    }

    // ---------------- booking --------------------------------------------------

    function loadBooking() {
        var holder = document.querySelector('[data-pz-booking]');
        if (! holder) return;
        fetch('/_pz/services', { credentials: 'omit' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                var services = j.services || [];
                if (! services.length) {
                    holder.innerHTML = '<p class="pz-store-empty">Booking opens soon.</p>';
                    return;
                }
                var list = services.map(function (s) {
                    return '<div class="pb-card pz-service" data-service="' + esc(s.id) + '"><h3>' + esc(s.name) + '</h3>'
                        + (s.description ? '<p>' + esc(s.description) + '</p>' : '')
                        + '<div class="pz-service-meta"><span>' + s.duration_minutes + ' min</span>' + (s.price_minor > 0 ? '<strong>' + money(s.price_minor) + '</strong>' : '<strong>Free</strong>') + '</div>'
                        + '<button type="button" class="pb-btn" data-book="' + esc(s.id) + '">Book</button></div>';
                }).join('');
                holder.innerHTML = '<div class="pb-cards pb-cards-3">' + list + '</div>';
                holder.addEventListener('click', function (e) {
                    var b = e.target.closest('[data-book]');
                    if (b) { bookModal(b.getAttribute('data-book'), services.filter(function (s) { return s.id === b.getAttribute('data-book'); })[0]); }
                });
            }).catch(function () { holder.innerHTML = ''; });
    }

    function bookModal(id, service) {
        if (! service) return;
        var depositNote = service.deposit_percent > 0 && service.price_minor > 0
            ? '<p class="pz-small">A ' + service.deposit_percent + '% deposit (' + money(Math.round(service.price_minor * service.deposit_percent / 100)) + ') holds your slot.</p>' : '';

        modal('Book: ' + service.name, '<form class="pz-checkout">'
            + '<label>Your name<input class="pz-input" name="name" required maxlength="190"></label>'
            + '<label>Email<input class="pz-input" type="email" name="email" required maxlength="190"></label>'
            + '<label>Phone / WhatsApp<input class="pz-input" name="phone" maxlength="40"></label>'
            + '<label>Day<input class="pz-input" type="date" name="day" required></label>'
            + '<label>Time<select class="pz-input" name="time" required><option value="">Choose a day first</option></select></label>'
            + '<label>Notes<textarea class="pz-input" name="notes" rows="2" maxlength="500"></textarea></label>'
            + depositNote
            + '<div class="pz-checkout-msg" hidden></div>'
            + '<button class="pb-btn" type="submit">Book it</button>'
            + '</form>', function (wrap) {
            var form = wrap.querySelector('form');
            var dayInput = form.querySelector('input[name="day"]');
            var timeSel = form.querySelector('select[name="time"]');
            dayInput.min = new Date().toISOString().slice(0, 10);
            dayInput.addEventListener('change', function () {
                timeSel.innerHTML = '<option value="">Loading...</option>';
                fetch('/_pz/slots?service=' + encodeURIComponent(id) + '&day=' + encodeURIComponent(dayInput.value))
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        var slots = j.slots || [];
                        timeSel.innerHTML = slots.length
                            ? slots.map(function (t) { return '<option value="' + esc(t) + '">' + esc(t) + '</option>'; }).join('')
                            : '<option value="">No free times that day</option>';
                    });
            });
            form.addEventListener('submit', function (ev) {
                ev.preventDefault();
                var msg = wrap.querySelector('.pz-checkout-msg');
                var fd = new FormData(form);
                if (! timeSel.value) { msg.hidden = false; msg.textContent = 'Pick a free time first.'; return; }
                post('/_pz/book', {
                    service_id: id, name: fd.get('name'), email: fd.get('email'), phone: fd.get('phone'),
                    day: fd.get('day'), time: fd.get('time'), notes: fd.get('notes')
                }).then(function (r) {
                    if (! r.ok) { throw new Error(r.body.message || 'Booking failed.'); }
                    if (r.body.redirect) {
                        window.location.href = r.body.redirect;
                        return;
                    }
                    wrap.querySelector('.pz-modal-body').innerHTML = '<h3>Booked</h3><p>' + esc(service.name) + ' on ' + esc(fd.get('day')) + ' at ' + esc(fd.get('time')) + '.<br>Reference <strong>' + esc(r.body.number) + '</strong>. '
                        + (r.body.message || 'See you then.') + '</p>';
                }).catch(function (ex) {
                    msg.hidden = false; msg.textContent = ex.message;
                });
            });
        });
    }

    // ---------------- assistant widget ------------------------------------------

    function loadAssistant() {
        if (! script || script.dataset.assistant !== '1') return;
        var fab = el('<button type="button" class="pz-assist-fab" aria-label="Chat with us"><span>Chat</span></button>');
        var panel = el('<div class="pz-assist" hidden><div class="pz-assist-head"><strong>Chat with us</strong><button type="button" class="pz-modal-x" aria-label="Close">X</button></div>'
            + '<div class="pz-assist-log" aria-live="polite"></div>'
            + '<form class="pz-assist-form"><input class="pz-input" maxlength="300" placeholder="Ask anything..." aria-label="Your message"><button class="pb-btn" type="submit">Send</button></form></div>');
        document.body.appendChild(fab);
        document.body.appendChild(panel);
        fab.addEventListener('click', function () { panel.hidden = ! panel.hidden; });
        panel.querySelector('.pz-modal-x').addEventListener('click', function () { panel.hidden = true; });
        var log = panel.querySelector('.pz-assist-log');
        var form = panel.querySelector('form');
        var input = form.querySelector('input');
        var history = [];
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var text = input.value.trim();
            if (! text) return;
            input.value = '';
            log.appendChild(el('<div class="pz-bubble-me">' + esc(text) + '</div>'));
            log.scrollTop = log.scrollHeight;
            post('/_pz/assistant', { message: text, history: history.slice(-6) }).then(function (r) {
                if (! r.ok) { throw new Error(r.body.message || 'Chat is busy right now.'); }
                history.push(text);
                log.appendChild(el('<div class="pz-bubble-ai">' + esc(r.body.reply || '') + '</div>'));
                log.scrollTop = log.scrollHeight;
            }).catch(function (ex) {
                log.appendChild(el('<div class="pz-bubble-ai">' + esc(ex.message) + '</div>'));
            });
        });
    }

    function loadReviews(id, box) {
        if (! box) return;
        fetch('/_pz/reviews?product=' + encodeURIComponent(id), { credentials: 'omit' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                var items = j.items || [];
                if (! items.length) { box.hidden = true; return; }
                var stars = function (n) { return new Array(n + 1).join('*'); };
                box.hidden = false;
                box.innerHTML = '<strong class="pz-small">What buyers say</strong>' + items.slice(0, 3).map(function (rv) {
                    return '<div class="pz-review"><span class="pz-stars">' + esc(stars(rv.rating)) + '</span> ' + esc(rv.body) + ' <span class="pz-small">- ' + esc(rv.author_name) + '</span></div>';
                }).join('');
            }).catch(function () { box.hidden = true; });
    }

    // ---------------- contact form + newsletter ----------------------------------

    function loadContact() {
        var holder = document.querySelector('[data-pz-contact]');
        if (! holder) return;
        var sub = holder.dataset.showSubscribe === '1';
        holder.innerHTML = '<form class="pz-checkout pz-contact-form">'
            + '<label>Your name<input class="pz-input" name="name" required maxlength="190"></label>'
            + '<label>Email<input class="pz-input" type="email" name="email" required maxlength="190"></label>'
            + '<label>Subject<input class="pz-input" name="subject" required maxlength="190"></label>'
            + '<label>Message<textarea class="pz-input" name="body" rows="4" maxlength="3000" required></textarea></label>'
            + (sub ? '<label class="pz-small"><input type="checkbox" name="subscribe" value="1"> Also add me to the mailing list</label>' : '')
            + '<div class="pz-checkout-msg" hidden></div>'
            + '<button class="pb-btn" type="submit">Send message</button>'
            + '</form>';
        var form = holder.querySelector('form');
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var msg = holder.querySelector('.pz-checkout-msg');
            var fd = new FormData(form);
            post('/_pz/contact', {
                name: fd.get('name') || '', email: fd.get('email') || '', phone: fd.get('phone') || '',
                subject: fd.get('subject') || '', body: fd.get('body') || '', subscribe: fd.get('subscribe') === '1'
            }).then(function (r) {
                if (! r.ok) { throw new Error(r.body.message || 'Could not send.'); }
                form.innerHTML = '<p>' + esc(r.body.message || 'Message sent.') + '</p>';
            }).catch(function (ex) { msg.hidden = false; msg.textContent = ex.message; });
        });
    }

    function loadSubscribe() {
        var holder = document.querySelector('[data-pz-subscribe]');
        if (! holder) return;
        holder.innerHTML = '<form class="pz-checkout pz-subscribe-form" style="display:flex;gap:8px;max-width:420px;margin:0 auto">'
            + '<input class="pz-input" type="email" name="email" required maxlength="190" placeholder="Your email" style="margin-top:0">'
            + '<button class="pb-btn" type="submit">Join</button></form>'
            + '<p class="pz-subscribe-msg pz-small" style="text-align:center"></p>';
        var form = holder.querySelector('form');
        var msg = holder.querySelector('.pz-subscribe-msg');
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            post('/_pz/subscribe', { email: form.querySelector('input[name="email"]').value })
                .then(function (r) { if (! r.ok) { throw new Error(r.body.message || 'Could not subscribe.'); } msg.textContent = r.body.message || 'You are on the list.'; form.hidden = true; })
                .catch(function (ex) { msg.textContent = ex.message; });
        });
    }

    // ---------------- boot --------------------------------------------------------

    document.addEventListener('DOMContentLoaded', function () {
        fetch('/_pz/bootstrap', { credentials: 'omit' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                window.__pzProducts = {};
                (j.products || []).forEach(function (p) { window.__pzProducts[p.id] = p; });
                window.__pzZones = j.zones || [];
                window.__pzCanPay = !! j.can_pay;
                window.__pzShipbubble = !! j.shipbubble;
                window.__pzCarriers = !! j.carriers;
                window.__pzCountry = j.default_country || '';
                window.__pzSymbol = j.symbol || 'N';
            }).catch(function () { window.__pzProducts = {}; window.__pzZones = []; window.__pzSymbol = 'N'; })
            .then(function () {
                loadStore();
                loadBooking();
                loadDonate();
                loadAssistant();
                loadContact();
                loadSubscribe();
            });
    });
})();
