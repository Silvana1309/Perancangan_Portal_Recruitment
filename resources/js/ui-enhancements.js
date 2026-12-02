/**
 * Small usability helpers. Every page still works without JavaScript; these only make it smoother.
 */

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * The status page of a new application starts the CV analysis in the background, so the applicant never waits
 * for the AI after pressing "Kirim lamaran". keepalive lets the request finish even if they leave the page.
 */
export function startBackgroundAnalysis() {
    const url = document.querySelector('[data-start-analysis]')?.dataset.startAnalysis;
    if (!url) return;

    fetch(url, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken(), 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        credentials: 'same-origin',
        keepalive: true,
    }).catch(() => {}); // HRD can still run any missed analysis
}

/**
 * Changing a candidate's status emails them straight away, so HRD confirms first. A wrong click cannot be unsent.
 * Must run before preventDoubleSubmit so a cancelled confirm does not leave the button stuck.
 */
export function confirmStatusChange() {
    document.querySelectorAll('form[data-confirm-status]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const select = form.querySelector('select[name="status"]');
            if (!select || select.value === form.dataset.currentStatus) return;

            const label = select.options[select.selectedIndex].text;
            const message = form.dataset.sendEmail === 'true'
                ? `Ubah status ${form.dataset.candidate} menjadi "${label}"?\n\nEmail pemberitahuan akan langsung dikirim ke ${form.dataset.email} dan tidak bisa dibatalkan.`
                : `Ubah status ${form.dataset.candidate} menjadi "${label}"?`;

            if (!window.confirm(message)) event.preventDefault();
        });
    });
}

/**
 * The interview schedule fields only matter for the "Wawancara" stage, so they appear only when it is chosen.
 */
export function toggleInterviewFields() {
    document.querySelectorAll('form[data-confirm-status]').forEach((form) => {
        const select = form.querySelector('select[name="status"]');
        const fields = form.querySelector('[data-interview-fields]');
        if (!select || !fields) return;

        const update = () => {
            const interview = select.value === 'interview';
            fields.hidden = !interview;
            fields.querySelectorAll('input').forEach((input) => { input.required = interview; });
        };
        select.addEventListener('change', update);
        update();
    });
}

/**
 * Changing the status of several candidates emails all of them, so HRD sees how many before confirming.
 */
export function confirmBulkStatus() {
    document.querySelectorAll('button[data-bulk-status]').forEach((button) => {
        button.addEventListener('click', (event) => {
            const form = button.form;
            const checked = form ? document.querySelectorAll(`input[name="application_ids[]"][form="${form.id}"]:checked`).length : 0;
            const select = document.querySelector(`select[name="bulk_status"][form="${form?.id}"]`);
            const limit = Number(button.dataset.limit || 0);

            if (!checked) {
                event.preventDefault();
                window.alert('Centang dulu kandidat yang ingin diubah statusnya.');
                return;
            }
            if (!select?.value) {
                event.preventDefault();
                window.alert('Pilih status baru dulu.');
                select?.focus();
                return;
            }
            if (limit && checked > limit) {
                event.preventDefault();
                window.alert(`Paling banyak ${limit} kandidat sekaligus. Kamu mencentang ${checked}.`);
                return;
            }

            const label = select.options[select.selectedIndex].text;
            const message = button.dataset.sendEmail === 'true'
                ? `Ubah status ${checked} kandidat menjadi "${label}"?\n\nEmail pemberitahuan akan langsung dikirim ke ${checked} kandidat dan tidak bisa dibatalkan.`
                : `Ubah status ${checked} kandidat menjadi "${label}"?`;

            if (button.dataset.sending === 'true' || !window.confirm(message)) {
                event.preventDefault();
                return;
            }
            // Not disabled: a disabled button would not submit. The flag blocks a second click instead.
            button.dataset.sending = 'true';
            button.setAttribute('aria-busy', 'true');
            button.dataset.originalText = button.textContent;
            button.textContent = 'Menyimpan…';
        });
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        document.querySelectorAll('button[data-bulk-status][data-sending="true"]').forEach((button) => {
            delete button.dataset.sending;
            button.removeAttribute('aria-busy');
            button.textContent = button.dataset.originalText ?? button.textContent;
        });
    });
}

/**
 * Forms marked data-submit-once show a busy label and cannot be sent twice (e.g. a slow upload of a CV).
 */
export function preventDoubleSubmit() {
    document.querySelectorAll('form[data-submit-once]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) return;
            const button = form.querySelector('button[type="submit"], button:not([type])');
            if (!button) return;
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }
            form.dataset.submitting = 'true';
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = button.dataset.loadingText || 'Memproses…';
        });
    });

    // Coming back with the browser's back button must not leave a button stuck on "Memproses…".
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
            const button = form.querySelector('button[aria-busy="true"]');
            delete form.dataset.submitting;
            if (button) {
                button.disabled = false;
                button.removeAttribute('aria-busy');
                button.innerHTML = button.dataset.originalHtml ?? button.innerHTML;
            }
        });
    });
}

/**
 * A show/hide button on every password field, the most common cause of a failed login being a typo.
 */
export function addPasswordToggles() {
    document.querySelectorAll('input[type="password"]').forEach((input) => {
        const wrapper = document.createElement('span');
        wrapper.className = 'password-field';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'password-toggle';
        toggle.textContent = 'Lihat';
        toggle.setAttribute('aria-label', 'Tampilkan kata sandi');
        toggle.setAttribute('aria-pressed', 'false');
        wrapper.appendChild(toggle);

        toggle.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.textContent = show ? 'Sembunyikan' : 'Lihat';
            toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            toggle.setAttribute('aria-pressed', String(show));
            input.focus();
        });

        // Never submit the password while it is visible in plain text in the field.
        input.form?.addEventListener('submit', () => {
            input.type = 'password';
        });
    });
}

/**
 * Selection criteria rows on the vacancy form: add a row, remove a row, and keep the numbering and field names in order.
 * Without JavaScript the form still shows a few empty rows to fill in.
 */
export function editCriteriaRows() {
    document.querySelectorAll('[data-criteria-editor]').forEach((editor) => {
        const list = editor.querySelector('[data-criteria-rows]');
        const addButton = editor.querySelector('[data-criteria-add]');
        const max = Number(editor.dataset.max || 15);

        const fields = (row) => ({
            name: row.querySelector('[data-criteria-name]'),
            weight: row.querySelector('[data-criteria-weight]'),
            source: row.querySelector('[data-criteria-source]'),
            required: row.querySelector('[data-criteria-required]'),
        });

        const renumber = () => {
            const rows = list.querySelectorAll('[data-criteria-row]');
            rows.forEach((row, index) => {
                row.querySelector('.criteria-number').textContent = index + 1;
                const { name, weight, source, required } = fields(row);
                name.name = `criteria[${index}][name]`;
                name.setAttribute('aria-label', `Nama kriteria ${index + 1}`);
                weight.name = `criteria[${index}][weight]`;
                weight.setAttribute('aria-label', `Bobot kriteria ${index + 1}`);
                source.name = `criteria[${index}][source]`;
                source.setAttribute('aria-label', `Kriteria ${index + 1} dinilai dari`);
                required.name = `criteria[${index}][required]`;
            });
            addButton.hidden = rows.length >= max;
        };

        // A mandatory criterion is checked against the CV, so it only makes sense for criteria judged from the CV.
        const syncRequired = (row) => {
            const { source, required } = fields(row);
            const fromCv = source.value === 'cv';
            required.disabled = !fromCv;
            if (!fromCv) required.checked = false;
            required.closest('label')?.classList.toggle('is-disabled', !fromCv);
        };

        const showCount = (row) => {
            const { name } = fields(row);
            const counter = row.querySelector('[data-criteria-count]');
            if (!counter) return;
            const length = name.value.trim().length;
            counter.textContent = length > 120 ? `${length}/150 karakter${length > 150 ? ' · sebaiknya dipersingkat' : ''}` : '';
            counter.classList.toggle('is-over', length > 150);
        };

        addButton.addEventListener('click', () => {
            const rows = list.querySelectorAll('[data-criteria-row]');
            if (rows.length >= max) return;

            const row = rows[rows.length - 1].cloneNode(true);
            const { name, weight, source, required } = fields(row);
            name.value = '';
            name.style.height = '';
            weight.value = '3';
            source.value = 'cv';
            required.checked = false;
            list.append(row);
            renumber();
            syncRequired(row);
            showCount(row);
            name.focus();
        });

        list.addEventListener('click', (event) => {
            const button = event.target.closest('[data-criteria-remove]');
            if (!button) return;

            const row = button.closest('[data-criteria-row]');
            if (list.querySelectorAll('[data-criteria-row]').length > 1) {
                row.remove();
            } else {
                fields(row).name.value = '';
                showCount(row);
            }
            renumber();
        });

        list.addEventListener('change', (event) => {
            if (event.target.matches('[data-criteria-source]')) syncRequired(event.target.closest('[data-criteria-row]'));
        });

        list.addEventListener('input', (event) => {
            if (event.target.matches('[data-criteria-name]')) showCount(event.target.closest('[data-criteria-row]'));
        });

        list.querySelectorAll('[data-criteria-row]').forEach((row) => { syncRequired(row); showCount(row); });
        renumber();
    });
}

/**
 * Textareas marked data-autogrow start as one line and grow with their text, so long criteria stay readable.
 */
export function autoGrowTextareas() {
    const grow = (area) => {
        area.style.height = 'auto';
        area.style.height = `${area.scrollHeight + 2}px`;
    };
    document.querySelectorAll('textarea[data-autogrow]').forEach(grow);
    document.addEventListener('input', (event) => {
        if (event.target.matches('textarea[data-autogrow]')) grow(event.target);
    });
    window.addEventListener('resize', () => document.querySelectorAll('textarea[data-autogrow]').forEach(grow));
}

/**
 * Actions for ticked candidates only appear once a candidate is ticked, so the top of the list stays calm.
 * The results table is replaced by the AJAX filter, hence the delegated listener.
 */
export function showSelectionActions() {
    const targets = document.querySelectorAll('[data-selection-only]');
    if (!targets.length) return;

    const update = () => {
        const checked = document.querySelectorAll('input[name="application_ids[]"]:checked').length;
        targets.forEach((target) => { target.hidden = checked === 0; });
        document.querySelectorAll('[data-selection-count]').forEach((label) => {
            label.textContent = `${checked} kandidat dicentang:`;
        });
    };

    document.addEventListener('change', (event) => {
        if (event.target.matches('input[name="application_ids[]"]')) update();
    });
    // New results after filtering start unticked.
    document.addEventListener('ajax-filter:updated', update);
    update();
}

/**
 * The CV field of the application form: a drop area in the portal's style that shows the chosen file, and checks
 * type and size before a slow upload is sent. The real file input stays in the form, so it works without JS too.
 */
export function enhanceResumeUpload() {
    document.querySelectorAll('[data-upload]').forEach((zone) => {
        const input = zone.querySelector('input[type="file"]');
        const name = zone.querySelector('[data-upload-name]');
        const error = zone.parentElement.querySelector('[data-upload-error]');
        const clear = zone.querySelector('[data-upload-clear]');
        const maxBytes = Number(zone.dataset.maxBytes || 5 * 1024 * 1024);
        if (!input || !name) return;

        const size = (bytes) => (bytes >= 1024 * 1024 ? `${(bytes / 1024 / 1024).toFixed(1).replace('.', ',')} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`);
        const show = () => {
            const file = input.files?.[0];
            let message = '';
            if (file && !/\.(pdf|docx)$/i.test(file.name)) message = 'CV harus berformat PDF atau DOCX.';
            else if (file && file.size > maxBytes) message = `Ukuran CV ${size(file.size)}, maksimal 5 MB. Kecilkan file lalu pilih lagi.`;

            if (message) input.value = '';
            const chosen = input.files?.[0];
            zone.classList.toggle('has-file', Boolean(chosen));
            name.textContent = chosen ? `${chosen.name} · ${size(chosen.size)}` : '';
            if (clear) clear.hidden = !chosen;
            if (error) {
                error.textContent = message;
                error.hidden = !message;
            }
        };

        input.addEventListener('change', show);
        clear?.addEventListener('click', (event) => {
            event.preventDefault();
            input.value = '';
            show();
            input.focus();
        });
        ['dragenter', 'dragover'].forEach((type) => zone.addEventListener(type, () => zone.classList.add('is-dragging')));
        ['dragleave', 'drop'].forEach((type) => zone.addEventListener(type, () => zone.classList.remove('is-dragging')));
        zone.addEventListener('drop', () => setTimeout(show));
        show();
    });
}

/**
 * On a phone the application form sits below a long description. A "Lamar sekarang" bar stays at the bottom of
 * the screen and disappears while the form itself is on screen.
 */
export function stickyApplyButton() {
    const bar = document.querySelector('[data-sticky-apply]');
    const form = document.getElementById(bar?.dataset.target ?? '');
    if (!bar || !form || !('IntersectionObserver' in window)) return;

    new IntersectionObserver(([entry]) => {
        bar.classList.toggle('is-hidden', entry.isIntersecting || entry.boundingClientRect.top < 0);
    }).observe(form);
}

/**
 * A faded right edge on the mobile tab menu and wide tables shows that they scroll sideways.
 */
export function markScrollableAreas() {
    const update = (area) => {
        const more = area.scrollWidth - area.clientWidth - area.scrollLeft > 4;
        area.classList.toggle('has-more', more);
    };
    const areas = () => document.querySelectorAll('.sidebar-nav, .table-wrap');
    const watch = () => areas().forEach((area) => {
        update(area);
        if (area.dataset.scrollWatched) return;
        area.dataset.scrollWatched = 'true';
        area.addEventListener('scroll', () => update(area), { passive: true });
    });
    watch();
    document.addEventListener('ajax-filter:updated', watch);
    window.addEventListener('resize', () => areas().forEach(update));

    // Keep the active tab in view on small screens.
    document.querySelector('.sidebar-nav a.active')?.scrollIntoView({ block: 'nearest', inline: 'center' });
}
