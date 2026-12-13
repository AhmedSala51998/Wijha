(() => {
    const timer = document.querySelector('[data-payment-hold-timer]');
    const output = timer?.querySelector('[data-payment-countdown]');
    if (!timer || !output) return;

    let deadline = Date.now() + Math.max(0, Number(timer.dataset.seconds) || 0) * 1000;
    let redirecting = false;
    const expiredUrl = timer.dataset.expiredUrl || '';

    const update = () => {
        const left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        const hours = Math.floor(left / 3600);
        const minutes = Math.floor((left % 3600) / 60);
        const seconds = left % 60;
        output.textContent = [hours, minutes, seconds]
            .map((part) => String(part).padStart(2, '0')).join(':');
        timer.classList.toggle('is-expired', left === 0);
        if (left === 0 && !redirecting && expiredUrl) {
            redirecting = true;
            window.location.replace(expiredUrl);
        }
    };

    update();
    window.setInterval(update, 1000);
})();
