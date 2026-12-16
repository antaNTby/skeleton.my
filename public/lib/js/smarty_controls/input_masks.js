// public/lib/js/smarty_controls/input_masks.js
// input_masks.js

export class InputMasksHandler {
        static syncIndeterminate(root = document) {
                const items = root.querySelectorAll('.indeterminate-checkbox[data-indeterminate="1"]');
                for(let i = 0; i < items.length; i++) {
                        items[i].indeterminate = true;
                }
        }

        static bind() {
                document.addEventListener('input', (e) => {
                        const type = e.target.dataset.type;
                        if(type === 'unp') {
                                e.target.value = this.formatUnp(e.target.value);
                        } else if(type === 'date-time') {
                                e.target.value = e.target.value.replace(/[^\d\-:\s]/g, '').slice(
                                        0, 19);
                        }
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

        static formatExistingUnp(root = document) {
                const unpInputs = root.querySelectorAll('input[data-type="unp"]');
                for(let i = 0; i < unpInputs.length; i++) {
                        if(unpInputs[i].value) {
                                unpInputs[i].value = this.formatUnp(unpInputs[i].value);
                        }
                }
        }
}
