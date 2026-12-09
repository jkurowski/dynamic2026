@extends('layouts.page')

@section('body_class', 'strona-poznaj-nas')
@section('meta_title', $page->title)
@isset($page->meta_title) @section('seo_title', $page->meta_title) @endisset
@isset($page->meta_description) @section('seo_description', $page->meta_description) @endisset

@section('content')
	<!-- ============ NAGŁÓWEK PODSTRONY ============ -->
	<x-hero-podstrony class="hero-poznaj" :sciezka="['Poznaj nas' => null]" zdjecie="poznaj-hero" alt="Wizualizacja inwestycji Dynamic Development">
		<x-etykieta>O FIRMIE</x-etykieta>
		<h1 class="tytul-sekcji jasny rozjasnia-sie">Poznaj bliżej<br><span class="akcent">Dynamic Development</span></h1>

		<div class="wstep pojawia-sie">
			<p>Dynamic Development to firma rodzinna z kapitałem w 100% pochodzącym z Polski. Od ponad 20 lat tworzymy komfortowe domy, mieszkania i przestrzenie do życia, które odpowiadają na potrzeby mieszkańców</p>
		</div>

		<div class="para-przyciskow pojawia-sie opoznienie-1">
			<a href="{{ route('inwestycje.index') }}" class="przycisk-pigulka pelny">
				POZNAJ INWESTYCJE
			</a>
			<x-przycisk-pigulka href="#kontakt" class="na-tle">SKONTAKTUJ SIĘ Z NAMI</x-przycisk-pigulka>
		</div>
	</x-hero-podstrony>

	<!-- ============ LICZBY ============ -->
	<section class="liczby-firmy" aria-label="Dynamic Development w liczbach">
		<ul class="korzysci-lista">
			<li class="kafel-liczby pojawia-sie ">
				<img src="{{ asset('img/poznaj-ikona-lata.svg') }}" width="75" height="75" alt="">
				<span class="duza-liczba">20+</span>
				<h2>lat doświadczenia<br>w branży</h2>
				<span class="kreska" aria-hidden="true"></span>
			</li>
			<li class="kafel-liczby pojawia-sie opoznienie-1">
				<img src="{{ asset('img/poznaj-ikona-lokale.svg') }}" width="75" height="75" alt="">
				<span class="duza-liczba">1000+</span>
				<h2>lokali mieszkalnych<br>i użytkowych</h2>
				<span class="kreska" aria-hidden="true"></span>
			</li>
			<li class="kafel-liczby pojawia-sie opoznienie-2">
				<img src="{{ asset('img/poznaj-ikona-kapital.svg') }}" width="75" height="75" alt="">
				<span class="duza-liczba">100%</span>
				<h2>kapitał pochodzący<br>z Polski</h2>
				<span class="kreska" aria-hidden="true"></span>
			</li>
			<li class="kafel-liczby pojawia-sie opoznienie-3">
				<img src="{{ asset('img/poznaj-ikona-metry.svg') }}" width="75" height="75" alt="">
				<span class="duza-liczba">40</span>
				<h2>tys. metrów<br>kwadratowych</h2>
				<span class="kreska" aria-hidden="true"></span>
			</li>
		</ul>
	</section>

	<!-- ============ NASZA MISJA ============ -->
	<x-sekcje.zdjecie-tekst class="partner-misja" zdjecie="poznaj-misja" alt="Osiedle zrealizowane przez Dynamic Development">
		<x-etykieta>NASZA MISJA</x-etykieta>
		<h2 class="tytul-sekcji rozjasnia-sie">Realizujemy marzenia<br><span class="akcent">o własnym miejscu</span></h2>
		<p>Naszą misją jest wspieranie Klientów w realizacji marzeń i każdego dnia staramy się ten cel realizować w 100%. Podczas pracy kierujemy się fundamentalnymi zasadami: zaufanie, zrozumienie, precyzja działania oraz unikalność. To właśnie one znacznie wyróżniają nas na tle konkurencji.</p>
		<p>Korzystamy z wyjątkowych rozwiązań oraz wysokiej jakości materiałów. Nasze domy, mieszkania, a także kameralne osiedla i apartamentowce spełniają potrzeby nawet najbardziej wymagających. Pomożemy zrealizować Twoje marzenia o własnym, nieprzeciętnym miejscu do życia, w którym będziesz czuł się wyjątkowo.</p>
	</x-sekcje.zdjecie-tekst>

	<!-- ============ CYTAT ============ -->
	<section class="cytat">
		<blockquote class="pojawia-sie">
			<span class="cudzyslow" aria-hidden="true"><img src="{{ asset('img/cudzyslow.svg') }}" width="193" height="129" alt=""></span>
			<p>Naszą misją jest wspierać klientów w realizacji marzeń o własnym miejscu do życia. Każdą inwestycję realizujemy tak, jak <span class="akcent">chcielibyśmy mieszkać sami<br>- z dbałością o detale, jakość i komfort na lata</span></p>
		</blockquote>
	</section>

	<!-- ============ NAGRODY ============ -->
	<section class="nagrody">

		<div class="nagrody-zdjecie pojawia-sie z-prawej">
			<picture>
				<source type="image/webp" srcset="{{ asset('img/poznaj-nagrody.webp') }}">
				<img src="{{ asset('img/poznaj-nagrody.jpg') }}" width="1100" height="619" alt="Realizacja nagrodzona tytułem Dewelopera Roku" loading="lazy">
			</picture>
		</div>
		<span class="ramka-nagrod" aria-hidden="true"></span>

		<div class="tresc">
			<div class="kolumna pojawia-sie">
				<x-etykieta>NAGRODY</x-etykieta>
				<h2 class="tytul-sekcji jasny rozjasnia-sie">Jakość potwierdzona<br><span class="akcent">wyróżnieniem</span></h2>
				<p>Wysoka jakość naszych realizacji została potwierdzona tytułem <strong>Dewelopera Roku 2015</strong>, przyznanym podczas Piaseczyńskich Targów Nieruchomości.</p>
				<p>To dla nas potwierdzenie, że konsekwentne stawianie na jakość, funkcjonalność i odpowiedzialne podejście do realizacji inwestycji ma realne znaczenie dla Klientów.</p>
			</div>
		</div>

	</section>

	<!-- ============ O NAS ============ -->
	<x-sekcje.zdjecie-tekst class="partner-o-nas" zdjecie="poznaj-onas" alt="Zespół Dynamic Development">
		<x-etykieta>O NAS</x-etykieta>
		<h2 class="tytul-sekcji rozjasnia-sie">Firma rodzinna<br><span class="akcent">z doświadczeniem</span></h2>
		<p>Jesteśmy firmą z <strong>bogatymi tradycjami rodzinnymi</strong>, co w połączeniu z naszym doświadczeniem pozwoliło nam jeszcze lepiej zrozumieć potrzeby współczesnych Klientów. Wiemy dobrze, że nieruchomości mają być nie tylko użyteczne i funkcjonalne, ale także i nowoczesne.</p>
		<p>Od początku naszej działalności wybudowaliśmy blisko <strong>1000 lokali mieszkalnych i użytkowych</strong>, których łączna powierzchnia wynosi ponad <strong>40 tysięcy metrów kwadratowych</strong>. Oferowane przez nas mieszkania i domy to nieruchomości z różnych segmentów cenowych, które łączy jedno – możliwie najwyższa jakość, a także niebanalny design.</p>
		{{-- Uwaga klienta 30.10: krótka informacja o generalnym wykonawcy z odnośnikiem --}}
		<p>Generalnym wykonawcą naszych inwestycji jest <a class="link-wykonawcy" href="https://dynamicinvestment.pl/" target="_blank" rel="noopener">Dynamic Investment</a>.</p>
	</x-sekcje.zdjecie-tekst>

	<!-- ============ HISTORIA FIRMY ============ -->
	<section class="historia">
		<div class="gora pojawia-sie">
			<div>
				<x-etykieta>HISTORIA FIRMY</x-etykieta>
				<h2 class="tytul-sekcji jasny rozjasnia-sie">Budujemy zaufanie<br><span class="akcent">od pokoleń</span></h2>
			</div>
			<div class="opis pojawia-sie">
				<p>Pod obecną nazwą działamy od 2006 roku. Od tego czasu oddaliśmy blisko 1000 lokali o łącznej powierzchni ponad 40 tys. m² i należymy do Polskiego Związku Firm Deweloperskich</p>
				<picture>
					<source type="image/webp" srcset="{{ asset('img/poznaj-pzfd.webp') }}">
					<img class="logo-zwiazku" src="{{ asset('img/poznaj-pzfd.png') }}" width="312" height="111" alt="Polski Związek Firm Deweloperskich" loading="lazy">
				</picture>
			</div>
		</div>
	</section>

	{{-- Uwaga klienta 03.12: historia oparta na realizacjach - od zrealizowanych, przez sprzedaż, po inwestycje
	     w przygotowaniu (fakty z dynamicdevelopment.pl: /o-nas, /inwestycje-zakonczone). Szerokie i wąskie kafle
	     na zmianę, jak w makiecie. Link tylko tam, gdzie inwestycja ma stronę. Pierwszy kafel wystaje za lewą
	     krawędź ekranu (makieta), dlatego na początku tablicy ostatni etap - chronologia zaczyna się od drugiego. --}}
	@php
		$realizacje = [
			['plik' => 'falenty', 'status' => 'W PRZYGOTOWANIU', 'nazwa' => 'Falenty i Mysiadło', 'miejsce' => 'gm. Raszyn i gm. Lesznowola', 'slug' => null, 'link' => route('inwestycje.index') . '#w-przygotowaniu'],
			['plik' => 'zielona-polana', 'status' => 'ZREALIZOWANE · ETAPY 1-18', 'nazwa' => 'Zespół willowy Zielona Polana', 'miejsce' => 'Nowa Wola, gm. Lesznowola', 'slug' => 'zespol-willowy-zielona-polana'],
			['plik' => 'lake-village', 'status' => 'ZREALIZOWANE · ETAPY 1-7', 'nazwa' => 'Segmenty Lake Village', 'miejsce' => 'Nowa Wola, gm. Lesznowola', 'slug' => 'segmenty-lake-village'],
			['plik' => 'hygge-mokotow', 'status' => 'ZREALIZOWANE', 'nazwa' => 'Dom Hygge Mokotów', 'miejsce' => 'Warszawa, ul. Bobrowiecka 1B', 'slug' => null],
			['plik' => 'hygge-twin', 'status' => 'W SPRZEDAŻY', 'nazwa' => 'Dom Hygge Twin', 'miejsce' => 'Warszawa, ul. Bobrowiecka 4B', 'slug' => 'dom-hygge-twin'],
			['plik' => 'konstancin', 'status' => 'W SPRZEDAŻY · ETAP I', 'nazwa' => 'Konstancin Riverside House', 'miejsce' => 'Chylice, Konstancin-Jeziorna', 'slug' => 'konstancin-riverside-house'],
		];
	@endphp
	<div class="kadr-historii">
		<div class="tasma-historii pojawia-sie">
			@foreach($realizacje as $r)
				@php
					$link = $r['link'] ?? ($r['slug'] ? \App\Models\Investment::frontu()->firstWhere('slug', $r['slug'])?->link() : null);
					$szerokie = $loop->index % 2 === 0;
				@endphp
				<figure class="karta-historii {{ $szerokie ? 'szerokie' : '' }}">
					<picture>
						<source type="image/webp" srcset="{{ asset('img/poznaj-realizacja-' . $r['plik'] . '.webp') }}">
						<img src="{{ asset('img/poznaj-realizacja-' . $r['plik'] . '.jpg') }}" width="{{ $szerokie ? 546 : 405 }}" height="500" alt="{{ $r['nazwa'] }} - {{ $r['miejsce'] }}" loading="lazy">
					</picture>
					<figcaption>
						<span class="status-historii">{{ $r['status'] }}</span>
						@if($link)
							<a class="nazwa-historii" href="{{ $link }}" @if(\Illuminate\Support\Str::startsWith($link, ['http://', 'https://']) && !\Illuminate\Support\Str::startsWith($link, url('/'))) target="_blank" rel="noopener" @endif>{{ $r['nazwa'] }}</a>
						@else
							<span class="nazwa-historii">{{ $r['nazwa'] }}</span>
						@endif
						<span class="miejsce-historii">{{ $r['miejsce'] }}</span>
					</figcaption>
				</figure>
			@endforeach
		</div>
		<div class="nawigacja-historii pojawia-sie opoznienie-2" aria-label="Realizacje Dynamic Development">
			<button type="button" class="historia-poprzednia" aria-label="Poprzednia realizacja">
				<img src="{{ asset('img/strzalka-poprzednia-duza.svg') }}" width="40" height="40" alt="">
			</button>
			<button type="button" class="historia-nastepna" aria-label="Następna realizacja">
				<img src="{{ asset('img/strzalka-nastepna-duza.svg') }}" width="39" height="40" alt="">
			</button>
		</div>
	</div>

	<x-sekcje.kontakt :strona="$page->title" />
@endsection

@push('scripts')
	<script src="{{ zasob('js/karuzele.js') }}"></script>
	<script src="{{ zasob('js/formularz.js') }}"></script>
@endpush
