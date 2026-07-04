// Salary Payments Tracking JavaScript for Project Detail Page
$(document).ready(function () {
  const currentProjectId = $("#current_project_id").val();
  
  if (!currentProjectId) {
      return; 
  }

  // Load employees for dropdown
  function loadEmployees() {
    $.get(
      "../../Ajax/php/employee.php",
      { action: "list_all" },
      function (response) {
        if (response.status === "success" && response.data) {
          const formSelect = $("#salary_employee_id");
          
          let options = '';
          response.data.forEach(function (emp) {
            options += `<option value="${emp.id}">${escHtml(emp.name)} (${escHtml(emp.role || 'No Role')})</option>`;
          });
          
          formSelect.append(options);
        }
      }
    );
  }
  loadEmployees();

  // Initialize DataTable
  const salariesTable = $("#salariesTable").DataTable({
    ajax: {
      url: "../../Ajax/php/salary_payment.php",
      type: "GET",
      data: { 
          action: "list_by_project",
          project_id: currentProjectId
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
        data: "payment_date",
        render: function (data) {
          return `<span class="fw-semibold">${data}</span>`;
        },
      },
      {
        data: "employee_name",
        render: function (data) {
          return `<span class="fw-bold">${escHtml(data)}</span>`;
        },
      },
      {
        data: "employee_role",
        render: function (data) {
          return escHtml(data);
        },
      },
      {
        data: "amount",
        render: function (data) {
          return `<span class="fw-bold text-danger">Rs. ${parseFloat(data).toFixed(2)}</span>`;
        },
      },
      {
        data: "period_note",
        render: function (data, type, row) {
          let str = data ? escHtml(data) : '';
          if (row.notes) {
              str += ` <small class="text-muted d-block">${escHtml(row.notes)}</small>`;
          }
          return str;
        },
      },
      {
        data: null,
        orderable: false,
        render: function (data, type, row) {
          return `
            <div class="d-flex gap-1 justify-content-end">
              <button class="btn btn-sm btn-icon btn-outline-danger delete-salary" data-id="${row.id}" title="Delete">
                  <i class="fas fa-trash"></i>
              </button>
            </div>`;
        },
      },
    ],
    order: [[1, "desc"]],
    responsive: true,
    autoWidth: false,
    language: {
      emptyTable: 'No salary payments recorded for this project.',
      loadingRecords: '<div class="spinner-border text-warning" role="status"></div> Loading salaries...',
    },
  });


  // Handle form submission
  $("#salaryForm").on("submit", function (e) {
    e.preventDefault();

    if (!this.checkValidity()) {
      e.stopPropagation();
      $(this).addClass("was-validated");
      return;
    }

    const submitBtn = $("#saveSalaryBtn");
    const originalBtnText = submitBtn.html();

    submitBtn
      .prop("disabled", true)
      .html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

    const formData = {
      action: "create",
      project_id: currentProjectId,
      employee_id: $("#salary_employee_id").val(),
      amount: $("#salary_amount").val(),
      payment_date: $("#salary_payment_date").val(),
      period_note: $("#salary_period_note").val(),
      notes: $("#salary_notes").val()
    };

    $.post("../../Ajax/php/salary_payment.php", formData, function (response) {
        if (response.status === "success") {
          showAlert("success", response.message || "Salary payment recorded");
          $("#salaryModal").modal("hide");
          salariesTable.ajax.reload();
          setTimeout(() => location.reload(), 1000); // Reload to update P&L cards
        } else {
          showAlert("error", response.message || "An error occurred");
        }
    }).fail(function (xhr) {
        const errorMsg = xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message : "An error occurred while processing your request";
        showAlert("error", errorMsg);
    }).always(function () {
        submitBtn.prop("disabled", false).html(originalBtnText);
    });
  });

  // Reset form when modal is closed
  $("#salaryModal").on("hidden.bs.modal", function () {
    const form = $("#salaryForm");
    form[0].reset();
    form.removeClass("was-validated");
    document.getElementById('salary_payment_date').valueAsDate = new Date();
  });

  $("#salaryModal").on("show.bs.modal", function () {
    document.getElementById('salary_payment_date').valueAsDate = new Date();
  });

  // Delete
  $(document).on("click", ".delete-salary", function () {
    const id = $(this).data("id");

    Swal.fire({
      title: "Are you sure?",
      text: "This will delete the salary payment record.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#dc3545",
      cancelButtonColor: "#6c757d",
      confirmButtonText: "Yes, delete it!",
      cancelButtonText: "Cancel",
      reverseButtons: true,
    }).then((result) => {
      if (result.isConfirmed) {
        $.post("../../Ajax/php/salary_payment.php", { action: "delete", id: id }, function (response) {
            if (response.status === "success") {
              showAlert("success", response.message || "Deleted successfully");
              salariesTable.ajax.reload();
              setTimeout(() => location.reload(), 1000);
            } else {
              showAlert("error", response.message || "Failed to delete");
            }
        }).fail(function () {
          showAlert("error", "An error occurred while deleting");
        });
      }
    });
  });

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
      return String(str).replace(/[&<>"']/g, function (s) {
          return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[s];
      });
  }
});
