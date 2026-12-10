(() => {
    const button = document.getElementById('notificacoes-push');
    const status = document.getElementById('estado-push');
    const tokenCsrf = document.querySelector('input[name="token_csrf"]')?.value;
    const chavePublica = document.querySelector(
        'meta[name="push-vapid-public-key"]'
    )?.content || '';

    if (!button || !status) {
        return;
    }

    // Converte a chave pública VAPID de base64url para o formato esperado pelo browser.
    const descodificarChaveAplicacao = (value) => {
        const padding = '='.repeat((4 - value.length % 4) % 4);
        const base64 = (value + padding)
            .replace(/-/g, '+')
            .replace(/_/g, '/');
        const raw = atob(base64);

        return Uint8Array.from(raw, (character) => character.charCodeAt(0));
    };

    button.addEventListener('click', async () => {
        const suportaPush =
            'serviceWorker' in navigator &&
            'PushManager' in window &&
            'Notification' in window;

        if (!suportaPush) {
            status.textContent =
                'Este browser não suporta notificações push. ' +
                'Os avisos continuam disponíveis nesta página.';
            return;
        }

        if (!chavePublica) {
            status.textContent = 'Configure primeiro as chaves VAPID no servidor.';
            return;
        }

        if (!tokenCsrf) {
            status.textContent =
                'A sessão não está válida. Atualize a página e tente novamente.';
            return;
        }

        button.disabled = true;

        try {
            // O browser tem de autorizar notificações antes de criar a subscrição.
            const permission = await Notification.requestPermission();

            if (permission !== 'granted') {
                throw new Error('Permissão de notificações não concedida.');
            }

            const registration = await navigator.serviceWorker.register(
                'service-worker.js'
            );

            let subscription = await registration.pushManager.getSubscription();

            if (!subscription) {
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: descodificarChaveAplicacao(chavePublica),
                });
            }

            // A subscrição fica associada à conta de gerência autenticada.
            const response = await fetch('subscricao-push.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': tokenCsrf,
                },
                body: JSON.stringify({
                    acao: 'subscribe',
                    subscription: subscription.toJSON(),
                }),
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    result.error || 'Não foi possível guardar a subscrição.'
                );
            }

            status.textContent = 'Notificações push ativadas neste dispositivo.';
            button.textContent = 'Notificações ativadas';
        } catch (error) {
            status.textContent =
                error.message || 'Não foi possível ativar as notificações.';
        } finally {
            button.disabled = false;
        }
    });
})();
