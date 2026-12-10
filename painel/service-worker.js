// Mostra a notificação enviada pelo servidor quando chega um alerta de stock.
self.addEventListener('push', (event) => {
    let data = {};

    try {
        data = event.data ? event.data.json() : {};
    } catch (_) {
        // Algumas notificações podem chegar sem JSON; conserva o texto disponível.
        data = {
            body: event.data?.text() || '',
        };
    }

    event.waitUntil(
        self.registration.showNotification(
            data.title || 'SaborGest',
            {
                body: data.body || 'Há produtos com stock baixo. Abra o painel de stock.',
                tag: data.tag || 'saborgest-stock',
                data: {
                    url: data.url || 'stock.php',
                },
            }
        )
    );
});

// Ao tocar na notificação, abre o painel de stock ou foca uma janela já aberta.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const target = new URL(
        event.notification.data?.url || 'stock.php',
        self.registration.scope
    ).href;

    event.waitUntil((async () => {
        const windows = await clients.matchAll({
            type: 'window',
            includeUncontrolled: true,
        });

        for (const client of windows) {
            if ('focus' in client) {
                await client.focus();
                await client.navigate(target);
                return;
            }
        }

        await clients.openWindow(target);
    })());
});
