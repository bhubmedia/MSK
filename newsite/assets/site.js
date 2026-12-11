(function () {
  function closest(element, selector) {
    return element && element.closest ? element.closest(selector) : null;
  }

  document.querySelectorAll("[data-dropdown]").forEach(function (dropdown) {
    var toggle = dropdown.querySelector("[data-dropdown-toggle]");
    var panel = dropdown.querySelector("[data-dropdown-panel]");
    if (!toggle || !panel) return;

    toggle.addEventListener("click", function (event) {
      event.preventDefault();
      event.stopPropagation();
      var willOpen = !panel.classList.contains("is-open");
      document.querySelectorAll("[data-dropdown-panel].is-open").forEach(function (openPanel) {
        openPanel.classList.remove("is-open");
        var openToggle = openPanel.parentElement
          ? openPanel.parentElement.querySelector("[data-dropdown-toggle]")
          : null;
        if (openToggle) openToggle.setAttribute("aria-expanded", "false");
      });
      if (willOpen) {
        panel.classList.add("is-open");
        toggle.setAttribute("aria-expanded", "true");
      }
    });
  });

  document.addEventListener("click", function (event) {
    var target = event.target;
    if (closest(target, "[data-dropdown]")) return;
    document.querySelectorAll("[data-dropdown-panel].is-open").forEach(function (panel) {
      panel.classList.remove("is-open");
    });
    document.querySelectorAll("[data-dropdown-toggle]").forEach(function (toggle) {
      toggle.setAttribute("aria-expanded", "false");
    });
  });

  var menu = document.querySelector("[data-mobile-menu]");
  var menuToggle = document.querySelector("[data-menu-toggle]");

  function setMenu(open) {
    if (!menu || !menuToggle) return;
    menu.classList.toggle("is-open", open);
    menuToggle.setAttribute("aria-expanded", open ? "true" : "false");
  }

  if (menuToggle && menu) {
    menuToggle.addEventListener("click", function () {
      setMenu(!menu.classList.contains("is-open"));
    });
    menu.querySelectorAll("[data-menu-close], a").forEach(function (element) {
      element.addEventListener("click", function () {
        setMenu(false);
      });
    });
  }

  document.querySelectorAll("[data-enquiry-link]").forEach(function (element) {
    element.addEventListener("click", function (event) {
      event.preventDefault();
      window.location.href = "/admissions/";
    });
  });

  document.querySelectorAll("[data-gallery-filter]").forEach(function (button) {
    if (button.className.indexOf("bg-[#c42329]") !== -1) {
      button.setAttribute("aria-pressed", "true");
    }
    button.addEventListener("click", function () {
      var gallery = closest(button, "[data-gallery]") || document;
      var filter = button.getAttribute("data-gallery-filter");
      gallery.querySelectorAll("[data-gallery-filter]").forEach(function (other) {
        var selected = other === button;
        other.setAttribute("aria-pressed", selected ? "true" : "false");
        other.classList.toggle("is-selected", selected);
      });
      gallery.querySelectorAll("[data-gallery-section]").forEach(function (item) {
        var section = item.getAttribute("data-gallery-section");
        item.hidden = filter !== "All" && section !== filter;
      });
    });
  });

  document.querySelectorAll("[data-slot='accordion-trigger']").forEach(function (trigger) {
    trigger.addEventListener("click", function () {
      var item = closest(trigger, "[data-slot='accordion-item']");
      if (!item) return;
      var content = item.querySelector("[data-slot='accordion-content']");
      var opening = item.getAttribute("data-state") !== "open";
      var root = closest(item, "[data-slot='accordion']");
      if (root && opening) {
        root.querySelectorAll("[data-slot='accordion-item']").forEach(function (other) {
          if (other === item) return;
          other.setAttribute("data-state", "closed");
          var otherTrigger = other.querySelector("[data-slot='accordion-trigger']");
          var otherContent = other.querySelector("[data-slot='accordion-content']");
          if (otherTrigger) otherTrigger.setAttribute("data-state", "closed");
          if (otherContent) {
            otherContent.setAttribute("data-state", "closed");
            otherContent.hidden = true;
          }
        });
      }
      var nextState = opening ? "open" : "closed";
      item.setAttribute("data-state", nextState);
      trigger.setAttribute("data-state", nextState);
      if (content) {
        content.setAttribute("data-state", nextState);
        content.hidden = nextState !== "open";
      }
    });
  });
})();
