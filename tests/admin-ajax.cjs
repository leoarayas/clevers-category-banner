'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

let prefilter;
const originalAjaxComplete = function () {};
const jQuery = {
    fn: { ajaxComplete: originalAjaxComplete },
    ajaxPrefilter(callback) { prefilter = callback; },
};

vm.runInNewContext(fs.readFileSync(require.resolve('../assets/admin-ajax.js'), 'utf8'), { jQuery, FormData });

const upload = new FormData();
upload.append('action', 'upload-attachment');
const otherForm = new FormData();
otherForm.append('action', 'save-example');

for (const [data, crossDomain, expected] of [
    [upload, false, false],
    [upload, true, true],
    [otherForm, false, true],
    ['action=add-tag', false, true],
    ['action=inline-save-tax', false, true],
    [undefined, false, true],
]) {
    const options = { data, crossDomain, global: true };
    prefilter(options);
    assert.equal(options.global, expected);
    assert.equal(options.data, data);
}

assert.equal(jQuery.fn.ajaxComplete, originalAjaxComplete);
console.log('Upload compatibility tests passed.');
