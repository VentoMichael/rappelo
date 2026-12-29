<p>Op deze pagina leest u welke gegevens Rappelo gebruikt, waarom, hoelang, en hoe u uw rechten uitoefent. Rappelo verkoopt geen gegevens, toont geen reclame en volgt uw surfgedrag niet.</p>

<h2>U bent klant van een vakman</h2>
<p>Wanneer u een vakman belt die niet kan opnemen, of zijn formulier invult, is <strong>de vakman verantwoordelijk voor uw gegevens</strong>. Rappelo verwerkt ze voor hem, volgens zijn instructies.</p>
<ul>
    <li><strong>Gegevens:</strong> uw telefoonnummer en het tijdstip van de oproep; wat u in het formulier invult (naam, telefoon, e-mail, adres, beschrijving, foto's); uw afspraken en de uitgewisselde berichten.</li>
    <li><strong>Waarom:</strong> u de link naar het formulier sturen na een gemiste oproep, uw aanvraag doorgeven, de afspraak vastleggen en u eraan herinneren.</li>
    <li><strong>Rechtsgrond:</strong> de stappen die u vraagt vóór een overeenkomst, uw akkoord in het formulier, en het gerechtvaardigd belang van de vakman om op een gemiste oproep te reageren.</li>
    <li><strong>Wie ze ziet:</strong> de vakman die u contacteerde. Wordt uw aanvraag geweigerd, dan krijgt een andere vakman ze alleen als u ze hem zelf stuurt.</li>
    <li><strong>Hoelang:</strong> {{ $retentionMonths }} maanden, daarna worden ze automatisch gewist, ook de foto's.</li>
</ul>
<p>Wilt u deze gegevens inkijken, verbeteren of laten wissen, schrijf dan naar de vakman. U mag ook ons schrijven: wij geven uw vraag aan hem door.</p>

<h2>U bent vakman en gebruikt Rappelo</h2>
<p>Voor uw account is <strong><x-legal-value :value="$seller['name']" /> de verwerkingsverantwoordelijke</strong>.</p>
<ul>
    <li><strong>Gegevens:</strong> naam, e-mail, telefoon, bedrijf, vak, adres en btw-nummer; wachtwoord (versleuteld, voor ons onleesbaar); IP-adres en toestel bij het aanmelden; verzonden berichten; facturen. Uw bankkaart wordt bewaard door Stripe, nooit door Rappelo.</li>
    <li><strong>Waarom:</strong> de dienst leveren (overeenkomst), factureren (wettelijke verplichting), accounts beschermen en misbruik voorkomen (gerechtvaardigd belang).</li>
    <li><strong>Hoelang:</strong> zolang uw account bestaat. {{ $cancelledDays }} dagen na de opzegging worden de gegevens van uw klanten gewist. Facturen bewaren we 10 jaar, zoals de wet vereist.</li>
</ul>

<h2>Wie ons helpt de dienst te leveren</h2>
<p>Deze bedrijven krijgen alleen wat ze nodig hebben:</p>
<ul>
    <li><strong><x-legal-value :value="$host" /></strong>: hosting, in de Europese Unie;</li>
    <li><strong>Twilio</strong>: oproepen en sms'en (telefoonnummers, inhoud van de sms'en);</li>
    <li><strong><x-legal-value :value="$mailProvider" /></strong>: verzending van e-mails;</li>
    <li><strong>Stripe</strong>: betaling van de abonnementen;</li>
    <li><strong>Billit</strong>: verzending van elektronische facturen via Peppol;</li>
    @if ($usesTurnstile)
        <li><strong>Cloudflare</strong> (Turnstile): bescherming van het formulier tegen robots, met het IP-adres en technische informatie van de browser;</li>
    @endif
    <li><strong>Apple, Google of Mozilla</strong>: meldingen, als een vakman die op zijn toestel aanzet.</li>
</ul>
<p>Sommige van deze bedrijven zijn buiten de Europese Unie gevestigd. De doorgifte steunt dan op een adequaatheidsbesluit of op de modelcontractbepalingen van de Europese Commissie.</p>

<h2>Cookies</h2>
<p>Rappelo gebruikt alleen noodzakelijke cookies: aangemeld blijven, de taal onthouden en formulieren beveiligen. Er is geen bezoekersmeting en geen reclame, dus ook geen cookiebanner.</p>

<h2>Beveiliging</h2>
<p>Het verkeer is versleuteld (https), elke vakman ziet alleen zijn eigen aanvragen en de toegang van ons team tot accounts wordt geregistreerd. Back-ups worden na {{ $backupDays }} dagen gewist.</p>

<h2>Uw rechten</h2>
<p>U kunt uw gegevens inkijken, laten verbeteren, wissen of beperken, een kopie vragen, bezwaar maken en uw akkoord op elk moment intrekken. Schrijf naar <x-legal-email :value="$seller['email']" />: wij antwoorden binnen de maand.</p>
<p>Bent u niet tevreden met ons antwoord, dan kunt u een klacht indienen bij de <a href="https://www.gegevensbeschermingsautoriteit.be" rel="noopener" target="_blank">Gegevensbeschermingsautoriteit</a>, Drukpersstraat 35, 1000 Brussel.</p>
