import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import QRCode from 'qrcode';

window.Alpine = Alpine;
window.Chart = Chart;
window.QRCode = QRCode;

// Searchable remote select (students / employees etc.)
Alpine.data('remoteSelect', (url, name, initialId, initialLabel, required = false) => ({
    url, name, required,
    value: initialId || '',
    label: initialLabel || '',
    q: '', open: false, items: [], loading: false,
    async search() {
        this.loading = true;
        try {
            const r = await fetch(this.url + '?q=' + encodeURIComponent(this.q), { headers: { 'Accept': 'application/json' } });
            this.items = await r.json();
        } catch (e) { this.items = []; }
        this.loading = false;
    },
    pick(it) { this.value = it.id; this.label = it.text; this.open = false; this.q = ''; this.$dispatch('picked', { name: this.name, item: it }); },
    clear() { this.value = ''; this.label = ''; },
}));

// Dependent dropdowns: <select data-depends="school_class_id"> options carry data-parent="id"
function initDependents(root = document) {
    root.querySelectorAll('select[data-depends]').forEach((sel) => {
        const form = sel.closest('form') || document;
        const parent = form.querySelector(`[name="${sel.dataset.depends}"]`);
        if (!parent) return;
        const all = Array.from(sel.options).map((o) => o.cloneNode(true));
        const apply = () => {
            const pv = parent.value;
            const current = sel.value;
            sel.innerHTML = '';
            all.forEach((o) => {
                if (!o.value || !o.dataset.parent || !pv || o.dataset.parent === pv) sel.appendChild(o.cloneNode(true));
            });
            sel.value = Array.from(sel.options).some((o) => o.value === current) ? current : '';
        };
        parent.addEventListener('change', apply);
        apply();
    });
}

function initQr(root = document) {
    root.querySelectorAll('[data-qr]').forEach((el) => {
        if (el.dataset.done) return;
        el.dataset.done = 1;
        QRCode.toDataURL(el.dataset.qr, { margin: 0, width: parseInt(el.dataset.size || 120, 10) }).then((url) => {
            const img = document.createElement('img');
            img.src = url;
            img.style.width = '100%';
            img.style.height = '100%';
            el.appendChild(img);
        });
    });
}

window.copyTable = (id) => {
    const t = document.getElementById(id);
    if (!t) return;
    const rows = Array.from(t.querySelectorAll('tr')).map((tr) =>
        Array.from(tr.querySelectorAll('th,td')).filter((c) => !c.classList.contains('no-export')).map((c) => c.innerText.trim()).join('\t'));
    navigator.clipboard.writeText(rows.join('\n')).then(() => window.toast && window.toast('Copied'));
};

window.toast = (msg) => {
    const d = document.createElement('div');
    d.className = 'fixed bottom-4 right-4 z-50 bg-slate-900 text-white text-sm px-4 py-2 rounded-lg shadow-lg';
    d.textContent = msg;
    document.body.appendChild(d);
    setTimeout(() => d.remove(), 2000);
};

document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.dataset.confirm && !window.confirm(f.dataset.confirm)) e.preventDefault();
});

document.addEventListener('DOMContentLoaded', () => {
    initDependents();
    initQr();
    // "check all" boxes
    document.querySelectorAll('[data-check-all]').forEach((cb) => cb.addEventListener('change', () => {
        document.querySelectorAll(cb.dataset.checkAll).forEach((x) => { x.checked = cb.checked; });
    }));
    if (document.body.dataset.autoprint) setTimeout(() => window.print(), 600);
});

window.initQr = initQr;
Alpine.start();
