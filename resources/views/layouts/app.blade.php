<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
    <meta name="auth-user-id" content="{{ auth()->id() }}">
    @if(auth()->user()->isAdministrator())
    <meta name="auth-is-administrator" content="1">
    @endif
    @endauth
    <title>@yield('title', config('app.name', 'Melichinkul'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/sweetalert-config.js') }}?v={{ filemtime(public_path('js/sweetalert-config.js')) }}"></script>
    <style>
        /* Estilos para SweetAlert2 en modo oscuro - sin texto negro */
        .swal2-popup {
            @apply bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100;
        }
        .swal2-title {
            @apply text-gray-900 dark:text-white;
        }
        .swal2-content, .swal2-html-container {
            @apply text-gray-600 dark:text-gray-300;
        }
        .swal2-confirm {
            @apply bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600;
        }
        .swal2-cancel {
            @apply bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-200;
        }
        .swal2-toast {
            @apply bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700;
        }
        /* Colores semánticos en modo oscuro: éxito=verde, error=rojo, advertencia=ámbar, info=azul */
        .dark .swal2-popup.swal2-success .swal2-title,
        .dark .swal2-popup.swal2-success .swal2-html-container { color: #86efac; }
        .dark .swal2-popup.swal2-error .swal2-title,
        .dark .swal2-popup.swal2-error .swal2-html-container { color: #fca5a5; }
        .dark .swal2-popup.swal2-warning .swal2-title,
        .dark .swal2-popup.swal2-warning .swal2-html-container { color: #fcd34d; }
        .dark .swal2-popup.swal2-question .swal2-title,
        .dark .swal2-popup.swal2-question .swal2-html-container { color: #93c5fd; }
        /* BADGES modo oscuro: forzar fondo y texto legibles (Correctivo, Preventivo, etc.) - solo elementos con rounded-full */
        html.dark [class*="rounded-full"][class*="bg-orange"],
        .dark [class*="rounded-full"][class*="bg-orange"] {
            background-color: #c2410c !important;
            color: #fed7aa !important;
        }
        html.dark [class*="rounded-full"][class*="bg-blue"],
        .dark [class*="rounded-full"][class*="bg-blue"] {
            background-color: #1d4ed8 !important;
            color: #bfdbfe !important;
        }
        html.dark [class*="rounded-full"][class*="bg-purple"],
        .dark [class*="rounded-full"][class*="bg-purple"] {
            background-color: #6d28d9 !important;
            color: #e9d5ff !important;
        }
        html.dark [class*="rounded-full"][class*="bg-green"],
        .dark [class*="rounded-full"][class*="bg-green"] {
            background-color: #15803d !important;
            color: #bbf7d0 !important;
        }
        html.dark [class*="rounded-full"][class*="bg-yellow"],
        .dark [class*="rounded-full"][class*="bg-yellow"] {
            background-color: #ca8a04 !important;
            color: #fef08a !important;
        }
        html.dark [class*="rounded-full"][class*="bg-amber"],
        .dark [class*="rounded-full"][class*="bg-amber"] {
            background-color: #b45309 !important;
            color: #fde68a !important;
        }
        html.dark [class*="rounded-full"][class*="bg-red"],
        .dark [class*="rounded-full"][class*="bg-red"] {
            background-color: #b91c1c !important;
            color: #fecaca !important;
        }
        html.dark [class*="rounded-full"][class*="bg-gray"],
        .dark [class*="rounded-full"][class*="bg-gray"] {
            background-color: #4b5563 !important;
            color: #e5e7eb !important;
        }
        /* Badges con "rounded" (pestañas Certificaciones y Alertas) - mismo tratamiento */
        html.dark span[class*="inline-flex"][class*="rounded"][class*="bg-orange"],
        .dark span[class*="inline-flex"][class*="rounded"][class*="bg-orange"] {
            background-color: #c2410c !important;
            color: #fed7aa !important;
        }
        html.dark span[class*="inline-flex"][class*="rounded"][class*="bg-blue"],
        .dark span[class*="inline-flex"][class*="rounded"][class*="bg-blue"] {
            background-color: #1d4ed8 !important;
            color: #bfdbfe !important;
        }
        html.dark span[class*="inline-flex"][class*="rounded"][class*="bg-purple"],
        .dark span[class*="inline-flex"][class*="rounded"][class*="bg-purple"] {
            background-color: #6d28d9 !important;
            color: #e9d5ff !important;
        }
        html.dark span[class*="inline-flex"][class*="rounded"][class*="bg-green"],
        .dark span[class*="inline-flex"][class*="rounded"][class*="bg-green"] {
            background-color: #15803d !important;
            color: #bbf7d0 !important;
        }
        html.dark span[class*="inline-flex"][class*="rounded"][class*="bg-yellow"],
        .dark span[class*="inline-flex"][class*="rounded"][class*="bg-yellow"] {
            background-color: #ca8a04 !important;
            color: #fef08a !important;
        }
        html.dark span[class*="inline-flex"][class*="rounded"][class*="bg-amber"],
        .dark span[class*="inline-flex"][class*="rounded"][class*="bg-amber"] {
            background-color: #b45309 !important;
            color: #fde68a !important;
        }
        html.dark span[class*="inline-flex"][class*="rounded"][class*="bg-red"],
        .dark span[class*="inline-flex"][class*="rounded"][class*="bg-red"] {
            background-color: #b91c1c !important;
            color: #fecaca !important;
        }
        html.dark span[class*="inline-flex"][class*="rounded"][class*="bg-gray"],
        .dark span[class*="inline-flex"][class*="rounded"][class*="bg-gray"] {
            background-color: #4b5563 !important;
            color: #e5e7eb !important;
        }
        /* Pestaña Estadísticas: textos e iconos SIEMPRE legibles en modo oscuro */
        html.dark .vehicle-stats-tab .text-2xl,
        html.dark .vehicle-stats-tab .text-xl,
        html.dark .vehicle-stats-tab .text-sm,
        .dark .vehicle-stats-tab .text-2xl,
        .dark .vehicle-stats-tab .text-xl,
        .dark .vehicle-stats-tab .text-sm {
            color: #f9fafb !important;
        }
        html.dark .vehicle-stats-tab .text-xs,
        .dark .vehicle-stats-tab .text-xs {
            color: #d1d5db !important;
        }
        html.dark .vehicle-stats-tab i.fas,
        html.dark .vehicle-stats-tab i.far,
        html.dark .vehicle-stats-tab i.fab,
        .dark .vehicle-stats-tab i.fas,
        .dark .vehicle-stats-tab i.far,
        .dark .vehicle-stats-tab i.fab {
            color: #e5e7eb !important;
        }
        /* Pestaña Alertas: botón Posponer legible en modo oscuro */
        html.dark .vehicle-alerts-tab button[title="Posponer"],
        .dark .vehicle-alerts-tab button[title="Posponer"] {
            color: #fde047 !important;
        }
    </style>
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/select/1.7.0/css/select.dataTables.min.css">
    <style>
        /* DataTables - modo oscuro: todo el texto claro, sin negro */
        .dataTables_wrapper {
            color: #111827;
        }
        
        .dark .dataTables_wrapper {
            color: #e5e7eb !important;
        }
        
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            color: #374151;
        }
        
        .dark .dataTables_wrapper .dataTables_length,
        .dark .dataTables_wrapper .dataTables_filter,
        .dark .dataTables_wrapper .dataTables_info,
        .dark .dataTables_wrapper .dataTables_paginate {
            color: #e5e7eb !important;
        }
        
        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            background-color: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            padding: 0.375rem 0.75rem;
            color: #111827;
        }
        
        .dark .dataTables_wrapper .dataTables_length select,
        .dark .dataTables_wrapper .dataTables_filter input {
            background-color: #1f2937 !important;
            border-color: #4b5563 !important;
            color: #f9fafb !important;
        }
        
        table.dataTable {
            width: 100%;
            border-collapse: collapse;
        }
        
        table.dataTable thead th {
            background-color: #f9fafb;
            color: #374151;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.75rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .dark table.dataTable thead th {
            background-color: #111827 !important;
            color: #e5e7eb !important;
            border-bottom-color: #374151;
        }
        
        table.dataTable tbody td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            background-color: #ffffff;
            color: #111827;
        }
        
        .dark table.dataTable tbody td {
            background-color: #1f2937 !important;
            color: #f9fafb !important;
            border-bottom-color: #374151;
        }
        
        table.dataTable tbody tr:hover {
            background-color: #f9fafb;
        }
        
        .dark table.dataTable tbody tr:hover {
            background-color: #374151;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            padding: 0.25rem 0.75rem;
            margin: 0 0.25rem;
            border-radius: 0.375rem;
            color: #374151;
        }
        
        .dark .dataTables_wrapper .dataTables_paginate .paginate_button {
            color: #e5e7eb;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background-color: #f3f4f6;
        }
        
        .dark .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background-color: #4b5563;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background-color: #4f46e5;
            color: #ffffff;
        }
        
        .dark .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background-color: #6366f1;
            color: #ffffff;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .dataTables_wrapper .dataTables_processing {
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }
        
        .dark .dataTables_wrapper .dataTables_processing {
            background-color: #1f2937;
            border-color: #374151;
        }
        
        /* Estilos para botones de acción con iconos */
        table.dataTable tbody td .fa-eye,
        table.dataTable tbody td .fa-edit,
        table.dataTable tbody td .fa-trash-alt {
            font-size: 1.125rem;
            padding: 0.375rem;
            border-radius: 0.375rem;
            transition: all 0.2s;
        }
        
        table.dataTable tbody td .fa-eye:hover,
        table.dataTable tbody td .fa-edit:hover,
        table.dataTable tbody td .fa-trash-alt:hover {
            transform: scale(1.1);
        }
        
        /* Estilos para botones de DataTables */
        .dt-buttons {
            margin-bottom: 1rem;
        }
        
        .dt-buttons button {
            background-color: #4f46e5;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .dt-buttons button:hover {
            background-color: #4338ca;
        }
        
        .dark .dt-buttons button {
            background-color: #6366f1;
            color: #ffffff;
        }
        
        .dark .dt-buttons button:hover {
            background-color: #818cf8;
        }
        
        /* Dropdown de columnas */
        .dt-button-collection {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }
        
        .dark .dt-button-collection {
            background-color: #1f2937;
            border-color: #374151;
        }
        
        .dt-button-collection button {
            background-color: transparent;
            color: #374151;
            padding: 0.5rem 1rem;
            width: 100%;
            text-align: left;
            border: none;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .dt-button-collection button:hover {
            background-color: #f9fafb;
        }
        
        .dark .dt-button-collection button {
            color: #e5e7eb !important;
            border-bottom-color: #374151;
        }
        
        .dark .dt-button-collection button:hover {
            background-color: #374151 !important;
        }
        
        /* Ajustar layout de DataTables con botones */
        .dataTables_wrapper .dt-buttons {
            float: left;
            margin-bottom: 1rem;
        }
        
        .dataTables_wrapper .dataTables_length {
            float: left;
            margin-right: 1rem;
        }
        
        .dataTables_wrapper .dataTables_filter {
            float: right;
        }
        
        .dataTables_wrapper::after {
            content: "";
            display: table;
            clear: both;
        }
    </style>
    <script>
        // Detectar preferencia de modo oscuro del sistema
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <style>
        .ia-coin-wrap { perspective: 120px; display: inline-flex; }
        .ia-coin,
        html.dark .ia-coin,
        html.dark a[href] .ia-coin {
            width: 1.4rem;
            height: 1.4rem;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #facc15;
            color: #000 !important;
            -webkit-text-fill-color: #000 !important;
            font-size: 0.62rem;
            font-weight: 700;
            line-height: 1;
            letter-spacing: -0.03em;
            transform-style: preserve-3d;
            animation: ia-spin-y 2.2s linear infinite;
        }
        @keyframes ia-spin-y {
            from { transform: rotateY(0deg); }
            to { transform: rotateY(360deg); }
        }

        /* El marco (menú y barra superior) no se desplaza. Solo el contenido. */
        html, body {
            height: 100%;
            overflow: clip;
        }
        #melichinkul-app-shell,
        #sidebar,
        #app-column,
        main.main-content {
            position: relative;
            min-height: 0;
        }
        main.main-content,
        main.main-content .overflow-y-auto {
            overscroll-behavior: contain;
        }
    </style>
</head>
<body class="h-full bg-gray-50 dark:bg-gray-900 transition-colors duration-200">
    <div id="melichinkul-app-shell" class="flex h-full">
        <!-- Sidebar -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 transform -translate-x-full transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-0">
            <div class="flex flex-col h-full">
                <!-- Logo y Header -->
                <div class="flex items-center justify-between h-16 px-4 border-b border-gray-200 dark:border-gray-700">
                    <a href="{{ route('dashboard') }}" class="flex items-center">
                        <img id="logo-light" src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'Melichinkul') }}" class="h-24 w-auto">
                        <img id="logo-dark" src="{{ asset('images/logo-dark.png') }}" alt="{{ config('app.name', 'Melichinkul') }}" class="h-24 w-auto hidden">
                    </a>
                    <button id="sidebar-close" class="lg:hidden text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Navegación -->
                <nav class="flex-1 px-4 py-4 space-y-1 overflow-y-auto">
                    <a href="{{ route('dashboard') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('dashboard') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                        Dashboard
                    </a>

                    @can('vehicles.view')
                    <a href="{{ route('vehiculos.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('vehiculos.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                        </svg>
                        Vehículos
                    </a>
                    @endcan

                    @can('maintenances.view')
                    <a href="{{ route('tablero.index') }}"
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('tablero.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v6a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zm0 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"></path>
                        </svg>
                        Tablero
                    </a>
                    <a href="{{ route('mantenimientos.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('mantenimientos.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        Mantenimientos
                    </a>
                    <a href="{{ route('mantenimientos.calendario') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('mantenimientos.calendario') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        Calendario
                    </a>
                    @can('maintenances.pending_tasks')
                    <a href="{{ route('mantenimientos.tareas-pendientes') }}"
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('mantenimientos.tareas-pendientes') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                        </svg>
                        Tareas pendientes
                    </a>
                    @endcan
                    <a href="{{ route('plantillas.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('plantillas.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        Plantillas
                    </a>
                    @can('vehicles.view')
                    <a href="{{ route('plan-mantencion.index') }}"
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('plan-mantencion.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        Plan de mantención
                    </a>
                    @endcan
                    <a href="{{ route('checklist.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('checklist.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                        </svg>
                        Checklist
                    </a>
                    @endcan

                    @can('drivers.view')
                    <a href="{{ route('conductores.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('conductores.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        Conductores
                    </a>
                    @endcan

                    @can('mileage.view')
                    <a href="{{ route('kilometraje.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('kilometraje.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                        Kilometraje
                    </a>
                    @endcan

                    @can('alerts.view')
                    <a href="{{ route('alerts.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('alerts.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                        Alertas
                        <span id="alerts-badge" class="flex-shrink-0 min-w-[1.25rem] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-xs font-medium" aria-label="Alertas pendientes">—</span>
                    </a>
                    @endcan

                    @if (auth()->user()?->isAdministrator() && config('ai.enabled'))
                    <a href="{{ route('assistant') }}"
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('assistant') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path>
                        </svg>
                        <span>Asistente</span>
                        <span class="ia-coin-wrap ml-2" aria-hidden="true"><span class="ia-coin">ia</span></span>
                    </a>
                    @endif

                    <a href="{{ route('reportes.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('reportes.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        Reportes
                    </a>

                    @can('spare_parts.view')
                    <a href="{{ route('repuestos.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('repuestos.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                        Repuestos
                    </a>
                    @endcan

                    @can('suppliers.view')
                    <a href="{{ route('proveedores.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('proveedores.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                        Proveedores
                    </a>
                    @endcan

                    @can('purchases.view')
                    <a href="{{ route('compras.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('compras.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        Compras
                    </a>
                    @endcan

                    @can('inventory.view_movements')
                    <a href="{{ route('inventario.movimientos.index') }}" 
                       class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('inventario.movimientos.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                        </svg>
                        Movimientos
                    </a>
                    @endcan

                    @if(auth()->user()->can('users.manage') || auth()->user()->can('audit.view') || auth()->user()->can('roles.manage'))
                    <details class="group/admin" {{ request()->routeIs('usuarios.*', 'audit.*', 'access_logs.*', 'roles.*') ? 'open' : '' }}>
                        <summary class="nav-item flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 cursor-pointer list-none text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 [&::-webkit-details-marker]:hidden">
                            <svg class="w-5 h-5 mr-2 flex-shrink-0 transition-transform duration-200 group-open/admin:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                            <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <span>Administrar</span>
                        </summary>
                        <div class="mt-1 space-y-1">
                            @can('users.manage')
                            <a href="{{ route('usuarios.index') }}" 
                               class="nav-item flex items-center pl-8 pr-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('usuarios.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                </svg>
                                Usuarios
                            </a>
                            @endcan
                            @can('audit.view')
                            <a href="{{ route('audit.index') }}" 
                               class="nav-item flex items-center pl-8 pr-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('audit.index') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                Auditoría
                            </a>
                            <a href="{{ route('access_logs.index') }}" 
                               class="nav-item flex items-center pl-8 pr-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('access_logs.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                                Accesos
                            </a>
                            @endcan
                            @can('roles.manage')
                            <a href="{{ route('roles.index') }}" 
                               class="nav-item flex items-center pl-8 pr-3 py-2 text-sm font-medium rounded-lg transition-colors duration-150 {{ request()->routeIs('roles.*') ? 'bg-indigo-50 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                </svg>
                                Roles y permisos
                            </a>
                            @endcan
                        </div>
                    </details>
                    @endif
                </nav>

                <!-- Footer del Sidebar -->
                <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="h-8 w-8 rounded-full bg-indigo-500 dark:bg-indigo-600 flex items-center justify-center text-white text-sm font-medium">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                </div>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ Auth::user()->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ ucfirst(Auth::user()->rol) }}</p>
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center justify-center px-3 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors duration-150">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Overlay para móvil -->
        <div id="sidebar-overlay" class="fixed inset-0 bg-gray-600 bg-opacity-75 z-40 lg:hidden hidden"></div>

        <!-- Contenido principal -->
        <div id="app-column" class="flex-1 flex flex-col overflow-hidden lg:ml-0">
            <!-- Header superior -->
            <header class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 h-16 flex items-center justify-between px-4 lg:px-6 gap-4">
                <button id="sidebar-toggle" class="lg:hidden text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>

                @can('vehicles.view')
                <div class="flex-1 max-w-md hidden sm:block relative" id="header-search-wrap">
                    <input type="text" id="header-search-patente" placeholder="Buscar por patente..." autocomplete="off"
                        class="w-full px-3 py-2 pl-9 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <svg class="w-5 h-5 absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <div id="header-search-results" class="absolute left-0 right-0 top-full mt-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg z-50 hidden overflow-hidden"></div>
                </div>
                @endcan

                <div class="flex items-center space-x-2 sm:space-x-4">
                    <!-- Campana de notificaciones -->
                    @auth
                    @php $unreadCount = auth()->user()->unreadNotifications()->count(); @endphp
                    <div class="relative group">
                        <button type="button" id="notifications-toggle" class="p-2 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors duration-150 cursor-pointer z-50 relative" aria-label="Notificaciones" aria-expanded="false" aria-haspopup="true">
                            <i class="fas fa-bell w-5 h-5"></i>
                            @if($unreadCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 min-w-[1.25rem] h-5 px-1 inline-flex items-center justify-center rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                            @endif
                        </button>
                        <div id="notifications-dropdown" class="absolute right-0 mt-2 w-80 sm:w-96 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg z-50 overflow-hidden hidden">
                            <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                                <span class="font-semibold text-gray-900 dark:text-white">Notificaciones</span>
                                @if($unreadCount > 0)
                                    <form method="post" action="{{ route('notifications.readAll') }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">Marcar todas leídas</button>
                                    </form>
                                @endif
                            </div>
                            <div class="max-h-80 overflow-y-auto">
                                @forelse(auth()->user()->unreadNotifications()->latest()->take(15)->get() as $notification)
                                    <a href="{{ route('notifications.read', $notification->id) }}" class="block px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 border-b border-gray-100 dark:border-gray-700 last:border-0 text-left">
                                        <p class="text-sm text-gray-900 dark:text-white">{{ $notification->data['message'] ?? 'Nueva notificación' }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $notification->created_at->diffForHumans() }}</p>
                                    </a>
                                @empty
                                    <p class="px-4 py-6 text-sm text-gray-500 dark:text-gray-400 text-center">No hay notificaciones nuevas</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                    <script>
                    (function() {
                        var btn = document.getElementById('notifications-toggle');
                        var dropdown = document.getElementById('notifications-dropdown');
                        if (btn && dropdown) {
                            btn.addEventListener('click', function(e) { e.stopPropagation(); dropdown.classList.toggle('hidden'); });
                            document.addEventListener('click', function() { dropdown.classList.add('hidden'); });
                            dropdown.addEventListener('click', function(e) { e.stopPropagation(); });
                        }
                    })();
                    </script>
                    @endauth
                    <!-- Toggle modo oscuro -->
                    <button id="theme-toggle" type="button" class="p-2 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors duration-150 cursor-pointer z-50 relative">
                        <svg id="theme-icon-light" class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                        <svg id="theme-icon-dark" class="w-5 h-5 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
                        </svg>
                    </button>
                </div>
            </header>

            <!-- Contenido -->
            <main class="main-content flex-1 overflow-y-auto bg-gray-50 dark:bg-gray-900 p-4 lg:p-6">
                <!-- Los mensajes flash ahora se muestran con SweetAlert2, no necesitamos estos divs -->

                @yield('content')
            </main>
        </div>
    </div>

    @livewireScripts
    <!-- Interceptar wire:confirm de Livewire para usar SweetAlert -->
    <script>
        // Interceptar wire:confirm cuando Livewire actualiza el DOM
        document.addEventListener('livewire:init', () => {
            Livewire.hook('morph.updated', ({ el, component }) => {
                setTimeout(() => {
                    el.querySelectorAll('[wire\\:confirm]:not([data-swal-converted])').forEach(element => {
                        const originalConfirm = element.getAttribute('wire:confirm');
                        const wireClick = element.getAttribute('wire:click');
                        
                        if (originalConfirm && wireClick) {
                            element.removeAttribute('wire:confirm');
                            element.setAttribute('data-swal-converted', 'true');
                            
                            element.addEventListener('click', function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                
                                swalConfirmDelete('¿Estás seguro?', originalConfirm, 'Sí, eliminar')
                                    .then((result) => {
                                        if (result.isConfirmed) {
                                            const match = wireClick.match(/delete\((\d+)\)/);
                                            if (match) {
                                                const id = parseInt(match[1]);
                                                component.call('delete', id);
                                            }
                                        }
                                    });
                            });
                        }
                    });
                }, 100);
            });
        });

        // Interceptar wire:confirm en elementos existentes al cargar
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                document.querySelectorAll('[wire\\:confirm]:not([data-swal-converted])').forEach(element => {
                    const originalConfirm = element.getAttribute('wire:confirm');
                    const wireClick = element.getAttribute('wire:click');
                    
                    if (originalConfirm && wireClick) {
                        element.removeAttribute('wire:confirm');
                        element.setAttribute('data-swal-converted', 'true');
                        
                        element.addEventListener('click', function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            
                            swalConfirmDelete('¿Estás seguro?', originalConfirm, 'Sí, eliminar')
                                .then((result) => {
                                    if (result.isConfirmed) {
                                        const wireId = element.closest('[wire\\:id]')?.getAttribute('wire:id');
                                        if (wireId) {
                                            const component = Livewire.find(wireId);
                                            if (component) {
                                                const match = wireClick.match(/delete\((\d+)\)/);
                                                if (match) {
                                                    const id = parseInt(match[1]);
                                                    component.call('delete', id);
                                                }
                                            }
                                        }
                                    }
                                });
                        });
                    }
                });
            }, 500);
        });
    </script>
    <!-- jQuery y DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.colVis.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/select/1.7.0/js/dataTables.select.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <!-- DataTables Config debe cargarse después de DataTables pero antes de @stack('scripts') -->
    <script src="{{ asset('js/datatables-config.js') }}"></script>
    @stack('scripts')
    <script>
        // Mostrar mensajes flash de Laravel con SweetAlert2
        @if(session('success'))
            swalSuccess('{{ session('success') }}');
        @endif

        @if(session('error'))
            swalError('{{ session('error') }}');
        @endif

        @if(session('warning'))
            swalWarning('{{ session('warning') }}');
        @endif

        @if(session('info'))
            swalInfo('{{ session('info') }}');
        @endif
    </script>
    <script>
        // Función para actualizar logos según el modo
        function updateLogos() {
            const isDark = document.documentElement.classList.contains('dark');
            const logoLight = document.getElementById('logo-light');
            const logoDark = document.getElementById('logo-dark');
            
            if (logoLight && logoDark) {
                if (isDark) {
                    logoLight.classList.add('hidden');
                    logoDark.classList.remove('hidden');
                } else {
                    logoLight.classList.remove('hidden');
                    logoDark.classList.add('hidden');
                }
            }
        }

        // Toggle modo oscuro - ejecutar inmediatamente
        (function() {
            function initThemeToggle() {
                const themeToggle = document.getElementById('theme-toggle');
                if (!themeToggle) {
                    console.warn('Theme toggle button not found');
                    return;
                }
                
                // Remover cualquier listener previo
                themeToggle.onclick = null;
                
                themeToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const html = document.documentElement;
                    const isDark = html.classList.contains('dark');
                    
                    if (isDark) {
                        html.classList.remove('dark');
                        localStorage.setItem('theme', 'light');
                    } else {
                        html.classList.add('dark');
                        localStorage.setItem('theme', 'dark');
                    }
                    
                    updateLogos(); // Actualizar logos
                    console.log('Theme toggled to:', isDark ? 'light' : 'dark');
                });
                
                // Agregar estilo de cursor
                themeToggle.style.cursor = 'pointer';
            }
            
            // Actualizar logos al cargar
            updateLogos();
            
            // Observar cambios en la clase dark
            const observer = new MutationObserver(updateLogos);
            observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class']
            });
            
            // Intentar inicializar inmediatamente
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initThemeToggle);
            } else {
                initThemeToggle();
            }
        })();

        // Resto del código cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle sidebar en móvil
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebar-toggle');
            const sidebarClose = document.getElementById('sidebar-close');
            const sidebarOverlay = document.getElementById('sidebar-overlay');

            function openSidebar() {
                if (sidebar) {
                    sidebar.classList.remove('-translate-x-full');
                }
                if (sidebarOverlay) {
                    sidebarOverlay.classList.remove('hidden');
                }
            }

            function closeSidebar() {
                if (sidebar) {
                    sidebar.classList.add('-translate-x-full');
                }
                if (sidebarOverlay) {
                    sidebarOverlay.classList.add('hidden');
                }
            }

            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', openSidebar);
            }
            if (sidebarClose) {
                sidebarClose.addEventListener('click', closeSidebar);
            }
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', closeSidebar);
            }

            // Cerrar sidebar al hacer clic en un enlace (móvil)
            document.querySelectorAll('.nav-item').forEach(item => {
                item.addEventListener('click', () => {
                    if (window.innerWidth < 1024) {
                        closeSidebar();
                    }
                });
            });

            // Badge de alertas pendientes (polling cada 30 s)
            const alertsBadge = document.getElementById('alerts-badge');
            if (alertsBadge) {
                function updateAlertsBadge() {
                    fetch("{{ route('alerts.summary') }}", { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                        .then(function(r) { return r.json(); })
                        .then(function(data) {
                            var total = data.total || 0;
                            var criticas = data.criticas || 0;
                            alertsBadge.textContent = total > 0 ? total : '—';
                            if (criticas > 0) {
                                alertsBadge.classList.add('alerts-badge--critical');
                            } else {
                                alertsBadge.classList.remove('alerts-badge--critical');
                            }
                        })
                        .catch(function() { alertsBadge.textContent = '—'; });
                }
                updateAlertsBadge();
                setInterval(updateAlertsBadge, 30000);
            }

            // Búsqueda rápida por patente en header
            const searchInput = document.getElementById('header-search-patente');
            const searchResults = document.getElementById('header-search-results');
            const searchWrap = document.getElementById('header-search-wrap');
            if (searchInput && searchResults && searchWrap) {
                let debounceTimer = null;
                searchInput.addEventListener('input', function() {
                    clearTimeout(debounceTimer);
                    const q = this.value.trim();
                    if (q.length < 2) {
                        searchResults.classList.add('hidden');
                        searchResults.innerHTML = '';
                        return;
                    }
                    debounceTimer = setTimeout(function() {
                        fetch("{{ route('vehiculos.search') }}?q=" + encodeURIComponent(q), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                        })
                        .then(r => r.json())
                        .then(function(res) {
                            const data = res.data || [];
                            if (data.length === 0) {
                                searchResults.innerHTML = '<div class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400">Sin resultados</div>';
                            } else {
                                searchResults.innerHTML = data.map(function(v) {
                                    return '<a href="{{ url("vehiculos") }}/' + v.id + '" class="block px-3 py-2 text-sm text-gray-900 dark:text-white hover:bg-gray-100 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-0">' +
                                        '<span class="font-medium">' + (v.license_plate || '') + '</span> ' +
                                        '<span class="text-gray-500 dark:text-gray-400">' + (v.brand || '') + ' ' + (v.model || '') + '</span></a>';
                                }).join('');
                            }
                            searchResults.classList.remove('hidden');
                        })
                        .catch(function() {
                            searchResults.innerHTML = '<div class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400">Error al buscar</div>';
                            searchResults.classList.remove('hidden');
                        });
                    }, 300);
                });
                searchInput.addEventListener('focus', function() {
                    if (searchResults.innerHTML && !searchResults.classList.contains('hidden')) {
                        searchResults.classList.remove('hidden');
                    }
                });
                document.addEventListener('click', function(e) {
                    if (!searchWrap.contains(e.target)) {
                        searchResults.classList.add('hidden');
                    }
                });
            }
        });
    </script>
    @auth
    @if (auth()->user()->isAdministrator())
    <script>
        /**
         * Aviso de documentos o licencias: una fila por vehículo o conductor, ancho y con scroll propio.
         * options: storageKey, defaultTitle, subjectLabel, itemsLabel, feminine.
         */
        window.showReminderModal = function (payload, options) {
            if (!payload || !payload.slot || !window.Swal) return;
            if (localStorage.getItem(options.storageKey) === payload.slot) return;
            localStorage.setItem(options.storageKey, payload.slot);
            const escapeHtml = function (value) {
                return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
                });
            };
            const items = payload.items || [];
            const groups = [];
            const byKey = {};
            items.forEach(function (item) {
                const key = item.subject || item.title || '';
                if (!byKey[key]) {
                    byKey[key] = { subject: item.subject || item.title, note: item.subject_note, url: item.url || payload.url || '/alertas', items: [] };
                    groups.push(byKey[key]);
                }
                byKey[key].items.push(item);
            });
            const expiredCount = items.filter(function (item) { return item.expired; }).length;
            const soonCount = items.length - expiredCount;
            const chip = function (item) {
                if (!item.detail) {
                    return '<div style="font-size:.85rem">' + escapeHtml(item.message || item.title) + '</div>';
                }
                const expired = !!item.expired;
                let when = item.due_date ? (expired ? 'venció ' : 'vence ') + item.due_date : '';
                if (!expired && item.days != null) {
                    when += item.days === 0 ? ' (hoy)' : ' (' + item.days + (item.days === 1 ? ' día)' : ' días)');
                }
                const style = expired
                    ? 'background:rgba(239,68,68,.14);border:1px solid rgba(239,68,68,.45);color:#b91c1c'
                    : 'background:rgba(245,158,11,.14);border:1px solid rgba(245,158,11,.5);color:#92400e';
                return '<span style="display:inline-block;margin:2px 6px 2px 0;padding:2px 10px;border-radius:9999px;font-size:.82rem;white-space:nowrap;' + style + '">'
                    + '<strong>' + escapeHtml(item.detail) + '</strong>' + (when ? ' · ' + escapeHtml(when) : '') + '</span>';
            };
            const rows = groups.map(function (group) {
                return '<tr style="border-top:1px solid rgba(148,163,184,.35)">'
                    + '<td style="padding:8px 12px 8px 0;vertical-align:top;white-space:nowrap">'
                    + '<a href="' + escapeHtml(group.url) + '" style="font-weight:600;color:#4f46e5">' + escapeHtml(group.subject) + '</a>'
                    + (group.note ? '<div style="font-size:.78rem;opacity:.75">' + escapeHtml(group.note) + '</div>' : '')
                    + '</td><td style="padding:6px 0;vertical-align:top">' + group.items.map(chip).join('') + '</td></tr>';
            }).join('');
            const summary = items.length + ' ' + options.itemsLabel + (groups.length > 1 ? ' en ' + groups.length + ' ' + options.subjectLabel : '')
                + ': ' + [expiredCount ? expiredCount + ' ' + (options.feminine ? 'vencida' : 'vencido') + (expiredCount === 1 ? '' : 's') : '', soonCount ? soonCount + ' por vencer' : ''].filter(Boolean).join(' y ') + '.';
            window.Swal.fire({
                icon: 'warning',
                title: payload.title || options.defaultTitle,
                width: 'min(960px, 96vw)',
                html: '<div style="text-align:left">'
                    + '<p style="font-weight:600;margin:0 0 4px">' + escapeHtml(summary) + '</p>'
                    + '<p style="font-size:.85rem;opacity:.8;margin:0 0 10px">' + escapeHtml(payload.message) + '</p>'
                    + '<div style="max-height:55vh;overflow:auto"><table style="width:100%;border-collapse:collapse">' + rows + '</table></div>'
                    + '</div>',
                confirmButtonText: 'Ver alertas',
                showCancelButton: true,
                cancelButtonText: 'Entendido',
            }).then(function (result) {
                if (result.isConfirmed && payload.url) {
                    window.location.href = payload.url;
                }
            });
        };
        window.showCirculationReminder = function (payload) {
            window.showReminderModal(payload, {
                storageKey: 'melichinkul-circulation-reminder-slot-v2',
                defaultTitle: 'Documentos de circulación por vencer',
                subjectLabel: 'vehículos',
                itemsLabel: 'documentos',
            });
        };
        document.addEventListener('DOMContentLoaded', function () {
            fetch('/alertas/documentos-aviso', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(function (response) { return response.ok ? response.json() : null; })
                .then(function (data) { if (data && data.show) window.showCirculationReminder(data); })
                .catch(function () {});
        });
    </script>
    @endif
    {{-- DA-I: solo usuarios autenticados; ranking con sesión + CSRF (véase rutas api/game) --}}
    <script src="{{ asset('js/game-integration.js') }}"></script>
    @endauth
</body>
</html>
