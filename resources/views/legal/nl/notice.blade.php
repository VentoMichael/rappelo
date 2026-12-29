<h2>Wie deze site uitgeeft</h2>
<ul>
    <li><strong>Onderneming:</strong> <x-legal-value :value="$seller['name']" /></li>
    <li><strong>Adres:</strong> <x-legal-value :value="$address" />, België</li>
    <li><strong>Ondernemingsnummer (KBO) en btw:</strong> <x-legal-value :value="$seller['vat_number']" /></li>
    <li><strong>E-mail:</strong> <x-legal-email :value="$seller['email']" /></li>
</ul>

<h2>Hosting</h2>
<p>De site en de gegevens worden in de Europese Unie gehost door <x-legal-value :value="$host" />.</p>

<h2>Rappelo is geen nooddienst</h2>
<p>Bel bij onmiddellijk gevaar <a href="tel:112">112</a>. Een aanvraag via een Rappelo-formulier komt aan bij een vakman, die ze leest wanneer dat kan.</p>

<h2>Vakmensen op Rappelo</h2>
<p>Elke vakman is een zelfstandige professional en is als enige verantwoordelijk voor zijn informatie, zijn prijzen en zijn werk. Rappelo geeft de aanvragen door en is geen partij bij de overeenkomst tussen de vakman en zijn klant.</p>

<h2>Intellectuele eigendom</h2>
<p>De naam Rappelo, het logo, de teksten en de software zijn eigendom van <x-legal-value :value="$seller['name']" />. Overname vereist een schriftelijk akkoord. Teksten, foto's en logo's van vakmensen en hun klanten blijven van hen.</p>
