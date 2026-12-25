const fs = require('fs');
const path = require('path');
const vm = require('vm');
const assert = require('assert/strict');

class FakeNode {
  constructor(tag) {
    this.tagName = String(tag || 'div').toUpperCase();
    this.children = [];
    this.attributes = {};
    this.listeners = {};
    this.hidden = false;
    this.value = '';
    this.textContent = '';
    this.className = '';
    this.style = { setProperty() {} };
    this.parentNode = null;
    this.classList = {
      toggle: (name, force) => {
        const parts = this.className.split(/\s+/).filter(Boolean);
        const has = parts.includes(name);
        const on = force === undefined ? !has : !!force;
        this.className = on ? Array.from(new Set(parts.concat(name))).join(' ') : parts.filter((item) => item !== name).join(' ');
      },
      add: (name) => this.classList.toggle(name, true),
      remove: (name) => this.classList.toggle(name, false),
      contains: (name) => this.className.split(/\s+/).includes(name)
    };
  }
  setAttribute(name, value) { this.attributes[name] = String(value); }
  getAttribute(name) { return this.attributes[name]; }
  appendChild(child) {
    child.parentNode = this;
    this.children.push(child);
    return child;
  }
  addEventListener(type, fn) {
    this.listeners[type] = this.listeners[type] || [];
    this.listeners[type].push(fn);
  }
  dispatch(type, event) {
    const payload = Object.assign({ preventDefault() {}, stopPropagation() {}, target: this }, event || {});
    (this.listeners[type] || []).forEach((fn) => fn(payload));
  }
  querySelector(selector) {
    return this.querySelectorAll(selector)[0] || null;
  }
  querySelectorAll(selector) {
    const found = [];
    const walk = (node) => {
      if (matches(node, selector)) found.push(node);
      node.children.forEach(walk);
    };
    this.children.forEach(walk);
    return found;
  }
  set innerHTML(html) {
    this.children = [];
    parseInto(this, html);
  }
  get innerHTML() { return ''; }
  focus() {}
  blur() {}
  click() { this.dispatch('click'); }
  getBoundingClientRect() {
    return { top: 700, bottom: 760, left: 0, right: 60, width: 60, height: 60 };
  }
}

function matches(node, selector) {
  if (selector.startsWith('.')) {
    return (' ' + node.className + ' ').includes(' ' + selector.slice(1) + ' ');
  }
  if (selector.includes(',')) {
    return selector.split(',').some((part) => matches(node, part.trim()));
  }
  return node.tagName === selector.toUpperCase();
}

function parseInto(parent, html) {
  const token = /<\/?([a-z0-9]+)([^>]*)>|([^<]+)/gi;
  const stack = [parent];
  let match;
  while ((match = token.exec(html))) {
    if (match[3]) {
      stack[stack.length - 1].textContent += match[3];
      continue;
    }
    const tag = match[1];
    const raw = match[0];
    if (raw.startsWith('</')) {
      if (stack.length > 1) stack.pop();
      continue;
    }
    const node = new FakeNode(tag);
    const classMatch = /class="([^"]*)"/.exec(match[2] || '');
    if (classMatch) node.className = classMatch[1];
    const hidden = /\shidden(\s|$)/.test(match[2] || '');
    if (hidden) node.hidden = true;
    const nameMatch = /name="([^"]*)"/.exec(match[2] || '');
    if (nameMatch) node.name = nameMatch[1];
    stack[stack.length - 1].appendChild(node);
    if (!/\/>$/.test(raw) && !['input', 'img', 'br'].includes(tag)) {
      stack.push(node);
    }
  }
}

const store = new Map();
const fetches = [];
const document = {
  body: new FakeNode('body'),
  listeners: {},
  createElement: (tag) => new FakeNode(tag),
  createTextNode: (text) => {
    const node = new FakeNode('#text');
    node.textContent = text;
    return node;
  },
  addEventListener(type, fn) {
    this.listeners[type] = this.listeners[type] || [];
    this.listeners[type].push(fn);
  },
  querySelectorAll() { return []; }
};

const context = {
  window: {
    sinkoDea: { endpoint: 'https://example.test/wp-json/sinko-dea/v1/message', invite: 'Дея · тест' },
    location: { href: 'https://example.test/' },
    setTimeout,
    clearTimeout,
    addEventListener() {},
    innerHeight: 800
  },
  document,
  sessionStorage: {
    getItem: (key) => (store.has(key) ? store.get(key) : null),
    setItem: (key, value) => store.set(key, String(value)),
    removeItem: (key) => store.delete(key)
  },
  fetch: (url, options) => {
    fetches.push({ url, body: JSON.parse(options.body) });
    return Promise.resolve({
      ok: true,
      json: async () => ({ session: 'a'.repeat(32), messages: ['Здравствуйте'], suggestions: [], products: [], form: [] })
    });
  },
  URL,
  console,
  setTimeout,
  clearTimeout,
  getComputedStyle: () => ({ getPropertyValue: () => '0' })
};
context.window.document = document;
context.window.sessionStorage = context.sessionStorage;
context.window.fetch = context.fetch;
context.window.getComputedStyle = context.getComputedStyle;
vm.createContext(context);
vm.runInContext(fs.readFileSync(path.join(__dirname, '..', 'site-analytics/wordpress/sinko-dea/assets/widget.js'), 'utf8'), context);

const root = document.body.children[0];
assert.equal(root.id, 'sinko-dea');
const launcher = root.querySelector('.sinko-dea__launcher');
const form = root.querySelector('.sinko-dea__form');
const input = root.querySelector('.sinko-dea__input');
assert.ok(launcher, 'launcher is rendered');
assert.equal(root.querySelector('.sinko-dea__invite-sign').textContent, 'Дея · тест');

launcher.click();
assert.equal(fetches.length, 1, 'opening the chat sends the first greeting request');
assert.equal(fetches[0].body.session, '');
assert.equal(fetches[0].body.text, '');

setTimeout(() => {
  assert.equal(store.get('sinko-dea-session'), 'a'.repeat(32), 'widget stores the session from the reply');
  input.value = 'Нужен шампунь';
  form.dispatch('submit');
  setTimeout(() => {
    assert.equal(fetches.length, 2, 'sending a message posts to the chat endpoint');
    assert.equal(fetches[1].body.session, 'a'.repeat(32), 'later messages reuse the stored session');
    assert.equal(fetches[1].body.text, 'Нужен шампунь');
    console.log('JS widget tests passed');
  }, 20);
}, 20);
