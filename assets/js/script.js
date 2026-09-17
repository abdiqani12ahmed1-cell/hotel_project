// Section: Apply saved theme immediately before render
(function () {
    const savedTheme = localStorage.getItem('hotel-theme');
    if (savedTheme === 'dark') {
        document.documentElement.classList.add('dark-mode');
    }
})();

document.addEventListener('DOMContentLoaded', () => {
    // Section: Room detail photo viewer
    const roomViewer = document.querySelector('[data-room-viewer]');
    const roomSlidesElement = document.querySelector('[data-room-slides]');

    if (roomViewer && roomSlidesElement) {
        const roomSlides = JSON.parse(roomSlidesElement.textContent);
        const roomPhoto = roomViewer.querySelector('[data-room-photo]');
        const roomCaption = document.querySelector('[data-room-caption]');
        const roomCounter = roomViewer.querySelector('[data-room-counter]');
        let currentRoomSlide = 0;

        function showRoomSlide(slideIndex) {
            currentRoomSlide = (slideIndex + roomSlides.length) % roomSlides.length;
            const slide = roomSlides[currentRoomSlide];
            roomPhoto.src = slide.image;
            roomPhoto.alt = slide.label;
            roomCaption.textContent = slide.label;
            roomCounter.textContent = `${currentRoomSlide + 1} / ${roomSlides.length}`;
        }

        roomViewer.querySelector('[data-room-previous]').addEventListener('click', () => {
            showRoomSlide(currentRoomSlide - 1);
        });

        roomViewer.querySelector('[data-room-next]').addEventListener('click', () => {
            showRoomSlide(currentRoomSlide + 1);
        });
    }

    // Section: Slow homepage hero slideshow
    const heroSlides = document.querySelectorAll('[data-hero-slideshow] .hero-slide');
    if (heroSlides.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        let activeHeroSlide = 0;

        window.setInterval(() => {
            heroSlides[activeHeroSlide].classList.remove('is-active');
            activeHeroSlide = (activeHeroSlide + 1) % heroSlides.length;
            heroSlides[activeHeroSlide].classList.add('is-active');
        }, 4500);
    }

    // Section: Elements
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mainNav = document.getElementById('mainNav');
    const siteHeader = document.getElementById('siteHeader');

    // Section: Sidebar Elements
    const dashboardSidebar = document.getElementById('dashboardSidebar');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    const sidebarToggleBtns = document.querySelectorAll('.sidebar-toggle-btn');

    // Section: Ensure dark mode class is synced with body
    if (localStorage.getItem('hotel-theme') === 'dark') {
        document.body.classList.add('dark-mode');
        document.documentElement.classList.add('dark-mode');
    }

    // Section: Mobile Website Navigation Toggle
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

    // Section: Dashboard Sidebar Navigation Toggle (Mobile & Tablet)
    function openDashboardSidebar() {
        if (dashboardSidebar) {
            dashboardSidebar.classList.add('open');
        }
        if (sidebarBackdrop) {
            sidebarBackdrop.classList.add('open');
        }
        document.body.classList.add('sidebar-open');
    }

    function closeDashboardSidebar() {
        if (dashboardSidebar) {
            dashboardSidebar.classList.remove('open');
        }
        if (sidebarBackdrop) {
            sidebarBackdrop.classList.remove('open');
        }
        document.body.classList.remove('sidebar-open');
    }

    if (sidebarToggleBtns.length) {
        sidebarToggleBtns.forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                openDashboardSidebar();
            });
        });
    }

    if (sidebarCloseBtn) {
        sidebarCloseBtn.addEventListener('click', (e) => {
            e.preventDefault();
            closeDashboardSidebar();
        });
    }

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', () => {
            closeDashboardSidebar();
        });
    }

    // Close on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && dashboardSidebar && dashboardSidebar.classList.contains('open')) {
            closeDashboardSidebar();
        }
    });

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
            const icon = toggle.querySelector('i');
            const labelText = toggle.querySelector('.theme-label-text');
            
            if (icon) {
                icon.className = isDarkMode ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            } else {
                toggle.innerHTML = isDarkMode
                    ? '<i class="fa-solid fa-sun"></i>'
                    : '<i class="fa-solid fa-moon"></i>';
            }

            if (labelText) {
                labelText.textContent = isDarkMode ? 'Light Mode' : 'Dark Mode';
            }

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

                // If reports page with chart.js is open, trigger chart re-render
                if (typeof renderReportsCharts === 'function') {
                    renderReportsCharts();
                }
                if (typeof renderDashboardCharts === 'function') {
                    renderDashboardCharts();
                }
            });
        });
    }
});