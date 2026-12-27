document.addEventListener('DOMContentLoaded', function () {
    // លាក់ alert ស្វ័យប្រវត្តិ បន្ទាប់ពី 5 វិនាទី
    document.querySelectorAll('.alert-success, .alert-info').forEach(function (el) {
        setTimeout(function () { el.style.display = 'none'; }, 5000);
    });

    // ប៊ូតុង + / − ប្តូរចំនួន
    document.querySelectorAll('.qty-box').forEach(function (box) {
        var input = box.querySelector('input');
        box.querySelectorAll('button[data-qty]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var max = parseInt(box.dataset.max || input.max || 999, 10);
                var v = (parseInt(input.value, 10) || 1) + parseInt(btn.dataset.qty, 10);
                input.value = Math.min(Math.max(v, 1), max);
            });
        });
    });

    // បញ្ជាក់មុនធ្វើសកម្មភាព
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (!confirm(f.dataset.confirm)) e.preventDefault();
        });
    });
});