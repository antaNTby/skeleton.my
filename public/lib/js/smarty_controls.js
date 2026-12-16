// public/lib/js/smarty_controls.js
// smarty_controls.js

/**
 * Клиентский модуль обслуживания компонентов App\Classes\SmartyControl
 */
export class SmartyControls {
        static initialized = false;

        static init(root = document) {
                this.syncIndeterminate(root);

                if(this.initialized) {
                        return;
                }
                this.initialized = true;

                this.bindSearchSelectEvents();
                this.bindUnpMaskEvents();
                this.bindDatetimeEvents();
                this.bindInlineSaveEvents();
        }

        /**
         * 1. Установка состояния indeterminate для чекбоксов и свитчей
         */
        static syncIndeterminate(root = document) {
                const items = root.querySelectorAll('.indeterminate-checkbox[data-indeterminate="1"]');
                for(let i = 0; i < items.length; i++) {
                        items[i].indeterminate = true;
                }
        }

        /**
         * 2. Логика для select_search (поиск, выбор, навигация клавиатурой)
         */
        static bindSearchSelectEvents() {
                // Автофокус на поле поиска при открытии dropdown
                document.addEventListener('shown.bs.dropdown', (e) => {
                        const wrapper = e.target.closest('[data-search-select]');
                        if(!wrapper) return;

                        const searchInput = wrapper.querySelector('.js-ss-search');
                        if(searchInput) {
                                searchInput.value = '';
                                this.filterSearchSelect(wrapper, '');
                                searchInput.focus();
                        }
                });

                // Фильтрация при вводе текста
                document.addEventListener('input', (e) => {
                        if(!e.target.classList.contains('js-ss-search')) return;
                        const wrapper = e.target.closest('[data-search-select]');
                        if(!wrapper) return;

                        this.filterSearchSelect(wrapper, e.target.value);
                });

                // Навигация стрелками и выбор по Enter внутри поиска
                document.addEventListener('keydown', (e) => {
                        if(!e.target.classList.contains('js-ss-search')) return;
                        const wrapper = e.target.closest('[data-search-select]');
                        if(!wrapper) return;

                        const visibleOptions = Array.from(
                                wrapper.querySelectorAll('.js-ss-option:not(.d-none)')
                        );
                        if(visibleOptions.length === 0) return;

                        const currentIndex = visibleOptions.findIndex((el) =>
                                el.classList.contains('active')
                        );

                        if(e.key === 'ArrowDown') {
                                e.preventDefault();
                                const nextIndex = (currentIndex + 1) < visibleOptions.length ?
                                        currentIndex + 1 : 0;
                                this.highlightOption(visibleOptions, nextIndex);
                        } else if(e.key === 'ArrowUp') {
                                e.preventDefault();
                                const prevIndex = (currentIndex - 1) >= 0 ? currentIndex - 1 :
                                        visibleOptions.length - 1;
                                this.highlightOption(visibleOptions, prevIndex);
                        } else if(e.key === 'Enter') {
                                e.preventDefault();
                                const targetOpt = currentIndex >= 0 ? visibleOptions[
                                        currentIndex] : visibleOptions[0];
                                if(targetOpt) {
                                        this.selectSearchOption(wrapper, targetOpt);
                                }
                        }
                });

                // Выбор опции кликом мыши
                document.addEventListener('click', (e) => {
                        const optionBtn = e.target.closest('.js-ss-option');
                        if(!optionBtn) return;

                        const wrapper = optionBtn.closest('[data-search-select]');
                        if(!wrapper) return;

                        this.selectSearchOption(wrapper, optionBtn);
                });
        }

        static filterSearchSelect(wrapper, rawQuery) {
                const query = rawQuery.toLowerCase().trim();
                const options = wrapper.querySelectorAll('.js-ss-option');
                let visibleCount = 0;

                for(let i = 0; i < options.length; i++) {
                        const opt = options[i];
                        const text = (opt.dataset.label || '').toLowerCase();
                        const isMatch = query === '' || text.indexOf(query) !== -1;
                        opt.classList.toggle('d-none', !isMatch);
                        if(isMatch) visibleCount++;
                }

                const emptyMsg = wrapper.querySelector('.js-ss-empty');
                if(emptyMsg) {
                        emptyMsg.classList.toggle('d-none', visibleCount > 0);
                }
        }

        static highlightOption(options, index) {
                for(let i = 0; i < options.length; i++) {
                        options[i].classList.toggle('active', i === index);
                }
                options[index].scrollIntoView({ block: 'nearest' });
        }

        static selectSearchOption(wrapper, optionBtn) {
                const hiddenInput = wrapper.querySelector('.js-ss-value');
                const toggleBtn = wrapper.querySelector('.js-ss-toggle');
                const val = optionBtn.dataset.value;
                const lbl = optionBtn.dataset.label || '';

                if(hiddenInput) {
                        hiddenInput.value = val;
                        hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                }

                if(toggleBtn) {
                        toggleBtn.textContent = lbl;
                        toggleBtn.classList.toggle('text-body-secondary', val === '');
                }

                const allOptions = wrapper.querySelectorAll('.js-ss-option');
                for(let i = 0; i < allOptions.length; i++) {
                        allOptions[i].classList.remove('active');
                }
                optionBtn.classList.add('active');

                if(toggleBtn && window.bootstrap && window.bootstrap.Dropdown) {
                        const instance = window.bootstrap.Dropdown.getInstance(toggleBtn);
                        if(instance) {
                                instance.hide();
                        }
                }
        }

        /**
         * Программная установка значения для select_search по ID/имени поля
         */
        static setSelectValue(fieldId, value) {
                const hiddenInput = document.getElementById(fieldId);
                if(!hiddenInput) return;

                const wrapper = hiddenInput.closest('[data-search-select]');
                if(!wrapper) return;

                const options = wrapper.querySelectorAll('.js-ss-option');
                for(let i = 0; i < options.length; i++) {
                        if(options[i].dataset.value === String(value)) {
                                this.selectSearchOption(wrapper, options[i]);
                                return;
                        }
                }
        }

        /**
         * 3. Маска ввода УНП (000 000 000) для data-type="unp"
         */
        static bindUnpMaskEvents() {
                document.addEventListener('input', (e) => {
                        if(e.target.dataset.type !== 'unp') return;
                        e.target.value = this.formatUnp(e.target.value);
                });
        }

        static formatUnp(raw) {
                const digits = String(raw).replace(/\D/g, '').slice(0, 9);
                const parts = [];
                if(digits.length > 0) parts.push(digits.slice(0, 3));
                if(digits.length > 3) parts.push(digits.slice(3, 6));
                if(digits.length > 6) parts.push(digits.slice(6, 9));
                return parts.join(' ');
        }

        /**
         * 4. Маска ввода даты и времени (ГГГГ-ММ-ДД ЧЧ:ММ:СС) для data-type="date-time"
         */
        static bindDatetimeEvents() {
                document.addEventListener('input', (e) => {
                        if(e.target.dataset.type !== 'date-time') return;
                        // Разрешаем только цифры, дефисы, двоеточия и пробел
                        e.target.value = e.target.value.replace(/[^\d\-:\s]/g, '').slice(0, 19);
                });
        }

        static formatExistingUnp(root = document) {
                const unpInputs = root.querySelectorAll('input[data-type="unp"]');
                for(let i = 0; i < unpInputs.length; i++) {
                        if(unpInputs[i].value) {
                                unpInputs[i].value = this.formatUnp(unpInputs[i].value);
                        }
                }
        }

        /**
         * Извлекает актуальное значение контрола внутри [data-control-wrapper]
         * (поддерживает обычные поля, radio, одиночный checkbox и группу checkbox[])
         */
        static extractControlValue(wrapper) {
                if(!wrapper) {
                        return '';
                }

                // 1. Группа чекбоксов множественного выбора (name="field[]")
                const multiCheckboxes = wrapper.querySelectorAll(
                        'input[type="checkbox"].smarty-control[name$="[]"]'
                );
                if(multiCheckboxes.length > 0) {
                        const checkedVals = [];
                        for(let i = 0; i < multiCheckboxes.length; i++) {
                                if(multiCheckboxes[i].checked) {
                                        checkedVals.push(multiCheckboxes[i].value);
                                }
                        }
                        return checkedVals.join(',');
                }

                // 2. Одиночный чекбокс или switch
                const singleCheckbox = wrapper.querySelector('input[type="checkbox"].smarty-control');
                if(singleCheckbox) {
                        return singleCheckbox.checked ? '1' : '0';
                }

                // 3. Группа радиокнопок (radio / radio_buttons)
                const radioButtons = wrapper.querySelectorAll('input[type="radio"].smarty-control');
                if(radioButtons.length > 0) {
                        for(let i = 0; i < radioButtons.length; i++) {
                                if(radioButtons[i].checked) {
                                        return String(radioButtons[i].value);
                                }
                        }
                        return '';
                }

                // 4. Обычные поля (input, select, textarea, select_search)
                const input = wrapper.querySelector('.smarty-control, input[type="hidden"].js-ss-value');
                if(input && input.value !== undefined && input.value !== null) {
                        return String(input.value);
                }

                return '';
        }

        static bindInlineSaveEvents() {
                // 1. Показываем кнопку подтверждения при изменении любого значения
                document.addEventListener('input', (e) => this.toggleInlineButton(e.target));
                document.addEventListener('change', (e) => this.toggleInlineButton(e.target));

                // 2. Отправка значения по клику на кнопку подтверждения
                document.addEventListener('click', async (e) => {
                        const btn = e.target.closest('.js-inline-save-btn');
                        if(!btn) return;

                        const wrapper = btn.closest('[data-control-wrapper]');
                        const primaryInput = wrapper ?
                                wrapper.querySelector(
                                        'input[type="radio"].smarty-control:checked, .smarty-control, input[type="hidden"].js-ss-value'
                                ) :
                                null;
                        if(!wrapper || !primaryInput) return;
                        // Проверка HTML5-валидации
                        if(typeof primaryInput.reportValidity === 'function' && !
                                primaryInput.reportValidity()) {
                                return;
                        }
                        const val = this.extractControlValue(wrapper);
                        const formData = new FormData();
                        formData.append('table', wrapper.dataset.table || '');
                        formData.append('record_id', wrapper.dataset.recordId || '');
                        formData.append('field', wrapper.dataset.field || '');
                        formData.append('value', val);
                        btn.disabled = true;
                        try {
                                const resp = await fetch(btn.dataset.saveUrl ||
                                        '/api/control/save', {
                                                method: 'POST',
                                                body: formData,
                                                headers: {
                                                        'X-Requested-With': 'XMLHttpRequest',
                                                        'Accept': 'application/json',
                                                },
                                        });
                                const data = await resp.json();
                                if(!resp.ok || !data.success) {
                                        throw new Error(data.message ||
                                                'Ошибка сохранения');
                                }
                                // Извлекаем нормализованное значение от сервера (учитывая null при очистке)
                                const hasServerValue = Object.prototype.hasOwnProperty.call(
                                        data, 'value');
                                let finalValue = hasServerValue ?
                                        (data.value === null || data.value ===
                                                undefined ? '' : String(data.value)) :
                                        val;
                                // Для нативного datetime-local заменяем пробел на 'T'
                                if(primaryInput.type === 'datetime-local' && finalValue
                                        .includes(' ')) {
                                        finalValue = finalValue.replace(' ', 'T');
                                }
                                // Обновляем отображаемое значение в обычных полях
                                if(
                                        hasServerValue &&
                                        primaryInput.type !== 'checkbox' &&
                                        primaryInput.type !== 'radio' &&
                                        primaryInput.type !== 'hidden'
                                ) {
                                        primaryInput.value = finalValue;
                                }
                                // Фиксируем новое начальное значение для всех инпутов внутри обёртки
                                wrapper.querySelectorAll(
                                        '.smarty-control, input[type="hidden"].js-ss-value'
                                ).forEach((el) => {
                                        el.dataset.initialValue =
                                                finalValue;
                                });
                                btn.classList.remove('btn-outline-primary',
                                        'btn-outline-danger',
                                        'btn-outline-secondary');
                                btn.classList.add('btn-success');
                                setTimeout(() => {
                                        btn.disabled = false;
                                        btn.classList.remove(
                                                'btn-success');
                                        btn.classList.add(
                                                'btn-outline-primary',
                                                'd-none');
                                }, 800);
                        } catch (err) {
                                btn.disabled = false;
                                btn.classList.remove('btn-outline-primary',
                                        'btn-outline-secondary');
                                btn.classList.add('btn-outline-danger');
                                alert(err.message);
                        }
                });
        }
        static toggleInlineButton(target) {
                if(!target || !target.closest) return;
                const wrapper = target.closest('[data-control-wrapper]');
                if(!wrapper) return;
                const btn = wrapper.querySelector('.js-inline-save-btn');
                if(!btn) return;
                let rawVal = '';
                if(target.type === 'checkbox') {
                        rawVal = target.checked ? '1' : '0';
                } else if(target.value !== undefined && target.value !== null) {
                        rawVal = String(target.value);
                }
                const initialVal = (target.dataset.initialValue !== undefined && target.dataset.initialValue !==
                                null) ?
                        String(target.dataset.initialValue) :
                        '';
                const isChanged = rawVal !== initialVal;
                btn.classList.toggle('d-none', !isChanged);
                btn.classList.remove('btn-success', 'btn-outline-danger');
                btn.classList.toggle('btn-outline-secondary', isChanged);
        }
}
// Автоинициализация при загрузке DOM
if(document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => SmartyControls.init());
} else {
        SmartyControls.init();
}
