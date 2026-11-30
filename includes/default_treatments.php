<?php
// Default treatment information (general, non-promotional). Editable in Admin > Treatments.
$ct = fn($c) => 'https://clinicaltrials.gov/search?cond=' . rawurlencode($c) . '&intr=ketamine';
$box = '<div class="med-note"><b>Important:</b> This page is general information, not medical advice. Only a qualified clinician who knows your history can tell whether any treatment is right for you. In a crisis, call or text 988 (US) or dial 911.</div>';
$ask = '<h2>Questions to ask a provider</h2><ul><li>Is this treatment appropriate for my diagnosis and medical history?</li><li>Is it FDA-approved for my condition, or would it be off-label?</li><li>Who supervises sessions, and how am I monitored?</li><li>What are the risks and side effects?</li><li>What other options should I consider first?</li></ul>';
$offLabel = fn($n) => "<p>Ketamine is not FDA-approved specifically for $n. Some clinicians offer it <b>off-label</b>, and researchers are studying it in clinical trials. Evidence is still developing, so ask any provider what research supports their approach.</p>";
return [
    'depression' => ['fa-solid fa-cloud-sun', 'Persistent low mood or loss of interest that affects daily life.',
        '<p>Depression is a common and serious mood disorder. Many effective treatments exist, including talk therapy and medication.</p><h2>Where ketamine-based care fits</h2><p>The FDA has approved esketamine nasal spray (Spravato) for certain adults with depression, including treatment-resistant depression, used under medical supervision in certified settings. Other forms of ketamine for depression are used off-label.</p>' . $ask . $box],
    'treatment-resistant-depression' => ['fa-solid fa-arrows-rotate', 'Depression that has not improved enough after trying standard treatments.',
        '<p>"Treatment-resistant depression" usually describes depression that has not responded adequately to at least two antidepressant treatments given at an adequate dose and duration.</p><h2>Where ketamine-based care fits</h2><p>Esketamine nasal spray (Spravato) is FDA-approved for adults with treatment-resistant depression and must be given in a certified healthcare setting with monitoring afterwards. IV ketamine for depression is off-label.</p>' . $ask . $box],
    'anxiety' => ['fa-solid fa-wind', 'Ongoing worry or fear that is hard to control.',
        '<p>Anxiety disorders are among the most common mental-health conditions. Therapy (such as CBT) and medications are established treatments.</p><h2>Where ketamine-based care fits</h2>' . $offLabel('anxiety disorders') . $ask . $box],
    'ptsd' => ['fa-solid fa-shield-heart', 'Lasting distress after a traumatic event.',
        '<p>Post-traumatic stress disorder can follow a frightening or shocking event. Trauma-focused psychotherapies and certain medications are established treatments.</p><h2>Where ketamine-based care fits</h2>' . $offLabel('PTSD') . $ask . $box],
    'chronic-pain' => ['fa-solid fa-person-walking-with-cane', 'Pain that lasts for months and affects daily life.',
        '<p>Chronic pain has many causes and is usually managed by a team using several approaches.</p><h2>Where ketamine-based care fits</h2><p>Ketamine is used as an anesthetic and in some hospital pain settings. Its use for long-term chronic pain conditions is off-label, and providers vary widely in how they use it.</p>' . $ask . $box],
    'ocd' => ['fa-solid fa-repeat', 'Unwanted repeated thoughts and behaviours.',
        '<p>Obsessive-compulsive disorder is commonly treated with exposure and response prevention (a form of CBT) and medication.</p><h2>Where ketamine-based care fits</h2>' . $offLabel('OCD') . $ask . $box],
    'bipolar-depression' => ['fa-solid fa-chart-line', 'Depressive episodes as part of bipolar disorder.',
        '<p>Bipolar disorder involves shifts in mood, energy and activity. Treatment usually includes mood-stabilising medication and therapy, managed by a specialist.</p><h2>Where ketamine-based care fits</h2>' . $offLabel('bipolar depression') . '<p>People with bipolar disorder should discuss any new treatment with the clinician who manages their condition.</p>' . $ask . $box],
    'postpartum-depression' => ['fa-solid fa-baby', 'Depression during pregnancy or after giving birth.',
        '<p>Perinatal depression is common and treatable. The FDA has approved specific medicines for postpartum depression, and therapy is also effective. Talk to your obstetric or mental-health clinician about approved options.</p><h2>Where ketamine-based care fits</h2>' . $offLabel('postpartum depression') . $ask . $box],
    'substance-use-support' => ['fa-solid fa-hand-holding-heart', 'Support for people affected by substance use.',
        '<p>Substance use disorders are treatable with evidence-based care, including medications for some disorders, counselling and peer support. The SAMHSA National Helpline (1-800-662-4357) offers free, confidential referrals.</p><h2>Where ketamine-based care fits</h2>' . $offLabel('substance use disorders') . $ask . $box],
    'end-of-life-distress' => ['fa-solid fa-dove', 'Emotional distress linked to serious or terminal illness.',
        '<p>Palliative and hospice teams support comfort, emotional wellbeing and quality of life for people with serious illness and their families.</p><h2>Where ketamine-based care fits</h2>' . $offLabel('end-of-life distress') . '<p>Any such care should be coordinated with the person\'s palliative care team.</p>' . $ask . $box],
];
