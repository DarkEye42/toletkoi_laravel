@props(['job'])

@php
    $url = auth()->check() ? $job->getUrl() : route('login');
    $isNegotiable = $job->bounty_negotiable || $job->bounty === null;
    $bountyLabel = $isNegotiable
        ? 'Negotiable'
        : '৳' . number_format((float) $job->bounty);
    $budgetLabel = ($job->budget_min || $job->budget_max)
        ? (
            ($job->budget_min ? '৳' . number_format((float) $job->budget_min) : 'Any')
            . ' – ' .
            ($job->budget_max ? '৳' . number_format((float) $job->budget_max) : 'Any')
        )
        : 'Negotiable';
    $typeLabel = ucfirst($job->listing_type);
@endphp

<a href="{{ $url }}" class="job-card-link">
    <article class="card-listing job-card">
        <div class="job-card-hero">
            <span class="job-card-ornament job-card-ornament--circle-left"></span>
            <span class="job-card-ornament job-card-ornament--circle-center"></span>
            <span class="job-card-ornament job-card-ornament--circle-right"></span>
            <span class="job-card-ornament job-card-ornament--wave-one"></span>
            <span class="job-card-ornament job-card-ornament--wave-two"></span>
            <span class="job-card-ornament job-card-ornament--wave-three"></span>

            <svg class="job-card-building" viewBox="0 0 520 300" fill="none"
                xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M205 105L333 42L481 91L354 154L205 105Z" fill="#65C9E8" />
                <path d="M205 105L333 42V67L205 130V105Z" fill="#0B65B3" />
                <path d="M205 105L354 154V277L205 228V105Z" fill="#167CC6" />
                <path d="M354 154L481 91V218L354 277V154Z" fill="#07529F" />
                <path d="M205 105L354 154L481 91" stroke="#A5EDFA" stroke-width="5" stroke-linecap="round" />
                <path d="M228 136L259 146V181L228 171V136Z" fill="#BCEEFF" />
                <path d="M269 149L300 159V194L269 184V149Z" fill="#8EDCF5" />
                <path d="M312 163L342 173V208L312 198V163Z" fill="#BCEEFF" />
                <path d="M228 191L259 201V228L228 218V191Z" fill="#86D7F3" />
                <path d="M269 204L300 214V241L269 231V204Z" fill="#BCEEFF" />
                <path d="M312 218L342 228V255L312 245V218Z" fill="#86D7F3" />
                <path d="M379 141L409 126V159L379 174V141Z" fill="#A6E6FA" />
                <path d="M427 117L457 102V135L427 150V117Z" fill="#80D6F5" />
                <path d="M379 195L409 180V213L379 228V195Z" fill="#8DDDF4" />
                <path d="M427 171L457 156V189L427 204V171Z" fill="#B6EAFE" />
                <path d="M204 127L354 177M354 177L481 114" stroke="#8FE7F5" stroke-width="6" />
                <path d="M205 228L354 277L481 218" stroke="#0E6CB9" stroke-width="5" />
                <path d="M393 260V222M393 241L379 226" stroke="#76512F" stroke-width="8" stroke-linecap="round" />
                <circle cx="393" cy="207" r="27" fill="#3B9C61" />
                <circle cx="375" cy="217" r="17" fill="#54B86D" />
                <circle cx="411" cy="221" r="19" fill="#248B51" />
                <circle cx="399" cy="190" r="16" fill="#69C878" />
            </svg>

            <span class="job-card-badge job-card-type">
                <i class="material-icons" aria-hidden="true">home</i>
                <span>{{ $typeLabel }}</span>
            </span>

            <span class="job-card-badge job-card-time">
                <i class="material-icons" aria-hidden="true">schedule</i>
                <span>{{ $job->created_at ? $job->created_at->diffForHumans() : 'Recently' }}</span>
            </span>

            @if ($job->bounty_paid_at)
                <span class="job-card-badge job-card-paid">
                    <i class="material-icons" aria-hidden="true">check_circle</i>
                    Paid
                </span>
            @endif

            <span class="job-card-badge job-card-budget">
                <span class="job-card-budget-content">
                    <i class="material-icons" aria-hidden="true">account_balance_wallet</i>
                    <span class="job-card-budget-label">{{ $budgetLabel }}</span>
                </span>
            </span>
        </div>

        <div class="job-card-body">
            <h3 class="job-card-title">{{ $job->title }}</h3>

            <div class="job-card-location">
                <i class="material-icons" aria-hidden="true">location_on</i>
                <span class="job-card-location-label">{{ $job->preferred_area ?: 'Bangladesh' }}</span>
            </div>

            <div class="job-card-divider"></div>

            <div class="job-card-details">
                <div class="job-card-bedroom">
                    <span class="job-card-bedroom-icon">
                        <i class="material-icons" aria-hidden="true">king_bed</i>
                    </span>
                    <span class="job-card-bedroom-label">
                        {{ $job->bedrooms ? $job->bedrooms . ' Bedrooms' : 'Any Bedrooms' }}
                    </span>
                </div>

                @if (isset($job->applications_count))
                    <span class="job-card-applications" aria-label="{{ $job->applications_count }} applicants">
                        <i class="material-icons" aria-hidden="true">people</i>
                        {{ $job->applications_count }}
                    </span>
                @endif
            </div>
        </div>

        <footer class="card-footer job-card-footer">
            <span class="job-card-bounty {{ $isNegotiable ? 'job-card-bounty--negotiable' : 'job-card-bounty--fixed' }}">
                <i class="material-icons" aria-hidden="true">
                    {{ $isNegotiable ? 'payments' : 'account_balance_wallet' }}
                </i>
                <span class="job-card-bounty-label">{{ $bountyLabel }}</span>
            </span>

            <span class="job-card-arrow" aria-hidden="true">
                <i class="material-icons">chevron_right</i>
            </span>
        </footer>
    </article>
</a>
