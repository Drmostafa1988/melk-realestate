import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import Swal from 'sweetalert2';
import Quill from 'quill';
import 'quill/dist/quill.snow.css';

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

window.Quill = Quill;

// Smart Quill v2 -> Clean Semantic HTML Normalizer (1:1 Sync with HTMLPurifier & Public Blog View)
window.melkNormalizeQuillHtml = function (rawHtml) {
    const parser = new DOMParser();
    const doc = parser.parseFromString(`<div>${rawHtml || ''}</div>`, 'text/html');
    const root = doc.body.firstElementChild;
    if (!root) return '';

    // Remove Quill internal UI spans
    root.querySelectorAll('span.ql-ui').forEach((el) => el.remove());

    // Convert Quill v2 <ol><li data-list="bullet"> into real semantic <ul><li>
    root.querySelectorAll('ol').forEach((ol) => {
        const items = Array.from(ol.children).filter((c) => c.tagName === 'LI');
        if (!items.length) return;
        const frag = doc.createDocumentFragment();
        let currentList = null;
        let currentType = null;

        items.forEach((li) => {
            const type = li.getAttribute('data-list') === 'bullet' ? 'ul' : 'ol';
            li.removeAttribute('data-list');
            if (currentType !== type) {
                currentList = doc.createElement(type);
                frag.appendChild(currentList);
                currentType = type;
            }
            currentList.appendChild(li);
        });

        ol.replaceWith(frag);
    });

    const cleaned = root.innerHTML.trim();
    if (cleaned === '<p><br></p>' || cleaned === '<p></p>') {
        return '';
    }
    return cleaned;
};

window.Alpine = Alpine;
window.Chart = Chart;
Alpine.start();

// Global Brand-Pure Custom Dropdown Enhancer for Melk Admin Dashboard (Zero Windows Blue Menus!)
function melkUpgradeAdminSelects() {
    if (!document.body || document.body.dataset.melkAdmin !== '1') return;

    const allWraps = [];
    const closeAll = (exceptWrap = null) => {
        allWraps.forEach((w) => {
            if (w !== exceptWrap) {
                w.classList.remove('is-open', 'open-up');
                const btn = w.querySelector('.melk-select-trigger');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
        });
    };

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.melk-select-wrap')) closeAll();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAll();
    });

    const layoutClassPattern = /^(?:(?:sm|md|lg|xl|2xl):)?(?:col-span-|w-|min-w-|max-w-|flex-|shrink|grow|self-)/;

    document.querySelectorAll('select:not([multiple]):not([data-native-select])').forEach((select) => {
        if (select.closest('.ql-toolbar') || select.dataset.melkEnhanced === '1') return;
        select.dataset.melkEnhanced = '1';

        const wrap = document.createElement('div');
        wrap.className = 'melk-select-wrap';
        Array.from(select.classList).forEach((cls) => {
            if (layoutClassPattern.test(cls)) wrap.classList.add(cls);
        });

        // Respect compact height classes if present on original select
        const isCompact = select.className.includes('min-h-[38px]') || select.className.includes('min-h-[40px]');

        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        select.classList.add('melk-select-native');
        select.tabIndex = -1;

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'melk-select-trigger';
        if (isCompact) trigger.style.minHeight = '38px';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        const labelSpan = document.createElement('span');
        labelSpan.className = 'melk-select-label';

        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('viewBox', '0 0 20 20');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('stroke', 'currentColor');
        chevron.setAttribute('stroke-width', '2.1');
        chevron.setAttribute('class', 'melk-select-chevron');
        chevron.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4"/>';

        trigger.appendChild(labelSpan);
        trigger.appendChild(chevron);

        const menu = document.createElement('div');
        menu.className = 'melk-select-menu';
        menu.setAttribute('role', 'listbox');

        let searchInput = null;
        if (select.options.length > 7) {
            searchInput = document.createElement('input');
            searchInput.type = 'search';
            searchInput.className = 'melk-select-search';
            searchInput.placeholder = 'بحث سريع...';
            menu.appendChild(searchInput);
        }

        const list = document.createElement('div');
        list.className = 'melk-select-list';
        menu.appendChild(list);

        wrap.appendChild(trigger);
        wrap.appendChild(menu);
        allWraps.push(wrap);

        const renderOptions = (query = '') => {
            const q = query.trim().toLowerCase();
            list.innerHTML = '';
            const currentVal = select.value;

            Array.from(select.options).forEach((opt) => {
                if (q && !opt.textContent.toLowerCase().includes(q)) return;

                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'melk-select-option' + (opt.value === currentVal ? ' is-selected' : '');
                item.disabled = opt.disabled;
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', opt.value === currentVal ? 'true' : 'false');

                const text = document.createElement('span');
                text.textContent = opt.textContent.trim();
                item.appendChild(text);

                if (opt.value === currentVal) {
                    const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    check.setAttribute('viewBox', '0 0 20 20');
                    check.setAttribute('fill', 'none');
                    check.setAttribute('stroke', 'currentColor');
                    check.setAttribute('stroke-width', '2.5');
                    check.setAttribute('class', 'melk-select-check');
                    check.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5l3.5 3.5 7.5-8"/>';
                    item.appendChild(check);
                }

                item.addEventListener('click', () => {
                    if (select.value !== opt.value) {
                        select.value = opt.value;
                        select.dispatchEvent(new Event('input', { bubbles: true }));
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    refreshUI();
                    closeAll();
                    trigger.focus();
                });

                list.appendChild(item);
            });
        };

        const refreshUI = () => {
            const selectedOpt = select.options[select.selectedIndex] || select.options[0];
            labelSpan.textContent = selectedOpt ? selectedOpt.textContent.trim() : '';
            renderOptions(searchInput ? searchInput.value : '');
        };

        // Intercept programmatic value updates (e.g. Alpine x-model or Email Quick Presets)
        const protoDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
        if (protoDesc && protoDesc.set) {
            Object.defineProperty(select, 'value', {
                get() {
                    return protoDesc.get.call(this);
                },
                set(val) {
                    protoDesc.set.call(this, val);
                    refreshUI();
                },
                configurable: true,
            });
        }

        select.addEventListener('change', refreshUI);

        if (searchInput) {
            searchInput.addEventListener('input', () => renderOptions(searchInput.value));
            searchInput.addEventListener('click', (e) => e.stopPropagation());
        }

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const opening = !wrap.classList.contains('is-open');
            closeAll(wrap);
            if (opening) {
                refreshUI();
                const rect = trigger.getBoundingClientRect();
                const spaceBelow = window.innerHeight - rect.bottom;
                wrap.classList.toggle('open-up', spaceBelow < 260 && rect.top > 260);
                wrap.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
                if (searchInput) {
                    searchInput.value = '';
                    renderOptions('');
                    setTimeout(() => searchInput.focus(), 30);
                }
            } else {
                closeAll();
            }
        });

        refreshUI();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => setTimeout(melkUpgradeAdminSelects, 0));
} else {
    setTimeout(melkUpgradeAdminSelects, 0);
}
