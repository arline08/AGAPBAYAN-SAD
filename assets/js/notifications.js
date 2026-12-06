
document.addEventListener('DOMContentLoaded', function () {

    const toggle = document.getElementById('notificationToggle');
    const dropdown = document.getElementById('notificationDropdown');
    const badge = document.getElementById('notificationBadge');
    const list = document.getElementById('notificationList');
    const count = document.getElementById('notificationCount');
    const markAll = document.getElementById('markAllNotificationsRead');

    if (!toggle || !dropdown || !badge || !list) return;

    const base = window.APP_BASE_URL || '';

    function timeLabel(dateValue) {
        const date = new Date(dateValue.replace(' ', 'T'));

        if (isNaN(date.getTime())) return dateValue;

        return date.toLocaleString();
    }

    async function loadNotifications() {
        try {
            const response = await fetch(
                base + '/api/notifications.php',
                { cache: 'no-store' }
            );

            if (!response.ok) throw new Error('Request failed');

            const data = await response.json();

            if (!data.success) throw new Error('Unable to load');

            badge.textContent = data.unread > 99 ? '99+' : data.unread;
            badge.hidden = data.unread <= 0;

            count.textContent = data.unread > 0
                ? data.unread + ' unread notifications'
                : 'You are all caught up';

            list.replaceChildren();

            if (!data.notifications.length) {
                const empty = document.createElement('div');
                empty.className = 'notification-empty';

                const message = document.createElement('p');
                message.textContent = 'No notifications yet.';

                empty.appendChild(message);
                list.appendChild(empty);
                return;
            }

            data.notifications.forEach(notification => {

                const item = document.createElement('a');
                item.className = 'notification-item';

                if (Number(notification.is_read) === 0) {
                    item.classList.add('unread');
                }

                const icon = document.createElement('div');
                icon.className = 'notification-icon';

                const iconElement = document.createElement('i');
                iconElement.className =
                    notification.type === 'new_report'
                        ? 'fa-solid fa-file-circle-plus'
                        : 'fa-solid fa-clipboard-check';

                icon.appendChild(iconElement);

                const content = document.createElement('div');
                content.className = 'notification-content';

                const title = document.createElement('strong');
                title.textContent = notification.title;

                const message = document.createElement('p');
                message.textContent = notification.message;

                const date = document.createElement('small');
                date.textContent = timeLabel(notification.created_at);

                content.append(title, message, date);
                item.append(icon, content);

                item.href = notification.link || base + '/health-reports.php';

                item.addEventListener('click', async function (event) {
                    event.preventDefault();

                    try {
                        const body = new URLSearchParams({
                            action: 'read_one',
                            notification_id: notification.id,
                            csrf_token: window.notificationCsrf
                        });

                        await fetch(base + '/api/notification-action.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded'
                            },
                            body: body.toString()
                        });

                    } catch (error) {
                        console.error('Unable to mark notification as read:', error);
                    }

                    window.location.href = item.href;
                });

                list.appendChild(item);
            });

        } catch (error) {
            console.error('Notification error:', error);
            list.textContent = 'Unable to load notifications.';
        }
    }

    toggle.addEventListener('click', function () {
        const isHidden = dropdown.hidden;

        dropdown.hidden = !isHidden;
        toggle.setAttribute('aria-expanded', String(isHidden));

        if (isHidden) {
            loadNotifications();
        }
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('#notificationWrapper')) {
            dropdown.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        }
    });

    if (markAll) {
        markAll.addEventListener('click', async function () {

            const body = new URLSearchParams({
                action: 'read_all',
                csrf_token: window.notificationCsrf
            });

            try {
                const response = await fetch(base + '/api/notification-action.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: body.toString()
                });

                const data = await response.json();

                if (data.success) {
                    loadNotifications();
                }

            } catch (error) {
                console.error('Mark all as read error:', error);
            }
        });
    }

    loadNotifications();

    setInterval(loadNotifications, 30000);

});
