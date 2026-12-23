/**
 * Portfolio — Main JavaScript
 * Navbar behaviour, active-link highlighting, progress-bar animation and the
 * AJAX contact form (posts to contact-process.php, falls back to a normal
 * form submit if JavaScript is unavailable).
 */

(function () {
  "use strict";

  const navLinks = document.querySelectorAll("#navbarNav .nav-link");
  const sections = document.querySelectorAll("section[id]");
  const contactForm = document.getElementById("contactForm");
  const navbarCollapse = document.getElementById("navbarNav");

  /** Update active state on navbar links based on scroll position. */
  function setActiveNavLink() {
    const scrollPos = window.scrollY + 100;

    sections.forEach(function (section) {
      const sectionTop = section.offsetTop;
      const sectionHeight = section.offsetHeight;
      const sectionId = section.getAttribute("id");

      if (scrollPos >= sectionTop && scrollPos < sectionTop + sectionHeight) {
        navLinks.forEach(function (link) {
          link.classList.toggle("active", link.getAttribute("href") === "#" + sectionId);
        });
      }
    });
  }

  /** Close mobile navbar after clicking a nav link. */
  function closeMobileNav() {
    if (navbarCollapse && navbarCollapse.classList.contains("show")) {
      const collapseInstance = bootstrap.Collapse.getInstance(navbarCollapse);
      if (collapseInstance) {
        collapseInstance.hide();
      }
    }
  }

  /** Animate progress bars when the skills section enters the viewport. */
  function animateProgressBars() {
    const skillsSection = document.getElementById("skills");
    if (!skillsSection || !("IntersectionObserver" in window)) return;

    const observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            skillsSection.querySelectorAll(".progress-bar").forEach(function (bar) {
              const width = bar.style.width;
              bar.style.width = "0";
              requestAnimationFrame(function () {
                bar.style.width = width;
              });
            });
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.25 }
    );

    observer.observe(skillsSection);
  }

  /* ----------------------------------------------------------------------
     Contact form
     ---------------------------------------------------------------------- */

  function showStatus(type, text) {
    const box = document.getElementById("formStatus");
    if (!box) return;
    box.className = "alert alert-" + type + " mb-0";
    box.textContent = text;
  }

  function clearFieldErrors() {
    contactForm.querySelectorAll(".is-invalid").forEach(function (el) {
      el.classList.remove("is-invalid");
    });
  }

  function showFieldErrors(errors) {
    Object.keys(errors || {}).forEach(function (name) {
      const input = contactForm.elements[name];
      const feedback = contactForm.querySelector('[data-error-for="' + name + '"]');
      if (input) input.classList.add("is-invalid");
      if (feedback) feedback.textContent = errors[name];
    });
  }

  function handleFormSubmit(event) {
    clearFieldErrors();

    if (!contactForm.checkValidity()) {
      event.preventDefault();
      contactForm.classList.add("was-validated");
      return;
    }

    // No fetch support: let the browser submit normally (server redirects back).
    if (!window.fetch || !window.FormData) return;

    event.preventDefault();
    contactForm.classList.remove("was-validated");

    const button = document.getElementById("contactSubmit");
    const label = button.querySelector(".btn-label");
    const originalLabel = label.textContent;
    button.disabled = true;
    label.textContent = "Sending…";

    fetch(contactForm.action, {
      method: "POST",
      body: new FormData(contactForm),
      headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" },
      credentials: "same-origin"
    })
      .then(function (response) {
        return response.json().catch(function () {
          return { ok: false, message: "Something went wrong. Please try again." };
        });
      })
      .then(function (result) {
        if (result.ok) {
          showStatus("success", result.message);
          contactForm.reset();
        } else {
          showStatus("danger", result.message || "Something went wrong. Please try again.");
          showFieldErrors(result.errors);
        }
      })
      .catch(function () {
        showStatus("danger", "Network error. Please check your connection and try again.");
      })
      .finally(function () {
        button.disabled = false;
        label.textContent = originalLabel;
      });
  }

  /* Event Listeners */

  window.addEventListener("scroll", setActiveNavLink);
  window.addEventListener("load", setActiveNavLink);

  navLinks.forEach(function (link) {
    link.addEventListener("click", closeMobileNav);
  });

  if (contactForm) {
    contactForm.addEventListener("submit", handleFormSubmit);
  }

  animateProgressBars();
})();
