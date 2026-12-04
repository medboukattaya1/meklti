/* Meklti — shared front-end behaviors (no frameworks). */
(function () {
  "use strict";

  // CSRF token for fetch requests
  var csrfMeta = document.querySelector('input[name="_csrf"]');
  window.MEKLTI = window.MEKLTI || {};
  window.MEKLTI.csrf = csrfMeta ? csrfMeta.value : "";

  // ── Mobile nav (landing) ──────────────────────────────────────
  var burger = document.getElementById("navBurger");
  var menu = document.getElementById("mobileMenu");
  var backdrop = document.getElementById("navBackdrop");
  if (burger && menu && backdrop) {
    var closeMenu = function () {
      menu.hidden = true;
      backdrop.hidden = true;
      backdrop.classList.remove("show");
      burger.classList.remove("open");
      burger.setAttribute("aria-expanded", "false");
      document.body.classList.remove("nav-open");
    };
    var openMenu = function () {
      menu.hidden = false;
      backdrop.hidden = false;
      requestAnimationFrame(function () { backdrop.classList.add("show"); });
      burger.classList.add("open");
      burger.setAttribute("aria-expanded", "true");
      document.body.classList.add("nav-open");
    };
    burger.addEventListener("click", function () {
      menu.hidden ? openMenu() : closeMenu();
    });
    backdrop.addEventListener("click", closeMenu);
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && !menu.hidden) closeMenu();
    });
    menu.addEventListener("click", function (e) {
      if (e.target.closest("a")) closeMenu();
    });
  }

  // ── Sidebar toggle (dashboard) ────────────────────────────────
  var sbToggle = document.getElementById("sidebarToggle");
  var sidebar = document.getElementById("sidebar");
  if (sbToggle && sidebar) {
    sbToggle.addEventListener("click", function () {
      var open = sidebar.classList.toggle("open");
      sbToggle.setAttribute("aria-expanded", String(open));
    });
  }

  // ── Copy URL buttons ─────────────────────────────────────────
  document.addEventListener("click", function (e) {
    var btn = e.target.closest(".copy-url");
    if (!btn) return;
    var text = btn.getAttribute("data-url") || "";
    var done = function () {
      if (window.MEKLTI.toast) window.MEKLTI.toast("success", "✓");
      var prev = btn.textContent;
      btn.textContent = "✓";
      setTimeout(function () {
        btn.textContent = prev;
      }, 1400);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard
        .writeText(text)
        .then(done)
        .catch(function () {
          fallbackCopy(text);
          done();
        });
    } else {
      fallbackCopy(text);
      done();
    }
  });

  function fallbackCopy(text) {
    var ta = document.createElement("textarea");
    ta.value = text;
    ta.style.position = "fixed";
    ta.style.opacity = "0";
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand("copy");
    } catch (err) {
      /* noop */
    }
    document.body.removeChild(ta);
  }

  // ── Confirmation dialogs for destructive forms ───────────────
  document.addEventListener("submit", function (e) {
    var form = e.target;
    var msg = form.getAttribute("data-confirm");
    if (msg && !window.confirm(msg)) {
      e.preventDefault();
    }
    var submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn && !submitBtn.hasAttribute("data-no-busy")) {
      setTimeout(function () {
        if (!form.classList.contains("loading")) {
          submitBtn.disabled = true;
          setTimeout(function () {
            submitBtn.disabled = false;
          }, 6000); // safety re-enable
        }
      }, 0);
    }
  });

  // ── Modal helpers ────────────────────────────────────────────
  window.MEKLTI.openModal = function (id) {
    var dlg = document.getElementById(id);
    if (dlg && typeof dlg.showModal === "function") dlg.showModal();
    return dlg;
  };
  document.addEventListener("click", function (e) {
    var opener = e.target.closest("[data-modal]");
    if (opener) {
      e.preventDefault();
      window.MEKLTI.openModal(opener.getAttribute("data-modal"));
      return;
    }
    var closer = e.target.closest("[data-close-modal]");
    if (closer) {
      var dlg = closer.closest("dialog");
      if (dlg) dlg.close();
    }
  });

  // ── Admin restaurant edit modal ─────────────────────────────
  document.addEventListener("click", function (e) {
    var btn = e.target.closest("[data-admin-edit-restaurant]");
    if (!btn) return;
    e.preventDefault();
    var form = document.getElementById("adminRestaurantModal");
    if (!form) return;
    var dlg = form.showModal ? form : null;
    if (!dlg) return;
    document.getElementById("admRId").value = btn.getAttribute("data-admin-edit-restaurant");
    document.getElementById("admRName").value = btn.getAttribute("data-name") || "";
    document.getElementById("admRCity").value = btn.getAttribute("data-city") || "";
    document.getElementById("admRPublished").checked = btn.getAttribute("data-published") === "1";
    dlg.showModal();
  });

  // ── Slug pickers (onboarding step 5 / settings) ──────────────
  document.addEventListener("click", function (e) {
    var pick = e.target.closest(".pick-slug");
    if (pick) {
      var input = document.querySelector('input[name="slug"]');
      if (input) {
        input.value = pick.getAttribute("data-slug");
        var dlg = pick.closest("dialog");
        if (dlg) dlg.close();
      }
    }
  });
})();

// ── Client-side image size guard (6 MB) ───────────────────────
// Blocks submission early and shows a clear message instead of a server round-trip.
document.addEventListener("change", function (e) {
  var input = e.target;
  if (!input || input.type !== "file" || !/image/i.test(input.accept || "image")) return;
  var maxBytes = 6 * 1024 * 1024;
  var files = Array.prototype.slice.call(input.files || []);
  if (!files.length) return;
  var tooBig = files.filter(function (f) { return f.size > maxBytes; });
  if (tooBig.length) {
    input.value = ""; // clear selection so the form isn't stuck
    alert(
      (window.__uploadTooLargeMsg ||
        "Image too large (max 6 MB) — please use a smaller image") +
      "\n" + tooBig.map(function (f) { return "• " + f.name; }).join("\n")
    );
  }
});
