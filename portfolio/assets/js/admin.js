/**
 * Admin panel helpers (no inline scripts are used anywhere, so the strict
 * Content-Security-Policy stays intact).
 */
(function () {
  "use strict";

  // Confirm before destructive actions: <button data-confirm="Delete this?">
  document.addEventListener("click", function (event) {
    var el = event.target.closest("[data-confirm]");
    if (el && !window.confirm(el.getAttribute("data-confirm"))) {
      event.preventDefault();
    }
  });

  // Live preview of a freshly chosen image: <input type="file" data-preview="#imgId">
  document.querySelectorAll("input[type=file][data-preview]").forEach(function (input) {
    input.addEventListener("change", function () {
      var target = document.querySelector(input.getAttribute("data-preview"));
      var file = input.files && input.files[0];
      if (!target || !file) return;
      target.src = URL.createObjectURL(file);
      target.classList.remove("d-none");
    });
  });

  // Show the value of a range slider: <input type=range data-output="#outId">
  document.querySelectorAll("input[type=range][data-output]").forEach(function (range) {
    var out = document.querySelector(range.getAttribute("data-output"));
    if (!out) return;
    var update = function () { out.textContent = range.value + "%"; };
    range.addEventListener("input", update);
    update();
  });

  // Keep the colour picker and its hex text box in sync.
  document.querySelectorAll("input[type=color][data-hex-target]").forEach(function (picker) {
    var text = document.querySelector(picker.getAttribute("data-hex-target"));
    if (!text) return;
    picker.addEventListener("input", function () { text.value = picker.value; });
    text.addEventListener("input", function () {
      if (/^#[0-9a-fA-F]{6}$/.test(text.value)) picker.value = text.value;
    });
  });
})();
