document.addEventListener('submit', (event) => {
    const form = event.target instanceof HTMLFormElement ? event.target : null;
    const message = form?.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.querySelectorAll('#academic-year-select').forEach((yearSelect) => {
    const form = yearSelect.closest('form');
    const rombelSelect = form?.querySelector('#rombel-select');

    if (!rombelSelect) {
        return;
    }

    const filterRombels = (clearInvalidSelection) => {
        const selectedYear = yearSelect.value;
        const selectedOption = rombelSelect.selectedOptions[0];

        Array.from(rombelSelect.options).forEach((option) => {
            const optionYear = option.dataset.academicYear;
            option.hidden = Boolean(selectedYear && optionYear && optionYear !== selectedYear);
        });

        if (
            clearInvalidSelection &&
            selectedOption?.dataset.academicYear &&
            selectedOption.dataset.academicYear !== selectedYear
        ) {
            rombelSelect.value = '';
        }
    };

    filterRombels(true);
    yearSelect.addEventListener('change', () => filterRombels(true));
});

const studentMenuToggle = document.querySelector('.student-menu-toggle');
const studentSidebar = studentMenuToggle?.closest('.student-sidebar');

if (studentMenuToggle && studentSidebar) {
    const closeStudentMenu = () => {
        studentSidebar.classList.remove('is-menu-open');
        studentMenuToggle.setAttribute('aria-expanded', 'false');
        studentMenuToggle.setAttribute('aria-label', 'Buka navigasi siswa');
    };

    studentMenuToggle.addEventListener('click', () => {
        const isExpanded = studentMenuToggle.getAttribute('aria-expanded') === 'true';
        studentSidebar.classList.toggle('is-menu-open', !isExpanded);
        studentMenuToggle.setAttribute('aria-expanded', String(!isExpanded));
        studentMenuToggle.setAttribute('aria-label', isExpanded ? 'Buka navigasi siswa' : 'Tutup navigasi siswa');
    });

    studentSidebar.querySelectorAll('.student-nav a').forEach((link) => {
        link.addEventListener('click', closeStudentMenu);
    });
}

document.querySelectorAll('[data-hero-carousel]').forEach((carousel) => {
    const slides = Array.from(carousel.querySelectorAll('[data-hero-slide]'));
    const indicators = Array.from(carousel.querySelectorAll('[data-hero-index]'));
    const previousButton = carousel.querySelector('[data-hero-previous]');
    const nextButton = carousel.querySelector('[data-hero-next]');
    const playbackButton = carousel.querySelector('[data-hero-toggle]');

    if (slides.length < 2 || !previousButton || !nextButton) {
        return;
    }

    let activeIndex = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
    let isPaused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let isHovered = false;
    let hasFocus = false;
    let autoplayTimer = null;

    const showSlide = (index) => {
        activeIndex = (index + slides.length) % slides.length;

        slides.forEach((slide, slideIndex) => {
            const isActive = slideIndex === activeIndex;
            slide.classList.toggle('is-active', isActive);
            slide.setAttribute('aria-hidden', String(!isActive));
            slide.toggleAttribute('inert', !isActive);
        });

        indicators.forEach((indicator, indicatorIndex) => {
            if (indicatorIndex === activeIndex) {
                indicator.setAttribute('aria-current', 'true');
            } else {
                indicator.removeAttribute('aria-current');
            }
        });
    };

    const updatePlaybackButton = () => {
        if (!playbackButton) {
            return;
        }

        playbackButton.setAttribute('aria-pressed', String(isPaused));
        playbackButton.setAttribute('aria-label', isPaused ? 'Putar banner otomatis' : 'Jeda banner otomatis');
    };

    const stopAutoplay = () => {
        if (autoplayTimer !== null) {
            window.clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    };

    const startAutoplay = () => {
        stopAutoplay();

        if (!isPaused && !isHovered && !hasFocus) {
            autoplayTimer = window.setInterval(() => showSlide(activeIndex + 1), 6000);
        }
    };

    updatePlaybackButton();

    previousButton.addEventListener('click', () => {
        showSlide(activeIndex - 1);
        startAutoplay();
    });

    nextButton.addEventListener('click', () => {
        showSlide(activeIndex + 1);
        startAutoplay();
    });

    indicators.forEach((indicator) => {
        indicator.addEventListener('click', () => {
            showSlide(Number(indicator.dataset.heroIndex));
            startAutoplay();
        });
    });

    if (playbackButton) {
        playbackButton.addEventListener('click', () => {
            isPaused = !isPaused;

            if (!isPaused && hasFocus) {
                hasFocus = false;
            }

            updatePlaybackButton();
            startAutoplay();
        });
    }

    carousel.addEventListener('mouseenter', () => {
        isHovered = true;
        stopAutoplay();
    });

    carousel.addEventListener('mouseleave', () => {
        isHovered = false;
        startAutoplay();
    });

    carousel.addEventListener('focusin', () => {
        hasFocus = true;
        stopAutoplay();
    });

    carousel.addEventListener('focusout', (event) => {
        if (!carousel.contains(event.relatedTarget)) {
            hasFocus = false;
            startAutoplay();
        }
    });

    startAutoplay();
});

const rombelAccordion = document.querySelector('[data-rombel-accordion]');

if (rombelAccordion) {
    document.addEventListener('toggle', (event) => {
        const details = event.target;

        if (!(details instanceof HTMLDetailsElement) || !details.matches('details.rombel-group') || !details.open) {
            return;
        }

        const body = details.querySelector('[data-rombel-body]');

        if (!body || body.dataset.loaded === '1') {
            return;
        }

        fetch(body.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((response) => (response.ok ? response.text() : Promise.reject(new Error(String(response.status)))))
            .then((html) => {
                body.innerHTML = html;
                body.dataset.loaded = '1';
            })
            .catch(() => {
                body.innerHTML = '<p class="rombel-group-loading">Gagal memuat daftar siswa. Tutup lalu buka lagi untuk mencoba ulang.</p>';
            });
    }, true);
}
