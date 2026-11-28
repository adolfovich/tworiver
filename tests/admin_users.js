'use strict';
// Deterministic browser-boundary tests: no network, dependencies or personal data.
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');
const elements = {}, requests = [], timers = new Map();
let timerId = 0, downloaded, lastBlob, printed;
function element(key) {
  if (!elements[key]) elements[key] = {value: '', content: '', props: {}, handlers: {}};
  return elements[key];
}
function $(key) {
  if (typeof key === 'function') { key(); return; }
  const e = element(key);
  return {
    val: () => e.value,
    text: value => value === undefined ? e.content : (e.content = value),
    html: value => { e.content = value; },
    empty: () => { e.content = ''; },
    prop: (name, value) => { e.props[name] = value; },
    closest: () => $(key),
    on: (name, fn) => { e.handlers[name] = fn; }
  };
}
$.extend = Object.assign;
$.ajax = options => {
  const request = {options, done(fn) { this.success = fn; return this; }, fail(fn) { this.failure = fn; return this; }, abort() { this.aborted = true; this.failure({}, 'abort'); }};
  requests.push(request); return request;
};
function row(id, texts) {
  return {cells: texts.map(textContent => ({textContent})), querySelector: () => ({value: String(id)})};
}
function tbody() {
  return {rows: [], set innerHTML(value) { this.rows = value ? JSON.parse(value).map(r => row(r.id, r.cells)) : []; }, appendChild(r) { this.rows.push(r); }};
}
function table() {
  const body = tbody(), label = {};
  return {get rows() { return [row(0, ['Name','Value'])].concat(body.rows); }, querySelector: key => key === 'tbody' ? body : label, querySelectorAll: () => [], cloneNode: table};
}
const document = {
  getElementById: table,
  createElement: tag => tag === 'tbody' ? tbody() : {click() { downloaded = this.download; }, remove() {}},
  body: {appendChild() {}}
};
const popup = {document: {open() {}, write() {}, close() {}, importNode: t => t, body: {appendChild(t) { printed = t; }}}, focus() {}, print() {}, close() { this.closed = true; }};
const context = { $, document, window: {open: () => popup}, setTimeout(fn) { timers.set(++timerId, fn); return timerId; }, clearTimeout(id) { timers.delete(id); }, Blob, URL: {createObjectURL(blob) { lastBlob = blob; return 'blob:test'; }, revokeObjectURL() {}} };
element('#searchUser').value = '';
element('#sortUser').value = 'area';
element('#balanceType').value = '1';
vm.runInNewContext(fs.readFileSync('assets/js/admin-users.js', 'utf8'), context);
function respond(request, html, page, pages, total) {
  const headers = {'X-Page': page, 'X-Total-Pages': pages, 'X-Total-Count': total};
  request.success(html, '', {getResponseHeader: key => String(headers[key])});
}
function flush() { const pending = Array.from(timers.values()); timers.clear(); pending.forEach(fn => fn()); }
const initial = requests[0];
context.window.searchUsers(); context.window.searchUsers();
assert(initial.aborted);
flush();
assert.equal(requests.length, 2, 'filter events debounced');
respond(requests[1], 'fresh', 1, 3, 60);
respond(initial, 'stale', 1, 1, 1);
assert.equal(element('#usersResult').content, 'fresh', 'late response discarded');
element('#usersNext').handlers.click();
assert.equal(requests[2].options.data.page, 2);
respond(requests[2], 'second page', 2, 3, 60);
context.window.exportCSV();
const firstExport = requests[3];
assert.equal(firstExport.options.data.page_size, 100);
element('#searchUser').value = 'changed';
respond(firstExport, JSON.stringify([{id: 1, cells: ['a;"b', '=1+2']}]), 1, 2, 2);
assert.equal(requests[4].options.data.string, '', 'export retains initial filter');
respond(requests[4], JSON.stringify([{id: 2, cells: ['second', '42']}]), 2, 2, 2);
assert.equal(downloaded, 'users.csv');
assert(lastBlob);
(async () => {
  const csv = await lastBlob.text();
  assert(csv.includes('"a;""b"'));
  assert(csv.includes('"\'=1+2"'), 'spreadsheet formula escaped');
  assert(csv.includes('"second"'), 'all pages exported');
  downloaded = null;
  context.window.exportCSV();
  respond(requests[5], JSON.stringify([{id: 1, cells: ['one']}]), 1, 2, 2);
  respond(requests[6], JSON.stringify([{id: 1, cells: ['one']}]), 2, 2, 2);
  assert.equal(downloaded, null, 'duplicate page prevents partial export');
  context.window.printData();
  respond(requests[7], JSON.stringify([{id: 1, cells: ['printed']}]), 1, 1, 1);
  assert.equal(printed.rows.length, 2, 'print includes header and fetched rows');
  console.log('PASS: debounce, stale response rejection, pagination, complete export with fixed filters, CSV escaping, changed-list rejection and print.');
})().catch(error => { console.error(error); process.exitCode = 1; });
