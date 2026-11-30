<style>
    /* ===== ألوان عيادة أروى ===== */
    :root {
        --arwa-navy: #0d2a4a;
        --arwa-navy-dark: #081d35;
        --arwa-teal: #13968f;
        --arwa-active-bg: #e3f4f3;
    }

    /* ===== اللوغو ===== */
    .arwa-brand { display: inline-flex; align-items: center; height: 100%; }
    .arwa-logo { height: 100%; width: auto; max-width: 100%; object-fit: contain; }
    .arwa-logo-white { display: none; }
    .fi-sidebar .arwa-logo-color, .dark .arwa-logo-color { display: none; }
    .fi-sidebar .arwa-logo-white, .dark .arwa-logo-white { display: block; }

    /* ===== القائمة الجانبية الغامقة ===== */
    .fi-sidebar.fi-main-sidebar {
        background: linear-gradient(180deg, var(--arwa-navy) 0%, var(--arwa-navy-dark) 100%) !important;
        border-inline-end: none !important;
    }

    .fi-sidebar .fi-sidebar-header {
        background: transparent !important;
        box-shadow: none !important;
        border-bottom: 1px solid rgba(255, 255, 255, .08) !important;
    }

    .fi-sidebar .fi-sidebar-header-controls button,
    .fi-sidebar .fi-sidebar-header button,
    .fi-sidebar .fi-sidebar-group-collapse-btn,
    .fi-sidebar .fi-sidebar-footer button {
        color: rgba(255, 255, 255, .6) !important;
    }

    .fi-sidebar .fi-sidebar-group-label {
        color: rgba(255, 255, 255, .45) !important;
        text-transform: uppercase;
        letter-spacing: .04em;
        font-size: .72rem;
    }

    .fi-sidebar .fi-sidebar-item-btn {
        color: rgba(255, 255, 255, .85) !important;
        border-radius: .6rem;
        transition: background-color .15s ease;
    }

    .fi-sidebar .fi-sidebar-item-label { color: inherit !important; }

    .fi-sidebar .fi-sidebar-item-icon { color: rgba(255, 255, 255, .55) !important; }

    .fi-sidebar .fi-sidebar-item-btn:hover,
    .fi-sidebar .fi-sidebar-item-btn:focus-visible {
        background-color: rgba(255, 255, 255, .08) !important;
    }

    .fi-sidebar .fi-sidebar-item-grouped-border-part { background-color: rgba(255, 255, 255, .2) !important; }

    /* العنصر الفعّال: فاتح */
    .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        background-color: var(--arwa-active-bg) !important;
        color: var(--arwa-navy) !important;
        font-weight: 600;
    }

    .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-icon {
        color: var(--arwa-teal) !important;
    }

    .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label {
        color: var(--arwa-navy) !important;
    }

    .fi-sidebar .fi-sidebar-item.fi-active .fi-sidebar-item-grouped-border-part {
        background-color: var(--arwa-teal) !important;
    }

    /* scrollbar هادي على الخلفية الغامقة */
    .fi-sidebar .fi-sidebar-nav { scrollbar-color: rgba(255, 255, 255, .2) transparent; }
</style>
