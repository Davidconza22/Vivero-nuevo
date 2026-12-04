(() => {
    'use strict';

    const splash = document.getElementById('login-splash');
    const progress = document.getElementById('login-splash-progress');
    if (!splash || !progress) return;

    let leaving = false;

    function revealLogin() {
        if (leaving) return;
        leaving = true;
        splash.classList.add('is-leaving');

        const reveal = (event) => {
            if (event && event.propertyName !== 'opacity') return;
            splash.removeEventListener('transitionend', reveal);
            splash.hidden = true;
            splash.setAttribute('aria-hidden', 'true');
            document.body.classList.add('splash-finished');
        };

        splash.addEventListener('transitionend', reveal);
        window.setTimeout(reveal, 550);
    }

    progress.addEventListener('animationend', revealLogin, { once: true });
    window.setTimeout(revealLogin, 1950);
})();
