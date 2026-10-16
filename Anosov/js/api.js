(function (global) {
  'use strict';
  async function request(path, options) {
    options = options || {};
    const headers = Object.assign({ Accept: 'application/json' }, options.headers || {});
    if (options.body && typeof options.body !== 'string') {
      headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(options.body);
    }
    const response = await fetch('../api/index.php?path=' + encodeURIComponent(path), Object.assign({ credentials: 'same-origin' }, options, { headers }));
    const data = await response.json().catch(function () { return {}; });
    if (!response.ok) throw new Error(data.error || ('HTTP ' + response.status));
    return data;
  }
  global.AdmissionsApi = { request: request };
})(window);
