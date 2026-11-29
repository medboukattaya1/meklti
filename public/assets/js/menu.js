/* Meklti — menu management: modals, edit/delete/toggle, drag reorder. */
(function () {
  "use strict";
  var M = window.MEKLTI;
  if (!M) return;

  var itemModal = document.getElementById("itemModal");
  var categoryModal = document.getElementById("categoryModal");
  var confirmModal = document.getElementById("confirmModal");

  // ── Add item per-category ────────────────────────────────────
  document.addEventListener("click", function (e) {
    var addBtn = e.target.closest("[data-add-item]");
    if (addBtn && itemModal) {
      var form = itemModal.querySelector("form");
      form.reset();
      form.setAttribute("action", "/dashboard/menu/item/add");
      form.removeAttribute("data-edit-id");
      document.getElementById("itemModalTitle").textContent =
        document.querySelector('[data-modal="itemModal"]')
          ? "Add item"
          : form.getAttribute("data-title-add") || "Add item";
      var sel = document.getElementById("itemCategory");
      if (sel) sel.value = addBtn.getAttribute("data-add-item");
      document.getElementById("catActiveWrap");
      M.openModal("itemModal");
      return;
    }
    var editCat = e.target.closest("[data-edit-category]");
    if (editCat && categoryModal) {
      var form2 = categoryModal.querySelector("form");
      form2.setAttribute("action", "/dashboard/menu/category/edit");
      var idInp = form2.querySelector('input[name="id"]');
      if (!idInp) {
        idInp = document.createElement("input");
        idInp.type = "hidden";
        idInp.name = "id";
        form2.insertBefore(idInp, form2.firstChild);
      }
      idInp.value = editCat.getAttribute("data-edit-category");
      document.getElementById("catName").value =
        editCat.getAttribute("data-name") || "";
      form2.querySelector('input[name="active"]').checked =
        editCat.getAttribute("data-active") === "1";
      document.getElementById("categoryModalTitle").textContent =
        "Edit category";
      M.openModal("categoryModal");
      return;
    }
    var editItem = e.target.closest("[data-edit-item]");
    if (editItem && itemModal) {
      var art = editItem.closest(".menu-item");
      if (!art) return;
      fillItemModalFromCard(art);
      M.openModal("itemModal");
      return;
    }
    var delCat = e.target.closest("[data-delete-category]");
    if (delCat) {
      confirmAction(
        'Delete category "' +
          delCat.getAttribute("data-name") +
          '" and all its items?',
        function () {
          M.post("/dashboard/menu/category/delete", {
            id: delCat.getAttribute("data-delete-category"),
          }).then(function (res) {
            handle(res, "/dashboard/menu");
          });
        },
      );
      return;
    }
    var delItem = e.target.closest("[data-delete-item]");
    if (delItem) {
      confirmAction("Delete this item?", function () {
        M.post("/dashboard/menu/item/delete", {
          id: delItem.getAttribute("data-delete-item"),
        }).then(function (res) {
          handle(res, "/dashboard/menu");
        });
      });
      return;
    }
    var tog = e.target.closest("[data-toggle-item]");
    if (tog) {
      M.post("/dashboard/menu/item/toggle", {
        id: tog.getAttribute("data-toggle-item"),
      }).then(function (res) {
        handle(res, "/dashboard/menu");
      });
    }
  });

  function fillItemModalFromCard(art) {
    var form = itemModal.querySelector("form");
    form.reset();
    form.setAttribute("action", "/dashboard/menu/item/edit");
    var idInp = form.querySelector('input[name="id"]');
    if (!idInp) {
      idInp = document.createElement("input");
      idInp.type = "hidden";
      idInp.name = "id";
      form.insertBefore(idInp, form.firstChild);
    }
    idInp.value = art.getAttribute("data-id");
    document.getElementById("itemName").value =
      art.querySelector("strong").textContent;
    var desc = art.querySelector(".muted");
    document.getElementById("itemDesc").value = desc ? desc.textContent : "";
    var price = art
      .querySelector(".menu-item-price")
      .textContent.replace(/[^\d.,]/g, "")
      .replace(",", ".");
    document.getElementById("itemPrice").value = parseFloat(price) || 0;
    var cat = art.closest(".menu-cat");
    if (cat)
      document.getElementById("itemCategory").value =
        cat.getAttribute("data-id");
    var availBadge = art.querySelector(".badge-green, .badge-gray");
    form.querySelector('input[name="available"]').checked =
      !!art.querySelector(".badge-green");
    var featured = art.querySelector(".badge-orange");
    form.querySelector('input[name="featured"]').checked = !!featured;
    document.getElementById("itemModalTitle").textContent = "Edit item";
    M.openModal("itemModal");
  }

  function confirmAction(text, fn) {
    if (!confirmModal || typeof confirmModal.showModal !== "function") {
      if (window.confirm(text)) fn();
      return;
    }
    document.getElementById("confirmText").textContent = text;
    var yes = document.getElementById("confirmYes");
    var clone = yes.cloneNode(true);
    yes.parentNode.replaceChild(clone, yes);
    clone.addEventListener("click", function () {
      confirmModal.close();
      fn();
    });
    confirmModal.showModal();
  }

  function handle(res, reloadPath) {
    if (res && res.success) {
      M.toast("success", res.message || "✓");
      setTimeout(function () {
        window.location = reloadPath;
      }, 400);
    } else {
      M.toast(
        "error",
        (res && (res.message || (res.errors && JSON.stringify(res.errors)))) ||
          "Error",
      );
    }
  }

  // item form submit → AJAX so image uploads and errors are handled in place
  var itemForm = document.getElementById("itemForm");
  if (itemForm) {
    itemForm.addEventListener("submit", function (e) {
      e.preventDefault();
      var fd = new FormData(itemForm);
      fd.set("_csrf", M.csrf || "");
      fetch(itemForm.getAttribute("action"), {
        method: "POST",
        headers: { "X-Requested-With": "XMLHttpRequest" },
        body: fd,
        credentials: "same-origin",
      })
        .then(function (r) {
          return r.json();
        })
        .then(function (res) {
          handle(res, "/dashboard/menu");
        })
        .catch(function () {
          M.toast("error", "Network error");
        });
    });
  }

  // category form: plain POST is fine (no file uploads), let the browser submit.

  // ── Drag & drop reorder ─────────────────────────────────────
  function enableDrag(containerSel, itemSel, path) {
    var container = document.querySelector(containerSel);
    if (!container) return;
    var dragged = null;
    container.addEventListener("dragstart", function (e) {
      var el = e.target.closest(itemSel);
      if (!el) return;
      dragged = el;
      el.classList.add("dragging");
      e.dataTransfer.effectAllowed = "move";
    });
    container.addEventListener("dragover", function (e) {
      e.preventDefault();
      if (!dragged) return;
      var target = e.target.closest(itemSel);
      if (!target || target === dragged) return;
      var rect = target.getBoundingClientRect();
      var before = (e.clientY - rect.top) / rect.height < 0.5;
      container.insertBefore(dragged, before ? target : target.nextSibling);
    });
    container.addEventListener("drop", function (e) {
      e.preventDefault();
    });
    container.addEventListener("dragend", function () {
      if (!dragged) return;
      dragged.classList.remove("dragging");
      var ids = Array.from(container.querySelectorAll(itemSel)).map(
        function (el) {
          return el.getAttribute("data-id");
        },
      );
      dragged = null;
      M.post(path, { ids: ids }).then(function (res) {
        if (res && res.success) M.toast("success", "✓");
        else M.toast("error", "Reorder failed");
      });
    });
  }

  // make draggable
  document.querySelectorAll(".menu-items .menu-item").forEach(function (el) {
    el.setAttribute("draggable", "true");
  });
  document.querySelectorAll(".menu-columns > .menu-cat").forEach(function (el) {
    el.setAttribute("draggable", "true");
  });
  enableDrag(".menu-columns", ".menu-cat", "/dashboard/menu/category/reorder");
  document.querySelectorAll(".menu-items").forEach(function (c) {
    c.addEventListener("dragstart", function (e) {
      var el = e.target.closest(".menu-item");
      if (!el) return;
      e.stopPropagation();
    });
  });
  document.querySelectorAll(".menu-items").forEach(function (list) {
    var dragged = null;
    list.addEventListener("dragstart", function (e) {
      var el = e.target.closest(".menu-item");
      if (!el) return;
      dragged = el;
      el.classList.add("dragging");
      e.dataTransfer.effectAllowed = "move";
    });
    list.addEventListener("dragover", function (e) {
      e.preventDefault();
      e.stopPropagation();
      if (!dragged) return;
      var t = e.target.closest(".menu-item");
      if (!t || t === dragged) return;
      var r = t.getBoundingClientRect();
      list.insertBefore(
        dragged,
        (e.clientY - r.top) / r.height < 0.5 ? t : t.nextSibling,
      );
    });
    list.addEventListener("dragend", function () {
      if (!dragged) return;
      dragged.classList.remove("dragging");
      var ids = Array.from(list.querySelectorAll(".menu-item")).map(
        function (el) {
          return el.getAttribute("data-id");
        },
      );
      dragged = null;
      M.post("/dashboard/menu/item/reorder", { ids: ids }).then(function (res) {
        if (res && res.success) M.toast("success", "✓");
        else M.toast("error", "Reorder failed");
      });
    });
  });
})();
