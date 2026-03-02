/**
 * API Service Module
 * AI-Powered E-Commerce Intelligence Platform
 * Handles all HTTP requests to the Laravel backend and AI microservice.
 */

class ApiService {
  constructor() {
    this.baseURL    = window.APP_CONFIG?.apiBaseURL    || 'http://localhost:8000/api/v1';
    this.aiBaseURL  = window.APP_CONFIG?.aiBaseURL     || 'http://localhost:8001/api/v1';
    this._token     = localStorage.getItem('auth_token');
    this._refreshing = false;
    this._refreshQueue = [];
  }

  // ─── Token Management ────────────────────────────────────────────────────────

  setToken(token) {
    this._token = token;
    if (token) localStorage.setItem('auth_token', token);
    else localStorage.removeItem('auth_token');
  }

  getToken() { return this._token; }

  clearAuth() {
    this._token = null;
    localStorage.removeItem('auth_token');
    localStorage.removeItem('user');
    localStorage.removeItem('tenant');
  }

  // ─── Core Request Method ─────────────────────────────────────────────────────

  async request(endpoint, options = {}, useAiService = false) {
    const base    = useAiService ? this.aiBaseURL : this.baseURL;
    const url     = `${base}${endpoint}`;
    const headers = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      ...(this._token ? { 'Authorization': `Bearer ${this._token}` } : {}),
      ...options.headers,
    };

    const config = {
      method: options.method || 'GET',
      headers,
      signal: options.signal,
    };

    if (options.body) config.body = JSON.stringify(options.body);

    try {
      let response = await fetch(url, config);

      // Token expired — attempt refresh
      if (response.status === 401 && this._token) {
        const newToken = await this._refreshToken();
        if (newToken) {
          headers['Authorization'] = `Bearer ${newToken}`;
          response = await fetch(url, { ...config, headers });
        } else {
          this.clearAuth();
          window.location.href = '/pages/login.html';
          return;
        }
      }

      if (!response.ok) {
        const error = await response.json().catch(() => ({ message: 'Request failed' }));
        throw new ApiError(error.message || 'Request failed', response.status, error);
      }

      if (response.status === 204) return null;
      return response.json();

    } catch (err) {
      if (err instanceof ApiError) throw err;
      throw new ApiError(err.message || 'Network error', 0, null);
    }
  }

  async get(endpoint, params = {}, useAi = false) {
    const query = Object.keys(params).length ? '?' + new URLSearchParams(params).toString() : '';
    return this.request(`${endpoint}${query}`, { method: 'GET' }, useAi);
  }

  async post(endpoint, body = {}, useAi = false) {
    return this.request(endpoint, { method: 'POST', body }, useAi);
  }

  async put(endpoint, body = {}) {
    return this.request(endpoint, { method: 'PUT', body });
  }

  async patch(endpoint, body = {}) {
    return this.request(endpoint, { method: 'PATCH', body });
  }

  async delete(endpoint) {
    return this.request(endpoint, { method: 'DELETE' });
  }

  // ─── Token Refresh ───────────────────────────────────────────────────────────

  async _refreshToken() {
    if (this._refreshing) {
      return new Promise((resolve) => this._refreshQueue.push(resolve));
    }
    this._refreshing = true;
    try {
      const data = await this.post('/auth/refresh');
      const newToken = data?.data?.token;
      this.setToken(newToken);
      this._refreshQueue.forEach(resolve => resolve(newToken));
      this._refreshQueue = [];
      return newToken;
    } catch {
      this._refreshQueue.forEach(resolve => resolve(null));
      this._refreshQueue = [];
      return null;
    } finally {
      this._refreshing = false;
    }
  }

  // ─── AUTH ────────────────────────────────────────────────────────────────────

  async login(email, password) {
    const data = await this.post('/auth/login', { email, password });
    if (data?.data?.token) {
      this.setToken(data.data.token);
      localStorage.setItem('user', JSON.stringify(data.data.user));
      localStorage.setItem('tenant', JSON.stringify(data.data.tenant));
    }
    return data;
  }

  async register(payload) {
    const data = await this.post('/auth/register', payload);
    if (data?.data?.token) {
      this.setToken(data.data.token);
      localStorage.setItem('user', JSON.stringify(data.data.user));
    }
    return data;
  }

  async logout() {
    try { await this.post('/auth/logout'); } catch {}
    this.clearAuth();
  }

  async me() { return this.get('/auth/me'); }

  // ─── PRODUCTS ────────────────────────────────────────────────────────────────

  getProducts(params = {}) { return this.get('/products', params); }
  getProduct(id)            { return this.get(`/products/${id}`); }

  createProduct(data) { return this.post('/products', data); }
  updateProduct(id, data) { return this.put(`/products/${id}`, data); }
  deleteProduct(id)   { return this.delete(`/products/${id}`); }

  generateAiDescription(data)  { return this.post('/products/ai-description', data); }
  bulkImportProducts(formData) {
    return this.request('/products/bulk-import', {
      method: 'POST',
      body: null,
      headers: {},
    });
  }

  // ─── CATEGORIES ──────────────────────────────────────────────────────────────

  getCategories(params = {}) { return this.get('/categories', params); }
  getCategory(id)             { return this.get(`/categories/${id}`); }
  createCategory(data)        { return this.post('/categories', data); }
  updateCategory(id, data)    { return this.put(`/categories/${id}`, data); }
  deleteCategory(id)          { return this.delete(`/categories/${id}`); }

  // ─── ORDERS ──────────────────────────────────────────────────────────────────

  getOrders(params = {}) { return this.get('/orders', params); }
  getOrder(id)           { return this.get(`/orders/${id}`); }
  createOrder(data)      { return this.post('/orders', data); }

  updateOrderStatus(id, status, notes = '') {
    return this.patch(`/orders/${id}/status`, { status, notes });
  }

  getOrderRevenue(params = {}) { return this.get('/orders/revenue', params); }

  // ─── INVENTORY ───────────────────────────────────────────────────────────────

  getInventory(params = {})    { return this.get('/inventory', params); }
  updateStock(id, data)        { return this.put(`/inventory/${id}`, data); }
  getLowStockAlerts()          { return this.get('/inventory/low-stock'); }
  predictDemand(productId, days = 30) {
    return this.post('/inventory/predict', { product_id: productId, forecast_days: days });
  }

  // ─── ANALYTICS ───────────────────────────────────────────────────────────────

  getDashboardMetrics()             { return this.get('/analytics/dashboard'); }
  getRevenueChart(period = 'year') { return this.get('/analytics/revenue', { period }); }
  getOrderTrends(period = 'week')  { return this.get('/analytics/orders', { period }); }
  getCategoryStats()               { return this.get('/analytics/categories'); }
  getTopProducts(limit = 10)       { return this.get('/analytics/top-products', { limit }); }
  getInventoryStats()              { return this.get('/analytics/inventory'); }
  getKpis(startDate, endDate)      {
    return this.get('/analytics/kpis', { start_date: startDate, end_date: endDate });
  }

  exportReport(type, format = 'csv') {
    const token = this.getToken();
    const url   = `${this.baseURL}/analytics/export?type=${type}&format=${format}&token=${token}`;
    window.open(url, '_blank');
  }

  // ─── SEARCH ──────────────────────────────────────────────────────────────────

  semanticSearch(query, filters = {}, topK = 10) {
    return this.post('/search', { query, filters, top_k: topK });
  }

  getSearchHistory(limit = 20) { return this.get('/search/history', { limit }); }
  indexProducts(products)       { return this.post('/search/index', { products }); }

  // ─── AI CHATBOT ──────────────────────────────────────────────────────────────

  sendChatMessage(message, history = []) {
    return this.post('/ai/chat', { message, conversation_history: history });
  }

  getChatHistory() { return this.get('/ai/chat/history'); }

  // ─── AI DESCRIPTIONS (direct to AI service) ──────────────────────────────────

  generateDescription(payload) {
    return this.post('/ai/generate-description', payload, true);
  }

  // ─── SUBSCRIPTIONS ───────────────────────────────────────────────────────────

  getPlans()                    { return this.get('/subscriptions/plans'); }
  getCurrentSubscription()      { return this.get('/subscriptions/current'); }
  subscribeToPlan(plan, provider) {
    return this.post('/subscriptions/subscribe', { plan, payment_provider: provider });
  }
  cancelSubscription()          { return this.post('/subscriptions/cancel'); }
  getBillingHistory()           { return this.get('/subscriptions/billing'); }

  // ─── TENANT ──────────────────────────────────────────────────────────────────

  getTenant()          { return this.get('/tenant'); }
  updateTenant(data)   { return this.put('/tenant', data); }
  getTenantTeam()      { return this.get('/tenant/team'); }
  inviteUser(data)     { return this.post('/tenant/invite', data); }
  removeUser(userId)   { return this.delete(`/tenant/team/${userId}`); }
}

// ─── Error class ─────────────────────────────────────────────────────────────
class ApiError extends Error {
  constructor(message, status, data) {
    super(message);
    this.name   = 'ApiError';
    this.status = status;
    this.data   = data;
  }
}

// ─── Global singleton ─────────────────────────────────────────────────────────
window.api = new ApiService();
window.ApiError = ApiError;
