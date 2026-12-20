{{-- resources/views/components/layouts/footer.blade.php --}}
<footer class="bg-white border-t border-[#e2e8f0] py-8 font-sans">
    <div class="max-w-6xl mx-auto px-4 text-center">
        <nav class="flex flex-wrap justify-center gap-x-3 gap-y-2 text-sm text-[#64748b]" aria-label="Footer">
            <a href="{{ route('about') }}" class="hover:text-primary transition-colors">About Us</a><span aria-hidden="true">·</span>
            <a href="{{ route('careers.index') }}" class="hover:text-primary transition-colors">Careers</a><span aria-hidden="true">·</span>
            <a href="{{ route('blog.index') }}" class="hover:text-primary transition-colors">Articles</a><span aria-hidden="true">·</span>
            <a href="{{ route('pricing') }}" class="hover:text-primary transition-colors">Pricing</a><span aria-hidden="true">·</span>
            <a href="{{ route('faq') }}" class="hover:text-primary transition-colors">FAQ</a><span aria-hidden="true">·</span>
            <a href="{{ route('contact') }}" class="hover:text-primary transition-colors">Contact Us</a>
        </nav>
        <p class="text-xs text-[#94a3b8] mt-4">&copy; 2016 to {{ date('Y') }} ToLetKoi - Bangladesh's Trusted House Rental Platform. All rights reserved.</p>
    </div>
</footer>
