@extends('welfare.layouts.admin')

@section('title', $registration->displayName() . ' - Reaching For The Stars')

@section('body')
<div class="dashboard-wrapper">
    @include('welfare.admin.partials.admin-sidebar', [
        'sidebarContext' => 'reaching-stars',
        'activeTab' => 'panel-reaching-stars',
    ])

    <main class="main-content">
        @include('welfare.admin.partials.admin-top-nav', ['pageTitle' => $registration->displayName()])

        <div class="content-body">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>{{ $registration->displayName() }}</h3>
                    <div class="card-actions">
                        <a href="{{ route('welfare.admin.reaching-stars.index') }}" class="btn-admin btn-admin-secondary">Back to list</a>
                    </div>
                </div>
                <div class="card-body">
                    <p style="margin-top: 0;">
                        Submitted {{ $registration->submitted_at ? $registration->submitted_at->format('d M Y, h:i A') : '—' }}
                        @if($registration->relationship)
                            · {{ $registration->relationship }}
                        @endif
                    </p>

                    <h4>Child</h4>
                    <div class="detail-grid">
                        @foreach([
                            'Name' => $registration->child_name,
                            'NRIC' => $registration->child_nric,
                            'Age' => $registration->child_age,
                            'School' => $registration->school_name,
                            'State' => $registration->state,
                            'T-shirt size' => $registration->tshirt_size,
                        ] as $label => $value)
                            <div class="detail-label">{{ $label }}</div>
                            <div class="detail-value">{{ $value ?: '—' }}</div>
                        @endforeach
                    </div>

                    <h4>Parents</h4>
                    <div class="detail-grid">
                        @foreach([
                            'Father\'s name' => $registration->father_name,
                            'Father NRIC' => $registration->father_nric,
                            'Father age' => $registration->father_age,
                            'Father phone' => $registration->father_phone,
                            'Father occupation' => $registration->father_occupation,
                            'Mother\'s name' => $registration->mother_name,
                            'Mother NRIC' => $registration->mother_nric,
                            'Mother age' => $registration->mother_age,
                            'Mother phone' => $registration->mother_phone,
                            'Mother occupation' => $registration->mother_occupation,
                        ] as $label => $value)
                            <div class="detail-label">{{ $label }}</div>
                            <div class="detail-value">{{ $value ?: '—' }}</div>
                        @endforeach
                    </div>

                    <h4>Guardian</h4>
                    <div class="detail-grid">
                        @foreach([
                            'Name' => $registration->guardian_name,
                            'Relation' => $registration->guardian_relation,
                            'NRIC' => $registration->guardian_nric,
                            'Age' => $registration->guardian_age,
                            'Phone' => $registration->guardian_phone,
                            'Occupation' => $registration->guardian_occupation,
                        ] as $label => $value)
                            <div class="detail-label">{{ $label }}</div>
                            <div class="detail-value">{{ $value ?: '—' }}</div>
                        @endforeach
                    </div>

                    @if(filled($registration->respondent_email))
                        <h4>Account</h4>
                        <div class="detail-grid">
                            <div class="detail-label">Email</div>
                            <div class="detail-value">{{ $registration->respondent_email }}</div>
                        </div>
                    @endif

                    @if(!empty($registration->raw_payload))
                        <details style="margin-top: 20px;">
                            <summary>All spreadsheet columns</summary>
                            <div class="detail-grid" style="margin-top: 12px;">
                                @foreach($registration->raw_payload as $label => $value)
                                    <div class="detail-label">{{ $label }}</div>
                                    <div class="detail-value">{{ $value !== '' ? $value : '—' }}</div>
                                @endforeach
                            </div>
                        </details>
                    @endif
                </div>
            </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
    @include('welfare.admin.partials.sidebar-toggle-script')
@endpush
