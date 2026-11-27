/*
 * FRONTEND (FE) - API client.
 * The ONLY place where the browser talks to the backend. Every page calls
 * Api.get / post / put / del / upload, which send HTTP requests (fetch) to
 * the REST endpoints in /api/*.php and return the JSON response.
 */
const Api = (function () {
    // Works from any page: works out the project's root URL from this script's own URL.
    const root = document.currentScript.src.replace(/assets\/js\/api\.js.*$/, '');
    const base = root + 'api/';

    async function call(method, path, body) {
        const opts = { method: method, credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
        if (body instanceof FormData) {
            opts.body = body;                                   // file upload (multipart)
        } else if (body !== undefined) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(body);
        }
        const res = await fetch(base + path, opts);
        let data = null;
        try { data = await res.json(); } catch (e) { /* empty body */ }
        if (!res.ok) {
            const err = new Error((data && data.error) || 'Request failed (' + res.status + ')');
            err.status = res.status;
            throw err;
        }
        return data;
    }

    // Escape text before putting it into innerHTML (prevents script injection).
    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    // Makes sure someone is logged in with an allowed role; otherwise sends them away.
    async function requireUser(roles) {
        try {
            const data = await call('GET', 'session.php');
            const user = data.user;
            if (roles && roles.indexOf(user.role) === -1) {
                window.location.href = root + 'dashboards/' + user.role.toLowerCase() + '.html';
                return null;
            }
            localStorage.setItem('activeDashboard', user.role.toLowerCase() + '.html');
            return user;
        } catch (e) {
            window.location.href = root + 'index.html';
            return null;
        }
    }

    return {
        root: root,
        esc: esc,
        requireUser: requireUser,
        get: function (p) { return call('GET', p); },
        post: function (p, b) { return call('POST', p, b); },
        put: function (p, b) { return call('PUT', p, b); },
        del: function (p) { return call('DELETE', p); },
        upload: function (p, formData) { return call('POST', p, formData); }
    };
})();
