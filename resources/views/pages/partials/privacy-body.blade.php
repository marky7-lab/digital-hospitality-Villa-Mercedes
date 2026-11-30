<div class="space-y-8 text-sm sm:text-base text-text-muted leading-relaxed">
    <p class="text-xs uppercase tracking-wide text-text-muted">Last updated {{ config('resort.legal.privacy_updated_on') }}</p>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">1. Personal information controller</h2>
        <p>
            {{ config('resort.name') }} is the personal information controller for the account, booking, and support services described here. The resort is located in {{ config('resort.location') }}.
        </p>
        <p>
            For a privacy question or request, use our <a href="{{ route('contact') }}" class="text-primary font-medium hover:underline">contact page</a>.
            @if(config('resort.email'))
                You can also email <a href="mailto:{{ config('resort.email') }}" class="text-primary font-medium hover:underline">{{ config('resort.email') }}</a>.
            @endif
            @if(config('resort.phone'))
                To reach the resort by phone, call <a href="{{ config('resort.phone_href') }}" class="text-primary font-medium hover:underline">{{ config('resort.phone') }}</a>.
            @endif
        </p>
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">2. What we collect</h2>
        <ul class="list-disc pl-5 space-y-2">
            <li><strong>Account details.</strong> When you register, we collect your name, email address, mobile number, gender, date of birth, address, nationality, and the type of ID you plan to present. Company or agency information is optional. We store a hash of your password and keep email-verification records.</li>
            <li><strong>Booking and payment details.</strong> We collect lead guest details, your selected services and dates, guest counts, any companion names you provide, and records of changes or cancellations. Payment records may include transfer details, the receipt you upload, and refund amounts and references.</li>
            <li><strong>Messages and technical records.</strong> We collect information you share with the resort through contact or support tools. The website uses session cookies to keep you signed in and records technical and security activity needed to operate the service.</li>
        </ul>
        <p>
            Bring your physical ID to check-in. When uploading proof of payment, include only the transfer information staff need to verify it. Keep ID photos, passwords, verification codes, and unrelated transactions out of the upload.
        </p>
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">3. Why we use it</h2>
        <ul class="list-disc pl-5 space-y-2">
            <li>Verify your email, create and protect your account, and help you recover access.</li>
            <li>Check availability, manage bookings and guest arrivals, verify payments, and handle cancellations, refunds, and disputes.</li>
            <li>Send account and booking messages, including verification codes, booking reminders, and status updates, and respond to support requests.</li>
            <li>Maintain business and accounting records, address misuse, and meet legal obligations.</li>
        </ul>
        <p>
            We ask separately for permission to send optional marketing. Verification, security, and booking messages are part of operating the service.
        </p>
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">4. Sharing</h2>
        <p>
            Authorized resort staff use information relevant to their work, such as reservations, check-in, payment verification, or refund processing. Service providers that support the website or deliver email may process information needed to provide those services. We may also disclose information to an authority when required by law. We do not sell personal information.
        </p>
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">5. Retention</h2>
        <p>
            Account and booking records are kept as needed to provide the service and manage your reservations. Payment and refund records may be kept longer for accounting, legal obligations, or disputes. Registration verification records are temporary, and expired or used records are scheduled for removal. Contact the resort for the retention period that applies to a particular record.
        </p>
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">6. Your rights</h2>
        <p>
            Under the Philippine Data Privacy Act, you can ask how your information is used, request access or correction, or object to certain uses. Where the law allows, you can request erasure, blocking, or a portable copy of your information. You may withdraw consent when processing relies on it. You may also seek compensation where the law provides for it or file a complaint with the <a href="https://privacy.gov.ph/data-subject-rights/" class="text-primary font-medium hover:underline">National Privacy Commission</a>.
        </p>
        <p>
            To make a request, use the contact details above. Describe what you want us to review and how to reach you. We may ask for information to verify your identity before sharing or changing account records.
        </p>
    </section>

    <section class="space-y-3">
        <h2 class="font-heading text-xl sm:text-2xl font-semibold text-text">7. Updates</h2>
        <p>
            We may revise this notice as practices or laws change. The date above shows the latest revision.
        </p>
    </section>
</div>
