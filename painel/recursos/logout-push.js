// Remove a subscrição deste browser antes de terminar a sessão.
// Se o serviço Push ou a rede falhar, o logout prossegue na mesma.
document.addEventListener('submit', async (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)
        || !form.matches('form[action="terminar-sessao.php"]')
        || event.defaultPrevented) {
        return;
    }

    event.preventDefault();

    if (form.dataset.logoutPushStarted === '1') {
        return;
    }
    form.dataset.logoutPushStarted = '1';

    const tokenCsrf = form.querySelector('input[name="token_csrf"]')?.value || '';

    try {
        if ('serviceWorker' in navigator && tokenCsrf) {
            const registration = await navigator.serviceWorker.getRegistration();
            const subscription = await registration?.pushManager.getSubscription();

            if (subscription) {
                const endpoint = subscription.endpoint;

                // Revoga primeiro no browser. Mesmo sem rede, este dispositivo
                // deixa de receber alertas associados à sessão que vai terminar.
                try {
                    await subscription.unsubscribe();
                } catch (_) {
                    // Mesmo que a revogação local falhe, tenta remover o endpoint do servidor.
                }

                const controller = new AbortController();
                const timeout = window.setTimeout(() => controller.abort(), 1500);

                try {
                    await fetch('subscricao-push.php', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': tokenCsrf,
                        },
                        body: JSON.stringify({
                            acao: 'unsubscribe',
                            endpoint,
                        }),
                        signal: controller.signal,
                    });
                } finally {
                    window.clearTimeout(timeout);
                }
            }
        }
    } catch (_) {
        // A falha de limpeza não deve impedir o utilizador de terminar sessão.
    }

    HTMLFormElement.prototype.submit.call(form);
});
