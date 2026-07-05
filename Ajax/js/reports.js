// Reports Module JavaScript
$(document).ready(function () {
  
  // Load Projects for Filter
  $.get("../../Ajax/php/project.php", { action: "list_all" }, function (response) {
      if (response.status === "success" && response.data) {
          const filterProject = $("#filter_project");
          response.data.forEach(function (proj) {
              filterProject.append(`<option value="${proj.id}">${escHtml(proj.name)}</option>`);
          });
      }
  });

  let dataTable = null;

  function loadReport() {
      const type = $("#report_type").val();
      const projectId = $("#filter_project").val();
      const startDate = $("#filter_start_date").val();
      const endDate = $("#filter_end_date").val();

      if (dataTable) {
          dataTable.destroy();
          $("#reportsTable").empty(); // clear headers and footers
      }

      let columns = [];
      let headerHtml = '<tr>';
      let footerHtml = '<tr>';

      if (type === 'pnl') {
          headerHtml += '<th>Project</th><th>Income</th><th>Expenses</th><th>Materials</th><th>Sub Orders</th><th>Net Profit</th>';
          footerHtml += '<th>Totals</th><th></th><th></th><th></th><th></th><th></th>';
          columns = [
              { data: 'project_name' },
              { data: 'income', render: fmtMoney },
              { data: 'expense', render: fmtMoney },
              { data: 'materials', render: fmtMoney },
              { data: 'sub_orders', render: fmtMoney },
              { 
                  data: 'net_profit', 
                  render: function(data) {
                      const color = data >= 0 ? 'text-success' : 'text-danger';
                      return `<span class="fw-bold ${color}">${fmtMoney(data)}</span>`;
                  }
              }
          ];
      } else if (type === 'income') {
          headerHtml += '<th>Date</th><th>Project</th><th>Method</th><th>Ref No</th><th>Amount</th>';
          footerHtml += '<th colspan="4" class="text-end">Total Income:</th><th></th>';
          columns = [
              { data: 'payment_date' },
              { data: 'project_name' },
              { data: 'payment_method' },
              { data: 'reference_no' },
              { data: 'amount', render: fmtMoney }
          ];
      } else if (type === 'expense') {
          headerHtml += '<th>Date</th><th>Project</th><th>Category</th><th>Description</th><th>Amount</th>';
          footerHtml += '<th colspan="4" class="text-end">Total Expense:</th><th></th>';
          columns = [
              { data: 'expense_date' },
              { data: 'project_name' },
              { data: 'category_name' },
              { data: 'description' },
              { data: 'amount', render: fmtMoney }
          ];
      } else if (type === 'salary') {
          headerHtml += '<th>Date</th><th>Employee</th><th>Project</th><th>Period</th><th>Gross</th><th>Advance</th><th>Net Paid</th>';
          footerHtml += '<th colspan="4" class="text-end">Total Salaries:</th><th></th><th></th><th></th>';
          columns = [
              { data: 'payment_date' },
              { data: 'employee_name' },
              { data: 'project_name' },
              { data: 'period_note' },
              { 
                  data: null, 
                  render: function(data, type, row) { 
                      return fmtMoney(row.gross_amount || row.amount); 
                  } 
              },
              { 
                  data: 'advance_deducted', 
                  render: function(data) {
                      return `<span class="text-danger">${fmtMoney(data || 0)}</span>`;
                  } 
              },
              { 
                  data: null, 
                  render: function(data, type, row) { 
                      return `<span class="fw-bold text-success">${fmtMoney(row.net_amount || row.amount)}</span>`;
                  } 
              }
          ];
      }

      headerHtml += '</tr>';
      footerHtml += '</tr>';

      $("#reportsTable").html(`<thead>${headerHtml}</thead><tbody></tbody><tfoot>${footerHtml}</tfoot>`);

      dataTable = $("#reportsTable").DataTable({
          ajax: {
              url: "../../Ajax/php/reports.php",
              type: "GET",
              data: {
                  report: type,
                  project_id: projectId,
                  start_date: startDate,
                  end_date: endDate
              },
              dataSrc: "data",
          },
          columns: columns,
          dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
          footerCallback: function (row, data, start, end, display) {
              let api = this.api();
              
              if (type === 'pnl') {
                  for (let i = 1; i <= 5; i++) {
                      let colData = api.column(i, { page: 'current' }).data();
                      let total = colData.reduce((a, b) => parseFloat(a) + parseFloat(b), 0);
                      
                      let color = '';
                      if (i === 5) {
                          color = total >= 0 ? 'text-success' : 'text-danger';
                      }
                      $(api.column(i).footer()).html(`<span class="fw-bold ${color}">${fmtMoney(total)}</span>`);
                  }
              } else if (type === 'salary') {
                  let grossTotal = api.column(4, { page: 'current' }).data().reduce((a, b) => parseFloat(a) + parseFloat(b.gross_amount || b.amount || 0), 0);
                  let advTotal = api.column(5, { page: 'current' }).data().reduce((a, b) => parseFloat(a) + parseFloat(b || 0), 0);
                  let netTotal = api.column(6, { page: 'current' }).data().reduce((a, b) => parseFloat(a) + parseFloat(b.net_amount || b.amount || 0), 0);
                  
                  $(api.column(4).footer()).html(`<span class="fw-bold">${fmtMoney(grossTotal)}</span>`);
                  $(api.column(5).footer()).html(`<span class="fw-bold text-danger">${fmtMoney(advTotal)}</span>`);
                  $(api.column(6).footer()).html(`<span class="fw-bold text-success">${fmtMoney(netTotal)}</span>`);
              } else {
                  let total = api.column(4, { page: 'current' }).data().reduce((a, b) => parseFloat(a) + parseFloat(b), 0);
                  $(api.column(4).footer()).html(`<span class="fw-bold">Rs. ${parseFloat(total).toFixed(2)}</span>`);
              }
          }
      });
  }

  $("#generateReportBtn").on("click", function() {
      loadReport();
  });

  // Load default report on load
  loadReport();

  function fmtMoney(data) {
      if (!data) return 'Rs. 0.00';
      return `Rs. ${parseFloat(data).toFixed(2)}`;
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
