@php
    $coPhone = (string) config('company.phone');
    $coDigits = preg_replace('/\D/', '', $coPhone);
    $coEmail = (string) config('company.email');
    $coIg = config('company.social.instagram') ?: '#';
    $coYt = config('company.social.youtube') ?: '#';
    $coFb = config('company.social.facebook') ?: '#';
@endphp
<footer class="foot" id="contact">
  <div class="wrap">
    <div class="foot__grid">
      <div>
        <a class="brand" href="{{ route('site.index') }}"><img src="{{ asset('assets/hazraev.png') }}" alt="">Hazra Electrical Bike</a>
        <p class="foot__intro">Electric scooters built for everyday Indian riding.</p>
        <div class="foot__social" aria-label="Social media">
          <a class="s-ig" href="{{ $coIg }}" aria-label="Instagram (link to be added)"><i data-lucide="instagram"></i></a>
          <a class="s-yt" href="{{ $coYt }}" aria-label="YouTube (link to be added)"><i data-lucide="youtube"></i></a>
          <a class="s-fb" href="{{ $coFb }}" aria-label="Facebook (link to be added)"><i data-lucide="facebook"></i></a>
          <a class="s-wa" href="https://wa.me/{{ $coDigits }}" target="_blank" rel="noopener" aria-label="WhatsApp (opens in a new tab)"><svg class="wa-ico" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.08-.3-.15-1.26-.46-2.39-1.48-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.07.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2-1.42.25-.69.25-1.29.18-1.41-.08-.13-.27-.2-.57-.35m-5.42 7.4h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 0 1-1.51-5.26c0-5.45 4.44-9.88 9.89-9.88 2.64 0 5.12 1.03 6.99 2.9a9.83 9.83 0 0 1 2.89 6.99c0 5.45-4.44 9.88-9.88 9.88m8.41-18.3A11.82 11.82 0 0 0 12.05 0C5.5 0 .16 5.34.16 11.89c0 2.1.55 4.14 1.59 5.95L.06 24l6.3-1.65a11.88 11.88 0 0 0 5.68 1.45h.01c6.55 0 11.89-5.34 11.89-11.89 0-3.18-1.24-6.17-3.48-8.41Z"/></svg></a>
        </div>
      </div>
      <div><h4>Electric Scooters</h4><ul><li><a href="{{ route('site.models') }}">All models</a></li><li><a href="{{ route('site.models') }}">NJA ~ 7</a></li><li><a href="{{ route('site.ev-details') }}">EV details</a></li><li><a href="{{ $page === 'index' ? '' : route('site.index') }}#why">Compare</a></li><li><a href="{{ $page === 'index' ? '' : route('site.index') }}#finder">Find my scooter</a></li></ul></div>
      <div><h4>Buy &amp; Explore</h4><ul><li><a href="{{ route('site.test-ride') }}">Book a test ride</a></li><li><a href="{{ route('site.showroom') }}">Find a showroom</a></li><li><a href="{{ route('site.showroom') }}">Showroom tour</a></li><li><a href="{{ $page === 'index' ? '' : route('site.index') }}#savings">Savings calculator</a></li><li><a href="{{ route('site.become-a-dealer') }}">Become a dealer</a></li></ul></div>
      <div><h4>Ownership &amp; Support</h4><ul><li><a href="{{ route('site.service-support') }}">Service &amp; support</a></li><li><a href="{{ route('site.warranty-registration') }}">Warranty registration</a></li><li><a href="{{ route('site.extended-warranty') }}">Extended warranty</a></li><li><a href="{{ route('site.warranty-policy') }}#check">Check your warranty</a></li><li><a href="{{ route('site.blog') }}">Battery care</a></li><li><a href="{{ route('site.app-download-page') }}">Staff app</a></li></ul></div>
      <div><h4>Company</h4><ul><li><a href="{{ route('site.our-story') }}">Our story</a></li><li><a href="{{ route('site.news') }}">News</a></li><li><a href="{{ route('site.blog') }}">Blog</a></li><li><a href="{{ route('site.career') }}">Careers</a></li><li><a href="{{ route('site.contest') }}">Reels contest</a></li></ul></div>
      <div><h4>Contact &amp; Help</h4><ul class="foot__contact"><li><i data-lucide="phone"></i><a href="tel:+{{ $coDigits }}">{{ $coPhone }}</a></li><li><i data-lucide="mail"></i><a href="mailto:{{ $coEmail }}">{{ $coEmail }}</a></li><li><i data-lucide="message-circle"></i><a href="https://wa.me/{{ $coDigits }}" target="_blank" rel="noopener">WhatsApp us</a></li><li><i data-lucide="map-pin"></i><a href="{{ route('site.contact') }}">Contact &amp; directions</a></li></ul></div>
    </div>
    <div class="foot__nl">
      <div><h4>Newsletter</h4><p>Launches, service camps and ownership guides. One email a month, no spam.</p></div>
      <form data-nl novalidate><label class="sr" for="footNl">Email address</label><input id="footNl" type="email" name="email" placeholder="you@email.com" autocomplete="email" required><button type="submit">Subscribe</button></form>
      <output aria-live="polite"></output>
    </div>
    <div class="foot__cities">
      <h4>Price in your city</h4>
      <div class="chips"><a class="chip" href="{{ route('site.showroom') }}">Kolkata</a><a class="chip" href="{{ route('site.showroom') }}">Delhi</a><a class="chip" href="{{ route('site.showroom') }}">Lucknow</a><a class="chip" href="{{ route('site.showroom') }}">Patna</a><a class="chip" href="{{ route('site.showroom') }}">Jaipur</a><a class="chip" href="{{ route('site.showroom') }}">Bhopal</a><a class="chip" href="{{ route('site.showroom') }}">Indore</a><a class="chip" href="{{ route('site.showroom') }}">Ghaziabad</a><a class="chip" href="{{ route('site.showroom') }}">All cities →</a></div>
    </div>
    <div class="mark" aria-hidden="true" id="mark">HAZRA·EV</div>
    <div class="foot__base"><span>© 2026 Hazra Electrical Bike</span>
      <nav aria-label="Legal"><a href="{{ route('site.privacy') }}">Privacy Policy</a><a href="{{ route('site.terms') }}">Terms &amp; Conditions</a><a href="{{ route('site.warranty-policy') }}">Warranty Policy</a><a href="{{ route('site.contact') }}">Contact</a></nav>
      <span>Follow Elegant ⚡</span></div>
  </div>
</footer>
