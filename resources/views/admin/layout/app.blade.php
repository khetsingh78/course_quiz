<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Online Course')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="{{ URL::asset('admin/img/favicon.ico') }}" rel="icon">

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --admin-primary: #4f46e5;
            --admin-primary-dark: #4338ca;
            --admin-border: #e2e8f0;
            --admin-muted: #64748b;
        }

        body {
            font-family: 'Inter', sans-serif;
            background:
                radial-gradient(circle at top right, rgba(99, 102, 241, 0.06), transparent 28rem),
                #f8fafc;
        }

        * {
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }

        input,
        textarea,
        select {
            transition: border-color .18s ease, box-shadow .18s ease, background-color .18s ease;
        }

        input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        textarea,
        select {
            border-radius: .75rem;
            background-color: #fff;
        }

        input:focus,
        textarea:focus,
        select:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, .10) !important;
        }

        button,
        a {
            -webkit-tap-highlight-color: transparent;
        }

        button:focus-visible,
        a:focus-visible {
            outline: 3px solid rgba(99, 102, 241, .35);
            outline-offset: 2px;
        }

        label {
            letter-spacing: -.01em;
        }

        table th {
            white-space: nowrap;
        }

        .admin-card {
            border: 1px solid var(--admin-border);
            box-shadow: 0 1px 2px rgba(15, 23, 42, .02), 0 10px 30px rgba(15, 23, 42, .035);
        }

        .admin-content {
            min-height: 0;
            background: transparent;
        }

        header.h-20 {
            background: rgba(255, 255, 255, .96);
            backdrop-filter: blur(16px);
            box-shadow: 0 1px 0 rgba(226, 232, 240, .72);
        }

        main .bg-white.rounded-2xl {
            box-shadow: 0 1px 2px rgba(15, 23, 42, .025), 0 12px 32px rgba(15, 23, 42, .045);
        }

        main table {
            min-width: 720px;
        }

        main div.rounded-2xl:has(> table) {
            overflow-x: auto !important;
            overscroll-behavior-x: contain;
        }

        main table thead tr {
            background: #f8fafc;
        }

        main table th {
            color: #64748b;
            font-size: .68rem;
            letter-spacing: .12em;
        }

        main table td {
            vertical-align: middle;
        }

        main tbody tr {
            transition: background-color .16s ease;
        }

        main tbody tr:hover {
            background-color: #f8fafc;
        }

        main form .space-y-8 > section h2 {
            letter-spacing: -.025em;
        }

        main form input[type="file"] {
            max-width: 100%;
        }

        main [class*="fixed"][class*="inset-0"][class*="z-50"] {
            padding: 1rem;
        }

        main [class*="fixed"][class*="inset-0"][class*="z-50"] > div {
            max-height: calc(100vh - 2rem);
            overflow-y: auto;
            border: 1px solid rgba(226, 232, 240, .9);
            box-shadow: 0 24px 80px rgba(15, 23, 42, .22);
        }

        main .prose {
            color: #1e293b;
        }

        main [class*="px-8"].overflow-y-auto {
            background:
                linear-gradient(180deg, rgba(248, 250, 252, .42), rgba(248, 250, 252, 0));
        }

        @media (max-width: 767px) {
            header.h-20 {
                height: auto;
                min-height: 5rem;
                flex-wrap: wrap;
                gap: .75rem;
                padding: .875rem 1rem;
            }

            header.h-20 > div:last-child {
                flex-wrap: wrap;
            }

            main .overflow-y-auto.p-8,
            main .p-8.overflow-y-auto,
            main > .overflow-y-auto {
                padding: 1rem !important;
            }

            main table {
                min-width: 680px;
            }

            main .grid.grid-cols-3 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 1rem;
            }

            main .w-40.h-24 {
                width: 7rem;
                height: 5.5rem;
            }
        }

        @media (max-width: 1023px) {
            #admin-sidebar {
                position: fixed;
                inset: 0 auto 0 0;
                z-index: 60;
                width: 18rem;
                transform: translateX(-100%);
                transition: transform .25s ease;
                box-shadow: 20px 0 50px rgba(15, 23, 42, .12);
            }

            #admin-sidebar.mobile-open {
                transform: translateX(0);
            }

            #admin-sidebar-backdrop.mobile-open {
                display: block;
            }
        }
    </style>
    @stack('css')
</head>

<body class="bg-slate-50 text-slate-900">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        @include('admin/layout/partial/sidebar')
        <button id="admin-sidebar-backdrop" type="button"
            class="fixed inset-0 z-50 hidden bg-slate-950/40 backdrop-blur-sm lg:hidden"
            aria-label="Close sidebar"></button>
        <!-- Main Content -->
        <main class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            @yield('header', view('admin.layout.partial.header'))
            @yield('content')

        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function sweet(status, message) {
            Swal.fire({
                toast: true,
                position: 'top-end', // Top-right
                icon: status === "success" ? 'success' : 'error',
                title: message,
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true
            });
        }
    </script>
    @if (session('success'))
        <script>
            sweet("success", "{{ session('success') }}");
        </script>
    @endif
    @if (session('error'))
        <script>
            sweet("error", "{{ session('error') }}");
        </script>
    @endif

    <script>
   
    </script>
    <script>
        const adminSidebar = document.getElementById('admin-sidebar');
        const adminBackdrop = document.getElementById('admin-sidebar-backdrop');
        const openAdminSidebar = () => {
            adminSidebar?.classList.add('mobile-open');
            adminBackdrop?.classList.add('mobile-open');
        };
        const closeAdminSidebar = () => {
            adminSidebar?.classList.remove('mobile-open');
            adminBackdrop?.classList.remove('mobile-open');
        };
        document.getElementById('admin-menu-button')?.addEventListener('click', openAdminSidebar);
        document.getElementById('admin-sidebar-close')?.addEventListener('click', closeAdminSidebar);
        adminBackdrop?.addEventListener('click', closeAdminSidebar);
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) closeAdminSidebar();
        });
    </script>
    <script>
        function confirmDelete(action) {
            // console.log(action);
            
            let token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch(action, {
                    method: "DELETE",
                    headers: {
                        "X-CSRF-TOKEN": token
                    },
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        sweet('success', data.message);
                        location.reload();
                    } else {
                        sweet('error', data.message);
                    }
                })
                .catch(error => {
                    sweet('error', error);
                });
        }
    </script>
    @stack('script')
</body>

</html>
