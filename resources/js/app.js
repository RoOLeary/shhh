import './components/rich-text-editor';

// Raidió na Life — coordinated navigation transitions

let resumingNavigation = false;
let navigationPending = false;

document.addEventListener('livewire:navigate', (event) => {
    if (resumingNavigation) return;

    if (
        !document.startViewTransition ||
        window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
        event.detail.history
    ) {
        return;
    }

    if (navigationPending) {
        event.preventDefault();
        return;
    }

    event.preventDefault();

    const url = event.detail.url.href;

    navigationPending = true;

    const transition = document.startViewTransition(() => {
        return new Promise((resolve) => {
            let timeout;

            const finish = () => {
                clearTimeout(timeout);

                document.removeEventListener(
                    'livewire:navigated',
                    finish
                );

                resolve();
            };

            document.addEventListener(
                'livewire:navigated',
                finish,
                { once: true }
            );

            timeout = setTimeout(finish, 1500);

            resumingNavigation = true;

            try {
                window.Livewire.navigate(url);
            } catch (error) {
                finish();
                throw error;
            } finally {
                resumingNavigation = false;
            }
        });
    });

    transition.finished
        .catch(() => {})
        .finally(() => {
            navigationPending = false;
        });
});
