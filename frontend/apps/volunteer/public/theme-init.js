(() => {
    const key = 'sems.theme';
    const legacyKey = 'sems.public.theme';
    let value = null;

    try {
        value = window.localStorage.getItem(key);

        if (value === null) {
            const legacy = window.localStorage.getItem(legacyKey);

            if (legacy !== null) {
                window.localStorage.removeItem(legacyKey);
            }

            if (legacy === 'light' || legacy === 'dark') {
                window.localStorage.setItem(key, legacy);
                value = legacy;
            }
        }
    } catch {
        value = null;
    }

    if (value !== 'light' && value !== 'dark') {
        return;
    }

    document.documentElement.setAttribute('data-theme', value);

    for (const meta of document.querySelectorAll('meta[name="theme-color"]')) {
        const colour = meta.getAttribute(`data-${value}`);

        if (colour !== null) {
            meta.setAttribute('content', colour);
        }
    }
})();
