<p>Deze voorwaarden gelden tussen <x-legal-value :value="$seller['name']" /> ("Rappelo", "wij") en de professional die een account opent ("u"). Ze vullen de prijs en de formule aan die bij het abonnement worden getoond. Rappelo is alleen bestemd voor professionals.</p>

<h2>1. De dienst</h2>
<p>Rappelo ontvangt de oproepen die u doorschakelt omdat u niet opnam, stuurt de beller een sms met de link naar uw formulier, bezorgt u de aanvragen en helpt u afspraken vast te leggen.</p>

<h2>2. Uw account</h2>
<p>U geeft juiste informatie, bevestigt uw gsm en houdt uw toegang voor uzelf. U bent verantwoordelijk voor wat er met uw account gebeurt. Verwittig ons snel als iemand anders er toegang toe heeft.</p>

<h2>3. Gratis proefperiode</h2>
<p>De proefperiode duurt {{ $trialDays }} dagen, zonder bankkaart. Daarna kiest u of u een abonnement neemt. Zonder abonnement wordt de dienst {{ $graceDays }} dagen later gepauzeerd en wordt u niets aangerekend.</p>

<h2>4. Prijs en betaling</h2>
<ul>
    <li>De prijzen zijn exclusief btw. Het abonnement wordt vooraf betaald, per maand of per jaar, via Stripe.</li>
    <li>Een aantal sms'en per maand is inbegrepen. Is dat bereikt, dan stoppen de sms'en tot de volgende maand: er wordt niets extra aangerekend zonder uw akkoord.</li>
    <li>De facturen zijn elektronisch en worden via Peppol verstuurd als u een Belgisch btw-nummer hebt.</li>
    <li>Mislukt een betaling, dan loopt de dienst nog {{ $graceDays }} dagen door en wordt hij daarna gepauzeerd tot de betaling.</li>
    <li>Een prijswijziging kondigen we minstens 30 dagen vooraf aan. U kunt opzeggen voor ze ingaat.</li>
</ul>

<h2>5. Duur en opzegging</h2>
<p>Het abonnement wordt aan het einde van elke periode verlengd. U kunt het op elk moment opzeggen op de pagina Abonnement: het stopt aan het einde van de betaalde periode. Een begonnen periode wordt niet terugbetaald, behalve als wij de dienst stopzetten zonder fout van uw kant. Voor u vertrekt, kunt u uw klanten en aanvragen exporteren.</p>

<h2>6. Uw Rappelo-nummer</h2>
<p>Het Rappelo-nummer wordt u tijdens het abonnement uitgeleend en blijft van ons. Na uw vertrek kan een andere vakman het krijgen: toets <strong>##61#</strong> op uw gsm om de doorschakeling te stoppen. Uw operator kan doorschakelen aanrekenen; kijk uw formule na.</p>

<h2>7. Wat u aanvaardt te doen</h2>
<ul>
    <li>Rappelo gebruiken om uw eigen klanten te antwoorden, nooit voor ongevraagde reclame.</li>
    <li>Juiste, respectvolle en wettelijke berichten schrijven.</li>
    <li>De gegevens van uw klanten alleen voor hun aanvragen gebruiken.</li>
</ul>
<p>Bij misbruik, fraude of gevaar voor anderen kunnen we een account meteen opschorten. We zeggen u waarom.</p>

<h2>8. Geen nooddienst</h2>
<p>Rappelo vervangt nooit 112 of de noodnummers voor gas. U blijft verantwoordelijk voor het antwoord aan uw klanten.</p>

<h2>9. Beschikbaarheid</h2>
<p>We doen het nodige om de dienst doorlopend te laten werken, maar kunnen dat niet garanderen: hij hangt ook af van telefoonoperatoren, internet en onze leveranciers. Een sms of oproep kan te laat of niet aankomen.</p>

<h2>10. Aansprakelijkheid</h2>
<p>Wij zijn aansprakelijk voor directe schade door onze fout, tot maximaal het bedrag dat u in de voorbije 12 maanden hebt betaald. Wij zijn niet aansprakelijk voor indirecte verliezen, zoals een gemiste werf of klant. Deze beperkingen gelden niet bij opzet of zware fout, noch wanneer de wet ze verbiedt.</p>

<h2>11. Wijziging van de voorwaarden</h2>
<p>Bij een belangrijke wijziging verwittigen we u minstens 30 dagen vooraf per e-mail. Gaat u niet akkoord, dan kunt u opzeggen voor ze ingaat.</p>

<h2>12. Toepasselijk recht</h2>
<p>Het Belgische recht is van toepassing. We zoeken eerst samen een oplossing. Lukt dat niet, dan zijn de rechtbanken van het arrondissement van onze zetel bevoegd.</p>

<h2 id="donnees">Bijlage: verwerking van de gegevens van uw klanten</h2>
<p>Voor de gegevens van uw klanten bent u de verwerkingsverantwoordelijke en is Rappelo uw verwerker (artikel 28 van de AVG).</p>
<ul>
    <li><strong>Doel en duur:</strong> gemiste oproepen en aanvragen ontvangen, berichten versturen en afspraken beheren, zolang het abonnement loopt.</li>
    <li><strong>Gegevens en personen:</strong> contactgegevens, adres, beschrijving, foto's, afspraken en berichten van de mensen die u contacteren.</li>
    <li><strong>Instructies:</strong> we gebruiken deze gegevens alleen om u de dienst te leveren, volgens uw instellingen en deze voorwaarden. We verwittigen u als een instructie ons strijdig met de wet lijkt.</li>
    <li><strong>Vertrouwelijkheid en beveiliging:</strong> alleen wie het nodig heeft, krijgt toegang en is tot geheimhouding verplicht. De beveiligingsmaatregelen staan in het <a href="{{ route('legal.privacy', ['lang' => 'nl']) }}">privacybeleid</a>.</li>
    <li><strong>Andere verwerkers:</strong> u aanvaardt die uit het privacybeleid, met dezelfde verplichtingen. Een nieuwe kondigen we 30 dagen vooraf aan; u kunt bezwaar maken door op te zeggen.</li>
    <li><strong>Incident:</strong> we verwittigen u zo snel mogelijk, ten laatste 48 uur nadat we een datalek hebben vastgesteld, met de nuttige informatie.</li>
    <li><strong>Hulp en controle:</strong> we helpen u om personen en overheden te antwoorden en geven u de informatie die aantoont dat we deze verplichtingen naleven, audits inbegrepen.</li>
    <li><strong>Einde:</strong> de gegevens worden automatisch gewist {{ $retentionMonths }} maanden na de aanvraag, of {{ $cancelledDays }} dagen na de opzegging. U kunt ze vooraf exporteren.</li>
</ul>
