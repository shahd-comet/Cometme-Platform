<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comet-ME</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root { --night:#10304a; --sun:#f2b21b; --water:#1f7a8c; --stone:#f3f5f4; --ink:#1c2630; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; scroll-padding-top: 80px; }
        body { font-family: 'IBM Plex Sans Arabic', Arial, sans-serif; color: var(--ink); line-height: 1.6; }
        a { color: inherit; text-decoration: none; }
        a:focus-visible, button:focus-visible { outline: 3px solid var(--sun); outline-offset: 2px; }
        .wrap { width: min(1140px, 100% - 32px); margin-inline: auto; }

        header { position: sticky; top: 0; z-index: 10; background: #fff; border-bottom: 1px solid #dde3e6; }
        nav { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding-block: 12px; }
        nav img { height: 44px; }
        .links { display: flex; align-items: center; gap: 20px; font-weight: 500; }
        .btn { display: inline-block; background: var(--sun); color: var(--night); padding: 8px 18px; border-radius: 6px; font-weight: 700; }

        .hero { position: relative; background: var(--night); color: #fff; }
        .slides { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; }
        .slides img { flex: 0 0 100%; width: 100%; height: clamp(380px, 75vh, 640px); object-fit: cover; scroll-snap-align: start; }
        .caption { position: absolute; inset: auto 0 0; padding-block: 80px 32px; background: linear-gradient(transparent, rgba(16,48,74,.95)); pointer-events: none; }
        .caption h1 { font-size: clamp(1.8rem, 4.5vw, 3.2rem); line-height: 1.2; max-width: 18ch; margin-bottom: 16px; }
        .caption a { pointer-events: auto; }
        .arrows { position: absolute; top: 16px; right: 16px; display: flex; gap: 8px; }
        .arrows button { width: 44px; height: 44px; border: 0; border-radius: 50%; background: #fff; color: var(--night); font-size: 24px; cursor: pointer; }

        section { padding-block: 64px; }
        h2 { font-size: 2rem; color: var(--night); margin-bottom: 24px; }
        .services { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0 32px; }
        .service { border-top: 4px solid var(--sun); padding-block: 16px 32px; }
        .service h3 { color: var(--water); font-size: 1.3rem; }

        .team { background: var(--stone); }
        .role { margin: 32px 0 16px; font-size: 1.1rem; color: var(--water); }
        .people { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 24px 16px; }
        .avatar { position: relative; aspect-ratio: 1; border-radius: 8px; overflow: hidden; background: var(--night); color: #fff; display: grid; place-items: center; font-size: 2rem; }
        .avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .people p { margin-top: 8px; font-weight: 500; }

        footer { background: var(--night); color: #fff; padding-block: 24px; }

        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    </style>
</head>
<body>

<header>
    <nav class="wrap">
        <a href="{{ url('/') }}"><img src="{{ asset('logo.jpg') }}" alt="Comet-ME"></a>
        <div class="links">
            <a href="#services">Services</a>
            <a href="#team">Team</a>
            @auth('user')
                <a href="{{ url('/home') }}" class="btn">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn">Log in</a>
            @endauth
        </div>
    </nav>
</header>

<main>
    <div class="hero">
        <div class="slides" id="slides">
            @forelse($images as $photo)
                <img src="{{ asset('images/'.$photo->image) }}" alt="" @if(!$loop->first) loading="lazy" @endif>
            @empty
                <img src="{{ asset('images/home.jpg') }}" alt="">
            @endforelse
        </div>
        <div class="caption">
            <div class="wrap">
                <h1>Energy, water and connection for off-grid communities</h1>
                <a href="#services" class="btn">See our services</a>
            </div>
        </div>
        @if($images->count() > 1)
            <div class="arrows">
                <button type="button" data-step="-1" aria-label="Previous photo">&#8249;</button>
                <button type="button" data-step="1" aria-label="Next photo">&#8250;</button>
            </div>
        @endif
    </div>

    <section id="services">
        <div class="wrap">
            <h2>Our services</h2>
            <div class="services">
                @foreach($settings as $service)
                    <article class="service">
                        <h3 dir="auto">{{ $service->name }}</h3>
                        <p dir="auto">{{ $service->english_name }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="team" class="team">
        <div class="wrap">
            <h2>Our team</h2>
            @foreach($teamGroups as $title => $members)
                <h3 class="role">{{ $title }}</h3>
                <div class="people">
                    @foreach($members as $member)
                        <div>
                            <div class="avatar">
                                <span aria-hidden="true">{{ mb_substr($member->name, 0, 1) }}</span>
                                @if($member->image)
                                    <img src="{{ url('users/profile/'.$member->image) }}" alt="{{ $member->name }}" loading="lazy" onerror="this.remove()">
                                @endif
                            </div>
                            <p dir="auto">{{ $member->name }}</p>
                            <small>{{ optional($member->Role)->name }}</small>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>
</main>

<footer>
    <div class="wrap">&copy; {{ date('Y') }} Comet-ME</div>
</footer>

<script>
    const slides = document.getElementById('slides');
    document.querySelectorAll('[data-step]').forEach(button => {
        button.addEventListener('click', () => {
            const count = slides.children.length;
            const current = Math.round(slides.scrollLeft / slides.clientWidth);
            const next = (current + Number(button.dataset.step) + count) % count;
            slides.scrollTo({ left: next * slides.clientWidth });
        });
    });
</script>
</body>
</html>