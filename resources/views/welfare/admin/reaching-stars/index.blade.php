@extends('welfare.layouts.admin')

@section('title', 'Reaching For The Stars - MUKMIN Admin')

@section('body')
<div class="dashboard-wrapper">
    @include('welfare.admin.partials.admin-sidebar', [
        'sidebarContext' => 'reaching-stars',
        'activeTab' => 'panel-reaching-stars',
    ])

    <main class="main-content">
        @include('welfare.admin.partials.admin-top-nav', ['pageTitle' => 'Reaching For The Stars'])

        <div class="content-body">
            @if(session('success'))
                <div class="alert-admin alert-admin-success">
                    <i class="fas fa-check-circle"></i> {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="alert-admin alert-admin-error">
                    <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="alert-admin alert-admin-error">
                    <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
                </div>
            @endif

            <div class="stats-grid" style="margin-bottom: 20px;">
                <div class="stat-card">
                    <div class="stat-card-main">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <div class="stat-info">
                            <h3>{{ $totalCount }}</h3>
                            <p>Registrations</p>
                        </div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-main">
                        <div class="stat-icon"><i class="fas fa-user-friends"></i></div>
                        <div class="stat-info">
                            <h3>{{ $parentCount }}</h3>
                            <p>Registered by parents</p>
                        </div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-main">
                        <div class="stat-icon"><i class="fas fa-user-shield"></i></div>
                        <div class="stat-info">
                            <h3>{{ $guardianCount }}</h3>
                            <p>Registered by a guardian</p>
                        </div>
                    </div>
                </div>
            </div>

            @php
                $directSync = filled($serviceAccountEmail) && filled($setting->spreadsheet_id) && ! $serviceAccountError;
            @endphp

            @unless($directSync)
            <div class="dashboard-card" style="margin-bottom: 20px;">
                <div class="card-header">
                    <h3>Google Form responses</h3>
                    <div class="card-actions">
                        <a href="{{ $formUrl }}" class="btn-admin btn-admin-secondary" target="_blank" rel="noopener">Open form</a>
                    </div>
                </div>
                <div class="card-body">
                    <p style="margin-top: 0;">
                        Saturday, 12 December 2026, 8:00 AM – 12:00 PM, Microsoft Malaysia.
                        Google does not share answers from the public form link. Connect the response spreadsheet, or upload the CSV from the form’s Responses menu.
                    </p>

                    @if($setting->last_sync_message)
                        <p>
                            <strong>Last sync:</strong>
                            {{ optional($setting->last_synced_at)->timezone('Asia/Kuala_Lumpur')->format('d M Y, h:i A') }}
                            — {{ $setting->last_sync_message }}
                        </p>
                    @endif

                    @if($serviceAccountError)
                        <div class="alert-admin alert-admin-error">
                            <i class="fas fa-exclamation-circle"></i> {{ $serviceAccountError }}
                        </div>
                    @endif

                    @if($canSync)
                        <ol style="margin: 0 0 16px 18px; padding: 0;">
                            <li>Open the form, go to <strong>Responses</strong>, and click the green Sheets icon.</li>
                            <li>Paste that spreadsheet link below and save it.</li>
                            <li>Click Share and set General access to <strong>Anyone with the link</strong>, Viewer. The sheet contains NRIC numbers, so keep the link private.</li>
                            <li>Click <strong>Sync now</strong>. New responses are also downloaded every 15 minutes once the scheduler is running.</li>
                        </ol>

                        <form method="POST" action="{{ route('welfare.admin.reaching-stars.settings') }}" style="margin-bottom: 16px;">
                            @csrf
                            <label for="spreadsheet">Response spreadsheet link</label>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 6px;">
                                <input type="text" name="spreadsheet" id="spreadsheet" value="{{ old('spreadsheet', $setting->spreadsheet_id) }}" placeholder="https://docs.google.com/spreadsheets/d/..." style="flex: 1; min-width: 260px;">
                                <button type="submit" class="btn-admin btn-admin-secondary">Save link</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('welfare.admin.reaching-stars.sync') }}" style="margin-bottom: 16px;">
                            @csrf
                            <button type="submit" class="btn-admin btn-admin-primary">
                                <i class="fas fa-download"></i> Sync now
                            </button>
                        </form>

                        <form method="POST" action="{{ route('welfare.admin.reaching-stars.import') }}" enctype="multipart/form-data">
                            @csrf
                            <label for="responses_file">Or upload the responses CSV</label>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-top: 6px;">
                                <input type="file" name="file" id="responses_file" accept=".csv,text/csv">
                                <button type="submit" class="btn-admin btn-admin-secondary">Upload CSV</button>
                            </div>
                            <p style="margin: 8px 0 0; color: var(--admin-text-muted);">In the form, open Responses and choose Download responses (.csv). Uploading the same file again updates the existing rows.</p>
                        </form>
                    @endif
                </div>
            </div>
            @endunless

            @if($directSync && $setting->last_sync_status === 'error' && $setting->last_sync_message)
                <div class="alert-admin alert-admin-error">
                    <i class="fas fa-exclamation-circle"></i> {{ $setting->last_sync_message }}
                </div>
            @endif

            <div class="dashboard-card">
                <div class="card-header">
                    <h3>Registrations</h3>
                    @if($directSync && $canSync)
                        <div class="card-actions">
                            <form method="POST" action="{{ route('welfare.admin.reaching-stars.sync') }}">
                                @csrf
                                <button type="submit" class="btn-admin btn-admin-primary">
                                    <i class="fas fa-download"></i> Sync now
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('welfare.admin.reaching-stars.index') }}" class="payments-filter-form" style="margin-bottom: 16px;">
                        <div class="payments-filter-grid reaching-stars-filter-grid">
                            <div class="payments-filter-field">
                                <label for="filter_search">Child, parent, school, NRIC, or phone</label>
                                <div class="payments-input-wrap">
                                    <i class="fas fa-search"></i>
                                    <input type="text" name="search" id="filter_search" value="{{ request('search') }}" placeholder="Search registrations">
                                </div>
                            </div>
                            <div class="payments-filter-field">
                                <label for="filter_relationship">Registered by</label>
                                <div class="payments-input-wrap payments-input-wrap--select">
                                    <i class="fas fa-user-friends"></i>
                                    <select name="relationship" id="filter_relationship">
                                        <option value="">All</option>
                                        @foreach(collect(['Parents', 'Guardian'])->merge($relationships)->unique() as $relationship)
                                            <option value="{{ $relationship }}" {{ request('relationship') === $relationship ? 'selected' : '' }}>{{ $relationship }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="payments-filter-footer">
                            <div class="payments-filter-actions">
                                <a href="{{ route('welfare.admin.reaching-stars.index') }}" class="btn-admin btn-admin-secondary">Reset</a>
                                <button type="submit" class="btn-admin btn-admin-secondary" formaction="{{ route('welfare.admin.reaching-stars.export') }}">
                                    <i class="fas fa-file-csv"></i> Export CSV
                                </button>
                                <button type="submit" class="btn-admin btn-admin-primary">Apply filters</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Submitted</th>
                                    <th>Child</th>
                                    <th>School</th>
                                    <th>Registered by</th>
                                    <th>Contact</th>
                                    <th>T-shirt</th>
                                    <th style="text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($registrations as $item)
                                    <tr>
                                        <td>{{ $item->submitted_at ? $item->submitted_at->format('d M Y, h:i A') : '—' }}</td>
                                        <td>
                                            <strong>{{ $item->displayName() }}</strong><br>
                                            <span style="color: var(--admin-text-muted);">{{ $item->child_age ? 'Age '.$item->child_age : 'Age not given' }}</span>
                                        </td>
                                        <td>
                                            {{ $item->school_name ?: '—' }}<br>
                                            <span style="color: var(--admin-text-muted);">{{ $item->state ?: '—' }}</span>
                                        </td>
                                        <td>{{ $item->relationship ?: '—' }}</td>
                                        <td>
                                            {{ $item->contactName() }}<br>
                                            <span style="color: var(--admin-text-muted);">{{ $item->contactPhone() }}</span>
                                        </td>
                                        <td>{{ $item->tshirt_size ?: '—' }}</td>
                                        <td style="text-align: right;">
                                            <a href="{{ route('welfare.admin.reaching-stars.show', $item) }}" class="btn-admin btn-admin-secondary">View</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--admin-text-muted);">No registrations yet. Sync the response sheet or upload the CSV.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div style="margin-top: 18px;">
                        {{ $registrations->links('welfare.admin.partials.pagination') }}
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
    @include('welfare.admin.partials.sidebar-toggle-script')
@endpush
