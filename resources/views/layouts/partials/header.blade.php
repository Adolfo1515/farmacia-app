<header class="mb-3 d-flex justify-content-between align-items-center">
    <a href="#" class="burger-btn d-block d-xl-none">
        <i class="bi bi-justify fs-3"></i>
    </a>

    <div class="ms-auto d-flex align-items-center gap-3">
        <div class="text-end">
            <div class="fw-bold">{{ auth()->user()->name }}</div>
            <small class="text-muted">{{ auth()->user()->nombre_rol }}</small>
        </div>

        <form id="logout-form" action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-sm btn-light-secondary" title="Cerrar sesión">
                <i class="bi bi-box-arrow-right"></i>
            </button>
        </form>
    </div>
</header>
