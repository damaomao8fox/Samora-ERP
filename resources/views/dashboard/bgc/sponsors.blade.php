@extends('layouts.app')
@section ('content')
  @if (\App\Models\Team\Team::where('name', 'Sponsors')->first())
    <div class="mb-4">
      @livewire ('team.dashboard.team-display', ['team' => \App\Models\Team\Team::where('name', 'Sponsors')->first(),])
    </div>
  @else
    <div class="text-secondary">
      <i class="fas fa-exclamation-circle mr-1"></i>
      {{ __('No sponsor team') }}
    </div>
  @endif

  @if (\App\Models\Team\Team::where('name', 'Co-Sponsors')->first())
    <div class="mb-4">
      @livewire ('team.dashboard.team-display', ['team' => \App\Models\Team\Team::where('name', 'Co-Sponsors')->first(),])
    </div>
  @else
    <div class="text-secondary">
      <i class="fas fa-exclamation-circle mr-1"></i>
      {{ __('No co sponsor team') }}
    </div>
  @endif
@endsection
