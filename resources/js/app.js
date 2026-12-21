import './bootstrap';
import './animations';
import './question-search-suggestions';
import { initInlineComments } from './inline-comments';
import hljs from 'highlight.js/lib/common';
import 'highlight.js/styles/atom-one-dark.css';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();
initInlineComments();

const themeButtons = document.querySelectorAll('[data-theme-toggle]');

function applyTheme(theme) {
    const isDark = theme === 'dark';
    document.documentElement.dataset.theme = isDark ? 'dark' : 'light';

    themeButtons.forEach((button) => {
        button.setAttribute('aria-pressed', String(isDark));
        button.setAttribute('aria-label', isDark ? 'Bật giao diện sáng' : 'Bật giao diện tối');
        const label = button.querySelector('[data-theme-label]');
        if (label) {
            label.textContent = isDark ? 'Giao diện sáng' : 'Giao diện tối';
        }
    });
}

applyTheme(document.documentElement.dataset.theme || 'light');

themeButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        applyTheme(nextTheme);

        try {
            localStorage.setItem('forum-theme', nextTheme);
        } catch (error) {
            console.error('Không thể lưu lựa chọn giao diện.', error);
        }
    });
});

function updateVoteButtons(form, userVote) {
    const activeVote = Number(userVote) || 0;
    const upButton = form.querySelector('button[name="value"][value="1"]');
    const downButton = form.querySelector('button[name="value"][value="-1"]');

    [[upButton, 1, 'is-active-up'], [downButton, -1, 'is-active-down']].forEach(([button, value, activeClass]) => {
        if (!(button instanceof HTMLButtonElement)) return;

        const isActive = activeVote === value;
        button.classList.toggle(activeClass, isActive);
        button.setAttribute('aria-pressed', String(isActive));
        button.title = isActive
            ? 'Bấm lại để hủy bình chọn'
            : (value === 1 ? 'Hữu ích (+1)' : 'Chưa hữu ích (-1)');
    });
}

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-vote-form]');
    if (!form) return;

    const button = event.submitter;
    if (!(button instanceof HTMLButtonElement)) return;

    event.preventDefault();
    if (form.dataset.submitting === 'true') return;

    const buttons = Array.from(form.querySelectorAll('button[name="value"]'));
    const score = form.querySelector('[data-vote-score]');
    if (!score) return;

    const feedback = form.querySelector('[data-vote-feedback]');
    const previousScore = Number(score.textContent || 0);
    const previousVote = Number(form.querySelector('button[aria-pressed="true"]')?.value || 0);
    const requestedVote = Number(button.value);
    const nextVote = previousVote === requestedVote ? 0 : requestedVote;
    const originalButtonContent = button.innerHTML;
    const formData = new FormData(form);

    form.dataset.submitting = 'true';
    formData.set('value', button.value);
    buttons.forEach((voteButton) => {
        voteButton.disabled = true;
    });
    button.setAttribute('aria-busy', 'true');
    button.innerHTML = '<svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>';

    score.textContent = String(previousScore + nextVote - previousVote);
    updateVoteButtons(form, nextVote);
    if (feedback) {
        feedback.className = 'sr-only';
        feedback.textContent = '';
    }

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: formData,
            credentials: 'same-origin',
        });
        let result;

        try {
            result = await response.json();
        } catch {
            throw new Error('Không nhận được phản hồi hợp lệ từ máy chủ.');
        }

        if (!response.ok) {
            throw new Error(result.message || 'Không thể cập nhật bình chọn.');
        }

        if (!Number.isFinite(Number(result.score))) {
            throw new Error('Máy chủ trả về điểm bình chọn không hợp lệ.');
        }

        score.textContent = String(result.score);
        updateVoteButtons(form, result.user_vote);
        if (feedback && result.is_suspicious) {
            feedback.className = 'max-w-[120px] text-[10px] leading-tight text-amber-700 dark:text-amber-300';
            feedback.textContent = result.message || 'Phiếu đang chờ kiểm duyệt và chưa được tính điểm.';
        }
    } catch (error) {
        score.textContent = String(previousScore);
        updateVoteButtons(form, previousVote);
        if (feedback) {
            feedback.className = 'text-[10px] leading-tight text-rose-600 dark:text-rose-400';
            feedback.textContent = error instanceof TypeError
                ? 'Không thể kết nối. Bình chọn đã được hoàn tác.'
                : (error instanceof Error ? error.message : 'Bình chọn thất bại. Đã hoàn tác thao tác.');
        }
    } finally {
        buttons.forEach((voteButton) => {
            voteButton.disabled = false;
        });
        button.removeAttribute('aria-busy');
        button.innerHTML = originalButtonContent;
        delete form.dataset.submitting;
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('form[data-accept-form]')) return;

    const button = form.querySelector('button[type="submit"]');
    if (!(button instanceof HTMLButtonElement)) return;

    event.preventDefault();
    if (form.dataset.submitting === 'true') return;

    form.dataset.submitting = 'true';
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new FormData(form),
            credentials: 'same-origin',
        });

        const result = await response.json();
        if (!response.ok || !('accepted_answer_id' in result)) {
            throw new Error(result.message || 'Không thể cập nhật đáp án đúng.');
        }

        const acceptedId = result.accepted_answer_id !== null ? String(result.accepted_answer_id) : null;

        document.querySelectorAll('form[data-accept-form]').forEach((acceptForm) => {
            const isAccepted = acceptedId !== null && acceptForm.dataset.answerId === acceptedId;
            const acceptBtn = acceptForm.querySelector('.post-accept-pill');
            const acceptLabel = acceptForm.querySelector('[data-accept-label]');
            const card = acceptForm.closest('.post-card');
            const contentWrap = card?.querySelector('.post-content-wrap');

            card?.classList.toggle('post-card--accepted', isAccepted);
            contentWrap?.classList.toggle('is-accepted', isAccepted);
            if (acceptBtn) {
                acceptBtn.classList.toggle('is-accepted', isAccepted);
                acceptBtn.setAttribute('aria-pressed', String(isAccepted));
                acceptBtn.setAttribute(
                    'aria-label',
                    isAccepted ? 'Bỏ chọn đáp án đúng' : 'Chọn câu trả lời này làm đáp án đúng',
                );
                acceptBtn.setAttribute(
                    'title',
                    isAccepted
                        ? 'Bỏ đánh dấu câu trả lời này là đáp án đúng'
                        : 'Đánh dấu câu trả lời này là đáp án đúng cho câu hỏi của bạn.',
                );
            }
            if (acceptLabel) {
                acceptLabel.textContent = isAccepted ? 'Đã chọn đáp án' : 'Chọn đáp án đúng';
            }
        });

        const resolvedBadge = document.querySelector('[data-answers-resolved-badge]');
        if (resolvedBadge instanceof HTMLElement) {
            resolvedBadge.hidden = acceptedId === null;
        }
        const subtitle = document.querySelector('[data-answers-subtitle]');
        if (subtitle instanceof HTMLElement) {
            subtitle.textContent = acceptedId !== null
                ? 'Đã có câu trả lời được chấp nhận'
                : 'Cùng trao đổi và chia sẻ lời giải';
        }
    } catch (error) {
        console.error(error);
    } finally {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        delete form.dataset.submitting;
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('form[data-bookmark-form]')) return;

    const button = form.querySelector('button[type="submit"]');
    const label = button?.querySelector('[data-bookmark-label]');
    const feedback = form.querySelector('[data-bookmark-feedback]');
    const storeAction = form.dataset.bookmarkStoreAction;
    const destroyAction = form.dataset.bookmarkDestroyAction;
    const savedLabel = form.dataset.bookmarkSavedLabel;
    const unsavedLabel = form.dataset.bookmarkUnsavedLabel;
    if (
        !(button instanceof HTMLButtonElement)
        || !(label instanceof HTMLElement)
        || !(feedback instanceof HTMLElement)
        || !storeAction
        || !destroyAction
        || !savedLabel
        || !unsavedLabel
    ) {
        console.error('Không thể xử lý nút lưu do thiếu dữ liệu giao diện.');
        return;
    }

    event.preventDefault();
    if (form.dataset.submitting === 'true') return;

    form.dataset.submitting = 'true';
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    feedback.className = 'sr-only';
    feedback.textContent = '';

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new FormData(form),
            credentials: 'same-origin',
        });
        let result;

        try {
            result = await response.json();
        } catch {
            throw new Error('Không nhận được phản hồi hợp lệ từ máy chủ.');
        }

        if (!response.ok || typeof result.saved !== 'boolean') {
            throw new Error(result.message || 'Không thể cập nhật mục đã lưu.');
        }

        button.classList.toggle('bookmark-button--saved', result.saved);
        button.setAttribute('aria-pressed', String(result.saved));
        label.textContent = result.saved ? savedLabel : unsavedLabel;
        form.action = result.saved ? destroyAction : storeAction;

        const methodOverride = form.querySelector('input[name="_method"]');
        if (result.saved) {
            if (methodOverride instanceof HTMLInputElement) {
                methodOverride.value = 'DELETE';
                methodOverride.disabled = false;
            } else {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = '_method';
                input.value = 'DELETE';
                form.append(input);
            }
        } else {
            methodOverride?.remove();
        }

        feedback.textContent = result.message || label.textContent;
    } catch (error) {
        feedback.className = 'text-xs text-rose-600 dark:text-rose-400';
        feedback.textContent = error instanceof TypeError
            ? 'Không thể kết nối. Hãy kiểm tra trạng thái đã lưu rồi thử lại.'
            : (error instanceof Error ? error.message : 'Không thể cập nhật mục đã lưu.');
    } finally {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        delete form.dataset.submitting;
    }
});

const friendRequestFeedback = document.querySelector('[data-friend-request-feedback]');

function showFriendRequestFeedback(message, isError = false) {
    if (!friendRequestFeedback) return;

    friendRequestFeedback.className = isError
        ? 'rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-200'
        : 'rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-200';
    friendRequestFeedback.textContent = message;
}

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-friend-request-action]');
    if (!form) return;

    event.preventDefault();
    if (form.dataset.submitting === 'true') return;

    const button = form.querySelector('button[type="submit"]');
    if (!(button instanceof HTMLButtonElement)) return;

    const requestCard = form.closest('[data-friend-request-card]');
    form.dataset.submitting = 'true';
    const originalButtonContent = button.innerHTML;
    requestCard?.querySelectorAll('button[type="submit"]').forEach((actionButton) => {
        actionButton.disabled = true;
    });
    button.setAttribute('aria-busy', 'true');
    button.innerHTML = '<svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg><span>Đang xử lý...</span>';

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new FormData(form),
            credentials: 'same-origin',
        });
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Không thể xử lý lời mời. Vui lòng thử lại.');
        }

        const requestList = requestCard?.closest('[data-friend-request-list]');
        const requestCount = document.querySelector('[data-friend-request-count]');
        const nextRequestCount = Math.max(0, Number(requestCount?.textContent || 0) - 1);

        if (requestCount) {
            requestCount.textContent = String(nextRequestCount);
            if (nextRequestCount === 0) {
                requestCount.parentElement.className = 'px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-white/20 text-white';
            }
        }
        if (form.dataset.friendRequestAction === 'accept') {
            const friendCount = document.querySelector('[data-friend-count]');
            if (friendCount) friendCount.textContent = String(Number(friendCount.textContent || 0) + 1);
        }

        requestCard?.remove();

        if (requestList && !requestList.querySelector('[data-friend-request-card]')) {
            requestList.innerHTML = `<div class="col-span-full rounded-2xl border border-dashed border-blue-200 bg-blue-50/60 px-6 py-10 text-center text-sm text-blue-800 dark:border-blue-900/60 dark:bg-blue-950/30 dark:text-blue-200">${nextRequestCount === 0 ? 'Hiện tại bạn đã phản hồi hết các lời mời kết bạn.' : 'Bạn đã xử lý hết lời mời trên trang này. Hãy dùng phân trang để xem thêm.'}</div>`;
            if (nextRequestCount === 0) {
                requestList.parentElement?.querySelector('[data-friend-request-pagination]')?.remove();
            }
        }

        showFriendRequestFeedback(result.message);
    } catch (error) {
        requestCard?.querySelectorAll('button[type="submit"]').forEach((actionButton) => {
            actionButton.disabled = false;
        });
        if (!requestCard) button.disabled = false;
        button.removeAttribute('aria-busy');
        button.innerHTML = originalButtonContent;
        delete form.dataset.submitting;
        showFriendRequestFeedback(
            error instanceof Error ? error.message : 'Không thể kết nối. Vui lòng thử lại.',
            true
        );
    }
});

const formReturnPositionKey = 'forum-form-return-position';
const questionReturnPositionKey = 'forum-question-return-position';
let scrollRestorationRevision = 0;

window.addEventListener('forum:scroll-to-top', () => {
    scrollRestorationRevision += 1;

    try {
        sessionStorage.removeItem(formReturnPositionKey);
        sessionStorage.removeItem(questionReturnPositionKey);
    } catch (error) {
        console.error('Không thể hủy vị trí cuộn đã lưu.', error);
    }
});

document.addEventListener('submit', (event) => {
    if (event.defaultPrevented || !(event.target instanceof HTMLFormElement)) return;

    const form = event.target;
    if (form.method.toUpperCase() === 'GET') return;

    const action = new URL(form.action, window.location.href);
    if (action.origin !== window.location.origin) return;

    try {
        sessionStorage.setItem(formReturnPositionKey, JSON.stringify({
            page: window.location.pathname + window.location.search,
            scrollY: window.scrollY,
            expiresAt: Date.now() + 120000,
        }));
    } catch (error) {
        console.error('Không thể lưu vị trí cuộn khi gửi biểu mẫu.', error);
    }
});

window.addEventListener('pageshow', () => {
    let returnPosition;

    try {
        const storedPosition = sessionStorage.getItem(formReturnPositionKey);
        if (!storedPosition) return;

        sessionStorage.removeItem(formReturnPositionKey);
        returnPosition = JSON.parse(storedPosition);
    } catch (error) {
        console.error('Không thể khôi phục vị trí cuộn sau khi gửi biểu mẫu.', error);
        return;
    }

    if (
        returnPosition.page !== window.location.pathname + window.location.search
        || !Number.isFinite(returnPosition.scrollY)
        || returnPosition.expiresAt < Date.now()
    ) return;

    const restorationRevision = scrollRestorationRevision;
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            if (restorationRevision === scrollRestorationRevision) {
                window.scrollTo(0, returnPosition.scrollY);
            }
        });
    });
});

const editableInputTypes = new Set([
    'text',
    'search',
    'email',
    'url',
    'tel',
    'password',
    'number',
    'date',
    'datetime-local',
    'month',
    'week',
    'time',
]);
const writingCursor = document.createElement('img');
writingCursor.className = 'writing-cursor';
writingCursor.src = '/images/quill-cursor.png';
writingCursor.alt = '';
writingCursor.setAttribute('aria-hidden', 'true');
document.body.appendChild(writingCursor);

function getEditableField(target) {
    if (!(target instanceof Element)) {
        return null;
    }

    const field = target.closest('input, textarea, [contenteditable]');
    if (!field || field.disabled || field.readOnly) {
        return null;
    }

    if (field instanceof HTMLInputElement && !editableInputTypes.has(field.type)) {
        return null;
    }

    if (field.hasAttribute('contenteditable') && !field.isContentEditable) {
        return null;
    }

    return field;
}

function hideWritingCursor() {
    writingCursor.classList.remove('is-visible', 'is-writing');
    document.documentElement.classList.remove('writing-cursor-active');
}

let typingAnimationTimer = null;
let activeEditableField = null;

function getCaretCoordinatesForInput(input) {
    const rect = input.getBoundingClientRect();
    const style = window.getComputedStyle(input);
    const paddingLeft = parseFloat(style.paddingLeft) || 14;
    const fontSize = parseFloat(style.fontSize) || 14;
    const fontFamily = style.fontFamily || 'sans-serif';
    const fontWeight = style.fontWeight || 'normal';

    const text = input.value || '';
    const caretPos = typeof input.selectionEnd === 'number' ? input.selectionEnd : text.length;
    const textBeforeCaret = text.slice(0, caretPos);

    if (!getCaretCoordinatesForInput.canvas) {
        getCaretCoordinatesForInput.canvas = document.createElement('canvas');
    }
    const ctx = getCaretCoordinatesForInput.canvas.getContext('2d');
    ctx.font = `${fontWeight} ${fontSize}px ${fontFamily}`;
    const textWidth = ctx.measureText(textBeforeCaret).width;

    const scrollLeft = input.scrollLeft || 0;
    const x = rect.left + paddingLeft + textWidth - scrollLeft;
    const y = rect.top + (rect.height / 2);
    return { x, y };
}

function getCaretCoordinatesForTextarea(textarea) {
    let mirror = document.getElementById('textarea-caret-mirror');
    if (!mirror) {
        mirror = document.createElement('div');
        mirror.id = 'textarea-caret-mirror';
        mirror.style.position = 'fixed';
        mirror.style.top = '-9999px';
        mirror.style.left = '-9999px';
        mirror.style.visibility = 'hidden';
        mirror.style.whiteSpace = 'pre-wrap';
        mirror.style.wordWrap = 'break-word';
        mirror.style.overflowWrap = 'break-word';
        mirror.style.pointerEvents = 'none';
        document.body.appendChild(mirror);
    }
    const style = window.getComputedStyle(textarea);
    const properties = [
        'boxSizing', 'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft',
        'borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth',
        'fontFamily', 'fontSize', 'fontWeight', 'lineHeight', 'letterSpacing', 'wordSpacing'
    ];
    properties.forEach((p) => { mirror.style[p] = style[p]; });
    mirror.style.width = `${textarea.clientWidth}px`;

    const text = textarea.value || '';
    const caretPos = typeof textarea.selectionEnd === 'number' ? textarea.selectionEnd : text.length;
    const textBefore = text.slice(0, caretPos);

    mirror.textContent = textBefore;
    const marker = document.createElement('span');
    marker.textContent = '|';
    mirror.appendChild(marker);

    const rect = textarea.getBoundingClientRect();
    const markerOffsetLeft = marker.offsetLeft;
    const markerOffsetTop = marker.offsetTop;

    const x = rect.left + markerOffsetLeft - textarea.scrollLeft;
    const y = rect.top + markerOffsetTop - textarea.scrollTop + (parseFloat(style.lineHeight) || 20);
    return { x, y };
}

function updatePenPositionAtCaret(field, isWriting = false) {
    if (!field || !(field instanceof Element)) return;

    let coords;
    if (field.tagName.toLowerCase() === 'textarea') {
        coords = getCaretCoordinatesForTextarea(field);
    } else {
        coords = getCaretCoordinatesForInput(field);
    }

    const rect = field.getBoundingClientRect();
    const boundedX = Math.max(rect.left + 4, Math.min(rect.right - 8, coords.x));
    const boundedY = Math.max(rect.top + 4, Math.min(rect.bottom - 4, coords.y));

    document.documentElement.classList.add('writing-cursor-active');
    writingCursor.classList.add('is-visible');

    const penX = `${boundedX - 2}px`;
    const penY = `${boundedY - 39}px`;
    writingCursor.style.setProperty('--pen-x', penX);
    writingCursor.style.setProperty('--pen-y', penY);
    writingCursor.style.transform = `translate3d(${penX}, ${penY}, 0)`;

    if (isWriting) {
        writingCursor.classList.remove('is-writing');
        void writingCursor.offsetWidth;
        writingCursor.classList.add('is-writing');

        clearTimeout(typingAnimationTimer);
        typingAnimationTimer = setTimeout(() => {
            writingCursor.classList.remove('is-writing');
        }, 320);
    }
}

document.addEventListener('focusin', (event) => {
    const field = getEditableField(event.target);
    if (field) {
        activeEditableField = field;
        updatePenPositionAtCaret(field, false);
    }
});

document.addEventListener('focusout', (event) => {
    const field = getEditableField(event.target);
    if (field && activeEditableField === field) {
        activeEditableField = null;
        hideWritingCursor();
    }
});

document.addEventListener('input', (event) => {
    const field = getEditableField(event.target);
    if (field) {
        activeEditableField = field;
        updatePenPositionAtCaret(field, true);
    }
});

document.addEventListener('keydown', (event) => {
    const field = getEditableField(event.target);
    if (field && !['Shift', 'Control', 'Alt', 'Meta', 'Escape', 'Tab'].includes(event.key)) {
        activeEditableField = field;
        updatePenPositionAtCaret(field, true);
    }
});

document.addEventListener('keyup', (event) => {
    const field = getEditableField(event.target);
    if (field) {
        activeEditableField = field;
        updatePenPositionAtCaret(field, false);
    }
});

document.addEventListener('selectionchange', () => {
    if (activeEditableField && document.activeElement === activeEditableField) {
        updatePenPositionAtCaret(activeEditableField, false);
    }
});

document.addEventListener('pointermove', (event) => {
    if (event.pointerType === 'touch') return;
    const field = getEditableField(event.target);

    // If an editable field is actively focused, keep the pen at caret position
    if (activeEditableField && document.activeElement === activeEditableField) {
        return;
    }

    if (!field) {
        hideWritingCursor();
        return;
    }

    document.documentElement.classList.add('writing-cursor-active');
    writingCursor.classList.add('is-visible');
    const px = `${event.clientX - 2}px`;
    const py = `${event.clientY - 39}px`;
    writingCursor.style.setProperty('--pen-x', px);
    writingCursor.style.setProperty('--pen-y', py);
    writingCursor.style.transform = `translate3d(${px}, ${py}, 0)`;
});

document.addEventListener('pointerout', (event) => {
    if (!activeEditableField && getEditableField(event.target) && !getEditableField(event.relatedTarget)) {
        hideWritingCursor();
    }
});

document.addEventListener('pointercancel', () => {
    if (!activeEditableField) hideWritingCursor();
});
window.addEventListener('blur', hideWritingCursor);

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const link = event.target.closest('a[href]');
    if (!(link instanceof HTMLAnchorElement)) {
        return;
    }

    const targetUrl = new URL(link.href, window.location.href);
    if (targetUrl.origin !== window.location.origin || !/^\/questions\/\d+\/?$/.test(targetUrl.pathname)) {
        return;
    }

    try {
        sessionStorage.setItem(questionReturnPositionKey, JSON.stringify({
            href: window.location.href,
            scrollY: window.scrollY,
        }));
    } catch (error) {
        console.error('Không thể lưu vị trí bài viết.', error);
    }
});

window.addEventListener('pageshow', () => {
    let savedPosition;

    try {
        const storedPosition = sessionStorage.getItem(questionReturnPositionKey);
        if (!storedPosition) {
            return;
        }

        savedPosition = JSON.parse(storedPosition);
        if (savedPosition.href !== window.location.href || !Number.isFinite(savedPosition.scrollY)) {
            return;
        }

        sessionStorage.removeItem(questionReturnPositionKey);
    } catch (error) {
        console.error('Không thể khôi phục vị trí bài viết.', error);
        sessionStorage.removeItem(questionReturnPositionKey);
        return;
    }

    const restorationRevision = scrollRestorationRevision;
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            if (restorationRevision === scrollRestorationRevision) {
                window.scrollTo(0, savedPosition.scrollY);
            }
        });
    });
});

document.querySelectorAll('[data-history-back]').forEach((backLink) => {
    let referrerIsSameOrigin = false;

    try {
        referrerIsSameOrigin = Boolean(document.referrer) && new URL(document.referrer).origin === window.location.origin;
    } catch (error) {
        console.error('Không thể kiểm tra trang trước đó.', error);
    }

    backLink.addEventListener('click', (event) => {
        if (!referrerIsSameOrigin || window.history.length < 2) {
            return;
        }

        event.preventDefault();
        window.history.back();
    });
});

const imageViewer = document.createElement('div');
imageViewer.className = 'image-viewer';
imageViewer.hidden = true;
imageViewer.setAttribute('role', 'dialog');
imageViewer.setAttribute('aria-modal', 'true');
imageViewer.setAttribute('aria-label', 'Xem ảnh đính kèm');
imageViewer.tabIndex = -1;

const imageViewerPanel = document.createElement('div');
imageViewerPanel.className = 'image-viewer__panel';

const imageViewerToolbar = document.createElement('div');
imageViewerToolbar.className = 'image-viewer__toolbar';

const imageViewerBack = document.createElement('button');
imageViewerBack.className = 'image-viewer__button';
imageViewerBack.type = 'button';
imageViewerBack.textContent = '← Quay lại';

const imageViewerActions = document.createElement('div');
imageViewerActions.className = 'image-viewer__actions';

const imageViewerDownload = document.createElement('a');
imageViewerDownload.className = 'image-viewer__button';
imageViewerDownload.textContent = 'Tải ảnh xuống';

const imageViewerClose = document.createElement('button');
imageViewerClose.className = 'image-viewer__button image-viewer__close';
imageViewerClose.type = 'button';
imageViewerClose.setAttribute('aria-label', 'Đóng ảnh');
imageViewerClose.textContent = '×';

const imageViewerImage = document.createElement('img');
imageViewerImage.className = 'image-viewer__image';

imageViewerActions.append(imageViewerDownload, imageViewerClose);
imageViewerToolbar.append(imageViewerBack, imageViewerActions);
imageViewerPanel.append(imageViewerToolbar, imageViewerImage);
imageViewer.appendChild(imageViewerPanel);
document.body.appendChild(imageViewer);

let imageViewerReturnFocus = null;
let previousBodyOverflow = '';

function closeImageViewer() {
    if (imageViewer.hidden) {
        return;
    }

    imageViewer.hidden = true;
    imageViewerImage.removeAttribute('src');
    imageViewerDownload.removeAttribute('href');
    document.body.style.overflow = previousBodyOverflow;
    imageViewerReturnFocus?.focus();
    imageViewerReturnFocus = null;
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const imageLink = event.target.closest('a[data-image-viewer]');
    if (imageLink instanceof HTMLAnchorElement) {
        const imageUrl = new URL(imageLink.href, window.location.href);
        if (imageUrl.origin !== window.location.origin) {
            return;
        }

        event.preventDefault();
        imageViewerReturnFocus = imageLink;
        imageViewerImage.src = imageUrl.href;
        imageViewerImage.alt = imageLink.querySelector('img')?.alt || 'Ảnh đính kèm';
        imageViewerDownload.href = imageUrl.href;
        imageViewerDownload.download = imageLink.dataset.imageDownload || imageUrl.pathname.split('/').pop() || 'anh';
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        imageViewer.hidden = false;
        imageViewerClose.focus();
        return;
    }

    if (event.target === imageViewer || event.target === imageViewerBack || event.target === imageViewerClose) {
        closeImageViewer();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeImageViewer();
    }
});

/* ============================================================
   SYNTAX HIGHLIGHTING & CODE COPY BAR
   ============================================================ */
export function initCodeHighlighting(root = document) {
    const codeBlocks = root.querySelectorAll('.post-content pre code, .comment-body pre code, pre code');
    codeBlocks.forEach((codeBlock) => {
        if (codeBlock.dataset.highlighted) return;

        hljs.highlightElement(codeBlock);
        codeBlock.dataset.highlighted = 'true';

        const pre = codeBlock.parentElement;
        if (!pre || pre.parentElement?.classList.contains('code-block-wrapper')) return;

        const langClass = Array.from(codeBlock.classList).find(c => c.startsWith('language-'));
        let langName = langClass ? langClass.replace('language-', '').trim() : '';
        if (!langName) {
            const detectedClass = Array.from(codeBlock.classList).find(c => c !== 'hljs' && !c.startsWith('language-'));
            langName = detectedClass || 'CODE';
        }
        langName = langName.toUpperCase();

        const wrapper = document.createElement('div');
        wrapper.className = 'code-block-wrapper';

        const header = document.createElement('div');
        header.className = 'code-block-header';

        const badge = document.createElement('div');
        badge.className = 'code-lang-badge';
        badge.innerHTML = `
            <svg class="w-3.5 h-3.5 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="16 18 22 12 16 6"></polyline>
                <polyline points="8 6 2 12 8 18"></polyline>
            </svg>
            <span>${langName}</span>
        `;

        const copyBtn = document.createElement('button');
        copyBtn.type = 'button';
        copyBtn.className = 'code-copy-btn';
        copyBtn.innerHTML = `
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
            </svg>
            <span>Sao chép</span>
        `;

        copyBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(codeBlock.innerText);
                copyBtn.classList.add('is-copied');
                copyBtn.innerHTML = `
                    <svg class="w-3.5 h-3.5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <span class="text-emerald-400 font-semibold">Đã chép!</span>
                `;
                setTimeout(() => {
                    copyBtn.classList.remove('is-copied');
                    copyBtn.innerHTML = `
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                        </svg>
                        <span>Sao chép</span>
                    `;
                }, 2000);
            } catch (err) {
                console.error('Không thể chép code', err);
            }
        });

        header.appendChild(badge);
        header.appendChild(copyBtn);

        pre.parentNode.insertBefore(wrapper, pre);
        wrapper.appendChild(header);
        wrapper.appendChild(pre);
    });
}

window.initCodeHighlighting = initCodeHighlighting;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initCodeHighlighting());
} else {
    initCodeHighlighting();
}

// Observe dynamically added nodes (like inline comments or ajax answers)
const observer = new MutationObserver((mutations) => {
    let shouldRun = false;
    for (const m of mutations) {
        if (m.addedNodes.length > 0) {
            shouldRun = true;
            break;
        }
    }
    if (shouldRun) {
        initCodeHighlighting();
    }
});
observer.observe(document.body, { childList: true, subtree: true });
