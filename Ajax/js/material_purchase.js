// Material Purchases Tracking JavaScript for Project Detail Page
$(document).ready(function () {
  const currentProjectId = $("#current_project_id").val();
  
  if (!currentProjectId) {
      return; 
  }

  // Load suppliers for dropdown
  function loadSuppliers() {
    $.get(
      "../../Ajax/php/supplier.php",
      { action: "list_all" },
      function (response) {
        if (response.status === "success" && response.data) {
          const formSelect = $("#purchase_supplier_id");
          
          let options = '';
          response.data.forEach(function (sup) {
            options += `<option value="${sup.id}">${escHtml(sup.name)}</option>`;
          });
          
          formSelect.append(options);
        }
      }
    );
  }
  loadSuppliers();

  // Initialize DataTable
  const purchasesTable = $("#purchasesTable").DataTable({
    ajax: {
      url: "../../Ajax/php/material_purchase.php",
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
        data: "purchase_date",
        render: function (data) {
          return `<span class="fw-semibold">${data}</span>`;
        },
      },
      {
        data: "supplier_name",
        render: function (data) {
          return escHtml(data);
        },
      },
      {
        data: "material_name",
        render: function (data, type, row) {
          return `<strong>${escHtml(data)}</strong> <br><small class="text-muted">${row.quantity} ${escHtml(row.unit)} @ Rs. ${row.unit_price}</small>`;
        },
      },
      {
        data: "total_amount",
        render: function (data) {
          return `<span class="fw-bold">Rs. ${parseFloat(data).toFixed(2)}</span>`;
        },
      },
      {
        data: "advance_paid",
        render: function (data) {
          return `<span class="text-success">Rs. ${parseFloat(data).toFixed(2)}</span>`;
        },
      },
      {
        data: "pending_amount",
        render: function (data) {
          let pending = parseFloat(data);
          if (pending > 0) {
              return `<span class="text-danger fw-bold">Rs. ${pending.toFixed(2)}</span>`;
          }
          return `<span class="text-success fw-bold">Rs. 0.00</span>`;
        },
      },
      {
        data: null,
        orderable: false,
        render: function (data, type, row) {
          let paymentBtn = '';
          if (parseFloat(row.pending_amount) > 0) {
              paymentBtn = `<button class="btn btn-sm btn-icon btn-outline-success make-payment" data-id="${row.id}" data-pending="${row.pending_amount}" title="Make Payment"><i class="fas fa-hand-holding-usd"></i></button>`;
          }
            
          return `
            <div class="d-flex gap-1 justify-content-end">
              ${paymentBtn}
              <button class="btn btn-sm btn-icon btn-outline-primary edit-purchase" data-id="${row.id}" title="Edit">
                  <i class="fas fa-edit"></i>
              </button>
              <button class="btn btn-sm btn-icon btn-outline-danger delete-purchase" data-id="${row.id}" title="Delete">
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
      emptyTable: 'No material purchases recorded for this project.',
      loadingRecords: '<div class="spinner-border text-info" role="status"></div> Loading purchases...',
    },
  });

  // Auto-calculate Total and Pending Amount on form input
  function calculatePurchaseTotals() {
      let qty = parseFloat($("#purchase_quantity").val()) || 0;
      let price = parseFloat($("#purchase_unit_price").val()) || 0;
      let advance = parseFloat($("#purchase_advance_paid").val()) || 0;
      
      let total = qty * price;
      if (advance > total) {
          advance = total;
          $("#purchase_advance_paid").val(advance);
      }
      
      let pending = total - advance;
      
      $("#purchase_total_amount").val(total.toFixed(2));
      $("#purchase_pending_amount").val(pending.toFixed(2));
  }
  
  $("#purchase_quantity, #purchase_unit_price, #purchase_advance_paid").on("input change", calculatePurchaseTotals);

  // Handle Purchase form submission
  $("#purchaseForm").on("submit", function (e) {
    e.preventDefault();

    if (!this.checkValidity()) {
      e.stopPropagation();
      $(this).addClass("was-validated");
      return;
    }

    const submitBtn = $("#savePurchaseBtn");
    const originalBtnText = submitBtn.html();

    submitBtn
      .prop("disabled", true)
      .html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

    const formData = {
      action: $("#purchase_id").val() ? "update" : "create",
      id: $("#purchase_id").val(),
      project_id: currentProjectId,
      supplier_id: $("#purchase_supplier_id").val(),
      material_name: $("#purchase_material_name").val(),
      quantity: $("#purchase_quantity").val(),
      unit: $("#purchase_unit").val(),
      unit_price: $("#purchase_unit_price").val(),
      advance_paid: $("#purchase_advance_paid").val(),
      purchase_date: $("#purchase_date").val(),
      notes: $("#purchase_notes").val()
    };

    $.ajax({
      url: "../../Ajax/php/material_purchase.php",
      type: "POST",
      data: formData,
      success: function (response) {
        if (response.status === "success") {
          showAlert("success", response.message || "Purchase recorded successfully");
          $("#purchaseModal").modal("hide");
          purchasesTable.ajax.reload();
          $("#purchaseForm")[0].reset();
          $("#purchaseForm").removeClass("was-validated");
          $("#purchase_id").val("");
          $("#purchase_total_amount, #purchase_pending_amount").val("0.00");
        } else {
          showAlert("error", response.message || "An error occurred");
        }
      },
      error: function (xhr) {
        const errorMsg = xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message : "An error occurred while processing your request";
        showAlert("error", errorMsg);
      },
      complete: function () {
        submitBtn.prop("disabled", false).html(originalBtnText);
      },
    });
  });

  // Reset form when modal is closed
  $("#purchaseModal").on("hidden.bs.modal", function () {
    const form = $("#purchaseForm");
    form[0].reset();
    form.removeClass("was-validated");
    $("#purchase_id").val("");
    $("#purchase_total_amount, #purchase_pending_amount").val("0.00");
    $("#purchaseModalLabel").html('<i class="fas fa-plus-circle me-2"></i>Record Material Purchase');
    
    // Set default date to today
    document.getElementById('purchase_date').valueAsDate = new Date();
  });

  // Open modal - ensure default date is set
  $("#purchaseModal").on("show.bs.modal", function () {
      if(!$("#purchase_id").val()) {
          document.getElementById('purchase_date').valueAsDate = new Date();
      }
  });

  // Edit purchase
  $(document).on("click", ".edit-purchase", function () {
    const purchaseId = $(this).data("id");

    $.get(
      "../../Ajax/php/material_purchase.php",
      { action: "get", id: purchaseId },
      function (response) {
        if (response.status === "success" && response.data) {
          const purchase = response.data;
          
          $("#purchase_id").val(purchase.id);
          $("#purchase_supplier_id").val(purchase.supplier_id);
          $("#purchase_material_name").val(purchase.material_name);
          $("#purchase_quantity").val(purchase.quantity);
          $("#purchase_unit").val(purchase.unit);
          $("#purchase_unit_price").val(purchase.unit_price);
          $("#purchase_advance_paid").val(purchase.advance_paid);
          
          let d = purchase.purchase_date;
          if (d && d.length > 10) d = d.substring(0,10);
          $("#purchase_date").val(d);
          
          $("#purchase_notes").val(purchase.notes);
          
          calculatePurchaseTotals();

          $("#purchaseModalLabel").html('<i class="fas fa-edit me-2"></i>Edit Purchase');
          $("#purchaseModal").modal("show");
        } else {
          showAlert("error", response.message || "Failed to load data");
        }
      }
    ).fail(function () {
      showAlert("error", "An error occurred while loading data");
    });
  });

  // Delete purchase
  $(document).on("click", ".delete-purchase", function () {
    const purchaseId = $(this).data("id");

    Swal.fire({
      title: "Are you sure?",
      text: "This will delete the purchase and any associated payments.",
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
          "../../Ajax/php/material_purchase.php",
          { action: "delete", id: purchaseId },
          function (response) {
            if (response.status === "success") {
              showAlert("success", response.message || "Purchase deleted");
              purchasesTable.ajax.reload();
            } else {
              showAlert("error", response.message || "Failed to delete");
            }
          }
        ).fail(function () {
          showAlert("error", "An error occurred while deleting");
        });
      }
    });
  });

  // --- SUPPLIER PAYMENT LOGIC ---

  $(document).on("click", ".make-payment", function () {
      const purchaseId = $(this).data("id");
      const pendingAmount = $(this).data("pending");
      
      $("#payment_purchase_id").val(purchaseId);
      $("#payment_max_amount").text(pendingAmount);
      $("#payment_amount").attr("max", pendingAmount);
      $("#payment_amount").val(pendingAmount);
      document.getElementById('payment_date').valueAsDate = new Date();
      
      $("#paymentModal").modal("show");
  });

  $("#paymentForm").on("submit", function (e) {
      e.preventDefault();

      if (!this.checkValidity()) {
        e.stopPropagation();
        $(this).addClass("was-validated");
        return;
      }

      const submitBtn = $("#savePaymentBtn");
      const originalBtnText = submitBtn.html();
      submitBtn.prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span> Processing...');

      const formData = {
        action: "create",
        material_purchase_id: $("#payment_purchase_id").val(),
        amount: $("#payment_amount").val(),
        payment_date: $("#payment_date").val(),
        notes: $("#payment_notes").val()
      };

      $.post("../../Ajax/php/supplier_payment.php", formData, function (response) {
        if (response.status === "success") {
          showAlert("success", response.message || "Payment recorded successfully");
          $("#paymentModal").modal("hide");
          purchasesTable.ajax.reload(); // Reload table to reflect new pending amount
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

  $("#paymentModal").on("hidden.bs.modal", function () {
    const form = $("#paymentForm");
    form[0].reset();
    form.removeClass("was-validated");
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
