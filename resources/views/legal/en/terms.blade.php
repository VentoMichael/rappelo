<p>These terms apply between <x-legal-value :value="$seller['name']" /> ("Rappelo", "we") and the professional who opens an account ("you"). They complete the price and plan shown when you subscribe. Rappelo is for professionals only.</p>

<h2>1. The service</h2>
<p>Rappelo receives the calls you forward because you did not answer, texts the caller the link to your form, passes the requests on to you and helps you book appointments.</p>

<h2>2. Your account</h2>
<p>You give accurate information, confirm your mobile and keep your access to yourself. You are responsible for what is done with your account. Tell us quickly if someone else gets into it.</p>

<h2>3. Free trial</h2>
<p>The trial lasts {{ $trialDays }} days, without a bank card. At the end you choose whether to subscribe. Without a subscription, the service pauses {{ $graceDays }} days later and you are charged nothing.</p>

<h2>4. Price and payment</h2>
<ul>
    <li>Prices are shown excluding VAT. The subscription is paid in advance, monthly or yearly, through Stripe.</li>
    <li>A number of SMS per month is included. Once it is reached, SMS stop until the next month: nothing extra is charged without your agreement.</li>
    <li>Invoices are electronic and sent through Peppol if you have a Belgian VAT number.</li>
    <li>If a payment fails, the service continues for {{ $graceDays }} days, then pauses until payment.</li>
    <li>We announce a price change at least 30 days ahead. You can cancel before it applies.</li>
</ul>

<h2>5. Duration and cancellation</h2>
<p>The subscription renews at the end of each period. You can cancel at any time from the Subscription page: it stops at the end of the paid period. A period that has started is not refunded, unless we stop the service through no fault of yours. Before leaving, you can export your clients and requests.</p>

<h2>6. Your Rappelo number</h2>
<p>The Rappelo number is lent to you during the subscription and remains ours. Another tradesperson may receive it after you leave: dial <strong>##61#</strong> on your mobile to stop the forwarding. Your operator may charge for call forwarding; check your plan.</p>

<h2>7. What you agree to do</h2>
<ul>
    <li>Use Rappelo to respond to your own clients, never for unsolicited advertising.</li>
    <li>Write messages that are accurate, respectful and lawful.</li>
    <li>Use your clients' data only for their requests.</li>
</ul>
<p>In case of abuse, fraud or risk to others, we may suspend an account at once. We tell you why.</p>

<h2>8. Not an emergency service</h2>
<p>Rappelo never replaces 112 or the gas emergency numbers. You remain responsible for responding to your clients.</p>

<h2>9. Availability</h2>
<p>We do what is needed to keep the service running at all times, but cannot guarantee it: it also depends on phone operators, the internet and our suppliers. An SMS or call may arrive late or not at all.</p>

<h2>10. Liability</h2>
<p>We are liable for direct damage caused by our fault, up to what you paid in the previous 12 months. We are not liable for indirect losses, such as a lost job or client. These limits do not apply to intentional or gross fault, or where the law forbids them.</p>

<h2>11. Changes to the terms</h2>
<p>We tell you by e-mail at least 30 days before an important change. If you disagree, you can cancel before it applies.</p>

<h2>12. Governing law</h2>
<p>Belgian law applies. We first look for a solution together. Failing that, the courts of the district of our registered office have jurisdiction.</p>

<h2 id="donnees">Annex: processing your clients' data</h2>
<p>For your clients' data, you are the controller and Rappelo is your processor (Article 28 of the GDPR).</p>
<ul>
    <li><strong>Purpose and duration:</strong> receiving missed calls and requests, sending messages and managing appointments, for as long as the subscription runs.</li>
    <li><strong>Data and people:</strong> contact details, address, description, photos, appointments and messages of the people who contact you.</li>
    <li><strong>Instructions:</strong> we only use this data to provide the service, following your settings and these terms. We tell you if an instruction seems to break the law.</li>
    <li><strong>Confidentiality and security:</strong> only people who need access have it, and they are bound to secrecy. The security measures are described in the <a href="{{ route('legal.privacy', ['lang' => 'en']) }}">privacy policy</a>.</li>
    <li><strong>Other processors:</strong> you accept those listed in the privacy policy, who have the same obligations. We announce a new one 30 days ahead; you can object by cancelling.</li>
    <li><strong>Incident:</strong> we tell you without delay, at the latest 48 hours after discovering a data breach, with the useful information.</li>
    <li><strong>Help and checks:</strong> we help you answer people and authorities, and give you the information that shows we meet these obligations, audits included.</li>
    <li><strong>End:</strong> data is deleted automatically {{ $retentionMonths }} months after the request, or {{ $cancelledDays }} days after cancellation. You can export it first.</li>
</ul>
