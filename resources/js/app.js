import 'bootstrap/js/dist/collapse';

document.addEventListener('click', async (event) => {
    const share = event.target.closest('[data-share]');
    const copy = event.target.closest('[data-copy]');
    if (!share && !copy) return;
    const button = share || copy;
    const url = button.dataset.url || window.location.href;
    const feedback = document.getElementById('share-feedback');
    try {
        if (share && navigator.share) {
            await navigator.share({ title: document.title, url });
        } else if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(url);
            if (feedback) feedback.textContent = feedback.dataset.copied;
        } else {
            if (feedback) {
                feedback.textContent = feedback.dataset.copyLink.replace(':url', url);
                feedback.tabIndex = -1;
                feedback.focus();
            }
        }
    } catch (error) {
        if (error.name !== 'AbortError' && feedback) feedback.textContent = feedback.dataset.shareError.replace(':url', url);
    }
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});
