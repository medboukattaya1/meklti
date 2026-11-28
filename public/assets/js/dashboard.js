/* Meklti — dashboard behaviors: hours editor, slug suggestions, appearance preview. */
(function () {
  "use strict";
  if (!window.MEKLTI) return;

  // ── Opening hours editor: enable/disable + split shifts ──────
  document.querySelectorAll(".hours-day").forEach(function (fs) {
    var day = fs.getAttribute("data-day");
    var checkbox = fs.querySelector('input[type="checkbox"]');
    var tpl = document.getElementById("slotTemplate");

    function syncDisabled() {
      fs.querySelectorAll(".slot-row input").forEach(function (inp) {
        inp.disabled = !checkbox.checked;
      });
    }
    checkbox.addEventListener("change", function () {
      syncDisabled();
      if (checkbox.checked && fs.querySelectorAll(".slot-row").length === 0) {
        addSlot();
      }
    });
    fs.querySelectorAll(".slot-remove").forEach(bindRemove);
    fs.querySelector(".add-slot").addEventListener("click", addSlot);

    function addSlot() {
      var row = tpl ? tpl.content.firstElementChild.cloneNode(true) : null;
      if (!row) return;
      row.innerHTML = row.innerHTML.replace(/DAY/g, day);
      var addBtn = fs.querySelector(".add-slot");
      fs.querySelector(".hours-slots").insertBefore(row, addBtn);
      bindRemove(row.querySelector(".slot-remove"));
      row.querySelector("input").disabled = !checkbox.checked;
      row.querySelectorAll("input")[1].disabled = !checkbox.checked;
    }
    function bindRemove(btn) {
      if (!btn || btn.dataset.bound) return;
      btn.dataset.bound = "1";
      btn.addEventListener("click", function () {
        var rows = fs.querySelectorAll(".slot-row");
        if (rows.length <= 1) {
          // clearing the only slot = day closed
          checkbox.checked = false;
          syncDisabled();
        }
        btn.closest(".slot-row").remove();
      });
    }
    syncDisabled();
  });

  // ── Slug suggestions (settings) ──────────────────────────────
  var suggestBtn = document.getElementById("suggestSlugs");
  var sugBox = document.getElementById("slugSuggestions");
  if (suggestBtn && sugBox) {
    suggestBtn.addEventListener("click", function () {
      var base = suggestBtn.getAttribute("data-base") || "";
      fetch("api/slug/suggestions?base=" + encodeURIComponent(base), {
        headers: { "X-Requested-With": "XMLHttpRequest" },
        credentials: "same-origin",
      })
        .then(function (r) {
          return r.json();
        })
        .then(function (res) {
          if (!res.success) return;
          sugBox.innerHTML = "";
          (res.suggestions || []).forEach(function (s) {
            var b = document.createElement("button");
            b.type = "button";
            b.className = "btn btn-ghost btn-sm pick-slug";
            b.setAttribute("data-slug", s);
            b.textContent = s;
            sugBox.appendChild(b);
          });
          if (!sugBox.children.length) {
            sugBox.innerHTML = '<span class="muted small">—</span>';
          }
        });
    });
  }

  // ── Appearance live preview ──────────────────────────────────
  var primary = document.getElementById("primaryColor");
  var secondary = document.getElementById("secondaryColor");
  var prevCover = document.getElementById("prevCover");
  var prevLogo = document.getElementById("prevLogo");
  var prevName = document.getElementById("prevName");
  var nameInput = document.querySelector('input[name="name"]');
  if (primary && prevCover) {
    primary.addEventListener("input", function () {
      prevCover.style.background = primary.value;
    });
  }
  if (secondary && prevLogo) {
    secondary.addEventListener("input", function () {
      prevLogo.style.background = secondary.value;
    });
  }
  if (nameInput && prevName) {
    nameInput.addEventListener("input", function () {
      prevName.textContent = nameInput.value || "…";
    });
  }

  // ── Print QR ─────────────────────────────────────────────────
  document.addEventListener("click", function (e) {
    var btn = e.target.closest(".print-qr");
    if (!btn) return;
    var img = document.querySelector(".qr-big");
    if (!img) return;
    var w = window.open("", "_blank", "width=520,height=680");
    if (!w) return;
    w.document.write(
      "<html><head><title>Meklti QR</title>" +
        "<style>body{font-family:sans-serif;text-align:center;padding:40px}img{width:340px;height:340px}h2{margin-bottom:4px}p{color:#555}</style></head><body>" +
        "<h2>" +
        document.title.split("·")[0].trim() +
        "</h2>" +
        "<p>Scan to view the menu</p>" +
        '<img src="' +
        img.src +
        '" onload="window.print();window.close();">' +
        "</body></html>",
    );
    w.document.close();
  });
})();
