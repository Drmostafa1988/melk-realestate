import './bootstrap';
import Alpine from 'alpinejs';
import Swal from 'sweetalert2';

const melkBaseClasses = {
    container: 'melk-swal-backdrop',
    popup: 'melk-swal-popup',
    title: 'melk-swal-title',
    htmlContainer: 'melk-swal-html',
    actions: 'melk-swal-actions',
    confirmButton: 'melk-swal-confirm',
    cancelButton: 'melk-swal-cancel',
    closeButton: 'melk-swal-close',
};

const iconBadgeHtml = (variant) => {
    if (variant === 'success') {
        return `<div style="width:54px;height:54px;margin:0 auto 6px;border-radius:9999px;background:#D7ECA7;border:4px solid #E5EFE4;color:#12412D;display:flex;align-items:center;justify-content:center;">
            <svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        </div>`;
    }
    if (variant === 'error') {
        return `<div style="width:54px;height:54px;margin:0 auto 6px;border-radius:9999px;background:#F4E6DF;border:4px solid #F9EFEA;color:#B86B4B;display:flex;align-items:center;justify-content:center;">
            <svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
        </div>`;
    }
    if (variant === 'notification') {
        return `<div style="width:54px;height:54px;margin:0 auto 6px;border-radius:9999px;background:#12412D;border:4px solid #D7ECA7;color:#D7ECA7;display:flex;align-items:center;justify-content:center;">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
        </div>`;
    }
    return `<div style="width:54px;height:54px;margin:0 auto 6px;border-radius:9999px;background:#E5EFE4;border:4px solid #F6F6EE;color:#12412D;display:flex;align-items:center;justify-content:center;">
        <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z"/></svg>
    </div>`;
};

const escapeHtml = (str) => String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');

const isEnDoc = () => document.documentElement.lang === 'en';

window.Swal = Swal;
window.MelkSwal = {
    success(title, text = '', options = {}) {
        const en = isEnDoc();
        const formattedText = text ? escapeHtml(text).replace(/\n/g, '<br>') : '';
        return Swal.fire({
            position: 'center',
            html: `${iconBadgeHtml('success')}<div style="font-size:1.12rem;font-weight:900;color:#12412D;margin-top:4px;">${escapeHtml(title)}</div>${formattedText ? `<p style="margin-top:8px;font-size:0.86rem;color:#526258;line-height:1.75;">${formattedText}</p>` : ''}`,
            confirmButtonText: options.confirmText || (en ? 'OK' : 'حسناً'),
            buttonsStyling: false,
            showCloseButton: true,
            allowOutsideClick: true,
            customClass: melkBaseClasses,
            ...options,
        });
    },

    error(title, text = '', options = {}) {
        const en = isEnDoc();
        const formattedText = text ? escapeHtml(text).replace(/\n/g, '<br>') : '';
        return Swal.fire({
            position: 'center',
            html: `${iconBadgeHtml('error')}<div style="font-size:1.08rem;font-weight:900;color:#12412D;margin-top:4px;">${escapeHtml(title)}</div>${formattedText ? `<p style="margin-top:8px;font-size:0.85rem;color:#526258;line-height:1.75;">${formattedText}</p>` : ''}`,
            confirmButtonText: options.confirmText || (en ? 'OK' : 'حسناً'),
            buttonsStyling: false,
            showCloseButton: true,
            allowOutsideClick: false,
            timer: undefined,
            customClass: melkBaseClasses,
            ...options,
        });
    },

    confirm(title, text = '', options = {}) {
        const en = isEnDoc();
        return Swal.fire({
            position: 'center',
            html: `${iconBadgeHtml('question')}<div style="font-size:1.08rem;font-weight:900;color:#12412D;margin-top:4px;">${escapeHtml(title)}</div>${text ? `<p style="margin-top:8px;font-size:0.85rem;color:#526258;line-height:1.7;">${escapeHtml(text)}</p>` : ''}`,
            showCancelButton: true,
            confirmButtonText: options.confirmText || (en ? 'Confirm' : 'تأكيد'),
            cancelButtonText: options.cancelText || (en ? 'Cancel' : 'إلغاء'),
            buttonsStyling: false,
            showCloseButton: true,
            customClass: melkBaseClasses,
            ...options,
        });
    },

    notification(item, onAction) {
        const badge = escapeHtml(item.type_label || 'إشعار جديد');
        const title = escapeHtml(item.title || 'تنبيه جديد');
        const body = escapeHtml(item.body || '');
        const actionLabel = escapeHtml(item.action_label || 'عرض التفاصيل');

        return Swal.fire({
            position: 'center',
            html: `
                ${iconBadgeHtml('notification')}
                <div style="margin-top:6px;">
                    <span style="display:inline-block;padding:3px 12px;border-radius:9999px;background:#D7ECA7;color:#12412D;font-size:11px;font-weight:900;">${badge}</span>
                </div>
                <div style="font-size:1.08rem;font-weight:900;color:#12412D;margin-top:8px;line-height:1.45;">${title}</div>
                ${body ? `<p style="margin-top:6px;font-size:0.84rem;color:#526258;line-height:1.7;">${body}</p>` : ''}
            `,
            showCancelButton: true,
            confirmButtonText: actionLabel,
            cancelButtonText: 'إغلاق',
            buttonsStyling: false,
            showCloseButton: true,
            timer: 10000,
            timerProgressBar: true,
            customClass: melkBaseClasses,
        }).then((res) => {
            if (res.isConfirmed && typeof onAction === 'function') {
                onAction(item);
            }
        });
    },
};

window.Alpine = Alpine;
Alpine.start();
