@php
    $stats = $profile['hall_stats'] ?? [];
    $date = substr((string) old('establishment_date', $profile['establishment_date'] ?? ''), 0, 10);
    $year = old('hall_stats.establishment_year', $stats['establishment_year'] ?? '');
    $gender = old('hall_stats.gender', $stats['gender'] ?? '');
@endphp
<section class="card" aria-labelledby="hall-stat-title" x-data="{ exactDate: @js($date) }">
    <div class="card-header">
        <h3 class="card-title" id="hall-stat-title">Hall statistics</h3>
        <p class="help-text">Shown under About the hall. Leave a field blank to hide its card, or enter 0 to display zero.</p>
    </div>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        <div>
            <label for="hall-year" class="label-base">Establishment year</label>
            <input id="hall-year" class="input-base w-full" type="number" inputmode="numeric" min="1000" max="{{ now()->year }}"
                   name="hall_stats[establishment_year]" placeholder="YYYY" value="{{ $date ? substr($date, 0, 4) : $year }}"
                   :readonly="!!exactDate" :value="exactDate ? exactDate.slice(0,4) : @js($year)">
            @error('hall_stats.establishment_year')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="hall-gender" class="label-base">Hall for (Gender)</label>
            <select id="hall-gender" name="hall_stats[gender]" class="select-base w-full">
                <option value="">Not specified</option>
                @foreach (['Male', 'Female', 'Mixed'] as $option)
                    <option value="{{ $option }}" @selected($gender === $option)>{{ $option }}</option>
                @endforeach
            </select>
            @error('hall_stats.gender')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        @foreach (['rooms' => 'Number of rooms', 'residential_students' => 'Residential students',
                   'non_residential_students' => 'Non-residential students', 'foreign_students' => 'Foreign students'] as $key => $label)
            <div>
                <label for="hall-{{ $key }}" class="label-base">{{ $label }}</label>
                <input id="hall-{{ $key }}" name="hall_stats[{{ $key }}]" type="number" min="0" max="999999" step="1"
                       inputmode="numeric" class="input-base w-full" value="{{ old('hall_stats.'.$key, $stats[$key] ?? '') }}">
                @error('hall_stats.'.$key)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>
    <details class="mt-4" @if($date || $errors->has('establishment_date')) open @endif>
        <summary class="cursor-pointer text-sm font-medium">Exact establishment date (optional)</summary>
        <label for="establishment_date" class="label-base mt-3">Establishment date</label>
        <input type="date" id="establishment_date" name="establishment_date" x-model="exactDate"
               class="input-base w-full md:w-1/2" max="{{ now()->endOfYear()->toDateString() }}" value="{{ $date }}">
        <p class="help-text">When set, this date supplies the year above. Clear it to enter just the year.</p>
        @error('establishment_date')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </details>
</section>
