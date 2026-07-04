jQuery(document).ready(function () {
  const scriptPath = document.querySelector('script[src*="user_permission.js"]').src;
  const baseUrl = scriptPath.substring(0, scriptPath.lastIndexOf("/Ajax/js/"));
  const BASE_URL = baseUrl.endsWith("/") ? baseUrl : baseUrl + "/";
  const AJAX_URL = BASE_URL + "Ajax/php/user_permission.php";

  let selectedUserId = null;
  let pagesData = [];
  let permissionsList = [];
  let originalPermissions = [];

  function getCsrfToken() {
    return (
      $('input[name="csrf_token"]').val() ||
      $('meta[name="csrf-token"]').attr("content") ||
      ""
    );
  }

  function showSuccess(msg) {
    Swal.fire({
      icon: "success",
      title: "Success",
      text: msg,
      timer: 2000,
      showConfirmButton: false,
      timerProgressBar: true,
      background: '#fff',
      color: '#2b3674'
    });
  }

  function showError(msg) {
    Swal.fire({ icon: "error", title: "Error", text: msg, background: '#fff', color: '#2b3674' });
  }

  function loadMatrix() {
    $("#permissionsMatrix tbody").html('<tr><td colspan="5" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></td></tr>');
    
    $.get(
      AJAX_URL,
      { action: "get_pages_with_permissions" },
      function (res) {
        if (res.status === "success") {
          pagesData = res.data;
          if (pagesData.length > 0) {
            permissionsList = pagesData[0].permissions.filter(p => 
              p.name.toUpperCase() !== "EXPORT" && 
              p.name.toUpperCase() !== "ASSIGN"
            );
            renderMatrix();
          }
        }
      },
      "json"
    );
  }

  function renderMatrix(userPerms = []) {
    originalPermissions = userPerms; 
    let headers = '<th class="border-0">ID</th><th class="border-0">PAGE & MODULE</th><th class="text-center border-0">ALL<span class="th-badge">Set</span></th>';
    
    // Aligned with reference image order if possible, but dynamic otherwise
    permissionsList.forEach((p) => {
        let badge = p.name.toUpperCase() === 'APPROVE' ? 'Auth' : 'Set';
        headers += `<th class="text-center border-0">${p.name.toUpperCase()}<span class="th-badge">${badge}</span></th>`;
    });
    $("#permissionsMatrix thead tr").html(headers);

    let tbody = "";
    let currentCat = "";

    pagesData.forEach((page) => {
      if (page.category !== currentCat) {
        currentCat = page.category;
        const catId = currentCat.replace(/\W/g, '_').toLowerCase();
        tbody += `<tr class="category-row" data-bs-toggle="collapse" data-bs-target=".cat-${catId}">
                    <td colspan="${3 + permissionsList.length}" class="category-header">
                        <i class="fas fa-chevron-down me-2"></i> ${currentCat}
                    </td>
                  </tr>`;
      }

      const catId = currentCat.replace(/\W/g, '_').toLowerCase();
      let cells = "";
      permissionsList.forEach((perm) => {
        const granted = userPerms.some(
          (up) =>
            up.page_id === page.id &&
            up.permission_id === perm.id &&
            up.is_granted
        );
        cells += `<td class="text-center">
                    <div class="form-check form-switch d-inline-block">
                        <input type="checkbox" class="form-check-input permission-checkbox page-${page.id}-permission"
                               data-page-id="${page.id}" data-permission-id="${perm.id}" ${granted ? "checked" : ""}>
                    </div>
                </td>`;
      });

      tbody += `<tr class="page-row collapse show cat-${catId}" data-page-name="${page.name.toLowerCase()}" data-category="${currentCat.toLowerCase()}">
                <td class="text-muted small fw-bold">#${page.id}</td>
                <td>
                    <span class="page-name">${page.name}</span>
                    <span class="page-module">${page.category}</span>
                </td>
                <td class="text-center">
                    <div class="form-check d-inline-block">
                        <input type="checkbox" class="form-check-input select-all-page" data-page-id="${page.id}">
                    </div>
                </td>
                ${cells}
            </tr>`;
    });

    $("#permissionsMatrix tbody").html(tbody);
    $("#pagesCount").text(`Showing ${pagesData.length} pages`);
    
    updateAllCheckboxes();
    checkForChanges();
  }

  function updateAllCheckboxes() {
    $(".select-all-page").each(function () {
      const pageId = $(this).data("page-id");
      const totalCheckboxes = $(`.page-${pageId}-permission`).length;
      const checkedCheckboxes = $(`.page-${pageId}-permission:checked`).length;
      
      $(this).prop("checked", totalCheckboxes > 0 && totalCheckboxes === checkedCheckboxes);
      $(this).prop("indeterminate", checkedCheckboxes > 0 && checkedCheckboxes < totalCheckboxes);
    });
    
    const totalVisible = $(".permission-checkbox").length;
    const checkedVisible = $(".permission-checkbox:checked").length;
    $("#select_all").prop("checked", totalVisible > 0 && totalVisible === checkedVisible);
  }

  function checkForChanges() {
    if (!selectedUserId) {
      $("#savePermissionsBtn").prop("disabled", true);
      return;
    }
    $("#savePermissionsBtn").prop("disabled", false);
  }

  $("#search_pages").on("input", function() {
    const term = $(this).val().toLowerCase();
    if (!term) {
      $(".page-row, .category-row").removeClass("d-none");
      return;
    }

    $(".page-row").each(function() {
      const name = $(this).data("page-name");
      const cat = $(this).data("category");
      if (name.includes(term) || cat.includes(term)) {
        $(this).removeClass("d-none");
      } else {
        $(this).addClass("d-none");
      }
    });

    $(".category-row").each(function() {
      const target = $(this).data("bs-target").substring(1);
      const hasVisible = $(`.${target}:not(.d-none)`).length > 0;
      if (hasVisible) $(this).removeClass("d-none");
      else $(this).addClass("d-none");
    });
  });

  $(document).on("click", ".category-row", function() {
    $(this).toggleClass("collapsed");
    const target = $(this).data("bs-target");
    $(target).collapse('toggle');
  });

  $("#user_type").on("change", function () {
    const roleId = $(this).val();
    $.get(
      AJAX_URL,
      {
        action: roleId != 0 ? "list_users_by_role" : "list_users",
        role_id: roleId != 0 ? roleId : null,
      },
      (res) => {
        if (res.status === "success") {
          const opts = res.data
            .map((u) => `<option value="${u.id}">${u.username}</option>`)
            .join("");
          $("#selected_user").html(
            '<option value="">-- Select User --</option>' + opts
          );
        }
      },
      "json"
    );
  });

  $("#selected_user").on("change", function () {
    selectedUserId = $(this).val();
    if (selectedUserId) {
      $("#permissionsMatrix tbody").html('<tr><td colspan="5" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></td></tr>');
      $.get(
        AJAX_URL,
        { action: "get_user_permissions", user_id: selectedUserId },
        (res) => {
          if (res.status === "success") renderMatrix(res.data);
        },
        "json"
      );
    } else {
      loadMatrix();
      $("#savePermissionsBtn").prop("disabled", true);
    }
  });

  $(document).on(
    "change",
    ".permission-checkbox, .select-all-page, #select_all",
    function () {
      if (!selectedUserId) return;
      const pageId = $(this).data("page-id");
      
      if ($(this).hasClass("select-all-page")) {
        const checked = $(this).is(":checked");
        $(`.page-${pageId}-permission`).prop("checked", checked);
      }
      
      if ($(this).attr("id") === "select_all") {
        $(".permission-checkbox, .select-all-page").prop(
          "checked",
          $(this).is(":checked")
        );
      }
      
      updateAllCheckboxes();
      checkForChanges();
    }
  );

  $("#refresh").on("click", function() {
    if (selectedUserId) $("#selected_user").trigger("change");
    else loadMatrix();
  });

  $("#savePermissionsBtn").on("click", function () {
    const btn = $(this);
    const perms = [];
    $(".permission-checkbox:checked").each(function () {
      perms.push({
        page_id: $(this).data("page-id"),
        permission_id: $(this).data("permission-id"),
      });
    });

    btn.prop("disabled", true).html('<i class="fas fa-spinner fa-spin me-2"></i>SAVING...');

    const fd = new FormData();
    fd.append("action", "save_user_permissions");
    fd.append("user_id", selectedUserId);
    fd.append("permissions", JSON.stringify(perms));
    fd.append("csrf_token", getCsrfToken());

    $.ajax({
      url: AJAX_URL,
      type: "POST",
      data: fd,
      processData: false,
      contentType: false,
      success: (res) => {
        if (res.status === "success") {
          showSuccess(res.message);
          originalPermissions = perms;
        } else showError(res.message);
      },
      complete: () => {
        btn.prop("disabled", false).html('<i class="fas fa-save me-2"></i>SAVE CHANGES');
      }
    });
  });

  loadMatrix();
});
