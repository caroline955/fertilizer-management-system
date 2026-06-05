function confirmSoftDelete(message) {
    return confirm(message || 'Bạn có chắc chắn muốn ẩn dữ liệu này không?');
}

function setStockTransactionType(type) {
    const typeInput = document.getElementById('modalTransactionType');
    const title = document.getElementById('stockModalTitle');
    const submit = document.getElementById('btnSubmitTransaction');
    if (!typeInput || !title || !submit) return;

    typeInput.value = type;
    if (type === 'IN') {
        title.innerHTML = '<i class="fa-solid fa-arrow-down text-success me-2"></i>Nhập kho hàng hóa';
        submit.className = 'btn-dms btn-primary-dms';
        submit.innerHTML = '<i class="fa-solid fa-check"></i> Lưu nhập kho';
    } else {
        title.innerHTML = '<i class="fa-solid fa-arrow-up text-warning me-2"></i>Xuất kho hàng hóa';
        submit.className = 'btn-dms btn-primary-dms';
        submit.innerHTML = '<i class="fa-solid fa-check"></i> Lưu xuất kho';
    }
}
