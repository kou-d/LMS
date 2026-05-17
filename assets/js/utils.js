/**
 * Utility functions for the Library Management System
 */

const Utils = {
    /**
     * Format a date string to Vietnamese locale
     */
    formatDate: function(dateStr) {
        if (!dateStr) return 'N/A';
        const d = new Date(dateStr);
        return d.toLocaleDateString('vi-VN');
    },

    /**
     * Get CSS classes for card status badges
     */
    getCardStatusClass: function(status) {
        switch (status) {
            case 'ACTIVE': return 'bg-emerald-100 text-emerald-800';
            case 'LOCKED': return 'bg-error-container text-on-error-container';
            case 'EXPIRED': return 'bg-surface-container-high text-on-surface-variant';
            case 'CANCELLED': return 'bg-error/10 text-error';
            default: return 'bg-outline/10 text-on-surface-variant';
        }
    },

    /**
     * Get text label for card status
     */
    getCardStatusText: function(status) {
        switch (status) {
            case 'ACTIVE': return 'ĐANG HOẠT ĐỘNG';
            case 'LOCKED': return 'BỊ KHÓA';
            case 'EXPIRED': return 'HẾT HẠN';
            case 'CANCELLED': return 'ĐÃ HỦY';
            default: return status || 'N/A';
        }
    },

    /**
     * Get CSS classes for borrowing history status
     */
    getHistoryStatusClass: function(status) {
        switch (status) {
            case 'BORROWING': return 'bg-tertiary-container text-on-tertiary-container';
            case 'RETURNED': return 'bg-surface-container-highest text-on-surface-variant';
            case 'LOST': return 'bg-error-container text-error';
            default: return 'bg-surface-container text-on-surface-variant';
        }
    },

    /**
     * Get text label for borrowing history status
     */
    getHistoryStatusText: function(status) {
        switch (status) {
            case 'BORROWING': return 'ĐANG MƯỢN';
            case 'RETURNED': return 'ĐÃ TRẢ';
            case 'LOST': return 'MẤT SÁCH';
            default: return status;
        }
    }
};

window.Utils = Utils;
