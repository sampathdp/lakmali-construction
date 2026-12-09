// Employee Management JavaScript
$(document).ready(function () {
  const employeesTable = $("#employeesTable").DataTable({
    ajax: {
      url: "../../Ajax/php/employee.php",
      type: "GET",
      data: { action: "list_all" },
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
          let badge = row.status === 'active' ? '<span class="badge bg-success ms-2">Active</span>' : '<span class="badge bg-secondary ms-2">Inactive</span>';
          return `<span class="fw-bold">${escHtml(data)}</span>${badge}`;
        },
      },
      {
        data: "role",
        render: function (data) {
          return data ? escHtml(data) : '-';
        },
      },
      {
        data: "phone",
        render: function (data) {
          return data ? escHtml(data) : '-';
        },
      },
      {
        data: "salary_type",
        render: function (data, type, row) {
          let typeStr = data === 'daily' ? 'Daily Wage' : 'Monthly Salary';
          return `${typeStr} <br><small class="text-muted fw-bold">Rs. ${parseFloat(row.rate).toFixed(2)}</small>`;
        },
      },
      {
        data: null,
        orderable: false,
        render: function (data, type, row) {
          return `
            <div class="d-flex gap-1 justify-content-end">
              <button class="btn btn-sm btn-icon btn-outline-primary edit-employee" data-id="${row.id}" title="Edit">
                  <i class="fas fa-edit"></i>
              </button>
              <button class="btn btn-sm btn-icon btn-outline-danger delete-employee" data-id="${row.id}" title="Delete">
                  <i class="fas fa-trash"></i>
              </button>
            </div>`;
        },
      },
    ],
    order: [[1, "asc"]],
    responsive: true,
    autoWidth: false,
    language: {
      emptyTable: 'No employees found.',
      loadingRecords: '<div class="spinner-border text-primary" role="status"></div> Loading employees...',
    },
  });

  // Handle form submission
  $("#employeeForm").on("submit", function (e) {
    e.preventDefault();

    if (!this.checkValidity()) {
      e.stopPropagation();
      $(this).addClass("was-validated");
      return;
    }

    const submitBtn = $("#saveEmployeeBtn");
    const originalBtnText = submitBtn.html();
    submitBtn.prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

    const formData = {
      action: $("#employee_id").val() ? "update" : "create",
      id: $("#employee_id").val(),
      name: $("#emp_name").val(),
      phone: $("#emp_phone").val(),
      nic: $("#emp_nic").val(),
      role: $("#emp_role").val(),
      category: $("#emp_category").val(),
      daily_rate: $("#emp_daily_rate").val(),
      salary_type: $("#emp_salary_type").val(),
      rate: $("#emp_rate").val(),
      ot_rate: $("#emp_ot_rate").val(),
      status: $("#emp_status").val()
    };

    $.post("../../Ajax/php/employee.php", formData, function (response) {
      if (response.status === "success") {
        showAlert("success", response.message || "Employee saved successfully");
        $("#employeeModal").modal("hide");
        employeesTable.ajax.reload();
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

  $("#employeeModal").on("hidden.bs.modal", function () {
    const form = $("#employeeForm");
    form[0].reset();
    form.removeClass("was-validated");
    $("#employee_id").val("");
    $("#employeeModalLabel").html('<i class="fas fa-user-plus me-2"></i>Add Employee');
  });

  $(document).on("click", ".edit-employee", function () {
    const id = $(this).data("id");

    $.get("../../Ajax/php/employee.php", { action: "get", id: id }, function (response) {
        if (response.status === "success" && response.data) {
          const emp = response.data;
          
          $("#employee_id").val(emp.id);
          $("#emp_name").val(emp.name);
          $("#emp_phone").val(emp.phone);
          $("#emp_nic").val(emp.nic);
          $("#emp_role").val(emp.role);
          $("#emp_category").val(emp.category || "other");
          $("#emp_daily_rate").val(emp.daily_rate ?? (emp.salary_type === "daily" ? emp.rate : ""));
          $("#emp_salary_type").val(emp.salary_type);
          $("#emp_rate").val(emp.rate);
          $("#emp_ot_rate").val(emp.ot_rate);
          $("#emp_status").val(emp.status);

          $("#employeeModalLabel").html('<i class="fas fa-user-edit me-2"></i>Edit Employee');
          $("#employeeModal").modal("show");
        } else {
          showAlert("error", response.message || "Failed to load data");
        }
    }).fail(function () {
      showAlert("error", "An error occurred while loading data");
    });
  });

  $(document).on("click", ".delete-employee", function () {
    const id = $(this).data("id");

    Swal.fire({
      title: "Are you sure?",
      text: "Delete this employee? They cannot be deleted if they have salary records.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#dc3545",
      cancelButtonColor: "#6c757d",
      confirmButtonText: "Yes, delete!",
      cancelButtonText: "Cancel",
      reverseButtons: true,
    }).then((result) => {
      if (result.isConfirmed) {
        $.post("../../Ajax/php/employee.php", { action: "delete", id: id }, function (response) {
            if (response.status === "success") {
              showAlert("success", response.message || "Employee deleted");
              employeesTable.ajax.reload();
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
      return String(str)
          .replace(/&/g, "&amp;")
          .replace(/</g, "&lt;")
          .replace(/>/g, "&gt;")
          .replace(/"/g, "&quot;")
          .replace(/'/g, "&#039;");
  }
});
