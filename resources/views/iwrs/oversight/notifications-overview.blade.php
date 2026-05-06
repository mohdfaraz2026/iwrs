@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['subnav' => $subnav])

  @include('iwrs.modules.partials.notifications-overview')
@endsection
