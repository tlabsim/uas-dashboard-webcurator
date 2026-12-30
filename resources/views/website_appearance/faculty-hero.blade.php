<div class="faculty-hero-sample" data-unit="{{ $unit }}" aria-label="{{ ucfirst($unit) }} hero preview">
    <img :src="customHero && hasHeroImage && form.website_hero_bg_type === 'image' ? form.website_hero_image : @js(asset('site-images/'.$bannerImage))" alt="">
    <div class="hero-shade" :style="{backgroundColor: customHero ? heroOverlayRgba : 'transparent'}"></div>
    <div class="hero-copy" :style="{fontFamily: selectedSansFamily}">
        @if ($community === 'club')
            <template x-if="logoPreview('website_logo_on_dark')">
                <img class="faculty-mark" :src="logoPreview('website_logo_on_dark')" alt="" x-on:error="$el.hidden = true" x-on:load="$el.hidden = false">
            </template>
        @elseif ($faculty)
            <template x-if="hasLogoOverride('website_logo_on_dark')">
                <img class="faculty-mark" :src="form.website_logo_on_dark" alt="" x-on:error="$el.hidden = true" x-on:load="$el.hidden = false">
            </template>
        @endif
        <strong :style="{fontFamily: selectedSerifFamily, color: customHero ? form.hero_title_color : '#ffffff', '--title-length': Array.from(bannerTitle.trim()).length}"
                x-text="bannerTitle"></strong>
        <span :style="{color: customHero ? form.hero_subtitle_color : defaults.hero_subtitle_color, order: customHero && effectiveSubtitlePosition === 'above' ? -1 : 0}"
              x-text="bannerSubtitle"></span>
        @if ($community === 'club')
            <span class="club-motto" x-text="motto.trim()" :class="{secondary: bannerSubtitle}"
                  :style="{color: bannerSubtitle ? '#f4edf2' : (customHero ? form.hero_subtitle_color : defaults.hero_subtitle_color)}"></span>
        @endif
        <p x-show="customHero && form.hero_summary" x-text="form.hero_summary"></p>
    </div>
</div>
<p class="help-text" x-show="customHero && form.website_hero_bg_type === 'video'">The preview uses a still image. Visit the site after saving to check video playback.</p>
