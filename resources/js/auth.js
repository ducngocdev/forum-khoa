const authYeti = document.querySelector('[data-auth-yeti]');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const authPaths = new Set(['/login', '/register']);
let authNavigationPending = false;
let queuedAuthNavigation = null;

function updateEmailExpression() {
    const authEmail = document.querySelector('[data-auth-email]');
    authYeti?.classList.toggle('is-email-active', Boolean(authEmail?.value));
}

function updatePasswordExpression() {
    if (!authYeti) return;

    const activePassword = document.activeElement?.closest?.('[data-auth-password]');
    const isPasswordInput = activePassword instanceof HTMLInputElement;
    const isVisible = isPasswordInput && activePassword.type === 'text';

    authYeti.classList.toggle('is-password-focused', isPasswordInput && !isVisible);
    authYeti.classList.toggle('is-password-visible', isVisible);
}

async function loadAuthPage(url, updateHistory = true) {
    if (authNavigationPending) {
        queuedAuthNavigation = { url, updateHistory };
        return;
    }

    authNavigationPending = true;
    try {
        const response = await fetch(url.href, {
            headers: { Accept: 'text/html' },
            credentials: 'same-origin',
        });
        if (!response.ok) {
            throw new Error(`Tải trang xác thực thất bại (${response.status}).`);
        }

        const nextDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
        const nextCard = nextDocument.querySelector('.auth-card');
        const currentCard = document.querySelector('.auth-card');
        if (!nextCard || !currentCard) {
            throw new Error('Không tìm thấy nội dung trang xác thực cần chuyển.');
        }

        const updatePage = () => {
            currentCard.replaceChildren(
                ...Array.from(nextCard.childNodes, (node) => document.importNode(node, true))
            );
            document.title = nextDocument.title;
            if (updateHistory) {
                window.history.pushState({}, '', url.href);
            }
            updateEmailExpression();
            updatePasswordExpression();
            currentCard.querySelector('.auth-tabs__link--active')?.focus({ preventScroll: true });
        };

        if (typeof document.startViewTransition === 'function' && !reduceMotion) {
            await document.startViewTransition(updatePage).finished;
        } else {
            updatePage();
        }
    } catch (error) {
        queuedAuthNavigation = null;
        console.error('Không thể chuyển giữa trang đăng nhập và đăng ký.', error);
        window.location.assign(url.href);
    } finally {
        authNavigationPending = false;
        if (queuedAuthNavigation) {
            const nextNavigation = queuedAuthNavigation;
            queuedAuthNavigation = null;
            void loadAuthPage(nextNavigation.url, nextNavigation.updateHistory);
        }
    }
}

updateEmailExpression();

document.addEventListener('input', (event) => {
    if (event.target instanceof HTMLInputElement && event.target.matches('[data-auth-email]')) {
        updateEmailExpression();
    }
});

document.addEventListener('focusin', updatePasswordExpression);
document.addEventListener('focusout', () => requestAnimationFrame(updatePasswordExpression));

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const toggle = event.target.closest('[data-password-toggle]');
    if (!(toggle instanceof HTMLButtonElement)) return;

    const passwordInput = toggle.closest('.auth-password-control')?.querySelector('[data-auth-password]');
    if (!(passwordInput instanceof HTMLInputElement)) return;

    const showPassword = passwordInput.type === 'password';
    passwordInput.type = showPassword ? 'text' : 'password';
    toggle.textContent = showPassword ? 'Ẩn' : 'Hiện';
    toggle.setAttribute('aria-label', showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    toggle.setAttribute('aria-pressed', String(showPassword));
    passwordInput.focus();
    updatePasswordExpression();
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)
        || event.button !== 0
        || event.metaKey
        || event.ctrlKey
        || event.shiftKey
        || event.altKey
    ) return;

    const link = event.target.closest('.auth-tabs__link[href]');
    if (!(link instanceof HTMLAnchorElement) || link.target) return;

    const url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin || !authPaths.has(url.pathname)) return;

    event.preventDefault();
    void loadAuthPage(url);
});

window.addEventListener('popstate', () => {
    const url = new URL(window.location.href);
    if (authPaths.has(url.pathname)) {
        void loadAuthPage(url, false);
    }
});
