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

  const requestKey = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2, '0')).join('');
  let purchaseKey = requestKey(), paymentKey = requestKey();
  function addPurchaseItemRow(it) {
    it = it || {};
    const row = $('<div class="row g-2 mt-1 extra-item"><div class="col-md-4"><input class="form-control item-name" placeholder="Material" required></div><div class="col-md-2"><input type="number" class="form-control item-qty" step="0.001" min="0.001" placeholder="Qty" required></div><div class="col-md-2"><input class="form-control item-unit" placeholder="Unit" required></div><div class="col-md-3"><input type="number" class="form-control item-price" step="0.01" min="0.01" placeholder="Unit price" required></div><div class="col-md-1"><button type="button" class="btn btn-outline-danger remove-item">?</button></div></div>');
  
    row.find(".item-name").val(it.description || "");
    row.find(".item-qty").val(it.quantity || "");
    row.find(".item-unit").val(it.unit || "");
    row.find(".item-price").val(it.unit_price || "");
    $("#extraPurchaseItems").append(row);
  }
  $("#addPurchaseItem").on("click", function () { addPurchaseItemRow(); });
  $(document).on("click", ".remove-item", function () { $(this).closest(".extra-item").remove(); calculatePurchaseTotals(); });
  $(document).on("input", ".extra-item input", calculatePurchaseTotals);
  $("#purchase_payment_method").on("change", function () { $("#purchaseChequeFields").toggleClass("d-none", this.value !== "cheque"); });
  $("#payment_method").on("change", function () { $("#chequeFields").toggleClass("d-none", this.value !== "cheque"); });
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
        data: "invoice_number",
        render: function (data) {
          return `<strong>${escHtml(data) || '<span class="text-muted">-</span>'}</strong>`;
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
          return `
            <div class="d-flex gap-1 justify-content-end">
              <button class="btn btn-sm btn-icon btn-outline-secondary view-payments" data-id="${row.id}" title="View / edit / delete payments"><i class="fas fa-list"></i></button>
              <button class="btn btn-sm btn-icon btn-outline-primary edit-purchase" data-id="${row.id}" title="Edit invoice"><i class="fas fa-edit"></i></button>
              <button class="btn btn-sm btn-icon btn-outline-info invoice-detail" data-id="${row.id}" title="Invoice details"><i class="fas fa-eye"></i></button>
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
      $(".extra-item").each(function () { total += (parseFloat($(this).find(".item-qty").val()) || 0) * (parseFloat($(this).find(".item-price").val()) || 0); });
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

    const items = [{ description: $("#purchase_material_name").val(), quantity: $("#purchase_quantity").val(), unit: $("#purchase_unit").val(), unit_price: $("#purchase_unit_price").val() }];
    $(".extra-item").each(function () { items.push({description: $(this).find(".item-name").val(), quantity: $(this).find(".item-qty").val(), unit: $(this).find(".item-unit").val(), unit_price: $(this).find(".item-price").val()}); });
    const formData = new FormData();
    const editId = $("#purchase_id").val();
    Object.entries({action:editId ? "update" : "create", id:editId, project_id:currentProjectId, supplier_id:$("#purchase_supplier_id").val(), invoice_number:$("#purchase_invoice_number").val(), purchase_date:$("#purchase_date").val(), advance_paid:$("#purchase_advance_paid").val(), payment_method:$("#purchase_payment_method").val(), cheque_number:$("#purchase_cheque_number").val(), cheque_type:$("#purchase_cheque_type").val(), cheque_date:$("#purchase_cheque_date").val(), expected_realization_date:$("#purchase_expected_realization_date").val(), notes:$("#purchase_notes").val(), items:JSON.stringify(items), request_key:purchaseKey}).forEach(([k,v]) => formData.append(k,v));
    const file = $("#purchase_invoice_file")[0].files[0]; if (file) formData.append("invoice_file",file);

    $.ajax({
      url: "../../Ajax/php/material_purchase.php",
      type: "POST",
      data: formData,
      processData: false,
      contentType: false,
      success: function (response) {
        if (response.status === "success") {
          showAlert("success", response.message || "Purchase recorded successfully");
          $("#purchaseModal").modal("hide");
          purchasesTable.ajax.reload();
          purchaseKey = requestKey();
          $("#extraPurchaseItems").empty();
          $("#purchaseForm")[0].reset();
          $("#purchaseForm").removeClass("was-validated");
          $("#purchase_id").val("");
          $("#purchase_total_amount, #purchase_pending_amount").val("0.00");
          $("#purchaseChequeFields").addClass("d-none");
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

  function setPurchaseEditMode(on) {
    $("#purchase_advance_paid, #purchase_pending_amount, #purchase_payment_method").closest(".col-md-6, .col-md-4, .col-md-12").toggleClass("d-none", on);
    if (on) $("#purchaseChequeFields").addClass("d-none");
  }

  $(document).on("click", ".edit-purchase", function () {
    $.get("../../Ajax/php/material_purchase.php", { action: "get", id: $(this).data("id") }, function (r) {
      if (r.status !== "success") return showAlert("error", r.message || "Failed to load invoice");
      const p = r.data, items = p.items && p.items.length ? p.items : [{ description: p.material_name, quantity: p.quantity, unit: p.unit, unit_price: p.unit_price }];
      $("#extraPurchaseItems").empty();
      $("#purchase_id").val(p.id);
      $("#purchase_supplier_id").val(p.supplier_id);
      $("#purchase_date").val(p.purchase_date);
      $("#purchase_invoice_number").val(p.invoice_number || "");
      $("#purchase_notes").val(p.notes || "");
      $("#purchase_material_name").val(items[0].description);
      $("#purchase_quantity").val(items[0].quantity);
      $("#purchase_unit").val(items[0].unit);
      $("#purchase_unit_price").val(items[0].unit_price);
      $("#purchase_advance_paid").val(0);
      items.slice(1).forEach(addPurchaseItemRow);
      setPurchaseEditMode(true);
      calculatePurchaseTotals();
      $("#purchaseModalLabel").html('<i class="fas fa-edit me-2"></i>Edit Purchase Invoice');
      $("#purchaseModal").modal("show");
    });
  });

  // Reset form when modal is closed
  $("#purchaseModal").on("hidden.bs.modal", function () {
    const form = $("#purchaseForm");
    form[0].reset();
    form.removeClass("was-validated");
    $("#purchaseChequeFields").addClass("d-none");
    $("#purchase_id").val("");
    $("#extraPurchaseItems").empty();
    setPurchaseEditMode(false);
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

  $(document).on("click", ".invoice-detail", function () {
    $.get("../../Ajax/php/material_purchase.php", {action:"get",id:$(this).data("id")}, function (r) {
      if (r.status !== "success") return;
      const d = r.data, m = n => "Rs. " + (parseFloat(n) || 0).toLocaleString("en-LK", {minimumFractionDigits: 2, maximumFractionDigits: 2});
      const items = (d.items && d.items.length) ? d.items : [{description: d.material_name, quantity: d.quantity, unit: d.unit, unit_price: d.unit_price}];
      const rows = items.map(i => `<tr><td class="text-start">${escHtml(i.description)}</td><td class="text-end">${parseFloat(i.quantity)} ${escHtml(i.unit || "")}</td><td class="text-end">${m(i.unit_price)}</td><td class="text-end fw-semibold">${m(i.quantity * i.unit_price)}</td></tr>`).join("");
      const pending = parseFloat(d.pending_amount) || 0;
      const paid = (parseFloat(d.total_amount) || 0) - pending;
      const link = d.invoice_file ? `<button class="btn btn-sm btn-outline-primary download-invoice" data-id="${d.id}"><i class="fas fa-download me-1"></i>Download invoice</button>` : "";
      const html = `<div class="text-start">
        <div class="d-flex justify-content-between small text-muted mb-3"><span><i class="fas fa-truck me-1"></i>${escHtml(d.supplier_name || "-")}</span><span><i class="far fa-calendar me-1"></i>${escHtml(d.purchase_date || "")}</span></div>
        <table class="table table-sm table-striped align-middle mb-3"><thead class="table-light"><tr><th>Item</th><th class="text-end">Qty</th><th class="text-end">Unit price</th><th class="text-end">Amount</th></tr></thead><tbody>${rows}</tbody></table>
        <div class="row g-2 text-center mb-2">
          <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">Total</div><div class="fw-bold">${m(d.total_amount)}</div></div></div>
          <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">Paid</div><div class="fw-bold text-success">${m(paid)}</div></div></div>
          <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">Pending</div><div class="fw-bold ${pending > 0 ? "text-danger" : "text-success"}">${m(pending)}</div></div></div>
        </div>
        ${d.notes ? `<div class="small text-muted mt-2"><i class="far fa-sticky-note me-1"></i>${escHtml(d.notes)}</div>` : ""}
        ${link ? `<div class="text-end mt-3">${link}</div>` : ""}</div>`;
      Swal.fire({title: `<i class="fas fa-file-invoice me-2 text-info"></i>Invoice ${escHtml(d.invoice_number || "(legacy)")}`, html, width: 680, confirmButtonText: "Close", confirmButtonColor: "#6c757d"});
    });
  });

  $(document).on("click", ".download-invoice", function () {
    const id=$(this).data("id");
    $.ajax({url:"../../Ajax/php/material_purchase.php",data:{action:"attachment",id},xhrFields:{responseType:"blob"},success:function(blob){const url=URL.createObjectURL(blob);const a=document.createElement("a");a.href=url;a.download="invoice";a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}});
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
        notes: $("#payment_notes").val(),
        payment_method: $("#payment_method").val(), cheque_number: $("#cheque_number").val(), cheque_type: $("#cheque_type").val(), cheque_date: $("#cheque_date").val(), expected_realization_date: $("#expected_realization_date").val(), request_key: paymentKey
      };

      $.post("../../Ajax/php/supplier_payment.php", formData, function (response) {
        if (response.status === "success") {
          showAlert("success", response.message || "Payment recorded successfully");
          paymentKey = requestKey();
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

  // --- ADD CHEQUE TO PURCHASE INVOICE(S) ---
  let chequeKey = requestKey();

  function chequeTotal() { return parseFloat($("#chq_total").val()) || 0; }

  function updateChequeSummary() {
    let allocated = 0;
    $("#chq_invoice_rows tr").each(function () { if ($(this).find(".chq-pick").prop("checked")) allocated += parseFloat($(this).find(".chq-amt").val()) || 0; });
    const remaining = chequeTotal() - allocated;
    $("#chq_allocated").text(allocated.toFixed(2));
    $("#chq_remaining").text(remaining.toFixed(2)).toggleClass("text-danger", Math.abs(remaining) > 0.004).toggleClass("text-success", Math.abs(remaining) <= 0.004);
  }

  // Spread the cheque total over checked invoices in order, capped by each invoice's pending amount
  function allocateCheque() {
    let left = chequeTotal();
    $("#chq_invoice_rows tr").each(function () {
      const tr = $(this), amt = tr.find(".chq-amt");
      if (!tr.find(".chq-pick").prop("checked")) { amt.val(""); return; }
      const give = Math.min(left, parseFloat(amt.attr("max")));
      amt.val(give > 0 ? give.toFixed(2) : "");
      left -= Math.max(give, 0);
    });
    updateChequeSummary();
  }

  $("#openChequeBtn").on("click", function () {
    $.get("../../Ajax/php/material_purchase.php", { action: "list_by_project", project_id: currentProjectId }, function (res) {
      const body = $("#chq_invoice_rows").empty();
      const list = (res.data || []).filter(p => parseFloat(p.pending_amount) > 0);
      if (!list.length) { showAlert("error", "No invoices with a pending balance"); return; }
      list.forEach(p => {
        const pending = parseFloat(p.pending_amount).toFixed(2);
        const tr = $("<tr>").attr({ "data-id": p.id, "data-supplier": p.supplier_id });
        tr.append($("<td>").append($('<input type="checkbox" class="form-check-input chq-pick">')));
        tr.append($("<td>").text(p.invoice_number + " (" + p.purchase_date + ")"));
        tr.append($("<td>").text(p.supplier_name));
        tr.append($('<td class="text-end">').text(pending));
        tr.append($("<td>").append($('<input type="number" step="0.01" min="0.01" class="form-control form-control-sm chq-amt" disabled>').attr("max", pending)));
        body.append(tr);
      });
      updateChequeSummary();
      document.getElementById("chq_payment_date").valueAsDate = new Date();
      toggleChqFields();
      $("#addChequeModal").modal("show");
    }).fail(() => showAlert("error", "Failed to load invoices"));
  });

  $(document).on("change", ".chq-pick", function () {
    const tr = $(this).closest("tr");
    tr.find(".chq-amt").prop("disabled", !this.checked);
    allocateCheque();
  });
  $(document).on("input", ".chq-amt", updateChequeSummary);
  $("#chq_total").on("input", allocateCheque);
  function toggleChqFields() {
    const isCheque = $("#chq_method").val() === "cheque";
    $(".chq-only").toggleClass("d-none", !isCheque);
    $("#chq_number, #chq_date, #chq_expected").prop("required", isCheque);
  }
  $("#chq_method").on("change", toggleChqFields);

  $("#addChequeForm").on("submit", function (e) {
    e.preventDefault();
    const allocations = [], suppliers = new Set();
    $("#chq_invoice_rows tr").each(function () {
      if (!$(this).find(".chq-pick").prop("checked")) return;
      allocations.push({ purchase_id: $(this).data("id"), amount: $(this).find(".chq-amt").val() });
      suppliers.add(String($(this).data("supplier")));
    });
    if (chequeTotal() <= 0) return showAlert("error", "Enter the total amount");
    if (!allocations.length) return showAlert("error", "Select at least one invoice");
    const allocSum = allocations.reduce((t, a) => t + (parseFloat(a.amount) || 0), 0);
    if (Math.abs(allocSum - chequeTotal()) > 0.004) return showAlert("error", "Allocated amount (" + allocSum.toFixed(2) + ") must equal the total (" + chequeTotal().toFixed(2) + ")");
    if (suppliers.size > 1) return showAlert("error", "All invoices on one payment must belong to the same supplier");
    const btn = $("#saveChequeBtn"), label = btn.html();
    btn.prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');
    $.post("../../Ajax/php/supplier_payment.php", {
      action: "create_multi", allocations: JSON.stringify(allocations),
      payment_date: $("#chq_payment_date").val(), notes: $("#chq_notes").val(),
      payment_method: $("#chq_method").val(), cheque_number: $("#chq_number").val(), cheque_type: $("#chq_type").val(), cheque_date: $("#chq_date").val(),
      expected_realization_date: $("#chq_expected").val(), request_key: chequeKey
    }, function (res) {
      if (res.status === "success") {
        showAlert("success", res.message || "Payment added");
        chequeKey = requestKey();
        $("#addChequeModal").modal("hide");
        purchasesTable.ajax.reload();
      } else showAlert("error", res.message || "An error occurred");
    }).fail(xhr => showAlert("error", xhr.responseJSON?.message || "An error occurred")).always(() => btn.prop("disabled", false).html(label));
  });

  $("#addChequeModal").on("hidden.bs.modal", function () { this.querySelector("form").reset(); toggleChqFields(); $("#chq_invoice_rows").empty(); $("#chq_total").val(""); updateChequeSummary(); });

  $("#paymentModal").on("hidden.bs.modal", function () {
    const form = $("#paymentForm");
    form[0].reset();
    form.removeClass("was-validated");
  });

  // --- VIEW / EDIT / DELETE PAYMENTS ---
  let currentPaymentsPurchase = null, paymentsCache = [];
  const money = v => "Rs. " + (parseFloat(v) || 0).toFixed(2);
  const statusBadge = { Realized: "success", Issued: "info", Pending: "warning", Bounced: "danger", Cancelled: "secondary" };

  function loadPayments(purchaseId) {
    currentPaymentsPurchase = purchaseId;
    $.get("../../Ajax/php/supplier_payment.php", { action: "list", purchase_id: purchaseId }, function (r) {
      if (r.status !== "success") return showAlert("error", r.message || "Failed to load payments");
      const p = r.data.purchase;
      paymentsCache = r.data.payments;
      $("#pl_invoice").text(p.invoice_number || "Invoice #" + p.id);
      $("#pl_summary").text("Total " + money(p.total_amount) + " | Pending " + money(p.pending_amount) +
        (parseFloat(p.advance_paid) > 0 ? " | Initial payment at purchase: " + money(p.advance_paid) + " (" + (p.payment_method || "") + ")" : ""));
      const body = $("#pl_rows").empty();
      if (!paymentsCache.length) body.append('<tr><td colspan="7" class="text-center text-muted">No payments recorded.</td></tr>');
      paymentsCache.forEach(function (x) {
        const tr = $("<tr>");
        tr.append($("<td>").text(x.payment_date));
        tr.append($("<td>").text(x.payment_method));
        tr.append($("<td>").text(x.cheque_number || x.reference_number || "-"));
        tr.append($('<td class="text-end fw-semibold">').text(money(x.amount)));
        tr.append($("<td>").append($('<span class="badge">').addClass("bg-" + (statusBadge[x.status] || "secondary")).text(x.status)));
        tr.append($("<td>").text(x.notes || ""));
        tr.append($('<td class="text-end text-nowrap">').append(
          $('<button class="btn btn-sm btn-outline-primary me-1 edit-payment" title="Edit">').attr("data-id", x.id).html('<i class="fas fa-edit"></i>'),
          $('<button class="btn btn-sm btn-outline-danger delete-payment" title="Delete">').attr("data-id", x.id).html('<i class="fas fa-trash"></i>')
        ));
        body.append(tr);
      });
      $("#paymentsListModal").modal("show");
    }).fail(xhr => showAlert("error", xhr.responseJSON?.message || "Failed to load payments"));
  }

  $(document).on("click", ".view-payments", function () { loadPayments($(this).data("id")); });

  $(document).on("click", ".edit-payment", function () {
    const x = paymentsCache.find(p => String(p.id) === String($(this).data("id")));
    if (!x) return;
    $("#ep_id").val(x.id);
    $("#ep_amount").val(x.amount);
    $("#ep_date").val(x.payment_date);
    $("#ep_notes").val(x.notes || "");
    const isCheque = x.payment_method === "cheque";
    $("#ep_cheque").toggleClass("d-none", !isCheque);
    $("#ep_cheque_number").val(x.cheque_number || "");
    $("#ep_cheque_type").val(x.cheque_type || "cash");
    $("#ep_cheque_date").val(x.cheque_date || "");
    $("#ep_expected").val(x.expected_realization_date || "");
    $("#editPaymentModal").modal("show");
  });

  $("#editPaymentForm").on("submit", function (e) {
    e.preventDefault();
    const btn = $("#saveEditPaymentBtn"), label = btn.html();
    btn.prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');
    $.post("../../Ajax/php/supplier_payment.php", {
      action: "update", id: $("#ep_id").val(), amount: $("#ep_amount").val(), payment_date: $("#ep_date").val(), notes: $("#ep_notes").val(),
      cheque_number: $("#ep_cheque_number").val(), cheque_type: $("#ep_cheque_type").val(), cheque_date: $("#ep_cheque_date").val(), expected_realization_date: $("#ep_expected").val()
    }, function (res) {
      if (res.status === "success") {
        showAlert("success", res.message);
        $("#editPaymentModal").modal("hide");
        purchasesTable.ajax.reload(null, false);
        loadPayments(currentPaymentsPurchase);
      } else showAlert("error", res.message || "An error occurred");
    }).fail(xhr => showAlert("error", xhr.responseJSON?.message || "An error occurred")).always(() => btn.prop("disabled", false).html(label));
  });

  $(document).on("click", ".delete-payment", function () {
    const id = $(this).data("id");
    Swal.fire({ title: "Delete this payment?", text: "The invoice pending balance will be restored.", icon: "warning", showCancelButton: true, confirmButtonColor: "#dc3545", confirmButtonText: "Delete" }).then(function (r) {
      if (!r.isConfirmed) return;
      $.post("../../Ajax/php/supplier_payment.php", { action: "delete", id: id }, function (res) {
        if (res.status === "success") {
          showAlert("success", res.message);
          purchasesTable.ajax.reload(null, false);
          loadPayments(currentPaymentsPurchase);
        } else showAlert("error", res.message || "An error occurred");
      }).fail(xhr => showAlert("error", xhr.responseJSON?.message || "An error occurred"));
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
