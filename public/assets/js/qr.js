/* Meklti — public restaurant page: accessible category tabs. */
(function () {
  "use strict";
  var tabs = document.querySelectorAll(".pub-cattab");
  if (!tabs.length) return;
  var sections = document.querySelectorAll(".pub-section");
  var tabList = document.querySelector(".pub-catnav-scroll");
  var validIds = {};

  sections.forEach(function (section) {
    validIds[section.id] = true;
  });

  document.documentElement.classList.add("category-tabs-ready");

  function selectCategory(id, updateUrl) {
    if (!validIds[id]) id = sections[0].id;
    tabs.forEach(function (tab) {
      var selected = tab.getAttribute("href") === "#" + id;
      tab.classList.toggle("active", selected);
      tab.setAttribute("aria-selected", selected ? "true" : "false");
      if (selected && tabList) {
        tab.scrollIntoView({ behavior: "smooth", block: "nearest", inline: "center" });
      }
    });
    sections.forEach(function (section) {
      section.hidden = section.id !== id;
    });
    if (updateUrl && history.replaceState) history.replaceState(null, "", "#" + id);
  }

  tabs.forEach(function (tab) {
    tab.addEventListener("click", function (e) {
      e.preventDefault();
      selectCategory((tab.getAttribute("href") || "").slice(1), true);
      var nav = document.getElementById("catnav");
      if (nav) window.scrollTo({ top: nav.offsetTop, behavior: "smooth" });
    });
  });

  var initialId = window.location.hash ? window.location.hash.slice(1) : sections[0].id;
  selectCategory(initialId, false);
})();
