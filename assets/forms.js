(function () {
  function setup(form) {
    var button = form.querySelector('button[type="submit"]');
    var phone = form.querySelector('input[name="phone"]');
    var file = form.querySelector('input[type="file"]');
    var idleLabel = button ? button.textContent : "";
    var redirecting = false;

    var status = document.createElement("p");
    status.setAttribute("role", "status");
    status.setAttribute("aria-live", "polite");
    status.style.cssText = "margin:0;font-size:14px;line-height:1.5;display:none;width:100%";
    form.appendChild(status);

    function show(message, ok) {
      status.textContent = message;
      status.style.color = ok ? "#16a34a" : "#c42329";
      status.style.display = message ? "block" : "none";
    }

    if (phone) {
      phone.addEventListener("input", function () {
        phone.value = phone.value.replace(/\D+/g, "").slice(0, 10);
        phone.setCustomValidity("");
      });
    }
    if (file) {
      file.addEventListener("change", function () {
        file.setCustomValidity("");
        if (file.files[0] && file.files[0].size > 5 * 1024 * 1024) {
          file.setCustomValidity("The CV must be 5 MB or smaller.");
          file.reportValidity();
        }
      });
    }

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      show("", true);
      if (phone && !/^[6-9]\d{9}$/.test(phone.value)) {
        phone.setCustomValidity("Please enter a valid 10-digit mobile number.");
      }
      if (!form.checkValidity()) {
        form.reportValidity();
        return;
      }
      if (button) {
        button.disabled = true;
        button.textContent = "Sending...";
      }
      fetch(form.getAttribute("action"), {
        method: "POST",
        body: new FormData(form),
        headers: { "X-Requested-With": "fetch", "Accept": "application/json" }
      })
        .then(function (response) {
          return response.json().catch(function () { return { ok: false }; });
        })
        .then(function (result) {
          if (result && result.ok) {
            redirecting = true;
            form.reset();
            // lets the thank-you page count one lead (job applications are not leads)
            try { if (form.getAttribute("data-lead-form") !== "careers") { sessionStorage.setItem("msk_lead", "1"); } } catch (e) {}
            window.location.href = result.redirect || "/thank-you/";
          } else {
            show((result && result.message) || "Sorry, something went wrong. Please call +91 911 444 2345.", false);
          }
        })
        .catch(function () {
          show("Could not send. Please check your connection or call +91 911 444 2345.", false);
        })
        .then(function () {
          if (button && !redirecting) {
            button.disabled = false;
            button.textContent = idleLabel;
          }
        });
    });
  }

  function init() {
    document.querySelectorAll("form[data-lead-form]").forEach(setup);
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
