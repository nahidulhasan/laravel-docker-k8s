@extends('layouts.app')

@section('content')
<div class="container">
    @if (session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif

    <div class="page-header">
        <h1>Welcome, {{ $user->name }}</h1>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">Your account</div>

                <table class="table">
                    <tr>
                        <th>Name</th>
                        <td>{{ $user->name }}</td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td>{{ $user->email }}</td>
                    </tr>
                    <tr>
                        <th>Member since</th>
                        <td>{{ $user->created_at->format('j F Y') }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">Registered users</div>

                <div class="panel-body text-center">
                    <h2 id="user-count">{{ $userCount }}</h2>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
