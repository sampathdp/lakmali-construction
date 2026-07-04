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
