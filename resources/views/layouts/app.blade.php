<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('img/yara-icon.png') }}" type="image/png">
<link rel="shortcut icon" href="{{ asset('img/yara-icon.png') }}" type="image/png">
<link rel="apple-touch-icon" href="{{ asset('img/yara-icon.png') }}">
    <title>{{ $title ?? config('app.name') }}</title>

    <!-- Font Awesome -->
    <script src="https://kit.fontawesome.com/2ab1f3a5b3.js" crossorigin="anonymous"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body>
    @include('components.navbar')
    @include('components.sidebar')

    <main class="min-h-screen">
        {{ $slot }}
    </main>

    @include('components.footer')

    @livewireScripts

  @livewire('auth.auth-modal')
      @livewire('wishlist-modal')
          <script src="https://cdn.jsdelivr.net/npm/flowbite@4.0.1/dist/flowbite.min.js"></script>
</body>


</html>