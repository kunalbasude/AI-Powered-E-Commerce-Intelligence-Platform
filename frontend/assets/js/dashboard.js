/**
 * Dashboard Application
 * AI-Powered E-Commerce Intelligence Platform
 * Main JS controller for the dashboard and all interactive features.
 */

class DashboardApp {
  constructor() {
    this._charts       = {};
    this._refreshTimer = null;
    this._toast        = null;
    this._chatHistory  = [];
    this._darkMode     = localStorage.getItem('darkMode') === 'true';
    this._currentPage  = this._detectPage();
    this._countersAnimated = false;
  }

  // ─── Bootstrap ─────────────────────────────────────────────────────────────

  async init() {
    this._applyDarkMode();
    this._bindSidebar();
    this._bindTopBar();
    this._bindDarkMode();
    this._initTooltips();
    this._initChatWidget();

    if (!this._requireAuth()) return;

    switch (this._currentPage) {
      case 'dashboard':  await this._initDashboard();   break;
      case 'products':   await this._initProducts();    break;
      case 'orders':     await this._initOrders();      break;
      case 'inventory':  await this._initInventory();   break;
      case 'analytics':  await this._initAnalytics();   break;
      case 'search':     await this._initSearch();      break;
      case 'ai-chat':    await this._initAiChat();      break;
      case 'settings':   await this._initSettings();    break;
    }
  }

  _detectPage() {
    const path = window.location.pathname;
    if (path.includes('products'))  return 'products';
    if (path.includes('orders'))    return 'orders';
    if (path.includes('inventory')) return 'inventory';
    if (path.includes('analytics')) return 'analytics';
    if (path.includes('search'))    return 'search';
    if (path.includes('ai-chat'))   return 'ai-chat';
    if (path.includes('settings'))  return 'settings';
    return 'dashboard';
  }

  // ─── Auth Guard ─────────────────────────────────────────────────────────────

  _requireAuth() {
    if (!window.api.getToken()) {
      window.location.href = '/pages/login.html';
      return false;
    }
    const userJson = localStorage.getItem('user');
    if (userJson) {
      const user = JSON.parse(userJson);
      const nameEl = document.querySelectorAll('.user-name');
      nameEl.forEach(el => el.textContent = user.name || 'User');
    }
    return true;
  }

  // ─── Sidebar ─────────────────────────────────────────────────────────────────

  _bindSidebar() {
    const toggle  = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', () => {
      sidebar.classList.toggle('show');
      if (overlay) overlay.classList.toggle('show');
    });

    if (overlay) {
      overlay.addEventListener('click', () => {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
      });
    }

    // Mark active link
    document.querySelectorAll('.sidebar-link').forEach(link => {
      if (link.getAttribute('href') && window.location.pathname.includes(link.getAttribute('href'))) {
        link.classList.add('active');
      }
    });
  }

  // ─── Top Bar ─────────────────────────────────────────────────────────────────

  _bindTopBar() {
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
      logoutBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        await window.api.logout();
        window.location.href = '/pages/login.html';
      });
    }
  }

  // ─── Dark Mode ───────────────────────────────────────────────────────────────

  _bindDarkMode() {
    const btn = document.getElementById('darkModeToggle');
    if (!btn) return;
    btn.addEventListener('click', () => {
      this._darkMode = !this._darkMode;
      localStorage.setItem('darkMode', this._darkMode);
      this._applyDarkMode();
    });
  }

  _applyDarkMode() {
    document.documentElement.setAttribute('data-bs-theme', this._darkMode ? 'dark' : 'light');
    document.body.classList.toggle('dark-mode', this._darkMode);
  }

  // ─── Bootstrap Tooltips ──────────────────────────────────────────────────────

  _initTooltips() {
    if (typeof bootstrap !== 'undefined') {
      document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        new bootstrap.Tooltip(el);
      });
    }
  }

  // ─── Toast Notifications ─────────────────────────────────────────────────────

  showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer') || this._createToastContainer();
    const id   = `toast-${Date.now()}`;
    const icon = { success: 'check-circle', error: 'x-circle', warning: 'alert-triangle', info: 'info' }[type] || 'info';
    const html = `
      <div id="${id}" class="toast align-items-center text-bg-${type === 'error' ? 'danger' : type} border-0" role="alert" aria-live="assertive" data-bs-autohide="true" data-bs-delay="4000">
        <div class="d-flex">
          <div class="toast-body"><i data-feather="${icon}" class="me-2" style="width:16px;height:16px;"></i>${message}</div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
      </div>`;
    container.insertAdjacentHTML('beforeend', html);
    const el = document.getElementById(id);
    const toast = new bootstrap.Toast(el);
    toast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
    if (typeof feather !== 'undefined') feather.replace();
  }

  _createToastContainer() {
    const div = document.createElement('div');
    div.id = 'toastContainer';
    div.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    div.style.zIndex = 11000;
    document.body.appendChild(div);
    return div;
  }

  // ─── Skeleton Loader ─────────────────────────────────────────────────────────

  showSkeleton(selector) {
    document.querySelectorAll(selector).forEach(el => el.classList.add('skeleton'));
  }

  hideSkeleton(selector) {
    document.querySelectorAll(selector).forEach(el => el.classList.remove('skeleton'));
  }

  // ─── Animated Counters ───────────────────────────────────────────────────────

  animateCounter(el, target, duration = 1200, prefix = '', suffix = '') {
    const start    = 0;
    const step     = (timestamp) => {
      if (!startTime) startTime = timestamp;
      const progress = Math.min((timestamp - startTime) / duration, 1);
      const eased    = 1 - Math.pow(1 - progress, 3); // ease-out cubic
      const value    = Math.floor(eased * target);
      el.textContent = prefix + value.toLocaleString() + suffix;
      if (progress < 1) requestAnimationFrame(step);
      else el.textContent = prefix + target.toLocaleString() + suffix;
    };
    let startTime = null;
    requestAnimationFrame(step);
  }

  animateAllCounters(metrics) {
    document.querySelectorAll('[data-metric]').forEach(el => {
      const key    = el.dataset.metric;
      const prefix = el.dataset.prefix || '';
      const suffix = el.dataset.suffix || '';
      if (metrics[key] !== undefined) {
        this.animateCounter(el, parseFloat(metrics[key]), 1200, prefix, suffix);
      }
    });
  }

  // ─── ════════════════ DASHBOARD PAGE ════════════════ ─────────────────────────

  async _initDashboard() {
    this._showPageSkeletons();
    try {
      const [metricsResp, revenueResp, ordersResp, catResp, invResp] = await Promise.all([
        window.api.getDashboardMetrics(),
        window.api.getRevenueChart('year'),
        window.api.getOrderTrends('week'),
        window.api.getCategoryStats(),
        window.api.getInventoryStats(),
      ]);

      this._renderMetricCards(metricsResp?.data || {});
      this._renderRevenueChart(revenueResp?.data || {});
      this._renderOrderChart(ordersResp?.data || {});
      this._renderCategoryChart(catResp?.data || {});
      this._renderInventoryChart(invResp?.data || {});
      this._renderLowStockAlerts();
      this._renderRecentOrders();

      this._startAutoRefresh();
    } catch (err) {
      this.showToast('Failed to load dashboard data: ' + err.message, 'error');
    } finally {
      this._hidePageSkeletons();
    }
  }

  _showPageSkeletons() {
    document.querySelectorAll('.metric-value, .chart-container').forEach(el => {
      el.dataset.originalContent = el.innerHTML;
      el.classList.add('skeleton-text');
    });
  }

  _hidePageSkeletons() {
    document.querySelectorAll('.skeleton-text').forEach(el => {
      el.classList.remove('skeleton-text');
    });
  }

  _renderMetricCards(data) {
    const map = {
      'totalRevenue'  : { id: 'metricRevenue',   prefix: '₹', decimals: 0 },
      'totalOrders'   : { id: 'metricOrders',    prefix: '',  decimals: 0 },
      'totalProducts' : { id: 'metricProducts',  prefix: '',  decimals: 0 },
      'lowStockCount' : { id: 'metricLowStock',  prefix: '',  decimals: 0 },
    };
    Object.entries(map).forEach(([key, { id, prefix }]) => {
      const el = document.getElementById(id);
      if (el && data[key] !== undefined) {
        this.animateCounter(el, Math.round(data[key]), 1200, prefix);
      }
    });

    // Trend badges
    const trendsMap = {
      'revenueTrend'  : 'revenueTrend',
      'ordersTrend'   : 'ordersTrend',
    };
    Object.entries(trendsMap).forEach(([key, id]) => {
      const el = document.getElementById(id);
      if (el && data[key] !== undefined) {
        const val = parseFloat(data[key]);
        el.textContent = (val >= 0 ? '+' : '') + val.toFixed(1) + '%';
        el.className = `metric-trend ${val >= 0 ? 'positive' : 'negative'}`;
      }
    });
  }

  _renderRevenueChart(data) {
    const ctx = document.getElementById('revenueChart');
    if (!ctx || !window.ChartBuilders) return;
    if (this._charts.revenue) this._charts.revenue.destroy();
    this._charts.revenue = window.ChartBuilders.revenueChart('revenueChart', {
      labels : data.labels || [],
      revenue: data.revenue || [],
    });
  }

  _renderOrderChart(data) {
    const ctx = document.getElementById('orderTrendChart');
    if (!ctx || !window.ChartBuilders) return;
    if (this._charts.orders) this._charts.orders.destroy();
    this._charts.orders = window.ChartBuilders.orderTrendChart('orderTrendChart', {
      labels  : data.labels || [],
      orders  : data.orders || [],
      revenue : data.revenue || [],
    });
  }

  _renderCategoryChart(data) {
    const ctx = document.getElementById('categoryChart');
    if (!ctx || !window.ChartBuilders) return;
    if (this._charts.category) this._charts.category.destroy();
    this._charts.category = window.ChartBuilders.categoryChart('categoryChart', {
      labels: data.labels || [],
      values: data.values || [],
    });
  }

  _renderInventoryChart(data) {
    const ctx = document.getElementById('inventoryChart');
    if (!ctx || !window.ChartBuilders) return;
    if (this._charts.inventory) this._charts.inventory.destroy();
    this._charts.inventory = window.ChartBuilders.inventoryChart('inventoryChart', {
      labels  : data.labels || [],
      inStock : data.inStock || [],
      lowStock: data.lowStock || [],
    });
  }

  async _renderLowStockAlerts() {
    const container = document.getElementById('lowStockList');
    if (!container) return;
    try {
      const resp = await window.api.getLowStockAlerts();
      const items = resp?.data?.slice(0, 5) || [];
      if (!items.length) {
        container.innerHTML = '<p class="text-muted text-center small py-3">No low stock alerts 🎉</p>';
        return;
      }
      container.innerHTML = items.map(item => `
        <div class="stock-alert-item d-flex align-items-center justify-content-between py-2 border-bottom">
          <div>
            <p class="mb-0 fw-semibold small">${this._escape(item.product_name)}</p>
            <span class="text-muted" style="font-size:0.75rem;">${this._escape(item.sku || '')}</span>
          </div>
          <span class="badge ${item.quantity === 0 ? 'bg-danger' : 'bg-warning text-dark'}">${item.quantity} left</span>
        </div>`).join('');
    } catch {}
  }

  async _renderRecentOrders() {
    const tbody = document.getElementById('recentOrdersBody');
    if (!tbody) return;
    try {
      const resp   = await window.api.getOrders({ per_page: 6 });
      const orders = resp?.data?.data || [];
      tbody.innerHTML = orders.map(o => `
        <tr>
          <td><span class="fw-semibold">#${o.id}</span></td>
          <td>${this._escape(o.customer_name || '—')}</td>
          <td>₹${parseFloat(o.total_amount).toLocaleString()}</td>
          <td>${this._statusBadge(o.status)}</td>
          <td>${this._formatDate(o.created_at)}</td>
          <td><a href="/pages/orders.html?id=${o.id}" class="btn btn-sm btn-outline-primary">View</a></td>
        </tr>`).join('');
    } catch {}
  }

  _startAutoRefresh(interval = 30000) {
    if (this._refreshTimer) clearInterval(this._refreshTimer);
    this._refreshTimer = setInterval(async () => {
      try {
        const resp = await window.api.getDashboardMetrics();
        this._renderMetricCards(resp?.data || {});
      } catch {}
    }, interval);
  }

  // ─── ════════════════ PRODUCTS PAGE ════════════════ ──────────────────────────

  async _initProducts() {
    await this._loadProducts();
    this._bindProductForm();
    this._bindAiDescriptionBtn();
    this._bindProductSearch();
    this._bindProductFilters();
  }

  async _loadProducts(params = {}) {
    const tbody = document.getElementById('productsTableBody');
    if (!tbody) return;
    tbody.innerHTML = this._tableLoadingRow(7);
    try {
      const resp  = await window.api.getProducts({ per_page: 15, ...params });
      const items = resp?.data?.data || [];
      if (!items.length) {
        tbody.innerHTML = this._emptyTableRow(7, 'No products found');
        return;
      }
      tbody.innerHTML = items.map(p => `
        <tr>
          <td>${p.id}</td>
          <td>
            <div class="d-flex align-items-center gap-2">
              ${p.image_url ? `<img src="${p.image_url}" alt="" width="36" height="36" class="rounded" style="object-fit:cover;">` : '<div class="rounded bg-light d-flex align-items-center justify-content-center" style="width:36px;height:36px;"><i class="bi bi-box"></i></div>'}
              <span class="fw-semibold small">${this._escape(p.name)}</span>
            </div>
          </td>
          <td><span class="badge bg-secondary">${this._escape(p.category?.name || '—')}</span></td>
          <td>₹${parseFloat(p.price).toLocaleString()}</td>
          <td>${p.inventory?.quantity ?? '—'}</td>
          <td>${p.status === 'active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>'}</td>
          <td>
            <button class="btn btn-sm btn-outline-primary me-1" onclick="app.editProduct(${p.id})"><i class="bi bi-pencil"></i></button>
            <button class="btn btn-sm btn-outline-danger" onclick="app.deleteProduct(${p.id}, '${this._escape(p.name)}')"><i class="bi bi-trash"></i></button>
          </td>
        </tr>`).join('');
      this._renderPagination(resp?.data, (page) => this._loadProducts({ ...params, page }));
    } catch (err) {
      tbody.innerHTML = this._emptyTableRow(7, 'Error loading products');
      this.showToast(err.message, 'error');
    }
  }

  _bindProductForm() {
    const form = document.getElementById('productForm');
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const data = Object.fromEntries(new FormData(form).entries());
      const id   = form.dataset.editId;
      try {
        if (id) await window.api.updateProduct(id, data);
        else    await window.api.createProduct(data);
        this.showToast(id ? 'Product updated!' : 'Product created!');
        bootstrap.Modal.getInstance(document.getElementById('productModal'))?.hide();
        this._loadProducts();
      } catch (err) {
        this.showToast(err.message, 'error');
      }
    });
  }

  async editProduct(id) {
    try {
      const resp = await window.api.getProduct(id);
      const p    = resp?.data;
      if (!p) return;
      const form = document.getElementById('productForm');
      if (!form) return;
      form.dataset.editId = id;
      Object.keys(p).forEach(key => {
        const el = form.querySelector(`[name="${key}"]`);
        if (el) el.value = p[key];
      });
      document.getElementById('productModalTitle').textContent = 'Edit Product';
      new bootstrap.Modal(document.getElementById('productModal')).show();
    } catch (err) {
      this.showToast(err.message, 'error');
    }
  }

  async deleteProduct(id, name) {
    if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;
    try {
      await window.api.deleteProduct(id);
      this.showToast('Product deleted.');
      this._loadProducts();
    } catch (err) {
      this.showToast(err.message, 'error');
    }
  }

  _bindAiDescriptionBtn() {
    const btn = document.getElementById('generateDescriptionBtn');
    if (!btn) return;
    btn.addEventListener('click', async () => {
      const nameEl = document.querySelector('[name="name"]');
      const descEl = document.querySelector('[name="description"]');
      if (!nameEl?.value) { this.showToast('Enter a product name first.', 'warning'); return; }
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Generating…';
      try {
        const resp = await window.api.generateAiDescription({
          product_name: nameEl.value,
          category    : document.querySelector('[name="category_id"] option:checked')?.text || '',
          features    : [],
        });
        if (descEl && resp?.data?.description) descEl.value = resp.data.description;
        this.showToast('Description generated!');
      } catch (err) {
        this.showToast(err.message, 'error');
      } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-stars me-1"></i>AI Description';
      }
    });
  }

  _bindProductSearch() {
    const input = document.getElementById('productSearch');
    if (!input) return;
    let timer;
    input.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => this._loadProducts({ search: input.value }), 350);
    });
  }

  _bindProductFilters() {
    const categoryFilter = document.getElementById('categoryFilter');
    if (categoryFilter) {
      categoryFilter.addEventListener('change', () =>
        this._loadProducts({ category_id: categoryFilter.value }));
    }
  }

  // ─── ════════════════ ORDERS PAGE ════════════════ ─────────────────────────

  async _initOrders() {
    await this._loadOrders();
    this._bindOrderFilters();
  }

  async _loadOrders(params = {}) {
    const tbody = document.getElementById('ordersTableBody');
    if (!tbody) return;
    tbody.innerHTML = this._tableLoadingRow(7);
    try {
      const resp   = await window.api.getOrders({ per_page: 20, ...params });
      const orders = resp?.data?.data || [];
      if (!orders.length) { tbody.innerHTML = this._emptyTableRow(7, 'No orders found'); return; }
      tbody.innerHTML = orders.map(o => `
        <tr>
          <td><a href="#" onclick="app.viewOrder(${o.id})">#${o.id}</a></td>
          <td>${this._escape(o.customer_name || '—')}</td>
          <td>${o.items_count ?? 0} item(s)</td>
          <td>₹${parseFloat(o.total_amount).toLocaleString()}</td>
          <td>${this._statusBadge(o.status)}</td>
          <td>${o.payment_status === 'paid' ? '<span class="badge bg-success">Paid</span>' : '<span class="badge bg-warning text-dark">Pending</span>'}</td>
          <td>${this._formatDate(o.created_at)}</td>
        </tr>`).join('');
      this._renderPagination(resp?.data, (page) => this._loadOrders({ ...params, page }));
    } catch (err) {
      this.showToast(err.message, 'error');
    }
  }

  _bindOrderFilters() {
    const statusFilter = document.getElementById('orderStatusFilter');
    if (statusFilter) {
      statusFilter.addEventListener('change', () =>
        this._loadOrders({ status: statusFilter.value }));
    }
  }

  // ─── ════════════════ INVENTORY PAGE ════════════════ ──────────────────────

  async _initInventory() {
    await this._loadInventory();
    this._bindInventoryActions();
  }

  async _loadInventory(params = {}) {
    const tbody = document.getElementById('inventoryTableBody');
    if (!tbody) return;
    tbody.innerHTML = this._tableLoadingRow(6);
    try {
      const resp  = await window.api.getInventory({ per_page: 20, ...params });
      const items = resp?.data?.data || [];
      tbody.innerHTML = items.map(i => `
        <tr class="${i.quantity <= i.low_stock_threshold ? 'table-warning' : ''}">
          <td>${this._escape(i.product?.name || '—')}</td>
          <td>${this._escape(i.product?.sku || '—')}</td>
          <td>${i.quantity}</td>
          <td>${i.low_stock_threshold}</td>
          <td>${i.quantity <= i.low_stock_threshold
            ? '<span class="badge bg-warning text-dark">Low Stock</span>'
            : '<span class="badge bg-success">OK</span>'}</td>
          <td>
            <button class="btn btn-sm btn-outline-primary me-1" onclick="app.updateStock(${i.id}, ${i.quantity})">Update</button>
            <button class="btn btn-sm btn-outline-secondary" onclick="app.predictDemand(${i.product_id}, '${this._escape(i.product?.name || '')}')">Predict</button>
          </td>
        </tr>`).join('');
    } catch (err) {
      this.showToast(err.message, 'error');
    }
  }

  async updateStock(inventoryId, currentQty) {
    const newQty = prompt(`Enter new stock quantity (current: ${currentQty}):`);
    if (newQty === null || isNaN(parseInt(newQty))) return;
    try {
      await window.api.updateStock(inventoryId, { quantity: parseInt(newQty), operation: 'set' });
      this.showToast('Stock updated successfully.');
      this._loadInventory();
    } catch (err) {
      this.showToast(err.message, 'error');
    }
  }

  async predictDemand(productId, productName) {
    const modal = document.getElementById('predictionModal');
    if (modal) {
      document.getElementById('predictionProductName').textContent = productName;
      new bootstrap.Modal(modal).show();
    }
    try {
      const resp   = await window.api.predictDemand(productId, 30);
      const points = resp?.data?.forecast || [];
      if (window.ChartBuilders && points.length) {
        window.ChartBuilders.salesForecastChart('forecastChart', {
          labels    : points.map(p => p.date),
          predicted : points.map(p => p.predicted),
          lower     : points.map(p => p.lower_bound),
          upper     : points.map(p => p.upper_bound),
        });
      }
    } catch (err) {
      this.showToast('Prediction failed: ' + err.message, 'error');
    }
  }

  _bindInventoryActions() {
    const lowStockBtn = document.getElementById('showLowStockBtn');
    if (lowStockBtn) {
      lowStockBtn.addEventListener('click', () => this._loadInventory({ low_stock_only: true }));
    }
  }

  // ─── ════════════════ ANALYTICS PAGE ════════════════ ──────────────────────

  async _initAnalytics() {
    const periodBtns = document.querySelectorAll('[data-period]');
    let currentPeriod = 'year';

    await this._loadAnalytics(currentPeriod);

    periodBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        periodBtns.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        currentPeriod = btn.dataset.period;
        this._loadAnalytics(currentPeriod);
      });
    });

    const exportBtn = document.getElementById('exportReportBtn');
    if (exportBtn) {
      exportBtn.addEventListener('click', () => window.api.exportReport('summary', 'csv'));
    }
  }

  async _loadAnalytics(period) {
    try {
      const [rev, orders, cats, top] = await Promise.all([
        window.api.getRevenueChart(period),
        window.api.getOrderTrends(period),
        window.api.getCategoryStats(),
        window.api.getTopProducts(10),
      ]);
      if (window.ChartBuilders) {
        ['revenue', 'orders', 'category', 'topProducts'].forEach(k => {
          if (this._charts[k]) { this._charts[k].destroy(); delete this._charts[k]; }
        });
        if (rev?.data) this._charts.revenue   = window.ChartBuilders.revenueChart('analyticsRevenueChart', { labels: rev.data.labels, revenue: rev.data.revenue });
        if (orders?.data) this._charts.orders = window.ChartBuilders.orderTrendChart('analyticsOrdersChart', { labels: orders.data.labels, orders: orders.data.orders, revenue: orders.data.revenue });
        if (cats?.data) this._charts.category = window.ChartBuilders.categoryChart('analyticsCategoryChart', { labels: cats.data.labels, values: cats.data.values });
        if (top?.data) this._charts.topProducts = window.ChartBuilders.revenueByCategoryChart('topProductsChart', { labels: top.data.map(p => p.name), values: top.data.map(p => p.revenue) });
      }
    } catch (err) {
      this.showToast('Analytics load failed: ' + err.message, 'error');
    }
  }

  // ─── ════════════════ SEARCH PAGE ════════════════ ─────────────────────────

  async _initSearch() {
    const form    = document.getElementById('searchForm');
    const input   = document.getElementById('searchInput');
    const results = document.getElementById('searchResults');
    if (!form || !input) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const query = input.value.trim();
      if (!query) return;
      results.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';
      try {
        const resp  = await window.api.semanticSearch(query, {}, 12);
        const items = resp?.data?.results || [];
        if (!items.length) {
          results.innerHTML = '<p class="text-muted text-center py-4">No results found. Try a different query.</p>';
          return;
        }
        results.innerHTML = `<div class="row g-3">${items.map(item => `
          <div class="col-md-4">
            <div class="card h-100 shadow-sm hover-lift">
              <div class="card-body">
                <h6 class="fw-semibold">${this._escape(item.product_name)}</h6>
                <p class="text-muted small mb-1">${this._escape(item.category || '—')}</p>
                <p class="small mb-2">${this._escape(item.description?.substring(0, 100) || '')}…</p>
                <div class="d-flex justify-content-between align-items-center">
                  <span class="fw-bold text-primary">₹${parseFloat(item.price).toLocaleString()}</span>
                  <span class="badge bg-light text-dark">${(item.score * 100).toFixed(0)}% match</span>
                </div>
              </div>
            </div>
          </div>`).join('')}</div>`;
      } catch (err) {
        results.innerHTML = `<p class="text-danger text-center py-4">${err.message}</p>`;
      }
    });
  }

  // ─── ════════════════ AI CHAT PAGE ════════════════ ───────────────────────

  async _initAiChat() {
    const form    = document.getElementById('fullChatForm');
    const input   = document.getElementById('fullChatInput');
    const msgs    = document.getElementById('fullChatMessages');
    const history = document.getElementById('chatHistorySidebar');

    if (form && input && msgs) {
      try {
        const resp = await window.api.getChatHistory();
        this._chatHistory = resp?.data?.conversation_history || [];
        if (this._chatHistory.length) {
          this._chatHistory.forEach(m => this._appendMessage(msgs, m.role, m.content, true));
          msgs.scrollTop = msgs.scrollHeight;
        }
        if (history) this._renderChatHistorySidebar(history, resp?.data?.sessions || []);
      } catch {}

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;
        input.value = '';
        this._appendMessage(msgs, 'user', text);
        const typingId = this._appendTypingIndicator(msgs);
        try {
          const resp = await window.api.sendChatMessage(text, this._chatHistory);
          document.getElementById(typingId)?.remove();
          const reply = resp?.data?.reply || 'Sorry, I could not process that.';
          this._appendMessage(msgs, 'assistant', reply);
          this._chatHistory.push({ role: 'user', content: text }, { role: 'assistant', content: reply });
        } catch (err) {
          document.getElementById(typingId)?.remove();
          this._appendMessage(msgs, 'assistant', 'Error: ' + err.message);
        }
      });
    }
  }

  _appendMessage(container, role, content, skipScroll = false) {
    const isUser = role === 'user';
    const html   = `
      <div class="chat-message ${isUser ? 'user-message' : 'bot-message'} animate__fadeIn">
        ${!isUser ? '<div class="bot-avatar"><i class="bi bi-robot"></i></div>' : ''}
        <div class="message-bubble">${this._escape(content)}</div>
        ${isUser ? '<div class="user-avatar"><i class="bi bi-person-fill"></i></div>' : ''}
      </div>`;
    container.insertAdjacentHTML('beforeend', html);
    if (!skipScroll) container.scrollTop = container.scrollHeight;
  }

  _appendTypingIndicator(container) {
    const id   = `typing-${Date.now()}`;
    const html = `<div id="${id}" class="chat-message bot-message">
      <div class="bot-avatar"><i class="bi bi-robot"></i></div>
      <div class="message-bubble typing-bubble"><span></span><span></span><span></span></div>
    </div>`;
    container.insertAdjacentHTML('beforeend', html);
    container.scrollTop = container.scrollHeight;
    return id;
  }

  _renderChatHistorySidebar(container, sessions) {
    if (!sessions.length) {
      container.innerHTML = '<p class="text-muted small text-center p-3">No previous sessions.</p>';
      return;
    }
    container.innerHTML = sessions.map(s => `
      <div class="chat-session-item p-2 border-bottom small text-truncate" style="cursor:pointer;">
        <i class="bi bi-chat-text me-1 text-primary"></i>${this._escape(s.preview || 'Session')}
        <span class="text-muted d-block" style="font-size:0.7rem;">${this._formatDate(s.timestamp)}</span>
      </div>`).join('');
  }

  // ─── ════════════════ SETTINGS PAGE ════════════════ ──────────────────────

  async _initSettings() {
    try {
      const [tenantResp, subResp] = await Promise.all([
        window.api.getTenant(),
        window.api.getCurrentSubscription(),
      ]);
      const tenant = tenantResp?.data;
      const sub    = subResp?.data;
      if (tenant) {
        const form = document.getElementById('tenantForm');
        if (form) {
          Object.keys(tenant).forEach(k => {
            const el = form.querySelector(`[name="${k}"]`);
            if (el) el.value = tenant[k];
          });
        }
      }
      if (sub) {
        const planEl = document.getElementById('currentPlan');
        if (planEl) {
          planEl.textContent = sub.plan || 'Free';
          planEl.className   = `badge fs-6 bg-${sub.plan === 'enterprise' ? 'dark' : sub.plan === 'professional' ? 'primary' : 'secondary'}`;
        }
      }
    } catch {}

    const tenantForm = document.getElementById('tenantForm');
    if (tenantForm) {
      tenantForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = Object.fromEntries(new FormData(tenantForm).entries());
        try {
          await window.api.updateTenant(data);
          this.showToast('Settings saved!');
        } catch (err) {
          this.showToast(err.message, 'error');
        }
      });
    }
  }

  // ─── ════════════════ CHAT WIDGET ════════════════ ────────────────────────

  _initChatWidget() {
    const fab     = document.getElementById('chatFab');
    const widget  = document.getElementById('chatWidget');
    const close   = document.getElementById('chatClose');
    const form    = document.getElementById('chatWidgetForm');
    const input   = document.getElementById('chatWidgetInput');
    const msgs    = document.getElementById('chatWidgetMessages');

    if (!fab || !widget) return;

    fab.addEventListener('click', () => {
      widget.classList.toggle('show');
      if (widget.classList.contains('show') && msgs?.children.length === 0) {
        this._appendMessage(msgs, 'assistant', 'Hello! I\'m your AI assistant. Ask me anything about your store, products, or orders.');
      }
    });

    if (close) close.addEventListener('click', () => widget.classList.remove('show'));

    if (form && input && msgs) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;
        input.value = '';
        this._appendMessage(msgs, 'user', text);
        const tid = this._appendTypingIndicator(msgs);
        try {
          const resp = await window.api.sendChatMessage(text, []);
          document.getElementById(tid)?.remove();
          this._appendMessage(msgs, 'assistant', resp?.data?.reply || 'Sorry, I could not process that.');
        } catch (err) {
          document.getElementById(tid)?.remove();
          this._appendMessage(msgs, 'assistant', 'Error: ' + err.message);
        }
      });
    }

    // Suggested queries
    document.querySelectorAll('.suggested-query').forEach(btn => {
      btn.addEventListener('click', () => {
        if (input) {
          input.value = btn.textContent.trim();
          form?.dispatchEvent(new Event('submit'));
        }
      });
    });
  }

  // ─── ════════════════ PAGINATION ════════════════ ─────────────────────────

  _renderPagination(meta, onPage) {
    const container = document.getElementById('paginationContainer');
    if (!container || !meta?.last_page || meta.last_page <= 1) {
      if (container) container.innerHTML = '';
      return;
    }
    const current = meta.current_page;
    const last    = meta.last_page;
    const pages   = [];

    pages.push(`<li class="page-item ${current === 1 ? 'disabled' : ''}">
      <a class="page-link" href="#" data-page="${current - 1}">‹</a></li>`);
    for (let i = Math.max(1, current - 2); i <= Math.min(last, current + 2); i++) {
      pages.push(`<li class="page-item ${i === current ? 'active' : ''}">
        <a class="page-link" href="#" data-page="${i}">${i}</a></li>`);
    }
    pages.push(`<li class="page-item ${current === last ? 'disabled' : ''}">
      <a class="page-link" href="#" data-page="${current + 1}">›</a></li>`);

    container.innerHTML = `<nav><ul class="pagination pagination-sm mb-0">${pages.join('')}</ul></nav>`;
    container.querySelectorAll('[data-page]').forEach(a => {
      a.addEventListener('click', (e) => {
        e.preventDefault();
        const page = parseInt(a.dataset.page);
        if (page >= 1 && page <= last) onPage(page);
      });
    });
  }

  // ─── HELPERS ─────────────────────────────────────────────────────────────────

  _escape(str) {
    return String(str ?? '').replace(/[&<>"']/g, c =>
      ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  _formatDate(iso) {
    if (!iso) return '—';
    return new Intl.DateTimeFormat('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(iso));
  }

  _statusBadge(status) {
    const map = {
      pending   : 'warning text-dark',
      confirmed : 'info',
      processing: 'primary',
      shipped   : 'secondary',
      delivered : 'success',
      cancelled : 'danger',
    };
    return `<span class="badge bg-${map[status] || 'secondary'}">${status}</span>`;
  }

  _tableLoadingRow(cols) {
    return `<tr><td colspan="${cols}" class="text-center py-4">
      <div class="spinner-border text-primary" style="width:2rem;height:2rem;"></div>
    </td></tr>`;
  }

  _emptyTableRow(cols, msg = 'No data') {
    return `<tr><td colspan="${cols}" class="text-center text-muted py-4">${msg}</td></tr>`;
  }
}

// ─── Boot ─────────────────────────────────────────────────────────────────────
const app = new DashboardApp();
window.app = app;
document.addEventListener('DOMContentLoaded', () => app.init());
