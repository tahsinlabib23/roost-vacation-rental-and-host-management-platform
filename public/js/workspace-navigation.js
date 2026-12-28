(() => {
    const sidebar = document.querySelector("#workspace-sidebar");
    const openNavigation = document.querySelector("[data-navigation-open]");
    const closeNavigation = document.querySelector("[data-navigation-close]");
    const navigationBackdrop = document.querySelector(
        "[data-navigation-backdrop]",
    );
    if (sidebar && openNavigation && closeNavigation && navigationBackdrop) {
        const mobileNavigation = window.matchMedia("(max-width: 999px)");
        const main = document.querySelector(".workspace > main");
        const bar = document.querySelector(".mobile-navigation-bar");
        document.body.classList.add("navigation-enhanced");
        const setNavigation = (open, restoreFocus = false) => {
            open = open && mobileNavigation.matches;
            document.body.classList.toggle("navigation-open", open);
            openNavigation.setAttribute("aria-expanded", String(open));
            navigationBackdrop.hidden = !open;
            sidebar.inert = mobileNavigation.matches && !open;
            main.inert = open;
            bar.inert = open;
            if (open) {
                sidebar.setAttribute("role", "dialog");
                sidebar.setAttribute("aria-modal", "true");
                closeNavigation.focus();
            } else {
                sidebar.removeAttribute("role");
                sidebar.removeAttribute("aria-modal");
                if (restoreFocus) openNavigation.focus();
            }
        };
        openNavigation.addEventListener("click", () => setNavigation(true));
        closeNavigation.addEventListener("click", () =>
            setNavigation(false, true),
        );
        navigationBackdrop.addEventListener("click", () =>
            setNavigation(false, true),
        );
        document.addEventListener("keydown", (event) => {
            if (!document.body.classList.contains("navigation-open")) return;
            if (event.key === "Escape") setNavigation(false, true);
            if (event.key === "Tab") {
                const items = [
                    ...sidebar.querySelectorAll("a[href], button, input"),
                ].filter(
                    (item) => item.getClientRects().length && !item.disabled,
                );
                const first = items[0],
                    last = items.at(-1);
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
        mobileNavigation.addEventListener("change", () => setNavigation(false));
        setNavigation(false);
    }
})();
