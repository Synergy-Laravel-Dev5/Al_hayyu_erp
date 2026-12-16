@extends('layout.master')

@section('title', 'Edit User')
@section('header-title', 'Edit User')

@section('content')

    <div class="content-page">
        <div class="content">
            <div class="container">

                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Dashboard</h4>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="card">

                            <!-- HEADER -->
                            <div class="card-header">
                                <h5 class="mb-0">Edit User</h5>
                            </div>

                            <div class="card-body">

                                <form action="{{ route('user.update', $user->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')

                                    <div class="row">

                                        <!-- NAME -->
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label class="form-label">Name <span class="text-danger">*</span></label>
                                                <input type="text" name="name" value="{{ $user->name }}"
                                                    class="form-control" placeholder="Enter user name">
                                            </div>
                                        </div>

                                        <!-- EMAIL -->
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label class="form-label">Email</label>
                                                <input type="text" name="email" value="{{ $user->email }}"
                                                    class="form-control" placeholder="Enter email">
                                            </div>
                                        </div>

                                        <!-- STATUS -->
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label class="form-label">Status</label>
                                                <select name="status" class="form-control">
                                                    <option disabled>Select status</option>
                                                    <option value="active"
                                                        {{ $user->status == 'active' ? 'selected' : '' }}>
                                                        Active
                                                    </option>
                                                    <option value="inactive"
                                                        {{ $user->status == 'inactive' ? 'selected' : '' }}>
                                                        Inactive
                                                    </option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- ROLES -->
                                        <div class="col-lg-6">
                                             <div class="mb-3">
                                                 <label class="form-label fw-bold">Assign Role(s) <span class="text-danger">*</span></label>

                                                 <select name="roles[]" id="roles" class="form-select select2" multiple required style="width: 100%;">
                                                     @foreach ($roles as $role)
                                                         <option value="{{ $role->name }}"
                                                             {{ $user->roles->contains('name', $role->name) ? 'selected' : '' }}>
                                                             {{ ucfirst($role->name) }}
                                                         </option>
                                                     @endforeach
                                                 </select>

                                                 @error('roles')
                                                     <div class="text-danger">{{ $message }}</div>
                                                 @enderror

                                             </div>
                                         </div>

                                         <!-- COMPANY -->
                                         <div class="col-lg-6">
                                             <div class="mb-3">
                                                 <label class="form-label fw-bold">Company (Optional)</label>
                                                 <select name="company_id" id="company_id" class="form-select">
                                                     <option value="">-- Admin / Direct User (No Company) --</option>
                                                     @foreach ($companies ?? [] as $comp)
                                                         <option value="{{ $comp->id }}"
                                                             {{ old('company_id', $user->company_id) == $comp->id ? 'selected' : '' }}>
                                                             {{ $comp->company_name ?? $comp->name }}
                                                         </option>
                                                     @endforeach
                                                 </select>
                                                 @error('company_id')
                                                     <div class="text-danger">{{ $message }}</div>
                                                 @enderror
                                             </div>
                                         </div>

                                    </div>

                                    <!-- BUTTON -->
                                    <div class="row">
                                        <div class="col-12 text-end">
                                            <button type="submit" class="btn btn-primary px-4">
                                                Update User
                                            </button>
                                        </div>
                                    </div>

                                </form>

                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <style>
        .select2-container--default .select2-selection--multiple {
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 10px !important;
            min-height: 44px !important;
            padding: 4px 35px 4px 10px !important;
            position: relative !important;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            gap: 6px !important;
        }
        .select2-container--default .select2-selection--multiple::after {
            content: "\F0140";
            font-family: "Material Design Icons";
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 18px;
            pointer-events: none;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #e2e8f0 !important;
            border: 1px solid #cbd5e1 !important;
            color: #1e293b !important;
            border-radius: 20px !important;
            padding: 3px 12px 3px 8px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            margin: 2px !important;
            display: inline-flex !important;
            align-items: center !important;
            flex-direction: row-reverse !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            background-color: #94a3b8 !important;
            color: #ffffff !important;
            border-radius: 50% !important;
            width: 16px !important;
            height: 16px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 11px !important;
            margin-left: 6px !important;
            margin-right: 0 !important;
            line-height: 1 !important;
            border: none !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            background-color: #64748b !important;
            color: #ffffff !important;
        }
        .select2-container--default .select2-search--inline .select2-search__field {
            margin-top: 2px !important;
            font-family: inherit !important;
            font-size: 13px !important;
            color: #64748b !important;
        }
    </style>

    <script>
        $(document).ready(function() {
            if ($.fn.select2) {
                $('#roles').select2({
                    placeholder: "Select Role(s)",
                    allowClear: true,
                    width: '100%'
                });
            }
        });
    </script>

@endsection
