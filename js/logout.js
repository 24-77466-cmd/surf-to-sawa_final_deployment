/* Logout confirmation — frosted glass dialog shared by all pages */
(function () {
    let dialog = null;
    let logoutUrl = null;
    let previouslyFocused = null;

    function buildDialog() {
        dialog = document.createElement('div');
        dialog.className = 'logout-modal';
        dialog.id = 'logout-modal';
        dialog.hidden = true;
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-labelledby', 'logout-modal-title');
        dialog.innerHTML = `
            <div class="logout-modal-card">
                <div class="logout-modal-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                </div>
                <h2 id="logout-modal-title">Log out?</h2>
                <p>Are you sure you want to log out of your Surf to Sawa account?</p>
                <div class="logout-modal-actions">
                    <button type="button" class="btn-outline" data-logout-cancel>Cancel</button>
                    <button type="button" class="btn-primary" data-logout-confirm>Yes, log out</button>
                </div>
            </div>
        `;

        document.body.appendChild(dialog);

        dialog.querySelector('[data-logout-cancel]').addEventListener('click', closeDialog);
        dialog.querySelector('[data-logout-confirm]').addEventListener('click', function () {
            try { localStorage.removeItem('user'); } catch (e) {}
            window.location.href = logoutUrl || 'php/logout.php';
        });

        // Clicking the frosted backdrop dismisses the dialog.
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) closeDialog();
        });
    }

    function openDialog(url) {
        if (!dialog) buildDialog();
        logoutUrl = url;
        previouslyFocused = document.activeElement;
        dialog.hidden = false;
        document.body.style.overflow = 'hidden';
        dialog.querySelector('[data-logout-cancel]').focus();
    }

    function closeDialog() {
        if (!dialog) return;
        dialog.hidden = true;
        document.body.style.overflow = '';
        logoutUrl = null;
        if (previouslyFocused && typeof previouslyFocused.focus === 'function') {
            previouslyFocused.focus();
        }
    }

    document.addEventListener('click', function (event) {
        const link = event.target.closest('a[href="php/logout.php"], a[href$="/logout.php"]');
        if (!link) return;
        event.preventDefault();
        openDialog(link.getAttribute('href'));
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && dialog && !dialog.hidden) {
            closeDialog();
        }
    });
})();
