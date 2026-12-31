(function () {
  "use strict";

  function enhanceInterface() {
    document.querySelectorAll(".dashboard-main-body").forEach(function (page) {
      var heading = page.querySelector(":scope > .d-flex.flex-wrap.align-items-center.justify-content-between");
      if (heading) {
        heading.classList.add("rocco-legacy-page-heading");
        var title = heading.querySelector("h1, h2, h3, h4, h5, h6");
        var breadcrumb = heading.querySelector("ul");
        if (title) title.classList.add("rocco-legacy-page-title");
        if (breadcrumb) {
          breadcrumb.classList.add("rocco-breadcrumb");
          breadcrumb.setAttribute("aria-label", "Ruta de navegación");
        }
      }

      page.querySelectorAll("form").forEach(function (form) {
        if (!form.classList.contains("rocco-simple-form")) form.classList.add("rocco-standard-form");

        form.querySelectorAll("label").forEach(function (label) {
          var control = label.parentElement && label.parentElement.querySelector("input, select, textarea");
          if (control && control.id && (!label.htmlFor || label.htmlFor === "name")) label.htmlFor = control.id;
          if (control && control.required) control.setAttribute("aria-required", "true");
        });

        form.querySelectorAll(".is-invalid").forEach(function (control) {
          control.setAttribute("aria-invalid", "true");
        });
      });

      page.querySelectorAll(".card:has(form)").forEach(function (card) {
        card.classList.add("rocco-crud-card");
      });

      page.querySelectorAll(".table").forEach(function (table) {
        table.classList.add("rocco-table");
        if (!table.getAttribute("role")) table.setAttribute("role", "table");
      });

      page.querySelectorAll(".basic-data-table > .card-header").forEach(function (toolbar) {
        toolbar.classList.add("rocco-list-toolbar");
      });

      page.querySelectorAll("tr[data-url]").forEach(function (row) {
        row.classList.add("rocco-clickable-row");
        row.setAttribute("tabindex", "0");
        row.setAttribute("aria-label", "Abrir detalle del registro");
        row.addEventListener("keydown", function (event) {
          if ((event.key === "Enter" || event.key === " ") && row.dataset.url) {
            event.preventDefault();
            window.location.href = row.dataset.url;
          }
        });
      });

      page.querySelectorAll("a:has(iconify-icon[icon*='edit']), button:has(iconify-icon[icon*='edit'])").forEach(function (action) {
        if (!action.getAttribute("aria-label")) action.setAttribute("aria-label", "Editar registro");
      });

      page.querySelectorAll("td[colspan]").forEach(function (cell) {
        var text = cell.textContent.trim().toLocaleLowerCase("es");
        if (text.indexOf("no hay") !== -1 || text.indexOf("todavía no") !== -1 || text.indexOf("sin registros") !== -1) {
          cell.classList.add("rocco-empty-state");
        }
      });
    });

    document.querySelectorAll(".modal-content").forEach(function (modal) {
      modal.classList.add("rocco-modal-surface");
    });

    document.querySelectorAll(".alert").forEach(function (alert) {
      alert.setAttribute("role", "alert");
      var close = alert.querySelector(".close");
      if (close) {
        close.classList.add("btn-close");
        close.setAttribute("data-bs-dismiss", "alert");
        close.setAttribute("aria-label", "Cerrar mensaje");
      }
    });
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", enhanceInterface);
  else enhanceInterface();
})();
