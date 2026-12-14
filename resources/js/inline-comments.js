/**
 * inline-comments.js
 * Quản lý mở bảng nhỏ inline Thảo luận / Bình luận trực tiếp trên trang bài viết
 * Hỗ trợ chuyển tab nhanh giữa "Thảo luận / Câu trả lời" và "Bình luận".
 */

export function initInlineComments() {
    // 1. Click nút trigger từ card footer ("Bình luận" hoặc "Xem thảo luận")
    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('[data-inline-discussion-trigger]');
        if (!trigger) return;

        event.preventDefault();
        const targetTab = trigger.dataset.inlineDiscussionTrigger; // 'comments' hoặc 'answers'
        const card = trigger.closest('.question-feed-card');
        if (!card) return;

        const panel = card.querySelector('[data-inline-comments-panel]');
        if (!panel) return;

        const isCurrentlyOpen = !panel.hidden;
        const currentActiveTab = panel.dataset.currentTab;

        // Nếu bảng đang mở và người dùng click lại chính nút tab đó -> đóng lại
        if (isCurrentlyOpen && currentActiveTab === targetTab) {
            closePanel(card, panel);
            return;
        }

        // Đánh dấu nút trigger nào đang active
        updateTriggerActiveStates(card, targetTab);

        // Mở panel
        panel.hidden = false;
        panel.dataset.currentTab = targetTab;

        // Nếu chưa load HTML thì fetch từ server
        if (!panel.dataset.loaded) {
            const commentsUrl = card.dataset.commentsUrl;
            if (!commentsUrl) return;

            panel.innerHTML = `
                <div class="icp__inner">
                    <div class="icp__loading">
                        <div class="icp__spinner"></div>
                        <span>Đang tải nội dung thảo luận...</span>
                    </div>
                </div>
            `;

            try {
                const response = await fetch(commentsUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                });

                if (!response.ok) {
                    throw new Error('Lỗi khi tải thảo luận');
                }

                const html = await response.text();
                panel.innerHTML = html;
                panel.dataset.loaded = 'true';

                // Kích hoạt đúng tab được chọn
                switchTab(panel, targetTab);
            } catch (err) {
                console.error(err);
                panel.innerHTML = `
                    <div class="icp__inner">
                        <div class="p-3 text-center text-xs text-red-500">
                            Không thể tải thảo luận. Vui lòng thử lại.
                        </div>
                    </div>
                `;
            }
        } else {
            // Đã load rồi -> chuyển ngay sang tab mong muốn
            switchTab(panel, targetTab);
        }
    });

    // 2. Click chuyển tab bên trong bảng nhỏ
    document.addEventListener('click', (event) => {
        const tabBtn = event.target.closest('[data-icp-tab]');
        if (!tabBtn) return;

        event.preventDefault();
        const tabName = tabBtn.dataset.icpTab;
        const panel = tabBtn.closest('[data-inline-comments-panel]');
        const card = tabBtn.closest('.question-feed-card');

        if (panel) {
            panel.dataset.currentTab = tabName;
            switchTab(panel, tabName);
        }
        if (card) {
            updateTriggerActiveStates(card, tabName);
        }
    });

    // 3. Nút đóng bảng (✕)
    document.addEventListener('click', (event) => {
        const closeBtn = event.target.closest('[data-icp-close]');
        if (!closeBtn) return;

        const card = closeBtn.closest('.question-feed-card');
        const panel = closeBtn.closest('[data-inline-comments-panel]');
        if (card && panel) {
            closePanel(card, panel);
        }
    });

    // 4. Submit form bình luận nhanh
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-icp-form]');
        if (!form) return;

        event.preventDefault();
        clearInlineError(form);

        const input = form.querySelector('input[name="body"]');
        const sendBtn = form.querySelector('button[type="submit"]');

        const card = form.closest('.question-feed-card');
        const panel = form.closest('[data-inline-comments-panel]');
        const list = panel ? panel.querySelector('[data-icp-list]') : null;
        const emptyNotice = panel ? panel.querySelector('[data-icp-empty-comments]') : null;

        if (sendBtn) {
            sendBtn.disabled = true;
            sendBtn.style.opacity = '0.6';
        }

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            if (!response.ok) {
                throw new Error(await extractServerError(response, 'Không thể gửi bình luận.'));
            }

            const data = await response.json();

            if (data.success && data.comment) {
                if (emptyNotice) emptyNotice.remove();

                const avatarHtml = data.comment.avatar_url
                    ? `<img src="${escapeHtml(data.comment.avatar_url)}" alt="${escapeHtml(data.comment.user_name)}" loading="lazy">`
                    : `<span>${escapeHtml(data.comment.avatar_letter)}</span>`;

                const commentEl = document.createElement('div');
                commentEl.className = 'icp__comment reveal is-visible';
                commentEl.id = `comment-${data.comment.id}`;
                commentEl.innerHTML = `
                    <div class="icp__comment-avatar">
                        ${avatarHtml}
                    </div>
                    <div class="icp__comment-body">
                        <div class="icp__comment-bubble">
                            <div class="icp__comment-head">
                                <a href="${escapeHtml(data.comment.user_url)}" class="icp__comment-author">${escapeHtml(data.comment.user_name)}</a>
                                <span class="icp__comment-time">Vừa xong</span>
                            </div>
                            <p class="icp__comment-text">${escapeHtml(data.comment.body)}</p>
                        </div>
                    </div>
                `;

                if (list) {
                    list.appendChild(commentEl);
                    list.scrollTop = list.scrollHeight;
                }

                updateCommentCounts(card, panel);
                if (input) {
                    input.value = '';
                    input.focus();
                }
            }
        } catch (error) {
            console.error(error);
            showInlineError(form, error.message || 'Có lỗi xảy ra khi gửi bình luận.');
        } finally {
            if (sendBtn) {
                sendBtn.disabled = false;
                sendBtn.style.opacity = '1';
            }
        }
    });

    // 5. Submit form câu trả lời / thảo luận nhanh
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-icp-answer-form]');
        if (!form) return;

        event.preventDefault();
        clearInlineError(form);

        const textarea = form.querySelector('textarea[name="body"]');
        const sendBtn = form.querySelector('button[type="submit"]');

        const card = form.closest('.question-feed-card');
        const panel = form.closest('[data-inline-comments-panel]');
        const list = panel ? panel.querySelector('[data-icp-answers-list]') : null;
        const emptyNotice = panel ? panel.querySelector('[data-icp-empty-answers]') : null;

        if (sendBtn) {
            sendBtn.disabled = true;
            sendBtn.style.opacity = '0.6';
        }

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            if (!response.ok) {
                throw new Error(await extractServerError(response, 'Không thể gửi câu trả lời.'));
            }

            const data = await response.json();

            if (data.success && data.answer) {
                if (emptyNotice) emptyNotice.remove();

                const avatarHtml = data.answer.avatar_url
                    ? `<img src="${escapeHtml(data.answer.avatar_url)}" alt="${escapeHtml(data.answer.user_name)}" loading="lazy">`
                    : `<span>${escapeHtml(data.answer.avatar_letter)}</span>`;

                const answerEl = document.createElement('div');
                answerEl.className = 'icp__answer-item reveal is-visible';
                answerEl.id = `answer-${data.answer.id}`;
                answerEl.innerHTML = `
                    <div class="icp__answer-side">
                        <div class="icp__comment-avatar">
                            ${avatarHtml}
                        </div>
                        <span class="icp__answer-score">★ 0</span>
                    </div>
                    <div class="icp__answer-main">
                        <div class="icp__answer-head">
                            <a href="${escapeHtml(data.answer.user_url)}" class="icp__comment-author">${escapeHtml(data.answer.user_name)}</a>
                            <span class="icp__comment-time">Vừa xong</span>
                        </div>
                        <div class="icp__answer-body">
                            ${data.answer.rendered_body || `<p>${escapeHtml(data.answer.body)}</p>`}
                        </div>
                    </div>
                `;

                if (list) {
                    list.appendChild(answerEl);
                    list.scrollTop = list.scrollHeight;
                }

                updateAnswerCounts(card, panel);
                if (textarea) textarea.value = '';
            }
        } catch (error) {
            console.error(error);
            showInlineError(form, error.message || 'Có lỗi xảy ra khi gửi câu trả lời.');
        } finally {
            if (sendBtn) {
                sendBtn.disabled = false;
                sendBtn.style.opacity = '1';
            }
        }
    });
}

async function extractServerError(response, fallback) {
    const errData = await response.json().catch(() => ({}));
    if (errData.errors) {
        const firstField = Object.values(errData.errors)[0];
        if (Array.isArray(firstField) && firstField[0]) {
            return firstField[0];
        }
    }
    return errData.message || fallback;
}

function showInlineError(form, message) {
    let errorEl = form.querySelector('[data-icp-error]');
    if (!errorEl) {
        errorEl = document.createElement('p');
        errorEl.setAttribute('data-icp-error', '');
        errorEl.setAttribute('role', 'alert');
        errorEl.className = 'mt-1.5 text-xs font-medium text-red-600 dark:text-red-400';
        form.appendChild(errorEl);
    }
    errorEl.textContent = message;
}

function clearInlineError(form) {
    form.querySelector('[data-icp-error]')?.remove();
}

function switchTab(panel, tabName) {
    if (!panel) return;

    // Cập nhật tab buttons
    const tabBtns = panel.querySelectorAll('[data-icp-tab]');
    tabBtns.forEach((btn) => {
        const isActive = btn.dataset.icpTab === tabName;
        btn.classList.toggle('is-active', isActive);
        btn.setAttribute('aria-selected', String(isActive));
    });

    // Cập nhật tab contents
    const contents = panel.querySelectorAll('[data-icp-panel]');
    contents.forEach((content) => {
        const isActive = content.dataset.icpPanel === tabName;
        content.classList.toggle('is-active', isActive);
    });

    // Auto-focus input tương ứng
    setTimeout(() => {
        if (tabName === 'comments') {
            const input = panel.querySelector('.icp__input');
            if (input) input.focus();
        } else if (tabName === 'answers') {
            const textarea = panel.querySelector('.icp__textarea');
            if (textarea) textarea.focus();
        }
    }, 50);
}

function updateTriggerActiveStates(card, activeTab) {
    if (!card) return;
    const triggers = card.querySelectorAll('[data-inline-discussion-trigger]');
    triggers.forEach((trigger) => {
        const isMatch = trigger.dataset.inlineDiscussionTrigger === activeTab;
        trigger.setAttribute('aria-expanded', String(isMatch));
    });
}

function closePanel(card, panel) {
    if (panel) {
        panel.hidden = true;
        panel.dataset.currentTab = '';
    }
    if (card) {
        const triggers = card.querySelectorAll('[data-inline-discussion-trigger]');
        triggers.forEach((t) => t.setAttribute('aria-expanded', 'false'));
    }
}

function updateCommentCounts(card, panel) {
    if (!card || !panel) return;
    const count = panel.querySelectorAll('.icp__comment').length;

    // Header badge
    const headerCount = panel.querySelector('[data-icp-comments-count]');
    if (headerCount) headerCount.textContent = count;

    // Trigger badge
    const triggerBadge = card.querySelector('[data-trigger-comments-count]');
    if (triggerBadge) triggerBadge.textContent = count;
}

function updateAnswerCounts(card, panel) {
    if (!card || !panel) return;
    const count = panel.querySelectorAll('.icp__answer-item').length;

    // Header tab badge
    const headerCount = panel.querySelector('[data-icp-answers-count]');
    if (headerCount) headerCount.textContent = count;

    // Trigger badge
    const triggerBadge = card.querySelector('[data-trigger-answers-count]');
    if (triggerBadge) triggerBadge.textContent = count;
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
