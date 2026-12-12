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
        if (response.status === 422) {
            const result = await response.json();
            throw new Error(Object.values(result.errors ?? {}).flat()[0] ?? result.message);
        }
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
            Object.entries(entry.hasil_tindakan ?? {}).forEach(([code, result]) => {
                const detail = document.createElement('p');
                const index = entry.action_codes.indexOf(code);
                const label = entry.tindakan[index] ?? code;
                detail.textContent = `${label}: ${result.catatan}${result.suhu_c != null ? ` · Suhu pangan: ${result.suhu_c} °C` : ''}`;
                item.append(detail);
            });
            if (entry.catatan) {
                const note = document.createElement('p');
                note.textContent = entry.catatan;
                item.append(note);
            }
            return item;
        }));
    }

    function selectedActions() {
        return [...find('actions').querySelectorAll('[data-action-code][aria-pressed="true"]')].map(button => button.dataset.actionCode);
    }

    function actionResultValid(code) {
        const note = find('actions').querySelector(`[data-result-code="${code}"]`);
        const temperature = find('actions').querySelector(`[data-temperature-code="${code}"]`);
        return Boolean(note?.value.trim()) && note.checkValidity() && (!temperature || (temperature.value !== '' && temperature.checkValidity()));
    }

    function updateCompletion() {
        const selected = selectedActions();
        const required = current?.requiredActions ?? [];
        const completed = required.filter(code => selected.includes(code) && actionResultValid(code)).length;
        find('action-progress').textContent = `${completed} dari ${required.length} langkah wajib dikonfirmasi`;
        dialog.querySelector('[data-save][value="selesai"]').disabled = saving || completed !== required.length;
    }

    function restoreActions(history) {
        const completed = new Set(history.flatMap(entry => entry.action_codes ?? []));
        find('actions').querySelectorAll('[data-action-code]').forEach(button => {
            const confirmed = completed.has(button.dataset.actionCode);
            button.setAttribute('aria-pressed', String(confirmed));
            button.textContent = confirmed ? '✓ Dikonfirmasi' : 'Sudah dilakukan';
            button.closest('.follow-up-task').classList.toggle('is-complete', confirmed);
            const panel = button.closest('.follow-up-task').querySelector('[data-result-panel]');
            panel.hidden = !confirmed;
            panel.querySelectorAll('input, textarea').forEach(input => { input.disabled = !confirmed; });
            const saved = history.map(entry => entry.hasil_tindakan?.[button.dataset.actionCode]).filter(Boolean).at(-1);
            if (saved) {
                panel.querySelector('textarea').value = saved.catatan ?? '';
                const temperature = panel.querySelector('input');
                if (temperature) temperature.value = saved.suhu_c ?? '';
            }
        });
        updateCompletion();
    }

    function renderRecommendation(recommendation) {
        const badge = find('reading-status');
        badge.className = `badge ${recommendation.tone}`;
        badge.textContent = recommendation.label;
        find('headline').textContent = recommendation.headline;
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
        current.requiredActions = recommendation.required_actions;
        const orderedCodes = [...recommendation.required_actions, ...Object.keys(recommendation.actions).filter(code => !recommendation.required_actions.includes(code))];
        find('actions').replaceChildren(...orderedCodes.map((code, index) => {
            const required = recommendation.required_actions.includes(code);
            const card = document.createElement('div');
            card.className = 'follow-up-task';
            const number = document.createElement('span');
            number.className = 'follow-up-task-number';
            number.textContent = required ? String(index + 1).padStart(2, '0') : '+';
            number.setAttribute('aria-hidden', 'true');
            const content = document.createElement('div');
            const label = document.createElement('strong');
            label.textContent = recommendation.actions[code];
            const hint = document.createElement('small');
            hint.textContent = required ? 'Wajib sebelum tindak lanjut ditutup' : 'Tambahan — hanya jika dilakukan sesuai kondisi / SOP';
            content.append(label, hint);
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.actionCode = code;
            button.setAttribute('aria-pressed', 'false');
            button.setAttribute('aria-label', `Konfirmasi: ${recommendation.actions[code]}`);
            button.textContent = 'Sudah dilakukan';
            const resultPanel = document.createElement('div');
            resultPanel.dataset.resultPanel = '';
            resultPanel.className = 'follow-up-result';
            resultPanel.hidden = true;
            const resultLabel = document.createElement('label');
            resultLabel.textContent = 'Hasil pelaksanaan (wajib)';
            const resultInput = document.createElement('textarea');
            resultInput.dataset.resultCode = code;
            resultInput.disabled = true;
            resultInput.maxLength = 1000;
            resultInput.rows = 2;
            const prompts = {
                periksa_makanan: 'Catat kondisi daging/makanan: perubahan warna, tekstur, lendir, atau tanda kerusakan. Jangan mencicipi.',
                periksa_penyimpanan: 'Catat waktu selesai dimasak, lama penyimpanan, dan kondisi penyimpanan. Tulis bila tidak diketahui.',
                ukur_suhu_pangan: 'Catat alat ukur, waktu, dan bagian makanan yang diukur; bukan suhu udara dari sensor.',
                tunda_konsumsi: 'Catat waktu penyajian dihentikan dan tray yang ditahan.',
                pisahkan_makanan: 'Catat lokasi tray yang dipisahkan dan label penahanannya.',
                hubungi_penanggung_jawab: 'Catat penerima laporan, waktu, dan arahan yang diberikan.',
                lanjutkan_pemantauan: 'Catat rencana pemantauan dan kondisi penyimpanan; jika sudah dibuang, jelaskan bahwa pemantauan dihentikan.',
                buang_makanan: 'Catat alasan, waktu, dan pelaksanaan pembuangan sesuai SOP.',
                periksa_sensor: 'Catat pemeriksaan perangkat dan kondisi box pengukuran.',
            };
            resultInput.placeholder = prompts[code] ?? 'Tuliskan hasil tindakan yang benar-benar dilakukan.';
            resultInput.addEventListener('input', updateCompletion);
            resultLabel.append(resultInput);
            resultPanel.append(resultLabel);
            if (code === 'ukur_suhu_pangan') {
                const temperatureLabel = document.createElement('label');
                temperatureLabel.textContent = 'Suhu pangan terukur (°C)';
                const temperature = document.createElement('input');
                temperature.disabled = true;
                temperature.type = 'number';
                temperature.min = '-50';
                temperature.max = '150';
                temperature.step = 'any';
                temperature.dataset.temperatureCode = code;
                temperature.addEventListener('input', updateCompletion);
                temperatureLabel.append(temperature);
                resultPanel.append(temperatureLabel);
            }
            button.addEventListener('click', () => {
                const completed = button.getAttribute('aria-pressed') !== 'true';
                button.setAttribute('aria-pressed', String(completed));
                button.textContent = completed ? '✓ Dikonfirmasi' : 'Sudah dilakukan';
                card.classList.toggle('is-complete', completed);
                resultPanel.hidden = !completed;
                resultPanel.querySelectorAll('input, textarea').forEach(input => { input.disabled = !completed; });
                if (completed) resultInput.focus();
                updateCompletion();
            });
            card.append(number, content, button, resultPanel);
            return card;
        }));
        updateCompletion();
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
        find('rescan').hidden = true;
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
            restoreActions(result.history);
            renderHistory(result);
            message.textContent = '';

            find('rescan').hidden = result.status_penanganan !== 'selesai';
            if (result.status_penanganan !== 'selesai') {
                footerDismiss.textContent = 'Catat nanti';
                setFormVisible(true);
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
        find('actions').querySelector('button')?.focus();
    });
    find('rescan').addEventListener('click', () => {
        if (saving) return;
        const monitor = document.getElementById('btn-toggle-monitor');
        if (!monitor || monitor.disabled) {
            message.textContent = 'Pemindaian sedang berlangsung. Tunggu hasil atau periksa status perangkat.';
            return;
        }
        if (!confirm('Siapkan tray yang sama untuk pengukuran ulang sesuai prosedur perangkat. Hasil baru tidak mengubah status deteksi sebelumnya. Mulai deteksi?')) return;
        dialog.close();
        monitor.click();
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
        const actions = selectedActions();
        if (actions.length === 0) {
            message.textContent = 'Konfirmasi setidaknya satu tindakan yang benar-benar sudah dilakukan.';
            find('actions').querySelector('button')?.focus();
            return;
        }

        const status = event.submitter?.value ?? 'dalam_penanganan';
        if (status === 'selesai' && current.requiredActions.some(code => !actions.includes(code))) {
            message.textContent = 'Semua langkah wajib harus dikonfirmasi sebelum menutup tindak lanjut.';
            return;
        }
        const incomplete = actions.find(code => !actionResultValid(code));
        if (incomplete) {
            message.textContent = 'Lengkapi hasil pelaksanaan setiap tindakan yang dikonfirmasi, termasuk suhu pangan jika diukur.';
            find('actions').querySelector(`[data-result-code="${incomplete}"]`)?.focus();
            return;
        }
        const results = Object.fromEntries(actions.map(code => {
            const result = { catatan: find('actions').querySelector(`[data-result-code="${code}"]`).value.trim() };
            const temperature = find('actions').querySelector(`[data-temperature-code="${code}"]`);
            if (temperature) result.suhu_c = Number(temperature.value);
            return [code, result];
        }));
        const payload = {
            hasil_tindakan: results,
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
            restoreActions(result.history);
            renderHistory(result);
            const done = result.status_penanganan === 'selesai';
            setFormVisible(!done);
            find('rescan').hidden = !done;
            footerDismiss.textContent = 'Tutup';
            message.textContent = done ? 'Tindak lanjut tersimpan.' : 'Progres tindak lanjut tersimpan.';
            document.dispatchEvent(new CustomEvent('sensor:follow-up-saved', {
                detail: { id: current.reading.id, status: result.status_penanganan },
            }));
        } catch (error) {
            message.textContent = error.message;
        } finally {
            saving = false;
            fields.disabled = false;
            [...saveButtons, ...dismissButtons].forEach(button => { button.disabled = false; });
            updateCompletion();
            if (form.hidden) footerDismiss.focus();
        }
    });
}
