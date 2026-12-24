
// Raidió na Life — navigation transitions
document.addEventListener('livewire:navigated', () => {
    const main = document.querySelector('[data-flux-main], main');

    if (!main) return;

    main.removeAttribute('data-rnal-enter');

    requestAnimationFrame(() => {
        main.setAttribute('data-rnal-enter', '');
    });
});
