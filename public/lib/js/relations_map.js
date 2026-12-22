import { showToast } from './utils/toast.js';

/**
 * Клиентский модуль управления связями БД (RelationVisualizerController)
 */
export class RelationsMapUI {
    constructor(rootEl) {
        this.root = rootEl;
        this.tablesMeta = this.parseTablesMeta();

        this.srcSelect = this.root.querySelector('.js-src-table');
        this.dstSelect = this.root.querySelector('.js-dst-table');
        this.typeSelect = this.root.querySelector('.js-rel-type');
        this.fkSelect = this.root.querySelector('.js-fk-select');
        this.okSelect = this.root.querySelector('.js-ok-select');
        this.dfSelect = this.root.querySelector('.js-df-select');
        this.nameInput = this.root.querySelector('.js-rel-name');
        this.tableFilter = document.getElementById('relationTableFilter');
    }

    init() {
        this.bindCreateFormEvents();
        this.bindFilterEvents();
        this.bindAjaxSubmitEvents();
    }

    parseTablesMeta() {
        const raw = this.root.getAttribute('data-tables-meta') || '{}';
        try {
            return JSON.parse(raw);
        } catch (e) {
            console.error('Ошибка парсинга data-tables-meta:', e);
            return {};
        }
    }

    bindCreateFormEvents() {
        if (this.nameInput) {
            this.nameInput.addEventListener('input', () => {
                this.nameInput.dataset.touched = '1';
            });
        }

        const onTableOrTypeChange = () => this.refreshCreateFormColumns();

        if (this.srcSelect) this.srcSelect.addEventListener('change', onTableOrTypeChange);
        if (this.dstSelect) this.dstSelect.addEventListener('change', onTableOrTypeChange);
        if (this.typeSelect) this.typeSelect.addEventListener('change', onTableOrTypeChange);
    }

    refreshCreateFormColumns() {
        const srcTbl = this.srcSelect ? this.srcSelect.value : '';
        const dstTbl = this.dstSelect ? this.dstSelect.value : '';
        const relType = this.typeSelect ? this.typeSelect.value : 'belongsTo';

        const srcCols = (srcTbl && this.tablesMeta[srcTbl]) ? this.tablesMeta[srcTbl].fields : [];
        const dstCols = (dstTbl && this.tablesMeta[dstTbl]) ? this.tablesMeta[dstTbl].fields : [];

        if (relType === 'belongsTo') {
            this.fillSelect(this.fkSelect, srcCols, '');
            this.fillSelect(this.okSelect, dstCols, 'id');
        } else {
            this.fillSelect(this.fkSelect, dstCols, '');
            this.fillSelect(this.okSelect, srcCols, 'id');
        }

        const preferredNames = ['name', 'short_name', 'full_name', 'title', 'username', 'number'];
        const preferredDf = dstCols.find((c) => preferredNames.indexOf(c) !== -1) || dstCols[0] || '';
        this.fillSelect(this.dfSelect, dstCols, preferredDf);

        if (this.dfSelect) {
            this.dfSelect.disabled = (relType !== 'belongsTo');
        }

        if (this.nameInput && dstTbl && !this.nameInput.dataset.touched) {
            this.nameInput.value = dstTbl.replace(/^_+/, '');
        }
    }

    fillSelect(selectEl, items, defaultVal) {
        if (!selectEl) return;
        selectEl.innerHTML = '';

        for (let i = 0; i < items.length; i++) {
            const col = items[i];
            const opt = document.createElement('option');
            opt.value = col;
            opt.textContent = col;
            if (defaultVal && col === defaultVal) {
                opt.selected = true;
            }
            selectEl.appendChild(opt);
        }
    }

    bindFilterEvents() {

        if (!this.tableFilter) return;

        this.tableFilter.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase().trim();
            const cards = this.root.querySelectorAll('.js-rel-table-card');

            for (let i = 0; i < cards.length; i++) {
                const name = (cards[i].dataset.table || '').toLowerCase();
                cards[i].classList.toggle('d-none', name.indexOf(query) === -1);
            }
        });
    }

    bindAjaxSubmitEvents() {
        this.root.addEventListener('submit', async (e) => {
            const form = e.target;
            if (!form || !form.classList) return;

            if (form.classList.contains('js-relation-form')) {
                e.preventDefault();
                await this.handleSaveRelation(form);
                return;
            }

            if (form.classList.contains('js-delete-rel-form')) {
                e.preventDefault();
                await this.handleDeleteRelation(form);
            }
        });
    }

    async handleSaveRelation(form) {
        const btn = form.querySelector('button[type="submit"]')
            || document.querySelector(`button[form="${form.id}"]`);

        if (btn) btn.disabled = true;

        try {
            const resp = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            const data = await resp.json();
            if (!resp.ok || !data.success) {
                throw new Error(data.message || 'Ошибка сохранения');
            }

            showToast(data.message || 'Связь сохранена', 'success');

            if (form.dataset.reload === '1') {
                setTimeout(() => window.location.reload(), 600);
                return;
            }

            if (btn) {
                btn.disabled = false;
                btn.classList.remove('btn-outline-secondary', 'btn-outline-danger');
                btn.classList.add('btn-success');

                setTimeout(() => {
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-outline-secondary');
                }, 1500);
            }
        } catch (err) {
            if (btn) {
                btn.disabled = false;
                btn.classList.remove('btn-outline-secondary');
                btn.classList.add('btn-outline-danger');
            }
            showToast(err.message, 'danger');
        }
    }

    async handleDeleteRelation(form) {
        if (!confirm('Удалить эту связь?')) return;

        try {
            const resp = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            const data = await resp.json();
            if (!resp.ok || !data.success) {
                throw new Error(data.message || 'Ошибка удаления');
            }

            showToast(data.message || 'Связь удалена', 'warning');

            const row = form.closest('tr');
            if (row) {
                row.remove();
            } else {
                setTimeout(() => window.location.reload(), 600);
            }
        } catch (err) {
            showToast(err.message, 'danger');
        }
    }
}


// public/lib/js/relations_map.js
const initRelationsMap = () => {
    const appEl = document.getElementById('relationsApp');
    if (appEl) {
        const ui = new RelationsMapUI(appEl);
        ui.init();
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initRelationsMap);
} else {
    initRelationsMap();
}
