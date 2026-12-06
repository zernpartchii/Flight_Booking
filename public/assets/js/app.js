/* Flight Booking — shared front-end behaviour (no build step, no jQuery). */
(function () {
    'use strict';

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

    /* ------------------------------------------------------------------
     * Flight search form: trip type, swap, dates, passenger steppers
     * ------------------------------------------------------------------ */
    $$('[data-flight-search]').forEach((form) => {
        const returnWrap = $('[data-return-field]', form);
        const returnInput = $('input[name="return"]', form);
        const departInput = $('input[name="depart"]', form);
        const from = $('[name="from"]', form);
        const to = $('[name="to"]', form);

        const syncTrip = () => {
            const trip = ($('input[name="trip"]:checked', form) || {}).value;
            const round = trip === 'round_trip';
            if (returnWrap) returnWrap.classList.toggle('is-hidden', !round);
            if (returnInput) {
                returnInput.required = round;
                returnInput.disabled = !round;
            }
        };
        $$('input[name="trip"]', form).forEach((r) => r.addEventListener('change', syncTrip));
        syncTrip();

        const syncDates = () => {
            if (departInput && returnInput) {
                returnInput.min = departInput.value || departInput.min;
                if (returnInput.value && departInput.value && returnInput.value < departInput.value) {
                    returnInput.value = departInput.value;
                }
            }
        };
        if (departInput) departInput.addEventListener('change', syncDates);
        syncDates();

        const swap = $('[data-swap]', form);
        if (swap && from && to) {
            swap.addEventListener('click', () => {
                const v = from.value;
                from.value = to.value;
                to.value = v;
                validateRoute();
            });
        }

        const validateRoute = () => {
            if (!from || !to) return true;
            const same = from.value && to.value && from.value === to.value;
            to.setCustomValidity(same ? 'Departure and destination cannot be the same.' : '');
            const fb = $('[data-route-error]', form);
            if (fb) fb.textContent = same ? 'Departure and destination cannot be the same.' : (fb.dataset.serverError || '');
            return !same;
        };
        [from, to].forEach((el) => el && el.addEventListener('change', validateRoute));

        initPassengerPicker(form);

        form.addEventListener('submit', (e) => {
            validateRoute();
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                form.classList.add('was-validated');
                const firstInvalid = $(':invalid', form);
                if (firstInvalid) firstInvalid.focus();
            }
        });
    });

    function initPassengerPicker(root) {
        const picker = $('[data-pax-picker]', root);
        if (!picker) return;
        const max = parseInt(picker.dataset.max || '9', 10);
        const summary = $('[data-pax-summary]', root);
        const classSelect = $('[name="class"]', root);

        const read = (name) => parseInt($(`input[name="${name}"]`, root).value, 10) || 0;
        const write = (name, v) => {
            $(`input[name="${name}"]`, root).value = v;
            $(`[data-pax-out="${name}"]`, root).textContent = v;
        };

        const render = () => {
            const a = read('adults'), c = read('children'), i = read('infants');
            $$('[data-pax-btn]', root).forEach((btn) => {
                const [name, dir] = btn.dataset.paxBtn.split(':');
                const val = read(name);
                if (dir === '-') {
                    btn.disabled = name === 'adults' ? val <= 1 || val <= i : val <= 0;
                } else {
                    btn.disabled = name === 'infants' ? i >= a : a + c >= max;
                }
            });
            if (summary) {
                const parts = [`${a} Adult${a > 1 ? 's' : ''}`];
                if (c) parts.push(`${c} Child${c > 1 ? 'ren' : ''}`);
                if (i) parts.push(`${i} Infant${i > 1 ? 's' : ''}`);
                const cls = classSelect ? classSelect.options[classSelect.selectedIndex].text : '';
                summary.textContent = parts.join(', ') + (cls ? ` · ${cls}` : '');
            }
        };

        $$('[data-pax-btn]', root).forEach((btn) => btn.addEventListener('click', (e) => {
            e.preventDefault();
            const [name, dir] = btn.dataset.paxBtn.split(':');
            write(name, Math.max(0, read(name) + (dir === '+' ? 1 : -1)));
            render();
        }));
        if (classSelect) classSelect.addEventListener('change', render);
        // Keep the dropdown open while using the steppers.
        const menu = $('.pax-menu', root);
        if (menu) menu.addEventListener('click', (e) => e.stopPropagation());
        render();
    }

    /* ------------------------------------------------------------------
     * Generic Bootstrap validation for forms marked .needs-validation
     * ------------------------------------------------------------------ */
    $$('form.needs-validation').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopImmediatePropagation();
                form.classList.add('was-validated');
                const firstInvalid = $(':invalid', form);
                if (firstInvalid) firstInvalid.focus({ preventScroll: false });
            }
        }, true);
    });

    // Password confirmation must match.
    $$('input[data-match]').forEach((input) => {
        const other = document.getElementById(input.dataset.match);
        const check = () => input.setCustomValidity(other && input.value !== other.value ? 'Passwords do not match.' : '');
        input.addEventListener('input', check);
        if (other) other.addEventListener('input', check);
    });

    /* ------------------------------------------------------------------
     * Loading state on submit (prevents double submissions)
     * ------------------------------------------------------------------ */
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (e.defaultPrevented || !form.matches('form[data-loading]')) return;
        const btn = form.querySelector('[type="submit"]:not([formnovalidate])') || $('[type="submit"]', form);
        if (!btn || btn.dataset.busy) return;
        btn.dataset.busy = '1';
        btn.dataset.original = btn.innerHTML;
        btn.innerHTML = `<span class="spinner-border me-2" role="status" aria-hidden="true"></span>${form.dataset.loading || 'Please wait…'}`;
        // Disable after the browser has collected the submit button's value.
        setTimeout(() => { btn.disabled = true; }, 0);
    });
    window.addEventListener('pageshow', () => {
        $$('[data-busy]').forEach((btn) => {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.original;
            delete btn.dataset.busy;
        });
    });

    /* ------------------------------------------------------------------
     * Confirmation dialog: <button data-confirm="Message" ...> inside a form
     *   data-confirm-title, data-confirm-button, data-confirm-variant (danger|primary|success)
     *   data-confirm-reason="field_name"  adds a textarea, posted as that field
     *   data-confirm-reason-required      makes the reason mandatory
     * ------------------------------------------------------------------ */
    const modalEl = document.getElementById('confirmModal');
    if (modalEl && window.bootstrap) {
        const modal = new bootstrap.Modal(modalEl);
        const title = $('[data-cm-title]', modalEl);
        const body = $('[data-cm-body]', modalEl);
        const reasonWrap = $('[data-cm-reason-wrap]', modalEl);
        const reason = $('[data-cm-reason]', modalEl);
        const reasonLabel = $('[data-cm-reason-label]', modalEl);
        const ok = $('[data-cm-ok]', modalEl);
        let pending = null;

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-confirm]');
            if (!trigger) return;
            e.preventDefault();
            pending = trigger;
            title.textContent = trigger.dataset.confirmTitle || 'Please confirm';
            body.textContent = trigger.dataset.confirm;
            ok.textContent = trigger.dataset.confirmButton || 'Confirm';
            ok.className = `btn btn-${trigger.dataset.confirmVariant || 'danger'}`;
            const needsReason = !!trigger.dataset.confirmReason;
            reasonWrap.classList.toggle('is-hidden', !needsReason);
            reason.value = '';
            reason.required = trigger.hasAttribute('data-confirm-reason-required');
            reason.classList.remove('is-invalid');
            reasonLabel.textContent = trigger.dataset.confirmReasonLabel || 'Reason';
            reasonLabel.classList.toggle('required', reason.required);
            modal.show();
            if (needsReason) setTimeout(() => reason.focus(), 300);
        });

        ok.addEventListener('click', () => {
            if (!pending) return;
            if (reason.required && !reason.value.trim()) {
                reason.classList.add('is-invalid');
                reason.focus();
                return;
            }
            const form = pending.form || pending.closest('form');
            if (pending.dataset.confirmReason) {
                let field = form.querySelector(`[name="${pending.dataset.confirmReason}"]`);
                if (!field) {
                    field = document.createElement('input');
                    field.type = 'hidden';
                    field.name = pending.dataset.confirmReason;
                    form.appendChild(field);
                }
                field.value = reason.value.trim();
            }
            if (pending.name) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = pending.name;
                hidden.value = pending.value;
                form.appendChild(hidden);
            }
            ok.disabled = true;
            ok.innerHTML = '<span class="spinner-border me-2" aria-hidden="true"></span>Working…';
            form.submit();
        });
        modalEl.addEventListener('hidden.bs.modal', () => {
            ok.disabled = false;
            pending = null;
        });
    }

    /* ------------------------------------------------------------------
     * Filters that apply as soon as they change
     * ------------------------------------------------------------------ */
    $$('form[data-autosubmit]').forEach((form) => {
        form.addEventListener('change', (e) => {
            if (e.target.matches('input[type="search"], input[type="text"]')) return;
            const overlay = document.querySelector(form.dataset.autosubmit);
            if (overlay) overlay.classList.add('opacity-50');
            form.requestSubmit ? form.requestSubmit() : form.submit();
        });
    });

    /* ------------------------------------------------------------------
     * Appointment slot picker
     * ------------------------------------------------------------------ */
    const slotPicker = $('[data-slot-picker]');
    if (slotPicker) {
        const data = JSON.parse(slotPicker.dataset.slots || '{}');
        const grid = $('[data-slot-grid]', slotPicker);
        const label = $('[data-slot-date-label]', slotPicker);
        const selected = slotPicker.dataset.selected;

        const showDate = (date) => {
            $$('.date-btn', slotPicker).forEach((b) => {
                b.classList.toggle('active', b.dataset.date === date);
                b.setAttribute('aria-pressed', b.dataset.date === date ? 'true' : 'false');
            });
            const slots = data[date] || [];
            label.textContent = new Date(date + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric' });
            grid.innerHTML = slots.map((s) => `
                <label class="slot-option">
                    <input type="radio" name="appointment_slot_id" value="${s.id}" ${s.remaining < 1 ? 'disabled' : ''} ${String(s.id) === selected ? 'checked' : ''} required>
                    <span>${s.label}${s.remaining < 1 ? '<br><small>Fully booked</small>' : ''}</span>
                </label>`).join('');
        };

        $$('.date-btn', slotPicker).forEach((btn) => btn.addEventListener('click', () => showDate(btn.dataset.date)));

        let initial = Object.keys(data)[0];
        if (selected) {
            for (const [date, slots] of Object.entries(data)) {
                if (slots.some((s) => String(s.id) === selected)) initial = date;
            }
        } else {
            const firstOpen = Object.keys(data).find((d) => data[d].some((s) => s.remaining > 0));
            if (firstOpen) initial = firstOpen;
        }
        if (initial) showDate(initial);
    }

    /* ------------------------------------------------------------------
     * Payment method instructions
     * ------------------------------------------------------------------ */
    $$('[data-pay-form]').forEach((form) => {
        const sync = () => {
            const method = ($('input[name="method"]:checked', form) || {}).value;
            $$('[data-pay-instructions]', form).forEach((el) => el.classList.toggle('is-hidden', el.dataset.payInstructions !== method));
        };
        $$('input[name="method"]', form).forEach((r) => r.addEventListener('change', sync));
        sync();
    });

    /* ------------------------------------------------------------------
     * Fare classes on the admin flight form
     * ------------------------------------------------------------------ */
    $$('[data-fare-toggle]').forEach((toggle) => {
        const row = toggle.closest('.class-fare-row');
        const sync = () => $$('input[type="number"]', row).forEach((i) => {
            i.disabled = !toggle.checked;
            i.required = toggle.checked;
        });
        toggle.addEventListener('change', sync);
        sync();
    });

    /* ------------------------------------------------------------------
     * Live preview for a pasted image link (admin airport form)
     * ------------------------------------------------------------------ */
    $$('[data-image-preview]').forEach((input) => {
        const img = document.querySelector(input.dataset.imagePreview);
        if (!img) return;
        img.addEventListener('load', () => img.classList.remove('d-none'));
        img.addEventListener('error', () => img.classList.add('d-none'));
        const sync = () => {
            const url = input.value.trim();
            if (/^https?:\/\/\S+$/i.test(url)) {
                img.src = url;
            } else {
                img.removeAttribute('src');
                img.classList.add('d-none');
            }
        };
        input.addEventListener('input', sync);
        sync();
    });

    /* Bootstrap tooltips and flash toasts */
    if (window.bootstrap) {
        $$("[data-toast]").forEach((el) => bootstrap.Toast.getOrCreateInstance(el).show());
        $$('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));
    }
})();
