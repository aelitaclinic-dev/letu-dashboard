const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const c={window:{},Intl,Date,BigInt,Number,Map,Set,structuredClone,fetch:()=>Promise.resolve({ok:false}),crypto:require('crypto').webcrypto,console};vm.createContext(c);vm.runInContext(fs.readFileSync(require('path').join(__dirname,'..','purchases.js'),'utf8'),c);const api=c.window.PurchaseBook.core;
function order(id,entity,qty,price,shipping=0,date='2026-01-01'){return{id,entity,reference:id,supplier:'Supplier',date,receivedDate:date,status:'received',expectedDate:'',warehouse:'Main',currency:'RUB',rateUnits:10000,deliveryKop:shipping,allocation:'value',note:'',lines:[{sku:'SKU-X',name:'Product',brand:'Brand',qty,priceMinor:price}]};}
const a=order('a','ip',2,10000,5000),b=order('b','ip',3,20000,0,'2026-01-02');
assert.equal(api.cost(a).total,25000);assert.equal(api.cost(a).lines[0].unitKop,12500);
assert.deepEqual(Array.from(api.allocate(101,[1,1,1])),[34,34,33]);assert.equal(api.allocate(999,[1,3,7]).reduce((a,b)=>a+b,0),999);
assert.throws(()=>api.allocate(100,[0,0]),/количеству/);
let db={schemaVersion:1,orders:[a,b,order('ooo','ooo',4,10)],movements:[]};api.validate(db);let model=api.ledger(db),ip=model.stock.find(b=>b.entity==='ip');assert.equal(ip.qty,5);assert.equal(ip.valueKop,85000);assert.equal(ip.unitKop,17000);assert.equal(model.stock.length,2);
const move={id:'z',entity:'ip',warehouse:'Main',sku:'SKU-X',date:'2026-01-03',type:'issue',qty:2,target:'',note:''};db.movements.push(move);model=api.ledger(db);ip=model.stock.find(b=>b.entity==='ip');assert.equal(ip.qty,3);assert.equal(ip.valueKop,51000);assert.equal(model.history.find(h=>h.id==='z').costKop,34000);
db.movements.push({...move,id:'y',date:'2026-01-04',type:'transfer',qty:1,target:'Second'});db.movements.push({...move,id:'a',date:'2026-01-04',warehouse:'Second',qty:1});model=api.ledger(db);assert.equal(model.stock.filter(b=>b.entity==='ip').reduce((a,b)=>a+b.qty,0),2);assert.equal(model.stock.filter(b=>b.entity==='ip').reduce((a,b)=>a+b.valueKop,0),34000);
const before=JSON.stringify(db);assert.throws(()=>api.ledger({...db,movements:[...db.movements,{...move,id:'bad',qty:999}]}),/Недостаточно/);assert.equal(JSON.stringify(db),before);
assert.throws(()=>api.validate({...db,orders:[{...a,lines:[{...a.lines[0],qty:1}]},{...b,lines:[{...b.lines[0],qty:1}]}]}),/Недостаточно/);
assert.throws(()=>api.ledger({...db,movements:[{...move,date:'2025-12-01'}]}),/Недостаточно/);
let transit={...a,status:'transit'};assert.equal(api.ledger({orders:[transit],movements:[]}).stock.length,0);assert.equal(api.ledger({orders:[{...a,archived:true}],movements:[]}).stock[0].qty,2);
let foreign={...a,currency:'CNY',rateUnits:140000,deliveryKop:600,lines:[{...a.lines[0],qty:3,priceMinor:2000}]};assert.equal(api.cost(foreign).total,84600);assert.equal(api.cost(foreign).lines[0].unitKop,28200);
assert.equal(api.fixed('14,1234',4,'Курс'),141234);assert.throws(()=>api.fixed('1.234',2,'Цена'));
let full={schemaVersion:1,orders:[a],movements:[{...move,qty:2}]};assert.equal(api.ledger(full).stock[0].valueKop,0);
let voided={...full,movements:[{...move,qty:2,voided:true}]};assert.equal(api.ledger(voided).stock[0].qty,2);
let csv=api.stockCSV([{sku:'=1+1',name:'"Product"',brand:'b',entity:'ip',warehouse:'Main',qty:1,unitKop:100,valueKop:100}]);assert(csv.includes("'=1+1"));assert(csv.includes('""Product""'));
console.log('Passed: exact delivery allocation; currency conversion; weighted inventory; separate entities; planned/received/archive; same-day transfers; issues and cancellations; no negative stock or broken edits; backup validation; CSV safety.');


const draft={...order('draft','unknown',3,2000),status:'unconfirmed',warehouse:'',currency:'CNY',rateUnits:null,deliveryCurrency:'CNY',deliveryMinor:600,deliveryKop:null,sourceRevision:1};
api.validate({schemaVersion:1,orders:[draft],movements:[]});let unpriced=api.cost(draft);
assert.equal(unpriced.nativeGoodsMinor,6000);assert.equal(unpriced.nativeTotalMinor,6600);assert.equal(unpriced.total,null);assert.equal(unpriced.delivery,null);
assert.equal(api.ledger({orders:[draft],movements:[]}).stock.length,0);
assert.throws(()=>api.validate({schemaVersion:1,orders:[{...draft,status:'received'}],movements:[]}),/курс/);
const initial=api.mergeShared(null,draft);assert(initial.changed);assert.equal(api.mergeShared(initial.record,draft).changed,false);
const edited=structuredClone(initial.record);edited.note='My note';edited.entity='ooo';
const changed={...draft,sourceRevision:2,entity:'ip',rateUnits:140000};const merged=api.mergeShared(edited,changed);
assert.equal(merged.record.entity,'ooo');assert.equal(merged.record.note,'My note');assert.equal(merged.record.rateUnits,140000);assert.equal(merged.conflicts,1);
assert.equal(api.mergeShared(merged.record,draft).changed,false);
console.log('Passed: foreign-currency delivery without invented FX, owner or receipt; source revisions and preserved local edits.');

const pendingOwner={...draft,status:'received',rateUnits:140000,deliveryCurrency:'RUB',deliveryMinor:75000,expenses:[{date:'2026-01-01',label:'Freight',amountKop:70000},{date:'2026-01-01',label:'Handling',amountKop:5000}]};
api.validate({schemaVersion:1,orders:[pendingOwner],movements:[]});
const pendingStock=api.ledger({orders:[pendingOwner],movements:[]}).stock[0];
assert.equal(pendingStock.qty,3);assert.equal(pendingStock.entity,'unknown');assert.equal(pendingStock.valueKop,159000);
assert.throws(()=>api.validate({schemaVersion:1,orders:[{...pendingOwner,expenses:[{date:'2026-01-01',label:'Mismatch',amountKop:1}]}],movements:[]}),/Сумма расходов/);
console.log('Passed: actual receipt with unassigned owner; itemised expenses reconcile and are counted once.');

const prep={brand:'Test Brand',productLabelRub:6,boxLabelRub:6,boxRub:30,packerRub:50,filmRub:5,materialsRub:null,items:[{article:'SKU-X'}]};
c.window.DASHBOARD={unitEconomics:{groups:[prep]}};
const priced={...a,lines:[{...a.lines[0],brand:'Test Brand'}]};
let withPrep=api.fullCost(priced);
assert.equal(withPrep.purchaseKop,20000);assert.equal(withPrep.receivedKop,25000);assert.equal(withPrep.knownTotalKop,44400);
assert.equal(withPrep.lines[0].purchaseUnitKop,10000);assert.equal(withPrep.lines[0].fullUnitKop,22200);
assert(withPrep.lines[0].preparation.missing.includes('Прочие расходные материалы'));
assert.equal(api.cost(priced).total,25000); // Estimated preparation does not change the received stock cost.
assert.equal(api.preparationFor({brand:'Test Brand',sku:'NEW'}).knownKop,9700);
c.window.DASHBOARD.unitEconomics.groups.push({...prep,boxRub:31,items:[{article:'OTHER'}]});
assert.equal(api.preparationFor({brand:'Test Brand',sku:'NEW'}),null); // Ambiguous brand models are never guessed.
assert.equal(api.fullCost({...priced,lines:[{...priced.lines[0],brand:'Unknown'}]}).knownTotalKop,null);
const landed = api.skuLanded('SKUK502', {schemaVersion: 1, orders: [{
  id: 'batch', entity: 'ip', date: '2026-01-01', receivedDate: '2026-01-02', status: 'received',
  reference: 'SINKO', supplier: 'Factory', warehouse: 'Main', currency: 'CNY', rateUnits: 140000,
  deliveryCurrency: 'RUB', deliveryMinor: 1400, deliveryKop: 1400, allocation: 'value', note: '',
  lines: [{sku: 'SKUK502', name: 'Keratin', brand: 'SINKO STYLING', qty: 2, priceMinor: 6168}]
}], movements: []});
assert.equal(landed.basis, 'received');
assert.equal(landed.moscowFreight, 'included');
assert.equal(landed.goodsUnitKop, 86352);
assert.equal(landed.freightUnitKop, 700);
assert.equal(landed.landedUnitKop, 87052);
assert.equal(api.skuLanded('MISSING', {schemaVersion: 1, orders: [], movements: []}), null);
console.log('Passed: purchase versus prepared unit costs; no double freight; unknown and ambiguous costs stay unfilled.');

const packedOrder = {...draft, deliveryCurrency:'RUB', deliveryMinor:null, deliveryKop:null,
  lines:[{...draft.lines[0], priceMinor:null}, {...draft.lines[0], sku:'SKU-Y', qty:2, priceMinor:null}]};
const packing = {schemaVersion:1, orders:[packedOrder], movements:[]};
api.validate(packing);
const packedCost = api.cost(packedOrder);
assert.equal(packedCost.qty, 5);
assert.equal(packedCost.nativeGoodsMinor, null);
assert.equal(packedCost.delivery, null);
assert.equal(packedCost.total, null);
assert.equal(api.ledger(packing).stock.length, 0);
assert.equal(api.skuLanded('SKU-X', packing), null);
assert.equal(api.mergeShared(api.mergeShared(null, packedOrder).record, packedOrder).changed, false);

const partial = {...packedOrder, rateUnits:140000, deliveryMinor:0,
  lines:[{...packedOrder.lines[0], priceMinor:0}, packedOrder.lines[1]]};
assert.equal(api.cost(partial).lines[0].goodsKop, 0);
assert.equal(api.cost(partial).lines[1].goodsKop, null);
assert.equal(api.cost(partial).total, null);
assert.throws(() => api.validate({schemaVersion:1, movements:[], orders:[
  {...partial, receivedDate:partial.date, status:'received'}
]}), /цену товара/);

// Legacy browser imports must pick up the confirmed June receipt once.
const juneReceipt = JSON.parse(fs.readFileSync(require('path').join(__dirname, '..', 'purchase-receipt-2026-06-29.json'), 'utf8')).orders[0];
const juneLegacy = {...structuredClone(juneReceipt), status:'transit', receivedDate:'',
  deliveryCurrency:'CNY', deliveryMinor:20000, deliveryKop:280000, expenses:[],
  entity:'ooo', warehouse:'Римский проезд', note:'Заметка владельца'};
delete juneLegacy._sharedBase;
const juneUpdated = api.mergeShared(juneLegacy, juneReceipt);
assert.equal(juneUpdated.changed, true);
assert.equal(juneUpdated.record.status, 'received');
assert.equal(juneUpdated.record.receivedDate, '2026-08-02');
assert.equal(juneUpdated.record.deliveryMinor, 3556700);
assert.equal(juneUpdated.record.entity, 'ooo');
assert.equal(juneUpdated.record.warehouse, 'Римский проезд');
assert.equal(juneUpdated.record.note, 'Заметка владельца');
assert.deepEqual(juneUpdated.record.lines, juneLegacy.lines);
api.validate({schemaVersion:1, orders:[juneUpdated.record], movements:[]});
assert.equal(api.mergeShared(juneUpdated.record, juneReceipt).changed, false);
assert.equal(api.ledger({orders:[juneUpdated.record], movements:[]}).stock.reduce((n, item) => n + item.qty, 0), 302);
const customFreight = {...juneLegacy, deliveryCurrency:'RUB', deliveryMinor:4000000,
  deliveryKop:4000000, expenses:[{date:'2026-08-02',label:'Фактические расходы',amountKop:4000000}]};
assert.equal(api.mergeShared(customFreight, juneReceipt).record.deliveryMinor, 4000000);
const alreadyReceived = {...juneLegacy, status:'received', receivedDate:'2026-08-03'};
assert.equal(api.mergeShared(alreadyReceived, juneReceipt).changed, false);
assert.equal(api.mergeShared({...juneLegacy,id:'another-invoice'}, {...juneReceipt,id:'another-invoice'}).changed, false);
console.log('June receipt: legacy transit migration, one receipt, custom fields and expenses preserved.');
