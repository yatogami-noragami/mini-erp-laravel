<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Mini ERP') — BrightLine Manufacturing</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-name">BrightLine Manufacturing</div>
            <div class="brand-sub">Mini ERP</div>
        </div>
        <nav class="sidebar-nav" aria-label="Main navigation">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="nav-en">Dashboard</span>
                <span class="nav-zh">儀表板</span>
            </a>
            <a href="{{ route('inventory.index') }}" class="{{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                <span class="nav-en">Inventory</span>
                <span class="nav-zh">庫存</span>
            </a>
            <a href="{{ route('work-orders.index') }}" class="{{ request()->routeIs('work-orders.*') ? 'active' : '' }}">
                <span class="nav-en">Work Orders</span>
                <span class="nav-zh">製令</span>
            </a>
            <a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.*') ? 'active' : '' }}">
                <span class="nav-en">Orders</span>
                <span class="nav-zh">訂單</span>
            </a>
            <a href="{{ route('bom.index') }}" class="{{ request()->routeIs('bom.*') ? 'active' : '' }}">
                <span class="nav-en">BOM</span>
                <span class="nav-zh">料表</span>
            </a>
            <a href="{{ route('material-orders.index') }}" class="{{ request()->routeIs('material-orders.*') ? 'active' : '' }}">
                <span class="nav-en">Material Orders</span>
                <span class="nav-zh">採購單</span>
            </a>
        </nav>
        <div class="sidebar-footer">
            @auth
                <div class="user-line">Signed in as {{ auth()->user()->name ?? auth()->user()->email }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm btn-block">Log out</button>
                </form>
            @endauth
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <h1>
                @yield('heading', 'Mini ERP')
                @hasSection('heading_zh')
                    <span class="title-zh">@yield('heading_zh')</span>
                @endif
            </h1>
        </header>

        <main class="content">
            @if (session('success'))
                <div class="alert alert-success" role="alert">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-error" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <strong>Please fix the following:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
