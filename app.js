/* Публичная сводка Л’Этуаль. Цифры приходят из data.js, ключей здесь нет. */
(function () {
  const DATA = window.DASHBOARD;
  const NO_CASH = "Нет подтверждающих данных";
  const MISSING = "Нет данных";
  const FUTURE = "Период ещё не наступил";
  const TODAY = new Intl.DateTimeFormat("en-CA", {timeZone: "Europe/Moscow", year: "numeric", month: "2-digit", day: "2-digit"}).format(new Date());
  // A past snapshot's placeholder never makes a month in progress a future month.
  if (DATA) {
    [DATA.months, DATA.profit && DATA.profit.months].forEach(function (rows) {
      (rows || []).forEach(function (row) {
        if (!row.start || row.start > TODAY) return;
        Object.keys(row).forEach(function (key) {
          if (/State$/.test(key) && row[key] === "future") row[key] = "missing";
        });
        if (row.view && row.view.status === "future") row.view.status = "missing";
      });
    });
  }
  const MONTH_NAME = {
    "01": "Январь", "02": "Февраль", "03": "Март", "04": "Апрель",
    "05": "Май", "06": "Июнь", "07": "Июль", "08": "Август",
    "09": "Сентябрь", "10": "Октябрь", "11": "Ноябрь", "12": "Декабрь",
  };
  var profitChartMode = "month";
  var profitHold = null;
  var yOfProfit = null;
  var profitY0 = 0;
  const SHORT_MONTH = {
    "01": "янв", "02": "фев", "03": "мар", "04": "апр", "05": "май", "06": "июн",
    "07": "июл", "08": "авг", "09": "сен", "10": "окт", "11": "ноя", "12": "дек",
  };

  function esc(value) {
    return String(value == null ? "" : value).replace(/[&<>"']/g, function (ch) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch];
    });
  }

  function money(kop) {
    if (kop == null) return MISSING;
    const sign = kop < 0 ? "−" : "";
    const abs = Math.abs(kop);
    const whole = Math.floor(abs / 100);
    const frac = String(abs % 100).padStart(2, "0");
    const groups = String(whole).replace(/\B(?=(\d{3})+(?!\d))/g, " ");
    if (frac === "00") return sign + groups + " ₽";
    return sign + groups + "," + frac + " ₽";
  }

  function qty(value) {
    if (value == null) return MISSING;
    if (Number.isInteger(value)) return String(value);
    return String(value).replace(".", ",");
  }

  function dayText(value) {
    if (!value) return "";
    const parts = String(value).slice(0, 10).split("-");
    return parts[2] + "." + parts[1] + "." + parts[0];
  }

  function brandLabel(value) {
    return value ? value : "Бренд не указан";
  }

  function sumKop(rows, key, flag) {
    const nums = rows.filter(function (row) { return row[flag] && row[key] != null; }).map(function (row) { return row[key]; });
    if (!nums.length) return null;
    return nums.reduce(function (acc, item) { return acc + item; }, 0);
  }

  function sumQty(rows, key, flag) {
    const nums = rows.filter(function (row) { return row[flag] && row[key] != null; }).map(function (row) { return row[key]; });
    if (!nums.length) return null;
    return nums.reduce(function (acc, item) { return acc + item; }, 0);
  }

  function params() {
    const query = new URLSearchParams(location.search);
    let from = query.get("from") || "2026-01-01";
    var wb = wbStore();
    var wbTo = wb && [wb.sales, wb.orders].filter(function (v) { return v && v.state === "ready"; }).map(function (v) { return v.to; }).sort().pop();
    var payoutTo = location.hash.indexOf("/payouts") >= 0 && wbPayoutReady(WB_FINANCE_SNAPSHOT && WB_FINANCE_SNAPSHOT.payouts)
      ? WB_FINANCE_SNAPSHOT.payouts.to : null;
    var ozonTo = window.OzonDashboard && window.OzonDashboard.asOf();
    let to = query.get("to") || [ozonTo, wbTo && wbTo > DATA.asOf ? wbTo : DATA.asOf, payoutTo].filter(Boolean).sort().pop() || "2026-10-28";
    const brand = query.get("brand") || "";
    if (!/^\d{4}-\d{2}-\d{2}$/.test(from) || !/^\d{4}-\d{2}-\d{2}$/.test(to)) {
      from = "2026-01-01";
      to = "2026-10-28";
    }
    return { from: from, to: to, brand: brand };
  }

  function screenMonths(from, to) {
    const chosen = [];
    DATA.months.forEach(function (row) {
      const useMovement = (row.movementState === "month" || row.movementState === "partial")
        && row.analyticsStart >= from && row.analyticsEnd <= to;
      const useFinance = (row.financeState === "month" || row.financeState === "partial")
        && row.financeStart >= from && row.financeEnd <= to;
      if (useMovement || useFinance) {
        const copy = Object.assign({}, row, { useMovement: useMovement, useFinance: useFinance });
        chosen.push(copy);
      }
    });
    return chosen;
  }

  function linesOf(row, brand) {
    return (row.lines || []).filter(function (line) { return !brand || line.brand === brand; });
  }

  function rollup(lines, keyName) {
    const map = new Map();
    lines.forEach(function (line) {
      const key = line[keyName];
      const current = map.get(key) || { key: key, orderedQty: 0, orderedKop: 0, deliveredQty: 0, deliveredKop: 0 };
      current.orderedQty += line.orderedQty;
      current.orderedKop += line.orderedKop;
      current.deliveredQty += line.deliveredQty;
      current.deliveredKop += line.deliveredKop;
      map.set(key, current);
    });
    return Array.from(map.values()).filter(function (item) {
      return item.orderedQty !== 0 || item.deliveredQty !== 0;
    }).sort(function (a, b) { return b.deliveredKop - a.deliveredKop || b.orderedKop - a.orderedKop; });
  }

  function movementFigures(chosen, brand) {
    const used = chosen.filter(function (row) { return row.useMovement; });
    if (!used.length) return null;
    const lines = [];
    used.forEach(function (row) { lines.push.apply(lines, linesOf(row, brand)); });
    if (brand && !lines.length) {
      return { orderedQty: 0, orderedKop: 0, deliveredQty: 0, deliveredKop: 0, products: [], checkedEmpty: true };
    }
    if (!brand) {
      return {
        orderedQty: sumQty(used, "orderedQty", "useMovement"),
        orderedKop: sumKop(used, "orderedKop", "useMovement"),
        deliveredQty: sumQty(used, "deliveredQty", "useMovement"),
        deliveredKop: sumKop(used, "deliveredKop", "useMovement"),
        products: rollup(lines.map(function (line) {
          return Object.assign({}, line, { warehouse: line.article + "\0" + line.brand + "\0" + line.name });
        }), "warehouse").map(function (item) {
          const parts = item.key.split("\0");
          return { article: parts[0], brand: parts[1], name: parts[2], orderedQty: item.orderedQty, orderedKop: item.orderedKop, deliveredQty: item.deliveredQty, deliveredKop: item.deliveredKop };
        }),
        checkedEmpty: false,
      };
    }
    const products = rollup(lines.map(function (line) {
      return Object.assign({}, line, { group: line.article + "\0" + line.brand + "\0" + line.name });
    }), "group").map(function (item) {
      const parts = item.key.split("\0");
      return { article: parts[0], brand: parts[1], name: parts[2], orderedQty: item.orderedQty, orderedKop: item.orderedKop, deliveredQty: item.deliveredQty, deliveredKop: item.deliveredKop };
    });
    return {
      orderedQty: products.reduce(function (acc, item) { return acc + item.orderedQty; }, 0),
      orderedKop: products.reduce(function (acc, item) { return acc + item.orderedKop; }, 0),
      deliveredQty: products.reduce(function (acc, item) { return acc + item.deliveredQty; }, 0),
      deliveredKop: products.reduce(function (acc, item) { return acc + item.deliveredKop; }, 0),
      products: products,
      checkedEmpty: false,
    };
  }

  function windowPhrase(rows, flag, startKey, endKey) {
    const used = rows.filter(function (row) { return row[flag]; });
    if (!used.length) return "файла внутри выбранных дат нет";
    return dayText(used[0][startKey]) + "–" + dayText(used[used.length - 1][endKey]);
  }

  function partialNames(rows, flag, stateKey) {
    return rows.filter(function (row) { return row[flag] && row[stateKey] === "partial"; })
      .map(function (row) { return MONTH_NAME[row.month.slice(5)].toLowerCase(); });
  }

  function changeText(current, previous) {
    const rounded = Math.round((current - previous) / Math.abs(previous) * 100);
    if (rounded > 0) return "+" + rounded + "%";
    if (rounded < 0) return "−" + Math.abs(rounded) + "%";
    return "0%";
  }

  function delta(current, previous, stateKey, valueKey, favorable) {
    if (favorable == null) favorable = true;
    if (current[stateKey] === "future" || !previous) return "";
    const bothFull = current[stateKey] === "month" && previous[stateKey] === "month";
    if (bothFull && previous[valueKey] && current[valueKey] != null) {
      const text = changeText(current[valueKey], previous[valueKey]);
      if (text === "0%") return "<span class='delta'>" + esc(text) + "</span>";
      const rose = text.charAt(0) === "+";
      const good = favorable ? rose : !rose;
      return "<span class='delta " + (good ? "delta-up" : "delta-down") + "'>" + esc(text) + "</span>";
    }
    if (current[stateKey] === "partial" || previous[stateKey] === "partial") {
      return "<span class='delta'>не сравнивается</span>";
    }
    return "";
  }

  function missingCell(state) {
    return state === "future" ? FUTURE : MISSING;
  }

  function amountCell(row, stateKey, value) {
    if (row[stateKey] !== "month" && row[stateKey] !== "partial") return missingCell(row[stateKey]);
    return esc(money(value));
  }

  function countCell(row, stateKey, value) {
    if (row[stateKey] !== "month" && row[stateKey] !== "partial") return missingCell(row[stateKey]);
    return esc(qty(value));
  }

  function statusText(row) {
    const move = row.movementState;
    const fin = row.financeState;
    if (move === "future") return FUTURE;
    const loaded = function (state) { return state === "month" || state === "partial"; };
    if (!loaded(move) && !loaded(fin)) return MISSING;
    let head = "Есть отчёт исполнителя, файла заказов нет";
    if (move === "partial" || fin === "partial") head = "Неполный";
    else if (move === "month" && fin === "month") head = "Полный";
    else if (move === "month") head = "Есть файл заказов, отчёта исполнителя нет";
    if (loaded(move) && loaded(fin)) {
      const sameWindow = row.analyticsStart === row.financeStart && row.analyticsEnd === row.financeEnd;
      let tail;
      if (!sameWindow) {
        tail = "Аналитика заказов " + dayText(row.analyticsStart) + "–" + dayText(row.analyticsEnd)
          + ", отчёт исполнителя " + dayText(row.financeStart) + "–" + dayText(row.financeEnd)
          + ". Доставка и реализация не сверяются: даты разные.";
      } else {
        const gap = row.deliveredKop - row.realizationKop;
        tail = gap === 0 ? "Сверка доставки и реализации сходится." : "Доставка и реализация расходятся на " + money(gap) + ".";
      }
      if (move === "partial" || fin === "partial") tail += " С полным соседним месяцем не сравнивается.";
      return head + ". " + tail;
    }
    return head;
  }

  function axisLabel(value) {
    if (Math.abs(value) >= 1000) return Math.round(value / 1000) + " тыс.";
    return String(Math.round(value));
  }

  function drawBars(caption, labels, series, note) {
    if (!labels.length) {
      return "<div class='chart-wrap'><h3 class='chart-title'>" + esc(caption) + "</h3><p>Нет данных. Нулевой столбик не поставлен.</p></div>";
    }
    const values = [];
    series.forEach(function (item) {
      item.values.forEach(function (value) { if (value != null) values.push(value); });
    });
    if (!values.length) {
      return "<div class='chart-wrap'><h3 class='chart-title'>" + esc(caption) + "</h3><p>Нет данных. Нулевой столбик не поставлен.</p></div>";
    }
    const peak = Math.max.apply(null, values) * 1.08 || 1;
    const width = 760;
    const height = 236;
    const padL = 56;
    const padR = 10;
    const padT = 12;
    const padB = 36;
    const plotW = width - padL - padR;
    const plotH = height - padT - padB;
    const group = plotW / labels.length;
    const count = series.length;
    const barW = Math.min(16, group * 0.62 / count);
    let svg = "<div class='chart-wrap'><h3 class='chart-title'>" + esc(caption) + "</h3><svg class='chart' viewBox='0 0 " + width + " " + height + "' role='img'><title>" + esc(caption) + "</title>";
    for (let step = 0; step < 4; step += 1) {
      const value = peak * step / 3;
      const y = padT + plotH * (1 - value / peak);
      svg += "<line x1='" + padL + "' y1='" + y.toFixed(1) + "' x2='" + (width - padR) + "' y2='" + y.toFixed(1) + "' stroke='#E5DDD8'/>";
      svg += "<text x='" + (padL - 6) + "' y='" + (y + 4).toFixed(1) + "' text-anchor='end' font-size='11' fill='#6B6168'>" + esc(axisLabel(step === 0 ? 0 : value)) + "</text>";
    }
    const baseline = padT + plotH;
    labels.forEach(function (label, index) {
      const cx = padL + (index + 0.5) * group;
      svg += "<text x='" + cx.toFixed(1) + "' y='" + (height - 12) + "' text-anchor='middle' font-size='11' fill='#6B6168'>" + esc(label) + "</text>";
      const totalW = count * barW + (count - 1) * 3;
      const origin = cx - totalW / 2;
      series.forEach(function (item, seriesIndex) {
        const value = item.values[index];
        if (value == null) return;
        const barH = plotH * (value / peak);
        const x = origin + seriesIndex * (barW + 3);
        const y = baseline - barH;
        svg += "<rect x='" + x.toFixed(1) + "' y='" + y.toFixed(1) + "' width='" + barW.toFixed(1) + "' height='" + Math.max(barH, 0).toFixed(1) + "' rx='2' fill='" + item.color + "'><title>" + esc(item.tips[index]) + "</title></rect>";
      });
    });
    svg += "</svg><div class='legend'>";
    series.forEach(function (item) {
      svg += "<span><i class='swatch' style='background:" + item.color + "'></i>" + esc(item.name) + "</span>";
    });
    svg += "</div><p class='muted'>" + esc(note) + "</p></div>";
    return svg;
  }

  function drawLine(caption, labels, values, tips, note) {
    const nums = values.filter(function (value) { return value != null; });
    if (!labels.length || !nums.length) {
      return "<div class='chart-wrap'><h3 class='chart-title'>" + esc(caption) + "</h3><p>Нет данных. Линия от нуля не строится.</p></div>";
    }
    const peak = Math.max.apply(null, nums) * 1.08 || 1;
    const width = 760;
    const height = 236;
    const padL = 56;
    const padR = 10;
    const padT = 12;
    const padB = 36;
    const plotW = width - padL - padR;
    const plotH = height - padT - padB;
    const group = plotW / labels.length;
    const baseline = padT + plotH;
    let svg = "<div class='chart-wrap'><h3 class='chart-title'>" + esc(caption) + "</h3><svg class='chart' viewBox='0 0 " + width + " " + height + "' role='img'><title>" + esc(caption) + "</title>";
    for (let step = 0; step < 4; step += 1) {
      const value = peak * step / 3;
      const y = padT + plotH * (1 - value / peak);
      svg += "<line x1='" + padL + "' y1='" + y.toFixed(1) + "' x2='" + (width - padR) + "' y2='" + y.toFixed(1) + "' stroke='#E5DDD8'/>";
      svg += "<text x='" + (padL - 6) + "' y='" + (y + 4).toFixed(1) + "' text-anchor='end' font-size='11' fill='#6B6168'>" + esc(axisLabel(step === 0 ? 0 : value)) + "</text>";
    }
    let segment = [];
    const circles = [];
    values.forEach(function (value, index) {
      const cx = padL + (index + 0.5) * group;
      svg += "<text x='" + cx.toFixed(1) + "' y='" + (height - 12) + "' text-anchor='middle' font-size='11' fill='#6B6168'>" + esc(labels[index]) + "</text>";
      if (value == null) {
        if (segment.length) circles.push(segment);
        segment = [];
        return;
      }
      const y = baseline - plotH * (value / peak);
      segment.push([cx, y, tips[index]]);
    });
    if (segment.length) circles.push(segment);
    circles.forEach(function (points) {
      if (points.length > 1) {
        const d = points.map(function (point, index) { return (index ? "L" : "M") + point[0].toFixed(1) + " " + point[1].toFixed(1); }).join(" ");
        svg += "<path d='" + d + "' fill='none' stroke='#5E5878' stroke-width='2'/>";
      }
      points.forEach(function (point) {
        svg += "<circle cx='" + point[0].toFixed(1) + "' cy='" + point[1].toFixed(1) + "' r='3.5' fill='#5E5878'><title>" + esc(point[2]) + "</title></circle>";
      });
    });
    svg += "</svg><div class='legend'><span><i class='swatch' style='background:#5E5878'></i>Накоплено начислений</span></div><p class='muted'>" + esc(note) + "</p></div>";
    return svg;
  }

  function orderChart(chosen, brand) {
    const labels = [];
    const ordered = [];
    const delivered = [];
    const orderedTips = [];
    const deliveredTips = [];
    chosen.forEach(function (row) {
      if (!row.useMovement) return;
      const label = SHORT_MONTH[row.month.slice(5)] + (row.movementState === "partial" ? "*" : "");
      let orderedKop = row.orderedKop;
      let deliveredKop = row.deliveredKop;
      if (brand) {
        const lines = linesOf(row, brand);
        orderedKop = lines.reduce(function (acc, line) { return acc + line.orderedKop; }, 0);
        deliveredKop = lines.reduce(function (acc, line) { return acc + line.deliveredKop; }, 0);
      }
      labels.push(label);
      ordered.push(orderedKop / 100);
      delivered.push(deliveredKop / 100);
      orderedTips.push(label + ": заказано " + money(orderedKop));
      deliveredTips.push(label + ": доставлено " + money(deliveredKop));
    });
    return drawBars(
      "Заказы и реализация по месяцам",
      labels,
      [
        { name: "Заказано", color: "#8C5E4A", values: ordered, tips: orderedTips },
        { name: "Доставлено / реализовано в аналитике", color: "#69465F", values: delivered, tips: deliveredTips },
      ],
      "Звёздочка — неполный месяц. Столбик есть только там, где загружен свой файл. Ноябрь и декабрь на графике не стоят: период ещё не наступил. Свод за 1 января–27 октября в эти столбики не входит."
    );
  }

  function receiptOf(month) {
    if (!DATA.receipts) return null;
    return DATA.receipts.months.filter(function (item) { return item.month === month; })[0] || null;
  }

  function receiptDelta(row, previous) {
    if (!previous || row.movementState === "future") return "";
    const now = receiptOf(row.month);
    const before = receiptOf(previous.month);
    if (!now || !before) return "";
    const comparable = row.financeState === "month" && previous.financeState === "month"
      && now.status === "matched" && before.status === "matched" && before.receivedKop;
    if (!comparable) {
      if (row.financeState === "partial" || previous.financeState === "partial" || now.status === "open" || before.status === "open") {
        return "<span class='delta'>не сравнивается</span>";
      }
      return "";
    }
    const text = changeText(now.receivedKop, before.receivedKop);
    if (text === "0%") return "<span class='delta'>" + esc(text) + "</span>";
    const rose = text.charAt(0) === "+";
    return "<span class='delta " + (rose ? "delta-up" : "delta-down") + "'>" + esc(text) + "</span>";
  }

  function receiptCell(row, previous) {
    if (row.movementState === "future") return FUTURE;
    const item = receiptOf(row.month);
    if (!item || (row.financeState !== "month" && row.financeState !== "partial")) return MISSING;
    const note = item.outstandingKop ? "ещё " + money(item.outstandingKop) + " не пришло" : "сверено";
    return money(item.receivedKop) + receiptDelta(row, previous) + "<br><span class='muted'>" + esc(note) + "</span>";
  }

  function receiptTotal(chosen) {
    const viewed = receiptView(chosen, "0000-01-01", "9999-12-31");
    if (!viewed.ready) return MISSING;
    const gap = viewed.outstanding ? "<br><span class='muted'>ещё " + esc(money(viewed.outstanding)) + " не пришло</span>" : "";
    return money(viewed.received) + gap;
  }

  function receiptView(chosen, from, to) {
    const picked = chosen.filter(function (row) { return row.useFinance; }).map(function (row) {
      return receiptOf(row.month);
    }).filter(Boolean);
    const prior = (DATA.receipts && DATA.receipts.prior || []).filter(function (item) {
      return item.paid >= from && item.paid <= to;
    });
    return {
      ready: picked.length > 0,
      received: picked.reduce(function (acc, item) { return acc + item.receivedKop; }, 0),
      outstanding: picked.reduce(function (acc, item) { return acc + item.outstandingKop; }, 0),
      priorSum: prior.reduce(function (acc, item) { return acc + item.kop; }, 0),
    };
  }

  function cashCard(state, chosen) {
    if (state.brand) {
      return card("Фактические поступления", MISSING, "Банковская выписка на бренд не делится. Ноль не подставлен.", "#ask", "Как сверено", "gap");
    }
    const viewed = receiptView(chosen, state.from, state.to);
    if (!viewed.ready || !DATA.receipts) {
      return card("Фактические поступления", MISSING, "За выбранные даты отчёта исполнителя нет. Ноль не подставлен.", "#ask", "Как сверено", "gap");
    }
    let sub = "Это деньги по отчётам внутри выбранных дат: аванс и строка «к оплате», уже пришедшие на счёт. Аванс в соседней карточке «начислено к выплате» уже вычтен, поэтому поступление больше начисления. Плательщик " + DATA.receipts.payer + ". Выписка по 29.10.2026.";
    if (viewed.priorSum) sub += " Ещё " + money(viewed.priorSum) + " пришло в выбранные даты по отчётам 2025 года и в эту цифру не входит.";
    if (viewed.outstanding) sub += " Не пришло " + money(viewed.outstanding) + ": " + NO_CASH + " в выписке по 29.10.2026.";
    return card("Фактические поступления", "<span class=\"hero-value\">" + money(viewed.received) + "</span>", sub, "#ask", "Как сверено", "gap");
  }

  function receiptSentence(row) {
    const item = receiptOf(row.month);
    if (!item) return "Фактические поступления: " + MISSING + ".";
    let text = "Фактически поступило " + money(item.receivedKop);
    const dates = [];
    if (item.advancePaid) dates.push("аванс " + money(item.advanceKop) + " пришёл " + dayText(item.advancePaid));
    if (item.payoutPaid) dates.push("«к оплате» " + money(item.payoutReceivedKop) + " пришло " + dayText(item.payoutPaid));
    if (dates.length) text += ": " + dates.join(", ");
    text += ".";
    if (item.outstandingKop) text += " Ещё " + money(item.outstandingKop) + " в выписке по 29.10.2026 нет: " + NO_CASH + ".";
    else text += " Суммы совпали с отчётом.";
    return text;
  }

  function receiptPanel() {
    if (!DATA.receipts) return "";
    const rows = DATA.receipts.months.map(function (item) {
      const arrived = [];
      if (item.advancePaid) arrived.push("аванс " + money(item.advanceKop) + " " + dayText(item.advancePaid));
      if (item.payoutPaid) arrived.push("к оплате " + money(item.payoutReceivedKop) + " " + dayText(item.payoutPaid));
      const gap = item.outstandingKop ? money(item.outstandingKop) : "нет";
      return "<tr><td>" + esc(MONTH_NAME[item.month.slice(5)]) + "</td><td class='num'>" + esc(money(item.receivedKop))
        + "</td><td>" + esc(arrived.join("; ")) + "</td><td class='num'>" + esc(gap) + "</td></tr>";
    }).join("");
    const prior = DATA.receipts.prior.map(function (item) {
      return "<li>" + esc(dayText(item.paid)) + ": " + esc(money(item.kop)) + " по отчёту от " + esc(dayText(item.reportOn))
        + ". В месяцы 2026 не прибавлено, сам отчёт в системе не загружен.</li>";
    }).join("");
    return "<h2>Сверка с выпиской</h2><div class='panel'><p>Плательщик — " + esc(DATA.receipts.payer)
      + ". Две выписки с 1 января по 29 октября 2026, всего " + esc(money(DATA.receipts.statementKop))
      + ". Номера счетов здесь не показаны. Поступило по отчёту — аванс плюс «к оплате». Конечная выплата за сентябрь в выписке ещё не найдена.</p></div>"
      + "<div class='table-wrap'><table><thead><tr><th>Месяц отчёта</th><th class='num'>Поступило</th><th>Платежи</th><th class='num'>Не пришло</th></tr></thead><tbody>"
      + rows + "</tbody></table></div><ul>" + prior + "</ul>";
  }

  function accrualCharts(chosen) {
    const labels = [];
    const payouts = [];
    const tips = [];
    const received = [];
    const receivedTips = [];
    const cumulative = [];
    const cumulativeTips = [];
    let running = 0;
    chosen.forEach(function (row) {
      if (!row.useFinance) return;
      const label = SHORT_MONTH[row.month.slice(5)] + (row.financeState === "partial" ? "*" : "");
      labels.push(label);
      payouts.push(row.payoutKop / 100);
      tips.push(label + ": начислено " + money(row.payoutKop));
      const item = receiptOf(row.month);
      if (!item) {
        received.push(null);
        receivedTips.push(label + ": поступления в выписке нет");
      } else {
        received.push(item.receivedKop / 100);
        let arrived = label + ": поступило " + money(item.receivedKop);
        if (item.outstandingKop) arrived += ", ещё не пришло " + money(item.outstandingKop);
        receivedTips.push(arrived);
      }
      running += row.payoutKop;
      cumulative.push(running / 100);
      cumulativeTips.push(label + ": накоплено начислений " + money(running));
    });
    return drawBars(
      "Начисление и поступление по месяцам",
      labels,
      [
        { name: "Начислено к выплате", color: "#69465F", values: payouts, tips: tips },
        { name: "Поступило на счёт", color: "#4F6272", values: received, tips: receivedTips },
      ],
      "«Начислено к выплате» — строка «к оплате» после вычета аванса. «Поступило на счёт» — аванс и «к оплате», которые уже пришли. Поступление выше начисления на сумму аванса, это не вторая выплата. Сентябрь: в выписке есть аванс, конечная выплата ещё не пришла. Платежи по отчётам 2025 года в столбики не входят. Октябрь со звёздочкой — начисление только до 15 октября."
    ) + drawLine(
      "Накопительный итог начислений с начала выбранного периода",
      labels,
      cumulative,
      cumulativeTips,
      "Линия складывает «к оплате» из отчётов исполнителя. Это не деньги на счёте и не остаток после себестоимости."
    );
  }

  function card(label, value, sub, href, link, kind) {
    const more = href ? "<a class='more' href='" + href + "'>" + esc(link) + "</a>" : "";
    return "<div class='card " + (kind || "") + "'><div class='label'>" + label + "</div><div class='value'>" + value + "</div><div class='sub'>" + sub + "</div>" + more + "</div>";
  }

  function pairValue(kop, count) {
    const countHtml = count == null ? "" : "<div class='value value-second'>" + esc(qty(count)) + " шт.</div>";
    return (kop == null ? MISSING : esc(money(kop))) + countHtml;
  }

  function productTable(rows, caption) {
    if (!rows.length) return "<h3>" + esc(caption) + "</h3><p>Нет данных.</p>";
    const body = rows.map(function (row) {
      return "<tr><td>" + esc(row.article) + "</td><td>" + esc(brandLabel(row.brand)) + "</td><td>" + esc(row.name) + "</td>"
        + "<td class='num'>" + esc(qty(row.orderedQty)) + "</td><td class='num'>" + esc(money(row.orderedKop)) + "</td>"
        + "<td class='num'>" + esc(qty(row.deliveredQty)) + "</td><td class='num'>" + esc(money(row.deliveredKop)) + "</td></tr>";
    }).join("");
    return "<h3>" + esc(caption) + "</h3><div class='table-wrap'><table><thead><tr><th>Артикул</th><th>Бренд</th><th>Название</th>"
      + "<th class='num'>Заказано, шт.</th><th class='num'>Заказано</th><th class='num'>Доставлено, шт.</th><th class='num'>Доставлено</th></tr></thead><tbody>"
      + body + "</tbody></table></div>";
  }

  function spanCheck(from, to, movement, brand) {
    if (brand || !movement || !DATA.span || from > "2026-01-01" || to < "2026-10-27") return "";
    const span = DATA.span;
    const same = movement.orderedQty === span.orderedQty && movement.orderedKop === span.orderedKop
      && movement.deliveredQty === span.deliveredQty && movement.deliveredKop === span.deliveredKop;
    let text = "Сводный файл 01.01.2026–27.10.2026: заказано " + qty(span.orderedQty) + " шт. на " + money(span.orderedKop)
      + ", доставлено " + qty(span.deliveredQty) + " шт. на " + money(span.deliveredKop) + ".";
    text += same
      ? " Сумма отдельных месяцев совпадает со сводом. Свод второй раз не прибавлен."
      : " Сумма отдельных месяцев со сводом не совпадает. На экране оставлены месяцы, свод к ним не прибавлен.";
    return "<div class='panel'><p>" + esc(text) + "</p></div>";
  }

  function dynamics(chosen) {
    const bits = [];
    const full = chosen.filter(function (row) { return row.useMovement && row.movementState === "month"; });
    if (full.length) {
      const peak = full.slice().sort(function (a, b) { return b.orderedQty - a.orderedQty || b.orderedKop - a.orderedKop; })[0];
      bits.push("Самый полный месяц по числу заказов в выбранных датах — " + MONTH_NAME[peak.month.slice(5)].toLowerCase() + ": " + qty(peak.orderedQty) + " шт. на " + money(peak.orderedKop) + ".");
      const ahead = full.filter(function (row) { return row.deliveredQty > row.orderedQty; })
        .map(function (row) { return MONTH_NAME[row.month.slice(5)].toLowerCase(); });
      if (ahead.length) {
        bits.push("Доставлено больше, чем заказано в том же месяце: " + ahead.join(", ") + ". Это доставки более ранних заказов. Разница заказа и доставки отменой не называется.");
      }
      const richest = full.slice().sort(function (a, b) { return (b.payoutKop || 0) - (a.payoutKop || 0); })[0];
      bits.push("Самое большое начисление полного месяца — " + MONTH_NAME[richest.month.slice(5)].toLowerCase() + ": " + money(richest.payoutKop) + ". Это «к оплате», не поступление на счёт.");
    }
    if (chosen.some(function (row) { return row.month === "2026-10" && (row.movementState === "partial" || row.financeState === "partial"); })) {
      bits.push("Сравнивать октябрь с сентябрём нельзя: октябрь не закончен. Заказы в аналитике до 27 октября, начисление в отчёте исполнителя до 15 октября. Сентябрь закрыт полным месяцем.");
    }
    if (!bits.length) return "<p>Для выбранных дат полного месяца, по которому видна динамика, нет.</p>";
    return bits.map(function (bit) { return "<p>" + esc(bit) + "</p>"; }).join("");
  }

  function yearTable(chosen) {
    let previous = null;
    const body = DATA.months.map(function (row) {
      const name = MONTH_NAME[row.month.slice(5)];
      const deductions = (row.financeState === "month" || row.financeState === "partial")
        ? (row.advancesKop || 0) + (row.marketingKop || 0) : null;
      row.deductionsKop = deductions;
      let returns = amountCell(row, "financeState", row.returnsKop);
      if ((row.financeState === "month" || row.financeState === "partial") && row.returnsKop === 0) {
        returns += "<br><span class='muted'>подтверждено</span>";
      }
      const paid = receiptCell(row, previous);
      const partialMove = row.movementState === "partial"
        ? "<br><span class='muted'>" + esc(dayText(row.analyticsStart)) + "–" + esc(dayText(row.analyticsEnd)) + "</span>" : "";
      const partialPay = row.financeState === "partial"
        ? "<br><span class='muted'>" + esc(dayText(row.financeStart)) + "–" + esc(dayText(row.financeEnd)) + "</span>" : "";
      const html = "<tr><td><a href='#m/" + esc(row.month) + "'>" + esc(name) + "</a></td>"
        + "<td class='num'>" + countCell(row, "movementState", row.orderedQty) + "</td>"
        + "<td class='num'>" + amountCell(row, "movementState", row.orderedKop) + delta(row, previous, "movementState", "orderedKop") + partialMove + "</td>"
        + "<td class='num'>" + countCell(row, "movementState", row.deliveredQty) + "</td>"
        + "<td class='num'>" + amountCell(row, "movementState", row.deliveredKop) + "</td>"
        + "<td class='num'>" + returns + "</td>"
        + "<td class='num'>" + amountCell(row, "financeState", row.commissionAfterKop) + delta(row, previous, "financeState", "commissionAfterKop", false) + "</td>"
        + "<td class='num'>" + amountCell(row, "financeState", deductions) + delta(row, previous, "financeState", "deductionsKop", false) + "</td>"
        + "<td class='num'>" + amountCell(row, "financeState", row.payoutKop) + delta(row, previous, "financeState", "payoutKop") + partialPay + "</td>"
        + "<td>" + esc(paid) + "</td><td>" + esc(statusText(row)) + "</td></tr>";
      previous = row;
      return html;
    }).join("");
    const readyMove = chosen.some(function (row) { return row.useMovement; });
    const readyFin = chosen.some(function (row) { return row.useFinance; });
    const totalOther = readyFin ? chosen.filter(function (row) { return row.useFinance; }).reduce(function (acc, row) {
      return acc + (row.advancesKop || 0) + (row.marketingKop || 0);
    }, 0) : null;
    const partial = chosen.some(function (row) { return row.movementState === "partial" || row.financeState === "partial"; });
    let totalStatus = chosen.length ? "Сумма файлов, которые целиком попали в выбранные даты." : "В выбранных датах загруженного файла нет.";
    if (partial) totalStatus += " Неполный месяц в сумму входит и с полным месяцем не сравнивается.";
    function totalMoney(value, ready) { return !ready || value == null ? MISSING : esc(money(value)); }
    function totalQty(value, ready) { return !ready || value == null ? MISSING : esc(qty(value)); }
    const total = "<tr class='total'><td>Итого в выбранных датах</td>"
      + "<td class='num'>" + totalQty(sumQty(chosen, "orderedQty", "useMovement"), readyMove) + "</td>"
      + "<td class='num'>" + totalMoney(sumKop(chosen, "orderedKop", "useMovement"), readyMove) + "</td>"
      + "<td class='num'>" + totalQty(sumQty(chosen, "deliveredQty", "useMovement"), readyMove) + "</td>"
      + "<td class='num'>" + totalMoney(sumKop(chosen, "deliveredKop", "useMovement"), readyMove) + "</td>"
      + "<td class='num'>" + totalMoney(sumKop(chosen, "returnsKop", "useFinance"), readyFin) + "</td>"
      + "<td class='num'>" + totalMoney(sumKop(chosen, "commissionAfterKop", "useFinance"), readyFin) + "</td>"
      + "<td class='num'>" + totalMoney(totalOther, readyFin) + "</td>"
      + "<td class='num'>" + totalMoney(sumKop(chosen, "payoutKop", "useFinance"), readyFin) + "</td>"
      + "<td class='num'>" + receiptTotal(chosen) + "</td><td>" + esc(totalStatus) + "</td></tr>";
    return "<p class='muted scroll-hint'>Таблицу можно двигать пальцем в сторону.</p><div class='table-wrap'><table id='year-table'><thead><tr>"
      + "<th>Месяц</th><th class='num'>Заказано, шт.</th><th class='num'>Заказано</th><th class='num'>Доставлено, шт.</th><th class='num'>Доставлено</th>"
      + "<th class='num'>Возвраты</th><th class='num'>Комиссия</th><th class='num'>Прочие удержания</th><th class='num'>Начислено к выплате</th><th>Поступило</th><th>Полнота и сверка</th>"
      + "</tr></thead><tbody>" + body + total + "</tbody></table></div>"
      + "<p class='muted'>Комиссия — вознаграждение после скидки. Скидка уже вычтена и второй раз не вычитается. Прочие удержания — авансы и маркетинг из подвала. Логистика в отчёте не указана и нулём в эту колонку не входит. Колонка «Поступило» — деньги, которые уже пришли по этому отчёту. Процент под суммой — изменение к предыдущему полному месяцу. Зелёный — благоприятное изменение, терракотовый — неблагоприятное. Для комиссии и прочих удержаний рост не считается благоприятным. Сама сумма цветом не отмечается: маленькая цифра не значит плохой месяц. План не задан. Нажмите месяц, чтобы открыть товары, бренды и склады.</p>";
  }

  function filterForm(state) {
    const options = ["<option value=''>Все бренды</option>"].concat(DATA.brands.map(function (item) {
      return "<option value='" + esc(item) + "'" + (item === state.brand ? " selected" : "") + ">" + esc(item) + "</option>";
    }));
    return "<form class='filters' id='period-filter'><label>С даты<input type='date' name='from' value='" + esc(state.from) + "'></label>"
      + "<label>По дату<input type='date' name='to' value='" + esc(state.to) + "'></label>"
      + "<label>Бренд<select name='brand'>" + options.join("") + "</select></label><button type='submit'>Показать</button></form>";
  }

  function stockBlock() {
    const stock = DATA.stock;
    if (!stock) return "<h2 id='stock'>Остатки</h2><p>Нет данных. Снимка оборачиваемости нет.</p>";
    const central = stock.locations.filter(function (row) { return row.location === "Центральный склад"; })[0];
    const total = stock.locations.reduce(function (acc, row) { return acc + row.stockQty; }, 0);
    const places = stock.locations.map(function (row) {
      return "<tr><td>" + esc(row.location) + "</td><td class='num'>" + esc(qty(row.stockQty)) + "</td><td class='num'>" + esc(qty(row.sold30)) + "</td></tr>";
    }).join("");
    const sellers = stock.sellers.map(function (row) {
      return "<tr><td>" + esc(row.article) + "</td><td>" + esc(brandLabel(row.brand)) + "</td><td>" + esc(row.name) + "</td>"
        + "<td class='num'>" + esc(qty(row.stockQty)) + "</td><td class='num'>" + esc(qty(row.sold30)) + "</td><td class='num'>" + esc(qty(row.coverDays)) + "</td></tr>";
    }).join("");
    return "<h2 id='stock'>Остатки</h2><div class='panel'><p>Снимок на " + esc(dayText(stock.asOf)) + ": центральный склад "
      + esc(qty(central ? central.stockQty : null)) + " шт., все площадки " + esc(qty(total)) + " шт. Это оборачиваемость на дату выгрузки, не остаток на конец января или сентября. Колонка остатка внутри файлов аналитики в эту цифру не входит.</p>"
      + "<p>Без продаж 14 дней и дольше на центральном складе: " + esc(qty(stock.idleSkus)) + " позиций, " + esc(qty(stock.idleUnits)) + " шт.</p></div>"
      + "<div class='table-wrap'><table><thead><tr><th>Площадка</th><th class='num'>Остаток, шт.</th><th class='num'>Продано за 30 дней</th></tr></thead><tbody>" + places + "</tbody></table></div>"
      + "<h3>Центральный склад: что продавалось за 30 дней до снимка</h3><div class='table-wrap'><table><thead><tr><th>Артикул</th><th>Бренд</th><th>Название</th><th class='num'>Остаток</th><th class='num'>Продано</th><th class='num'>Запас, дни</th></tr></thead><tbody>"
      + (sellers || "<tr><td colspan='6'>Нет данных.</td></tr>") + "</tbody></table></div>";
  }

  function financeParagraph(row) {
    if (row.financeState !== "month" && row.financeState !== "partial") return "<p>Отчёт исполнителя: Нет данных.</p>";
    const rates = (row.lineBrands || []).map(function (item) {
      const list = (item.rates || []).map(function (rate) { return qty(rate) + "%"; }).join(", ");
      return brandLabel(item.brand) + (list ? " " + list : "");
    }).join("; ");
    return "<p>Начисление за " + esc(dayText(row.financeStart)) + "–" + esc(dayText(row.financeEnd))
      + ". Реализация " + esc(money(row.realizationKop)) + ", возвраты " + esc(money(row.returnsKop))
      + ", вознаграждение после скидки " + esc(money(row.commissionAfterKop))
      + ", авансы " + esc(money(row.advancesKop)) + ", маркетинг " + esc(money(row.marketingKop))
      + ". Начислено к выплате " + esc(money(row.payoutKop)) + ". " + receiptSentence(row) + "</p>"
      + (rates ? "<p>Ставки вознаграждения в строках, без усреднения: " + esc(rates) + ".</p>" : "");
  }

  const NOT_CALC = "Не рассчитана";

  function profitMoney(state, value) {
    if (state === "future") return FUTURE;
    if (state === "missing") return MISSING;
    if (state === "known" || state === "partial" || state === "preliminary") return money(value);
    return NOT_CALC;
  }

  function shareText(state, saleKop, confirmedKop) {
    if (state === "future") return FUTURE;
    if (!saleKop) return MISSING;
    const percent = (confirmedKop || 0) / saleKop * 100;
    if (Math.abs(percent - Math.round(percent)) < 0.05) return String(Math.round(percent)) + "%";
    return percent.toFixed(1).replace(".", ",") + "%";
  }

  function profitRows(from, to) {
    if (!DATA.profit) return [];
    return DATA.profit.months.filter(function (row) {
      return row.start <= to && row.end >= from;
    });
  }

  function foldProfit(rows) {
    const active = rows.filter(function (row) { return row.revenueState !== "future"; });
    const future = rows.filter(function (row) { return row.revenueState === "future"; });
    const futureView = {
      revenueState: "future", cogsState: "future", grossState: "future", commissionState: "future",
      adsState: "future", logisticsState: "future", storageState: "future", returnsHandlingState: "future",
      marketplaceState: "future", afterState: "future", overheadState: "future", taxState: "future", profitState: "future",
    };
    if (!active.length && future.length) return futureView;
    const withRevenue = active.filter(function (row) { return row.revenueKop != null; });
    if (!withRevenue.length) {
      return {
        revenueState: "missing", cogsState: "missing", grossState: "missing", commissionState: "missing",
        adsState: "missing", logisticsState: "missing", storageState: "missing", returnsHandlingState: "missing",
        marketplaceState: "missing", afterState: "missing", overheadState: "missing",
        taxState: "not_calculated", profitState: "not_calculated",
        preliminaryState: "missing", preliminaryKop: null,
      };
    }
    function sum(key) {
      return withRevenue.reduce(function (acc, row) { return acc + (row[key] || 0); }, 0);
    }
    function every(key, value) {
      return active.every(function (row) { return row[key] === value; });
    }
    const sale = sum("saleKop");
    const confirmed = sum("confirmedSaleKop");
    return {
      revenueState: withRevenue.some(function (row) { return row.partial; }) ? "partial" : "known",
      revenueKop: sum("revenueKop"),
      saleKop: sale,
      confirmedSaleKop: confirmed,
      cogsState: withRevenue.every(function (row) { return row.cogsState === "known"; }) ? "known" : "not_calculated",
      cogsKop: withRevenue.every(function (row) { return row.cogsState === "known"; }) ? withRevenue.reduce(function (acc, row) { return acc + row.cogsKop; }, 0) : null,
      grossState: withRevenue.every(function (row) { return row.grossState === "known"; }) ? "known" : "not_calculated",
      grossKop: withRevenue.every(function (row) { return row.grossState === "known"; }) ? withRevenue.reduce(function (acc, row) { return acc + row.revenueKop - row.cogsKop; }, 0) : null,
      commissionState: every("commissionState", "known") ? "known" : "missing",
      commissionKop: every("commissionState", "known") ? active.reduce(function (acc, row) { return acc + row.commissionKop; }, 0) : null,
      preliminaryState: (function () {
        var complete = withRevenue.filter(function (row) { return row.preliminaryState === "preliminary"; });
        var partials = withRevenue.filter(function (row) { return row.preliminaryState === "partial"; });
        if (complete.length) return partials.length ? "partial" : "preliminary";
        if (partials.length) return "partial";
        return "missing";
      })(),
      preliminaryKop: (function () {
        var complete = withRevenue.filter(function (row) { return row.preliminaryState === "preliminary"; });
        var partials = withRevenue.filter(function (row) { return row.preliminaryState === "partial"; });
        var chosen = complete.concat(partials);
        if (!chosen.length) return null;
        return chosen.reduce(function (acc, row) { return acc + row.preliminaryKop; }, 0);
      })(),
      preliminaryMonths: (function () {
        var complete = withRevenue.filter(function (row) { return row.preliminaryState === "preliminary"; });
        var partials = withRevenue.filter(function (row) { return row.preliminaryState === "partial"; });
        return complete.concat(partials).map(function (row) { return row.month; });
      })(),
      adsState: every("adsState", "known") ? "known" : "missing",
      adsKop: every("adsState", "known") ? active.reduce(function (acc, row) { return acc + row.adsKop; }, 0) : null,
      logisticsState: every("logisticsState", "known") ? "known" : "missing",
      storageState: every("storageState", "known") ? "known" : "missing",
      returnsHandlingState: every("returnsHandlingState", "known") ? "known" : "missing",
      marketplaceState: "not_calculated",
      afterState: "not_calculated",
      overheadState: "missing",
      taxState: "not_calculated",
      profitState: "not_calculated",
      partial: withRevenue.some(function (row) { return row.partial; }),
      openingLoaded: !!(DATA.profit && DATA.profit.openingLoaded),
    };
  }

  function preliminaryScope(rows, view) {
    var months = view.preliminaryMonths || [];
    var octoberLeftOut = months.length && months.indexOf("2026-10") < 0 && rows.some(function (row) {
      return row.month === "2026-10" && row.preliminaryState === "partial";
    });
    return octoberLeftOut ? ", январь–сентябрь" : "";
  }

  function filmFold(rows) {
    var complete = rows.filter(function (row) { return row.preliminaryState === "preliminary" && row.filmKop != null; });
    var partials = rows.filter(function (row) { return row.preliminaryState === "partial" && row.filmKop != null; });
    var chosen = complete.concat(partials);
    if (!chosen.length) return { qty: null, kop: null, status: "", rateKop: null };
    return {
      qty: chosen.reduce(function (acc, row) { return acc + (row.filmQty || 0); }, 0),
      kop: chosen.reduce(function (acc, row) { return acc + row.filmKop; }, 0),
      status: chosen[0].filmStatus || "Оценка",
      rateKop: chosen[0].filmRateKop
    };
  }

  function filmSummary(fold) {
    if (!fold || fold.kop == null) return MISSING;
    var count = fold.qty == null ? "" : " · " + qty(fold.qty) + " шт.";
    var status = fold.status ? " · " + fold.status : "";
    return money(fold.kop) + count + status;
  }

  function filmTable(rows) {
    var body = rows.filter(function (row) { return row.revenueState !== "future"; }).map(function (row) {
      return "<tr><td>" + esc(MONTH_NAME[row.month.slice(5)]) + "</td><td class='num'>"
        + esc(row.filmQty == null ? MISSING : qty(row.filmQty))
        + "</td><td class='num'>" + esc(row.filmKop == null ? MISSING : money(row.filmKop))
        + "</td><td>" + esc(row.filmStatus || "") + "</td></tr>";
    }).join("");
    if (!body) return "";
    var rated = rows.filter(function (row) { return row.filmRateKop != null; })[0];
    var rateText = rated ? money(rated.filmRateKop) : MISSING;
    return "<h3>Плёнка для упаковки</h3><p class='muted'>Отдельная статья: " + esc(rateText)
      + " на одну упакованную единицу, статус «Оценка». Это временное управленческое допущение, не подтверждённая стоимость. "
      + "Работа упаковщика, коробочка и этикетки в эту сумму не входят. Другие расходные материалы пустые, плёнка в них не записана. "
      + "Возврат уже потраченную плёнку не уменьшает. Повторная упаковка не добавлена: данных о ней нет. "
      + "Покупка рулона отдельно не списана. Предварительная прибыль уже уменьшена на эту сумму. "
      + "Товар без плёнки в расчёт не входит; сейчас таких артикулов нет. Сумму можно изменить одним значением, оно не вписано в каждую продажу.</p>"
      + "<div class='table-wrap'><table><thead><tr><th>Месяц</th><th class='num'>Упаковано, шт.</th><th class='num'>Сумма</th><th>Статус</th></tr></thead><tbody>"
      + body + "</tbody></table></div>";
  }

  function commissionReconciliation(rows) {
    var body = rows.filter(function (row) { return row.revenueState !== "future"; }).map(function (row) {
      var usedState = row.commissionState === "known" ? "known" : row.commissionState;
      return "<tr><td>" + esc(MONTH_NAME[row.month.slice(5)]) + "</td><td class='num'>"
        + esc(profitMoney(row.commissionReportKop == null ? "missing" : "known", row.commissionReportKop))
        + "</td><td class='num'>" + esc(profitMoney(usedState, row.commissionState === "known" ? row.commissionKop : null))
        + "</td><td class='num'>" + esc(profitMoney(row.commissionGapKop == null ? "missing" : "known", row.commissionGapKop))
        + "</td><td>" + esc(row.commissionGaps || "") + "</td></tr>";
    }).join("");
    if (!body) return "";
    return "<h3>Сверка комиссии</h3><p class='muted'>Комиссия по отчёту — вознаграждение минус скидка исполнителя из подвала. В расчёте — та же сумма, если строки с подвалом сошлись. Скидка и НДС второй раз не вычитаются: в колонке вознаграждения отдельного НДС нет, а скидка уже вычтена в этой сумме. Вознаграждение строки равно заявленной цене × ставка × количество.</p>"
      + "<div class='table-wrap'><table><thead><tr><th>Месяц</th><th class='num'>Комиссия по отчёту</th><th class='num'>В расчёте</th><th class='num'>Расхождение</th><th>Пробелы</th></tr></thead><tbody>"
      + body + "</tbody></table></div>";
  }

  function profitSection(state) {
    const rows = profitRows(state.from, state.to);
    const view = foldProfit(rows);
    const notes = [
      "Выручка здесь — реализация отчёта исполнителя плюс возвраты. Колонка доставки из аналитики второй раз не прибавляется. «К оплате» и деньги на счёте в эту таблицу не входят: это не прибыль.",
      "Себестоимость списывается с более ранней партии. Остаток на 1 января 2026 — первая партия. Новая закупка попадает в расходы только когда проданы её штуки, а не в месяц оплаты всей партии.",
    ];
    if (!DATA.profit || !DATA.profit.openingLoaded) {
      notes.push("Начального остатка на 1 января 2026 нет, поэтому списание ещё не начато. Поздняя цена закупки на старые штуки не ставится.");
    }
    const pilot = rows.filter(function (row) { return row.month === "2026-09" && row.revenueState === "known"; })[0];
    if (pilot) {
      notes.push("Проверка на полном месяце — сентябрь 2026. Выручка с учётом возвратов " + money(pilot.revenueKop) + ". Комиссия " + money(pilot.commissionKop) + ", маркетинг " + money(pilot.adsKop) + " — это суммы отчёта. Себестоимость этого месяца не подставлена: подтверждено " + shareText(pilot.revenueState, pilot.saleKop, pilot.confirmedSaleKop) + " продаж.");
    }
    if (view.partial) notes.push("В выбранных датах есть неполный отчёт. Выручка и результат входят в сумму только за покрытый период отчёта.");
    if (state.brand) notes.push("Фильтр бренда «" + state.brand + "» прибыль не делит: возвраты и подвал общие на кабинет. Ноль по бренду не подставлен.");
    const line = function (label, value, sub) {
      return "<tr><td" + (sub ? " class='subline'" : "") + ">" + esc(label) + "</td><td class='num'>" + esc(value) + "</td></tr>";
    };
    const body = [
      line("Выручка с учётом возвратов", profitMoney(view.revenueState, view.revenueKop)),
      line("Себестоимость проданных товаров", profitMoney(view.cogsState, view.cogsKop)),
      line("Доля продаж с подтверждённой себестоимостью", shareText(view.revenueState, view.saleKop, view.confirmedSaleKop)),
      line("Валовая прибыль", profitMoney(view.grossState, view.grossKop)),
      line("Расходы маркетплейса", profitMoney(view.marketplaceState, null)),
      line("Комиссия этого кабинета", profitMoney(view.commissionState, view.commissionKop), true),
      line("Реклама", profitMoney(view.adsState, view.adsKop) + (view.adsState === "known" ? " · подтверждено отчётом" : ""), true),
      line("Логистика", profitMoney(view.logisticsState, null), true),
      line("Хранение", profitMoney(view.storageState, null), true),
      line("Обработка возвратов", profitMoney(view.returnsHandlingState, null), true),
      line("Результат после расходов площадки", profitMoney(view.afterState, null)),
      line("Общие расходы", profitMoney(view.overheadState, null)),
      line("Налоги", profitMoney(view.taxState, null)),
      line("Плёнка для упаковки" + preliminaryScope(rows, view), filmSummary(filmFold(rows))),
      line("Предварительная прибыль по учтённым суммам" + preliminaryScope(rows, view), profitMoney(view.preliminaryState, view.preliminaryKop)),
      line("Итоговая прибыль", profitMoney(view.profitState, null)),
    ].join("");
    const monthRows = rows.map(function (row) {
      const extra = row.partial ? "<br><span class='muted'>неполный отчёт</span>" : "";
      return "<tr><td>" + esc(MONTH_NAME[row.month.slice(5)]) + "</td><td class='num'>" + esc(profitMoney(row.revenueState, row.revenueKop)) + extra
        + "</td><td class='num'>" + esc(profitMoney(row.cogsState, row.cogsKop))
        + "</td><td class='num'>" + esc(shareText(row.revenueState, row.saleKop, row.confirmedSaleKop))
        + "</td><td class='num'>" + esc(profitMoney(row.preliminaryState, row.preliminaryKop))
        + "</td><td class='num'>" + esc(profitMoney(row.profitState, null)) + "</td></tr>";
    }).join("");
    return "<section id='profit'><h2>Прибыль</h2><div class='panel'>" + notes.map(function (note) { return "<p>" + esc(note) + "</p>"; }).join("")
      + "</div><div class='table-wrap'><table><thead><tr><th>Показатель</th><th class='num'>Сумма</th></tr></thead><tbody>" + body + "</tbody></table></div>"
      + "<p class='muted'>Комиссия — фактически удержанное вознаграждение: сумма строк минус скидка исполнителя. Она сходится с подвалом и второй раз из «к оплате» не вычитается. Прошлые месяцы по текущему тарифу не пересчитываются. Аванс в расходы не входит. Предварительная прибыль — выручка с учётом возвратов минус эта комиссия, маркетинг и оценка плёнки на упакованные единицы. Себестоимость партий, логистика, хранение, обработка возвратов и налог в неё не входят и нулём не подставлены. Итоговой прибылью она не называется. Неполный отчёт в сумму января–сентября не входит.</p>"
      + "<h3>По месяцам выбранных дат</h3><div class='table-wrap'><table><thead><tr><th>Месяц</th><th class='num'>Выручка с учётом возвратов</th><th class='num'>Себестоимость</th><th class='num'>Доля с себестоимостью</th><th class='num'>Предварительная по учтённым</th><th class='num'>Итоговая прибыль</th></tr></thead><tbody>"
      + monthRows + "</tbody></table></div>" + filmTable(rows) + commissionReconciliation(rows) + "</section>";
  }

  function profitMonthBlock(row, brand) {
    if (!row || row.revenueState === "future") return "<p>Прибыль за этот месяц не считается: период ещё не наступил.</p>";
    const line = function (label, value) {
      return "<tr><td>" + esc(label) + "</td><td class='num'>" + esc(value) + "</td></tr>";
    };
    const body = [
      line("Выручка с учётом возвратов", profitMoney(row.revenueState, row.revenueKop)),
      line("Себестоимость проданных товаров", profitMoney(row.cogsState, row.cogsKop)),
      line("Доля продаж с подтверждённой себестоимостью", shareText(row.revenueState, row.saleKop, row.confirmedSaleKop)),
      line("Валовая прибыль", NOT_CALC),
      line("Расходы маркетплейса", NOT_CALC),
      line("Комиссия этого кабинета", profitMoney(row.commissionState, row.commissionKop)),
      line("Реклама", profitMoney(row.adsState, row.adsKop) + (row.adsState === "known" ? " · подтверждено отчётом" : "")),
      line("Логистика", MISSING),
      line("Хранение", MISSING),
      line("Обработка возвратов", MISSING),
      line("Результат после расходов площадки", NOT_CALC),
      line("Общие расходы", MISSING),
      line("Налоги", NOT_CALC),
      line("Плёнка для упаковки", row.filmKop == null ? MISSING : money(row.filmKop) + (row.filmQty == null ? "" : " · " + qty(row.filmQty) + " шт.") + (row.filmStatus ? " · " + row.filmStatus : "")),
      line("Предварительная прибыль по учтённым суммам", profitMoney(row.preliminaryState, row.preliminaryKop)),
      line("Итоговая прибыль", NOT_CALC),
    ].join("");
    const brandNote = brand ? "<p class='muted'>Фильтр бренда на эту таблицу не действует: подвал отчёта общий на кабинет.</p>" : "";
    return "<h2>Прибыль</h2><p class='muted'>Это не «к оплате» и не поступление на счёт. Себестоимость без партии не подставляется.</p>"
      + brandNote + "<div class='table-wrap'><table><thead><tr><th>Показатель</th><th class='num'>Сумма</th></tr></thead><tbody>" + body + "</tbody></table></div>";
  }

  function rub(value) {
    if (value == null || value === "") return MISSING;
    var number = Number(value);
    if (!isFinite(number)) return MISSING;
    var negative = number < 0;
    var cents = Math.round(Math.abs(number) * 100);
    var whole = Math.floor(cents / 100);
    var frac = cents % 100;
    var text = String(whole).replace(/\B(?=(\d{3})+(?!\d))/g, " ");
    if (frac) text += "," + String(frac).padStart(2, "0");
    return (negative ? "−" : "") + text + " ₽";
  }

  function knownAmount(value) {
    if (value == null || value === "") return null;
    var number = Number(value);
    if (!isFinite(number)) return null;
    return Math.round(number * 100) / 100;
  }

  // Своё значение SKU, только если оно явно задано. Иначе значение группы. Одинаковые цифры в SKU не копируются.
  function storedAmount(item, group, key) {
    if (item && item[key] != null && item[key] !== "") return item[key];
    if (group && group[key] != null && group[key] !== "") return group[key];
    return null;
  }

  function purchaseFrom(source) {
    if (source.rubPurchase != null && source.rubPurchase !== "") return knownAmount(source.rubPurchase);
    var price = knownAmount(source.cnyPrice);
    var rate = knownAmount(source.rate);
    if (price == null || rate == null) return null;
    return Math.round(price * rate * 100) / 100;
  }

  function freightFrom(source) {
    if (source.freightExcluded) return null;
    // Доля расходов уже принятой партии. Вес и тариф 400 ₽/кг здесь повторно не считаются.
    if (source.allocatedFreightRub != null && source.allocatedFreightRub !== "") return knownAmount(source.allocatedFreightRub);
    var weight = knownAmount(source.weightKg);
    var tariff = knownAmount(source.tariffRub);
    if (weight == null || tariff == null) return null;
    return Math.round(weight * tariff * 100) / 100;
  }

  function baseFrom(source) {
    var purchase = purchaseFrom(source);
    if (purchase == null) return null;
    if (source.freightExcluded) return purchase;
    var freight = freightFrom(source);
    if (freight == null) return null;
    return Math.round((purchase + freight) * 100) / 100;
  }

  function labelsFrom(source) {
    var product = knownAmount(source.productLabelRub);
    var box = knownAmount(source.boxLabelRub);
    if (product == null || box == null) return null;
    return Math.round((product + box) * 100) / 100;
  }

  // Себестоимость с учтёнными расходами. База уже включает закупку и доставку.
  // Пустые материалы не прибавляются и нулём не становятся.
  var ACCOUNTED_COST_PARTS = [
    ["productLabelRub", ""],
    ["boxLabelRub", "boxLabelExcluded"],
    ["boxRub", "boxExcluded"],
    ["packerRub", ""]
  ];

  function accountedUnitCost(source) {
    if (!source) return null;
    var base = baseFrom(source);
    if (base == null) return null;
    var total = base;
    for (var i = 0; i < ACCOUNTED_COST_PARTS.length; i++) {
      var key = ACCOUNTED_COST_PARTS[i][0];
      var flag = ACCOUNTED_COST_PARTS[i][1];
      if (flag && source[flag]) continue;
      var amount = knownAmount(source[key]);
      if (amount == null) return null;
      total += amount;
    }
    if (source.materialsRub != null && source.materialsRub !== "") {
      var materials = knownAmount(source.materialsRub);
      if (materials == null) return null;
      total += materials;
    }
    if (!source.filmExcluded) {
      var film = knownAmount(source.filmRub);
      if (film == null) return null;
      total += film;
    }
    return Math.round(total * 100) / 100;
  }

  function unitCatalog() {
    const block = DATA.unitEconomics;
    if (!block || !block.groups) return [];
    const rows = [];
    block.groups.forEach(function (group) {
      (group.items || []).forEach(function (item) {
        var row = {
          brand: group.brand || "",
          article: item.article || "",
          name: item.name || "",
          productType: group.productType || "",
          volume: item.volume || group.volume || "",
          category: item.category || "",
          cnyPrice: storedAmount(item, group, "cnyPrice"),
          rate: storedAmount(item, group, "rate"),
          weightKg: storedAmount(item, group, "weightKg"),
          weightStatus: item.weightStatus || group.weightStatus || "",
          tariffRub: storedAmount(item, group, "tariffRub"),
          productLabelRub: storedAmount(item, group, "productLabelRub"),
          boxLabelRub: storedAmount(item, group, "boxLabelRub"),
          boxRub: storedAmount(item, group, "boxRub"),
          packerRub: storedAmount(item, group, "packerRub"),
          materialsRub: storedAmount(item, group, "materialsRub"),
          filmRub: storedAmount(item, group, "filmRub"),
          filmStatus: item.filmStatus || group.filmStatus || "",
          filmExcluded: item.filmExcluded === true || group.filmExcluded === true,
          rubPurchase: storedAmount(item, group, "rubPurchase"),
          freightExcluded: item.freightExcluded === true || group.freightExcluded === true,
          boxExcluded: item.boxExcluded === true || group.boxExcluded === true,
          boxLabelExcluded: item.boxLabelExcluded === true || group.boxLabelExcluded === true,
          status: group.status || "",
          alcorArticle: Object.prototype.hasOwnProperty.call(item, "alcorArticle") ? item.alcorArticle : null,
          batchId: item.batchId || group.batchId || "",
          batchQty: item.batchQty == null || item.batchQty === "" ? null : item.batchQty,
          allocatedFreightRub: storedAmount(item, group, "allocatedFreightRub"),
          saleVolumeConfirmed: item.saleVolumeConfirmed === true || group.saleVolumeConfirmed === true,
          priceAsOf: item.priceAsOf || group.priceAsOf || "",
          priceNote: item.priceNote || group.priceNote || "",
          cardNote: item.cardNote || group.cardNote || "",
          listPriceRub: item.listPriceRub == null || item.listPriceRub === "" ? null : item.listPriceRub,
          salePriceRub: item.salePriceRub == null || item.salePriceRub === "" ? null : item.salePriceRub,
          wholesaleChannel: item.wholesaleChannel === true || group.wholesaleChannel === true,
          taxExcluded: item.taxExcluded === true || group.taxExcluded === true,
          commissionRate: item.commissionRate == null || item.commissionRate === "" ? null : item.commissionRate,
          commissionRateSource: item.commissionRateSource || "",
          commissionRateNote: item.commissionRateNote || "",
          commissionObservedFrom: item.commissionObservedFrom || "",
          commissionObservedTo: item.commissionObservedTo || "",
          commissionRateStatus: item.commissionRateStatus || "",
          otherSellingCostsRub: item.otherSellingCostsRub == null || item.otherSellingCostsRub === "" ? null : item.otherSellingCostsRub
        };
        row.purchaseRub = purchaseFrom(row);
        row.freightRub = freightFrom(row);
        row.baseRub = baseFrom(row);
        row.labelRub = labelsFrom(row);
        row.accountedRub = accountedUnitCost(row);
        rows.push(row);
      });
    });
    return rows;
  }

  function uniqueValues(rows, key) {
    const seen = [];
    rows.forEach(function (row) {
      if (row[key] && seen.indexOf(row[key]) === -1) seen.push(row[key]);
    });
    return seen.sort(function (a, b) { return a.localeCompare(b, "ru"); });
  }

  function unitOptions(values, selected, extra) {
    const list = values.slice();
    if (extra && list.indexOf(extra) === -1) list.push(extra);
    return list.map(function (value) {
      const mark = value === selected ? " selected" : "";
      return "<option value='" + esc(value) + "'" + mark + ">" + esc(value) + "</option>";
    }).join("");
  }

  function weightText(row) {
    if (row.weightKg == null) return MISSING;
    var number = Number(row.weightKg);
    if (!isFinite(number)) return MISSING;
    return (Math.round(number * 100) / 100).toFixed(2).replace(".", ",") + " кг";
  }

  function rateLabel(value) {
    if (value == null || value === "") return MISSING;
    var number = Number(value);
    if (!isFinite(number)) return MISSING;
    return number.toFixed(2).replace(".", ",");
  }

  function tariffText(row) {
    if (row.tariffRub == null || row.tariffRub === "") return MISSING;
    return rub(row.tariffRub) + "/кг";
  }

  function costLine(sign, label, value, strong) {
    return "<li" + (strong ? " class='sum'" : "") + ">" + esc(sign + label) + ": " + esc(rub(value)) + "</li>";
  }

  function roundMoney(value) {
    return Math.round(value * 100) / 100;
  }

  function percentText(value) {
    if (value == null || !isFinite(value)) return MISSING;
    var shown = Math.round(value * 1000) / 10;
    return String(shown).replace(".", ",") + "%";
  }

  var UNFILLED_SELLING = ["логистика Л’Этуаль", "маркировка", "сертификация", "склад", "фулфилмент"];

  // Цена продажи — то, что платит покупатель. Комиссия = эта цена × ставка.
  // Пустой прочий расход не вычитается и нулём не становится.
  // Actual report rows stay attached to their own month; no historical tariff becomes current.
  function unitReportHistory(row) {
    if (!/OREAL/i.test(row.brand || "")) return [];
    var reports = (DATA.profit && DATA.profit.months || []).map(function (m) {
      return {month:m.month, source:m.view && m.view.source, rows:m.view && m.view.commissionRows || []};
    });
    (DATA.letuFinance && DATA.letuFinance.reports || []).forEach(function (r) {
      reports = reports.filter(function (m) { return m.month !== r.month; });
      reports.push({month:r.month, source:r.source, rows:r.commissionRows || []});
    });
    return reports.map(function (report) {
      var lines = report.rows.filter(function (i) { return i.article === row.article; });
      if (!lines.length || lines.some(function (i) { return !Number.isFinite(i.qty) || !Number.isFinite(i.baseKop) || !Number.isFinite(i.discountKop) || !Number.isFinite(i.withheldKop) || !Number.isFinite(i.commissionKop); })) return null;
      var sum = function (key) { return lines.reduce(function (n,i) { return n+i[key]; },0); };
      var q=sum("qty"); if(q<=0) return null;
      var base=sum("baseKop"), discount=sum("discountKop"), withheld=sum("withheldKop");
      return {month:report.month, source:report.source, qty:q,
        sale:(base-discount)/100/q, commission:withheld/100/q,
        payout:(base-discount-withheld)/100/q, rate:base ? sum("commissionKop")/base : null};
    }).filter(Boolean).sort(function(a,b){return a.month.localeCompare(b.month);});
  }

  function unitHistoricalTable(row) {
    var history=unitReportHistory(row); if(!history.length) return "";
    var cost=knownAmount(row.accountedRub), taxRate=knownAmount(DATA.unitEconomics.taxRate);
    return "<details class='unit-breakdown'><summary>Фактические продажи по месяцам · отчёты исполнителя</summary><p class='note'>Средние суммы на одну штуку. Комиссия — фактическое удержание после скидки исполнителя. К перечислению по строке — до общих удержаний, авансов и банковских взаиморасчётов. Закупка и подготовка взяты из карточки; принадлежность цены прошлым партиям не подтверждена. Это оценка остатка, до неучтённых расходов.</p>" +
      history.map(function(h){var tax=taxRate==null?null:roundMoney(h.sale*taxRate);var rest=cost==null||tax==null?null:roundMoney(h.payout-cost-tax-(knownAmount(row.otherSellingCostsRub)||0));
        return "<h4>"+esc(h.month)+" · "+esc(qty(h.qty))+" шт.</h4>"+unitFacts([["Продажа после скидки, на штуку",rub(h.sale)],["Удержанная комиссия, на штуку",rub(h.commission)],["К перечислению по строке, на штуку",rub(h.payout)],["Товар и подготовка по карточке",rub(cost)],["Расчётный налог по настройке",rub(tax)],["Остаток после учтённых затрат, на штуку",rub(rest),true]])+"<p class='note'>"+esc(h.source||"Отчёт исполнителя за "+h.month)+"</p>";
      }).join("")+"</details>";
  }

  function saleEconomics(row) {
    var sale = knownAmount(row.salePriceRub);
    var list = knownAmount(row.listPriceRub);
    var rate = knownAmount(row.commissionRate);
    var cost = knownAmount(row.accountedRub);
    var other = knownAmount(row.otherSellingCostsRub);
    var taxRate = knownAmount(DATA.unitEconomics && DATA.unitEconomics.taxRate);
    var history = unitReportHistory(row), actual = history.length ? history[history.length-1] : null;
    if (actual) { sale = actual.sale; list = null; rate = actual.rate; }
    var commission = actual ? actual.commission : sale != null && rate != null ? roundMoney(sale * rate) : null;
    var tax = row.taxExcluded ? 0 : (sale != null && taxRate != null ? roundMoney(sale * taxRate) : null);
    var profit = null;
    if (sale != null && cost != null && commission != null && tax != null) {
      profit = sale - cost - commission - tax;
      if (other != null) profit -= other;
      profit = roundMoney(profit);
    }
    var margin = profit != null && sale ? profit / sale : null;
    var discount = list != null && sale != null ? roundMoney(list - sale) : null;
    return {
      sale: sale,
      list: list,
      rate: rate,
      taxRate: taxRate,
      commission: commission,
      tax: tax,
      other: other,
      profit: profit,
      margin: margin,
      discount: discount,
      reportMonth: actual ? actual.month : null
    };
  }

  function marginStatus(margin) {
    if (margin == null) return MISSING;
    if (margin < 0.25) return "ниже 25%";
    if (margin <= 0.30) return "25–30%";
    return "выше 30%";
  }

  function marginClass(margin) {
    if (margin == null) return "";
    if (margin < 0.25) return " band-red";
    if (margin <= 0.30) return " band-yellow";
    return " band-green";
  }

  function unitAudit(row) {
    var econ = saleEconomics(row);
    var missing = [];
    if (econ.sale == null) missing.push("цена продажи");
    if (row.accountedRub == null) missing.push("себестоимость");
    if (econ.rate == null) missing.push("ставка комиссии");
    if (econ.taxRate == null) missing.push("настройка налога");
    var checks = [];
    var ml = Number(String(row.volume).replace(/[^0-9.]/g, ""));
    if (!row.saleVolumeConfirmed && /мл/.test(row.volume) && ml >= 200 && row.weightKg != null && row.weightKg < ml / 2000) {
      checks.push("Сверить объём и вес: для " + row.volume + " указан вес " + weightText(row) + ". Возможна ошибка сопоставления варианта; себестоимость требует проверки.");
    }
    if (row.commissionRateSource === "brand" || row.commissionRateSource === "tariff") {
      checks.push("Рассчитано по тарифу. Для этого артикула своя строка не найдена.");
    }
    if (econ.list != null && econ.sale != null && econ.sale > econ.list) {
      checks.push("Цена после скидки выше витринной. Проверьте выгрузку цен.");
    }
    var gaps = UNFILLED_SELLING.slice();
    if (!row.filmExcluded && (row.filmRub == null || row.filmRub === "")) missing.push("плёнка для упаковки");
    if (row.materialsRub == null || row.materialsRub === "") gaps.push("расходные материалы");
    if (econ.other == null) gaps.push("прочие расходы продажи");
    return { econ: econ, missing: missing, checks: checks, gaps: gaps,
      key: missing.length ? "missing" : checks.length ? "check" : "estimate" };
  }

  function unitStatus(audit) {
    if (audit.missing.length) return "Не хватает данных";
    if (audit.checks.length) return "Нужна проверка";
    return "Предварительный расчёт";
  }

  function unitFacts(lines) {
    return "<dl class='unit-facts'>" + lines.map(function (line) {
      return "<div" + (line[2] ? " class='unit-subtotal'" : "") + "><dt>" + esc(line[0]) + "</dt><dd>" + esc(line[1]) + "</dd></div>";
    }).join("") + "</dl>";
  }

  function appliedText(excluded, value) {
    return excluded ? "не применяется" : rub(value);
  }

  function filmFact(row) {
    if (row.filmExcluded) return "не применяется";
    if (row.filmRub == null || row.filmRub === "") return MISSING;
    return rub(row.filmRub) + " · " + (row.filmStatus || "Оценка");
  }

  function unitDetail(row) {
    var audit = unitAudit(row), econ = audit.econ;
    var commissionSource = econ.reportMonth ? "Источник удержания: отчёт исполнителя за "+econ.reportMonth+"; исторические суммы, не текущий тариф." : row.commissionRateNote || "Источник ставки не указан.";
    var purchaseNote = row.freightExcluded
      ? "Закупка задана в рублях. Доставки до Москвы в этой сумме нет, вес и тариф в расчёт не входят."
      : row.allocatedFreightRub != null
        ? qty(row.cnyPrice) + " ¥ × " + rateLabel(row.rate) + " ₽/¥. Расходы поставки партии " + (row.batchId || "") + " уже разнесены по количеству и входят в себестоимость один раз: " + rub(row.allocatedFreightRub) + " на штуку. Для этой поставки используется доля партии, без веса и тарифа 400 ₽/кг."
        : qty(row.cnyPrice) + " ¥ × " + qty(row.rate) + " ₽/¥; доставка: " + weightText(row) + " × " + tariffText(row) + ".";
    var freightText = row.freightExcluded ? "не считается" : rub(row.freightRub);
    var baseLabel = row.freightExcluded ? "Закупка без доставки до Москвы" : "Закупка с доставкой";
    var accountedLabel = row.freightExcluded ? "Товар и подготовка — учтено, без доставки до Москвы" : "Товар с доставкой и подготовкой — учтено";
    return "<details class='unit-breakdown'><summary>Из чего складывается расчёт</summary>"
      + "<h4>1. Закупка и доставка до Москвы</h4>"
      + "<p class='note'>" + esc(purchaseNote) + "</p>"
      + unitFacts([["Закупка", rub(row.purchaseRub)], ["Международная доставка", freightText], [baseLabel, rub(row.baseRub), true]])
      + "<h4>2. Подготовка одной штуки</h4>"
      + unitFacts([["Этикетка на товар", rub(row.productLabelRub)], ["Этикетка на коробку", appliedText(row.boxLabelExcluded, row.boxLabelRub)], ["Коробочка", appliedText(row.boxExcluded, row.boxRub)], ["Упаковщик", rub(row.packerRub)], ["Плёнка для упаковки", filmFact(row)], ["Расходные материалы", rub(row.materialsRub)], [accountedLabel, rub(row.accountedRub), true]])
      + "<h4>3. Продажа одной штуки</h4>"
      + unitFacts([["Витринная цена", rub(econ.list)], ["Цена покупателю после скидки", rub(econ.sale), true], [econ.reportMonth ? "Удержанная комиссия по отчёту" : "Комиссия по модели, " + percentText(econ.rate), rub(econ.commission)], ["Налог по настройке, " + percentText(econ.taxRate), rub(econ.tax)], ["Прочие учтённые расходы продажи", rub(econ.other)], ["Остаток после учтённых затрат", rub(econ.profit), true], ["Доля остатка в цене продажи", percentText(econ.margin)]])
      + "<p class='note'>Скидка второй раз не вычитается. Остаток — предварительная оценка на одну продажу по указанному источнику, до неучтённых расходов; не чистая прибыль за месяц.</p>"
      + (row.priceNote ? "<p class='note'>" + esc(row.priceNote) + "</p>" : "")
      + (econ.reportMonth ? "<p class='note'>Продажа и удержанная комиссия взяты из отчёта за "+esc(econ.reportMonth)+". Это историческая продажа; текущий тариф не заявляется. Сумма комиссии взята напрямую из отчёта, без повторного вычитания скидки.</p>" : "")
      + "<h4>Что ещё нужно проверить</h4><ul class='unit-check-list'>"
      + (audit.missing.length ? "<li>Для расчёта не хватает: " + esc(audit.missing.join(", ")) + ".</li>" : "")
      + audit.checks.map(function (message) { return "<li>" + esc(message) + "</li>"; }).join("")
      + "<li>Не подтверждены или не выделены отдельно: " + esc(audit.gaps.join(", ")) + ". Нужны сумма либо подтверждение, что статья не применяется или уже включена.</li>"
      + "<li>Резерв на непредвиденные расходы не задан. В расчёт не включён.</li>"
      + "<li>Закупочные данные: " + esc(row.status || MISSING) + "; вес: " + esc(row.weightStatus || MISSING) + ".</li>"
      + "<li>" + esc(commissionSource) + " Историческая ставка не подтверждает текущий тариф.</li>"
      + (econ.reportMonth ? "<li>Комиссия взята из фактического удержания отчёта; скидка повторно не вычитается.</li>" : "<li>Формула комиссии требует сверки с отчётом: модель умножает цену после скидки на ставку.</li>")
      + "</ul></details>";
  }

  function unitCard(row, index) {
    var audit = unitAudit(row), econ = audit.econ;
    var signal = econ.profit != null && econ.profit < 0 ? " unit-loss" : "";
    var articleShown = row.article ? row.article : "Нет данных";
    var linkLine = "";
    if (row.batchId || row.alcorArticle != null) {
      var alcorShown = row.alcorArticle ? row.alcorArticle : "Нет данных";
      linkLine = "<p class='unit-article'>Алькор: <b>" + esc(alcorShown) + "</b>"
        + (row.batchId ? " · Партия " + esc(row.batchId) : "")
        + (row.batchQty != null ? " · " + esc(String(row.batchQty)) + " шт." : "")
        + "</p>";
    }
    return "<article class='unit-product" + signal + "' data-unit-index='" + index + "' data-unit-key='" + audit.key + "'>"
      + "<header class='unit-product-head'><span class='unit-brand-label'>" + esc(row.brand) + " · " + esc(row.volume || "объём в названии не указан") + "</span>"
      + "<span class='unit-badge " + audit.key + "'>" + esc(unitStatus(audit)) + "</span></header>"
      + "<h3>" + esc(row.name) + "</h3><p class='unit-article'>Артикул: <b>" + esc(articleShown) + "</b> · " + esc(row.productType) + "</p>"
      + linkLine
      + "<div class='unit-metrics'><div><span>Цена продажи</span><strong>" + esc(rub(econ.sale)) + "</strong><small>" + (row.wholesaleChannel ? "оптовый прайс" : econ.reportMonth ? "по отчёту за "+esc(econ.reportMonth) : "после скидки, по выгрузке") + (row.priceAsOf ? " " + (row.wholesaleChannel ? "с " : "") + esc(dayText(row.priceAsOf)) : "") + "</small></div>"
      + "<div><span>Товар и подготовка</span><strong>" + esc(rub(row.accountedRub)) + "</strong><small>" + (row.freightExcluded ? "закупка без доставки до Москвы, этикетка на товар, упаковщик" : "закупка, доставка, упаковка") + (row.filmExcluded ? "" : ", плёнка") + "</small></div>"
      + "<div class='unit-result'><span>Остаток с продажи · оценка</span><strong>" + esc(rub(econ.profit)) + "</strong><small>" + (econ.margin == null ? "нужны исходные данные" : esc(percentText(econ.margin)) + " от цены · до неучтённых расходов") + "</small></div></div>"
      + (econ.reportMonth ? "<p class='unit-notice'>Расчёт по фактическому отчёту за "+esc(econ.reportMonth)+": средние суммы на одну штуку, с закупкой из карточки. Ставка комиссии показана до скидки исполнителя; сумма комиссии — фактическое удержание после неё.</p>" : "")
      + "<p class='unit-deductions'>Комиссия: " + esc(percentText(econ.rate)) + (row.commissionObservedFrom ? " с " + esc(dayText(row.commissionObservedFrom)) : "") + " / " + esc(rub(econ.commission)) + " · Налог: " + (row.taxExcluded ? "не применяется к прямому опту" : esc(percentText(econ.taxRate)) + " / " + esc(rub(econ.tax))) + "</p>"
      + "<p class='unit-deductions'>Плёнка для упаковки: " + esc(filmFact(row)) + "</p>"
      + (row.freightExcluded ? "<p class='unit-notice'>Доставка до Москвы не входит в закупку и не считается. Индивидуальная коробочка и этикетка на коробку не применяются.</p>" : "")
      + (row.allocatedFreightRub != null ? "<p class='unit-notice'>Доля расходов поставки уже разнесена по количеству и входит в себестоимость один раз. Тариф 400 ₽/кг для этой поставки повторно не добавляется.</p>" : "")
      + (row.cardNote ? "<p class='unit-notice'>" + esc(row.cardNote) + "</p>" : "")
      + (audit.missing.length ? "<p class='unit-notice'>Заполнить: " + esc(audit.missing.join(", ")) + ".</p>" : "")
      + (audit.checks.length ? "<p class='unit-notice'>" + esc(audit.checks[0]) + "</p>" : "")
      + unitDetail(row) + unitHistoricalTable(row) + "</article>";
  }

  function tariffHistory() {
    var rows = (DATA.unitEconomics && DATA.unitEconomics.tariffs) || [];
    if (!rows.length) return "";
    var body = rows.map(function (row) {
      return "<tr><td>" + esc(row.article) + "</td><td class='num'>" + esc(percentText(row.rate)) + "</td><td>"
        + esc(dayText(row.observedFrom)) + "</td><td>" + esc(dayText(row.observedTo)) + "</td><td>"
        + esc(row.source) + "</td><td>" + esc(row.status) + (row.current ? " · текущая карточка" : "") + "</td></tr>";
    }).join("");
    return "<details class='unit-breakdown'><summary>История наблюдаемых ставок</summary>"
      + "<p class='note'>Дата — первая и последняя строка отчёта с этой ставкой. Это не дата изменения договора. Ставка без строки с июня 2026 на текущую продажу не ставится.</p>"
      + "<div class='table-wrap'><table><thead><tr><th>Артикул</th><th class='num'>Ставка</th><th>Наблюдается с</th><th>Последняя строка</th><th>Документ-источник</th><th>Статус</th></tr></thead><tbody>"
      + body + "</tbody></table></div></details>";
  }

  function renderUnitPage(state) {
    var rows = unitCatalog();
    var brands = uniqueValues(rows.concat((DATA.brands || []).map(function (name) { return { brand: name }; })), "brand");
    var pricesDate = dayText(DATA.unitEconomics && DATA.unitEconomics.priceAsOf) || "дата не указана";
    return "<section id='unit'><div class='unit-heading'><div><h2>Экономика одного товара</h2>"
      + "<p class='lead'>За сколько продаём, сколько тратим и что остаётся с одной штуки.</p></div><span class='unit-date'>Цены: " + esc(pricesDate) + "</span></div>"
      + "<div class='unit-intro'><strong>Сейчас это предварительная оценка.</strong> Часть расходов и текущие комиссии ещё нужно сверить. Положительный остаток не означает чистую прибыль. Цены в магазине здесь не меняются. Историческая ставка на текущую продажу не переносится.</div>"
      + tariffHistory()
      + "<div class='unit-overview' aria-label='Готовность расчётов'>"
      + "<div><strong id='unit-total'>" + rows.length + "</strong><span>товаров в выборке</span></div>"
      + "<div><strong id='unit-estimates'>—</strong><span>с предварительным результатом</span></div>"
      + "<div><strong id='unit-gaps'>—</strong><span>без цены, комиссии или затрат</span></div></div>"
      + "<form class='filters unit-filters' id='unit-filters'>"
      + "<label>Бренд<select id='unit-brand'><option value=''>Все бренды</option>" + unitOptions(brands, state.brand, state.brand) + "</select></label>"
      + "<label>Тип товара<select id='unit-type'><option value=''>Все типы</option>" + unitOptions(uniqueValues(rows, "productType"), "", "") + "</select></label>"
      + "<label>Объём<select id='unit-volume'><option value=''>Все объёмы</option>" + unitOptions(uniqueValues(rows, "volume"), "", "") + "</select></label>"
      + "<label class='unit-search'>Поиск<input id='unit-query' type='search' placeholder='Артикул, бренд или название'></label>"
      + "<label>Что показать<select id='unit-status'><option value=''>Все товары</option><option value='missing'>Не хватает данных</option><option value='check'>Нужна проверка</option><option value='calculated'>Есть предварительный результат</option><option value='loss'>Отрицательный остаток</option></select></label>"
      + "<label>Порядок<select id='unit-sort'><option value='catalog'>По бренду и названию</option><option value='profit-asc'>Остаток: сначала меньше</option><option value='profit-desc'>Остаток: сначала больше</option><option value='price-asc'>Цена: сначала меньше</option></select></label>"
      + "<button type='button' class='secondary' id='unit-reset'>Сбросить</button></form>"
      + "<div class='unit-toolbar'><p class='muted' id='unit-count' role='status' aria-live='polite'></p><button type='button' class='secondary' id='unit-export'>Скачать выборку CSV</button></div>"
      + "<p class='unit-empty panel' id='unit-empty' hidden>По этим условиям товары не найдены. Измените фильтры или нажмите «Сбросить».</p>"
      + "<div class='unit-products' id='unit-products'>" + rows.map(unitCard).join("") + "</div>"
      + "<details class='fold unit-method'><summary>Как читать цифры и откуда они взяты</summary>"
      + "<p>Цена продажи — цена после скидки из выгрузки Л’Этуаль от " + esc(pricesDate) + ". Это не подтверждение цены каждой исторической продажи. Итоги года находятся на вкладке «Прибыль».</p>"
      + "<p>Товар и подготовка = цена в юанях × курс + вес × тариф доставки + две этикетки + коробочка + упаковщик + плёнка, если товар упаковывается в плёнку, + известные расходные материалы. Плёнка — отдельная оценка, не часть упаковщика, коробки, этикеток и других материалов. Это сумма учтённых затрат; полнота импортных расходов ещё требует сверки. Если закупка задана в рублях, юани и доставка до Москвы в сумму не входят: этой доставки в указанной закупке нет. У таких строк нет индивидуальной коробочки и этикетки на коробку. Этикетка на товар и упаковщик остаются.</p>"
      + "<p>Остаток = цена продажи − товар и подготовка − комиссия по модели − налог по настройке − известные прочие расходы продажи. Пустые статьи не считаются подтверждённым нулём; результат неполный.</p>"
      + "<p>Налог " + esc(percentText(DATA.unitEconomics && DATA.unitEconomics.taxRate)) + " от цены продажи — заданное пользователем допущение для ИП, не проверка налогового режима. Ставки комиссии взяты из исторических отчётов; перенос ставки с бренда отмечен на товаре. Порядок учёта скидок в комиссии нужно подтвердить документом.</p>"
      + "<p>Закупочные цены, вес и стоимость подготовки сохранены из исходных данных. Эта страница только показывает расчёт: постоянные изменения исходных затрат нужно внести в файл учёта и повторно опубликовать данные. CSV — выгрузка текущей выборки для проверки, не замена файла партий и остатков.</p></details></section>";
  }

  function bindUnitPage() {
    var root = document.getElementById("unit");
    if (!root) return;
    var catalog = unitCatalog();
    var brand = document.getElementById("unit-brand"), type = document.getElementById("unit-type");
    var volume = document.getElementById("unit-volume"), query = document.getElementById("unit-query");
    var status = document.getElementById("unit-status"), sort = document.getElementById("unit-sort");
    var container = document.getElementById("unit-products");
    var cards = Array.from(container.querySelectorAll("[data-unit-index]"));
    var visibleRows = [];
    function normal(text) { return String(text || "").toLowerCase().replace(/ё/g, "е").trim(); }
    function apply() {
      var text = normal(query.value);
      visibleRows = [];
      cards.forEach(function (card) {
        var row = catalog[Number(card.dataset.unitIndex)], audit = unitAudit(row);
        var visible = (!brand.value || row.brand === brand.value) && (!type.value || row.productType === type.value)
          && (!volume.value || row.volume === volume.value)
          && (!text || normal([row.article, row.brand, row.name, row.volume, row.alcorArticle, row.batchId].join(" ")).indexOf(text) !== -1)
          && (!status.value || (status.value === "calculated" ? audit.econ.profit != null
            : status.value === "loss" ? audit.econ.profit != null && audit.econ.profit < 0 : audit.key === status.value));
        card.hidden = !visible;
        if (visible) visibleRows.push({ row: row, card: card, audit: audit });
      });
      visibleRows.sort(function (a, b) {
        if (sort.value !== "catalog") {
          var av = sort.value === "price-asc" ? a.audit.econ.sale : a.audit.econ.profit;
          var bv = sort.value === "price-asc" ? b.audit.econ.sale : b.audit.econ.profit;
          if (av == null && bv != null) return 1;
          if (bv == null && av != null) return -1;
          if (av != null && bv != null && av !== bv) return sort.value === "profit-desc" ? bv - av : av - bv;
        }
        return (a.row.brand + a.row.name + a.row.volume).localeCompare(b.row.brand + b.row.name + b.row.volume, "ru", { numeric: true });
      });
      visibleRows.forEach(function (entry) { container.appendChild(entry.card); });
      var estimates = visibleRows.filter(function (entry) { return entry.audit.econ.profit != null; }).length;
      document.getElementById("unit-total").textContent = visibleRows.length;
      document.getElementById("unit-estimates").textContent = estimates;
      document.getElementById("unit-gaps").textContent = visibleRows.length - estimates;
      document.getElementById("unit-count").textContent = "Показано " + visibleRows.length + " из " + catalog.length + ". Все денежные суммы — на 1 штуку.";
      document.getElementById("unit-empty").hidden = visibleRows.length > 0;
      document.getElementById("unit-export").disabled = !visibleRows.length;
    }
    root.querySelector("#unit-filters").addEventListener("submit", function (event) { event.preventDefault(); });
    [brand, type, volume, status, sort].forEach(function (node) { node.addEventListener("change", apply); });
    query.addEventListener("input", apply);
    document.getElementById("unit-reset").addEventListener("click", function () {
      [brand, type, volume, query, status].forEach(function (node) { node.value = ""; });
      sort.value = "catalog"; apply();
    });
    document.getElementById("unit-export").addEventListener("click", function () {
      var values = [["Бренд", "Артикул", "Наименование", "Объём", "Цена продажи, руб.", "Товар и подготовка (учтено), руб.", "Комиссия по модели, руб.", "Налог по настройке, руб.", "Остаток (предварительно), руб.", "Доля остатка, %", "Статус", "Что проверить"]];
      visibleRows.forEach(function (entry) {
        var row = entry.row, a = entry.audit, e = a.econ;
        function number(value) { return value == null ? "" : String(roundMoney(value)).replace(".", ","); }
        values.push([row.brand, row.article, row.name, row.volume, number(e.sale), number(row.accountedRub), number(e.commission), number(e.tax), number(e.profit), number(e.margin == null ? null : e.margin * 100), unitStatus(a), a.missing.concat(a.checks, a.gaps, ["Комиссия и скидки требуют сверки; резерв не задан"]).join("; ")]);
      });
      var csv = "\uFEFF" + values.map(function (row) { return row.map(function (value) {
        var text = String(value == null ? "" : value);
        if (/^[=+@\t\r]/.test(text) || /^-[^\d]/.test(text)) text = "'" + text;
        return '"' + text.replace(/"/g, '""') + '"';
      }).join(";"); }).join("\r\n");
      var url = URL.createObjectURL(new Blob([csv], { type: "text/csv;charset=utf-8;" }));
      var link = document.createElement("a"); link.href = url; link.download = "MA_Distribution_unit_review.csv";
      document.body.appendChild(link); link.click(); link.remove();
      setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    });
    apply();
  }

  function renderMonth(key, state) {
    const row = DATA.months.filter(function (item) { return item.month === key; })[0];
    if (!row) return "<p>Такого месяца нет.</p>";
    const name = MONTH_NAME[key.slice(5)] + " " + key.slice(0, 4);
    if (row.movementState === "future") {
      return "<p><a href='#year'>К сводке</a></p><div class='panel'><p>" + esc(name) + ". Период ещё не наступил. Нулевые продажи не подставлены.</p></div>";
    }
    let html = "<p><a href='#year'>К сводке</a></p><div class='panel'><p><b>" + esc(name) + ".</b> " + esc(statusText(row)) + "</p>";
    if (row.movementState === "month" || row.movementState === "partial") {
      html += "<p>Заказы и доставки: " + esc(dayText(row.analyticsStart)) + "–" + esc(dayText(row.analyticsEnd))
        + ". Заказано " + esc(qty(row.orderedQty)) + " шт. на " + esc(money(row.orderedKop))
        + ", доставлено " + esc(qty(row.deliveredQty)) + " шт. на " + esc(money(row.deliveredKop)) + ".</p>";
    } else {
      html += "<p>Файл заказов: Нет данных.</p>";
    }
    html += financeParagraph(row) + "</div>";
    if (state.brand) {
      html += "<p class='muted'>Фильтр бренда: " + esc(state.brand) + ". Товары и склады ниже — этого бренда. Подвал выше — на весь отчёт.</p>";
    }
    const lines = linesOf(row, state.brand);
    const brands = rollup(lines, "brand");
    if (brands.length) {
      html += "<h2>Бренды</h2><div class='table-wrap'><table><thead><tr><th>Бренд</th><th class='num'>Заказано, шт.</th><th class='num'>Заказано</th><th class='num'>Доставлено, шт.</th><th class='num'>Доставлено</th></tr></thead><tbody>"
        + brands.map(function (item) {
          return "<tr><td>" + esc(brandLabel(item.key)) + "</td><td class='num'>" + esc(qty(item.orderedQty)) + "</td><td class='num'>" + esc(money(item.orderedKop)) + "</td><td class='num'>" + esc(qty(item.deliveredQty)) + "</td><td class='num'>" + esc(money(item.deliveredKop)) + "</td></tr>";
        }).join("") + "</tbody></table></div>";
    }
    const places = rollup(lines, "warehouse");
    if (places.length) {
      html += "<h2>Склады</h2><p class='muted'>Колонка «Всего» в сумму не входит.</p><div class='table-wrap'><table><thead><tr><th>Склад</th><th class='num'>Заказано, шт.</th><th class='num'>Заказано</th><th class='num'>Доставлено, шт.</th><th class='num'>Доставлено</th></tr></thead><tbody>"
        + places.map(function (item) {
          return "<tr><td>" + esc(item.key) + "</td><td class='num'>" + esc(qty(item.orderedQty)) + "</td><td class='num'>" + esc(money(item.orderedKop)) + "</td><td class='num'>" + esc(qty(item.deliveredQty)) + "</td><td class='num'>" + esc(money(item.deliveredKop)) + "</td></tr>";
        }).join("") + "</tbody></table></div>";
    }
    const products = rollup(lines.map(function (line) {
      return Object.assign({}, line, { group: line.article + "\0" + line.brand + "\0" + line.name });
    }), "group").map(function (item) {
      const parts = item.key.split("\0");
      return { article: parts[0], brand: parts[1], name: parts[2], orderedQty: item.orderedQty, orderedKop: item.orderedKop, deliveredQty: item.deliveredQty, deliveredKop: item.deliveredKop };
    });
    const byQty = products.slice().sort(function (a, b) { return b.deliveredQty - a.deliveredQty || b.deliveredKop - a.deliveredKop; });
    html += productTable(products, "Товары по сумме доставки") + productTable(byQty, "Товары по количеству доставки");
    html += "<h2>Прибыль</h2><p><a href='#profit/" + esc(key) + "/" + esc(key) + "'>Открыть расчёт за " + esc(name) + "</a>. Заказы этого экрана в прибыль не подставляются.</p>";
    return html;
  }

  function renderHome(state) {
    const chosen = screenMonths(state.from, state.to);
    const movement = movementFigures(chosen, state.brand);
    const moveWindow = windowPhrase(chosen, "useMovement", "analyticsStart", "analyticsEnd");
    const finWindow = windowPhrase(chosen, "useFinance", "financeStart", "financeEnd");
    const movePartial = partialNames(chosen, "useMovement", "movementState");
    const finPartial = partialNames(chosen, "useFinance", "financeState");
    const brandNote = state.brand ? " Бренд карточек и рейтинга: " + state.brand + "." : "";
    let orderedSub;
    let deliveredSub;
    if (movement && movement.checkedEmpty) {
      orderedSub = "В загруженных файлах за " + esc(moveWindow) + " движения бренда нет. Это проверенный ноль.";
      deliveredSub = orderedSub;
    } else if (!movement) {
      orderedSub = "За выбранные даты отдельного файла заказов нет. Ноль не подставлен.";
      deliveredSub = orderedSub;
    } else {
      orderedSub = "Источник: аналитика продаж со складами, отдельные файлы месяцев. Период файлов: " + esc(moveWindow) + "."
        + (movePartial.length ? " Неполный месяц внутри суммы: " + esc(movePartial.join(", ")) + "." : "")
        + " Это сумма заказов, не выручка и не поступление денег." + esc(brandNote);
      deliveredSub = "Источник: та же аналитика, колонка доставки. Период файлов: " + esc(moveWindow) + "."
        + (movePartial.length ? " Неполный месяц внутри суммы: " + esc(movePartial.join(", ")) + "." : "")
        + " Кабинет относит доставку к реестру курьера, сюда входят и более ранние заказы. Возврат из этой суммы не вычтен. Рядом с реализацией отчёта исполнителя эта сумма второй раз не прибавляется.";
    }
    let returnsValue = MISSING;
    let returnsSub = "Отчёта исполнителя за выбранные даты нет. Ноль не подставлен.";
    let payoutValue = MISSING;
    let payoutSub = "Отчёта исполнителя за выбранные даты нет.";
    let commissionValue = MISSING;
    let commissionSub = "Отчёта исполнителя за выбранные даты нет.";
    if (state.brand) {
      returnsSub = "Возвраты записаны в подвале отчёта и по брендам не разложены.";
      payoutSub = "Подвал «к оплате» общий на весь отчёт. На один бренд он не делится, ноль вместо него не стоит.";
      const financeRows = chosen.filter(function (row) { return row.useFinance; });
      if (financeRows.length) {
        const commission = financeRows.reduce(function (acc, row) {
          return acc + (row.lineBrands || []).filter(function (item) { return item.brand === state.brand; })
            .reduce(function (inner, item) { return inner + item.commissionKop; }, 0);
        }, 0);
        const found = financeRows.some(function (row) {
          return (row.lineBrands || []).some(function (item) { return item.brand === state.brand; });
        });
        commissionValue = found ? esc(money(commission)) : "0 ₽";
        commissionSub = found
          ? "Источник: строки отчётов исполнителя бренда " + esc(state.brand) + " за " + esc(finWindow) + ". Это вознаграждение в строках. Скидка исполнителя лежит в подвале и по брендам не разложена."
          : "В строках загруженных отчётов этого бренда нет. Это проверенный ноль, не пустой месяц.";
      }
    } else {
      const returns = sumKop(chosen, "returnsKop", "useFinance");
      const payout = sumKop(chosen, "payoutKop", "useFinance");
      const commission = sumKop(chosen, "commissionAfterKop", "useFinance");
      const advances = sumKop(chosen, "advancesKop", "useFinance");
      const marketing = sumKop(chosen, "marketingKop", "useFinance");
      const finNote = finPartial.length ? " Неполный месяц внутри суммы: " + esc(finPartial.join(", ")) + "." : "";
      if (returns != null) {
        returnsValue = esc(money(returns));
        returnsSub = "Источник: подвал отчётов исполнителя. Период отчётов: " + esc(finWindow) + "." + finNote + " Из колонки доставки эта сумма не вычиталась.";
      }
      if (payout != null) {
        payoutValue = esc(money(payout));
        payoutSub = "Источник: строка «к оплате» в подвале. Период отчётов: " + esc(finWindow) + "." + finNote
          + " Это начисление. Аванс из этой строки уже вычтен и приходит отдельным платежом. Комиссия из этой суммы повторно не вычитается. Себестоимость и расчётный налог учитываются отдельно в разделе «Прибыль».";
      }
      if (commission != null) {
        commissionValue = esc(money(commission));
        commissionSub = "Вознаграждение после скидки. Период отчётов: " + esc(finWindow) + ". Скидка исполнителя уже внутри этой суммы. Авансы " + esc(money(advances)) + ". Маркетинг в подвале " + esc(money(marketing)) + ": это цифра отчёта. Логистика: Нет данных.";
      }
    }
    const cards = [
      card("Заказано", pairValue(movement && movement.orderedKop, movement && movement.orderedQty), orderedSub, "#goods", "Товары"),
      card("Доставлено / реализовано в аналитике", pairValue(movement && movement.deliveredKop, movement && movement.deliveredQty), deliveredSub, "#goods", "Товары"),
      card("Возвраты", returnsValue, returnsSub, "#year", "По месяцам"),
      card("Начислено к выплате", payoutValue, payoutSub, "#year", "По месяцам", "warn"),
      cashCard(state, chosen),
      card("Комиссия и другие удержания", commissionValue, commissionSub, "#year", "По месяцам"),
    ].join("");
    const goods = movement ? movement.products : [];
    const byQty = goods.slice().sort(function (a, b) { return b.deliveredQty - a.deliveredQty || b.deliveredKop - a.deliveredKop; }).slice(0, 8);
    const brandTableNote = state.brand
      ? "<p>Фильтр бренда меняет карточки заказов, график заказов и рейтинг товаров. Таблица ниже остаётся по всему кабинету: подвал отчёта на бренд не делится.</p>"
      : "";
    return "<p class='muted'>" + esc(DATA.entity) + ". " + esc(DATA.taxNote) + " Сейчас открыт кабинет Л’Этуаль.</p>"
      + filterForm(state)
      + letuReportNotice(state)
      + "<section id='period'><p class='lead' id='paid'>Крупные цифры ниже — заказы, начисления и деньги, которые уже пришли по отчётам выбранных дат.</p>"
      + "<div class='grid cards'>" + cards + "</div></section>"
      + "<h2>Графики</h2>" + orderChart(chosen, state.brand) + accrualCharts(chosen)
      + "<section id='year'><h2>Месяцы 2026</h2><div class='panel'><p>Январь 2026 на этой таблице есть: у него свой файл заказов и свой отчёт исполнителя. Свод с 1 января по 27 октября в итог не прибавляется и по месяцам не режется.</p></div>"
      + brandTableNote + yearTable(chosen) + spanCheck(state.from, state.to, movement, state.brand)
      + "<h2>Динамика</h2><div class='panel'>" + dynamics(chosen) + "<p>План не задан. Прогноз не построен: в аналитике нет подневной ленты заказов.</p></div></section>"
      + "<section><h2>Прибыль</h2><p class='muted'>Помесячный расчёт открывается отдельно. Заказы, начисления к выплате и поступления на счёт на этой сводке прибылью не называются.</p><p><a class='button' href='#profit'>Открыть прибыль</a> <a class='button secondary' href='#expenses'>Расходы бизнеса</a></p></section>"
      + "<h2 id='goods'>Рейтинг товаров</h2><p class='muted'>Сложены отдельные файлы месяцев внутри выбранных дат. Сводный файл второй раз не прибавлен. Себестоимости нет, поэтому место в списке — по доставке, не по прибыли.</p>"
      + productTable(goods.slice(0, 8), "По сумме доставки") + productTable(byQty, "По количеству доставки")
      + stockBlock()
      + "<h2>Площадки и кабинеты</h2><div class='panel'><p>Сейчас заполнен один кабинет: Л’Этуаль, ИП Барская Регина Александровна. Остальные площадки на этой странице не смешаны с Л’Этуаль.</p><ul>"
      + "<li>Wildberries, кабинет ИП и кабинет ООО — не подключено. Нет данных.</li>"
      + "<li>Ozon, кабинеты ИП и ООО — не подключено. Нет данных.</li>"
      + "<li>Свой интернет-магазин — не подключено. Нет данных.</li></ul></div>"
      + receiptPanel()
      + "<div class='ask' id='ask'><p><b>Как сверены поступления.</b> Две выписки с 1 января по 29 октября 2026. Плательщик — " + esc(DATA.receipts.payer) + ". Номера счетов и платёжек на страницу не вынесены. Платёж с номером загруженного отчёта совпал со строкой «к оплате». Платёж промежуточного отчёта совпал со строкой «всего авансов» того же месяца. Отчёты декабря 2025, оплаченные уже в 2026 году, в месяцы 2026 не прибавлены. " + NO_CASH + " остаётся только там, где платежа в выписке нет.</p></div>";
  }

  function percentOf(part, whole) {
    if (part == null || !whole) return MISSING;
    var scaled = Math.round((part / whole) * 1000) / 10;
    var negative = scaled < 0;
    var text = Math.abs(scaled).toFixed(1).replace(".", ",");
    if (text.slice(-2) === ",0") text = text.slice(0, -2);
    return (negative ? "−" : "") + text + "%";
  }

  function profitBounds() {
    var months = (DATA.profit && DATA.profit.months) || [];
    var ready = months.filter(function (row) { return row.view && row.view.resultKop != null; });
    var last = ready.length ? ready[ready.length - 1].month : "2026-10";
    var parts = location.hash.replace(/^#/, "").split("/");
    var from = "2026-01";
    var to = last;
    if (parts[0] === "profit" && parts.length === 3 && /^\d{4}-\d{2}$/.test(parts[1]) && /^\d{4}-\d{2}$/.test(parts[2])) {
      from = parts[1];
      to = parts[2];
    }
    if (from > to) {
      var swap = from;
      from = to;
      to = swap;
    }
    return { from: from, to: to, last: last };
  }

  function profitSelection(bounds) {
    return ((DATA.profit && DATA.profit.months) || []).filter(function (row) {
      return row.month >= bounds.from && row.month <= bounds.to;
    });
  }

  function viewSum(rows, key) {
    var ready = rows.filter(function (row) { return row.view && row.view[key] != null; });
    if (!ready.length) return null;
    return ready.reduce(function (acc, row) { return acc + row.view[key]; }, 0);
  }

  function profitPreset(bounds) {
    if (bounds.from === "2026-01" && bounds.to === bounds.last) return "year";
    if (bounds.from === "2026-01" && bounds.to === "2026-09") return "jansep";
    return "custom";
  }

  function setProfitHash(from, to) {
    var next = "#profit/" + from + "/" + to;
    if (location.hash === next) render();
    else location.hash = next;
  }

  function monthTitle(month) {
    return MONTH_NAME[month.slice(5)] + " " + month.slice(0, 4);
  }

  function resultLabel(view) {
    if (!view || view.resultKop == null) return "Нет расчёта";
    if (view.costPolicy && !view.expensesComplete) return "Результат до неуточнённых расходов";
    if (view.filledRevenueKop === view.revenueKop) return "Предварительная чистая прибыль";
    return "Предварительный результат до недостающих затрат";
  }

  function profitBar(point, value, x, width, fill, tip, hatch) {
    var y1 = yOfProfit(value);
    var top = Math.min(profitY0, y1);
    var barH = Math.max(Math.abs(y1 - profitY0), 1);
    var mark = " class='profit-bar' data-profit-month='" + esc(point.month) + "'";
    var rect = "<rect" + mark + " x='" + x.toFixed(1) + "' y='" + top.toFixed(1) + "' width='" + width.toFixed(1) + "' height='" + barH.toFixed(1) + "' rx='3' fill='" + fill + "'><title>" + esc(tip) + "</title></rect>";
    if (!hatch) return rect;
    return rect + "<rect data-profit-month='" + esc(point.month) + "' x='" + x.toFixed(1) + "' y='" + top.toFixed(1) + "' width='" + width.toFixed(1) + "' height='" + barH.toFixed(1) + "' rx='3' fill='url(#profit-hatch)'><title>" + esc(tip) + "</title></rect>";
  }

  function drawProfitChart(rows, mode) {
    var points = [];
    var running = 0;
    var runningCovered = 0;
    var runningFilled = 0;
    var runningRevenue = 0;
    rows.forEach(function (row) {
      var view = row.view;
      var label = SHORT_MONTH[row.month.slice(5)];
      var title = monthTitle(row.month);
      if (!view || view.status === "future" || view.resultKop == null) {
        var why = view && view.status === "future" ? "период ещё не наступил" : "расчёта нет";
        points.push({
          month: row.month,
          value: null,
          covered: null,
          label: label,
          tip: title + ": " + why + ". В накопленный итог ноль не поставлен.",
        });
        return;
      }
      var kop = view.resultKop;
      var coveredKop = view.coveredResultKop;
      var gap = view.partial ? " Неполный месяц." : "";
      if (mode === "cumulative") {
        running += view.resultKop;
        runningCovered += view.coveredResultKop || 0;
        runningFilled += view.filledRevenueKop || 0;
        runningRevenue += view.revenueKop || 0;
        kop = running;
        coveredKop = runningCovered;
        points.push({
          month: row.month,
          value: kop / 100,
          kop: kop,
          covered: coveredKop / 100,
          coveredKop: coveredKop,
          label: label + (view.partial ? "*" : ""),
          partial: view.partial,
          kind: view.resultKind,
          tip: title + ": " + (runningFilled === runningRevenue ? "Предварительная чистая прибыль" : "Предварительный результат до недостающих затрат") + " " + money(kop) + ". Этот месяц: " + resultLabel(view) + " " + money(view.resultKop) + "." + gap,
          coveredTip: title + ": Прибыль рассчитанной части " + money(coveredKop) + ". Охват " + percentOf(runningFilled, runningRevenue) + "." + gap,
        });
        return;
      }
      var uncovered = view.resultKind === "remainder" ? " Часть себестоимости не заполнена." : "";
      points.push({
        month: row.month,
        value: kop / 100,
        kop: kop,
        covered: null,
        label: label + (view.partial ? "*" : ""),
        partial: view.partial,
        kind: view.resultKind,
        tip: title + ": " + resultLabel(view) + " " + money(kop) + "." + gap + uncovered,
      });
    });
    var nums = [];
    points.forEach(function (point) {
      if (point.value != null) nums.push(point.value);
      if (point.covered != null) nums.push(point.covered);
    });
    if (!nums.length) {
      return "<div class='chart-wrap' id='profit-chart'><h3 class='chart-title'>Результат по месяцам</h3><p>Нет месяцев с расчётом. Нулевой столбик не поставлен.</p></div>";
    }
    var min = Math.min(0, Math.min.apply(null, nums));
    var max = Math.max(0, Math.max.apply(null, nums));
    var pad = (max - min) * 0.12 || 1;
    var axisMin = min < 0 ? min - pad : min;
    var axisMax = max + pad;
    var span = axisMax - axisMin || 1;
    var width = 760;
    var height = 250;
    var padL = 72;
    var padR = 12;
    var padT = 16;
    var padB = 36;
    var plotW = width - padL - padR;
    var plotH = height - padT - padB;
    var group = plotW / points.length;
    var paired = mode === "cumulative";
    var barW = paired ? Math.min(14, group * 0.28) : Math.min(28, group * 0.62);
    yOfProfit = function (value) { return padT + plotH * (1 - (value - axisMin) / span); };
    profitY0 = yOfProfit(0);
    var svg = "<div class='chart-wrap' id='profit-chart'><h3 class='chart-title'>"
      + (paired ? "Накопленный предварительный результат" : "Результат по месяцам")
      + "</h3><svg class='chart profit-chart' viewBox='0 0 " + width + " " + height + "' role='img'>";
    svg += "<pattern id='profit-hatch' width='6' height='6' patternUnits='userSpaceOnUse' patternTransform='rotate(45)'><line x1='0' y1='0' x2='0' y2='6' stroke='#8C5E4A' stroke-width='2'/></pattern>";
    for (var step = 0; step < 4; step += 1) {
      var tick = axisMin + (axisMax - axisMin) * step / 3;
      var y = yOfProfit(tick);
      svg += "<line x1='" + padL + "' y1='" + y.toFixed(1) + "' x2='" + (width - padR) + "' y2='" + y.toFixed(1) + "' stroke='#E5DDD8'/>";
      svg += "<text x='" + (padL - 8) + "' y='" + (y + 4).toFixed(1) + "' text-anchor='end' font-size='11' fill='#6B6168'>" + esc(axisLabel(tick)) + "</text>";
    }
    svg += "<line x1='" + padL + "' y1='" + profitY0.toFixed(1) + "' x2='" + (width - padR) + "' y2='" + profitY0.toFixed(1) + "' stroke='#302B32' stroke-width='1'/>";
    points.forEach(function (point, index) {
      var cx = padL + (index + 0.5) * group;
      svg += "<text x='" + cx.toFixed(1) + "' y='" + (height - 12) + "' text-anchor='middle' font-size='11' fill='#6B6168'>" + esc(point.label) + "</text>";
      if (point.value == null) {
        svg += "<text x='" + cx.toFixed(1) + "' y='" + (profitY0 - 8).toFixed(1) + "' text-anchor='middle' font-size='11' fill='#8C5E4A'><title>" + esc(point.tip) + "</title>—</text>";
        return;
      }
      if (paired) {
        svg += profitBar(point, point.value, cx - barW - 1.5, barW, "#EBC2A6", point.tip, point.partial);
        svg += profitBar(point, point.covered, cx + 1.5, barW, "#69465F", point.coveredTip, false);
        return;
      }
      var fill = point.kind === "remainder" ? "#EBC2A6" : "#69465F";
      svg += profitBar(point, point.value, cx - barW / 2, barW, fill, point.tip, point.partial);
    });
    if (paired) {
      svg += "</svg><div class='legend'><span><i class='swatch' style='background:#EBC2A6'></i>Предварительный результат до недостающих затрат</span><span><i class='swatch' style='background:#69465F'></i>Прибыль рассчитанной части, в подсказке охват</span><span><i class='swatch' style='background:#8C5E4A'></i>Штриховка — неполный месяц</span><span>Прочерк — месяца в сумме нет</span></div>";
      svg += "<p class='muted'>Накопленный ряд складывает каждый выбранный месяц, у которого есть расчёт. Это не сумма только полных месяцев. Пока себестоимость покрывает не всю выручку, подпись ряда — «Предварительный результат до недостающих затрат». Второй ряд — прибыль рассчитанной части, охват написан в подсказке. Пропущенный месяц остаётся прочерком и нулём не заменён.</p></div>";
    } else {
      svg += "</svg><div class='legend'><span><i class='swatch' style='background:#69465F'></i>Себестоимость оценена по всей выручке месяца</span><span><i class='swatch' style='background:#EBC2A6'></i>Предварительный результат: часть себестоимости не заполнена</span><span><i class='swatch' style='background:#8C5E4A'></i>Штриховка — неполный месяц</span></div>";
      svg += "<p class='muted'>Высота столбика совпадает с крупной суммой карточки. Отрицательный результат ниже нуля. Звёздочка и штриховка — неполный месяц. Светлый столбик — предварительный результат до недостающих затрат.</p></div>";
    }
    return svg;
  }

  function profitFact(label, value, extra, note) {
    return "<div" + (extra || "") + "><dt>" + esc(label) + "</dt><dd>" + value + "</dd>" + (note ? "<p class='profit-note'>" + note + "</p>" : "") + "</div>";
  }

  function costLine(label, kop, chargedQty, excludedQty, unknownQty) {
    var notes = [];
    var value;
    var hasAmount = kop != null && (kop !== 0 || chargedQty);
    if (!hasAmount && excludedQty && !unknownQty) {
      value = "Подтверждённо не применяется";
      notes.push(qty(excludedQty) + " шт. В сумму не входит.");
    } else if (!hasAmount) {
      value = "Сумма неизвестна";
      notes.push("Ноль не поставлен.");
      if (excludedQty) notes.push("Для " + qty(excludedQty) + " шт. подтверждённо не применяется.");
    } else {
      value = money(kop);
      notes.push("Оценка.");
      if (chargedQty) notes.push(qty(chargedQty) + " шт.");
      if (excludedQty) notes.push("Для " + qty(excludedQty) + " шт. подтверждённо не применяется.");
      if (unknownQty) notes.push("Ещё " + qty(unknownQty) + " шт.: сумма неизвестна.");
    }
    return profitFact(label, esc(value), "", esc(notes.join(" ")));
  }

  function stateLine(label, value, note) {
    return profitFact(label, esc(value), "", esc(note));
  }

  function profitCard(row) {
    var view = row.view;
    if (view && view.costPolicy) return letuReportProfitCard(row);
    if (!view || view.status === "future" || view.resultKop == null) {
      var why = view && view.status === "future" ? "Период ещё не наступил. Нулевая прибыль не поставлена." : "Отчёта для расчёта нет. Ноль не подставлен.";
      return "<article class='unit-product profit-card' id='profit-month-" + esc(row.month) + "'><h3>" + esc(monthTitle(row.month)) + "</h3><p>" + esc(why) + "</p></article>";
    }
    var marginBase = view.resultKind === "preliminary" ? view.revenueKop : view.coveredRevenueKop;
    var marginPart = view.resultKind === "preliminary" ? view.resultKop : view.coveredResultKop;
    var marginName = view.resultKind === "preliminary" ? "Рентабельность" : "Рентабельность рассчитанной части";
    var tagClass = view.partial ? "partial" : (view.resultKind === "remainder" ? "preliminary" : "month_file");
    var unknownPack = view.missingPositiveQty || 0;
    var chain = [
      profitFact("Реализованные продажи", esc(money(view.turnoverKop)) + " · " + esc(qty(view.turnoverQty)) + " шт."),
      profitFact("Возвраты", esc(money(view.returnsKop)) + " · " + esc(qty(view.returnsQty)) + " шт."),
      profitFact("Выручка после возвратов", esc(money(view.revenueKop)), " class='unit-subtotal'"),
      profitFact("Закупочная себестоимость проданных товаров", esc(money(view.purchaseKop)), "", "Оценка по заполненной карточке артикула"),
      costLine("Международная доставка", view.freightKop, view.freightChargedQty || 0, view.freightExcludedQty || 0, unknownPack),
      profitFact("Себестоимость получения товара", esc(money(view.goodsKop)), " class='unit-subtotal'", "Уже включено в другой расход: закупка и международная доставка. Второй раз не вычитаются."),
      costLine("Этикетка на товар", view.labelKop, view.labelQty || 0, 0, unknownPack + (view.labelUnknownQty || 0)),
      costLine("Этикетка на коробку", view.boxLabelKop, view.boxLabelQty || 0, view.boxLabelExcludedQty || 0, unknownPack + (view.boxLabelUnknownQty || 0)),
      costLine("Коробочка", view.boxKop, view.boxQty || 0, view.boxExcludedQty || 0, unknownPack + (view.boxUnknownQty || 0)),
      costLine("Работа упаковщика", view.packerKop, view.packerQty || 0, 0, unknownPack + (view.packerUnknownQty || 0)),
      profitFact("Упаковочная плёнка", esc(money(view.filmKop)), "", qty(view.filmQty) + " шт. × 5 ₽ · " + (view.filmStatus || "Оценка") + ". В прочие материалы повторно не входит."),
      stateLine("Другие расходные материалы", "Сумма неизвестна", "Плёнка уже включена в строку выше. Отдельная сумма прочих материалов неизвестна, ноль не поставлен."),
      profitFact("Подготовка и упаковка", esc(money(view.prepKop + view.filmKop)), " class='unit-subtotal'", "Уже включено: этикетки, коробка, упаковщик и плёнка. Плёнка второй раз не вычитается."),
      profitFact("Фактическая комиссия Л’Этуаль", esc(money(view.commissionKop))),
      stateLine("Поездки на склад Л’Этуаль", "Сумма неизвестна", "Дата, площадка и расходы поездки в документах не найдены. Ноль не поставлен. Бензин внутри оплаты курьера повторно не прибавляется."),
      stateLine("Логистика", "Сумма неизвестна", "Ноль не поставлен."),
      stateLine("Хранение", "Сумма неизвестна", "Ноль не поставлен."),
      stateLine("Обработка возвратов", "Сумма неизвестна", "Ноль не поставлен."),
      stateLine("Декларации соответствия", "Не распределено", "Стоимость известна, срок и бренды — нет. Месячная доля в прибыль не начислена. Оплата в эту строку не входит."),
      profitFact("Реклама", esc(money(view.adsKop)), "", "Подтверждено отчётом. Это не неизвестная сумма."),
      stateLine("Общие расходы", "Сумма неизвестна", "По кабинету не заданы. Ноль не поставлен."),
      profitFact("Расчётный налог", esc(money(view.taxKop)), "", "Оценка. 7% от выручки после возвратов, до комиссии."),
      profitFact(resultLabel(view), esc(money(view.resultKop)), " class='unit-subtotal'"),
    ].join("");
    var afterGoods = view.revenueKop - view.goodsKop;
    var afterPrep = afterGoods - view.prepKop - view.filmKop;
    var afterFee = afterPrep - view.commissionKop - view.adsKop;
    var steps = [
      profitFact("После известной себестоимости получения", esc(money(afterGoods))),
      profitFact("После подготовки и плёнки", esc(money(afterPrep))),
      profitFact("После комиссии и рекламы", esc(money(afterFee))),
      profitFact("После расчётного налога", esc(money(view.resultKop)), " class='unit-subtotal'"),
    ].join("");
    var commissionRows = (view.commissionRows || []).map(function (item) {
      return "<div class='profit-sku'><b>" + esc(item.article) + "</b><span>" + esc(item.name || "") + "</span><span>База " + esc(money(item.baseKop)) + "</span><span>Ставка " + esc(item.rateLabel) + "</span><span>Вознаграждение " + esc(money(item.commissionKop)) + "</span><span>Скидка исполнителя " + esc(money(item.discountKop)) + "</span><span>В расчёте " + esc(money(item.withheldKop)) + "</span></div>";
    }).join("");
    var missing = (view.missingArticles || []).map(function (item) {
      return "<li>" + esc(item.article) + (item.name ? " · " + esc(item.name) : "") + " · " + esc(qty(item.qty)) + " шт. · выручка " + esc(money(item.revenueKop)) + "</li>";
    }).join("");
    var unconfirmed = (view.unconfirmed || []).map(function (item) {
      var amount = item.rubKop == null ? "сумма лишних штук в аналитике отдельно не выделена" : money(item.rubKop);
      return "<li>" + esc(item.article) + (item.name ? " · " + esc(item.name) : "") + " · " + esc(qty(item.qty)) + " шт. · " + esc(amount) + " · " + esc(item.note) + "</li>";
    }).join("");
    var disputed = (view.disputed || []).map(function (item) {
      return "<li>" + esc(item.article) + (item.name ? " · " + esc(item.name) : "") + " · " + esc(qty(item.qty)) + " шт. · выручка " + esc(money(item.revenueKop)) + " · оценка карточки " + esc(money(item.refusedKop)) + " не вычтена. " + esc(item.reason) + "</li>";
    }).join("");
    var notes = (view.notes || []).map(function (note) { return "<li>" + esc(note) + "</li>"; }).join("");
    var coveredLine = "<p class='unit-notice'>Охват выручки товарами с заполненной себестоимостью: " + esc(percentOf(view.filledRevenueKop, view.revenueKop)) + ". Документально подтверждённая себестоимость: 0%."
      + (view.resultKind === "remainder" ? " Прибыль рассчитанной части: " + esc(money(view.coveredResultKop)) + "." : "")
      + "</p><p class='unit-notice'>Полнота учтённых расходов: неполная. Логистика, хранение, обработка возвратов, другие материалы и общие расходы не заданы."
      + (view.freightExcludedQty ? " Без международной доставки: " + esc(qty(view.freightExcludedQty)) + " шт. на " + esc(money(view.freightGapRevenueKop)) + ". Ноль за эту доставку не поставлен." : "")
      + "</p>";
    var limits = "Охват себестоимости " + percentOf(view.filledRevenueKop, view.revenueKop) + ". Расходы учтены не полностью.";
    if (view.freightExcludedQty) limits += " Без международной доставки: " + qty(view.freightExcludedQty) + " шт. на " + money(view.freightGapRevenueKop) + ".";
    if (view.disputedRefusedKop) limits += " Спорная себестоимость не вычтена: " + money(view.disputedRefusedKop) + ".";
    var cashLine = view.declarationCashKop == null ? "" : "<p class='profit-cash'>Движение денег: оплата деклараций " + esc(money(view.declarationCashKop)) + ". В результат месяца не входит.</p>";
    return "<article class='unit-product profit-card' id='profit-month-" + esc(row.month) + "' data-result-kop='" + view.resultKop + "'><div class='unit-product-head'><span class='unit-brand-label'>" + esc(monthTitle(row.month)) + "</span><span class='tag " + tagClass + "'>" + esc(view.status) + "</span></div><div class='unit-metrics'><div><span>Оборот</span><strong>" + esc(money(view.turnoverKop)) + "</strong><small>" + esc(qty(view.turnoverQty)) + " шт. до возвратов</small></div><div><span>Выручка после возвратов</span><strong>" + esc(money(view.revenueKop)) + "</strong><small>Возвраты " + esc(money(view.returnsKop)) + "</small></div><div><span>Учтённые затраты</span><strong>" + esc(money(view.accountedKop)) + "</strong></div><div class='unit-result'><span>" + esc(resultLabel(view)) + "</span><strong>" + esc(money(view.resultKop)) + "</strong><small>" + esc(marginName) + " " + esc(percentOf(marginPart, marginBase)) + "</small></div></div><p class='profit-limits'>" + esc(limits) + "</p>" + cashLine + businessMonthBox(row.month, view.resultKop) + "<details class='unit-breakdown'><summary class='profit-reveal'><span class='when-closed'>Раскрыть расходы</span><span class='when-open'>Скрыть расходы</span></summary>"
      + coveredLine
      + "<h4>От выручки к результату</h4><dl class='unit-facts'>" + chain + "</dl>"
      + "<h4>Промежуточные итоги</h4><p class='muted'>Компоненты себестоимости и упаковки уже внутри промежуточных итогов и второй раз не вычитаются.</p><dl class='unit-facts'>" + steps + "</dl>"
      + "<h4>Комиссия по товарам</h4><p class='muted'>Источник: " + esc(view.source) + ", " + esc(dayText(view.financeStart)) + "–" + esc(dayText(view.financeEnd)) + ". В расчёт взято удержание, оно сходится с итогом отчёта. Скидка второй раз не вычитается. Ставка только проверяет строку.</p><div class='profit-skus'>" + commissionRows + "</div>"
      + "<h4>Сверка комиссии</h4><dl class='unit-facts'>"
      + profitFact("Комиссия по отчёту", esc(money(view.commissionReportKop)))
      + profitFact("Комиссия в расчёте прибыли", esc(money(view.commissionKop)))
      + profitFact("Расхождение", esc(money(view.commissionGapKop)))
      + profitFact("Операции без подтверждения", esc(String((view.unconfirmed || []).length)))
      + "</dl>"
      + (disputed ? "<h4>Спорная себестоимость</h4><ul class='unit-check-list'>" + disputed + "</ul><p class='muted'>Влияние на результат месяца: остаток выше на " + esc(money(view.disputedRefusedKop)) + ", потому что оценка карточки не списана и нулём не заменена.</p>" : "")
      + (missing ? "<h4>Нет закупочной оценки</h4><ul class='unit-check-list'>" + missing + "</ul><p class='muted'>Поездки, декларации и прочие расходы этот список не закрывают.</p>" : "")
      + (unconfirmed ? "<h4>Комиссия не подтверждена отчётом</h4><ul class='unit-check-list'>" + unconfirmed + "</ul>" : "<p class='muted'>Продаж аналитики без строки этого отчёта нет.</p>")
      + "<h4>Как посчитано</h4><ul class='unit-check-list'>" + notes + "</ul></details></article>";
  }

  function letuReportProfitCard(row) {
    var v = row.view;
    var facts = [
      profitFact("Реализация", esc(money(v.turnoverKop)), "", qty(v.turnoverQty) + " шт. до возвратов"),
      profitFact("Возвраты", esc(money(v.returnsKop)), "", qty(v.returnsQty) + " шт."),
      profitFact("Выручка после возвратов", esc(money(v.revenueKop)), " class='unit-subtotal'"),
      profitFact("Закупочная себестоимость", esc(money(v.purchaseKop)), "", "По сохранённым карточкам SKU. Возвраты уменьшают списание товара."),
      profitFact("Доставка товара до Москвы", esc(money(v.freightKop)), "", "Сохранённая доля доставки в себестоимости. Повторно не вычитается."),
      profitFact("Одна наклейка на товар", esc(money(v.labelKop)), "", qty(v.labelQty) + " шт. × 6 ₽. Возврат не восстанавливает наклейку."),
      profitFact("Индивидуальная коробка и наклейка на коробку", "Не применяются"),
      profitFact("Отдельный упаковщик и плёнка", "Не применяются", "", "По уточнённой модели поставки Л’Этуаль."),
      profitFact("Фактическая комиссия Л’Этуаль", esc(money(v.commissionKop)), "", "Вознаграждение минус скидка исполнителя."),
      profitFact("Доставка партий на склад Л’Этуаль", esc(v.courierKop == null ? "Количество рейсов неизвестно" : money(v.courierKop)), "",
        v.deliveryCount == null ? "Оценка 3 000 ₽ за партию. Сумма не подставлена до уточнения числа поставок."
        : qty(v.deliveryCount) + " рейс. × 3 000 ₽ · " + esc(v.deliveryStatus)),
      profitFact("Декларации ИП за период", esc(v.declarationKop == null ? "Доля пока не распределена" : money(v.declarationKop)), "",
        v.declarationKop == null ? "Стоимость двух деклараций сохранена: 46 000 ₽. Для доли за период нужен срок действия. Неизвестная доля не равна нулю."
        : "Расчётная доля: стоимость / 60 месяцев; неполный месяц — пропорционально дням отчёта. Срок 5 лет подтверждён, точные даты регистрации не указаны. Оплата повторно не списывается."),
      profitFact("Маркетинговые услуги", esc(money(v.adsKop)), "", "По отчёту исполнителя."),
      profitFact("Расчётный налог", esc(money(v.taxKop)), "", Math.round(v.taxRate * 100) + "% от выручки после возвратов до комиссии. Прежняя управленческая модель ИП."),
      profitFact("Всего учтено расходов", esc(money(v.accountedKop)), " class='unit-subtotal'"),
      profitFact(resultLabel(v), esc(money(v.resultKop)), " class='unit-subtotal'")
    ].join("");
    var gaps = (v.pendingExpenses || []).map(function (s) { return "<li>" + esc(s) + "</li>"; }).join("");
    var costs = v.costRows.map(function (s) {
      return "<tr><td>" + esc(s.article) + "</td><td class='num'>" + qty(s.saleQty) + " / " + qty(s.returnQty)
        + "</td><td class='num'>" + esc(money(s.unitPurchaseKop)) + "</td><td class='num'>" + esc(money(s.unitFreightKop))
        + "</td><td class='num'>" + esc(money(s.purchaseKop == null || s.freightKop == null ? null : s.purchaseKop + s.freightKop)) + "</td></tr>";
    }).join("");
    var commissions = v.commissionRows.map(function (s) {
      return "<tr><td>" + esc(s.article) + "</td><td class='num'>" + esc(s.rateLabel)
        + "</td><td class='num'>" + esc(money(s.commissionKop)) + "</td><td class='num'>" + esc(money(s.discountKop))
        + "</td><td class='num'>" + esc(money(s.withheldKop)) + "</td></tr>";
    }).join("");
    return "<article class='unit-product profit-card' id='profit-month-" + esc(row.month) + "' data-result-kop='" + v.resultKop + "'>"
      + "<div class='unit-product-head'><h3>" + esc(monthTitle(row.month)) + "</h3><span class='tag " + (v.partial ? "partial" : "month_file") + "'>" + esc(v.status) + "</span></div>"
      + "<p>Финансовый период: " + esc(dayText(v.financeStart)) + "–" + esc(dayText(v.financeEnd)) + ".</p>"
      + "<div class='unit-metrics'><div><span>Выручка после возвратов</span><strong>" + esc(money(v.revenueKop)) + "</strong></div>"
      + "<div><span>Учтённые расходы</span><strong>" + esc(money(v.accountedKop)) + "</strong></div>"
      + "<div class='unit-result'><span>" + esc(resultLabel(v)) + "</span><strong>" + esc(money(v.resultKop)) + "</strong></div></div>"
      + (gaps ? "<p class='profit-limits'>Расчёт предварительный. Осталось уточнить:</p><ul class='unit-check-list'>" + gaps + "</ul>" : "<p>Все статьи выбранной модели расходов учтены. Себестоимость и налог остаются расчётными оценками.</p>")
      + "<details class='unit-breakdown'><summary class='profit-reveal'>Раскрыть расходы и сверку</summary><dl class='unit-facts'>" + facts + "</dl>"
      + "<h4>Себестоимость по товарам</h4><div class='table-wrap'><table><thead><tr><th>Артикул</th><th>Продано / возврат</th><th>Закупка за шт.</th><th>Доставка за шт.</th><th>Списано с доставкой</th></tr></thead><tbody>" + costs + "</tbody></table></div>"
      + "<h4>Комиссия по отчёту</h4><div class='table-wrap'><table><thead><tr><th>Артикул</th><th>Ставка</th><th>Вознаграждение</th><th>Скидка площадки</th><th>Удержано</th></tr></thead><tbody>" + commissions + "</tbody></table></div>"
      + "<p>Расхождение комиссии с итогом отчёта: " + esc(money(v.commissionGapKop)) + ".</p>"
      + "<ul class='unit-check-list'>" + v.notes.map(function (s) { return "<li>" + esc(s) + "</li>"; }).join("") + "</ul></details></article>";
  }

  function renderProfitPage() {
    if (!DATA.profit || !DATA.profit.months) return "<p>Расчёт прибыли не собран.</p>";
    var bounds = profitBounds();
    var rows = profitSelection(bounds);
    var ready = rows.filter(function (row) { return row.view && row.view.resultKop != null; });
    var future = rows.filter(function (row) { return row.view && row.view.status === "future"; });
    var preset = profitPreset(bounds);
    var turnover = viewSum(ready, "turnoverKop");
    var returns = viewSum(ready, "returnsKop");
    var revenue = viewSum(ready, "revenueKop");
    var accounted = viewSum(ready, "accountedKop");
    var result = viewSum(ready, "resultKop");
    var coveredResult = viewSum(ready, "coveredResultKop");
    var coveredRevenue = viewSum(ready, "coveredRevenueKop");
    var filled = viewSum(ready, "filledRevenueKop");
    var costComplete = ready.length && filled === revenue;
    var resultName = ready.every(function (r) { return r.view.expensesComplete; }) ? "Предварительная чистая прибыль" : "Результат по учтённым расходам";
    var marginName = costComplete ? "Рентабельность" : "Рентабельность рассчитанной части";
    var marginPart = costComplete ? result : coveredResult;
    var marginBase = costComplete ? revenue : coveredRevenue;
    var loss = result != null && result < 0;
    var cov = DATA.profit.coverage || {};
    var months = ["01", "02", "03", "04", "05", "06", "07", "08", "09", "10", "11", "12"];
    function options(selected) {
      return months.map(function (mon) {
        var value = "2026-" + mon;
        return "<option value='" + value + "'" + (value === selected ? " selected" : "") + ">" + esc(MONTH_NAME[mon]) + " 2026</option>";
      }).join("");
    }
    var button = function (id, text) {
      return "<button type='button' data-profit-preset='" + id + "'" + (preset === id ? "" : " class='secondary'") + ">" + esc(text) + "</button>";
    };
    var coverage = "Продажи в аналитике загружены по " + dayText(cov.salesThrough) + ". Полные финансовые отчёты — по " + dayText(cov.financeFullThrough) + ". Последний финансовый отчёт — по " + dayText(cov.financeThrough) + ". Дата обновления сайта не продлевает период отчётов.";
    function monthLastDay(month) {
      var year = Number(month.slice(0, 4));
      var mon = Number(month.slice(5));
      var day = new Date(Date.UTC(year, mon, 0)).getUTCDate();
      return month + "-" + (day < 10 ? "0" : "") + day;
    }
    var partials = ready.filter(function (row) { return row.view.partial; });
    var dateLine = dayText(bounds.from + "-01") + "–" + dayText(monthLastDay(bounds.to));
    if (partials.length) {
      dateLine += ". " + partials.map(function (row) {
        return monthTitle(row.month) + " в расчёте по отчёту " + dayText(row.view.financeStart) + "–" + dayText(row.view.financeEnd);
      }).join(". ");
    }
    var bannerMeta = dateLine + (result == null ? ". Нулевая сумма не поставлена." : ". Сумма карточек выбранных месяцев. Известные расходы включены в карточки, неизвестные перечислены отдельно.");
    var bannerCover = result == null || costComplete ? "" : "<span class='profit-banner-cover'>Охват расчёта " + esc(percentOf(filled, revenue)) + "</span>";
    var banner = "<div class='profit-banner" + (loss ? " is-loss" : "") + "' id='profit-banner' data-result-kop='" + (result == null ? "" : String(result)) + "'>"
      + (loss ? "<p class='profit-banner-flag'>Убыток</p>" : "")
      + "<p class='profit-banner-name'>" + esc(result == null ? "Нет расчёта" : resultName) + bannerCover + "</p>"
      + (result == null ? "" : "<p class='profit-banner-amount'>" + esc(money(result)) + "</p>")
      + "<p class='profit-banner-meta'>" + esc(bannerMeta) + "</p></div>";
    var cards = [
      "<div><span>Оборот</span><strong>" + esc(money(turnover)) + "</strong><small>Реализованные продажи до вычета возвратов. Заказы сюда не входят.</small></div>",
      "<div><span>Возвраты</span><strong>" + esc(money(returns)) + "</strong><small>Как в отчётах. Минус уменьшает оборот.</small></div>",
      "<div><span>Выручка после возвратов</span><strong>" + esc(money(revenue)) + "</strong><small>Оборот плюс возвраты. Это не «к оплате» и не деньги на счёте.</small></div>",
      "<div><span>Учтённые затраты</span><strong>" + esc(money(accounted)) + "</strong><small>Только известные и явно оценённые суммы. Пустая себестоимость нулём не вошла. Поездки и декларации включены только там, где сумма за период определена.</small></div>",
      "<div><span>" + esc(marginName) + "</span><strong>" + esc(percentOf(marginPart, marginBase)) + "</strong><small>" + (costComplete ? "Результат разделить на выручку после возвратов. Расходы всё равно учтены не полностью." : "Прибыль рассчитанной части " + money(coveredResult) + " к её выручке " + money(coveredRevenue) + ". Охват " + percentOf(filled, revenue) + ". Доля результата в выручке " + percentOf(result, revenue) + ".") + "</small></div>",
    ].join("");
    var check = ready.map(function (row) {
      var view = row.view;
      var pending = (view.unconfirmed || []).length;
      return "<div class='profit-check-row'><b>" + esc(monthTitle(row.month)) + "</b><span>По отчёту " + esc(money(view.commissionReportKop)) + "</span><span>В расчёте " + esc(money(view.commissionKop)) + "</span><span>Расхождение " + esc(money(view.commissionGapKop)) + "</span><span>Без подтверждения: " + esc(String(pending)) + "</span></div>";
    }).join("");
    var futureNote = future.length ? "<p class='muted'>" + esc(future.map(function (row) { return monthTitle(row.month); }).join(", ")) + ": период ещё не наступил. Нулевая прибыль не поставлена.</p>" : "";
    var missingMap = {};
    ready.forEach(function (row) {
      (row.view.missingArticles || []).forEach(function (item) {
        var bucket = missingMap[item.article] || { article: item.article, name: item.name || "", qty: 0, revenueKop: 0 };
        bucket.qty += item.qty;
        bucket.revenueKop += item.revenueKop;
        missingMap[item.article] = bucket;
      });
    });
    var missingRows = Object.keys(missingMap).sort().map(function (key) {
      var item = missingMap[key];
      return "<li>" + esc(item.article) + (item.name ? " · " + esc(item.name) : "") + " · " + esc(qty(item.qty)) + " шт. · выручка " + esc(money(item.revenueKop)) + "</li>";
    }).join("");
    var missingBlock = "<h3>Товары без себестоимости</h3><p class='muted'>Список за выбранные месяцы. Поездки, декларации, плёнка и прочие расходы этот пробел не закрывают.</p>"
      + (missingRows ? "<ul class='unit-check-list'>" + missingRows + "</ul>" : "<p>В выбранных месяцах таких товаров нет.</p>");
    var registers = DATA.profit.registers || {};
    var tripRows = (registers.trips || []).filter(function (trip) {
      var month = String(trip.date || "").slice(0, 7);
      return month >= bounds.from && month <= bounds.to;
    }).map(function (trip) {
      var fuel = trip.fuelIncludedInCourier ? "Уже включено в оплату курьера" : (trip.fuelKop == null ? "Сумма неизвестна" : money(trip.fuelKop));
      var status = trip.status === "actual" ? "Фактический расход" : "Оценка";
      return "<div class='profit-sku'><b>" + esc(trip.date ? dayText(trip.date) : "Дата не указана") + "</b><span>Площадка: " + esc(trip.site || "Нет в документах") + "</span><span>Оплата курьера: " + esc(trip.courierKop == null ? "Сумма неизвестна" : money(trip.courierKop)) + "</span><span>Бензин: " + esc(fuel) + "</span><span>Прочие прямые: " + esc(trip.otherKop == null ? "Сумма неизвестна" : money(trip.otherKop)) + "</span><span>Итог: " + esc(trip.totalKop == null ? "Сумма неизвестна" : money(trip.totalKop)) + "</span><span>" + esc(status) + "</span></div>";
    }).join("");
    var tripsBlock = "<h3>Поездки на склад Л’Этуаль</h3><p class='muted'>" + esc(registers.tripRule || "Поездка относится к месяцу выполнения. Бензин внутри оплаты курьера повторно не прибавляется.") + "</p>"
      + (tripRows || "<p class='profit-limits'>Документов о поездках нет. Сумма неизвестна, ноль не поставлен и в прибыль не входит.</p><div class='profit-sku'><span>Дата: нет в документах</span><span>Площадка назначения: нет в документах</span><span>Оплата курьера: сумма неизвестна</span><span>Бензин: сумма неизвестна</span><span>Прочие прямые расходы: сумма неизвестна</span><span>Итог: сумма неизвестна</span><span>Статус: не заполнен</span></div>");
    var declarationRows = (registers.declarations || []).filter(function (item) { return item.entity === "ip"; }).map(function (item) {
      return "<div class='profit-sku'><b>" + esc(item.paidLabel || "Декларация") + "</b><span>Номер: " + esc(item.number || "Нет в документах") + "</span><span>Стоимость: " + esc(money(item.costKop)) + "</span><span>Дата оплаты: " + esc(item.paidOn ? dayText(item.paidOn) : "Нет в документах") + "</span><span>Начало действия: " + esc(item.validFrom ? dayText(item.validFrom) : "Нет в документах") + "</span><span>Окончание действия: " + esc(item.validTo ? dayText(item.validTo) : "Нет в документах") + "</span><span>Юрлицо: " + esc(item.entity === "ip" ? "ИП" : item.entity === "ooo" ? "ООО" : "Нужно уточнить") + "</span><span>Товары и бренды: " + esc(item.coverageLabel || "Нет в документах") + "</span><span>В прибыли: " + esc(item.profitState === "monthly-estimate" ? "Месячная доля 1/60, срок 5 лет подтверждён" : "Не распределено") + "</span></div>";
    }).join("");
    var declarationsBlock = "<h3>Декларации</h3><p class='muted'>" + esc(registers.declarationMethod || "") + "</p>"
      + "<p class='muted'>Здесь декларации ИП для Л’Этуаль. Декларации ООО отражены отдельно в расходах ООО.</p>"
      + "<div class='profit-skus'>" + declarationRows + "</div>";
    return "<section id='profit'><div class='unit-heading'><h2>Прибыль</h2><span class='unit-date'>Л’Этуаль · 2026</span></div>"
      + "<div class='unit-intro'><strong>Это помесячный расчёт по отчётам исполнителя.</strong> Комиссия каждого месяца взята из его отчёта. С октября модель Л’Этуаль включает одну наклейку, себестоимость, расчётный налог и доставку партий; коробка, плёнка и отдельный упаковщик не применяются. Неуточнённые затраты перечислены в карточках. Закупка — сохранённая оценка, не подтверждённая себестоимость партии.</div>"
      + "<div class='profit-presets'>" + button("year", "С начала 2026 по последний отчёт") + button("jansep", "Январь–сентябрь 2026") + "</div>"
      + "<form id='profit-custom' class='filters'><label>С месяца<select id='profit-from'>" + options(bounds.from) + "</select></label><label>По месяц<select id='profit-to'>" + options(bounds.to) + "</select></label><button type='submit'>Показать месяцы</button></form>"
      + banner
      + "<p class='muted'>" + esc(coverage) + "</p>"
      + businessPeriodBox(bounds, result)
      + "<div class='profit-hero'>" + cards + "</div>"
      + "<div class='profit-modes'><button type='button' data-profit-mode='month'" + (profitChartMode === "month" ? "" : " class='secondary'") + ">По месяцам</button><button type='button' data-profit-mode='cumulative'" + (profitChartMode === "cumulative" ? "" : " class='secondary'") + ">Накопленным итогом</button></div>"
      + drawProfitChart(rows, profitChartMode)
      + "<div class='unit-products profit-months'>" + rows.map(profitCard).join("") + "</div>"
      + futureNote
      + missingBlock
      + tripsBlock
      + declarationsBlock
      + "<h3>Сверка комиссии</h3><p class='muted'>Сумма по строкам отчёта сходится с итогом отчёта. В прибыль входит именно она. Расхождение не подгоняется. Продажа без строки отчёта не получает текущую ставку, среднюю ставку или ноль.</p><div class='profit-check'>" + check + "</div></section>";
  }

  function bindProfitPage() {
    document.querySelectorAll("[data-profit-preset]").forEach(function (button) {
      button.addEventListener("click", function () {
        var bounds = profitBounds();
        var kind = button.getAttribute("data-profit-preset");
        if (kind === "year") setProfitHash("2026-01", bounds.last);
        else setProfitHash("2026-01", "2026-09");
      });
    });
    var form = document.getElementById("profit-custom");
    if (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();
        setProfitHash(document.getElementById("profit-from").value, document.getElementById("profit-to").value);
      });
    }
    document.querySelectorAll("[data-profit-mode]").forEach(function (button) {
      button.addEventListener("click", function () {
        profitChartMode = button.getAttribute("data-profit-mode");
        profitHold = "profit-chart";
        render();
      });
    });
    document.querySelectorAll("[data-profit-month]").forEach(function (node) {
      node.addEventListener("click", function () {
        var month = node.getAttribute("data-profit-month");
        var card = document.getElementById("profit-month-" + month);
        if (!card) return;
        document.querySelectorAll(".profit-card.on").forEach(function (item) { item.classList.remove("on"); });
        card.classList.add("on");
        var details = card.querySelector("details");
        if (details) details.open = true;
        card.scrollIntoView({ behavior: "smooth", block: "start" });
      });
    });
  }


  var EXPENSE_KEY = "ma-distribution-expenses-v1";
  var expenseEntity = "all";
  var expenseEditing = null;
  var expenseRouteKey = null;
  var expenseFilters = { category: "", channel: "", status: "", from: "2026-01", to: "2026-12" };

  function expenseBook() {
    return DATA.businessExpenses || { records: [], entities: [], categories: [], channels: [], methods: [], unitAlready: [], note: "" };
  }

  var expenseServerRecords = null;
  var expenseRevision = 0;
  var expenseAbsorbed = false;
  var expenseLoadError = "";
  function expenseRemote() {
    return window.MAAT_DASH && window.MAAT_DASH.request && window.MAAT_DASH.expenses;
  }
  function loadExpenseOverrides() {
    if (expenseRemote()) {
      if (!expenseServerRecords) {
        var result = window.MAAT_DASH.request("GET", window.MAAT_DASH.expenses);
        if (result.status < 200 || result.status >= 300) throw new Error("Не удалось прочитать расходы с сервера.");
        expenseRevision = result.data.revision || 0;
        expenseServerRecords = Array.isArray(result.data.records) ? result.data.records : [];
      }
      if (!expenseAbsorbed) {
        expenseAbsorbed = true;
        var localRows = [];
        try { localRows = JSON.parse(localStorage.getItem(EXPENSE_KEY) || "[]"); } catch (error) { localRows = []; }
        if (!Array.isArray(localRows)) localRows = [];
        var known = {};
        expenseServerRecords.forEach(function (row) { if (row && row.id) known[row.id] = row; });
        var additions = localRows.filter(function (row) { return row && row.id && !known[row.id]; });
        if (additions.length && window.MAAT_DASH.migrate) {
          var moved = window.MAAT_DASH.request("POST", window.MAAT_DASH.migrate, {collection: "expenses", records: additions});
          if (moved.status >= 200 && moved.status < 300) {
            expenseRevision = moved.data.revision;
            expenseServerRecords = moved.data.records || expenseServerRecords;
          }
        }
      }
      return expenseServerRecords;
    }
    var saved = [];
    try { saved = JSON.parse(localStorage.getItem(EXPENSE_KEY) || "[]"); } catch (error) { saved = []; }
    return Array.isArray(saved) ? saved : [];
  }
  function loadExpenses() {
    var seeds = expenseBook().records || [];
    var saved = [];
    try {
      saved = loadExpenseOverrides();
    } catch (error) {
      saved = [];
      expenseLoadError = error.message || "Не удалось прочитать расходы с сервера.";
    }
    if (!Array.isArray(saved)) saved = [];
    var byId = {};
    seeds.forEach(function (row) { byId[row.id] = Object.assign({}, row); });
    saved.forEach(function (row) {
      if (!row || !row.id) return;
      if (row.deleted) {
        delete byId[row.id];
        return;
      }
      byId[row.id] = Object.assign({}, byId[row.id] || {}, row);
    });
    var entityOrder = { ip: 0, ooo: 1 };
    return Object.keys(byId).map(function (id) { return byId[id]; }).sort(function (a, b) {
      var byEntity = (entityOrder[a.entity] == null ? 9 : entityOrder[a.entity]) - (entityOrder[b.entity] == null ? 9 : entityOrder[b.entity]);
      if (byEntity) return byEntity;
      var byStatus = (a.status === "planned" ? 1 : 0) - (b.status === "planned" ? 1 : 0);
      if (byStatus) return byStatus;
      var byOrder = (a.order == null ? 999 : a.order) - (b.order == null ? 999 : b.order);
      if (byOrder) return byOrder;
      return String(a.yearLabel || a.date || "").localeCompare(String(b.yearLabel || b.date || ""), "ru") || String(a.title).localeCompare(String(b.title), "ru");
    });
  }

  function saveExpenseOverride(row) {
    var saved = [];
    if (expenseRemote()) saved = (expenseServerRecords || []).slice();
    else {
      try { saved = JSON.parse(localStorage.getItem(EXPENSE_KEY) || "[]"); } catch (error) { saved = []; }
    }
    if (!Array.isArray(saved)) saved = [];
    var next = saved.filter(function (item) { return item.id !== row.id; });
    next.push(row);
    if (expenseRemote()) {
      var result = window.MAAT_DASH.request("PUT", window.MAAT_DASH.expenses, {baseRevision: expenseRevision, records: next});
      if (result.status === 409) throw new Error("Записи изменились в другой вкладке. Сохраните введённое в заметку и обновите страницу перед повторным вводом.");
      if (result.status < 200 || result.status >= 300) throw new Error("Сервер не сохранил расход. Проверьте соединение и повторите.");
      expenseRevision = result.data.revision;
      expenseServerRecords = result.data.records || next;
      return;
    }
    localStorage.setItem(EXPENSE_KEY, JSON.stringify(next));
  }

  function labelOf(list, id) {
    var found = (list || []).filter(function (item) { return item.id === id; })[0];
    return found ? found.label : "Нужно уточнить";
  }

  function entityLabel(id) {
    if (id === "ip") return "ИП";
    if (id === "ooo") return "ООО";
    return "Нужно уточнить";
  }

  function expenseAmount(kop) {
    if (kop == null) return "Нужно уточнить";
    return money(kop);
  }

  function needsReviewExpense(row) {
    var payer = row.payerEntity || row.entity;
    var beneficiary = row.beneficiaryEntity || row.entity;
    if (payer && beneficiary && payer !== beneficiary) return true;
    var owners = { "wb-ip": "ip", "wb-ooo": "ooo", "ozon-ip": "ip", "ozon-ooo": "ooo" };
    return !!(owners[row.channelScope] && payer && owners[row.channelScope] !== payer);
  }

  function evenTermKop(cost, from, to, month) {
    if (cost == null || !from || !to || to < from) return null;
    var months = [];
    var cursor = from.slice(0, 7);
    var last = to.slice(0, 7);
    while (cursor <= last) {
      months.push(cursor);
      var year = Number(cursor.slice(0, 4));
      var mon = Number(cursor.slice(5));
      cursor = mon === 12 ? (year + 1) + "-01" : year + "-" + (mon < 9 ? "0" : "") + (mon + 1);
    }
    if (months.indexOf(month) < 0) return 0;
    var totalDays = Math.round((new Date(to + "T00:00:00Z") - new Date(from + "T00:00:00Z")) / 86400000) + 1;
    var allocated = 0;
    var chosen = 0;
    months.forEach(function (key, index) {
      var year = Number(key.slice(0, 4));
      var mon = Number(key.slice(5));
      var lastDay = new Date(Date.UTC(year, mon, 0)).getUTCDate();
      var monthEnd = key + "-" + (lastDay < 10 ? "0" : "") + lastDay;
      var left = key + "-01" > from ? key + "-01" : from;
      var right = monthEnd < to ? monthEnd : to;
      var days = Math.round((new Date(right + "T00:00:00Z") - new Date(left + "T00:00:00Z")) / 86400000) + 1;
      var share = index === months.length - 1 ? cost - allocated : Math.round(cost * days / totalDays);
      if (index !== months.length - 1) allocated += share;
      if (key === month) chosen = share;
    });
    return chosen;
  }

  function shareOfExpense(total, row, channel) {
    var scope = row.channelScope || "unknown";
    if (scope === "unknown" || scope === "business") return null;
    if (scope === "several") {
      var shares = row.channelShares || {};
      if (!row.allocationRule || shares[channel] == null || shares[channel] === "") return null;
      var fraction = Number(shares[channel]);
      if (!(fraction >= 0 && fraction <= 1)) return null;
      return Math.round(total * fraction);
    }
    if (scope !== channel) return 0;
    return total;
  }

  function expenseShare(row, month, entity, channel) {
    if (row.entity !== entity) return { state: "skip", kop: null, reason: "Другое юрлицо в этот расчёт не входит." };
    if (row.expenseKind === "ens-topup") return { state: "cash-transfer", kop: null, reason: "Пополнение ЕНС учитывается как движение денег." };
    if (needsReviewExpense(row)) return { state: "review", kop: null, reason: "Плательщик и получатель выгоды различаются. Затрата сама не перенесена." };
    if (row.fuelIncludedInCourier) return { state: "included", kop: null, reason: "Бензин уже входит в оплату курьера и повторно не добавляется." };
    if (row.amountKop == null) return { state: "undefined", kop: null, reason: "Сумма неизвестна." };
    if (!row.methodConfirmed || !row.allocationMethod) {
      var reason = row.proposedMethod === "term"
        ? "Предложено распределение по сроку действия. Срок не подтверждён, поэтому доля не начислена."
        : "Способ включения в прибыль не подтверждён.";
      return { state: "undefined", kop: null, reason: reason };
    }
    var scope = row.channelScope || "unknown";
    if (scope === "business") return { state: "excluded", kop: null, reason: "Расход бизнеса в целом. Между площадками не распределён." };
    if (scope === "unknown") return { state: "undefined", kop: null, reason: "Площадка не выбрана." };
    var gross = null;
    if (row.allocationMethod === "month") {
      var paid = row.paidMonth || String(row.date || "").slice(0, 7);
      if (!paid) return { state: "undefined", kop: null, reason: "Не указан месяц, в который списать всю сумму." };
      gross = paid === month ? row.amountKop : 0;
    } else if (row.allocationMethod === "usage") {
      if (row.usedKop == null || !row.useMonth) return { state: "undefined", kop: null, reason: "Нет месяца или суммы фактического использования. Покупка сама расходом периода не становится." };
      gross = row.useMonth === month ? row.usedKop : 0;
    } else if (row.allocationMethod === "monthly-estimate" && row.allocationMonths > 0) {
      var cohort = loadExpenses().filter(function (r) { return r.entity === row.entity && r.channelScope === row.channelScope && r.category === row.category && r.allocationMethod === "monthly-estimate" && r.allocationMonths === row.allocationMonths; });
      var raw = 0, previous = 0;
      cohort.some(function (r) {
        var before = Math.round(raw);
        raw += r.amountKop / r.allocationMonths;
        if (r.id === row.id) { previous = before; return true; }
        return false;
      });
      gross = Math.round(raw) - previous;
    } else if (row.allocationMethod === "term") {
      gross = evenTermKop(row.amountKop, row.validFrom, row.validTo, month);
      if (gross == null) return { state: "undefined", kop: null, reason: "Нет подтверждённого срока действия." };
    } else {
      return { state: "undefined", kop: null, reason: "Способ включения не распознан." };
    }
    var share = shareOfExpense(gross, row, channel);
    if (share == null && scope === "several") return { state: "undefined", kop: null, reason: "Нет правила деления между площадками." };
    if (share == null) return { state: "undefined", kop: null, reason: "Долю площадки назвать нельзя." };
    return { state: "known", kop: share, reason: "" };
  }

  function businessEffect(month, resultKop) {
    var gaps = [];
    var known = [];
    var rows = loadExpenses();
    var profitMonth = (DATA.profit.months || []).find(function (r) { return r.month === month; });
    var integrated = profitMonth && profitMonth.view && profitMonth.view.includedBusinessExpenseIds || [];
    if (!rows.length) return { accounted: null, after: null, gaps: ["Список расходов не загружен."] };
    rows.forEach(function (row) {
      if (integrated.indexOf(row.id) >= 0) return;
      var share = expenseShare(row, month, "ip", "letu");
      if (share.state === "skip" || share.state === "excluded" || share.state === "included") return;
      if (share.state === "known") known.push(share.kop);
      else gaps.push((row.title || "Расход") + (row.yearLabel ? " · " + row.yearLabel : "") + " · " + share.reason);
    });
    var accounted = gaps.length ? null : known.reduce(function (acc, item) { return acc + item; }, 0);
    return {
      accounted: accounted,
      after: accounted == null || resultKop == null ? null : resultKop - accounted,
      gaps: gaps,
    };
  }

  function businessMonthBox(month, resultKop) {
    var effect = businessEffect(month, resultKop);
    var gaps = effect.gaps.slice(0, 3).map(function (item) { return "<li>" + esc(item) + "</li>"; }).join("");
    return "<div class='profit-business'><p><b>До расходов бизнеса:</b> " + esc(money(resultKop)) + "</p>"
      + "<p><b>Учтённые расходы бизнеса:</b> " + esc(effect.accounted == null ? "Не определены" : money(effect.accounted)) + "</p>"
      + "<p><b>После расходов бизнеса:</b> " + esc(effect.after == null ? "Не посчитан" : money(effect.after)) + "</p>"
      + (gaps ? "<ul class='unit-check-list'>" + gaps + "</ul>" : "")
      + "<p class='muted'>Это кабинет ИП. Расходы ООО сюда не входят. Налог 7% на ООО не переносится.</p></div>";
  }

  function nextMonth(month) {
    var year = Number(month.slice(0, 4));
    var mon = Number(month.slice(5));
    return mon === 12 ? (year + 1) + "-01" : year + "-" + (mon < 9 ? "0" : "") + (mon + 1);
  }

  function businessPeriodBox(bounds, result) {
    var gaps = [];
    var seen = {};
    var accounted = 0;
    var blocked = false;
    var cursor = bounds.from;
    while (cursor && cursor <= bounds.to) {
      var effect = businessEffect(cursor, 0);
      if (effect.accounted == null) blocked = true;
      else accounted += effect.accounted;
      effect.gaps.forEach(function (item) {
        if (!seen[item]) {
          seen[item] = true;
          gaps.push(item);
        }
      });
      cursor = nextMonth(cursor);
    }
    var after = blocked || result == null ? null : result - accounted;
    var alreadyIncluded = (DATA.profit.months || []).filter(function (r) { return r.month >= bounds.from && r.month <= bounds.to && r.view && r.view.costPolicy; }).reduce(function (n, r) {
      return n + (r.view.courierKop == null ? 0 : r.view.courierKop) + (r.view.declarationKnownKop || 0);
    }, 0);
    var gapList = gaps.slice(0, 4).map(function (item) { return "<li>" + esc(item) + "</li>"; }).join("");
    return "<div class='profit-business'><h3>Расходы бизнеса в этом расчёте</h3>"
      + "<p><b>Результат карточек:</b> " + esc(result == null ? "Нет расчёта" : money(result)) + "</p>"
      + (alreadyIncluded ? "<p><b>Доставка и декларации уже внутри карточек:</b> " + esc(money(alreadyIncluded)) + ". Повторно не вычитаются.</p>" : "")
      + "<p><b>Дополнительные расходы из журнала:</b> " + esc(blocked ? "Есть неуточнённые статьи" : money(accounted)) + "</p>"
      + "<p><b>После дополнительных расходов:</b> " + esc(after == null ? "Не посчитан" : money(after)) + "</p>"
      + (gapList ? "<ul class='unit-check-list'>" + gapList + "</ul>" : "")
      + "<p class='muted'>Декларации ИП 2023 года относятся к шампуням и бальзамам Kérastase и L'Oréal Professionnel и к Л’Этуаль. Для октября и ноября используется подтверждённый срок 5 лет и месячная доля 1/60. Целиком в 2026 они не списываются. Оплата и распределённая стоимость вместе не вычитаются. Расходы ООО в прибыль ИП не входят. <a href='#expenses'>Открыть расходы бизнеса</a></p></div>";
  }

  function monthInRange(month, start, end) {
    return !!month && month >= start && month <= end;
  }

  function expenseSummary(rows, start, end) {
    var per = { ip: emptyExpenseBucket(), ooo: emptyExpenseBucket() };
    rows.forEach(function (row) {
      var bucket = per[row.entity];
      if (!bucket) return;
      if (row.currency && row.currency !== "RUB") {
        bucket.incomplete += 1;
        return;
      }
      var paidMonth = row.paidMonth || String(row.date || "").slice(0, 7);
      if ((!paidMonth || monthInRange(paidMonth, start, end)) && expenseRowIncomplete(row)) bucket.incomplete += 1;
      if (row.status === "planned") {
        if (row.amountKop == null) bucket.plannedUnknown += 1;
        else bucket.plannedKop += row.amountKop;
        return;
      }
      if (row.status === "paid" && row.amountKop != null && paidMonth && monthInRange(paidMonth, start, end)) {
        bucket.paidKop += row.amountKop;
        bucket.paidCount += 1;
        if (row.bankConfirmed) bucket.bankConfirmedKop += row.amountKop;
        else if (row.expenseKind === "ens-topup" && row.paymentConfirmedByUser) bucket.userConfirmedEnsKop += row.amountKop;
      } else if (row.status === "paid" && row.amountKop != null && paidMonth && !monthInRange(paidMonth, start, end)) {
        bucket.paidOutsideKop += row.amountKop;
      } else if (row.status === "paid" && row.amountKop != null && row.paidYear) {
        var yearText = String(row.paidYear);
        if (start.slice(0, 4) <= yearText && yearText <= end.slice(0, 4)) {
          bucket.paidKop += row.amountKop;
          bucket.paidMonthUnknown += 1;
        } else bucket.paidOutsideKop += row.amountKop;
      }
      var cursor = start;
      while (cursor <= end) {
        var share = expenseShare(row, cursor, row.entity, "letu");
        if (share.state === "known" && share.kop) bucket.accountedKnown += share.kop;
        else if (share.state === "undefined" || share.state === "review") bucket.accountedUndefined += 1;
        var year = Number(cursor.slice(0, 4));
        var mon = Number(cursor.slice(5));
        cursor = mon === 12 ? (year + 1) + "-01" : year + "-" + (mon < 9 ? "0" : "") + (mon + 1);
      }
    });
    ["ip", "ooo"].forEach(function (id) {
      if (per[id].accountedUndefined) per[id].accountedKop = null;
      else per[id].accountedKop = per[id].accountedKnown;
    });
    return per;
  }

  function emptyExpenseBucket() {
    return { paidKop: 0, paidCount: 0, paidOutsideKop: 0, paidMonthUnknown: 0, bankConfirmedKop: 0, userConfirmedEnsKop: 0, accountedKop: 0, accountedKnown: 0, accountedUndefined: 0, plannedKop: 0, plannedUnknown: 0, incomplete: 0 };
  }

  function expenseOptions(list, selected, placeholder) {
    var head = "<option value=''>" + esc(placeholder || "Все") + "</option>";
    return head + (list || []).map(function (item) {
      return "<option value='" + esc(item.id) + "'" + (item.id === selected ? " selected" : "") + ">" + esc(item.label) + "</option>";
    }).join("");
  }

  function expenseMonthOptions(selected, withEmpty) {
    var html = withEmpty ? "<option value=''>Не выбран</option>" : "";
    [2023, 2024, 2025, 2026].forEach(function (year) {
      for (var mon = 1; mon <= 12; mon += 1) {
        var value = year + "-" + (mon < 10 ? "0" : "") + mon;
        html += "<option value='" + value + "'" + (value === selected ? " selected" : "") + ">" + esc(MONTH_NAME[value.slice(5)] + " " + year) + "</option>";
      }
    });
    return html;
  }

  function expenseRowIncomplete(row) {
    return (row.needs && row.needs.length) || row.amountKop == null || !row.channelScope || row.channelScope === "unknown" || (!row.methodConfirmed && row.expenseKind !== "ens-topup") || needsReviewExpense(row);
  }

  function renderExpenses() {
    var book = expenseBook();
    var expenseRoute = location.hash.replace(/^#/, '').split('/');
    var routeKey = expenseRoute.join('/');
    if (expenseRouteKey !== routeKey) {
      expenseFilters.category = (book.categories || []).some(function(c) { return c.id === expenseRoute[1]; }) ? expenseRoute[1] : '';
      expenseEntity = ['ip','ooo'].indexOf(expenseRoute[2]) >= 0 ? expenseRoute[2] : 'all';
      expenseRouteKey = routeKey;
    }
    var rows = loadExpenses();
    var filters = expenseFilters;
    var summary;
    var shown = rows.filter(function (row) {
      if (expenseEntity !== "all" && row.entity !== expenseEntity) return false;
      if (filters.category && row.category !== filters.category) return false;
      if (filters.channel && row.channelScope !== filters.channel) return false;
      if (filters.status === "paid" && row.status !== "paid") return false;
      if (filters.status === "planned" && row.status !== "planned") return false;
      if (filters.status === "incomplete" && !expenseRowIncomplete(row)) return false;
      return true;
    });
    summary = expenseSummary(shown, filters.from, filters.to);
    var switcher = ["all", "ip", "ooo"].map(function (id) {
      var text = id === "all" ? "Все" : entityLabel(id);
      return "<button type='button' data-expense-entity='" + id + "'" + (expenseEntity === id ? "" : " class='secondary'") + ">" + esc(text) + "</button>";
    }).join("");
    function totalCard(id) {
      var item = summary[id];
      var planned = "Нет записей";
      if (item.plannedUnknown && item.plannedKop) planned = expenseAmount(item.plannedKop) + ", и ещё есть запись без суммы";
      else if (item.plannedUnknown) planned = "Без указанной суммы · записей: " + item.plannedUnknown;
      else if (item.plannedKop) planned = expenseAmount(item.plannedKop);
      var paidText = item.paidKop ? expenseAmount(item.paidKop) : (item.paidOutsideKop ? "В этом периоде оплат нет" : "Нет записей");
      var reconciliationDate = id === "ooo" && book.oooReconciledThrough;
      var allocationText = item.accountedUndefined
        ? (item.accountedKnown ? money(item.accountedKnown) + " · распределение остальных расходов уточняется" : "Распределение по периодам и площадкам уточняется")
        : money(item.accountedKnown);
      return "<div class='profit-business'><h3>" + esc(entityLabel(id)) + "</h3>"
        + (reconciliationDate ? "<p class='muted'>Оплаты сверены по " + esc(dayText(reconciliationDate)) + "</p>" : "")
        + "<p><b>Оплачено по журналу за период:</b> " + esc(paidText) + (item.paidMonthUnknown ? ". Месяц части оплат нужно уточнить." : "") + "</p>"
        + (reconciliationDate ? "<p><b>Подтверждено выпиской:</b> " + esc(money(item.bankConfirmedKop)) + "</p>" : "")
        + (item.userConfirmedEnsKop ? "<p><b>Пополнение ЕНС по подтверждению оплаты:</b> " + esc(money(item.userConfirmedEnsKop)) + "</p>" : "")
        + "<p><b>Распределение расходов:</b> " + esc(allocationText) + "</p>"
        + "<p><b>Планируемые:</b> " + esc(planned) + "</p>"
        + "<p><b>Записей к уточнению:</b> " + esc(String(item.incomplete)) + "</p>"
        + (item.paidOutsideKop ? "<p class='muted'>Оплаты вне выбранного периода: " + esc(money(item.paidOutsideKop)) + ". В эту цифру периода они не входят.</p>" : "")
        + "</div>";
    }
    var list = shown.map(function (row) {
      var profitText = "Не определено";
      var paidForShare = row.paidMonth || String(row.date || "").slice(0, 7);
      var shareMonth = row.allocationMethod === "month" && paidForShare ? paidForShare : filters.to;
      var share = expenseShare(row, shareMonth, row.entity, row.channelScope === "several" ? "letu" : (row.channelScope || "letu"));
      if (share.state === "included") profitText = "Уже включено в другой расход";
      else if (share.state === "excluded") profitText = "Бизнес в целом, по площадкам не разделено";
      else if (share.state === "cash-transfer") profitText = "Движение денег на ЕНС";
      else if (share.state === "review") profitText = "Нужно уточнить: разные юрлица";
      else if (share.state === "known") profitText = (row.allocationMethod === "month" ? "В месяце оплаты: " : "В выбранном способе: ") + money(share.kop);
      return "<article class='profit-sku expense-row'><b>" + esc(row.title || "Расход") + "</b>"
        + "<span>" + esc(entityLabel(row.entity)) + " · " + esc(labelOf(book.categories, row.category)) + "</span>"
        + "<span>Дата: " + esc(row.date ? dayText(row.date) : (row.yearLabel || "Нужно уточнить")) + "</span>"
        + "<span>Сумма: " + esc(row.amountKop == null ? "Нужно уточнить" : money(row.amountKop) + (row.currency && row.currency !== "RUB" ? " " + row.currency : "")) + "</span>"
        + "<span>Площадка: " + esc(labelOf(book.channels, row.channelScope)) + "</span>"
        + (row.brand || row.goods ? "<span>Товары: " + esc([row.brand, row.goods].filter(Boolean).join(", ")) + "</span>" : "")
        + "<span>Статус: " + esc(row.status === "estimate" ? "Оценка, оплата не подтверждена" : row.status === "planned" ? "Планируется" : "Оплачен") + "</span>"
        + (row.bankConfirmed ? "<span>Платёж подтверждён банковской выпиской ООО</span>" : "")
        + "<span>В прибыли: " + esc(profitText) + "</span>"
        + (row.comment ? "<span>" + esc(row.comment) + "</span>" : "")
        + "<span><button type='button' class='secondary' data-expense-edit='" + esc(row.id) + "'>Изменить</button></span>"
        + "</article>";
    }).join("");
    var already = (book.unitAlready || []).map(function (item) {
      return "<li>" + esc(item.name) + " — " + esc(item.detail) + ". " + esc(item.status) + ".</li>";
    }).join("");
    return "<section id='expenses'><div class='unit-heading'><h2>Расходы бизнеса</h2><span class='unit-date'>ИП и ООО отдельно</span></div>"
      + (expenseLoadError ? "<p class='warn' role='alert'>" + esc(expenseLoadError) + "</p>" : "")
      + "<div class='unit-intro'><strong>Здесь платежи и расходы периода не смешиваются.</strong> ИП и ООО не складываются в одну прибыль. " + esc(book.note || "") + " Новые записи сохраняются только в этом браузере. Цены, карточки и остатки в магазинах не меняются.</div>"
      + (window.BankLedger && expenseEntity !== "ip" && (!book.oooReconciledThrough || filters.category === "declarations" || filters.category === "marking") ? window.BankLedger.expensePanel(filters.category) : "")
      + "<nav class='market-sections' aria-label='Страницы расходов'><a href='#expenses'>Все расходы</a>" + book.categories.filter(function(c) { return ["declarations","bank-fees","taxes","courier","marking","services","unclassified","fines"].indexOf(c.id) >= 0; }).map(function(c) { return "<a href='#expenses/" + esc(c.id) + "/ooo'>" + esc(c.label) + "</a>"; }).join("") + "</nav>"
      + "<div class='profit-presets'>" + switcher + "</div>"
      + "<form id='expense-filters' class='filters'>"
      + "<label>С месяца<select id='expense-from'>" + expenseMonthOptions(filters.from, false) + "</select></label>"
      + "<label>По месяц<select id='expense-to'>" + expenseMonthOptions(filters.to, false) + "</select></label>"
      + "<label>Категория<select id='expense-category'>" + expenseOptions(book.categories, filters.category, "Все категории") + "</select></label>"
      + "<label>Площадка<select id='expense-channel'>" + expenseOptions(book.channels, filters.channel, "Все площадки") + "</select></label>"
      + "<label>Статус<select id='expense-status'><option value=''" + (filters.status === "" ? " selected" : "") + ">Все</option><option value='paid'" + (filters.status === "paid" ? " selected" : "") + ">Оплачен</option><option value='planned'" + (filters.status === "planned" ? " selected" : "") + ">Планируется</option><option value='incomplete'" + (filters.status === "incomplete" ? " selected" : "") + ">Не хватает данных</option></select></label>"
      + "<button type='submit'>Показать</button></form>"
      + "<div class='expense-totals'>" + (expenseEntity === "all" ? totalCard("ip") + totalCard("ooo") : totalCard(expenseEntity)) + "</div>"
      + "<p><button type='button' id='expense-add'>Добавить расход</button> <button type='button' class='secondary' id='expense-reset'>Убрать мои правки</button></p>"
      + expenseForm()
      + "<div class='profit-skus expense-list'>" + (list || "<p>В этом фильтре записей нет.</p>") + "</div>"
      + "<h3>Уже в юнит-экономике</h3><p class='muted'>Эти суммы уже входят в прибыль по карточкам. Новая запись с тем же смыслом создаст двойное списание, если не выбрать «дополнение» или «замена». Замена сам расчёт карточки не стирает.</p><ul class='unit-check-list'>" + already + "</ul></section>";
  }

  function expenseForm() {
    var book = expenseBook();
    var row = expenseEditing || {};
    var open = expenseEditing ? " open" : "";
    return "<details class='unit-breakdown' id='expense-editor'" + open + "><summary>" + esc(expenseEditing ? "Изменить расход" : "Форма расхода") + "</summary><form id='expense-form' class='stack'>"
      + "<input type='hidden' id='expense-id' value='" + esc(row.id || "") + "'>"
      + "<label>Дата<input id='expense-date' type='date' value='" + esc(row.date || "") + "'></label>"
      + "<label>Юрлицо<select id='expense-entity'><option value='ip'" + (row.entity === "ooo" ? "" : " selected") + ">ИП</option><option value='ooo'" + (row.entity === "ooo" ? " selected" : "") + ">ООО</option></select></label>"
      + "<label>Категория<select id='expense-cat'>" + expenseOptions(book.categories, row.category || "", "Выберите") + "</select></label>"
      + "<label>Название<input id='expense-title' value='" + esc(row.title || "") + "'></label>"
      + "<label>Сумма, рубли<input id='expense-amount' inputmode='decimal' placeholder='Пусто, если сумма неизвестна' value='" + esc(row.amountKop == null ? "" : String(row.amountKop / 100).replace(".", ",")) + "'></label>"
      + "<label>Валюта<select id='expense-currency'><option value='RUB'" + ((row.currency || "RUB") === "RUB" ? " selected" : "") + ">₽</option><option value='CNY'" + (row.currency === "CNY" ? " selected" : "") + ">¥</option><option value='USD'" + (row.currency === "USD" ? " selected" : "") + ">$</option></select></label>"
      + "<label>Площадка или кабинет<select id='expense-place'>" + expenseOptions(book.channels, row.channelScope || "unknown", "Нужно уточнить") + "</select></label>"
      + "<label>Статус<select id='expense-state'><option value='paid'" + (!row.status || row.status === "paid" ? " selected" : "") + ">Оплачен</option><option value='planned'" + (row.status === "planned" ? " selected" : "") + ">Планируется</option><option value='estimate'" + (row.status === "estimate" ? " selected" : "") + ">Оценка, оплата не подтверждена</option></select></label>"
      + "<label>Комментарий<textarea id='expense-comment'>" + esc(row.comment || "") + "</textarea></label>"
      + "<label>Документ, если есть<input id='expense-document' placeholder='Название, без файла' value='" + esc(row.document || "") + "'></label>"
      + "<p id='expense-pack-note' class='profit-limits'>Для упаковки, плёнки и упаковщика отметьте ниже: это дополнение или замена. Иначе запись не сохранится и текущий расчёт не задвоится.</p>"
      + "<details><summary>Дополнительно, если нужно</summary>"
      + "<label>Получатель выгоды<select id='expense-beneficiary'><option value=''>Тот же, кто платит</option><option value='ip'" + (row.beneficiaryEntity === "ip" && row.payerEntity && row.beneficiaryEntity !== row.payerEntity ? " selected" : "") + ">ИП</option><option value='ooo'" + (row.beneficiaryEntity === "ooo" && row.payerEntity && row.beneficiaryEntity !== row.payerEntity ? " selected" : "") + ">ООО</option></select></label>"
      + "<label>Бренд<input id='expense-brand' value='" + esc(row.brand || "") + "'></label>"
      + "<label>Товары<input id='expense-goods' value='" + esc(row.goods || "") + "'></label>"
      + "<label>Партия<input id='expense-batch' value='" + esc(row.batch || "") + "'></label>"
      + "<label>Количество<input id='expense-qty' inputmode='decimal' value='" + esc(row.qty == null ? "" : String(row.qty)) + "'></label>"
      + "<label>Стоимость единицы, ₽<input id='expense-unit' inputmode='decimal' value='" + esc(row.unitKop == null ? "" : String(row.unitKop / 100).replace(".", ",")) + "'></label>"
      + "<label>Начало периода<input id='expense-from-date' type='date' value='" + esc(row.validFrom || "") + "'></label>"
      + "<label>Окончание периода<input id='expense-to-date' type='date' value='" + esc(row.validTo || "") + "'></label>"
      + "<label>Как включать в прибыль<select id='expense-method'><option value=''>Пока не выбран</option>" + (book.methods || []).map(function (item) { return "<option value='" + esc(item.id) + "'" + ((row.allocationMethod || row.proposedMethod) === item.id ? " selected" : "") + ">" + esc(item.label) + "</option>"; }).join("") + "</select></label>"
      + "<label><span>Учитывать этим способом</span><input id='expense-confirm' type='checkbox'" + (row.methodConfirmed ? " checked" : "") + "></label>"
      + "<label>Правило для нескольких площадок<input id='expense-rule' placeholder='Например: вручную' value='" + esc(row.allocationRule || "") + "'></label>"
      + "<label>Доля Л’Этуаль, если площадок несколько<input id='expense-share' inputmode='decimal' placeholder='Например 0,5' value='" + esc(row.channelShares && row.channelShares.letu != null ? String(row.channelShares.letu).replace(".", ",") : "") + "'></label>"
      + "<label><span>Бензин уже входит в оплату курьера</span><input id='expense-fuel' type='checkbox'" + (row.fuelIncludedInCourier ? " checked" : "") + "></label>"
      + "<label>Использовано на товары, ₽<input id='expense-used' inputmode='decimal' value='" + esc(row.usedKop == null ? "" : String(row.usedKop / 100).replace(".", ",")) + "'></label>"
      + "<label>Месяц использования<select id='expense-use-month'>" + expenseMonthOptions(row.useMonth || "", true) + "</select></label>"
      + "<label>Связь с текущей упаковкой<select id='expense-unit-role'><option value=''>Не про упаковку из карточек</option><option value='extra'" + (row.unitRole === "extra" ? " selected" : "") + ">Дополнение, не повтор</option><option value='replace'" + (row.unitRole === "replace" ? " selected" : "") + ">Замена текущей оценки, карточку само не стирает</option></select></label>"
      + "</details><p id='expense-error' class='profit-limits'></p><button type='submit'>Сохранить расход</button></form></details>";
  }

  function parseExpenseMoney(text) {
    var raw = String(text || "").replace(/\s/g, "").replace(",", ".");
    if (!raw) return null;
    if (!/^\d+(\.\d{1,2})?$/.test(raw)) return undefined;
    var parts = raw.split(".");
    var rub = Number(parts[0]);
    var kop = parts[1] ? Number((parts[1] + "00").slice(0, 2)) : 0;
    return rub * 100 + kop;
  }

  function bindExpenses() {
    document.querySelectorAll("[data-expense-entity]").forEach(function (button) {
      button.addEventListener("click", function () {
        expenseEntity = button.getAttribute("data-expense-entity");
        render();
      });
    });
    var filters = document.getElementById("expense-filters");
    if (filters) {
      filters.addEventListener("submit", function (event) {
        event.preventDefault();
        expenseFilters.from = document.getElementById("expense-from").value;
        expenseFilters.to = document.getElementById("expense-to").value;
        if (expenseFilters.from > expenseFilters.to) {
          var swap = expenseFilters.from;
          expenseFilters.from = expenseFilters.to;
          expenseFilters.to = swap;
        }
        expenseFilters.category = document.getElementById("expense-category").value;
        expenseFilters.channel = document.getElementById("expense-channel").value;
        expenseFilters.status = document.getElementById("expense-status").value;
        render();
      });
    }
    var add = document.getElementById("expense-add");
    if (add) {
      add.addEventListener("click", function () {
        expenseEditing = { id: "", entity: expenseEntity === "ooo" ? "ooo" : "ip", status: "paid", currency: "RUB", channelScope: "unknown" };
        render();
        var editor = document.getElementById("expense-editor");
        if (editor) {
          editor.open = true;
          editor.scrollIntoView({ behavior: "smooth", block: "start" });
        }
      });
    }
    var reset = document.getElementById("expense-reset");
    if (reset) {
      reset.addEventListener("click", function () {
        localStorage.removeItem(EXPENSE_KEY);
        expenseEditing = null;
        render();
      });
    }
    document.querySelectorAll("[data-expense-edit]").forEach(function (button) {
      button.addEventListener("click", function () {
        var id = button.getAttribute("data-expense-edit");
        expenseEditing = loadExpenses().filter(function (row) { return row.id === id; })[0] || null;
        render();
        var editor = document.getElementById("expense-editor");
        if (editor) {
          editor.open = true;
          editor.scrollIntoView({ behavior: "smooth", block: "start" });
        }
      });
    });
    var form = document.getElementById("expense-form");
    if (!form) return;
    form.addEventListener("submit", function (event) {
      event.preventDefault();
      var error = document.getElementById("expense-error");
      var amount = parseExpenseMoney(document.getElementById("expense-amount").value);
      var category = document.getElementById("expense-cat").value;
      var title = document.getElementById("expense-title").value.trim();
      var entity = document.getElementById("expense-entity").value;
      var unitRole = document.getElementById("expense-unit-role").value;
      if (!category || !title || !entity) {
        error.textContent = "Нужны юрлицо, категория и название.";
        return;
      }
      if (amount === undefined) {
        error.textContent = "Сумма пустая, если она неизвестна, или число с копейками. Ноль сам не подставляется.";
        return;
      }
      if ((category === "packaging" || category === "packer") && unitRole !== "extra" && unitRole !== "replace") {
        error.textContent = "Этикетки, коробка, плёнка и упаковщик уже в карточках. Отметьте дополнение или замену, чтобы не списать их второй раз.";
        return;
      }
      var beneficiary = document.getElementById("expense-beneficiary").value || entity;
      var place = document.getElementById("expense-place").value || "unknown";
      var owners = { "wb-ip": "ip", "wb-ooo": "ooo", "ozon-ip": "ip", "ozon-ooo": "ooo" };
      if (owners[place] && owners[place] !== entity) beneficiary = owners[place];
      var shareText = document.getElementById("expense-share").value.trim().replace(",", ".");
      var shares = null;
      if (shareText) {
        var fraction = Number(shareText);
        if (!(fraction >= 0 && fraction <= 1)) {
          error.textContent = "Доля Л’Этуаль — число от 0 до 1. Например 0,5.";
          return;
        }
        shares = { letu: String(fraction) };
      }
      var used = parseExpenseMoney(document.getElementById("expense-used").value);
      var unit = parseExpenseMoney(document.getElementById("expense-unit").value);
      if (used === undefined || unit === undefined) {
        error.textContent = "Дополнительные суммы оставьте пустыми или запишите число.";
        return;
      }
      var method = document.getElementById("expense-method").value;
      var confirmed = document.getElementById("expense-confirm").checked && !!method;
      if (document.getElementById("expense-confirm").checked && !method) {
        error.textContent = "Сначала выберите способ включения в прибыль.";
        return;
      }
      var existing = document.getElementById("expense-id").value;
      var record = {
        id: existing || ("local-" + Date.now()),
        local: !existing || existing.indexOf("local-") === 0,
        date: document.getElementById("expense-date").value || null,
        paidMonth: (document.getElementById("expense-date").value || "").slice(0, 7) || null,
        yearLabel: document.getElementById("expense-date").value ? "" : "Дату нужно уточнить",
        entity: entity,
        payerEntity: entity,
        beneficiaryEntity: beneficiary,
        category: category,
        title: title,
        amountKop: amount,
        currency: document.getElementById("expense-currency").value || "RUB",
        channelScope: place,
        status: document.getElementById("expense-state").value,
        comment: document.getElementById("expense-comment").value.trim(),
        document: document.getElementById("expense-document").value.trim() || null,
        brand: document.getElementById("expense-brand").value.trim() || null,
        goods: document.getElementById("expense-goods").value.trim() || null,
        batch: document.getElementById("expense-batch").value.trim() || null,
        qty: document.getElementById("expense-qty").value.trim() || null,
        unitKop: unit,
        validFrom: document.getElementById("expense-from-date").value || null,
        validTo: document.getElementById("expense-to-date").value || null,
        allocationMethod: confirmed ? method : null,
        proposedMethod: method || null,
        methodConfirmed: confirmed,
        fuelIncludedInCourier: document.getElementById("expense-fuel").checked,
        allocationRule: document.getElementById("expense-rule").value.trim() || null,
        channelShares: shares,
        usedKop: used,
        useMonth: document.getElementById("expense-use-month").value || null,
        unitRole: unitRole || null,
        needs: [],
      };
      ["date", "validFrom", "validTo", "goods", "channel"].forEach(function (key) {
        if (key === "channel" && record.channelScope === "unknown") record.needs.push("channel");
        else if (key !== "channel" && !record[key]) record.needs.push(key);
      });
      if (record.amountKop == null) record.needs.push("amount");
      try { saveExpenseOverride(record); }
      catch (saveError) { error.textContent = saveError.message; return; }
      expenseEditing = null;
      render();
    });
  }

  // WB files contain daily product aggregates only. Keys stay in GitHub Actions.
  var WB_SNAPSHOT = null;
  var WB_FINANCE_SNAPSHOT = null;
  var WB_RETURNS_SNAPSHOT = null;
  function wbStore() {
    var ip = WB_SNAPSHOT && WB_SNAPSHOT.stores && WB_SNAPSHOT.stores.ip;
    return ip && [ip.orders, ip.sales].some(function (s) { return s && s.state === "ready"; }) ? ip : null;
  }
  function wbSelected(source, state) {
    if (!source || source.state !== "ready") return null;
    var ranges = source.coverage || [[source.from, source.to]];
    if (!ranges.some(function (r) { return r[0] <= state.to && r[1] >= state.from; })) return null;
    return source.rows.filter(function (row) { return row.date >= state.from && row.date <= state.to; });
  }
  function wbStats(rows, event) {
    if (rows == null) return null;
    return rows.filter(function (r) { return r.event === event; }).reduce(function (a, r) {
      a.qty += r.qty; a.amount += r.knownAmountKop; a.missing += r.missingAmountQty; a.zero += r.zeroAmountQty;
      return a;
    }, {qty: 0, amount: 0, missing: 0, zero: 0});
  }
  function wbAmount(s) { return !s || s.missing ? "Нет полной суммы" : money(s.amount); }
  function wbNet(rows) {
    var sales = wbStats(rows, "sale"), returns = wbStats(rows, "return");
    return !sales || sales.missing || returns.missing ? null : sales.amount - returns.amount;
  }
  function wbPayoutReady(source) {
    var kinds = ["standard", "buyout", "georgia"];
    var required = ["retailKop", "forPayKop", "deliveryKop", "storageKop", "acceptanceKop", "deductionKop", "penaltyKop", "adjustmentKop", "bankPaymentKop"];
    var optional = ["cashbackAmountKop", "cashbackDiscountKop", "cashbackCommissionKop", "paymentScheduleKop"];
    function dateOk(value) { return /^\d{4}-\d{2}-\d{2}$/.test(value); }
    function moneyOk(value) { return Number.isSafeInteger(value); }
    if (!source || source.state !== "ready" || source.basis !== "bankPaymentSum" || source.period !== "weekly"
      || !dateOk(source.from) || !dateOk(source.to) || source.from > source.to || typeof source.fetchedAt !== "string"
      || !Array.isArray(source.rows)) return false;
    return source.rows.every(function (row) {
      return row && dateOk(row.from) && dateOk(row.to) && dateOk(row.formed) && row.from <= row.to && kinds.indexOf(row.kind) >= 0
        && required.every(function (key) { return moneyOk(row[key]); })
        && optional.every(function (key) { return row[key] == null || moneyOk(row[key]); });
    });
  }
  function wbPayoutSum(rows, key) {
    if (!rows.length || rows.some(function (row) { return row[key] == null; })) return null;
    return rows.reduce(function (sum, row) { return sum + row[key]; }, 0);
  }
  function wbPayoutTable(rows) {
    var headers = ["Неделя отчёта", "Сформирован", "Продажа", "К перечислению за товар", "Логистика", "Хранение", "Приёмка", "Штрафы", "Удержания", "Корректировка ВВ", "Итого к оплате"];
    var body = rows.map(function (row) {
      var wider = row.wider ? " · неделя шире выбранных дат" : "";
      return "<tr><td>" + esc(dayText(row.from) + "–" + dayText(row.to) + wider) + "</td><td>" + esc(dayText(row.formed)) + "</td>"
        + [row.retailKop, row.forPayKop, row.deliveryKop, row.storageKop, row.acceptanceKop, row.penaltyKop, row.deductionKop, row.adjustmentKop, row.bankPaymentKop].map(function (value) {
          return "<td class='num'>" + esc(money(value)) + "</td>";
        }).join("") + "</tr>";
    }).join("");
    var total = "<tr><td colspan='2'><b>Итого по этим неделям</b></td>"
      + ["retailKop", "forPayKop", "deliveryKop", "storageKop", "acceptanceKop", "penaltyKop", "deductionKop", "adjustmentKop", "bankPaymentKop"].map(function (key) {
        return "<td class='num'><b>" + esc(money(wbPayoutSum(rows, key))) + "</b></td>";
      }).join("") + "</tr>";
    return "<div class='table-wrap'><table><thead><tr>" + headers.map(function (header) { return "<th>" + esc(header) + "</th>"; }).join("")
      + "</tr></thead><tbody>" + body + total + "</tbody></table></div>";
  }
  function wbPayoutSection(state) {
    var source = WB_FINANCE_SNAPSHOT && WB_FINANCE_SNAPSHOT.payouts;
    if (!wbPayoutReady(source)) return "<p>История начислений к выплате за 2026 год ещё не загружена. Текущий баланс выше не заменяет её и не подтверждает поступление на счёт.</p>";
    var rows = source.rows.filter(function (row) { return row.from <= state.to && row.to >= state.from; }).map(function (row) {
      return Object.assign({}, row, {wider: row.from < state.from || row.to > state.to});
    });
    var standard = rows.filter(function (row) { return row.kind === "standard"; });
    var other = rows.filter(function (row) { return row.kind !== "standard"; });
    var html = "<h3>К оплате по недельным отчётам</h3><p>Запрошены отчёты кабинета ИП с " + esc(dayText(source.from)) + " по " + esc(dayText(source.to))
      + ". В таблице только уже сформированные недели. Обновлено " + esc(source.fetchedAt.replace("T", " ").slice(0, 19)) + " МСК. «Итого к оплате» — сумма из шапки отчёта: к перечислению за товар уже после комиссии площадки и после логистики, хранения, приёмки, штрафов и удержаний. Это начисление отчёта, не строка банковской выписки. Дата формирования — не дата поступления. Неделя, которая лишь пересекает выбранные даты, входит целиком и по дням не делится.</p>";
    if (!standard.length) html += "<p>За выбранные даты недельного отчёта нет. Это не ноль.</p>";
    else {
      html += "<div class='market-empty-metrics'>"
        + wbCard("Итого к оплате", money(wbPayoutSum(standard, "bankPaymentKop")), "По недельным отчётам внутри выбранных дат")
        + wbCard("К перечислению за товар", money(wbPayoutSum(standard, "forPayKop")), "После комиссии, до логистики и удержаний")
        + wbCard("Логистика", money(wbPayoutSum(standard, "deliveryKop")), "Как в шапке отчёта")
        + wbCard("Хранение, приёмка, штрафы, удержания", money(["storageKop", "acceptanceKop", "penaltyKop", "deductionKop"].reduce(function (sum, key) {
          var part = wbPayoutSum(standard, key); return part == null || sum == null ? null : sum + part;
        }, 0)), "Сумма этих четырёх статей") + "</div>";
      html += wbPayoutTable(standard);
    }
    var loyalty = standard.filter(function (row) {
      return ["cashbackAmountKop", "cashbackDiscountKop", "cashbackCommissionKop", "paymentScheduleKop"].some(function (key) { return row[key]; });
    });
    if (loyalty.length) {
      html += "<details class='wb-daily-fold'><summary>Лояльность и срок перечисления <span>" + loyalty.length + "</span></summary>"
        + "<div class='table-wrap'><table><thead><tr><th>Неделя отчёта</th><th class='num'>Баллы удержаны</th><th class='num'>Компенсация скидки</th><th class='num'>Участие в программе</th><th class='num'>Срок перечисления</th></tr></thead><tbody>"
        + loyalty.map(function (row) {
          return "<tr><td>" + esc(dayText(row.from) + "–" + dayText(row.to)) + "</td>"
            + ["cashbackAmountKop", "cashbackDiscountKop", "cashbackCommissionKop", "paymentScheduleKop"].map(function (key) {
              return "<td class='num'>" + esc(money(row[key])) + "</td>";
            }).join("") + "</tr>";
        }).join("") + "</tbody></table></div></details>";
    }
    if (other.length) {
      html += "<h3>Уведомления о выкупе и отдельные отчёты</h3><p>Эти документы не прибавлены к недельным итогам выше.</p>" + wbPayoutTable(other);
    }
    html += wbChargeSection();
    return html;
  }
  function wbChargeReady(source) {
    function dateOk(value) { return /^\d{4}-\d{2}-\d{2}$/.test(value); }
    if (!source || source.state !== "ready" || source.basis !== "penalty and deduction" || !Array.isArray(source.rows)) return false;
    return source.rows.every(function (row) {
      return row && dateOk(row.date) && typeof row.operation === "string" && typeof row.type === "string"
        && Number.isSafeInteger(row.rows) && row.rows > 0
        && Number.isSafeInteger(row.penaltyKop) && Number.isSafeInteger(row.deductionKop);
    });
  }
  function wbChargeSection() {
    var source = WB_FINANCE_SNAPSHOT && WB_FINANCE_SNAPSHOT.charges;
    if (!wbChargeReady(source)) return "<h3>Отчёт по штрафам и удержаниям</h3><p>Построчная детализация штрафов и удержаний ещё не загружена. Общая карточка выше её не заменяет.</p>";
    var groups = {};
    source.rows.forEach(function (row) {
      var key = row.operation + "\n" + row.type;
      var item = groups[key] || (groups[key] = { operation: row.operation, type: row.type, rows: 0, penaltyKop: 0, deductionKop: 0 });
      item.rows += row.rows;
      item.penaltyKop += row.penaltyKop;
      item.deductionKop += row.deductionKop;
    });
    var list = Object.keys(groups).map(function (key) { return groups[key]; }).sort(function (a, b) {
      return (Math.abs(b.penaltyKop) + Math.abs(b.deductionKop)) - (Math.abs(a.penaltyKop) + Math.abs(a.deductionKop));
    });
    var penalty = list.reduce(function (sum, row) { return sum + row.penaltyKop; }, 0);
    var deduction = list.reduce(function (sum, row) { return sum + row.deductionKop; }, 0);
    var body = list.map(function (row) {
      return "<tr><td>" + esc(row.operation) + "</td><td>" + esc(row.type) + "</td><td class='num'>" + esc(qty(row.rows)) + "</td><td class='num'>" + esc(money(row.penaltyKop)) + "</td><td class='num'>" + esc(money(row.deductionKop)) + "</td></tr>";
    }).join("");
    return "<h3>Отчёт по штрафам и удержаниям</h3><p>Это строки операций «Штраф» и «Удержание» из детализации WB за 2026 год. Сумма строк совпала с шапкой недельных отчётов: штрафы " + esc(money(penalty)) + ", удержания " + esc(money(deduction)) + ". В карточке выше они были вместе с хранением и приёмкой, без видов. Добровольная выплата WB за пострадавший товар — компенсация, не расход. Штрафы и положительные удержания записаны в <a href='#expenses'>расходах ИП</a>. Из «итого к оплате» они уже вычтены и второй раз не вычитаются.</p>"
      + "<div class='table-wrap'><table><thead><tr><th>Операция</th><th>Вид по отчёту WB</th><th class='num'>Строк</th><th class='num'>Штраф</th><th class='num'>Удержание</th></tr></thead><tbody>"
      + body + "</tbody></table></div>";
  }
  function wbCard(label, value, note) {
    return "<div class='market-empty-metric'><span>" + esc(label) + "</span><strong>" + esc(value == null ? "Нет данных" : value)
      + "</strong><small>" + esc(note) + "</small></div>";
  }
  function wbTable(headers, rows) {
    return "<div class='table-wrap'><table><thead><tr>" + headers.map(function (v) { return "<th>" + esc(v) + "</th>"; }).join("")
      + "</tr></thead><tbody>" + rows.map(function (r) { return "<tr>" + r.map(function (v) { return "<td>" + esc(v) + "</td>"; }).join("") + "</tr>"; }).join("")
      + "</tbody></table></div>";
  }
  function wbSourceNote(label, source, state) {
    if (!source || source.state !== "ready") return label + ": нет выгрузки" + (source && source.lastError ? ". " + source.lastError : "") + ".";
    var coverage = source.coverage || [[source.from, source.to]];
    var complete = coverage.some(function (r) { return r[0] <= state.from && r[1] >= state.to; });
    return label + ": обновлено " + source.fetchedAt.replace("T", " ").slice(0, 19) + " МСК; даты в выгрузке: "
      + coverage.map(function (r) { return dayText(r[0]) + "–" + dayText(r[1]); }).join(", ") + ". "
      + (!complete ? "Выбранный период покрыт не полностью. " : "")
      + (source.lastError ? "Последнее обновление не удалось: " + source.lastError : "");
  }
  function wbCovered(source, from, to) {
    return !!(source && source.state === "ready" && (source.coverage || []).some(function (r) { return r[0] <= from && r[1] >= to; }));
  }
  function wbMonthModel(year, ip) {
    var reference = (ip.lastAttemptAt || WB_SNAPSHOT.generatedAt || new Date().toISOString()).slice(0, 10);
    return Array.from({length: 12}, function (_, i) {
      var key = year + "-" + String(i + 1).padStart(2, "0");
      var from = key + "-01", to = key + "-" + String(new Date(Date.UTC(Number(year), i + 1, 0)).getUTCDate());
      var sales = wbSelected(ip.sales, {from: from, to: to}), orders = wbSelected(ip.orders, {from: from, to: to});
      var sold = wbStats(sales, "sale"), returned = wbStats(sales, "return"), ordered = wbStats(orders, "order"), canceled = wbStats(orders, "cancel");
      var available = ip.financeMode ? sales !== null : sales !== null || orders !== null;
      var complete = wbCovered(ip.sales, from, to) && (ip.financeMode || wbCovered(ip.orders, from, to)) && to < reference;
      var allOrders = ordered && canceled ? {qty: ordered.qty + canceled.qty, amount: ordered.amount + canceled.amount, missing: ordered.missing + canceled.missing} : null;
      var sourceRanges = (ip.financeMode ? [ip.sales] : [ip.sales, ip.orders]).filter(function (s) { return s && s.state === "ready"; }).reduce(function (a, s) { return a.concat(s.coverage || []); }, []);
      var covered = sourceRanges.filter(function (r) { return r[0] <= to && r[1] >= from; });
      var visibleFrom = covered.length ? covered.map(function (r) { return r[0] > from ? r[0] : from; }).sort()[0] : null;
      var visibleTo = covered.length ? covered.map(function (r) { return r[1] < to ? r[1] : to; }).sort().pop() : null;
      return {key: key, label: MONTH_NAME[key.slice(5)], from: from, to: to, sales: sales, orders: orders, sold: sold, returned: returned,
        ordered: ordered, canceled: canceled, allOrders: allOrders, net: wbNet(sales), available: available, complete: complete,
        future: from > reference, visibleFrom: visibleFrom, visibleTo: visibleTo,
        status: complete ? "Полный месяц" : available ? "Неполный месяц" : from > reference ? "Впереди" : "Нет данных"};
    });
  }
  function wbShortMoney(kop) {
    if (kop == null) return "—";
    return Math.round(kop / 100).toLocaleString("ru-RU") + " ₽";
  }
  function wbFigure(stat, units) { return !stat ? "—" : units ? qty(stat.qty) : stat.missing ? "Сумма уточняется" : money(stat.amount); }
  function wbSourceRanges(source, year) {
    if (!source || source.state !== "ready") return "не загружены";
    return (source.coverage || []).filter(function (r) { return r[0] <= year + "-12-31" && r[1] >= year + "-01-01"; }).map(function (r) {
      return dayText(r[0] < year + "-01-01" ? year + "-01-01" : r[0]) + "–" + dayText(r[1] > year + "-12-31" ? year + "-12-31" : r[1]);
    }).join(", ") || "за этот год не загружены";
  }
  function wbTrendChart(months, metric, units) {
    if (metric === "profit") return "<div class='wb-profit-empty'><span class='wb-profit-symbol' aria-hidden='true'>₽</span><h4>Прибыль появится после расчёта расходов</h4><p>Подключим комиссии WB, логистику, себестоимость и налоги. Здесь будет видно, как меняется прибыль за каждый месяц и за год.</p><a href='#wb/ip/profit'>Что входит в расчёт →</a></div>";
    var values = months.map(function (m) {
      if (metric === "orders") return !m.allOrders ? null : units ? m.allOrders.qty : m.allOrders.missing ? null : m.allOrders.amount / 100;
      return !m.sold || !m.returned ? null : units ? m.sold.qty - m.returned.qty : m.net == null ? null : m.net / 100;
    });
    var known = values.filter(function (v) { return v !== null; });
    if (!known.length) return "<div class='wb-profit-empty'><h4>За этот год пока нет выгрузки</h4><p>График появится, когда будут загружены операции. Месяцы без данных не считаются нулевыми.</p></div>";
    var min = Math.min.apply(null, [0].concat(known)), max = Math.max.apply(null, [1].concat(known));
    var step = Math.pow(10, Math.floor(Math.log10(Math.max(max - min, 1)))) / 2;
    min = Math.floor(min / step) * step; max = Math.ceil(max / step) * step;
    var left = 78, right = 1090, top = 25, bottom = 238;
    var x = function (i) { return left + i * (right - left) / 11; }, y = function (v) { return bottom - (v - min) / (max - min) * (bottom - top); };
    var compact = function (v) { return Math.abs(v) >= 1000000 ? (v / 1000000).toLocaleString("ru-RU", {maximumFractionDigits: 1}) + " млн" : Math.abs(v) >= 1000 ? (v / 1000).toLocaleString("ru-RU", {maximumFractionDigits: 1}) + " тыс." : Math.round(v).toLocaleString("ru-RU"); };
    var svg = "<svg class='wb-year-svg' viewBox='0 0 1120 295' role='img' aria-label='" + esc((metric === "orders" ? "Заказы" : "Продажи после возвратов") + " по месяцам, " + (units ? "штуки" : "рубли")) + "'><title>Показаны только месяцы с выгрузкой. Пунктир — неполный месяц.</title>";
    for (var tick = 0; tick <= 4; tick++) {
      var value = min + (max - min) * tick / 4, yy = y(value);
      svg += "<line x1='" + left + "' x2='" + right + "' y1='" + yy + "' y2='" + yy + "' class='wb-grid-line'/><text x='63' y='" + (yy + 4) + "' text-anchor='end' class='wb-axis'>" + esc(compact(value)) + "</text>";
    }
    var segments = [], segment = [];
    values.forEach(function (v, i) { if (v === null) { if (segment.length) segments.push(segment); segment = []; } else segment.push([i, v]); });
    if (segment.length) segments.push(segment);
    segments.forEach(function (part) {
      if (part.length > 1) svg += "<path d='M " + x(part[0][0]) + " " + y(0) + " L " + part.map(function (p) { return x(p[0]) + " " + y(p[1]); }).join(" L ") + " L " + x(part[part.length - 1][0]) + " " + y(0) + " Z' class='wb-chart-area'/>";
      part.forEach(function (point, j) { if (!j) return; var prev = part[j - 1]; svg += "<line x1='" + x(prev[0]) + "' y1='" + y(prev[1]) + "' x2='" + x(point[0]) + "' y2='" + y(point[1]) + "' class='wb-chart-line" + (!months[prev[0]].complete || !months[point[0]].complete ? " partial" : "") + "'/>"; });
    });
    months.forEach(function (m, i) {
      var v = values[i];
      if (v !== null) svg += "<circle cx='" + x(i) + "' cy='" + y(v) + "' r='5.5' class='wb-chart-point" + (m.complete ? "" : " partial") + "'><title>" + esc(m.label + ": " + (units ? qty(v) + " шт." : money(Math.round(v * 100))) + " · " + m.status) + "</title></circle>";
      else svg += "<text x='" + x(i) + "' y='" + (bottom - 12) + "' text-anchor='middle' class='wb-gap-mark'>—</text>";
      svg += "<text x='" + x(i) + "' y='268' text-anchor='middle' class='wb-axis" + (v !== null ? " has-data" : "") + "'>" + esc(SHORT_MONTH[m.key.slice(5)]) + "</text>";
    });
    return "<div class='wb-chart-scroll'>" + svg + "</svg></div><p class='wb-chart-legend'><span><i></i> " + (metric === "orders" ? "Все заказы, включая отменённые" : "Продажи за вычетом возвратов") + "</span><span>Пунктир — неполный месяц · — нет данных</span></p>";
  }
  function wbReturnEvidence(from, to) {
    var financial = WB_FINANCE_SNAPSHOT, seller = WB_RETURNS_SNAPSHOT;
    var period = {from: from, to: to};
    var refunds = financial ? wbStats(wbSelected(financial.sales, period), "return") : null;
    var logistics = financial && financial.reverseLogistics;
    var reverse = logistics && wbSelected(logistics, period);
    var auditReverse = financial && Array.isArray(financial.audit) ? financial.audit.reduce(function (sum, r) { return sum + (r.reverseDeliveryQty || 0); }, 0) : null;
    var detailedReverse = logistics && Array.isArray(logistics.rows) ? logistics.rows.reduce(function (sum, r) { return sum + r.reverseQty; }, 0) : null;
    var reverseVerified = auditReverse == null || detailedReverse === auditReverse;
    if (!reverseVerified) reverse = null;
    var sellerAvailable = seller && seller.state === "ready" && seller.fromDate <= to && seller.toDate >= from;
    var sellerRows = sellerAvailable ? seller.rows.filter(function (r) { return r.date >= from && r.date <= to; }) : null;
    return {needsReconciliation: !reverseVerified, refunds: refunds, reverse: reverse, reverseQty: reverse ? reverse.reduce(function (sum, r) { return sum + r.reverseQty; }, 0) : null,
      refusalQty: reverse ? reverse.reduce(function (sum, r) { return sum + (r.type === "От клиента при отмене" ? r.reverseQty : 0); }, 0) : null,
      issuedQty: sellerRows ? sellerRows.reduce(function (sum, r) { return sum + (r.status === "Выдано" ? r.qty : 0); }, 0) : null,
      sellerRows: sellerRows, sellerQty: sellerRows ? sellerRows.reduce(function (sum, r) { return sum + r.qty; }, 0) : null};
  }
  function wbReturnsPanel(from, to, detail) {
    var evidence = wbReturnEvidence(from, to), financial = WB_FINANCE_SNAPSHOT;
    var html = "<section class='wb-returns-panel' aria-label='Сверка возвратов'><div class='wb-panel-heading'><div><p class='market-eyebrow'>ОТКАЗЫ И ВОЗВРАТЫ</p><h3>" + (detail ? "Возвраты за месяц" : "Что вернулось и куда") + "</h3></div><span class='wb-month-badge'>По отдельным отчётам WB</span></div>"
      + "<p class='wb-return-explanation'>Возврат покупки, обратная доставка и возврат товара продавцу — разные события. Они могут относиться к одному товару, поэтому эти числа не складываются.</p><div class='wb-return-cards'>"
      + wbCard("После выкупа, шт.", evidence.refunds ? qty(evidence.refunds.qty) : null, "Покупатель вернул уже купленный товар. Уменьшает сумму продаж.")
      + wbCard("После отказа, доставок", evidence.refusalQty == null ? null : qty(evidence.refusalQty), "Обратная доставка после отказа до выкупа. По виду логистики WB «От клиента при отмене».")
      + wbCard("К возврату вам, оформлено", evidence.sellerQty == null ? null : qty(evidence.sellerQty), "Товаров в возвратных заказах WB. Включая выданные, отменённые и другие статусы; это не число полученных вами товаров.")
      + wbCard("Из них выдано вам, шт.", evidence.issuedQty == null ? null : qty(evidence.issuedQty), "Со статусом WB «Выдано» на дату выгрузки. Месяц — по дате возвратного заказа, а не получения.") + "</div>";
    if (evidence.needsReconciliation) html += "<p class='wb-scope-note'><strong>Обратная доставка требует сверки.</strong> Разбивка по операциям WB пока не согласована с детализацией. Итог доставки после отказов появится после завершения сверки.</p>";
    if (financial) html += "<p class='wb-orders-coverage'>Финансовые возвраты и обратная доставка: " + esc(wbSourceRanges(financial.sales, from.slice(0, 4))) + ". Месяц выбран по дате учёта WB.</p>";
    if (WB_RETURNS_SNAPSHOT) html += "<p class='wb-orders-coverage'>Отчёт «Возвраты и перемещения»: " + esc(dayText(WB_RETURNS_SNAPSHOT.fromDate) + "–" + dayText(WB_RETURNS_SNAPSHOT.toDate)) + ". Группировка по дате возвратного заказа WB.</p>";
    if (evidence.sellerRows && evidence.sellerRows.length) {
      var statuses = {};
      evidence.sellerRows.forEach(function (r) { statuses[r.status] = (statuses[r.status] || 0) + r.qty; });
      html += "<details class='wb-return-fold'><summary>Статусы возврата продавцу</summary>" + wbTable(["Статус WB на момент выгрузки", "Товаров, шт."], Object.keys(statuses).sort().map(function (status) { return [status, qty(statuses[status])]; })) + "</details>";
    }
    if (evidence.reverse && evidence.reverse.length) {
      var kinds = {};
      evidence.reverse.forEach(function (r) { if (r.reverseQty) kinds[r.type] = (kinds[r.type] || 0) + r.reverseQty; });
      html += "<details class='wb-return-fold'><summary>Обратная доставка: " + qty(evidence.reverseQty) + " операций — расшифровка</summary>" + wbTable(["Вид логистики по отчёту WB", "Операций"], Object.keys(kinds).sort().map(function (kind) { return [kind, qty(kinds[kind])]; })) + "</details>";
    }
    return html + "</section>";
  }
  function renderWBAnnual(store) {
    var operational = wbStore(), query = new URLSearchParams(location.search);
    var financeReady = !!(WB_FINANCE_SNAPSHOT && WB_FINANCE_SNAPSHOT.sales && WB_FINANCE_SNAPSHOT.sales.state === "ready");
    var financeMode = financeReady && query.get("wbSource") !== "operational";
    var ip = financeMode ? {sales: WB_FINANCE_SNAPSHOT.sales, orders: operational.orders,
      lastAttemptAt: WB_FINANCE_SNAPSHOT.generatedAt, financeMode: true} : operational;
    var latest = (ip.lastAttemptAt || WB_SNAPSHOT.generatedAt || new Date().toISOString()).slice(0, 10);
    var requested = query.get("wbYear"), year = /^20\d\d$/.test(requested || "") ? requested : latest.slice(0, 4);
    var months = wbMonthModel(year, ip), selectedKey = query.get("wbMonth");
    var selected = months.filter(function (m) { return m.key === selectedKey; })[0] || months.filter(function (m) { return m.available; }).pop() || months[0];
    var period = {from: year + "-01-01", to: year + "-12-31"}, sales = wbSelected(ip.sales, period), orders = wbSelected(ip.orders, period);
    var sold = wbStats(sales, "sale"), returned = wbStats(sales, "return"), ordered = wbStats(orders, "order"), canceled = wbStats(orders, "cancel");
    var allOrders = ordered && canceled ? {qty: ordered.qty + canceled.qty, amount: ordered.amount + canceled.amount, missing: ordered.missing + canceled.missing} : null;
    var lastYear = Number(latest.slice(0, 4)), years = [lastYear - 2, lastYear - 1, lastYear];
    if (years.indexOf(Number(year)) < 0) years.push(Number(year));
    var metric = ["sales", "orders", "profit"].indexOf(query.get("wbMetric")) >= 0 ? query.get("wbMetric") : "sales", units = query.get("wbUnits") === "qty";
    var loaded = months.filter(function (m) { return m.available; }).length;
    var html = "<div class='wb-annual'><div class='wb-year-heading'><div><p class='market-eyebrow'>МАГАЗИН ИП / ОБЗОР ГОДА</p><h3>Бизнес в цифрах <span>" + year + "</span></h3><p>Продажи, заказы и возвраты — по месяцам и за год.</p></div><label class='wb-year-select'>Год обзора<select id='wb-year' aria-label='Год обзора'>"
      + years.sort().reverse().map(function (v) { return "<option value='" + v + "'" + (String(v) === year ? " selected" : "") + ">" + v + "</option>"; }).join("") + "</select></label></div>";
    html += "<div class='wb-source-picker' role='group' aria-label='Источник продаж'><button type='button' data-wb-source='finance' aria-pressed='" + financeMode + "'" + (financeReady ? "" : " disabled") + ">По отчётам WB" + (financeReady ? "" : " · ожидаем историю") + "</button><button type='button' data-wb-source='operational' aria-pressed='" + !financeMode + "'>Текущая статистика</button></div>";
    html += "<p class='wb-basis-note'>" + (financeMode ? "Продажи и возвраты — по недельным финансовым отчётам, по дате учёта WB. Суммы до комиссий и расходов. Последняя неделя появится после закрытия отчёта." : "Предварительные продажи по цене продавца после скидки. Суммы могут отличаться от финансовых отчётов WB.") + "</p>";
    html += "<div class='wb-coverage'><span class='wb-coverage-dot'></span><div><strong>" + (loaded ? "Загружено месяцев: " + loaded + " из 12" : "За этот год данных пока нет") + "</strong><span>Продажи: " + esc(wbSourceRanges(ip.sales, year)) + ". Итог ниже — только по полученным данным.</span></div><a href='#wb-data-source'>Откуда цифры ↗</a></div>";
    if (store === "all") html += "<p class='wb-scope-note'>В обзоре только ИП. Магазин ООО ещё не подключён.</p>";
    html += "<div class='wb-year-kpis'><article class='wb-year-kpi primary'><span>Продажи после возвратов</span><strong>" + esc(wbNet(sales) == null ? "—" : money(wbNet(sales))) + "</strong><small>До комиссий и расходов WB</small></article>"
      + "<article class='wb-year-kpi'><span>Продано товаров</span><strong>" + esc(wbFigure(sold, true)) + "<em> шт.</em></strong><small>Продажи: " + esc(wbFigure(sold, false)) + "</small></article>"
      + "<article class='wb-year-kpi'><span>Заказы · текущая история</span><strong>" + esc(wbFigure(allOrders, true)) + "<em> шт.</em></strong><small>На " + esc(wbFigure(allOrders, false)) + " · отменено " + esc(wbFigure(canceled, true)) + " шт.</small><small>" + esc(wbSourceRanges(ip.orders, year)) + "</small></article>"
      + "<article class='wb-year-kpi'><span>Возвраты после выкупа</span><strong>" + esc(wbFigure(returned, true)) + "<em> шт.</em></strong><small>На " + esc(wbFigure(returned, false)) + " · без отказов</small></article>"
      + "<article class='wb-year-kpi profit'><span>Чистая прибыль</span><strong>—</strong><small>Следующий этап: учёт расходов</small></article></div>";
    html += "<p class='wb-orders-coverage'>Заказы и отмены доступны отдельно: " + esc(wbSourceRanges(ip.orders, year)) + ". За месяцы без истории заказов показан прочерк. Суммы двух источников не складываются.</p>";
    html += wbReturnsPanel(period.from, period.to, false);
    html += "<section class='wb-chart-panel' aria-label='График по месяцам'><div class='wb-panel-heading'><div><p class='market-eyebrow'>ДИНАМИКА ГОДА</p><h3>Как меняется результат</h3></div><div class='wb-chart-units'" + (metric === "profit" ? " hidden" : "") + ">"
      + [["rub", "Рубли"], ["qty", "Штуки"]].map(function (v) { return "<button type='button' data-wb-units='" + v[0] + "' aria-pressed='" + ((units ? "qty" : "rub") === v[0]) + "'>" + v[1] + "</button>"; }).join("") + "</div></div><div class='wb-chart-tabs'>"
      + [["sales", "Продажи после возвратов"], ["orders", "Заказы"], ["profit", "Прибыль"]].map(function (v) { return "<button type='button' data-wb-metric='" + v[0] + "' aria-pressed='" + (metric === v[0]) + "'>" + v[1] + (v[0] === "profit" ? " <span>скоро</span>" : "") + "</button>"; }).join("") + "</div>"
      + wbTrendChart(months, metric, units) + "</section>";
    html += "<section class='wb-months-section' aria-label='Месяцы года'><div class='wb-panel-heading'><div><p class='market-eyebrow'>МЕСЯЦ ЗА МЕСЯЦЕМ</p><h3>" + year + " год</h3></div><p>Нажмите на месяц, чтобы увидеть детали</p></div><div class='wb-months-grid'>";
    html += months.map(function (m, index) {
      var returnEvidence = wbReturnEvidence(m.from, m.to);
      var previous = months[index - 1], delta = m.complete && previous && previous.complete && m.net != null && previous.net > 0 ? (m.net - previous.net) / previous.net * 100 : null;
      var badge = m.complete ? "complete" : m.available ? "partial" : "empty";
      var amount = m.net != null ? wbShortMoney(m.net) : m.sales !== null ? "Сумма уточняется" : "—";
      return "<button class='wb-month-card " + badge + (m.key === selected.key ? " selected" : "") + "' type='button' data-wb-month='" + m.key + "' aria-pressed='" + (m.key === selected.key) + "' aria-label='Открыть месяц: " + esc(m.label) + " " + year + "'><span class='wb-month-top'><strong>" + esc(m.label) + "</strong><span class='wb-month-badge'>" + m.status + "</span></span>"
        + "<span class='wb-month-amount'>" + esc(amount) + "</span><span class='wb-month-amount-label'>" + (m.sales !== null ? "продажи после возвратов" : m.future ? "месяц ещё не наступил" : "продажи не загружены") + "</span>"
        + "<span class='wb-month-stats'><span>Продано <b>" + esc(wbFigure(m.sold, true)) + "</b></span><span>Заказано <b>" + esc(wbFigure(m.allOrders, true)) + "</b></span><span>Возврат выкупа <b>" + esc(wbFigure(m.returned, true)) + "</b></span><span>Отмены <b>" + esc(wbFigure(m.canceled, true)) + "</b></span><span class='wb-return-month-stat'>К возврату вам · оформлено <b>" + esc(returnEvidence.sellerQty == null ? "—" : qty(returnEvidence.sellerQty)) + "</b></span></span>"
        + "<span class='wb-month-bottom'>" + (delta == null ? m.available ? esc(dayText(m.visibleFrom) + "–" + dayText(m.visibleTo)) : m.future ? "Показатели появятся здесь" : "Нет выгрузки за этот месяц" : "<span class='" + (delta >= 0 ? "wb-up" : "wb-down") + "'>" + (delta >= 0 ? "↑ +" : "↓ ") + delta.toLocaleString("ru-RU", {maximumFractionDigits: 1}) + "% к прошлому месяцу</span>") + "<span aria-hidden='true'>↗</span></span></button>";
    }).join("") + "</div><p class='wb-month-footnote'>Суммы на плашках округлены до рубля; точные суммы — в деталях месяца. Рост сравнивается только между полностью загруженными месяцами. «К возврату вам» — по дате возвратного заказа, включая товары в пути.</p></section>";
    html += "<section class='wb-month-detail' id='wb-month-detail' tabindex='-1'><div class='wb-panel-heading'><div><p class='market-eyebrow'>ДЕТАЛИ МЕСЯЦА</p><h3>" + esc(selected.label) + " " + year + "</h3></div><span class='wb-month-badge'>" + selected.status + "</span></div>";
    if (selected.available) {
      html += "<p class='wb-detail-period'>Данные за " + esc(dayText(selected.visibleFrom) + "–" + dayText(selected.visibleTo)) + ". " + (selected.complete ? "Продажи и возвраты загружены за полный месяц." : "Продажи и возвраты за месяц загружены не полностью или ещё обновляются.") + "</p><div class='wb-detail-metrics'>"
        + wbCard("Продажи", wbFigure(selected.sold, false), wbFigure(selected.sold, true) + " шт.")
        + wbCard("Возвраты после выкупа", wbFigure(selected.returned, false), wbFigure(selected.returned, true) + " шт.")
        + wbCard("Продажи после возвратов", selected.net == null ? null : money(selected.net), "До комиссий и расходов WB")
        + wbCard("Заказы, включая отмены", wbFigure(selected.allOrders, false), wbFigure(selected.allOrders, true) + " шт. · отменено " + wbFigure(selected.canceled, true)) + "</div>";
      html += "<p class='wb-orders-coverage'>Заказы и отмены: " + esc(wbSourceRanges(ip.orders, year)) + ". " + (wbCovered(ip.orders, selected.from, selected.to) ? "За выбранный месяц история заказов полная." : "История заказов за выбранный месяц неполная или отсутствует.") + "</p>";
      var dayRows = (selected.sales || []).concat(selected.orders || []);
      var days = Array.from(new Set(dayRows.map(function (r) { return r.date; }))).sort().reverse();
      html += "<details class='wb-daily-fold'><summary>Операции по дням <span>" + days.length + " дней с операциями</span></summary>" + wbTable(["Дата", "Продано, шт.", "Возвраты, шт.", "Заказано, шт.", "Продажи после возвратов"], days.map(function (day) {
        var ss = selected.sales === null ? null : selected.sales.filter(function (r) { return r.date === day; });
        var oo = selected.orders === null ? null : selected.orders.filter(function (r) { return r.date === day; });
        var s = wbStats(ss, "sale"), r = wbStats(ss, "return"), o = wbStats(oo, "order"), c = wbStats(oo, "cancel");
        return [dayText(day), wbFigure(s, true), wbFigure(r, true), o && c ? qty(o.qty + c.qty) : "—", wbNet(ss) == null ? "—" : money(wbNet(ss))];
      })) + "</details>";
      if ((selected.sales || []).some(function (r) { return r.missingAmountQty || r.zeroAmountQty; })) html += "<p class='wb-scope-note'>В части операций цена отсутствует или равна нулю. Денежные суммы требуют уточнения.</p>";
    } else html += "<p class='wb-detail-empty'>" + (selected.future ? "Этот месяц ещё впереди. Здесь появятся продажи, заказы и возвраты." : "Операции за этот месяц пока не загружены. Прочерк означает отсутствие данных.") + "</p>";
    html += wbReturnsPanel(selected.from, selected.to, true);
    html += "</section><details class='wb-source-fold' id='wb-data-source'><summary>Откуда берутся цифры и что они означают</summary><div><h4>Источник — " + (financeMode ? "финансовые отчёты" : "статистика") + " Wildberries, кабинет ИП</h4><p>" + (financeMode ? "«Продано» и «Возвраты» — операции продажи и возврата из недельных отчётов. Сумма — реализованная стоимость товаров по отчёту WB. Группировка по дате учёта операции WB; она может отличаться от даты заказа и покупки. Служебные операции, компенсации и корректировки не добавляются к обычным продажам." : "«Продано» — количество выкупов. Сумма продаж складывается из цен продавца после скидок.") + " «Продажи после возвратов» — сумма продаж минус сумма возвратов. Комиссии, логистика, себестоимость, налоги и другие расходы пока не вычтены.</p><p>«Заказано» включает отменённые заказы. Заказы группируются по дате заказа. Дата продаж и возвратов зависит от выбранного источника: дата учёта в отчёте WB или дата операции в текущей статистике. Продажа может относиться к заказу из более раннего месяца.</p><p>Годовой итог включает только полученные операции. Нет данных за месяц — нет подтверждённого итога за весь год. Прибыль будет рассчитана отдельно после подключения расходов.</p><p>" + esc(wbSourceNote("Продажи и возвраты", ip.sales, period)) + "</p><p>" + esc(wbSourceNote("Заказы", ip.orders, period)) + "</p></div></details></div>";
    return html;
  }
  function bindWBAnnual() {
    function change(key, value, detail) {
      var scroll = window.scrollY, query = new URLSearchParams(location.search);
      query.set(key, value);
      if (key === "wbYear") query.delete("wbMonth");
      history.replaceState(null, "", location.pathname + "?" + query.toString() + location.hash);
      render();
      if (detail) { var panel = document.getElementById("wb-month-detail"); panel.focus({preventScroll: true}); panel.scrollIntoView({behavior: "instant", block: "start"}); }
      else window.scrollTo({top: scroll, left: 0, behavior: "instant"});
    }
    var year = document.getElementById("wb-year");
    if (!year) return;
    year.addEventListener("change", function () { change("wbYear", year.value); });
    document.querySelectorAll("[data-wb-month]").forEach(function (button) { button.addEventListener("click", function () { change("wbMonth", button.dataset.wbMonth, true); }); });
    document.querySelectorAll("[data-wb-metric]").forEach(function (button) { button.addEventListener("click", function () { change("wbMetric", button.dataset.wbMetric); }); });
    document.querySelectorAll("[data-wb-units]").forEach(function (button) { button.addEventListener("click", function () { change("wbUnits", button.dataset.wbUnits); }); });
    document.querySelectorAll("[data-wb-source]").forEach(function (button) { button.addEventListener("click", function () { change("wbSource", button.dataset.wbSource); }); });
    var source = document.querySelector(".wb-coverage a");
    source.addEventListener("click", function (event) { event.preventDefault(); var fold = document.getElementById("wb-data-source"); fold.open = true; fold.scrollIntoView({behavior: "instant"}); });
  }

  function renderWBContent(section, store, state) {
    if (section === "summary") return renderWBAnnual(store);
    var ip = wbStore(), sales = wbSelected(ip.sales, state), orders = wbSelected(ip.orders, state);
    var sold = wbStats(sales, "sale"), returned = wbStats(sales, "return"), ordered = wbStats(orders, "order"), canceled = wbStats(orders, "cancel");
    var html = "<section class='market-note'><h3>Оперативные данные · ИП</h3><p>" + (store === "all" ? "В этом обзоре только ИП. Кабинет ООО ещё не подключён. " : "")
      + "Суммы предварительные: цена продавца после скидки до удержаний WB. Это не финансовая выручка и не чистая прибыль. Данные текущего дня ещё обновляются.</p>"
      + "<p>" + esc(wbSourceNote("Продажи и возвраты", ip.sales, state)) + "</p><p>" + esc(wbSourceNote("Заказы", ip.orders, state)) + "</p></section>";
    if (section === "summary") {
      html += "<div class='market-empty-metrics'>"
        + wbCard("Продано, шт.", sold ? qty(sold.qty) : null, "Выкупы из оперативной статистики")
        + wbCard("Возвраты после выкупа, шт.", returned ? qty(returned.qty) : null, "Возвраты по дате операции")
        + wbCard("Заказы без отмен, шт.", ordered ? qty(ordered.qty) : null, "Статус на момент выгрузки")
        + wbCard("Отменённые заказы, шт.", canceled ? qty(canceled.qty) : null, "Не вычитаются из продаж повторно") + "</div>";
      html += "<div class='market-empty-metrics'>" + wbCard("Продажи, предварительно", wbAmount(sold), "Без комиссий и логистики")
        + wbCard("Возвраты, предварительно", wbAmount(returned), "По цене продавца")
        + wbCard("Продажи минус возвраты", wbNet(sales) == null ? null : money(wbNet(sales)), "Только полученные операции")
        + wbCard("Чистая прибыль", null, "Нужны финансовые отчёты и затраты") + "</div>";
      if (sales && sales.length) {
        var days = Array.from(new Set(sales.map(function (r) { return r.date; }))).sort().reverse();
        html += "<h3>Продажи и возвраты по дням</h3>" + wbTable(["Дата", "Продано, шт.", "Возвраты, шт.", "Продажи, предварительно", "Возвраты, предварительно"], days.map(function (day) {
          var rows = sales.filter(function (r) { return r.date === day; }), s = wbStats(rows, "sale"), r = wbStats(rows, "return");
          return [dayText(day), qty(s.qty), qty(r.qty), wbAmount(s), wbAmount(r)];
        }));
      } else html += "<p>" + (sales ? "В полученной выгрузке за эти даты операций продаж и возвратов нет." : "Продажи за выбранные даты не загружены.") + "</p>";
    } else if (section === "unit") {
      html += "<h3>Товары: продажи и возвраты</h3><p>Цены ниже — средние по полученным операциям. Себестоимость и прибыль по товарам ещё не рассчитаны.</p>";
      var products = {};
      (sales || []).forEach(function (r) { var key = JSON.stringify([r.nmId, r.article, r.brand]); (products[key] || (products[key] = [])).push(r); });
      html += wbTable(["Артикул", "nmID", "Бренд", "Продано, шт.", "Возвраты, шт.", "Продажи, предварительно", "Средняя цена продажи"], Object.keys(products).sort().map(function (key) {
        var rows = products[key], s = wbStats(rows, "sale"), r = wbStats(rows, "return");
        return [rows[0].article || "Не указан", rows[0].nmId, rows[0].brand || "Не указан", qty(s.qty), qty(r.qty), wbAmount(s), s.qty && !s.missing ? money(Math.round(s.amount / s.qty)) : "Нет данных"];
      }));
      if (!sales || !sales.length) html += "<p>Нет полученных операций за выбранные даты.</p>";
    } else if (section === "profit") {
      html += "<h3>Для прибыли нужен учёт расходов</h3><p>" + (WB_FINANCE_SNAPSHOT ? "История продаж и возвратов по финансовым отчётам уже подключена в сводке. " : "Заказы, выкупы и возвраты уже отображаются в сводке. ") + "Комиссии, логистика, удержания, себестоимость и налоги пока не включены в расчёт Wildberries. Отсутствующие расходы не заменяются нулями.</p><a class='button secondary' href='#expenses'>Общие расходы ИП / ООО</a>";
    } else if (section === "payouts") {
      var b = ip.balance;
      if (b && b.state === "ready") html += "<h3>Текущий баланс WB</h3><p>Снимок от " + esc(b.fetchedAt.replace("T", " ").slice(0, 19)) + " МСК. Не зависит от выбранного периода и не подтверждает поступление денег в банк.</p><div class='market-empty-metrics'>"
        + wbCard("Текущий баланс", money(b.currentKop), "По данным WB") + wbCard("Доступно к выводу", money(b.availableKop), "Это не фактическая выплата") + "</div>";
      else html += "<p>Текущий баланс не получен." + (b && b.lastError ? " " + esc(b.lastError) : "") + "</p>";
      if (b && b.state === "ready" && b.lastError) html += "<p>Последнее обновление баланса не удалось: " + esc(b.lastError) + "</p>";
      html += wbPayoutSection(state);
    } else html += "<h3>Остатки ещё не загружены</h3><p>Этот этап подключает оперативные заказы, продажи, возвраты и доступный баланс. Остатки, поставки и обращения покупателей подключим отдельно.</p>";
    if (sales && sales.some(function (r) { return r.missingAmountQty || r.zeroAmountQty; })) html += "<p>В части операций WB ещё не указал цену или вернул ноль. Денежные суммы требуют уточнения; количество операций сохранено.</p>";
    return html;
  }

  // Marketplace navigation reuses the existing L'Etoile screens and expense book.
  // No marketplace credentials or fabricated data belong in this public application.
  function marketPeriodForm(state) {
    return "<form class='market-period' id='period-filter'><div class='period-caption'>Период обзора</div>"
      + "<label>С даты<input type='date' name='from' required value='" + esc(state.from) + "'></label>"
      + "<label>По дату<input type='date' name='to' required value='" + esc(state.to) + "'></label>"
      + "<button type='submit'>Применить</button></form>";
  }

  function marketHeading(eyebrow, title, description) {
    return "<div class='market-heading'><p class='market-eyebrow'>" + esc(eyebrow) + "</p><h2>" + esc(title)
      + "</h2><p>" + esc(description) + "</p></div>";
  }

  function letuReportNotice(state) {
    var loaded = function (value) { return value === "month" || value === "partial"; };
    var missing = DATA.months.filter(function (row) {
      return row.start <= TODAY && row.start <= state.to && row.end >= state.from
        && !loaded(row.movementState) && !loaded(row.financeState);
    });
    if (!missing.length) return "";
    var covered = missing.filter(function (row) {
      return DATA.months.some(function (other) {
        return other.month !== row.month && loaded(other.movementState)
          && other.analyticsStart && other.analyticsEnd
          && other.analyticsStart <= row.end && other.analyticsEnd >= row.start;
      });
    });
    var open = missing.filter(function (row) { return covered.indexOf(row) < 0; });
    var html = "";
    if (open.length) {
      html += "<section class='market-note' aria-label='Актуальность отчётов Л’Этуаль'><h3>Л’Этуаль: отчёты ещё не загружены</h3>"
        + "<p>" + esc(open.map(function (row) { return monthTitle(row.month); }).join(", "))
        + ". Последняя загруженная выгрузка Л’Этуаль — " + esc(dayText(DATA.asOf))
        + ". За эти месяцы суммы продаж, начислений и прибыли пока не подтверждены. Прочерк означает отсутствие данных.</p></section>";
    }
    if (covered.length) {
      html += "<section class='market-note' aria-label='Даты внутри соседнего файла Л’Этуаль'><h3>Отдельного файла за этот месяц нет</h3>"
        + "<p>" + esc(covered.map(function (row) { return monthTitle(row.month); }).join(", "))
        + " своим файлом не закрыт. Заказы и доставки этих дат уже стоят в предварительной аналитике соседнего месяца и второй раз не прибавляются. Отчёта реализации за "
        + esc(covered.map(function (row) { return monthTitle(row.month).toLowerCase(); }).join(", "))
        + " нет.</p></section>";
    }
    return html;
  }

  function renderOverview(state) {
    var selected = screenMonths(state.from, state.to).filter(function (row) { return row.useFinance; });
    var profitRows = ((DATA.profit && DATA.profit.months) || []).filter(function (row) {
      return selected.some(function (month) { return month.month === row.month; }) && row.view && row.view.revenueKop != null;
    });
    var revenue = viewSum(profitRows, "revenueKop");
    var financeWindow = windowPhrase(selected, "useFinance", "financeStart", "financeEnd");
    var partial = selected.some(function (row) { return row.financeState === "partial"; });
    function tile(id, name, monogram, connected, storeText) {
      if (id === "ozon" && window.OzonDashboard) return window.OzonDashboard.tile(state);
      var loadedWB = id === "wb" && wbStore();
      var wbRows = loadedWB ? wbSelected(loadedWB.sales, state) : null;
      var tileAmount = loadedWB ? wbNet(wbRows) : revenue;
      connected = connected || !!loadedWB;
      var href = id === "letu" ? "#letu" : "#" + id + "/all/summary";
      return "<a class='market-tile market-" + id + "' href='" + href + "' aria-label='Открыть " + esc(name) + "'>"
        + "<div class='market-tile-top'><span class='market-symbol' aria-hidden='true'>" + esc(monogram) + "</span>"
        + "<span class='market-status " + (connected ? "connected" : "pending") + "'>" + (loadedWB ? "ИП: данные загружены" : connected ? "Данные загружены" : "Не подключено") + "</span></div>"
        + "<h3>" + esc(name) + "</h3><p class='market-store-caption'>" + esc(storeText) + "</p>"
        + "<div class='market-sales'><span>Продажи после возвратов</span><strong>" + (connected && tileAmount != null ? esc(money(tileAmount)) : "—") + "</strong>"
        + "<small>" + (loadedWB ? "Оперативная статистика ИП · предварительно" : connected ? (revenue != null ? "По финансовым отчётам · " + esc(financeWindow) + (partial ? " · неполный период" : "") : "Нет отчётов внутри выбранных дат") : "Появятся после загрузки данных") + "</small></div>"
        + "<dl class='market-tile-details'><div><dt>Чистая прибыль</dt><dd>" + (connected ? "Уточняется" : "—") + "</dd></div>"
        + "<div><dt>Маржинальность</dt><dd>" + (connected ? "Уточняется" : "—") + "</dd></div></dl>"
        + "<p class='market-data-note'>" + (loadedWB ? "Загружен ИП. ООО ещё не подключено. Финансовый результат пока не рассчитан." : connected ? "Предварительный расчёт — в разделе «Прибыль». Часть затрат требует уточнения." : "Два отдельных кабинета: ИП и ООО. Можно смотреть вместе или по отдельности.") + "</p>"
        + "<span class='market-open'>Открыть площадку <span aria-hidden='true'>↗</span></span></a>";
    }
    return marketHeading("MAAT DISTRIBUTION / ОБЗОР", "Бизнес на одном экране", "Выберите площадку, чтобы перейти к продажам, прибыли и магазинам.")
      + marketPeriodForm(state)
      + letuReportNotice(state)
      + "<div class='market-overview-meta'><span><i class='live-dot'></i> " + (1 + (wbStore() ? 1 : 0) + (window.OzonDashboard && window.OzonDashboard.ready() ? 1 : 0)) + " из 3 площадок с данными</span><span>ИП и ООО — раздельный учёт</span></div>"
      + "<section class='market-tiles' aria-label='Маркетплейсы'>" + tile("letu", "Л’Этуаль", "Л’", true, "ИП · Барская Регина Александровна")
      + tile("wb", "Wildberries", "WB", false, "2 магазина · ИП и ООО") + tile("ozon", "Ozon", "O", false, "2 магазина · ИП и ООО") + "</section>"
      + (window.PurchaseBook ? window.PurchaseBook.homeCard() : "")
      + "<section class='market-overview-bottom'><div class='market-note'><span class='market-eyebrow'>ПОЛНОТА ОБЗОРА</span><h3>Л’Этуаль и подключение площадок</h3>"
      + "<p>" + (wbStore() ? "Данные Wildberries ИП доступны отдельно. В сводке ИП указаны подключённые источники. Подключение Ozon ООО «КЛМ» показано в отдельной карточке." : "Данные Wildberries и Ozon ещё не загружены.") + " Общий итог бизнеса появится после проверки сопоставимости данных. Отсутствующие данные не считаются нулевыми продажами.</p></div>"
      + "<a class='market-expense-link' href='#expenses'><span class='market-eyebrow'>ОБЩИЙ УЧЁТ</span><h3>Расходы ИП / ООО <span aria-hidden='true'>↗</span></h3>"
      + "<p>Закупки, упаковка, зарплата, документы и другие расходы бизнеса — в одном разделе.</p><span class='market-open'>Открыть расходы</span></a></section>";
  }

  function renderMarketplace(channel, store, section, state) {
    if (channel === "wb" && store === "ooo" && section === "payouts" && window.BankLedger) return window.BankLedger.renderWB(state);
    if (channel === "ozon" && window.OzonDashboard) return window.OzonDashboard.render(section, state, store);
    var name = channel === "wb" ? "Wildberries" : "Ozon";
    var storeName = store === "all" ? "Все магазины" : (store === "ip" ? "ИП" : "ООО");
    var sections = [
      ["summary", "Сводка", "Продажи, возвраты и результат", "Здесь будут продажи, возвраты, прибыль и динамика за выбранный период."],
      ["unit", "Товары и юнит-экономика", "Прибыль по каждому товару", "Здесь будут артикулы, цены продажи, себестоимость, расходы и прибыль на единицу товара."],
      ["profit", "Прибыль и расходы", "Из чего складывается прибыль", "Здесь будут выручка после возвратов, комиссии, логистика, себестоимость, налоги и распределённые расходы бизнеса."],
      ["payouts", "Выплаты", "От начисления до поступления", "Здесь будут начисления, удержания и подтверждённые выплаты. Поступления денег учитываются отдельно от продаж и прибыли."],
      ["stock", "Остатки", "Товары на складах", "Здесь будут остатки по артикулам и складам с датой последней загрузки."]
    ];
    var active = sections.filter(function (item) { return item[0] === section; })[0] || sections[0];
    var hasWB = channel === "wb" && store !== "ooo" && !!wbStore();
    var annualWB = hasWB && active[0] === "summary";
    var base = "#" + channel + "/";
    var stores = [["all", "Все магазины"], ["ip", "ИП"], ["ooo", "ООО"]].map(function (item) {
      return "<a href='" + base + item[0] + "/" + active[0] + "'" + (store === item[0] ? " class='selected' aria-current='page'" : "") + ">" + item[1] + "</a>";
    }).join("");
    var tabs = sections.map(function (item) {
      return "<a href='" + base + store + "/" + item[0] + "'" + (active[0] === item[0] ? " class='selected' aria-current='page'" : "") + ">" + item[1] + "</a>";
    }).join("");
    var metrics = ["Продажи после возвратов", "Чистая прибыль", "Маржинальность", "Фактические выплаты"].map(function (label) {
      return "<div class='market-empty-metric'><span>" + label + "</span><strong>—</strong><small>Нет данных</small></div>";
    }).join("");
    var comparison = store === "all" && active[0] === "summary" ? "<section class='market-store-comparison'><h3>Магазины " + name + "</h3><div class='market-store-grid'>"
      + [["ip", "ИП", "Отдельный кабинет индивидуального предпринимателя"], ["ooo", "ООО", "Отдельный кабинет юридического лица"]].map(function (item) {
        return "<a class='market-store-card' href='" + base + item[0] + "/summary'><div><h4>" + item[1] + "</h4><span class='market-status " + (channel === "wb" && item[0] === "ip" && wbStore() ? "connected" : "pending") + "'>" + (channel === "wb" && item[0] === "ip" && wbStore() ? "Оперативные данные" : "Не подключено") + "</span></div><p>" + item[2] + "</p><span class='market-open'>Открыть магазин ↗</span></a>";
      }).join("") + "</div></section>" : "";
    return marketHeading("ПЛОЩАДКИ / " + name.toUpperCase(), name, annualWB ? "Магазин ИП · продажи и результат по месяцам" : "Два магазина. Общий обзор и отдельный результат каждого юридического лица.")
      + "<div class='market-store-bar'><nav class='store-switch' aria-label='Магазины " + name + "'>" + stores + "</nav><span class='market-status " + (hasWB ? "connected" : "pending") + "'>" + (hasWB ? "ИП: " + (WB_FINANCE_SNAPSHOT ? "отчёты и статистика" : "оперативные данные") : "Данные ещё не подключены") + "</span></div>"
      + (annualWB ? "" : marketPeriodForm(state))
      + "<nav class='market-sections' aria-label='Разделы " + name + "'>" + tabs + "</nav>"
      + (annualWB ? "" : "<div class='market-section-title'><h3>" + esc(active[1]) + "</h3><span>" + esc(storeName) + " · " + esc(dayText(state.from)) + "–" + esc(dayText(state.to)) + "</span></div>")
      + (active[0] === "summary" && !hasWB ? "<div class='market-empty-metrics'>" + metrics + "</div>" : "")
      + (annualWB ? "" : comparison)
      + (hasWB ? renderWBContent(active[0], store, state) : "<section class='market-empty-state'><span class='market-empty-icon' aria-hidden='true'>" + (channel === "wb" ? "WB" : "O") + "</span><div><span class='market-eyebrow'>" + esc(name) + " · " + esc(storeName) + "</span><h3>" + esc(active[2]) + "</h3><p>" + esc(active[3]) + "</p>"
      + "<p class='market-empty-caption'>Данные " + (store === "all" ? "кабинетов ИП и ООО" : "кабинета " + storeName) + " ещё не загружены. Показатели появятся после подключения API и проверки выгрузки.</p>"
      + (active[0] === "profit" ? "<a class='button secondary' href='#expenses'>Открыть общие расходы ИП / ООО</a>" : "") + "</div></section>");
  }

  function updateMarketNavigation(hash, channel) {
    var expensePage = hash === "expenses" || hash.indexOf("expenses/") === 0;
    var directPage = hash === "direct-orders";
    var leadsPage = hash === "leads";
    var bankPage = hash === "bank" || hash.indexOf("bank/") === 0;
    var purchasePage = hash === "purchases" || hash.indexOf("purchases/") === 0 || directPage;
    var sitePage = hash === "site" || hash.indexOf("site/") === 0;
    var overview = !hash || hash === "overview";
    var isLetu = !overview && !channel && !expensePage && !purchasePage && !bankPage && !sitePage && !leadsPage;
    document.querySelector("nav.menu").hidden = !isLetu;
    document.getElementById("freshness").hidden = !isLetu;
    document.getElementById("page-context").textContent = overview ? "Все площадки · единый обзор бизнеса"
      : bankPage ? "Банк ООО «КЛМ» · сверка выписки и расходов"
      : leadsPage ? "Демонстрационные оптовые заявки · это не реальные клиенты"
      : directPage ? "Прямые заказы сторонних клиентов · лично или через переписку"
      : purchasePage ? "Закупки, поставки и собственные склады · ИП и ООО"
      : expensePage ? "Общие расходы бизнеса · раздельный учёт ИП и ООО"
      : sitePage ? "Сайт maat-impera.ru · посещения и цели"
      : channel ? (channel === "wb" ? "Wildberries" : "Ozon") + " · кабинеты ИП и ООО"
      : "Л’Этуаль · ИП Барская Регина Александровна";
    var current = overview ? "#overview" : hash === "unit" ? "#unit" : sitePage ? "#site" : leadsPage ? "#leads" : bankPage ? "#bank/ooo" : purchasePage ? "#purchases" : expensePage ? "#expenses" : channel ? "#" + channel + "/all/summary" : "#letu";
    document.querySelectorAll(".market-nav a").forEach(function (link) {
      var on = link.getAttribute("href") === current;
      link.classList.toggle("on", on);
      if (on) link.setAttribute("aria-current", "page"); else link.removeAttribute("aria-current");
    });
    var footer = document.querySelector(".foot");
    if (!footer.dataset.originalText) footer.dataset.originalText = footer.textContent;
    footer.textContent = leadsPage
      ? "Демонстрационные данные. Это не реальные клиенты. Рабочий список открывается после входа на сайте."
      : directPage
      ? "Журнал прямых заказов. Общий файл открывается на любом устройстве. Правки этой страницы сохраняются в браузере и остаются после обновления."
      : purchasePage ? "Личный журнал закупок и складских движений. Записи сохраняются в текущем браузере. Сохраните резервную копию для переноса на другое устройство."
      : sitePage ? "Сводка посещений сайта. Имена, телефоны и почта сюда не попадают. Заявки из мессенджера с визитами не складываются."
      : footer.dataset.originalText;
    document.title = "MAAT Distribution — " + (overview ? "обзор бизнеса" : bankPage ? "банк ООО КЛМ" : leadsPage ? "входящие оптовые заявки" : directPage ? "прямые заказы клиентов" : purchasePage ? "закупки и склад" : expensePage ? "расходы ИП / ООО" : sitePage ? "сайт" : channel ? (channel === "wb" ? "Wildberries" : "Ozon") : "Л’Этуаль");
  }

  function render() {
    if (DATA && window.LetuFinance) window.LetuFinance.apply(DATA, loadExpenses());
    const visible = document.getElementById("fresh-visible");
    const more = document.getElementById("fresh-more");
    const screen = document.getElementById("screen");
    if (!DATA || !DATA.months) {
      if (visible) visible.textContent = "Выгрузка не найдена";
      if (more) more.textContent = "Страница без цифр не показывается.";
      screen.innerHTML = "";
      return;
    }
    if (visible) visible.textContent = "Данные на " + DATA.asOfLabel + " · период 01.01.2026–" + dayText(DATA.asOf);
    if (more) more.textContent = (DATA.freshness || "").replace(/[^.]*ещё не наступили\.\s*/g, "");
    const state = params();
    const hash = location.hash.replace(/^#/, "");
    const route = hash.split("/");
    const channel = route[0] === "wb" || route[0] === "ozon" ? route[0] : null;
    updateMarketNavigation(hash, channel);
    if (!hash || hash === "overview") screen.innerHTML = renderOverview(state);
    else if (hash === "leads" && window.WholesaleLeads) {
      screen.dataset.purchaseView = "";
      if (!screen.querySelector("#wl-root")) {
        window.WholesaleLeads.mount(screen, {demo: true});
        window.scrollTo({top: 0, left: 0, behavior: "instant"});
      }
    }
    else if (hash === "direct-orders" && window.DirectOrders) {
      screen.dataset.purchaseView = "";
      if (!screen.querySelector("#do-root")) {
        window.DirectOrders.mount(screen);
        window.scrollTo({top: 0, left: 0, behavior: "instant"});
      }
    }
    else if (route[0] === "purchases" && window.PurchaseBook) {
      var purchaseView = route[1] || "orders";
      if (!screen.querySelector("#pb-root") || screen.dataset.purchaseView !== purchaseView) {
        window.PurchaseBook.mount(screen, purchaseView);
        screen.dataset.purchaseView = purchaseView;
        window.scrollTo({top: 0, left: 0, behavior: "instant"});
      }
    }
    else if (route[0] === "bank" && window.BankLedger) screen.innerHTML = window.BankLedger.render(state);
    else if (channel) screen.innerHTML = renderMarketplace(channel, ["all", "ip", "ooo"].indexOf(route[1]) >= 0 ? route[1] : "all", route[2] || "summary", state);
    else if (hash.indexOf("m/") === 0) screen.innerHTML = renderMonth(hash.slice(2), state);
    else if (hash === "unit") screen.innerHTML = renderUnitPage(state);
    else if (hash === "profit" || hash.indexOf("profit/") === 0) screen.innerHTML = renderProfitPage();
    else if (hash === "expenses" || hash.indexOf("expenses/") === 0) screen.innerHTML = renderExpenses();
    else if (hash === "site" || hash.indexOf("site/") === 0) {
      screen.innerHTML = window.SiteAnalytics ? window.SiteAnalytics.render() : "<section class='panel'><h2>Сайт</h2><p>Сводка не загрузилась.</p></section>";
      window.scrollTo({ top: 0, left: 0, behavior: "instant" });
    }
    else screen.innerHTML = renderHome(state);
    markNav(hash);
    if (channel === "wb") bindWBAnnual();
    if (!hash || hash === "overview" || hash === "letu" || channel) window.scrollTo({ top: 0, left: 0, behavior: "instant" });
    if (hash === "unit") {
      bindUnitPage();
      window.scrollTo({ top: 0, left: 0, behavior: "instant" });
    }
    if (hash === "expenses" || hash.indexOf("expenses/") === 0) {
      bindExpenses();
      window.scrollTo({ top: 0, left: 0, behavior: "instant" });
    }
    if (hash === "profit" || hash.indexOf("profit/") === 0) {
      bindProfitPage();
      if (profitHold) {
        var hold = document.getElementById(profitHold);
        if (hold) hold.scrollIntoView();
        profitHold = null;
      } else {
        window.scrollTo({ top: 0, left: 0, behavior: "instant" });
      }
    }
    const form = document.getElementById("period-filter");
    if (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();
        if (form.elements.from && form.elements.to && form.elements.from.value > form.elements.to.value) {
          form.elements.to.setCustomValidity("Дата окончания должна быть не раньше даты начала.");
          form.elements.to.reportValidity();
          form.elements.to.addEventListener("input", function () { this.setCustomValidity(""); }, { once: true });
          return;
        }
        const next = new URLSearchParams(new FormData(form));
        history.pushState(null, "", location.pathname + "?" + next.toString() + location.hash);
        render();
      });
    }
  }

  function markNav(hash) {
    let current = "#letu";
    if (hash === "unit") current = "#unit";
    else if (hash === "year" || hash.indexOf("m/") === 0) current = "#year";
    else if (hash === "profit" || hash.indexOf("profit/") === 0) current = "#profit";
    else if (hash === "expenses" || hash.indexOf("expenses/") === 0) current = "#expenses";
    else if (hash === "stock") current = "#stock";
    document.querySelectorAll("nav.menu a").forEach(function (link) {
      link.classList.toggle("on", link.getAttribute("href") === current);
    });
  }

  window.MaatDashboardRerender = render;
  window.addEventListener("bankdataready", render);
  window.addEventListener("ozondataready", render);
  window.addEventListener("sitedataready", render);
  window.addEventListener("hashchange", render);
  window.addEventListener("popstate", render);
  render();
  // Read GitHub's data file directly: commits made by Actions do not trigger branch-based Pages builds.
  var wbDataURL = location.hostname === "aelitaclinic-dev.github.io"
    ? "https://raw.githubusercontent.com/aelitaclinic-dev/letu-dashboard/main/wb-data.json" : "wb-data.json";
  var wbFinanceURL = location.hostname === "aelitaclinic-dev.github.io"
    ? "https://raw.githubusercontent.com/aelitaclinic-dev/letu-dashboard/main/wb-finance.json" : "wb-finance.json";
  fetch(wbFinanceURL, {cache: "no-store"}).then(function (response) {
    return response.ok ? response.json() : null;
  }).then(function (data) {
    var source = data && data.sales;
    if (!data || data.schemaVersion !== 1 || !source || source.state !== "ready"
      || source.basis !== "retailAmount" || source.dateBasis !== "rrDate" || source.period !== "weekly"
      || !Array.isArray(source.coverage) || !source.coverage.length || !Array.isArray(source.rows)
      || typeof source.fetchedAt !== "string" || typeof data.generatedAt !== "string"
      || !source.coverage.every(function (r) { return Array.isArray(r) && r.length === 2 && /^\d{4}-\d{2}-\d{2}$/.test(r[0]) && /^\d{4}-\d{2}-\d{2}$/.test(r[1]) && r[0] <= r[1]; })
      || !source.rows.every(function (r) { return /^\d{4}-\d{2}-\d{2}$/.test(r.date) && ["sale", "return"].indexOf(r.event) >= 0
        && [r.qty, r.knownAmountKop, r.missingAmountQty, r.zeroAmountQty].every(function (v) { return Number.isSafeInteger(v) && v >= 0; }); })) return;
    var reverse = data.reverseLogistics;
    if (reverse && (reverse.state !== "ready" || !Array.isArray(reverse.coverage) || !Array.isArray(reverse.rows)
      || !reverse.rows.every(function (r) { return /^\d{4}-\d{2}-\d{2}$/.test(r.date) && typeof r.type === "string"
        && Number.isSafeInteger(r.reverseQty) && r.reverseQty >= 0 && Number.isSafeInteger(r.forwardQty) && r.forwardQty >= 0; }))) return;
    if (data.payouts && !wbPayoutReady(data.payouts)) delete data.payouts;
    if (data.charges && !wbChargeReady(data.charges)) delete data.charges;
    WB_FINANCE_SNAPSHOT = data;
    if (wbStore()) render();
  }).catch(function () { /* Preserve operational view when finance is unavailable. */ });
  var wbReturnsURL = location.hostname === "aelitaclinic-dev.github.io"
    ? "https://raw.githubusercontent.com/aelitaclinic-dev/letu-dashboard/main/wb-returns.json" : "wb-returns.json";
  fetch(wbReturnsURL, {cache: "no-store"}).then(function (response) {
    return response.ok ? response.json() : null;
  }).then(function (data) {
    if (!data || data.schemaVersion !== 1 || data.state !== "ready" || data.dateBasis !== "returnOrderDt"
      || !/^\d{4}-\d{2}-\d{2}$/.test(data.fromDate) || !/^\d{4}-\d{2}-\d{2}$/.test(data.toDate)
      || !Array.isArray(data.rows) || !data.rows.every(function (r) { return /^\d{4}-\d{2}-\d{2}$/.test(r.date)
        && typeof r.status === "string" && typeof r.type === "string" && Number.isSafeInteger(r.qty) && r.qty >= 0; })) return;
    WB_RETURNS_SNAPSHOT = data;
    if (wbStore()) render();
  }).catch(function () { /* Missing report is shown as unavailable, never as zero. */ });
  fetch(wbDataURL, {cache: "no-store"}).then(function (response) {
    if (!response.ok) return null;
    return response.json();
  }).then(function (data) {
    if (!data || data.schemaVersion !== 1 || !data.stores) return;
    var ip = data.stores.ip;
    if (!ip || ![ip.orders, ip.sales].every(function (source) {
      return !source || source.state !== "ready" || (Array.isArray(source.rows) && Array.isArray(source.coverage)
        && source.rows.every(function (r) { return typeof r.date === "string" && Number.isSafeInteger(r.qty)
          && Number.isSafeInteger(r.knownAmountKop) && Number.isSafeInteger(r.missingAmountQty) && Number.isSafeInteger(r.zeroAmountQty); }));
    })) return;
    WB_SNAPSHOT = data;
    render();
  }).catch(function () { /* No snapshot yet: the existing empty states remain visible. */ });
  window.UnitCost = {
    knownAmount: knownAmount,
    accountedUnitCost: accountedUnitCost,
    find: function (article) {
      var key = String(article || "").trim().toLocaleLowerCase("ru");
      if (!key) return null;
      var matches = unitCatalog().filter(function (row) {
        return String(row.article || "").trim().toLocaleLowerCase("ru") === key;
      });
      if (!matches.length) return null;
      if (matches.length > 1) return {ambiguous: true};
      return matches[0];
    }
  };
})();

