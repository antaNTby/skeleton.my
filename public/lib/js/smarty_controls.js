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
                // Автофокус в поле поиска при открытии dropdown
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

                        const visibleOptions = Array.from(wrapper.querySelectorAll(
                                '.js-ss-option:not(.d-none)'));
                        if(visibleOptions.length === 0) return;

                        const currentIndex = visibleOptions.findIndex((el) => el.classList.contains(
                                'active'));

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

                // Выбор кликом мыши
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
                        const isMatch = (query === '' || text.indexOf(query) !== -1);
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
                const val = optionBtn.dataset.value || '';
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
                        if((options[i].dataset.value || '') === String(value)) {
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

        static init(root = document) {
                this.syncIndeterminate(root);
                this.formatExistingUnp(root);

                if(this.initialized) {
                        return;
                }
                this.initialized = true;

                this.bindSearchSelectEvents();
                this.bindUnpMaskEvents();
                this.bindDatetimeEvents();
        }

        static formatExistingUnp(root = document) {
                const unpInputs = root.querySelectorAll('input[data-type="unp"]');
                for(let i = 0; i < unpInputs.length; i++) {
                        if(unpInputs[i].value) {
                                unpInputs[i].value = this.formatUnp(unpInputs[i].value);
                        }
                }
        }

}

// Автоинициализация при загрузке DOM
if(document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => SmartyControls.init());
console.log("SmartyControls.js loaded");
} else {
        SmartyControls.init();
console.log("SmartyControls.js 2 loaded");
}
