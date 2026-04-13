/* ============================================================
   BAGGERUNGEN MITTERLEHNER – Main JavaScript
   Austrian Excavation Company Website | Dark Theme
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

  /* ============================================================
     1. PARTICLE ANIMATION (Canvas-based)
     ============================================================ */

  var ParticleSystem = (function () {
    var canvas = document.getElementById('bgParticles');
    if (!canvas) return null;

    var ctx = canvas.getContext('2d');
    var particles = [];
    var w, h;
    var mouseX = -1000, mouseY = -1000;
    var connectDist = 120;
    var animationId = null;

    // Particle color definitions with proper alpha ranges
    var colors = {
      orange: { r: 212, g: 129, b: 42 },
      olive: { r: 122, g: 140, b: 68 },
      green: { r: 90, g: 143, b: 105 }
    };

    function resizeCanvas() {
      w = canvas.width = window.innerWidth;
      h = canvas.height = window.innerHeight;
      connectDist = Math.min(120, w / 8);
    }

    function initParticles() {
      particles = [];
      var count = Math.floor((w * h) / 8000);
      count = Math.max(60, Math.min(count, 150));

      for (var i = 0; i < count; i++) {
        var rand = Math.random();
        var type;

        // Color distribution: 40% orange, 40% olive, 20% green
        if (rand < 0.4) {
          type = 'orange';
        } else if (rand < 0.8) {
          type = 'olive';
        } else {
          type = 'green';
        }

        particles.push({
          x: Math.random() * w,
          y: Math.random() * h,
          vx: (Math.random() - 0.5) * 0.4,
          vy: (Math.random() - 0.5) * 0.4,
          size: Math.random() * 3.5 + 1.5,
          baseAlpha: Math.random() * 0.45 + 0.25,
          type: type,
          pulse: Math.random() * Math.PI * 2,
          speed: Math.random() * 0.35 + 0.15
        });
      }
    }

    function getParticleColor(type, alpha) {
      var color = colors[type] || colors.green;
      return 'rgba(' + color.r + ', ' + color.g + ', ' + color.b + ', ' + alpha + ')';
    }

    function drawConnections() {
      // Particle-to-particle connections
      for (var i = 0; i < particles.length; i++) {
        for (var j = i + 1; j < particles.length; j++) {
          var dx = particles[i].x - particles[j].x;
          var dy = particles[i].y - particles[j].y;
          var dist = Math.sqrt(dx * dx + dy * dy);

          if (dist < connectDist) {
            var lineAlpha = (1 - dist / connectDist) * 0.08;
            ctx.beginPath();
            ctx.moveTo(particles[i].x, particles[i].y);
            ctx.lineTo(particles[j].x, particles[j].y);
            ctx.strokeStyle = getParticleColor(particles[i].type, lineAlpha);
            ctx.lineWidth = 0.6;
            ctx.stroke();
          }
        }

        // Mouse interaction: particles attracted within 150px
        var mdx = particles[i].x - mouseX;
        var mdy = particles[i].y - mouseY;
        var mDist = Math.sqrt(mdx * mdx + mdy * mdy);

        if (mDist < 150) {
          var mAlpha = (1 - mDist / 150) * 0.06;
          ctx.beginPath();
          ctx.moveTo(particles[i].x, particles[i].y);
          ctx.lineTo(mouseX, mouseY);
          ctx.strokeStyle = getParticleColor(particles[i].type, mAlpha);
          ctx.lineWidth = 0.5;
          ctx.stroke();

          // Slight attraction to mouse
          var attractForce = 0.02 * (1 - mDist / 150);
          particles[i].vx += (mouseX - particles[i].x) * attractForce * 0.0001;
          particles[i].vy += (mouseY - particles[i].y) * attractForce * 0.0001;
        }
      }
    }

    function updateAndDraw() {
      ctx.clearRect(0, 0, w, h);
      var time = Date.now() * 0.001;

      drawConnections();

      // Update and draw particles
      for (var i = 0; i < particles.length; i++) {
        var p = particles[i];

        // Update position
        p.x += p.vx * p.speed;
        p.y += p.vy * p.speed;
        p.pulse += 0.015;

        // Wrap around screen edges with padding
        if (p.x < -20) p.x = w + 20;
        if (p.x > w + 20) p.x = -20;
        if (p.y < -20) p.y = h + 20;
        if (p.y > h + 20) p.y = -20;

        // Calculate pulsing alpha (0.25 to 0.70 range)
        var pulseFactor = Math.sin(p.pulse + time * 0.5) * 0.2;
        var alpha = Math.max(0.25, Math.min(0.70, p.baseAlpha + pulseFactor));

        // Draw particle
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
        ctx.fillStyle = getParticleColor(p.type, alpha);
        ctx.fill();
      }

      animationId = requestAnimationFrame(updateAndDraw);
    }

    function init() {
      resizeCanvas();
      initParticles();
      updateAndDraw();

      // Handle window resize
      window.addEventListener('resize', function () {
        resizeCanvas();
        initParticles();
      }, { passive: true });

      // Track mouse position
      document.addEventListener('mousemove', function (e) {
        mouseX = e.clientX;
        mouseY = e.clientY;
      }, { passive: true });

      // Reset mouse position when leaving document
      document.addEventListener('mouseleave', function () {
        mouseX = -1000;
        mouseY = -1000;
      });

      // Reduce particles on mobile devices
      if (window.innerWidth < 768) {
        for (var i = particles.length - 1; i > particles.length * 0.6; i--) {
          particles.splice(i, 1);
        }
      }
    }

    return {
      init: init,
      destroy: function () {
        if (animationId) cancelAnimationFrame(animationId);
      }
    };
  })();

  if (ParticleSystem) {
    ParticleSystem.init();
  }


  /* ============================================================
     2. MOBILE NAVIGATION
     ============================================================ */

  var MobileNav = (function () {
    var burger = document.querySelector('.header__burger');
    var nav = document.querySelector('.header__nav');

    if (!burger || !nav) return null;

    function toggleMenu() {
      var isOpen = burger.classList.toggle('is-open');
      nav.classList.toggle('is-open');
      burger.setAttribute('aria-expanded', isOpen);
      document.body.style.overflow = isOpen ? 'hidden' : '';
    }

    function closeMenu() {
      burger.classList.remove('is-open');
      nav.classList.remove('is-open');
      burger.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
    }

    function init() {
      burger.addEventListener('click', toggleMenu);

      nav.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', closeMenu);
      });
    }

    return { init: init };
  })();

  if (MobileNav) MobileNav.init();


  /* ============================================================
     3. ACTIVE NAVIGATION LINK
     ============================================================ */

  (function () {
    var currentPath = window.location.pathname.split('/').pop() || 'index.html';

    document.querySelectorAll('.header__nav a').forEach(function (link) {
      var href = link.getAttribute('href');
      if (href === currentPath || (currentPath === '' && href === 'index.html')) {
        link.classList.add('active');
      }
    });
  })();


  /* ============================================================
     4. SCROLL ANIMATIONS WITH STAGGER
     ============================================================ */

  (function () {
    var fadeElements = document.querySelectorAll('.fade-in');

    if (fadeElements.length === 0) return;

    if ('IntersectionObserver' in window) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry, index) {
          if (entry.isIntersecting) {
            // Set stagger delay on children
            var children = entry.target.querySelectorAll('[class*="fade-in"]');
            children.forEach(function (child, childIndex) {
              child.style.setProperty('--stagger', childIndex * 80 + 'ms');
            });

            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      }, {
        threshold: 0.1,
        rootMargin: '0px 0px -100px 0px'
      });

      fadeElements.forEach(function (el) {
        observer.observe(el);
      });
    } else {
      // Fallback for browsers without IntersectionObserver
      fadeElements.forEach(function (el) {
        el.classList.add('is-visible');
      });
    }
  })();


  /* ============================================================
     5. HEADER SCROLL EFFECT
     ============================================================ */

  (function () {
    var header = document.querySelector('.header');
    if (!header) return;

    var lastScrollY = 0;

    window.addEventListener('scroll', function () {
      var scrollY = window.scrollY;

      if (scrollY > 50) {
        header.classList.add('header--scrolled');
      } else {
        header.classList.remove('header--scrolled');
      }

      lastScrollY = scrollY;
    }, { passive: true });
  })();


  /* ============================================================
     6. BACK TO TOP BUTTON
     ============================================================ */

  (function () {
    var backToTop = document.querySelector('.back-to-top');
    if (!backToTop) return;

    window.addEventListener('scroll', function () {
      if (window.scrollY > 400) {
        backToTop.classList.add('visible');
      } else {
        backToTop.classList.remove('visible');
      }
    }, { passive: true });

    backToTop.addEventListener('click', function (e) {
      e.preventDefault();
      window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });
    });
  })();


  /* ============================================================
     7. CONTACT FORM (AJAX)
     ============================================================ */

  (function () {
    var form = document.querySelector('.contact-form');
    if (!form) return;

    function getFieldValue(id) {
      var field = document.getElementById(id);
      return field ? field.value.trim() : '';
    }

    function setFieldError(fieldId, errorId) {
      var field = document.getElementById(fieldId);
      var error = document.getElementById(errorId);

      if (field) field.classList.add('error');
      if (error) error.classList.add('visible');
    }

    function clearErrors() {
      form.querySelectorAll('[class*="error"]').forEach(function (el) {
        el.classList.remove('visible');
      });
      form.querySelectorAll('[class*="input"], [class*="textarea"], [class*="select"]').forEach(function (el) {
        el.classList.remove('error');
      });
    }

    function validateForm() {
      clearErrors();

      var name = getFieldValue('field-name');
      var phone = getFieldValue('field-phone');
      var email = getFieldValue('field-email');
      var location = getFieldValue('field-location');
      var service = getFieldValue('field-service');
      var message = getFieldValue('field-message');
      var privacy = document.getElementById('field-privacy');

      var isValid = true;

      if (name.length < 2) {
        setFieldError('field-name', 'error-name');
        isValid = false;
      }

      if (phone.length < 6) {
        setFieldError('field-phone', 'error-phone');
        isValid = false;
      }

      var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailPattern.test(email)) {
        setFieldError('field-email', 'error-email');
        isValid = false;
      }

      if (location.length < 2) {
        setFieldError('field-location', 'error-location');
        isValid = false;
      }

      if (service === '') {
        setFieldError('field-service', 'error-service');
        isValid = false;
      }

      if (message.length < 10) {
        setFieldError('field-message', 'error-message');
        isValid = false;
      }

      if (privacy && !privacy.checked) {
        var privacyError = document.getElementById('error-privacy');
        if (privacyError) privacyError.classList.add('visible');
        isValid = false;
      }

      return isValid;
    }

    function submitForm(e) {
      e.preventDefault();

      if (!validateForm()) return;

      var btn = form.querySelector('button[type="submit"]');
      var statusEl = document.querySelector('.form-status');
      var originalText = btn ? btn.textContent : 'Senden';

      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Wird gesendet...';
      }

      var formData = new FormData(form);

      // Check honeypot field for spam
      var honeypot = formData.get('_gotcha');
      if (honeypot) {
        if (btn) {
          btn.disabled = false;
          btn.textContent = originalText;
        }
        if (statusEl) statusEl.classList.remove('visible');
        form.reset();
        return;
      }

      // Submit via fetch
      fetch(form.getAttribute('action') || 'assets/php/send.php', {
        method: 'POST',
        body: formData
      })
        .then(function (response) {
          return response.json();
        })
        .then(function (data) {
          if (btn) {
            btn.disabled = false;
            btn.textContent = originalText;
          }

          if (data.success) {
            if (statusEl) {
              statusEl.textContent = data.message || 'Nachricht erfolgreich versendet!';
              statusEl.classList.add('success', 'visible');
            }
            form.reset();
          } else {
            if (statusEl) {
              statusEl.textContent = data.message || 'Fehler beim Senden.';
              statusEl.classList.add('error', 'visible');
            }
          }
        })
        .catch(function (error) {
          if (btn) {
            btn.disabled = false;
            btn.textContent = originalText;
          }
          if (statusEl) {
            statusEl.textContent = 'Verbindungsfehler. Bitte versuche es später erneut.';
            statusEl.classList.add('error', 'visible');
          }
        });
    }

    form.addEventListener('submit', submitForm);
  })();


  /* ============================================================
     8. URL PARAMETER HANDLING (Success/Error Messages)
     ============================================================ */

  (function () {
    if (typeof URLSearchParams === 'undefined') return;

    var params = new URLSearchParams(window.location.search);
    var success = params.get('success');
    var error = params.get('error');
    var statusEl = document.querySelector('.form-status');

    if (success === '1' && statusEl) {
      statusEl.textContent = 'Vielen Dank! Deine Nachricht wurde erfolgreich versendet.';
      statusEl.classList.add('success', 'visible');
    } else if (error === '1' && statusEl) {
      statusEl.textContent = 'Es gab einen Fehler beim Senden deiner Nachricht. Bitte versuch es später erneut.';
      statusEl.classList.add('error', 'visible');
    }
  })();


  /* ============================================================
     9. SMOOTH SCROLL FOR ANCHOR LINKS
     ============================================================ */

  document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
    anchor.addEventListener('click', function (e) {
      var href = this.getAttribute('href');
      var target = document.querySelector(href);

      if (target) {
        e.preventDefault();
        target.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      }
    });
  });

});

