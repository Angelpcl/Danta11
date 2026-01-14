// js/main.js
document.addEventListener('DOMContentLoaded', () => {
  // Año dinámico en el footer
  const yearEl = document.getElementById('year');
  if (yearEl) yearEl.textContent = new Date().getFullYear();

  // Toggle menú móvil
  const navToggle = document.getElementById('navToggle');
  const mobileMenu = document.getElementById('mobileMenu');
  if (navToggle && mobileMenu) {
    navToggle.addEventListener('click', () => {
      const expanded = navToggle.getAttribute('aria-expanded') === 'true';
      navToggle.setAttribute('aria-expanded', String(!expanded));
      mobileMenu.hidden = expanded;
      if (!mobileMenu.hidden) {
        // dar foco al primer enlace del menú
        mobileMenu.querySelector('a')?.focus();
      }
    });

    // cerrar menú al seleccionar enlace (móvil)
    mobileMenu.querySelectorAll('a').forEach(a =>
      a.addEventListener('click', () => {
        navToggle.setAttribute('aria-expanded', 'false');
        mobileMenu.hidden = true;
        navToggle.focus();
      })
    );

    // cerrar con Escape
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !mobileMenu.hidden) {
        mobileMenu.hidden = true;
        navToggle.setAttribute('aria-expanded', 'false');
        navToggle.focus();
      }
    });

    // si se redimensiona a pantalla grande, asegurar que menú móvil esté oculto
    window.addEventListener('resize', () => {
      if (window.innerWidth > 700) {
        mobileMenu.hidden = true;
        navToggle.setAttribute('aria-expanded', 'false');
      }
    });

    // cerrar menú si se hace click fuera
    document.addEventListener('click', (e) => {
      if (!mobileMenu.hidden && !mobileMenu.contains(e.target) && !navToggle.contains(e.target)) {
        mobileMenu.hidden = true;
        navToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // Formulario de contacto (simulado)
  const contactForm = document.querySelector('.contact-form');
  if (contactForm) {
    contactForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const name = (contactForm.querySelector('[name=name]')?.value || '').trim();
      alert(`Gracias ${name || 'Paciente'}, tu mensaje fue enviado (simulación).`);
      contactForm.reset();
    });
  }

  // Smooth scroll para enlaces internos (#)
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', (e) => {
      const href = a.getAttribute('href');
      if (href && href.length > 1) {
        const target = document.querySelector(href);
        if (target) {
          e.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }
    });
  });
});
