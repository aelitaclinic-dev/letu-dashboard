/* DE CRM. Public #dea shows an empty demo until the closed dashboard is opened after login on maat. */
(function () {
  'use strict';
  const STAGES = [
    ['01_new', '01 Новый диалог'],
    ['02_need', '02 Потребность выявлена'],
    ['03_interested', '03 Клиент заинтересован'],
    ['04_contact_received', '04 Контакт получен'],
    ['05_qualified', '05 Клиент квалифицирован'],
    ['06_offer', '06 Предложение или подборка'],
    ['07_awaiting', '07 Ожидается решение'],
    ['08_ordered', '08 Заказ оформлен'],
    ['09_purchased', '09 Покупка совершена'],
    ['10_repeat', '10 Повторная продажа'],
    ['contact_missing', 'Контакт не получен'],
    ['nurture', 'Отложенный спрос'],
    ['refused_contact', 'Отказ клиента'],
    ['manager_help', 'Требуется помощь менеджера'],
    ['needs_manual_review', 'Нужна ручная проверка']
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
      ['Уникальные диалоги', a.dialogs || a.sessions || 0],
      ['Заинтересованные', a.interested || 0],
      ['Контакты', a.contacts || a.customers || 0],
      ['Диалог → контакт', a.dialog_to_contact || 0],
      ['Оптовые заявки', a.wholesale_leads || 0],
      ['Розничные заявки', a.retail_leads || 0],
      ['Дистрибуция', a.distribution || 0],
      ['Горячие', a.hot || temp.hot || 0],
      ['Заказы', a.orders || 0],
      ['Покупки', a.purchases || 0],
      ['Контакт → покупка', a.contact_to_purchase || 0],
      ['Без контакта', a.without_contact || 0]
    ];
    return '<div class="dea-analytics">' + items.map(item => '<article><span>' + esc(item[0]) + '</span><strong>' + esc(item[1]) + '</strong></article>').join('') + '</div>';
  }

  function kanbanHtml() {
    return '<div class="dea-kanban">' + STAGES.map(stage => {
      const cards = visibleCustomers().filter(card => card.stage === stage[0]);
      return '<section class="dea-col"><h3>' + esc(stage[1]) + ' <b>' + cards.length + '</b></h3>' + cards.map(card => {
        return '<button type="button" class="dea-card" data-open="' + esc(card.id) + '"><strong>' + esc([card.surname, card.name].filter(Boolean).join(' ') || card.id) + '</strong><span>' + esc(card.temperature || '') + ' · ' + esc(card.kind || '') + '</span></button>';
      }).join('') + '</section>';
    }).join('') + '</div>';
  }

  function visibleCustomers() {
    const f = state.filters || {};
    return state.customers.filter(card => {
      if (f.site && String(card.site || card.source || '') !== f.site) return false;
      if (f.stage && card.stage !== f.stage) return false;
      if (f.priority && String(card.priority || card.temperature || '') !== f.priority) return false;
      if (f.brand && String(card.brand || '').toLowerCase().indexOf(f.brand.toLowerCase()) < 0) return false;
      if (f.kind && String(card.client_type || card.kind || '').toLowerCase().indexOf(f.kind.toLowerCase()) < 0) return false;
      return true;
    });
  }

  function filtersHtml() {
    const f = state.filters || {};
    return '<div class="dea-filters"><input data-filter="brand" placeholder="Бренд" value="' + esc(f.brand || '') + '"><input data-filter="site" placeholder="Сайт" value="' + esc(f.site || '') + '"><input data-filter="kind" placeholder="Категория" value="' + esc(f.kind || '') + '"><select data-filter="stage"><option value="">Стадия</option>' + STAGES.map(stage => '<option value="' + esc(stage[0]) + '"' + (f.stage === stage[0] ? ' selected' : '') + '>' + esc(stage[1]) + '</option>').join('') + '</select><select data-filter="priority"><option value="">Приоритет</option><option value="hot"' + (f.priority === 'hot' ? ' selected' : '') + '>горячий</option><option value="warm"' + (f.priority === 'warm' ? ' selected' : '') + '>тёплый</option><option value="cold"' + (f.priority === 'cold' ? ' selected' : '') + '>холодный</option></select></div>';
  }

  function listHtml() {
    const rows = visibleCustomers();
    if (!rows.length) {
      return '<p class="dea-empty">' + (state.demo ? 'Список пуст. Рабочие карточки Деи открываются после входа на maat.' : 'Карточек пока нет.') + '</p>';
    }
    return '<table class="dea-table"><thead><tr><th>Клиент</th><th>Стадия</th><th>Оценка</th><th>Сайт</th></tr></thead><tbody>' + rows.map(card => {
      return '<tr data-open="' + esc(card.id) + '"><td>' + esc([card.surname, card.name].filter(Boolean).join(' ')) + (card.is_test ? ' · ТЕСТ CRM' : '') + '</td><td>' + esc(card.stage || '') + '</td><td>' + esc(card.temperature || '') + ' ' + esc(card.score || 0) + '</td><td>' + esc(card.site || '') + '</td></tr>';
    }).join('') + '</tbody></table>';
  }

  function logsHtml() {
    if (!state.logs.length) return '<p class="dea-empty">Записей журнала нет.</p>';
    return '<table class="dea-table dea-logs"><thead><tr><th>Время</th><th>Сессия</th><th>Функция</th><th>Причина</th><th>Клиент</th><th>Было</th><th>Стало</th><th>Статус</th><th>Ошибка</th></tr></thead><tbody>' + state.logs.slice().reverse().map(row => {
      return '<tr><td>' + esc(row.at || '') + '</td><td>' + esc(row.session_id || '') + '</td><td>' + esc(row.function || '') + '</td><td>' + esc(row.reason || '') + '</td><td>' + esc(row.customer_id || '') + '</td><td>' + esc(row.from_stage || '') + '</td><td>' + esc(row.to_stage || '') + '</td><td>' + esc(row.status || (row.ok ? 'SUCCESS' : 'ERROR')) + '</td><td>' + esc(row.error || '') + '</td></tr>';
    }).join('') + '</tbody></table>';
  }

  function drawerHtml() {
    const card = state.customers.find(item => item.id === state.openId);
    if (!card) return '';
    const options = STAGES.map(stage => '<option value="' + esc(stage[0]) + '"' + (card.stage === stage[0] ? ' selected' : '') + '>' + esc(stage[1]) + '</option>').join('');
    const history = Array.isArray(card.history) ? card.history.map(item => esc((item.at || '') + ' ' + (item.kind || '') + ' ' + (item.from || '') + ' → ' + (item.to || '') + ' ' + (item.request || ''))).join('<br>') : '';
    return '<aside class="dea-drawer" role="dialog" aria-label="Карточка клиента"><button type="button" class="dea-close" data-close="1">Закрыть</button><h3>' + esc([card.surname, card.name].filter(Boolean).join(' ')) + (card.is_test ? ' · ТЕСТ CRM' : '') + '</h3><p>ID: ' + esc(card.id || '') + ' · сессия ' + esc(card.session_id || '') + '</p><p>' + esc(card.phone || '') + ' · ' + esc(card.email || '') + '</p><p>Город: ' + esc(card.city || '—') + ' · источник: ' + esc(card.source || card.site || '') + '</p><p>Тип: ' + esc(card.client_type || card.classification || card.kind || '') + '</p><p>Стадия: ' + esc(card.stage || '') + '</p><p>Приоритет: ' + esc(card.priority || card.temperature || '') + ' · ' + esc(card.score || 0) + '</p><p>Следующее действие: ' + esc(card.next_action || '—') + '</p><p>Согласие: ' + esc(card.consent ? 'да' : 'нет') + ' · ' + esc(card.consent_at || '') + '</p><p>' + esc(card.summary || 'Краткого содержания пока нет.') + '</p><p>История:<br>' + (history || '—') + '</p><label>Сменить стадию <select data-stage="' + esc(card.id) + '">' + options + '</select></label></aside>';
  }

  function render(root) {
    root.innerHTML = '<section class="dea-page" id="dea-root"><header class="dea-head"><p>Дея</p><h2>DE — ДЕЯ</h2><p>' + (state.demo ? 'Демонстрационный раздел без рабочих карточек. Войдите на maat, чтобы увидеть CRM.' : 'Карточки консультанта Деи из собственной CRM.') + '</p></header>'
      + (state.error ? '<p class="dea-error">' + esc(state.error) + '</p>' : '')
      + analyticsHtml()
      + '<h3>Воронка</h3>' + kanbanHtml()
      + '<h3>Клиенты</h3>' + filtersHtml() + listHtml()
      + '<h3>Задачи менеджера</h3>' + (state.tasks.length ? '<ul class="dea-tasks">' + state.tasks.map(task => '<li>' + esc(task.title || '') + ' · ' + esc(task.customer_id || '') + ' · ' + esc(task.status || '') + '</li>').join('') + '</ul>' : '<p class="dea-empty">Открытых задач нет.</p>')
      + '<h3>Логи Деи</h3>' + logsHtml()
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
    root.querySelectorAll('[data-filter]').forEach(node => {
      node.addEventListener('change', () => {
        state.filters = state.filters || {};
        state.filters[node.getAttribute('data-filter')] = node.value;
        render(root);
      });
    });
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
