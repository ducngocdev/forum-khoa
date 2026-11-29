import './bootstrap';
import './animations';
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

const authYeti = document.querySelector('[data-auth-yeti]');
const authEmail = document.querySelector('[data-auth-email]');

if (authYeti && authEmail) {
    const updateEmailExpression = () => {
        authYeti.classList.toggle('is-email-active', authEmail.value.length > 0);
    };

    const updatePasswordExpression = () => {
        const activePassword = document.activeElement?.closest?.('[data-auth-password]');
        const isPasswordInput = activePassword instanceof HTMLInputElement;
        const isVisible = isPasswordInput && activePassword.type === 'text';

        authYeti.classList.toggle('is-password-focused', isPasswordInput && !isVisible);
        authYeti.classList.toggle('is-password-visible', isVisible);
    };

    authEmail.addEventListener('input', updateEmailExpression);
    updateEmailExpression();

    document.querySelectorAll('[data-auth-password]').forEach((passwordInput) => {
        passwordInput.addEventListener('focus', updatePasswordExpression);
        passwordInput.addEventListener('blur', updatePasswordExpression);
    });

    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const passwordInput = toggle.closest('.auth-password-control')?.querySelector('[data-auth-password]');
            if (!(passwordInput instanceof HTMLInputElement)) {
                return;
            }

            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            toggle.textContent = showPassword ? 'Ẩn' : 'Hiện';
            toggle.setAttribute('aria-label', showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            toggle.setAttribute('aria-pressed', String(showPassword));
            passwordInput.focus();
            updatePasswordExpression();
        });
    });
}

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

const questionReturnPositionKey = 'forum-question-return-position';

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

    requestAnimationFrame(() => {
        requestAnimationFrame(() => window.scrollTo(0, savedPosition.scrollY));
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
