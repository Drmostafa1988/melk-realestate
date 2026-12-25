import Chart from 'chart.js/auto';
import Quill from 'quill';
import 'quill/dist/quill.snow.css';

window.Chart = Chart;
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
