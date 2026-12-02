@component('layouts.app', ['titre' => __('timeoff.settings_title')])
    <h1>{{ __('timeoff.settings_title') }}</h1>
    <p>{{ __('timeoff.settings_hint') }}</p>

    @if (session('statut'))
        <p role="status">{{ session('statut') }}</p>
    @endif

    <form method="post" action="{{ route('bundle.timeoff.reglages.enregistrer') }}">
        @csrf
        <div class="field">
            <label for="jours_par_an">{{ __('timeoff.settings_days_per_year') }}</label>
            <input id="jours_par_an" name="jours_par_an" type="number" min="0" max="366" value="{{ old('jours_par_an', $jours) }}">
            @error('jours_par_an') <p role="alert">{{ $message }}</p> @enderror
        </div>

        <button class="button" type="submit">{{ __('timeoff.save') }}</button>
    </form>
@endcomponent
