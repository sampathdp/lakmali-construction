// Supplier Management JavaScript
$(document).ready(function () {
  // Initialize DataTable
  const suppliersTable = $("#suppliersTable").DataTable({
    ajax: {
      url: "../../Ajax/php/supplier.php",
      type: "GET",
      data: { action: "list_with_balance" },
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
        render: function (data) {
          return `<span class="fw-bold">${escHtml(data)}</span>`;
        },
      },
      {
        data: "phone",
        render: function (data) {
          return data ? escHtml(data) : '<span class="text-muted">-</span>';
        },
      },
      {
        data: "address",
        render: function (data) {
          return data ? escHtml(data) : '<span class="text-muted">-</span>';
        },
      },
      {
        data: "outstanding_balance",
        render: function (data) {
          let bal = parseFloat(data);
          if (bal > 0) {
              return `<span class="fw-bold text-danger">Rs. ${bal.toFixed(2)}</span>`;
          }
          return `<span class="text-success fw-bold">Rs. 0.00</span>`;
        },
      },
      {
        data: null,
        orderable: false,
        render: function (data, type, row) {
          return `
            <div class="d-flex gap-1 justify-content-end">
              <button class="btn btn-sm btn-icon btn-outline-primary edit-supplier" data-id="${row.id}" title="Edit">
                  <i class="fas fa-edit"></i>
              </button>
              <button class="btn btn-sm btn-icon btn-outline-danger delete-supplier" data-id="${row.id}" title="Delete">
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
      emptyTable: 'No suppliers found.',
      loadingRecords: '<div class="spinner-border text-primary" role="status"></div> Loading suppliers...',
    },
  });

  // Handle form submission
  $("#supplierForm").on("submit", function (e) {
    e.preventDefault();

    if (!this.checkValidity()) {
      e.stopPropagation();
      $(this).addClass("was-validated");
      return;
    }

    const submitBtn = $("#saveSupplierBtn");
    const originalBtnText = submitBtn.html();
    submitBtn.prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

    const formData = {
      action: $("#supplier_id").val() ? "update" : "create",
      id: $("#supplier_id").val(),
      name: $("#supplier_name").val(),
      phone: $("#supplier_phone").val(),
      address: $("#supplier_address").val(),
      notes: $("#supplier_notes").val()
    };

    $.post("../../Ajax/php/supplier.php", formData, function (response) {
      if (response.status === "success") {
        showAlert("success", response.message || "Supplier saved successfully");
        $("#supplierModal").modal("hide");
        suppliersTable.ajax.reload();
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
  $("#supplierModal").on("hidden.bs.modal", function () {
    const form = $("#supplierForm");
    form[0].reset();
    form.removeClass("was-validated");
    $("#supplier_id").val("");
    $("#supplierModalLabel").html('<i class="fas fa-plus-circle me-2"></i>Add Supplier');
  });

  // Edit
  $(document).on("click", ".edit-supplier", function () {
    const id = $(this).data("id");

    $.get("../../Ajax/php/supplier.php", { action: "get", id: id }, function (response) {
        if (response.status === "success" && response.data) {
          const supplier = response.data;
          
          $("#supplier_id").val(supplier.id);
          $("#supplier_name").val(supplier.name);
          $("#supplier_phone").val(supplier.phone);
          $("#supplier_address").val(supplier.address);
          $("#supplier_notes").val(supplier.notes);

          $("#supplierModalLabel").html('<i class="fas fa-edit me-2"></i>Edit Supplier');
          $("#supplierModal").modal("show");
        } else {
          showAlert("error", response.message || "Failed to load supplier data");
        }
    }).fail(function () {
      showAlert("error", "An error occurred while loading data");
    });
  });

  // Delete
  $(document).on("click", ".delete-supplier", function () {
    const id = $(this).data("id");

    Swal.fire({
      title: "Are you sure?",
      text: "Delete this supplier? You cannot undo this action.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#dc3545",
      cancelButtonColor: "#6c757d",
      confirmButtonText: "Yes, delete it!",
      cancelButtonText: "Cancel",
      reverseButtons: true,
    }).then((result) => {
      if (result.isConfirmed) {
        $.post("../../Ajax/php/supplier.php", { action: "delete", id: id }, function (response) {
            if (response.status === "success") {
              showAlert("success", response.message || "Supplier deleted");
              suppliersTable.ajax.reload();
            } else {
              showAlert("error", response.message || "Failed to delete supplier");
            }
        }).fail(function () {
          showAlert("error", "An error occurred while deleting");
        });
      }
    });
  });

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
});
