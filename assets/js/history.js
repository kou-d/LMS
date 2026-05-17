/**
 * History page logic
 */

function switchTab(tab) {
    const btnSales = document.getElementById('tab-sales');
    const btnBorrow = document.getElementById('tab-borrow');
    const contentSales = document.getElementById('content-sales');
    const contentBorrow = document.getElementById('content-borrow');

    if (tab === 'sales') {
        btnSales.classList.add('bg-primary', 'text-white', 'shadow-lg', 'shadow-primary/20');
        btnSales.classList.remove('text-on-surface-variant', 'hover:bg-primary/5');
        btnBorrow.classList.remove('bg-primary', 'text-white', 'shadow-lg', 'shadow-primary/20');
        btnBorrow.classList.add('text-on-surface-variant', 'hover:bg-primary/5');
        contentSales.classList.remove('hidden');
        contentBorrow.classList.add('hidden');
    } else {
        btnBorrow.classList.add('bg-primary', 'text-white', 'shadow-lg', 'shadow-primary/20');
        btnBorrow.classList.remove('text-on-surface-variant', 'hover:bg-primary/5');
        btnSales.classList.remove('bg-primary', 'text-white', 'shadow-lg', 'shadow-primary/20');
        btnSales.classList.add('text-on-surface-variant', 'hover:bg-primary/5');
        contentBorrow.classList.remove('hidden');
        contentSales.classList.add('hidden');
    }
}
