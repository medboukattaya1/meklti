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
    return fetch(path, {
      method: "POST",
      headers: { "X-Requested-With": "XMLHttpRequest" },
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
