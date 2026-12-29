<h2>Who publishes this site</h2>
<ul>
    <li><strong>Company:</strong> <x-legal-value :value="$seller['name']" /></li>
    <li><strong>Address:</strong> <x-legal-value :value="$address" />, Belgium</li>
    <li><strong>Enterprise number (CBE) and VAT:</strong> <x-legal-value :value="$seller['vat_number']" /></li>
    <li><strong>E-mail:</strong> <x-legal-email :value="$seller['email']" /></li>
</ul>

<h2>Hosting</h2>
<p>The site and its data are hosted in the European Union by <x-legal-value :value="$host" />.</p>

<h2>Rappelo is not an emergency service</h2>
<p>In immediate danger, call <a href="tel:112">112</a>. A request sent through a Rappelo form reaches a tradesperson, who reads it when they can.</p>

<h2>Tradespeople on Rappelo</h2>
<p>Each tradesperson is an independent professional and is solely responsible for their information, prices and work. Rappelo passes requests on and is not a party to the contract between the tradesperson and their client.</p>

<h2>Intellectual property</h2>
<p>The Rappelo name, logo, texts and software belong to <x-legal-value :value="$seller['name']" />. Reproducing them requires written consent. Texts, photos and logos of tradespeople and their clients remain theirs.</p>
