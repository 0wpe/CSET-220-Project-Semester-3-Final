<!DOCTYPE html>
<html lang="en" data-theme="{{ auth()->check() ? auth()->user()->theme_preference : 'auto' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @auth
        @unless (session('remembered'))
            {{-- Without "Remember me", closing every tab of the app ends the login.
                 Each open tab keeps a heartbeat in localStorage and removes it when
                 it closes. A tab that opens with no other live tab, and that was not
                 already part of this login, logs out before showing anything. --}}
            <script>
                (function () {
                    try {
                        var PREFIX = 'tempo-tab:';
                        var STALE_MS = 2 * 60 * 1000;
                        var fresh = @json((bool) session('fresh_login'));
                        var known = sessionStorage.getItem('tempo-login') === '1';
                        var now = Date.now();
                        var otherTabOpen = false;

                        for (var i = 0; i < localStorage.length; i++) {
                            var key = localStorage.key(i);
                            if (key && key.indexOf(PREFIX) === 0) {
                                if (now - Number(localStorage.getItem(key)) < STALE_MS) {
                                    otherTabOpen = true;
                                } else {
                                    localStorage.removeItem(key);
                                }
                            }
                        }

                        if (!fresh && !known && !otherTabOpen) {
                            document.documentElement.style.visibility = 'hidden';
                            var token = document.querySelector('meta[name="csrf-token"]').content;
                            fetch(@json(route('logout')), {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': token },
                                credentials: 'same-origin'
                            }).finally(function () {
                                location.replace('/login');
                            });
                            return;
                        }

                        sessionStorage.setItem('tempo-login', '1');
                        var tabKey = PREFIX + Math.random().toString(36).slice(2);
                        var beat = function () { localStorage.setItem(tabKey, String(Date.now())); };
                        beat();
                        setInterval(beat, 30000);
                        addEventListener('pageshow', beat);
                        addEventListener('pagehide', function () { localStorage.removeItem(tabKey); });
                    } catch (e) {
                        // Storage unavailable (private mode etc.): rely on the session cookie.
                    }
                })();
            </script>
        @endunless
    @endauth

    <title>@yield('title', 'Tempo HR')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --sidebar-width: clamp(240px, 18vw, 300px);

            /* Light Theme */
            --color-primary: #176454;
            --color-primary-dark: #124F43;
            --color-background: #F6F8F7;
            --color-surface: #FFFFFF;
            --color-surface-alt: #E7F0EB;
            --color-text: #172E29;
            --color-muted: #71817C;
            --color-border: #E3EAE7;
            --color-accent: #176454;
            --color-shadow: rgba(23, 46, 41, 0.08);

            --page-padding-x: clamp(20px, 3vw, 55px);
            --page-padding-y: clamp(24px, 2.5vw, 44px);

            --font-size-base: clamp(14px, 0.2vw + 13px, 16px);

            color-scheme: light;
        }

        /* Manual Dark Theme */
        html[data-theme="dark"] {
            --color-primary: #35DDB4;
            --color-primary-dark: #20B994;
            --color-background: #071513;
            --color-surface: #102522;
            --color-surface-alt: #17332E;
            --color-text: #F0F7F4;
            --color-muted: #A5BBB3;
            --color-border: #28443D;
            --color-accent: #42E5BD;
            --color-shadow: rgba(0, 0, 0, 0.25);

            color-scheme: dark;
        }

        /* Automatic Theme: Follow Browser/Device Preference */
        @media (prefers-color-scheme: dark) {
            html[data-theme="auto"] {
                --color-primary: #35DDB4;
                --color-primary-dark: #20B994;
                --color-background: #071513;
                --color-surface: #102522;
                --color-surface-alt: #17332E;
                --color-text: #F0F7F4;
                --color-muted: #A5BBB3;
                --color-border: #28443D;
                --color-accent: #42E5BD;
                --color-shadow: rgba(0, 0, 0, 0.25);

                color-scheme: dark;
            }
        }

        @media (prefers-color-scheme: light) {
            html[data-theme="auto"] {
                color-scheme: light;
            }
        }

        * {
            box-sizing: border-box;
        }

        html {
            min-height: 100%;
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--color-background);
            color: var(--color-text);
            font-family: 'Inter', Arial, sans-serif;
            font-size: var(--font-size-base);
            line-height: 1.5;
            overflow-x: hidden;
        }

        main {
            width: 100%;
            min-width: 0;
            min-height: 100vh;
        }

        button,
        input,
        select,
        textarea {
            font: inherit;
        }

        select {
            color-scheme: inherit;
        }

        select option {
            background-color: var(--color-surface);
            color: var(--color-text);
        }

        button {
            cursor: pointer;
        }

        img {
            max-width: 100%;
        }

        @media (min-width: 768px) {
            body:not(.login-layout) main {
                width: calc(100% - var(--sidebar-width));
                margin-left: var(--sidebar-width);
            }
        }

        @media (max-width: 767px) {
            main {
                min-height: calc(100vh - 76px);
                min-height: calc(100svh - 76px);
            }
        }
    </style>
</head>

<body class="{{ request()->routeIs('login') || request()->is('login') ? 'login-layout' : '' }}">

    @yield('content')

    @stack('scripts')

</body>

</html>