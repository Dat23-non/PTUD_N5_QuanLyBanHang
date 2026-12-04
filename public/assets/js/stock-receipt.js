const receiptForm = document.querySelector('[data-receipt-form]');
if (receiptForm) {
    receiptForm.addEventListener('input', (event) => {
        const row = event.target.closest('[data-receipt-line]');
        if (!row) return;
        const selected = row.querySelector('input[type="checkbox"]').checked;
        const [buy, bonus] = row.querySelectorAll('input[type="number"]');
        row.querySelector('output').value = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 3 })
            .format(selected ? Number(buy.value) + Number(bonus.value) : 0);
    });
}
document.querySelector('[data-receipt-print]')?.addEventListener('click', () => window.print());
