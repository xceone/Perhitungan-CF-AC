'use strict';

document.querySelectorAll('[data-toggle-password]').forEach(button => {
    const input = document.getElementById(button.dataset.togglePassword);
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        const label = input.labels[0].textContent.toLowerCase();
        button.setAttribute('aria-label', (show ? 'Sembunyikan ' : 'Tampilkan ') + label);
    });
});

const loginForm = document.getElementById('login-form');
if (loginForm) {
    const username = loginForm.elements.username;
    const remember = loginForm.elements.remember;
    const key = 'sejuk-username-' + location.pathname;
    try {
        const saved = localStorage.getItem(key);
        if (saved && !username.value) username.value = saved;
        remember.checked = saved === username.value;
        remember.addEventListener('change', () => {
            if (!remember.checked) localStorage.removeItem(key);
        });
        loginForm.addEventListener('submit', () => {
            if (remember.checked) localStorage.setItem(key, username.value.trim());
            else localStorage.removeItem(key);
        });
    } catch {
        remember.parentElement.hidden = true;
    }
}

const consultation = document.getElementById('consultation');
if (consultation) {
    const warning = document.getElementById('selection-error');
    function updateCount() {
        const count = consultation.querySelectorAll('input[type="radio"]:checked:not([value="0"])').length;
        document.getElementById('chosen-count').textContent = count;
        if (count) warning.hidden = true;
        return count;
    }
    consultation.addEventListener('change', updateCount);
    window.addEventListener('pageshow', updateCount);
    consultation.addEventListener('reset', event => {
        event.preventDefault();
        consultation.querySelectorAll('input[type="radio"][value="0"]').forEach(input => input.checked = true);
        warning.hidden = true;
        updateCount();
    });
    consultation.addEventListener('submit', event => {
        if (!updateCount()) {
            event.preventDefault();
            warning.hidden = false;
        } else {
            consultation.querySelector('[type="submit"]').disabled = true;
        }
    });
    window.addEventListener('pageshow', () => {
        if (consultation.querySelector('.level')) consultation.querySelector('[type="submit"]').disabled = false;
    });
}

const printReport = document.getElementById('print-report');
if (printReport) {
    printReport.addEventListener('click', () => window.print());
    if (printReport.dataset.auto === '1') {
        window.addEventListener('load', async () => {
            await document.fonts.ready;
            window.print();
        });
    }
}

const editor = document.getElementById('editor');
if (editor) {
    const form = editor.querySelector('form');
    editor.addEventListener('show.bs.modal', event => {
        const trigger = event.relatedTarget;
        const record = trigger ? trigger.dataset.record : editor.dataset.invalid;
        const values = record ? JSON.parse(record) : {};
        const error = form.querySelector('.alert');
        if (error) error.hidden = Boolean(trigger);
        form.reset();
        for (const input of form.querySelectorAll('[name]')) {
            if (Object.hasOwn(values, input.name)) input.value = values[input.name];
        }
        form.elements.namedItem('id').value = values.id || '';
        form.elements.namedItem('action').value = values.id ? 'update' : 'create';
        editor.querySelector('.modal-title').textContent = (values.id ? 'Edit ' : 'Tambah ') + editor.dataset.name;
    });
    editor.addEventListener('shown.bs.modal', () => form.querySelector('.form-control, .form-select').focus());
    if (editor.dataset.invalid) bootstrap.Modal.getOrCreateInstance(editor).show();
}

const deleteModal = document.getElementById('deleteModal');
if (deleteModal) {
    deleteModal.addEventListener('show.bs.modal', event => {
        const { id, label } = event.relatedTarget.dataset;
        deleteModal.querySelector('[name="id"]').value = id;
        deleteModal.querySelector('[data-delete-label]').textContent = label;
    });
}

const simulator = document.getElementById('cf-simulator');
if (simulator) {
    const status = document.getElementById('sim-status');
    let requestId = 0;
    let pending;
    const selects = Array.from(simulator.querySelectorAll('.sim-select'));
    const rows = Array.from(simulator.querySelectorAll('.sim-row'));
    const searchInput = document.getElementById('sim-search');
    const searchEmpty = document.getElementById('sim-search-empty');
    const countBadge = document.getElementById('sim-count');
    const emptyBox = document.getElementById('sim-empty');
    const outputBox = document.getElementById('sim-output');
    const mainCode = document.getElementById('sim-main-code');
    const mainName = document.getElementById('sim-main-name');
    const mainPct = document.getElementById('sim-main-pct');
    const mainBar = document.getElementById('sim-main-bar');
    const mainWrap = document.getElementById('sim-main-progress-wrap');
    const mainSolution = document.getElementById('sim-main-solution');
    const othersWrap = document.getElementById('sim-others-wrap');
    const othersList = document.getElementById('sim-others');
    const stepsList = document.getElementById('sim-steps');
    const unmatchedBox = document.getElementById('sim-unmatched');

    const formatId = (num, digits = 2) => {
        const fixed = num.toFixed(digits);
        const trimmed = fixed.includes('.') ? fixed.replace(/\.?0+$/, '') : fixed;
        return trimmed.replace('.', ',');
    };

    async function renderSimulation() {
        const id = ++requestId;
        pending?.abort();
        status.hidden = true;
        outputBox.hidden = true;
        const selected = new Map();
        selects.forEach(select => {
            const val = parseFloat(select.value);
            const row = select.closest('.sim-row');
            if (row) row.classList.toggle('is-active', val > 0);
            if (val > 0) selected.set(select.dataset.symptom, val);
        });

        countBadge.textContent = selected.size + ' gejala dipilih';
        if (selected.size === 0) {
            emptyBox.hidden = false;
            outputBox.hidden = true;
            return;
        }

        pending = new AbortController();
        emptyBox.hidden = true;
        const body = new URLSearchParams({csrf_token: simulator.dataset.token});
        selected.forEach((value, code) => body.set('cf[' + code + ']', value));
        let data;
        try {
            const response = await fetch(simulator.dataset.endpoint, {method:'POST', body, signal:pending.signal});
            if (!response.ok) throw new Error();
            data = await response.json();
        } catch (err) {
            if (id !== requestId) return;
            data = {error: 'Simulasi gagal. Muat ulang halaman dan periksa koneksi.'};
        }
        if (id !== requestId) return;
        status.textContent = data.error || data.peringatan || '';
        status.hidden = !status.textContent;
        if (data.error) return;
        const ranked = data.hasil;
        const top = ranked[0];
        emptyBox.hidden = true;
        outputBox.hidden = false;

        mainCode.textContent = top.kode_komponen + ' · ' + top.kode_solusi;
        mainName.textContent = top.nama_komponen;
        mainPct.textContent = formatId(top.persentase) + '%';
        mainBar.style.width = Math.max(0, Math.min(top.persentase, 100)) + '%';
        mainWrap.setAttribute('aria-valuenow', String(top.persentase));

        document.getElementById('sim-main-why').textContent = top.penjelasan.alasan + ' ' + top.penjelasan.ringkasan;

        mainSolution.replaceChildren();
        top.solusi.split(/\r?\n/).map(s => s.trim()).filter(Boolean).forEach(line => {
            const li = document.createElement('li');
            li.textContent = line;
            mainSolution.appendChild(li);
        });

        othersList.replaceChildren();
        if (ranked.length > 1) {
            othersWrap.hidden = false;
            ranked.slice(1).forEach(comp => {
                const wrap = document.createElement('div');
                wrap.className = 'sim-rank-item';
                const row = document.createElement('div');
                row.className = 'sim-rank-row';
                const nameEl = document.createElement('span');
                nameEl.textContent = comp.kode_komponen + ' · ' + comp.nama_komponen;
                const pctEl = document.createElement('strong');
                pctEl.textContent = formatId(comp.persentase) + '%';
                row.append(nameEl, pctEl);

                const barOuter = document.createElement('div');
                barOuter.className = 'progress';
                const barInner = document.createElement('div');
                barInner.className = 'progress-bar';
                barInner.style.width = Math.max(0, Math.min(comp.persentase, 100)) + '%';
                barOuter.appendChild(barInner);

                const why = document.createElement('p');
                why.className = 'sim-why';
                why.textContent = comp.penjelasan.alasan + ' ' + comp.penjelasan.ringkasan;

                wrap.append(row, barOuter, why);
                othersList.appendChild(wrap);
            });
        } else {
            othersWrap.hidden = true;
        }

        stepsList.replaceChildren();
        top.langkah.forEach(step => {
            const li = document.createElement('li');
            const left = document.createElement('span');
            left.textContent = step.kode_gejala + ' (' + formatId(step.cf_pakar) + ' × ' + formatId(step.cf_user) + ')';
            const right = document.createElement('code');
            right.textContent = 'CF = ' + formatId(step.cf_gejala, 4) + ' → ' + formatId(step.persentase_step) + '%';
            li.append(left, right);
            stepsList.appendChild(li);
        });

        const unmatched = data.tanpa_aturan;
        if (unmatched.length > 0) {
            unmatchedBox.hidden = false;
            unmatchedBox.textContent = 'Gejala belum memiliki aturan CF: ' + unmatched.join(', ') + '.';
        } else {
            unmatchedBox.hidden = true;
        }
    }

    selects.forEach(select => select.addEventListener('change', renderSimulation));

    const resetBtn = document.getElementById('sim-reset');
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            selects.forEach(select => { select.value = '0'; });
            if (searchInput && searchInput.value) {
                searchInput.value = '';
                searchInput.dispatchEvent(new Event('input'));
            }
            renderSimulation();
        });
    }

    simulator.querySelectorAll('[data-sim-demo]').forEach(btn => {
        btn.addEventListener('click', () => {
            selects.forEach(select => { select.value = '0'; });
            const g01 = selects.find(s => s.dataset.symptom === 'G01');
            const g03 = selects.find(s => s.dataset.symptom === 'G03');
            if (g01 && g03) {
                g01.value = '0.5';
                g03.value = '1.0';
            } else {
                if (selects[0]) selects[0].value = '0.5';
                if (selects[1]) selects[1].value = '1.0';
            }
            if (searchInput && searchInput.value) {
                searchInput.value = '';
                searchInput.dispatchEvent(new Event('input'));
            }
            renderSimulation();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const term = searchInput.value.trim().toLowerCase();
            let visible = 0;
            rows.forEach(row => {
                const hit = !term || (row.dataset.search || '').includes(term);
                row.hidden = !hit;
                if (hit) visible++;
            });
            if (searchEmpty) searchEmpty.hidden = visible > 0;
        });
    }

    renderSimulation();
}
