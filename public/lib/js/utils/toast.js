/**
 * Универсальный модуль всплывающих уведомлений (совместим со строгим CSP)
// public/lib/js/utils/toast.js
 */
const ICON_MAP = {
    success: 'bi-check-circle',
    danger: 'bi-exclamation-octagon',
    warning: 'bi-exclamation-triangle',
    info: 'bi-info-circle',
    primary: 'bi-megaphone',
};

export function showToast(message, type = 'success', duration = 3500) {
    let container = document.getElementById('flashContainer');

    if (!container) {
        container = document.createElement('div');
        container.id = 'flashContainer';
        container.className = 'flash-container position-fixed bottom-0 start-50 translate-middle-x mb-3';
        container.style.zIndex = '1080';
        container.style.width = 'min(440px, 92vw)';
        document.body.appendChild(container);
    }

    const iconClass = ICON_MAP[type] || 'bi-bell';

    const alertEl = document.createElement('div');
    alertEl.className = `alert alert-${type} alert-dismissible show d-flex align-items-center shadow-lg user-select-none mb-2`;
    alertEl.setAttribute('role', 'alert');

    const iconEl = document.createElement('i');
    iconEl.className = `bi ${iconClass} fs-4 px-1 me-3 d-inline-block`;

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

    if (duration > 0) {
        setTimeout(() => {
            if (document.contains(alertEl)) {
                alertEl.style.transition = 'opacity 0.2s ease';
                alertEl.style.opacity = '0';
                setTimeout(() => {
                    if (document.contains(alertEl)) {
                        alertEl.remove();
                    }
                    if (container && container.children.length === 0) {
                        container.remove();
                    }
                }, 200);
            }
        }, duration);
    }
}
