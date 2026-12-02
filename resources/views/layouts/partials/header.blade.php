@php
    // Menu główne. Aktywna pozycja wyliczana z adresu (w makiecie była na sztywno przy "Inwestycjach").
    $menu = [
        ['nazwa' => 'Inwestycje', 'link' => route('inwestycje.index'), 'wzorzec' => 'inwestycje*', 'daszek' => true],
        // osobna pozycja zamiast „Wybierz nieruchomość” w podmenu inwestycji (uwaga klienta 09.11, ponowiona 29.11)
        ['nazwa' => 'Dostępne oferty', 'link' => route('wyszukiwarka'), 'wzorzec' => 'dostepne-oferty*'],
        ['nazwa' => 'Finansowanie', 'link' => route('menu.show', ['uri' => 'finansowanie']), 'wzorzec' => 'finansowanie*'],
        ['nazwa' => 'Wykończenie pod klucz', 'link' => route('menu.show', ['uri' => 'wykonczenie-pod-klucz']), 'wzorzec' => 'wykonczenie-pod-klucz*'],
        ['nazwa' => 'Poznaj nas', 'link' => route('menu.show', ['uri' => 'poznaj-nas']), 'wzorzec' => 'poznaj-nas*'],
        ['nazwa' => 'Kontakt', 'link' => route('contact'), 'wzorzec' => 'kontakt*'],
    ];
    $telefon = '+48 576 786 666';

    // Podmenu „Inwestycje” (buduje je glowny.js): „Wszystkie inwestycje” + inwestycje z panelu (uwaga klienta 09.11)
    $inwestycjeMenu = collect([['Wszystkie inwestycje', route('inwestycje.index')]])
        ->concat(\App\Models\Investment::frontu()->map(fn ($i) => [$i->name, $i->linkMenu()]));
    // Adresy dla menu mobilnego (glowny.js dokłada „Strona główna” i „Aktualności”)
    $adresyMenu = ['glowna' => route('index'), 'aktualnosci' => route('aktualnosci.index'), 'poznajNas' => route('menu.show', ['uri' => 'poznaj-nas'])];
@endphp
<script>
    window.inwestycjeMenu = @json($inwestycjeMenu);
    window.adresyMenu = @json($adresyMenu);
</script>
<a href="#tresc" class="tylko-czytnik">Przejdź do treści</a>

<!-- ============ NAGLOWEK ============ -->
<header class="naglowek">
	<div class="kontener-naglowka">

		<a href="{{ route('index') }}" class="logo" aria-label="Dynamic Development - strona główna">
			<picture>
				<source srcset="{{ asset('img/logo.webp') }}" type="image/webp">
				<img src="{{ asset('img/logo.png') }}" width="275" height="93" alt="Dynamic Development">
			</picture>
		</a>

		<nav class="menu-glowne" aria-label="Menu główne">
			<ul>
				@foreach($menu as $pozycja)
					<li @class(['aktywna' => request()->is($pozycja['wzorzec'])])>
						<a href="{{ $pozycja['link'] }}">
							{{ $pozycja['nazwa'] }}
							@if(!empty($pozycja['daszek']))<x-ikona.daszek />@endif
						</a>
					</li>
				@endforeach
			</ul>
		</nav>

		<a href="tel:{{ str_replace(' ', '', $telefon) }}" class="telefon-naglowek d-none d-md-inline-flex">
			<x-ikona.telefon />
			{{ $telefon }}
		</a>

		<button class="hamburger" type="button" data-bs-toggle="offcanvas" data-bs-target="#menuMobilne" aria-label="Otwórz menu">
			<span></span><span></span><span></span>
		</button>

	</div>
</header>

<!-- menu na telefony - offcanvas Bootstrapa, w Figmie tego nie ma -->
<div class="offcanvas offcanvas-end menu-mobilne" tabindex="-1" id="menuMobilne">
	<div class="offcanvas-header">
		<span class="fw-bold">Menu</span>
		<button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Zamknij"></button>
	</div>
	<div class="offcanvas-body">
		<ul>
			@foreach($menu as $pozycja)
				<li><a href="{{ $pozycja['link'] }}">{{ $pozycja['nazwa'] }}</a></li>
			@endforeach
		</ul>
		<a href="tel:{{ str_replace(' ', '', $telefon) }}" class="telefon-mobilny">
			<x-ikona.telefon />
			{{ $telefon }}
		</a>
	</div>
</div>
