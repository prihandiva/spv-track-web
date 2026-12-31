<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

@include('components.layout.head')

<body class="bg-spv-bg text-gray-800 font-sans antialiased flex h-screen overflow-hidden"
      x-data="{ sidebarOpen: false }">

    @include('components.layout.sidebar')

    <!-- MAIN CONTENT WRAPPER -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden">

        @include('components.layout.header')

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-3 sm:p-4 lg:p-6 animate-fade-in">
            {{ $slot }}
        </main>

        @include('components.layout.footer')

    </div>

    <!-- Top-Right Auto-dismissing Toast Notification Pop-up (Directly under body) -->
    <x-toast-notification />
    <x-prevent-double-submit />

    <script src="{{ asset('js/drag-to-scroll.js') }}"></script>
</body>
</html>
