<?php
/**
 * Donations System: private CPT (aamet_donation), admin-post submission endpoint
 * (nonce + honeypot + time-trap + 5/hr/IP rate limit), Trust + donor wp_mail,
 * Donations admin menu with unread bubble, filters, edit screen, actions
 * (Mark verified, Generate & send 80G PDF receipt, Upload signed receipt & send,
 * Mark receipt sent, WhatsApp donor, CSV export).
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/vendor/aamet-pdf.php';

/**
 * Verbatim EN/TA/HI strings for the UPI payment page, emails, and WhatsApp.
 */
function aamet_upi_strings($lang = 'en') {
    $all = [
        'en' => [
            'home'          => 'Home',
            'donate'        => 'Donate',
            'kicker'        => 'Support Arutguru Acchuthadasar Trust',
            'title'         => 'Pay via UPI',
            'subline'       => 'Takes under a minute · Secure · 80G receipt by email',
            'scanPay'       => 'Scan & pay',
            'caption'       => 'Scan with any UPI app · ₹{n} embedded',
            'captionStatic' => 'Scan with any UPI app · enter ₹{n} in the app',
            'amountLine'    => 'Amount to enter: ₹{n}',
            'assurance'     => '₹{n} is embedded — your app fills it automatically.',
            'decodeFail'    => 'Could not read payee from the uploaded QR — using the saved UPI ID instead.',
            'noPayee'       => 'No UPI ID or readable QR — showing the static image; donors must type the amount.',
            'selfCheckFail' => 'Generated QR failed its self-check — showing the Trust bank QR; enter the amount in your app.',
            'adminCheckTip' => 'Check Site Settings → Donation UPI ID with the bank if apps report an invalid payee.',
            'paidLabel'     => 'Amount actually paid (₹)',
            'paidHelper'    => 'Enter the exact amount you paid in your UPI app — your 80G receipt will show this amount.',
            'mismatchTpl'   => 'You selected ₹{sel} but declared ₹{paid} as paid — the receipt uses the paid amount after bank verification.',
            'verifyLabel'   => 'Bank-matched amount (₹)',
            'voidBtn'       => 'Void & reissue receipt',
            'corrEmailTpl'  => 'This receipt replaces voided receipt {old} and corrects the amount to ₹{amt}.',
            'replacesTpl'   => 'Replaces voided receipt {old}',
            'copy'          => 'Copy',
            'copied'        => 'Copied',
            'upiId'         => 'UPI ID',
            'upiNotSet'     => 'UPI ID will be published shortly — please contact the Trust.',
            'desktopHint'   => 'Open on your phone — or scan the QR',
            'step1'         => 'Choose amount',
            'step2'         => 'Scan or open app',
            'step3'         => 'Confirm with UTR',
            'other'         => 'Other',
            'otherPh'       => 'Enter amount (₹)',
            'yourGift'      => 'Your gift',
            'name'          => 'Full name',
            'email'         => 'Email',
            'mobile'        => 'Mobile',
            'pan'           => 'PAN (optional – for 80G receipt)',
            'anon'          => 'Keep my name off public donor lists',
            'havePaid'      => 'I have paid — confirm',
            'utr'           => 'UTR / reference number',
            'utrPh'         => '12–22 alphanumeric characters',
            'payDate'       => 'Payment date (optional)',
            'confirmBtn'    => 'Confirm payment',
            'submitting'    => 'Submitting…',
            'success'       => 'Thank you — your 80G receipt is emailed once the Trust verifies the payment.',
            'ackSubject'    => 'We received your donation confirmation',
            'errName'       => 'Please enter your full name.',
            'errEmail'      => 'Enter a valid email address.',
            'errMobile'     => 'Enter a valid 10-digit Indian mobile number.',
            'errPan'        => 'PAN format: ABCDE1234F.',
            'errAmt'        => 'Enter an amount of at least ₹1.',
            'errUtr'        => 'Enter a valid UTR (12–22 alphanumeric characters).',
            'otherWays'     => 'Other ways to give',
            'bankTitle'     => 'Bank transfer',
            'bankDesc'      => 'NEFT / RTGS / IMPS to the Trust bank account.',
            'cardTitle'     => 'Card / Net banking',
            'cardDesc'      => 'Pay securely using debit/credit card or net banking.',
            'stickyBtn'     => 'Open UPI app',
            'faqH'          => 'Frequently asked questions',
            'q1'            => 'How do I find my UTR number?',
            'a1'            => 'In your UPI app\'s transaction history — the 12-digit reference beside the payment.',
            'q2'            => 'When will I receive my 80G receipt?',
            'a2'            => 'Within 2–3 working days of the Trust verifying your payment in its bank account.',
            'q3'            => 'Can I donate in a different currency?',
            'a3'            => 'UPI accepts INR only. For foreign contributions please contact the Trust.',
            'noscriptTitle' => 'Saved Trust QR & UPI details',
            'noscriptAmt'   => 'Suggested amounts',
            'smtpNote'      => 'Your confirmation has been saved. Email delivery could not be completed automatically — the Trust can see it in the admin panel.',
        ],
        'ta' => [
            'home'          => 'முகப்பு',
            'donate'        => 'நன்கொடை',
            'kicker'        => 'அருட்குரு அச்சுததாசர் அறக்கட்டளைக்கு ஆதரவளிக்கவும்',
            'title'         => 'UPI வழி பணம்',
            'subline'       => 'ஒரு நிமிடத்தில் · பாதுகாப்பானது · 80G ரசீது மின்னஞ்சலில்',
            'scanPay'       => 'ஸ்கேன் செய்து பணம்',
            'caption'       => 'எந்த UPI செயலியிலும் ஸ்கேன் · ₹{n} உள்ளடக்கியது',
            'captionStatic' => 'எந்த UPI செயலியிலும் ஸ்கேன் · செயலியில் ₹{n} உள்ளிடவும்',
            'amountLine'    => 'உள்ளிட வேண்டிய தொகை: ₹{n}',
            'assurance'     => '₹{n} QR-இல் உள்ளது — செயலி தானாக நிரப்பும்.',
            'decodeFail'    => 'பதிவேற்றிய QR-இல் பெறுநரைப் படிக்க இயலவில்லை — சேமித்த UPI ஐடி பயன்படுத்தப்படுகிறது.',
            'noPayee'       => 'UPI ஐடி அல்லது படிக்கக்கூடிய QR இல்லை — நிலையான படம் காட்டப்படுகிறது; தொகையை உள்ளிட வேண்டும்.',
            'selfCheckFail' => 'உருவாக்கிய QR சுய-சோதனையில் தோல்வி — அறக்கட்டளை வங்கி QR காட்டப்படுகிறது; தொகையை செயலியில் உள்ளிடவும்.',
            'adminCheckTip' => 'பயன்பாடுகள் தவறான பெறுநர் எனக் கூறினால் Site Settings → Donation UPI ஐடியை வங்கியுடன் சரிபார்க்கவும்.',
            'paidLabel'     => 'உண்மையில் செலுத்திய தொகை (₹)',
            'paidHelper'    => 'உங்கள் UPI செயலியில் செலுத்திய சரியான தொகையை உள்ளிடவும் — 80G ரசீது இதைக் காட்டும்.',
            'mismatchTpl'   => 'நீங்கள் ₹{sel} தேர்வு செய்து ₹{paid} செலுத்தியதாக உள்ளிட்டீர் — வங்கி சரிபார்ப்புக்குப் பின் ரசீது செலுத்திய தொகையையே பயன்படுத்தும்.',
            'verifyLabel'   => 'வங்கியுடன் பொருந்திய தொகை (₹)',
            'voidBtn'       => 'ரசீதை ரத்து செய்து மீண்டும் வழங்கு',
            'corrEmailTpl'  => 'இந்த ரசீது ரத்து செய்யப்பட்ட {old} ரசீதிற்குப் பதிலாக ₹{amt} தொகையுடன் வழங்கப்படுகிறது.',
            'replacesTpl'   => 'ரத்து செய்யப்பட்ட {old} ரசீதிற்குப் பதில்',
            'copy'          => 'நகலெடு',
            'copied'        => 'நகலெடுக்கப்பட்டது',
            'upiId'         => 'UPI ID',
            'upiNotSet'     => 'UPI ID விரைவில் வெளியிடப்படும் — அறக்கட்டளையைத் தொடர்பு கொள்ளவும்.',
            'desktopHint'   => 'தொலைபேசியில் திறக்கவும் — அல்லது QR ஸ்கேன்',
            'step1'         => 'தொகையைத் தேர்வு',
            'step2'         => 'ஸ்கேன் அல்லது செயலி',
            'step3'         => 'UTR மூலம் உறுதி',
            'other'         => 'மற்றவை',
            'otherPh'       => 'தொகையை உள்ளிடவும் (₹)',
            'yourGift'      => 'உங்கள் அன்பளிப்பு',
            'name'          => 'முழு பெயர்',
            'email'         => 'மின்னஞ்சல்',
            'mobile'        => 'கைபேசி',
            'pan'           => 'PAN (விருப்பம் – 80G ரசீதுக்கு)',
            'anon'          => 'பொது நன்கொடையாளர் பட்டியலில் என் பெயரைச் சேர்க்க வேண்டாம்',
            'havePaid'      => 'நான் பணம் செலுத்திவிட்டேன் — உறுதி',
            'utr'           => 'UTR / குறிப்பு எண்',
            'utrPh'         => '12–22 எழுத்து/எண்கள்',
            'payDate'       => 'பணம் செலுத்திய தேதி (விருப்பம்)',
            'confirmBtn'    => 'பணத்தை உறுதி',
            'submitting'    => 'அனுப்புகிறது…',
            'success'       => 'நன்றி — அறக்கட்டளை பணத்தைச் சரிபார்த்ததும் உங்கள் 80G ரசீது மின்னஞ்சலில் வரும்.',
            'ackSubject'    => 'உங்கள் நன்கொடை உறுதிப்படுத்தல் கிடைத்தது',
            'errName'       => 'உங்கள் முழு பெயரை உள்ளிடவும்.',
            'errEmail'      => 'சரியான மின்னஞ்சலை உள்ளிடவும்.',
            'errMobile'     => 'சரியான 10-இலக்க கைபேசி எண்ணை உள்ளிடவும்.',
            'errPan'        => 'PAN வடிவம்: ABCDE1234F.',
            'errAmt'        => 'குறைந்தது ₹1 உள்ளிடவும்.',
            'errUtr'        => 'சரியான UTR எண்ணை (12–22 எழுத்து/எண்கள்) உள்ளிடவும்.',
            'otherWays'     => 'பிற வழிகள்',
            'bankTitle'     => 'வங்கி பரிமாற்றம்',
            'bankDesc'      => 'அறக்கட்டளை வங்கி கணக்கிற்கு NEFT / RTGS / IMPS.',
            'cardTitle'     => 'அட்டை / நெட் வங்கி',
            'cardDesc'      => 'டெபிட்/கிரெடிட் அட்டை அல்லது நெட் வங்கி வழியாக.',
            'stickyBtn'     => 'UPI செயலியைத் திற',
            'faqH'          => 'அடிக்கடி கேட்கப்படும் கேள்விகள்',
            'q1'            => 'UTR எண்ணை எங்கே காண்பது?',
            'a1'            => 'உங்கள் UPI செயலியின் பரிவர்த்தனை வரலாற்றில் — பணத்தின் அருகே உள்ள 12-இலக்க குறிப்பு.',
            'q2'            => '80G ரசீது எப்போது கிடைக்கும்?',
            'a2'            => 'அறக்கட்டளை வங்கியில் பணத்தைச் சரிபார்த்த 2–3 வேலை நாட்களில்.',
            'q3'            => 'வேறு நாணயத்தில் நன்கொடை அளிக்கலாமா?',
            'a3'            => 'UPI இந்திய ரூபாய் மட்டுமே. வெளிநாட்டு பங்களிப்புகளுக்கு அறக்கட்டளையைத் தொடர்பு கொள்ளவும்.',
            'noscriptTitle' => 'சேமிக்கப்பட்ட Trust QR & UPI விவரங்கள்',
            'noscriptAmt'   => 'பரிந்துரைக்கப்பட்ட தொகைகள்',
            'smtpNote'      => 'உங்கள் உறுதிப்படுத்தல் சேமிக்கப்பட்டது. மின்னஞ்சல் தானாக அனுப்ப முடியவில்லை — அறக்கட்டளை நிர்வாகத்தில் காணும்.',
        ],
        'hi' => [
            'home'          => 'मुखपृष्ठ',
            'donate'        => 'दान',
            'kicker'        => 'अरुट्गुरु अच्चुतदासर ट्रस्ट को सहयोग दें',
            'title'         => 'UPI से भुगतान',
            'subline'       => 'एक मिनट में · सुरक्षित · 80G रसीद ईमेल से',
            'scanPay'       => 'स्कैन कर भुगतान',
            'caption'       => 'किसी भी UPI ऐप से स्कैन · ₹{n} शामिल',
            'captionStatic' => 'किसी भी UPI ऐप से स्कैन · ऐप में ₹{n} दर्ज करें',
            'amountLine'    => 'दर्ज करने की राशि: ₹{n}',
            'assurance'     => '₹{n} QR में जुड़ा है — ऐप स्वतः भर देगा।',
            'decodeFail'    => 'अपलोड किए गए QR से प्राप्तकर्ता नहीं पढ़ा जा सका — सहेजी गई UPI आईडी उपयोग हो रही है।',
            'noPayee'       => 'कोई UPI आईडी या पठनीय QR नहीं — स्थिर छवि दिखाई जा रही है; दाता को राशि दर्ज करनी होगी।',
            'selfCheckFail' => 'निर्मित QR स्व-जाँच में विफल — ट्रस्ट बैंक QR दिखाया जा रहा है; ऐप में राशि दर्ज करें।',
            'adminCheckTip' => 'यदि ऐप अमान्य प्राप्तकर्ता बताए तो Site Settings → Donation UPI आईडी बैंक से सत्यापित करें।',
            'paidLabel'     => 'वास्तव में भुगतान की गई राशि (₹)',
            'paidHelper'    => 'अपने UPI ऐप में भुगतान की गई सटीक राशि दर्ज करें — 80G रसीद यही राशि दिखाएगी।',
            'mismatchTpl'   => 'आपने ₹{sel} चुना पर ₹{paid} भुगतान बताया — बैंक सत्यापन के बाद रसीद भुगतान राशि पर बनेगी।',
            'verifyLabel'   => 'बैंक से मिलान की गई राशि (₹)',
            'voidBtn'       => 'रसीद रद्द कर पुनः जारी करें',
            'corrEmailTpl'  => 'यह रसीद रद्द की गई {old} रसीद के स्थान पर ₹{amt} राशि से जारी की गई है।',
            'replacesTpl'   => 'रद्द रसीद {old} के स्थान पर',
            'copy'          => 'कॉपी',
            'copied'        => 'कॉपी हो गया',
            'upiId'         => 'UPI ID',
            'upiNotSet'     => 'UPI ID शीघ्र ही प्रकाशित होगी — कृपया ट्रस्ट से संपर्क करें।',
            'desktopHint'   => 'फ़ोन पर खोलें — या QR स्कैन करें',
            'step1'         => 'राशि चुनें',
            'step2'         => 'स्कैन या ऐप खोलें',
            'step3'         => 'UTR से पुष्टि',
            'other'         => 'अन्य',
            'otherPh'       => 'राशि दर्ज करें (₹)',
            'yourGift'      => 'आपका उपहार',
            'name'          => 'पूरा नाम',
            'email'         => 'ईमेल',
            'mobile'        => 'मोबाइल',
            'pan'           => 'PAN (वैकल्पिक – 80G रसीद हेतु)',
            'anon'          => 'सार्वजनिक दाता सूची में मेरा नाम न रखें',
            'havePaid'      => 'मैंने भुगतान कर दिया — पुष्टि',
            'utr'           => 'UTR / संदर्भ संख्या',
            'utrPh'         => '12–22 अक्षर/अंक',
            'payDate'       => 'भुगतान तिथि (वैकल्पिक)',
            'confirmBtn'    => 'भुगतान की पुष्टि',
            'submitting'    => 'भेजा जा रहा है…',
            'success'       => 'धन्यवाद — ट्रस्ट द्वारा भुगतान सत्यापित होते ही आपकी 80G रसीद ईमेल कर दी जाएगी।',
            'ackSubject'    => 'आपकी दान पुष्टि प्राप्त हुई',
            'errName'       => 'कृपया अपना पूरा नाम दर्ज करें।',
            'errEmail'      => 'सही ईमेल पता दर्ज करें।',
            'errMobile'     => 'सही 10 अंकों का मोबाइल नंबर दर्ज करें।',
            'errPan'        => 'PAN प्रारूप: ABCDE1234F.',
            'errAmt'        => 'कम से कम ₹1 राशि दर्ज करें।',
            'errUtr'        => 'सही UTR नंबर (12–22 अक्षर/अंक) दर्ज करें।',
            'otherWays'     => 'अन्य तरीके',
            'bankTitle'     => 'बैंक ट्रांसफर',
            'bankDesc'      => 'ट्रस्ट बैंक खाते में NEFT / RTGS / IMPS।',
            'cardTitle'     => 'कार्ड / नेट बैंकिंग',
            'cardDesc'      => 'डेबिट/क्रेडिट कार्ड या नेट बैंकिंग द्वारा भुगतान।',
            'stickyBtn'     => 'UPI ऐप खोलें',
            'faqH'          => 'अक्सर पूछे जाने वाले प्रश्न',
            'q1'            => 'UTR नंबर कहाँ मिलेगा?',
            'a1'            => 'आपके UPI ऐप के लेन-देन इतिहास में — भुगतान के पास 12 अंकों का संदर्भ।',
            'q2'            => '80G रसीद कब मिलेगी?',
            'a2'            => 'ट्रस्ट द्वारा बैंक में भुगतान सत्यापित करने के 2–3 कार्य दिवसों में।',
            'q3'            => 'क्या मैं दूसरी मुद्रा में दान कर सकता हूँ?',
            'a3'            => 'UPI केवल INR स्वीकारता है। विदेशी योगदान हेतु ट्रस्ट से संपर्क करें।',
            'noscriptTitle' => 'सहेजा गया Trust QR एवं UPI विवरण',
            'noscriptAmt'   => 'सुझाई गई राशियाँ',
            'smtpNote'      => 'आपकी पुष्टि सहेज ली गई है। ईमेल स्वतः नहीं भेजा जा सका — ट्रस्ट इसे एडमिन पैनल में देख सकता है।',
        ],
    ];
    return $all[$lang] ?? $all['en'];
}

/**
 * Verbatim EN/TA/HI strings for the Bank transfer page.
 */
function aamet_bank_strings($lang = 'en') {
    $all = [
        'en' => [
            'title'        => 'Pay via Bank transfer',
            'subline'      => 'NEFT · IMPS · RTGS · 80G receipt by email',
            'leftHead'     => 'Transfer details',
            'rPayee'       => 'Account name',
            'rBank'        => 'Bank',
            'rBranch'      => 'Branch',
            'rAcctNo'      => 'Account number',
            'rIfsc'        => 'IFSC',
            'rType'        => 'Account type',
            'copyAll'      => 'Copy all details',
            'allCopied'    => 'All details copied',
            'bkStep1'      => 'Copy details',
            'bkStep2'      => 'Transfer from your bank app',
            'bkStep3'      => 'Confirm with UTR',
            'timing'       => 'IMPS is instant; NEFT and RTGS follow your bank\'s timings.',
            'typeLabel'    => 'Transfer type (optional)',
            'errBankUtr'   => 'Enter a valid UTR / reference (8–35 alphanumeric characters).',
            'q1'           => 'How long does NEFT / IMPS / RTGS take?',
            'a1'           => 'IMPS is usually instant. NEFT settles in bank batches; RTGS is for ₹2 lakh and above and settles in real time during bank hours.',
            'q2'           => 'What if I forget the UTR / reference number?',
            'a2'           => 'Find it in your bank app\'s transaction history or SMS/email alert; or contact the Trust with the date and amount and we will match it.',
            'q3'           => 'Can I transfer from outside India?',
            'a3'           => 'Foreign contributions must go to the Trust\'s designated FCRA account — please contact the Trust before transferring.',
            'upiTitle'     => 'UPI payment',
            'upiDesc'      => 'Scan QR or pay directly via GPay, PhonePe, Paytm or BHIM.',
            'cardTitle'    => 'Card / Net banking',
            'cardDesc'     => 'Pay securely using debit/credit card or net banking.',
            'stickyCopy'   => 'Copy bank details',
            'notifySuffix' => '· Bank',
        ],
        'ta' => [
            'title'        => 'வங்கி பரிமாற்றம் வழி பணம்',
            'subline'      => 'NEFT · IMPS · RTGS · 80G ரசீது மின்னஞ்சலில்',
            'leftHead'     => 'பரிமாற்ற விவரங்கள்',
            'rPayee'       => 'கணக்கு பெயர்',
            'rBank'        => 'வங்கி',
            'rBranch'      => 'கிளை',
            'rAcctNo'      => 'கணக்கு எண்',
            'rIfsc'        => 'IFSC',
            'rType'        => 'கணக்கு வகை',
            'copyAll'      => 'அனைத்து விவரங்களையும் நகலெடு',
            'allCopied'    => 'அனைத்து விவரங்கள் நகலெடுக்கப்பட்டன',
            'bkStep1'      => 'விவரங்களை நகலெடு',
            'bkStep2'      => 'உங்கள் வங்கி செயலியில் பரிமாற்றம்',
            'bkStep3'      => 'UTR மூலம் உறுதி',
            'timing'       => 'IMPS உடனடி; NEFT மற்றும் RTGS உங்கள் வங்கி நேரங்களைப் பின்பற்றும்.',
            'typeLabel'    => 'பரிமாற்ற வகை (விருப்பம்)',
            'errBankUtr'   => 'சரியான UTR / குறிப்பு எண்ணை (8–35 எழுத்து/எண்கள்) உள்ளிடவும்.',
            'q1'           => 'NEFT / IMPS / RTGS எவ்வளவு நேரம் எடுக்கும்?',
            'a1'           => 'IMPS பொதுவாக உடனடி. NEFT வங்கி தொகுப்புகளில் சேரும்; RTGS ₹2 லட்சம் மற்றும் அதற்கு மேல், வங்கி நேரத்தில் உடனடி.',
            'q2'           => 'UTR / குறிப்பு எண் மறந்துவிட்டால்?',
            'a2'           => 'உங்கள் வங்கி செயலியின் வரலாறு அல்லது SMS/மின்னஞ்சலில் காணலாம்; அல்லது தேதி மற்றும் தொகையுடன் அறக்கட்டளையைத் தொடர்பு கொள்ளவும்.',
            'q3'           => 'இந்தியாவிற்கு வெளியிலிருந்து பரிமாற்றலாமா?',
            'a3'           => 'வெளிநாட்டு பங்களிப்புகள் அறக்கட்டளையின் FCRA கணக்கிற்கே செல்ல வேண்டும் — பரிமாற்றும் முன் அறக்கட்டளையைத் தொடர்பு கொள்ளவும்.',
            'upiTitle'     => 'UPI வழி பணம்',
            'upiDesc'      => 'QR ஸ்கேன் அல்லது GPay, PhonePe, Paytm, BHIM வழியாக.',
            'cardTitle'    => 'அட்டை / நெட் வங்கி',
            'cardDesc'     => 'டெபிட்/கிரெடிட் அட்டை அல்லது நெட் வங்கி வழியாக.',
            'stickyCopy'   => 'வங்கி விவரங்களை நகலெடு',
            'notifySuffix' => '· வங்கி',
        ],
        'hi' => [
            'title'        => 'बैंक ट्रांसफर से भुगतान',
            'subline'      => 'NEFT · IMPS · RTGS · 80G रसीद ईमेल से',
            'leftHead'     => 'ट्रांसफर विवरण',
            'rPayee'       => 'खाता नाम',
            'rBank'        => 'बैंक',
            'rBranch'      => 'शाखा',
            'rAcctNo'      => 'खाता संख्या',
            'rIfsc'        => 'IFSC',
            'rType'        => 'खाता प्रकार',
            'copyAll'      => 'सभी विवरण कॉपी करें',
            'allCopied'    => 'सभी विवरण कॉपी हो गए',
            'bkStep1'      => 'विवरण कॉपी करें',
            'bkStep2'      => 'अपने बैंक ऐप से ट्रांसफर करें',
            'bkStep3'      => 'UTR से पुष्टि',
            'timing'       => 'IMPS तुरंत; NEFT और RTGS आपके बैंक के समयानुसार।',
            'typeLabel'    => 'ट्रांसफर प्रकार (वैकल्पिक)',
            'errBankUtr'   => 'सही UTR / संदर्भ संख्या (8–35 अक्षर/अंक) दर्ज करें।',
            'q1'           => 'NEFT / IMPS / RTGS में कितना समय लगता है?',
            'a1'           => 'IMPS आमतौर पर तुरंत। NEFT बैंक बैचों में निपटता है; RTGS ₹2 लाख व अधिक हेतु, बैंक समय में रीयल-टाइम।',
            'q2'           => 'UTR / संदर्भ संख्या भूल गए तो?',
            'a2'           => 'अपने बैंक ऐप के इतिहास या SMS/ईमेल अलर्ट में देखें; या तिथि व राशि सहित ट्रस्ट से संपर्क करें।',
            'q3'           => 'क्या मैं भारत के बाहर से ट्रांसफर कर सकता हूँ?',
            'a3'           => 'विदेशी योगदान ट्रस्ट के निर्दिष्ट FCRA खाते में ही जाने चाहिए — ट्रांसफर से पहले ट्रस्ट से संपर्क करें।',
            'upiTitle'     => 'UPI भुगतान',
            'upiDesc'      => 'QR स्कैन या GPay, PhonePe, Paytm, BHIM से भुगतान।',
            'cardTitle'    => 'कार्ड / नेट बैंकिंग',
            'cardDesc'     => 'डेबिट/क्रेडिट कार्ड या नेट बैंकिंग द्वारा भुगतान।',
            'stickyCopy'   => 'बैंक विवरण कॉपी करें',
            'notifySuffix' => '· बैंक',
        ],
    ];
    return $all[$lang] ?? $all['en'];
}

/**
 * Verbatim EN/TA/HI strings for the Card / Net banking secure-link page.
 */
function aamet_card_strings($lang = 'en') {
    $all = [
        'en' => [
            'title'       => 'Pay via Card / Net banking',
            'subline'     => 'Secure payment link by email · 80G receipt after verification',
            'leftHead'    => 'How card payment works',
            'cdStep1'     => 'Choose amount & details',
            'cdStep2'     => 'We email a secure link',
            'cdStep3'     => 'Pay & receive 80G receipt',
            'safety'      => 'Your card details never touch this website — payment happens on our payment partner\'s bank-grade secure page.',
            'chips'       => 'Cards · RuPay · Net banking',
            'timing'      => 'The link arrives within 1 working day. For instant giving, use',
            'panelHead'   => 'Request secure payment link',
            'amountLabel' => 'Amount (₹)',
            'reqBtn'      => 'Request payment link',
            'cdSuccess'   => 'Request received — your secure payment link will arrive by email within 1 working day. Your 80G receipt follows after the Trust verifies the payment.',
            'cdAckSubj'   => 'We received your card payment request',
            'cdNotifyTpl' => 'Card payment link requested — ₹{sel} · {name}',
            'linkLabel'   => 'Payment link URL',
            'sendLinkBtn' => 'Send payment link',
            'linkSubjTpl' => 'Your secure payment link — ₹{amt}',
            'linkLineTpl' => 'Pay exactly ₹{amt} on the secure page, then keep the reference number for your records.',
            'stLinkReq'   => 'Link requested',
            'stLinkSent'  => 'Link sent',
            'q1'          => 'Is my card data safe?',
            'a1'          => 'Yes — this website never collects card numbers, CVV or OTP. Payment happens on the payment partner\'s secure page.',
            'q2'          => 'When will my link arrive?',
            'a2'          => 'Within 1 working day by email; check spam too. Need it faster? Use UPI or Bank transfer.',
            'q3'          => 'What if the link fails or expires?',
            'a3'          => 'Reply to the link email or contact the Trust — we will reissue it. Your request stays in our records.',
            'upiTitle'    => 'UPI payment',
            'upiDesc'     => 'Scan QR or pay directly via GPay, PhonePe, Paytm or BHIM.',
            'bankTitle'   => 'Bank transfer',
            'bankDesc'    => 'NEFT / RTGS / IMPS to the Trust bank account.',
            'stickyReq'   => 'Request link',
        ],
        'ta' => [
            'title'       => 'அட்டை / நெட் வங்கி வழி பணம்',
            'subline'     => 'மின்னஞ்சலில் பாதுகாப்பான கட்டண இணைப்பு · சரிபார்ப்புக்குப் பின் 80G ரசீது',
            'leftHead'    => 'அட்டை கட்டணம் எப்படி',
            'cdStep1'     => 'தொகை மற்றும் விவரங்கள்',
            'cdStep2'     => 'பாதுகாப்பான இணைப்பு மின்னஞ்சலில்',
            'cdStep3'     => 'செலுத்தி 80G ரசீது பெறுங்கள்',
            'safety'      => 'உங்கள் அட்டை விவரங்கள் இந்த இணையதளத்தைத் தொடுவதில்லை — கட்டணம் எங்கள் கட்டண கூட்டாளரின் வங்கி-தர பாதுகாப்பான பக்கத்தில் நடக்கும்.',
            'chips'       => 'அட்டைகள் · RuPay · நெட் வங்கி',
            'timing'      => 'இணைப்பு 1 வேலை நாளில் வரும். உடனடி நன்கொடைக்கு',
            'panelHead'   => 'பாதுகாப்பான கட்டண இணைப்பைக் கோருங்கள்',
            'amountLabel' => 'தொகை (₹)',
            'reqBtn'      => 'கட்டண இணைப்பைக் கோரு',
            'cdSuccess'   => 'கோரிக்கை பெறப்பட்டது — பாதுகாப்பான கட்டண இணைப்பு 1 வேலை நாளில் மின்னஞ்சலில் வரும். அறக்கட்டளை சரிபார்த்த பின் 80G ரசீது வரும்.',
            'cdAckSubj'   => 'உங்கள் அட்டை கட்டண கோரிக்கை கிடைத்தது',
            'cdNotifyTpl' => 'அட்டை கட்டண இணைப்பு கோரிக்கை — ₹{sel} · {name}',
            'linkLabel'   => 'கட்டண இணைப்பு URL',
            'sendLinkBtn' => 'கட்டண இணைப்பை அனுப்பு',
            'linkSubjTpl' => 'உங்கள் பாதுகாப்பான கட்டண இணைப்பு — ₹{amt}',
            'linkLineTpl' => 'பாதுகாப்பான பக்கத்தில் சரியாக ₹{amt} செலுத்தவும்; குறிப்பு எண்ணை வைத்திருக்கவும்.',
            'stLinkReq'   => 'இணைப்பு கோரப்பட்டது',
            'stLinkSent'  => 'இணைப்பு அனுப்பப்பட்டது',
            'q1'          => 'என் அட்டை தரவு பாதுகாப்பானதா?',
            'a1'          => 'ஆம் — இந்த இணையதளம் அட்டை எண், CVV, OTP சேகரிப்பதில்லை. கட்டணம் கூட்டாளரின் பாதுகாப்பான பக்கத்தில்.',
            'q2'          => 'இணைப்பு எப்போது வரும்?',
            'a2'          => '1 வேலை நாளில் மின்னஞ்சலில்; ஸ்பேமையும் பார்க்கவும். விரைவாக வேண்டுமா? UPI அல்லது வங்கி பரிமாற்றம்.',
            'q3'          => 'இணைப்பு தோல்வி அல்லது காலாவதி ஆனால்?',
            'a3'          => 'இணைப்பு மின்னஞ்சலுக்கு பதிலளிக்கவும் அல்லது அறக்கட்டளையைத் தொடர்பு கொள்ளவும் — மீண்டும் வழங்குவோம்.',
            'upiTitle'    => 'UPI வழி பணம்',
            'upiDesc'     => 'QR ஸ்கேன் அல்லது GPay, PhonePe, Paytm, BHIM வழியாக.',
            'bankTitle'   => 'வங்கி பரிமாற்றம்',
            'bankDesc'    => 'அறக்கட்டளை வங்கி கணக்கிற்கு NEFT / RTGS / IMPS.',
            'stickyReq'   => 'இணைப்பைக் கோரு',
        ],
        'hi' => [
            'title'       => 'कार्ड / नेट बैंकिंग से भुगतान',
            'subline'     => 'ईमेल से सुरक्षित भुगतान लिंक · सत्यापन के बाद 80G रसीद',
            'leftHead'    => 'कार्ड भुगतान कैसे होता है',
            'cdStep1'     => 'राशि व विवरण चुनें',
            'cdStep2'     => 'हम सुरक्षित लिंक ईमेल करते हैं',
            'cdStep3'     => 'भुगतान करें व 80G रसीद पाएँ',
            'safety'      => 'आपके कार्ड विवरण इस वेबसाइट पर नहीं आते — भुगतान हमारे भुगतान साझेदार के बैंक-ग्रेड सुरक्षित पृष्ठ पर होता है।',
            'chips'       => 'कार्ड · RuPay · नेट बैंकिंग',
            'timing'      => 'लिंक 1 कार्य दिवस में आता है। तुरंत दान हेतु',
            'panelHead'   => 'सुरक्षित भुगतान लिंक का अनुरोध करें',
            'amountLabel' => 'राशि (₹)',
            'reqBtn'      => 'भुगतान लिंक का अनुरोध करें',
            'cdSuccess'   => 'अनुरोध प्राप्त — सुरक्षित भुगतान लिंक 1 कार्य दिवस में ईमेल से आएगा। ट्रस्ट सत्यापन के बाद 80G रसीद मिलेगी।',
            'cdAckSubj'   => 'आपका कार्ड भुगतान अनुरोध प्राप्त हुआ',
            'cdNotifyTpl' => 'कार्ड भुगतान लिंक अनुरोध — ₹{sel} · {name}',
            'linkLabel'   => 'भुगतान लिंक URL',
            'sendLinkBtn' => 'भुगतान लिंक भेजें',
            'linkSubjTpl' => 'आपका सुरक्षित भुगतान लिंक — ₹{amt}',
            'linkLineTpl' => 'सुरक्षित पृष्ठ पर ठीक ₹{amt} भुगतान करें; संदर्भ संख्या अपने पास रखें।',
            'stLinkReq'   => 'लिंक अनुरोधित',
            'stLinkSent'  => 'लिंक भेजा गया',
            'q1'          => 'क्या मेरा कार्ड डेटा सुरक्षित है?',
            'a1'          => 'हाँ — यह वेबसाइट कार्ड नंबर, CVV या OTP नहीं लेती। भुगतान साझेदार के सुरक्षित पृष्ठ पर होता है।',
            'q2'          => 'लिंक कब आएगा?',
            'a2'          => '1 कार्य दिवस में ईमेल से; स्पैम भी देखें। जल्दी चाहिए? UPI या बैंक ट्रांसफर।',
            'q3'          => 'लिंक विफल या समाप्त हो जाए तो?',
            'a3'          => 'लिंक ईमेल का उत्तर दें या ट्रस्ट से संपर्क करें — हम पुनः जारी करेंगे।',
            'upiTitle'    => 'UPI भुगतान',
            'upiDesc'     => 'QR स्कैन या GPay, PhonePe, Paytm, BHIM से भुगतान।',
            'bankTitle'   => 'बैंक ट्रांसफर',
            'bankDesc'    => 'ट्रस्ट बैंक खाते में NEFT / RTGS / IMPS।',
            'stickyReq'   => 'लिंक अनुरोध',
        ],
    ];
    return $all[$lang] ?? $all['en'];
}

/**
 * Format receipt method label (e.g. "Bank transfer (IMPS)" or "UPI").
 */
function aamet_donation_method_label($pid) {
    $m  = (string) (get_post_meta($pid, '_aamet_dn_method', true) ?: 'upi');
    $tt = (string) get_post_meta($pid, '_aamet_dn_transfer_type', true);
    if ($m === 'bank') {
        return 'Bank transfer' . ($tt !== '' ? " ({$tt})" : '');
    }
    if ($m === 'card') {
        return 'Card / Net banking (secure link)';
    }
    return 'UPI';
}

/**
 * Format integer amount in Indian grouping (e.g. 125000 -> 1,25,000).
 */
function aamet_fmt_inr_plain($n) {
    $s_n = (string) max(0, (int) $n);
    if (strlen($s_n) > 3) {
        $last3 = substr($s_n, -3);
        $rest  = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($s_n, 0, -3));
        return $rest . ',' . $last3;
    }
    return $s_n;
}

/**
 * Register private CPT: aamet_donation (admin-only, NOT public).
 */
add_action('init', function () {
    register_post_type('aamet_donation', [
        'labels' => [
            'name'          => __('Donations', 'aamet-blocks'),
            'singular_name' => __('Donation', 'aamet-blocks'),
            'edit_item'     => __('View Donation', 'aamet-blocks'),
            'view_item'     => __('View Donation', 'aamet-blocks'),
            'not_found'     => __('No donations yet.', 'aamet-blocks'),
            'search_items'  => __('Search Donations', 'aamet-blocks'),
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

/**
 * Count unread (status = 'new') donations for menu bubble.
 */
function aamet_count_new_donations() {
    $ids = get_posts([
        'post_type'      => 'aamet_donation',
        'post_status'    => 'private',
        'posts_per_page' => -1,
        'meta_query'     => [[
            'key'     => '_aamet_dn_status',
            'value'   => ['new', 'link_requested'],
            'compare' => 'IN',
        ]],
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ]);
    return count($ids);
}

/**
 * Register top-level "Donations" menu with unread bubble (mirrors Enquiries).
 */
add_action('admin_menu', function () {
    $unread = aamet_count_new_donations();
    $badge  = $unread > 0 ? ' <span class="awaiting-mod">' . (int) $unread . '</span>' : '';
    add_menu_page(
        __('Donations', 'aamet-blocks'),
        __('Donations', 'aamet-blocks') . $badge,
        'manage_options',
        'edit.php?post_type=aamet_donation',
        '',
        'dashicons-heart',
        30
    );
});

/**
 * Compute Indian Financial Year string (e.g. 2026-27) and next sequential receipt no.
 */
function aamet_next_receipt_no() {
    $year  = (int) wp_date('Y');
    $month = (int) wp_date('n');
    $fy    = $month >= 4 ? ($year . '-' . substr((string) ($year + 1), -2)) : (($year - 1) . '-' . substr((string) $year, -2));
    $opt_k = 'aamet_80g_seq_' . str_replace('-', '_', $fy);
    $seq   = (int) get_option($opt_k, 0) + 1;
    update_option($opt_k, $seq, false);
    return sprintf('AAMET/80G/%s/%04d', $fy, $seq);
}

/**
 * Handle front-end donation confirmation submission (admin_post + nopriv).
 */
function aamet_handle_donation_post() {
    $nonce_val = isset($_POST['aamet_nonce']) ? sanitize_text_field(wp_unslash($_POST['aamet_nonce'])) : '';
    if (!wp_verify_nonce($nonce_val, 'aamet_donation_nonce')) {
        wp_send_json_error(['message' => 'Invalid security token. Please reload the page and try again.'], 403);
    }

    // Honeypot
    $hp = isset($_POST['aamet_hp']) ? trim((string) wp_unslash($_POST['aamet_hp'])) : '';
    if ($hp !== '') {
        wp_send_json_error(['message' => 'Submission blocked.'], 400);
    }

    // Time-trap (>= 2s)
    $ts  = isset($_POST['aamet_ts']) ? absint($_POST['aamet_ts']) : 0;
    $sig = isset($_POST['aamet_sig']) ? sanitize_text_field(wp_unslash($_POST['aamet_sig'])) : '';
    $expected_sig = $ts > 0 ? wp_hash('aamet_donation_' . $ts) : '';
    if ($ts <= 0 || !$sig || !hash_equals($expected_sig, $sig) || (time() - $ts) < 2) {
        wp_send_json_error(['message' => 'Please wait a moment before submitting.'], 400);
    }

    // IP rate-limit: 5 submissions per hour per IP
    $ip  = isset($_SERVER['REMOTE_ADDR']) ? (string) wp_unslash($_SERVER['REMOTE_ADDR']) : 'unknown';
    $rk  = 'aamet_dn_rl_' . md5($ip);
    $cnt = (int) get_transient($rk);
    if ($cnt >= 5) {
        wp_send_json_error(['message' => 'Too many submissions. Please try again later.'], 429);
    }

    $name     = isset($_POST['name']) ? trim(sanitize_text_field(wp_unslash($_POST['name']))) : '';
    $email    = isset($_POST['email']) ? trim(sanitize_email(wp_unslash($_POST['email']))) : '';
    $mobile   = isset($_POST['mobile']) ? trim(sanitize_text_field(wp_unslash($_POST['mobile']))) : '';
    $pan      = isset($_POST['pan']) ? strtoupper(trim(sanitize_text_field(wp_unslash($_POST['pan'])))) : '';
    $anon     = !empty($_POST['anonymous']) ? '1' : '0';
    $legacy_amt = isset($_POST['amount']) ? absint($_POST['amount']) : 0;
    $sel_amt    = isset($_POST['selected_amount']) ? absint($_POST['selected_amount']) : $legacy_amt;
    $paid_amt   = isset($_POST['paid_amount']) ? absint($_POST['paid_amount']) : $legacy_amt;
    if ($sel_amt < 1) $sel_amt = $paid_amt;
    $amount     = $paid_amt;
    $method   = isset($_POST['method']) ? sanitize_key(wp_unslash($_POST['method'])) : 'upi';
    if (!in_array($method, ['upi', 'bank', 'card'], true)) {
        $method = 'upi';
    }
    $utr           = isset($_POST['utr']) ? strtoupper(trim(sanitize_text_field(wp_unslash($_POST['utr'])))) : '';
    $transfer_type = isset($_POST['transfer_type']) ? strtoupper(trim(sanitize_text_field(wp_unslash($_POST['transfer_type'])))) : '';
    if (!in_array($transfer_type, ['', 'NEFT', 'IMPS', 'RTGS'], true)) {
        $transfer_type = '';
    }
    $pay_date      = isset($_POST['pay_date']) ? trim(sanitize_text_field(wp_unslash($_POST['pay_date']))) : '';
    $lang     = isset($_POST['lang']) ? sanitize_key(wp_unslash($_POST['lang'])) : 'en';
    if (!in_array($lang, ['en', 'ta', 'hi'], true)) {
        $lang = 'en';
    }

    $str = aamet_upi_strings($lang);

    $is_card = ($method === 'card');
    if ($is_card) {
        $paid_amt = 0;
        $amount   = $sel_amt;
    }

    if ($is_card ? ($sel_amt < 1) : ($amount < 1)) {
        wp_send_json_error(['message' => $str['errAmt'], 'field' => 'amount'], 400);
    }
    if ($name === '') {
        wp_send_json_error(['message' => $str['errName'], 'field' => 'name'], 400);
    }
    if ($email === '' || !is_email($email)) {
        wp_send_json_error(['message' => $str['errEmail'], 'field' => 'email'], 400);
    }
    $d = preg_replace('/\D+/', '', $mobile);
    if (strlen($d) === 11 && strpos($d, '0') === 0) $d = substr($d, 1);
    elseif (strlen($d) === 12 && strpos($d, '91') === 0) $d = substr($d, 2);
    if (!preg_match('/^[6-9]\d{9}$/', $d)) {
        wp_send_json_error(['message' => $str['errMobile'], 'field' => 'mobile'], 400);
    }
    if ($pan !== '' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
        wp_send_json_error(['message' => $str['errPan'], 'field' => 'pan'], 400);
    }
    if (!$is_card) {
        $utr_re = ($method === 'bank') ? '/^[A-Za-z0-9]{8,35}$/' : '/^[A-Za-z0-9]{12,22}$/';
        if (!preg_match($utr_re, $utr)) {
            $b_str = ($method === 'bank') ? aamet_bank_strings($lang) : [];
            wp_send_json_error(['message' => $b_str['errBankUtr'] ?? $str['errUtr'], 'field' => 'utr'], 400);
        }
    }
    if ($pay_date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $pay_date)) {
        $pay_date = '';
    }

    $now_str  = wp_date('Y-m-d H:i:s T');
    $amt_fmt  = aamet_fmt_inr_plain($paid_amt);
    $sel_fmt  = aamet_fmt_inr_plain($sel_amt);

    $pid = wp_insert_post([
        'post_type'   => 'aamet_donation',
        'post_status' => 'private',
        'post_title'  => $name . ' — ₹' . $amt_fmt,
    ]);
    if (!$pid || is_wp_error($pid)) {
        wp_send_json_error(['message' => 'Could not save donation confirmation.'], 500);
    }

    set_transient($rk, $cnt + 1, HOUR_IN_SECONDS);

    update_post_meta($pid, '_aamet_dn_received_at', $now_str);
    update_post_meta($pid, '_aamet_dn_name', $name);
    update_post_meta($pid, '_aamet_dn_email', $email);
    update_post_meta($pid, '_aamet_dn_mobile', $d);
    update_post_meta($pid, '_aamet_dn_pan', $pan);
    update_post_meta($pid, '_aamet_dn_anonymous', $anon);
    update_post_meta($pid, '_aamet_dn_selected_amount', (string) $sel_amt);
    update_post_meta($pid, '_aamet_dn_paid_amount', (string) $paid_amt);
    update_post_meta($pid, '_aamet_dn_amount', (string) $paid_amt);
    update_post_meta($pid, '_aamet_dn_verified_amount', '');
    update_post_meta($pid, '_aamet_dn_verified_at', '');
    update_post_meta($pid, '_aamet_dn_verified_by', '');
    update_post_meta($pid, '_aamet_dn_method', $method);
    update_post_meta($pid, '_aamet_dn_transfer_type', $transfer_type);
    update_post_meta($pid, '_aamet_dn_utr', $utr);
    update_post_meta($pid, '_aamet_dn_pay_date', $pay_date);
    update_post_meta($pid, '_aamet_dn_lang', $lang);
    $init_status = $is_card ? 'link_requested' : 'new';
    update_post_meta($pid, '_aamet_dn_status', $init_status);
    update_post_meta($pid, '_aamet_dn_notes', '');
    update_post_meta($pid, '_aamet_dn_receipt_id', '0');
    update_post_meta($pid, '_aamet_dn_receipt_no', '');
    update_post_meta($pid, '_aamet_dn_link_url', '');
    update_post_meta($pid, '_aamet_dn_link_sent_at', '');

    // Trust notification email (both Trust emails)
    $ct = function_exists('aamet_get_contact') ? aamet_get_contact() : [];
    $to = sanitize_email($ct['email1'] ?? 'aamet2025@gmail.com');
    $cc = sanitize_email($ct['email2'] ?? 'aamtms@gmail.com');
    $trust_headers = ['Content-Type: text/plain; charset=UTF-8'];
    if ($cc && $cc !== $to) {
        $trust_headers[] = 'Cc: ' . $cc;
    }
    $c_str = $is_card ? aamet_card_strings($lang) : [];
    $bk_suffix  = ($method === 'bank') ? ' ' . (aamet_bank_strings($lang)['notifySuffix'] ?? '· Bank') : '';
    $trust_subj = $is_card
        ? str_replace(['{sel}', '{name}'], [$sel_fmt, $name], $c_str['cdNotifyTpl'])
        : "New donation confirmation — ₹{$amt_fmt} ({$utr}){$bk_suffix}";
    $trust_body = implode("\n", [
        $is_card ? 'New card / net banking payment link request received:' : 'New donation confirmation received on the website:',
        '',
        'Donor: ' . $name . ($anon === '1' ? ' (Anonymous on public lists)' : ''),
        $is_card ? "Requested amount: ₹{$sel_fmt}" : "Selected ₹{$sel_fmt} · Declared paid ₹{$amt_fmt}",
        'Method: ' . strtoupper($method) . ($transfer_type !== '' ? " ({$transfer_type})" : ''),
        'UTR / Ref: ' . ($utr ?: '(pending payment)'),
        'Payment Date: ' . ($pay_date ?: '(not provided)'),
        'Email: ' . $email,
        'Mobile: ' . $d,
        'PAN: ' . ($pan ?: '(not provided)'),
        'Language: ' . strtoupper($lang),
        'Received: ' . $now_str,
        '',
        'Review in WordPress Admin: ' . admin_url('post.php?post=' . $pid . '&action=edit'),
    ]);
    $mailed = $to ? (bool) wp_mail($to, $trust_subj, $trust_body, $trust_headers) : false;

    // Donor acknowledgement email in submission language
    $ack_subj = $is_card ? $c_str['cdAckSubj'] : $str['ackSubject'];
    $ack_msg  = $is_card ? $c_str['cdSuccess'] : $str['success'];
    $ack_body = implode("\n", [
        $ack_msg,
        '',
        $str['yourGift'] . ': ₹' . ($is_card ? $sel_fmt : $amt_fmt),
        ($is_card ? '' : ($str['utr'] . ': ' . $utr)),
        '',
        'Arutguru Acchuthadasar Musical & Educational Trust',
        'https://aametngopy.org.in',
    ]);
    $ack_mailed = (bool) wp_mail($email, $ack_subj, $ack_body, ['Content-Type: text/plain; charset=UTF-8']);

    // Support non-JS standard POST form submission on Card page
    if ($is_card && empty($_POST['aamet_ajax'])) {
        $ref = wp_get_referer() ?: home_url('/donate/card/');
        wp_safe_redirect(add_query_arg('card_sent', '1', $ref));
        exit;
    }

    wp_send_json_success([
        'id'         => $pid,
        'mailed'     => $mailed,
        'ack_mailed' => $ack_mailed,
        'message'    => $ack_msg,
        'smtp_note'  => (!$mailed || !$ack_mailed) ? $str['smtpNote'] : '',
    ]);
}
add_action('admin_post_nopriv_aamet_donation', 'aamet_handle_donation_post');
add_action('admin_post_aamet_donation', 'aamet_handle_donation_post');

/**
 * Admin List Columns & Sorting.
 */
add_filter('manage_aamet_donation_posts_columns', function ($cols) {
    return [
        'cb'            => $cols['cb'] ?? '',
        'aamet_dn_rec'  => __('Received', 'aamet-blocks'),
        'title'         => __('Donor', 'aamet-blocks'),
        'aamet_dn_amt'  => __('Amount', 'aamet-blocks'),
        'aamet_dn_meth' => __('Method', 'aamet-blocks'),
        'aamet_dn_utr'  => __('UTR', 'aamet-blocks'),
        'aamet_dn_stat' => __('Status', 'aamet-blocks'),
    ];
});

add_filter('manage_edit-aamet_donation_sortable_columns', function ($cols) {
    $cols['aamet_dn_rec']  = 'date';
    $cols['title']         = 'title';
    $cols['aamet_dn_amt']  = 'aamet_dn_amt';
    $cols['aamet_dn_stat'] = 'aamet_dn_stat';
    return $cols;
});

function aamet_donation_status_badge($st) {
    $map = [
        'new'            => ['New', '#dbeafe', '#1e40af'],
        'link_requested' => ['Link requested', '#f3e8ff', '#6b21a8'],
        'link_sent'      => ['Link sent', '#e0f2fe', '#075985'],
        'verified'       => ['Verified', '#fef3c7', '#92400e'],
        'receipt_sent'   => ['Receipt sent', '#dcfce7', '#166534'],
    ];
    $info = $map[$st] ?? $map['new'];
    return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;background:' . $info[1] . ';color:' . $info[2] . '">' . esc_html($info[0]) . '</span>';
}

add_action('manage_aamet_donation_posts_custom_column', function ($col, $post_id) {
    if ($col === 'aamet_dn_rec') {
        echo esc_html(get_post_meta($post_id, '_aamet_dn_received_at', true) ?: get_the_date('Y-m-d H:i', $post_id));
    } elseif ($col === 'aamet_dn_amt') {
        $paid = (int) (get_post_meta($post_id, '_aamet_dn_paid_amount', true) ?: get_post_meta($post_id, '_aamet_dn_amount', true));
        $sel  = (int) get_post_meta($post_id, '_aamet_dn_selected_amount', true);
        echo '<strong>₹' . esc_html(aamet_fmt_inr_plain($paid)) . '</strong>';
        if ($sel > 0 && $sel !== $paid) {
            echo '<br><small style="color:#646970">selected ₹' . esc_html(aamet_fmt_inr_plain($sel)) . '</small>';
        }
    } elseif ($col === 'aamet_dn_meth') {
        $m  = strtoupper((string) (get_post_meta($post_id, '_aamet_dn_method', true) ?: 'UPI'));
        $tt = (string) get_post_meta($post_id, '_aamet_dn_transfer_type', true);
        echo '<code>' . esc_html($m) . '</code>';
        if ($tt !== '') {
            echo ' <small style="color:#475569;font-weight:600">' . esc_html($tt) . '</small>';
        }
    } elseif ($col === 'aamet_dn_utr') {
        echo '<code>' . esc_html((string) get_post_meta($post_id, '_aamet_dn_utr', true)) . '</code>';
    } elseif ($col === 'aamet_dn_stat') {
        echo aamet_donation_status_badge((string) get_post_meta($post_id, '_aamet_dn_status', true) ?: 'new');
    }
}, 10, 2);

/**
 * Admin Filter Dropdown + CSV Export button.
 */
add_action('restrict_manage_posts', function ($post_type) {
    if ($post_type !== 'aamet_donation') return;
    $st = isset($_GET['aamet_dn_status']) ? sanitize_key(wp_unslash($_GET['aamet_dn_status'])) : '';
    echo '<select name="aamet_dn_status">';
    echo '<option value="">' . esc_html__('All Statuses', 'aamet-blocks') . '</option>';
    echo '<option value="new"' . selected($st, 'new', false) . '>' . esc_html__('New', 'aamet-blocks') . '</option>';
    echo '<option value="link_requested"' . selected($st, 'link_requested', false) . '>' . esc_html__('Link requested', 'aamet-blocks') . '</option>';
    echo '<option value="link_sent"' . selected($st, 'link_sent', false) . '>' . esc_html__('Link sent', 'aamet-blocks') . '</option>';
    echo '<option value="verified"' . selected($st, 'verified', false) . '>' . esc_html__('Verified', 'aamet-blocks') . '</option>';
    echo '<option value="receipt_sent"' . selected($st, 'receipt_sent', false) . '>' . esc_html__('Receipt sent', 'aamet-blocks') . '</option>';
    echo '</select>';

    $csv_url = wp_nonce_url(add_query_arg([
        'action'          => 'aamet_donations_csv',
        'aamet_dn_status' => $st,
        'm'               => isset($_GET['m']) ? sanitize_text_field(wp_unslash($_GET['m'])) : '',
        's'               => isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '',
    ], admin_url('admin-post.php')), 'aamet_donations_csv');
    echo ' <a class="button" href="' . esc_url($csv_url) . '">' . esc_html__('Export CSV', 'aamet-blocks') . '</a>';
});

add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'aamet_donation') return;
    $mq = (array) $query->get('meta_query');
    if (!empty($_GET['aamet_dn_status'])) {
        $st = sanitize_key(wp_unslash($_GET['aamet_dn_status']));
        if (in_array($st, ['new', 'link_requested', 'link_sent', 'verified', 'receipt_sent'], true)) {
            $mq[] = ['key' => '_aamet_dn_status', 'value' => $st];
        }
    }
    if (!empty($mq)) {
        $query->set('meta_query', $mq);
    }
    if ($query->get('orderby') === 'aamet_dn_amt') {
        $query->set('meta_key', '_aamet_dn_amount');
        $query->set('orderby', 'meta_value_num');
    } elseif ($query->get('orderby') === 'aamet_dn_stat') {
        $query->set('meta_key', '_aamet_dn_status');
        $query->set('orderby', 'meta_value');
    }
});

/**
 * Extend admin search for donations to include UTR, email, mobile, receipt no.
 */
add_filter('posts_search', function ($search, $query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'aamet_donation') return $search;
    $s = trim((string) $query->get('s'));
    if ($s === '') return $search;
    global $wpdb;
    $like = '%' . $wpdb->esc_like($s) . '%';
    $meta_ids = $wpdb->get_col($wpdb->prepare(
        "SELECT DISTINCT post_id FROM {$wpdb->postmeta}
         WHERE meta_key IN ('_aamet_dn_name','_aamet_dn_email','_aamet_dn_mobile','_aamet_dn_utr','_aamet_dn_receipt_no')
           AND meta_value LIKE %s",
        $like
    ));
    if (!empty($meta_ids)) {
        $id_list = implode(',', array_map('absint', $meta_ids));
        $search = preg_replace('/\)\s*\)\s*$/', " OR ({$wpdb->posts}.ID IN ({$id_list}))) )", $search);
    }
    return $search;
}, 10, 2);

/**
 * CSV export matching current filter.
 */
add_action('admin_post_aamet_donations_csv', function () {
    if (!current_user_can('manage_options')) wp_die('Forbidden', 403);
    check_admin_referer('aamet_donations_csv');

    $args = [
        'post_type'      => 'aamet_donation',
        'post_status'    => 'private',
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ];
    if (!empty($_GET['aamet_dn_status'])) {
        $st = sanitize_key(wp_unslash($_GET['aamet_dn_status']));
        if (in_array($st, ['new', 'link_requested', 'link_sent', 'verified', 'receipt_sent'], true)) {
            $args['meta_query'] = [['key' => '_aamet_dn_status', 'value' => $st]];
        }
    }
    if (!empty($_GET['s'])) {
        $args['s'] = sanitize_text_field(wp_unslash($_GET['s']));
    }
    if (!empty($_GET['m']) && preg_match('/^\d{6}$/', $_GET['m'])) {
        $args['year']     = (int) substr($_GET['m'], 0, 4);
        $args['monthnum'] = (int) substr($_GET['m'], 4, 2);
    }

    $posts = get_posts($args);
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="aamet-donations-' . wp_date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Received', 'Name', 'Email', 'Mobile', 'PAN', 'Anonymous', 'Selected Amount', 'Paid Amount', 'Verified Amount', 'Verified At', 'Verified By', 'Method', 'Transfer Type', 'UTR', 'Payment Date', 'Link URL', 'Link Sent At', 'Lang', 'Status', 'Receipt No', 'Voided Receipts', 'Notes']);
    foreach ($posts as $p) {
        $paid_csv = get_post_meta($p->ID, '_aamet_dn_paid_amount', true) ?: get_post_meta($p->ID, '_aamet_dn_amount', true);
        $voids    = get_post_meta($p->ID, '_aamet_dn_voided_receipts', true);
        $void_str = is_array($voids) ? implode('; ', array_map(static function ($v) { return ($v['no'] ?? '') . ' (' . ($v['voided_at'] ?? '') . ')'; }, $voids)) : '';
        fputcsv($out, [
            $p->ID,
            get_post_meta($p->ID, '_aamet_dn_received_at', true),
            get_post_meta($p->ID, '_aamet_dn_name', true),
            get_post_meta($p->ID, '_aamet_dn_email', true),
            get_post_meta($p->ID, '_aamet_dn_mobile', true),
            get_post_meta($p->ID, '_aamet_dn_pan', true),
            get_post_meta($p->ID, '_aamet_dn_anonymous', true) === '1' ? 'Yes' : 'No',
            get_post_meta($p->ID, '_aamet_dn_selected_amount', true),
            $paid_csv,
            get_post_meta($p->ID, '_aamet_dn_verified_amount', true),
            get_post_meta($p->ID, '_aamet_dn_verified_at', true),
            get_post_meta($p->ID, '_aamet_dn_verified_by', true),
            get_post_meta($p->ID, '_aamet_dn_method', true),
            get_post_meta($p->ID, '_aamet_dn_transfer_type', true),
            get_post_meta($p->ID, '_aamet_dn_utr', true),
            get_post_meta($p->ID, '_aamet_dn_pay_date', true),
            get_post_meta($p->ID, '_aamet_dn_link_url', true),
            get_post_meta($p->ID, '_aamet_dn_link_sent_at', true),
            get_post_meta($p->ID, '_aamet_dn_lang', true),
            get_post_meta($p->ID, '_aamet_dn_status', true),
            get_post_meta($p->ID, '_aamet_dn_receipt_no', true),
            $void_str,
            get_post_meta($p->ID, '_aamet_dn_notes', true),
        ]);
    }
    fclose($out);
    exit;
});

/**
 * Donation Edit Screen Meta Box + Media Picker JS.
 */
add_action('add_meta_boxes', function () {
    add_meta_box('aamet_donation_detail', __('Donation Details & 80G Receipt Actions', 'aamet-blocks'), 'aamet_render_donation_metabox', 'aamet_donation', 'normal', 'high');
});

add_action('admin_enqueue_scripts', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && $screen->post_type === 'aamet_donation' && $screen->base === 'post') {
        wp_enqueue_media();
    }
});

function aamet_render_donation_metabox($post) {
    wp_nonce_field('aamet_dn_save_meta', 'aamet_dn_meta_nonce');
    $pid       = $post->ID;
    $rec_at    = get_post_meta($pid, '_aamet_dn_received_at', true);
    $name      = get_post_meta($pid, '_aamet_dn_name', true);
    $email     = get_post_meta($pid, '_aamet_dn_email', true);
    $mobile    = get_post_meta($pid, '_aamet_dn_mobile', true);
    $pan       = get_post_meta($pid, '_aamet_dn_pan', true);
    $anon      = get_post_meta($pid, '_aamet_dn_anonymous', true) === '1';
    $legacy    = (int) get_post_meta($pid, '_aamet_dn_amount', true);
    $sel_amt   = (int) (get_post_meta($pid, '_aamet_dn_selected_amount', true) ?: $legacy);
    $paid_amt  = (int) (get_post_meta($pid, '_aamet_dn_paid_amount', true) ?: $legacy);
    $ver_raw   = get_post_meta($pid, '_aamet_dn_verified_amount', true);
    $ver_amt   = $ver_raw !== '' ? (int) $ver_raw : 0;
    $ver_at    = (string) get_post_meta($pid, '_aamet_dn_verified_at', true);
    $ver_by    = (string) get_post_meta($pid, '_aamet_dn_verified_by', true);
    $amount    = $ver_amt > 0 ? $ver_amt : $paid_amt;
    $voided    = get_post_meta($pid, '_aamet_dn_voided_receipts', true);
    if (!is_array($voided)) $voided = [];
    $method    = get_post_meta($pid, '_aamet_dn_method', true) ?: 'upi';
    $utr       = get_post_meta($pid, '_aamet_dn_utr', true);
    $pay_date  = get_post_meta($pid, '_aamet_dn_pay_date', true);
    $lang      = get_post_meta($pid, '_aamet_dn_lang', true) ?: 'en';
    $status    = get_post_meta($pid, '_aamet_dn_status', true) ?: 'new';
    $notes     = get_post_meta($pid, '_aamet_dn_notes', true);
    $rcpt_id   = (int) get_post_meta($pid, '_aamet_dn_receipt_id', true);
    $rcpt_no   = get_post_meta($pid, '_aamet_dn_receipt_no', true);
    $rcpt_url  = $rcpt_id > 0 ? wp_get_attachment_url($rcpt_id) : '';

    $wa_text = [
        'en' => "Namaskaram {$name}, thank you for your ₹" . aamet_fmt_inr_plain($amount) . " donation (UTR: {$utr}) to Arutguru Acchuthadasar Trust.",
        'ta' => "வணக்கம் {$name}, அருட்குரு அச்சுததாசர் அறக்கட்டளைக்கு ₹" . aamet_fmt_inr_plain($amount) . " (UTR: {$utr}) நன்கொடை அளித்தமைக்கு நன்றி.",
        'hi' => "नमस्कार {$name}, अरुट्गुरु अच्चुतदासर ट्रस्ट को ₹" . aamet_fmt_inr_plain($amount) . " (UTR: {$utr}) दान हेतु धन्यवाद।",
    ];
    $wa_num  = preg_replace('/\D+/', '', (string) $mobile);
    if (strlen($wa_num) === 10) $wa_num = '91' . $wa_num;
    $wa_href = $wa_num ? 'https://wa.me/' . $wa_num . '?text=' . rawurlencode($wa_text[$lang] ?? $wa_text['en']) : '';

    $act_url = static function ($act) use ($pid) {
        return wp_nonce_url(add_query_arg(['action' => 'aamet_donation_action', 'post_id' => $pid, 'dn_act' => $act], admin_url('admin-post.php')), 'aamet_dn_act_' . $pid);
    };

    if (!empty($_GET['aamet_dn_msg'])) {
        $msg = sanitize_text_field(wp_unslash($_GET['aamet_dn_msg']));
        echo '<div class="notice notice-info inline" style="margin:0 0 12px"><p>' . esc_html($msg) . '</p></div>';
    }
    ?>
    <table class="form-table" role="presentation">
      <tr><th>Received At</th><td><?php echo esc_html($rec_at ?: $post->post_date); ?></td></tr>
      <tr><th>Donor Name</th><td><strong><?php echo esc_html($name); ?></strong><?php echo $anon ? ' <em style="color:#646970">(Anonymous on public lists)</em>' : ''; ?></td></tr>
      <tr><th>Email / Mobile</th><td><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a> &nbsp;·&nbsp; <?php echo esc_html($mobile); ?></td></tr>
      <tr><th>PAN</th><td><code><?php echo esc_html($pan ?: 'Not provided'); ?></code></td></tr>
      <tr><th>Amounts</th><td>
        <strong>Selected:</strong> ₹<?php echo esc_html(aamet_fmt_inr_plain($sel_amt)); ?> &nbsp;·&nbsp;
        <strong>Declared paid:</strong> ₹<?php echo esc_html(aamet_fmt_inr_plain($paid_amt)); ?> &nbsp;·&nbsp;
        <strong>Verified:</strong> <?php echo $ver_amt > 0 ? '₹' . esc_html(aamet_fmt_inr_plain($ver_amt)) . ($ver_at ? ' <small style="color:#646970">(' . esc_html($ver_at . ($ver_by ? ' by ' . $ver_by : '')) . ')</small>' : '') : '<em style="color:#b45309">Pending verification</em>'; ?>
      </td></tr>
      <tr><th>Method</th><td><code><?php echo esc_html(strtoupper($method)); ?></code><?php $tt_d = (string) get_post_meta($pid, '_aamet_dn_transfer_type', true); if ($tt_d !== '') echo ' · <strong>' . esc_html($tt_d) . '</strong>'; ?></td></tr>
      <tr><th>UTR / Gateway Ref</th><td><input type="text" name="aamet_dn_utr" value="<?php echo esc_attr($utr); ?>" style="min-width:240px"> &nbsp;·&nbsp; <?php echo esc_html($pay_date ?: '(not provided)'); ?></td></tr>
      <?php if ($method === 'card') :
        $link_url     = (string) get_post_meta($pid, '_aamet_dn_link_url', true);
        $link_sent_at = (string) get_post_meta($pid, '_aamet_dn_link_sent_at', true);
      ?>
      <tr>
        <th>Payment link URL</th>
        <td>
          <input type="url" id="aametLinkUrl" name="aamet_dn_link_url" value="<?php echo esc_attr($link_url); ?>" placeholder="https://..." style="width:100%;max-width:460px">
          <button type="button" class="button button-secondary" id="aametSendLinkBtn" data-href="<?php echo esc_url($act_url('send_link')); ?>" style="margin-left:6px">Send payment link</button>
          <?php if ($link_sent_at !== '') : ?>
            <div style="margin-top:4px;font-size:12px;color:#075985">Last sent: <?php echo esc_html($link_sent_at); ?></div>
          <?php endif; ?>
        </td>
      </tr>
      <?php endif; ?>
      <tr><th>Language</th><td><code><?php echo esc_html(strtoupper($lang)); ?></code></td></tr>
      <tr>
        <th>Status</th>
        <td>
          <select name="aamet_dn_status">
            <option value="new" <?php selected($status, 'new'); ?>>New</option>
            <option value="link_requested" <?php selected($status, 'link_requested'); ?>>Link requested</option>
            <option value="link_sent" <?php selected($status, 'link_sent'); ?>>Link sent</option>
            <option value="verified" <?php selected($status, 'verified'); ?>>Verified</option>
            <option value="receipt_sent" <?php selected($status, 'receipt_sent'); ?>>Receipt sent</option>
          </select>
        </td>
      </tr>
      <tr>
        <th>80G Receipt</th>
        <td>
          <input type="hidden" id="aamet_dn_receipt_id" name="aamet_dn_receipt_id" value="<?php echo (int) $rcpt_id; ?>">
          <div style="margin-bottom:8px">
            <strong>Receipt No:</strong> <code><?php echo esc_html($rcpt_no ?: 'Not generated yet'); ?></code>
            <?php if ($rcpt_url) : ?>
              &nbsp;·&nbsp; <a href="<?php echo esc_url($rcpt_url); ?>" target="_blank" rel="noopener">Open PDF ↗</a>
            <?php endif; ?>
          </div>
          <?php if (!empty($voided)) : ?>
            <div style="margin:6px 0 8px;padding:6px 10px;background:#fef3c7;border-radius:4px;font-size:12px;color:#92400e">
              <strong>Voided receipts (kept for audit):</strong>
              <?php foreach ($voided as $vr) :
                $v_url = !empty($vr['id']) ? wp_get_attachment_url((int) $vr['id']) : '';
              ?>
                <div>
                  <code><?php echo esc_html($vr['no'] ?? ''); ?></code>
                  (voided <?php echo esc_html($vr['voided_at'] ?? ''); ?><?php echo !empty($vr['reason']) ? ' — ' . esc_html($vr['reason']) : ''; ?>)
                  <?php if ($v_url) : ?> · <a href="<?php echo esc_url($v_url); ?>" target="_blank" rel="noopener">View PDF</a><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <button type="button" class="button" id="aametDnPickReceipt">Upload / choose signed receipt PDF</button>
          <span id="aametDnReceiptLabel" style="margin-left:8px;color:#50575e"></span>
        </td>
      </tr>
      <tr>
        <th>Admin Notes</th>
        <td><textarea name="aamet_dn_notes" rows="3" style="width:100%;max-width:540px"><?php echo esc_textarea($notes); ?></textarea></td>
      </tr>
    </table>

    <?php
    $is_verified = ($status === 'verified' || $status === 'receipt_sent') && $ver_amt >= 1;
    $has_receipt = ($rcpt_id > 0);
    ?>
    <div style="margin-top:16px;padding:12px;background:#f0fdf4;border:1px solid #86efac;border-radius:6px;display:flex;flex-wrap:wrap;gap:10px;align-items:center">
      <label for="aametVerifyAmt"><strong>Bank-matched amount (₹):</strong></label>
      <input type="number" id="aametVerifyAmt" min="1" step="1" value="<?php echo (int) ($ver_amt > 0 ? $ver_amt : $paid_amt); ?>" style="width:120px">
      <button type="button" class="button" id="aametVerifyBtn" data-href="<?php echo esc_url($act_url('verify')); ?>">Mark verified</button>
      <?php if (!$is_verified) : ?>
        <span style="color:#92400e;font-size:12px">Verify bank-matched amount before generating receipt.</span>
      <?php endif; ?>
    </div>
    <div style="margin-top:12px;padding-top:12px;border-top:1px solid #dcdcde;display:flex;flex-wrap:wrap;gap:8px;align-items:center">
      <?php if ($is_verified) : ?>
        <a class="button button-primary" href="<?php echo esc_url($act_url('gen_send')); ?>"><?php echo $has_receipt ? 'Send uploaded/saved receipt' : 'Generate &amp; send receipt'; ?></a>
      <?php else : ?>
        <button type="button" class="button button-primary" disabled title="Verify bank-matched amount first"><?php echo $has_receipt ? 'Send uploaded/saved receipt' : 'Generate &amp; send receipt'; ?></button>
      <?php endif; ?>
      <?php if ($rcpt_no !== '' && $is_verified) : ?>
        <button type="button" class="button" id="aametVoidBtn" data-href="<?php echo esc_url($act_url('void_reissue')); ?>">Void &amp; reissue receipt</button>
      <?php endif; ?>
      <?php if ($has_receipt) : ?>
        <a class="button" href="<?php echo esc_url($act_url('mark_sent')); ?>">Mark receipt sent</a>
      <?php else : ?>
        <button type="button" class="button" disabled title="Generate or upload a receipt first.">Mark receipt sent</button>
      <?php endif; ?>
      <?php if ($wa_href) : ?>
        <a class="button" href="<?php echo esc_url($wa_href); ?>" target="_blank" rel="noopener">WhatsApp donor ↗</a>
      <?php endif; ?>
    </div>
    <?php if (!$has_receipt) : ?>
      <p style="margin:6px 0 0;font-size:12px;color:#646970">Generate or upload a receipt first.</p>
    <?php endif; ?>
    <script>
    jQuery(function($){
      $('#aametVerifyBtn').on('click', function(){
        var v = parseInt($('#aametVerifyAmt').val(), 10);
        if (isNaN(v) || v < 1) { alert('Enter a valid bank-matched amount (>= 1).'); return; }
        window.location.href = $(this).data('href') + '&verified_amount=' + encodeURIComponent(String(v));
      });
      $('#aametSendLinkBtn').on('click', function(){
        var u = ($('#aametLinkUrl').val() || '').trim();
        if (!/^https:\/\//i.test(u)) { alert('Enter a valid https:// payment link URL.'); return; }
        window.location.href = $(this).data('href') + '&link_url=' + encodeURIComponent(u);
      });
      $('#aametVoidBtn').on('click', function(){
        var r = window.prompt('Reason for voiding receipt <?php echo esc_js($rcpt_no); ?>:', 'Amount correction');
        if (r === null) return;
        window.location.href = $(this).data('href') + '&void_reason=' + encodeURIComponent(r);
      });
      $('#aametDnPickReceipt').on('click', function(e){
        e.preventDefault();
        var frame = wp.media({ title: 'Choose Signed 80G Receipt PDF', library: { type: 'application/pdf' }, multiple: false });
        frame.on('select', function(){
          var att = frame.state().get('selection').first().toJSON();
          $('#aamet_dn_receipt_id').val(att.id);
          $('#aametDnReceiptLabel').text('Selected: ' + (att.filename || att.title) + ' — click Update to save.');
        });
        frame.open();
      });
    });
    </script>
    <?php
}

add_action('save_post_aamet_donation', function ($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['aamet_dn_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['aamet_dn_meta_nonce'])), 'aamet_dn_save_meta')) return;
    if (!current_user_can('manage_options')) return;
    if (isset($_POST['aamet_dn_notes'])) {
        update_post_meta($post_id, '_aamet_dn_notes', sanitize_textarea_field(wp_unslash($_POST['aamet_dn_notes'])));
    }
    if (isset($_POST['aamet_dn_receipt_id'])) {
        update_post_meta($post_id, '_aamet_dn_receipt_id', (string) absint($_POST['aamet_dn_receipt_id']));
    }
    if (isset($_POST['aamet_dn_utr'])) {
        update_post_meta($post_id, '_aamet_dn_utr', strtoupper(trim(sanitize_text_field(wp_unslash($_POST['aamet_dn_utr'])))));
    }
    if (isset($_POST['aamet_dn_link_url'])) {
        $lu = trim((string) wp_unslash($_POST['aamet_dn_link_url']));
        if ($lu === '' || stripos($lu, 'https://') === 0) {
            update_post_meta($post_id, '_aamet_dn_link_url', $lu === '' ? '' : esc_url_raw($lu));
        } else {
            set_transient('aamet_dn_status_warn_' . get_current_user_id(), 'Payment link URL must start with https://.', 60);
        }
    }
    if (isset($_POST['aamet_dn_status'])) {
        $st = sanitize_key(wp_unslash($_POST['aamet_dn_status']));
        if (in_array($st, ['new', 'link_requested', 'link_sent', 'verified', 'receipt_sent'], true)) {
            $has_rcpt = (int) get_post_meta($post_id, '_aamet_dn_receipt_id', true) > 0;
            $has_ver  = (int) get_post_meta($post_id, '_aamet_dn_verified_amount', true) >= 1;
            $has_link = (string) get_post_meta($post_id, '_aamet_dn_link_sent_at', true) !== '';
            if ($st === 'receipt_sent' && !$has_rcpt) {
                set_transient('aamet_dn_status_warn_' . get_current_user_id(), 'Status not changed: no receipt attached.', 60);
            } elseif ($st === 'verified' && !$has_ver) {
                set_transient('aamet_dn_status_warn_' . get_current_user_id(), 'Status not changed: use Mark verified with a bank-matched amount.', 60);
            } elseif ($st === 'link_sent' && !$has_link) {
                set_transient('aamet_dn_status_warn_' . get_current_user_id(), 'Status not changed: send the payment link first.', 60);
            } else {
                update_post_meta($post_id, '_aamet_dn_status', $st);
            }
        }
    }
});

/**
 * Helper: void current receipt on a donation (keep PDF & attachment intact) and issue the next sequential receipt.
 */
function aamet_void_and_reissue_receipt($pid, $reason = 'Amount correction') {
    $old_no = (string) get_post_meta($pid, '_aamet_dn_receipt_no', true);
    $old_id = (int) get_post_meta($pid, '_aamet_dn_receipt_id', true);
    $ver_amt = (int) get_post_meta($pid, '_aamet_dn_verified_amount', true);
    if ($ver_amt < 1) {
        return ['ok' => false, 'msg' => 'Verify bank-matched amount before reissuing receipt.'];
    }
    $now_str = wp_date('Y-m-d H:i:s T');

    if ($old_no !== '') {
        $voided = get_post_meta($pid, '_aamet_dn_voided_receipts', true);
        if (!is_array($voided)) $voided = [];
        $voided[] = [
            'no'        => $old_no,
            'id'        => $old_id,
            'voided_at' => $now_str,
            'reason'    => $reason,
        ];
        update_post_meta($pid, '_aamet_dn_voided_receipts', $voided);
        update_post_meta($pid, '_aamet_dn_voided_at', $now_str);
        update_post_meta($pid, '_aamet_dn_void_reason', $reason);
    }

    $new_no = aamet_next_receipt_no();
    $ct     = function_exists('aamet_get_contact') ? aamet_get_contact() : [];
    $bytes  = aamet_generate_80g_receipt_pdf([
        'receipt_no'    => $new_no,
        'replaces_no'   => $old_no,
        'issue_date'    => wp_date('d M Y'),
        'name'          => (string) get_post_meta($pid, '_aamet_dn_name', true),
        'email'         => (string) get_post_meta($pid, '_aamet_dn_email', true),
        'mobile'        => (string) get_post_meta($pid, '_aamet_dn_mobile', true),
        'pan'           => (string) get_post_meta($pid, '_aamet_dn_pan', true),
        'amount'        => $ver_amt,
        'method'        => aamet_donation_method_label($pid),
        'utr'           => (string) get_post_meta($pid, '_aamet_dn_utr', true),
        'pay_date'      => (string) get_post_meta($pid, '_aamet_dn_pay_date', true),
        'trust_address' => (string) ($ct['address_en'] ?? 'Lawspet, Puducherry, India  |  aametngopy.org.in'),
    ]);
    $safe_no = preg_replace('/[^A-Za-z0-9_-]/', '-', $new_no);
    $upload  = wp_upload_bits("AAMET-80G-{$safe_no}.pdf", null, $bytes);
    if (!empty($upload['error'])) {
        return ['ok' => false, 'msg' => 'PDF save failed: ' . $upload['error']];
    }
    $file_path = $upload['file'];
    $new_id = (int) wp_insert_attachment([
        'post_mime_type' => 'application/pdf',
        'post_title'     => '80G Receipt ' . $new_no,
        'post_status'    => 'inherit',
    ], $file_path, $pid);
    if ($new_id <= 0 || is_wp_error($new_id)) {
        return ['ok' => false, 'msg' => 'Attachment save failed.'];
    }

    update_post_meta($pid, '_aamet_dn_receipt_no', $new_no);
    update_post_meta($pid, '_aamet_dn_receipt_id', (string) $new_id);
    update_post_meta($pid, '_aamet_dn_status', 'receipt_sent');

    $lang = (string) (get_post_meta($pid, '_aamet_dn_lang', true) ?: 'en');
    $str  = aamet_upi_strings($lang);
    $donor_email = sanitize_email((string) get_post_meta($pid, '_aamet_dn_email', true));
    $donor_name  = (string) get_post_meta($pid, '_aamet_dn_name', true);
    $amt_fmt     = aamet_fmt_inr_plain($ver_amt);
    $corr_line   = $old_no !== ''
        ? str_replace(['{old}', '{amt}'], [$old_no, $amt_fmt], $str['corrEmailTpl'])
        : '';

    $mailed = false;
    if ($donor_email && file_exists($file_path)) {
        $subj = "Your 80G receipt — {$new_no}";
        $body = "Namaskaram {$donor_name},\n\n"
            . ($corr_line !== '' ? $corr_line . "\n\n" : '')
            . "Your official 80G donation receipt ({$new_no}) for ₹{$amt_fmt} is attached.\n\n"
            . "Warm regards,\nArutguru Acchuthadasar Musical & Educational Trust\nhttps://aametngopy.org.in";
        $mailed = (bool) wp_mail($donor_email, $subj, $body, ['Content-Type: text/plain; charset=UTF-8'], [$file_path]);
    }

    return [
        'ok'     => true,
        'old_no' => $old_no,
        'old_id' => $old_id,
        'new_no' => $new_no,
        'new_id' => $new_id,
        'mailed' => $mailed,
        'msg'    => $mailed
            ? "Voided {$old_no} (kept media #{$old_id}); reissued {$new_no} (media #{$new_id}) and emailed {$donor_email}."
            : "Voided {$old_no} (kept media #{$old_id}); reissued {$new_no} (media #{$new_id}); mail failed — check SMTP.",
    ];
}

/**
 * Admin Action Handler: verify, gen_send (gated on verified_amount), void_reissue, mark_sent.
 */
add_action('admin_post_aamet_donation_action', function () {
    if (!current_user_can('manage_options')) wp_die('Forbidden', 403);
    $pid = isset($_GET['post_id']) ? absint($_GET['post_id']) : 0;
    $act = isset($_GET['dn_act']) ? sanitize_key(wp_unslash($_GET['dn_act'])) : '';
    check_admin_referer('aamet_dn_act_' . $pid);
    if ($pid <= 0 || get_post_type($pid) !== 'aamet_donation') wp_die('Invalid donation', 400);

    $msg = '';
    if ($act === 'verify') {
        $ver_amt = isset($_GET['verified_amount']) ? absint($_GET['verified_amount']) : 0;
        if ($ver_amt < 1) {
            $ver_amt = (int) (get_post_meta($pid, '_aamet_dn_paid_amount', true) ?: get_post_meta($pid, '_aamet_dn_amount', true));
        }
        $user = wp_get_current_user();
        update_post_meta($pid, '_aamet_dn_verified_amount', (string) $ver_amt);
        if ((string) get_post_meta($pid, '_aamet_dn_method', true) === 'card') {
            update_post_meta($pid, '_aamet_dn_paid_amount', (string) $ver_amt);
            update_post_meta($pid, '_aamet_dn_amount', (string) $ver_amt);
        }
        update_post_meta($pid, '_aamet_dn_verified_at', wp_date('Y-m-d H:i:s T'));
        update_post_meta($pid, '_aamet_dn_verified_by', $user->user_login ?: 'admin');
        update_post_meta($pid, '_aamet_dn_status', 'verified');
        $msg = 'Donation verified at ₹' . aamet_fmt_inr_plain($ver_amt) . '.';
    } elseif ($act === 'send_link') {
        $link_url = isset($_GET['link_url']) ? trim((string) wp_unslash($_GET['link_url'])) : '';
        if ($link_url === '' || stripos($link_url, 'https://') !== 0) {
            $msg = 'Payment link rejected: URL must start with https://.';
        } else {
            $link_url = esc_url_raw($link_url);
            $lang     = (string) (get_post_meta($pid, '_aamet_dn_lang', true) ?: 'en');
            $c_str    = aamet_card_strings($lang);
            $sel_amt  = (int) (get_post_meta($pid, '_aamet_dn_selected_amount', true) ?: get_post_meta($pid, '_aamet_dn_amount', true));
            $amt_fmt  = aamet_fmt_inr_plain($sel_amt);
            $d_email  = sanitize_email((string) get_post_meta($pid, '_aamet_dn_email', true));
            $d_name   = (string) get_post_meta($pid, '_aamet_dn_name', true);
            $subj     = str_replace('{amt}', $amt_fmt, $c_str['linkSubjTpl']);
            $body     = "Namaskaram {$d_name},\n\n"
                . str_replace('{amt}', $amt_fmt, $c_str['linkLineTpl']) . "\n\n"
                . "Secure payment link:\n{$link_url}\n\n"
                . "Support: aamet2025@gmail.com | +91 97894 40664\n"
                . "Arutguru Acchuthadasar Musical & Educational Trust\nhttps://aametngopy.org.in";
            $mailed = $d_email ? (bool) wp_mail($d_email, $subj, $body, ['Content-Type: text/plain; charset=UTF-8']) : false;
            update_post_meta($pid, '_aamet_dn_link_url', $link_url);
            update_post_meta($pid, '_aamet_dn_link_sent_at', wp_date('Y-m-d H:i:s T'));
            update_post_meta($pid, '_aamet_dn_status', 'link_sent');
            $msg = $mailed
                ? "Payment link sent to {$d_email} (status: Link sent)."
                : "Payment link saved (mail failed — check SMTP). Status set to Link sent.";
        }
    } elseif ($act === 'mark_sent') {
        $rcpt_id = (int) get_post_meta($pid, '_aamet_dn_receipt_id', true);
        if ($rcpt_id <= 0) {
            $msg = 'Status not changed: no receipt attached. Generate or upload a receipt first.';
        } else {
            update_post_meta($pid, '_aamet_dn_status', 'receipt_sent');
            $msg = 'Donation marked as receipt sent.';
        }
    } elseif ($act === 'void_reissue') {
        $reason = isset($_GET['void_reason']) ? sanitize_text_field(wp_unslash($_GET['void_reason'])) : 'Amount correction';
        $res = aamet_void_and_reissue_receipt($pid, $reason ?: 'Amount correction');
        $msg = $res['msg'];
    } elseif ($act === 'gen_send') {
        $st      = (string) get_post_meta($pid, '_aamet_dn_status', true);
        $ver_amt = (int) get_post_meta($pid, '_aamet_dn_verified_amount', true);
        if (!in_array($st, ['verified', 'receipt_sent'], true) || $ver_amt < 1) {
            $msg = 'Receipt generation blocked: mark the donation verified with bank-matched amount first.';
        } else {
            $rcpt_id = (int) get_post_meta($pid, '_aamet_dn_receipt_id', true);
            $rcpt_no = (string) get_post_meta($pid, '_aamet_dn_receipt_no', true);
            if ($rcpt_no === '') {
                $rcpt_no = aamet_next_receipt_no();
                update_post_meta($pid, '_aamet_dn_receipt_no', $rcpt_no);
            }

            $file_path = $rcpt_id > 0 ? get_attached_file($rcpt_id) : '';
            if (!$file_path || !file_exists($file_path)) {
                $ct = function_exists('aamet_get_contact') ? aamet_get_contact() : [];
                $bytes = aamet_generate_80g_receipt_pdf([
                    'receipt_no'    => $rcpt_no,
                    'issue_date'    => wp_date('d M Y'),
                    'name'          => (string) get_post_meta($pid, '_aamet_dn_name', true),
                    'email'         => (string) get_post_meta($pid, '_aamet_dn_email', true),
                    'mobile'        => (string) get_post_meta($pid, '_aamet_dn_mobile', true),
                    'pan'           => (string) get_post_meta($pid, '_aamet_dn_pan', true),
                    'amount'        => $ver_amt,
                    'method'        => aamet_donation_method_label($pid),
                    'utr'           => (string) get_post_meta($pid, '_aamet_dn_utr', true),
                    'pay_date'      => (string) get_post_meta($pid, '_aamet_dn_pay_date', true),
                    'trust_address' => (string) ($ct['address_en'] ?? 'Lawspet, Puducherry, India  |  aametngopy.org.in'),
                ]);
                $safe_no = preg_replace('/[^A-Za-z0-9_-]/', '-', $rcpt_no);
                $upload  = wp_upload_bits("AAMET-80G-{$safe_no}.pdf", null, $bytes);
                if (!empty($upload['error'])) {
                    $msg = 'PDF save failed: ' . $upload['error'];
                } else {
                    $file_path = $upload['file'];
                    $att_id = wp_insert_attachment([
                        'post_mime_type' => 'application/pdf',
                        'post_title'     => '80G Receipt ' . $rcpt_no,
                        'post_status'    => 'inherit',
                    ], $file_path, $pid);
                    if (!is_wp_error($att_id) && $att_id > 0) {
                        $rcpt_id = (int) $att_id;
                        update_post_meta($pid, '_aamet_dn_receipt_id', (string) $rcpt_id);
                    }
                }
            }

            $donor_email = sanitize_email((string) get_post_meta($pid, '_aamet_dn_email', true));
            $donor_name  = (string) get_post_meta($pid, '_aamet_dn_name', true);
            $mailed = false;
            if ($donor_email && $file_path && file_exists($file_path)) {
                $subj = "Your 80G receipt — {$rcpt_no}";
                $body = "Namaskaram {$donor_name},\n\nThank you for your generous donation to Arutguru Acchuthadasar Musical & Educational Trust.\nYour official 80G donation receipt ({$rcpt_no}) is attached.\n\nWarm regards,\nArutguru Acchuthadasar Musical & Educational Trust\nhttps://aametngopy.org.in";
                $mailed = (bool) wp_mail($donor_email, $subj, $body, ['Content-Type: text/plain; charset=UTF-8'], [$file_path]);
            }
            update_post_meta($pid, '_aamet_dn_status', 'receipt_sent');
            $msg = $mailed
                ? "Receipt {$rcpt_no} sent to {$donor_email}."
                : "Receipt {$rcpt_no} saved (mail delivery failed — check SMTP). Status set to receipt_sent.";
        }
    }

    wp_safe_redirect(add_query_arg(['post' => $pid, 'action' => 'edit', 'aamet_dn_msg' => $msg], admin_url('post.php')));
    exit;
});

/**
 * Owner-authorized one-time correction for Donation Record 931:
 * selected_amount=1000, paid_amount=1, verified_amount=1; void 0001 (keep file), reissue 0002 with replaces-line + correction email.
 */
add_action('admin_init', function () {
    if (!current_user_can('manage_options') || wp_doing_ajax()) return;
    if (get_option('aamet_fix_931_v1') === '1') return;
    $p = get_post(931);
    if (!$p instanceof WP_Post || $p->post_type !== 'aamet_donation') return;

    $name = (string) get_post_meta(931, '_aamet_dn_name', true);
    update_post_meta(931, '_aamet_dn_selected_amount', '1000');
    update_post_meta(931, '_aamet_dn_paid_amount', '1');
    update_post_meta(931, '_aamet_dn_amount', '1');
    update_post_meta(931, '_aamet_dn_verified_amount', '1');
    update_post_meta(931, '_aamet_dn_verified_at', wp_date('Y-m-d H:i:s T'));
    update_post_meta(931, '_aamet_dn_verified_by', 'owner');
    wp_update_post(['ID' => 931, 'post_title' => ($name ?: 'Donor') . ' — ₹1']);

    $res = aamet_void_and_reissue_receipt(931, 'Owner confirmed bank credit was ₹1 (selected pill was ₹1,000)');
    update_option('aamet_fix_931_report', $res['msg'], false);
    update_option('aamet_fix_931_v1', '1', false);
}, 30);

add_action('admin_notices', function () {
    if (!current_user_can('manage_options')) return;
    $warn_key = 'aamet_dn_status_warn_' . get_current_user_id();
    $warn = (string) get_transient($warn_key);
    if ($warn !== '') {
        delete_transient($warn_key);
        echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html($warn) . '</p></div>';
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== 'aamet_donation') return;
    $rep = (string) get_option('aamet_fix_931_report', '');
    if ($rep !== '') {
        echo '<div class="notice notice-success is-dismissible"><p><strong>Record 931 correction complete:</strong> ' . esc_html($rep) . '</p></div>';
    }
});

/**
 * Owner-approved one-time cleanup of test donation 934 (+ its receipt media).
 * Strictly preserves record 931 and its receipt chain (0001 / media 932, 0002 / media 933).
 */
add_action('admin_init', function () {
    if (!current_user_can('manage_options') || wp_doing_ajax()) return;
    if (get_option('aamet_cleanup_934_v1') === '1') return;
    $p = get_post(934);
    if ($p instanceof WP_Post && $p->post_type === 'aamet_donation') {
        $rcpt_id = (int) get_post_meta(934, '_aamet_dn_receipt_id', true);
        if ($rcpt_id > 0 && !in_array($rcpt_id, [932, 933], true)) {
            wp_trash_post($rcpt_id);
        }
        wp_trash_post(934);
    }
    update_option('aamet_cleanup_934_v1', '1', false);
}, 35);
