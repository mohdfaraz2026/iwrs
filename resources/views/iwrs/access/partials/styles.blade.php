<style>
  .access-shell {
    border: 0 !important;
    overflow: hidden;
  }

  .access-shell .card-header {
    background: linear-gradient(135deg, #26384a 0%, #2c4359 100%);
    color: #fff;
    border-bottom: 0;
    padding: 1rem 1.25rem;
  }

  .access-shell .card-title {
    color: #fff;
  }

  .access-shell .card-body {
    background: rgba(255, 255, 255, 0.96);
  }

  .access-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    margin-bottom: 1.25rem;
  }

  .access-summary-card {
    border: 1px solid #e3ebf3;
    border-radius: 0.75rem;
    background: #f8fbff;
    padding: 1rem;
  }

  .access-summary-label {
    color: #5d6f82;
    font-size: 0.84rem;
    font-weight: 700;
    letter-spacing: 0.03em;
    margin-bottom: 0.35rem;
    text-transform: uppercase;
  }

  .access-summary-value {
    color: #23364a;
    font-size: 1.9rem;
    font-weight: 700;
    line-height: 1;
  }

  .access-filter-shell {
    padding: 1rem;
    border-radius: 1rem;
    background: linear-gradient(135deg, #f6fbff, #fcfdff);
    border: 1px solid #dbe6f1;
    margin-bottom: 1rem;
  }

  .access-permission-table thead th {
    background: #f6faff;
    color: #38516b;
    font-size: 0.79rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    border-bottom-width: 1px;
  }

  .access-permission-table tbody td {
    vertical-align: middle;
  }

  .access-permission-table tbody tr:hover {
    background: rgba(15, 108, 189, 0.035);
  }

  .perm-switch-view:checked {
    background-color: #0d6efd;
    border-color: #0d6efd;
  }

  .perm-switch-add:checked {
    background-color: #20c997;
    border-color: #20c997;
  }

  .perm-switch-edit:checked {
    background-color: #fd7e14;
    border-color: #fd7e14;
  }

  .perm-switch-delete:checked {
    background-color: #dc3545;
    border-color: #dc3545;
  }

  .permission-source-pill {
    border-radius: 999px;
    display: inline-flex;
    font-size: 0.74rem;
    font-weight: 800;
    letter-spacing: 0.02em;
    padding: 0.35rem 0.65rem;
    text-transform: uppercase;
  }

  #userPermissionsModal .modal-dialog {
    max-width: min(92vw, 1280px);
  }

  #userPermissionsModal .modal-content {
    max-height: calc(100vh - 3.5rem);
  }

  #userPermissionsModal .modal-body {
    overflow-y: auto;
    max-height: calc(100vh - 13rem);
  }

  #userPermissionsModal .table-responsive {
    max-height: calc(100vh - 22rem);
    overflow: auto;
    border: 1px solid #dbe6f1;
    border-radius: 0.7rem;
  }

  #userPermissionsModal .access-permission-table thead th {
    position: sticky;
    top: 0;
    z-index: 2;
  }
</style>
