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
              <button class="btn btn-sm btn-outline-info supplier-ledger" data-id="${row.id}" data-name="${escHtml(row.name)}">Ledger</button>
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

  function loadLedger() {
    $.get("../../Ajax/php/supplier_payment.php", {action:"ledger", supplier_id:$("#ledgerSupplierId").val(), project_id:$("#ledgerProject").val(), from:$("#ledgerFrom").val(), to:$("#ledgerTo").val()}, function (r) {
      if (r.status !== "success") return;
      $("#ledgerOpening").text(Number(r.data.opening_balance).toFixed(2));
      $("#ledgerClosing").text(Number(r.data.closing_balance).toFixed(2));
      $("#ledgerRows").empty();
      r.data.rows.forEach(row => {
        const upd = row.payment_id && ["Issued","Pending"].includes(row.status) ? `<button class="btn btn-sm btn-outline-primary cheque-status" data-id="${row.payment_id}">Update</button>` : "";
        const del = row.payment_id ? `<button class="btn btn-sm btn-outline-danger ledger-delete-payment" data-id="${row.payment_id}" title="Delete payment"><i class="fas fa-trash"></i></button>` : "";
        const actions = (upd || del) ? `<div class="d-flex gap-1">${upd}${del}</div>` : "";
        $("#ledgerRows").append(`<tr><td>${escHtml(row.date)}</td><td>${escHtml(row.project)}</td><td>${escHtml(row.type)}</td><td>${escHtml(row.reference)}</td><td>${Number(row.debit).toFixed(2)}</td><td>${Number(row.credit).toFixed(2)}</td><td>${Number(row.balance).toFixed(2)}</td><td>${escHtml(row.status)}</td><td>${actions}</td></tr>`);
      });
    });
  }
  $(document).on("click", ".supplier-ledger", function () {
    $("#ledgerSupplierId").val($(this).data("id")); $("#ledgerSupplierName").text($(this).data("name"));
    $("#ledgerProject").html('<option value="">All projects</option>');
    $.get("../../Ajax/php/project.php", {action:"list"}, function (r) { if (r.status === "success") (r.data || []).forEach(p => $("#ledgerProject").append(new Option(p.name,p.id))); });
    loadLedger(); $("#ledgerModal").modal("show");
  });
  $("#ledgerFilter").on("click", loadLedger);
  $(document).on("click", ".cheque-status", function () {
    const id=$(this).data("id");
    Swal.fire({title:"Cheque status",input:"select",inputOptions:{Pending:"Pending",Realized:"Realized",Bounced:"Bounced",Cancelled:"Cancelled"},showCancelButton:true}).then(async r => {
      if (!r.isConfirmed) return;
      let date="";
      if (r.value === "Realized") { const d=await Swal.fire({title:"Actual realization date",input:"date",showCancelButton:true}); if (!d.isConfirmed) return; date=d.value; }
      $.post("../../Ajax/php/supplier_payment.php",{action:"status",id,status:r.value,actual_realization_date:date},function (res) { if (res.status === "success") { loadLedger(); suppliersTable.ajax.reload(); } else showAlert("error",res.message); }).fail(xhr => showAlert("error",xhr.responseJSON?.message || "Could not update cheque"));
    });
  });
  $(document).on("click", ".ledger-delete-payment", function () {
    const id=$(this).data("id");
    Swal.fire({title:"Delete this payment?",text:"It will be removed from the ledger. Realized amounts are added back to the invoice balance.",icon:"warning",showCancelButton:true,confirmButtonColor:"#dc2626",confirmButtonText:"Delete"}).then(r => {
      if (!r.isConfirmed) return;
      $.post("../../Ajax/php/supplier_payment.php",{action:"delete",id},function (res) { if (res.status === "success") { showAlert("success",res.message); loadLedger(); suppliersTable.ajax.reload(); } else showAlert("error",res.message); }).fail(xhr => showAlert("error",xhr.responseJSON?.message || "Could not delete payment"));
    });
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
