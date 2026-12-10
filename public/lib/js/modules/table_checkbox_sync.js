/**
 * Управление мастер-чекбоксами колонок и общим чекбоксом таблицы (включая indeterminate)
// table_checkbox_sync.js
 */
export class TableCheckboxSync {
    constructor(columns = ['displayed', 'filter', 'search', 'sort', 'required']) {
        this.columns = columns;
    }

    /**
     * Первичная синхронизация всех мастер-чекбоксов при загрузке страницы
     */
    initTable(tableEl) {
        if (!tableEl) {
            return;
        }
        this.columns.forEach((col) => this.syncColumnMaster(tableEl, col));
        this.syncTableMaster(tableEl);
    }

    /**
     * Обработка клика по любому чекбоксу внутри таблицы.
     * Возвращает true, если изменение обработано.
     */
    handleChange(target) {
        const tableEl = target.closest('table');
        if (!tableEl) {
            return false;
        }

        if (target.classList.contains('js-toggle-all')) {
            this.toggleAll(tableEl, target.checked);
            target.indeterminate = false;
            return true;
        }

        if (target.classList.contains('js-toggle-col')) {
            const colName = target.dataset.col;
            if (colName) {
                this.toggleColumn(tableEl, colName, target.checked);
                target.indeterminate = false;
                this.syncTableMaster(tableEl);
            }
            return true;
        }

        if (target.matches('input[data-col-item]')) {
            this.syncColumnMaster(tableEl, target.dataset.colItem);
            this.syncTableMaster(tableEl);
            return true;
        }

        return false;
    }

    toggleAll(tableEl, isChecked) {
        tableEl.querySelectorAll('input[data-col-item]:not(:disabled)').forEach((cb) => {
            cb.checked = isChecked;
        });

        tableEl.querySelectorAll('.js-toggle-col').forEach((master) => {
            master.checked = isChecked;
            master.indeterminate = false;
        });
    }

    toggleColumn(tableEl, colName, isChecked) {
        tableEl.querySelectorAll(`input[data-col-item="${colName}"]:not(:disabled)`).forEach((cb) => {
            cb.checked = isChecked;
        });
    }

    syncColumnMaster(tableEl, colName) {
        const master = tableEl.querySelector(`.js-toggle-col[data-col="${colName}"]`);
        const items = Array.from(tableEl.querySelectorAll(`input[data-col-item="${colName}"]:not(:disabled)`));

        if (!master || items.length === 0) {
            return;
        }

        const checkedCount = items.filter((cb) => cb.checked).length;
        master.checked = checkedCount === items.length;
        master.indeterminate = checkedCount > 0 && checkedCount < items.length;
    }

    syncTableMaster(tableEl) {
        const masterAll = tableEl.querySelector('.js-toggle-all');
        const allItems = Array.from(tableEl.querySelectorAll('input[data-col-item]:not(:disabled)'));

        if (!masterAll || allItems.length === 0) {
            return;
        }

        const checkedCount = allItems.filter((cb) => cb.checked).length;
        masterAll.checked = checkedCount === allItems.length;
        masterAll.indeterminate = checkedCount > 0 && checkedCount < allItems.length;
    }
}

