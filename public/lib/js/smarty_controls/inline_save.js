// public/lib/js/smarty_controls/inline_save.js
// inline_save.js

import { showToast } from '../utils/toast.js';

export class InlineSaveHandler {
        static bind() {
                document.addEventListener('input', (e) => this.toggleButton(e.target));
                document.addEventListener('change', (e) => this.toggleButton(e.target));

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

                        if(typeof primaryInput.reportValidity === 'function' && !
                                primaryInput.reportValidity()) {
                                return;
                        }

                        const val = this.extractValue(wrapper);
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

                                const hasServerValue = Object.prototype.hasOwnProperty.call(
                                        data, 'value');
                                let finalValue = hasServerValue ?
                                        (data.value === null || data.value ===
                                                undefined ? '' : String(data.value)) :
                                        val;

                                if(primaryInput.type === 'datetime-local' && finalValue
                                        .includes(' ')) {
                                        finalValue = finalValue.replace(' ', 'T');
                                }

                                if(
                                        hasServerValue &&
                                        primaryInput.type !== 'checkbox' &&
                                        primaryInput.type !== 'radio' &&
                                        primaryInput.type !== 'hidden'
                                ) {
                                        primaryInput.value = finalValue;
                                }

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
showToast(data.message || 'Сохранено', 'success');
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
                                showToast(err.message, 'danger');
                        }
                });
        }

        static extractValue(wrapper) {
                if(!wrapper) return '';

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

                const singleCheckbox = wrapper.querySelector('input[type="checkbox"].smarty-control');
                if(singleCheckbox) {
                        return singleCheckbox.checked ? '1' : '0';
                }

                const radioButtons = wrapper.querySelectorAll('input[type="radio"].smarty-control');
                if(radioButtons.length > 0) {
                        for(let i = 0; i < radioButtons.length; i++) {
                                if(radioButtons[i].checked) {
                                        return String(radioButtons[i].value);
                                }
                        }
                        return '';
                }

                const input = wrapper.querySelector('.smarty-control, input[type="hidden"].js-ss-value');
                if(input && input.value !== undefined && input.value !== null) {
                        return String(input.value);
                }

                return '';
        }

        static toggleButton(target) {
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
