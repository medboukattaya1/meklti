/* Meklti — public restaurant page: category tab highlight + smooth scroll. */
(function () {
  "use strict";
  var tabs = document.querySelectorAll(".pub-cattab");
  if (!tabs.length) return;

  // smooth scroll
  tabs.forEach(function (tab) {
    tab.addEventListener("click", function (e) {
      e.preventDefault();
      var id = tab.getAttribute("href");
      var section = document.querySelector(id);
      if (section) {
        section.scrollIntoView({ behavior: "smooth", block: "start" });
      }
      tabs.forEach(function (t) {
        t.classList.remove("active");
      });
      tab.classList.add("active");
      if (history.replaceState) history.replaceState(null, "", id);
    });
  });

  // highlight while scrolling
  if ("IntersectionObserver" in window) {
    var io = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            var id = entry.target.id;
            tabs.forEach(function (t) {
              t.classList.toggle("active", t.getAttribute("href") === "#" + id);
            });
          }
        });
      },
      { rootMargin: "-30% 0px -60% 0px" },
    );
    document.querySelectorAll(".pub-section").forEach(function (s) {
      io.observe(s);
    });
  }
})();
