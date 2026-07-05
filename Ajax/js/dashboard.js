// Dashboard JS - Financial Reporting updates
$(document).ready(function () {
    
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
                        label: 'Income',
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
                        label: 'Expenses',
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
                labels: ['General Expenses', 'Material Purchases', 'Salaries'],
                datasets: [{
                    data: [breakdown.general, breakdown.materials, breakdown.salaries],
                    backgroundColor: ['#64748b', '#0ea5e9', '#f59e0b'],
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
