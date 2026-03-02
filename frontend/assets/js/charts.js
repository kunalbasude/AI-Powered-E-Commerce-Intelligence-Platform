/**
 * Chart.js Configuration & Chart Builders
 * AI-Powered E-Commerce Intelligence Platform
 */

// ─── Global Chart.js Defaults ─────────────────────────────────────────────────
Chart.defaults.font.family = "'Inter', -apple-system, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = '#6B7280';
Chart.defaults.borderColor = '#E5E7EB';
Chart.defaults.plugins.tooltip.backgroundColor = '#1F2937';
Chart.defaults.plugins.tooltip.titleColor = '#F9FAFB';
Chart.defaults.plugins.tooltip.bodyColor = '#D1D5DB';
Chart.defaults.plugins.tooltip.padding = 12;
Chart.defaults.plugins.tooltip.cornerRadius = 8;
Chart.defaults.plugins.tooltip.borderColor = '#374151';
Chart.defaults.plugins.tooltip.borderWidth = 1;
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.padding = 20;

const CHART_COLORS = {
  primary:   '#4F46E5',
  secondary: '#7C3AED',
  success:   '#10B981',
  warning:   '#F59E0B',
  danger:    '#EF4444',
  info:      '#3B82F6',
  gray:      '#9CA3AF',
  palette: ['#4F46E5','#10B981','#F59E0B','#EF4444','#3B82F6','#7C3AED','#06B6D4','#F97316'],
};

/**
 * Create a canvas gradient fill.
 * @param {CanvasRenderingContext2D} ctx
 * @param {string} color  Hex color
 * @param {number} opacity Max opacity (top)
 */
function createGradient(ctx, color, opacity = 0.25) {
  const gradient = ctx.createLinearGradient(0, 0, 0, 300);
  gradient.addColorStop(0, hexToRgba(color, opacity));
  gradient.addColorStop(1, hexToRgba(color, 0));
  return gradient;
}

function hexToRgba(hex, alpha) {
  const r = parseInt(hex.slice(1, 3), 16);
  const g = parseInt(hex.slice(3, 5), 16);
  const b = parseInt(hex.slice(5, 7), 16);
  return `rgba(${r},${g},${b},${alpha})`;
}

// ─── 1. Revenue Chart (Line with gradient fill) ───────────────────────────────
function revenueChart(canvasId, data = {}) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return null;
  const ctx = canvas.getContext('2d');

  const labels   = data.labels   || ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const current  = data.current  || [42000,55000,48000,70000,62000,88000,95000,72000,110000,98000,120000,135000];
  const previous = data.previous || [35000,42000,38000,55000,50000,70000,78000,60000,88000,82000,100000,115000];

  return new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [
        {
          label: 'This Year',
          data: current,
          borderColor: CHART_COLORS.primary,
          backgroundColor: createGradient(ctx, CHART_COLORS.primary, 0.2),
          fill: true,
          tension: 0.4,
          borderWidth: 2.5,
          pointRadius: 4,
          pointBackgroundColor: CHART_COLORS.primary,
          pointBorderColor: '#fff',
          pointBorderWidth: 2,
          pointHoverRadius: 6,
        },
        {
          label: 'Last Year',
          data: previous,
          borderColor: CHART_COLORS.gray,
          backgroundColor: 'transparent',
          fill: false,
          tension: 0.4,
          borderWidth: 1.5,
          borderDash: [5, 5],
          pointRadius: 0,
          pointHoverRadius: 4,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { position: 'top', align: 'end' },
        tooltip: {
          callbacks: {
            label: (ctx) => ` ₹${ctx.parsed.y.toLocaleString('en-IN')}`,
          },
        },
      },
      scales: {
        x: {
          grid: { display: false },
          border: { display: false },
          ticks: { font: { size: 11 } },
        },
        y: {
          grid: { color: '#F3F4F6' },
          border: { display: false, dash: [4, 4] },
          ticks: {
            callback: (val) => '₹' + (val >= 100000 ? (val/100000).toFixed(1)+'L' : (val/1000)+'K'),
            font: { size: 11 },
          },
        },
      },
    },
  });
}

// ─── 2. Order Trend Chart (Bar chart) ────────────────────────────────────────
function orderTrendChart(canvasId, data = {}) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return null;
  const ctx = canvas.getContext('2d');

  const labels = data.labels || ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
  const orders = data.orders || [24, 38, 29, 45, 52, 68, 41];
  const revenue= data.revenue|| [48000, 72000, 56000, 88000, 97000, 134000, 82000];

  return new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [
        {
          label: 'Orders',
          data: orders,
          backgroundColor: hexToRgba(CHART_COLORS.primary, 0.85),
          borderRadius: 6,
          borderSkipped: false,
          yAxisID: 'y',
        },
        {
          label: 'Revenue (₹)',
          data: revenue,
          type: 'line',
          borderColor: CHART_COLORS.success,
          backgroundColor: 'transparent',
          tension: 0.4,
          borderWidth: 2,
          pointRadius: 4,
          pointBackgroundColor: CHART_COLORS.success,
          yAxisID: 'y1',
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { position: 'top', align: 'end' },
        tooltip: {
          callbacks: {
            label: (ctx) => ctx.dataset.label === 'Revenue (₹)'
              ? ` ₹${ctx.parsed.y.toLocaleString('en-IN')}`
              : ` ${ctx.parsed.y} orders`,
          },
        },
      },
      scales: {
        x: { grid: { display: false }, border: { display: false } },
        y: {
          grid: { color: '#F3F4F6' },
          border: { display: false },
          ticks: { callback: (val) => val + ' orders', font: { size: 11 } },
        },
        y1: {
          position: 'right',
          grid: { display: false },
          border: { display: false },
          ticks: {
            callback: (val) => '₹' + (val/1000).toFixed(0) + 'K',
            font: { size: 11 },
          },
        },
      },
    },
  });
}

// ─── 3. Category Doughnut Chart ───────────────────────────────────────────────
function categoryChart(canvasId, data = {}) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return null;
  const ctx = canvas.getContext('2d');

  const labels = data.labels || ['Electronics', 'Clothing', 'Home & Kitchen', 'Sports', 'Books'];
  const values = data.values || [42, 25, 16, 10, 7];

  return new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data: values,
        backgroundColor: CHART_COLORS.palette,
        borderWidth: 3,
        borderColor: '#ffffff',
        hoverBorderWidth: 0,
        hoverOffset: 6,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '70%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: { padding: 12, font: { size: 11 } },
        },
        tooltip: {
          callbacks: {
            label: (ctx) => ` ${ctx.label}: ${ctx.parsed}%`,
          },
        },
      },
    },
  });
}

// ─── 4. Inventory Status Chart (Horizontal Bar) ───────────────────────────────
function inventoryChart(canvasId, data = {}) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return null;
  const ctx = canvas.getContext('2d');

  const labels = data.labels || ['In Stock','Low Stock','Out of Stock','Reserved'];
  const values = data.values || [180, 24, 8, 35];
  const colors = [CHART_COLORS.success, CHART_COLORS.warning, CHART_COLORS.danger, CHART_COLORS.info];

  return new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        data: values,
        backgroundColor: colors.map(c => hexToRgba(c, 0.85)),
        borderRadius: 6,
        borderSkipped: false,
      }],
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: (ctx) => ` ${ctx.parsed.x} products`,
          },
        },
      },
      scales: {
        x: { grid: { color: '#F3F4F6' }, border: { display: false } },
        y: { grid: { display: false }, border: { display: false } },
      },
    },
  });
}

// ─── 5. Sales Forecast Chart (Line with forecast overlay) ────────────────────
function salesForecastChart(canvasId, data = {}) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return null;
  const ctx = canvas.getContext('2d');

  const allLabels    = data.labels    || [];
  const actualData   = data.actual    || [];
  const forecastData = data.forecast  || [];
  const upperBound   = data.upper     || [];
  const lowerBound   = data.lower     || [];

  return new Chart(ctx, {
    type: 'line',
    data: {
      labels: allLabels,
      datasets: [
        {
          label: 'Actual',
          data: actualData,
          borderColor: CHART_COLORS.primary,
          backgroundColor: 'transparent',
          tension: 0.4,
          borderWidth: 2.5,
          pointRadius: 3,
          pointBackgroundColor: CHART_COLORS.primary,
        },
        {
          label: 'Forecast',
          data: forecastData,
          borderColor: CHART_COLORS.warning,
          backgroundColor: hexToRgba(CHART_COLORS.warning, 0.08),
          fill: '+1',
          tension: 0.4,
          borderWidth: 2,
          borderDash: [6, 3],
          pointRadius: 3,
          pointBackgroundColor: CHART_COLORS.warning,
        },
        {
          label: 'Upper Bound',
          data: upperBound,
          borderColor: 'transparent',
          backgroundColor: hexToRgba(CHART_COLORS.warning, 0.08),
          fill: false,
          pointRadius: 0,
        },
        {
          label: 'Lower Bound',
          data: lowerBound,
          borderColor: 'transparent',
          backgroundColor: hexToRgba(CHART_COLORS.warning, 0.08),
          fill: '-1',
          pointRadius: 0,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: {
          position: 'top',
          labels: {
            filter: (item) => !['Upper Bound','Lower Bound'].includes(item.text),
          },
        },
      },
      scales: {
        x: { grid: { display: false }, border: { display: false } },
        y: {
          grid: { color: '#F3F4F6' },
          border: { display: false },
          ticks: { callback: (val) => val + ' units' },
        },
      },
    },
  });
}

// ─── 6. Customer Growth Chart (Area chart) ───────────────────────────────────
function customerGrowthChart(canvasId, data = {}) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return null;
  const ctx = canvas.getContext('2d');

  const labels       = data.labels       || ['Jan','Feb','Mar','Apr','May','Jun'];
  const newCustomers = data.newCustomers  || [45, 72, 58, 95, 88, 112];
  const returning    = data.returning     || [30, 48, 42, 65, 72, 90];

  return new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [
        {
          label: 'New Customers',
          data: newCustomers,
          borderColor: CHART_COLORS.primary,
          backgroundColor: createGradient(ctx, CHART_COLORS.primary, 0.15),
          fill: true,
          tension: 0.4,
          borderWidth: 2,
          pointRadius: 4,
          pointBackgroundColor: CHART_COLORS.primary,
        },
        {
          label: 'Returning',
          data: returning,
          borderColor: CHART_COLORS.success,
          backgroundColor: createGradient(ctx, CHART_COLORS.success, 0.1),
          fill: true,
          tension: 0.4,
          borderWidth: 2,
          pointRadius: 4,
          pointBackgroundColor: CHART_COLORS.success,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: { legend: { position: 'top', align: 'end' } },
      scales: {
        x: { grid: { display: false }, border: { display: false } },
        y: { grid: { color: '#F3F4F6' }, border: { display: false } },
      },
    },
  });
}

// ─── 7. Revenue By Category (Horizontal Bar) ─────────────────────────────────
function revenueByCategoryChart(canvasId, data = {}) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return null;
  const ctx = canvas.getContext('2d');

  const labels  = data.labels  || ['Electronics','Clothing','Home & Kitchen','Sports','Books'];
  const revenue = data.revenue || [580000, 320000, 215000, 148000, 95000];

  return new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        data: revenue,
        backgroundColor: CHART_COLORS.palette.slice(0, labels.length).map(c => hexToRgba(c, 0.85)),
        borderRadius: 6,
        borderSkipped: false,
      }],
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: (ctx) => ` ₹${ctx.parsed.x.toLocaleString('en-IN')}`,
          },
        },
      },
      scales: {
        x: {
          grid: { color: '#F3F4F6' },
          border: { display: false },
          ticks: { callback: (val) => '₹' + (val/1000).toFixed(0) + 'K' },
        },
        y: { grid: { display: false }, border: { display: false } },
      },
    },
  });
}

// ─── Destroy and recreate a chart ─────────────────────────────────────────────
function destroyChart(chartInstance) {
  if (chartInstance) chartInstance.destroy();
}

// ─── Update chart data dynamically ───────────────────────────────────────────
function updateChartData(chartInstance, labels, datasets) {
  if (!chartInstance) return;
  chartInstance.data.labels = labels;
  datasets.forEach((data, i) => {
    if (chartInstance.data.datasets[i]) {
      chartInstance.data.datasets[i].data = data;
    }
  });
  chartInstance.update('active');
}

// Export
window.ChartBuilders = {
  revenueChart,
  orderTrendChart,
  categoryChart,
  inventoryChart,
  salesForecastChart,
  customerGrowthChart,
  revenueByCategoryChart,
  updateChartData,
  destroyChart,
  CHART_COLORS,
};
