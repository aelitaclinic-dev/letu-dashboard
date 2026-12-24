(function () {
  var root = document.createElement('div');
  root.id = 'sinko-dea';
  root.innerHTML = ''
    + '<button type="button" class="sinko-dea__launcher" aria-label="Открыть чат" aria-expanded="false" aria-controls="sinko-dea-panel">'
    + '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M5 5.5A2.5 2.5 0 0 1 7.5 3h9A2.5 2.5 0 0 1 19 5.5v8A2.5 2.5 0 0 1 16.5 16H9l-3.6 3.2c-.5.4-1.4.1-1.4-.6V5.5Z"/></svg>'
    + '</button>'
    + '<aside class="sinko-dea__invite" hidden>'
    + '  <button type="button" class="sinko-dea__invite-close" aria-label="Закрыть приглашение">×</button>'
    + '  <p class="sinko-dea__invite-text">Здравствуйте! Чем могу вам помочь?</p>'
    + '  <p class="sinko-dea__invite-sign">Дея · консультант SINKO STYLING</p>'
    + '</aside>'
    + '<section class="sinko-dea__panel" id="sinko-dea-panel" role="dialog" aria-label="Чат Дея" hidden>'
    + '  <header class="sinko-dea__head"><div><h2 class="sinko-dea__title">Дея</h2><p class="sinko-dea__subtitle">Консультант по продукции и продажам</p></div>'
    + '  <div class="sinko-dea__tools"><button type="button" class="sinko-dea__fold" aria-label="Свернуть чат">–</button>'
    + '  <button type="button" class="sinko-dea__close" aria-label="Закрыть чат">×</button></div></header>'
    + '  <div class="sinko-dea__body">'
    + '  <div class="sinko-dea__log"></div>'
    + '  <div class="sinko-dea__suggests"></div>'
    + '  <form class="sinko-dea__fields" hidden></form>'
    + '  </div>'
    + '  <form class="sinko-dea__form">'
    + '    <button type="button" class="sinko-dea__mic" aria-label="Голосовой вопрос" aria-pressed="false">'
    + '      <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 14a3 3 0 0 0 3-3V6a3 3 0 1 0-6 0v5a3 3 0 0 0 3 3Zm5-3a5 5 0 0 1-10 0H5a7 7 0 0 0 6 6.9V20H9v2h6v-2h-2v-2.1A7 7 0 0 0 19 11h-2Z"/></svg>'
    + '    </button>'
    + '    <input class="sinko-dea__input" type="text" name="text" maxlength="1000" autocomplete="off" inputmode="text" placeholder="Напишите сообщение" aria-label="Сообщение">'
    + '    <button class="sinko-dea__send" type="submit">Отправить</button>'
    + '  </form>'
    + '  <div class="sinko-dea__listen" hidden><span class="sinko-dea__listen-label">Слушаю…</span>'
    + '    <button type="button" class="sinko-dea__done">Готово</button>'
    + '    <button type="button" class="sinko-dea__cancel">Отмена</button>'
    + '  </div>'
    + '</section>';
  document.body.appendChild(root);
  var inviteSign = root.querySelector('.sinko-dea__invite-sign');
  if (inviteSign && window.sinkoDea && window.sinkoDea.invite) {
    inviteSign.textContent = window.sinkoDea.invite;
  }

  var launcher = root.querySelector('.sinko-dea__launcher');
  var invite = root.querySelector('.sinko-dea__invite');
  var panel = root.querySelector('.sinko-dea__panel');
  var body = root.querySelector('.sinko-dea__body');
  var log = root.querySelector('.sinko-dea__log');
  var suggests = root.querySelector('.sinko-dea__suggests');
  var form = root.querySelector('.sinko-dea__form');
  var fields = root.querySelector('.sinko-dea__fields');
  var input = root.querySelector('.sinko-dea__input');
  var mic = root.querySelector('.sinko-dea__mic');
  var listenBar = root.querySelector('.sinko-dea__listen');
  var doneButton = root.querySelector('.sinko-dea__done');
  var cancelButton = root.querySelector('.sinko-dea__cancel');
  var close = root.querySelector('.sinko-dea__close');
  var fold = root.querySelector('.sinko-dea__fold');
  var inviteClose = root.querySelector('.sinko-dea__invite-close');
  var sessionKey = 'sinko-dea-session';
  var logKey = 'sinko-dea-log';
  var draftKey = 'sinko-dea-draft';
  var openKey = 'sinko-dea-open';
  var inviteKey = 'sinko-dea-invite-off';
  var endpoint = window.sinkoDea && window.sinkoDea.endpoint ? window.sinkoDea.endpoint : '';
  var speechEndpoint = window.sinkoDea && window.sinkoDea.speech ? window.sinkoDea.speech : '';
  var speakEndpoint = window.sinkoDea && window.sinkoDea.speak ? window.sinkoDea.speak : '';
  var events = [];
  var pending = '';
  var inflight = false;
  var queuedSends = [];
  var inviteTimer = 0;
  var recorder = null;
  var player = null;
  var playToken = 0;

  function readStore(key) {
    try {
      return sessionStorage.getItem(key) || '';
    } catch (error) {
      return '';
    }
  }

  function writeStore(key, value) {
    try {
      sessionStorage.setItem(key, value);
    } catch (error) {
      /* storage can be unavailable */
    }
  }

  function scrollChat(anchor) {
    var scroller = body || log;
    if (anchor && anchor.scrollIntoView) {
      anchor.scrollIntoView({ block: 'nearest', inline: 'nearest' });
      return;
    }
    scroller.scrollTop = scroller.scrollHeight;
  }

  function persist() {
    writeStore(logKey, JSON.stringify(events));
    writeStore(draftKey, input.value);
    writeStore(openKey, panel.hidden ? '0' : '1');
  }

  function allowedUrl(url) {
    try {
      var parsed = new URL(url, window.location.href);
      return parsed.protocol === 'https:' && (parsed.hostname === 'sinkostyling.ru' || parsed.hostname === 'maat-impera.ru');
    } catch (error) {
      return false;
    }
  }

  function addText(kind, text, remember) {
    var node = document.createElement('div');
    node.className = 'sinko-dea__msg sinko-dea__msg--' + kind;
    node.textContent = text;
    log.appendChild(node);
    if (remember !== false) {
      events.push({ type: 'text', kind: kind, text: text });
      persist();
    }
    scrollChat();
    return node;
  }

  function addProducts(products, remember) {
    if (!products || !products.length) {
      return;
    }
    var wrap = document.createElement('div');
    wrap.className = 'sinko-dea__products';
    products.forEach(function (product) {
      var card = document.createElement('article');
      card.className = 'sinko-dea__card';
      var title = document.createElement('strong');
      title.textContent = product.name || '';
      card.appendChild(title);
      if (product.volume) {
        var volume = document.createElement('div');
        volume.textContent = product.volume;
        card.appendChild(volume);
      }
      if (product.price) {
        var price = document.createElement('div');
        price.textContent = product.price;
        card.appendChild(price);
      }
      if (product.url && allowedUrl(product.url)) {
        var link = document.createElement('a');
        link.href = product.url;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.textContent = 'Открыть карточку';
        card.appendChild(link);
      }
      if (product.note) {
        var note = document.createElement('p');
        note.className = 'sinko-dea__note';
        note.textContent = product.note;
        card.appendChild(note);
      }
      wrap.appendChild(card);
    });
    log.appendChild(wrap);
    if (remember !== false) {
      events.push({ type: 'products', products: products });
      persist();
    }
    scrollChat();
  }

  function setSuggestions(items) {
    suggests.textContent = '';
    (items || []).forEach(function (label) {
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'sinko-dea__suggest';
      button.textContent = label;
      button.addEventListener('click', function () {
        send(label);
      });
      suggests.appendChild(button);
    });
  }

  function setForm(names, meta) {
    meta = meta || {};
    fields.textContent = '';
    fields.hidden = !names || !names.length;
    fields.classList.toggle('sinko-dea__fields--compact', !fields.hidden);
    if (fields.hidden) {
      return;
    }
    var kind = meta.formKind || (names.indexOf('surname') >= 0 ? 'wholesale' : 'retail');
    fields.dataset.kind = kind;
    var defaults = meta.formDefaults || {};
    var labels = { surname: 'Фамилия', name: 'Имя', phone: 'Телефон', email: 'Почта' };
    var action = meta.formAction || (kind === 'wholesale' ? 'Получить оптовый прайс' : 'Получить подборку');
    var card = document.createElement('div');
    card.className = 'sinko-dea__lead-card';
    var title = document.createElement('p');
    title.className = 'sinko-dea__lead-title';
    title.textContent = action;
    card.appendChild(title);
    var hint = document.createElement('p');
    hint.className = 'sinko-dea__lead-hint';
    hint.textContent = kind === 'wholesale'
      ? 'Фамилия, имя, телефон и почта. Отчество не нужно.'
      : 'Имя и телефон или почта. Можно продолжить консультацию без отправки.';
    card.appendChild(hint);
    var row = document.createElement('div');
    row.className = 'sinko-dea__lead-row';
    names.forEach(function (name) {
      if (name === 'patronymic' || name === 'consent' || !labels[name]) {
        return;
      }
      var wrap = document.createElement('label');
      wrap.className = 'sinko-dea__lead-field';
      var caption = document.createElement('span');
      caption.textContent = labels[name];
      wrap.appendChild(caption);
      var field = document.createElement('input');
      field.name = name;
      field.type = name === 'email' ? 'email' : (name === 'phone' ? 'tel' : 'text');
      field.required = !(kind === 'retail' && (name === 'phone' || name === 'email'));
      field.autocomplete = ({phone:'tel', name:'given-name', surname:'family-name', email:'email'})[name] || 'off';
      if (kind === 'retail' && name === 'phone') {
        field.placeholder = 'или телефон';
      } else if (kind === 'retail' && name === 'email') {
        field.placeholder = 'или почта';
      } else {
        field.placeholder = labels[name];
      }
      field.setAttribute('aria-label', labels[name]);
      if (defaults[name]) {
        field.value = defaults[name];
      }
      wrap.appendChild(field);
      row.appendChild(wrap);
    });
    card.appendChild(row);
    if (names.indexOf('consent') >= 0) {
      var checks = document.createElement('div');
      checks.className = 'sinko-dea__lead-checks';
      var label = document.createElement('label');
      label.className = 'sinko-dea__check';
      var consent = document.createElement('input');
      consent.type = 'checkbox';
      consent.name = 'consent';
      consent.required = true;
      label.appendChild(consent);
      label.appendChild(document.createTextNode(' Согласие на обработку данных'));
      if (window.sinkoDea && window.sinkoDea.privacy && allowedUrl(window.sinkoDea.privacy)) {
        var policy = document.createElement('a');
        policy.href = window.sinkoDea.privacy;
        policy.target = '_blank';
        policy.rel = 'noopener noreferrer';
        policy.textContent = ' · политика';
        label.appendChild(policy);
      }
      checks.appendChild(label);
      var marketingLabel = document.createElement('label');
      marketingLabel.className = 'sinko-dea__check';
      var marketing = document.createElement('input');
      marketing.type = 'checkbox';
      marketing.name = 'marketing';
      marketingLabel.appendChild(marketing);
      marketingLabel.appendChild(document.createTextNode(' Информационные сообщения (необязательно)'));
      checks.appendChild(marketingLabel);
      var rememberLabel = document.createElement('label');
      rememberLabel.className = 'sinko-dea__check';
      var remember = document.createElement('input');
      remember.type = 'checkbox';
      remember.name = 'remember';
      rememberLabel.appendChild(remember);
      rememberLabel.appendChild(document.createTextNode(' Запомнить в браузере на 30 дней'));
      checks.appendChild(rememberLabel);
      card.appendChild(checks);
    }
    var button = document.createElement('button');
    button.type = 'submit';
    button.className = 'sinko-dea__lead-submit';
    button.textContent = action;
    card.appendChild(button);
    fields.appendChild(card);
    scrollChat();
  }

  function cartButtons() {
    return Array.prototype.filter.call(document.querySelectorAll('button, a, input[type="submit"]'), function (el) {
      if (root.contains(el)) {
        return false;
      }
      var text = (el.value || el.textContent || '').replace(/\s+/g, ' ').trim();
      return text === 'В корзину' || text.indexOf('В корзину') === 0;
    });
  }

  function intersects(a, b) {
    var pad = 8;
    return a.left < b.right + pad && a.right > b.left - pad && a.top < b.bottom + pad && a.bottom > b.top - pad;
  }

  function placeViewport() {
    var viewport = window.visualViewport;
    var height = window.innerHeight;
    var bottom = 0;
    if (viewport) {
      height = viewport.height;
      bottom = Math.max(0, window.innerHeight - viewport.offsetTop - viewport.height);
    }
    root.style.setProperty('--sinko-dea-vvh', Math.round(height) + 'px');
    root.style.setProperty('--sinko-dea-vv-bottom', Math.round(bottom) + 'px');
  }

  function avoidCart() {
    placeViewport();
    root.style.setProperty('--sinko-dea-lift', '0px');
    var guard = 0;
    while (guard < 6) {
      guard += 1;
      var box = launcher.getBoundingClientRect();
      var hit = null;
      cartButtons().forEach(function (button) {
        var rect = button.getBoundingClientRect();
        if (rect.width < 2 || rect.height < 2) {
          return;
        }
        if (intersects(box, rect)) {
          hit = rect;
        }
      });
      if (!hit) {
        break;
      }
      var current = parseFloat(getComputedStyle(root).getPropertyValue('--sinko-dea-lift')) || 0;
      var lift = Math.ceil(box.bottom - hit.top + 12);
      root.style.setProperty('--sinko-dea-lift', (current + lift) + 'px');
    }
  }

  function hideInvite() {
    invite.hidden = true;
    writeStore(inviteKey, '1');
    if (inviteTimer) {
      window.clearTimeout(inviteTimer);
      inviteTimer = 0;
    }
  }

  function setOpen(open) {
    panel.hidden = !open;
    launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
    launcher.hidden = open;
    if (open) {
      hideInvite();
      greetIfEmpty();
      input.blur();
    }
    persist();
    avoidCart();
  }

  function greetIfEmpty() {
    if (events.length || inflight || !endpoint || readStore(sessionKey)) {
      return;
    }
    inflight = true;
    fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ session: '', text: '' })
    }).then(function (response) {
      if (!response.ok) {
        throw new Error('greet');
      }
      return response.json();
    }).then(function (data) {
      inflight = false;
      if (data && data.session) {
        writeStore(sessionKey, data.session);
      }
      (data.messages || []).forEach(function (message) {
        addText('bot', message);
      });
      setSuggestions(data.suggestions || []);
      flushQueuedSends();
    }).catch(function () {
      inflight = false;
      addText('bot', 'Сейчас не получилось открыть консультацию. Напишите сообщение ещё раз.');
      flushQueuedSends();
    });
  }

  function restore() {
    var saved = readStore(logKey);
    if (saved) {
      try {
        events = JSON.parse(saved) || [];
      } catch (error) {
        events = [];
      }
    }
    var replay = events.slice();
    events = [];
    replay.forEach(function (event) {
      if (event.type === 'products') {
        addProducts(event.products);
      } else if (event.text) {
        addText(event.kind || 'bot', event.text);
      }
    });
    input.value = readStore(draftKey);
    if (readStore(openKey) === '1') {
      setOpen(true);
    }
  }

  function stopSpeaking() {
    playToken += 1;
    if (player) {
      player.pause();
      player.removeAttribute('src');
      player = null;
    }
  }

  function bytesToBase64(bytes) {
    var binary = '';
    var size = 0x8000;
    for (var offset = 0; offset < bytes.length; offset += size) {
      binary += String.fromCharCode.apply(null, bytes.subarray(offset, offset + size));
    }
    return btoa(binary);
  }

  function playReply(audioBase64, anchor) {
    var token = playToken;
    var binary = atob(audioBase64);
    var bytes = new Uint8Array(binary.length);
    for (var index = 0; index < binary.length; index += 1) {
      bytes[index] = binary.charCodeAt(index);
    }
    var url = URL.createObjectURL(new Blob([bytes], { type: 'audio/mpeg' }));
    var audio = new Audio(url);
    player = audio;
    var controls = document.createElement('div');
    controls.className = 'sinko-dea__audio';
    var stop = document.createElement('button');
    stop.type = 'button';
    stop.textContent = 'Остановить';
    var again = document.createElement('button');
    again.type = 'button';
    again.textContent = 'Прослушать ещё раз';
    var listen = document.createElement('button');
    listen.type = 'button';
    listen.textContent = 'Прослушать ответ';
    listen.hidden = true;
    function start() {
      if (token !== playToken) {
        return;
      }
      player = audio;
      var played = audio.play();
      if (played && played.catch) {
        played.catch(function () {
          listen.hidden = false;
        });
      }
    }
    stop.addEventListener('click', stopSpeaking);
    again.addEventListener('click', function () {
      audio.currentTime = 0;
      listen.hidden = true;
      start();
    });
    listen.addEventListener('click', function () {
      listen.hidden = true;
      start();
    });
    controls.appendChild(stop);
    controls.appendChild(again);
    controls.appendChild(listen);
    (anchor || log).appendChild(controls);
    scrollChat();
    start();
  }

  function speakReply(messages, anchor) {
    var text = (messages || []).join(' ');
    var token = playToken;
    if (!speakEndpoint || !text) {
      return;
    }
    fetch(speakEndpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ text: text })
    }).then(function (response) {
      return response.json();
    }).then(function (data) {
      if (token !== playToken) {
        return;
      }
      if (data && data.audio) {
        playReply(data.audio, anchor);
        return;
      }
      addText('bot', 'Ответ выше можно прочитать. Озвучить его сейчас не получилось.');
    }).catch(function () {
      addText('bot', 'Ответ выше можно прочитать. Озвучить его сейчас не получилось.');
    });
  }

  function releaseRecorder() {
    if (!recorder) {
      return;
    }
    if (recorder.timer) {
      window.clearInterval(recorder.timer);
    }
    if (recorder.processor) {
      recorder.processor.disconnect();
    }
    if (recorder.mute) {
      recorder.mute.disconnect();
    }
    if (recorder.source) {
      recorder.source.disconnect();
    }
    if (recorder.stream) {
      recorder.stream.getTracks().forEach(function (track) {
        track.stop();
      });
    }
    if (recorder.context && recorder.context.close) {
      recorder.context.close();
    }
    recorder = null;
    mic.setAttribute('aria-pressed', 'false');
    listenBar.hidden = true;
  }

  function finishRecording(sendAudio) {
    if (!recorder || recorder.closing) {
      return;
    }
    recorder.closing = true;
    var chunks = recorder.chunks;
    releaseRecorder();
    if (!sendAudio) {
      return;
    }
    var length = 0;
    chunks.forEach(function (chunk) {
      length += chunk.length;
    });
    if (length < 1600) {
      addText('bot', 'Не расслышала. Напишите вопрос текстом.');
      return;
    }
    var pcm = new Int16Array(length);
    var offset = 0;
    chunks.forEach(function (chunk) {
      pcm.set(chunk, offset);
      offset += chunk.length;
    });
    var bytes = new Uint8Array(pcm.buffer);
    fetch(speechEndpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ audio: bytesToBase64(bytes) })
    }).then(function (response) {
      return response.json();
    }).then(function (data) {
      if (!data || !data.text) {
        addText('bot', 'Не расслышала. Напишите вопрос текстом.');
        return;
      }
      send(data.text, { voice: true });
    }).catch(function () {
      addText('bot', 'Распознавание сейчас недоступно. Напишите вопрос текстом.');
    });
  }

  function downsample(buffer, inRate, outRate) {
    if (inRate === outRate) {
      return buffer;
    }
    var ratio = inRate / outRate;
    var length = Math.round(buffer.length / ratio);
    var result = new Float32Array(length);
    var index = 0;
    for (index = 0; index < length; index += 1) {
      result[index] = buffer[Math.floor(index * ratio)];
    }
    return result;
  }

  function startRecording() {
    if (!speechEndpoint || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      addText('bot', 'Голосовой ввод здесь недоступен. Напишите вопрос текстом.');
      return;
    }
    stopSpeaking();
    navigator.mediaDevices.getUserMedia({ audio: { channelCount: 1, echoCancellation: true, noiseSuppression: true } }).then(function (stream) {
      var context = new (window.AudioContext || window.webkitAudioContext)();
      var resume = context.resume ? context.resume() : Promise.resolve();
      return Promise.resolve(resume).then(function () {
        var source = context.createMediaStreamSource(stream);
        var processor = context.createScriptProcessor(4096, 1, 1);
        var mute = context.createGain();
        mute.gain.value = 0;
        var started = Date.now();
        var heard = false;
        var silence = 0;
        recorder = {
          stream: stream,
          context: context,
          source: source,
          processor: processor,
          mute: mute,
          chunks: [],
          timer: 0
        };
        processor.onaudioprocess = function (event) {
          if (!recorder) {
            return;
          }
          var inputBuffer = event.inputBuffer.getChannelData(0);
          var level = 0;
          var sample = 0;
          for (sample = 0; sample < inputBuffer.length; sample += 1) {
            level += inputBuffer[sample] * inputBuffer[sample];
          }
          level = Math.sqrt(level / inputBuffer.length);
          if (level > 0.02) {
            heard = true;
            silence = 0;
          } else if (heard) {
            silence += inputBuffer.length / context.sampleRate * 1000;
          }
          var shaped = downsample(inputBuffer, context.sampleRate, 16000);
          var pcmChunk = new Int16Array(shaped.length);
          for (sample = 0; sample < shaped.length; sample += 1) {
            var value = Math.max(-1, Math.min(1, shaped[sample]));
            pcmChunk[sample] = value < 0 ? value * 0x8000 : value * 0x7FFF;
          }
          recorder.chunks.push(pcmChunk);
          var elapsed = Date.now() - started;
          if ((heard && silence > 1200) || elapsed > 20000) {
            finishRecording(true);
          } else if (!heard && elapsed > 8000) {
            finishRecording(false);
            addText('bot', 'Не услышала фразу. Напишите текстом или нажмите микрофон ещё раз.');
          }
        };
        source.connect(processor);
        processor.connect(mute);
        mute.connect(context.destination);
        mic.setAttribute('aria-pressed', 'true');
        listenBar.hidden = false;
      });
    }).catch(function (error) {
      releaseRecorder();
      var denied = error && (error.name === 'NotAllowedError' || error.name === 'SecurityError');
      addText('bot', denied
        ? 'Нет доступа к микрофону. Напишите вопрос текстом.'
        : 'Микрофон не открылся. Напишите вопрос текстом.');
    });
  }

  function flushQueuedSends() {
    if (inflight || !queuedSends.length) {
      return;
    }
    var next = queuedSends.shift();
    send(next.text, next.options);
  }

  function send(text, options) {
    text = (text || '').trim();
    options = options || {};
    if (!text || !endpoint) {
      return;
    }
    if (inflight) {
      queuedSends.push({ text: text, options: options });
      if (!options.privateForm) {
        input.value = '';
        persist();
      }
      return;
    }
    if (pending !== text) {
      addText('user', options.privateForm ? 'Контактные данные переданы в форму.' : text);
      pending = text;
    }
    setSuggestions([]);
    setForm([]);
    input.value = '';
    persist();
    inflight = true;
    fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ session: readStore(sessionKey), text: text })
    }).then(function (response) {
      if (!response.ok) {
        throw new Error('send');
      }
      return response.json();
    }).then(function (data) {
      inflight = false;
      pending = '';
      if (data && typeof data.session === 'string') {
        writeStore(sessionKey, data.session);
      }
      var anchor = null;
      var firstReply = null;
      (data.messages || []).forEach(function (message) {
        anchor = addText('bot', message);
        if (!firstReply) {
          firstReply = anchor;
        }
      });
      addProducts(data.products || []);
      if (options.voice) {
        speakReply(data.messages || [], anchor);
      }
      setSuggestions(data.suggestions || []);
      setForm(data.form || [], data || {});
      scrollChat(firstReply || anchor);
      if (data && data.hold) {
        input.value = text;
        persist();
      }
      flushQueuedSends();
      if (data && data.contact_url && allowedUrl(data.contact_url)) {
        var link = document.createElement('a');
        link.className = 'sinko-dea__contact';
        link.href = data.contact_url;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.textContent = 'Оставить заявку';
        log.appendChild(link);
        scrollChat();
      }
    }).catch(function () {
      inflight = false;
      if (options.privateForm) {
        pending = '';
        input.value = '';
        setForm(['name','phone','email','consent'], { formKind: 'retail', formAction: 'Получить подборку' });
        addText('bot', 'Не удалось отправить форму. Заполните её ещё раз.');
      } else {
        input.value = text;
        addText('bot', 'Сообщение не отправилось. Нажмите «Отправить» ещё раз.');
      }
      persist();
      flushQueuedSends();
    });
  }

  launcher.addEventListener('click', function () {
    hideInvite();
    setOpen(true);
  });
  invite.addEventListener('click', function (event) {
    if (event.target === inviteClose) {
      return;
    }
    hideInvite();
    setOpen(true);
  });
  inviteClose.addEventListener('click', function (event) {
    event.stopPropagation();
    hideInvite();
  });
  close.addEventListener('click', function () {
    setOpen(false);
  });
  fold.addEventListener('click', function () {
    setOpen(false);
  });
  mic.addEventListener('click', function () {
    if (recorder) {
      finishRecording(true);
      return;
    }
    startRecording();
  });
  doneButton.addEventListener('click', function () {
    finishRecording(true);
  });
  cancelButton.addEventListener('click', function () {
    finishRecording(false);
  });
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    send(input.value);
  });
  fields.addEventListener('submit', function (event) {
    event.preventDefault();
    var parts = [];
    var phoneValue = '';
    var emailValue = '';
    Array.prototype.forEach.call(fields.querySelectorAll('input'), function (field) {
      if (field.name === 'phone') {
        phoneValue = field.value.trim();
      }
      if (field.name === 'email') {
        emailValue = field.value.trim();
      }
    });
    if (fields.dataset.kind === 'retail' && !phoneValue && !emailValue) {
      addText('bot', 'Укажите телефон или электронную почту.');
      return;
    }
    Array.prototype.forEach.call(fields.querySelectorAll('input'), function (field) {
      if (field.type === 'checkbox') {
        if (field.checked) {
          if (field.name === 'consent') {
            parts.push('Согласие: да');
          } else if (field.name === 'marketing') {
            parts.push('Маркетинг: да');
          } else {
            parts.push('Запомнить: да');
          }
        }
        return;
      }
      var value = field.value.trim();
      if (!value) {
        return;
      }
      if (field.name === 'surname') {
        parts.push('Фамилия: ' + value);
      } else if (field.name === 'name') {
        parts.push('Имя: ' + value);
      } else if (field.name === 'patronymic') {
        parts.push('Отчество: ' + value);
      } else if (field.name === 'phone') {
        parts.push('Телефон: ' + value);
      } else if (field.name === 'email') {
        parts.push('Почта: ' + value);
      }
    });
    send(parts.join(', '), {privateForm: true});
  });
  input.addEventListener('input', persist);
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !panel.hidden) {
      setOpen(false);
    }
  });
  window.addEventListener('resize', avoidCart);
  window.addEventListener('scroll', avoidCart, true);
  if (window.visualViewport) {
    window.visualViewport.addEventListener('resize', avoidCart);
    window.visualViewport.addEventListener('scroll', avoidCart);
  }
  restore();
  avoidCart();
  if (!readStore(inviteKey) && !readStore(sessionKey) && events.length === 0 && panel.hidden) {
    inviteTimer = window.setTimeout(function () {
      if (panel.hidden && !readStore(inviteKey) && events.length === 0) {
        invite.hidden = false;
      }
    }, 7000);
  }
})();
