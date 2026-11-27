/*
 * FRONTEND (FE) - shared navigation bar behavior.
 *  - Logout button  -> DELETE api/session.php
 *  - Bell button    -> GET api/notifications.php (badge + list), PUT to mark read
 */
document.addEventListener('DOMContentLoaded', function () {
    const logout = document.getElementById('logoutBtn');
    if (logout) {
        logout.addEventListener('click', async function (e) {
            e.preventDefault();
            try { await Api.del('session.php'); } catch (err) { /* ignore */ }
            localStorage.removeItem('activeDashboard');
            window.location.href = Api.root + 'index.html';
        });
    }

    const bell = document.getElementById('navNotification');
    const badge = document.getElementById('navBadge');
    if (!bell || !badge) return;

    async function refreshBadge() {
        try {
            const data = await Api.get('notifications.php');
            badge.textContent = data.unread;
            badge.style.display = data.unread > 0 ? 'inline-block' : 'none';
            bell.dataset.items = JSON.stringify(data.notifications.slice(0, 5).map(function (n) { return n.message; }));
        } catch (err) { badge.style.display = 'none'; }
    }

    bell.addEventListener('click', async function (e) {
        e.preventDefault();
        const items = JSON.parse(bell.dataset.items || '[]');
        alert(items.length ? 'Notifications:\n\n- ' + items.join('\n- ') : 'No notifications yet.');
        try { await Api.put('notifications.php'); } catch (err) { /* ignore */ }
        if (items.length && confirm('Clear these notifications? (They are hidden but kept in the database.)')) {
            try { await Api.del('notifications.php'); } catch (err) { /* ignore */ }
        }
        refreshBadge();
    });
    refreshBadge();
});
