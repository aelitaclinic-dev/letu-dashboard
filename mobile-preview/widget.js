(function () {
  var root = document.createElement('div');
  root.id = 'sinko-dea';
  root.innerHTML = ''
    + '<button type="button" class="sinko-dea__launcher" aria-expanded="false" aria-controls="sinko-dea-panel">Дея</button>'
    + '<section class="sinko-dea__panel" id="sinko-dea-panel" role="dialog" aria-label="Чат Дея" hidden>'
    + '  <header class="sinko-dea__head"><div><h2 class="sinko-dea__title">Дея</h2><p class="sinko-dea__subtitle">SINKO STYLING</p></div>'
    + '  <button type="button" class="sinko-dea__close" aria-label="Закрыть чат">×</button></header>'
    + '  <div class="sinko-dea__log"></div>'
    + '  <div class="sinko-dea__suggests"></div>'
    + '  <form class="sinko-dea__form"><input class="sinko-dea__input" type="text" name="text" maxlength="1000" autocomplete="off" placeholder="Напишите сообщение" aria-label="Сообщение" enterkeyhint="send"><button class="sinko-dea__send" type="submit" aria-label="Отправить"><span class="sinko-dea__send-label">Отправить</span></button></form>'
    + '</section>';
  document.body.appendChild(root);

  var launcher = root.querySelector('.sinko-dea__launcher');
  var panel = root.querySelector('.sinko-dea__panel');
  var log = root.querySelector('.sinko-dea__log');
  var suggests = root.querySelector('.sinko-dea__suggests');
  var form = root.querySelector('.sinko-dea__form');
  var input = root.querySelector('.sinko-dea__input');
  var close = root.querySelector('.sinko-dea__close');
  var sessionKey = 'sinko-dea-session';
  var endpoint = window.sinkoDea && window.sinkoDea.endpoint ? window.sinkoDea.endpoint : '';

  function allowedUrl(url) {
    try {
      var parsed = new URL(url, window.location.href);
      return parsed.protocol === 'https:' && (parsed.hostname === 'sinkostyling.ru' || parsed.hostname === 'maat-impera.ru');
    } catch (error) {
      return false;
    }
  }

  function addText(kind, text) {
    var node = document.createElement('div');
    node.className = 'sinko-dea__msg sinko-dea__msg--' + kind;
    node.textContent = text;
    log.appendChild(node);
    log.scrollTop = log.scrollHeight;
  }

  function addProducts(products) {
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
    log.scrollTop = log.scrollHeight;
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

  function avoidCart() {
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

  function setOpen(open) {
    panel.hidden = !open;
    panel.classList.toggle('is-open', open);
    launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      input.focus();
    }
    avoidCart();
  }

  function send(text) {
    text = (text || '').trim();
    if (!text || !endpoint) {
      return;
    }
    addText('user', text);
    setSuggestions([]);
    input.value = '';
    var session = '';
    try {
      session = sessionStorage.getItem(sessionKey) || '';
    } catch (error) {
      session = '';
    }
    fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ session: session, text: text })
    }).then(function (response) {
      return response.json();
    }).then(function (data) {
      if (data && data.session) {
        try {
          sessionStorage.setItem(sessionKey, data.session);
        } catch (error) {
          /* session stays in memory for this reply only */
        }
      }
      (data.messages || []).forEach(function (message) {
        addText('bot', message);
      });
      addProducts(data.products || []);
      setSuggestions(data.suggestions || []);
    }).catch(function () {
      addText('bot', 'Сейчас не получилось отправить сообщение. Напишите ещё раз.');
    });
  }

  launcher.addEventListener('click', function () {
    setOpen(panel.hidden);
  });
  close.addEventListener('click', function () {
    setOpen(false);
  });
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    send(input.value);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !panel.hidden) {
      setOpen(false);
    }
  });
  function syncKeyboard() {
    var keyboard = 0;
    if (window.visualViewport) {
      var vv = window.visualViewport;
      keyboard = Math.max(0, Math.round(window.innerHeight - vv.height - vv.offsetTop));
    }
    root.style.setProperty('--sinko-dea-keyboard', keyboard + 'px');
    avoidCart();
  }

  window.addEventListener('resize', syncKeyboard);
  window.addEventListener('scroll', avoidCart, true);
  if (window.visualViewport) {
    window.visualViewport.addEventListener('resize', syncKeyboard);
    window.visualViewport.addEventListener('scroll', syncKeyboard);
  }
  syncKeyboard();
})();
