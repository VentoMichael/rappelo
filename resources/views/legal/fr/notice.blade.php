<h2>Qui édite ce site</h2>
<ul>
    <li><strong>Entreprise :</strong> <x-legal-value :value="$seller['name']" /></li>
    <li><strong>Adresse :</strong> <x-legal-value :value="$address" />, Belgique</li>
    <li><strong>Numéro d'entreprise (BCE) et TVA :</strong> <x-legal-value :value="$seller['vat_number']" /></li>
    <li><strong>E-mail :</strong> <x-legal-email :value="$seller['email']" /></li>
</ul>

<h2>Hébergement</h2>
<p>Le site et ses données sont hébergés dans l'Union européenne par <x-legal-value :value="$host" />.</p>

<h2>Rappelo n'est pas un service d'urgence</h2>
<p>En cas de danger immédiat, appelez le <a href="tel:112">112</a>. Une demande envoyée par un formulaire Rappelo arrive chez un artisan, qui la lit quand il le peut.</p>

<h2>Artisans présents sur Rappelo</h2>
<p>Chaque artisan est un professionnel indépendant, seul responsable de ses informations, de ses prix et de son travail. Rappelo transmet les demandes et n'est pas partie au contrat entre l'artisan et son client.</p>

<h2>Propriété intellectuelle</h2>
<p>Le nom Rappelo, le logo, les textes et le logiciel appartiennent à <x-legal-value :value="$seller['name']" />. Leur reproduction demande un accord écrit. Les textes, photos et logos des artisans et de leurs clients restent les leurs.</p>
