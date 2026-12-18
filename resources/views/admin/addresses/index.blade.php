@extends('admin.layouts.app', ['head' => 'headForm', 'foot' => 'footForm'])
@section('title') {{ __('Addresses') }}
@stop
@section('head_content')
@stop
@section('content')
    @include('admin.addresses.components.head-search')

    <div class="card">
        <div class="card-header">
            <div class="row">
                <div class="col-md-6 head-label">
                    <h5 class="card-title">{{ __('Addresses') }}</h5>
                </div>
            </div>
        </div>
        <div class="table-responsive text-nowrap">
            @include('admin.errors.alerts')
            @include('admin.layouts.table-head')
            @include('admin.addresses.components.table')
            @include('admin.layouts.table-foot')
        </div>
        @include('admin.layouts.paginate-all')
    </div>
@stop
@section('after_foot')
    @include('admin.layouts.filter')
@stop
