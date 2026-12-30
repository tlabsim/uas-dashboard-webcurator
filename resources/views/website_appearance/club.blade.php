<section class="card space-y-4" aria-labelledby="committee-editor">
    <div class="card-header">
        <h3 class="card-title" id="committee-editor">Leadership &amp; Organization</h3>
        <p class="help-text">Choose how visitors see the team. Only include details and portraits approved for public use.</p>
    </div>
    @if ($errors->has('club_home*'))
        <p role="alert" class="text-red-600">{{ $errors->first('club_home*') }}</p>
    @endif
    <p class="help-text" x-show="isSectionDisabled('committee')">This section is hidden on the homepage.</p>
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="label-base">Section heading
            <input class="input-base w-full" id="block-committee" name="club_home[heading]" maxlength="120"
                   placeholder="Executive Committee" x-model="leadershipTitle">
        </label>
        <label class="label-base">Navigation label
            <input class="input-base w-full" name="club_home[nav_label]" maxlength="32"
                   placeholder="Committee" value="{{ $clubHome['nav_label'] ?? '' }}">
        </label>
        <label class="label-base">Term (optional)
            <input class="input-base w-full" name="club_home[term]" maxlength="60"
                   placeholder="e.g. 2026-27" value="{{ $clubHome['term'] ?? '' }}">
        </label>
        <label class="label-base">Show through
            <input class="input-base w-full" type="date" name="club_home[until]" value="{{ $clubHome['until'] ?? '' }}">
            <span class="help-text">Leave blank to keep the roster visible until replaced.</span>
        </label>
    </div>
    <fieldset>
        <legend class="label-base">Display mode</legend>
        <div class="design-picker leadership-picker">
            @foreach ([
                'cards' => ['Member cards', 'Larger portraits and profile details.'],
                'directory' => ['Compact directory', 'Keep longer lists easy to scan.'],
                'organogram' => ['Organogram', 'Show who reports to whom.'],
            ] as $layout => [$label, $description])
                <label>
                    <span class="design-sketch {{ $layout === 'directory' ? 'sketch-directory-roster' : '' }}" aria-hidden="true">
                        @if ($layout === 'organogram')
                            <svg viewBox="0 0 120 60" fill="currentColor">
                                <path d="M60 13v17M16 40V30h88v10M60 30v10" fill="none" stroke="currentColor" stroke-width="2"/>
                                @foreach ([[45, 1], [1, 40], [45, 40], [89, 40]] as [$x, $y])
                                    <rect x="{{ $x }}" y="{{ $y }}" width="30" height="19" rx="3"/>
                                @endforeach
                            </svg>
                        @else
                            <i></i><i></i><i></i>
                        @endif
                    </span>
                    <input type="radio" name="club_home[layout]" value="{{ $layout }}" x-model="leadershipLayout">{{ $label }}
                    <small>{{ $description }}</small>
                </label>
            @endforeach
        </div>
    </fieldset>
    <h4 class="font-semibold">Members</h4>
    <p class="help-text" x-show="leadershipLayout !== 'organogram'">Use the same group name to list people together. Groups appear in the order you first use them.</p>
    <p class="help-text" x-show="leadershipLayout === 'organogram'">Choose a supervisor under Reports to. Top-level members start their own branches. Groups appear as labels.</p>
    <datalist id="leadership-groups">
        <template x-for="group in memberGroups" :key="group"><option :value="group"></option></template>
    </datalist>
    <template x-for="(member, i) in members" :key="member.id">
        <div class="committee-row">
            <div class="flex flex-col items-center gap-1">
                <button type="button" class="committee-photo" @click="pickPortrait(member)" aria-label="Choose portrait">
                    <template x-if="member.photo"><img :src="member.photo" alt=""></template>
                    <span x-show="!member.photo">+ Photo</span>
                </button>
                <input type="hidden" :name="'club_home[members]['+i+'][photo]'" :value="member.photo || ''">
                <input type="hidden" :name="'club_home[members]['+i+'][id]'" :value="member.id">
                <button type="button" class="text-xs underline" x-show="member.photo" @click="member.photo = ''">Clear photo</button>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="label-base">Full name
                    <input class="input-base w-full" required maxlength="120" x-model="member.name" :name="'club_home[members]['+i+'][name]'">
                </label>
                <label class="label-base">Role
                    <input class="input-base w-full" required maxlength="100" placeholder="e.g. General Secretary" x-model="member.role" :name="'club_home[members]['+i+'][role]'">
                </label>
                <label class="label-base">Affiliation or batch (optional)
                    <input class="input-base w-full" maxlength="150" x-model="member.detail" :name="'club_home[members]['+i+'][detail]'">
                </label>
                <label class="label-base">Group (optional)
                    <input class="input-base w-full" maxlength="80" list="leadership-groups" placeholder="e.g. Advisors" x-model="member.group" :name="'club_home[members]['+i+'][group]'">
                </label>
                <input type="hidden" :name="'club_home[members]['+i+'][reports_to]'" :value="member.reports_to">
                <template x-if="leadershipLayout === 'organogram'">
                    <label class="label-base sm:col-span-2 min-w-0">Reports to
                        <select class="select-base w-full" @change="member.reports_to = $event.target.value">
                            <option value="" :selected="!member.reports_to">Top level</option>
                            <template x-for="person in reportingOptions(member)" :key="person.id">
                                <option :value="person.id" :selected="member.reports_to === person.id"
                                        x-text="[person.name, person.role].filter(Boolean).join(' · ') || 'Unnamed member'"></option>
                            </template>
                        </select>
                    </label>
                </template>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="btn-icon" :disabled="!i" aria-label="Move member up" @click="members.splice(i-1,0,...members.splice(i,1))">&uarr;</button>
                <button type="button" class="btn-icon" :disabled="i === members.length-1" aria-label="Move member down" @click="members.splice(i+1,0,...members.splice(i,1))">&darr;</button>
                <button type="button" class="btn-base btn-secondary btn-sm" @click="removeMember(i)">Remove</button>
            </div>
        </div>
    </template>
    <button type="button" class="btn-base btn-secondary btn-sm" :disabled="members.length >= 100"
            @click="addMember()">+ Add member</button>
</section>
<template x-for="key in sectionOrder.filter(k => customBlocks[k])" :key="key">
    <section class="card space-y-4">
        <div class="card-header flex flex-wrap items-center justify-between gap-2">
            <h3 class="card-title">Custom section <span x-text="sectionOrder.indexOf(key) + 1"></span></h3>
            <button type="button" class="btn-base btn-secondary btn-sm" @click="removeBlock(key)">Remove section</button>
        </div>
        <p class="help-text" x-show="isSectionDisabled(key)">This section is hidden on the homepage.</p>
        <label class="label-base">Heading
            <input required maxlength="120" class="input-base w-full" placeholder="e.g. Weekly meetings"
                   :id="'block-' + key" :name="'club_home[custom]['+key+'][heading]'" x-model="customBlocks[key].heading">
        </label>
        <label class="label-base">Description
            <textarea required maxlength="2500" class="input-base w-full" style="height:auto" rows="4"
                      :name="'club_home[custom]['+key+'][body]'" x-model="customBlocks[key].body"></textarea>
        </label>
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="label-base">Link text (optional)
                <input class="input-base w-full" maxlength="60" :required="!!customBlocks[key].url"
                       :name="'club_home[custom]['+key+'][label]'" x-model="customBlocks[key].label">
            </label>
            <label class="label-base">Destination URL
                <input class="input-base w-full" type="url" maxlength="2048" placeholder="https://" :required="!!customBlocks[key].label"
                       :name="'club_home[custom]['+key+'][url]'" x-model="customBlocks[key].url">
            </label>
        </div>
    </section>
</template>
<style>
    .leadership-picker .design-sketch { color:var(--text-soft) }
    .leadership-picker label:has(:checked) .design-sketch { color:var(--accent) }
    .committee-row { display:grid; grid-template-columns:auto minmax(0,1fr); gap:1rem; padding-block:1rem; border-top:1px solid var(--border-soft); align-items:center }
    .committee-row > :last-child { grid-column:2 }
    .committee-photo { display:grid; place-items:center; width:5rem; aspect-ratio:1; background:var(--surface-muted); color:var(--accent); font-size:.85rem; overflow:hidden; border-radius:.75rem }
    .committee-photo img { width:100%; height:100%; object-fit:cover }
    #block-committee, [id^="block-custom_"] { scroll-margin-top:12rem }
    @container (min-width:56rem) {
        .committee-row { grid-template-columns:auto minmax(0,1fr) auto }
        .committee-row > :last-child { grid-column:3 }
    }
    @media(max-width:480px) { .committee-row { display:flex; flex-direction:column; align-items:stretch } }
</style>
