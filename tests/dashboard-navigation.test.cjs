const fs = require('fs');
const vm = require('vm');
const assert = require('assert/strict');

const html = fs.readFileSync('index.html', 'utf8');
assert.match(html, /<a class="brand-home" href="#overview"[^>]*>MAAT Distribution<\/a>/);
assert.match(html.match(/<nav class="market-nav"[\s\S]*?<\/nav>/)[0], /href="#unit"/);

function dashboard(at, hash) {
  const nodes = Object.fromEntries(['screen', 'fresh-visible', 'fresh-more', 'freshness', 'page-context'].map(id => [id, {innerHTML: '', textContent: '', dataset: {}}]));
  const menu = {}, footer = {dataset: {}, textContent: 'Footer'};
  const listeners = {};
  class Clock extends Date { constructor(...args) { super(...(args.length ? args : [at])); } }
  const context = {console, Date: Clock, Intl, URLSearchParams, Event, Set, Map,
    location: {hostname: 'localhost', pathname: '/', hash, search: '?from=2026-11-01&to=2026-11-15&brand='},
    window: {scrollTo() {}, addEventListener(name, fn) { listeners[name] = fn; }},
    document: {getElementById(id) { return nodes[id] || null; }, querySelector(selector) { return selector === 'nav.menu' ? menu : selector === '.foot' ? footer : null; }, querySelectorAll() { return []; }},
    fetch: () => new Promise(() => {})};
  vm.createContext(context);
  vm.runInContext(fs.readFileSync('data.js', 'utf8'), context);
  vm.runInContext(fs.readFileSync('letu-finance.js', 'utf8'), context);
  const data = context.window.DASHBOARD;
  const amounts = JSON.stringify(data.months.map(r => [r.month, r.orderedKop, r.deliveredKop, r.realizationKop, r.payoutKop]));
  vm.runInContext(fs.readFileSync('app.js', 'utf8'), context);
  assert.equal(JSON.stringify(data.months.map(r => [r.month, r.orderedKop, r.deliveredKop, r.realizationKop, r.payoutKop])), amounts);
  return {context, data, nodes, listeners};
}

const november = dashboard('2026-11-16T19:00:00Z', '#overview');
const novemberSales = november.data.months.find(r => r.month === '2026-11');
assert.equal(novemberSales.movementState, 'partial');
assert.equal(novemberSales.analyticsStart, '2026-11-01');
assert.equal(novemberSales.analyticsEnd, '2026-12-06');
assert.equal(novemberSales.orderedQty, 56);
assert.equal(novemberSales.orderedKop, 16077700);
assert.equal(novemberSales.deliveredQty, 35);
assert.equal(novemberSales.deliveredKop, 11541300);
const lineSum = novemberSales.lines.reduce((acc, line) => ({
  orderedQty: acc.orderedQty + line.orderedQty,
  orderedKop: acc.orderedKop + line.orderedKop,
  deliveredQty: acc.deliveredQty + line.deliveredQty,
  deliveredKop: acc.deliveredKop + line.deliveredKop,
}), {orderedQty: 0, orderedKop: 0, deliveredQty: 0, deliveredKop: 0});
assert.deepEqual(lineSum, {orderedQty: 56, orderedKop: 16077700, deliveredQty: 35, deliveredKop: 11541300});
assert.equal(novemberSales.financeState, 'partial');
assert.equal(novemberSales.financeStart, '2026-11-01');
assert.equal(novemberSales.financeEnd, '2026-11-15');
assert.equal(novemberSales.realizationKop, 5096000);
assert.equal(novemberSales.payoutKop, 3812900);
assert.equal(november.data.profit.months.find(r => r.month === '2026-11').view.partial, true);
assert.equal(november.data.months.find(r => r.month === '2026-12').movementState, 'future');
assert.equal(november.data.months.find(r => r.month === '2026-12').orderedQty, null);
assert(!november.nodes.screen.innerHTML.includes('Л’Этуаль: отчёты ещё не загружены'));
assert.match(november.nodes.screen.innerHTML, /15\.11\.2026/);
assert(!november.nodes['fresh-more'].textContent.includes('Ноябрь и декабрь ещё не наступили'));
november.context.location.hash = '#m/2026-11';
november.listeners.hashchange();
assert.match(november.nodes.screen.innerHTML, /160 777 ₽/);
assert.match(november.nodes.screen.innerHTML, /115 413 ₽/);
assert.match(november.nodes.screen.innerHTML, /01\.11\.2026–06\.12\.2026/);
assert.match(november.nodes.screen.innerHTML, /Доставка и реализация не сверяются: даты разные/);
assert.match(november.nodes.screen.innerHTML, /50 960 ₽/);
assert.doesNotMatch(november.nodes.screen.innerHTML, /расходятся на/);
november.context.location.hash = '#profit/2026-11/2026-11';
november.listeners.hashchange();
assert.match(november.nodes.screen.innerHTML, /Продажи в аналитике загружены по 06\.12\.2026/);
assert.match(november.nodes.screen.innerHTML, /Последний финансовый отчёт — по 15\.11\.2026/);
assert.match(november.nodes.screen.innerHTML, /50 960 ₽/);
assert.doesNotMatch(november.nodes.screen.innerHTML, /115 413/);
november.context.location.hash = '#unit';
november.listeners.hashchange();
assert.match(november.nodes.screen.innerHTML, /Экономика одного товара/);
november.context.location.hash = '#overview';
november.listeners.hashchange();
assert.match(november.nodes.screen.innerHTML, /Бизнес на одном экране/);

const december = dashboard('2026-11-30T21:30:00Z', '#overview');
assert.equal(december.data.months.find(r => r.month === '2026-12').movementState, 'missing');
december.context.location.search = '?from=2026-01-01&to=2026-12-06&brand=';
december.context.location.hash = '#letu';
december.listeners.hashchange();
assert.match(december.nodes.screen.innerHTML, /1 183 377 ₽/);
assert.match(december.nodes.screen.innerHTML, /1 071 840 ₽/);
assert.match(december.nodes.screen.innerHTML, /Отдельного файла за этот месяц нет/);
assert.match(december.nodes.screen.innerHTML, /второй раз не прибавляются/);
assert.doesNotMatch(december.nodes.screen.innerHTML, /Л’Этуаль: отчёты ещё не загружены/);
console.log('Dashboard: home and unit routes, November partial report, Moscow month rollover, and unchanged financial amounts passed');

