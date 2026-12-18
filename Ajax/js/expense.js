// Expense Tracking JavaScript for both Global and Project Detail Pages
$(document).ready(function () {
  const currentProjectId = $("#current_project_id").val();
  const makeKey=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,"0")).join("");
  let requestKey=makeKey();

  // 1. PROJECT VIEW DATA TABLE
  if ($("#expensesTable").length) {
    // Load categories
    $.get("../../Ajax/php/expense_category.php", { action: "list_active" }, function(response) {
      if(response.status === 'success' && response.data) {
        let options = '<option value="">Select Category</option>';
        let filterOptions = '<option value="">All Categories</option>';
        response.data.forEach(function(cat) {
            options += `<option value="${cat.id}">${escHtml(cat.name)}</option>`;
            filterOptions += `<option value="${cat.id}">${escHtml(cat.name)}</option>`;
        });
        $("#expense_category_id").html(options);
        $("#expenseCategoryFilter").html(filterOptions);
      }
    });

    const expensesTable = $("#expensesTable").DataTable({
      ajax: {
        url: "../../Ajax/php/expense.php",
        type: "GET",
        data: function (d) {
            d.action = "list_by_project";
            d.project_id = currentProjectId;
            d.category_id = $("#expenseCategoryFilter").val();
            d.start_date = $("#expenseDateStart").val();
            d.end_date = $("#expenseDateEnd").val();
        },
        dataSrc: "data",
      },
      columns: [
        { data: null, render: function (data, type, row, meta) { return meta.row + 1; } },
        { data: "expense_date", render: function (data) { return `<span class="fw-semibold">${data}</span>`; } },
        { data: "category_name", render: function (data) { return `<span class="badge bg-info">${escHtml(data)}</span>`; } },
        { data: "amount", render: function (data) { return `<span class="text-danger fw-bold">Rs. ${parseFloat(data).toFixed(2)}</span>`; } },
        { data: "description", defaultContent: "-" },
        {
          data: "attachment_path",
          render: function (data, type, row) {
            if (data) {
              return `<button class="btn btn-sm btn-outline-secondary download-expense" data-id="${row.id}"><i class="fas fa-paperclip"></i> Download</button>`;
            }
            return "-";
          },
        },
        {
          data: null,
          orderable: false,
          render: function (data, type, row) {
            return `
              <div class="d-flex gap-1 justify-content-end">
                <button class="btn btn-sm btn-icon btn-outline-primary edit-expense" data-id="${row.id}" title="Edit"><i class="fas fa-edit"></i></button>
              </div>`;
          },
        },
      ],
      order: [[1, "desc"]],
      language: { emptyTable: "No expenses recorded for this project yet." }
    });

    // Filters
    $("#expenseCategoryFilter, #expenseDateStart, #expenseDateEnd").on('change', function() {
        expensesTable.ajax.reload();
    });
    $("#clearExpenseFilters").on('click', function() {
        $("#expenseCategoryFilter, #expenseDateStart, #expenseDateEnd").val('');
        expensesTable.ajax.reload();
    });

    $("#expensesTable").on("click", ".download-expense", function(){
      $.ajax({url:"../../Ajax/php/expense.php",data:{action:"attachment",id:$(this).data("id")},xhrFields:{responseType:"blob"},success(blob){const url=URL.createObjectURL(blob),a=document.createElement("a");a.href=url;a.download="expense-document";a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}});
    });
    // Handle edit
    $("#expensesTable").on("click", ".edit-expense", function () {
      $.get("../../Ajax/php/expense.php", { action: "get", id: $(this).data("id") }, function (response) {
        if (response.status !== "success") return alert(response.message || "Failed to load expense");
        const d = response.data;
        $("#expense_id").val(d.id);
        $("#expense_amount").val(d.amount);
        $("#expense_date").val(d.expense_date);
        $("#expense_category_id").val(d.category_id);
        $("#expense_description").val(d.description || "");
        $("#expenseModalLabel").html('<i class="fas fa-edit me-2"></i>Edit Expense');
        $("#expenseModal").modal("show");
      }, "json");
    });
    // Handle form submit
    $("#expenseForm").on("submit", function (e) {
      e.preventDefault();
      if (!this.checkValidity()) {
        e.stopPropagation();
        $(this).addClass("was-validated");
        return;
      }
      
      const btn = $("#saveExpenseBtn");
      btn.html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
      btn.prop("disabled", true);
      
      const formData = new FormData(this);
      formData.append("action", $("#expense_id").val() ? "update" : "create");
      formData.append("project_id", currentProjectId);
      formData.append("request_key", requestKey);
      
      $.ajax({
        url: "../../Ajax/php/expense.php",
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (response) {
          if (response.status === "success") {
            requestKey=makeKey();
            $("#expenseModal").modal("hide");
            expensesTable.ajax.reload(null, false);
            if (typeof loadProjectStats === 'function') loadProjectStats();
          } else {
            alert(response.message || "Failed to save expense");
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
    $("#expenseModal").on("hidden.bs.modal", function () {
      $("#expenseForm")[0].reset();
      $("#expense_id").val("");
      $("#expenseModalLabel").html('<i class="fas fa-minus-circle me-2"></i>Record Expense');
      $("#expenseForm").removeClass("was-validated");
    });
    
    // Handle delete
    $("#expensesTable").on("click", ".delete-expense", function () {
      const id = $(this).data("id");
      if (confirm("Are you sure you want to delete this expense record?")) {
        $.post("../../Ajax/php/expense.php", { action: "delete", id: id }, function (response) {
          if (response.status === "success") {
            expensesTable.ajax.reload(null, false);
            if (typeof loadProjectStats === 'function') loadProjectStats();
          } else {
            alert(response.message || "Failed to delete expense");
          }
        });
      }
    });
  }

  // 2. GLOBAL VIEW DATA TABLE
  if ($("#dataTable").length && !$("#expensesTable").length) {
    $('#dataTable').DataTable({
        ajax: {
            url: '../../Ajax/php/expense.php',
            type: 'POST',
            data: { action: 'list' }
        },
        columns: [
            { data: 'project_name', defaultContent: '-' },
            { data: 'category', render: function(data) { return '<span class="badge bg-info">' + data + '</span>'; } },
            { 
                data: 'amount', 
                render: function(data) { 
                    return '<span class="text-danger fw-bold">Rs. ' + parseFloat(data).toFixed(2) + '</span>'; 
                } 
            },
            { data: 'expense_date' },
            { data: 'reference_no', defaultContent: '-' }
        ]
    });
  }
});