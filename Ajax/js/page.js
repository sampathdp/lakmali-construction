jQuery(document).ready(function () {
  const scriptPath = document.querySelector('script[src*="page.js"]').src;
  const baseUrl = scriptPath.substring(0, scriptPath.lastIndexOf("/Ajax/js/"));
  const BASE_URL = baseUrl.endsWith("/") ? baseUrl : baseUrl + "/";
  const AJAX_URL = BASE_URL + "Ajax/php/page.php";

  function getCsrfToken() {
    return $('input[name="csrf_token"]').val() || $('meta[name="csrf-token"]').attr("content") || '';
  }

  function showError(title, msg) {
    Swal.fire({ icon: "error", title, text: msg });
  }

  function showSuccess(msg) {
    Swal.fire({
      icon: "success",
      title: "Success",
      text: msg,
      timer: 1500,
      showConfirmButton: false,
      timerProgressBar: true
    }).then(() => window.location.reload());
  }

  function loadButton($btn, loading, orig = null) {
    if (loading) {
      orig = orig || $btn.html();
      $btn.prop("disabled", true).html('<span class="spinner-border spinner-border-sm"></span> Loading...');
      return orig;
    } else {
      $btn.prop("disabled", false).html(orig);
    }
  }

  // Validation
  function validateRoute(route) {
    // Allow routes starting with / or views/
    return /^[a-zA-Z0-9\-_\/]+$/.test(route) || route === '/';
  }

  // DataTable
  $("#pagesTable").DataTable({
    ajax: { url: AJAX_URL, type: "GET", data: { action: "list" }, dataSrc: "data" },
    columns: [
      {
        data: null,
        className: "d-none d-md-table-cell",
        render: function (data, type, row, meta) {
          return meta.row + 1;
        }
      },
      {
        data: "page_name",
        render: (d, t, r) => `
          <div class="d-flex align-items-center">
            <div class="icon-wrapper me-2" style="width: 30px; height: 30px; border-radius: 6px; background: rgba(2, 132, 199, 0.1); color: var(--primary-color); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
              <i class="${escHtml(r.icon || 'fas fa-file')}" style="font-size: 14px;"></i>
            </div>
            <strong style="white-space: nowrap;">${escHtml(d)}</strong>
          </div>
        `
      },
      { data: "page_route", render: d => `<code style="font-size: 10px; word-break: break-all;">${escHtml(d)}</code>` },
      { data: "page_category", className: "d-none d-lg-table-cell", render: d => d ? `<span class="badge bg-info" style="font-size: 10px;">${escHtml(d)}</span>` : '<em>—</em>' },
      {
        data: "description",
        className: "d-none d-xl-table-cell",
        render: d => d ? `<div style="max-width: 150px; white-space: normal; font-size: 11px; line-height: 1.2;">${escHtml(d)}</div>` : '<em>—</em>'
      },
      { data: "display_order", className: "d-none d-md-table-cell" },
      { data: "is_active", render: d => d ? '<span class="badge bg-success" style="padding: 2px 5px; font-size: 9px;">Active</span>' : '<span class="badge bg-warning" style="padding: 2px 5px; font-size: 9px;">Inactive</span>' },
      { data: "parent_page_id", className: "d-none d-lg-table-cell", render: d => d || '<em>Root</em>' },
      {
        data: null,
        orderable: false,
        className: "text-end",
        render: (data, type, row) => `
          <div class="d-flex justify-content-end gap-1">
            <button class="btn-action edit-page" data-id="${row.id}"><i class="fas fa-edit"></i></button>
            <button class="btn-action danger delete-page" data-id="${row.id}"><i class="fas fa-trash"></i></button>
          </div>
        `
      }
    ],
    order: [[6, "asc"]],
    responsive: true
  });

  // Load parent options
  function loadParentOptions() {
    $.get(AJAX_URL, { action: "list_parents" }, res => {
      if (res.status === "success") {
        const $select = $("#parent_page_id");
        $select.empty().append('<option value="">-- No Parent (Root) --</option>');
        res.data.forEach(p => {
          $select.append(`<option value="${p.id}">${escHtml(p.page_name)}</option>`);
        });
      }
    });
  }
  loadParentOptions();

  // Form Submit
  $("#pageForm").on("submit", function (e) {
    e.preventDefault();
    clearValidation();

    const route = $("#page_route").val().trim();
    if (!route) {
      showFieldError("page_route", "Page route is required");
      return;
    }
    if (!validateRoute(route)) {
      showFieldError("page_route", "Invalid route format. Use like: views/Dashboard/ or /dashboard");
      return;
    }

    const formData = new FormData(this);
    formData.append("action", $("#page_id").val() ? "update" : "create");
    formData.append("csrf_token", getCsrfToken());

    const $btn = $(this).find("button[type=submit]");
    const orig = loadButton($btn, true);

    $.ajax({
      url: AJAX_URL,
      type: "POST",
      data: formData,
      processData: false,
      contentType: false,
      dataType: "json",
      success: res => {
        if (res.status === "success") {
          $("#pageModal").modal("hide");
          showSuccess(res.message || "Page saved!");
        } else {
          showError("Failed", res.message);
        }
      },
      error: () => showError("Error", "Server error"),
      complete: () => loadButton($btn, false, orig)
    });
  });

  // Edit
  $(document).on("click", ".edit-page", function () {
    const id = $(this).data("id");
    const $btn = $(this);
    const orig = loadButton($btn, true);

    $.get(AJAX_URL, { action: "get", id }, res => {
      if (res.status === "success") {
        const p = res.data;
        const fieldMap = {
          id: "#page_id",
          page_name: "#page_name",
          page_route: "#page_route",
          page_category: "#page_category",
          description: "#description",
          icon: "#icon",
          display_order: "#display_order",
          parent_page_id: "#parent_page_id",
        };

        for (const [key, selector] of Object.entries(fieldMap)) {
          $(selector).val(p[key] || '');
        }
        $("#is_active").prop("checked", !!p.is_active);
        $("#pageModalLabel").text("Edit Page");
        $("#pageModal").modal("show");
      } else showError("Error", res.message);
    }, "json").always(() => loadButton($btn, false, orig));
  });

  // Delete
  $(document).on("click", ".delete-page", function () {
    const id = $(this).data("id");
    Swal.fire({
      title: "Delete page?",
      text: "Pages with sub-pages cannot be deleted.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Yes, delete",
      confirmButtonColor: "#d33"
    }).then(result => {
      if (result.isConfirmed) {
        const orig = loadButton($(this), true);
        $.post(AJAX_URL, { action: "delete", id, csrf_token: getCsrfToken() }, res => {
          if (res.status === "success") {
            $("#pagesTable").DataTable().ajax.reload();
            showSuccess("Page deleted");
          } else showError("Cannot delete", res.message);
        }, "json").always(() => loadButton($(this), false, orig));
      }
    });
  });

  // Reset modal
  $("#pageModal").on("hidden.bs.modal", function () {
    $("#pageForm")[0].reset();
    $("#page_id").val("");
    $("#pageModalLabel").text("Add New Page");
    loadParentOptions();
    clearValidation();
  });

  function showFieldError(field, msg) {
    const $f = $(`#${field}`);
    $f.addClass("is-invalid");
    $f.siblings(".invalid-feedback").remove();
    $f.after(`<div class="invalid-feedback d-block">${msg}</div>`);
  }

  function clearValidation() {
    $(".is-invalid").removeClass("is-invalid");
    $(".invalid-feedback").remove();
  }
});