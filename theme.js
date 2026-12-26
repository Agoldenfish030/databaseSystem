(function () {
    var STORAGE_KEY = 'g3_theme';
    var root = document.documentElement;
    var mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    function getSavedTheme() {
        try {
            var value = localStorage.getItem(STORAGE_KEY);
            return value === 'light' || value === 'dark' ? value : null;
        } catch (e) {
            return null;
        }
    }

    function saveTheme(theme) {
        try {
            localStorage.setItem(STORAGE_KEY, theme);
        } catch (e) {
            // 忽略私密瀏覽或儲存受限錯誤
        }
    }

    function getPreferredTheme() {
        var saved = getSavedTheme();
        if (saved) return saved;
        return mediaQuery && mediaQuery.matches ? 'dark' : 'light';
    }

    function applyTheme(theme) {
        root.setAttribute('data-theme', theme);
    }

    var sunIcon =
        '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
        '<circle cx="12" cy="12" r="4"/>' +
        '<path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>' +
        '</svg>';

    var moonIcon =
        '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
        '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>' +
        '</svg>';

    function syncButtons(theme) {
        var buttons = document.querySelectorAll('[data-theme-toggle]');
        var isDark = theme === 'dark';
        var label = isDark ? '淺色' : '深色';
        var ariaLabel = isDark ? '切換為淺色模式' : '切換為深色模式';
        var icon = isDark ? sunIcon : moonIcon;

        buttons.forEach(function (btn) {
            btn.innerHTML = icon + '<span>' + label + '</span>';
            btn.setAttribute('aria-label', ariaLabel);
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            btn.setAttribute('title', ariaLabel);
        });
    }

    var initialTheme = getPreferredTheme();
    applyTheme(initialTheme);

    function init() {
        var currentTheme = root.getAttribute('data-theme') || getPreferredTheme();
        syncButtons(currentTheme);

        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var current = root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
                var next = current === 'dark' ? 'light' : 'dark';
                applyTheme(next);
                saveTheme(next);
                syncButtons(next);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    if (mediaQuery) {
        var onMediaChange = function (e) {
            if (!getSavedTheme()) {
                var next = e.matches ? 'dark' : 'light';
                applyTheme(next);
                syncButtons(next);
            }
        };
        if (typeof mediaQuery.addEventListener === 'function') {
            mediaQuery.addEventListener('change', onMediaChange);
        } else if (typeof mediaQuery.addListener === 'function') {
            mediaQuery.addListener(onMediaChange);
        }
    }

    window.addEventListener('storage', function (e) {
        if (e.key === STORAGE_KEY && (e.newValue === 'light' || e.newValue === 'dark')) {
            applyTheme(e.newValue);
            syncButtons(e.newValue);
        }
    });
})();
