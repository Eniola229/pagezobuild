<?php

/*
| Platform legal documents. {{placeholders}} are filled from Admin > Settings when the page is shown.
| These are starting points written in plain words. They are not legal advice: have a lawyer read them before launch.
*/
$notice = '<p><em>Effective {{effective_date}}. Please read this with our other policies.</em></p>';

return [
    ['slug' => 'terms-of-service', 'title' => 'Terms of Service', 'sort_order' => 1, 'body' => $notice.<<<'H'
<h2>1. Who we are</h2>
<p>{{site_name}} is run by {{company_name}} ("we", "us"). Our address is {{company_address}}. You can reach us at {{contact_email}}. By creating an account or using {{site_name}} you agree to these terms.</p>
<h2>2. What {{site_name}} is</h2>
<p>{{site_name}} lets you build and publish websites, including stores, booking pages and course sites. You choose and connect your own payment, email and shipping providers. Money from your customers goes straight to your own payment account. We never hold your customers' money and we do not deliver goods or run logistics.</p>
<h2>3. Your account</h2>
<p>You must give true details and keep your password safe. You are responsible for what happens under your account. You must be old enough to make a binding contract where you live. Tell us quickly if you think someone else has got into your account.</p>
<h2>4. Plans, trials and payment</h2>
<p>Paid plans are billed in advance, monthly or yearly, in US dollars. Prices shown in another currency are an estimate from a daily exchange rate. The card is charged in US dollars, so your bank may apply its own rate and fees. A free trial, where offered, needs a card and turns into a paid plan unless you cancel before it ends. A trial is available once per account. We may change prices; a change applies to new subscribers and to existing subscribers only after we tell you.</p>
<h2>5. Cancelling</h2>
<p>You can cancel any time from the Billing page. Cancelling stops the next payment, and you keep your plan until the end of the period you already paid for. See our Refund and Cancellation Policy.</p>
<h2>6. If a payment fails</h2>
<p>If a renewal fails we try again for several days and email you. If it still fails, your plan ends and your websites go offline. We do not delete your data. Your websites return when a payment goes through.</p>
<h2>7. Your content and your websites</h2>
<p>You own what you publish. You give us permission to store, process and show it so we can run your websites. You promise you have the right to use everything you upload, and that your websites follow the Acceptable Use Policy and the law. You are responsible for your own customers, orders, refunds, taxes, and the legal pages and terms on your sites.</p>
<h2>8. Third-party services</h2>
<p>Payment, email, shipping and domain services are provided by other companies under their own terms. We are not responsible for their outages, fees or decisions.</p>
<h2>9. Suspension</h2>
<p>We may suspend an account or a website that breaks these terms, puts others at risk, or is used for fraud. We will tell you why. We do not delete your data when we suspend.</p>
<h2>10. Availability</h2>
<p>We work to keep {{site_name}} running, but we cannot promise it will never be interrupted or error free.</p>
<h2>11. Our responsibility</h2>
<p>To the extent the law allows, we are not liable for lost profits, lost data or indirect losses. Our total liability for any claim is limited to what you paid us in the 12 months before it. Nothing here limits liability that cannot be limited by law.</p>
<h2>12. Changes</h2>
<p>We may update these terms. If a change matters, we will email you before it starts. Using {{site_name}} after that means you accept it.</p>
<h2>13. Law</h2>
<p>These terms are governed by {{governing_law}}.</p>
<p><em>These documents are a starting point and are not legal advice.</em></p>
H],

    ['slug' => 'privacy-policy', 'title' => 'Privacy Policy', 'sort_order' => 2, 'body' => $notice.<<<'H'
<h2>Who is responsible</h2>
<p>{{company_name}} ("we") runs {{site_name}}. Contact: {{contact_email}}, {{company_address}}.</p>
<h2>What we collect</h2>
<ul>
<li><strong>Account details:</strong> name, email, password (stored hashed), country, time zone, display currency.</li>
<li><strong>Billing:</strong> your plan, invoices and payment status. Card details are entered on our payment provider's page and never reach our servers.</li>
<li><strong>Use of the service:</strong> the websites and content you create, files you upload, support messages, and technical logs such as IP address and browser.</li>
<li><strong>Cookies and similar tools:</strong> see the Cookie Policy. Analytics and advertising tools only run if you accept them.</li>
</ul>
<h2>Why we use it</h2>
<p>To provide and secure your account, take payments, send receipts and service messages, give support, prevent fraud, meet legal duties, and, if you agree, measure and improve our advertising. We send newsletters only if you have not switched them off.</p>
<h2>Who we share it with</h2>
<p>Only companies that help us run the service: Bachs (payments), Brevo (email), Cloudflare (network, security and file storage), Google (if you sign in with Google), and, only with your consent, Meta, TikTok and X (advertising measurement). They may only use the data to provide their service to us. We do not sell your data.</p>
<h2>Your customers' data</h2>
<p>If you collect data from visitors to your own website, you are responsible for it and for your own privacy policy. We process it for you to run your website.</p>
<h2>Where it is stored</h2>
<p>Our providers may process data outside your country. We choose providers that protect it with appropriate safeguards.</p>
<h2>How long we keep it</h2>
<p>While your account is open, and afterwards only as long as needed for legal, tax and security reasons.</p>
<h2>Your rights</h2>
<p>You can ask to see, correct, export or delete your data, object to some uses, and withdraw consent at any time. Email {{contact_email}}. You can also complain to your data protection authority.</p>
<h2>Children</h2>
<p>{{site_name}} is not for children under 16.</p>
<h2>Security</h2>
<p>We use encryption in transit, hashed passwords, access controls, and an audit log of sensitive actions. No system is perfectly secure.</p>
<h2>Changes</h2>
<p>If we change this policy in a way that matters, we will tell you before it applies.</p>
<p><em>These documents are a starting point and are not legal advice.</em></p>
H],

    ['slug' => 'cookie-policy', 'title' => 'Cookie Policy', 'sort_order' => 3, 'body' => $notice.<<<'H'
<h2>What cookies are</h2>
<p>Cookies are small files a website saves in your browser. Some are needed for the site to work. Others help us measure and advertise, and these only run if you accept them.</p>
<h2>The cookies we use</h2>
<table>
<thead><tr><th>Cookie</th><th>Purpose</th><th>Type</th><th>Lasts</th></tr></thead>
<tbody>
<tr><td>pagezo_session</td><td>Keeps you logged in</td><td>Necessary</td><td>Session or 2 hours</td></tr>
<tr><td>XSRF-TOKEN</td><td>Protects forms from forgery</td><td>Necessary</td><td>2 hours</td></tr>
<tr><td>pz_consent, pz_vid</td><td>Remember your cookie choice</td><td>Necessary</td><td>1 year</td></tr>
<tr><td>_fbp, _fbc</td><td>Meta advertising measurement</td><td>Marketing</td><td>Up to 90 days</td></tr>
<tr><td>_ttp, pz_ttclid</td><td>TikTok advertising measurement</td><td>Marketing</td><td>Up to 13 months</td></tr>
<tr><td>pz_twclid, twclid</td><td>X advertising measurement</td><td>Marketing</td><td>Up to 90 days</td></tr>
</tbody></table>
<h2>Your choice</h2>
<p>When you first visit, you can accept or reject non-essential cookies. You can change your mind any time with the "Cookie settings" link in the footer. We keep a record of your choice.</p>
<h2>Blocking cookies</h2>
<p>You can also block cookies in your browser settings. The site's necessary features may stop working.</p>
<p><em>These documents are a starting point and are not legal advice.</em></p>
H],

    ['slug' => 'refund-and-cancellation-policy', 'title' => 'Refund and Cancellation Policy', 'sort_order' => 4, 'body' => $notice.<<<'H'
<h2>Cancelling</h2>
<p>You can cancel from the Billing page at any time. You will not be charged again, and you keep your plan until the end of the period you have already paid for. After that you move to the Free plan and nothing is deleted.</p>
<h2>Free trials</h2>
<p>If you cancel before a free trial ends, you are not charged. If you do not cancel, the card you saved is charged when the trial ends.</p>
<h2>Refunds</h2>
<p>Payments for a period that has started are generally not refundable. We will review and may refund:</p>
<ul>
<li>a payment taken by mistake, or twice;</li>
<li>a renewal you tell us about within 7 days of the payment, if you have not used the service since;</li>
<li>anything the law says we must refund.</li>
</ul>
<p>To ask, write to {{contact_email}} with the invoice number. Approved refunds go back to the original card and can take several days to show.</p>
<h2>Currency</h2>
<p>You are charged in US dollars. If your bank converts the amount, the bank sets its own rate and fees, and we cannot refund the difference.</p>
<h2>Your own customers</h2>
<p>This policy is about your {{site_name}} subscription. Refunds to your own customers are your responsibility under your own policy.</p>
<p><em>These documents are a starting point and are not legal advice.</em></p>
H],

    ['slug' => 'acceptable-use-policy', 'title' => 'Acceptable Use Policy', 'sort_order' => 5, 'body' => $notice.<<<'H'
<h2>The short version</h2>
<p>Use {{site_name}} to run honest businesses. Do not use it to hurt people or break the law.</p>
<h2>You must not publish or sell</h2>
<ul>
<li>anything illegal where you operate or where your customers are;</li>
<li>scams, phishing, fake stores, pyramid schemes or misleading offers;</li>
<li>counterfeit goods, or content that infringes someone's copyright, trademark or privacy;</li>
<li>weapons, drugs, adult sexual content, or anything that exploits or endangers children;</li>
<li>hate, harassment, threats or content that promotes violence;</li>
<li>malware, or anything that tries to break into other systems.</li>
</ul>
<h2>You must not</h2>
<ul>
<li>send spam, or email people who have not agreed to hear from you;</li>
<li>try to bypass plan limits, security, or the way we measure usage;</li>
<li>use the AI features to create deceptive or harmful content, or to invent reviews, testimonials or statistics;</li>
<li>resell {{site_name}} access without our written permission.</li>
</ul>
<h2>What we do about it</h2>
<p>If we find a breach, we may remove content, suspend a website or an account, and report it where the law requires. We will tell you why. To report abuse, write to {{contact_email}}.</p>
<p><em>These documents are a starting point and are not legal advice.</em></p>
H],
];
