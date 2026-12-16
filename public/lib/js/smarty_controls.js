// public/lib/js/smarty_controls.js
// smarty_controls.js

import { SearchSelectHandler } from './smarty_controls/search_select.js';
import { InputMasksHandler } from './smarty_controls/input_masks.js';
import { InlineSaveHandler } from './smarty_controls/inline_save.js';

/**
 * Клиентский модуль обслуживания компонентов App\Classes\SmartyControl
 */
export class SmartyControls {
        static initialized = false;

        static init(root = document) {
                InputMasksHandler.syncIndeterminate(root);

                if(this.initialized) {
                        return;
                }
                this.initialized = true;

                SearchSelectHandler.bind();
                InputMasksHandler.bind();
                InlineSaveHandler.bind();
        }

        static syncIndeterminate(root = document) {
                InputMasksHandler.syncIndeterminate(root);
        }

        static setSelectValue(fieldId, value) {
                SearchSelectHandler.setValue(fieldId, value);
        }

        static formatExistingUnp(root = document) {
                InputMasksHandler.formatExistingUnp(root);
        }

        static extractControlValue(wrapper) {
                return InlineSaveHandler.extractValue(wrapper);
        }
}

if(document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => SmartyControls.init());
} else {
        SmartyControls.init();
}
