// Pede confirmação antes de submeter formulários ou botões marcados com data-confirm.
document.addEventListener('submit', function (event) {
    const message = (event.submitter && event.submitter.dataset.confirm) || event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
