document.addEventListener('DOMContentLoaded', () => {
    const menuToggle = document.querySelector('.menu-toggle');
    const header = document.querySelector('.header');
    const navLinks = document.querySelectorAll('.menu a');
    const menuOverlay = document.querySelector('[data-close-menu]');

    const closeMenu = () => {
        if (!header || !menuToggle) return;

        header.classList.remove('nav-open');
        document.body.classList.remove('menu-open');
        menuToggle.setAttribute('aria-expanded', 'false');
    };

    if (!menuToggle || !header) return;

    menuToggle.addEventListener('click', () => {
        const isOpen = header.classList.toggle('nav-open');
        document.body.classList.toggle('menu-open', isOpen);
        menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    if (menuOverlay) {
        menuOverlay.addEventListener('click', closeMenu);
    }

    navLinks.forEach(link => link.addEventListener('click', closeMenu));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeMenu();
    });
});
