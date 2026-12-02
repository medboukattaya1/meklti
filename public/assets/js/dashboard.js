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
  var background = document.getElementById("backgroundColor");
  var prevCover = document.getElementById("prevCover");
  var prevLogo = document.getElementById("prevLogo");
  var prevName = document.getElementById("prevName");
  var previewPhone = document.getElementById("previewPhone");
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
  if (background && previewPhone) {
    var updateBackground = function () {
      previewPhone.style.backgroundColor = background.value;
    };
    background.addEventListener("input", updateBackground);
    document.querySelectorAll("[data-background-color]").forEach(function (preset) {
      preset.addEventListener("click", function () {
        background.value = preset.getAttribute("data-background-color") || background.value;
        updateBackground();
      });
    });
  }
  if (nameInput && prevName) {
    nameInput.addEventListener("input", function () {
      prevName.textContent = nameInput.value || "…";
    });
  }

  // ── Print QR (language selectable) ───────────────────────────
  var PRINT_TEXTS = {
    ar: {
      dir: "rtl", lang: "ar",
      introTitle: "القائمة الرقمية متاع مطعمك",
      introSub: "سكان الرمز باش تشوف القائمة وتعيش التجربة",
      scanNote: "سكانني باش تشوف القائمة",
      serviceTitle: "صفحتك الرقمية مع ماكلتي",
      serviceText: "قائمة رقمية ساهلة وسريعة وتتبدّل في الحين — بلا تطبيق وبلا ورق.",
      footer: "Powered by Meklti · ماكلتي",
    },
    fr: {
      dir: "ltr", lang: "fr",
      introTitle: "Le menu digital de votre restaurant",
      introSub: "Scannez le code pour découvrir la carte et commander",
      scanNote: "Scannez-moi pour voir le menu",
      serviceTitle: "Votre page digitale avec Meklti",
      serviceText: "Un menu digital simple et rapide, modifiable à tout moment — sans application et sans papier.",
      footer: "Propulsé par Meklti · ماكلتي",
    },
    en: {
      dir: "ltr", lang: "en",
      introTitle: "Your restaurant's digital menu",
      introSub: "Scan the code to browse the menu and enjoy",
      scanNote: "Scan me to see the menu",
      serviceTitle: "Your digital page with Meklti",
      serviceText: "A simple, fast digital menu, editable anytime — no app, no paper.",
      footer: "Powered by Meklti · ماكلتي",
    },
  };

  document.addEventListener("click", function (e) {
    var btn = e.target.closest(".print-qr");
    if (!btn) return;
    var img = document.querySelector(".qr-big");
    if (!img) return;
    var langSelect = document.querySelector(".print-lang");
    var lang = langSelect && PRINT_TEXTS[langSelect.value] ? langSelect.value : "fr";
    var T = PRINT_TEXTS[lang];
    var restaurantName = btn.getAttribute("data-restaurant-name") || "Restaurant";
    var restaurantLogo = btn.getAttribute("data-restaurant-logo") || "";
    var publicUrl = btn.getAttribute("data-public-url") || "";
    var printEscape = function (value) {
      return String(value).replace(/[&<>\"']/g, function (char) {
        return {
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        }[char];
      });
    };
    var safeName = printEscape(restaurantName);
    var safeLogo = printEscape(restaurantLogo);
    var safeUrl = printEscape(publicUrl);
    var safeQr = printEscape(img.src);
    // Print through a same-page iframe so popup blockers cannot prevent the
    // QR print dialog from opening.
    var frame = document.createElement("iframe");
    frame.setAttribute("title", "QR print preview");
    frame.style.position = "fixed";
    frame.style.width = "1px";
    frame.style.height = "1px";
    frame.style.opacity = "0";
    frame.style.pointerEvents = "none";
    document.body.appendChild(frame);
    var printed = false;
    var print = function () {
      if (printed) return;
      printed = true;
      frame.contentWindow.focus();
      frame.contentWindow.print();
      setTimeout(function () {
        frame.remove();
      }, 1000);
    };
    frame.onload = print;
    var logoMarkup = restaurantLogo
      ? '<img class="restaurant-logo" src="' + safeLogo + '" alt="">'
      : '<div class="restaurant-logo logo-fallback">' +
        restaurantName.charAt(0).toUpperCase() +
        "</div>";
    frame.srcdoc =
      "<!doctype html><html lang=\"" + T.lang + "\" dir=\"" + T.dir + "\"><head><title>" +
      safeName +
      " · Meklti</title>" +
      "<style>" +
      "@page{size:A4 portrait;margin:0}*{box-sizing:border-box}body{margin:0;background:#fff;color:#173f35;font-family:Arial,Tahoma,sans-serif;text-align:center}" +
      ".sheet{width:210mm;min-height:297mm;padding:18mm 18mm 14mm;display:flex;flex-direction:column;align-items:center}" +
      ".brand{width:100%;display:flex;align-items:center;justify-content:center;gap:9px;border-bottom:1px solid #dbe8e1;padding-bottom:10mm}" +
      ".brand-mark{width:34px;height:34px;border-radius:10px;background:#173f35;color:#fff;font-size:22px;font-weight:700;line-height:34px}" +
      ".brand-name{font-size:23px;font-weight:700;letter-spacing:.3px}.intro{margin:12mm 0 7mm}.intro h1{font-size:28px;margin:0 0 4mm}.intro p{font-size:14px;color:#526b62;margin:0}.restaurant-logo{width:24mm;height:24mm;border-radius:50%;object-fit:cover;border:2px solid #dbe8e1;margin-bottom:4mm}.logo-fallback{display:flex;align-items:center;justify-content:center;background:#286b55;color:#fff;font-size:28px;font-weight:700}.restaurant-name{font-size:23px;font-weight:700;margin:0 0 8mm}.qr-frame{padding:7mm;background:#fff;border:1px solid #dbe8e1;border-radius:6mm;box-shadow:0 3px 14px rgba(23,63,53,.1)}.qr{display:block;width:92mm;height:92mm;image-rendering:pixelated}.scan-note{font-size:16px;font-weight:700;margin:7mm 0 2mm}.url{direction:ltr;font-size:10px;color:#526b62;word-break:break-all;max-width:150mm}.service{margin-top:auto;width:100%;border-top:1px solid #dbe8e1;padding-top:9mm;color:#526b62}.service strong{display:block;color:#173f35;font-size:14px;margin-bottom:2mm}.service p{font-size:11px;line-height:1.7;margin:0}.footer{font-size:10px;color:#879991;margin-top:5mm} @media print{.sheet{min-height:297mm}}</style>" +
      "</head><body><main class=\"sheet\"><header class=\"brand\"><span class=\"brand-name\">Meklti · ماكلتي</span></header>" +
      "<section class=\"intro\"><h1>" + printEscape(T.introTitle) + "</h1><p>" + printEscape(T.introSub) + "</p></section>" +
      logoMarkup +
      "<h2 class=\"restaurant-name\">" +
      safeName +
      "</h2><div class=\"qr-frame\"><img class=\"qr\" src=\"" +
      safeQr +
      "\" alt=\"QR code\"></div><p class=\"scan-note\">" + printEscape(T.scanNote) + "</p><p class=\"url\">" +
      safeUrl +
      "</p><section class=\"service\"><strong>" + printEscape(T.serviceTitle) + "</strong><p>" + printEscape(T.serviceText) + "</p></section><footer class=\"footer\">" + printEscape(T.footer) + "</footer></main></body></html>";
  });
})();

// ── Admin users page: live search + inline reset toggle ──────
(function () {
  var search = document.getElementById('userSearch');
  var grid = document.getElementById('usersGrid');
  if (search && grid) {
    var cards = Array.prototype.slice.call(grid.querySelectorAll('.user-card'));
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      var shown = 0;
      cards.forEach(function (card) {
        var hay = card.getAttribute('data-search') || '';
        var show = q === '' || hay.indexOf(q) !== -1;
        card.hidden = !show;
        if (show) shown++;
      });
      var empty = grid.querySelector('.users-empty');
      if (shown === 0 && !empty) {
        empty = document.createElement('p');
        empty.className = 'users-empty';
        grid.appendChild(empty);
      }
      if (empty) empty.textContent = shown === 0 ? '—' : '';
    });

    // close any open reset form when opening another one
    grid.addEventListener('click', function (e) {
      var toggle = e.target.closest('.user-reset-toggle');
      if (toggle) {
        var card = toggle.closest('.user-card');
        var form = card.querySelector('.user-reset-form');
        var wasHidden = form.hidden;
        grid.querySelectorAll('.user-reset-form').forEach(function (f) { f.hidden = true; });
        if (wasHidden) {
          form.hidden = false;
          form.querySelector('input[type=password]').focus();
        }
      } else if (e.target.closest('.user-reset-cancel')) {
        e.target.closest('.user-card').querySelector('.user-reset-form').hidden = true;
      }
    });
  }
})();

// ── Generic live table/row search ─────────────────────────────
// Usage: <input class="js-row-search" data-target="#myTable tbody tr, .my-cards .card">
// Elements to filter need a data-search="haystack" attribute.
(function () {
  function wire(input) {
    var targets = document.querySelectorAll(input.getAttribute('data-target'));
    var emptyNote = null;
    var emptyText = input.getAttribute('data-empty') || '';
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      var shown = 0;
      targets.forEach(function (el) {
        var hay = el.getAttribute('data-search');
        if (hay === null) return; // rows without data-search are always shown
        var show = q === '' || hay.toLowerCase().indexOf(q) !== -1;
        el.hidden = show ? false : true;
        if (show) shown++;
      });
      if (emptyText) {
        if (shown === 0) {
          if (!emptyNote || !emptyNote.isConnected) {
            emptyNote = document.createElement('p');
            emptyNote.className = 'muted search-empty';
            emptyNote.textContent = emptyText;
            input.closest('.card').appendChild(emptyNote);
          }
        } else if (emptyNote) {
          emptyNote.remove();
        }
      }
    });
  }
  document.querySelectorAll('.js-row-search').forEach(wire);
})();

// ── Menu page search: filter items + hide empty categories ───
(function () {
  var search = document.getElementById('menuSearch');
  if (!search) return;
  var columns = document.getElementById('menuColumns');
  if (!columns) return;
  search.addEventListener('input', function () {
    var q = search.value.trim().toLowerCase();
    columns.querySelectorAll('.menu-cat').forEach(function (cat) {
      var catMatch = q === '' || (cat.getAttribute('data-search') || '').indexOf(q) !== -1;
      var visibleItems = 0;
      cat.querySelectorAll('.menu-item').forEach(function (item) {
        var hay = item.getAttribute('data-search') || '';
        var show = q === '' || hay.indexOf(q) !== -1;
        item.hidden = !show;
        if (show) visibleItems++;
      });
      // show the category if it matches by name, or if any item matches
      cat.hidden = !(catMatch || visibleItems > 0);
      var noItems = cat.querySelector('.menu-cat-head + p');
      if (q !== '' && !catMatch && visibleItems > 0 && noItems) noItems.hidden = true;
      else if (noItems) noItems.hidden = false;
    });
  });
})();
