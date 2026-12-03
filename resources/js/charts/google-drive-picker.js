// Google Drive file Picker for the flow builder.
//
// The Sheets / Docs / Forms flow nodes use the NON-SENSITIVE `drive.file`
// OAuth scope (no Google security assessment). Under that scope an app can
// only touch files it created or that the user explicitly hands it — so the
// old "list every file in a dropdown" approach (drive.files.list) returns
// nothing. The Google Picker is the sanctioned replacement: when the user
// selects a file here, Google shares just that file with the app under
// drive.file, after which the server-side Sheets/Docs/Drive calls succeed.
//
// Usage:  const file = await openGoogleDrivePicker('sheets');
//         // file === { id, name, url } or null if the user cancelled.
//
// Needs (served by GET /api/google/picker-token): the workspace's fresh
// OAuth access token, the platform Picker API browser key, and the Cloud
// project number (app id).

const APP_BASE = (document.querySelector('meta[name="app-base"]')?.content || '').replace(/\/$/, '');

const VIEW_BY_KIND = {
    sheets: 'SPREADSHEETS',
    docs:   'DOCUMENTS',
    forms:  'FORMS',
};

let _gapiLoading = null;

// Load https://apis.google.com/js/api.js once, then the 'picker' module.
function loadPickerApi() {
    if (_gapiLoading) return _gapiLoading;
    _gapiLoading = new Promise((resolve, reject) => {
        if (window.google?.picker) { resolve(); return; }
        const done = () => {
            if (!window.gapi) { reject(new Error('gapi failed to load')); return; }
            window.gapi.load('picker', {
                callback: () => resolve(),
                onerror: () => reject(new Error('picker module failed to load')),
                timeout: 15000,
                ontimeout: () => reject(new Error('picker module timed out')),
            });
        };
        // Reuse an existing api.js tag if one is already on the page.
        const existing = document.querySelector('script[data-gapi-picker]');
        if (existing) {
            if (window.gapi) done();
            else existing.addEventListener('load', done, { once: true });
            return;
        }
        const s = document.createElement('script');
        s.src = 'https://apis.google.com/js/api.js';
        s.async = true;
        s.defer = true;
        s.setAttribute('data-gapi-picker', '1');
        s.onload = done;
        s.onerror = () => reject(new Error('Could not reach apis.google.com'));
        document.head.appendChild(s);
    });
    return _gapiLoading;
}

async function fetchToken() {
    const res = await fetch(APP_BASE + '/api/google/picker-token', {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        cache: 'no-store',
    });
    const j = await res.json().catch(() => null);
    if (!res.ok || !j?.ok) {
        const err = new Error(j?.message || j?.error || 'picker_token_failed');
        err.code = j?.error || String(res.status);
        throw err;
    }
    if (!j.api_key) {
        const err = new Error('The Google Picker API key is not configured. Ask your admin to add it at /admin/settings/google-calendar.');
        err.code = 'no_api_key';
        throw err;
    }
    return j;
}

/**
 * Open the Google Picker for a file kind. Resolves to { id, name, url } when
 * a file is picked, or null when the user closes/cancels. Rejects only on a
 * real setup error (not connected, no API key, network) so callers can show
 * the message.
 */
export async function openGoogleDrivePicker(kind) {
    const viewId = VIEW_BY_KIND[kind];
    if (!viewId) throw new Error('unknown picker kind: ' + kind);

    const [, cred] = await Promise.all([loadPickerApi(), fetchToken()]);
    const google = window.google;

    return new Promise((resolve) => {
        const view = new google.picker.DocsView(google.picker.ViewId[viewId])
            .setOwnedByMe(false)   // include files shared with the user
            .setIncludeFolders(false)
            .setSelectFolderEnabled(false);

        const builder = new google.picker.PickerBuilder()
            .addView(view)
            .setOAuthToken(cred.access_token)
            .setDeveloperKey(cred.api_key)
            .setCallback((data) => {
                const action = data[google.picker.Response.ACTION];
                if (action === google.picker.Action.PICKED) {
                    const doc = (data[google.picker.Response.DOCUMENTS] || [])[0] || {};
                    resolve({
                        id:   doc[google.picker.Document.ID] || '',
                        name: doc[google.picker.Document.NAME] || '',
                        url:  doc[google.picker.Document.URL] || '',
                    });
                } else if (action === google.picker.Action.CANCEL) {
                    resolve(null);
                }
            });

        if (cred.app_id) builder.setAppId(cred.app_id);

        builder.build().setVisible(true);
    });
}

export default openGoogleDrivePicker;
