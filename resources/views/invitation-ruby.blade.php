@php
    $stageDate = $shortDate ? str_replace('.', ' · ', $shortDate) : ($dateLine ?? '');

    $rubyData = [
        'partnerA' => $partnerA,
        'partnerB' => $partnerB,
        'dateLine' => $dateLine,
        'shortDate' => $shortDate,
        'countdownIso' => $countdownIso,
        'footer' => $footer,
        'locale' => $locale,
        'strings' => $strings,
        'storeUrl' => $storeUrl,
        'theme' => $theme,
        'schedule' => $schedule ?? [],
        'venue' => $venue,
        'dressCode' => $dressCode,
        'gifts' => $gifts,
        'rsvpUrl' => $rsvpUrl,
        'weddingIso' => $weddingIso,
        'dateEstimated' => $dateEstimated,
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale === 'pt' ? 'pt-BR' : 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $partnerA }} &amp; {{ $partnerB }} · {{ $strings['youreInvited'] }}</title>
<meta name="theme-color" content="{{ $accent ?? '#E9C98B' }}">
<meta name="robots" content="noindex, nofollow">

<meta property="og:type" content="website">
<meta property="og:title" content="{{ $partnerA }} &amp; {{ $partnerB }} · {{ $strings['youreInvited'] }}">
<meta property="og:description" content="{{ $strings['youreInvited'] }}@if($dateLine) — {{ $dateLine }}@endif">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('invite/ruby/stage_closed.webp') }}">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Pinyon+Script&display=swap" rel="stylesheet">

<link rel="preload" as="image" href="{{ asset('invite/ruby/stage_closed.webp') }}">
<link rel="preload" as="image" href="{{ asset('invite/ruby/stage_open.webp') }}">
<link rel="preload" as="image" href="{{ asset('invite/ruby/pocket.webp') }}">
<link rel="preload" as="image" href="{{ asset('invite/ruby/flap.webp') }}">

<style>
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }

    body {
        background: #000;
        font-family: 'Cormorant Garamond', Georgia, serif;
        -webkit-font-smoothing: antialiased;
        text-rendering: optimizeLegibility;
        overflow-x: hidden;
        color: #ede0d0;
        min-height: 100svh;
    }
    body.locked { overflow: hidden; height: 100svh; }

    .ruby-stage {
        position: relative;
        width: 100%;
        max-width: 480px;
        margin: 0 auto;
        background: #120609;
        color: #ede0d0;
        -webkit-tap-highlight-color: transparent;
        --ink: {{ $ink ?? '#E9C98B' }};
        --accent: {{ $accent ?? '#E9C98B' }};
        --wine: #2a070d;
        --wine-deep: #120609;
        --ivory: #f6eee0;
        --gold: #E9C98B;
        --ruby: #a3172b;
        --paper-text: #3a1d22;
        overflow: hidden;
    }

    /* ── Stage / Curtain ─────────────────────────────────────────────── */
    .curtain-section {
        position: relative;
        width: 100%;
        height: 100svh;
        overflow: hidden;
        background: #0c0307;
        cursor: pointer;
        user-select: none;
    }
    .curtain-video,
    .curtain-fallback {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        z-index: 1;
    }
    .curtain-fallback {
        display: none;
        z-index: 0;
    }
    .curtain-section.fallback-mode .curtain-video { display: none; }
    .curtain-section.fallback-mode .curtain-fallback { display: block; z-index: 1; }
    .curtain-video.ken-burns {
        transition: transform 14s ease-out;
        transform: scale(1.06);
    }
    .curtain-video.hidden { display: none; }

    #sparkleCanvas {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        z-index: 2;
        pointer-events: none;
        opacity: .8;
    }

    .curtain-top-gradient {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 45%;
        background: linear-gradient(180deg, rgba(0,0,0,.75) 0%, rgba(0,0,0,.35) 35%, transparent 100%);
        z-index: 3;
        pointer-events: none;
    }

    .curtain-text {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        padding: calc(env(safe-area-inset-top) + 9vh) 24px 0;
        text-align: center;
        z-index: 5;
        color: #fff;
        pointer-events: none;
        text-shadow: 0 2px 12px rgba(0,0,0,.6);
    }
    .curtain-header {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 15px;
        letter-spacing: .8px;
        margin: 0 0 10px;
        text-transform: lowercase;
    }
    .curtain-names {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0;
        line-height: 1.04;
        margin: 6px 0 14px;
    }
    .name-part {
        font-family: 'Pinyon Script', cursive;
        font-size: clamp(44px, 13vw, 64px);
        color: #fff;
        overflow-wrap: anywhere;
        white-space: normal;
        max-width: 100%;
        text-shadow: 0 0 18px rgba(255,220,180,.35);
    }
    .curtain-amp {
        font-family: 'Pinyon Script', cursive;
        font-size: clamp(32px, 9vw, 44px);
        color: var(--gold);
        margin: -6px 0 -4px;
        text-shadow: 0 0 14px rgba(233,201,139,.35);
    }
    .curtain-request {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 16px;
        letter-spacing: .4px;
        margin: 0 0 12px;
    }
    .curtain-date {
        font-family: 'Cormorant Garamond', serif;
        font-weight: 600;
        font-size: 18px;
        letter-spacing: 3px;
        margin: 0 0 10px;
        color: var(--gold);
    }
    .curtain-venue {
        font-family: 'Cormorant Garamond', serif;
        font-weight: 500;
        font-size: 13px;
        letter-spacing: 2.5px;
        text-transform: uppercase;
        margin: 0;
        color: rgba(255,255,255,.85);
    }

    .curtain-reveal {
        opacity: 0;
        filter: blur(8px);
        transform: translateY(6px);
        transition: opacity .8s ease, filter .8s ease, transform .8s ease;
    }
    .curtain-reveal.visible {
        opacity: 1;
        filter: blur(0);
        transform: translateY(0);
    }
    .curtain-names .char {
        display: inline-block;
        opacity: 0;
        filter: blur(8px);
        transform: translateY(6px);
        transition: opacity .45s ease, filter .45s ease, transform .45s ease;
        will-change: opacity, filter, transform;
    }
    .curtain-names .char.visible {
        opacity: 1;
        filter: blur(0);
        transform: translateY(0);
        will-change: auto;
    }

    .curtain-tap {
        position: absolute;
        bottom: calc(env(safe-area-inset-bottom) + 34px);
        left: 50%;
        transform: translateX(-50%);
        z-index: 6;
        padding: 12px 28px;
        border-radius: 999px;
        background: rgba(20,8,10,.65);
        border: 1px solid rgba(233,201,139,.45);
        color: var(--gold);
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 16px;
        letter-spacing: 1.5px;
        cursor: pointer;
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        animation: curtainPulse 2.4s ease-in-out infinite;
        white-space: nowrap;
        transition: opacity .6s ease, transform .6s ease;
    }
    .curtain-tap.fade-out {
        opacity: 0;
        pointer-events: none;
        transform: translateX(-50%) scale(.92);
    }
    @keyframes curtainPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(233,201,139,.25), 0 0 18px rgba(0,0,0,.5); }
        50% { box-shadow: 0 0 0 8px rgba(233,201,139,0), 0 0 28px rgba(233,201,139,.45); }
    }

    .scroll-hint-ruby {
        position: absolute;
        bottom: calc(env(safe-area-inset-bottom) + 20px);
        left: 50%;
        transform: translateX(-50%);
        z-index: 6;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
        color: rgba(255,255,255,.9);
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-size: 15px;
        letter-spacing: .5px;
        text-decoration: none;
        opacity: 0;
        pointer-events: none;
        transition: opacity .8s ease;
    }
    .scroll-hint-ruby.visible {
        opacity: 1;
    }
    .scroll-hint-ruby .chevron {
        width: 11px;
        height: 11px;
        border-right: 1px solid rgba(255,255,255,.85);
        border-bottom: 1px solid rgba(255,255,255,.85);
        transform: rotate(45deg);
        animation: chevronBounce 1.8s ease-in-out infinite;
    }
    @keyframes chevronBounce {
        0%, 20%, 50%, 80%, 100% { transform: translateY(0) rotate(45deg); }
        40% { transform: translateY(6px) rotate(45deg); }
        60% { transform: translateY(3px) rotate(45deg); }
    }

    /* ── Letter Envelope ─────────────────────────────────────────────── */
    .letter-section {
        position: relative;
        min-height: 100svh;
        background: url({{ asset('invite/ruby/satin.webp') }}) center / cover no-repeat;
        padding: 8vh 0 max(56px, env(safe-area-inset-bottom));
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .letter-section::before {
        content: "";
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at 50% 40%, rgba(0,0,0,.2) 0%, rgba(0,0,0,.65) 100%),
                    linear-gradient(180deg, rgba(0,0,0,.25) 0%, rgba(0,0,0,.55) 100%);
        pointer-events: none;
    }
    .envelope-wrap {
        position: relative;
        z-index: 2;
        display: flex;
        justify-content: center;
        align-items: center;
        width: 100%;
        /* the letter rises ~1.4 envelope heights above the envelope */
        padding-top: calc(min(86vw, 400px) * 537 / 900 * 1.6);
    }
    .envelope {
        position: relative;
        width: min(86vw, 400px);
        aspect-ratio: 900 / 537;
        cursor: pointer;
        perspective: 1200px;
        -webkit-tap-highlight-color: transparent;
    }
    .envelope-back {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, #4a1020 0%, #2a070d 100%);
        border-radius: 6px;
        z-index: 1;
        box-shadow: 0 12px 30px rgba(0,0,0,.55);
    }
    .envelope-letter-wrapper {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 300%;
        overflow: hidden;
        z-index: 2;
        pointer-events: none;
    }
    .envelope-letter {
        position: absolute;
        left: 6%;
        right: 6%;
        top: 68.666%;
        height: 56.666%;
        background: url({{ asset('invite/ruby/paper.webp') }}) top left / cover repeat-y;
        box-shadow: 0 6px 20px rgba(0,0,0,.35);
        border-radius: 4px;
        color: var(--paper-text);
        /* the bottom ~12% stays tucked in the pocket: keep the text above it */
        padding: 22px 22px 12%;
        display: flex;
        flex-direction: column;
        justify-content: center;
        overflow: hidden;
        transform: translateY(0);
        transition: transform 1.4s cubic-bezier(.2,.7,.2,1);
        will-change: transform;
        text-align: center;
    }
    .envelope-letter.rise {
        transform: translateY(-91.8%);
    }
    .envelope-letter-title {
        font-family: 'Pinyon Script', cursive;
        font-size: 30px;
        line-height: 1.15;
        margin: 0 0 8px;
        color: #6b1622;
    }
    .envelope-letter-body {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 16px;
        line-height: 1.5;
        margin: 0 0 12px;
        color: #3a1d22;
        overflow-wrap: anywhere;
    }
    .envelope-letter-sign {
        font-family: 'Pinyon Script', cursive;
        font-size: 26px;
        margin: 0 0 4px;
        color: #6b1622;
    }
    .envelope-letter-names {
        font-family: 'Pinyon Script', cursive;
        font-size: 24px;
        margin: 0;
        color: #6b1622;
    }
    .envelope-pocket {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 100%;
        background: url({{ asset('invite/ruby/pocket.webp') }}) center bottom / 100% 100% no-repeat;
        z-index: 3;
        pointer-events: none;
    }
    .envelope-flap {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 92%;
        transform-origin: top center;
        transform-style: preserve-3d;
        z-index: 4;
        transition: transform .9s cubic-bezier(.6,.05,.3,1);
        will-change: transform;
    }
    .envelope-flap .flap-face {
        position: absolute;
        inset: 0;
        background: url({{ asset('invite/ruby/flap.webp') }}) center top / 100% 100% no-repeat;
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
    }
    .envelope-flap .flap-face.front {
        transform: rotateX(0deg);
    }
    .envelope-flap .flap-face.back {
        transform: rotateX(180deg);
        filter: brightness(.55);
    }
    .envelope.is-open .envelope-flap {
        transform: rotateX(180deg);
    }
    .envelope.is-open .envelope-flap.flap-behind {
        z-index: 1;
    }

    /* ── Save the Date Calendar ──────────────────────────────────────── */
    .save-the-date-section {
        position: relative;
        background: #120609;
        min-height: 100svh;
        padding: 16vh 0 8vh;
        text-align: center;
        overflow: hidden;
    }
    .save-the-date-section::before {
        content: "";
        position: absolute;
        top: 50%;
        left: 50%;
        width: 120%;
        height: 80%;
        transform: translate(-50%, -50%);
        background: radial-gradient(circle, rgba(163,23,43,.25) 0%, rgba(120,6,18,.10) 40%, transparent 70%);
        pointer-events: none;
    }
    .script-heading {
        font-family: 'Pinyon Script', cursive;
        font-size: clamp(38px, 10.5vw, 52px);
        line-height: 1.1;
        text-wrap: balance;
        padding: 0 16px;
        color: var(--ivory);
        margin: 0 0 6px;
        text-shadow: 0 0 20px rgba(233,201,139,.2);
        position: relative;
        z-index: 2;
    }
    .save-the-date-sub {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 17px;
        color: rgba(237,224,208,.8);
        margin: 0 0 30px;
        position: relative;
        z-index: 2;
    }
    .calendar {
        position: relative;
        z-index: 2;
        width: min(78vw, 330px);
        margin: 0 auto;
        perspective: 1000px;
    }
    .calendar-binding {
        position: relative;
        height: 22px;
        background: linear-gradient(180deg, #4c4c4c 0%, #1a1a1a 100%);
        border-radius: 4px 4px 0 0;
        display: flex;
        justify-content: space-around;
        align-items: center;
        padding: 0 18px;
        box-shadow: 0 4px 10px rgba(0,0,0,.5);
        z-index: 5;
    }
    .calendar-binding .ring {
        width: 5px;
        height: 16px;
        border-radius: 3px;
        background: linear-gradient(90deg, #aaa, #333 60%, #777);
        border: 1px solid rgba(0,0,0,.7);
        box-shadow: 0 1px 1px rgba(255,255,255,.3);
    }
    .calendar-pages {
        position: relative;
        width: 100%;
        height: 292px;
        perspective: 1200px;
    }
    .calendar-page {
        position: absolute;
        inset: 0;
        background: url({{ asset('invite/ruby/paper.webp') }}) center / cover repeat-y, #f6eee2;
        box-shadow: 0 10px 22px rgba(0,0,0,.45);
        border-radius: 0 0 6px 6px;
        color: #6b1622;
        padding: 18px 16px;
        text-align: center;
        transform-origin: top center;
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
        transition: transform .55s cubic-bezier(.55,.1,.28,1), opacity .55s ease;
        will-change: transform, opacity;
    }
    .calendar-page.flipping {
        transform: rotateX(-165deg);
        opacity: 0;
        pointer-events: none;
    }
    .calendar-month {
        font-family: 'Cormorant Garamond', serif;
        font-weight: 600;
        font-size: 22px;
        letter-spacing: .2em;
        text-transform: uppercase;
        margin: 0 0 4px;
        color: #6b1622;
    }
    .calendar-year {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 14px;
        letter-spacing: 2px;
        margin: 0 0 12px;
        color: rgba(107,22,34,.7);
    }
    .weekdays-row {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 2px;
        margin-bottom: 8px;
    }
    .weekday-label {
        font-family: 'Cormorant Garamond', serif;
        font-weight: 600;
        font-size: 11px;
        letter-spacing: .4px;
        text-transform: uppercase;
        color: rgba(107,22,34,.7);
    }
    .days-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 2px;
    }
    .day-cell {
        position: relative;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Cormorant Garamond', serif;
        font-weight: 500;
        font-size: 15px;
        color: #3a1d22;
        border-radius: 50%;
    }
    .day-cell.wedding-day-cell {
        font-weight: 700;
        color: #a3172b;
    }
    .day-cell.empty {
        pointer-events: none;
    }
    .wedding-mark {
        position: absolute;
        left: -4px;
        right: -4px;
        top: -7px;
        bottom: -7px;
        width: calc(100% + 8px);
        height: calc(100% + 14px);
        overflow: visible;
        pointer-events: none;
    }
    .pearls-hanging {
        position: absolute;
        left: -14px;
        top: 4px;
        height: 210px;
        width: auto;
        transform-origin: top center;
        animation: pearlSwing 4s ease-in-out infinite alternate;
        z-index: 6;
        pointer-events: none;
        filter: drop-shadow(0 4px 6px rgba(0,0,0,.4));
    }
    @keyframes pearlSwing {
        0% { transform: rotate(-2deg); }
        100% { transform: rotate(2deg); }
    }

    /* ── Details Section ─────────────────────────────────────────────── */
    .details-section {
        position: relative;
        background: #2a070d url({{ asset('invite/ruby/satin.webp') }}) center / cover no-repeat;
        background-blend-mode: soft-light;
        background-color: #2a070d;
        padding: 12vh 0 12vh;
        color: #ede0d0;
    }
    .details-section::before {
        content: "";
        position: absolute;
        inset: 0;
        background: rgba(42,7,13,.82);
        pointer-events: none;
    }
    .details-inner {
        position: relative;
        z-index: 2;
        max-width: 370px;
        margin: 0 auto;
        padding: 0 28px;
        text-align: center;
    }
    .detail-block {
        margin-bottom: 46px;
        opacity: 0;
        transform: translateY(24px);
        transition: opacity .7s ease, transform .7s ease;
    }
    .detail-block.visible {
        opacity: 1;
        transform: translateY(0);
    }
    .detail-title {
        font-family: 'Pinyon Script', cursive;
        font-size: 36px;
        line-height: 1.15;
        text-wrap: balance;
        color: #E9C98B;
        margin: 0 0 12px;
        text-shadow: 0 0 16px rgba(233,201,139,.2);
    }
    .detail-text {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 18px;
        line-height: 1.5;
        color: rgba(237,224,208,.95);
        margin: 0;
    }
    .detail-name {
        font-weight: 600;
        font-size: 20px;
    }
    .detail-address {
        font-family: 'Cormorant Garamond', serif;
        font-style: normal;
        font-weight: 400;
        font-size: 13px;
        letter-spacing: .5px;
        color: rgba(237,224,208,.75);
        margin-top: 4px;
    }
    .detail-pill {
        display: inline-block;
        margin-top: 18px;
        padding: 8px 20px;
        border-radius: 999px;
        border: 1px solid rgba(233,201,139,.45);
        color: #E9C98B;
        font-family: 'Cormorant Garamond', serif;
        font-weight: 500;
        font-size: 15px;
        letter-spacing: 1.2px;
        text-decoration: none;
        transition: background .3s ease, color .3s ease;
    }
    .detail-pill:hover {
        background: rgba(233,201,139,.12);
    }

    .countdown-boxes {
        display: flex;
        justify-content: center;
        gap: 4px;
        margin-top: 18px;
    }
    .cd-box {
        min-width: 58px;
        padding: 10px 6px 8px;
        border: 1px solid rgba(233,201,139,.35);
        border-radius: 14px;
        background: rgba(18,6,9,.35);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 2px;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }
    .cd-value {
        font-family: 'Cormorant Garamond', serif;
        font-weight: 600;
        font-size: 34px;
        line-height: 1;
        color: #f6eee0;
        font-variant-numeric: tabular-nums;
    }
    .cd-separator {
        font-family: 'Cormorant Garamond', serif;
        font-weight: 600;
        font-size: 34px;
        color: #E9C98B;
        align-self: center;
    }
    .cd-label {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 9.5px;
        letter-spacing: .8px;
        text-transform: uppercase;
        color: rgba(233,201,139,.8);
    }

    .timeline-ruby {
        position: relative;
        margin: 20px auto 0;
        max-width: 280px;
    }
    .timeline-ruby::before {
        content: "";
        position: absolute;
        left: 38%;
        top: 0;
        bottom: 0;
        width: 1px;
        background: rgba(233,201,139,.35);
    }
    .timeline-row-ruby {
        display: flex;
        align-items: center;
        margin-bottom: 22px;
        position: relative;
    }
    .timeline-time-ruby {
        width: 35%;
        text-align: right;
        padding-right: 16px;
        font-family: 'Cormorant Garamond', serif;
        font-weight: 600;
        font-size: 19px;
        color: #E9C98B;
    }
    .timeline-dot-ruby {
        position: absolute;
        left: 38%;
        transform: translateX(-50%);
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #E9C98B;
        box-shadow: 0 0 8px rgba(233,201,139,.6);
    }
    .timeline-label-ruby {
        flex: 1;
        text-align: left;
        padding-left: 16px;
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 17px;
        color: rgba(237,224,208,.95);
        overflow-wrap: anywhere;
    }

    /* ── RSVP / Footer ───────────────────────────────────────────────── */
    .rsvp-footer-section {
        position: relative;
        background: #120609;
        padding: 12vh 0 max(40px, calc(env(safe-area-inset-bottom) + 24px));
        text-align: center;
        color: #ede0d0;
    }
    .rsvp-pill-button {
        display: inline-block;
        margin-top: 22px;
        padding: 14px 36px;
        border-radius: 999px;
        background: #f6eee2;
        color: #6b1622;
        font-family: 'Cormorant Garamond', serif;
        font-weight: 600;
        font-size: 18px;
        letter-spacing: 1.5px;
        text-decoration: none;
        box-shadow: 0 6px 20px rgba(0,0,0,.4);
        transition: transform .3s ease, box-shadow .3s ease;
    }
    .rsvp-pill-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(0,0,0,.55);
    }
    .closing-script {
        font-family: 'Pinyon Script', cursive;
        font-size: clamp(40px, 11vw, 52px);
        color: #E9C98B;
        margin: 30px 0 6px;
    }
    .closing-names {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 18px;
        color: rgba(237,224,208,.85);
        margin: 0 0 20px;
    }
    .footer-text {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 400;
        font-size: 15px;
        color: rgba(237,224,208,.7);
        margin: 12px 24px 0;
        overflow-wrap: anywhere;
    }
    .replay-ruby-btn {
        background: none;
        border: none;
        color: #E9C98B;
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 14px;
        letter-spacing: 1.5px;
        cursor: pointer;
        padding: 10px 16px;
        text-decoration: underline;
        text-underline-offset: 4px;
        margin-top: 26px;
    }
    .made-with-ruby {
        color: rgba(237,224,208,.5);
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 400;
        font-size: 12px;
        letter-spacing: 1.5px;
        text-decoration: none;
        text-transform: uppercase;
        display: block;
        margin-top: 14px;
    }

    /* ── Reveal Utilities ────────────────────────────────────────────── */
    .fade-up {
        opacity: 0;
        transform: translateY(24px);
        transition: opacity .7s ease, transform .7s ease;
    }
    .fade-up.visible {
        opacity: 1;
        transform: translateY(0);
    }

    /* ── Reduced Motion ──────────────────────────────────────────────── */
    @media (prefers-reduced-motion: reduce) {
        .curtain-video { display: none !important; }
        .curtain-fallback { display: block !important; z-index: 1 !important; }
        .curtain-tap, .scroll-hint-ruby { display: none !important; }
        .curtain-reveal, .curtain-names .char {
            opacity: 1 !important;
            filter: none !important;
            transform: none !important;
        }
        .envelope.is-open .envelope-flap {
            transform: rotateX(180deg) !important;
            z-index: 1 !important;
        }
        .envelope-letter {
            transform: translateY(-91.8%) !important;
        }
        .pearls-hanging { animation: none !important; }
        .calendar-page { transition: none !important; }
        .fade-up, .detail-block {
            opacity: 1 !important;
            transform: none !important;
            transition: none !important;
        }
        body.locked { overflow: auto !important; height: auto !important; }
    }
    .reduce-motion-mode .curtain-video { display: none !important; }
    .reduce-motion-mode .curtain-fallback { display: block !important; z-index: 1 !important; }
    .reduce-motion-mode .curtain-tap,
    .reduce-motion-mode .scroll-hint-ruby { display: none !important; }
    .reduce-motion-mode .curtain-reveal,
    .reduce-motion-mode .curtain-names .char {
        opacity: 1 !important;
        filter: none !important;
        transform: none !important;
    }
    .reduce-motion-mode .envelope.is-open .envelope-flap {
        transform: rotateX(180deg) !important;
        z-index: 1 !important;
    }
    .reduce-motion-mode .envelope-letter {
        transform: translateY(-91.8%) !important;
    }
    .reduce-motion-mode .pearls-hanging { animation: none !important; }
    .reduce-motion-mode .calendar-page { transition: none !important; }
    .reduce-motion-mode .fade-up,
    .reduce-motion-mode .detail-block {
        opacity: 1 !important;
        transform: none !important;
        transition: none !important;
    }
</style>
</head>
<body class="locked">
<noscript>
    <style>
        body.locked { overflow: auto !important; height: auto !important; }
        .curtain-tap, .scroll-hint-ruby { display: none !important; }
        .curtain-reveal, .curtain-names .char { opacity: 1 !important; filter: none !important; transform: none !important; }
        .envelope.is-open .envelope-flap { transform: rotateX(180deg) !important; z-index: 1 !important; }
        .envelope-letter { transform: translateY(-91.8%) !important; }
        .fade-up, .detail-block { opacity: 1 !important; transform: none !important; transition: none !important; }
    </style>
</noscript>

<main id="rubyStage" class="ruby-stage">
    <!-- STAGE -->
    <section id="curtainSection" class="curtain-section" aria-label="{{ $strings['header'] }}">
        <video id="curtainVideo" class="curtain-video" muted playsinline preload="auto"
            poster="{{ asset('invite/ruby/stage_closed.webp') }}"
            aria-hidden="true">
            <source src="{{ asset('invite/ruby/curtain.mp4') }}" type="video/mp4">
        </video>
        <img id="curtainFallbackImg" class="curtain-fallback" src="{{ asset('invite/ruby/stage_open.webp') }}" alt="" aria-hidden="true">
        <canvas id="sparkleCanvas" aria-hidden="true"></canvas>
        <div class="curtain-top-gradient"></div>

        <div class="curtain-text" id="curtainText">
            <p class="curtain-header curtain-reveal" id="curtainHeader">{{ $strings['header'] }}</p>
            <div class="curtain-names">
                <span class="name-part" id="namePartA">{{ $partnerA }}</span>
                <span class="curtain-amp curtain-reveal" id="curtainAmp">&amp;</span>
                <span class="name-part" id="namePartB">{{ $partnerB }}</span>
            </div>
            <p class="curtain-request curtain-reveal" id="curtainRequest">{{ $strings['request'] }}</p>
            <p class="curtain-date curtain-reveal" id="curtainDate">{{ $stageDate }}</p>
            @if($venue && ! empty($venue['name']))
                <p class="curtain-venue curtain-reveal" id="curtainVenue">{{ $venue['name'] }}</p>
            @endif
        </div>

        <button id="curtainTap" class="curtain-tap" type="button">{{ $strings['tapCurtain'] }}</button>
        <div id="scrollHint" class="scroll-hint-ruby">
            {{ $strings['scroll'] }}
            <span class="chevron"></span>
        </div>
    </section>

    <!-- LETTER -->
    <section id="letterSection" class="letter-section">
        <div class="envelope-wrap">
            <div id="envelope" class="envelope" role="button" tabindex="0" aria-label="{{ $strings['letterTitle'] }}">
                <div class="envelope-back"></div>
                <div class="envelope-letter-wrapper">
                    <div class="envelope-letter" id="envelopeLetter">
                        <div class="envelope-letter-title">{{ $strings['letterTitle'] }}</div>
                        <p class="envelope-letter-body">{{ $strings['letterBody'] }}</p>
                        <div class="envelope-letter-sign">{{ $strings['letterSign'] }}</div>
                        <div class="envelope-letter-names">{{ $partnerA }} &amp; {{ $partnerB }}</div>
                    </div>
                </div>
                <div class="envelope-pocket" aria-hidden="true"></div>
                <div class="envelope-flap" id="envelopeFlap">
                    <div class="flap-face front"></div>
                    <div class="flap-face back"></div>
                </div>
            </div>
        </div>
    </section>

    @if($weddingIso)
    <section id="saveTheDateSection" class="save-the-date-section">
        <h2 class="script-heading">{{ $strings['saveTheDate'] }}</h2>
        <p class="save-the-date-sub">{{ $strings['turnPages'] }}</p>
        <div class="calendar" id="calendar">
            <div class="calendar-binding" aria-hidden="true">
                @for ($i = 0; $i < 9; $i++)
                    <span class="ring"></span>
                @endfor
            </div>
            <div class="calendar-pages" id="calendarPages" aria-live="polite"></div>
            <img src="{{ asset('invite/ruby/pearls.webp') }}" class="pearls-hanging" alt="" aria-hidden="true">
        </div>
    </section>
    @endif

    <!-- DETAILS -->
    <section id="detailsSection" class="details-section">
        <div class="details-inner">

            @if($countdownIso)
            <div class="detail-block fade-up" id="countdownBlock">
                <h2 class="detail-title">{{ $strings['countdownTitle'] }}</h2>
                @if($dateLine)
                    <p class="detail-text" style="margin-bottom: 12px;">{{ $dateLine }}</p>
                @endif
                <div class="countdown-boxes" id="countdownBoxes">
                    <div class="cd-box"><span class="cd-value" id="cdDays">0</span><span class="cd-label">{{ $strings['days'] }}</span></div>
                    <span class="cd-separator">:</span>
                    <div class="cd-box"><span class="cd-value" id="cdHours">0</span><span class="cd-label">{{ $strings['hours'] }}</span></div>
                    <span class="cd-separator">:</span>
                    <div class="cd-box"><span class="cd-value" id="cdMinutes">0</span><span class="cd-label">{{ $strings['minutes'] }}</span></div>
                    <span class="cd-separator">:</span>
                    <div class="cd-box"><span class="cd-value" id="cdSeconds">0</span><span class="cd-label">{{ $strings['seconds'] }}</span></div>
                </div>
            </div>
            @endif

            @if(! empty($schedule))
            <div class="detail-block fade-up">
                <h2 class="detail-title">{{ $strings['schedule'] }}</h2>
                <div class="timeline-ruby">
                    @foreach($schedule as $item)
                        <div class="timeline-row-ruby">
                            <div class="timeline-time-ruby">{{ $item['time'] }}</div>
                            <div class="timeline-dot-ruby" aria-hidden="true"></div>
                            <div class="timeline-label-ruby">{{ $item['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if($venue)
            <div class="detail-block fade-up">
                <h2 class="detail-title">{{ $strings['location'] }}</h2>
                @if(! empty($venue['name']))
                    <p class="detail-text detail-name">{{ $venue['name'] }}</p>
                @endif
                @if(! empty($venue['address']))
                    <p class="detail-address">{{ $venue['address'] }}</p>
                @endif
                @if(! empty($venue['maps_url']))
                    <a class="detail-pill" href="{{ $venue['maps_url'] }}" target="_blank" rel="noopener">{{ $strings['openMap'] }}</a>
                @endif
            </div>
            @endif

            @if($dressCode)
            <div class="detail-block fade-up">
                <h2 class="detail-title">{{ $strings['dressCode'] }}</h2>
                <p class="detail-text">{{ $dressCode }}</p>
            </div>
            @endif

            @if($gifts)
            <div class="detail-block fade-up">
                <h2 class="detail-title">{{ $strings['gifts'] }}</h2>
                <p class="detail-text">{{ $gifts }}</p>
            </div>
            @endif
        </div>
    </section>

    <!-- RSVP + FOOTER -->
    <section id="rsvpFooter" class="rsvp-footer-section">
        @if($rsvpUrl)
            <h2 class="script-heading">{{ $strings['rsvpTitle'] }}</h2>
            <p class="detail-text" style="font-style:italic; margin:0 24px;">{{ $strings['rsvpText'] }}</p>
            <a class="rsvp-pill-button" href="{{ $rsvpUrl }}" target="_blank" rel="noopener">{{ $strings['rsvpTap'] }}</a>
        @endif

        <div class="closing-script">{{ $strings['seeYou'] }}</div>
        <p class="closing-names">{{ $partnerA }} &amp; {{ $partnerB }}</p>

        @if(! empty($footer))
            <p class="footer-text">{{ $footer }}</p>
        @endif

        <button id="replayBtn" class="replay-ruby-btn" type="button">{{ $strings['replay'] }}</button>
        <a class="made-with-ruby" href="{{ $storeUrl }}" target="_blank" rel="noopener">{{ $strings['madeWith'] }}</a>
    </section>
</main>

<script>
window.__RUBY_DATA__ = @json($rubyData);
</script>
<script>
(function () {
    'use strict';

    const DATA = window.__RUBY_DATA__;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const body = document.body;
    const rubyStage = document.getElementById('rubyStage');

    if (reduceMotion) {
        body.classList.remove('locked');
        rubyStage.classList.add('reduce-motion-mode');
    }

    // ── Stage / Curtain ───────────────────────────────────────────────
    const curtainSection = document.getElementById('curtainSection');
    const video = document.getElementById('curtainVideo');
    const fallbackImg = document.getElementById('curtainFallbackImg');
    const sparkleCanvas = document.getElementById('sparkleCanvas');
    const curtainTap = document.getElementById('curtainTap');
    const scrollHint = document.getElementById('scrollHint');
    const headerEl = document.getElementById('curtainHeader');
    const ampEl = document.getElementById('curtainAmp');
    const requestEl = document.getElementById('curtainRequest');
    const dateEl = document.getElementById('curtainDate');
    const venueEl = document.getElementById('curtainVenue');
    const namePartA = document.getElementById('namePartA');
    const namePartB = document.getElementById('namePartB');

    let videoOpened = false;
    let fallbackMode = false;
    let namesStarted = false;
    let namesFinished = false;
    let revealTimers = [];

    function splitNameIntoChars(el) {
        if (!el) return [];
        const text = el.textContent;
        el.textContent = '';
        const chars = Array.from(text);
        const spans = [];
        chars.forEach(ch => {
            if (/\s/.test(ch)) {
                el.appendChild(document.createTextNode(' '));
                return;
            }
            const span = document.createElement('span');
            span.className = 'char';
            span.textContent = ch;
            el.appendChild(span);
            spans.push(span);
        });
        return spans;
    }

    const charsA = splitNameIntoChars(namePartA);
    const charsB = splitNameIntoChars(namePartB);
    const allRevealChars = [...charsA, ampEl, ...charsB];

    function revealEl(el) {
        if (el && !el.classList.contains('visible')) {
            el.classList.add('visible');
        }
    }

    function clearRevealTimers() {
        revealTimers.forEach(timer => clearTimeout(timer));
        revealTimers = [];
    }

    function resetStageText() {
        clearRevealTimers();
        [headerEl, requestEl, dateEl, venueEl, ampEl].forEach(revealEl => {
            if (revealEl) revealEl.classList.remove('visible');
        });
        [...charsA, ...charsB].forEach(span => span.classList.remove('visible'));
        namesStarted = false;
        namesFinished = false;
        videoOpened = false;
        fallbackMode = false;
        curtainSection.classList.remove('fallback-mode');
        video.classList.remove('hidden');
        fallbackImg.style.display = 'none';
    }

    function handleVideoTime(currentTime) {
        if (!videoOpened || fallbackMode) return;

        if (currentTime >= 0.9) revealEl(headerEl);
        if (currentTime >= 1.3 && !namesStarted) {
            namesStarted = true;
            allRevealChars.forEach((el, i) => {
                const timer = setTimeout(() => {
                    if (el) el.classList.add('visible');
                }, i * 45);
                revealTimers.push(timer);
            });
        }
        if (currentTime >= 3.2) revealEl(requestEl);
        if (currentTime >= 3.6) revealEl(dateEl);
        if (currentTime >= 4.0) revealEl(venueEl);
    }

    function showEndHint() {
        scrollHint.classList.add('visible');
        if (!fallbackMode) {
            video.classList.add('ken-burns');
        }
    }

    function onVideoEnded() {
        if (!videoOpened || fallbackMode) return;
        showEndHint();
    }

    function onVideoError() {
        if (fallbackMode) return;
        fallbackMode = true;
        curtainSection.classList.add('fallback-mode');
        video.classList.add('hidden');
        fallbackImg.style.display = 'block';

        const base = performance.now();
        function fallbackAt(ms, fn) {
            const timer = setTimeout(fn, ms);
            revealTimers.push(timer);
        }
        fallbackAt(900, () => revealEl(headerEl));
        fallbackAt(1300, () => {
            if (!namesStarted) {
                namesStarted = true;
                allRevealChars.forEach((el, i) => {
                    const t = setTimeout(() => {
                        if (el) el.classList.add('visible');
                    }, i * 45);
                    revealTimers.push(t);
                });
            }
        });
        fallbackAt(3200, () => revealEl(requestEl));
        fallbackAt(3600, () => revealEl(dateEl));
        fallbackAt(4000, () => revealEl(venueEl));
        fallbackAt(4300, showEndHint);
    }

    video.addEventListener('timeupdate', function () {
        if (!fallbackMode) handleVideoTime(video.currentTime);
    });
    video.addEventListener('ended', onVideoEnded);
    video.addEventListener('error', onVideoError, true);

    function openCurtain() {
        if (videoOpened || fallbackMode) return;
        videoOpened = true;
        curtainTap.classList.add('fade-out');
        body.classList.remove('locked');

        if (reduceMotion) {
            // Reduced motion: everything visible already via CSS
            revealEl(headerEl);
            allRevealChars.forEach(el => { if (el) el.classList.add('visible'); });
            revealEl(requestEl);
            revealEl(dateEl);
            revealEl(venueEl);
            showEndHint();
            return;
        }

        try {
            const playPromise = video.play();
            if (playPromise !== undefined) {
                playPromise.catch(() => {
                    onVideoError();
                });
            }
        } catch (e) {
            onVideoError();
        }
    }

    curtainSection.addEventListener('click', openCurtain);
    curtainTap.addEventListener('click', function (e) {
        e.stopPropagation();
        openCurtain();
    });

    // ── Glitter Canvas ────────────────────────────────────────────────
    if (!reduceMotion && sparkleCanvas) {
        const ctx = sparkleCanvas.getContext('2d');
        let width = 0, height = 0, dpr = 1;
        const particles = [];
        const COUNT = 70;

        function resizeSparkle() {
            dpr = window.devicePixelRatio || 1;
            width = curtainSection.offsetWidth;
            height = curtainSection.offsetHeight;
            sparkleCanvas.width = width * dpr;
            sparkleCanvas.height = height * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }

        function initParticles() {
            particles.length = 0;
            for (let i = 0; i < COUNT; i++) {
                particles.push({
                    x: Math.random() * width,
                    y: Math.random() * height,
                    radius: 0.4 + Math.random() * 1.2,
                    baseAlpha: 0.25 + Math.random() * 0.7,
                    phase: Math.random() * Math.PI * 2,
                    speed: 0.015 + Math.random() * 0.06,
                    warm: Math.random() > 0.5
                });
            }
        }

        function drawSparkle(now) {
            ctx.clearRect(0, 0, width, height);
            const t = now * 0.002;
            particles.forEach(p => {
                p.y += p.speed;
                if (p.y > height + 2) {
                    p.y = -2;
                    p.x = Math.random() * width;
                }
                const twinkle = 0.4 + 0.6 * (Math.sin(t + p.phase) * 0.5 + 0.5);
                const alpha = Math.max(0, Math.min(1, p.baseAlpha * twinkle));
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
                if (p.warm) {
                    ctx.fillStyle = `rgba(255, 235, 195, ${alpha})`;
                } else {
                    ctx.fillStyle = `rgba(255, 210, 150, ${alpha})`;
                }
                ctx.fill();
            });
        }

        let rafId = null;
        let visibleSparkle = true;

        function sparkleLoop(now) {
            if (!visibleSparkle) return;
            drawSparkle(now);
            rafId = requestAnimationFrame(sparkleLoop);
        }

        function setSparkleVisible(vis) {
            visibleSparkle = vis;
            if (vis && !rafId) {
                rafId = requestAnimationFrame(sparkleLoop);
            } else if (!vis && rafId) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
        }

        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver(entries => {
                entries.forEach(entry => {
                    setSparkleVisible(entry.isIntersecting);
                });
            }, { threshold: 0.05 });
            io.observe(curtainSection);
        } else {
            setSparkleVisible(true);
        }

        resizeSparkle();
        initParticles();
        window.addEventListener('resize', () => {
            resizeSparkle();
            initParticles();
        });

        if (visibleSparkle && !rafId) {
            rafId = requestAnimationFrame(sparkleLoop);
        }
    }

    // ── Letter Envelope ───────────────────────────────────────────────
    const envelope = document.getElementById('envelope');
    const envelopeFlap = document.getElementById('envelopeFlap');
    let envelopeOpened = false;

    function openEnvelope() {
        if (envelopeOpened) return;
        envelopeOpened = true;
        envelope.classList.add('is-open');

        if (reduceMotion) return;

        // Lower flap z-index after 45% of 0.9s
        setTimeout(() => {
            envelopeFlap.classList.add('flap-behind');
        }, 405);

        // Slide letter up 0.5s after flap starts
        setTimeout(() => {
            const letter = document.getElementById('envelopeLetter');
            if (letter) letter.classList.add('rise');
        }, 500);
    }

    if (reduceMotion) {
        // Show open state directly
        envelope.classList.add('is-open');
        envelopeFlap.classList.add('flap-behind');
        envelopeOpened = true;
    }

    if ('IntersectionObserver' in window && !reduceMotion) {
        const io = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting && !envelopeOpened) {
                    openEnvelope();
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.55 });
        io.observe(document.getElementById('letterSection'));
    }

    envelope.addEventListener('click', openEnvelope);
    envelope.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            openEnvelope();
        }
    });

    // ── Calendar ──────────────────────────────────────────────────────
    const calendarContainer = document.getElementById('calendarPages');
    if (calendarContainer && DATA.weddingIso) {
        const monthNames = DATA.strings?.months || ['January','February','March','April','May','June','July','August','September','October','November','December'];
        const weekdayLabels = DATA.strings?.weekdays || ['S','M','T','W','T','F','S'];
        let calendarPages = [];
        let calendarPlaying = false;
        let calendarFlipTimeouts = [];

        function parseWeddingDate(iso) {
            const parts = iso.split('-');
            return new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        }

        function buildPage(year, month, isWedding) {
            const page = document.createElement('div');
            page.className = 'calendar-page';
            page.style.zIndex = 10 - calendarPages.length;

            const monthTitle = document.createElement('div');
            monthTitle.className = 'calendar-month';
            monthTitle.textContent = monthNames[month];
            const yearTitle = document.createElement('div');
            yearTitle.className = 'calendar-year';
            yearTitle.textContent = year;

            const weekdaysRow = document.createElement('div');
            weekdaysRow.className = 'weekdays-row';
            weekdayLabels.forEach(label => {
                const span = document.createElement('span');
                span.className = 'weekday-label';
                span.textContent = label;
                weekdaysRow.appendChild(span);
            });

            const daysGrid = document.createElement('div');
            daysGrid.className = 'days-grid';
            const firstDayOffset = new Date(year, month, 1).getDay();
            const daysInMonthCount = new Date(year, month + 1, 0).getDate();

            for (let i = 0; i < firstDayOffset; i++) {
                const empty = document.createElement('div');
                empty.className = 'day-cell empty';
                daysGrid.appendChild(empty);
            }
            for (let d = 1; d <= daysInMonthCount; d++) {
                const cell = document.createElement('div');
                cell.className = 'day-cell';
                cell.textContent = d;
                if (isWedding && !DATA.dateEstimated) {
                    cell.dataset.day = d;
                }
                daysGrid.appendChild(cell);
            }
            for (let i = daysGrid.children.length; i < 42; i++) {
                const empty = document.createElement('div');
                empty.className = 'day-cell empty';
                daysGrid.appendChild(empty);
            }

            page.appendChild(monthTitle);
            page.appendChild(yearTitle);
            page.appendChild(weekdaysRow);
            page.appendChild(daysGrid);

            return { element: page, year, month, isWedding };
        }

        function calculatePages() {
            const weddingDate = parseWeddingDate(DATA.weddingIso);
            const now = new Date();
            const wedYear = weddingDate.getFullYear();
            const wedMonth = weddingDate.getMonth();

            const diffMonths = (wedYear - now.getFullYear()) * 12 + (wedMonth - now.getMonth());
            if (diffMonths <= 0) {
                return [{ year: wedYear, month: wedMonth, isWedding: true }];
            }

            let startYear = now.getFullYear();
            let startMonth = now.getMonth();
            let totalPages = diffMonths + 1;

            if (totalPages > 8) {
                totalPages = 8;
                const startDate = new Date(wedYear, wedMonth - 7, 1);
                startYear = startDate.getFullYear();
                startMonth = startDate.getMonth();
            }

            const pages = [];
            for (let i = 0; i < totalPages; i++) {
                const d = new Date(startYear, startMonth + i, 1);
                const y = d.getFullYear();
                const m = d.getMonth();
                pages.push({
                    year: y,
                    month: m,
                    isWedding: (y === wedYear && m === wedMonth)
                });
            }
            return pages;
        }

        function markWeddingDay(page, weddingDay) {
            if (DATA.dateEstimated) return;
            const dayCell = page.element.querySelector(`.day-cell[data-day="${weddingDay}"]`);
            if (!dayCell) return;

            dayCell.classList.add('wedding-day-cell');
            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.setAttribute('viewBox', '0 0 100 100');
            svg.setAttribute('preserveAspectRatio', 'none');
            svg.setAttribute('class', 'wedding-mark');
            svg.setAttribute('aria-hidden', 'true');
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', 'M30,14 C58,4 92,16 94,46 C96,78 64,94 38,90 C12,86 2,62 8,40 C13,22 32,10 56,12');
            path.setAttribute('fill', 'none');
            path.setAttribute('stroke', '#a3172b');
            path.setAttribute('stroke-width', '1.8');
            path.setAttribute('vector-effect', 'non-scaling-stroke');
            path.setAttribute('stroke-linecap', 'round');
            path.setAttribute('pathLength', '100');
            path.style.strokeDasharray = '100';
            path.style.strokeDashoffset = reduceMotion ? '0' : '100';
            svg.appendChild(path);
            dayCell.appendChild(svg);
            if (!reduceMotion) {
                path.getBoundingClientRect();
                path.style.transition = 'stroke-dashoffset .9s ease';
                requestAnimationFrame(() => requestAnimationFrame(() => {
                    path.style.strokeDashoffset = '0';
                }));
            }
        }

        function renderCalendar() {
            calendarContainer.innerHTML = '';
            calendarPages = [];
            calendarFlipTimeouts.forEach(clearTimeout);
            calendarFlipTimeouts = [];
            calendarPlaying = false;

            const pageDefs = calculatePages();
            pageDefs.forEach(def => {
                const p = buildPage(def.year, def.month, def.isWedding);
                calendarPages.push(p);
                calendarContainer.appendChild(p.element);
            });

            if (reduceMotion) {
                // Show wedding month directly
                calendarPages = calendarPages.slice(-1);
                calendarPages.forEach(p => {
                    p.element.style.zIndex = 10;
                    if (p.isWedding) {
                        const day = parseWeddingDate(DATA.weddingIso).getDate();
                        markWeddingDay(p, day);
                    }
                });
                return;
            }

            if (calendarPages.length > 1) {
                // Stack z-index from first on top
                calendarPages.forEach((p, i) => {
                    p.element.style.zIndex = 10 - i;
                });
            } else if (calendarPages.length === 1) {
                calendarPages[0].element.style.zIndex = 10;
                if (calendarPages[0].isWedding && !DATA.dateEstimated) {
                    const day = parseWeddingDate(DATA.weddingIso).getDate();
                    markWeddingDay(calendarPages[0], day);
                }
            }
        }

        function playCalendar() {
            if (calendarPlaying || calendarPages.length <= 1) return;
            calendarPlaying = true;

            const weddingDay = parseWeddingDate(DATA.weddingIso).getDate();
            const lastPage = calendarPages[calendarPages.length - 1];
            const totalFlips = calendarPages.length - 1;
            let delay = 0;
            let between = 260;

            for (let i = 0; i < totalFlips; i++) {
                const page = calendarPages[i];
                const scheduled = setTimeout(() => {
                    page.element.classList.add('flipping');
                    const finishTimer = setTimeout(() => {
                        page.element.style.opacity = '0';
                        page.element.style.pointerEvents = 'none';
                    }, 550);
                    calendarFlipTimeouts.push(finishTimer);
                }, delay);
                calendarFlipTimeouts.push(scheduled);
                delay += between;
                between = Math.max(120, between * 0.9);
            }

            const lastTimer = setTimeout(() => {
                if (!DATA.dateEstimated) {
                    markWeddingDay(lastPage, weddingDay);
                }
                calendarPlaying = false;
            }, delay + 550);
            calendarFlipTimeouts.push(lastTimer);
        }

        function initCalendar() {
            renderCalendar();
            if (!reduceMotion && calendarPages.length > 1) {
                if ('IntersectionObserver' in window) {
                    const io = new IntersectionObserver(entries => {
                        entries.forEach(entry => {
                            if (entry.isIntersecting) {
                                playCalendar();
                                io.unobserve(entry.target);
                            }
                        });
                    }, { threshold: 0.6 });
                    io.observe(calendarContainer);
                } else {
                    playCalendar();
                }
            }
        }

        calendarContainer.parentElement.addEventListener('click', function () {
            if (reduceMotion) return;
            if (calendarPlaying) return;
            renderCalendar();
            playCalendar();
        });

        initCalendar();
    }

    // ── Countdown ──────────────────────────────────────────────────────
    if (DATA.countdownIso && document.getElementById('countdownBoxes')) {
        const cdDays = document.getElementById('cdDays');
        const cdHours = document.getElementById('cdHours');
        const cdMinutes = document.getElementById('cdMinutes');
        const cdSeconds = document.getElementById('cdSeconds');

        function updateCountdown() {
            const target = new Date(`${DATA.countdownIso}T16:00:00`);
            const diff = Math.max(0, target - new Date());
            const days = Math.floor(diff / 86400000);
            const hours = Math.floor((diff / 3600000) % 24);
            const minutes = Math.floor((diff / 60000) % 60);
            const seconds = Math.floor((diff / 1000) % 60);
            if (cdDays) cdDays.textContent = String(days);
            if (cdHours) cdHours.textContent = String(hours).padStart(2, '0');
            if (cdMinutes) cdMinutes.textContent = String(minutes).padStart(2, '0');
            if (cdSeconds) cdSeconds.textContent = String(seconds).padStart(2, '0');
        }

        updateCountdown();
        setInterval(updateCountdown, 1000);
    }

    // ── Reveal on scroll ───────────────────────────────────────────────
    const detailBlocks = document.querySelectorAll('.detail-block.fade-up');
    if ('IntersectionObserver' in window && !reduceMotion) {
        const io = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
        detailBlocks.forEach(block => io.observe(block));
    } else {
        detailBlocks.forEach(block => block.classList.add('visible'));
    }

    // ── Replay ─────────────────────────────────────────────────────────
    const replayBtn = document.getElementById('replayBtn');
    if (replayBtn) {
        replayBtn.addEventListener('click', function () {
            // Scroll top
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });

            // Reset stage
            resetStageText();
            curtainTap.classList.remove('fade-out');
            scrollHint.classList.remove('visible');
            if (video) {
                video.pause();
                try { video.currentTime = 0; } catch (e) {}
                video.classList.remove('ken-burns');
                video.classList.remove('hidden');
            }
            if (fallbackImg) {
                fallbackImg.style.display = 'none';
            }
            curtainSection.classList.remove('fallback-mode');
            body.classList.add('locked');

            // If reduced motion, keep stage open immediately
            if (reduceMotion) {
                curtainSection.classList.add('reduce-motion-mode');
                body.classList.remove('locked');
            }
        });
    }
})();
</script>
</body>
</html>
