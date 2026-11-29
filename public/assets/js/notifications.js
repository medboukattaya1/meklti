/* Meklti — toast notifications + HTTP helpers. */
(function () {
  "use strict";

  function toast(type, message, timeout) {
    var host = document.getElementById("toasts");
    if (!host) return;
    var el = document.createElement("div");
    el.className = "toast toast-" + (type || "info");
    el.textContent = message;
    host.appendChild(el);
    setTimeout(function () {
      el.classList.add("hide");
      setTimeout(function () {
        el.remove();
      }, 350);
    }, timeout || 3500);
  }

  function post(path, data) {
    var body = new URLSearchParams();
    body.set("_csrf", (window.MEKLTI && window.MEKLTI.csrf) || "");
    Object.keys(data || {}).forEach(function (k) {
      if (Array.isArray(data[k])) {
        data[k].forEach(function (v) {
          body.append(k + "[]", v);
        });
      } else {
        body.set(k, data[k]);
      }
    });
    // Dashboard scripts can be loaded from nested routes. Normalize route
    // names before submitting so `/dashboard/menu` does not become
    // `/dashboard/dashboard/menu/...`.
    var requestPath = String(path || "");
    if (!/^(?:[a-z]+:)?\/\//i.test(requestPath) && requestPath.charAt(0) !== "/") {
      requestPath = "/" + requestPath;
    }
    return fetch(requestPath, {
      method: "POST",
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
      },
      body: body.toString(),
      credentials: "same-origin",
    }).then(function (r) {
      return r.json();
    });
  }

  window.MEKLTI = window.MEKLTI || {};
  window.MEKLTI.toast = toast;
  window.MEKLTI.post = post;
})();
