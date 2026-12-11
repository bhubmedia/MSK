(function () {
  var box = document.getElementById("meta-refresh-box");
  if (!box) return;
  var button = document.getElementById("meta-refresh");
  var label = document.getElementById("meta-last-text");
  var stamp = document.getElementById("meta-last");
  var csrf = box.getAttribute("data-csrf");
  var reloadWhenDone = box.getAttribute("data-reload") === "1";
  var banner = null;

  function note(text, ok, reloadLink) {
    if (!banner) {
      banner = document.createElement("div");
      banner.className = "flash";
      banner.setAttribute("role", "status");
      var head = box.closest(".head");
      (head && head.parentNode ? head.parentNode : document.body).insertBefore(banner, head ? head.nextSibling : null);
    }
    banner.className = "flash " + (ok ? "flash-ok" : "flash-err");
    banner.textContent = text + " ";
    if (reloadLink) {
      var a = document.createElement("a");
      a.href = window.location.href;
      a.textContent = "Show them";
      banner.appendChild(a);
    }
  }

  function run(what, manual) {
    button.disabled = true;
    button.textContent = "Refreshing...";
    var body = new FormData();
    body.append("csrf", csrf);
    body.append("what", what);
    return fetch("meta-refresh.php", {   // relative: every admin page is in the admin folder, wherever the site lives (/ or /newsite/) method: "POST", body: body, credentials: "same-origin" })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.ago) { label.textContent = res.ago; }
        if (res.at) { stamp.title = res.at; }
        if (res.skipped && !manual) return;
        if (!res.ok) { note(res.message || "Could not refresh from Meta.", false, false); return; }
        if (reloadWhenDone && (res.created > 0 || manual)) { window.location.reload(); return; }
        if (res.created > 0) { note(res.message + (manual && res.warning ? " " + res.warning : ""), true, true); }
        else if (manual) { note((res.message || "No new leads.") + (res.warning ? " " + res.warning : ""), true, false); }
      })
      .catch(function () { if (manual) { note("Could not reach the server. Try again.", false, false); } })
      .then(function () { button.disabled = false; button.textContent = "Refresh"; });
  }

  button.addEventListener("click", function () { run("all", true); });
  if (box.getAttribute("data-auto") === "1") { run("auto", false); }
})();