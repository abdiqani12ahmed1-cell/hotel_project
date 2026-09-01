// Section: Apply saved theme immediately before render
(function () {
    const savedTheme = localStorage.getItem('hotel-theme');
    if (savedTheme === 'dark') {
        document.documentElement.classList.add('dark-mode');
    }
})();

document.addEventListener('DOMContentLoaded', () => {
    // Section: Elements
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mainNav = document.getElementById('mainNav');
    const themeToggle = document.getElementById('themeToggle');
    const siteHeader = document.getElementById('siteHeader');

    // Section: Ensure dark mode class is synced with body
    if (localStorage.getItem('hotel-theme') === 'dark') {
        document.body.classList.add('dark-mode');
        document.documentElement.classList.add('dark-mode');
    }

    // Section: Mobile Navigation Toggle
    if (mobileMenuBtn && mainNav) {
        mobileMenuBtn.addEventListener('click', () => {
            const isOpen = mainNav.classList.toggle('open');
            mobileMenuBtn.setAttribute('aria-expanded', isOpen.toString());
            mobileMenuBtn.innerHTML = isOpen
                ? '<i class="fa-solid fa-xmark"></i>'
                : '<i class="fa-solid fa-bars"></i>';
        });

        const navLinks = mainNav.querySelectorAll('.nav-link');
        navLinks.forEach((link) => {
            link.addEventListener('click', () => {
                mainNav.classList.remove('open');
                mobileMenuBtn.setAttribute('aria-expanded', 'false');
                mobileMenuBtn.innerHTML = '<i class="fa-solid fa-bars"></i>';
            });
        });
    }

    // Section: Header Shadow on Scroll
    window.addEventListener('scroll', () => {
        if (siteHeader) {
            siteHeader.classList.toggle('scrolled', window.scrollY > 20);
        }
    });

    // Section: Theme Toggle Controls
    const themeToggles = document.querySelectorAll('.theme-toggle');

    function updateThemeToggleUI() {
        if (!themeToggles.length) return;
        const isDarkMode = document.documentElement.classList.contains('dark-mode') || document.body.classList.contains('dark-mode');
        
        themeToggles.forEach((toggle) => {
            toggle.innerHTML = isDarkMode
                ? '<i class="fa-solid fa-sun"></i>'
                : '<i class="fa-solid fa-moon"></i>';
            toggle.setAttribute('aria-label', isDarkMode ? 'Switch to light mode' : 'Switch to dark mode');
            toggle.setAttribute('title', isDarkMode ? 'Switch to light mode' : 'Switch to dark mode');
        });
    }

    if (themeToggles.length) {
        updateThemeToggleUI();

        themeToggles.forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const isDarkMode = document.documentElement.classList.toggle('dark-mode');
                document.body.classList.toggle('dark-mode', isDarkMode);

                localStorage.setItem('hotel-theme', isDarkMode ? 'dark' : 'light');
                updateThemeToggleUI();
            });
        });
    }
});