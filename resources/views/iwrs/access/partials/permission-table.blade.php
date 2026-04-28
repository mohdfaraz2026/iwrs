<div class="table-responsive">
  <table class="table table-bordered table-sm align-middle mb-0 access-permission-table">
    <thead>
      <tr>
        <th style="width: 38%;">Module</th>
        @foreach ($actions as $action)
          <th class="text-start">{{ ucwords($action) }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach ($modules as $moduleKey => $moduleLabel)
        <tr>
          <td class="fw-semibold">{{ $moduleLabel }}</td>
          @foreach ($actions as $action)
            <td>
              <div class="form-check form-switch">
                <input class="form-check-input perm-switch-{{ $action }}" type="checkbox" name="permissions[{{ $moduleKey }}][{{ $action }}]" value="1"
                  @checked((bool) data_get($permissions, "$moduleKey.$action", false))>
              </div>
            </td>
          @endforeach
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
