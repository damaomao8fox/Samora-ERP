@extends('layouts.app')
@section ('content')
  @if (\App\Models\Team\Team::whereRaw('LOWER(name) = LOWER(?)', ['Quick Contacts'])->first())
    @livewire ('team.dashboard.team-display', ['team' => \App\Models\Team\Team::whereRaw('LOWER(name) = LOWER(?)', ['Quick Contacts'])->first(),])
  @else
    <div class="text-secondary">
      <i class="fas fa-exclamation-circle mr-1"></i>
      {{ __('No quick contact team') }}
    </div>
  @endif
@endsection
