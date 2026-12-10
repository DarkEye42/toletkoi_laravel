{{-- resources/views/components/layouts/footer.blade.php --}}
@php
    $footerLinks = [
        ['name' => 'About Us', 'href' => '/about'],
        ['name' => 'Our Team', 'href' => '#'],
        ['name' => 'News Coverage', 'href' => '#'],
        ['name' => 'Affiliate Program', 'href' => '#'],
        ['name' => 'FAQ', 'href' => route('faq')],
        ['name' => 'Refund Policy', 'href' => '#'],
        ['name' => 'Privacy Policy', 'href' => '#'],
        ['name' => 'Terms & Condition', 'href' => '#'],
        ['name' => 'Disclaimer', 'href' => '#'],
        ['name' => 'Contact Us', 'href' => route('contact')],
    ];

    $popularAreasFooter = \App\Models\Area::where('property_count', '>', 0)
        ->orderByDesc('property_count')
        ->limit(16)
        ->get();
@endphp

<footer class="bg-[#0f172a] text-[#cbd5e1] border-t border-[#1e293b] pt-12 pb-8 font-sans">
    <div class="max-w-6xl mx-auto px-4">

        {{-- Top: Brand + tagline --}}
        <div class="mb-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="flex items-center gap-2">
                <img src="{{ asset('images/logo.png') }}" loading="lazy" alt="ToLetKoi" class="h-6 w-auto">
                <span class="text-sm font-bold text-white tracking-tight">ToLetKoi</span>
            </div>
            <p class="text-xs text-[#94a3b8] leading-relaxed max-w-md hidden md:block">
                Bangladesh&rsquo;s most trusted rental marketplace &mdash; verified homes, transparent pricing, and zero brokerage hassle.
            </p>
        </div>

        {{-- Columns grid --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 mb-10">
            {{-- Popular Areas --}}
            <div>
                <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-5">Popular Areas</h3>
                <ul class="list-reset space-y-2.5">
                    @if($popularAreasFooter->count())
                        @foreach($popularAreasFooter as $area)
                            @php
                                $label = $area->name_bn ?? $area->name;
                                $href = route('area.show', [
                                    'division' => $area->district->division->slug ?? $area->district->division->id,
                                    'district' => $area->district->slug ?? $area->district->id,
                                    'area' => $area->slug ?? $area->id,
                                ]);
                            @endphp
                            <li>
                                <a href="{{ $href }}" class="text-sm text-[#94a3b8] hover:text-white transition-colors leading-relaxed">{{ $label }}</a>
                            </li>
                        @endforeach
                    @else
                        <li><a href="{{ route('search') }}" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Dhaka</a></li>
                        <li><a href="{{ route('search') }}" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Chattogram</a></li>
                        <li><a href="{{ route('search') }}" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Sylhet</a></li>
                        <li><a href="{{ route('search') }}" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Khulna</a></li>
                    @endif
                </ul>
            </div>

            {{-- Platform --}}
            <div>
                <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-5">Platform</h3>
                <ul class="list-reset space-y-2.5">
                    <li><a href="{{ route('about') }}" class="text-sm text-[#94a3b8] hover:text-white transition-colors">About Us</a></li>
                    <li><a href="{{ route('blog.index') }}" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Articles</a></li>
                    <li><a href="{{ route('pricing') }}" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Pricing</a></li>
                    <li><a href="{{ route('faq') }}" class="text-sm text-[#94a3b8] hover:text-white transition-colors">FAQ</a></li>
                </ul>
            </div>

            {{-- Legal --}}
            <div>
                <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-5">Legal</h3>
                <ul class="list-reset space-y-2.5">
                    <li><a href="#" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Privacy Policy</a></li>
                    <li><a href="#" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Terms &amp; Condition</a></li>
                    <li><a href="#" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Refund Policy</a></li>
                    <li><a href="#" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Disclaimer</a></li>
                </ul>
            </div>

            {{-- Contact / Support --}}
            <div>
                <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-5">Support</h3>
                <ul class="list-reset space-y-2.5">
                    <li><a href="{{ route('contact') }}" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Contact Us</a></li>
                    <li><a href="#" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Help Center</a></li>
                    <li><a href="#" class="text-sm text-[#94a3b8] hover:text-white transition-colors">Verify Listing</a></li>
                </ul>
            </div>
        </div>

        {{-- Bottom strip --}}
        <div class="border-t border-[#1e293b] pt-8 flex flex-col md:flex-row justify-between items-center gap-4 text-[11px] text-[#64748b]">
            <div class="flex flex-wrap justify-center gap-x-3 gap-y-1.5">
                @foreach($footerLinks as $link)
                    <a href="{{ $link['href'] }}" class="hover:text-white transition-colors">{{ $link['name'] }}</a>
                @endforeach
            </div>
            <p>&copy; {{ date('Y') }} ToLetKoi &bull; Bangladesh&rsquo;s Trusted House Rental Platform. All rights reserved.</p>
        </div>
    </div>
</footer>
