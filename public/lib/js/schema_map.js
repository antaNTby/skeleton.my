import { showToast } from './utils/toast.js';
import { TableCheckboxSync } from './modules/table_checkbox_sync.js';

/**
 * Клиентский модуль визуализатора схемы БД и контролов (/dev/schema-map)
 */
export class SchemaMapUI {
    constructor(gridEl) {
        this.grid = gridEl;
        this.filterInput = document.getElementById('tableFilter');
        this.checkboxSync = new TableCheckboxSync(['displayed', 'filter', 'search', 'sort', 'required']);
    }

    init() {
        this.initCardsState();
        this.bindFilterEvent();
        this.bindChangeEvents();
        this.bindSubmitEvents();
        this.bindBeforeUnload();
    }

    getFormSnapshot(form) {
        const checkboxPart = Array.from(form.querySelectorAll('input[type="checkbox"][name]:not(:disabled)'))
            .map((cb) => `${cb.name}:${cb.value}=${cb.checked ? '1' : '0'}`)
            .join('|');

        const selectPart = Array.from(form.querySelectorAll('select[name^="controls["]'))
            .map((sel) => `${sel.name}=${sel.value}`)
            .join('|');

        return `${checkboxPart}||${selectPart}`;
    }

    initCardsState() {
        this.grid.querySelectorAll('form').forEach((form) => {
            form.dataset.initialState = this.getFormSnapshot(form);
            this.checkboxSync.initTable(form.querySelector('table'));
        });
    }

    updateDirtyState(form) {
        if (!form) {
            return;
        }

        const isDirty = this.getFormSnapshot(form) !== form.dataset.initialState;
        const btnSave = form.querySelector('button[type="submit"][data-operation="save"]');
        const btnSync = form.querySelector('button[type="submit"][data-operation="sync-table"]');

        form.classList.toggle('border-danger', isDirty);
        form.classList.toggle('border-2', isDirty);

        if (btnSave && !btnSave.disabled) {
            btnSave.classList.remove('btn-success', 'btn-outline-danger');
            if (isDirty) {
                btnSave.classList.remove('btn-outline-secondary');
                btnSave.classList.add('btn-danger');
                btnSave.textContent = 'Сохранить *';
            } else {
                btnSave.classList.remove('btn-danger');
                btnSave.classList.add('btn-outline-secondary');
                btnSave.textContent = 'Сохранить';
            }
        }

        if (btnSync) {
            btnSync.classList.remove('btn-danger', 'btn-success', 'btn-outline-danger');
            btnSync.classList.add('btn-outline-secondary');
        }
    }

    bindFilterEvent() {
        if (!this.filterInput) {
            return;
        }

        this.filterInput.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase().trim();
            this.grid.querySelectorAll('.table-card-col').forEach((col) => {
                const name = (col.dataset.table || '').toLowerCase();
                col.classList.toggle('d-none', !name.includes(query));
            });
        });
    }

    bindChangeEvents() {
        this.grid.addEventListener('change', (e) => {
            const form = e.target.closest('form');
            if (!form) {
                return;
            }

            this.checkboxSync.handleChange(e.target);
            this.updateDirtyState(form);
        });
    }

    bindSubmitEvents() {
        this.grid.addEventListener('submit', async (e) => {
            const form = e.target;
            if (!(form instanceof HTMLFormElement)) {
                return;
            }

            e.preventDefault();

            const submitter = e.submitter || form.querySelector('button[type="submit"][data-operation="save"]');
            const operation = submitter ? submitter.getAttribute('data-operation') : 'save';
            const isSyncAction = operation === 'sync-table';
            const actionUrl = (submitter && submitter.getAttribute('formaction'))
                || form.getAttribute('action')
                || '/dev/schema-map/update';

            const btnSave = form.querySelector('button[type="submit"][data-operation="save"]');
            const btnSync = form.querySelector('button[type="submit"][data-operation="sync-table"]');

            if (btnSave) btnSave.disabled = true;
            if (btnSync) btnSync.disabled = true;

            if (submitter) {
                submitter.classList.remove('btn-danger', 'btn-outline-danger', 'btn-success');
                submitter.classList.add('btn-outline-secondary');
                submitter.textContent = isSyncAction ? 'Загружаю...' : 'Сохранение...';
            }

            try {
                const response = await fetch(actionUrl, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });

                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    const text = await response.text();
                    throw new Error(`HTTP ${response.status}: ${text.slice(0, 120)}`);
                }

                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Ошибка при выполнении запроса');
                }

                form.dataset.initialState = this.getFormSnapshot(form);
                form.classList.remove('border-danger', 'border-2');

                if (submitter) {
                    submitter.classList.remove('btn-outline-secondary', 'btn-danger');
                    submitter.classList.add('btn-success');
                    submitter.textContent = isSyncAction ? '✓ Загружено' : '✓ Сохранено';
                }

                showToast(result.message || 'Изменения сохранены', 'success');

                if (isSyncAction) {
                    setTimeout(() => window.location.reload(), 600);
                    return;
                }

                setTimeout(() => {
                    if (btnSave) btnSave.disabled = false;
                    if (btnSync) btnSync.disabled = false;
                    this.updateDirtyState(form);
                }, 1500);
            } catch (err) {
                console.error(err);
                if (btnSave) btnSave.disabled = false;
                if (btnSync) btnSync.disabled = false;

                if (submitter) {
                    submitter.classList.remove('btn-outline-secondary', 'btn-danger', 'btn-success');
                    submitter.classList.add('btn-outline-danger');
                    submitter.textContent = 'Ошибка';
                }

                showToast(`Не удалось выполнить операцию: ${err.message}`, 'danger');
            }
        });
    }

    bindBeforeUnload() {
        window.addEventListener('beforeunload', (e) => {
            const forms = Array.from(this.grid.querySelectorAll('form'));
            const hasUnsaved = forms.some((form) => {
                return form.dataset.initialState !== undefined
                    && this.getFormSnapshot(form) !== form.dataset.initialState;
            });

            if (hasUnsaved) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const gridEl = document.getElementById('tablesGrid');
    if (gridEl) {
        const ui = new SchemaMapUI(gridEl);
        ui.init();
    }
});
