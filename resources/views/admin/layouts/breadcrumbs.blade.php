@php
  $items = collect($breadcrumbs ?? [])->filter(fn($item) => !empty($item['label']))->values();
@endphp
<div class="row">
  <div class="col-12">
    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
      <h4 class="mb-sm-0 font-size-18">{{ $pageTitle ?? '' }}</h4>
      @if ($items->isNotEmpty())
        <div class="page-title-right">
          <ol class="breadcrumb m-0">
            @foreach ($items as $item)
              @php($isLast = $loop->last)
              <li class="breadcrumb-item {{ $isLast ? 'active' : '' }}" @if ($isLast) aria-current="page" @endif>
                @if (!$isLast && !empty($item['url']))
                  <a href="{{ $item['url'] }}">
                    @if (!empty($item['icon']))
                      <i class="{{ $item['icon'] }}"></i>
                    @endif
                    {{ $item['label'] }}
                  </a>
                @else
                  @if (!empty($item['icon']))
                    <i class="{{ $item['icon'] }}"></i>
                  @endif
                  {{ $item['label'] }}
                @endif
              </li>
            @endforeach
          </ol>
        </div>
      @endif
    </div>
  </div>
</div>
