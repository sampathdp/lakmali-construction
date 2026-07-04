// Project Management JavaScript
$(document).ready(function () {
  // Initialize DataTable
  const projectsTable = $("#projectsTable").DataTable({
    ajax: {
      url: "../../Ajax/php/project.php",
      type: "GET",
      data: function (d) {
        d.action = "list";
        // Support custom status filter if present
        if ($('#statusFilter').val()) {
          d.status = $('#statusFilter').val();
        }
      },
      dataSrc: "data",
    },
    columns: [
      {
        data: null,
        render: function (data, type, row, meta) {
          return meta.row + 1;
        },
      },
      {
        data: "name",
        render: function (data, type, row) {
          return `<span class="fw-semibold text-primary"><a href="view.php?id=${row.id}">${escHtml(data)}</a></span>`;
        },
      },
      {
        data: "client_name",
        render: function (data) {
          return data ? escHtml(data) : '<span class="text-muted">N/A</span>';
        },
      },
      {
        data: "location",
        render: function (data) {
          return data ? escHtml(data) : '<span class="text-muted">N/A</span>';
        },
      },
      {
        data: "budget",
        render: function (data) {
          return `<span class="fw-bold">Rs. ${parseFloat(data).toFixed(2)}</span>`;
        },
      },
      {
        data: "status",
        render: function (data) {
          let badgeClass = 'bg-secondary';
          if (data === 'ongoing') badgeClass = 'bg-primary';
          else if (data === 'completed') badgeClass = 'bg-success';
          else if (data === 'on_hold') badgeClass = 'bg-warning text-dark';

          let displayStatus = data.replace('_', ' ').toUpperCase();
          return `<span class="badge ${badgeClass}">${displayStatus}</span>`;
        },
      },
      {
        data: null,
        orderable: false,
        render: function (data, type, row) {
          return `
            <div class="project-actions">
              <a href="view.php?id=${row.id}" class="btn btn-sm btn-icon btn-outline-info" title="View Project">
                  <i class="fas fa-eye"></i>
              </a>
              <button class="btn btn-sm btn-icon btn-outline-primary edit-project" data-id="${row.id}" title="Edit Project">
                  <i class="fas fa-edit"></i>
              </button>
              <button class="btn btn-sm btn-icon btn-outline-danger delete-project" data-id="${row.id}" title="Delete Project">
                  <i class="fas fa-trash"></i>
              </button>
            </div>`;
        },
      },
    ],
    order: [[0, "desc"]],
    responsive: true,
    autoWidth: false,
    columnDefs: [
      { responsivePriority: 1, targets: 1 }, // Name
      { responsivePriority: 2, targets: 5 }, // Status
      { responsivePriority: 3, targets: 6 }, // Actions
    ],
    language: {
      emptyTable: 'No projects found. Click "Add Project" to create one.',
      loadingRecords:
        '<div class="spinner-border text-primary" role="status"></div> Loading...',
    },
  });

  // Handle Custom Filter
  $('#statusFilter').on('change', function () {
    // We can do client side filtering or reload ajax.
    // Client-side since we return all data in list action currently
    let val = $.fn.dataTable.util.escapeRegex($(this).val());
    if (val === "") {
      projectsTable.column(5).search('').draw();
    } else {
      // Status is displayed in uppercase, with space replacing underscore
      let displayVal = val.replace('_', ' ').toUpperCase();
      projectsTable.column(5).search('^' + displayVal + '$', true, false).draw();
    }
  });

  // Handle form submission
  $("#projectForm").on("submit", function (e) {
    e.preventDefault();

    const formData = {
      action: $("#project_id").val() ? "update" : "create",
      id: $("#project_id").val(),
      name: $("#name").val(),
      client_name: $("#client_name").val(),
      client_phone: $("#client_phone").val(),
      location: $("#location").val(),
      budget: $("#budget").val(),
      start_date: $("#start_date").val(),
      expected_end_date: $("#expected_end_date").val(),
      status: $("#status").val(),
      notes: $("#notes").val()
    };

    const submitBtn = $("#saveProjectBtn");
    const originalBtnText = submitBtn.html();

    if (!this.checkValidity()) {
      e.stopPropagation();
      $(this).addClass("was-validated");
      return;
    }

    submitBtn
      .prop("disabled", true)
      .html(
        '<span class="spinner-border spinner-border-sm me-1"></span> Saving...'
      );

    $.ajax({
      url: "../../Ajax/php/project.php",
      type: "POST",
      data: formData,
      success: function (response) {
        if (response.status === "success") {
          showAlert(
            "success",
            response.message || "Operation completed successfully"
          );
          $("#projectModal").modal("hide");
          projectsTable.ajax.reload();
          $("#projectForm")[0].reset();
          $("#projectForm").removeClass("was-validated");
          $("#project_id").val("");
          loadStats();
        } else {
          showAlert("error", response.message || "An error occurred");
        }
      },
      error: function (xhr) {
        const errorMsg =
          xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message
            : "An error occurred while processing your request";
        showAlert("error", errorMsg);
      },
      complete: function () {
        submitBtn.prop("disabled", false).html(originalBtnText);
      },
    });
  });

  // Reset form when modal is closed
  $("#projectModal").on("hidden.bs.modal", function () {
    const form = $("#projectForm");
    form[0].reset();
    form.removeClass("was-validated");
    $("#project_id").val("");
    $("#projectModalLabel").html('<i class="fas fa-brush me-2"></i>Add New Project');
  });

  // Edit project
  $(document).on("click", ".edit-project", function () {
    const projectId = $(this).data("id");

    $.get(
      "../../Ajax/php/project.php",
      { action: "get", id: projectId },
      function (response) {
        if (response.status === "success" && response.data) {
          const project = response.data;
          fillProjectForm(project);
          $("#projectModalLabel").html('<i class="fas fa-edit me-2"></i>Edit Project');
          $("#projectModal").modal("show");
        } else {
          showAlert("error", response.message || "Failed to load project data");
        }
      }
    ).fail(function () {
      showAlert("error", "An error occurred while loading project data");
    });
  });

  // Delete project
  $(document).on("click", ".delete-project", function () {
    const projectId = $(this).data("id");

    Swal.fire({
      title: "Are you sure?",
      text: "This will move the project to the archive.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#dc3545",
      cancelButtonColor: "#6c757d",
      confirmButtonText: "Yes, delete it!",
      cancelButtonText: "Cancel",
      reverseButtons: true,
    }).then((result) => {
      if (result.isConfirmed) {
        $.post(
          "../../Ajax/php/project.php",
          { action: "delete", id: projectId },
          function (response) {
            if (response.status === "success") {
              showAlert(
                "success",
                response.message || "Project deleted successfully"
              );
              projectsTable.ajax.reload();
              loadStats();
            } else {
              showAlert("error", response.message || "Failed to delete project");
            }
          }
        ).fail(function () {
          showAlert("error", "An error occurred while deleting the project");
        });
      }
    });
  });

  // Load statistics
  function loadStats() {
    $.get(
      "../../Ajax/php/project.php",
      { action: "get_stats" },
      function (response) {
        if (response.status === "success" && response.data) {
          $("#stat-total").text(response.data.total || 0);
          $("#stat-ongoing").text(response.data.ongoing || 0);
          $("#stat-completed").text(response.data.completed || 0);
          $("#stat-budget").text('Rs. ' + (response.data.total_budget || '0.00'));
        }
      }
    );
  }

  // Helper function to show alerts
  function showAlert(type, message) {
    const Toast = Swal.mixin({
      toast: true,
      position: "top-end",
      showConfirmButton: false,
      timer: 5000,
      timerProgressBar: true,
    });
    Toast.fire({ icon: type, title: message });
  }

  function escHtml(str) {
    if (!str) return '';
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  // Helper function to fill form for editing
  function fillProjectForm(project) {
    const fieldMap = {
      id: "#project_id",
      name: "#name",
      client_name: "#client_name",
      client_phone: "#client_phone",
      location: "#location",
      budget: "#budget",
      start_date: "#start_date",
      expected_end_date: "#expected_end_date",
      status: "#status",
      notes: "#notes"
    };

    for (const [key, selector] of Object.entries(fieldMap)) {
      $(selector).val(project[key] || "");
    }
  }

  // Initial stats load
  loadStats();
});
