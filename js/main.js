document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.confirm-form').forEach(form => {
        form.addEventListener('submit', event => {
            if (!confirm(form.dataset.confirm || 'Are you sure?')) {
                event.preventDefault();
            }
        });
    });
});