<style>
    /* ============================================================
       SENTRA — GLOBAL SAAS ALERTDIALOG & TOAST SYSTEM
       Standar desain SaaS modern (Stripe / Linear / Shadcn UI)
       Berlaku seragam untuk SuperAdmin, Admin PPA, & Admin Dinsos.
       ============================================================ */
    .swal2-container.swal2-backdrop-show {
        background: rgba(15, 23, 42, 0.45) !important;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }

    /* Permukaan dasar semua modal SweetAlert2 (termasuk loading/info) */
    .swal2-popup:not(.swal2-toast) {
        width: 420px !important;
        max-width: calc(100vw - 32px) !important;
        padding: 24px !important;
        border-radius: 16px !important;
        background: #FFFFFF !important;
        border: 1px solid #E2E8F0 !important;
        box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.12),
                    0 8px 10px -6px rgba(15, 23, 42, 0.06) !important;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        color: #0F172A !important;
    }

    .swal2-popup.sentra-swal-wide {
        width: 480px !important;
    }

    /* Tata letak SaaS AlertDialog (rata kiri konten, rata kanan tombol) */
    .swal2-popup.sentra-swal-popup {
        text-align: left !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-title {
        padding: 0 !important;
        margin: 0 0 8px 0 !important;
        font-size: 1.05rem !important;
        font-weight: 600 !important;
        line-height: 1.4 !important;
        letter-spacing: -0.015em !important;
        color: #0F172A !important;
        text-align: left !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-html-container {
        padding: 0 !important;
        margin: 0 !important;
        font-size: 0.875rem !important;
        line-height: 1.58 !important;
        color: #475569 !important;
        text-align: left !important;
    }

    /* Icon badge 44x44px soft-tinted (menggantikan ikon animasi besar bawaan) */
    .swal2-popup.sentra-swal-popup .swal2-icon.sentra-swal-badge {
        width: 44px !important;
        height: 44px !important;
        min-width: 44px !important;
        margin: 0 0 16px 0 !important;
        border-radius: 12px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 1.125rem !important;
        line-height: 1 !important;
        box-shadow: none !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-icon.sentra-swal-badge .swal2-icon-content {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 1.125rem !important;
        line-height: 1 !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-icon.sentra-swal-badge--primary {
        background: var(--sentra-confirm-soft, #ECFDF5) !important;
        border: 1px solid var(--sentra-confirm-soft-border, #A7F3D0) !important;
        color: var(--sentra-confirm-accent, #059669) !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-icon.sentra-swal-badge--logout {
        background: var(--sentra-confirm-soft, #ECFDF5) !important;
        border: 1px solid var(--sentra-confirm-soft-border, #A7F3D0) !important;
        color: var(--sentra-confirm-accent, #059669) !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-icon.sentra-swal-badge--danger {
        background: #FEF2F2 !important;
        border: 1px solid #FECACA !important;
        color: #DC2626 !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-icon.sentra-swal-badge--warning {
        background: #FFFBEB !important;
        border: 1px solid #FDE68A !important;
        color: #D97706 !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-icon.sentra-swal-badge--info {
        background: #F0F9FF !important;
        border: 1px solid #BAE6FD !important;
        color: #0284C7 !important;
    }

    /* Footer tombol rata kanan */
    .swal2-popup.sentra-swal-popup .swal2-actions {
        width: 100% !important;
        margin: 22px 0 0 0 !important;
        padding: 16px 0 0 0 !important;
        border-top: 1px solid #F1F5F9 !important;
        display: flex !important;
        justify-content: flex-end !important;
        align-items: center !important;
        gap: 10px !important;
        flex-wrap: nowrap !important;
    }

    /* Tombol standar SaaS */
    .swal2-popup.sentra-swal-popup .swal2-styled {
        margin: 0 !important;
        height: 38px !important;
        padding: 0 16px !important;
        border-radius: 10px !important;
        font-family: inherit !important;
        font-size: 0.845rem !important;
        font-weight: 600 !important;
        line-height: 1 !important;
        letter-spacing: -0.005em !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        transition: background-color 150ms ease, border-color 150ms ease, box-shadow 150ms ease, transform 120ms ease !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-styled:active {
        transform: scale(0.98) !important;
    }

    /* Tombol Batal: putih outline bersih, tidak pernah merah */
    .swal2-popup.sentra-swal-popup .swal2-cancel {
        background-color: #FFFFFF !important;
        color: #334155 !important;
        border: 1px solid #CBD5E1 !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-cancel:hover {
        background-color: #F8FAFC !important;
        border-color: #94A3B8 !important;
        color: #0F172A !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-cancel:focus {
        box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.25) !important;
    }

    /* Tombol Konfirmasi */
    .swal2-popup.sentra-swal-popup .swal2-confirm {
        color: #FFFFFF !important;
        border: 1px solid transparent !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08) !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--primary,
    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--logout {
        background-color: var(--sentra-confirm-accent, #059669) !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--primary:hover,
    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--logout:hover {
        background-color: var(--sentra-confirm-accent-hover, #047857) !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--primary:focus,
    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--logout:focus {
        box-shadow: 0 0 0 3px var(--sentra-confirm-ring, rgba(5, 150, 105, 0.25)) !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--danger {
        background-color: #DC2626 !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--danger:hover {
        background-color: #B91C1C !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--danger:focus {
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.25) !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--warning {
        background-color: #D97706 !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--warning:hover {
        background-color: #B45309 !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--warning:focus {
        box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.25) !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--info {
        background-color: #0284C7 !important;
    }

    .swal2-popup.sentra-swal-popup .swal2-confirm.sentra-swal-btn--info:hover {
        background-color: #0369A1 !important;
    }

    /* Dialog non-sentra (mis. loading / success bawaan Swal) tetap ringkas & proporsional */
    .swal2-popup:not(.swal2-toast):not(.sentra-swal-popup) .swal2-title {
        font-size: 1.1rem !important;
        font-weight: 600 !important;
        color: #0F172A !important;
        margin-bottom: 0.45rem !important;
    }

    .swal2-popup:not(.swal2-toast):not(.sentra-swal-popup) .swal2-html-container {
        font-size: 0.875rem !important;
        color: #475569 !important;
        margin: 0.35rem 0 !important;
    }

    .swal2-popup:not(.swal2-toast):not(.sentra-swal-popup) .swal2-icon {
        font-size: 0.72rem !important;
        margin: 0.5em auto 0.5em !important;
    }

    .swal2-popup:not(.swal2-toast):not(.sentra-swal-popup) .swal2-styled {
        padding: 0.55rem 1.1rem !important;
        border-radius: 10px !important;
        font-size: 0.85rem !important;
        font-weight: 600 !important;
    }

    /* Toast notifikasi bergaya SaaS */
    .swal2-popup.swal2-toast {
        width: auto !important;
        max-width: 390px !important;
        padding: 0.85rem 1.1rem !important;
        border-radius: 12px !important;
        background: #FFFFFF !important;
        border: 1px solid #E2E8F0 !important;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.12),
                    0 4px 10px -6px rgba(15, 23, 42, 0.06) !important;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
    }

    .swal2-popup.swal2-toast .swal2-title {
        font-size: 0.88rem !important;
        font-weight: 600 !important;
        color: #0F172A !important;
        line-height: 1.35 !important;
        margin: 0 0.5rem !important;
    }

    /* Responsif mobile: tombol bertumpuk penuh agar mudah ditekan */
    @media (max-width: 480px) {
        .swal2-popup:not(.swal2-toast) {
            padding: 20px !important;
        }

        .swal2-popup.sentra-swal-popup .swal2-actions {
            flex-direction: column-reverse !important;
            align-items: stretch !important;
        }

        .swal2-popup.sentra-swal-popup .swal2-styled {
            width: 100% !important;
        }
    }

    .action-button-container > * {
        margin-right: 0.4rem;
        margin-bottom: 0.4rem;
    }
</style>

<script data-navigate-once>
    (function () {
        'use strict';

        function getPanelTheme() {
            var isDinsos = document.body && document.body.classList.contains('dinsos-admin');
            if (isDinsos) {
                return {
                    accent: '#EA580C',
                    accentHover: '#C2410C',
                    soft: '#FFF7ED',
                    softBorder: '#FED7AA',
                    ring: 'rgba(234, 88, 12, 0.25)'
                };
            }

            return {
                accent: '#059669',
                accentHover: '#047857',
                soft: '#ECFDF5',
                softBorder: '#A7F3D0',
                ring: 'rgba(5, 150, 105, 0.25)'
            };
        }

        function applyThemeVars(popup) {
            if (!popup) return;
            var t = getPanelTheme();
            popup.style.setProperty('--sentra-confirm-accent', t.accent);
            popup.style.setProperty('--sentra-confirm-accent-hover', t.accentHover);
            popup.style.setProperty('--sentra-confirm-soft', t.soft);
            popup.style.setProperty('--sentra-confirm-soft-border', t.softBorder);
            popup.style.setProperty('--sentra-confirm-ring', t.ring);
        }

        function resolveIconHtml(variant, customIcon) {
            if (customIcon) {
                return '<i class="fa-solid ' + customIcon + '"></i>';
            }
            switch (variant) {
                case 'danger':
                    return '<i class="fa-solid fa-triangle-exclamation"></i>';
                case 'warning':
                    return '<i class="fa-solid fa-triangle-exclamation"></i>';
                case 'logout':
                    return '<i class="fa-solid fa-right-from-bracket"></i>';
                case 'info':
                    return '<i class="fa-solid fa-circle-info"></i>';
                default:
                    return '<i class="fa-solid fa-circle-check"></i>';
            }
        }

        /**
         * Dialog konfirmasi standar SaaS global.
         * @param {Object} opts
         * @returns {Promise<{isConfirmed: boolean}>}
         */
        window.sentraConfirm = function (opts) {
            opts = opts || {};
            var variant = opts.variant || 'primary';
            var title = opts.title || 'Konfirmasi Tindakan';
            var text = opts.text || '';
            var html = opts.html || null;
            var confirmText = opts.confirmText || 'Ya, Lanjutkan';
            var cancelText = opts.cancelText || 'Batal';
            var wide = !!opts.wide;
            var icon = opts.icon || null;

            if (typeof window.Swal === 'undefined') {
                var plainMsg = title + (text ? '\n\n' + text : '');
                return Promise.resolve({ isConfirmed: window.confirm(plainMsg) });
            }

            var popupClasses = ['sentra-swal-popup'];
            if (wide) popupClasses.push('sentra-swal-wide');

            var swalOpts = {
                title: title,
                iconHtml: resolveIconHtml(variant, icon),
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: cancelText,
                reverseButtons: true,
                focusCancel: opts.focusCancel !== undefined ? !!opts.focusCancel : (variant === 'danger'),
                buttonsStyling: true,
                customClass: {
                    popup: popupClasses.join(' '),
                    icon: 'sentra-swal-badge sentra-swal-badge--' + variant,
                    confirmButton: 'sentra-swal-btn--' + variant
                },
                didOpen: function (popup) {
                    applyThemeVars(popup);
                    if (typeof opts.didOpen === 'function') {
                        opts.didOpen(popup);
                    }
                }
            };

            if (html) {
                swalOpts.html = html;
            } else if (text) {
                swalOpts.text = text;
            }

            return window.Swal.fire(swalOpts);
        };

        /**
         * Dialog alert/validasi ringkas standar SaaS global (pengganti native alert).
         * @param {Object|string} opts
         * @returns {Promise}
         */
        window.sentraAlert = function (opts) {
            if (typeof opts === 'string') {
                opts = { text: opts };
            }
            opts = opts || {};
            var variant = opts.variant || 'warning';
            var title = opts.title || (variant === 'danger' ? 'Terjadi Kesalahan' : 'Perhatian');
            var text = opts.text || '';
            var confirmText = opts.confirmText || 'Mengerti';

            if (typeof window.Swal === 'undefined') {
                window.alert(text || title);
                return Promise.resolve({ isConfirmed: true });
            }

            return window.Swal.fire({
                title: title,
                text: text,
                iconHtml: resolveIconHtml(variant, opts.icon || null),
                showCancelButton: false,
                confirmButtonText: confirmText,
                buttonsStyling: true,
                customClass: {
                    popup: 'sentra-swal-popup',
                    icon: 'sentra-swal-badge sentra-swal-badge--' + variant,
                    confirmButton: 'sentra-swal-btn--' + variant
                },
                didOpen: function (popup) {
                    applyThemeVars(popup);
                }
            });
        };

        // Delegated interceptor untuk seluruh <form data-confirm ...>
        // Tahan terhadap Livewire wire:navigate dan partial reload [data-live-region].
        if (!window.__sentraConfirmDelegated) {
            window.__sentraConfirmDelegated = true;
            document.addEventListener('submit', function (event) {
                var form = event.target;
                if (!form || !form.hasAttribute || !form.hasAttribute('data-confirm')) return;
                if (form.dataset.sentraConfirmed === '1') {
                    delete form.dataset.sentraConfirmed;
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                window.sentraConfirm({
                    title: form.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan',
                    text: form.getAttribute('data-confirm-text') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
                    confirmText: form.getAttribute('data-confirm-btn') || 'Ya, Lanjutkan',
                    cancelText: form.getAttribute('data-confirm-cancel') || 'Batal',
                    variant: form.getAttribute('data-confirm-variant') || 'primary',
                    icon: form.getAttribute('data-confirm-icon') || null
                }).then(function (result) {
                    if (result && result.isConfirmed) {
                        form.dataset.sentraConfirmed = '1';
                        form.submit();
                    }
                });
            }, true);
        }
    })();
</script>
