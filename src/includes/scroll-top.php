<button class="scroll-top-btn" id="scrollTopBtn" type="button"
        aria-label="Cuộn lên đầu trang" title="Lên đầu trang">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="2" stroke-linecap="round"
         stroke-linejoin="round" aria-hidden="true">
        <path d="m18 15-6-6-6 6"/>
    </svg>
</button>

<script>
(function () {
    'use strict';

    var button = document.getElementById('scrollTopBtn');
    var scrollThreshold = 300;

    function updateButtonVisibility() {
        button.classList.toggle('is-visible', window.scrollY > scrollThreshold);
    }

    window.addEventListener('scroll', updateButtonVisibility, { passive: true });
    updateButtonVisibility();

    button.addEventListener('click', function () {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            window.scrollTo(0, 0);
        } else {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });
})();
</script>
