@php
    $prefix = $community ? 'community' : 'faculty';
    $leader = match ($community) { 'club' => 'president', 'hall' => 'provost', default => 'dean' };
    $limitKey = $prefix.'_feed_limit';
@endphp
<input type="hidden" name="template_key" value="{{ $templates[0]['key'] }}">
<div class="card">
    <div class="card-header flex flex-wrap items-center justify-between gap-3">
        <h3 class="card-title">{{ $unit === 'association' ? 'Association Studio' : $templates[0]['label'] }}</h3>
        <button type="button" class="btn-base btn-secondary btn-sm" @click="activate('hero')">Edit hero</button>
    </div>
    @include('web_curator::website_appearance.faculty-hero')
    <p class="help-text">
        @if ($community === 'hall') Resident services and notices come first by default.
        @elseif ($community === 'club') Events, notices and leadership come first. Publish an Event post with dates and an excerpt to update the calendar and recent event overview automatically.
        @else The default faculty template uses the campus banner, department directory and combined updates.
        @endif
        <button type="button" class="underline" @click="activate('sections')">Arrange homepage sections</button>
    </p>
</div>
@if ($faculty)
    <div class="card">
        <div class="card-header flex flex-wrap items-center justify-between gap-3">
            <h3 class="card-title">Department directory</h3>
            <button type="button" class="btn-base btn-secondary btn-sm" @click="activate('updates')">Manage links</button>
        </div>
        <fieldset>
            <legend class="label-base">Display style</legend>
            <div class="design-picker">
                @foreach (['list' => 'List', 'cards' => 'Cards'] as $value => $label)
                    <label>
                        <span class="design-sketch {{ $value === 'list' ? 'sketch-directory-roster' : '' }}" aria-hidden="true"><i></i><i></i><i></i></span>
                        <input type="radio" name="department_layout" value="{{ $value }}"
                               @checked(old('department_layout', $facultyOptions['department_layout'] ?? 'list') === $value)>
                        {{ $label }}
                        <small>{{ $value === 'list' ? 'Compact rows with names and abbreviations.' : '5:3 images from each entity profile, with illustrations for missing photos.' }}</small>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <p class="help-text" x-show="isSectionDisabled('spotlight')">The directory is hidden. <button type="button" class="underline" @click="activate('sections')">Enable it under Homepage</button></p>
    </div>
@endif
<div class="card">
    <div class="card-header flex flex-wrap items-center justify-between gap-3">
        <h3 class="card-title">{{ ucfirst($unit) }} introduction</h3>
        <a href="{{ route('dashboard.web_curator.entity_profile.edit') }}" target="_blank" rel="noopener" class="btn-base btn-secondary btn-sm">Edit profile</a>
    </div>
    <p class="help-text" x-show="isSectionDisabled('head_message')">
        The introduction is hidden. <button type="button" class="underline" @click="activate('sections')">Enable it under Homepage</button>
    </p>
    @foreach ([$prefix.'_about' => ['About the '.$unit, 'entity_introduction', 'entity_introduction'],
               $prefix.'_message' => ['Message from the '.$leader, 'head_message', 'faculty-dean']] as $key => [$label, $field, $anchor])
        <div class="faculty-control">
            <div>
                <label class="label-base" for="{{ $key }}">{{ $label }}</label>
                <p class="help-text">
                    @if (filled(trim(strip_tags($entity[$field] ?? ''))))
                        {{ Str::limit(trim(strip_tags($entity[$field])), 95) }}
                    @elseif ($field === 'entity_introduction' && filled(data_get($entity, 'cachedData.description')))
                        Using the IMS description.
                    @else
                        Hidden until content is available.
                    @endif
                    <a href="{{ route('dashboard.web_curator.entity_profile.edit') }}#{{ $anchor }}" target="_blank" rel="noopener" class="underline">Edit content</a>
                </p>
            </div>
            <input type="hidden" name="{{ $key }}" value="0">
            <input type="checkbox" id="{{ $key }}" name="{{ $key }}" class="toggle-switch" value="1"
                   @checked(old($key, $facultyOptions[$key] ?? true))>
        </div>
    @endforeach
</div>
<div class="card">
    <div class="card-header"><h3 class="card-title">{{ ucfirst($unit) }} updates</h3></div>
    <div class="faculty-control">
        <div>
            <label class="label-base" for="{{ $limitKey }}">Posts per homepage section</label>
            @if ($community)
            <p class="help-text">Sections without published posts stay hidden.</p>
            @else
            <p class="help-text">Department research and events appear automatically. News and notices require an approved faculty tag. Each post appears once.</p>
            @endif
        </div>
        <select name="{{ $limitKey }}" id="{{ $limitKey }}" class="select-base">
            @foreach (range(1, 6) as $limit)
                <option value="{{ $limit }}" @selected((int) old($limitKey, $facultyOptions[$limitKey] ?? 4) === $limit)>{{ $limit }}</option>
            @endforeach
        </select>
    </div>
</div>
@if ($community)
<div class="card space-y-5">
    <div class="card-header"><h3 class="card-title">{{ $community === 'club' ? 'Membership' : 'Resident services' }} button</h3></div>
    <div>
        <label class="label-base" for="community_url">Destination URL</label>
        <input class="input-base" type="url" id="community_url" name="community_url" maxlength="2048"
               value="{{ old('community_url', $facultyOptions['community_url'] ?? '') }}" placeholder="https://">
        <p class="help-text">Leave blank to hide this button on the homepage banner.</p>
    </div>
    <div>
        <label class="label-base" for="community_label">Button text</label>
        <input class="input-base" id="community_label" name="community_label" maxlength="60"
               value="{{ old('community_label', $facultyOptions['community_label'] ?? '') }}"
               placeholder="{{ $community === 'club' ? 'Join the '.$unit : 'Resident services' }}">
    </div>
</div>
@endif
