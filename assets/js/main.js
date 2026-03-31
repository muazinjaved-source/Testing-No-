/**
 * main.js
 * Core JavaScript for the B2B Dropshipping Platform
 */

document.addEventListener('DOMContentLoaded', function() {
    // Sidebar Toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const wrapper = document.querySelector('.wrapper');
    
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            wrapper.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebarCollapsed', wrapper.classList.contains('sidebar-collapsed'));
        });
    }
    
    // Restore Sidebar State
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
        wrapper.classList.add('sidebar-collapsed');
    }

    // Notification Polling
    const notificationBadge = document.getElementById('notificationBadge');
    const notificationList = document.getElementById('notificationList');
    
    function fetchNotifications() {
        fetch('/api/get_notifications.php')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Update Badge
                    if (data.unread_count > 0) {
                        notificationBadge.innerText = data.unread_count;
                        notificationBadge.style.display = 'block';
                    } else {
                        notificationBadge.style.display = 'none';
                    }
                    
                    // Update List
                    if (data.notifications.length > 0) {
                        let html = '';
                        data.notifications.forEach(notif => {
                            html += `
                                <li>
                                    <a class="dropdown-item p-3 ${notif.is_read == 0 ? 'bg-primary bg-opacity-10' : ''}" href="#">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <div class="notification-icon bg-${notif.type} bg-opacity-20 text-${notif.type} rounded-circle p-2">
                                                    <i class="fas ${getIconForType(notif.type)}"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <p class="mb-0 fw-bold text-white small">${notif.title}</p>
                                                <p class="mb-0 text-secondary smaller">${notif.message}</p>
                                                <p class="mb-0 text-secondary smaller mt-1">${notif.time_ago}</p>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                            `;
                        });
                        notificationList.innerHTML = html;
                    } else {
                        notificationList.innerHTML = '<li><p class="dropdown-item text-center py-3 text-secondary mb-0">No notifications</p></li>';
                    }
                }
            })
            .catch(error => console.error('Error fetching notifications:', error));
    }

    function getIconForType(type) {
        switch(type) {
            case 'success': return 'fa-check-circle';
            case 'warning': return 'fa-exclamation-triangle';
            case 'danger': return 'fa-times-circle';
            default: return 'fa-info-circle';
        }
    }

    // Initial fetch and set interval
    if (notificationBadge) {
        fetchNotifications();
        setInterval(fetchNotifications, 30000); // Poll every 30 seconds
        
        // Mark as read when dropdown opened
        const notificationDropdown = document.getElementById('notificationDropdown');
        if (notificationDropdown) {
            notificationDropdown.addEventListener('show.bs.dropdown', function () {
                if (parseInt(notificationBadge.innerText) > 0) {
                    fetch('/api/mark_notifications_read.php')
                        .then(() => {
                            notificationBadge.style.display = 'none';
                            notificationBadge.innerText = '0';
                        });
                }
            });
        }
    }

    // Tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
