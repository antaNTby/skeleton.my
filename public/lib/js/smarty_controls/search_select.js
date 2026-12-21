// public/lib/js/smarty_controls/search_select.js
// search_select.js

export class SearchSelectHandler {
        static bind() {
                // Автофокус на поле поиска при открытии dropdown
                document.addEventListener('shown.bs.dropdown', (e) => {
                        const wrapper = e.target.closest('[data-search-select]');
                        if(!wrapper) return;

                        const searchInput = wrapper.querySelector('.js-ss-search');
                        if(searchInput) {
                                searchInput.value = '';
                                this.filter(wrapper, '');
                                searchInput.focus();
                        }
                });

                // Фильтрация при вводе текста
                document.addEventListener('input', (e) => {
                        if(!e.target.classList.contains('js-ss-search')) return;
                        const wrapper = e.target.closest('[data-search-select]');
                        if(!wrapper) return;

                        this.filter(wrapper, e.target.value);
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
                                this.highlight(visibleOptions, nextIndex);
                        } else if(e.key === 'ArrowUp') {
                                e.preventDefault();
                                const prevIndex = (currentIndex - 1) >= 0 ? currentIndex - 1 :
                                        visibleOptions.length - 1;
                                this.highlight(visibleOptions, prevIndex);
                        } else if(e.key === 'Enter') {
                                e.preventDefault();
                                const targetOpt = currentIndex >= 0 ? visibleOptions[
                                        currentIndex] : visibleOptions[0];
                                if(targetOpt) {
                                        this.select(wrapper, targetOpt);
                                }
                        }
                });

                // Выбор опции кликом мыши
                document.addEventListener('click', (e) => {
                        const optionBtn = e.target.closest('.js-ss-option');
                        if(!optionBtn) return;

                        const wrapper = optionBtn.closest('[data-search-select]');
                        if(!wrapper) return;

                        this.select(wrapper, optionBtn);
                });
        }

        static filter(wrapper, rawQuery) {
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

        static highlight(options, index) {
                for(let i = 0; i < options.length; i++) {
                        options[i].classList.toggle('active', i === index);
                }
                options[index].scrollIntoView({ block: 'nearest' });
        }
        // public/lib/js/smarty_controls/search_select.js

        static select(wrapper, optionBtn) {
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

                // Динамически обновляем ссылку перехода на связанную запись (.js-ss-link)
                const controlContainer = wrapper.closest('[data-control-wrapper]') || wrapper.parentElement;
                const relationLink = controlContainer ? controlContainer.querySelector('.js-ss-link') : null;
                if(relationLink) {
                        const template = relationLink.dataset.urlTemplate || '';
                        if(val !== '' && template !== '') {
                                relationLink.href = template.replace('{id}', encodeURIComponent(val));
                                relationLink.classList.remove('d-none');
                        } else {
                                relationLink.href = '#';
                                relationLink.classList.add('d-none');
                        }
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


        static setValue(fieldId, value) {
                const targetEl = document.getElementById(fieldId);
                if(!targetEl) return;

                const wrapper = targetEl.closest('[data-search-select]');
                if(!wrapper) return;

                const options = wrapper.querySelectorAll('.js-ss-option');
                for(let i = 0; i < options.length; i++) {
                        if(options[i].dataset.value === String(value)) {
                                this.select(wrapper, options[i]);
                                return;
                        }
                }
        }





}
