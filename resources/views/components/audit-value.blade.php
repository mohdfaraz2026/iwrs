@php
  $rawValue = is_array($value ?? null) && array_key_exists('value', $value) ? $value['value'] : ($value ?? null);

  $formatLabel = function ($label) {
      return \Illuminate\Support\Str::of((string) $label)->replace('_', ' ')->title();
  };
@endphp

@if ($rawValue === null || $rawValue === '')
  <span class="text-muted">N/A</span>
@elseif (is_bool($rawValue))
  {{ $rawValue ? 'Yes' : 'No' }}
@elseif (is_scalar($rawValue))
  {{ $rawValue }}
@elseif (is_array($rawValue) && array_is_list($rawValue) && !empty($rawValue) && is_array($rawValue[0] ?? null))
  @php
    $columns = collect($rawValue)
        ->flatMap(fn($row) => array_keys((array) $row))
        ->unique()
        ->values();
  @endphp
  <div class="table-responsive">
    <table class="table table-sm table-bordered mb-0">
      <thead>
        <tr>
          @foreach ($columns as $column)
            <th>{{ $formatLabel($column) }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @foreach ($rawValue as $row)
          <tr>
            @foreach ($columns as $column)
              @php($cell = $row[$column] ?? null)
              <td>
                @if ($cell === null || $cell === '')
                  <span class="text-muted">N/A</span>
                @elseif (is_bool($cell))
                  {{ $cell ? 'Yes' : 'No' }}
                @else
                  {{ $cell }}
                @endif
              </td>
            @endforeach
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@elseif (is_array($rawValue) && array_is_list($rawValue))
  <div>
    @foreach ($rawValue as $item)
      <div>{{ is_bool($item) ? ($item ? 'Yes' : 'No') : $item }}</div>
    @endforeach
  </div>
@elseif (is_array($rawValue))
  <div class="table-responsive">
    <table class="table table-sm table-bordered mb-0">
      <tbody>
        @foreach ($rawValue as $key => $item)
          <tr>
            <th style="width: 180px;">{{ $formatLabel($key) }}</th>
            <td>
              @if ($item === null || $item === '')
                <span class="text-muted">N/A</span>
              @elseif (is_bool($item))
                {{ $item ? 'Yes' : 'No' }}
              @else
                {{ is_array($item) ? json_encode($item, JSON_UNESCAPED_UNICODE) : $item }}
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@else
  {{ $rawValue }}
@endif
