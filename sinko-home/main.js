(function () {
  var header = document.querySelector(".header");
  var burger = document.getElementById("burger");
  var nav = document.getElementById("nav");
  var drop = document.getElementById("products-drop");
  var dropBtn = drop.querySelector(".drop-btn");
  var searchToggle = document.getElementById("search-toggle");
  var search = document.getElementById("search");
  var formDialog = document.getElementById("form-dialog");
  var careDialog = document.getElementById("care-dialog");
  var careTitle = document.getElementById("care-title");
  var note = document.getElementById("form-note");
  var empty = document.getElementById("search-empty");

  function closeDrop() {
    drop.classList.remove("open");
    dropBtn.setAttribute("aria-expanded", "false");
  }

  burger.addEventListener("click", function () {
    var open = nav.classList.toggle("open");
    burger.setAttribute("aria-expanded", open ? "true" : "false");
  });

  dropBtn.addEventListener("click", function () {
    var open = drop.classList.toggle("open");
    dropBtn.setAttribute("aria-expanded", open ? "true" : "false");
  });

  document.addEventListener("click", function (event) {
    if (!drop.contains(event.target)) closeDrop();
  });

  nav.querySelectorAll("a").forEach(function (link) {
    link.addEventListener("click", function () {
      nav.classList.remove("open");
      burger.setAttribute("aria-expanded", "false");
      closeDrop();
    });
  });

  searchToggle.addEventListener("click", function () {
    header.classList.toggle("search-open");
    if (header.classList.contains("search-open")) search.focus();
  });

  search.addEventListener("input", function () {
    var query = search.value.trim().toLowerCase();
    var visible = 0;
    document.querySelectorAll(".card").forEach(function (card) {
      var match = !query || card.dataset.search.indexOf(query) !== -1;
      card.hidden = !match;
      if (match) visible += 1;
    });
    document.querySelectorAll(".group").forEach(function (group) {
      group.hidden = query && !group.querySelector(".card:not([hidden])");
    });
    empty.hidden = !query || visible > 0;
  });

  document.getElementById("search-form").addEventListener("submit", function (event) {
    event.preventDefault();
    document.getElementById("catalog").scrollIntoView();
  });

  document.querySelectorAll("[data-open-form]").forEach(function (button) {
    button.addEventListener("click", function () {
      note.textContent = "";
      formDialog.showModal();
    });
  });

  document.querySelectorAll("[data-care]").forEach(function (button) {
    button.addEventListener("click", function () {
      careTitle.textContent = button.getAttribute("data-care");
      careDialog.showModal();
    });
  });

  document.querySelectorAll("[data-close]").forEach(function (button) {
    button.addEventListener("click", function () {
      button.closest("dialog").close();
    });
  });

  document.getElementById("lead-form").addEventListener("submit", function (event) {
    event.preventDefault();
    note.textContent = "Заявка не отправлена: форма ещё не подключена к Битриксу.";
  });
})();
