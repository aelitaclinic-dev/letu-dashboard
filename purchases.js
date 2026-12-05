/* Purchase and warehouse ledger. Credentials and marketplace data are not used. */
(function () {
  'use strict';
  const KEY='ma-distribution-purchases-v1', RECOVERY=KEY+'-recovery';
  const MAX=Number.MAX_SAFE_INTEGER;
  const state={view:'orders',orderBrand:'sinko',entity:'all',search:'',status:'active',box:'all',editor:null,message:'',error:'',db:null,storageError:'',conflicts:[],fileConflicts:[],revision:0,serverLoaded:false,absorbed:false,canonicalMocheqi:null};
  const MOCHEQI_ID='mocheqi-rimskiy-2026-12-03';
  const statuses={unconfirmed:'Приёмка не подтверждена',planned:'Запланировано',transit:'В пути',received:'На складе'};
  const types={issue:'Отгрузка',writeoff:'Списание',transfer:'Перемещение'};
  const esc=v=>String(v==null?'':v).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const money=n=>n==null?'—':(n/100).toLocaleString('ru-RU',{minimumFractionDigits:n%100?2:0,maximumFractionDigits:2})+' ₽';
  const whMoney=n=>n==null?'—':(n/100).toLocaleString('ru-RU',{minimumFractionDigits:2,maximumFractionDigits:2})+' ₽';
  const num=n=>Number(n).toLocaleString('ru-RU',{maximumFractionDigits:2});
  const day=v=>v?v.split('-').reverse().join('.'): '—';
  const today=()=>new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Moscow'}).format(new Date());
  const id=()=>window.crypto&&typeof window.crypto.randomUUID==='function'?window.crypto.randomUUID():'pb-'+Date.now().toString(36)+'-'+Math.random().toString(36).slice(2);
  const entityName=e=>e==='ip'?'ИП':e==='ooo'?'ООО':'Владелец не указан';
  const nativeMoney=(minor,currency)=>minor==null?'—':(minor/100).toLocaleString('ru-RU',{minimumFractionDigits:2,maximumFractionDigits:2})+' '+({CNY:'¥',USD:'$',EUR:'€',RUB:'₽'}[currency]||currency);
  const deliveryCurrency=o=>o.deliveryCurrency||'RUB';
  const deliveryMinor=o=>o.deliveryMinor===undefined?o.deliveryKop:o.deliveryMinor;
  const orderTotal=(o,c)=>c.total!=null?money(c.total):nativeMoney(c.nativeTotalMinor,o.currency);
  const displayGoods=(o,c)=>c.goods!=null?money(c.goods):nativeMoney(c.nativeGoodsMinor,o.currency);
  const displayDelivery=(o,c)=>c.delivery!=null?money(c.delivery):nativeMoney(deliveryMinor(o),deliveryCurrency(o));
  const empty=()=>({schemaVersion:1,orders:[],movements:[],updatedAt:null});
  function fail(text){throw new Error(text);}
  function safe(n){if(!Number.isSafeInteger(n)||Math.abs(n)>MAX)fail('Сумма или количество слишком велики.');return n;}
  function fixed(value,digits,label){let v=String(value).trim().replace(',','.');if(!new RegExp('^\\d+(?:\\.\\d{1,'+digits+'})?$').test(v))fail('Проверьте поле «'+label+'».');let parts=v.split('.');return safe(Number(parts[0])*10**digits+Number((parts[1]||'').padEnd(digits,'0')));}
  function integer(value,label){if(!/^\d+$/.test(String(value))||Number(value)<1||Number(value)>10000000)fail('«'+label+'» — целое число больше нуля.');return Number(value);}
  function roundRatio(a,b){return safe(Number((a+b/2n)/b));}
  function text(v,max=240){if(typeof v!=='string'||v.length>max)fail('Текст слишком длинный или имеет неверный формат.');return v.trim();}
  function date(v){if(typeof v!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(v)||new Date(v+'T12:00:00Z').toISOString().slice(0,10)!==v)fail('Проверьте дату.');return v;}
  function key(entity,warehouse,sku){return JSON.stringify([entity,warehouse.trim().toLocaleLowerCase('ru'),sku.trim().toLocaleLowerCase('ru')]);}
  function allocate(total,weights){const sum=weights.reduce((n,x)=>n+BigInt(x),0n);if(!sum){if(total)fail('Для распределения доставки по стоимости нужна ненулевая цена. Выберите распределение по количеству.');return weights.map(()=>0);}
    const parts=weights.map((w,i)=>({i,base:BigInt(total)*BigInt(w)/sum,rem:BigInt(total)*BigInt(w)%sum}));let rest=BigInt(total)-parts.reduce((n,p)=>n+p.base,0n);parts.slice().sort((a,b)=>a.rem===b.rem?a.i-b.i:a.rem>b.rem?-1:1).forEach(p=>{if(rest>0n){p.base++;rest--;}});return parts.map(p=>Number(p.base));}
  function preparationFor(line){
    if(line.gift===true)return {knownKop:0,missing:[],parts:[],source:'Подарок — без подготовки к продаже',estimated:false};
    const norm=v=>String(v||'').trim().toLocaleLowerCase('ru');
    const rows=((window.DASHBOARD||{}).unitEconomics?.groups||[]).flatMap(g=>(g.items||[]).map(i=>({...g,...i})));
    const brand=rows.filter(r=>norm(r.brand)===norm(line.brand));
    const exact=brand.filter(r=>norm(r.article)===norm(line.sku));
    const fields=[['productLabelRub','Этикетка товара'],['boxLabelRub','Этикетка коробки','boxLabelExcluded'],['boxRub','Коробочка','boxExcluded'],['packerRub','Упаковщик'],['filmRub','Плёнка','filmExcluded'],['materialsRub','Прочие расходные материалы']];
    function model(r){let total=0,missing=[],parts=[];for(const [key,label,flag] of fields){if(flag&&r[flag]){parts.push({label,amountKop:0,excluded:true});continue;}const v=r[key];if(v==null||v===''||!Number.isFinite(Number(v))||Number(v)<0){missing.push(label);continue;}const amountKop=Math.round(Number(v)*100);total=safe(total+amountKop);parts.push({label,amountKop});}return {knownKop:total,missing,parts};}
    const candidates=exact.length?exact:brand.filter(r=>r.purchaseModel!==false);if(!candidates.length)return null;
    const models=candidates.map(model),signatures=new Set(models.map(m=>JSON.stringify(m)));
    if(signatures.size!==1)return null;
    return {...models[0],source:exact.length?'Модель артикула':'Единая модель бренда',estimated:true};
  }
  function fullCost(order){const c=cost(order);let knownTotalKop=0,matched=0;const lines=c.lines.map(l=>{const preparation=preparationFor(l),totalKop=l.totalKop==null||!preparation?null:safe(l.totalKop+preparation.knownKop*l.qty);if(totalKop!=null){knownTotalKop=safe(knownTotalKop+totalKop);matched++;}return {...l,preparation,purchaseUnitKop:l.goodsKop==null?null:roundRatio(BigInt(l.goodsKop),BigInt(l.qty)),fullTotalKop:totalKop,fullUnitKop:totalKop==null?null:roundRatio(BigInt(totalKop),BigInt(l.qty))};});return {purchaseKop:c.goods,receivedKop:c.total,knownTotalKop:matched===lines.length?knownTotalKop:null,lines};}
  function costComparison(o){const c=fullCost(o);return '<div class="pb-cost-comparison"><div><span>Закупка товара</span><strong>'+money(c.purchaseKop)+'</strong><small>Только товар, без доставки и подготовки</small></div><div><span>Себестоимость с расходами · расчёт</span><strong>'+money(c.knownTotalKop)+'</strong><small>'+(o.lines.some(l=>l.priceMinor==null)||deliveryMinor(o)==null?'Цены или расходы уточняются':o.status==='transit'?'Доставка по инвойсу + расчётная подготовка; доставка до Москвы уточняется':'Фактическая доставка + подготовка по модели «Себестоимость»')+'</small></div></div><p class="pb-help">Полная сумма по учтённым статьям. Упаковка, этикетки, упаковщик и плёнка — расчёт подготовки к продаже, а не подтверждение выполненных работ. Прочие материалы, маркировка, сертификация и другие незаполненные статьи требуют уточнения. Комиссии и налог с продажи сюда не входят. Доставка из принятой партии учитывается один раз; тариф 400 ₽/кг повторно не добавляется.</p>';}
  function stockSku(l){const sku=typeof l.sku==='string'?l.sku.trim():'';if(sku)return sku;return typeof l.internalId==='string'?l.internalId.trim():'';}
  function unitsOf(l){const u=l.unitsInPrice==null?1:l.unitsInPrice;if(!Number.isSafeInteger(u)||u<1||u>1000000)fail('Проверьте, на сколько единиц указана закупочная цена.');return u;}
  function purchaseLineMinor(l){if(l.priceMinor==null)return null;const units=unitsOf(l);if(units===1)return safe(l.qty*l.priceMinor);return roundRatio(BigInt(l.priceMinor)*BigInt(l.qty),BigInt(units));}
  function lineArticle(l){if(typeof l.sku!=='string')fail('Укажите артикул и название каждого товара.');const sku=l.sku.trim();if(sku.length>240)fail('Текст слишком длинный или имеет неверный формат.');const internal=l.internalId==null?'':(typeof l.internalId==='string'?l.internalId.trim():fail('Внутренний ID товара должен быть устойчивым латинским кодом.'));if(internal&&!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(internal))fail('Внутренний ID товара должен быть устойчивым латинским кодом.');if(!sku&&!internal)fail('Укажите артикул и название каждого товара.');if(!text(l.name))fail('Укажите артикул и название каждого товара.');return sku||internal;}
  function correctionLog(o){if(!o.corrections)return;if(!Array.isArray(o.corrections)||o.corrections.length>50)fail('Проверьте журнал корректировок.');o.corrections.forEach(c=>{date(c.date);text(c.name);text(c.note,500);if(c.sku!=null)text(String(c.sku),240);if(!Number.isSafeInteger(c.box)||c.box<1||c.box>99)fail('Проверьте коробку в журнале корректировок.');});}
  function questionLog(o){if(!o.questions)return;if(!Array.isArray(o.questions)||o.questions.length>20)fail('Проверьте внутренние вопросы поставки.');o.questions.forEach(q=>{text(q.text,500);if(q.internalId!=null&&(typeof q.internalId!=='string'||!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(q.internalId)))fail('Проверьте внутренний ID в вопросе.');});}
  function cost(order){
    const nativeGoods=order.lines.map(purchaseLineMinor);
    const nativeGoodsTotal=nativeGoods.includes(null)?null:nativeGoods.reduce((n,x)=>safe(n+x),0);
    const rate=order.currency==='RUB'?10000:order.rateUnits;
    const known=Number.isSafeInteger(rate)&&rate>0;
    const goods=known?nativeGoods.map(n=>n==null?null:roundRatio(BigInt(n)*BigInt(rate),10000n)):null;
    const goodsTotal=goods&&nativeGoodsTotal!=null?goods.reduce((n,x)=>safe(n+x),0):null;
    const nativeDelivery=deliveryMinor(order);
    const sameCurrency=deliveryCurrency(order)===order.currency;
    const delivery=nativeDelivery==null?null:deliveryCurrency(order)==='RUB'?nativeDelivery:known?roundRatio(BigInt(nativeDelivery)*BigInt(rate),10000n):null;
    const quantities=order.lines.map(l=>l.qty);
    const byQuantity=order.allocation==='quantity';
    const shipping=delivery==null||(!byQuantity&&nativeGoodsTotal==null)?null:allocate(delivery,byQuantity?quantities:goods||nativeGoods);
    const nativeShipping=sameCurrency&&nativeDelivery!=null&&(byQuantity||nativeGoodsTotal!=null)?allocate(nativeDelivery,byQuantity?quantities:nativeGoods):null;
    return {goods:goodsTotal,delivery,total:goodsTotal!=null&&delivery!=null?safe(goodsTotal+delivery):null,
      nativeGoodsMinor:nativeGoodsTotal,nativeTotalMinor:sameCurrency&&nativeGoodsTotal!=null&&nativeDelivery!=null?safe(nativeGoodsTotal+nativeDelivery):null,
      qty:order.lines.reduce((n,l)=>safe(n+l.qty),0),lines:order.lines.map((l,i)=>({...l,
        goodsKop:goods?goods[i]:null,shippingKop:shipping?shipping[i]:null,totalKop:goods?.[i]!=null&&shipping?safe(goods[i]+shipping[i]):null,
        unitKop:goods?.[i]!=null&&shipping?roundRatio(BigInt(goods[i]+shipping[i]),BigInt(l.qty)):null,
        nativeGoodsMinor:nativeGoods[i],nativeShippingMinor:nativeShipping?nativeShipping[i]:null,
        nativeTotalMinor:nativeGoods[i]!=null&&nativeShipping?safe(nativeGoods[i]+nativeShipping[i]):null,
        nativeUnitMinor:nativeGoods[i]!=null&&nativeShipping?roundRatio(BigInt(nativeGoods[i]+nativeShipping[i]),BigInt(l.qty)):null}))};
  }
  function validate(db){if(!db||db.schemaVersion!==1||!Array.isArray(db.orders)||!Array.isArray(db.movements)||db.orders.length>10000||db.movements.length>30000)fail('Это не резервная копия закупок MAAT Distribution.');const ids=new Set();
    db.orders.forEach(o=>{if(typeof o.id!=='string'||ids.has(o.id))fail('Повторяется номер закупки.');ids.add(o.id);if(!['ip','ooo','unknown'].includes(o.entity)||!statuses[o.status]||!['RUB','CNY','USD','EUR'].includes(o.currency)||!['quantity','value'].includes(o.allocation))fail('Неверные параметры закупки.');date(o.date);if(o.status==='received'){date(o.receivedDate);if(o.receivedDate<o.date)fail('Дата приёмки раньше даты закупки.');if(o.receivedDate>today())fail('Нельзя принять товар будущей датой.');}if(o.expectedDate)date(o.expectedDate);text(o.reference);text(o.supplier);text(o.note,2000);text(o.warehouse);if(o.rateUnits!=null&&(!Number.isSafeInteger(o.rateUnits)||o.rateUnits<=0||o.rateUnits>100000000)||o.currency==='RUB'&&o.rateUnits!==10000||o.status==='received'&&o.rateUnits==null)fail('Для рублёвой себестоимости и приёмки укажите фактический курс оплаты.');if(!['RUB',o.currency].includes(deliveryCurrency(o))||(!(deliveryMinor(o)===null&&o.status!=='received')&&(!Number.isSafeInteger(deliveryMinor(o))||deliveryMinor(o)<0)))fail('Проверьте стоимость и валюту доставки.');if(!Array.isArray(o.lines)||!o.lines.length||o.lines.length>500)fail('Добавьте товары в закупку.');o.lines.forEach(l=>{lineArticle(l);text(l.brand);integer(l.qty,'Количество');if(l.box!=null&&(!Number.isSafeInteger(l.box)||l.box<1||l.box>99))fail('Проверьте номер коробки.');if(l.volumeMl!=null&&(!Number.isSafeInteger(l.volumeMl)||l.volumeMl<0||l.volumeMl>100000))fail('Проверьте объём товара.');if(!(l.priceMinor===null&&o.status!=='received')&&(!Number.isSafeInteger(l.priceMinor)||l.priceMinor<0))fail('Проверьте цену товара.');});correctionLog(o);questionLog(o);if(o.expenses){if(!Array.isArray(o.expenses)||o.expenses.length>50)fail('Проверьте расходы поставки.');o.expenses.forEach(e=>{text(e.label);date(e.date);if(!Number.isSafeInteger(e.amountKop)||e.amountKop<0)fail('Проверьте сумму расхода.');});if(deliveryCurrency(o)!=='RUB'||o.expenses.reduce((n,e)=>safe(n+e.amountKop),0)!==deliveryMinor(o))fail('Сумма расходов должна совпадать с итогом доставки и расходов.');}cost(o);});
    const mids=new Set();db.movements.forEach(m=>{if(typeof m.id!=='string'||mids.has(m.id))fail('Повторяется номер движения.');mids.add(m.id);if(!types[m.type]||!['ip','ooo'].includes(m.entity))fail('Неверный тип движения.');date(m.date);if(m.date>today())fail('Движения склада вносятся фактической датой.');if(!text(m.sku)||!text(m.warehouse))fail('Укажите товар и склад.');text(m.note,2000);integer(m.qty,'Количество');if(m.type==='transfer'&&(!text(m.target)||key(m.entity,m.target,m.sku)===key(m.entity,m.warehouse,m.sku)))fail('Для перемещения выберите другой склад.');});ledger(db);return db;}
  function ledger(db){const stock=new Map(),history=[],events=[];function bucket(e,w,s,l){let k=key(e,w,s);if(!stock.has(k))stock.set(k,{key:k,entity:e,warehouse:w,sku:s,article:typeof l.sku==='string'?l.sku.trim():'',internalId:typeof l.internalId==='string'?l.internalId.trim():'',name:l.name||s,brand:l.brand||'',qty:0,valueKop:0,receivedQty:0});return stock.get(k);}
    db.orders.filter(o=>o.status==='received').forEach(o=>{const c=cost(o);c.lines.forEach((l,i)=>{if(l.stockPending)return;const sku=stockSku(l);if(!sku)fail('Укажите артикул и название каждого товара.');events.push({date:o.receivedDate,rank:0,id:o.id+':'+String(i).padStart(4,'0'),o,l,sku});});});db.movements.filter(m=>!m.voided).forEach((m,seq)=>events.push({date:m.date,rank:1,id:m.id,seq,m}));events.sort((a,b)=>a.date.localeCompare(b.date)||a.rank-b.rank||(a.seq||0)-(b.seq||0)||a.id.localeCompare(b.id));
    events.forEach(e=>{if(e.o){let b=bucket(e.o.entity,e.o.warehouse,e.sku,e.l);b.qty=safe(b.qty+e.l.qty);b.receivedQty+=e.l.qty;b.valueKop=safe(b.valueKop+e.l.totalKop);history.push({date:e.date,type:'receipt',entity:b.entity,warehouse:b.warehouse,sku:b.sku,article:b.article,internalId:b.internalId,name:b.name,qty:e.l.qty,costKop:e.l.totalKop,reference:e.o.reference||'Закупка',id:e.o.id});}else{const m=e.m,b=stock.get(key(m.entity,m.warehouse,m.sku));if(!b||m.qty>b.qty)fail('Недостаточно товара «'+m.sku+'» на складе «'+m.warehouse+'» на '+day(m.date)+'. Проверьте приёмки и последующие движения.');const value=m.qty===b.qty?b.valueKop:roundRatio(BigInt(b.valueKop)*BigInt(m.qty),BigInt(b.qty));b.qty-=m.qty;b.valueKop-=value;if(m.type==='transfer'){let t=bucket(m.entity,m.target,m.sku,b);t.qty=safe(t.qty+m.qty);t.valueKop=safe(t.valueKop+value);}history.push({date:m.date,type:m.type,entity:m.entity,warehouse:m.warehouse,target:m.target,sku:m.sku,article:b.article,internalId:b.internalId,name:b.name,qty:-m.qty,costKop:value,note:m.note,id:m.id});}});return {stock:[...stock.values()].map(b=>({...b,unitKop:b.qty?roundRatio(BigInt(b.valueKop),BigInt(b.qty)):null})),history};}
  function hasRecovery(){try{return !!localStorage.getItem(RECOVERY);}catch(e){return false;}}
  function serverOn(){return !!(window.MAAT_DASH&&window.MAAT_DASH.request&&window.MAAT_DASH.purchases);}
  function fingerprint(value){if(Array.isArray(value))return '['+value.map(fingerprint).join(',')+']';if(value&&typeof value==='object')return '{'+Object.keys(value).filter(key=>key!=='_sharedBase'&&key!=='updatedAt').sort().map(key=>JSON.stringify(key)+':'+fingerprint(value[key])).join(',')+'}';return JSON.stringify(value);}
  function absorbBrowserCopy(){if(state.absorbed)return;state.absorbed=true;let local=null;try{local=JSON.parse(localStorage.getItem(KEY)||'null');}catch(e){return;}if(!local||!Array.isArray(local.orders))return;const additions=[],movementAdditions=[];(local.orders||[]).forEach(order=>{if(!order||typeof order.id!=='string')return;const found=state.db.orders.find(item=>item.id===order.id);if(!found)additions.push(order);else if(fingerprint(found)!==fingerprint(order))state.conflicts.push({id:order.id,reference:order.reference||order.id,local:order,movement:false});});(local.movements||[]).forEach(move=>{if(!move||typeof move.id!=='string')return;const found=state.db.movements.find(item=>item.id===move.id);if(!found)movementAdditions.push(move);else if(fingerprint(found)!==fingerprint(move))state.conflicts.push({id:move.id,reference:move.sku||move.id,local:move,movement:true});});if(!additions.length&&!movementAdditions.length)return;const result=window.MAAT_DASH.request('POST',window.MAAT_DASH.migrate,{collection:'purchases',orders:additions,movements:movementAdditions});if(result.status<200||result.status>=300){state.storageError='Локальные закупки не перенесены на сервер. Данные на сервере не заменены.';return;}state.revision=result.data.revision;try{state.db=validate(result.data.book);}catch(e){state.storageError='Перенос не применён: '+e.message;}}
  function read(){if(serverOn()){if(state.serverLoaded)return state.db;const result=window.MAAT_DASH.request('GET',window.MAAT_DASH.purchases);if(result.status===401||result.status===403){state.storageError='Список закупок закрыт. Войдите с правами сотрудника.';return empty();}if(result.status<200||result.status>=300){state.storageError='Не удалось прочитать закупки с сервера. Данные не перезаписаны.';return empty();}try{state.db=validate(result.data.book||empty());}catch(e){state.storageError='Серверные закупки не прошли проверку. Данные не перезаписаны. '+e.message;return empty();}state.revision=result.data.revision||0;state.fileConflicts=result.data.conflicts||[];state.serverLoaded=true;absorbBrowserCopy();return state.db;}try{const raw=localStorage.getItem(KEY);return raw?validate(JSON.parse(raw)):empty();}catch(e){state.storageError='Не удалось прочитать сохранённые закупки. Данные не перезаписаны. '+e.message;return empty();}}
  function save(db,recovery=false){validate(db);db.updatedAt=new Date().toISOString();if(serverOn()){const result=window.MAAT_DASH.request('PUT',window.MAAT_DASH.purchases,{baseRevision:state.revision,orders:db.orders,movements:db.movements});if(result.status===409)fail('Записи изменились в другой вкладке. Сохраните введённое в заметку и обновите страницу перед повторным вводом.');if(result.status<200||result.status>=300)fail('Сервер не сохранил запись. Проверьте соединение и повторите.'+(result.data&&result.data.message?' '+result.data.message:''));state.revision=result.data.revision;db.updatedAt=result.data.updatedAt||db.updatedAt;state.db=db;state.storageError='';state.error='';return;}try{const current=localStorage.getItem(KEY);if(!recovery&&current&&JSON.parse(current).updatedAt!==state.db.updatedAt)fail('Записи изменились в другой вкладке. Сохраните введённое в заметку и обновите страницу перед повторным вводом.');if(recovery)localStorage.setItem(RECOVERY,JSON.stringify(state.db));localStorage.setItem(KEY,JSON.stringify(db));}catch(e){if(e.message.includes('другой вкладке'))throw e;fail('Браузер не смог сохранить запись. Освободите место или разрешите хранение данных.');}state.db=db;state.storageError='';state.error='';}
  function conflictHtml(){const rows=state.conflicts||[],files=state.fileConflicts||[];if(!rows.length&&!files.length)return '';const local=rows.map(item=>'<li><strong>'+esc(item.reference)+'</strong> — версия этого браузера отличается от сервера. <button type="button" data-keep-server="'+esc(item.id)+'">Оставить серверную</button> <button type="button" data-take-local="'+esc(item.id)+'">Заменить серверную этой версией</button></li>').join('');const remote=files.map(item=>'<li><strong>'+esc(item.reference||item.id)+'</strong> — серверная версия сохранена'+(item.server?' ('+esc(item.server)+')':'')+'. Повторный перенос её не заменил.</li>').join('');return '<section class="pb-editor"><h3>Конфликтующие версии</h3><ul>'+local+remote+'</ul></section>';}
  function catalog(){return ((window.DASHBOARD||{}).unitEconomics?.groups||[]).flatMap(g=>(g.items||[]).map(l=>({sku:l.article,name:l.name+(g.volume?' · '+g.volume:''),brand:g.brand})));}
  function filtered(row){return (state.entity==='all'||row.entity===state.entity)&&(!state.search||[row.reference,row.supplier,row.warehouse,row.sku,row.name,row.brand,...(row.lines||[]).map(l=>l.sku+' '+l.name+' '+l.brand)].join(' ').toLocaleLowerCase('ru').includes(state.search.toLocaleLowerCase('ru')));}
  function options(values,value){return values.map(([v,label])=>'<option value="'+esc(v)+'"'+(v===value?' selected':'')+'>'+esc(label)+'</option>').join('');}
  function field(label,name,value,type='text',extra=''){return '<label>'+label+'<input name="'+name+'" type="'+type+'" value="'+esc(value==null?'':value)+'" '+extra+'></label>';}
  function table(headers,rows){return '<div class="pb-table-wrap"><table><thead><tr>'+headers.map(h=>'<th>'+h+'</th>').join('')+'</tr></thead><tbody>'+rows.join('')+'</tbody></table></div>';}
  function emptyPanel(title,note,button){return '<div class="pb-empty"><span class="pb-empty-icon" aria-hidden="true">▦</span><h3>'+title+'</h3><p>'+note+'</p>'+(button||'')+'</div>';}
  function notice(message){state.message=message;state.error='';}
  function show(){const root=document.getElementById('pb-root');if(root)mount(root.parentElement,state.view);}
  function newOrder(){return {id:id(),entity:state.entity==='ooo'?'ooo':'ip',date:today(),receivedDate:today(),expectedDate:'',status:'planned',reference:'',supplier:'',warehouse:'Основной склад',currency:'RUB',rateUnits:10000,rateText:'1',deliveryKop:0,deliveryText:'',allocation:'value',note:'',lines:[{sku:'',name:'',brand:'',qty:1,priceMinor:0,priceText:''}]};}
  function editor(){const o=state.editor;if(!o)return '';if(o.kind==='movement')return movementEditor(o);
    return '<section class="pb-editor" id="pb-editor" tabindex="-1"><div class="pb-panel-title"><div><p class="market-eyebrow">КАРТОЧКА ПОСТАВКИ</p><h3>'+ (state.db.orders.some(x=>x.id===o.id)?'Редактировать закупку':'Новая закупка')+'</h3></div><button type="button" class="pb-quiet" data-action="close-editor">Закрыть ✕</button></div><form id="pb-order-form"><div class="pb-form-grid">'+field('Название / номер закупки','reference',o.reference,'text','placeholder="Например, SINKO · ноябрь" maxlength="240"')+field('Поставщик','supplier',o.supplier,'text','placeholder="Компания или фабрика" maxlength="240"')+'<label>Юридическое лицо<select name="entity">'+options([['unknown','Уточнить владельца'],['ip','ИП'],['ooo','ООО']],o.entity)+'</select></label>'+field('Дата закупки','date',o.date,'date','required')+'<label>Статус поставки<select name="status">'+options(Object.entries(statuses),o.status)+'</select></label>'+field('Плановое прибытие','expectedDate',o.expectedDate,'date')+field('Дата фактической приёмки','receivedDate',o.receivedDate,'date',o.status==='received'?'required':'disabled')+field('Склад приёмки','warehouse',o.warehouse,'text','list="pb-warehouses" maxlength="240"')+'</div><div class="pb-price-settings"><label>Валюта товара<select name="currency">'+options([['RUB','Рубли · RUB'],['CNY','Юани · CNY'],['USD','Доллары · USD'],['EUR','Евро · EUR']],o.currency)+'</select></label>'+field('Рублей за 1 '+o.currency,'rate',o.rateText??(o.rateUnits==null?'':String(o.rateUnits/10000)),'text','inputmode="decimal" '+(o.status==='received'?'required ':'')+(o.currency==='RUB'?'readonly':''))+field('Доставка и расходы закупки','delivery',o.deliveryText??(deliveryMinor(o)==null?'':String(deliveryMinor(o)/100)),'text','inputmode="decimal" '+(o.status==='received'?'required ':'')+'placeholder="Сумма доставки"')+'<label>Валюта доставки<select name="deliveryCurrency">'+options(o.currency==='RUB'?[['RUB','Рубли · RUB']]:[['RUB','Рубли · RUB'],[o.currency,'Валюта товара · '+o.currency]],deliveryCurrency(o))+'</select></label>'+'<label>Распределить доставку<select name="allocation">'+options([['value','По стоимости товаров'],['quantity','По количеству товаров']],o.allocation)+'</select></label></div><p class="pb-help">Цена ниже — за одну штуку в выбранной валюте. Доставка указывается за всю закупку в выбранной валюте. Курс — фактический курс оплаты. Без курса сохраняем исходные суммы, а рублёвую себестоимость оставляем для уточнения.</p><div class="pb-table-wrap"><table class="pb-lines"><thead><tr><th>Артикул</th><th>Товар</th><th>Бренд</th><th>Количество</th><th>Цена за шт., '+o.currency+'</th><th aria-label="Действие"></th></tr></thead><tbody>'+o.lines.map((l,i)=>'<tr data-line="'+i+'"><td><input aria-label="Артикул товара '+(i+1)+'" name="sku" list="pb-catalog" value="'+esc(l.sku)+'" '+(l.internalId?'placeholder="Артикул производителя не указан"':'required')+' maxlength="240"></td><td><input aria-label="Название товара '+(i+1)+'" name="name" value="'+esc(l.name)+'" required maxlength="240"></td><td><input aria-label="Бренд товара '+(i+1)+'" name="brand" value="'+esc(l.brand)+'" maxlength="240"></td><td><input aria-label="Количество товара '+(i+1)+'" name="qty" type="number" min="1" step="1" max="10000000" value="'+esc(l.qty)+'" required></td><td><input aria-label="Цена товара '+(i+1)+'" name="price" inputmode="decimal" value="'+esc(l.priceText??(l.priceMinor==null?'':String(l.priceMinor/100)))+'" '+(o.status==='received'?'required':'')+'>'+(Number(l.unitsInPrice)>1?'<small>Цена за '+esc(l.unitsInPrice)+' шт., не за одну</small>':'')+'></td><td><button class="pb-remove" type="button" data-remove-line="'+i+'" aria-label="Убрать товар '+(i+1)+'" '+(o.lines.length===1?'disabled':'')+'>✕</button></td></tr>').join('')+'</tbody></table></div><button type="button" class="pb-outline" data-action="add-line">＋ Ещё товар</button><div id="pb-cost-preview" aria-live="polite"></div><label class="pb-note-field">Примечание<textarea name="note" maxlength="2000" placeholder="Условия поставки, документы, комментарий">'+esc(o.note)+'</textarea></label><p id="pb-form-error" class="pb-error" role="alert"></p><div class="pb-editor-actions"><span>На склад попадут только поставки со статусом «На складе».</span><button class="pb-primary" type="submit">Сохранить закупку</button></div></form></section>';}
  function movementEditor(m){const stocks=ledger(state.db).stock.filter(x=>x.qty>0);return '<section class="pb-editor" id="pb-editor" tabindex="-1"><div class="pb-panel-title"><div><p class="market-eyebrow">СКЛАДСКОЙ УЧЁТ</p><h3>Движение товара</h3></div><button class="pb-quiet" data-action="close-editor">Закрыть ✕</button></div><form id="pb-movement-form"><div class="pb-form-grid"><label>Товар и склад-источник<select name="stock" required><option value="">Выберите остаток</option>'+stocks.map(b=>'<option value="'+esc(b.key)+'"'+(b.key===m.stock?' selected':'')+'>'+esc(entityName(b.entity)+' · '+b.warehouse+' · '+b.sku+' — '+b.name+' · '+b.qty+' шт.')+'</option>').join('')+'</select></label><label>Операция<select name="type">'+options(Object.entries(types),m.type||'issue')+'</select></label>'+field('Количество, шт.','qty',m.qty||'','number','required min="1" step="1"')+field('Дата операции','date',m.date||today(),'date','required max="'+today()+'"')+field('Склад назначения (для перемещения)','target',m.target||'','text','list="pb-warehouses"')+field('Основание / куда отгружаем','note',m.note||'','text','placeholder="Например, поставка WB ИП" maxlength="2000"')+'</div><p class="pb-help">Стоимость списания и перемещения рассчитывается по средней себестоимости на дату операции. Остатки меняются в этом складском журнале.</p><p class="pb-error" id="pb-form-error" role="alert"></p><div class="pb-editor-actions"><span>Отгрузка на площадку уменьшает остаток вашего склада.</span><button class="pb-primary" type="submit">Сохранить движение</button></div></form></section>';}
  function expenseDetail(o){return o.expenses?.length?'<section class="pb-order-detail"><h4>Расходы поставки</h4>'+table(['Дата','Статья расхода','Сумма'],o.expenses.map(e=>'<tr><td>'+day(e.date)+'</td><td>'+esc(e.label)+'</td><td>'+money(e.amountKop)+'</td></tr>'))+'<p class="pb-help">Итого '+money(o.expenses.reduce((n,e)=>n+e.amountKop,0))+'. Включены в себестоимость партии один раз.</p></section>':'';}
  function orderDetail(o){const f=fullCost(o);return '<details class="pb-order-detail"><summary>Состав и себестоимость · '+o.lines.length+' поз.</summary>'+table(['Товар / артикул','Количество','Закупка / шт., RUB','Себестоимость с расходами / шт., RUB','Что учтено'],f.lines.map(l=>'<tr><td><strong>'+esc(l.name)+'</strong><small>'+esc(l.sku)+' · '+esc(l.brand)+' · '+nativeMoney(l.priceMinor,o.currency)+'/шт.</small></td><td>'+num(l.qty)+'</td><td><b>'+money(l.purchaseUnitKop)+'</b></td><td><b>'+money(l.fullUnitKop)+'</b><small>по учтённым статьям · расчёт</small></td><td>'+(l.preparation?esc(l.preparation.source)+'<small>Подготовка: '+money(l.preparation.knownKop)+'/шт.; '+l.preparation.parts.map(p=>esc(p.label)+': '+(p.excluded?'не применяется':money(p.amountKop))).join('; ')+'</small>'+(l.preparation.missing.length?'<small>Уточнить: '+esc(l.preparation.missing.join(', '))+'</small>':''):'Нет однозначной модели подготовки')+'<small>Доставка и расходы партии: '+money(l.shippingKop)+' на строку</small></td></tr>'))+'<p class="pb-help">Закупка = цена за штуку × курс '+(o.rateUnits==null?'не указан':num(o.rateUnits/10000)+' ₽ за 1 '+o.currency)+'. Расходы партии распределены '+(o.allocation==='value'?'по стоимости':'по количеству')+' товаров. Общая себестоимость дополнительно включает известные расходы подготовки к продаже из действующей модели. Плановая подготовка не увеличивает складскую стоимость принятого товара и не списывается как оплаченный расход.</p>'+(o.note?'<p>'+esc(o.note)+'</p>':'')+'</details>';}
  function partialGoods(o) {
    const priced = o.lines.filter(l => l.priceMinor != null);
    if (!priced.length || priced.length === o.lines.length) return null;
    const knownMinor = priced.reduce((n, l) => safe(n + safe(l.qty * l.priceMinor)), 0);
    const rate = o.currency === 'RUB' ? 10000 : o.rateUnits;
    const rub = Number.isSafeInteger(rate) && rate > 0
      ? money(roundRatio(BigInt(knownMinor) * BigInt(rate), 10000n))
      : '— ₽';
    return {native: nativeMoney(knownMinor, o.currency), rub, priced: priced.length, total: o.lines.length};
  }
  function orderCard(o) {
    const c = cost(o), partial = partialGoods(o);
    const brands = [...new Set(o.lines.map(line => line.brand).filter(Boolean))];
    const brand = brands.join(' / ') || 'Закупка';
    const reference = (o.reference || '').startsWith(brand + ' · ')
      ? o.reference.slice(brand.length + 3) : o.reference;
    const arrival = o.status === 'received' ? 'Принято ' + day(o.receivedDate)
      : o.expectedDate ? 'Ожидаем ' + day(o.expectedDate) : 'Дата прибытия не указана';
    const rate = o.currency === 'RUB' ? ''
      : o.rateUnits == null ? 'Курс оплаты не указан' : num(o.rateUnits / 10000) + ' ₽ за 1 ' + o.currency;
    return '<article class="pb-order pb-compact-order">'
      + '<div class="pb-compact-meta"><time datetime="' + esc(o.shippedDate || o.date) + '">' + (o.shippedDate ? 'Отправлено ' : '') + day(o.shippedDate || o.date) + '</time>'
      + '<span class="pb-badge ' + o.status + '">' + statuses[o.status] + '</span></div>'
      + '<h4>' + esc(brand) + '</h4>'
      + '<p class="pb-compact-reference">' + esc(reference || 'Закупка от ' + day(o.date)) + '</p>'
      + '<p class="pb-compact-arrival">' + arrival + ' <span>· ' + num(c.qty) + ' шт. · ' + o.lines.length + ' поз.</span></p>'
      + (o.packingList ? '<p class="pb-compact-arrival">' + num(o.packingList.cartons) + ' коробок · ' + num(o.packingList.grossKg) + ' кг брутто · ' + num(o.packingList.cbm) + ' м³ по листу</p>' : '')
      + '<div class="pb-compact-values"><div><small>Закупка товара</small>'
      + '<strong>' + (partial ? 'от ' + partial.native : nativeMoney(c.nativeGoodsMinor, o.currency)) + '</strong>'
      + (o.currency !== 'RUB' ? '<b>' + (partial ? 'от ' + partial.rub : (c.goods == null ? '— ₽' : money(c.goods))) + '</b><small>' + rate + '</small>' : '')
      + (partial ? '<small>Предварительно по прайсу: ' + partial.priced + ' из ' + partial.total + ' позиций; оставшиеся цены уточняются. Не итог инвойса.</small>' : '')
      + '</div><div><small>Доставка и расходы</small><strong>' + displayDelivery(o,c) + '</strong>'
      + (o.expenses || []).map(e => '<small>' + esc(e.label) + ' · ' + money(e.amountKop) + '</small>').join('')
      + (o.billableWeightKg > 0 && c.delivery != null
        ? '<small>' + num(o.billableWeightKg) + ' кг · ' + money(Math.round(c.delivery / o.billableWeightKg)) + '/кг</small>' : '')
      + '</div></div>'
      + '<div class="pb-compact-total"><span>Товар + расходы</span><strong>' + orderTotal(o,c) + '</strong></div>'
      + o.lines.filter(line => line.stockPending).map(line => '<p class="pb-help">' + esc(line.sku)
        + ' · ' + num(line.qty) + ' шт. на сверке складского остатка.</p>').join('')
      + '<details class="pb-order-detail pb-compact-details"><summary>Расходы поставки</summary>'
      + '<p>' + esc(o.supplier || 'Поставщик не указан') + ' · ' + esc(entityName(o.entity))
      + ' · ' + esc(o.warehouse || 'Склад приёмки не указан') + '</p>'
      + (expenseDetail(o) || '<p>Доставка и расходы: ' + displayDelivery(o,c) + '. Разбивка по статьям не внесена.</p>')
      + '</details>'
      + '<div class="pb-compact-details">' + orderDetail(o).replace('</summary>', '</summary>' + costComparison(o)) + '</div>'
      + '<div class="pb-order-actions"><button class="pb-outline" data-edit-order="' + esc(o.id) + '">Редактировать</button>'
      + (o.status !== 'received' && !o.archived ? '<button class="pb-outline" data-receive="' + esc(o.id) + '">Принять на склад</button>' : '')
      + '<button class="pb-quiet" data-archive="' + esc(o.id) + '">' + (o.archived ? 'Вернуть из архива' : 'В архив') + '</button></div></article>';
  }
  function orderBrand(order) {
    const keys = order.lines.map(({brand}) => {
      const name = String(brand || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z]/g, '');
      if (name.includes('mocheqi')) return 'mocheqi';
      if (name.includes('kerastase')) return 'kerastase';
      if (name.includes('loreal')) return 'loreal';
      if (/^(sinko|sinco)(styling)?$/.test(name)) return 'sinko';
      return 'other';
    });
    return keys.every(key => key === keys[0]) ? keys[0] : 'other';
  }
  function ordersView() {
    const orders = state.db.orders.filter(o => filtered(o)
      && (state.status === 'archived' ? o.archived : !o.archived)
      && (!statuses[state.status] || o.status === state.status))
      .sort((a,b) => a.date.localeCompare(b.date));
    const heading = '<div class="pb-section-heading"><div><h3>Закупки и поставки</h3><p>По дате закупки, от ранних к поздним.</p></div>'
      + '<label class="pb-filter-label">Показать<select id="pb-status">'
      + options([['active','Все активные'],...Object.entries(statuses),['archived','Архив']],state.status)
      + '</select></label></div>';
    const groups = [
      ['sinko', 'SINKO STYLING'],
      ['mocheqi', 'MOCHEQI'],
      ['kerastase', 'Kérastase'],
      ['loreal', 'L’Oréal'],
    ];
    const other = orders.filter(order => orderBrand(order) === 'other');
    if (other.length) groups.push(['other', 'Другие бренды']);
    const selected = groups.some(([key]) => key === state.orderBrand) ? state.orderBrand : 'sinko';
    const tabs = '<div class="pb-brand-switch" role="group" aria-label="Бренд поставки">'
      + groups.map(([key, label]) => '<button type="button" class="pb-outline" data-order-brand="' + key
        + '" aria-pressed="' + (selected === key) + '"><strong>' + label + '</strong><small>Поставок: '
        + orders.filter(order => orderBrand(order) === key).length + '</small></button>').join('') + '</div>';
    const visible = orders.filter(order => orderBrand(order) === selected);
    return heading + tabs + (visible.length
      ? '<div class="pb-order-grid">' + visible.map(orderCard).join('') + '</div>'
      : emptyPanel('Поставок по этому бренду нет', 'Здесь появятся поставки выбранного бренда с учётом текущих фильтров.', ''));
  }
  function articleCell(row){const article=row.article!=null?row.article:(row.sku||'');return (article?esc(article):'—')+(!article&&row.internalId?'<small>Артикул не указан · внутренний ID '+esc(row.internalId)+'</small>':'');}
  function foldSku(value){return String(value||'').toLocaleLowerCase('ru').replace(/с/g,'s').replace(/c/g,'s').replace(/[\s\-–—_./]/g,'');}
  function mocheqiSelection(order, search, box){
    const priced=cost(order);
    const all=priced.lines.map(l=>({...l,costKop:l.goodsKop}));
    const query=String(search||'').trim().toLocaleLowerCase('ru');
    const wanted=String(box||'all');
    const visible=all.filter(l=>{
      if(wanted!=='all'&&String(l.box)!==wanted)return false;
      if(!query)return true;
      if(String(l.name||'').toLocaleLowerCase('ru').includes(query))return true;
      const folded=foldSku(query);
      const aliases=Array.isArray(l.searchAliases)?l.searchAliases:[];
      return folded&&[l.sku,l.internalId,...aliases].map(foldSku).join(' ').includes(folded);
    });
    const sum=rows=>rows.reduce((n,l)=>({qty:n.qty+l.qty,costKop:n.costKop+(l.costKop||0)}),{qty:0,costKop:0});
    const boxes=[1,2,3].map(n=>{const rows=visible.filter(l=>l.box===n);return {box:n,...sum(rows),rows};});
    const groups=new Map();
    all.forEach(l=>{
      const id=(l.sku&&String(l.sku).trim())||l.internalId||l.name;
      const key=id+'\n'+String(l.volumeMl);
      if(!groups.has(key))groups.set(key,{sku:l.sku||'',internalId:l.internalId||'',names:[],volumeMl:l.volumeMl,qty:0,costKop:0,boxes:[],lineCount:0});
      const g=groups.get(key);
      if(!g.names.includes(l.name))g.names.push(l.name);
      g.qty+=l.qty;g.costKop+=l.costKop||0;g.lineCount++;
      if(!g.boxes.includes(l.box))g.boxes.push(l.box);
    });
    return {all,visible,boxes,totals:{...sum(all),lines:all.length},visibleTotals:{...sum(visible),lines:visible.length},summary:[...groups.values()]};
  }
  function mocheqiCSV(lines){const clean=v=>{let s=String(v??'');if(/^[=+\-@\t\r]/.test(s))s="'"+s;return '"'+s.replace(/"/g,'""')+'"';};const header=['Коробка','SKU','Товар','Объём','Количество','Закупочная цена','Единиц в закупочной цене','Стоимость строки'];const body=lines.map(l=>[l.box,l.sku||'',l.name,l.volumeMl==null?'':l.volumeMl+' мл',l.qty,(l.priceMinor/100).toFixed(2),l.unitsInPrice==null?1:l.unitsInPrice,((l.costKop!=null?l.costKop:l.goodsKop)/100).toFixed(2)]);return '\ufeff'+[header,...body].map(r=>r.map(clean).join(';')).join('\r\n');}
  function mocheqiRow(l){const aliases=Array.isArray(l.searchAliases)&&l.searchAliases.length?'<small>Также ищется как '+esc(l.searchAliases.join(', '))+'</small>':'';const sku=l.sku?esc(l.sku)+aliases:(l.internalId?'—<small>Артикул не указан · внутренний ID '+esc(l.internalId)+'</small>':'—');return '<tr><td>'+esc(l.box)+'</td><td>'+sku+'</td><td><strong>'+esc(l.name)+'</strong>'+(l.lineNote?'<small>'+esc(l.lineNote)+'</small>':'')+'</td><td>'+esc(l.volumeMl)+' мл</td><td>'+num(l.qty)+'</td><td>'+whMoney(l.priceMinor)+'</td><td>'+num(l.unitsInPrice==null?1:l.unitsInPrice)+'</td><td><b>'+whMoney(l.costKop)+'</b></td></tr>';}
  function mocheqiView(){
    const file=state.canonicalMocheqi;
    const local=state.db&&state.db.orders.find(o=>o.id===MOCHEQI_ID);
    const order=file||local;
    if(!order)return emptyPanel('Загружаем склад MOCHEQI — Римский проезд','Общий файл поставки подключается к журналу закупок. Повторное открытие не прибавляет количество.','');
    const model=mocheqiSelection(order,state.search,state.box);
    const drift=file&&local&&fingerprint(file.lines)!==fingerprint(local.lines);
    const filters=['all','1','2','3'].map(value=>{const label=value==='all'?'Все коробки':'Коробка №'+value;return '<button type="button" class="pb-outline" data-box="'+value+'" aria-pressed="'+(state.box===value)+'">'+label+'</button>';}).join('');
    const boxes=model.boxes.filter(b=>b.rows.length).map(b=>'<details class="pb-box" open><summary>Коробка №'+b.box+' · '+num(b.qty)+' шт. · '+whMoney(b.costKop)+'</summary>'+table(['Коробка','SKU','Товар','Объём','Количество','Закупочная цена','Единиц в закупочной цене','Стоимость строки'],b.rows.map(mocheqiRow))+'</details>').join('');
    const summary=table(['Коробки','SKU','Товар','Объём','Количество','Стоимость'],model.summary.map(g=>'<tr><td>'+g.boxes.map(n=>'№'+n).join(', ')+'</td><td>'+(g.sku?esc(g.sku):(g.internalId?'—<small>Артикул не указан · '+esc(g.internalId)+'</small>':'—'))+'</td><td>'+esc(g.names.join(' · '))+'</td><td>'+esc(g.volumeMl)+' мл</td><td>'+num(g.qty)+'</td><td><b>'+whMoney(g.costKop)+'</b></td></tr>'));
    const journal=(order.corrections||[]).map(c=>'<tr><td>'+day(c.date)+'</td><td>№'+esc(c.box)+'</td><td>'+esc(c.sku||'—')+'</td><td>'+esc(c.name)+'</td><td>'+esc(c.note)+'</td></tr>').join('');
    const questions=(order.questions||[]).map(q=>'<li>'+esc(q.text)+'</li>').join('');
    const filtered=state.search||state.box!=='all';
    return '<div class="pb-wh"><div class="pb-section-heading"><div><h3>MOCHEQI — Римский проезд</h3><p>Дата корректировки данных: '+day(order.correctionDate||order.receivedDate)+'. Закупочная стоимость содержимого, без доставки других поставок.</p></div><button type="button" class="pb-outline" data-action="mocheqi-csv" '+(model.visible.length?'':'disabled')+'>Скачать CSV</button></div>'
      +'<div class="pb-wh-kpis"><article><span>Дата корректировки</span><strong>'+day(order.correctionDate||order.receivedDate)+'</strong></article><article><span>Количество</span><strong>'+num(model.totals.qty)+' <small>шт.</small></strong></article><article><span>Закупочная стоимость</span><strong>'+whMoney(model.totals.costKop)+'</strong></article><article><span>Строк в файле</span><strong>'+num(model.totals.lines)+'</strong></article></div>'
      +(filtered?'<p class="pb-help">В текущем отборе: '+num(model.visibleTotals.qty)+' шт. · '+whMoney(model.visibleTotals.costKop)+'. Итог склада выше не меняется.</p>':'')
      +(drift?'<p class="pb-error" role="alert">В этом браузере карточка поставки отличается от общего файла. На экране показан общий файл, повторный приход не создаётся.</p>':'')
      +'<div class="pb-wh-filters" role="group" aria-label="Фильтр по коробкам">'+filters+'</div>'
      +'<p class="pb-wh-scroll-hint">На телефоне таблицу можно листать вбок. Кнопки остаются на экране.</p>'
      +(boxes||emptyPanel('В этом отборе нет строк','Смените коробку или очистите поиск.',''))
      +'<section class="pb-wh-summary"><h3>Сводка одинаковых товаров</h3><p class="pb-help">Одинаковые товары из разных коробок собраны здесь. Эта сводка не прибавляется к итогу склада повторно.</p>'+summary+'</section>'
      +'<details class="pb-order-detail" open><summary>Журнал корректировок 03.12.2026</summary>'+(journal?table(['Дата','Коробка','SKU','Товар','Что уже учтено'],journal.split('</tr>').filter(Boolean).map(r=>r+'</tr>')):'<p>Записей нет.</p>')+'<p class="pb-help">Правки уже внесены в CSV. Коробка №1 и коробка №3, включая шампунь «Ши» 738 мл в коробке №3, повторно не уменьшались.</p></details>'
      +'<section class="pb-wh-report"><h3>Внутренний отчёт</h3><ul>'+questions+'</ul><p>Данные хранятся в общем файле поставки <code>purchase-receipt-mocheqi-rimskiy-2026-12-03.json</code>. Источник количеств и цен: <code>purchase-source/MOCHEQI_Rimskiy_2026-12-03_corrected.csv</code>. Резервная копия прежних закупок: <code>backups/warehouse-2026-12-03/</code>.</p><p>Поставка SINKO на склад «Римский проезд» в этот склад не входит и не изменялась. Остатки WB и Ozon не подставлялись. Повторный импорт находит ту же поставку по номеру и не удваивает количество.</p></section></div>';
  }
  function stockView(model){const rows=model.stock.filter(b=>filtered(b)&&b.qty>0).sort((a,b)=>a.name.localeCompare(b.name,'ru'));return '<div class="pb-section-heading"><div><h3>Остатки на ваших складах</h3><p>По внесённым приёмкам, отгрузкам и списаниям. ИП и ООО учитываются отдельно.</p></div><button class="pb-outline" data-action="stock-csv" '+(!rows.length?'disabled':'')+'>Скачать остатки CSV</button></div>'+(!rows.length?emptyPanel('На складе пока нет принятых товаров','Создайте закупку и отметьте фактическую приёмку. Начальные остатки также можно внести отдельной закупкой.','<button class="pb-primary" data-action="new-order">＋ Внести закупку / начальный остаток</button>'):table(['Товар','Артикул','Владелец / склад','В наличии','Товар + расходы / шт.','Стоимость остатка',''],rows.map(b=>'<tr><td><strong>'+esc(b.name)+'</strong><small>'+esc(b.brand)+'</small></td><td>'+articleCell(b)+'</td><td>'+entityName(b.entity)+'<small>'+esc(b.warehouse)+'</small></td><td><b>'+num(b.qty)+' шт.</b></td><td>'+money(b.unitKop)+'</td><td><b>'+money(b.valueKop)+'</b></td><td><button class="pb-outline" data-issue="'+esc(b.key)+'">Движение</button></td></tr>')))+'<p class="pb-help">Средняя себестоимость пересчитывается при новых приёмках. Округление за штуку — до копейки; стоимость партии хранится точно. Остатки маркетплейсов доступны в разделах площадок.</p>';}
  function movementView(model){const rows=model.history.filter(filtered).slice().reverse(),voids=state.db.movements.filter(m=>m.voided&&filtered(m));return '<div class="pb-section-heading"><div><h3>Журнал движений</h3><p>Приёмки формируются из закупок. Отгрузки, списания и перемещения вы вносите здесь.</p></div><button class="pb-outline" data-action="new-movement">＋ Движение</button></div>'+(!rows.length?emptyPanel('Движений пока нет','Первая приёмка автоматически появится после сохранения поставки со статусом «На складе».'):table(['Дата','Операция','Товар','Владелец / склад','Количество','Стоимость','Основание / действие'],rows.map(r=>'<tr><td>'+day(r.date)+'</td><td><span class="pb-badge '+(r.type==='receipt'?'received':'')+'">'+(r.type==='receipt'?'Приёмка':types[r.type])+'</span></td><td>'+articleCell(r)+'<small>'+esc(r.name)+'</small></td><td>'+entityName(r.entity)+' · '+esc(r.warehouse)+(r.target?'<small>→ '+esc(r.target)+'</small>':'')+'</td><td class="'+(r.qty>0?'pb-positive':'')+'">'+(r.qty>0?'+':'')+num(r.qty)+'</td><td>'+money(r.costKop)+'</td><td>'+esc(r.reference||r.note||'—')+(r.type!=='receipt'?'<br><button class="pb-quiet" data-void="'+esc(r.id)+'">Отменить движение</button>':'')+'</td></tr>')))+(voids.length?'<details class="pb-order-detail"><summary>Отменённые движения · '+voids.length+'</summary><p>Сохранены в истории и не влияют на остаток.</p>'+table(['Дата','Артикул','Операция','Количество'],voids.map(m=>'<tr><td>'+day(m.date)+'</td><td>'+esc(m.sku)+'</td><td>'+types[m.type]+'</td><td>'+num(m.qty)+'</td></tr>'))+'</details>':'');}
  function mount(container,view){if(!state.db)state.db=read();state.view=['stock','movements','mocheqi-rimskiy'].includes(view)?view:'orders';let model;try{model=ledger(state.db);}catch(e){state.error=e.message;model=ledger(empty());}const orders=state.db.orders.filter(o=>(state.entity==='all'||o.entity===state.entity)&&!o.archived),stock=model.stock.filter(b=>(state.entity==='all'||b.entity===state.entity)&&b.qty>0),inTransit=orders.filter(o=>o.status==='transit'),received=state.db.orders.filter(o=>(state.entity==='all'||o.entity===state.entity)&&o.status==='received');
    container.innerHTML='<div class="pb-page" id="pb-root"><div class="pb-heading"><div><p class="market-eyebrow">MAAT DISTRIBUTION / ЗАКУПКИ И СКЛАД</p><h2>'+(state.view==='mocheqi-rimskiy'?'MOCHEQI — Римский проезд':'От закупки — к себестоимости')+'</h2><p>'+(state.view==='mocheqi-rimskiy'?'Начальные остатки трёх коробок по исправленному файлу от 03.12.2026.':'Стоимость товара, доставка и количество — в одном месте.')+'</p></div><button class="pb-primary" data-action="new-order">＋ Новая закупка</button></div><div class="pb-storage"><span>'+(state.view==='mocheqi-rimskiy'?'Остатки этого склада читаются из общего файла поставки и совпадают на телефоне и компьютере · ':(serverOn()?'Записи хранятся на сервере и открываются после входа · ':'Записи сохраняются в этом браузере · '))+(state.db.updatedAt?'сохранено '+new Date(state.db.updatedAt).toLocaleString('ru-RU'):'сделайте первую запись')+'</span><div><button data-action="backup">Сохранить копию</button><button data-action="import">Добавить поставку из файла</button><button data-action="import">Восстановить копию</button>'+(hasRecovery()?'<button data-action="undo-import">Отменить восстановление</button>':'')+'</div></div>'+(state.storageError?'<p class="pb-error" role="alert">'+esc(state.storageError)+'</p>':'')+'<p class="pb-message" role="status">'+esc(state.message)+'</p>'+(state.error?'<p class="pb-error" role="alert">'+esc(state.error)+'</p>':'')+conflictHtml()+'<div class="pb-kpis"><article><span>Товаров на складе</span><strong>'+num(stock.reduce((n,b)=>n+b.qty,0))+' <small>шт.</small></strong><p>'+stock.length+' позиций по складам</p></article><article class="primary"><span>Стоимость остатка</span><strong>'+money(stock.reduce((n,b)=>safe(n+b.valueKop),0))+'</strong><p>Товар + распределённая доставка</p></article><article><span>Поставки в пути</span><strong>'+inTransit.length+'</strong><p>'+money(inTransit.some(o=>cost(o).total==null)?null:inTransit.reduce((n,o)=>safe(n+cost(o).total),0))+' · ожидаем '+num(inTransit.reduce((n,o)=>n+cost(o).qty,0))+' шт.</p></article><article><span>Расходы принятых закупок</span><strong>'+money(received.reduce((n,o)=>safe(n+cost(o).delivery),0))+'</strong><p>Уже включена в себестоимость</p></article></div>'+(window.WholesaleLeads?window.WholesaleLeads.homeCard():'')+(window.DirectOrders?window.DirectOrders.homeCard():'')+'<div class="pb-toolbar"><nav aria-label="Закупки и склад">'+[['orders','Закупки','#purchases'],['stock','Склад','#purchases/stock'],['movements','Движения','#purchases/movements'],['mocheqi-rimskiy','MOCHEQI — Римский','#purchases/mocheqi-rimskiy']].map(([v,label,url])=>'<a href="'+url+'" '+(state.view===v?'aria-current="page"':'')+'>'+label+'</a>').join('')+'</nav><div><label class="pb-sr" for="pb-entity">Владелец товара</label><select id="pb-entity">'+options([['all','Все владельцы'],['ip','Только ИП'],['ooo','Только ООО'],['unknown','Владелец не указан']],state.entity)+'</select><label class="pb-sr" for="pb-search">Поиск закупок и товаров</label><input id="pb-search" type="search" value="'+esc(state.search)+'" placeholder="'+(state.view==='mocheqi-rimskiy'?'Название или артикул, например S112':'Товар, артикул, поставщик…')+'"></div></div>'+editor()+'<div id="pb-list">'+(state.view==='orders'?ordersView():state.view==='stock'?stockView(model):state.view==='mocheqi-rimskiy'?mocheqiView():movementView(model))+'</div><details class="pb-calculation"><summary>Как считаем себестоимость и остатки</summary><p>Стоимость партии = цена товара × количество × курс оплаты + доставка. Доставка распределяется по стоимости или количеству товаров, как указано в карточке закупки.</p><p>Остаток пополняют только принятые поставки. Отгрузка и списание уменьшают его по средней стоимости на дату операции. Перемещение сохраняет стоимость товара и меняет склад. Покупки, приёмки и движения ИП и ООО не смешиваются.</p><p>Себестоимость этого журнала включает только введённый товар и доставку. Для финансовой прибыли дополнительно нужны комиссии, налоги и другие расходы. Поставки из подготовленных документов добавляются автоматически. Личные правки и движения сохраняются в этом браузере: сохраните копию для переноса на другое устройство.</p></details><input id="pb-file" type="file" accept="application/json,.json" hidden><datalist id="pb-catalog">'+catalog().map(p=>'<option value="'+esc(p.sku)+'">'+esc(p.name)+'</option>').join('')+'</datalist><datalist id="pb-warehouses">'+[...new Set(['Основной склад',...state.db.orders.map(o=>o.warehouse).filter(Boolean),...state.db.movements.map(m=>m.target).filter(Boolean)])].map(w=>'<option value="'+esc(w)+'"></option>').join('')+'</datalist></div>';bind(container);preview();}
  function collect(form){let o=state.editor;['reference','supplier','entity','date','expectedDate','status','receivedDate','warehouse','currency','deliveryCurrency','allocation','note'].forEach(k=>{if(form.elements[k])o[k]=form.elements[k].value;});o.rateText=form.elements.rate.value;o.deliveryText=form.elements.delivery.value;o.lines=[...form.querySelectorAll('[data-line]')].map(tr=>({...o.lines[Number(tr.dataset.line)],sku:tr.querySelector('[name=sku]').value,name:tr.querySelector('[name=name]').value,brand:tr.querySelector('[name=brand]').value,qty:tr.querySelector('[name=qty]').value,priceText:tr.querySelector('[name=price]').value}));return o;}
  function normalOrder(draft){const o=structuredClone(draft);o.reference=o.reference.trim();o.supplier=o.supplier.trim();o.warehouse=o.warehouse.trim();o.note=o.note.trim();o.rateUnits=o.currency==='RUB'?10000:String(o.rateText||'').trim()?fixed(o.rateText,4,'Курс'):null;o.deliveryCurrency=o.deliveryCurrency||'RUB';const optionalAmount=(value,label)=>o.status!=='received'&&!String(value??'').trim()?null:fixed(value,2,label);o.deliveryMinor=optionalAmount(o.deliveryText,'Доставка');o.deliveryKop=o.deliveryCurrency==='RUB'?o.deliveryMinor:o.deliveryMinor==null||o.rateUnits==null?null:roundRatio(BigInt(o.deliveryMinor)*BigInt(o.rateUnits),10000n);o.lines=o.lines.map(l=>({...l,sku:l.sku.trim(),name:l.name.trim(),brand:l.brand.trim(),qty:integer(l.qty,'Количество'),priceMinor:optionalAmount(l.priceText,'Цена товара')}));if(o.expenses&&(o.deliveryCurrency!=='RUB'||o.expenses.reduce((n,e)=>n+e.amountKop,0)!==o.deliveryMinor))delete o.expenses;delete o.kind;delete o.rateText;delete o.deliveryText;o.lines.forEach(l=>delete l.priceText);return o;}
  function preview(){const form=document.getElementById('pb-order-form'),target=document.getElementById('pb-cost-preview');if(!form||!target)return;try{const o=normalOrder(collect(form)),c=cost(o);target.innerHTML='<div class="pb-cost-preview"><span>Товар <b>'+displayGoods(o,c)+'</b></span><span>Доставка и расходы <b>'+displayDelivery(o,c)+'</b></span><span>Всего <strong>'+orderTotal(o,c)+'</strong></span><span>Количество <b>'+num(c.qty)+' шт.</b></span></div><div class="pb-preview-units">'+c.lines.filter(l=>l.sku||l.name).map(l=>'<span>'+esc(l.sku||l.name)+' <b>'+(l.unitKop==null?nativeMoney(l.nativeUnitMinor,o.currency):money(l.unitKop))+'/шт.</b></span>').join('')+'</div>';}catch(e){target.innerHTML='<p class="pb-help">Итог появится после заполнения количества, цены, доставки и курса.</p>';}}
  function download(name,type,data){const url=URL.createObjectURL(new Blob([data],{type})),a=document.createElement('a');a.href=url;a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(url),5000);}
  function stockCSV(rows){const clean=v=>{let s=String(v??'');if(/^[=+\-@\t\r]/.test(s))s="'"+s;return '"'+s.replace(/"/g,'""')+'"';};return '\ufeff'+[['Артикул','Товар','Бренд','Владелец','Склад','Количество','Себестоимость за шт., RUB','Стоимость остатка, RUB'],...rows.map(b=>[b.sku,b.name,b.brand,entityName(b.entity),b.warehouse,b.qty,b.unitKop==null?'':(b.unitKop/100).toFixed(2),(b.valueKop/100).toFixed(2)])].map(r=>r.map(clean).join(';')).join('\r\n');}
  function commitOrder(order){const db=structuredClone(state.db),i=db.orders.findIndex(o=>o.id===order.id);if(i<0)db.orders.push(order);else db.orders[i]=order;save(db);state.editor=null;notice('Закупка сохранена'+(order.status==='received'?' и учтена на складе.':'.'));show();}
  function bind(container){const root=container.querySelector('#pb-root');root.querySelector('#pb-entity').onchange=e=>{state.entity=e.target.value;show();};root.querySelector('#pb-search').onchange=e=>{state.search=e.target.value;show();};const status=root.querySelector('#pb-status');if(status)status.onchange=e=>{state.status=e.target.value;show();};
    root.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;try{const action=b.dataset.action;if(b.dataset.box){state.box=b.dataset.box;show();const boxBtn=container.querySelector('[data-box="'+state.box+'"]');if(boxBtn)boxBtn.focus();return;}if(b.dataset.orderBrand){state.orderBrand=b.dataset.orderBrand;show();container.querySelector('[data-order-brand="'+state.orderBrand+'"]').focus();return;}if(b.dataset.keepServer){state.conflicts=(state.conflicts||[]).filter(item=>item.id!==b.dataset.keepServer);notice('Серверная версия оставлена.');show();return;}if(b.dataset.takeLocal){const item=(state.conflicts||[]).find(entry=>entry.id===b.dataset.takeLocal);if(!item)return;const db=structuredClone(state.db),list=item.movement?db.movements:db.orders,index=list.findIndex(row=>row.id===item.id);if(index<0)list.push(item.local);else list[index]=item.local;save(db);state.conflicts=state.conflicts.filter(entry=>entry.id!==item.id);notice('Выбранная версия записана на сервер.');show();return;}if(action==='new-order'){if(state.editor)fail('Сохраните или закройте открытую карточку перед созданием новой закупки.');state.editor=newOrder();state.message='';show();document.getElementById('pb-editor').focus();}if(action==='close-editor'){state.editor=null;show();}if(action==='add-line'){collect(document.getElementById('pb-order-form'));state.editor.lines.push({sku:'',name:'',brand:'',qty:1,priceText:''});show();}if(b.dataset.removeLine!=null){collect(document.getElementById('pb-order-form'));state.editor.lines.splice(Number(b.dataset.removeLine),1);show();}if(b.dataset.editOrder){state.message='';state.editor=structuredClone(state.db.orders.find(o=>o.id===b.dataset.editOrder));show();document.getElementById('pb-editor').focus();}if(b.dataset.receive){const o=structuredClone(state.db.orders.find(o=>o.id===b.dataset.receive));o.status='received';o.receivedDate=today();state.editor=o;notice('Проверьте фактически полученное количество и сохраните приёмку.');show();document.getElementById('pb-editor').focus();}if(b.dataset.archive){const db=structuredClone(state.db),o=db.orders.find(o=>o.id===b.dataset.archive);o.archived=!o.archived;save(db);notice(o.archived?'Закупка скрыта в архиве. Её приёмка и остатки сохранены.':'Закупка возвращена из архива.');show();}if(action==='new-movement'||b.dataset.issue){state.message='';state.editor={kind:'movement',stock:b.dataset.issue||'',type:'issue',date:today()};show();document.getElementById('pb-editor').focus();}if(b.dataset.void){const db=structuredClone(state.db);db.movements.find(m=>m.id===b.dataset.void).voided=true;save(db);notice('Движение отменено. Остаток пересчитан, запись сохранена в истории.');show();}if(action==='backup'){download('MA-zakupki-'+today()+'.json','application/json',JSON.stringify(state.db,null,2));notice('Копия скачана. Она содержит закупки и движения всех складов ИП и ООО.');show();}if(action==='stock-csv')download('MA-sklad-'+today()+'.csv','text/csv;charset=utf-8',stockCSV(ledger(state.db).stock.filter(b=>filtered(b)&&b.qty>0)));if(action==='mocheqi-csv'){const order=state.canonicalMocheqi||(state.db&&state.db.orders.find(o=>o.id===MOCHEQI_ID));if(!order)fail('Файл склада ещё не загружен.');const rows=mocheqiSelection(order,state.search,state.box).visible;download('MOCHEQI-Rimskiy-'+today()+'.csv','text/csv;charset=utf-8',mocheqiCSV(rows));notice('CSV совпадает со строками, которые сейчас на экране. Сводка в файл не входит, чтобы итог не удвоился.');show();}if(action==='import')root.querySelector('#pb-file').click();if(action==='undo-import'){const old=JSON.parse(localStorage.getItem(RECOVERY));save(old);localStorage.removeItem(RECOVERY);state.editor=null;notice('Восстановление отменено. Возвращены предыдущие записи.');show();}}catch(error){state.error=error.message;show();}});
    const form=root.querySelector('#pb-order-form');if(form){form.addEventListener('input',()=>{collect(form);preview();});form.addEventListener('change',e=>{collect(form);if(['currency','status'].includes(e.target.name)){if(e.target.name==='currency')state.editor.rateText=e.target.value==='RUB'?'1':'';show();}if(e.target.name==='sku'){const tr=e.target.closest('[data-line]'),i=Number(tr.dataset.line),p=catalog().find(p=>p.sku.toLocaleLowerCase('ru')===e.target.value.trim().toLocaleLowerCase('ru'));if(p){let l=state.editor.lines[i];if(!l.name)l.name=p.name;if(!l.brand)l.brand=p.brand;show();}}});form.onsubmit=e=>{e.preventDefault();try{if(state.storageError)fail(state.storageError);commitOrder(normalOrder(collect(form)));}catch(error){root.querySelector('#pb-form-error').textContent=error.message;}};}
    const movement=root.querySelector('#pb-movement-form');if(movement){movement.oninput=()=>{Object.assign(state.editor,Object.fromEntries(new FormData(movement)));};movement.onsubmit=e=>{e.preventDefault();try{const d=Object.fromEntries(new FormData(movement));if(!d.stock)fail('Выберите товар и склад.');const source=ledger(state.db).stock.find(b=>b.key===d.stock);if(!source)fail('Остаток изменился. Выберите товар заново.');if(source.entity==='unknown'||!source.warehouse)fail('Перед движением укажите ИП/ООО и склад в карточке закупки.');const {entity,warehouse,sku}=source,db=structuredClone(state.db);db.movements.push({id:id(),entity,warehouse,sku,date:d.date,type:d.type,qty:integer(d.qty,'Количество'),target:d.target.trim(),note:d.note.trim()});save(db);state.editor=null;notice('Движение сохранено. Остаток и стоимость пересчитаны.');show();}catch(error){root.querySelector('#pb-form-error').textContent=error.message;}};}
    root.querySelector('#pb-file').onchange=async e=>{const file=e.target.files[0];if(!file)return;try{if(file.size>5000000)fail('Файл слишком большой. Максимум 5 МБ.');const parsed=JSON.parse(await file.text());if(parsed.kind==='purchase-import'){if(!appendShared(parsed)){notice('Поставка с этим номером уже есть в журнале. Дубль не добавлен.');show();}return;}const incoming=validate(parsed);if(!window.confirm('Восстановить '+incoming.orders.length+' закупок и '+incoming.movements.length+' движений из копии? Текущие записи заменятся. Предыдущую версию можно будет вернуть кнопкой «Отменить восстановление».'))return;save(incoming,true);state.editor=null;notice('Резервная копия восстановлена. Предыдущую версию можно вернуть.');show();}catch(error){state.error='Копия не загружена. '+error.message;show();}};
  }
  function mergeShared(current,incoming){
    const source=structuredClone(incoming),base=current&&current._sharedBase;
    if(!current)return {record:{...source,_sharedBase:structuredClone(source)},changed:true,conflicts:0};
    // Older browser imports did not retain a shared baseline for this receipt.
    if(!base&&current.id==='invoice-PI0220260629-20260629'&&source.id===current.id&&
       current.status==='transit'&&!current.receivedDate&&source.status==='received'){
      const next=structuredClone(current);
      next.status=source.status;next.receivedDate=source.receivedDate;
      const oldFreight=deliveryCurrency(current)==='CNY'&&deliveryMinor(current)===20000&&
        current.deliveryKop===280000&&!(current.expenses||[]).length;
      if(oldFreight){
        next.deliveryCurrency=source.deliveryCurrency;next.deliveryMinor=source.deliveryMinor;
        next.deliveryKop=source.deliveryKop;next.expenses=structuredClone(source.expenses);
      }
      next.sourceRevision=source.sourceRevision;next._sharedBase=structuredClone(source);
      return {record:next,changed:true,conflicts:0};
    }
    if(!base && current.id==='packing-PI0220261026-20261118' &&
       current.status==='transit' && !current.receivedDate && deliveryMinor(current)==null &&
       source.status==='received' && source.expenses?.length &&
       current.lines.length===source.lines.length &&
       current.lines.every((line,i)=>line.sku===source.lines[i].sku && line.qty===source.lines[i].qty)){
      const next={...current,status:source.status,receivedDate:source.receivedDate,
        warehouse:current.warehouse||source.warehouse,deliveryCurrency:source.deliveryCurrency,
        deliveryMinor:source.deliveryMinor,deliveryKop:source.deliveryKop,
        expenses:structuredClone(source.expenses),billableWeightKg:source.billableWeightKg};
      next.lines=current.lines.map((line,i)=>({...source.lines[i],...line,
        priceMinor:source.lines[i].stockPending ? source.lines[i].priceMinor : line.priceMinor ?? source.lines[i].priceMinor,
        stockPending:source.lines[i].stockPending}));
      if(!current.note || current.note.includes('Поставка пока НЕ принята на склад'))next.note=source.note;
      next.sourceRevision=source.sourceRevision;next._sharedBase=structuredClone(source);
      return {record:next,changed:true,conflicts:0};
    }
    if(!base||(source.sourceRevision||0)<=(base.sourceRevision||0))return {record:current,changed:false,conflicts:0};
    const next=structuredClone(current);let conflicts=0;
    for(const field of new Set([...Object.keys(base),...Object.keys(source)])){
      if(field==='_sharedBase'||field==='sourceRevision')continue;
      const local=JSON.stringify(current[field]),previous=JSON.stringify(base[field]),remote=JSON.stringify(source[field]);
      if(local===previous){if(field in source)next[field]=source[field];else delete next[field];}
      else if(remote!==previous&&remote!==local)conflicts++;
    }
    next.sourceRevision=source.sourceRevision;next._sharedBase=structuredClone(source);
    return {record:next,changed:true,conflicts};
  }
  function appendShared(data){
    if(!data||data.schemaVersion!==1||!Array.isArray(data.orders))return;
    if(!state.db)state.db=read();
    if(state.storageError)return;
    const incoming=validate({schemaVersion:1,orders:data.orders,movements:[]});
    const next=structuredClone(state.db);let changed=0,conflicts=0;
    for(const order of incoming.orders){
      const i=next.orders.findIndex(o=>o.id===order.id),merged=mergeShared(i<0?null:next.orders[i],order);
      if(!merged.changed)continue;
      if(i<0)next.orders.push(merged.record);else next.orders[i]=merged.record;
      changed++;conflicts+=merged.conflicts;
    }
    if(!changed)return false;
    save(next);notice(conflicts?'Поставка обновлена из документа. Поля с вашими отличающимися правками сохранены — проверьте карточку.':'Поставка из документа добавлена или обновлена. Проверьте карточку: владелец, склад, курс и приёмка сохраняются по указанным данным.');show();if(window.DirectOrders&&typeof window.DirectOrders.refreshCost==='function')window.DirectOrders.refreshCost();return true;
  }
  function skuLanded(sku, db) {
    const key = String(sku || '').trim().toLocaleLowerCase('ru');
    if (!key) return null;
    const source = db || state.db;
    if (!source || !Array.isArray(source.orders)) return null;
    const received = {qty: 0, goods: 0, ship: 0, batches: []};
    const other = {qty: 0, goods: 0, ship: 0, batches: []};
    source.orders.forEach(order => {
      const priced = cost(order);
      priced.lines.forEach(line => {
        const lineKey = stockSku(line).trim().toLocaleLowerCase('ru');
        if (line.stockPending || !lineKey || lineKey !== key) return;
        if (priced.total == null || line.goodsKop == null || line.shippingKop == null) return;
        const bucket = order.status === 'received' ? received : other;
        bucket.qty = safe(bucket.qty + line.qty);
        bucket.goods = safe(bucket.goods + line.goodsKop);
        bucket.ship = safe(bucket.ship + line.shippingKop);
        bucket.batches.push({
          id: order.id, status: order.status, date: order.date, reference: order.reference || '',
          qty: line.qty, goodsKop: line.goodsKop, shippingKop: line.shippingKop,
          rateUnits: order.rateUnits, currency: order.currency
        });
      });
    });
    const pick = received.qty ? received : (other.qty ? other : null);
    if (!pick) return null;
    return {
      basis: received.qty ? 'received' : 'invoice',
      moscowFreight: received.qty ? 'included' : 'not-in-batch',
      qty: pick.qty,
      goodsUnitKop: roundRatio(BigInt(pick.goods), BigInt(pick.qty)),
      freightUnitKop: roundRatio(BigInt(pick.ship), BigInt(pick.qty)),
      landedUnitKop: roundRatio(BigInt(pick.goods + pick.ship), BigInt(pick.qty)),
      batches: received.batches.length ? received.batches : pick.batches
    };
  }
  window.PurchaseBook={mount,homeCard:()=>'<a class="pb-home-card" href="#purchases"><span class="pb-home-icon" aria-hidden="true">▦</span><div><p class="market-eyebrow">ТОВАРНЫЙ УЧЁТ</p><h3>Закупки и склад</h3><p>Поставки, доставка, остатки и себестоимость каждого товара.</p></div><span class="pb-home-button">Открыть закупки ↗</span></a>', core:{cost,preparationFor,fullCost,allocate,ledger,validate,normalOrder,stockCSV,fixed,key,appendShared,mergeShared,skuLanded,fingerprint,mocheqiSelection,mocheqiCSV,mocheqiId:MOCHEQI_ID,database:()=>state.db}};
  const sharedFiles=['purchases-data.json','purchases-orders.json','purchase-receipt-2026-06-29.json','purchase-receipt-2026-05-18.json','purchase-receipt-mocheqi-rimskiy-2026-12-03.json'];(serverOn()?['purchase-receipt-mocheqi-rimskiy-2026-12-03.json']:sharedFiles).forEach(path=>fetch(path,{cache:'no-store'}).then(r=>r.ok?r.json():null).then(data=>{if(!data)return;const hit=(data.orders||[]).find(o=>o&&o.id===MOCHEQI_ID);if(hit)state.canonicalMocheqi=hit;const added=appendShared(data);if(hit&&added!==true&&document.getElementById('pb-root'))show();}).catch(e=>{state.error='Поставки из документов не загружены: '+e.message;if(document.getElementById('pb-root'))show();}));
})();
