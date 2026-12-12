const fs = require('fs');
const path = require('path');
const vm = require('vm');
const assert = require('assert/strict');

const root = path.join(__dirname, '..');
const context = {
  window: {},
  Intl, Date, BigInt, Number, Map, Set, structuredClone,
  fetch: () => Promise.resolve({ok: false}),
  crypto: require('crypto').webcrypto,
  console,
  localStorage: {getItem: () => null, setItem() {}, removeItem() {}}
};
vm.createContext(context);
vm.runInContext(fs.readFileSync(path.join(root, 'purchases.js'), 'utf8'), context);
const api = context.window.PurchaseBook.core;

const receipt = JSON.parse(fs.readFileSync(path.join(root, 'purchase-receipt-mocheqi-rimskiy-2026-12-03.json'), 'utf8'));
const [order] = receipt.orders;
assert.equal(order.id, api.mocheqiId);
assert.equal(order.warehouse, 'MOCHEQI — Римский проезд');
assert.equal(order.deliveryMinor, 0);
assert.equal(order.lines.length, 20);
api.validate({schemaVersion: 1, orders: [order], movements: []});

const priced = api.cost(order);
assert.equal(priced.delivery, 0);
assert.equal(priced.qty, 110);
assert.equal(priced.goods, 8532333);
assert.equal(priced.total, 8532333);

const byBox = {};
priced.lines.forEach(line => {
  byBox[line.box] = byBox[line.box] || {qty: 0, cost: 0, rows: []};
  byBox[line.box].qty += line.qty;
  byBox[line.box].cost += line.goodsKop;
  byBox[line.box].rows.push(line);
  assert.equal(line.goodsKop, line.totalKop);
});
assert.deepEqual(byBox[1] && {qty: byBox[1].qty, cost: byBox[1].cost}, {qty: 25, cost: 3217000});
assert.deepEqual({qty: byBox[2].qty, cost: byBox[2].cost}, {qty: 23, cost: 2373000});
assert.deepEqual({qty: byBox[3].qty, cost: byBox[3].cost}, {qty: 62, cost: 2942333});
assert.equal(byBox[2].rows.some(line => line.sku === 'M-102-L' || line.name.includes('Ши')), false);
assert.equal(byBox[2].rows.find(line => line.sku === 'С-112').qty, 1);
assert.equal(byBox[3].rows.find(line => line.sku === 'M-102-L').qty, 1);
assert.equal(byBox[3].rows.length, 8);

const packs = priced.lines.filter(line => line.sku === 'С-117');
assert.equal(packs.length, 2);
assert.equal(packs.find(line => line.qty === 24).goodsKop, 500000);
assert.equal(packs.find(line => line.qty === 22).goodsKop, 458333);
assert.equal(packs.every(line => line.unitsInPrice === 24 && line.priceMinor === 500000), true);

const mask = priced.lines.find(line => line.name === 'Кератиновая маска с аминокислотами');
assert.equal(mask.sku, '');
assert.equal(mask.internalId, 'mocheqi-rim-keratin-amino-480');
assert.equal(mask.qty, 6);
assert.equal(mask.box, 3);

const full = api.mocheqiSelection(order, '', 'all');
assert.equal(full.visible.length, 20);
assert.equal(full.totals.qty, 110);
assert.equal(full.totals.costKop, 8532333);
assert.equal(full.summary.reduce((sum, row) => sum + row.qty, 0), 110);
assert.equal(full.summary.reduce((sum, row) => sum + row.costKop, 0), 8532333);
assert.equal(full.summary.length, 18);
const shea = full.summary.find(row => row.sku === 'M-102-L');
assert.equal(shea.boxes.join(','), '1,3');
assert.equal(shea.qty, 8);
const lotion = full.summary.find(row => row.sku === 'С-117');
assert.equal(lotion.qty, 46);
assert.equal(lotion.costKop, 958333);

const serum = api.mocheqiSelection(order, 'S112', 'all');
assert.equal(serum.visible.length, 1);
assert.equal(serum.visible[0].sku, 'С-112');
assert.equal(serum.visible[0].qty, 1);
assert.equal(api.mocheqiSelection(order, 'С-112', '2').visible[0].qty, 1);
assert.equal(api.mocheqiSelection(order, 'сыворотка', 'all').visible.length, 1);
const sheaRows = api.mocheqiSelection(order, 'ши', 'all').visible;
assert.equal(sheaRows.length, 4);
assert.equal(sheaRows.some(line => line.box === 2), false);
assert.equal(api.mocheqiSelection(order, '', '2').visible.some(line => line.name.includes('Ши')), false);
assert.equal(api.mocheqiSelection(order, '', '3').totals.qty, 110);
assert.equal(api.mocheqiSelection(order, '', '3').visibleTotals.qty, 62);

const csv = api.mocheqiCSV(full.visible);
assert.equal(csv.charCodeAt(0), 0xfeff);
const csvRows = csv.slice(1).trim().split('\r\n').slice(1).map(row => row.split(';').map(cell => cell.slice(1, -1)));
assert.equal(csvRows.length, 20);
assert.deepEqual(csvRows[0], ['1', 'M-102-L', 'Шампунь «Ши»', '738 мл', '7', '1500.00', '1', '10500.00']);
const csvQty = csvRows.reduce((sum, row) => sum + Number(row[4]), 0);
const csvCost = csvRows.reduce((sum, row) => sum + Number(row[7]), 0);
assert.equal(csvQty, 110);
assert.equal(Math.round(csvCost * 100), 8532333);
const box2csv = api.mocheqiCSV(api.mocheqiSelection(order, '', '2').visible);
assert.equal(box2csv.includes('Шампунь «Ши»'), false);
assert.equal(box2csv.includes('С-112'), true);

function apply(db, data) {
  data.orders.forEach(item => {
    const index = db.orders.findIndex(saved => saved.id === item.id);
    const merged = api.mergeShared(index < 0 ? null : db.orders[index], item);
    if (!merged.changed) return;
    if (index < 0) db.orders.push(merged.record);
    else db.orders[index] = merged.record;
  });
}
const names = ['purchases-data.json', 'purchases-orders.json', 'purchase-receipt-2026-06-29.json', 'purchase-receipt-2026-05-18.json'];
const before = {schemaVersion: 1, orders: [], movements: []};
names.forEach(name => apply(before, JSON.parse(fs.readFileSync(path.join(root, name), 'utf8'))));
const prior = api.ledger(before);
const priorStock = new Map(prior.stock.map(item => [item.key, {qty: item.qty, valueKop: item.valueKop}]));
const priorSinko = before.orders.find(item => item.id === 'packing-PI0220261026-20261118');
assert.equal(priorSinko.warehouse, 'Римский проезд');
assert.equal(before.orders.some(item => item.id === order.id), false);

const after = {schemaVersion: 1, orders: structuredClone(before.orders), movements: []};
apply(after, receipt);
apply(after, receipt);
assert.equal(after.orders.filter(item => item.id === order.id).length, 1);
const stock = api.ledger(after);
priorStock.forEach((value, key) => {
  const next = stock.stock.find(item => item.key === key);
  assert.deepEqual({qty: next.qty, valueKop: next.valueKop}, value);
});
const mine = stock.stock.filter(item => item.warehouse === 'MOCHEQI — Римский проезд');
assert.equal(mine.reduce((sum, item) => sum + item.qty, 0), 110);
assert.equal(mine.reduce((sum, item) => sum + item.valueKop, 0), 8532333);
assert.equal(mine.find(item => item.internalId === 'mocheqi-rim-keratin-amino-480').article, '');
assert.equal(mine.find(item => item.sku === 'С-112').qty, 1);
assert.equal(mine.find(item => item.sku === 'M-102-L').qty, 8);
assert.equal(stock.stock.find(item => item.warehouse === 'Римский проезд').qty > 0, true);

names.forEach(name => {
  const current = fs.readFileSync(path.join(root, name));
  const backup = fs.readFileSync(path.join(root, 'backups/warehouse-2026-12-03', name));
  assert.equal(current.equals(backup), true);
});
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'backups/warehouse-2026-12-03/manifest.json'), 'utf8'));
assert.equal(manifest.files.length, 4);

console.log('MOCHEQI Римский: 110 шт. и 85 323,33 ₽, коробки 25/23/62, повторный импорт не удваивает, другие склады не изменены.');
