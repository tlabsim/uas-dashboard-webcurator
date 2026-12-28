@php
    $options = json_decode($appearanceValues['site_features'] ?? '{}', true) ?: [];
    $groups = [
        'introduction_layout' => ['About & head message', [
            'classic' => ['Classic', 'Side by side with the About watermark'],
            'editorial' => ['Editorial', 'Wide introduction and a signed letter'],
        ]],
    ];
    if (in_array(strtolower(trim(data_get($entity, 'cachedData.entity_type', ''))), ['department', 'academic department', 'institute'])) {
        $groups['directory'] = ['Faculty directory', [
            'classic' => ['Classic', 'Photo cards with profile buttons'],
            'folio' => ['Index', 'Square photos beside contact details'],
            'roster' => ['Roster', 'Compact rows for longer lists'],
        ]];
    }
@endphp
@foreach($groups as $field => [$heading, $choices])
    <div class="card">
        <h3 class="card-title" id="label-{{ $field }}">{{ $heading }}</h3>
        <div class="design-picker" role="radiogroup" aria-labelledby="label-{{ $field }}">
            @foreach($choices as $key => [$title, $description])
                <label>
                    <span class="design-sketch sketch-{{ $field }}-{{ $key }}" aria-hidden="true"><i></i><i></i><i></i></span>
                    <input type="radio" name="{{ $field }}" value="{{ $key }}" @checked(old($field, $options[$field] ?? 'classic') === $key)>
                    <strong>{{ $title }}</strong>
                    <small>{{ $description }}</small>
                </label>
            @endforeach
        </div>
        @if($field === 'introduction_layout')
            <p x-show="isSectionDisabled('head_message')" class="mt-3">Enable About &amp; head message under Homepage to display this section.</p>
        @endif
    </div>
@endforeach
