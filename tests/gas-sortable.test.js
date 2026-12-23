const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../js/gas-sortable.js'), 'utf8');
const lists = [
    ['episode-edit-form', 'gas-episode-item', 'episodes'],
    ['mixtape-edit-form', 'gas-mixtape-item', 'mixtapes'],
    ['interview-edit-form', 'gas-interview-item', 'interviews'],
    ['song-edit-form', 'gas-song-item', 'playlist'],
    ['video-edit-form', 'gas-video-item', 'videos']
];

function fixture() {
    const forms = {};
    const sortables = {};
    const requests = [];
    for (const [id, rowClass] of lists) {
        const form = {
            id,
            children: [],
            appendChild(child) { child.parent = this; this.children.push(child); },
            insertBefore(child, anchor) {
                this.children.splice(this.children.indexOf(child), 1);
                const index = anchor ? this.children.indexOf(anchor) : this.children.length;
                this.children.splice(index, 0, child);
            }
        };
        for (const id of [1, 2, 3]) {
            const row = {
                id,
                matches(selector) { return selector === '.' + rowClass; },
                getAttribute() { return String(this.id); },
                get nextSibling() { return form.children[form.children.indexOf(this) + 1] || null; }
            };
            form.appendChild(row);
        }
        form.appendChild({ matches() { return false; } });
        forms[id] = form;
    }
    function Sortable(form, options) {
        this.options = options;
        this.option = (key, value) => { this[key] = value; };
        sortables[form.id] = this;
    }
    const document = {
        getElementById(id) { return forms[id]; },
        createElement() { return { matches() { return false; }, setAttribute() {} }; }
    };
    vm.runInNewContext(source, { document, Sortable, $: { ajax: request => requests.push(request) } });
    return { forms, sortables, requests };
}

test('all media lists submit row IDs and persist consecutive positions', () => {
    const { forms, sortables, requests } = fixture();
    for (const [formId, rowClass, table] of lists) {
        const form = forms[formId];
        form.insertBefore(form.children[2], form.children[0]);
        sortables[formId].options.onEnd();
        const request = requests.shift();
        const payload = JSON.parse(request.data);
        assert.equal(payload.table, table);
        assert.deepEqual(payload.previous, [1, 2, 3]);
        assert.deepEqual(payload.order, [
            { id: 3, position: 0 }, { id: 1, position: 1 }, { id: 2, position: 2 }
        ]);
        assert.equal(sortables[formId].options.draggable, '.' + rowClass);
        assert.equal(sortables[formId].disabled, true);
        request.success({ status: 'success' });
        request.complete();
        assert.equal(sortables[formId].disabled, false);
        sortables[formId].options.onEnd();
        assert.equal(requests.length, 0);
    }
});

test('failed save restores rows, leaves controls in place, and reports error', () => {
    const { forms, sortables, requests } = fixture();
    const form = forms['interview-edit-form'];
    form.insertBefore(form.children[2], form.children[0]);
    sortables[form.id].options.onEnd();
    const request = requests.shift();
    request.error({ responseJSON: { message: 'Reload the page.' } });
    request.complete();
    assert.deepEqual(form.children.slice(0, 3).map(row => row.id), [1, 2, 3]);
    assert.equal(form.children[form.children.length - 1].textContent, 'Reload the page.');
    assert.equal(sortables[form.id].disabled, false);
});

test('a later drag uses the last successfully saved order as its baseline', () => {
    const { forms, sortables, requests } = fixture();
    const form = forms['song-edit-form'];
    form.insertBefore(form.children[2], form.children[0]);
    sortables[form.id].options.onEnd();
    const first = requests.shift();
    first.success({ status: 'success' });
    first.complete();
    form.insertBefore(form.children[2], form.children[0]);
    sortables[form.id].options.onEnd();
    const second = JSON.parse(requests.shift().data);
    assert.deepEqual(second.previous, [3, 1, 2]);
    assert.deepEqual(second.order.map(item => item.id), [2, 3, 1]);
});