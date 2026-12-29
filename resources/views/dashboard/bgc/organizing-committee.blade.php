@extends('layouts.app')
@section ('content')
  @if (\App\Models\Team\Team::where('name', 'Organizing Committee')->first())
    @livewire ('team.dashboard.team-display', ['team' => \App\Models\Team\Team::where('name', 'Organizing Committee')->first(),])
  @else
    <div class="text-secondary">
      <i class="fas fa-exclamation-circle mr-1"></i>
      {{ __('No organizing committee team') }}
    </div>
  @endif
@endsection
