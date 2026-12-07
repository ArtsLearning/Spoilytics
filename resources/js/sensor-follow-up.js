const dialog = document.getElementById('sensor-follow-up');

if (dialog) initializeFollowUp(dialog);

function initializeFollowUp(dialog) {
    const find = name => dialog.querySelector(`[data-${name}]`);
    const form = find('record-form');
    const fields = find('action-fields');
    const message = find('message');
    const optionalStart = find('start-record');
    const dismissButtons = [...dialog.querySelectorAll('[data-dismiss]')];
    const saveButtons = [...dialog.querySelectorAll('[data-save]')];
    const footerDismiss = dismissButtons.at(-1);
    let current;
    let queued;
    let saving = false;

    async function request(url, options = {}) {
        const response = await fetch(url, {
            ...options,
            headers: { Accept: 'application/json', ...options.headers },
        });
        if (response.ok) return response.json();
        if (response.status === 409) throw new Error((await response.json()).message);
        if (response.status === 419 || response.status === 401) throw new Error('Sesi berakhir. Muat ulang halaman dan masuk kembali.');
        throw new Error('Permintaan gagal. Silakan coba lagi.');
    }

    function setFormVisible(visible) {
        form.hidden = !visible;
        saveButtons.forEach(button => { button.hidden = !visible; });
    }

    function renderHistory(result) {
        find('history-section').hidden = result.history.length === 0;
        find('history').replaceChildren(...result.history.map(entry => {
            const item = document.createElement('li');
            const heading = document.createElement('strong');
            const actions = document.createElement('p');
            const status = entry.status_penanganan === 'selesai' ? 'Catatan ditutup (bukan izin penyajian)' : 'Dalam penanganan';
            heading.textContent = `${entry.petugas} · ${entry.waktu} · ${status}`;
            actions.textContent = entry.tindakan.join(', ');
            item.append(heading, actions);
            if (entry.catatan) {
                const note = document.createElement('p');
                note.textContent = entry.catatan;
                item.append(note);
            }
            return item;
        }));
    }

    function renderRecommendation(recommendation) {
        const badge = find('reading-status');
        badge.className = `badge ${recommendation.tone}`;
        badge.textContent = recommendation.label;
        find('headline').textContent = recommendation.headline;
        find('limitations').textContent = recommendation.limitations;
        find('completion-notice').textContent = recommendation.completion_notice;
        find('rule').textContent = `Aturan: ${recommendation.rule_id} · Versi ${recommendation.rule_version}`;
        find('rationale').textContent = recommendation.rationale;
        find('guidance').replaceChildren(...recommendation.guidance.map(text => {
            const item = document.createElement('li');
            item.textContent = text;
            return item;
        }));
        find('references').replaceChildren(...recommendation.references.map(reference => {
            const item = document.createElement('li');
            const link = document.createElement('a');
            link.href = reference.url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = `[${reference.id}] ${reference.title}`;
            item.append(link, document.createTextNode(` — ${reference.scope}`));
            return item;
        }));
        find('steps').replaceChildren(...recommendation.steps.map(step => {
            const item = document.createElement('li');
            item.textContent = step;
            return item;
        }));
        find('actions').replaceChildren(...Object.entries(recommendation.actions).map(([code, text]) => {
            const label = document.createElement('label');
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'tindakan';
            checkbox.value = code;
            label.append(checkbox, document.createTextNode(text));
            return label;
        }));
        find('recommendation').hidden = false;
    }

    async function open({ reading, trigger, fresh = false }) {
        if (dialog.open) {
            if (fresh) queued = { reading, trigger, fresh };
            return;
        }

        const entry = { reading, trigger, url: dialog.dataset.url.replace('/0/', `/${reading.id}/`) };
        current = entry;
        form.reset();
        setFormVisible(false);
        optionalStart.hidden = true;
        footerDismiss.textContent = 'Tutup';
        footerDismiss.classList.remove('follow-up-primary');
        find('recommendation').hidden = true;
        find('history-section').hidden = true;
        find('reading-date').textContent = reading.date;
        ['nh3', 'temp', 'hum'].forEach(key => { find(`reading-${key}`).textContent = reading[key] ?? '–'; });
        message.textContent = 'Memuat rekomendasi…';
        dialog.showModal();

        try {
            const result = await request(entry.url);
            if (current !== entry || !dialog.open) return;
            entry.requestId = result.request_id;
            renderRecommendation(result.recommendation);
            renderHistory(result);
            message.textContent = '';

            if (result.status_penanganan !== 'selesai') {
                const optional = fresh && result.recommendation.tone === 'normal';
                optionalStart.hidden = !optional;
                footerDismiss.textContent = optional ? 'Lanjutkan' : 'Catat nanti';
                footerDismiss.classList.toggle('follow-up-primary', optional);
                setFormVisible(!optional);
            }
        } catch (error) {
            if (current === entry && dialog.open) message.textContent = error.message;
        }
    }

    optionalStart.addEventListener('click', () => {
        optionalStart.hidden = true;
        footerDismiss.textContent = 'Catat nanti';
        footerDismiss.classList.remove('follow-up-primary');
        setFormVisible(true);
        find('actions').querySelector('input')?.focus();
    });
    dismissButtons.forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('cancel', event => { if (saving) event.preventDefault(); });
    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        current?.trigger?.focus();
        current = null;
        const pending = queued;
        queued = null;
        if (pending) open(pending);
    });
    document.addEventListener('sensor:follow-up', event => open(event.detail));

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving || !current) return;

        const data = new FormData(form);
        const actions = data.getAll('tindakan');
        if (actions.length === 0) {
            message.textContent = 'Pilih setidaknya satu tindakan yang sudah dilakukan.';
            find('actions').querySelector('input')?.focus();
            return;
        }

        const status = event.submitter?.value ?? 'dalam_penanganan';
        const payload = {
            request_id: current.requestId,
            tindakan: actions,
            catatan: data.get('catatan'),
            status_penanganan: status,
        };
        saving = true;
        fields.disabled = true;
        [...saveButtons, ...dismissButtons].forEach(button => { button.disabled = true; });
        message.textContent = 'Menyimpan catatan…';

        try {
            const result = await request(current.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(payload),
            });
            current.requestId = result.request_id;
            form.reset();
            renderHistory(result);
            const done = result.status_penanganan === 'selesai';
            setFormVisible(!done);
            footerDismiss.textContent = 'Tutup';
            message.textContent = done ? 'Catatan tindak lanjut ditutup. Ini bukan pernyataan pangan aman atau izin penyajian.' : 'Progres tindak lanjut tersimpan.';
            document.dispatchEvent(new CustomEvent('sensor:follow-up-saved', {
                detail: { id: current.reading.id, status: result.status_penanganan },
            }));
        } catch (error) {
            message.textContent = error.message;
        } finally {
            saving = false;
            fields.disabled = false;
            [...saveButtons, ...dismissButtons].forEach(button => { button.disabled = false; });
            if (form.hidden) footerDismiss.focus();
        }
    });
}
