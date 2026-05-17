/**
 * Main UI Logic for the Library Management System
 * Centralized script for handling common UI interactions like dropdowns.
 */

$(document).ready(function() {
    // 1. User Menu Dropdown Toggle
    const $userMenuBtn = $('#user-menu-button');
    const $userDropdown = $('#user-dropdown');
    const $dropdownIcon = $('#dropdown-icon');

    if ($userMenuBtn.length && $userDropdown.length) {
        $userMenuBtn.on('click', function(e) {
            e.stopPropagation();
            $userDropdown.toggleClass('hidden');
            
            // Rotate icon if it exists
            if ($dropdownIcon.length) {
                if (!$userDropdown.hasClass('hidden')) {
                    $dropdownIcon.css('transform', 'rotate(180deg)');
                } else {
                    $dropdownIcon.css('transform', 'rotate(0deg)');
                }
            }
        });
    }

    // 2. Notification Dropdown Toggle (if not handled elsewhere)
    // Most pages handle this inline for now, but we can centralize it here if needed.
    // Note: If a page has its own notification logic, it should stop propagation.

    // 3. Close all dropdowns when clicking outside
    $(window).on('click', function() {
        if ($userDropdown.length) {
            $userDropdown.addClass('hidden');
            if ($dropdownIcon.length) $dropdownIcon.css('transform', 'rotate(0deg)');
        }
        
        const $notifDropdown = $('#notification-dropdown');
        if ($notifDropdown.length) {
            $notifDropdown.addClass('hidden');
        }
    });

    // Prevent clicks inside dropdowns from closing them
    $userDropdown.on('click', function(e) { e.stopPropagation(); });
    $('#notification-dropdown').on('click', function(e) { e.stopPropagation(); });

    // 4. Generic Toggle Detail Helper
    window.toggleDetail = function(id) {
        $('#detail-' + id).toggleClass('hidden');
    };
});
