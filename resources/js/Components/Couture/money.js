// Maloti, formatted the same way everywhere on the storefront: M450.00
export const formatMoney = (amount) =>
    'M' + Number(amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
