'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.querySelector('.main-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!expanded));
            nav.classList.toggle('nav-open', !expanded);
        });
    }

    const pageUrl = window.location.href;
    const shareText = document.title;
    document.querySelectorAll('[data-social-share]').forEach((link) => {
        const url = encodeURIComponent(pageUrl);
        const text = encodeURIComponent(shareText);
        switch (link.dataset.socialShare) {
            case 'whatsapp':
                link.href = `https://wa.me/?text=${encodeURIComponent(`${shareText} ${pageUrl}`)}`;
                break;
            case 'facebook':
                link.href = `https://www.facebook.com/sharer/sharer.php?u=${url}`;
                break;
            case 'telegram':
                link.href = `https://t.me/share/url?url=${url}&text=${text}`;
                break;
        }
    });

    document.querySelectorAll('[data-copy-page]').forEach((button) => {
        button.addEventListener('click', async () => {
            const status = button.closest('.social-share').querySelector('[data-copy-status]');
            try {
                await navigator.clipboard.writeText(pageUrl);
                if (status) {
                    status.textContent = 'Link copied. Paste it into Instagram to share.';
                }
                button.classList.add('copy-success');
                window.setTimeout(() => {
                    button.classList.remove('copy-success');
                    if (status) status.textContent = '';
                }, 3000);
            } catch (error) {
                if (status) {
                    status.textContent = 'Copy failed. Copy the page address from your browser.';
                }
            }
        });
    });

    const updateCountdowns = () => {
        document.querySelectorAll('.countdown[data-end]').forEach((element) => {
            const end = new Date(element.dataset.end).getTime();
            const remaining = end - Date.now();
            if (!Number.isFinite(end) || remaining <= 0) {
                element.textContent = 'Auction ended';
                element.classList.add('countdown-ended');
                return;
            }
            const days = Math.floor(remaining / 86400000);
            const hours = Math.floor((remaining % 86400000) / 3600000);
            const minutes = Math.floor((remaining % 3600000) / 60000);
            const seconds = Math.floor((remaining % 60000) / 1000);
            element.textContent = days > 0
                ? `${days}d ${hours}h ${minutes}m left`
                : `${hours}h ${minutes}m ${seconds}s left`;
        });
    };
    updateCountdowns();
    window.setInterval(updateCountdowns, 1000);
});
