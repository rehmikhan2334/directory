<?php
// Default CMS pages for the healthcare directory (admin > Pages se edit hote hain).
// {site} = site name, {email} = contact email — install ke waqt replace hote hain.
return [
    'about-us' => ['About Us', 1, 1, <<<'HTML'
<p class="lead">{site} helps people find and compare ketamine and related mental-health care providers, and helps providers reach the patients they are best placed to help.</p>
<h2>What we do</h2>
<p>We bring together clinics, clinicians, therapists, coaches and retreats in one searchable directory. Each profile shows the information people tell us matters most when choosing care: location, services, conditions treated, credentials, availability of telehealth, insurance options and how to get in touch.</p>
<h2>How we think about trust</h2>
<ul>
<li><b>Verification means something.</b> A "Verified" badge only appears after our team has reviewed a provider's licence details. Choosing a paid plan does not make a listing verified.</li>
<li><b>Reviews are moderated.</b> We check reviews for spam and personal medical details before they appear, and we never write reviews on anyone's behalf.</li>
<li><b>No medical advice.</b> We are a directory, not a healthcare provider. Decisions about treatment belong with you and a qualified clinician.</li>
</ul>
<h2>Contact</h2>
<p>Questions, corrections or partnership ideas? Email <a href="mailto:{email}">{email}</a> or use our <a href="contact.php">contact form</a>.</p>
HTML],
    'how-it-works' => ['How It Works', 1, 2, <<<'HTML'
<h2>For people looking for care</h2>
<ol>
<li><b>Search.</b> Look up providers by city, state or ZIP code, by condition and by type of provider. Use "Near me" to sort by distance.</li>
<li><b>Compare.</b> Open profiles to see services, credentials, telehealth and insurance options, photos and patient reviews. Save providers to your free account to compare later.</li>
<li><b>Get in touch.</b> Send an enquiry, start a live chat or book a consultation directly with the provider. Your message goes only to the provider you contact.</li>
</ol>
<h2>For providers</h2>
<ol>
<li><b>Create your listing.</b> Sign up free and add your practice details, services, conditions treated and location.</li>
<li><b>Get reviewed.</b> Our team checks new listings. On eligible plans you can submit licence details to earn a verified badge.</li>
<li><b>Go live.</b> Your profile appears in search results and you receive enquiries in your dashboard and by email.</li>
</ol>
<p><a class="btn" href="search.php">Find a provider</a> <a class="btn btn-light" href="join.php">List your practice</a></p>
HTML],
    'faq' => ['FAQ', 1, 3, <<<'HTML'
<h2>For patients</h2>
<details open><summary>Is {site} a healthcare provider?</summary><p>No. {site} is an independent directory. We do not provide medical care, diagnose conditions or recommend specific treatments. Always talk to a qualified healthcare professional.</p></details>
<details><summary>Does it cost anything to use the directory?</summary><p>No. Searching, reading profiles, contacting providers and creating a free account are free for patients.</p></details>
<details><summary>What does the "Verified" badge mean?</summary><p>It means our team has reviewed the provider's licence details. It is not an endorsement of any treatment or outcome. Listings without the badge have not been reviewed by us yet.</p></details>
<details><summary>How are reviews handled?</summary><p>Reviews come from site visitors and are moderated before publishing. We remove spam, abuse and private medical details. Reviews describe personal experiences; results vary.</p></details>
<details><summary>Who sees my enquiry?</summary><p>Only the provider you contact (or, for general quote requests, the matched providers). See our <a href="page.php?slug=privacy-policy">Privacy Policy</a>.</p></details>
<details><summary>I'm in crisis. What should I do?</summary><p>Do not wait for a provider to reply. In the US, call or text <b>988</b> (Suicide &amp; Crisis Lifeline) or dial <b>911</b>. Outside the US, contact your local emergency number.</p></details>
<h2>For providers</h2>
<details><summary>How do I list my practice?</summary><p>Go to <a href="join.php">List Your Practice</a>, choose a plan (there is a free plan) and create your account.</p></details>
<details><summary>Can I cancel a paid plan?</summary><p>Yes, any time from Plan &amp; Billing. Your plan stays active until the end of the paid period, then moves to the free plan.</p></details>
<details><summary>Can I claim an existing listing?</summary><p>Yes. Use the "Claim this listing" link on the profile and our team will verify ownership.</p></details>
HTML],
    'resources' => ['Resources', 1, 4, <<<'HTML'
<p>Trusted, independent sources to help you learn more and prepare questions for a clinician. {site} is not affiliated with these organisations.</p>
<h2>Crisis support</h2>
<ul>
<li><a href="https://988lifeline.org/" target="_blank" rel="noopener">988 Suicide &amp; Crisis Lifeline</a> — call or text 988 in the US, 24/7.</li>
<li><a href="https://www.samhsa.gov/find-help/national-helpline" target="_blank" rel="noopener">SAMHSA National Helpline</a> — free, confidential treatment referral and information.</li>
</ul>
<h2>Learning about depression, anxiety and PTSD</h2>
<ul>
<li><a href="https://www.nimh.nih.gov/health/topics/depression" target="_blank" rel="noopener">National Institute of Mental Health — Depression</a></li>
<li><a href="https://www.nimh.nih.gov/health/topics/anxiety-disorders" target="_blank" rel="noopener">National Institute of Mental Health — Anxiety disorders</a></li>
<li><a href="https://www.ptsd.va.gov/" target="_blank" rel="noopener">U.S. Department of Veterans Affairs — National Center for PTSD</a></li>
</ul>
<h2>About ketamine and esketamine</h2>
<ul>
<li><a href="https://www.fda.gov/drugs/drug-safety-and-availability" target="_blank" rel="noopener">U.S. FDA — Drug safety and availability</a> (official safety communications, including on compounded ketamine)</li>
<li><a href="https://clinicaltrials.gov/" target="_blank" rel="noopener">ClinicalTrials.gov</a> — search ongoing and completed research studies.</li>
</ul>
<h2>Questions to ask a provider</h2>
<ul>
<li>Who will supervise my treatment, and what are their qualifications?</li>
<li>How do you screen whether this treatment is appropriate for me?</li>
<li>How are vital signs monitored during and after a session?</li>
<li>What does treatment cost, and is any part covered by insurance?</li>
<li>Do you coordinate with my existing doctor or therapist?</li>
</ul>
HTML],
    'privacy-policy' => ['Privacy Policy', 1, 10, <<<'HTML'
<p>This policy explains what information {site} collects, how we use it and the choices you have. Please have it reviewed by a legal professional before relying on it for your business.</p>
<h2>Information we collect</h2>
<ul>
<li><b>Account information</b> — name, email address and password (stored as a secure hash).</li>
<li><b>Provider listing information</b> — details providers publish about their practice.</li>
<li><b>Messages and enquiries</b> — what you send to providers through forms and live chat.</li>
<li><b>Reviews</b> — the name, rating and text you submit (your email is never shown publicly).</li>
<li><b>Payments</b> — handled by Stripe. We never receive or store full card numbers.</li>
<li><b>Technical data</b> — IP address and basic logs used for security and spam prevention.</li>
</ul>
<h2>How we use information</h2>
<p>To run the directory, deliver your messages to the providers you contact, send account and billing emails, moderate content, keep the service secure and meet legal obligations. We do not sell personal information.</p>
<h2>Health information</h2>
<p>Please do not share detailed medical history through the site. Enquiries are shared only with the provider(s) you contact. {site} is a directory and is not a healthcare provider.</p>
<h2>Your choices</h2>
<p>You can edit your details at any time and permanently delete your account from Account Settings. To request a copy of your data, email <a href="mailto:{email}">{email}</a>.</p>
<h2>Cookies</h2>
<p>We use essential cookies to keep you signed in and protect forms. If analytics is enabled, it is used only to understand overall site usage.</p>
<h2>Contact</h2>
<p>Email <a href="mailto:{email}">{email}</a> with any privacy questions.</p>
HTML],
    'terms-of-service' => ['Terms of Service', 1, 11, <<<'HTML'
<p>By using {site} you agree to these terms. Please have them reviewed by a legal professional before relying on them for your business.</p>
<h2>The service</h2>
<p>{site} is an online directory. We do not provide medical services, and we are not responsible for care provided by listed providers. Information on listings is supplied by providers and may change.</p>
<h2>Accounts</h2>
<p>You are responsible for your account and for keeping your password safe. Provide accurate information and do not impersonate anyone.</p>
<h2>Provider listings</h2>
<ul>
<li>Providers must hold the licences required for the services they list and must keep their information accurate.</li>
<li>Listings must not promise cures or guaranteed outcomes, or make claims that cannot be supported.</li>
<li>We may edit, suspend or remove listings that break these rules.</li>
</ul>
<h2>Reviews and content</h2>
<p>Reviews must reflect genuine personal experiences. Do not post fake, paid or defamatory reviews, or anyone's private health information. We moderate and may remove content.</p>
<h2>Paid plans</h2>
<p>Paid plans renew automatically each month or year until cancelled. You can cancel at any time; access continues until the end of the paid period. Fees already paid are non-refundable except where required by law.</p>
<h2>Limitation of liability</h2>
<p>The service is provided "as is". To the extent permitted by law, {site} is not liable for decisions made based on information in the directory.</p>
<h2>Contact</h2>
<p><a href="mailto:{email}">{email}</a></p>
HTML],
    'medical-disclaimer' => ['Medical Disclaimer', 1, 12, <<<'HTML'
<p><b>The content on {site} is for general information only and is not medical advice.</b> It is not a substitute for professional diagnosis or treatment. Always seek the advice of a qualified healthcare provider with any questions about a medical condition or treatment, and never ignore professional advice or delay seeking it because of something you read here.</p>
<h2>No endorsement</h2>
<p>Listing a provider is not a recommendation or endorsement. A "Verified" badge means only that we reviewed licence details; it does not guarantee the quality or suitability of care.</p>
<h2>Ketamine and related treatments</h2>
<p>Ketamine-based treatments are not right for everyone and carry risks. Only a qualified clinician who knows your history can judge whether a treatment is appropriate for you. Individual results vary.</p>
<h2>Reviews</h2>
<p>Reviews are personal opinions of site visitors. They are not verified medical outcomes.</p>
<h2>Emergencies</h2>
<p>If you are in crisis or think you may have a medical emergency, call <b>911</b> or go to the nearest emergency room. In the US you can call or text <b>988</b> to reach the Suicide &amp; Crisis Lifeline 24/7.</p>
HTML],
];
