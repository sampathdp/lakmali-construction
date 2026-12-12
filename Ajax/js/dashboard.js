// Dashboard JS - Financial Reporting updates
$(document).ready(function () {
    function syncDashboardLayout() {
        const sidebar = document.querySelector('.sidebar');
        if (!sidebar) return;
        const box = sidebar.getBoundingClientRect();
        const hidden = box.right <= 0 || getComputedStyle(sidebar).display === 'none';
        document.body.classList.toggle('dashboard-sidebar-hidden', hidden);
    }

    syncDashboardLayout();
    window.addEventListener('resize', syncDashboardLayout);
    
    function loadStats() {
        $.get("../../Ajax/php/dashboard.php", { action: "get_stats" }, function (response) {
            if (response.status === "success" && response.data) {
                const data = response.data;
                
                // Top KPIs
                $("#kpi-active-projects").text(data.active_projects);
                $("#kpi-total-income").text(fmtMoney(data.income_this_month));
                $("#kpi-total-expenses").text(fmtMoney(data.expenses_this_month));
                
                // Overall P&L
                const netProfit = data.global_net_profit;
                $("#kpi-net-profit").text(fmtMoney(Math.abs(netProfit)));
                
                let pnlCard = $("#kpi-profit-card");
                let pnlIcon = $("#kpi-profit-icon");
                pnlCard.removeClass('border-success border-danger');
                pnlIcon.removeClass('bg-success bg-danger text-success text-danger text-dark bg-light text-white');
                
                if (netProfit >= 0) {
                    pnlCard.addClass('border-success');
                    pnlIcon.addClass('bg-success text-white');
                    $("#kpi-net-profit").removeClass('text-danger').addClass('text-success');
                } else {
                    pnlCard.addClass('border-danger');
                    pnlIcon.addClass('bg-danger text-white');
                    $("#kpi-net-profit").removeClass('text-success').addClass('text-danger');
                    $("#kpi-net-profit").prepend('- ');
                }

                const cards = [
                    ['Project value',data.total_project_value],['Recognized costs',data.recognized_costs],['Payments received',data.realized_payments],['Client receivables',data.outstanding_receivables],
                    ['Supplier outstanding',data.supplier_outstanding],['Subcontractor outstanding',data.subcontractor_outstanding],['Labour cost',data.labour_expenses],['Retention held',data.retention_held],
                    ['Retention eligible',data.retention_eligible],['Incoming cheques pending',data.pending_incoming_cheques],['Outgoing cheques pending',data.pending_outgoing_cheques]
                ];
                const summary = $('#financeSummaryCards').empty();
                cards.forEach(([label,value]) => { const col=$('<div class="col-md-3"></div>'),card=$('<div class="card h-100 border-0 shadow-sm"><div class="card-body"></div></div>');card.find('.card-body').append($('<small class="text-muted"></small>').text(label),$('<div class="fw-bold fs-5"></div>').text(fmtMoney(value)));summary.append(col.append(card)); });
                const alerts = $('#financeAlerts').empty(), a=data.alerts;
                [['Overdue retention claims',a.overdue_retention],['Pending incoming cheques',a.pending_incoming],['Upcoming outgoing cheques',a.upcoming_outgoing],['Bounced outgoing cheques',a.bounced_outgoing],['Bounced incoming cheques',a.bounced_incoming],['Supplier balances older than 30 days',a.supplier_pending_over_30_days]].forEach(([label,value])=>{if(Number(value)>0)alerts.append($('<div class="mb-1"></div>').text(`${label}: ${fmtMoney(value)}`));});
                (a.budget_exceeded||[]).forEach(p=>alerts.append($('<div class="mb-1"></div>').text(`${p.name} exceeded budget (${p.budget_utilization}%).`)));
                if(!alerts.children().length)alerts.text('No financial alerts.');
                renderAdditionalCharts(data);

                // Alert Card
                $("#alert-pending-payables").text(fmtMoney(data.pending_payables));

                // Ongoing Projects Table
                let tbody = $("#ongoing-projects-tbody");
                tbody.empty();
                if (data.ongoing_projects && data.ongoing_projects.length > 0) {
                    data.ongoing_projects.forEach(function(proj) {
                        let pnlColor = proj.net_profit >= 0 ? 'text-success' : 'text-danger';
                        let pnlSign = proj.net_profit >= 0 ? '' : '- ';
                        
                        let tr = `
                            <tr>
                                <td>
                                    <a href="../Project/view.php?id=${proj.id}" class="text-decoration-none fw-bold text-dark">
                                        ${escHtml(proj.name)}
                                    </a>
                                </td>
                                <td>${fmtMoney(proj.budget)}</td>
                                <td class="text-danger">${fmtMoney(proj.spent)}</td>
                                <td class="text-success">${fmtMoney(proj.income)}</td>
                                <td class="fw-bold ${pnlColor}">${pnlSign}${fmtMoney(Math.abs(proj.net_profit))}</td>
                            </tr>
                        `;
                        tbody.append(tr);
                    });
                } else {
                    tbody.append('<tr><td colspan="5" class="text-center text-muted">No ongoing projects found.</td></tr>');
                }

                // Render Charts
                renderExpensePieChart(data.global_expenses_breakdown);
                renderProjectsBarChart(data.ongoing_projects);
                renderTrendLineChart(data.trend);
            }
        });
    }

    let expensePieChartInstance = null;
    let projectsBarChartInstance = null;
    let trendLineChartInstance = null;
    const extraCharts={};
    function renderAdditionalCharts(data){
      const draw=(id,type,labels,values,colors)=>{const ctx=document.getElementById(id);if(!ctx)return;if(extraCharts[id])extraCharts[id].destroy();extraCharts[id]=new Chart(ctx,{type,data:{labels,datasets:[{data:values,backgroundColor:colors}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}}}})};
      draw('labourMonthlyChart','bar',data.trend.map(x=>x.month),data.trend.map(x=>x.labour),'#f59e0b');
      draw('projectProfitChart','bar',data.projects.map(x=>x.name),data.projects.map(x=>x.gross_profit),data.projects.map(x=>x.gross_profit>=0?'#10b981':'#ef4444'));
      draw('retentionOverviewChart','doughnut',['Received','Remaining'],[data.retention.received,data.retention.remaining],['#10b981','#f59e0b']);
      draw('chequeSummaryChart','bar',['Incoming pending','Outgoing pending'],[data.pending_incoming_cheques,data.pending_outgoing_cheques],['#0ea5e9','#ef4444']);
    }

    function renderTrendLineChart(trendData) {
        const ctx = document.getElementById('trendLineChart');
        if (!ctx) return;
        
        if (trendLineChartInstance) {
            trendLineChartInstance.destroy();
        }
        
        if (!trendData || trendData.length === 0) return;

        const labels = trendData.map(t => t.month);
        const incomeData = trendData.map(t => t.income);
        const expenseData = trendData.map(t => t.expense);

        trendLineChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Receipts',
                        data: incomeData,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        borderWidth: 3,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#10b981',
                        pointRadius: 4,
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Recognized costs',
                        data: expenseData,
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        borderWidth: 3,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#ef4444',
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                if (value >= 100000) return (value / 100000).toFixed(1) + 'L';
                                if (value >= 1000) return (value / 1000).toFixed(1) + 'k';
                                return value;
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top'
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += fmtMoney(context.parsed.y);
                                }
                                return label;
                            }
                        }
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });
    }

    function renderExpensePieChart(breakdown) {
        const ctx = document.getElementById('expensePieChart');
        if (!ctx) return;
        
        if (expensePieChartInstance) {
            expensePieChartInstance.destroy();
        }

        expensePieChartInstance = new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ['General Expenses', 'Material Purchases', 'Labour', 'Subcontractors'],
                datasets: [{
                    data: [breakdown.general, breakdown.materials, breakdown.salaries, breakdown.subcontractors],
                    backgroundColor: ['#64748b', '#0ea5e9', '#f59e0b', '#8b5cf6'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed !== null) {
                                    label += fmtMoney(context.parsed);
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }

    function renderProjectsBarChart(projects) {
        const ctx = document.getElementById('projectsBarChart');
        if (!ctx) return;
        
        if (projectsBarChartInstance) {
            projectsBarChartInstance.destroy();
        }

        const labels = projects.map(p => p.name);
        const budgets = projects.map(p => p.budget);
        const spents = projects.map(p => p.spent);

        projectsBarChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Budget',
                        data: budgets,
                        backgroundColor: '#10b981',
                        borderRadius: 4
                    },
                    {
                        label: 'Spent',
                        data: spents,
                        backgroundColor: '#ef4444',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                if (value >= 100000) return (value / 100000).toFixed(1) + 'L';
                                if (value >= 1000) return (value / 1000).toFixed(1) + 'k';
                                return value;
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += fmtMoney(context.parsed.y);
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }

    loadStats();

    function fmtMoney(amount) {
        if (!amount) return 'Rs. 0.00';
        return `Rs. ${parseFloat(amount).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    }

    function escHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function (s) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[s];
        });
    }
});
