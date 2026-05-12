@extends('iwrs.layouts.main')

@section('title', 'Dashboard')

@section('main-section')
  <div class="row">
    <div class="col-12">
      <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
        <div>
          <h4 class="mb-sm-0">{{ $dashboardHeading ?? 'IWRS Dashboard' }}</h4>
        </div>
        <div class="page-title-right">
          <ol class="breadcrumb m-0">
            <li class="breadcrumb-item"><a href="{{ admin_url('dashboard') }}">IWRS</a></li>
            <li class="breadcrumb-item active">Dashboard</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <x-result-notification-field />

  @if (session('status'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('status') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  @php
    $dashboardTab = $dashboardTab ?? 'overview';
    $dashboardMode = $dashboardMode ?? 'default';
  @endphp

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-body py-3">
          <div class="d-flex flex-wrap gap-2">
            @foreach (($dashboardSubnav ?? []) as $item)
              <a href="{{ $item['url'] }}" class="btn {{ $item['active'] ? 'btn-primary' : 'btn-light border' }} btn-admin-soft">
                {{ $item['label'] }}
              </a>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </div>

  @if ($dashboardMode === 'default' && $dashboardTab === 'overview')
    <div class="row">
      <div class="col-xl-3 col-md-6">
        <div class="card card-h-100">
          <div class="card-body">
            <span class="text-muted text-uppercase fw-semibold font-size-12">EDC Studies</span>
            <h2 class="mt-2 mb-0">{{ $studies->count() }}</h2>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card card-h-100">
          <div class="card-body">
            <span class="text-muted text-uppercase fw-semibold font-size-12">EDC Sites</span>
            <h2 class="mt-2 mb-0">{{ $sites->count() }}</h2>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card card-h-100">
          <div class="card-body">
            <span class="text-muted text-uppercase fw-semibold font-size-12">Recent Subjects</span>
            <h2 class="mt-2 mb-0">{{ $subjects->count() }}</h2>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6">
        <div class="card card-h-100">
          <div class="card-body">
            <span class="text-muted text-uppercase fw-semibold font-size-12">Available Kits</span>
            <h2 class="mt-2 mb-0">{{ $availableKits->count() }}</h2>
          </div>
        </div>
      </div>
    </div>
  @endif

  @if ($dashboardMode === 'study-manager')
    @if ($dashboardTab === 'overview')
      <div class="row">
        @foreach (($dashboardContext['summary'] ?? []) as $item)
          <div class="col-xl-2 col-md-4 col-6">
            <div class="card card-h-100">
              <div class="card-body">
                <span class="text-muted text-uppercase fw-semibold font-size-11">{{ $item['label'] }}</span>
                <h3 class="mt-2 mb-0">{{ $item['value'] }}</h3>
              </div>
            </div>
          </div>
        @endforeach
      </div>

      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Quick Actions</h4>
            </div>
            <div class="card-body d-flex flex-wrap gap-2">
              <a href="{{ admin_url('randomization-design') }}" class="btn btn-primary btn-admin-soft">Randomization Design</a>
              <a href="{{ admin_url('strata-blocks') }}" class="btn btn-outline-primary btn-admin-soft">Strata & Blocks</a>
              <a href="{{ admin_url('shipments/resupply') }}" class="btn btn-outline-primary btn-admin-soft">Resupply Management</a>
              <a href="{{ admin_url('notifications/alerts') }}" class="btn btn-outline-primary btn-admin-soft">Exception Alerts</a>
            </div>
          </div>
        </div>
      </div>
    @endif

    @if ($dashboardTab === 'activity')
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Top Randomizing Sites</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Site</th>
                      <th>Total Randomizations</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['topRandomizingSites'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['total_randomizations'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="2" class="text-muted text-center py-4">No randomization activity yet.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif

    @if ($dashboardTab === 'supply')
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Low Stock Watch</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Available Kits</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['lowStockSites'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td><span class="badge bg-danger">{{ $item['available_kits'] }}</span></td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="3" class="text-muted text-center py-4">No low-stock sites right now.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif

    @if ($dashboardTab === 'oversight')
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Study Setup Coverage</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Study</th>
                      <th>Scheme</th>
                      <th>Treatment Arms</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['studySetupCoverage'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['study_label'] }}</td>
                        <td>
                          @if ($item['has_scheme'])
                            <span class="badge bg-success">Configured</span>
                          @else
                            <span class="badge bg-warning text-dark">Pending</span>
                          @endif
                        </td>
                        <td>{{ $item['arm_count'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="3" class="text-muted text-center py-4">No study setup records yet.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif
  @elseif ($dashboardMode === 'site-coordinator')
    @if ($dashboardTab === 'overview')
      <div class="row">
        @foreach (($dashboardContext['summary'] ?? []) as $item)
          <div class="col-xl-3 col-md-4 col-6">
            <div class="card card-h-100">
              <div class="card-body">
                <span class="text-muted text-uppercase fw-semibold font-size-11">{{ $item['label'] }}</span>
                <h3 class="mt-2 mb-0">{{ $item['value'] }}</h3>
              </div>
            </div>
          </div>
        @endforeach
      </div>

      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Daily Actions</h4>
            </div>
            <div class="card-body d-flex flex-wrap gap-2">
              <a href="{{ admin_url('randomization') }}" class="btn btn-primary btn-admin-soft">Randomize Subject</a>
              <a href="{{ admin_url('drug-supply/dispensing') }}" class="btn btn-outline-primary btn-admin-soft">Dispense Kit</a>
              <a href="{{ admin_url('drug-supply/returns-replacements') }}" class="btn btn-outline-primary btn-admin-soft">Returns & Replacements</a>
              <a href="{{ admin_url('shipments') }}" class="btn btn-outline-primary btn-admin-soft">Shipment Receipt</a>
            </div>
          </div>
        </div>
      </div>
    @endif

    @if ($dashboardTab === 'activity')
      <div class="row">
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Pending Visit Work</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Visit</th>
                      <th>Subject</th>
                      <th>Site</th>
                      <th>Date</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['pendingVisits'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['visit_name'] }}</td>
                        <td>{{ $item['subject_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['visit_date'] ?: 'N/A' }}</td>
                        <td><span class="badge bg-warning-subtle text-warning">{{ $item['status'] }}</span></td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="5" class="text-muted text-center py-4">No pending visit work right now.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Dispensation Queue</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Randomization</th>
                      <th>Subject</th>
                      <th>Site</th>
                      <th>Randomized</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['dispensationQueue'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['randomization_number'] }}</td>
                        <td>{{ $item['subject_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['randomized_at'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="4" class="text-muted text-center py-4">No randomized subjects are awaiting kit dispense.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Recent Dispensations</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Assignment</th>
                      <th>Subject</th>
                      <th>Kit</th>
                      <th>Site</th>
                      <th>Status</th>
                      <th>Assigned</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['recentDispensations'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['assignment_number'] }}</td>
                        <td>{{ $item['subject_label'] }}</td>
                        <td>{{ $item['kit_number'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['status'] }}</td>
                        <td>{{ $item['assigned_at'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="6" class="text-muted text-center py-4">No kit dispensations have been recorded yet.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif

    @if ($dashboardTab === 'supply')
      <div class="row">
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Site Inventory Snapshot</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Available</th>
                      <th>Quarantined</th>
                      <th>Exceptions</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['siteInventorySummary'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['available_kits'] }}</td>
                        <td>{{ $item['quarantined_kits'] }}</td>
                        <td>{{ $item['exception_kits'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="5" class="text-muted text-center py-4">No site inventory rows are available yet.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Open Shipments</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Shipment</th>
                      <th>Site</th>
                      <th>Status</th>
                      <th>Shipped</th>
                      <th>Received</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['openShipments'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['shipment_number'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['status'] }}</td>
                        <td>{{ $item['shipped_at'] ?: 'Pending' }}</td>
                        <td>{{ $item['received_at'] ?: 'Pending' }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="5" class="text-muted text-center py-4">No open shipments are waiting on site action.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif

    @if ($dashboardTab === 'oversight')
      <div class="row">
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Return Follow-up</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Assignment</th>
                      <th>Subject</th>
                      <th>Kit</th>
                      <th>Status</th>
                      <th>Assigned</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['returnFollowUp'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['assignment_number'] }}</td>
                        <td>{{ $item['subject_label'] }}</td>
                        <td>{{ $item['kit_number'] }}</td>
                        <td>{{ $item['status'] }}</td>
                        <td>{{ $item['assigned_at'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="5" class="text-muted text-center py-4">No kit returns need follow-up.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Replacement Requests</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Assignment</th>
                      <th>Subject</th>
                      <th>Kit</th>
                      <th>Requested</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['replacementFollowUp'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['assignment_number'] }}</td>
                        <td>{{ $item['subject_label'] }}</td>
                        <td>{{ $item['kit_number'] }}</td>
                        <td>{{ $item['created_at'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="4" class="text-muted text-center py-4">No pending replacement requests.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif
  @elseif ($dashboardMode === 'pharmacist')
    @if ($dashboardTab === 'overview')
      <div class="row">
        @foreach (($dashboardContext['summary'] ?? []) as $item)
          <div class="col-xl-2 col-md-4 col-6">
            <div class="card card-h-100">
              <div class="card-body">
                <span class="text-muted text-uppercase fw-semibold font-size-11">{{ $item['label'] }}</span>
                <h3 class="mt-2 mb-0">{{ $item['value'] }}</h3>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif

    @if ($dashboardTab === 'activity')
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Shipments Awaiting Acknowledgment</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Shipment</th>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Received</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['pendingAcknowledgments'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['shipment_number'] }}</td>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['received_at'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="4" class="text-muted text-center py-4">No shipment acknowledgments are pending.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif

    @if ($dashboardTab === 'supply')
      <div class="row">
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Quarantine Watch</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Kit</th>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Reason</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['quarantineWatch'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['kit_number'] }}</td>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['reason'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="4" class="text-muted text-center py-4">No quarantined kits right now.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Expiry Watch (30 Days)</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Kit</th>
                      <th>Study</th>
                      <th>Arm</th>
                      <th>Expires</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['expiringSoon'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['kit_number'] }}</td>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['arm_code'] }}</td>
                        <td>{{ $item['expires_at'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="4" class="text-muted text-center py-4">No kits are expiring in the next 30 days.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Site Inventory Snapshot</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Site</th>
                      <th>Available</th>
                      <th>Quarantined</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['siteInventorySummary'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['available_kits'] }}</td>
                        <td>{{ $item['quarantined_kits'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="3" class="text-muted text-center py-4">No site inventory rows are available yet.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif
  @elseif ($dashboardMode === 'supply-manager')
    @if ($dashboardTab === 'overview')
      <div class="row">
        @foreach (($dashboardContext['summary'] ?? []) as $item)
          <div class="col-xl-2 col-md-4 col-6">
            <div class="card card-h-100">
              <div class="card-body">
                <span class="text-muted text-uppercase fw-semibold font-size-11">{{ $item['label'] }}</span>
                <h3 class="mt-2 mb-0">{{ $item['value'] }}</h3>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif

    @if ($dashboardTab === 'activity')
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Shipment Pipeline</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Shipment</th>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Status</th>
                      <th>Shipped</th>
                      <th>Received</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['shipmentPipeline'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['shipment_number'] }}</td>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['status'] }}</td>
                        <td>{{ $item['shipped_at'] ?: 'N/A' }}</td>
                        <td>{{ $item['received_at'] ?: 'Pending' }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="6" class="text-muted text-center py-4">No shipment pipeline activity yet.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif

    @if ($dashboardTab === 'supply')
      <div class="row">
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Approved Resupply Backlog</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Request</th>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Approved Qty</th>
                      <th>Approved At</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['approvedBacklog'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['request_number'] }}</td>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['approved_quantity'] }}</td>
                        <td>{{ $item['approved_at'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="5" class="text-muted text-center py-4">No approved resupply backlog right now.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Threshold Watch</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Available Kits</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['thresholdWatch'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td><span class="badge bg-danger">{{ $item['available_kits'] }}</span></td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="3" class="text-muted text-center py-4">No threshold alerts at the moment.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Depot Inventory by Study</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Study</th>
                      <th>Depot Available</th>
                      <th>Depot Quarantined</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['depotInventoryByStudy'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['depot_available'] }}</td>
                        <td>{{ $item['depot_quarantined'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="3" class="text-muted text-center py-4">No depot inventory summary is available yet.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif
  @elseif ($dashboardMode === 'monitor')
    @if ($dashboardTab === 'overview')
      <div class="row">
        @foreach (($dashboardContext['summary'] ?? []) as $item)
          <div class="col-xl-3 col-md-4 col-6">
            <div class="card card-h-100">
              <div class="card-body">
                <span class="text-muted text-uppercase fw-semibold font-size-11">{{ $item['label'] }}</span>
                <h3 class="mt-2 mb-0">{{ $item['value'] }}</h3>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif

    @if ($dashboardTab === 'activity')
      <div class="row">
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Site Follow-up Watch</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Available Kits</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['siteFollowUp'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td><span class="badge bg-danger">{{ $item['available_kits'] }}</span></td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="3" class="text-muted text-center py-4">No low-stock sites need follow-up right now.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Shipment Follow-up</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Shipment</th>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Received</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['shipmentFollowUp'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['shipment_number'] }}</td>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['received_at'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="4" class="text-muted text-center py-4">No shipments are awaiting acknowledgment.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif

    @if ($dashboardTab === 'oversight')
      <div class="row">
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Recent Unblinding Events</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Event</th>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Role</th>
                      <th>Time</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['recentUnblinding'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['event_number'] }}</td>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['site_label'] }}</td>
                        <td>{{ $item['requested_role'] }}</td>
                        <td>{{ $item['unblinded_at'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="5" class="text-muted text-center py-4">No unblinding events are recorded yet.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Notification Failures</h4>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Type</th>
                      <th>Study</th>
                      <th>Recipient</th>
                      <th>Failed</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (($dashboardContext['notificationFailures'] ?? []) as $item)
                      <tr>
                        <td>{{ $item['type'] }}</td>
                        <td>{{ $item['study_label'] }}</td>
                        <td>{{ $item['recipient'] }}</td>
                        <td>{{ $item['failed_at'] }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="4" class="text-muted text-center py-4">No failed notifications right now.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif
  @endif

  @if ($dashboardMode === 'default' && $dashboardTab === 'overview')
    <div class="row">
      <div class="col-xl-6">
        <div class="card">
          <div class="card-body d-flex align-items-center justify-content-between gap-3">
            <div>
              <h4 class="card-title mb-1">Randomization Operations</h4>
              <p class="text-muted mb-0">Move into setup and subject randomization from a smaller workspace instead of one crowded page.</p>
            </div>
            <a href="{{ admin_url('randomization-design') }}" class="btn btn-primary btn-admin-soft">Open</a>
          </div>
        </div>
      </div>
      <div class="col-xl-6">
        <div class="card">
          <div class="card-body d-flex align-items-center justify-content-between gap-3">
            <div>
              <h4 class="card-title mb-1">Supply Operations</h4>
              <p class="text-muted mb-0">Open the new submodule pages for kits, dispensing, shipments, and reconciliation.</p>
            </div>
            <a href="{{ admin_url('drug-supply') }}" class="btn btn-primary btn-admin-soft">Open</a>
          </div>
        </div>
      </div>
    </div>
  @endif

  @if (in_array($dashboardMode, ['default', 'study-manager', 'monitor'], true) && $dashboardTab === 'activity')
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">Recent Randomizations</h4>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Number</th>
                    <th>Study</th>
                    <th>Site</th>
                    <th>Subject</th>
                    <th>Arm</th>
                    <th>Kit</th>
                    <th>Randomized</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($recentRandomizations as $randomization)
                    <tr>
                      <td class="fw-semibold">{{ $randomization->randomization_number }}</td>
                      <td>{{ $studyNames[$randomization->edc_study_id] ?? $randomization->edc_study_id }}</td>
                      <td>{{ $siteNames[$randomization->edc_site_id] ?? $randomization->edc_site_id }}</td>
                      <td>{{ $subjectNames[$randomization->edc_subject_id] ?? $randomization->edc_subject_id }}</td>
                      <td>{{ $randomization->arm?->code }}</td>
                      <td>
                        @if ($randomization->kit)
                          <span class="badge bg-success">{{ $randomization->kit->kit_number }}</span>
                        @else
                          <span class="badge bg-warning text-dark">Pending</span>
                        @endif
                      </td>
                      <td>{{ $randomization->randomized_at?->format('d M Y H:i') }}</td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="7" class="text-muted text-center py-4">No IWRS randomizations yet.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endif

  @if (in_array($dashboardMode, ['default', 'pharmacist', 'supply-manager'], true) && $dashboardTab === 'oversight')
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">Oversight Shortcuts</h4>
          </div>
          <div class="card-body d-flex flex-wrap gap-2">
            @if (iwrs_can('audit.view'))
              <a href="{{ admin_url('audit-trail') }}" class="btn btn-primary btn-admin-soft">Audit Trail</a>
            @endif
            @if (iwrs_can('notifications.view'))
              <a href="{{ admin_url('notifications/alerts') }}" class="btn btn-outline-primary btn-admin-soft">Exception Alerts</a>
              <a href="{{ admin_url('notifications/outbox') }}" class="btn btn-outline-primary btn-admin-soft">Notification Outbox</a>
            @endif
            @if (iwrs_can('api_logs.view'))
              <a href="{{ admin_url('api-logs') }}" class="btn btn-outline-primary btn-admin-soft">API Logs</a>
            @endif
          </div>
        </div>
      </div>
    </div>
  @endif
@endsection
