(function () {
  // Remembers which ad or campaign brought the visitor (from the link they clicked) and sends it with the enquiry.
  var KEYS = ["utm_source", "utm_medium", "utm_campaign", "utm_content", "fbclid", "gclid"];
  var saved = {};
  try { saved = JSON.parse(sessionStorage.getItem("msk_utm") || "{}") || {}; } catch (e) { saved = {}; }

  try {
    var params = new URLSearchParams(window.location.search);
    var found = false;
    KEYS.forEach(function (k) {
      var v = params.get(k);
      if (v) { saved[k] = v.slice(0, 190); found = true; }
    });
    if (found) { sessionStorage.setItem("msk_utm", JSON.stringify(saved)); }
  } catch (e) { /* older browser: no tags, the form still works */ }

  function add(form, name, value) {
    if (!value || form.querySelector('input[name="' + name + '"]')) return;
    var input = document.createElement("input");
    input.type = "hidden";
    input.name = name;
    input.value = value;
    form.appendChild(input);
  }

  function init() {
    document.querySelectorAll('form[action="/api/submit.php"]').forEach(function (form) {
      add(form, "utm_source", saved.utm_source);
      add(form, "utm_medium", saved.utm_medium);
      add(form, "utm_campaign", saved.utm_campaign);
      add(form, "utm_content", saved.utm_content);
      add(form, "click_id", saved.fbclid || saved.gclid);
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
