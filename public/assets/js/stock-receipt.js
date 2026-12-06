const receiptForm = document.querySelector('[data-receipt-form]');
if (receiptForm) {
    const formatQuantity = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 3 });
    let changed = false;
    function updateTotal(row) {
        const selected = row.querySelector('input[type="checkbox"]').checked;
        const [buy, bonus] = row.querySelectorAll('input[type="number"]');
        row.querySelector('output').value = formatQuantity.format(selected ? Number(buy.value) + Number(bonus.value) : 0);
    }
    receiptForm.addEventListener('input', (event) => {
        changed = true;
        const row = event.target.closest('[data-receipt-line]');
        if (row) updateTotal(row);
    });
    const demoFill = receiptForm.querySelector('[data-fill-demo]');
    if (demoFill) {
        demoFill.hidden = false;
        demoFill.addEventListener('click', () => {
            for (const row of receiptForm.querySelectorAll('[data-receipt-line]')) {
                const selected = row.querySelector('input[type="checkbox"]');
                const [buy, bonus] = row.querySelectorAll('input[type="number"]');
                buy.value = row.dataset.orderedBought;
                bonus.value = row.dataset.orderedBonus;
                selected.checked = Number(buy.value) + Number(bonus.value) > 0;
                updateTotal(row);
            }
            changed = true;
        });
    }
    receiptForm.addEventListener('click', (event) => {
        if (changed && event.target.closest('[data-receipt-discard]')
            && !window.confirm('Bỏ các thay đổi chưa lưu?')) {
            event.preventDefault();
        }
    });
}
document.querySelector('[data-receipt-print]')?.addEventListener('click', () => window.print());

const orderPicker = document.querySelector('[data-order-picker]');
const orderToggle = orderPicker?.querySelector('[data-order-toggle]');
if (orderToggle) {
    const input = orderPicker.querySelector('input');
    const list = orderPicker.querySelector('#receipt-orders');
    const options = [...list.querySelectorAll('[data-order-code]')];
    const empty = list.querySelector('[data-order-empty]');
    const normalize = (value) => value.toLowerCase().normalize('NFD')
        .replace(/\p{Diacritic}/gu, '').replace(/đ/g, 'd').trim();
    const visibleOptions = () => options.filter((option) => !option.hidden);

    function setOpen(open, filter = '') {
        if (open) {
            const query = normalize(filter);
            for (const option of options) {
                option.hidden = !normalize(option.dataset.orderSearch).includes(query);
            }
            empty.hidden = visibleOptions().length > 0;
        }
        list.hidden = !open;
        orderToggle.setAttribute('aria-expanded', String(open));
    }

    orderToggle.hidden = false;
    orderToggle.addEventListener('click', () => setOpen(list.hidden));
    list.addEventListener('click', (event) => {
        const selected = event.target.closest('[data-order-code]');
        if (!selected) return;
        input.value = selected.dataset.orderCode;
        setOpen(false);
        input.focus();
    });
    input.addEventListener('input', () => setOpen(true, input.value));
    orderPicker.addEventListener('focusout', (event) => {
        if (!orderPicker.contains(event.relatedTarget)) setOpen(false);
    });
    orderPicker.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !list.hidden) {
            event.preventDefault();
            setOpen(false);
            input.focus();
            return;
        }
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
        event.preventDefault();
        if (list.hidden) setOpen(true, event.target === input ? input.value : '');
        const items = visibleOptions();
        if (!items.length) return;
        const current = items.indexOf(document.activeElement);
        const next = event.key === 'ArrowDown' ? current + 1 : (current < 0 ? items.length - 1 : current - 1);
        if (next < 0 || next >= items.length) input.focus();
        else items[next].focus();
    });
    document.addEventListener('pointerdown', (event) => {
        if (!orderPicker.contains(event.target)) setOpen(false);
    });
}
