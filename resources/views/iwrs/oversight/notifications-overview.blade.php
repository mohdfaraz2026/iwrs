@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: IWRS stores queued notification records and derives operational alerts from supply and accountability conditions.', 'subnav' => $subnav])

  @include('iwrs.modules.partials.notifications-overview')
@endsection
