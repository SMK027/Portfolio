@extends('errors.layout')
@section('code', '429')
@section('title', "Trop de requêtes")
@section('message', "Vous avez effectué trop de tentatives. Patientez quelques minutes.")

@if ($supervision ?? false)
    @section('extra')
        {{-- Bypass superviseur : la requête bloquée est rejouée une fois après validation --}}
        <form method="POST" action="{{ route('throttle-supervision.store') }}" class="card mx-auto mt-8 max-w-sm space-y-4 p-6 text-left">
            @csrf
            <p class="text-sm text-slate-600">Un superviseur peut débloquer votre demande immédiatement.</p>
            <x-supervision-fields />
            <button type="submit" class="btn-primary w-full">Valider et continuer</button>
        </form>
        <div class="card mx-auto mt-4 max-w-sm p-6 text-left">
            <x-supervision-mobile scope="throttle" route="throttle-supervision.mobile" class="space-y-3" />
        </div>
    @endsection
@endif
