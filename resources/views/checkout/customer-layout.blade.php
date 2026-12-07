<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'My orders | Growya')</title>@include('public.partials.assets')
</head>

<body class="g-public">@include('public.partials.site-header')<main id="main-content">@yield('content')</main>
    @include('public.partials.site-footer')<x-growya-web-push /></body>

</html>
