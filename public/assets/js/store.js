/**
 * Bbylaa Store — perilaku klien (vanilla, tanpa framework).
 *
 * Sengaja tanpa Alpine/Vue: CSP produksi melarang 'unsafe-eval', dan framework
 * berbasis ekspresi string akan mati total di bawah kebijakan itu. Semua angka
 * yang tampil berasal dari respons server, bukan tebakan browser.
 */
(function () {
    'use strict';

    var CSRF = (document.querySelector('meta[name="csrf-token"]') || { getAttribute: function () { return ''; } })
        .getAttribute('content') || '';

    function rupiah(n) {
        return 'Rp ' + (Number(n) || 0).toLocaleString('id-ID');
    }
    window.rupiah = rupiah;

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text != null) node.textContent = text;
        return node;
    }

    function icon(name, className) {
        var i = document.createElement('i');
        i.setAttribute('data-lucide', name);
        if (className) i.className = className;
        return i;
    }

    function refreshIcons() {
        if (window.lucide) window.lucide.createIcons();
    }

    function toast(message, isError) {
        var t = document.getElementById('toast');
        if (!t) return;
        t.textContent = message;
        t.classList.remove('hidden');
        t.classList.toggle('bg-rose-600', !!isError);
        t.classList.toggle('text-white', !!isError);
        clearTimeout(t._timer);
        t._timer = setTimeout(function () { t.classList.add('hidden'); }, 3200);
    }
    window.bbyToast = toast;

    // ------------------------------------------------------------- tema 🌙/☀️
    (function initTheme() {
        var btn = document.querySelector('[data-theme-toggle]');
        if (!btn) return;
        var icon = btn.querySelector('[data-theme-icon]');

        function paint() {
            var dark = document.documentElement.dataset.theme === 'dark';
            if (icon) icon.textContent = dark ? '☀️' : '🌙';
            btn.setAttribute('aria-label', dark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap');
            btn.setAttribute('title', dark ? 'Mode terang' : 'Mode gelap');
        }

        btn.addEventListener('click', function () {
            var next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.theme = next;
            document.documentElement.classList.toggle('dark', next === 'dark');
            try { localStorage.setItem('bbylaa_theme', next); } catch (e) {}
            paint();
        });
        paint();
    })();

    function post(url, data) {
        var body = new FormData();
        Object.keys(data || {}).forEach(function (k) {
            if (data[k] !== undefined && data[k] !== null) body.append(k, data[k]);
        });
        body.append('_token', CSRF);

        return fetch(url, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: body,
            credentials: 'same-origin'
        }).then(function (r) {
            return r.json().catch(function () {
                return { ok: false, error: 'Server mengirim respons tidak valid.' };
            });
        });
    }
    window.bbyPost = post;

    // -------------------------------------------------------------- keranjang
    var cart = {
        lines: [],
        count: 0,
        total: 0,
        busy: false,
        lastFocus: null
    };
    window.bbyCart = cart;

    function paintCounters() {
        document.querySelectorAll('[data-cart-count]').forEach(function (n) {
            n.textContent = cart.count;
        });
        document.querySelectorAll('[data-cart-badge]').forEach(function (n) {
            n.textContent = cart.count;
            n.classList.toggle('hidden', cart.count === 0);
        });
        document.querySelectorAll('[data-cart-total]').forEach(function (n) {
            n.textContent = rupiah(cart.total);
        });
        document.querySelectorAll('[data-cart-checkout]').forEach(function (btn) {
            btn.disabled = cart.lines.length === 0 || cart.busy;
        });
        paintGameField();
    }

    function paintLines() {
        var list = document.querySelector('[data-cart-lines]');
        var empty = document.querySelector('[data-cart-empty]');
        if (!list) return;

        list.textContent = '';
        if (empty) empty.classList.toggle('hidden', cart.lines.length > 0);

        cart.lines.forEach(function (line) {
            var li = el('li', 'flex items-center justify-between gap-3 rounded-2xl p-3');
            li.style.border = '2px solid var(--line-soft)';

            var left = el('div', 'flex min-w-0 items-center gap-2.5');
            var badge = el('span', 'tile w-9 h-9 shrink-0 grid place-items-center text-[10px] tile-' + (line.category_id || 'design'), line.icon || '');
            var mid = el('div', 'min-w-0');
            mid.appendChild(el('p', 'truncate text-xs font-bold', line.name));
            mid.appendChild(el('p', 'accent truncate text-[10px] font-bold', line.variant_label));
            mid.appendChild(el('p', 'mt-0.5 text-[11px] font-black', rupiah(line.subtotal)));
            left.appendChild(badge);
            left.appendChild(mid);

            var right = el('div', 'flex shrink-0 items-center gap-1.5');
            var qtyWrap = el('div', 'flex items-center overflow-hidden rounded-full');
            qtyWrap.style.border = '2px solid var(--line-soft)';

            var minus = el('button', 'px-2 py-1 accent font-bold', '−');
            minus.type = 'button';
            minus.setAttribute('aria-label', 'Kurangi jumlah ' + line.name);
            minus.addEventListener('click', function () { stepLine(line.variant_id, -1); });

            var qty = el('span', 'min-w-[24px] px-1 text-center text-xs font-bold', String(line.qty));

            var plus = el('button', 'px-2 py-1 accent font-bold', '+');
            plus.type = 'button';
            plus.setAttribute('aria-label', 'Tambah jumlah ' + line.name);
            plus.addEventListener('click', function () { stepLine(line.variant_id, 1); });

            qtyWrap.appendChild(minus);
            qtyWrap.appendChild(qty);
            qtyWrap.appendChild(plus);

            var edit = el('button', 'btn btn-icon !w-8 !h-8 !min-h-0');
            edit.type = 'button';
            edit.setAttribute('aria-label', 'Edit data ' + line.name);
            edit.appendChild(icon('pencil', 'h-3.5 w-3.5'));
            edit.addEventListener('click', function () { openLineForm(line); });
            right.appendChild(edit);

            var del = el('button', 'btn btn-icon !w-8 !h-8 !min-h-0 accent');
            del.type = 'button';
            del.setAttribute('aria-label', 'Hapus ' + line.name + ' dari keranjang');
            del.appendChild(icon('trash-2', 'h-3.5 w-3.5'));
            del.addEventListener('click', function () { removeLine(line.variant_id); });

            right.appendChild(qtyWrap);
            right.appendChild(del);

            li.appendChild(left);
            li.appendChild(right);
            list.appendChild(li);
        });

        refreshIcons();
        paintCounters();
    }

    function apply(payload) {
        if (!payload || payload.ok !== true) return;
        if (Array.isArray(payload.lines)) {
            cart.lines = payload.lines;
        }
        cart.count = Number(payload.count) || 0;
        cart.total = Number(payload.total) || 0;
        paintLines();
    }

    function fetchState() {
        return fetch('/keranjang?json=1', {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(function (r) { return r.json(); }).then(function (d) {
            apply({ ok: true, lines: d.lines, count: d.count, total: d.total });
        }).catch(function () {});
    }

    function addToCart(variantId, name, qty) {
        if (cart.busy) return Promise.resolve();
        cart.busy = true;
        paintCounters();
        return post('/api/cart/add', { variant_id: variantId, qty: qty || 1 }).then(function (res) {
            cart.busy = false;
            if (!res.ok) {
                toast(res.error || 'Gagal menambah ke keranjang.', true);
                paintCounters();
                return;
            }
            toast(name ? ('“' + name + '” masuk keranjang') : 'Masuk keranjang');
            openDrawer();
            return fetchState().then(function () { paintCounters(); });
        }).catch(function () {
            cart.busy = false;
            paintCounters();
            toast('Koneksi gagal. Coba lagi.', true);
        });
    }
    window.addToCart = addToCart;

    function stepLine(variantId, delta) {
        var line = cart.lines.filter(function (l) { return l.variant_id === variantId; })[0];
        if (!line) return;
        var next = line.qty + delta;
        if (next <= 0) { removeLine(variantId); return; }
        post('/api/cart/set', { variant_id: variantId, qty: next }).then(function (res) {
            if (!res.ok) { toast(res.error || 'Gagal mengubah jumlah.', true); return; }
            fetchState();
        });
    }

    function removeLine(variantId) {
        post('/api/cart/remove', { variant_id: variantId }).then(function (res) {
            if (!res.ok) { toast(res.error || 'Gagal menghapus item.', true); return; }
            apply(res);
            fetchState();
        });
    }

    // ------------------------------------------------------------------ drawer
    function drawer() {
        return document.getElementById('cart-drawer');
    }

    function openDrawer() {
        var d = drawer();
        if (!d) return;
        cart.lastFocus = document.activeElement;
        d.classList.remove('hidden');
        d.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        var first = d.querySelector('input, button:not([data-cart-close])');
        if (first) first.focus({ preventScroll: true });
        refreshIcons();
    }

    function closeDrawer() {
        var d = drawer();
        if (!d) return;
        d.classList.add('hidden');
        d.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        if (cart.lastFocus && cart.lastFocus.focus) cart.lastFocus.focus({ preventScroll: true });
    }

    // -------------------------------------------------------- checkout pop-up
    var checkoutState = { mode: 'cart', variantId: 0 };

    function modal() { return document.getElementById('checkout-modal'); }

    function openCheckoutModal(mode, payload) {
        var m = modal();
        if (!m) return;
        checkoutState.mode = mode;
        checkoutState.variantId = payload.variantId || 0;
        var submitLabel = m.querySelector('[data-cm-submit-label]');
        if (submitLabel) submitLabel.textContent = mode === 'line' ? 'Simpan data produk' : 'Checkout via WhatsApp';

        var form = document.getElementById('checkout-modal-form');
        var main = m.querySelector('[data-cm-main]');
        var success = m.querySelector('[data-cm-success]');
        if (form) form.reset();
        if (main) main.classList.remove('hidden');
        if (success) success.classList.add('hidden');

        m.querySelectorAll('[data-cm-error]').forEach(function (slot) {
            slot.classList.add('hidden'); slot.textContent = '';
        });
        var variantInput = m.querySelector('[data-cm-variant-id]');
        if (variantInput) variantInput.value = String(checkoutState.variantId);
        ['name','phone','game_id','payment','note'].forEach(function (key) {
            var field = form && form.elements ? form.elements[key] : null;
            if (!field || !payload.form) return;
            if (field.length && !field.value) {
                var radios = Array.prototype.slice.call(field);
                radios.forEach(function (r) { r.checked = r.value === payload.form[key]; });
            } else {
                field.value = payload.form[key] || '';
            }
        });
        m.querySelectorAll('[data-pay-label]').forEach(function (lab) {
            var checked = !!lab.querySelector('input:checked');
            lab.classList.toggle('pay-active', checked);
            lab.setAttribute('aria-checked', checked ? 'true' : 'false');
        });

        var set = function (sel, value) {
            var node = m.querySelector(sel);
            if (node) node.textContent = value;
        };
        set('[data-cm-product]', payload.name || 'Produk');
        set('[data-cm-variant]', payload.variantLabel || '—');
        set('[data-cm-total-label]', payload.joki ? 'Estimasi Biaya' : 'Total Pembayaran');
        set('[data-cm-total]', payload.priceText || rupiah(0));

        var joki = m.querySelector('[data-cm-joki]');
        if (joki) joki.classList.toggle('hidden', !payload.joki);

        var lines = m.querySelector('[data-cm-lines]');
        if (lines) {
            lines.textContent = '';
            if (mode === 'cart' && payload.lines && payload.lines.length > 1) {
                (payload.lines || []).forEach(function (l) {
                    var li = el('li', 'flex items-center justify-between gap-2', '');
                    li.appendChild(el('span', 'min-w-0 truncate', l.qty + '× ' + l.name + ' — ' + l.variant_label));
                    li.appendChild(el('span', 'shrink-0 font-black', rupiah(l.subtotal)));
                    lines.appendChild(li);
                });
                lines.classList.remove('hidden');
            } else {
                lines.classList.add('hidden');
            }
        }

        var gameField = m.querySelector('[data-cm-game-field]');
        var gameLabel = m.querySelector('[data-cm-game-label]');
        var gameInput = m.querySelector('[data-cm-game-input]');
        var needsGame = !!payload.game;
        if (gameField) gameField.classList.toggle('hidden', !needsGame);
        if (gameLabel) gameLabel.innerHTML = '';
        if (gameLabel) {
            gameLabel.appendChild(document.createTextNode((payload.gameLabel || 'ID Game / Username') + ' '));
            var star = el('span', 'text-rose-400', '*');
            gameLabel.appendChild(star);
        }
        if (gameInput) gameInput.placeholder = payload.gamePlaceholder || 'Contoh: username';

        var note = m.querySelector('[data-cm-note]');
        if (note) note.placeholder = payload.notePlaceholder || 'Contoh: email invite pribadi / catatan khusus';

        m.classList.remove('hidden');
        m.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        var first = document.getElementById('cm-name');
        if (first) first.focus({ preventScroll: true });
        refreshIcons();
    }

    function closeCheckoutModal() {
        var m = modal();
        if (!m) return;
        m.classList.add('hidden');
        m.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    function showCheckoutSuccess(res) {
        var m = modal();
        if (!m) return;
        var main = m.querySelector('[data-cm-main]');
        var success = m.querySelector('[data-cm-success]');
        if (main) main.classList.add('hidden');
        if (success) success.classList.remove('hidden');
        var code = m.querySelector('[data-cm-code]');
        if (code) code.textContent = res.code || '—';
        var wa = m.querySelector('[data-cm-wa]');
        if (wa && res.wa) wa.href = res.wa;
        var detail = m.querySelector('[data-cm-detail]');
        if (detail && res.redirect) detail.href = res.redirect;
        if (res.wa) window.open(res.wa, '_blank', 'noopener');
    }

    /** Buka modal checkout untuk mengedit data satu baris keranjang. */
    function openLineForm(line) {
        var p = productById(line.product_id);
        openCheckoutModal('line', {
            variantId: line.variant_id,
            name: line.name + ' — ' + line.variant_label,
            variantLabel: line.qty + '×',
            priceText: rupiah(line.subtotal),
            form: line.form || {},
            game: line.category_id === 'game',
            gameLabel: line.product_id === 201 ? 'Username Roblox' : (line.product_id === 202 ? 'Tulis Growid & World Name' : 'ID Game / Username'),
            gamePlaceholder: line.product_id === 201 ? 'Contoh: Username @bbylawstore' : (line.product_id === 202 ? 'Contoh: Growid  : bbylastore, World : bbylaworld' : 'Contoh: username')
        });
    }

    function productById(id) {
        return (cart.lines || []).filter(function (l) { return Number(l.product_id) === Number(id); })[0] || null;
    }

    // -------------------------------------------------------- detail pop-up
    var pdLastFocus = null;

    function pdFocusables(root) {
        return Array.prototype.slice.call(root.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter(function (el) { return el.offsetParent !== null && el.tabIndex !== -1; });
    }

    function productModal() { return document.getElementById('product-modal'); }

    function openProductModal(id) {
        var m = productModal();
        if (!m) { window.location.href = '/produk?id=' + encodeURIComponent(id); return; }
        var body = m.querySelector('[data-pd-body]');
        if (body) body.innerHTML = '<p class="muted text-xs">Memuat detail…</p>';
        m.classList.remove('hidden');
        m.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        pdLastFocus = document.activeElement;

        // Dialog aksesibel: fokus masuk, Tab terperangkap, Escape menutup.
        m.onkeydown = function (ev) {
            if (ev.key === 'Escape') { ev.preventDefault(); closeProductModal(); return; }
            if (ev.key !== 'Tab') return;
            var f = pdFocusables(m);
            if (!f.length) return;
            var first = f[0], last = f[f.length - 1];
            if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
            else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
        };

        m.querySelectorAll('[data-pd-close]').forEach(function (b) {
            b.onclick = function (ev) { ev.preventDefault(); closeProductModal(); };
        });
        refreshIcons();
        var closeBtn = m.querySelector('button[data-pd-close]');
        if (closeBtn) closeBtn.focus();
        fetch('/produk?id=' + encodeURIComponent(id) + '&fragment=1', { credentials:'same-origin' })
            .then(function (r) { return r.text(); })
            .then(function (html) {
                if (body) {
                    body.innerHTML = html;
                    var sel = body.querySelector('[data-detail-form] select');
                    var price = body.querySelector('[data-detail-price]');
                    if (sel && price) {
                        sel.addEventListener('change', function () {
                            var opt = sel.options[sel.selectedIndex];
                            price.textContent = opt.getAttribute('data-price') || '';
                        });
                    }
                    var form = body.querySelector('[data-detail-form]');
                    if (form) {
                        form.addEventListener('submit', function (ev) {
                            if (!window.addToCart) return;
                            ev.preventDefault();
                            window.addToCart(Number(sel.value), '').then(function () {
                                closeProductModal();
                            });
                        });
                    }
                }
                refreshIcons();
            })
            .catch(function () { if (body) body.innerHTML = '<p class="accent text-sm font-bold">Gagal memuat detail.</p>'; });
    }

    function closeProductModal() {
        var m = productModal();
        if (!m) return;
        m.classList.add('hidden');
        m.setAttribute('aria-hidden', 'true');
        m.onkeydown = null;
        document.body.style.overflow = '';
        // Kembalikan fokus ke elemen pemicu (pola dialog ARIA).
        if (pdLastFocus && pdLastFocus.focus) pdLastFocus.focus();
        pdLastFocus = null;
    }

    function initCheckoutModal() {
        var m = modal();
        if (!m) return;
        m.querySelectorAll('[data-cm-close]').forEach(function (b) {
            b.addEventListener('click', function (ev) { ev.preventDefault(); closeCheckoutModal(); });
        });
        var form = document.getElementById('checkout-modal-form');
        if (!form) return;
        form.querySelectorAll('input[name="payment"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                m.querySelectorAll('[data-pay-label]').forEach(function (lab) {
                    var checked = !!lab.querySelector('input:checked');
                    lab.classList.toggle('pay-active', checked);
                    lab.setAttribute('aria-checked', checked ? 'true' : 'false');
                });
            });
        });
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            if (cart.busy) return;
            var f = form.elements;
            var data = {
                name: f['name'] ? f['name'].value.trim() : '',
                phone: f['phone'] ? f['phone'].value.trim() : '',
                payment: (form.querySelector('input[name="payment"]:checked') || {}).value || '',
                note: f['note'] ? f['note'].value.trim() : '',
                game_id: f['game_id'] ? f['game_id'].value.trim() : ''
            };
            var url = '/api/checkout';
            if (checkoutState.mode === 'product') {
                url = '/api/checkout/direct';
                data.variant_id = checkoutState.variantId;
                data.qty = 1;
            } else if (checkoutState.mode === 'line') {
                url = '/api/cart/form';
                data.variant_id = checkoutState.variantId;
            }
            m.querySelectorAll('[data-cm-error]').forEach(function (slot) {
                slot.classList.add('hidden'); slot.textContent = '';
            });
            cart.busy = true;
            post(url, data).then(function (res) {
                cart.busy = false;
                if (!res.ok) {
                    if (res.errors) {
                        Object.keys(res.errors).forEach(function (key) {
                            var slot = m.querySelector('[data-cm-error="' + key + '"]');
                            if (slot) { slot.textContent = res.errors[key]; slot.classList.remove('hidden'); }
                        });
                    }
                    toast(res.error || 'Checkout gagal.', true);
                    return;
                }
                if (checkoutState.mode === 'line') {
                    closeCheckoutModal();
                    toast(res.message || 'Data produk tersimpan.');
                    return;
                }
                if (checkoutState.mode === 'cart') {
                    cart.lines = []; cart.count = 0; cart.total = 0;
                    paintLines(); paintCounters(); closeDrawer();
                }
                showCheckoutSuccess(res);
            }).catch(function () {
                cart.busy = false;
                toast('Koneksi gagal saat checkout. Coba lagi.', true);
            });
        });
    }

    // -------------------------------------------------- varian & beli langsung
    function variantPrice(option) {
        if (!option) return '';
        var p = Number(option.getAttribute('data-price') || 0);
        var max = option.getAttribute('data-price-max');
        return max ? rupiah(p) + ' – ' + rupiah(Number(max)) : rupiah(p);
    }

    function initVariants() {
        document.querySelectorAll('[data-variant-select]').forEach(function (select) {
            var pid = select.getAttribute('data-pack-select');
            var card = pid ? document.querySelector('[data-product-card="' + pid + '"]') : select.closest('[data-product-card]');
            if (!card) return;
            var label = card.querySelector('[data-price-display]');
            var packLabel = card.querySelector('[data-pack-label]');
            var hidden = card.querySelectorAll('[data-card-variant]');
            var planBtns = pid ? document.querySelectorAll('[data-ps-panel="' + pid + '"] [data-ps-variant]') : [];
            select.addEventListener('change', function () {
                var opt = select.options[select.selectedIndex];
                if (label) label.textContent = variantPrice(opt);
                if (packLabel && opt) packLabel.textContent = opt.textContent;
                hidden.forEach(function (h) { h.value = select.value; });
                // Simpan pilihan di kartu supaya modal "Beli Sekarang" ikut paket terpilih.
                if (opt) {
                    card.setAttribute('data-product-variant', opt.textContent.split('—')[0].trim());
                    card.setAttribute('data-product-price', variantPrice(opt));
                }
                planBtns.forEach(function (b) {
                    var on = b.getAttribute('data-ps-variant') === select.value;
                    b.setAttribute('aria-checked', on ? 'true' : 'false');
                    var dot = b.querySelector('.dot');
                    if (dot) dot.textContent = on ? '♡' : '';
                });
            });
        });

        document.querySelectorAll('[data-buy-now]').forEach(function (form) {
            form.addEventListener('submit', function (ev) {
                ev.preventDefault();
                var card = form.closest('[data-product-card]');
                if (!card) return;
                var select = document.querySelector('[data-pack-select="' + card.getAttribute('data-product-card') + '"]');
                if (!select || !select.value) return;
                var opt = select.options[select.selectedIndex];
                openCheckoutModal('product', {
                    variantId: Number(select.value),
                    name: card.getAttribute('data-product-name') || '',
                    variantLabel: (opt ? opt.textContent.split('—')[0].trim() : '') || card.getAttribute('data-product-variant') || '',
                    priceText: variantPrice(opt) || card.getAttribute('data-product-price') || '',
                    joki: card.getAttribute('data-product-joki') === '1',
                    game: card.getAttribute('data-product-category') === 'game',
                    gameLabel: card.getAttribute('data-game-label') || '',
                    gamePlaceholder: card.getAttribute('data-game-placeholder') || '',
                    notePlaceholder: card.getAttribute('data-note-placeholder') || ''
                });
            });
        });

        document.querySelectorAll('[data-product-card] h3 a, [data-product-card] h2 a').forEach(function (a) {
            a.addEventListener('click', function (ev) {
                ev.preventDefault();
                var card = a.closest('[data-product-card]');
                if (card) openProductModal(card.getAttribute('data-product-card'));
            });
        });

        // Klik area kosong kartu membuka detail, tanpa mengganggu kontrol di dalamnya.
        document.querySelectorAll('[data-detail-url]').forEach(function (card) {
            card.addEventListener('click', function (ev) {
                if (ev.target.closest('a, button, select, input, textarea, form, label')) return;
                openProductModal(card.getAttribute('data-product-card'));
            });
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') {
                var m = modal();
                if (m && !m.classList.contains('hidden')) closeCheckoutModal();
            }
        });
    }

    // ------------------------------------------- sheet pemilih paket (owner)
    // Tombol tiket di kartu membuka sheet; memilih paket di sheet mengisi
    // select asli (fallback tanpa JS) lalu menutup sheet — tiket, harga,
    // hidden variant_id, dan atribut kartu ikut berubah lewat initVariants.
    var psLastFocus = null;

    function packageSheet() { return document.getElementById('package-sheet'); }

    function openPackageSheet(pid, opener) {
        var s = packageSheet();
        if (!s) return;
        var panel = s.querySelector('[data-ps-panel="' + pid + '"]');
        if (!panel) return;
        var card = document.querySelector('[data-product-card="' + pid + '"]');
        var sel = s.querySelector('[data-pack-select="' + pid + '"]');
        var current = sel ? sel.value : '';
        s.querySelectorAll('[data-ps-panel]').forEach(function (p) { p.classList.add('hidden'); });
        panel.classList.remove('hidden');
        var nameEl = s.querySelector('[data-ps-name]');
        var tileEl = s.querySelector('[data-ps-tile]');
        var packEl = s.querySelector('[data-ps-pack]');
        if (card) {
            if (nameEl) nameEl.textContent = card.getAttribute('data-product-name') || '';
            if (tileEl) {
                tileEl.textContent = '';
                var tile = card.querySelector('.tile');
                if (tile) {
                    tileEl.textContent = tile.textContent;
                    tileEl.className = tile.className.replace('w-12 h-12', 'h-11 w-11').replace('w-14 h-14', 'h-11 w-11');
                }
            }
            if (packEl) {
                packEl.textContent = card.getAttribute('data-product-category') === 'game'
                    ? 'Pilih nominal top up' : 'Pilih paket yang kamu mau';
            }
        }
        panel.querySelectorAll('[data-ps-variant]').forEach(function (b) {
            var on = b.getAttribute('data-ps-variant') === current;
            b.setAttribute('aria-checked', on ? 'true' : 'false');
            var dot = b.querySelector('.dot');
            if (dot) dot.textContent = on ? '♡' : '';
        });
        psLastFocus = opener || document.activeElement;
        s.classList.remove('hidden');
        s.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        s.onkeydown = function (ev) {
            if (ev.key === 'Escape') { ev.preventDefault(); closePackageSheet(); return; }
            if (ev.key !== 'Tab') return;
            var f = pdFocusables(s);
            if (!f.length) return;
            var first = f[0], last = f[f.length - 1];
            if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
            else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
        };
        s.querySelectorAll('[data-ps-close]').forEach(function (b) {
            b.onclick = function (ev) { ev.preventDefault(); closePackageSheet(); };
        });
        panel.querySelectorAll('[data-ps-variant]').forEach(function (b) {
            b.onclick = function () {
                if (sel) {
                    sel.value = b.getAttribute('data-ps-variant');
                    sel.dispatchEvent(new Event('change', { bubbles: true }));
                }
                closePackageSheet();
            };
        });
        var checked = panel.querySelector('[aria-checked="true"]') || panel.querySelector('[data-ps-variant]');
        if (checked) checked.focus();
    }

    function closePackageSheet() {
        var s = packageSheet();
        if (!s) return;
        s.classList.add('hidden');
        s.setAttribute('aria-hidden', 'true');
        s.onkeydown = null;
        document.body.style.overflow = '';
        if (psLastFocus && psLastFocus.focus) psLastFocus.focus();
        psLastFocus = null;
    }

    function initPackageSheet() {
        document.querySelectorAll('[data-pack-open]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openPackageSheet(btn.getAttribute('data-pack-open'), btn);
            });
        });
    }

    // Label & placeholder game mengikuti produk di keranjang (Roblox vs Growtopia).
    function paintGameField() {
        var label = document.querySelector('[data-game-label]');
        var input = document.querySelector('[data-game-input]');
        var field = document.querySelector('[data-game-field]');
        if (!label || !input) return;
        var ids = (cart.lines || []).map(function (l) { return Number(l.product_id); });
        var needs = ids.indexOf(201) !== -1 || ids.indexOf(202) !== -1
            || (cart.lines || []).some(function (l) { return l.category_id === 'game'; });
        if (field) field.hidden = !needs;
        var text = 'ID Game / Username';
        var placeholder = 'Contoh: 12345678 / GrowID: Byla';
        if (ids.indexOf(201) !== -1) {
            text = 'Username Roblox';
            placeholder = 'Contoh: Username @bbylawstore';
        } else if (ids.indexOf(202) !== -1) {
            text = 'Tulis Growid & World Name';
            placeholder = 'Contoh: Growid  : bbylastore, World : bbylaworld';
        }
        label.textContent = text;
        input.placeholder = placeholder;
    }

    // ------------------------------------------------------------------- boot
    document.addEventListener('DOMContentLoaded', function () {
        fetchState().then(function () { paintCounters(); paintLines(); });
        initVariants();
        initPackageSheet();
        paintGameField();
        initCheckoutModal();

        document.querySelectorAll('[data-cart-checkout]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (!cart.lines.length) return;
                var first = cart.lines[0];
                var needsGame = false, gameLabel = '', gamePlaceholder = '', ids = [];
                cart.lines.forEach(function (l) {
                    ids.push(Number(l.product_id));
                    if (l.category_id === 'game') needsGame = true;
                });
                if (ids.indexOf(201) !== -1) {
                    gameLabel = 'Username Roblox'; gamePlaceholder = 'Contoh: Username @bbylawstore';
                } else if (ids.indexOf(202) !== -1) {
                    gameLabel = 'Tulis Growid & World Name'; gamePlaceholder = 'Contoh: Growid  : bbylastore, World : bbylaworld';
                }
                openCheckoutModal('cart', {
                    name: first.name + (cart.lines.length > 1 ? ' (+' + (cart.lines.length - 1) + ')' : ''),
                    variantLabel: cart.lines.length > 1 ? cart.lines.length + ' produk' : first.variant_label,
                    priceText: rupiah(cart.total),
                    lines: cart.lines,
                    game: needsGame, gameLabel: gameLabel, gamePlaceholder: gamePlaceholder
                });
            });
        });

        document.querySelectorAll('[data-cart-open]').forEach(function (b) {
            b.addEventListener('click', openDrawer);
        });
        document.querySelectorAll('[data-cart-close]').forEach(function (b) {
            b.addEventListener('click', closeDrawer);
        });
        document.addEventListener('keydown', function (ev) {
            var d = drawer();
            if (ev.key === 'Escape' && d && !d.classList.contains('hidden')) closeDrawer();
        });

        document.querySelectorAll('[data-buy-form]').forEach(function (form) {
            form.addEventListener('submit', function (ev) {
                if (!window.bbyCart) return; // tanpa JS tidak sampai ke sini
                ev.preventDefault();
                var input = form.querySelector('[name="variant_id"]');
                var btn = form.querySelector('button[type="submit"]');
                if (!input) return;
                // Cegah klik ganda: tombol dikunci sampai request selesai.
                if (btn) btn.disabled = true;
                var done = function () { if (btn) btn.disabled = false; };
                try {
                    var r = addToCart(Number(input.value), btn ? (btn.getAttribute('aria-label') || '') : '');
                    if (r && r.then) { r.then(done, done); } else { done(); }
                } catch (err) {
                    done();
                }
            });
        });

        // ------------------------------------------------- marquee bisa dijeda
        (function initMarquee() {
            var track = document.getElementById('marquee-track');
            var btn = document.getElementById('marquee-toggle');
            if (!track || !btn) return;
            btn.addEventListener('click', function () {
                var paused = track.classList.toggle('marquee-paused');
                btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
                btn.setAttribute('aria-label', paused ? 'Lanjutkan teks berjalan' : 'Jeda teks berjalan');
                btn.innerHTML = '<i data-lucide="' + (paused ? 'play' : 'pause') + '" class="h-3 w-3"></i>';
                refreshIcons();
            });
        })();

        // ------------------------------- katalog instan (cari + kategori)
        // Karena seluruh kartu sudah dirender server, filter dilakukan di
        // browser: 0 request, 0 muat ulang. Tautan & form asli tetap ada
        // sebagai fallback tanpa JS.
        (function initCatalog() {
            var grid = document.getElementById('catalog-grid');
            if (!grid) return;

            var cards = Array.prototype.slice.call(grid.querySelectorAll('[data-product-card]'));
            if (!cards.length) return;

            var inputs = ['q-desktop', 'q-mobile']
                .map(function (id) { return document.getElementById(id); })
                .filter(Boolean);
            var countEl = document.getElementById('catalog-count');
            var emptyEl = document.getElementById('empty-filter');
            var state = { q: '', cat: '', sub: '' };

            function readUrl() {
                var u = new URL(window.location.href);
                state.q = (u.searchParams.get('q') || '').trim();
                state.cat = u.searchParams.get('kategori') || '';
                state.sub = u.searchParams.get('sub') || '';
            }

            function buildUrl() {
                var u = new URL(window.location.href);
                if (state.q) { u.searchParams.set('q', state.q); } else { u.searchParams.delete('q'); }
                if (state.cat) { u.searchParams.set('kategori', state.cat); } else { u.searchParams.delete('kategori'); }
                if (state.cat && state.sub) { u.searchParams.set('sub', state.sub); } else { u.searchParams.delete('sub'); }
                return u.pathname + (u.search || '');
            }

            function paintCount(shown) {
                if (!countEl) return;
                var active = state.q !== '' || state.cat !== '';
                countEl.classList.toggle('hidden', !active);
                if (!active) return;
                // textContent, bukan innerHTML: q berasal dari ketikan pengguna.
                countEl.textContent = shown + ' layanan ditemukan' +
                    (state.q ? ' untuk “' + state.q + '”' : '') + '. ';
                var reset = document.createElement('a');
                reset.href = '/';
                reset.className = 'ml-1 font-bold text-pink-700 underline hover:text-pink-900 dark:text-pink-300';
                reset.textContent = 'Reset';
                countEl.appendChild(reset);
            }

            function apply(animate) {
                var q = state.q.toLowerCase();
                var shown = 0;
                cards.forEach(function (card) {
                    var ok = (state.cat === '' || card.dataset.productCategory === state.cat) &&
                        (state.sub === '' || card.dataset.productSubcategory === state.sub) &&
                        (q === '' || (card.dataset.search || '').indexOf(q) !== -1);
                    card.classList.toggle('hidden', !ok);
                    if (ok) shown++;
                });

                document.querySelectorAll('[data-sub-bar]').forEach(function (bar) {
                    bar.classList.toggle('hidden', bar.dataset.subBar !== state.cat);
                });
                document.querySelectorAll('a[data-nav-cat]').forEach(function (a) {
                    a.classList.toggle('nav-pill-active', a.dataset.navCat === state.cat);
                });
                document.querySelectorAll('a[data-nav-sub]').forEach(function (a) {
                    a.classList.toggle('nav-pill-active',
                        a.dataset.navParent === state.cat && a.dataset.navSub === state.sub);
                });
                paintOwnerNav();

                inputs.forEach(function (i) { if (i.value !== state.q) i.value = state.q; });
                paintCount(shown);
                if (emptyEl) emptyEl.classList.toggle('hidden', shown !== 0);

                if (animate) {
                    grid.classList.remove('catalog-enter');
                    void grid.offsetWidth; // paksa restart animasi
                    grid.classList.add('catalog-enter');
                }
            }

            inputs.forEach(function (input) {
                input.addEventListener('input', function () {
                    state.q = input.value.trim();
                    apply(true);
                    window.history.replaceState(null, '', buildUrl());
                });
                // Enter tetap membiarkan form GET lama bekerja (fallback).
            });

            document.querySelectorAll('a[data-nav-cat]').forEach(function (a) {
                a.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    state.cat = a.dataset.navCat;
                    state.sub = '';
                    apply(true);
                    window.history.pushState(null, '', buildUrl());
                });
            });
            document.querySelectorAll('a[data-nav-sub]').forEach(function (a) {
                a.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    state.cat = a.dataset.navParent;
                    state.sub = a.dataset.navSub;
                    apply(true);
                    window.history.pushState(null, '', buildUrl());
                });
            });

            // Baris navigasi owner: grup utama + chip kategori APK.
            // Grup APK Premium menyasar kategori AI sebagai wakil
            // "semua APK" (filter tetap satu kategori seperti mesin lama).
            var APK_CATS = ['ai', 'design', 'streaming', 'study', 'utility'];
            function isApkCat(c) { return APK_CATS.indexOf(c) !== -1; }
            function paintOwnerNav() {
                document.querySelectorAll('[data-nav-group]').forEach(function (a) {
                    var g = a.dataset.navGroup;
                    var on = g === 'apk' ? isApkCat(state.cat)
                        : (g === 'allapk' ? isApkCat(state.cat) : state.cat === g);
                    a.classList.toggle('nav-pill-active', on);
                    a.setAttribute('aria-current', on ? 'true' : 'false');
                });
                document.querySelectorAll('[data-nav-subcat]').forEach(function (a) {
                    var on = isApkCat(state.cat) && state.cat === a.dataset.navSubcat && state.sub === '';
                    a.classList.toggle('nav-pill-active', on);
                    a.setAttribute('aria-current', on ? 'true' : 'false');
                });
                var bar = document.querySelector('[data-apk-bar]');
                if (bar) bar.classList.toggle('hidden', !isApkCat(state.cat));
                // Kotak Ketentuan Joki Tugas menyusul kategori aktif
                // (di server hanya dirender saat kategori joki; di jalur
                // JS kita tampilkan blok klon yang sama dari DOM sendiri).
                var jnote = document.querySelector('[data-joki-note]');
                if (!jnote) {
                    var tmpl = document.getElementById('joki-note-template');
                    if (tmpl) {
                        jnote = tmpl.content.firstElementChild.cloneNode(true);
                        jnote.setAttribute('data-joki-note', '');
                        var groups = document.querySelector('[data-nav-groups]');
                        var section = groups ? groups.closest('section') : null;
                        if (section && section.parentNode) {
                            section.parentNode.insertBefore(jnote, section.nextSibling);
                        }
                    }
                }
                if (jnote) jnote.classList.toggle('hidden', state.cat !== 'joki');
            }
            document.querySelectorAll('[data-nav-group]').forEach(function (a) {
                a.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    var g = a.dataset.navGroup;
                    state.cat = g === 'apk' ? 'ai' : g;
                    state.sub = '';
                    apply(true);
                    paintOwnerNav();
                    window.history.pushState(null, '', buildUrl());
                });
            });
            document.querySelectorAll('[data-nav-subcat]').forEach(function (a) {
                a.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    state.cat = a.dataset.navSubcat;
                    state.sub = '';
                    apply(true);
                    paintOwnerNav();
                    window.history.pushState(null, '', buildUrl());
                });
            });

            window.addEventListener('popstate', function () {
                readUrl();
                apply(true);
            });

            readUrl();
            if (state.q || state.cat || state.sub) apply(false);
        })();

        refreshIcons();
    });
})();
