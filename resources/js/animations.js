/**
 * animations.js — Hệ thống animation toàn trang
 * Tự động áp dụng cho mọi trang, tôn trọng prefers-reduced-motion
 */

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ============================================================
   1. Scroll Reveal — phần tử xuất hiện khi vào viewport
   ============================================================ */
function initScrollReveal() {
    if (prefersReducedMotion) return;

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -40px 0px' }
    );

    document.querySelectorAll('.reveal, .reveal-left, .reveal-right').forEach((el) => {
        observer.observe(el);
    });
}

/* ============================================================
   2. Auto-tag question cards + stagger reveal
   ============================================================ */
function initCardReveal() {
    if (prefersReducedMotion) return;

    const cardLists = document.querySelectorAll('.space-y-3, .space-y-4');

    cardLists.forEach((list) => {
        const cards = list.querySelectorAll('.question-feed-card');
        if (cards.length === 0) return;

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        const cards = entry.target.querySelectorAll('.question-feed-card');
                        cards.forEach((card, i) => {
                            setTimeout(() => {
                                card.classList.add('is-visible');
                            }, i * 60);
                        });
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.04 }
        );

        // Thêm class reveal vào từng card
        cards.forEach((card) => {
            card.classList.add('reveal');
        });

        observer.observe(list);
    });
}

/* ============================================================
   3. Stat counter animation (số tăng dần)
   ============================================================ */
function animateCounter(el) {
    const target = parseInt(el.textContent.replace(/[^0-9]/g, ''), 10);
    if (!Number.isFinite(target) || target === 0) return;

    const duration = 900;
    const start = performance.now();
    const startVal = 0;

    const step = (now) => {
        const elapsed = now - start;
        const progress = Math.min(elapsed / duration, 1);
        // Ease out cubic
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = Math.round(startVal + (target - startVal) * eased);

        el.textContent = current.toLocaleString('vi-VN');

        if (progress < 1) {
            requestAnimationFrame(step);
        } else {
            el.textContent = target.toLocaleString('vi-VN');
            el.classList.add('is-counted');
        }
    };

    requestAnimationFrame(step);
}

function initStatCounters() {
    if (prefersReducedMotion) return;

    const statEls = document.querySelectorAll('.stat-number, .text-2xl.font-bold.text-gray-900');
    if (statEls.length === 0) return;

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.5 }
    );

    statEls.forEach((el) => {
        // Chỉ animate số nguyên
        if (/^\d[\d.,]*$/.test(el.textContent.trim())) {
            observer.observe(el);
        }
    });
}

/* ============================================================
   4. Vote button bounce animation
   ============================================================ */
function initVoteAnimations() {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.vote-button');
        if (!btn) return;

        btn.classList.remove('voted');
        // force reflow
        void btn.offsetWidth;
        btn.classList.add('voted');
    });
}

/* ============================================================
   5. Flash/alert message auto-dismiss với animation
   ============================================================ */
function initFlashMessages() {
    const flashes = document.querySelectorAll(
        '.rounded-xl.border.border-red-200, .rounded-xl.border.border-green-200'
    );

    flashes.forEach((el) => {
        el.classList.add('flash-message');

        setTimeout(() => {
            el.classList.add('is-leaving');
            el.addEventListener('animationend', () => el.remove(), { once: true });
        }, 4500);
    });
}

/* ============================================================
   6. Hero text — tách từng từ, animate tuần tự
   ============================================================ */
function initHeroText() {
    if (prefersReducedMotion) return;

    const h1 = document.querySelector('.home-hero h1');
    if (!h1) return;

    const words = h1.textContent.trim().split(/\s+/);
    h1.innerHTML = words
        .map((w, i) => `<span class="hero-word" style="animation-delay:${60 + i * 65}ms">${w}</span>`)
        .join(' ');
}

/* ============================================================
   7. Sidebar filter — thêm class để CSS animate
   ============================================================ */
function initSidebarAnimation() {
    const sidebar = document.querySelector('aside form#filter-form')?.closest('aside');
    if (sidebar) {
        sidebar.classList.add('filter-sidebar');
    }
}

/* ============================================================
   8. Nav links — hover underline
   ============================================================ */
function initNavLinks() {
    document.querySelectorAll('.site-navigation a').forEach((link) => {
        link.classList.add('nav-link-animated');
    });
}

/* ============================================================
   9. Smooth scroll cho anchor links (#)
   ============================================================ */
function initSmoothScroll() {
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href^="#"]');
        if (!link) return;

        const target = document.querySelector(link.getAttribute('href'));
        if (!target) return;

        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
}

/* ============================================================
   10. Stagger sidebar list items
   ============================================================ */
function initSidebarStagger() {
    if (prefersReducedMotion) return;

    const sidebars = document.querySelectorAll('aside');
    sidebars.forEach((sidebar) => {
        const cards = sidebar.querySelectorAll('.bg-white.rounded-xl');
        cards.forEach((card, i) => {
            card.classList.add('reveal');
            card.style.transitionDelay = `${80 + i * 70}ms`;

            const observer = new IntersectionObserver(
                ([entry]) => {
                    if (entry.isIntersecting) {
                        card.classList.add('is-visible');
                        observer.disconnect();
                    }
                },
                { threshold: 0.1 }
            );
            observer.observe(card);
        });
    });
}

/* ============================================================
   11. Button ripple — áp dụng cho các nút submit chính
   ============================================================ */
function initButtonRipple() {
    document.querySelectorAll(
        'button[type="submit"], .question-submit, a.inline-flex.bg-blue-600'
    ).forEach((btn) => {
        btn.classList.add('btn-ripple');
    });
}

/* ============================================================
   12. Page transition — fade out khi rời trang
   ============================================================ */
function initPageTransition() {
    if (prefersReducedMotion) return;

    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;

        const url = link.href;
        if (
            !url ||
            link.target === '_blank' ||
            link.hasAttribute('download') ||
            url.startsWith('#') ||
            url.startsWith('mailto:') ||
            url.startsWith('javascript:') ||
            new URL(url, location.href).origin !== location.origin
        ) return;

        // Không animate submit form links
        if (link.closest('form')) return;

        e.preventDefault();

        const main = document.querySelector('main');
        if (main) {
            main.style.transition = 'opacity 160ms ease, transform 160ms ease';
            main.style.opacity = '0';
            main.style.transform = 'translateY(6px)';
        }

        setTimeout(() => {
            location.href = url;
        }, 150);
    });
}

/* ============================================================
   13. Scroll Progress Bar
   ============================================================ */
function initScrollProgress() {
    const bar = document.getElementById('scroll-progress-bar');
    if (!bar) return;

    let ticking = false;
    const updateProgress = () => {
        const scrollTop = window.scrollY || document.documentElement.scrollTop;
        const scrollHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        const progress = scrollHeight > 0 ? (scrollTop / scrollHeight) * 100 : 0;
        bar.style.width = `${Math.min(100, Math.max(0, progress))}%`;
        ticking = false;
    };

    window.addEventListener('scroll', () => {
        if (!ticking) {
            requestAnimationFrame(updateProgress);
            ticking = true;
        }
    }, { passive: true });
}

/* ============================================================
   14. Back to top button
   ============================================================ */
function initBackToTop() {
    const btn = document.getElementById('back-to-top');
    if (!btn) return;

    let ticking = false;
    const toggleBtn = () => {
        if (window.scrollY > 300) {
            btn.classList.add('is-visible');
        } else {
            btn.classList.remove('is-visible');
        }
        ticking = false;
    };

    window.addEventListener('scroll', () => {
        if (!ticking) {
            requestAnimationFrame(toggleBtn);
            ticking = true;
        }
    }, { passive: true });

    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

/* ============================================================
   15. Subtle 3D Tilt for Stat & Feature Cards
   ============================================================ */
function initCardSpecularTilt() {
    if (prefersReducedMotion) return;

    const cards = document.querySelectorAll('.stat-card, .subject-card, .hero-feature-card');
    cards.forEach((card) => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            const rotateX = ((y - centerY) / centerY) * -3.5;
            const rotateY = ((x - centerX) / centerX) * 3.5;

            card.style.transform = `perspective(800px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-2px)`;
        });

        card.addEventListener('mouseleave', () => {
            card.style.transform = '';
        });
    });
}

/* ============================================================
   16. Ambient Floating Particles (Hạt bụi phát sáng lơ lửng)
   ============================================================ */
function initAmbientParticles() {
    const canvas = document.getElementById('ambient-particles-canvas');
    if (!canvas) return;

    if (prefersReducedMotion) {
        canvas.style.display = 'none';
        return;
    }

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    let width = 0;
    let height = 0;
    let particles = [];
    let animationFrameId = null;
    let isTabVisible = true;
    let mouse = { x: -9999, y: -9999, targetX: -9999, targetY: -9999 };

    const resize = () => {
        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;
    };

    resize();
    window.addEventListener('resize', resize, { passive: true });

    document.addEventListener('visibilitychange', () => {
        isTabVisible = !document.hidden;
        if (isTabVisible && !animationFrameId) {
            render();
        }
    });

    window.addEventListener('mousemove', (e) => {
        mouse.targetX = e.clientX;
        mouse.targetY = e.clientY;
    }, { passive: true });

    // Tạo các hạt bụi phát sáng bay lơ lửng
    const particleCount = Math.min(38, Math.max(18, Math.floor(window.innerWidth / 40)));
    for (let i = 0; i < particleCount; i++) {
        particles.push({
            x: Math.random() * width,
            y: Math.random() * height,
            radius: Math.random() * 1.6 + 0.9,
            baseAlpha: Math.random() * 0.32 + 0.16,
            alpha: 0.2,
            vx: (Math.random() - 0.5) * 0.22,
            vy: -(Math.random() * 0.32 + 0.12),
            sineOffset: Math.random() * Math.PI * 2,
            sineSpeed: Math.random() * 0.012 + 0.006,
            colorVariant: Math.random(),
        });
    }

    let time = 0;

    const render = () => {
        if (!isTabVisible) {
            animationFrameId = null;
            return;
        }

        ctx.clearRect(0, 0, width, height);

        // Smooth mouse interpolate
        mouse.x += (mouse.targetX - mouse.x) * 0.08;
        mouse.y += (mouse.targetY - mouse.y) * 0.08;

        const isDark = document.documentElement.dataset.theme === 'dark';
        time += 1;

        for (let i = 0; i < particles.length; i++) {
            const p = particles[i];

            // Chuyển động hướng lên + dao động sóng mềm mại
            p.y += p.vy;
            p.x += p.vx + Math.sin(time * p.sineSpeed + p.sineOffset) * 0.35;

            // Vòng lặp khi vượt ra ngoài màn hình
            if (p.y < -12) {
                p.y = height + 12;
                p.x = Math.random() * width;
            }
            if (p.x < -12) p.x = width + 12;
            if (p.x > width + 12) p.x = -12;

            // Khoảng cách tới chuột
            const dx = p.x - mouse.x;
            const dy = p.y - mouse.y;
            const dist = Math.sqrt(dx * dx + dy * dy);

            // Nhấp nháy nhẹ
            let currentAlpha = p.baseAlpha + Math.sin(time * 0.02 + p.sineOffset) * 0.12;
            if (dist < 130) {
                const boost = (1 - dist / 130) * 0.5;
                currentAlpha = Math.min(1, currentAlpha + boost);
                p.x += (dx / dist) * 0.45;
                p.y += (dy / dist) * 0.45;
            }

            // Vẽ hạt
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);

            let r = 59, g = 130, b = 246; // Xanh lam
            if (p.colorVariant > 0.66) {
                r = 168; g = 85; b = 247; // Tím violet
            } else if (p.colorVariant > 0.33) {
                r = 14; g = 165; b = 233; // Cyan ngọc
            }

            if (isDark) {
                if (p.colorVariant > 0.66) {
                    r = 192; g = 132; b = 252;
                } else if (p.colorVariant > 0.33) {
                    r = 56; g = 189; b = 248;
                } else {
                    r = 96; g = 165; b = 250;
                }
            }

            ctx.fillStyle = `rgba(${r}, ${g}, ${b}, ${Math.max(0, currentAlpha)})`;
            ctx.fill();

            // Vẽ các đường nối chòm sao cực mảnh giữa các hạt gần nhau
            for (let j = i + 1; j < particles.length; j++) {
                const p2 = particles[j];
                const pDx = p.x - p2.x;
                const pDy = p.y - p2.y;
                const pDist = Math.sqrt(pDx * pDx + pDy * pDy);

                if (pDist < 80) {
                    const lineAlpha = (1 - pDist / 80) * (isDark ? 0.16 : 0.09);
                    ctx.beginPath();
                    ctx.strokeStyle = `rgba(${r}, ${g}, ${b}, ${lineAlpha})`;
                    ctx.lineWidth = 0.65;
                    ctx.moveTo(p.x, p.y);
                    ctx.lineTo(p2.x, p2.y);
                    ctx.stroke();
                }
            }
        }

        animationFrameId = requestAnimationFrame(render);
    };

    render();
}

/* ============================================================
   17. Ambient Parallax (Chuyển động chiều sâu các orb theo chuột)
   ============================================================ */
function initAmbientParallax() {
    if (prefersReducedMotion) return;

    const wrapper = document.getElementById('ambient-scenery');
    if (!wrapper) return;

    const orbs = wrapper.querySelectorAll('.ambient-orb');
    if (orbs.length === 0) return;

    let targetX = 0;
    let targetY = 0;
    let currentX = 0;
    let currentY = 0;
    let rafId = null;

    const factors = [0.03, -0.04, 0.025, -0.035, 0.045];

    window.addEventListener('mousemove', (e) => {
        const cx = window.innerWidth / 2;
        const cy = window.innerHeight / 2;
        targetX = (e.clientX - cx);
        targetY = (e.clientY - cy);

        if (!rafId) {
            rafId = requestAnimationFrame(update);
        }
    }, { passive: true });

    function update() {
        currentX += (targetX - currentX) * 0.04;
        currentY += (targetY - currentY) * 0.04;

        orbs.forEach((orb, i) => {
            const factor = factors[i % factors.length];
            const px = currentX * factor;
            const py = currentY * factor;
            orb.style.marginLeft = `${px.toFixed(1)}px`;
            orb.style.marginTop = `${py.toFixed(1)}px`;
        });

        if (Math.abs(targetX - currentX) > 0.2 || Math.abs(targetY - currentY) > 0.2) {
            rafId = requestAnimationFrame(update);
        } else {
            rafId = null;
        }
    }
}

/* ============================================================
   BOOT — khởi chạy tất cả khi DOM sẵn sàng
   ============================================================ */
function boot() {
    initHeroText();
    initScrollReveal();
    initCardReveal();
    initStatCounters();
    initVoteAnimations();
    initFlashMessages();
    initSidebarAnimation();
    initNavLinks();
    initSmoothScroll();
    initSidebarStagger();
    initButtonRipple();
    initPageTransition();
    initScrollProgress();
    initBackToTop();
    initCardSpecularTilt();
    initAmbientParticles();
    initAmbientParallax();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
