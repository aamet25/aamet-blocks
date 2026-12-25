<?php
/**
 * Donate Food System: private CPT (aamet_food_pledge), Food Pledges admin menu
 * with unread bubble, statuses (new / contacted / completed), read/unread,
 * quick Call / WhatsApp row buttons, admin-post endpoint (nonce + honeypot +
 * signed time-trap + 10-digit phone), wp_mail to both Trust addresses,
 * verbatim EN/TA/HI strings, and shared [aamet_donate_tabs] sub-nav.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Verbatim EN/TA/HI strings for Donate tabs & Donate Food page/form.
 */
function aamet_food_strings($lang = 'en') {
    $all = [
        'en' => [
            'tabMoney'      => 'Donate Money',
            'tabFood'       => 'Donate Food',
            'h1'            => 'Donate food',
            'heroLine'      => 'A full plate keeps a young musician learning.',
            'lead'          => 'Donate rice, pulses, oil, vegetables, fruits or milk — or fund a meal. We coordinate drop-off or pickup in Puducherry.',
            'kicker'        => 'Annadanam & Learner Nutrition',
            'cardHead'      => 'Pledge food items',
            'cardSub'       => 'No payment involved — we confirm by phone or WhatsApp within one working day.',
            'itemsLabel'    => 'What would you like to donate?',
            'items'         => [
                'rice'   => 'Rice',
                'pulses' => 'Pulses',
                'oil'    => 'Cooking oil',
                'veg'    => 'Vegetables',
                'fruits' => 'Fruits',
                'milk'   => 'Milk',
                'other'  => 'Other',
            ],
            'qtyLabel'      => 'Quantity',
            'unitLabel'     => 'Unit',
            'modeLabel'     => 'Handover preference',
            'modeDrop'      => 'Drop at the Trust',
            'modePickup'    => 'Request pickup (Puducherry)',
            'dateLabel'     => 'Preferred date (optional)',
            'nameLabel'     => 'Full name',
            'phoneLabel'    => 'Phone / WhatsApp',
            'noteLabel'     => 'Note (optional)',
            'submitBtn'     => 'Send pledge',
            'submitting'    => 'Sending…',
            'success'       => 'Pledge received — we will call or WhatsApp within one working day to confirm timing.',
            'errName'       => 'Please enter your full name.',
            'errPhone'      => 'Enter a valid 10-digit Indian mobile number.',
            'errItems'      => 'Please select at least one item.',
            'impKicker'     => 'Examples of food support',
            'impHead'       => 'Everyday staples that nourish learners',
            'impFoot'       => 'Examples — quantities confirmed by the Trust. [TBC]',
            'giveThis'      => 'Give this',
            'storyKicker'   => 'Stories of care & nourishment',
            'storyHead'     => 'Every meal is a lesson supported.',
            'storyPara'     => 'Fresh produce and dry staples keep our learners focused during long hours of Carnatic vocal, instrumental, and Braille music training. [TBC — Trust narrative]',
            'crossTitle'    => 'Prefer to fund a meal?',
            'crossBtn'      => 'Donate Money →',
            'faqHead'       => 'Questions food donors ask',
            'q1'            => 'What food items are accepted?',
            'a1'            => 'Dry staples (rice, pulses, cooking oil), sealed packs, and fresh vegetables, fruits or milk by arrangement. We cannot accept cooked or expired food.',
            'q2'            => 'How does pickup work?',
            'a2'            => 'Within Puducherry, we call or WhatsApp you within one working day to agree on a convenient pickup or drop-off time.',
            'q3'            => 'Can I fund a meal instead of donating items?',
            'a3'            => 'Yes — switch to the Donate Money tab to contribute online via UPI, Bank transfer, or Card / Net banking.',
            'q4'            => 'Will I receive an acknowledgement or 80G receipt?',
            'a4'            => 'A food acknowledgement letter is issued on request. Section 80G tax receipts apply only to monetary donations.',
        ],
        'ta' => [
            'tabMoney'      => 'பண அன்பளிப்பு',
            'tabFood'       => 'உணவு அன்பளிப்பு',
            'h1'            => 'உணவு அன்பளிப்பு',
            'heroLine'      => 'நிறைந்த உணவுத் தட்டு இளம் இசைக் கலைஞரின் கற்றலைக் காக்கும்.',
            'lead'          => 'அரிசி, பருப்பு, எண்ணெய், காய்கறிகள், பழங்கள் அல்லது பால் வழங்குங்கள் — அல்லது ஒரு வேளை உணவிற்கு உதவுங்கள். புதுச்சேரியில் கொண்டு வரவோ பெறவோ ஒருங்கிணைக்கிறோம்.',
            'kicker'        => 'அன்னதானம் & மாணவர் ஊட்டச்சத்து',
            'cardHead'      => 'உணவுப் பொருட்கள் வழங்க',
            'cardSub'       => 'கட்டணம் ஏதுமில்லை — ஒரு வேலை நாளில் தொலைபேசி அல்லது WhatsApp மூலம் உறுதி செய்வோம்.',
            'itemsLabel'    => 'என்ன வழங்க விரும்புகிறீர்கள்?',
            'items'         => [
                'rice'   => 'அரிசி',
                'pulses' => 'பருப்பு',
                'oil'    => 'சமையல் எண்ணெய்',
                'veg'    => 'காய்கறிகள்',
                'fruits' => 'பழங்கள்',
                'milk'   => 'பால்',
                'other'  => 'மற்றவை',
            ],
            'qtyLabel'      => 'அளவு',
            'unitLabel'     => 'அலகு',
            'modeLabel'     => 'வழங்கும் முறை',
            'modeDrop'      => 'அறக்கட்டளையில் கொண்டு வருகிறேன்',
            'modePickup'    => 'எடுத்துச் செல்லக் கோரு (புதுச்சேரி)',
            'dateLabel'     => 'விருப்பமான தேதி (விருப்பம்)',
            'nameLabel'     => 'முழு பெயர்',
            'phoneLabel'    => 'தொலைபேசி / WhatsApp',
            'noteLabel'     => 'குறிப்பு (விருப்பம்)',
            'submitBtn'     => 'வாக்குறுதியை அனுப்பு',
            'submitting'    => 'அனுப்புகிறது…',
            'success'       => 'வாக்குறுதி பெறப்பட்டது — ஒரு வேலை நாளில் தொலைபேசி அல்லது WhatsApp மூலம் நேரத்தை உறுதி செய்வோம்.',
            'errName'       => 'உங்கள் முழு பெயரை உள்ளிடவும்.',
            'errPhone'      => 'சரியான 10-இலக்க கைபேசி எண்ணை உள்ளிடவும்.',
            'errItems'      => 'குறைந்தது ஒரு பொருளைத் தேர்ந்தெடுக்கவும்.',
            'impKicker'     => 'உணவு ஆதரவு எடுத்துக்காட்டுகள்',
            'impHead'       => 'மாணவர்களுக்கு சக்தியளிக்கும் அன்றாடப் பொருட்கள்',
            'impFoot'       => 'எடுத்துக்காட்டுகள் — அளவுகளை அறக்கட்டளை உறுதிப்படுத்தும். [TBC]',
            'giveThis'      => 'இதை வழங்கு',
            'storyKicker'   => 'அக்கறை & ஊட்டச்சத்து கதைகள்',
            'storyHead'     => 'ஒவ்வொரு உணவும் ஒரு பாடத்திற்குத் துணை.',
            'storyPara'     => 'புதிய காய்கறிகளும் உலர் தானியங்களும் மாணவர்களின் கர்நாடக இசை மற்றும் பிரெயில் பயிற்சிக்கு உதவுகின்றன. [TBC — Trust narrative]',
            'crossTitle'    => 'பொருளுக்குப் பதில் உணவிற்கு நிதியளிக்கலாமா?',
            'crossBtn'      => 'பண அன்பளிப்பு →',
            'faqHead'       => 'உணவு நன்கொடையாளர்கள் கேட்கும் கேள்விகள்',
            'q1'            => 'எந்த உணவுப் பொருட்கள் ஏற்றுக்கொள்ளப்படும்?',
            'a1'            => 'உலர் தானியங்கள் (அரிசி, பருப்பு, எண்ணெய்), சீல் செய்யப்பட்ட பாக்கெட்டுகள், ஏற்பாட்டின்படி புதிய காய்கறி/பழம்/பால். சமைத்த அல்லது காலாவதியான உணவு ஏற்றுக்கொள்ளப்படாது.',
            'q2'            => 'எடுத்துச் செல்லும் (pickup) முறை எப்படி?',
            'a2'            => 'புதுச்சேரிக்குள், ஒரு வேலை நாளில் தொலைபேசி அல்லது WhatsApp மூலம் தொடர்பு கொண்டு வசதியான நேரத்தை உறுதி செய்வோம்.',
            'q3'            => 'பொருட்களுக்குப் பதில் உணவிற்கு பணம் அளிக்கலாமா?',
            'a3'            => 'ஆம் — பண அன்பளிப்பு தாவலுக்குச் சென்று UPI, வங்கி பரிமாற்றம் அல்லது அட்டை வழியாக உதவலாம்.',
            'q4'            => 'ஒப்புகைக் கடிதம் அல்லது 80G ரசீது கிடைக்குமா?',
            'a4'            => 'கோரிக்கையின் பேரில் உணவு ஒப்புகைக் கடிதம் வழங்கப்படும். 80G வரி விலக்கு ரசீதுகள் பண நன்கொடைகளுக்கு மட்டுமே.',
        ],
        'hi' => [
            'tabMoney'      => 'धन दान',
            'tabFood'       => 'भोजन दान',
            'h1'            => 'भोजन दान',
            'heroLine'      => 'भरी थाली युवा संगीतकार की पढ़ाई जारी रखती है।',
            'lead'          => 'चावल, दाल, तेल, सब्ज़ियाँ, फल या दूध दान करें — या भोजन हेतु राशि दें। हम पुदुच्चेरी में ड्रॉप-ऑफ़ या पिकअप समन्वय करते हैं।',
            'kicker'        => 'अन्नदान एवं शिक्षार्थी पोषण',
            'cardHead'      => 'भोजन सामग्री का संकल्प लें',
            'cardSub'       => 'कोई भुगतान नहीं — हम एक कार्य दिवस में फ़ोन या WhatsApp से समय की पुष्टि करेंगे।',
            'itemsLabel'    => 'आप क्या दान करना चाहते हैं?',
            'items'         => [
                'rice'   => 'चावल',
                'pulses' => 'दालें',
                'oil'    => 'खाना पकाने का तेल',
                'veg'    => 'सब्ज़ियाँ',
                'fruits' => 'फल',
                'milk'   => 'दूध',
                'other'  => 'अन्य',
            ],
            'qtyLabel'      => 'मात्रा',
            'unitLabel'     => 'इकाई',
            'modeLabel'     => 'देने का माध्यम',
            'modeDrop'      => 'ट्रस्ट पर पहुँचाएँगे',
            'modePickup'    => 'पिकअप का अनुरोध (पुदुच्चेरी)',
            'dateLabel'     => 'पसंदीदा तिथि (वैकल्पिक)',
            'nameLabel'     => 'पूरा नाम',
            'phoneLabel'    => 'फ़ोन / WhatsApp',
            'noteLabel'     => 'टिप्पणी (वैकल्पिक)',
            'submitBtn'     => 'संकल्प भेजें',
            'submitting'    => 'भेजा जा रहा है…',
            'success'       => 'संकल्प प्राप्त — समय की पुष्टि के लिए हम एक कार्य दिवस में फ़ोन या WhatsApp करेंगे।',
            'errName'       => 'कृपया अपना पूरा नाम दर्ज करें।',
            'errPhone'      => 'सही 10 अंकों का मोबाइल नंबर दर्ज करें।',
            'errItems'      => 'कृपया कम से कम एक वस्तु चुनें।',
            'impKicker'     => 'भोजन सहायता उदाहरण',
            'impHead'       => 'शिक्षार्थियों को पोषण देने वाली दैनिक सामग्री',
            'impFoot'       => 'उदाहरण — मात्रा ट्रस्ट द्वारा पुष्ट। [TBC]',
            'giveThis'      => 'यह दान करें',
            'storyKicker'   => 'देखभाल एवं पोषण की कहानियाँ',
            'storyHead'     => 'हर भोजन एक पाठ का समर्थन है।',
            'storyPara'     => 'ताज़ी सब्ज़ियाँ और सूखा राशन लंबे संगीत व ब्रेल प्रशिक्षण सत्रों में शिक्षार्थियों की ऊर्जा बनाए रखते हैं। [TBC — Trust narrative]',
            'crossTitle'    => 'सामग्री के बजाय भोजन राशि देना चाहेंगे?',
            'crossBtn'      => 'धन दान →',
            'faqHead'       => 'भोजन दाताओं के प्रश्न',
            'q1'            => 'कौन सी खाद्य सामग्री स्वीकार्य है?',
            'a1'            => 'सूखा राशन (चावल, दाल, तेल), सीलबंद पैक और समन्वय से ताज़ी सब्ज़ियाँ, फल या दूध। पका हुआ या समय-समाप्त भोजन स्वीकार्य नहीं है।',
            'q2'            => 'पिकअप कैसे काम करता है?',
            'a2'            => 'पुदुच्चेरी में, हम एक कार्य दिवस के भीतर फ़ोन या WhatsApp से सुविधाजनक समय तय करते हैं।',
            'q3'            => 'क्या मैं सामग्री के बजाय भोजन हेतु राशि दे सकता हूँ?',
            'a3'            => 'हाँ — धन दान टैब पर जाकर UPI, बैंक ट्रांसफर या कार्ड से योगदान दें।',
            'q4'            => 'क्या मुझे पावती या 80G रसीद मिलेगी?',
            'a4'            => 'अनुरोध पर भोजन पावती पत्र जारी किया जाता है। 80G कर रसीदें केवल धन दान पर लागू होती हैं।',
        ],
    ];
    return $all[$lang] ?? $all['en'];
}

/**
 * Verbatim EN/TA/HI strings for Donate Pooja items page/form & Tab 3.
 */
function aamet_pooja_strings($lang = 'en') {
    $all = [
        'en' => [
            'tabPooja'    => 'Donate Pooja items',
            'h1'          => 'Donate pooja items',
            'heroLine'    => 'Light a lamp for every learner.',
            'lead'        => 'Donate camphor, incense, lamp oil, ghee, wicks, flowers, turmeric–kumkum or fruits for the Trust\'s daily pooja and festival days — we coordinate drop-off or pickup in Puducherry.',
            'kicker'      => 'Daily Pooja & Festival Offerings',
            'cardHead'    => 'Your pooja pledge',
            'items'       => [
                'coconut'  => 'Coconut',
                'camphor'  => 'Camphor',
                'incense'  => 'Incense sticks',
                'oil'      => 'Lamp oil',
                'ghee'     => 'Ghee',
                'wicks'    => 'Cotton wicks',
                'flowers'  => 'Flowers & garlands',
                'turmeric' => 'Turmeric & kumkum',
                'betel'    => 'Betel leaves & nuts',
                'fruits'   => 'Fruits',
                'other'    => 'Other',
            ],
            'units'       => [
                'pieces' => 'pieces',
                'kg'     => 'kg',
                'L'      => 'L',
                'packs'  => 'packs',
                'sets'   => 'sets',
            ],
            'impKicker'   => 'Examples of pooja offerings',
            'impHead'     => 'Sacred essentials for daily prayers & festivals',
            'impFoot'     => 'Examples — quantities confirmed by the Trust. [TBC]',
            'storyKicker' => 'Tradition & devotion',
            'storyHead'   => 'Every offering becomes a blessing shared.',
            'storyPara'   => 'Daily deepam and Guru Pooja observances anchor the spiritual rhythm of music learning at the Trust. [TBC — Trust narrative]',
            'crossTitle'  => 'Prefer to fund a pooja?',
            'crossBtn'    => 'Donate Money →',
            'faqHead'     => 'Questions about pooja item donations',
            'q1'          => 'What pooja items are accepted?',
            'a1'          => 'Sealed and fresh offerings such as camphor, incense, lamp oil, ghee, wicks, flowers, fruits, and turmeric–kumkum. Brass lamps or vessels by prior arrangement. No expired or opened packs.',
            'q2'          => 'How do drop-off and pickup work?',
            'a2'          => 'Drop off during office hours or request pickup within Puducherry. We confirm timing by phone or WhatsApp within one working day.',
            'q3'          => 'Can I fund a pooja instead of donating items?',
            'a3'          => 'Yes — switch to the Donate Money tab to contribute online via UPI, Bank transfer, or Card / Net banking.',
            'q4'          => 'Will I receive an acknowledgement or 80G receipt?',
            'a4'          => 'An acknowledgement letter is issued on request. Section 80G tax receipts apply only to monetary donations.',
        ],
        'ta' => [
            'tabPooja'    => 'பூஜை பொருள் அன்பளிப்பு',
            'h1'          => 'பூஜை பொருட்கள் அன்பளிப்பு',
            'heroLine'    => 'ஒவ்வொரு மாணவருக்கும் ஒரு விளக்கு ஏற்றுங்கள்.',
            'lead'        => 'அறக்கட்டளையின் தினசரி பூஜைக்கும் விழா நாட்களுக்கும் கற்பூரம், ஊதுபத்தி, விளக்கு எண்ணெய், நெய், திரி, மலர்கள், மஞ்சள்–குங்குமம் அல்லது பழங்கள் அன்பளியுங்கள் — புதுச்சேரியில் கொண்டு வந்து கொடுக்க அல்லது எடுத்துச் செல்ல நாங்கள் ஒருங்கிணைக்கிறோம்.',
            'kicker'      => 'தினசரி பூஜை & விழா காணிக்கைகள்',
            'cardHead'    => 'உங்கள் பூஜை பொருள் அன்பளிப்பு',
            'items'       => [
                'coconut'  => 'தேங்காய்',
                'camphor'  => 'கற்பூரம்',
                'incense'  => 'ஊதுபத்தி',
                'oil'      => 'விளக்கு எண்ணெய்',
                'ghee'     => 'நெய்',
                'wicks'    => 'பஞ்சு திரி',
                'flowers'  => 'மலர்கள் & மாலை',
                'turmeric' => 'மஞ்சள் & குங்குமம்',
                'betel'    => 'வெற்றிலை & பாக்கு',
                'fruits'   => 'பழங்கள்',
                'other'    => 'மற்றவை',
            ],
            'units'       => [
                'pieces' => 'எண்ணிக்கை',
                'kg'     => 'கிலோ',
                'L'      => 'லிட்டர்',
                'packs'  => 'பாக்கெட்டுகள்',
                'sets'   => 'தொகுப்புகள்',
            ],
            'impKicker'   => 'பூஜை காணிக்கை எடுத்துக்காட்டுகள்',
            'impHead'     => 'தினசரி வழிபாட்டிற்கும் விழாக்களுக்குமான பொருட்கள்',
            'impFoot'     => 'எடுத்துக்காட்டுகள் — அளவுகளை அறக்கட்டளை உறுதிப்படுத்தும். [TBC]',
            'storyKicker' => 'மரபு & பக்தி',
            'storyHead'   => 'ஒவ்வொரு காணிக்கையும் பகிரப்பட்ட அருளாகிறது.',
            'storyPara'   => 'தினசரி தீபமும் குரு பூஜையும் அறக்கட்டளையின் இசைக் கற்றலுக்கு ஆன்மிக அடித்தளமாக அமைகின்றன. [TBC — Trust narrative]',
            'crossTitle'  => 'பூஜைக்கு நிதி அளிக்க விரும்புகிறீர்களா?',
            'crossBtn'    => 'பண அன்பளிப்பு →',
            'faqHead'     => 'பூஜை பொருள் அன்பளிப்பு கேள்விகள்',
            'q1'          => 'எந்த பூஜை பொருட்கள் ஏற்றுக்கொள்ளப்படும்?',
            'a1'          => 'சீல் செய்யப்பட்ட மற்றும் புதிய பொருட்கள் (கற்பூரம், ஊதுபத்தி, எண்ணெய், நெய், திரி, மலர்கள், பழங்கள், மஞ்சள்–குங்குமம்). பித்தளை விளக்குகள்/பாத்திரங்கள் முன் ஏற்பாட்டுடன். காலாவதியான அல்லது திறந்த பாக்கெட்டுகள் வேண்டாம்.',
            'q2'          => 'கொண்டு கொடுப்பது மற்றும் எடுத்துச் செல்வது எப்படி?',
            'a2'          => 'அலுவலக நேரத்தில் கொண்டு கொடுக்கலாம் அல்லது புதுச்சேரியில் எடுத்துச் செல்லக் கோரலாம். ஒரு வேலை நாளில் தொலைபேசி/WhatsApp மூலம் உறுதி செய்வோம்.',
            'q3'          => 'பொருட்களுக்குப் பதில் பூஜைக்கு நிதி அளிக்கலாமா?',
            'a3'          => 'ஆம் — பண அன்பளிப்பு தாவலுக்குச் சென்று UPI, வங்கி பரிமாற்றம் அல்லது அட்டை வழியாக உதவலாம்.',
            'q4'          => 'ஒப்புகைக் கடிதம் அல்லது 80G ரசீது கிடைக்குமா?',
            'a4'          => 'கோரிக்கையின் பேரில் ஒப்புகைக் கடிதம் வழங்கப்படும். 80G வரி விலக்கு ரசீதுகள் பண நன்கொடைகளுக்கு மட்டுமே.',
        ],
        'hi' => [
            'tabPooja'    => 'पूजा सामग्री दान',
            'h1'          => 'पूजा सामग्री दान',
            'heroLine'    => 'हर विद्यार्थी के लिए एक दीप जलाएँ.',
            'lead'        => 'ट्रस्ट की दैनिक पूजा व उत्सव दिव्यों के लिए कपूर, अगरबत्ती, दीपक तेल, घी, बत्ती, फूल, हल्दी–कुमकुम या फल दान करें — पुडुचेरी में ड्रॉप-ऑफ या पिकअप हम समन्वित करते हैं.',
            'kicker'      => 'दैनिक पूजा एवं उत्सव अर्पण',
            'cardHead'    => 'आपका पूजा सामग्री संकल्प',
            'items'       => [
                'coconut'  => 'नारियल',
                'camphor'  => 'कपूर',
                'incense'  => 'अगरबत्ती',
                'oil'      => 'दीपक तेल',
                'ghee'     => 'घी',
                'wicks'    => 'बत्ती',
                'flowers'  => 'फूल व माला',
                'turmeric' => 'हल्दी व कुमकुम',
                'betel'    => 'पान व सुपारी',
                'fruits'   => 'फल',
                'other'    => 'अन्य',
            ],
            'units'       => [
                'pieces' => 'नग',
                'kg'     => 'किग्रा',
                'L'      => 'लीटर',
                'packs'  => 'पैक',
                'sets'   => 'सेट',
            ],
            'impKicker'   => 'पूजा अर्पण उदाहरण',
            'impHead'     => 'दैनिक प्रार्थना व उत्सव की पवित्र सामग्री',
            'impFoot'     => 'उदाहरण — मात्रा ट्रस्ट द्वारा पुष्ट। [TBC]',
            'storyKicker' => 'परंपरा एवं भक्ति',
            'storyHead'   => 'हर अर्पण साझा आशीर्वाद बनता है.',
            'storyPara'   => 'दैनिक दीपम और गुरु पूजा ट्रस्ट में संगीत शिक्षा की आध्यात्मिक लय को जीवित रखते हैं। [TBC — Trust narrative]',
            'crossTitle'  => 'पूजा के लिए धन देना चाहेंगे?',
            'crossBtn'    => 'धन दान →',
            'faqHead'     => 'पूजा सामग्री दान के प्रश्न',
            'q1'          => 'कौन सी पूजा सामग्री स्वीकार्य है?',
            'a1'          => 'सीलबंद व ताज़ी सामग्री जैसे कपूर, अगरबत्ती, तेल, घी, बत्ती, फूल, फल व हल्दी–कुमकुम। पीतल के दीप/बर्तन पूर्व समन्वय से। खुले या समय-समाप्त पैक स्वीकार्य नहीं।',
            'q2'          => 'ड्रॉप-ऑफ़ और पिकअप कैसे होता है?',
            'a2'          => 'कार्यालय समय में पहुँचाएँ या पुडुचेरी में पिकअप का अनुरोध करें। एक कार्य दिवस में फ़ोन या WhatsApp से समय तय होगा।',
            'q3'          => 'क्या मैं सामग्री के बजाय पूजा हेतु धन दे सकता हूँ?',
            'a3'          => 'हाँ — धन दान टैब पर जाकर UPI, बैंक ट्रांसफर या कार्ड से योगदान दें।',
            'q4'          => 'क्या मुझे पावती या 80G रसीद मिलेगी?',
            'a4'          => 'अनुरोध पर पावती पत्र जारी किया जाता है। 80G कर रसीदें केवल धन दान पर लागू होती हैं।',
        ],
    ];
    return $all[$lang] ?? $all['en'];
}

/**
 * Shared sub-nav tab bar shortcode: [aamet_donate_tabs active="money|food|pooja"].
 */
add_shortcode('aamet_donate_tabs', function ($atts) {
    $atts   = shortcode_atts(['active' => 'money'], $atts, 'aamet_donate_tabs');
    $active = in_array($atts['active'], ['money', 'food', 'pooja'], true) ? $atts['active'] : 'money';
    $lang   = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
    $f_str  = aamet_food_strings($lang);
    $p_str  = aamet_pooja_strings($lang);

    $parent_slug = $lang === 'en' ? 'donate' : ('donate-' . $lang);
    $money_pg    = get_page_by_path($parent_slug);
    $money_url   = ($money_pg instanceof WP_Post) ? get_permalink($money_pg->ID) : home_url($lang === 'en' ? '/donate/' : "/{$lang}/{$parent_slug}/");
    $food_path   = $parent_slug . '/' . ($lang === 'en' ? 'food' : "food-{$lang}");
    $food_pg     = get_page_by_path($food_path);
    $food_url    = ($food_pg instanceof WP_Post) ? get_permalink($food_pg->ID) : home_url($lang === 'en' ? '/donate/food/' : "/{$lang}/{$food_path}/");
    $pooja_path  = $parent_slug . '/' . ($lang === 'en' ? 'pooja-items' : "pooja-items-{$lang}");
    $pooja_pg    = get_page_by_path($pooja_path);
    $pooja_url   = ($pooja_pg instanceof WP_Post) ? get_permalink($pooja_pg->ID) : home_url($lang === 'en' ? '/donate/pooja-items/' : "/{$lang}/{$pooja_path}/");

    ob_start();
    ?>
    <div class="dn-tabs-bar">
      <div class="wrap">
        <nav class="tabs dn-tabs" aria-label="Donate options">
          <a class="tab" href="<?php echo esc_url($money_url); ?>" aria-selected="<?php echo $active === 'money' ? 'true' : 'false'; ?>"><?php echo esc_html($f_str['tabMoney']); ?></a>
          <a class="tab" href="<?php echo esc_url($food_url); ?>" aria-selected="<?php echo $active === 'food' ? 'true' : 'false'; ?>"><?php echo esc_html($f_str['tabFood']); ?></a>
          <a class="tab" href="<?php echo esc_url($pooja_url); ?>" aria-selected="<?php echo $active === 'pooja' ? 'true' : 'false'; ?>"><?php echo esc_html($p_str['tabPooja']); ?></a>
        </nav>
      </div>
    </div>
    <?php
    return (string) ob_get_clean();
});

/**
 * Register private CPT: aamet_food_pledge.
 */
add_action('init', function () {
    register_post_type('aamet_food_pledge', [
        'labels' => [
            'name'          => __('Food Pledges', 'aamet-blocks'),
            'singular_name' => __('Food Pledge', 'aamet-blocks'),
            'edit_item'     => __('View Food Pledge', 'aamet-blocks'),
            'view_item'     => __('View Food Pledge', 'aamet-blocks'),
            'not_found'     => __('No food pledges yet.', 'aamet-blocks'),
        ],
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'has_archive'         => false,
        'show_ui'             => true,
        'show_in_menu'        => false,
        'supports'            => ['title'],
        'capabilities'        => [
            'edit_post'          => 'manage_options',
            'read_post'          => 'manage_options',
            'delete_post'        => 'manage_options',
            'edit_posts'         => 'manage_options',
            'edit_others_posts'  => 'manage_options',
            'publish_posts'      => 'manage_options',
            'read_private_posts' => 'manage_options',
            'create_posts'       => 'do_not_allow',
        ],
        'map_meta_cap'        => false,
    ]);
});

function aamet_count_unread_food_pledges() {
    $ids = get_posts([
        'post_type'      => 'aamet_food_pledge',
        'post_status'    => 'private',
        'posts_per_page' => -1,
        'meta_key'       => '_aamet_read',
        'meta_value'     => '0',
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ]);
    return count($ids);
}

add_action('admin_menu', function () {
    $unread = aamet_count_unread_food_pledges();
    $badge  = $unread > 0 ? ' <span class="awaiting-mod">' . (int) $unread . '</span>' : '';
    add_menu_page(
        __('Donation Pledges', 'aamet-blocks'),
        __('Donation Pledges', 'aamet-blocks') . $badge,
        'manage_options',
        'edit.php?post_type=aamet_food_pledge',
        '',
        'dashicons-carrot',
        31
    );
});

/**
 * Handle Food Pledge submission (admin_post + nopriv). Supports JS fetch & noscript POST.
 */
function aamet_handle_food_pledge_post() {
    $is_ajax = !empty($_POST['aamet_ajax']);
    $fail = static function ($msg, $code = 400) use ($is_ajax) {
        if ($is_ajax) {
            wp_send_json_error(['message' => $msg], $code);
        }
        $ref = wp_get_referer() ?: home_url('/donate/food/');
        wp_safe_redirect(add_query_arg('pledge_err', rawurlencode($msg), $ref));
        exit;
    };

    $nonce_val = isset($_POST['aamet_nonce']) ? sanitize_text_field(wp_unslash($_POST['aamet_nonce'])) : '';
    if (!wp_verify_nonce($nonce_val, 'aamet_food_pledge_nonce')) {
        $fail('Invalid security token. Please reload the page and try again.', 403);
    }

    // Honeypot
    if (trim((string) wp_unslash($_POST['aamet_hp'] ?? '')) !== '') {
        $fail('Submission blocked.', 400);
    }

    // Signed time-trap (>= 2s)
    $ts  = isset($_POST['aamet_ts']) ? absint($_POST['aamet_ts']) : 0;
    $sig = isset($_POST['aamet_sig']) ? sanitize_text_field(wp_unslash($_POST['aamet_sig'])) : '';
    $exp = $ts > 0 ? wp_hash('aamet_food_' . $ts) : '';
    if ($ts <= 0 || !$sig || !hash_equals($exp, $sig) || (time() - $ts) < 2) {
        $fail('Please wait a moment before submitting.', 400);
    }

    $lang = isset($_POST['lang']) ? sanitize_key(wp_unslash($_POST['lang'])) : 'en';
    if (!in_array($lang, ['en', 'ta', 'hi'], true)) $lang = 'en';
    $kind = (isset($_POST['kind']) && $_POST['kind'] === 'pooja') ? 'pooja' : 'food';
    $f_str = aamet_food_strings($lang);
    $p_str = $kind === 'pooja' ? aamet_pooja_strings($lang) : [];
    $str   = $kind === 'pooja' ? array_merge($f_str, $p_str) : $f_str;

    $raw_items = isset($_POST['items']) ? (array) wp_unslash($_POST['items']) : [];
    $items = array_values(array_filter(array_map('sanitize_key', $raw_items)));
    $qty   = isset($_POST['qty']) ? trim(sanitize_text_field(wp_unslash($_POST['qty']))) : '';
    $unit  = isset($_POST['unit']) ? sanitize_text_field(wp_unslash($_POST['unit'])) : 'kg';
    if (!in_array($unit, ['pieces', 'kg', 'L', 'packs', 'sets'], true)) $unit = 'kg';
    $mode  = isset($_POST['handover']) && $_POST['handover'] === 'pickup' ? 'pickup' : 'drop';
    $date  = isset($_POST['pref_date']) ? trim(sanitize_text_field(wp_unslash($_POST['pref_date']))) : '';
    $name  = isset($_POST['name']) ? trim(sanitize_text_field(wp_unslash($_POST['name']))) : '';
    $phone = isset($_POST['phone']) ? trim(sanitize_text_field(wp_unslash($_POST['phone']))) : '';
    $note  = isset($_POST['note']) ? trim(sanitize_textarea_field(wp_unslash($_POST['note']))) : '';

    if (empty($items)) {
        $fail($str['errItems'], 400);
    }
    if ($name === '') {
        $fail($str['errName'], 400);
    }
    $d = preg_replace('/\D+/', '', $phone);
    if (strlen($d) === 11 && strpos($d, '0') === 0) $d = substr($d, 1);
    elseif (strlen($d) === 12 && strpos($d, '91') === 0) $d = substr($d, 2);
    if (!preg_match('/^[6-9]\d{9}$/', $d)) {
        $fail($str['errPhone'], 400);
    }

    $item_labels = array_map(static function ($k) use ($str) {
        return $str['items'][$k] ?? ucfirst($k);
    }, $items);
    $now_str = wp_date('Y-m-d H:i:s T');

    $pid = wp_insert_post([
        'post_type'   => 'aamet_food_pledge',
        'post_status' => 'private',
        'post_title'  => $name . ' — ' . implode(', ', $item_labels),
    ]);
    if (!$pid || is_wp_error($pid)) {
        $fail('Could not save food pledge.', 500);
    }

    update_post_meta($pid, '_aamet_read', '0');
    update_post_meta($pid, '_aamet_pledge_kind', $kind);
    update_post_meta($pid, '_aamet_fp_status', 'new');
    update_post_meta($pid, '_aamet_fp_items', implode(', ', $items));
    update_post_meta($pid, '_aamet_fp_items_label', implode(', ', $item_labels));
    update_post_meta($pid, '_aamet_fp_qty', $qty);
    update_post_meta($pid, '_aamet_fp_unit', $unit);
    update_post_meta($pid, '_aamet_fp_mode', $mode);
    update_post_meta($pid, '_aamet_fp_date', $date);
    update_post_meta($pid, '_aamet_fp_name', $name);
    update_post_meta($pid, '_aamet_fp_phone', $d);
    update_post_meta($pid, '_aamet_fp_note', $note);
    update_post_meta($pid, '_aamet_fp_lang', $lang);
    update_post_meta($pid, '_aamet_fp_at', $now_str);

    // Notify both Trust email addresses
    $ct = function_exists('aamet_get_contact') ? aamet_get_contact() : [];
    $to = sanitize_email($ct['email1'] ?? 'aamet2025@gmail.com');
    $cc = sanitize_email($ct['email2'] ?? 'aamtms@gmail.com');
    $headers = ['Content-Type: text/plain; charset=UTF-8'];
    if ($cc && $cc !== $to) {
        $headers[] = 'Cc: ' . $cc;
    }
    $kind_lbl = $kind === 'pooja' ? 'Pooja items' : 'Food';
    $subj = "New {$kind_lbl} pledge — {$name}";
    $body = implode("\n", [
        "New {$kind_lbl} donation pledge received on the website:",
        '',
        'Kind: ' . $kind_lbl,
        'Donor: ' . $name,
        'Phone / WhatsApp: ' . $d,
        'Items: ' . implode(', ', $item_labels),
        'Quantity: ' . ($qty !== '' ? "{$qty} {$unit}" : '(not specified)'),
        'Handover: ' . ($mode === 'pickup' ? 'Request pickup (Puducherry)' : 'Drop at the Trust'),
        'Preferred date: ' . ($date ?: '(not specified)'),
        'Note: ' . ($note ?: '(none)'),
        'Language: ' . strtoupper($lang),
        'Received: ' . $now_str,
        '',
        'View in WordPress Admin: ' . admin_url('post.php?post=' . $pid . '&action=edit'),
    ]);
    $mailed = $to ? (bool) wp_mail($to, $subj, $body, $headers) : false;

    if (!$is_ajax) {
        $ref = wp_get_referer() ?: home_url('/donate/food/');
        wp_safe_redirect(add_query_arg('pledge_sent', '1', $ref));
        exit;
    }

    wp_send_json_success([
        'id'      => $pid,
        'mailed'  => $mailed,
        'message' => $str['success'],
    ]);
}
add_action('admin_post_nopriv_aamet_food_pledge', 'aamet_handle_food_pledge_post');
add_action('admin_post_aamet_food_pledge', 'aamet_handle_food_pledge_post');

/**
 * Admin List Columns, Quick Call/WhatsApp Actions & Status Badges.
 */
add_filter('manage_aamet_food_pledge_posts_columns', function ($cols) {
    return [
        'cb'            => $cols['cb'] ?? '',
        'title'         => __('Donor & Items', 'aamet-blocks'),
        'aamet_fp_kind' => __('Kind', 'aamet-blocks'),
        'aamet_fp_qty'  => __('Qty', 'aamet-blocks'),
        'aamet_fp_mode' => __('Handover', 'aamet-blocks'),
        'aamet_fp_tel'  => __('Call / WhatsApp', 'aamet-blocks'),
        'aamet_fp_stat' => __('Status', 'aamet-blocks'),
        'date'          => __('Received', 'aamet-blocks'),
    ];
});

add_action('manage_aamet_food_pledge_posts_custom_column', function ($col, $post_id) {
    if ($col === 'aamet_fp_kind') {
        $k = (string) (get_post_meta($post_id, '_aamet_pledge_kind', true) ?: 'food');
        $bg = $k === 'pooja' ? '#fef3c7;color:#92400e' : '#e0f2fe;color:#075985';
        echo '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;background:' . $bg . '">' . esc_html($k === 'pooja' ? 'Pooja items' : 'Food') . '</span>';
    } elseif ($col === 'aamet_fp_qty') {
        $q = get_post_meta($post_id, '_aamet_fp_qty', true);
        $u = get_post_meta($post_id, '_aamet_fp_unit', true);
        echo esc_html($q !== '' ? "{$q} {$u}" : '—');
    } elseif ($col === 'aamet_fp_mode') {
        echo get_post_meta($post_id, '_aamet_fp_mode', true) === 'pickup' ? 'Pickup' : 'Drop-off';
    } elseif ($col === 'aamet_fp_tel') {
        $p = preg_replace('/\D+/', '', (string) get_post_meta($post_id, '_aamet_fp_phone', true));
        if ($p !== '') {
            $wa = strlen($p) === 10 ? ('91' . $p) : $p;
            echo '<a class="button button-small" href="tel:+91' . esc_attr(substr($p, -10)) . '">Call</a> ';
            echo '<a class="button button-small" href="https://wa.me/' . esc_attr($wa) . '" target="_blank" rel="noopener">WhatsApp</a>';
        }
    } elseif ($col === 'aamet_fp_stat') {
        $st = (string) (get_post_meta($post_id, '_aamet_fp_status', true) ?: 'new');
        $map = [
            'new'       => ['New', '#dbeafe', '#1e40af'],
            'contacted' => ['Contacted', '#fef3c7', '#92400e'],
            'completed' => ['Completed', '#dcfce7', '#166534'],
        ];
        $i = $map[$st] ?? $map['new'];
        echo '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;background:' . $i[1] . ';color:' . $i[2] . '">' . esc_html($i[0]) . '</span>';
    }
}, 10, 2);

add_action('add_meta_boxes', function () {
    add_meta_box('aamet_fp_detail', __('Food Pledge Details', 'aamet-blocks'), 'aamet_render_food_pledge_metabox', 'aamet_food_pledge', 'normal', 'high');
});

add_action('load-post.php', function () {
    if (!is_admin() || !current_user_can('manage_options')) return;
    $pid = isset($_GET['post']) ? absint($_GET['post']) : 0;
    if ($pid > 0 && get_post_type($pid) === 'aamet_food_pledge') {
        update_post_meta($pid, '_aamet_read', '1');
    }
});

function aamet_render_food_pledge_metabox($post) {
    wp_nonce_field('aamet_fp_save', 'aamet_fp_nonce');
    $pid   = $post->ID;
    $name  = get_post_meta($pid, '_aamet_fp_name', true);
    $phone = get_post_meta($pid, '_aamet_fp_phone', true);
    $items = get_post_meta($pid, '_aamet_fp_items_label', true) ?: get_post_meta($pid, '_aamet_fp_items', true);
    $qty   = get_post_meta($pid, '_aamet_fp_qty', true);
    $unit  = get_post_meta($pid, '_aamet_fp_unit', true);
    $mode  = get_post_meta($pid, '_aamet_fp_mode', true);
    $date  = get_post_meta($pid, '_aamet_fp_date', true);
    $note  = get_post_meta($pid, '_aamet_fp_note', true);
    $st    = get_post_meta($pid, '_aamet_fp_status', true) ?: 'new';
    $kind  = get_post_meta($pid, '_aamet_pledge_kind', true) ?: 'food';
    $at    = get_post_meta($pid, '_aamet_fp_at', true) ?: $post->post_date;
    $wa    = strlen($phone) === 10 ? ('91' . $phone) : $phone;
    ?>
    <table class="form-table" role="presentation">
      <tr><th>Kind</th><td><strong><?php echo esc_html($kind === 'pooja' ? 'Pooja items' : 'Food'); ?></strong></td></tr>
      <tr><th>Received</th><td><?php echo esc_html($at); ?></td></tr>
      <tr><th>Donor Name</th><td><strong><?php echo esc_html($name); ?></strong></td></tr>
      <tr><th>Phone / WhatsApp</th><td>
        <?php echo esc_html($phone); ?> &nbsp;
        <a class="button button-small" href="tel:+91<?php echo esc_attr(substr($phone, -10)); ?>">Call</a>
        <a class="button button-small" href="https://wa.me/<?php echo esc_attr($wa); ?>" target="_blank" rel="noopener">WhatsApp</a>
      </td></tr>
      <tr><th>Items</th><td><?php echo esc_html($items); ?></td></tr>
      <tr><th>Quantity</th><td><?php echo esc_html($qty !== '' ? "{$qty} {$unit}" : '(not specified)'); ?></td></tr>
      <tr><th>Handover</th><td><?php echo $mode === 'pickup' ? 'Request pickup (Puducherry)' : 'Drop at the Trust'; ?></td></tr>
      <tr><th>Preferred Date</th><td><?php echo esc_html($date ?: '(not specified)'); ?></td></tr>
      <tr><th>Note</th><td><?php echo esc_html($note ?: '(none)'); ?></td></tr>
      <tr>
        <th>Status</th>
        <td>
          <select name="aamet_fp_status">
            <option value="new" <?php selected($st, 'new'); ?>>New</option>
            <option value="contacted" <?php selected($st, 'contacted'); ?>>Contacted</option>
            <option value="completed" <?php selected($st, 'completed'); ?>>Completed</option>
          </select>
        </td>
      </tr>
    </table>
    <?php
}

add_action('save_post_aamet_food_pledge', function ($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['aamet_fp_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['aamet_fp_nonce'])), 'aamet_fp_save')) return;
    if (!current_user_can('manage_options')) return;
    if (isset($_POST['aamet_fp_status'])) {
        $st = sanitize_key(wp_unslash($_POST['aamet_fp_status']));
        if (in_array($st, ['new', 'contacted', 'completed'], true)) {
            update_post_meta($post_id, '_aamet_fp_status', $st);
        }
    }
});

/**
 * Admin filter dropdowns: Kind (All kinds / Food / Pooja items) + Status (combines via AND).
 */
add_action('restrict_manage_posts', function ($post_type) {
    if ($post_type !== 'aamet_food_pledge') return;
    $k = isset($_GET['aamet_pledge_kind']) ? sanitize_key(wp_unslash($_GET['aamet_pledge_kind'])) : '';
    echo '<select name="aamet_pledge_kind">';
    echo '<option value="">' . esc_html__('All kinds', 'aamet-blocks') . '</option>';
    echo '<option value="food"' . selected($k, 'food', false) . '>' . esc_html__('Food', 'aamet-blocks') . '</option>';
    echo '<option value="pooja"' . selected($k, 'pooja', false) . '>' . esc_html__('Pooja items', 'aamet-blocks') . '</option>';
    echo '</select>';

    $st = isset($_GET['aamet_fp_status']) ? sanitize_key(wp_unslash($_GET['aamet_fp_status'])) : '';
    echo '<select name="aamet_fp_status">';
    echo '<option value="">' . esc_html__('All Statuses', 'aamet-blocks') . '</option>';
    echo '<option value="new"' . selected($st, 'new', false) . '>' . esc_html__('New', 'aamet-blocks') . '</option>';
    echo '<option value="contacted"' . selected($st, 'contacted', false) . '>' . esc_html__('Contacted', 'aamet-blocks') . '</option>';
    echo '<option value="completed"' . selected($st, 'completed', false) . '>' . esc_html__('Completed', 'aamet-blocks') . '</option>';
    echo '</select>';
});

add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'aamet_food_pledge') return;
    $mq = (array) $query->get('meta_query');
    if (!empty($_GET['aamet_pledge_kind'])) {
        $k = sanitize_key(wp_unslash($_GET['aamet_pledge_kind']));
        if (in_array($k, ['food', 'pooja'], true)) {
            $mq[] = ['key' => '_aamet_pledge_kind', 'value' => $k];
        }
    }
    if (!empty($_GET['aamet_fp_status'])) {
        $st = sanitize_key(wp_unslash($_GET['aamet_fp_status']));
        if (in_array($st, ['new', 'contacted', 'completed'], true)) {
            $mq[] = ['key' => '_aamet_fp_status', 'value' => $st];
        }
    }
    if (!empty($mq)) {
        $query->set('meta_query', $mq);
    }
});

/**
 * One-time backfill: existing aamet_food_pledge records without _aamet_pledge_kind => 'food'.
 */
add_action('admin_init', function () {
    if (!current_user_can('manage_options') || wp_doing_ajax()) return;
    if (get_option('aamet_pledge_kind_backfill_v1') === '1') return;
    $posts = get_posts([
        'post_type'      => 'aamet_food_pledge',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);
    foreach ($posts as $pid) {
        if ((string) get_post_meta($pid, '_aamet_pledge_kind', true) === '') {
            update_post_meta($pid, '_aamet_pledge_kind', 'food');
        }
    }
    update_option('aamet_pledge_kind_backfill_v1', '1', false);
}, 25);
