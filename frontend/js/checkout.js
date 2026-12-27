document.addEventListener('DOMContentLoaded', function () {
    var box = document.getElementById('khqr-box');
    var radios = document.querySelectorAll('input[name="payment_method"]');
    function toggle() {
        var sel = document.querySelector('input[name="payment_method"]:checked');
        box.style.display = (sel && sel.value === 'khqr') ? 'block' : 'none';
    }
    radios.forEach(function (r) { r.addEventListener('change', toggle); });
    toggle();

    // ការពារការចុចដាក់ស្នើច្រើនដង
    var form = document.getElementById('checkout-form');
    form.addEventListener('submit', function () {
        var b = form.querySelector('button[type=submit]');
        b.disabled = true;
        b.textContent = 'កំពុងដំណើរការ...';
    });
});