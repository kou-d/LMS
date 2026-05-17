/**
 * Admin Card Management Logic
 */

const CardManager = {
    currentSelectedReaderId: null,
    currentReaderStatus: null,
    currentCardPage: 1,
    cardSearchTimeout: null,

    init: function() {
        this.fetchCards(1);
        
        const searchInput = document.getElementById('readerSearchInput');
        const searchResults = document.getElementById('searchResults');
        
        if (searchInput) {
            searchInput.addEventListener('input', () => {
                const q = searchInput.value.trim();
                if (q.length < 2) {
                    searchResults.classList.add('hidden');
                    return;
                }

                fetch(`api_card_manage.php?action=search&q=${encodeURIComponent(q)}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            if (data.results.length > 0) {
                                searchResults.innerHTML = data.results.map(u => `
                                    <div class="p-4 hover:bg-primary/5 cursor-pointer flex items-center gap-4 border-b border-outline-variant/20 last:border-0 transition-colors" onclick="CardManager.selectReader(${u.id})">
                                        <img src="${u.avatar ? '../../assets/img/uploads/' + u.avatar : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(u.full_name) + '&background=random'}" class="w-10 h-10 rounded-full object-cover shadow-sm"/>
                                        <div class="flex-grow">
                                            <p class="text-sm font-bold text-on-surface">${u.full_name}</p>
                                            <p class="text-[11px] text-on-surface-variant font-medium">${u.reader_code || 'CHƯA CÓ MÃ'}</p>
                                        </div>
                                        <span class="text-[10px] font-bold px-3 py-1 rounded-full ${Utils.getCardStatusClass(u.card_status)}">${Utils.getCardStatusText(u.card_status)}</span>
                                    </div>
                                `).join('');
                                searchResults.classList.remove('hidden');
                            } else {
                                searchResults.innerHTML = '<div class="p-6 text-center text-on-surface-variant text-sm italic">Không tìm thấy kết quả nào phù hợp</div>';
                                searchResults.classList.remove('hidden');
                            }
                        }
                    });
            });

            document.addEventListener('click', e => {
                if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                    searchResults.classList.add('hidden');
                }
            });
        }
    },

    switchTab: function(tab) {
        const listTab = document.getElementById('tabContentList');
        const historyTab = document.getElementById('tabContentHistory');
        const listBtn = document.getElementById('tabBtnList');
        const historyBtn = document.getElementById('tabBtnHistory');
        const searchWrapper = document.getElementById('listSearchWrapper');

        if (tab === 'list') {
            listTab.classList.remove('hidden');
            historyTab.classList.add('hidden');
            listBtn.classList.add('border-primary', 'text-primary');
            listBtn.classList.remove('border-transparent', 'text-on-surface-variant');
            historyBtn.classList.add('border-transparent', 'text-on-surface-variant');
            historyBtn.classList.remove('border-primary', 'text-primary');
            searchWrapper.classList.remove('invisible');
        } else {
            listTab.classList.add('hidden');
            historyTab.classList.remove('hidden');
            historyBtn.classList.add('border-primary', 'text-primary');
            historyBtn.classList.remove('border-transparent', 'text-on-surface-variant');
            listBtn.classList.add('border-transparent', 'text-on-surface-variant');
            listBtn.classList.remove('border-primary', 'text-primary');
            searchWrapper.classList.add('invisible');
        }
    },

    debouncedFetchCards: function() {
        clearTimeout(this.cardSearchTimeout);
        this.cardSearchTimeout = setTimeout(() => {
            this.fetchCards(1);
        }, 400);
    },

    fetchCards: function(page = 1) {
        const qInput = document.getElementById('cardListSearch');
        const q = qInput ? qInput.value.trim() : '';
        this.currentCardPage = page;
        
        const tbody = document.getElementById('cardListBody');
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-20 text-center"><div class="flex flex-col items-center gap-2 text-on-surface-variant"><span class="material-symbols-outlined animate-spin text-4xl">refresh</span><p>Đang tải danh sách...</p></div></td></tr>';

            fetch(`api_card_manage.php?action=list&page=${page}&q=${encodeURIComponent(q)}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        this.renderCardTable(data.results);
                        this.renderPagination(data.pagination);
                    }
                });
        }
    },

    renderCardTable: function(cards) {
        const tbody = document.getElementById('cardListBody');
        if (cards.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-20 text-center text-on-surface-variant opacity-50 italic">Không tìm thấy thẻ nào</td></tr>';
            return;
        }

        tbody.innerHTML = cards.map(c => `
            <tr class="hover:bg-surface-container-low transition-colors group cursor-pointer" onclick="CardManager.selectReader(${c.id}, false)">
                <td class="px-4 py-4">
                    <div class="flex items-center gap-3">
                        <img src="${c.avatar ? '../../assets/img/uploads/' + c.avatar : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(c.full_name) + '&background=random'}" class="w-10 h-10 rounded-full object-cover shadow-sm"/>
                        <div>
                            <p class="text-sm font-bold text-on-surface group-hover:text-primary transition-colors">${c.full_name}</p>
                            <p class="text-[11px] text-on-surface-variant">${c.reader_code || 'Chưa cấp mã'}</p>
                        </div>
                    </div>
                </td>
                <td class="px-4 py-4 text-sm font-medium text-on-surface-variant font-mono">${c.card_number || '---'}</td>
                <td class="px-4 py-4 text-sm text-on-surface">${c.card_expiry_date ? Utils.formatDate(c.card_expiry_date) : '<span class="text-error font-bold">Chưa cấp</span>'}</td>
                <td class="px-4 py-4">
                    <span class="text-[10px] font-bold px-3 py-1 rounded-full ${Utils.getCardStatusClass(c.card_status)}">${Utils.getCardStatusText(c.card_status)}</span>
                </td>
                <td class="px-4 py-4 text-right">
                    <button class="w-8 h-8 rounded-full hover:bg-primary/10 text-on-surface-variant hover:text-primary transition-all inline-flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]">edit_square</span>
                    </button>
                </td>
            </tr>
        `).join('');
    },

    renderPagination: function(p) {
        const container = document.getElementById('cardPagination');
        if (!container) return;

        if (p.pages <= 1) {
            container.innerHTML = `<span class="text-xs text-on-surface-variant italic">Hiển thị ${p.total} thẻ</span>`;
            return;
        }

        let html = `<span class="text-xs text-on-surface-variant font-medium">Trang ${p.page} / ${p.pages} (${p.total} thẻ)</span>`;
        html += `<div class="flex items-center gap-1">`;
        
        html += `<button onclick="CardManager.fetchCards(${p.page - 1})" ${p.page <= 1 ? 'disabled' : ''} class="w-8 h-8 rounded-lg flex items-center justify-center border border-outline-variant hover:bg-surface-container-high disabled:opacity-30 transition-all">
            <span class="material-symbols-outlined text-sm">chevron_left</span>
        </button>`;

        html += `<button onclick="CardManager.fetchCards(${p.page + 1})" ${p.page >= p.pages ? 'disabled' : ''} class="w-8 h-8 rounded-lg flex items-center justify-center border border-outline-variant hover:bg-surface-container-high disabled:opacity-30 transition-all">
            <span class="material-symbols-outlined text-sm">chevron_right</span>
        </button>`;

        html += `</div>`;
        container.innerHTML = html;
    },

    selectReader: function(id, autoSwitchTab = true) {
        this.currentSelectedReaderId = id;
        document.getElementById('searchResults').classList.add('hidden');
        const qInput = document.getElementById('readerSearchInput');
        if (qInput) qInput.value = '';
        
        if (autoSwitchTab) {
            this.switchTab('history');
        }

        fetch(`api_card_manage.php?action=details&id=${id}`)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const u = data.user;
                    this.currentReaderStatus = u.card_status;
                    
                    document.getElementById('noReaderSelected').classList.add('hidden');
                    document.getElementById('readerDetailContainer').classList.remove('hidden');
                    
                    document.getElementById('readerName').textContent = u.full_name;
                    document.getElementById('readerEmail').textContent = u.email || 'Không có email';
                    document.getElementById('readerCode').textContent = u.reader_code || 'RD-NEW';
                    document.getElementById('readerAvatar').src = u.avatar ? '../../assets/img/uploads/' + u.avatar : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(u.full_name) + '&background=random';
                    
                    const badge = document.getElementById('cardStatusBadge');
                    badge.className = `px-2.5 py-0.5 rounded-full font-label-sm text-label-sm font-bold ${Utils.getCardStatusClass(u.card_status)}`;
                    badge.textContent = Utils.getCardStatusText(u.card_status);
                    
                    document.getElementById('issuedDate').textContent = Utils.formatDate(u.card_issued_date);
                    document.getElementById('expiryDate').textContent = Utils.formatDate(u.card_expiry_date);
                    
                    const lockBtn = document.getElementById('lockUnlockBtn');
                    const lockIcon = document.getElementById('lockIcon');
                    const lockText = document.getElementById('lockText');
                    if (u.card_status === 'LOCKED') {
                        lockIcon.textContent = 'lock_open';
                        lockText.textContent = 'Mở khóa thẻ';
                        lockBtn.className = "flex flex-col items-center justify-center gap-1 py-4 bg-emerald-100 text-emerald-800 rounded-xl font-label-md text-label-md hover:bg-emerald-200 transition-all group";
                    } else {
                        lockIcon.textContent = 'lock';
                        lockText.textContent = 'Khóa thẻ';
                        lockBtn.className = "flex flex-col items-center justify-center gap-1 py-4 bg-surface-container-high text-on-surface rounded-xl font-label-md text-label-md hover:bg-surface-container-highest transition-all group";
                    }
                    
                    const historyBody = document.getElementById('historyBody');
                    document.getElementById('readerHistoryLabel').textContent = `Lịch sử của: ${u.full_name}`;
                    
                    if (data.history.length > 0) {
                        historyBody.innerHTML = data.history.map(h => `
                            <tr class="hover:bg-surface-container-low transition-colors">
                                <td class="px-4 py-4 text-sm text-on-surface font-medium">${Utils.formatDate(h.borrow_date)}</td>
                                <td class="px-4 py-4">
                                    <p class="text-sm text-primary font-bold">${h.title}</p>
                                    <p class="text-[11px] text-on-surface-variant uppercase">Mã: ${h.trans_status}</p>
                                </td>
                                <td class="px-4 py-4 text-sm text-on-surface">${Utils.formatDate(h.due_date)}</td>
                                <td class="px-4 py-4 text-sm">
                                    <span class="${Utils.getHistoryStatusClass(h.detail_status)} px-3 py-1 rounded-full text-[11px] font-bold">
                                        ${Utils.getHistoryStatusText(h.detail_status)}
                                    </span>
                                </td>
                            </tr>
                        `).join('');
                    } else {
                        historyBody.innerHTML = '<tr><td colspan="4" class="px-4 py-20 text-center text-on-surface-variant italic">Độc giả này chưa có bất kỳ giao dịch mượn trả nào.</td></tr>';
                    }
                }
            });
    },

    toggleLock: function() {
        const type = (this.currentReaderStatus === 'LOCKED') ? 'UNLOCK' : 'LOCK';
        this.cardAction(type);
    },

    cardAction: function(type) {
        if (!this.currentSelectedReaderId) return;
        
        let confirmMsg = "Bạn có chắc chắn muốn thực hiện hành động này?";
        if(type === 'RENEW') confirmMsg = "Xác nhận gia hạn thêm 1 năm cho thẻ này?";
        if(type === 'CANCEL') confirmMsg = "CẢNH BÁO: Hủy thẻ sẽ khiến độc giả không thể mượn sách. Bạn chắc chắn chứ?";

        if (!confirm(confirmMsg)) return;

        const fd = new FormData();
        fd.append('action', 'card_action');
        fd.append('id', this.currentSelectedReaderId);
        fd.append('type', type);

        fetch('api_card_manage.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    this.selectReader(this.currentSelectedReaderId, false);
                    this.fetchCards(this.currentCardPage);
                } else {
                    alert(data.message);
                }
            });
    },

    runExpiryReminder: function(event) {
        if (!confirm('Hệ thống sẽ quét toàn bộ độc giả và gửi email nhắc nhở cho những ai có thẻ hết hạn trong 3 ngày tới. Tiếp tục?')) return;
        
        const btn = event.currentTarget;
        const originalContent = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-outlined text-[18px] animate-spin">refresh</span> Đang xử lý...';

        fetch('cron_card_expiry_reminder.php')
            .then(r => r.text())
            .then(text => {
                alert(text);
                btn.disabled = false;
                btn.innerHTML = originalContent;
                this.fetchCards(1);
            })
            .catch(err => {
                alert('Lỗi khi thực hiện gửi thông báo.');
                btn.disabled = false;
                btn.innerHTML = originalContent;
            });
    }
};

window.CardManager = CardManager;
document.addEventListener('DOMContentLoaded', () => CardManager.init());
