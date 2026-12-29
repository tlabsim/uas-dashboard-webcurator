@php
    $options = json_decode($appearanceValues['site_features'] ?? '{}', true) ?: [];
    $groups = [
        'introduction_layout' => ['About & head message', [
            'classic' => ['Classic', 'Side-by-side introduction and welcome'],
            'editorial' => ['Editorial', 'Lead paragraph and portrait feature'],
        ]],
    ];
    if (in_array(strtolower(trim(data_get($entity, 'cachedData.entity_type', ''))), ['department', 'academic department', 'institute', 'school'])) {
        $groups['directory'] = ['Faculty directory', [
            'classic' => ['Classic', 'Photo cards with profile buttons'],
            'folio' => ['Index', 'Square photos beside contact details'],
            'roster' => ['Roster', 'Compact rows for longer lists'],
        ]];
    }
@endphp
@foreach($groups as $field => [$heading, $choices])
    <div class="card">
        <div class="card-header"><h3 class="card-title" id="label-{{ $field }}">{{ $heading }}</h3></div>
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
            @if(isset($groups['directory']))
                @php($chosen = (int) old('introduction_snippet_id', $options['introduction_snippet_id'] ?? 0))
                <div class="mt-5">
                    <label class="label-base" for="intro-snippet">Custom introduction <span class="help-text">(optional)</span></label>
                    <select id="intro-snippet" name="introduction_snippet_id" class="select-base w-full">
                        <option value="">Use the layout above</option>
                        @if($chosen && !($introSnippets ?? collect())->has($chosen))
                            <option value="{{ $chosen }}" selected>Unavailable snippet #{{ $chosen }} (using layout above)</option>
                        @endif
                        @foreach($introSnippets ?? [] as $snippet)
                            <option value="{{ $snippet['id'] }}" @selected($chosen === (int) $snippet['id'])
                                @disabled($snippet['status'] !== 'Published' && $chosen !== (int) $snippet['id'])>
                                {{ $snippet['name'] }}{{ $snippet['status'] === 'Published' ? '' : ' (draft)' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="help-text">
                        @if(!isset($introSnippets)) The snippet list could not load. @endif
                        A published snippet replaces both About and the head message. The layout above is the fallback.
                        <a class="underline" href="{{ route('dashboard.web_curator.snippets.index') }}" target="_blank" rel="noopener">Manage snippets</a>
                    </p>
                    @error('introduction_snippet_id') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            @endif
            <p x-show="isSectionDisabled('head_message')" class="mt-3">Enable About &amp; head message under Homepage to display this section.</p>
        @endif
    </div>
@endforeach
