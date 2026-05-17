// assets/js/cart.js

const Cart = {
    async updateBadge() {
        const url = (typeof BASE_URL !== 'undefined' ? BASE_URL : '') + '/api/api_cart.php?action=get';
        const res = await fetch(url);
        const data = await res.json();
        const badge = document.getElementById('cart-badge');
        if (badge) {
            badge.innerText = data.total_items;
            badge.classList.toggle('hidden', data.total_items === 0);
        }
    },

    async add(bookId, title) {
        const formData = new FormData();
        formData.append('book_id', bookId);
        formData.append('title', title);

        try {
            const url = (typeof BASE_URL !== 'undefined' ? BASE_URL : '') + '/api/api_cart.php?action=add';
            const res = await fetch(url, {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            
            if (data.success) {
                this.updateBadge();
                alert(data.message);
            } else {
                alert(data.message);
            }
        } catch (err) {
            console.error("Lỗi thêm vào giỏ", err);
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    Cart.updateBadge();
});
