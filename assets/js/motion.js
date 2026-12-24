/* Public-site motion: AOS reveals, GSAP hero, parallax, leaves and carousels. */
(() => {
  'use strict';
  const calm = window.GS.calm;
  if (window.AOS) AOS.init({ duration: 700, easing: 'ease-out-cubic', once: true, offset: 60, disable: calm });
  if (window.Swiper && document.querySelector('.swiper')) {
    new Swiper('.swiper', { slidesPerView: 1.08, spaceBetween: 18, pagination: { el: '.swiper-pagination', clickable: true }, keyboard: true, a11y: true, breakpoints: { 768: { slidesPerView: 2, spaceBetween: 24 }, 1200: { slidesPerView: 3, spaceBetween: 24 } } });
  }
  if (calm || !window.gsap) return;
  gsap.registerPlugin(ScrollTrigger);
  if (document.querySelector('.hero')) {
    gsap.timeline({ defaults: { ease: 'power4.out' } })
      .from('.hero-img', { scale: 1.14, duration: 2.2, ease: 'power2.out' })
      .from('.hero h1 b', { yPercent: 110, duration: 1.1, stagger: 0.12 }, 0.15)
      .from('.hero-row > *', { y: 34, opacity: 0, duration: 0.9, stagger: 0.12 }, 0.7);
    gsap.to('.hero-img', { yPercent: 7, ease: 'none', scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true } });
    const box = document.querySelector('.leaves');
    for (let i = 0; i < (innerWidth < 768 ? 5 : 10); i += 1) {
      const leaf = document.createElement('i');
      box.append(leaf);
      gsap.set(leaf, { left: `${gsap.utils.random(2, 96)}%`, top: '-6%', scale: gsap.utils.random(0.4, 1.1), rotation: gsap.utils.random(0, 360) });
      const time = gsap.utils.random(14, 26);
      gsap.to(leaf, { top: '106%', rotation: '+=420', duration: time, repeat: -1, delay: -gsap.utils.random(0, time), ease: 'none' });
      gsap.to(leaf, { x: gsap.utils.random(40, 130), duration: gsap.utils.random(3, 6), repeat: -1, yoyo: true, ease: 'sine.inOut' });
    }
  }
  gsap.utils.toArray('.band > img').forEach((img) => gsap.fromTo(img, { yPercent: -7 }, { yPercent: 7, ease: 'none', scrollTrigger: { trigger: img.parentElement, scrub: true } }));
})();
