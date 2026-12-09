// Income Tracking JavaScript for both Global and Project Detail Pages
$(document).ready(function () {
  const currentProjectId = $("#current_project_id").val();
  const makeKey=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,"0")).join("");
  let requestKey=makeKey();

  // 1. PROJECT VIEW DATA TABLE
  if ($("#incomesTable").length) {
    const incomesTable = $("#incomesTable").DataTable({
      ajax: {
        url: "../../Ajax/php/income.php",
        type: "GET",
        data: { 
            action: "list_by_project",
            project_id: currentProjectId
        },
        dataSrc: "data",
      },
      columns: [
        { data: null, render: function (data, type, row, meta) { return meta.row + 1; } },
        { data: "payment_date", render: function (data) { return `<span class="fw-semibold">${data}</span>`; } },
        { data: "amount", render: function (data) { return `<span class="text-success fw-bold">Rs. ${parseFloat(data).toFixed(2)}</span>`; } },
        { data: "payment_method", render: function (data) { return `<span class="badge bg-secondary">${data.toUpperCase()}</span>`; } },
        { data: "reference_no", defaultContent: "-" },
        { data: "notes", defaultContent: "-" },
        {
          data: null,
          orderable: false,
          render: function (data, type, row) {
            if (row.source_type) return '<span class="text-muted">Linked receipt</span>';
            return `
              <div class="d-flex gap-1 justify-content-end">
                <button class="btn btn-sm btn-icon btn-outline-primary edit-income" data-id="${row.id}" title="Edit"><i class="fas fa-edit"></i></button>

              </div>`;
          },
        },
      ],
      order: [[1, "desc"]],
      language: { emptyTable: "No incomes recorded for this project yet." }
    });

    // Handle form submit
    $("#incomeForm").on("submit", function (e) {
      e.preventDefault();
      if (!this.checkValidity()) {
        e.stopPropagation();
        $(this).addClass("was-validated");
        return;
      }
      
      const btn = $("#saveIncomeBtn");
      btn.html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
      btn.prop("disabled", true);
      
      const id = $("#income_id").val();
      const action = id ? "update" : "create";
      
      const formData = {
        action: action,
        id: id,
        project_id: currentProjectId,
        amount: $("#income_amount").val(),
        payment_date: $("#income_payment_date").val(),
        payment_method: $("#income_payment_method").val(),
        reference_no: $("#income_reference_no").val(),
        notes: $("#income_notes").val(),
        request_key: requestKey
      };
      
      $.ajax({
        url: "../../Ajax/php/income.php",
        type: "POST",
        data: formData,
        dataType: "json",
        success: function (response) {
          if (response.status === "success") {
            requestKey=makeKey();
            $("#incomeModal").modal("hide");
            incomesTable.ajax.reload(null, false);
            // Refresh stats if needed
            if (typeof loadProjectStats === 'function') loadProjectStats();
          } else {
            alert(response.message || "Failed to save income");
          }
        },
        error: function () { alert("A network error occurred"); },
        complete: function () {
          btn.html('<i class="fas fa-save me-1"></i>Save Record');
          btn.prop("disabled", false);
        }
      });
    });

    // Handle reset
    $("#incomeModal").on("hidden.bs.modal", function () {
      $("#incomeForm")[0].reset();
      $("#income_id").val("");
      $("#incomeForm").removeClass("was-validated");
    });
    
    // Handle edit
    $("#incomesTable").on("click", ".edit-income", function () {
      const id = $(this).data("id");
      $.get("../../Ajax/php/income.php", { action: "get", id: id }, function (response) {
        if (response.status === "success") {
          const data = response.data;
          $("#income_id").val(data.id);
          $("#income_amount").val(data.amount);
          $("#income_payment_date").val(data.payment_date);
          $("#income_payment_method").val(data.payment_method);
          $("#income_reference_no").val(data.reference_no);
          $("#income_notes").val(data.notes);
          $("#incomeModal").modal("show");
        }
      });
    });
    
    // Handle delete
    $("#incomesTable").on("click", ".delete-income", function () {
      const id = $(this).data("id");
      if (confirm("Are you sure you want to delete this income record?")) {
        $.post("../../Ajax/php/income.php", { action: "delete", id: id }, function (response) {
          if (response.status === "success") {
            incomesTable.ajax.reload(null, false);
            if (typeof loadProjectStats === 'function') loadProjectStats();
          } else {
            alert(response.message || "Failed to delete income");
          }
        });
      }
    });
  }

  // 2. GLOBAL VIEW DATA TABLE
  if ($("#dataTable").length && !$("#incomesTable").length) {
    $('#dataTable').DataTable({
        ajax: {
            url: '../../Ajax/php/income.php',
            type: 'POST',
            data: { action: 'list' }
        },
        columns: [
            { data: 'project_name', defaultContent: '-' },
            { 
                data: 'amount', 
                render: function(data) { 
                    return '<span class="text-success fw-bold">Rs. ' + parseFloat(data).toFixed(2) + '</span>'; 
                } 
            },
            { data: 'payment_date' },
            { 
                data: 'payment_method',
                render: function(data) { return '<span class="badge bg-secondary">' + (data || 'cash').toUpperCase() + '</span>'; }
            },
            { data: 'reference_no', defaultContent: '-' }
        ]
    });
  }
});