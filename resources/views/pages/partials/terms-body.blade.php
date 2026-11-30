<div class="space-y-8 text-sm sm:text-base text-text-muted leading-relaxed">
    <p class="text-xs uppercase tracking-wide text-text-muted">Last updated {{ config('resort.legal.terms_updated_on') }}</p>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">1. Who we are</h2>
        <p>
            {{ config('resort.name') }} (“we”, “us”, or “the resort”) operates this website and online reservation tools for stays and visits at
            {{ config('resort.location') }}.
        </p>
        <p>
            For help with a booking, payment, or complaint, use our
            <a href="{{ route('contact') }}" class="text-primary font-medium hover:underline">contact page</a>.
            @if(config('resort.email'))
                You can also email <a href="mailto:{{ config('resort.email') }}" class="text-primary font-medium hover:underline">{{ config('resort.email') }}</a>.
            @endif
            @if(config('resort.phone'))
                To reach the resort by phone, call <a href="{{ config('resort.phone_href') }}" class="text-primary font-medium hover:underline">{{ config('resort.phone') }}</a>.
            @endif
        </p>
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">2. Accounts</h2>
        <p>
            Creating an account lets you request reservations, receive updates, and manage bookings linked to your email.
            Keep your contact details accurate and your password private. Contact the resort if you think someone has used your account without permission.
        </p>
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">3. Reservations and payment</h2>
        <p>
            Review the services, dates, guest count, total price, and deposit shown at checkout. The resort confirms your booking after staff accept the request and verify the required payment. Check the status in My Reservations before making travel plans.
        </p>
        <p>
            If a function hall requires a staff quote, review the exact price before paying. Use the payment instructions in your checkout and upload proof of the transfer. If you already paid and the status is unclear, check your payment history or contact the resort before sending another payment.
        </p>
        <p>
            Use My Reservations to request a cancellation or an available date change. Contact the resort for help with cottage session changes or if the option you need is unavailable. Include your booking reference when you contact staff.
        </p>
        <p>
            Bring a valid ID that matches the lead guest’s details. Staff may ask to see it at check-in.
        </p>
        <h3 class="font-heading text-lg font-semibold text-text">Booking policy and fees</h3>
        @include('pages.partials.confirmed-booking-policy')
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">4. Guest conduct</h2>
        <p>
            Guests agree to follow house rules published by the resort, respect other visitors, and use facilities only as intended.
            The resort may refuse or end a stay for safety, damage, or serious rule violations, subject to applicable law.
        </p>
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">5. Acceptable use of this website</h2>
        <p>
            Do not misuse the site (for example by attempting unauthorized access, scraping, or submitting false booking information).
            We may suspend accounts that abuse the service.
        </p>
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">6. Privacy</h2>
        <p>
            How we collect and use personal data is described in our
            @if(! empty($asModal))
                <button type="button" @click="legalDoc = 'privacy'" class="font-semibold text-primary hover:underline">Privacy Notice</button>.
            @else
                <a href="{{ route('privacy') }}" class="text-primary font-medium hover:underline">Privacy Notice</a>.
            @endif
        </p>
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">7. Changes</h2>
        <p>
            We may update these terms as the booking service changes. The date above identifies the current wording. For an existing booking, the price and policy accepted when you booked remain on your booking record. Any changes you later agree to are recorded separately.
        </p>
        <p>
            You keep any rights and remedies available under applicable law. If there is a problem with a reservation, payment, or refund, contact the resort with your booking reference and a description of the issue.
        </p>
    </section>

</div>
