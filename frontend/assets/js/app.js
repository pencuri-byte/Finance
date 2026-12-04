document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('menuToggle');
  const sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) toggle.addEventListener('click', () => sidebar.classList.toggle('open'));

  const chart = document.getElementById('financeChart');
  if (chart) {
    let rows = [];
    try { rows = JSON.parse(chart.dataset.chart || '[]'); } catch (error) { rows = []; }
    if (rows.length) {
      const max = Math.max(1, ...rows.flatMap(r => [Number(r.pemasukan), Number(r.pengeluaran)]));
      chart.innerHTML = rows.map(row => {
        const income = Math.max(2, Number(row.pemasukan) / max * 150);
        const expense = Math.max(2, Number(row.pengeluaran) / max * 150);
        const month = row.bulan.slice(5);
        return `<div class="chart-group" title="${row.bulan}">
          <div class="bar income" style="height:${income}px"></div>
          <div class="bar expense" style="height:${expense}px"></div>
          <span class="chart-month">${month}</span>
        </div>`;
      }).join('');
    }
  }
});
