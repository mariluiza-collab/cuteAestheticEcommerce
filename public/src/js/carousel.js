document.addEventListener('DOMContentLoaded', function () {

  /* ============================
     CARROSSEL DO HERO
  ============================ */

  const carousel = document.querySelector('[data-carousel]');
  if (carousel) {
    const slides = Array.from(carousel.querySelectorAll('.hero-slide'));
    const dots = Array.from(carousel.querySelectorAll('.hero-dot'));
    const prevBtn = carousel.querySelector('[data-carousel-prev]');
    const nextBtn = carousel.querySelector('[data-carousel-next]');

    let current = 0;
    let timer = null;
    const INTERVAL = 6000;

    function goTo(index) {
      slides[current].classList.remove('is-active');
      dots[current].classList.remove('is-active');

      current = (index + slides.length) % slides.length;

      slides[current].classList.add('is-active');
      dots[current].classList.add('is-active');
    }

    function next() { goTo(current + 1); }
    function prev() { goTo(current - 1); }

    function startAuto() {
      stopAuto();
      timer = setInterval(next, INTERVAL);
    }

    function stopAuto() {
      if (timer) clearInterval(timer);
      timer = null;
    }

    if (nextBtn) nextBtn.addEventListener('click', () => { next(); startAuto(); });
    if (prevBtn) prevBtn.addEventListener('click', () => { prev(); startAuto(); });

    dots.forEach((dot, index) => {
      dot.addEventListener('click', () => {
        goTo(index);
        startAuto();
      });
    });

    carousel.addEventListener('mouseenter', stopAuto);
    carousel.addEventListener('mouseleave', startAuto);

    startAuto();
  }

  /* ============================
     POPUP DE CONTA
  ============================ */

  const accBtn = document.querySelector('.account-toggle');
  const accPopup = document.querySelector('.account-popup');

  if (accBtn && accPopup) {
    accBtn.addEventListener('click', function (e) {
      const open = accPopup.classList.toggle('active');
      accPopup.hidden = !open;
      accBtn.setAttribute('aria-expanded', open);
      e.stopPropagation();
    });

    document.addEventListener('click', function (e) {
      if (!accPopup.contains(e.target) && !accBtn.contains(e.target)) {
        accPopup.classList.remove('active');
        accPopup.hidden = true;
        accBtn.setAttribute('aria-expanded', 'false');
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        accPopup.classList.remove('active');
        accPopup.hidden = true;
        accBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* ============================
     POPUP DE BUSCA
  ============================ */

  const searchBtn = document.querySelector('.icon-search');
  const searchPopup = document.getElementById('searchPopup');

  if (searchBtn && searchPopup) {

    searchBtn.addEventListener('click', function (e) {
      const isHidden = searchPopup.hasAttribute('hidden');

      if (isHidden) {
        searchPopup.removeAttribute('hidden');
        const input = searchPopup.querySelector('input[name="search"]');
        if (input) input.focus();
      } else {
        searchPopup.setAttribute('hidden', '');
      }

      e.stopPropagation();
    });

    document.addEventListener('click', function (e) {
      if (!searchPopup.contains(e.target) && !searchBtn.contains(e.target)) {
        searchPopup.setAttribute('hidden', '');
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        searchPopup.setAttribute('hidden', '');
      }
    });
  }

});
