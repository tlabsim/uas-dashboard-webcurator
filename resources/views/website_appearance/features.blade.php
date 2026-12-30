@php
    $options = json_decode($appearanceValues['site_features'] ?? '{}', true) ?: [];
    $links = session()->hasOldInput('appearance_tab') ? old('links', []) : ($options['links'] ?? []);
    $type = strtolower(trim(data_get($entity, 'cachedData.entity_type', '')));
    $examples = match ($community ?: $type) {
        'faculty' => 'Manual links appear first. Use them for offices, schools or other resources',
        'institute' => 'Research groups, courses and laboratories',
        'hall', 'student hall', 'residential hall', 'residence hall' => 'Room allocation, dining and maintenance',
        'club' => 'Membership, constitution and activities',
        default => 'Laboratories, student resources and academic guidance',
    };
@endphp
<div class="card" x-data="{ live: @js((bool)old('notice_enabled', $options['notice_enabled'] ?? false)), message: @js(old('notice_text', $options['notice_text'] ?? '') ?? '') }">
    <div class="card-header flex items-center justify-between flex-wrap gap-3">
        <h3 class="card-title">Major announcement</h3>
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="hidden" name="notice_enabled" value="0">
            <input class="toggle-switch" type="checkbox" name="notice_enabled" value="1" x-model="live">
            Show on homepage
        </label>
    </div>
    <div class="space-y-4">
    <div class="notice-sample">
        <svg width="22" height="22" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none" aria-hidden="true"><path d="M3 9h5l12-5v16L8 15H3zM8 9v6m-3 0 2 6h3l-2-6"/></svg>
        <span x-text="message || 'Use this banner for urgent updates above the homepage header.'"></span>
    </div>
    <div><label class="label-base" for="notice_text">Message</label>
            <textarea id="notice_text" x-model="message" :required="live" rows="2" class="textarea-base w-full" name="notice_text" maxlength="240"></textarea>
        </div>
    <div class="notice-fields">
        <div><label class="label-base" for="notice_url">Details link (optional)</label>
            <input id="notice_url" class="input-base w-full" type="url" placeholder="https://" name="notice_url" maxlength="1024" value="{{ old('notice_url', $options['notice_url'] ?? '') }}">
        </div>
        @foreach (['notice_from' => 'First day', 'notice_until' => 'Last day'] as $key => $label)
            <div><label class="label-base" for="{{ $key }}">{{ $label }}</label>
            <input id="{{ $key }}" class="input-base w-full" type="date" name="{{ $key }}" value="{{ old($key, $options[$key] ?? '') }}">
        </div>
        @endforeach
    </div>
    <p class="text-xs text-[var(--text-soft)]">Dates are optional and follow Bangladesh time. Leave the last day blank to keep the banner up until you turn it off.</p>
    </div>
</div>
<div class="card" x-data="{ links: @js(array_values($links)) }">
    <div class="card-header flex flex-wrap items-center justify-between gap-3"><h3 class="card-title">{{ $sectionOptions['spotlight'] }}</h3>
        <button type="button" class="btn-base btn-secondary btn-sm" @click="links.push({label:'',url:'',detail:''})" :disabled="links.length >= 8">+ Add link</button>
    </div>
    <div class="space-y-4">
    <p x-show="isSectionDisabled('spotlight')">Enable {{ $sectionOptions['spotlight'] }} under Homepage to display these links.</p>
    @if ($faculty)
        <div class="faculty-control">
            <div>
                <label for="faculty_departments" class="label-base">Automatically list departments from IMS</label>
                <p class="help-text">Include active departments, schools and institutes under this faculty. Turn off to show only manual links. An empty list is hidden.</p>
            </div>
            <input type="hidden" name="faculty_departments" value="0">
            <input type="checkbox" class="toggle-switch" id="faculty_departments" name="faculty_departments" value="1" @checked(old('faculty_departments', $options['faculty_departments'] ?? true))>
        </div>
    @endif
    <p class="text-sm text-[var(--text-soft)]">{{ $examples }}. Paste a published page or service URL. Add up to eight links.</p>
    <div><label class="label-base" for="feature_title">Section heading (optional)</label>
            <input id="feature_title" class="input-base w-full" name="feature_title" maxlength="80" value="{{ old('feature_title', $options['feature_title'] ?? '') }}">
        </div>
    <template x-for="(link, i) in links" :key="i">
        <div class="grid gap-4 border-t border-[var(--border-soft)] pt-4 sm:grid-cols-2">
            <div><label class="label-base" :for="'link-label-'+i">Link title</label>
            <input :id="'link-label-'+i" class="input-base w-full" :name="'links['+i+'][label]'" x-model="link.label" required maxlength="80">
        </div>
            <div><label class="label-base" :for="'link-url-'+i">Destination</label>
            <input :id="'link-url-'+i" class="input-base w-full" type="url" placeholder="https://" :name="'links['+i+'][url]'" x-model="link.url" required maxlength="1024">
        </div>
            <div><label class="label-base" :for="'link-detail-'+i">Short description</label>
            <input :id="'link-detail-'+i" class="input-base w-full" :name="'links['+i+'][detail]'" x-model="link.detail" maxlength="150">
        </div>
            <div class="flex items-end gap-2">
                <button type="button" class="btn-base btn-secondary btn-sm" :disabled="!i" @click="links.splice(i-1,0,...links.splice(i,1))">Move up</button>
                <button type="button" class="btn-base btn-secondary btn-sm" @click="links.splice(i,1)">Remove</button>
            </div>
        </div>
    </template>
    </div>
</div>
