<p>Ces conditions s'appliquent entre <x-legal-value :value="$seller['name']" /> (« Rappelo », « nous ») et le professionnel qui ouvre un compte (« vous »). Elles s'ajoutent au prix et à la formule affichés lors de l'abonnement. Rappelo est réservé aux professionnels.</p>

<h2>1. Le service</h2>
<p>Rappelo reçoit les appels que vous renvoyez parce que vous n'avez pas répondu, envoie un SMS à l'appelant avec le lien de votre formulaire, vous transmet les demandes et vous aide à fixer les rendez-vous.</p>

<h2>2. Votre compte</h2>
<p>Vous donnez des informations exactes, vous confirmez votre GSM et vous gardez vos accès pour vous. Vous êtes responsable de ce qui est fait avec votre compte. Prévenez-nous vite si quelqu'un d'autre y accède.</p>

<h2>3. Essai gratuit</h2>
<p>L'essai dure {{ $trialDays }} jours, sans carte bancaire. À la fin, vous choisissez de vous abonner ou non. Sans abonnement, le service se met en pause {{ $graceDays }} jours plus tard et rien ne vous est facturé.</p>

<h2>4. Prix et paiement</h2>
<ul>
    <li>Les prix sont affichés hors TVA. L'abonnement se paie d'avance, par mois ou par an, avec Stripe.</li>
    <li>Un nombre de SMS par mois est compris. Quand il est atteint, les SMS s'arrêtent jusqu'au mois suivant : rien n'est facturé en plus sans votre accord.</li>
    <li>Les factures sont électroniques et envoyées par Peppol si vous avez un numéro de TVA belge.</li>
    <li>Si un paiement échoue, le service continue {{ $graceDays }} jours, puis se met en pause jusqu'au paiement.</li>
    <li>Un changement de prix vous est annoncé au moins 30 jours avant. Vous pouvez résilier avant qu'il s'applique.</li>
</ul>

<h2>5. Durée et résiliation</h2>
<p>L'abonnement se renouvelle à la fin de chaque période. Vous pouvez le résilier à tout moment depuis la page Abonnement : il s'arrête à la fin de la période payée. Une période commencée n'est pas remboursée, sauf si nous arrêtons le service sans faute de votre part. Avant de partir, vous pouvez exporter vos clients et vos demandes.</p>

<h2>6. Votre numéro Rappelo</h2>
<p>Le numéro Rappelo vous est prêté pendant l'abonnement et reste le nôtre. Il peut servir à un autre artisan après votre départ : composez <strong>##61#</strong> sur votre GSM pour arrêter le renvoi. Votre opérateur peut facturer le renvoi d'appel ; vérifiez votre formule.</p>

<h2>7. Ce que vous acceptez de faire</h2>
<ul>
    <li>Utiliser Rappelo pour répondre à vos propres clients, jamais pour de la publicité non demandée.</li>
    <li>Écrire des messages exacts, respectueux et conformes à la loi.</li>
    <li>N'utiliser les données de vos clients que pour leurs demandes.</li>
</ul>
<p>En cas d'abus, de fraude ou de risque pour d'autres personnes, nous pouvons suspendre un compte tout de suite. Nous vous en donnons la raison.</p>

<h2>8. Pas un service d'urgence</h2>
<p>Rappelo ne remplace jamais le 112 ni les numéros d'urgence du gaz. Vous restez responsable de la réponse à vos clients.</p>

<h2>9. Disponibilité</h2>
<p>Nous faisons le nécessaire pour que le service fonctionne en continu, sans pouvoir le garantir : il dépend aussi des opérateurs téléphoniques, d'internet et de nos fournisseurs. Un SMS ou un appel peut arriver en retard ou ne pas arriver.</p>

<h2>10. Responsabilité</h2>
<p>Nous répondons des dommages directs causés par notre faute, au maximum à hauteur de ce que vous avez payé pendant les 12 mois précédents. Nous ne répondons pas des pertes indirectes, comme un chantier ou un client perdu. Ces limites ne s'appliquent pas en cas de faute intentionnelle ou grave, ni quand la loi l'interdit.</p>

<h2>11. Changement des conditions</h2>
<p>Nous vous prévenons par e-mail au moins 30 jours avant un changement important. Si vous n'êtes pas d'accord, vous pouvez résilier avant son application.</p>

<h2>12. Droit applicable</h2>
<p>Le droit belge s'applique. Nous cherchons d'abord une solution ensemble. À défaut, les tribunaux de l'arrondissement de notre siège sont compétents.</p>

<h2 id="donnees">Annexe : traitement des données de vos clients</h2>
<p>Pour les données de vos clients, vous êtes responsable du traitement et Rappelo est votre sous-traitant (article 28 du RGPD).</p>
<ul>
    <li><strong>Objet et durée :</strong> recevoir les appels manqués et les demandes, envoyer les messages et gérer les rendez-vous, pendant l'abonnement.</li>
    <li><strong>Données et personnes :</strong> coordonnées, adresse, description, photos, rendez-vous et messages des personnes qui vous contactent.</li>
    <li><strong>Instructions :</strong> nous n'utilisons ces données que pour vous fournir le service, selon vos réglages et ces conditions. Nous vous prévenons si une instruction nous paraît contraire à la loi.</li>
    <li><strong>Confidentialité et sécurité :</strong> seules les personnes qui en ont besoin y accèdent, et elles sont tenues au secret. Les mesures de sécurité sont décrites dans la <a href="{{ route('legal.privacy', ['lang' => 'fr']) }}">politique de confidentialité</a>.</li>
    <li><strong>Autres sous-traitants :</strong> vous acceptez ceux de la politique de confidentialité, qui ont les mêmes obligations. Un nouveau est annoncé 30 jours avant ; vous pouvez vous y opposer en résiliant.</li>
    <li><strong>Incident :</strong> nous vous prévenons sans tarder, au plus tard 48 heures après avoir constaté une fuite de données, avec les informations utiles.</li>
    <li><strong>Aide et contrôle :</strong> nous vous aidons à répondre aux personnes et aux autorités, et nous vous donnons les informations qui prouvent le respect de ces obligations, audit compris.</li>
    <li><strong>Fin :</strong> les données sont effacées automatiquement {{ $retentionMonths }} mois après la demande, ou {{ $cancelledDays }} jours après la résiliation. Vous pouvez les exporter avant.</li>
</ul>
