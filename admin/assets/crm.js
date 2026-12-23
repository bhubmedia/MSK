// Small helpers for the CRM pages: the Update pop-up, quick follow-up dates, and extra rows on Team logins.
(function () {
  var dialog = document.getElementById("update-dialog");

  document.addEventListener("click", function (ev) {
    var t = ev.target.closest("[data-update],[data-close],[data-set-date],[data-add-row]");
    if (!t) { return; }

    if (t.hasAttribute("data-set-date")) {
      t.closest("form").elements.next_follow_up.value = t.getAttribute("data-set-date");
      return;
    }
    if (t.hasAttribute("data-close")) {
      t.closest("dialog").close();
      return;
    }
    if (t.hasAttribute("data-add-row")) {
      var rows = document.getElementById(t.getAttribute("data-add-row"));
      var copy = rows.lastElementChild.cloneNode(true);
      copy.querySelectorAll("input").forEach(function (i) { i.value = ""; i.required = false; });
      rows.appendChild(copy);
      copy.querySelector("input").focus();
      return;
    }
    if (!dialog || !dialog.showModal || ev.ctrlKey || ev.metaKey || ev.shiftKey) { return; }   // let the link open the lead page
    ev.preventDefault();
    var form = dialog.querySelector("form"), d = t.dataset;
    form.reset();
    form.elements.id.value = d.update;
    form.elements.next_follow_up.value = d.follow;
    form.elements.lost_reason.value = d.reason;
    if (d.staff !== "0") { form.elements.appt_staff.value = d.staff; }
    if (!form.elements.appt_staff.value) { form.elements.appt_staff.value = "0"; }
    form.querySelectorAll("input[name=status]").forEach(function (r) { r.checked = r.value === d.status; });
    document.getElementById("update-title").textContent = "Update " + d.name;
    dialog.showModal();
  });
})();
