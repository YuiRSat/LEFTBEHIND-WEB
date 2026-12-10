const dialog = document.getElementById('item-dialog');
const form = document.getElementById('item-form');
const methodField = document.getElementById('method-field');
const title = document.getElementById('modal-title');

function openItem(data = null) {
    form.reset();
    methodField.replaceChildren();
    form.action = '/items';
    title.textContent = data ? 'Edit item' : 'Add an item';
    if (data) {
        form.action = `/items/${encodeURIComponent(data.id)}`;
        const method = document.createElement('input');
        method.type = 'hidden'; method.name = '_method'; method.value = 'PUT';
        methodField.append(method);
        document.getElementById('item-name').value = data.name;
        document.getElementById('item-category').value = data.category;
        document.getElementById('item-icon').value = data.icon;
        document.getElementById('item-location').value = data.location || '';
        document.getElementById('item-status').value = data.status;
    }
    dialog.showModal();
    document.getElementById('item-name').focus();
}

document.querySelectorAll('[data-open-item]').forEach(button => button.addEventListener('click', () => openItem()));
document.querySelectorAll('[data-edit-item]').forEach(button => button.addEventListener('click', () => openItem(button.dataset)));
document.querySelectorAll('[data-close-dialog]').forEach(button => button.addEventListener('click', () => dialog.close()));
dialog?.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
}));

document.querySelectorAll('[data-toggle-password]').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        const showing = input.type === 'password';
        input.type = showing ? 'text' : 'password';
        button.textContent = showing ? 'Hide' : 'Show';
        button.setAttribute('aria-pressed', String(showing));
        button.setAttribute('aria-label', `${showing ? 'Hide' : 'Show'} ${input.labels[0]?.textContent.toLowerCase() || 'password'}`);
    });
});

// Preserve the current section after a successful form submission.
const page = document.body.dataset.page;
if (page && page !== 'dashboard') {
    document.querySelectorAll('form:not(#item-form)').forEach(form => {
        const referer = document.createElement('input');
        referer.type = 'hidden'; referer.name = '_return_page'; referer.value = page;
        form.append(referer);
    });
}
