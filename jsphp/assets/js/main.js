// assets/js/main.js - StockPro

function toggleForm(id) {
    const el = document.getElementById(id);
    if (el) {
        el.classList.toggle('hidden');
        if (!el.classList.contains('hidden')) {
            el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }
}

document.addEventListener('DOMContentLoaded', function () {

    // Auto-hide alerts
    document.querySelectorAll('.alert').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s, transform 0.5s';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-8px)';
            setTimeout(function () { alert.remove(); }, 500);
        }, 4000);
    });

    // Image preview on upload
    document.querySelectorAll('input[type="file"][accept="image/*"]').forEach(function (input) {
        input.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                let preview = input.parentElement.querySelector('.img-preview');
                if (!preview) {
                    preview = document.createElement('img');
                    preview.className = 'img-preview';
                    preview.style.cssText = 'max-height:80px;margin-top:10px;border-radius:8px;border:1px solid #e2e8f0;display:block;object-fit:cover;';
                    input.parentElement.appendChild(preview);
                }
                preview.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
    });

    // Highlight active table row on hover
    document.querySelectorAll('.table tbody tr').forEach(function(row) {
        row.style.cursor = 'default';
    });

});

function showToast(msg, type = 'success') {
    const toast = document.createElement('div');
    toast.className = 'alert alert-' + type;
    toast.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;min-width:280px;box-shadow:0 8px 24px rgba(0,0,0,0.15);animation:slideIn 0.3s ease';
    toast.textContent = msg;
    document.body.appendChild(toast);
    setTimeout(function () {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(20px)';
        toast.style.transition = 'all 0.4s ease';
        setTimeout(function () { toast.remove(); }, 400);
    }, 3500);
}