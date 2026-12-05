<nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Toggle navigation">
                <i class="fas fa-bars"></i>
            </a>
        </li>
    </ul>

    <ul class="navbar-nav ml-auto">
        @auth
            <li class="nav-item d-flex align-items-center px-3 text-muted small">
                <i class="fas fa-user-circle mr-2"></i>
                <span>{{ Auth::user()->getFullname() }}</span>
            </li>
        @endauth
    </ul>
</nav>
