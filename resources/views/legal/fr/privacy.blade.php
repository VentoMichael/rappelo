<p>Cette page explique quelles données Rappelo utilise, pourquoi, combien de temps, et comment exercer vos droits. Rappelo ne vend aucune donnée, n'affiche pas de publicité et ne suit pas votre navigation.</p>

<h2>Vous êtes client d'un artisan</h2>
<p>Quand vous appelez un artisan qui ne peut pas répondre, ou que vous remplissez son formulaire, <strong>l'artisan est responsable de vos données</strong>. Rappelo les traite pour lui, selon ses instructions.</p>
<ul>
    <li><strong>Données :</strong> votre numéro de téléphone et l'heure de l'appel ; ce que vous écrivez dans le formulaire (nom, téléphone, e-mail, adresse, description, photos) ; vos rendez-vous et les messages échangés.</li>
    <li><strong>Pourquoi :</strong> vous envoyer le lien du formulaire après un appel sans réponse, transmettre votre demande, fixer et rappeler le rendez-vous.</li>
    <li><strong>Base légale :</strong> les démarches que vous demandez avant un contrat, votre accord donné dans le formulaire, et l'intérêt légitime de l'artisan à répondre à un appel manqué.</li>
    <li><strong>Qui les voit :</strong> l'artisan contacté. Si votre demande est refusée, un autre artisan ne la reçoit que si vous la lui envoyez vous-même.</li>
    <li><strong>Durée :</strong> {{ $retentionMonths }} mois, puis effacement automatique, photos comprises.</li>
</ul>
<p>Pour consulter, corriger ou effacer ces données, écrivez à l'artisan. Vous pouvez aussi nous écrire : nous lui transmettons votre demande.</p>

<h2>Vous êtes artisan et vous utilisez Rappelo</h2>
<p>Pour votre compte, <strong><x-legal-value :value="$seller['name']" /> est responsable du traitement</strong>.</p>
<ul>
    <li><strong>Données :</strong> nom, e-mail, téléphone, entreprise, métier, adresse et numéro de TVA ; mot de passe (chiffré, illisible pour nous) ; adresse IP et appareil des connexions ; messages envoyés ; factures. Votre carte bancaire est enregistrée par Stripe, jamais par Rappelo.</li>
    <li><strong>Pourquoi :</strong> fournir le service (contrat), facturer (obligation légale), protéger les comptes et éviter les abus (intérêt légitime).</li>
    <li><strong>Durée :</strong> tant que votre compte existe. {{ $cancelledDays }} jours après la résiliation, les données de vos clients sont effacées. Les factures sont gardées 10 ans, comme la loi l'exige.</li>
</ul>

<h2>Qui nous aide à fournir le service</h2>
<p>Ces entreprises ne reçoivent que ce dont elles ont besoin :</p>
<ul>
    <li><strong><x-legal-value :value="$host" /></strong> : hébergement, dans l'Union européenne ;</li>
    <li><strong>Twilio</strong> : appels et SMS (numéros de téléphone, contenu des SMS) ;</li>
    <li><strong><x-legal-value :value="$mailProvider" /></strong> : envoi des e-mails ;</li>
    <li><strong>Stripe</strong> : paiement des abonnements ;</li>
    <li><strong>Billit</strong> : envoi des factures électroniques par Peppol ;</li>
    @if ($usesTurnstile)
        <li><strong>Cloudflare</strong> (Turnstile) : protection du formulaire contre les robots, avec l'adresse IP et des informations techniques du navigateur ;</li>
    @endif
    <li><strong>Apple, Google ou Mozilla</strong> : notifications, si un artisan les active sur son appareil.</li>
</ul>
<p>Certaines de ces entreprises ont leur siège hors de l'Union européenne. Les transferts sont alors encadrés par une décision d'adéquation ou par les clauses contractuelles types de la Commission européenne.</p>

<h2>Cookies</h2>
<p>Rappelo n'utilise que des cookies nécessaires : rester connecté, retenir la langue et protéger les formulaires. Il n'y a ni mesure d'audience ni publicité, donc pas de bandeau à accepter.</p>

<h2>Sécurité</h2>
<p>Les échanges sont chiffrés (https), chaque artisan ne voit que ses propres demandes et les accès de notre équipe aux comptes sont enregistrés. Les sauvegardes sont effacées après {{ $backupDays }} jours.</p>

<h2>Vos droits</h2>
<p>Vous pouvez demander l'accès à vos données, leur correction, leur effacement, leur limitation ou leur copie, vous opposer à un traitement et retirer votre accord à tout moment. Écrivez à <x-legal-email :value="$seller['email']" /> : nous répondons dans le mois.</p>
<p>Si notre réponse ne vous convient pas, vous pouvez introduire une plainte auprès de l'<a href="https://www.autoriteprotectiondonnees.be" rel="noopener" target="_blank">Autorité de protection des données</a>, rue de la Presse 35, 1000 Bruxelles.</p>
