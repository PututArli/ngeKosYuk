<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>@yield('title', 'ngeKosYuk') - ngeKosYuk</title>
    @auth
    <script>
        /* Re-validate session when restored from browser back-forward cache after logout. */
        window.addEventListener('pageshow', function (event) {
            var navEntries = window.performance && window.performance.getEntriesByType
                ? window.performance.getEntriesByType('navigation')
                : [];
            var isBackForward = event.persisted || (navEntries.length > 0 && navEntries[0].type === 'back_forward');

            if (!isBackForward) {
                return;
            }

            document.documentElement.style.visibility = 'hidden';

            fetch('{{ route('auth.session-check') }}', {
                method: 'GET',
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Session invalid');
                }
                return response.json();
            })
            .then(function (data) {
                if (!data || !data.authenticated) {
                    window.location.replace('{{ url('/login') }}');
                } else {
                    document.documentElement.style.visibility = 'visible';
                }
            })
            .catch(function () {
                window.location.replace('{{ url('/login') }}');
            });
        });
    </script>
    @endauth
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo/logo-ngekosyuk.jpeg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script>
        /* Apply saved theme before first paint to prevent light-to-dark flicker. */
        (function () {
            try {
                var saved = localStorage.getItem('nk-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = (saved === 'dark' || saved === 'light') ? saved : (prefersDark ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
                document.documentElement.setAttribute('data-bs-theme', theme);
                document.documentElement.style.colorScheme = theme;
            } catch (e) {}
        })();
    </script>
    <style>
        :root {
            color-scheme: light;
            --nk-blue: #1E40AF;
            --nk-blue-hover: #1E3A8A;
            --nk-blue-btn: #1E40AF;
            --nk-blue-btn-hover: #1E3A8A;
            --nk-blue-soft: #EFF6FF;
            --nk-blue-border: #BFDBFE;
            --nk-teal: #0F766E;
            --nk-teal-btn: #0F766E;
            --nk-teal-soft: #F0FDFA;
            --nk-teal-border: #99F6E4;
            --nk-bg: #F8FAFC;
            --nk-surface: #FFFFFF;
            --nk-surface-subtle: #F1F5F9;
            --nk-border: #E2E8F0;
            --nk-border-strong: #CBD5E1;
            --nk-ink: #0F172A;
            --nk-muted: #475569;

            /* Semantic status tokens (WCAG AA verified >= 6.3:1) */
            --nk-emerald-bg: #D1FAE5;
            --nk-emerald-ink: #065F46;
            --nk-amber-bg: #FEF3C7;
            --nk-amber-ink: #92400E;
            --nk-rose-bg: #FFE4E6;
            --nk-rose-ink: #9F1239;
            --nk-rose-border: #FECDD3;
            --nk-danger-btn: #B91C1C;
            --nk-danger-btn-hover: #991B1B;
            --nk-row-danger-bg: #FFF1F2;
        }

        [data-theme="dark"] {
            color-scheme: dark;
            --nk-blue: #60A5FA;
            --nk-blue-hover: #93C5FD;
            --nk-blue-btn: #2563EB;
            --nk-blue-btn-hover: #1D4ED8;
            --nk-blue-soft: #172554;
            --nk-blue-border: #1E3A8A;
            --nk-teal: #2DD4BF;
            --nk-teal-btn: #0F766E;
            --nk-teal-soft: #042F2E;
            --nk-teal-border: #115E59;
            --nk-bg: #0B1120;
            --nk-surface: #111827;
            --nk-surface-subtle: #1E293B;
            --nk-border: #1E293B;
            --nk-border-strong: #334155;
            --nk-ink: #F8FAFC;
            --nk-muted: #94A3B8;

            --nk-emerald-bg: #064E3B;
            --nk-emerald-ink: #6EE7B7;
            --nk-amber-bg: #451A03;
            --nk-amber-ink: #FCD34D;
            --nk-rose-bg: #4C0519;
            --nk-rose-ink: #FDA4AF;
            --nk-rose-border: #881337;
            --nk-danger-btn: #DC2626;
            --nk-danger-btn-hover: #B91C1C;
            --nk-row-danger-bg: #260B15;
        }

        /* Suppress component hover transitions during theme switches so all surfaces repaint in one frame, while letting the theme toggle icon complete its rotation. */
        html.nk-theme-switching,
        html.nk-theme-switching *:not(.nk-theme-toggle):not(.nk-theme-toggle *),
        html.nk-theme-switching *:not(.nk-theme-toggle):not(.nk-theme-toggle *)::before,
        html.nk-theme-switching *:not(.nk-theme-toggle):not(.nk-theme-toggle *)::after {
            transition: none !important;
            animation: none !important;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            background-color: var(--nk-bg);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--nk-ink);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            margin: 0;
        }

        .font-mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            font-variant-numeric: tabular-nums;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }

        /* Accessible Focus & Interactive Affordance */
        a[href], button:not(:disabled), [role="button"], input[type="submit"]:not(:disabled), input[type="button"]:not(:disabled), input[type="checkbox"]:not(:disabled), input[type="radio"]:not(:disabled), select:not(:disabled), label[for] {
            cursor: pointer;
        }

        button:disabled, [aria-disabled="true"], input:disabled, select:disabled, textarea:disabled {
            cursor: not-allowed;
        }

        :focus-visible {
            outline: 2px solid var(--nk-blue);
            outline-offset: 2px;
        }

        /* Navigation Bar */
        .nk-navbar {
            background-color: var(--nk-surface);
            border-bottom: 1px solid var(--nk-border);
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .nk-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.625rem;
            text-decoration: none;
            color: var(--nk-ink);
            font-weight: 700;
            font-size: 1.125rem;
            letter-spacing: -0.02em;
        }

        .nk-brand:hover {
            color: var(--nk-blue);
        }

        .nk-brand-logo {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--nk-border);
        }

        .nk-brand-role {
            font-size: 0.72rem;
            font-weight: 600;
            padding: 0.15rem 0.5rem;
            border-radius: 4px;
            background-color: var(--nk-blue-soft);
            color: var(--nk-blue);
            letter-spacing: 0.01em;
        }

        .nk-nav-list {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .nk-navbar-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: nowrap;
        }

        @media (max-width: 575.98px) {
            .nk-navbar-row {
                flex-wrap: wrap;
                gap: 0.5rem;
            }
        }

        .nk-navbar-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-left: auto;
            flex-shrink: 0;
        }

        .nk-nav-link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.45rem 0.75rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--nk-muted);
            text-decoration: none;
            border-radius: 6px;
            white-space: nowrap;
            transition: color 0.15s ease, background-color 0.15s ease;
            position: relative;
        }

        .nk-nav-link:hover {
            color: var(--nk-ink);
            background-color: var(--nk-surface-subtle);
        }

        .nk-nav-link.active {
            color: var(--nk-blue);
            background-color: var(--nk-blue-soft);
            font-weight: 600;
        }

        /* Minimalist Navbar Profile Button */
        .nk-user-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            height: 38px;
            padding: 0 0.7rem 0 0.375rem;
            border: 1px solid var(--nk-border-strong);
            border-radius: 10px;
            background-color: var(--nk-surface);
            text-decoration: none;
            color: var(--nk-ink);
            transition: border-color 0.18s ease, background-color 0.18s ease, transform 0.15s ease;
        }

        .nk-user-pill:hover {
            border-color: var(--nk-blue);
            background-color: var(--nk-surface-subtle);
            color: var(--nk-ink);
        }

        .nk-user-pill:active {
            transform: scale(0.97);
        }

        .nk-user-pill.active {
            border-color: var(--nk-blue-border);
            background-color: var(--nk-blue-soft);
            color: var(--nk-blue);
        }

        .nk-user-avatar {
            width: 26px;
            height: 26px;
            border-radius: 999px;
            background-color: #E2E8F0;
            color: #0F172A;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            flex-shrink: 0;
            transition: background-color 0.18s ease, color 0.18s ease;
        }

        [data-theme="dark"] .nk-user-avatar {
            background-color: #1E293B;
            color: #F8FAFC;
        }

        .nk-user-pill.active .nk-user-avatar {
            background-color: var(--nk-blue-btn);
            color: #FFFFFF;
        }

        .nk-user-name {
            font-size: 0.825rem;
            font-weight: 500;
            color: inherit;
            max-width: 132px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1;
        }

        .nk-user-pill.active .nk-user-name {
            font-weight: 600;
        }

        @media (max-width: 575.98px) {
            .nk-user-pill {
                width: 38px;
                padding: 0;
            }
        }

        @media (pointer: coarse) {
            .nk-user-pill {
                height: 44px;
            }
        }

        @media (pointer: coarse) and (max-width: 575.98px) {
            .nk-user-pill {
                width: 44px;
            }
        }

        /* Structural Page Header */
        .nk-page-header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-end;
            gap: 1rem;
            padding-bottom: 1.25rem;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--nk-border);
        }

        .nk-page-title {
            font-size: clamp(1.35rem, 2vw, 1.65rem);
            font-weight: 700;
            color: var(--nk-ink);
            letter-spacing: -0.025em;
            margin: 0;
            line-height: 1.2;
        }

        .nk-page-subtitle {
            font-size: 0.9rem;
            color: var(--nk-muted);
            margin: 0.35rem 0 0 0;
            max-width: 65ch;
        }

        /* Structural Cards & Surfaces */
        .nk-card {
            background-color: var(--nk-surface);
            border: 1px solid var(--nk-border);
            border-radius: 10px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .nk-card-interactive:hover {
            border-color: var(--nk-border-strong);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        .nk-card-header {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--nk-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
        }

        .nk-card-title {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--nk-ink);
            margin: 0;
            letter-spacing: -0.01em;
        }

        /* Metric Ledger Strip (Replaces AI-slop 4 rainbow icon cards) */
        .nk-metric-strip {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            background-color: var(--nk-surface);
            border: 1px solid var(--nk-border);
            border-radius: 10px;
            overflow: hidden;
        }

        .nk-metric-cell {
            padding: 1.15rem 1.35rem;
            border-right: 1px solid var(--nk-border);
            border-bottom: 1px solid var(--nk-border);
        }

        .nk-metric-cell:last-child {
            border-right: none;
        }

        .nk-metric-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--nk-muted);
            margin-bottom: 0.35rem;
            display: block;
        }

        .nk-metric-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--nk-ink);
            letter-spacing: -0.025em;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }

        .nk-metric-sub {
            font-size: 0.78rem;
            color: var(--nk-muted);
            margin-top: 0.3rem;
        }

        /* Buttons */
        .btn-nk-primary {
            background-color: var(--nk-blue-btn);
            color: #FFFFFF;
            border: 1px solid var(--nk-blue-btn);
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.55rem 1.1rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .btn-nk-primary:hover, .btn-nk-primary:focus {
            background-color: var(--nk-blue-btn-hover);
            border-color: var(--nk-blue-btn-hover);
            color: #FFFFFF;
        }

        .btn-nk-secondary {
            background-color: var(--nk-surface);
            color: var(--nk-ink);
            border: 1px solid var(--nk-border-strong);
            font-weight: 500;
            font-size: 0.875rem;
            padding: 0.55rem 1rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .btn-nk-secondary:hover, .btn-nk-secondary:focus {
            background-color: var(--nk-surface-subtle);
            color: var(--nk-ink);
            border-color: var(--nk-muted);
        }

        .btn-nk-teal {
            background-color: var(--nk-teal-btn);
            color: #FFFFFF;
            border: 1px solid var(--nk-teal-btn);
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.55rem 1.1rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            text-decoration: none;
            transition: opacity 0.15s ease;
        }

        .btn-nk-teal:hover {
            opacity: 0.92;
            color: #FFFFFF;
        }

        .btn-nk-danger {
            background-color: var(--nk-danger-btn);
            color: #FFFFFF;
            border: 1px solid var(--nk-danger-btn);
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.55rem 1.1rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .btn-nk-danger:hover, .btn-nk-danger:focus {
            background-color: var(--nk-danger-btn-hover);
            border-color: var(--nk-danger-btn-hover);
            color: #FFFFFF;
        }

        .btn-nk-danger:disabled,
        .btn-nk-primary:disabled,
        .btn-nk-secondary:disabled,
        .btn-nk-teal:disabled {
            opacity: 0.55;
        }

        .btn-nk-danger-outline {
            background-color: var(--nk-surface);
            color: var(--nk-rose-ink);
            border: 1px solid var(--nk-rose-border);
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.55rem 1rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .btn-nk-danger-outline:hover, .btn-nk-danger-outline:focus {
            background-color: var(--nk-rose-bg);
            border-color: var(--nk-rose-ink);
            color: var(--nk-rose-ink);
        }

        /* Compact single-line table row action buttons */
        .nk-table-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: nowrap;
            gap: 0.4rem;
            white-space: nowrap;
        }

        .nk-table-actions form {
            margin: 0;
            display: inline-flex;
        }

        .btn-nk-sm {
            height: 32px;
            padding: 0 0.72rem;
            font-size: 0.78rem;
            line-height: 1;
            border-radius: 7px;
            white-space: nowrap;
        }

        @media (pointer: coarse) {
            .btn-nk-sm {
                height: 38px;
                padding: 0 0.82rem;
            }
        }

        .nk-theme-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            padding: 0;
            border-radius: 10px;
            border: 1px solid var(--nk-border-strong);
            background-color: var(--nk-surface);
            color: #1E3A8A;
            flex-shrink: 0;
            position: relative;
            overflow: hidden;
            transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.15s ease, color 0.25s ease;
        }

        [data-theme="dark"] .nk-theme-toggle {
            color: #FCD34D;
        }

        .nk-theme-toggle:hover {
            background-color: var(--nk-surface-subtle);
            border-color: var(--nk-blue);
        }

        .nk-theme-toggle:active {
            transform: scale(0.92);
        }

        @media (pointer: coarse) {
            .nk-theme-toggle {
                width: 44px;
                height: 44px;
            }
        }

        .nk-theme-toggle-stage {
            position: relative;
            width: 20px;
            height: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .nk-theme-svg {
            position: absolute;
            inset: 0;
            margin: auto;
            width: 19px;
            height: 19px;
            transform-origin: center;
            transition: transform 0.52s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.28s ease;
            will-change: transform, opacity;
        }

        /* Light mode: Moon visible, Sun rotated away */
        .nk-theme-svg-moon {
            opacity: 1;
            transform: rotate(0deg) scale(1);
        }

        .nk-theme-svg-sun {
            opacity: 0;
            transform: rotate(-180deg) scale(0.45);
        }

        .nk-theme-toggle:hover .nk-theme-svg-moon {
            transform: rotate(-16deg) scale(1.06);
        }

        /* Dark mode: Sun visible, Moon rotated away */
        [data-theme="dark"] .nk-theme-svg-moon {
            opacity: 0;
            transform: rotate(180deg) scale(0.45);
        }

        [data-theme="dark"] .nk-theme-svg-sun {
            opacity: 1;
            transform: rotate(0deg) scale(1);
        }

        [data-theme="dark"] .nk-theme-toggle:hover .nk-theme-svg-sun {
            transform: rotate(22deg) scale(1.06);
        }

        /* Semantic Status Badges (Rectangular 6px radius, not floating pills) */
        .nk-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.2;
            white-space: nowrap;
        }

        .nk-badge-success {
            background-color: var(--nk-emerald-bg);
            color: var(--nk-emerald-ink);
        }

        .nk-badge-warning {
            background-color: var(--nk-amber-bg);
            color: var(--nk-amber-ink);
        }

        .nk-badge-danger {
            background-color: var(--nk-rose-bg);
            color: var(--nk-rose-ink);
        }

        .nk-badge-info {
            background-color: var(--nk-blue-soft);
            color: var(--nk-blue);
        }

        .nk-badge-teal {
            background-color: var(--nk-teal-soft);
            color: var(--nk-teal);
        }

        .nk-badge-neutral {
            background-color: var(--nk-surface-subtle);
            color: var(--nk-muted);
        }

        /* Segmented Filter Tabs */
        .nk-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 0.25rem;
            background-color: var(--nk-surface-subtle);
            padding: 0.25rem;
            border-radius: 8px;
            border: 1px solid var(--nk-border);
        }

        .nk-tab {
            padding: 0.4rem 0.85rem;
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--nk-muted);
            text-decoration: none;
            border-radius: 6px;
            border: none;
            background: transparent;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .nk-tab:hover {
            color: var(--nk-ink);
        }

        .nk-tab.active {
            background-color: var(--nk-surface);
            color: var(--nk-ink);
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
        }

        /* Data Tables */
        .nk-table {
            width: 100%;
            margin-bottom: 0;
            border-collapse: collapse;
        }

        .nk-table th {
            background-color: var(--nk-bg);
            color: var(--nk-muted);
            font-size: 0.76rem;
            font-weight: 600;
            padding: 0.75rem 1.15rem;
            border-bottom: 1px solid var(--nk-border);
            text-align: left;
            white-space: nowrap;
        }

        .nk-table td {
            padding: 0.9rem 1.15rem;
            vertical-align: middle;
            border-bottom: 1px solid var(--nk-border);
            color: var(--nk-ink);
            font-size: 0.875rem;
        }

        .nk-table tbody tr:last-child td {
            border-bottom: none;
        }

        .nk-table tbody tr:hover {
            background-color: var(--nk-surface-subtle);
        }

        .nk-table tbody tr.nk-row-blacklisted td:first-child {
            box-shadow: inset 3px 0 0 var(--nk-rose-ink);
        }

        .nk-table tbody tr.nk-row-blacklisted {
            background-color: var(--nk-row-danger-bg);
        }

        .nk-table tbody tr.nk-row-blacklisted:hover {
            background-color: var(--nk-rose-bg);
        }

        .nk-blacklist-panel {
            background-color: var(--nk-rose-bg);
            color: var(--nk-rose-ink);
            border: 1px solid var(--nk-rose-border);
            border-left: 4px solid var(--nk-rose-ink);
            border-radius: 8px;
            padding: 0.75rem 0.9rem;
        }

        .nk-banner-danger {
            border-left-color: var(--nk-rose-ink);
            background-color: var(--nk-row-danger-bg);
            border-color: var(--nk-rose-border);
        }

        .nk-reason-chip {
            font-size: 0.78rem;
            padding: 0.35rem 0.65rem;
            border-radius: 6px;
            border: 1px solid var(--nk-border-strong);
            background-color: var(--nk-bg);
            color: var(--nk-ink);
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .nk-reason-chip:hover {
            border-color: var(--nk-rose-ink);
            background-color: var(--nk-rose-bg);
            color: var(--nk-rose-ink);
        }

        .facility-chip-btn {
            font-size: 0.78rem;
            padding: 0.3rem 0.65rem;
            border-radius: 6px;
            border: 1px solid var(--nk-border-strong);
            background-color: var(--nk-bg);
            color: var(--nk-ink);
            transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
        }

        .facility-chip-btn:hover {
            border-color: var(--nk-blue);
            color: var(--nk-blue);
            background-color: var(--nk-blue-soft);
        }

        /* Form Controls */
        .form-label {
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--nk-ink);
            margin-bottom: 0.35rem;
        }

        .form-control, .form-select {
            border: 1px solid var(--nk-border-strong);
            border-radius: 8px;
            padding: 0.55rem 0.85rem;
            font-size: 0.875rem;
            color: var(--nk-ink);
            background-color: var(--nk-surface);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--nk-blue);
            box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.12);
        }

        /* Actionable Banner */
        .nk-banner {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 0.9rem 1.25rem;
            border-radius: 8px;
            border: 1px solid var(--nk-border);
            border-left: 4px solid var(--nk-blue);
            background-color: var(--nk-surface);
        }

        .font-mono {
            white-space: nowrap;
        }

        /* Pagination (Bootstrap 5 markup, brand palette) */
        .pagination {
            margin-bottom: 0;
            gap: 0.25rem;
        }

        .pagination .page-link {
            border: 1px solid var(--nk-border);
            border-radius: 6px !important;
            color: var(--nk-ink);
            font-size: 0.82rem;
            padding: 0.35rem 0.7rem;
            font-variant-numeric: tabular-nums;
        }

        .pagination .page-link:hover {
            background-color: var(--nk-blue-soft);
            border-color: var(--nk-blue-border);
            color: var(--nk-blue);
        }

        .pagination .page-item.active .page-link {
            background-color: var(--nk-blue-btn);
            border-color: var(--nk-blue-btn);
            color: #FFFFFF;
        }

        .pagination .page-item.disabled .page-link {
            color: var(--nk-border-strong);
            background-color: var(--nk-surface);
        }

        nav[role="navigation"] p.small.text-muted {
            margin-bottom: 0;
            color: var(--nk-muted) !important;
        }

        /* Bootstrap utility harmonization for Light and Dark modes */
        .text-secondary {
            color: var(--nk-muted) !important;
        }

        .text-dark {
            color: var(--nk-ink) !important;
        }

        .bg-white {
            background-color: var(--nk-surface) !important;
        }

        .bg-light, .table-light {
            background-color: var(--nk-surface-subtle) !important;
            color: var(--nk-ink) !important;
        }

        .border, .border-top, .border-bottom, .border-start, .border-end {
            border-color: var(--nk-border) !important;
        }

        .modal-content {
            background-color: var(--nk-surface);
            color: var(--nk-ink);
            border-color: var(--nk-border-strong);
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

@yield('content')

{{-- Modals must live outside tables; a div inside tbody breaks Bootstrap's modal layout. --}}
@stack('modals')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function () {
        function syncToggleButtons(theme) {
            var isDark = theme === 'dark';
            var nextLabel = isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';
            var buttons = document.querySelectorAll('[data-nk-theme-toggle]');
            buttons.forEach(function (btn) {
                btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                btn.setAttribute('aria-label', nextLabel);
                btn.setAttribute('title', nextLabel);
            });
        }

        function applyTheme(theme, persist) {
            var root = document.documentElement;
            root.classList.add('nk-theme-switching');
            root.setAttribute('data-theme', theme);
            root.setAttribute('data-bs-theme', theme);
            root.style.colorScheme = theme;
            syncToggleButtons(theme);

            // Force synchronous style recalculation while transitions are disabled.
            void root.offsetHeight;

            if (window.requestAnimationFrame) {
                window.requestAnimationFrame(function () {
                    root.classList.remove('nk-theme-switching');
                });
            } else {
                root.classList.remove('nk-theme-switching');
            }

            if (persist) {
                try {
                    localStorage.setItem('nk-theme', theme);
                } catch (e) {}
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            var current = document.documentElement.getAttribute('data-theme') || 'light';
            syncToggleButtons(current);

            document.querySelectorAll('[data-nk-theme-toggle]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var active = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
                    applyTheme(active === 'dark' ? 'light' : 'dark', true);
                });
            });

            if (window.matchMedia) {
                var media = window.matchMedia('(prefers-color-scheme: dark)');
                media.addEventListener('change', function (event) {
                    try {
                        if (!localStorage.getItem('nk-theme')) {
                            applyTheme(event.matches ? 'dark' : 'light', false);
                        }
                    } catch (e) {}
                });
            }
        });
    })();
</script>
@stack('scripts')
</body>
</html>
