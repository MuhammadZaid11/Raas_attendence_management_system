/* ============================================================================
   UTILITY & HELPER JAVASCRIPT
   ============================================================================ */

// Theme Management
class ThemeManager {
  constructor() {
    this.html = document.documentElement;
    this.theme = localStorage.getItem('theme') || 'light';
    this.init();
  }

  init() {
    this.html.setAttribute('data-theme', this.theme);
    this.updateIcon();
  }

  toggle() {
    this.theme = this.theme === 'light' ? 'dark' : 'light';
    this.html.setAttribute('data-theme', this.theme);
    localStorage.setItem('theme', this.theme);
    this.updateIcon();
    this.dispatchEvent();
  }

  updateIcon() {
    const icon = document.getElementById('themeToggle')?.querySelector('i');
    if (icon) {
      if (this.theme === 'dark') {
        icon.classList.remove('bi-moon-stars');
        icon.classList.add('bi-sun');
      } else {
        icon.classList.remove('bi-sun');
        icon.classList.add('bi-moon-stars');
      }
    }
  }

  dispatchEvent() {
    document.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: this.theme } }));
  }

  getTheme() {
    return this.theme;
  }
}

// Chart Color Management
class ChartColorManager {
  constructor(theme = 'light') {
    this.theme = theme;
    this.updateColors();
  }

  updateColors() {
    const isDark = this.theme === 'dark';
    this.colors = {
      primary: isDark ? '#818CF8' : '#4F46E5',
      secondary: isDark ? '#CBD5E1' : '#94A3B8',
      success: '#22C55E',
      danger: '#EF4444',
      warning: '#F59E0B',
      text: isDark ? '#F1F5F9' : '#0F172A',
      border: isDark ? '#334155' : '#E2E8F0',
      bg: isDark ? '#1E293B' : '#F8FAFC',
    };
  }

  setTheme(theme) {
    this.theme = theme;
    this.updateColors();
  }

  getChartDefaults() {
    return {
      responsive: true,
      maintainAspectRatio: true,
      plugins: {
        legend: {
          labels: {
            color: this.colors.text,
            font: {
              family: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto',
              size: 12,
              weight: 500,
            },
          },
        },
      },
      scales: {
        y: {
          grid: {
            color: this.colors.border,
            drawBorder: false,
          },
          ticks: {
            color: this.colors.text,
            font: {
              size: 12,
            },
          },
        },
        x: {
          grid: {
            drawBorder: false,
            display: false,
          },
          ticks: {
            color: this.colors.text,
            font: {
              size: 12,
            },
          },
        },
      },
    };
  }
}

// Notification System
class NotificationManager {
  static show(type, message, duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type} slide-in-up`;
    notification.innerHTML = `
      <div class="notification-content">
        <i class="notification-icon bi bi-${this.getIcon(type)}"></i>
        <p>${message}</p>
        <button class="notification-close" onclick="this.parentElement.parentElement.remove()">
          <i class="bi bi-x"></i>
        </button>
      </div>
    `;

    const container = document.getElementById('notificationContainer') || this.createContainer();
    container.appendChild(notification);

    if (duration) {
      setTimeout(() => notification.remove(), duration);
    }

    return notification;
  }

  static createContainer() {
    const container = document.createElement('div');
    container.id = 'notificationContainer';
    container.className = 'notification-container';
    document.body.appendChild(container);
    return container;
  }

  static getIcon(type) {
    const icons = {
      success: 'check-circle-fill',
      error: 'exclamation-circle-fill',
      warning: 'exclamation-triangle-fill',
      info: 'info-circle-fill',
    };
    return icons[type] || icons.info;
  }
}

// Loading Spinner
class Spinner {
  static show(container) {
    const spinner = document.createElement('div');
    spinner.className = 'spinner';
    spinner.innerHTML = `
      <div class="spinner-border"></div>
      <p>Loading...</p>
    `;
    container.appendChild(spinner);
    return spinner;
  }

  static remove(spinner) {
    spinner?.remove();
  }
}

// Data Table Enhancement
class DataTable {
  constructor(tableSelector, options = {}) {
    this.table = document.querySelector(tableSelector);
    this.options = {
      searchable: true,
      sortable: true,
      pageable: true,
      itemsPerPage: options.itemsPerPage || 10,
      ...options,
    };
    this.init();
  }

  init() {
    if (this.options.searchable) this.makeSearchable();
    if (this.options.sortable) this.makeSortable();
    if (this.options.pageable) this.makePagable();
  }

  makeSearchable() {
    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.placeholder = 'Search...';
    searchInput.className = 'table-search';
    this.table.insertAdjacentElement('beforebegin', searchInput);

    searchInput.addEventListener('keyup', (e) => {
      this.filterRows(e.target.value.toLowerCase());
    });
  }

  filterRows(query) {
    const rows = this.table.querySelectorAll('tbody tr');
    rows.forEach((row) => {
      const text = row.textContent.toLowerCase();
      row.style.display = text.includes(query) ? '' : 'none';
    });
  }

  makeSortable() {
    const headers = this.table.querySelectorAll('thead th');
    headers.forEach((header, index) => {
      header.style.cursor = 'pointer';
      header.addEventListener('click', () => this.sortColumn(index));
    });
  }

  sortColumn(index) {
    // Implementation for column sorting
    console.log('Sort column', index);
  }

  makePagable() {
    // Implementation for pagination
    console.log('Paginate table');
  }
}

// Form Validation
class FormValidator {
  static validate(form) {
    let isValid = true;
    const formElements = form.querySelectorAll('[data-validate]');

    formElements.forEach((element) => {
      const rule = element.dataset.validate;
      if (!this.validateElement(element, rule)) {
        isValid = false;
        this.showError(element);
      } else {
        this.clearError(element);
      }
    });

    return isValid;
  }

  static validateElement(element, rule) {
    const value = element.value.trim();

    switch (rule) {
      case 'required':
        return value !== '';
      case 'email':
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
      case 'password':
        return value.length >= 6;
      case 'phone':
        return /^\d{10,}$/.test(value.replace(/\D/g, ''));
      default:
        return true;
    }
  }

  static showError(element) {
    element.classList.add('form-control-error');
    const error = document.createElement('small');
    error.className = 'form-error-message';
    error.textContent = `${element.placeholder || 'Field'} is invalid`;
    element.insertAdjacentElement('afterend', error);
  }

  static clearError(element) {
    element.classList.remove('form-control-error');
    element.nextElementSibling?.remove();
  }
}

// Export Utilities
class ExportManager {
  static exportToCSV(tableSelector, filename = 'export.csv') {
    const table = document.querySelector(tableSelector);
    const csv = [];
    const rows = table.querySelectorAll('tr');

    rows.forEach((row) => {
      const cols = row.querySelectorAll('td, th');
      const csvRow = [];
      cols.forEach((col) => {
        csvRow.push(`"${col.textContent.trim()}"`);
      });
      csv.push(csvRow.join(','));
    });

    this.downloadFile(csv.join('\n'), filename, 'text/csv');
  }

  static exportToJSON(data, filename = 'export.json') {
    this.downloadFile(JSON.stringify(data, null, 2), filename, 'application/json');
  }

  static downloadFile(content, filename, mimeType) {
    const link = document.createElement('a');
    link.href = `data:${mimeType};charset=utf-8,${encodeURIComponent(content)}`;
    link.download = filename;
    link.click();
  }
}

// Initialize on document ready
document.addEventListener('DOMContentLoaded', () => {
  // Initialize theme manager
  window.themeManager = new ThemeManager();
  window.chartColorManager = new ChartColorManager(window.themeManager.getTheme());

  // Listen for theme changes
  document.addEventListener('themeChanged', (e) => {
    window.chartColorManager.setTheme(e.detail.theme);
    console.log('Theme changed to:', e.detail.theme);
  });
});
