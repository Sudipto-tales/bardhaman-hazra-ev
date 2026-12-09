<header class="nav" id="nav">
  <div class="nav__in">
    <a class="pill pill--brand brand" href="{{ route('site.index') }}" style="--n:0" aria-label="Hazra Electrical Bike — home"><span class="brand__mark"><img src="{{ asset('assets/hazraev.png') }}" alt=""></span><span class="brand__name">Hazra</span></a>
    <nav class="pill pill--links links" id="links" aria-label="Main" style="--n:1">
      <span class="links__blob" id="linksBlob" aria-hidden="true"></span>
      <a @if ($page === 'index')hidden aria-hidden="true" @endif href="{{ route('site.index') }}" style="--i:0">Home</a>
      <a @if ($page === 'models')hidden aria-hidden="true" @endif href="{{ route('site.models') }}" style="--i:1">Scooters</a>
      <a @if ($page === 'our-story')hidden aria-hidden="true" @endif href="{{ route('site.our-story') }}" style="--i:2">About</a>
      <a @if ($page === 'test-ride')hidden aria-hidden="true" @endif href="{{ route('site.test-ride') }}" style="--i:3">Test Ride</a>
      <a @if ($page === 'showroom')hidden aria-hidden="true" @endif href="{{ route('site.showroom') }}" style="--i:4">Showrooms</a>
      <div class="ndd" style="--i:5">
        <button class="ndd__btn" type="button" aria-expanded="false" aria-controls="ddService">Service <i data-lucide="chevron-down"></i></button>
        <div class="ndd__menu" id="ddService"><div>
          <a @if ($page === 'service-support')hidden aria-hidden="true" @endif href="{{ route('site.service-support') }}"><i data-lucide="wrench"></i><span>Service &amp; Support<small>Book a service, find a centre</small></span></a>
          <a @if ($page === 'warranty-registration')hidden aria-hidden="true" @endif href="{{ route('site.warranty-registration') }}"><i data-lucide="badge-check"></i><span>Warranty Registration<small>Activate your free cover</small></span></a>
          <a @if ($page === 'extended-warranty')hidden aria-hidden="true" @endif href="{{ route('site.extended-warranty') }}"><i data-lucide="shield-plus"></i><span>Extended Warranty<small>Paid extra years of cover</small></span></a>
          <a @if ($page === 'warranty-policy')hidden aria-hidden="true" @endif href="{{ route('site.warranty-policy') }}"><i data-lucide="file-text"></i><span>Warranty Policy<small>Terms, claims &amp; warranty check</small></span></a>
        </div></div>
      </div>
      <div class="ndd" style="--i:6">
        <button class="ndd__btn" type="button" aria-expanded="false" aria-controls="ddCompany">Company <i data-lucide="chevron-down"></i></button>
        <div class="ndd__menu" id="ddCompany"><div>
          <a @if ($page === 'news')hidden aria-hidden="true" @endif href="{{ route('site.news') }}"><i data-lucide="newspaper"></i><span>News<small>Launches, network &amp; announcements</small></span></a>
          <a @if ($page === 'blog')hidden aria-hidden="true" @endif href="{{ route('site.blog') }}"><i data-lucide="book-open"></i><span>Blog<small>Guides for EV owners</small></span></a>
          <a @if ($page === 'contest')hidden aria-hidden="true" @endif href="{{ route('site.contest') }}"><i data-lucide="trophy"></i><span>Contests<small>Ride, create &amp; win</small></span></a>
          <a @if ($page === 'career')hidden aria-hidden="true" @endif href="{{ route('site.career') }}"><i data-lucide="briefcase"></i><span>Careers<small>Build the EV future with us</small></span></a>
          <a @if ($page === 'app-download-page')hidden aria-hidden="true" @endif href="{{ route('site.app-download-page') }}"><i data-lucide="smartphone"></i><span>Staff App<small>For Hazra field employees</small></span></a>
        </div></div>
      </div>
      <a @if ($page === 'contact')hidden aria-hidden="true" @endif href="{{ route('site.contact') }}" style="--i:7">Contact</a>
      <a @if ($page === 'become-a-dealer')hidden aria-hidden="true" @endif class="links__more" href="{{ route('site.become-a-dealer') }}" style="--i:8"><i data-lucide="store"></i>Dealership</a>
      <a @if ($page === 'test-ride')hidden aria-hidden="true" @endif class="links__more links__more--ride" href="{{ route('site.test-ride') }}" style="--i:9">Book a test ride <i data-lucide="arrow-right"></i></a>
    </nav>
    <div class="pill pill--end nav__end" style="--n:2">
      <button class="tgl" id="theme" type="button" role="switch" aria-checked="false" aria-label="Dark mode">
        <span class="tgl__ico tgl__ico--sun" aria-hidden="true"><i data-lucide="sun"></i></span>
        <span class="tgl__ico tgl__ico--moon" aria-hidden="true"><i data-lucide="moon"></i></span>
        <span class="tgl__knob" aria-hidden="true"><i data-lucide="sun" class="k-sun"></i><i data-lucide="moon" class="k-moon"></i></span>
      </button>
      <a @if ($page === 'become-a-dealer')hidden aria-hidden="true" @endif class="nbtn nbtn--line nav__deal" href="{{ route('site.become-a-dealer') }}" aria-label="Dealership"><i data-lucide="store"></i><span>Dealership</span></a>
      <a @if ($page === 'test-ride')hidden aria-hidden="true" @endif class="nbtn nbtn--flame nav__ride" href="{{ route('site.test-ride') }}"><span>Test Ride</span><i data-lucide="arrow-up-right"></i></a>
      <button class="burger" id="burger" type="button" aria-label="Menu" aria-expanded="false" aria-controls="links"><span></span><span></span></button>
    </div>
  </div>
</header>
