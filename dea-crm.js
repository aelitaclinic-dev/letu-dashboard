/* DE CRM. Public #dea shows an empty demo until the closed dashboard is opened after login on maat. */
(function () {
  'use strict';
  const STAGES = [
    ['01_new', '01 Новый диалог'],
    ['02_consulting', '02 Консультация'],
    ['03_interested', '03 Интерес'],
    ['04_contact_requested', '04 Запрос контакта'],
    ['05_contact_received', '05 Контакт получен'],
    ['06_qualified', '06 Квалифицирован'],
    ['07_manager', '07 У менеджера'],
    ['08_proposal', '08 Предложение'],
    ['09_negotiation', '09 Переговоры'],
    ['10_won', '10 Сделка'],
    ['needs_manual_review', 'Нужна ручная проверка'],
    ['refused_contact', 'Отказ от контакта'],
    ['lost', 'Закрыт без сделки'],
    ['nurture', 'Отложенный интерес'],
    ['spam', 'Спам']
  ];
  const esc = v => String(v == null ? '' : v).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
  const state = {customers: [], logs: [], tasks: [], analytics: null, openId: '', error: '', demo: true, api: '', nonce: ''};

  function apiBase() {
    const dash = window.MAAT_DASH;
    if (!dash) return '';
    if (dash.deaCrm) return String(dash.deaCrm).replace(/\/$/, '');
    if (dash.rest_url) return String(dash.rest_url).replace(/\/$/, '') + '/maat/v1/dea-crm';
    if (dash.leads) return String(dash.leads).replace(/wholesale-leads\/?$/, 'dea-crm');
    return '';
  }

  function request(path) {
    const base = state.api;
    if (!base) return null;
    if (window.MAAT_DASH && window.MAAT_DASH.request) {
      const result = window.MAAT_DASH.request('GET', base + path);
      if (!result || result.status >= 400) throw new Error('Не удалось загрузить данные CRM.');
      return result.data;
    }
    return null;
  }

  function load() {
    if (state.demo || !state.api) {
      state.customers = [];
      state.logs = [];
      state.tasks = [];
      state.analytics = {customers: 0, sessions: 0, tasks_open: 0, logs: 0, needs_manual_review: 0, by_stage: {}, by_temperature: {hot: 0, warm: 0, cold: 0}};
      return;
    }
    const list = request('/customers') || {};
    const logs = request('/logs') || {};
    const tasks = request('/tasks') || {};
    state.analytics = request('/analytics') || {};
    state.customers = Array.isArray(list.customers) ? list.customers : [];
    state.logs = Array.isArray(logs.logs) ? logs.logs : [];
    state.tasks = Array.isArray(tasks.tasks) ? tasks.tasks : [];
  }

  function moveStage(id, stage) {
    if (state.demo || !state.api || !window.MAAT_DASH || !window.MAAT_DASH.request) return;
    const result = window.MAAT_DASH.request('POST', state.api + '/customers/' + encodeURIComponent(id) + '/stage', {stage: stage});
    if (!result || result.status >= 400) {
      state.error = 'Стадию сохранить не удалось.';
      return;
    }
    load();
  }

  function analyticsHtml() {
    const a = state.analytics || {};
    const temp = a.by_temperature || {};
    const items = [
      ['Клиенты', a.customers || 0],
      ['Сессии', a.sessions || 0],
      ['Открытые задачи', a.tasks_open || 0],
      ['Записи журнала', a.logs || 0],
      ['Ручная проверка', a.needs_manual_review || 0],
      ['Горячие', temp.hot || 0],
      ['Тёплые', temp.warm || 0],
      ['Холодные', temp.cold || 0]
    ];
    return '<div class="dea-analytics">' + items.map(item => '<article><span>' + esc(item[0]) + '</span><strong>' + esc(item[1]) + '</strong></article>').join('') + '</div>';
  }

  function kanbanHtml() {
    return '<div class="dea-kanban">' + STAGES.map(stage => {
      const cards = state.customers.filter(card => card.stage === stage[0]);
      return '<section class="dea-col"><h3>' + esc(stage[1]) + ' <b>' + cards.length + '</b></h3>' + cards.map(card => {
        return '<button type="button" class="dea-card" data-open="' + esc(card.id) + '"><strong>' + esc([card.surname, card.name].filter(Boolean).join(' ') || card.id) + '</strong><span>' + esc(card.temperature || '') + ' · ' + esc(card.kind || '') + '</span></button>';
      }).join('') + '</section>';
    }).join('') + '</div>';
  }

  function listHtml() {
    if (!state.customers.length) {
      return '<p class="dea-empty">' + (state.demo ? 'Список пуст. Рабочие карточки Деи открываются после входа на maat.' : 'Карточек пока нет.') + '</p>';
    }
    return '<table class="dea-table"><thead><tr><th>Клиент</th><th>Стадия</th><th>Оценка</th><th>Сайт</th></tr></thead><tbody>' + state.customers.map(card => {
      return '<tr data-open="' + esc(card.id) + '"><td>' + esc([card.surname, card.name].filter(Boolean).join(' ')) + (card.is_test ? ' · ТЕСТ CRM' : '') + '</td><td>' + esc(card.stage || '') + '</td><td>' + esc(card.temperature || '') + ' ' + esc(card.score || 0) + '</td><td>' + esc(card.site || '') + '</td></tr>';
    }).join('') + '</tbody></table>';
  }

  function logsHtml() {
    if (!state.logs.length) return '<p class="dea-empty">Записей журнала нет.</p>';
    return '<table class="dea-table dea-logs"><thead><tr><th>Время</th><th>Функция</th><th>Результат</th></tr></thead><tbody>' + state.logs.slice().reverse().map(row => {
      return '<tr><td>' + esc(row.at || '') + '</td><td>' + esc(row.function || '') + '</td><td>' + esc(row.ok ? 'успех' : 'ошибка') + '</td></tr>';
    }).join('') + '</tbody></table>';
  }

  function drawerHtml() {
    const card = state.customers.find(item => item.id === state.openId);
    if (!card) return '';
    const options = STAGES.map(stage => '<option value="' + esc(stage[0]) + '"' + (card.stage === stage[0] ? ' selected' : '') + '>' + esc(stage[1]) + '</option>').join('');
    return '<aside class="dea-drawer" role="dialog" aria-label="Карточка клиента"><button type="button" class="dea-close" data-close="1">Закрыть</button><h3>' + esc([card.surname, card.name].filter(Boolean).join(' ')) + '</h3><p>' + esc(card.phone || '') + ' · ' + esc(card.email || '') + '</p><p>Стадия: ' + esc(card.stage || '') + '</p><p>Оценка: ' + esc(card.temperature || '') + ' · ' + esc(card.score || 0) + '</p><p>' + esc(card.summary || 'Краткого содержания пока нет.') + '</p><label>Сменить стадию <select data-stage="' + esc(card.id) + '">' + options + '</select></label></aside>';
  }

  function render(root) {
    root.innerHTML = '<section class="dea-page" id="dea-root"><header class="dea-head"><p>Дея</p><h2>DE — ДЕЯ</h2><p>' + (state.demo ? 'Демонстрационный раздел без рабочих карточек. Войдите на maat, чтобы увидеть CRM.' : 'Карточки консультанта Деи из собственной CRM.') + '</p></header>'
      + (state.error ? '<p class="dea-error">' + esc(state.error) + '</p>' : '')
      + analyticsHtml()
      + '<h3>Воронка</h3>' + kanbanHtml()
      + '<h3>Клиенты</h3>' + listHtml()
      + '<h3>Журнал функций</h3>' + logsHtml()
      + drawerHtml()
      + '</section>';
    root.querySelectorAll('[data-open]').forEach(node => {
      node.addEventListener('click', () => {
        state.openId = node.getAttribute('data-open');
        render(root);
      });
    });
    const close = root.querySelector('[data-close]');
    if (close) close.addEventListener('click', () => { state.openId = ''; render(root); });
    const select = root.querySelector('[data-stage]');
    if (select) select.addEventListener('change', () => {
      moveStage(select.getAttribute('data-stage'), select.value);
      render(root);
    });
  }

  function mount(screen, options) {
    options = options || {};
    state.demo = options.demo !== false;
    state.api = options.api || '';
    state.nonce = options.nonce || '';
    state.error = '';
    state.openId = '';
    try {
      load();
    } catch (error) {
      state.error = error && error.message ? error.message : 'Данные CRM не загрузились.';
      state.customers = [];
      state.logs = [];
      state.analytics = {customers: 0, sessions: 0, tasks_open: 0, logs: 0, needs_manual_review: 0, by_temperature: {hot: 0, warm: 0, cold: 0}};
    }
    render(screen);
  }

  window.DeaCrm = {mount: mount, apiBase: apiBase};
})();
