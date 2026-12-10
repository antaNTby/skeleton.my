/**
 * Клиентский модуль визуализатора схемы БД и контролов (/dev/schema-map)
 */
export class SchemaMapUI {
        constructor(gridEl) {
                this.grid = gridEl;
                this.filterInput = document.getElementById('tableFilter');
                this.columns = ['displayed', 'filter', 'search', 'sort', 'required'];
        }

        init() {
                this.initCardsState();
                this.bindFilterEvent();
                this.bindChangeEvents();
                this.bindSubmitEvents();
                this.bindBeforeUnload();
        }

        /**
         * Снимок состояния всех чекбоксов и селектов контролов внутри конкретной формы
         */
        getFormSnapshot(form) {
                const checkboxPart = Array.from(form.querySelectorAll(
                                'input[type="checkbox"][name]:not(:disabled)'))
                        .map((cb) => `${cb.name}:${cb.value}=${cb.checked ? '1' : '0'}`)
                        .join('|');

                const selectPart = Array.from(form.querySelectorAll('select[name^="controls["]'))
                        .map((sel) => `${sel.name}=${sel.value}`)
                        .join('|');

                return `${checkboxPart}||${selectPart}`;
        }

        /**
         * Инициализация начальных снимков и состояний мастер-чекбоксов при загрузке страницы
         */
        initCardsState() {
                this.grid.querySelectorAll('form').forEach((form) => {
                        form.dataset.initialState = this.getFormSnapshot(form);
                        const tableEl = form.querySelector('table');
                        if(tableEl) {
                                this.columns.forEach((col) => this.syncMasterCheckbox(tableEl,
                                        col));
                                this.syncAllTableCheckbox(tableEl);
                        }
                });
        }

        /**
         * Синхронизация мастер-чекбокса в шапке конкретной колонки
         */
        syncMasterCheckbox(tableEl, colName) {
                const master = tableEl.querySelector(`.js-toggle-col[data-col="${colName}"]`);
                const items = Array.from(tableEl.querySelectorAll(
                        `input[data-col-item="${colName}"]:not(:disabled)`));

                if(!master || items.length === 0) return;

                const checkedCount = items.filter((cb) => cb.checked).length;
                master.checked = checkedCount === items.length;
                master.indeterminate = checkedCount > 0 && checkedCount < items.length;
        }

        /**
         * Синхронизация общего чекбокса всей таблицы
         */
        syncAllTableCheckbox(tableEl) {
                const masterAll = tableEl.querySelector('.js-toggle-all');
                const allItems = Array.from(tableEl.querySelectorAll('input[data-col-item]:not(:disabled)'));

                if(!masterAll || allItems.length === 0) return;

                const checkedCount = allItems.filter((cb) => cb.checked).length;
                masterAll.checked = checkedCount === allItems.length;
                masterAll.indeterminate = checkedCount > 0 && checkedCount < allItems.length;
        }

        /**
         * Проверка наличия несохранённых изменений и подсветка карточки/кнопки
         */
        updateDirtyState(form) {
                if(!form) return;

                const isDirty = this.getFormSnapshot(form) !== form.dataset.initialState;
                const btnSave = form.querySelector('button[type="submit"][data-operation="save"]');
                const btnSync = form.querySelector('button[type="submit"][data-operation="sync-table"]');

                form.classList.toggle('border-danger', isDirty);
                form.classList.toggle('border-2', isDirty);

                if(btnSave && !btnSave.disabled) {
                        btnSave.classList.remove('btn-success', 'btn-outline-danger');
                        if(isDirty) {
                                btnSave.classList.remove('btn-outline-secondary');
                                btnSave.classList.add('btn-danger');
                                btnSave.textContent = 'Сохранить *';
                        } else {
                                btnSave.classList.remove('btn-danger');
                                btnSave.classList.add('btn-outline-secondary');
                                btnSave.textContent = 'Сохранить';
                        }
                }

                if(btnSync) {
                        btnSync.classList.remove('btn-danger', 'btn-success', 'btn-outline-danger');
                        btnSync.classList.add('btn-outline-secondary');
                }
        }

        /**
         * Фильтрация карточек таблиц по названию
         */
        bindFilterEvent() {
                if(!this.filterInput) return;

                this.filterInput.addEventListener('input', (e) => {
                        const query = e.target.value.toLowerCase().trim();
                        this.grid.querySelectorAll('.table-card-col').forEach((col) => {
                                const name = (col.dataset.table || '').toLowerCase();
                                col.classList.toggle('d-none', !name.includes(
                                        query));
                        });
                });
        }

        /**
         * Обработка изменений чекбоксов и селектов выбора контрола
         */
        bindChangeEvents() {
                this.grid.addEventListener('change', (e) => {
                        const target = e.target;
                        const form = target.closest('form');
                        const tableEl = target.closest('table');

                        if(!form || !tableEl) return;

                        if(target.classList.contains('js-toggle-all')) {
                                tableEl.querySelectorAll('input[data-col-item]:not(:disabled)')
                                        .forEach((cb) => {
                                                cb.checked = target.checked;
                                        });
                                target.indeterminate = false;

                                tableEl.querySelectorAll('.js-toggle-col').forEach((master) => {
                                        master.checked = target.checked;
                                        master.indeterminate = false;
                                });
                        } else if(target.classList.contains('js-toggle-col')) {
                                const colName = target.dataset.col;
                                tableEl.querySelectorAll(
                                        `input[data-col-item="${colName}"]:not(:disabled)`
                                ).forEach((cb) => {
                                        cb.checked = target.checked;
                                });
                                target.indeterminate = false;
                                this.syncAllTableCheckbox(tableEl);
                        } else if(target.matches('input[data-col-item]')) {
                                this.syncMasterCheckbox(tableEl, target.dataset.colItem);
                                this.syncAllTableCheckbox(tableEl);
                        }

                        this.updateDirtyState(form);
                });
        }
        /**
         * AJAX-сохранение и пересинхронизация карточки
         */
        bindSubmitEvents() {
                this.grid.addEventListener('submit', async (e) => {
                        const form = e.target;
                        if(!(form instanceof HTMLFormElement)) {
                                return;
                        }

                        e.preventDefault();

                        const submitter = e.submitter || form.querySelector(
                                'button[type="submit"][data-operation="save"]');
                        const operation = submitter ? submitter.getAttribute(
                                'data-operation') : 'save';
                        const isSyncAction = operation === 'sync-table';
                        const actionUrl = (submitter && submitter.getAttribute(
                                        'formaction')) ||
                                form.getAttribute('action') ||
                                '/dev/schema-map/update';

                        const btnSave = form.querySelector(
                                'button[type="submit"][data-operation="save"]');
                        const btnSync = form.querySelector(
                                'button[type="submit"][data-operation="sync-table"]'
                        );

                        if(btnSave) {
                                btnSave.disabled = true;
                        }
                        if(btnSync) {
                                btnSync.disabled = true;
                        }

                        if(submitter) {
                                submitter.classList.remove('btn-danger',
                                        'btn-outline-danger', 'btn-success');
                                submitter.classList.add('btn-outline-secondary');
                                submitter.textContent = isSyncAction ? 'Загружаю...' :
                                        'Сохранение...';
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

                                const contentType = response.headers.get('content-type') ||
                                        '';
                                if(!contentType.includes('application/json')) {
                                        const text = await response.text();
                                        throw new Error(
                                                `HTTP ${response.status}: ${text.slice(0, 120)}`
                                        );
                                }

                                const result = await response.json();
                                if(!response.ok || !result.success) {
                                        throw new Error(result.message ||
                                                'Ошибка при выполнении запроса'
                                        );
                                }

                                form.dataset.initialState = this.getFormSnapshot(form);
                                form.classList.remove('border-danger', 'border-2');

                                if(submitter) {
                                        submitter.classList.remove(
                                                'btn-outline-secondary',
                                                'btn-danger');
                                        submitter.classList.add('btn-success');
                                        submitter.textContent = isSyncAction ?
                                                '✓ Загружено' : '✓ Сохранено';
                                }

                                this.showToast(result.message || 'Изменения сохранены',
                                        'success');

                                if(isSyncAction) {
                                        setTimeout(() => {
                                                window.location.reload();
                                        }, 600);
                                        return;
                                }

                                setTimeout(() => {
                                        if(btnSave) {
                                                btnSave.disabled =
                                                        false;
                                        }
                                        if(btnSync) {
                                                btnSync.disabled =
                                                        false;
                                        }
                                        this.updateDirtyState(form);
                                }, 1500);
                        } catch (err) {
                                console.error(err);
                                if(btnSave) {
                                        btnSave.disabled = false;
                                }
                                if(btnSync) {
                                        btnSync.disabled = false;
                                }

                                if(submitter) {
                                        submitter.classList.remove(
                                                'btn-outline-secondary',
                                                'btn-danger', 'btn-success');
                                        submitter.classList.add('btn-outline-danger');
                                        submitter.textContent = 'Ошибка';
                                }

                                this.showToast(
                                        `Не удалось выполнить операцию: ${err.message}`,
                                        'danger');
                        }
                });
        }
        /**
         * Предупреждение при попытке закрыть/обновить страницу, если остались несохранённые карточки
         */
        bindBeforeUnload() {
                window.addEventListener('beforeunload', (e) => {
                        const forms = Array.from(this.grid.querySelectorAll('form'));
                        const hasUnsaved = forms.some((form) => {
                                return form.dataset.initialState !== undefined &&
                                        this.getFormSnapshot(form) !== form.dataset
                                        .initialState;
                        });

                        if(hasUnsaved) {
                                e.preventDefault();
                                e.returnValue = '';
                        }
                });
        }

        /**
         * Всплывающее уведомление в стиле flashes.tpl.html
         */
        showToast(message, type = 'success') {
                let container = document.getElementById('flashContainer');
                if(!container) {
                        container = document.createElement('div');
                        container.id = 'flashContainer';
                        container.className =
                                'flash-container position-fixed bottom-0 start-50 translate-middle-x mb-3';
                        container.style.zIndex = '1080';
                        container.style.width = 'min(440px, 92vw)';
                        document.body.appendChild(container);
                }

                const icon = type === 'success' ? 'bi-check-circle' : 'bi-exclamation-octagon';
                const alertEl = document.createElement('div');
                alertEl.className =
                        `alert alert-${type} alert-dismissible show d-flex align-items-center shadow-lg user-select-none mb-2`;
                alertEl.setAttribute('role', 'alert');

                const iconEl = document.createElement('i');
                iconEl.className = `bi ${icon} fs-4 px-1 me-3 d-inline-block`;

                const textEl = document.createElement('div');
                textEl.className = 'flex-grow-1 fs-6 text-break fw-normal';
                textEl.textContent = message;

                const closeBtn = document.createElement('button');
                closeBtn.type = 'button';
                closeBtn.className = 'btn-close';
                closeBtn.setAttribute('data-bs-dismiss', 'alert');
                closeBtn.setAttribute('aria-label', 'Закрыть');

                alertEl.appendChild(iconEl);
                alertEl.appendChild(textEl);
                alertEl.appendChild(closeBtn);
                container.appendChild(alertEl);

                setTimeout(() => {
                        if(document.contains(alertEl)) {
                                alertEl.remove();
                        }
                }, 3500);
        }
}

document.addEventListener('DOMContentLoaded', () => {
        const gridEl = document.getElementById('tablesGrid');
        if(gridEl) {
                const ui = new SchemaMapUI(gridEl);
                ui.init();
        }
});
