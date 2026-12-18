<div class="pct-c-btn">
    <a href="#" data-bs-toggle="offcanvas" data-bs-target="#offcanvas_pc_layout" aria-controls="offcanvas_pc_layout" aria-label="Pengaturan tampilan">
        <i class="ti ti-settings" aria-hidden="true"></i>
    </a>
</div>

<div class="offcanvas border-0 pct-offcanvas offcanvas-end" tabindex="-1" id="offcanvas_pc_layout" aria-labelledby="offcanvas_pc_layout_label">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="offcanvas_pc_layout_label">Pengaturan Tampilan</h5>
        <button type="button" class="btn btn-icon btn-link-danger ms-auto" data-bs-dismiss="offcanvas" aria-label="Tutup">
            <i class="ti ti-x" aria-hidden="true"></i>
        </button>
    </div>
    <div class="pct-body customizer-body">
        <div class="offcanvas-body py-0">
            <ul class="list-group list-group-flush">
                <li class="list-group-item">
                    <div class="pc-dark">
                        <h6 class="mb-1">Theme Mode</h6>
                        <p class="text-muted text-sm">Choose light or dark mode or Auto</p>
                        <div class="row theme-color theme-layout" role="group" aria-label="Theme Mode">
                            <div class="col-4">
                                <div class="d-grid">
                                    <button type="button" class="preset-btn btn active" data-theme-mode="light" data-value="true" title="Light" aria-label="Light mode" aria-pressed="true">
                                        <svg class="pc-icon text-warning" aria-hidden="true"><use xlink:href="#custom-sun-1"></use></svg>
                                    </button>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="d-grid">
                                    <button type="button" class="preset-btn btn" data-theme-mode="dark" data-value="false" title="Dark" aria-label="Dark mode" aria-pressed="false">
                                        <svg class="pc-icon" aria-hidden="true"><use xlink:href="#custom-moon"></use></svg>
                                    </button>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="d-grid">
                                    <button type="button" class="preset-btn btn" data-theme-mode="default" data-value="default" title="Mengikuti preferensi skema warna sistem operasi" aria-label="Auto mode" aria-pressed="false">
                                        <span class="pc-lay-icon d-flex align-items-center justify-content-center" aria-hidden="true"><i class="ph-duotone ph-cpu"></i></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </li>
                <li class="list-group-item">
                    <h6 class="mb-1">Theme Contrast</h6>
                    <p class="text-muted text-sm">Choose theme contrast</p>
                    <div class="row theme-contrast" role="group" aria-label="Theme Contrast">
                        <div class="col-6">
                            <div class="d-grid">
                                <button type="button" class="preset-btn btn" data-theme-contrast="true" data-value="true" title="True" aria-label="Kontras tinggi" aria-pressed="false">
                                    <svg class="pc-icon" aria-hidden="true"><use xlink:href="#custom-mask"></use></svg>
                                </button>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-grid">
                                <button type="button" class="preset-btn btn active" data-theme-contrast="false" data-value="false" title="False" aria-label="Kontras normal" aria-pressed="true">
                                    <svg class="pc-icon" aria-hidden="true"><use xlink:href="#custom-mask-1-outline"></use></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</div>
