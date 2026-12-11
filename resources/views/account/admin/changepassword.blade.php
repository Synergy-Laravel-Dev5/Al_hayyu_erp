@extends('account.layout.master')
@section('main_section')

<div class="row justify-content-center">
    <div class="col-xl-6 col-lg-8 col-md-10">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #e0f2fe; color: #0284c7;">
                    <i class="bx bx-lock-alt fs-4"></i>
                </div>
                <div>
                    <h5 class="card-title mb-0 fw-bold text-dark">Change Password</h5>
                    <small class="text-muted">Update your account login password</small>
                </div>
            </div>

            <div class="card-body p-4">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                        <i class="bx bx-check-circle fs-4"></i>
                        <div>{{ session('success') }}</div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <div class="fw-bold mb-1"><i class="bx bx-error-circle me-1"></i> Please fix the following errors:</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <form action="{{ route('account.update.password') }}" method="POST">
                    @csrf

                    {{-- Current Password --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Current Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" id="current_password" name="current_password"
                                class="form-control @error('current_password') is-invalid @enderror"
                                placeholder="Enter current password" required style="border-right: none; height: 44px; border-radius: 8px 0 0 8px;">
                            <span class="input-group-text bg-white" style="cursor: pointer; border-left: none; border-radius: 0 8px 8px 0;"
                                onclick="togglePasswordVisibility('current_password', 'icon_curr')">
                                <i id="icon_curr" class="bx bx-hide text-muted fs-5"></i>
                            </span>
                        </div>
                        @error('current_password')
                            <small class="text-danger mt-1 d-block">{{ $message }}</small>
                        @enderror
                    </div>

                    {{-- New Password --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" id="new_password" name="new_password"
                                class="form-control @error('new_password') is-invalid @enderror"
                                placeholder="Enter new password (min. 4 characters)" required minlength="4"
                                style="border-right: none; height: 44px; border-radius: 8px 0 0 8px;">
                            <span class="input-group-text bg-white" style="cursor: pointer; border-left: none; border-radius: 0 8px 8px 0;"
                                onclick="togglePasswordVisibility('new_password', 'icon_new')">
                                <i id="icon_new" class="bx bx-hide text-muted fs-5"></i>
                            </span>
                        </div>
                        @error('new_password')
                            <small class="text-danger mt-1 d-block">{{ $message }}</small>
                        @enderror
                    </div>

                    {{-- Confirm New Password --}}
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-dark">Confirm New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" id="new_password_confirmation" name="new_password_confirmation"
                                class="form-control"
                                placeholder="Re-enter new password" required minlength="4"
                                style="border-right: none; height: 44px; border-radius: 8px 0 0 8px;">
                            <span class="input-group-text bg-white" style="cursor: pointer; border-left: none; border-radius: 0 8px 8px 0;"
                                onclick="togglePasswordVisibility('new_password_confirmation', 'icon_conf')">
                                <i id="icon_conf" class="bx bx-hide text-muted fs-5"></i>
                            </span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between pt-2">
                        <a href="{{ route('account.home') }}" class="btn btn-outline-secondary px-3" style="border-radius: 8px;">
                            <i class="bx bx-arrow-back me-1"></i> Back
                        </a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold" style="border-radius: 8px; height: 44px;">
                            <i class="bx bx-save me-1"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePasswordVisibility(fieldId, iconId) {
        var field = document.getElementById(fieldId);
        var icon = document.getElementById(iconId);
        if (field.type === "password") {
            field.type = "text";
            icon.classList.remove("bx-hide");
            icon.classList.add("bx-show");
        } else {
            field.type = "password";
            icon.classList.remove("bx-show");
            icon.classList.add("bx-hide");
        }
    }
</script>

@endsection
