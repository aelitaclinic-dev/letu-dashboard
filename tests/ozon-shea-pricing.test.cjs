const fs = require('fs');
const vm = require('vm');
const assert = require('assert/strict');

function kop(rub) { return Math.round(rub * 100); }
function priceFor(cogsRub, directRub, returnRub, margin) {
  const base = kop(directRub) + kop(25) + kop(10) + kop(returnRub);
  const reserve = Math.round(base * 5 / 100);
  const fixed = kop(directRub) + kop(25) + kop(10) + kop(30) + reserve;
  const raw = (fixed + kop(cogsRub)) / 100 / (0.41 - margin);
  return Math.ceil(raw - 1e-9);
}
function resultAt(priceRub, cogsRub, directRub, returnRub) {
  const base = kop(directRub) + kop(25) + kop(10) + kop(returnRub);
  const reserve = Math.round(base * 5 / 100);
  const commission = priceRub * 52;
  const acquiring = priceRub;
  const tax = priceRub * 6;
  const payout = kop(priceRub) - commission - kop(directRub) - kop(25) - kop(10) - acquiring;
  const net = payout - kop(30) - tax - reserve - kop(cogsRub);
  return { commission, acquiring, tax, reserve, payout, net };
}

const doc = JSON.parse(fs.readFileSync('ozon-shea-pricing.json', 'utf8'));
assert.equal(doc.scheme, 'FBS');
assert.equal(doc.commissionRate, '0.52');
assert.equal(doc.rows.length, 3);
const totals = { sellerPriceKop: 0, commissionKop: 0, directLogisticsKop: 0, taxKop: 0, returnReserveKop: 0, payoutKop: 0, netKop: 0, cogsKop: 0, qty: 0 };
doc.rows.forEach(function (row) {
  const recommended = priceFor(row.cogsRub, row.lmax, row.ret, 0.05);
  const got = resultAt(recommended, row.cogsRub, row.lmax, row.ret);
  assert.equal(row.chosen.sellerPriceKop, recommended * 100);
  assert.equal(row.chosen.commissionKop, got.commission);
  assert.equal(row.chosen.payoutKop, got.payout);
  assert.equal(row.chosen.netKop, got.net);
  assert.ok(got.net / (recommended * 100) >= 0.05);
  assert.equal(row.priceMargin5Kop, row.chosen.sellerPriceKop);
  assert.ok(row.priceMargin10Kop > row.priceMargin5Kop);
  assert.ok(row.breakEvenKop < row.priceMargin5Kop);
  totals.qty += row.qty;
  totals.sellerPriceKop += row.chosen.sellerPriceKop * row.qty;
  totals.commissionKop += row.chosen.commissionKop * row.qty;
  totals.directLogisticsKop += row.chosen.directLogisticsKop * row.qty;
  totals.taxKop += row.chosen.taxKop * row.qty;
  totals.returnReserveKop += row.chosen.returnReserveKop * row.qty;
  totals.payoutKop += row.chosen.payoutKop * row.qty;
  totals.netKop += row.chosen.netKop * row.qty;
  totals.cogsKop += row.cogsKop * row.qty;
});
assert.deepEqual(doc.totals.qty, totals.qty);
assert.equal(doc.totals.sellerPriceKop, totals.sellerPriceKop);
assert.equal(doc.totals.commissionKop, totals.commissionKop);
assert.equal(doc.totals.directLogisticsKop, totals.directLogisticsKop);
assert.equal(doc.totals.taxKop, totals.taxKop);
assert.equal(doc.totals.returnReserveKop, totals.returnReserveKop);
assert.equal(doc.totals.payoutKop, totals.payoutKop);
assert.equal(doc.totals.netKop, totals.netKop);
assert.equal(doc.totals.cogsKop, totals.cogsKop);
assert.equal(doc.rows[0].qty, 5);
assert.equal(doc.rows[1].qty, 7);
assert.equal(doc.rows[2].qty, 9);
assert.ok(resultAt(2939, 1160, 46, 416).net < 0);

const context = { window: {}, location: { hostname: 'localhost' }, fetch: () => new Promise(() => {}), console, Event };
vm.createContext(context);
vm.runInContext(fs.readFileSync('ozon.js', 'utf8'), context);
context.window.OzonDashboard.core.setShea(doc);
const html = context.window.OzonDashboard.render('unit', { from: '2026-01-01', to: '2026-12-04' }, 'ip').replace(/\s/g, '');
assert(html.includes('ШампуньMOCHEQIShea'));
assert(html.includes('3768,00'));
assert(html.includes('4679,00'));
assert(html.includes('5624,00'));
assert(html.includes('невозможнопродать'));
assert(html.includes('Ozon ИП ещё не подключён') === false);
assert(context.window.OzonDashboard.render('summary', { from: '2026-01-01', to: '2026-02-15' }, 'ip').includes('Ozon ИП ещё не подключён'));
console.log('Shea pricing: formula, totals, loss at 2939 and IP cards passed');
