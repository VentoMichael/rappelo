<p>This page explains which data Rappelo uses, why, for how long, and how to exercise your rights. Rappelo sells no data, shows no advertising and does not track your browsing.</p>

<h2>You are a tradesperson's client</h2>
<p>When you call a tradesperson who cannot answer, or fill in their form, <strong>the tradesperson is responsible for your data</strong> (the controller). Rappelo processes it for them, on their instructions.</p>
<ul>
    <li><strong>Data:</strong> your phone number and the time of the call; what you write in the form (name, phone, e-mail, address, description, photos); your appointments and the messages exchanged.</li>
    <li><strong>Why:</strong> to send you the form link after an unanswered call, pass on your request, and book and remind you of the appointment.</li>
    <li><strong>Legal basis:</strong> the steps you ask for before a contract, your consent given in the form, and the tradesperson's legitimate interest in responding to a missed call.</li>
    <li><strong>Who sees it:</strong> the tradesperson you contacted. If your request is declined, another tradesperson only receives it if you send it to them yourself.</li>
    <li><strong>How long:</strong> {{ $retentionMonths }} months, then it is deleted automatically, photos included.</li>
</ul>
<p>To see, correct or delete this data, write to the tradesperson. You can also write to us: we pass your request on to them.</p>

<h2>You are a tradesperson using Rappelo</h2>
<p>For your account, <strong><x-legal-value :value="$seller['name']" /> is the controller</strong>.</p>
<ul>
    <li><strong>Data:</strong> name, e-mail, phone, company, trade, address and VAT number; password (encrypted, unreadable to us); IP address and device of sign-ins; messages sent; invoices. Your bank card is stored by Stripe, never by Rappelo.</li>
    <li><strong>Why:</strong> to provide the service (contract), to invoice (legal obligation), to protect accounts and prevent abuse (legitimate interest).</li>
    <li><strong>How long:</strong> as long as your account exists. {{ $cancelledDays }} days after cancellation, your clients' data is deleted. Invoices are kept for 10 years, as the law requires.</li>
</ul>

<h2>Who helps us provide the service</h2>
<p>These companies only receive what they need:</p>
<ul>
    <li><strong><x-legal-value :value="$host" /></strong>: hosting, in the European Union;</li>
    <li><strong>Twilio</strong>: calls and SMS (phone numbers, SMS content);</li>
    <li><strong><x-legal-value :value="$mailProvider" /></strong>: sending e-mails;</li>
    <li><strong>Stripe</strong>: subscription payments;</li>
    <li><strong>Billit</strong>: sending electronic invoices through Peppol;</li>
    @if ($usesTurnstile)
        <li><strong>Cloudflare</strong> (Turnstile): protecting the form against robots, using the IP address and technical browser information;</li>
    @endif
    <li><strong>Apple, Google or Mozilla</strong>: notifications, if a tradesperson turns them on.</li>
</ul>
<p>Some of these companies are based outside the European Union. Transfers then rely on an adequacy decision or on the European Commission's standard contractual clauses.</p>

<h2>Cookies</h2>
<p>Rappelo only uses necessary cookies: staying signed in, remembering the language and protecting forms. There is no audience measurement and no advertising, so there is no cookie banner.</p>

<h2>Security</h2>
<p>Traffic is encrypted (https), each tradesperson only sees their own requests, and our team's access to accounts is recorded. Backups are deleted after {{ $backupDays }} days.</p>

<h2>Your rights</h2>
<p>You can ask to access, correct, delete, restrict or receive a copy of your data, object to its use, and withdraw your consent at any time. Write to <x-legal-email :value="$seller['email']" />: we answer within a month.</p>
<p>If our answer does not satisfy you, you can lodge a complaint with the <a href="https://www.dataprotectionauthority.be" rel="noopener" target="_blank">Belgian Data Protection Authority</a>, Rue de la Presse 35, 1000 Brussels.</p>
