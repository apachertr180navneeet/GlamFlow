@extends('admin.layouts.app')

@section('content')
    @include('admin.users._form', ['user' => $user])
@endsection

@section('script')
    @include('admin.users._org_cascade_script')
@endsection
