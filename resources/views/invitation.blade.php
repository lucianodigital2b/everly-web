@php
    $jsData = [
        'partnerA' => $partnerA,
        'partnerB' => $partnerB,
        'dateLine' => $dateLine,
        'shortDate' => $shortDate,
        'countdownIso' => $countdownIso,
        'strings' => $strings,
        'storeUrl' => $storeUrl,
        'theme' => $theme,
        'ink' => $ink,
        'accent' => $accent,
        'assets' => $assets,
        'schedule' => $schedule,
        'venue' => $venue,
        'dressCode' => $dressCode,
        'gifts' => $gifts,
        'rsvpUrl' => $rsvpUrl,
    ];

    $monogramInitials = mb_strtoupper(mb_substr($partnerA, 0, 1)) . '&' . mb_strtoupper(mb_substr($partnerB, 0, 1));

    $petals = [
        ['left' => 5, 'duration' => 12, 'delay' => 0, 'width' => 18, 'petal' => 1],
        ['left' => 16, 'duration' => 10, 'delay' => 2, 'width' => 22, 'petal' => 2],
        ['left' => 29, 'duration' => 14, 'delay' => 4, 'width' => 16, 'petal' => 3],
        ['left' => 43, 'duration' => 11, 'delay' => 1, 'width' => 24, 'petal' => 1],
        ['left' => 57, 'duration' => 13, 'delay' => 3, 'width' => 20, 'petal' => 2],
        ['left' => 71, 'duration' => 9, 'delay' => 5, 'width' => 26, 'petal' => 3],
        ['left' => 84, 'duration' => 15, 'delay' => 0, 'width' => 17, 'petal' => 1],
    ];

    $scheduleMiddleIndex = (! empty($schedule)) ? intdiv(count($schedule) - 1, 2) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale === 'pt' ? 'pt-BR' : 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $partnerA }} &amp; {{ $partnerB }}</title>
<meta name="theme-color" content="{{ $accent }}">
<meta name="robots" content="noindex, nofollow">

<meta property="og:type" content="website">
<meta property="og:title" content="{{ $partnerA }} &amp; {{ $partnerB }}">
<meta property="og:description" content="{{ $strings['youreInvited'] }}@if($dateLine) — {{ $dateLine }}@endif">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ url('/invite/'.$assets['hero']) }}">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Lexend:wght@300;400&family=Pinyon+Script&display=swap" rel="stylesheet">

<link rel="preload" as="image" href="{{ asset('invite/'.$assets['envelope']) }}">
<link rel="preload" as="image" href="{{ asset('invite/'.$assets['seal']) }}">
<link rel="preload" as="image" href="{{ asset('invite/'.$assets['hero']) }}">

<style>
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body {
        background: #000;
        font-family: 'Lexend', system-ui, sans-serif;
        -webkit-font-smoothing: antialiased;
        text-rendering: optimizeLegibility;
        overflow-x: hidden;
    }
    body::before {
        content: "";
        position: fixed;
        inset: 0;
        background: url({{ asset('invite/'.$assets['hero']) }}) center top / cover no-repeat;
        filter: blur(24px) brightness(0.35);
        z-index: -1;
    }

    .stage {
        position: relative;
        width: 100%;
        max-width: 480px;
        margin: 0 auto;
        overflow-x: hidden;
        background: transparent;
        color: #2E2429;
        -webkit-tap-highlight-color: transparent;
        --ink: {{ $ink }};
        --accent: {{ $accent }};
        --paper-wash: transparent;
    }
    .theme-burgundy { --paper-wash: rgba(250,245,236,.55); }
    .theme-ivory { --paper-wash: rgba(250,245,236,.55); }

    /* ── Envelope overlay ─────────────────────────────────────────────── */
    .envelope {
        position: fixed;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 100%;
        max-width: 480px;
        height: 100svh;
        z-index: 50;
        perspective: 1400px;
        cursor: pointer;
        outline: none;
        background: transparent;
        --env-image: url({{ asset('invite/'.$assets['envelope']) }});
    }
    .envelope::after {
        content: "";
        position: absolute;
        inset: 0;
        background: rgba(0,0,0,0.0);
        pointer-events: none;
    }
    .envelope-base,
    .envelope .flap {
        position: absolute;
        inset: 0;
        background-image: var(--env-image);
        background-size: cover;
        background-position: center;
        backface-visibility: hidden;
    }
    .envelope-base {
        z-index: 0;
    }
    .liner {
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at 50% 50%, #fff3d6 0%, transparent 70%);
        opacity: 0;
        transform: scale(0);
        z-index: 1;
        pointer-events: none;
    }
    .flash {
        position: absolute;
        inset: 0;
        background: #fff;
        opacity: 0;
        z-index: 2;
        pointer-events: none;
    }
    .fold-lines {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        z-index: 3;
        pointer-events: none;
    }
    .fold-lines line {
        stroke: rgba(0,0,0,.12);
        stroke-width: 1;
    }
    .fold-lines line.highlight {
        stroke: rgba(255,255,255,.35);
        stroke-width: 1;
        transform: translate(1px, 1px);
    }
    .theme-burgundy .fold-lines line {
        stroke: rgba(200,160,90,.35);
    }
    .theme-burgundy .fold-lines line.highlight {
        stroke: rgba(255,255,255,.2);
    }

    .flap-top {
        clip-path: polygon(0 0, 100% 0, 50% 50%);
        z-index: 5;
        background-image: var(--env-image);
    }
    .flap-bottom {
        clip-path: polygon(0 100%, 100% 100%, 50% 50%);
        z-index: 5;
        background-image: var(--env-image);
    }
    .flap-left {
        clip-path: polygon(0 0, 0 100%, 50% 50%);
        z-index: 5;
        background-image: var(--env-image);
    }
    .flap-right {
        clip-path: polygon(100% 0, 100% 100%, 50% 50%);
        z-index: 5;
        background-image: var(--env-image);
    }
    .flap-top { transform-origin: top center; }
    .flap-bottom { transform-origin: bottom center; }
    .flap-left { transform-origin: left center; }
    .flap-right { transform-origin: right center; }
    .flap-top::after,
    .flap-bottom::after,
    .flap-left::after,
    .flap-right::after {
        content: "";
        position: absolute;
        inset: 0;
        pointer-events: none;
    }
    .flap-top::after {
        background: linear-gradient(180deg, rgba(255,255,255,.25), transparent 70%);
    }
    .flap-bottom::after {
        background: linear-gradient(0deg, rgba(0,0,0,.25), transparent 60%);
    }
    .flap-left::after {
        background: linear-gradient(90deg, rgba(0,0,0,.15), transparent 70%);
    }
    .flap-right::after {
        background: linear-gradient(270deg, rgba(0,0,0,.18), transparent 70%);
    }

    .seal {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: min(42vw, 200px);
        aspect-ratio: 1 / 1;
        z-index: 10;
        background-image: url({{ asset('invite/'.$assets['seal']) }});
        background-size: contain;
        background-position: center;
        background-repeat: no-repeat;
        filter: drop-shadow(0 6px 10px rgba(0,0,0,.35));
        animation: sealBreath 2.4s ease-in-out infinite;
    }
    @keyframes sealBreath {
        0%, 100% { transform: translate(-50%, -50%) scale(1); }
        50% { transform: translate(-50%, -50%) scale(1.03); }
    }
    .seal-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-family: 'Pinyon Script', cursive;
        font-size: calc(min(42vw, 200px) * 0.30);
        color: var(--seal-monogram, #4A0C17);
        text-shadow: 0 1px 0 rgba(255,255,255,.30), 0 -1px 0 rgba(0,0,0,.55);
        white-space: nowrap;
    }
    .theme-burgundy .seal-text,
    .theme-ivory .seal-text {
        --seal-monogram: #9A8458;
    }
    .tap-hint {
        position: absolute;
        top: calc(50% + min(21vw, 100px) + 18px);
        left: 50%;
        transform: translateX(-50%);
        margin: 0;
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 15px;
        letter-spacing: .5px;
        color: var(--tap-hint-color, var(--ink));
        text-shadow: 0 0 8px rgba(255,250,240,.6);
        animation: hintPulse 2.4s ease-in-out infinite;
        z-index: 11;
        white-space: nowrap;
    }
    .theme-burgundy .tap-hint { color: #fff; }
    @keyframes hintPulse {
        0%, 100% { opacity: .7; }
        50% { opacity: 1; }
    }

    /* Seal opening */
    .envelope.is-open .seal {
        animation: sealOpen 0.35s ease forwards;
    }
    @keyframes sealOpen {
        0% { transform: translate(-50%, -50%) scale(1); opacity: 1; filter: drop-shadow(0 6px 10px rgba(0,0,0,.35)); }
        50% { transform: translate(-50%, -50%) scale(1.12); opacity: 1; filter: drop-shadow(0 6px 10px rgba(0,0,0,.35)) blur(2px); }
        100% { transform: translate(-50%, -50%) scale(1.12); opacity: 0; filter: blur(8px); }
    }
    .envelope.is-open .liner {
        animation: linerBurst 0.9s ease 0.2s forwards;
    }
    @keyframes linerBurst {
        0% { opacity: 0; transform: scale(0); }
        30% { opacity: 1; transform: scale(1); }
        70% { opacity: 1; transform: scale(2.5); }
        100% { opacity: 0; transform: scale(2.5); }
    }
    .envelope.is-open .flash {
        animation: flashBurst 0.4s ease 0.1s forwards;
    }
    @keyframes flashBurst {
        0% { opacity: 0; }
        40% { opacity: 0.3; }
        100% { opacity: 0; }
    }

    .envelope.is-open .flap-top {
        animation: flapTop 1.1s cubic-bezier(.6,0,.2,1) 0s forwards;
    }
    .envelope.is-open .flap-bottom {
        animation: flapBottom 1.1s cubic-bezier(.6,0,.2,1) 0.22s forwards;
    }
    .envelope.is-open .flap-left {
        animation: flapLeft 1.1s cubic-bezier(.6,0,.2,1) 0.12s forwards;
    }
    .envelope.is-open .flap-right {
        animation: flapRight 1.1s cubic-bezier(.6,0,.2,1) 0.12s forwards;
    }
    @keyframes flapTop {
        0% { transform: rotateX(0); opacity: 1; }
        70% { transform: rotateX(-178deg); opacity: 1; }
        100% { transform: rotateX(-178deg); opacity: 0; }
    }
    @keyframes flapBottom {
        0% { transform: rotateX(0); opacity: 1; }
        70% { transform: rotateX(178deg); opacity: 1; }
        100% { transform: rotateX(178deg); opacity: 0; }
    }
    @keyframes flapLeft {
        0% { transform: rotateY(0); opacity: 1; }
        70% { transform: rotateY(178deg); opacity: 1; }
        100% { transform: rotateY(178deg); opacity: 0; }
    }
    @keyframes flapRight {
        0% { transform: rotateY(0); opacity: 1; }
        70% { transform: rotateY(-178deg); opacity: 1; }
        100% { transform: rotateY(-178deg); opacity: 0; }
    }

    .envelope.is-open {
        animation: envelopeFade 0.6s ease 1.2s forwards;
        pointer-events: none;
    }
    @keyframes envelopeFade {
        to { opacity: 0; visibility: hidden; }
    }

    /* Hero */
    .hero {
        position: relative;
        height: 100svh;
        background: url({{ asset('invite/'.$assets['hero']) }}) center top / cover no-repeat;
        transform: scale(1.08);
        transition: transform 2.4s ease;
    }
    .stage.is-open .hero {
        transform: scale(1);
    }
    .hero-text {
        position: absolute;
        top: 19%;
        left: 0;
        right: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 0 20px;
        color: var(--ink);
        text-shadow: 0 0 18px rgba(255,250,240,.85);
    }
    .wedding-day {
        margin: 0 0 4px;
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 18px;
        letter-spacing: .5px;
    }
    .short-date {
        margin: 0 0 8px;
        font-family: 'Cormorant Garamond', serif;
        font-weight: 500;
        font-size: 20px;
        letter-spacing: .5px;
    }
    .hero-names {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0;
        line-height: 1.1;
    }
    .hero-name {
        font-family: 'Pinyon Script', cursive;
        font-size: clamp(42px, 10vw, 58px);
        color: var(--ink);
    }
    .hero-name.long { font-size: clamp(34px, 8vw, 42px); }
    .hero-amp {
        font-family: 'Pinyon Script', cursive;
        font-size: 48px;
        line-height: .9;
        color: var(--accent);
        margin: -2px 0 2px;
    }
    .scroll-hint {
        position: absolute;
        bottom: calc(6% + env(safe-area-inset-bottom, 0px));
        left: 50%;
        transform: translateX(-50%);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-size: 15px;
        color: var(--ink);
        text-decoration: none;
        background: rgba(255,250,242,.6);
        padding: 6px 16px;
        border-radius: 999px;
    }
    .chevron {
        width: 12px;
        height: 12px;
        border-right: 1px solid var(--ink);
        border-bottom: 1px solid var(--ink);
        transform: rotate(45deg);
        animation: bounce 1.8s infinite;
    }
    @keyframes bounce {
        0%, 20%, 50%, 80%, 100% { transform: translateY(0) rotate(45deg); }
        40% { transform: translateY(6px) rotate(45deg); }
        60% { transform: translateY(3px) rotate(45deg); }
    }

    /* Torn paper edge */
    .torn-edge {
        display: block;
        width: 100%;
        height: 40px;
        margin-top: -24px;
        position: relative;
        z-index: 5;
        filter: drop-shadow(0 4px 6px rgba(0,0,0,.2));
    }

    /* Paper sections */
    .paper {
        position: relative;
        background:
            linear-gradient(var(--paper-wash), var(--paper-wash)),
            url({{ asset('invite/paper_blush.webp') }}) repeat-y;
        background-size: cover, 100% auto;
        background-position: center, top;
        padding-bottom: max(40px, env(safe-area-inset-bottom));
        z-index: 1;
    }
    .section {
        padding: 34px 28px;
        text-align: center;
        max-width: 320px;
        margin: 0 auto;
        opacity: 0;
        transform: translateY(24px);
        transition: opacity .7s ease, transform .7s ease;
    }
    .section.visible {
        opacity: 1;
        transform: translateY(0);
    }
    .section-title {
        font-family: 'Pinyon Script', cursive;
        font-size: 34px;
        line-height: 1.2;
        color: var(--ink);
        margin: 0 0 12px;
        text-wrap: balance;
    }
    .section-text {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 18px;
        line-height: 1.5;
        color: var(--ink);
        margin: 0;
    }
    .ornamental-divider {
        width: 120px;
        margin: 18px auto;
        stroke: var(--accent);
        opacity: .8;
    }

    /* Intro */
    .intro { padding-top: 96px; }
    .intro .corner {
        position: absolute;
        width: 34%;
        opacity: .95;
        pointer-events: none;
    }
    .intro .corner.tl {
        top: 0;
        left: 0;
    }
    .intro .corner.tr {
        top: 0;
        right: 0;
        width: 26%;
        transform: scaleX(-1);
    }
    .intro .header {
        font-family: 'Lexend', sans-serif;
        font-weight: 300;
        font-size: 11px;
        letter-spacing: 2.4px;
        text-transform: uppercase;
        color: var(--ink);
        opacity: .8;
        margin-bottom: 10px;
    }
    .intro .request {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 20px;
        line-height: 1.4;
        color: var(--ink);
    }

    /* Countdown */
    .countdown-boxes {
        display: flex;
        justify-content: center;
        gap: 8px;
        margin-top: 16px;
    }
    .cd-box {
        min-width: 56px;
        padding: 10px 6px 8px;
        border: 1px solid color-mix(in srgb, var(--accent) 45%, transparent);
        border-radius: 6px;
        background: rgba(255,252,246,.7);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 2px;
    }
    .cd-value {
        font-family: 'Cormorant Garamond', serif;
        font-weight: 600;
        font-size: 40px;
        line-height: 1;
        color: var(--ink);
        font-variant-numeric: tabular-nums;
    }
    .cd-separator {
        font-family: 'Cormorant Garamond', serif;
        font-weight: 600;
        font-size: 40px;
        line-height: 1;
        color: var(--accent);
        align-self: center;
    }
    .cd-label {
        font-family: 'Lexend', sans-serif;
        font-weight: 300;
        font-size: 9px;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        color: var(--ink);
        opacity: .75;
    }

    /* Schedule timeline */
    .timeline {
        position: relative;
        margin: 20px auto 0;
        max-width: 280px;
    }
    .timeline::before {
        content: "";
        position: absolute;
        left: 38%;
        top: 0;
        bottom: 0;
        width: 1px;
        background: color-mix(in srgb, var(--accent) 40%, transparent);
    }
    .timeline-row {
        display: flex;
        align-items: center;
        margin-bottom: 26px;
        position: relative;
    }
    .timeline-time {
        width: 35%;
        text-align: right;
        padding-right: 16px;
        font-family: 'Cormorant Garamond', serif;
        font-weight: 500;
        font-size: 20px;
        color: var(--ink);
    }
    .timeline-dot {
        position: absolute;
        left: 38%;
        transform: translateX(-50%);
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--accent);
    }
    .timeline-dot.is-icon {
        width: 28px;
        height: 28px;
        background: transparent;
    }
    .timeline-dot.is-icon img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .timeline-label {
        flex: 1;
        text-align: left;
        padding-left: 16px;
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 17px;
        color: var(--ink);
    }

    /* Location */
    .venue-sketch {
        width: 92%;
        margin: 16px auto 0;
    }
    .maps-button {
        display: inline-block;
        margin-top: 16px;
        padding: 8px 18px;
        border: 1px solid var(--accent);
        border-radius: 999px;
        font-family: 'Lexend', sans-serif;
        font-size: 12px;
        font-weight: 400;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        color: var(--ink);
        text-decoration: none;
    }

    /* Dress / Gifts */
    .dress .corner,
    .gifts .corner {
        position: absolute;
        width: 24%;
        opacity: .9;
        pointer-events: none;
    }
    .dress .corner.br,
    .gifts .corner.br {
        bottom: 0;
        right: 0;
        transform: rotate(180deg);
    }

    /* RSVP */
    .rsvp-seal {
        position: relative;
        width: 120px;
        margin: 16px auto 8px;
        aspect-ratio: 1/1;
        background: url({{ asset('invite/seal_burgundy.webp') }}) center / contain no-repeat;
        animation: rsvpBreath 2.4s ease-in-out infinite, rsvpRing 2.4s ease-in-out infinite;
    }
    @keyframes rsvpBreath {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.04); }
    }
    @keyframes rsvpRing {
        0%, 100% { filter: drop-shadow(0 0 0 rgba(142,47,63,0)); }
        50% { filter: drop-shadow(0 0 10px rgba(142,47,63,.4)); }
    }
    .rsvp-seal-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-family: 'Cormorant Garamond', serif;
        font-weight: 600;
        font-size: 22px;
        letter-spacing: 2px;
        color: #5A1220;
        text-shadow: 0 1px 0 rgba(255,255,255,.35), 0 -1px 1px rgba(0,0,0,.35);
    }
    .rsvp-link {
        display: block;
        text-decoration: none;
    }
    .rsvp-tap {
        font-family: 'Lexend', sans-serif;
        font-size: 12px;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        color: var(--ink);
        opacity: .8;
        margin-top: 4px;
    }
    .rsvp-chevron {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-right: 1px solid var(--ink);
        border-top: 1px solid var(--ink);
        transform: rotate(-45deg);
        margin-right: 6px;
    }

    /* Closing */
    .closing .names-small {
        font-family: 'Cormorant Garamond', serif;
        font-style: italic;
        font-weight: 500;
        font-size: 18px;
        color: var(--ink);
        margin-top: 4px;
    }
    .closing { padding-bottom: 120px; }
    .closing .corner {
        position: absolute;
        width: 28%;
        opacity: .95;
        pointer-events: none;
    }
    .closing .corner.bl {
        bottom: 0;
        left: 0;
        transform: scaleX(-1);
    }
    .replay-btn {
        background: none;
        border: none;
        color: var(--ink);
        font-family: 'Lexend', sans-serif;
        font-weight: 300;
        font-size: 11px;
        letter-spacing: 2.2px;
        text-transform: uppercase;
        cursor: pointer;
        padding: 8px 12px;
        text-decoration: underline;
        text-underline-offset: 4px;
        margin-top: 20px;
    }
    .made-with {
        color: var(--ink);
        opacity: .6;
        font-family: 'Lexend', sans-serif;
        font-weight: 300;
        font-size: 10px;
        letter-spacing: 1.5px;
        text-decoration: none;
        text-transform: uppercase;
        display: block;
        margin-top: 12px;
    }

    /* Petals */
    .petals {
        position: fixed;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 100%;
        max-width: 480px;
        height: 100vh;
        pointer-events: none;
        z-index: 2;
    }
    .petal {
        position: absolute;
        top: -10%;
        opacity: .85;
        animation: petalFall linear infinite;
    }
    @keyframes petalFall {
        0% { transform: translateY(0) rotate(0deg) translateX(0); }
        25% { transform: translateY(30vh) rotate(90deg) translateX(20px); }
        50% { transform: translateY(60vh) rotate(180deg) translateX(-20px); }
        75% { transform: translateY(85vh) rotate(270deg) translateX(15px); }
        100% { transform: translateY(110vh) rotate(360deg) translateX(0); }
    }

    /* Reveal */
    .reveal {
        opacity: 0;
        transform: translateY(24px);
        transition: opacity .7s ease, transform .7s ease;
    }
    .reveal.visible {
        opacity: 1;
        transform: translateY(0);
    }

    /* Reduced motion */
    @media (prefers-reduced-motion: reduce) {
        .envelope .flap,
        .envelope .seal,
        .envelope .liner,
        .envelope .flash {
            animation: none !important;
            transition: none !important;
        }
        .envelope.is-open .flap,
        .envelope.is-open .seal,
        .envelope.is-open .liner,
        .envelope.is-open .flash {
            opacity: 0;
        }
        .envelope.is-open {
            animation: envelopeFade 0.3s ease forwards;
        }
        .hero {
            transform: none !important;
            transition: none !important;
        }
        .petals {
            display: none;
        }
        .section,
        .reveal {
            opacity: 1 !important;
            transform: none !important;
            transition: none !important;
        }
        .scroll-hint .chevron {
            animation: none !important;
        }
        .seal {
            animation: none !important;
        }
    }

    .stage.reduce-motion .petals {
        display: none;
    }
    .stage.reduce-motion .flap,
    .stage.reduce-motion .seal,
    .stage.reduce-motion .liner,
    .stage.reduce-motion .flash {
        animation: none !important;
        transition: none !important;
    }
    .stage.reduce-motion .envelope.is-open .flap,
    .stage.reduce-motion .envelope.is-open .seal,
    .stage.reduce-motion .envelope.is-open .liner,
    .stage.reduce-motion .envelope.is-open .flash {
        opacity: 0;
    }
    .stage.reduce-motion .envelope.is-open {
        animation: envelopeFade 0.3s ease forwards;
    }
    .stage.reduce-motion .hero {
        transform: none !important;
        transition: none !important;
    }
    .stage.reduce-motion .section,
    .stage.reduce-motion .reveal {
        opacity: 1 !important;
        transform: none !important;
        transition: none !important;
    }
</style>
</head>
<body>
<noscript><style>.envelope { display: none !important; } .hero { transform: none !important; } .section, .reveal { opacity: 1 !important; transform: none !important; }</style></noscript>

<main id="stage" class="stage theme-{{ $theme }}" style="--ink: {{ $ink }}; --accent: {{ $accent }};" data-countdown="{{ $countdownIso }}">
    <!-- Envelope overlay -->
    <section id="envelope" class="envelope" role="button" tabindex="0" aria-label="{{ $strings['tapSeal'] }}"
        style="--env-image: url({{ asset('invite/'.$assets['envelope']) }});">
        <div class="envelope-base"></div>
        <div class="liner" aria-hidden="true"></div>
        <div class="flash" aria-hidden="true"></div>
        <svg class="fold-lines" viewBox="0 0 480 800" preserveAspectRatio="none" aria-hidden="true">
            <line x1="0" y1="0" x2="240" y2="400" />
            <line x1="480" y1="0" x2="240" y2="400" />
            <line x1="0" y1="800" x2="240" y2="400" />
            <line x1="480" y1="800" x2="240" y2="400" />
            <line class="highlight" x1="0" y1="0" x2="240" y2="400" />
            <line class="highlight" x1="480" y1="0" x2="240" y2="400" />
            <line class="highlight" x1="0" y1="800" x2="240" y2="400" />
            <line class="highlight" x1="480" y1="800" x2="240" y2="400" />
        </svg>
        <div class="flap flap-top" aria-hidden="true"></div>
        <div class="flap flap-bottom" aria-hidden="true"></div>
        <div class="flap flap-left" aria-hidden="true"></div>
        <div class="flap flap-right" aria-hidden="true"></div>

        <div class="seal" aria-hidden="true">
            <span class="seal-text">{{ $monogramInitials }}</span>
        </div>
        <p class="tap-hint">{{ $strings['tapSeal'] }}</p>
    </section>

    <!-- Hero -->
    <section class="hero" aria-label="{{ $strings['header'] }}">
        <div class="hero-text">
            @if($shortDate)
                <p class="wedding-day">{{ $strings['weddingDay'] }}</p>
                <p class="short-date">{{ $shortDate }}</p>
            @elseif($dateLine)
                <p class="short-date" style="margin-bottom: 8px;">{{ $dateLine }}</p>
            @endif
            <h1 class="hero-names">
                @php
                    $classA = mb_strlen($partnerA) > 9 ? ' hero-name long' : 'hero-name';
                    $classB = mb_strlen($partnerB) > 9 ? ' hero-name long' : 'hero-name';
                @endphp
                <span class="{{ $classA }}">{{ $partnerA }}</span>
                <span class="hero-amp">&amp;</span>
                <span class="{{ $classB }}">{{ $partnerB }}</span>
            </h1>
        </div>
        <a class="scroll-hint" href="#paper" aria-label="{{ $strings['scroll'] }}">
            {{ $strings['scroll'] }}
            <span class="chevron"></span>
        </a>
    </section>

    <!-- Torn paper edge -->
    <svg class="torn-edge" viewBox="0 0 1000 40" preserveAspectRatio="none" aria-hidden="true">
        <path fill="#F9F3E8" d="M0,24 L20,10 L40,20 L60,6 L80,18 L100,12 L120,22 L140,8 L160,20 L180,14 L200,24 L220,10 L240,18 L260,6 L280,16 L300,10 L320,22 L340,14 L360,18 L380,8 L400,20 L420,10 L440,16 L460,6 L480,18 L500,12 L520,22 L540,8 L560,20 L580,14 L600,24 L620,10 L640,20 L660,6 L680,18 L700,12 L720,22 L740,8 L760,20 L780,14 L800,24 L820,10 L840,18 L860,6 L880,16 L900,10 L920,22 L940,14 L960,18 L980,8 L1000,20 L1000,40 L0,40 Z"></path>
    </svg>

    <!-- Paper sections -->
    <div id="paper" class="paper">
        <!-- Intro -->
        <section class="section intro reveal">
            <img src="{{ asset('invite/corner_roses.webp') }}" class="corner tl" alt="" aria-hidden="true">
            <img src="{{ asset('invite/corner_roses.webp') }}" class="corner tr" alt="" aria-hidden="true">
            <p class="header">{{ $strings['header'] }}</p>
            <p class="request">{{ $strings['request'] }}</p>
        </section>

        @if($countdownIso)
        <section class="section countdown reveal" id="countdown-section" aria-label="{{ $strings['countdownTitle'] }}">
            <h2 class="section-title">{{ $strings['countdownTitle'] }}</h2>
            @if($dateLine)
                <p class="section-text" style="font-size: 18px; margin-bottom: 12px;">{{ $dateLine }}</p>
            @endif
            <div class="countdown-boxes" id="countdown">
                <div class="cd-box"><span class="cd-value" id="cd-days">0</span><span class="cd-label">{{ $strings['days'] }}</span></div>
                <span class="cd-separator">:</span>
                <div class="cd-box"><span class="cd-value" id="cd-hours">0</span><span class="cd-label">{{ $strings['hours'] }}</span></div>
                <span class="cd-separator">:</span>
                <div class="cd-box"><span class="cd-value" id="cd-minutes">0</span><span class="cd-label">{{ $strings['minutes'] }}</span></div>
                <span class="cd-separator">:</span>
                <div class="cd-box"><span class="cd-value" id="cd-seconds">0</span><span class="cd-label">{{ $strings['seconds'] }}</span></div>
            </div>
            <div class="ornamental-divider" aria-hidden="true">
                <svg width="120" height="10" viewBox="0 0 120 10" fill="none">
                    <path d="M0,5 Q15,0 30,5 Q45,10 60,5 Q75,0 90,5 Q105,10 120,5" stroke="currentColor" stroke-width="1"/>
                    <circle cx="60" cy="5" r="2" fill="currentColor"/>
                </svg>
            </div>
        </section>
        @endif

        @if(! empty($schedule))
        <section class="section schedule reveal" aria-label="{{ $strings['schedule'] }}">
            <h2 class="section-title">{{ $strings['schedule'] }}</h2>
            <div class="timeline">
                @foreach($schedule as $index => $item)
                    <div class="timeline-row">
                        <div class="timeline-time">{{ $item['time'] }}</div>
                        <div class="timeline-dot {{ $index === $scheduleMiddleIndex ? 'is-icon' : '' }}">
                            @if($index === $scheduleMiddleIndex)
                                <img src="{{ asset('invite/rose_icon.webp') }}" alt="" aria-hidden="true">
                            @endif
                        </div>
                        <div class="timeline-label">{{ $item['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </section>
        @endif

        @if($venue)
        <section class="section location reveal" aria-label="{{ $strings['location'] }}">
            <h2 class="section-title">{{ $strings['location'] }}</h2>
            @if(! empty($venue['name']))
                <p class="section-text" style="font-weight: 600; font-size: 20px;">{{ $venue['name'] }}</p>
            @endif
            @if(! empty($venue['address']))
                <p class="section-text" style="font-style: normal; font-family: 'Lexend'; font-size: 12px; letter-spacing: .5px;">{{ $venue['address'] }}</p>
            @endif
            <img src="{{ asset('invite/venue_sketch.webp') }}" class="venue-sketch" alt="" aria-hidden="true">
            @if(! empty($venue['maps_url']))
                <a class="maps-button" href="{{ $venue['maps_url'] }}" target="_blank" rel="noopener">{{ $strings['openMap'] }}</a>
            @endif
        </section>
        @endif

        @if($dressCode)
        <section class="section dress reveal" aria-label="{{ $strings['dressCode'] }}">
            <img src="{{ asset('invite/corner_roses.webp') }}" class="corner br" alt="" aria-hidden="true">
            <h2 class="section-title">{{ $strings['dressCode'] }}</h2>
            <p class="section-text">{{ $dressCode }}</p>
        </section>
        @endif

        @if($gifts)
        <section class="section gifts reveal" aria-label="{{ $strings['gifts'] }}">
            <img src="{{ asset('invite/corner_roses.webp') }}" class="corner br" alt="" aria-hidden="true">
            <h2 class="section-title">{{ $strings['gifts'] }}</h2>
            <p class="section-text">{{ $gifts }}</p>
        </section>
        @endif

        @if($rsvpUrl)
        <section class="section rsvp reveal" aria-label="{{ $strings['rsvpTitle'] }}">
            <h2 class="section-title">{{ $strings['rsvpTitle'] }}</h2>
            <p class="section-text">{{ $strings['rsvpText'] }}</p>
            <a class="rsvp-link" href="{{ $rsvpUrl }}" target="_blank" rel="noopener">
                <div class="rsvp-seal">
                    <span class="rsvp-seal-text">RSVP</span>
                </div>
                <span class="rsvp-tap"><span class="rsvp-chevron"></span>{{ $strings['rsvpTap'] }}</span>
            </a>
        </section>
        @endif

        <!-- Closing -->
        <section class="section closing reveal">
            <img src="{{ asset('invite/corner_roses.webp') }}" class="corner bl" alt="" aria-hidden="true">
            <h2 class="section-title">{{ $strings['seeYou'] }}</h2>
            <p class="names-small">{{ $partnerA }} &amp; {{ $partnerB }}</p>
            <button id="replay" type="button" class="replay-btn">{{ $strings['replay'] }}</button>
            <a class="made-with" href="{{ $storeUrl }}" target="_blank" rel="noopener">{{ $strings['madeWith'] }}</a>
        </section>
    </div>

    <!-- Petals -->
    <div class="petals" aria-hidden="true">
        @foreach($petals as $petal)
            <img src="{{ asset('invite/petal_'.$petal['petal'].'.webp') }}" class="petal"
                style="left: {{ $petal['left'] }}%; width: {{ $petal['width'] }}px;
                       animation-duration: {{ $petal['duration'] }}s;
                       animation-delay: {{ $petal['delay'] }}s;"
                alt="">
        @endforeach
    </div>
</main>

<script>
    const data = {!! \Illuminate\Support\Js::from($jsData) !!};
</script>
<script>
(function () {
    'use strict';

    const stage = document.getElementById('stage');
    const envelope = document.getElementById('envelope');
    const replayBtn = document.getElementById('replay');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduceMotion) {
        stage.classList.add('reduce-motion');
    }

    // Countdown
    const countdownContainer = document.getElementById('countdown');
    const cdDays = document.getElementById('cd-days');
    const cdHours = document.getElementById('cd-hours');
    const cdMinutes = document.getElementById('cd-minutes');
    const cdSeconds = document.getElementById('cd-seconds');

    if (countdownContainer && data.countdownIso) {
        function updateCountdown() {
            const target = new Date(`${data.countdownIso}T16:00:00`);
            const diff = Math.max(0, target - new Date());
            const days = Math.floor(diff / 86400000);
            const hours = Math.floor((diff / 3600000) % 24);
            const minutes = Math.floor((diff / 60000) % 60);
            const seconds = Math.floor((diff / 1000) % 60);
            cdDays.textContent = String(days);
            cdHours.textContent = String(hours);
            cdMinutes.textContent = String(minutes);
            cdSeconds.textContent = String(seconds);
        }
        updateCountdown();
        setInterval(updateCountdown, 1000);
    }

    // Envelope opening
    function openEnvelope() {
        if (envelope.classList.contains('is-open') || reduceMotion && !envelope.classList.contains('is-open')) return;

        envelope.classList.add('is-open');
        stage.classList.add('is-open');

        if (navigator.vibrate) {
            try { navigator.vibrate(12); } catch (e) {}
        }

        if (reduceMotion) {
            // For reduced motion, fade envelope immediately
            envelope.style.transition = 'opacity .3s ease';
            envelope.style.opacity = '0';
            window.setTimeout(() => {
                envelope.style.display = 'none';
            }, 300);
        } else {
            // Hide after all animations
            window.setTimeout(() => {
                envelope.style.display = 'none';
            }, 1900);
        }
    }

    envelope.addEventListener('click', openEnvelope);
    envelope.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            openEnvelope();
        }
    });

    // Replay
    replayBtn.addEventListener('click', () => {
        envelope.classList.remove('is-open');
        stage.classList.remove('is-open');
        envelope.style.display = '';
        envelope.style.opacity = '';
        envelope.style.transition = '';
        window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        if (navigator.vibrate) {
            try { navigator.vibrate(10); } catch (e) {}
        }
    });

    // IntersectionObserver for section reveal
    if ('IntersectionObserver' in window && !reduceMotion) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

        document.querySelectorAll('.section.reveal').forEach(section => {
            observer.observe(section);
        });
    } else {
        document.querySelectorAll('.section.reveal').forEach(section => {
            section.classList.add('visible');
        });
    }
})();
</script>
</body>
</html>
