<?php
/**
 * Render callback for aamet/enquiry-form.
 * Matches direction/aamet-reference.html fmHTML("enqForm","enq") & compact "ct" form.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$kind = isset($attributes['kind']) ? $attributes['kind'] : 'enq';
$lang = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';

$str_all = [
    'en' => [
        'enqLegApp'     => 'Applicant',
        'enqLegAddr'    => 'Address & Region',
        'enqLegContact' => 'Contact & Message',
        'courseInterest'=> 'Course of interest',
        'notSure'       => 'Not sure yet',
        'courseSelected'=> 'selected — complete the enquiry form',
        'name'          => 'Name',
        'fatherName'    => 'Father name',
        'motherName'    => 'Mother name',
        'guardianName'  => 'Guardian',
        'gender'        => 'Gender',
        'selGender'     => 'Select gender',
        'gMale'         => 'Male',
        'gFemale'       => 'Female',
        'gOther'        => 'Other',
        'dob'           => 'Date of birth',
        'badDob'        => 'Enter a valid date of birth (not in the future).',
        'address'       => 'Address',
        'state'         => 'State / UT',
        'selState'      => 'Select state',
        'city'          => 'City / Town',
        'phCitySel'     => 'Select state first',
        'phTypeCity'    => 'Type your city / town',
        'constituency'  => 'Constituency',
        'phConstSel'    => 'Select city first',
        'phTypeConst'   => 'Type your constituency',
        'email'         => 'Email',
        'badEmail'      => 'Enter a valid email address.',
        'phoneLabel'    => 'Phone number',
        'badPhone'      => 'Enter a valid 10-digit Indian mobile number (6–9).',
        'phoneemail'    => 'Phone / Email',
        'badcontact'    => 'Enter a valid phone number or email.',
        'message'       => 'Your message',
        'submit'        => 'Submit',
        'required'      => 'This field is required.',
        'checkForm'     => 'Please check the form.',
        'successT'      => 'Thank you — received.',
        'successP'      => 'Your enquiry has been recorded by the Trust office. We reply within one working day.',
        'another'       => 'Submit another',
    ],
    'ta' => [
        'enqLegApp'     => 'விண்ணப்பதாரர்',
        'enqLegAddr'    => 'முகவரி & பகுதி',
        'enqLegContact' => 'தொடர்பு & செய்தி',
        'courseInterest'=> 'விருப்பமுள்ள பாடநெறி',
        'notSure'       => 'இன்னும் உறுதியாகத் தெரியவில்லை',
        'courseSelected'=> 'தேர்ந்தெடுக்கப்பட்டது — விசாரணைப் படிவத்தைப் பூர்த்தி செய்யவும்',
        'name'          => 'பெயர்',
        'fatherName'    => 'தந்தை பெயர்',
        'motherName'    => 'தாய் பெயர்',
        'guardianName'  => 'பாதுகாவலர்',
        'gender'        => 'பாலினம்',
        'selGender'     => 'பாலினம் தேர்க',
        'gMale'         => 'ஆண்',
        'gFemale'       => 'பெண்',
        'gOther'        => 'மற்றவை',
        'dob'           => 'பிறந்த தேதி',
        'badDob'        => 'சரியான பிறந்த தேதியை உள்ளிடவும்.',
        'address'       => 'முகவரி',
        'state'         => 'மாநிலம் / யூ.பி.',
        'selState'      => 'மாநிலம் தேர்க',
        'city'          => 'நகரம் / ஊர்',
        'phCitySel'     => 'முதலில் மாநிலத்தை தேர்ந்தெடுக்கவும்',
        'phTypeCity'    => 'நகரம் / ஊரை உள்ளிடவும்',
        'constituency'  => 'தொகுதி',
        'phConstSel'    => 'முதலில் நகரத்தை தேர்ந்தெடுக்கவும்',
        'phTypeConst'   => 'தொகுதியை உள்ளிடவும்',
        'email'         => 'மின்னஞ்சல்',
        'badEmail'      => 'சரியான மின்னஞ்சல் முகவரியை உள்ளிடவும்.',
        'phoneLabel'    => 'தொலைபேசி எண்',
        'badPhone'      => 'சரியான 10 இலக்க இந்திய கைபேசி எண்ணை உள்ளிடவும் (6–9).',
        'phoneemail'    => 'தொலைபேசி / மின்னஞ்சல்',
        'badcontact'    => 'சரியான தொலைபேசி எண் அல்லது மின்னஞ்சல் உள்ளிடுக.',
        'message'       => 'உங்கள் செய்தி',
        'submit'        => 'சமர்ப்பி',
        'required'      => 'இப்புலம் தேவை.',
        'checkForm'     => 'படிவத்தைச் சரிபார்க்கவும்.',
        'successT'      => 'நன்றி — பெறப்பட்டது.',
        'successP'      => 'உங்கள் விசாரணை அறக்கட்டளை அலுவலகத்தில் பதிவு செய்யப்பட்டுள்ளது. ஒரு வேலை நாளுக்குள் பதிலளிப்போம்.',
        'another'       => 'மற்றொன்று சமர்ப்பி',
    ],
    'hi' => [
        'enqLegApp'     => 'आवेदक',
        'enqLegAddr'    => 'पता एवं क्षेत्र',
        'enqLegContact' => 'संपर्क एवं संदेश',
        'courseInterest'=> 'रुचि का पाठ्यक्रम',
        'notSure'       => 'अभी निश्चित नहीं',
        'courseSelected'=> 'चयनित — पूछताछ फ़ॉर्म पूरा करें',
        'name'          => 'नाम',
        'fatherName'    => 'पिता का नाम',
        'motherName'    => 'माता का नाम',
        'guardianName'  => 'अभिभावक',
        'gender'        => 'लिंग',
        'selGender'     => 'लिंग चुनें',
        'gMale'         => 'पुरुष',
        'gFemale'       => 'महिला',
        'gOther'        => 'अन्य',
        'dob'           => 'जन्म तिथि',
        'badDob'        => 'मान्य जन्म तिथि दर्ज करें (भविष्य की नहीं)।',
        'address'       => 'पता',
        'state'         => 'राज्य / केंद्र शासित प्रदेश',
        'selState'      => 'राज्य चुनें',
        'city'          => 'शहर / नगर',
        'phCitySel'     => 'पहले राज्य चुनें',
        'phTypeCity'    => 'शहर / नगर लिखें',
        'constituency'  => 'निर्वाचन क्षेत्र',
        'phConstSel'    => 'पहले शहर चुनें',
        'phTypeConst'   => 'निर्वाचन क्षेत्र लिखें',
        'email'         => 'ईमेल',
        'badEmail'      => 'मान्य ईमेल पता दर्ज करें।',
        'phoneLabel'    => 'फ़ोन नंबर',
        'badPhone'      => '6–9 से शुरू होने वाला 10 अंकों का मान्य मोबाइल नंबर दर्ज करें।',
        'phoneemail'    => 'फ़ोन / ईमेल',
        'badcontact'    => 'मान्य फ़ोन नंबर या ईमेल दर्ज करें।',
        'message'       => 'आपका संदेश',
        'submit'        => 'भेजें',
        'required'      => 'यह फ़ील्ड आवश्यक है।',
        'checkForm'     => 'कृपया फ़ॉर्म जाँचें।',
        'successT'      => 'धन्यवाद — प्राप्त हुआ।',
        'successP'      => 'आपकी पूछताछ ट्रस्ट कार्यालय में दर्ज हो गई है। हम एक कार्य दिवस के भीतर उत्तर देते हैं।',
        'another'       => 'एक और भेजें',
    ],
];
$t = $str_all[$lang] ?? $str_all['en'];

$courses = [
    ['id' => 'bharatanatyam', 'en' => 'Bharatanatyam', 'ta' => 'பரதநாட்டியம்', 'hi' => 'भरतनाट्यम'],
    ['id' => 'vocal',         'en' => 'Vocal',         'ta' => 'குரலிசை',       'hi' => 'गायन'],
    ['id' => 'veena',         'en' => 'Veena',         'ta' => 'யாழிசை',       'hi' => 'वीणा'],
    ['id' => 'flute',         'en' => 'Flute',         'ta' => 'குழலிசை',      'hi' => 'बांसुरी'],
    ['id' => 'violin',        'en' => 'Violin',        'ta' => 'பிடிலிசை',      'hi' => 'वायलिन'],
    ['id' => 'harmonium',     'en' => 'Harmonium',     'ta' => 'ஆர்மோனியம்',    'hi' => 'हारमोनियम'],
    ['id' => 'mridangam',     'en' => 'Mridangam',     'ta' => 'முழவிசை',      'hi' => 'मृदंगम'],
    ['id' => 'tabla',         'en' => 'Tabla',         'ta' => 'தபலா',         'hi' => 'तबला'],
];

$states_in = [
    'Andaman and Nicobar Islands', 'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar',
    'Chandigarh', 'Chhattisgarh', 'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Goa',
    'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jammu and Kashmir', 'Jharkhand',
    'Karnataka', 'Kerala', 'Ladakh', 'Lakshadweep', 'Madhya Pradesh',
    'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland',
    'Odisha', 'Puducherry', 'Punjab', 'Rajasthan', 'Sikkim',
    'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
];

$course_param = isset($_GET['course']) ? strtolower(trim(sanitize_text_field(wp_unslash($_GET['course'])))) : '';
$preselect_en = '';
if ($course_param !== '') {
    foreach ($courses as $c) {
        if ($c['id'] === $course_param || strtolower($c['en']) === $course_param) {
            $preselect_en = $c['en'];
            break;
        }
    }
}

$fid      = ($kind === 'enq') ? 'enqForm' : 'ctForm';
$today    = wp_date('Y-m-d');
$wrapper_attrs = get_block_wrapper_attributes();
$i18n_attr = wp_json_encode($t);
$courses_attr = wp_json_encode($courses);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-form="enquiry" data-kind="<?php echo esc_attr($kind); ?>" data-i18n="<?php echo esc_attr($i18n_attr); ?>" data-courses="<?php echo esc_attr($courses_attr); ?>" data-preselect="<?php echo esc_attr($preselect_en); ?>">
  <form class="fm" data-form="<?php echo esc_attr($kind); ?>" id="<?php echo esc_attr($fid); ?>" novalidate>
    <input type="text" name="aamet_hp" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;width:1px;height:1px" aria-hidden="true">
    <?php if ($kind === 'enq') : ?>
      <fieldset>
        <legend><?php echo esc_html($t['enqLegApp']); ?></legend>
        <div class="full">
          <div>
            <label for="<?php echo esc_attr($fid); ?>-course"><?php echo esc_html($t['courseInterest']); ?></label>
            <select id="<?php echo esc_attr($fid); ?>-course" name="course">
              <option value=""><?php echo esc_html($t['notSure']); ?></option>
              <?php foreach ($courses as $c) :
                  $loc = ($lang === 'hi') ? $c['hi'] : $c['ta'];
                  $sel = ($preselect_en === $c['en']) ? ' selected' : '';
              ?>
                <option value="<?php echo esc_attr($c['en']); ?>" data-slug="<?php echo esc_attr($c['id']); ?>"<?php echo $sel; ?>><?php echo esc_html($c['en'] . ' · ' . $loc); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="row2">
          <div>
            <label for="<?php echo esc_attr($fid); ?>-n"><?php echo esc_html($t['name']); ?> *</label>
            <input id="<?php echo esc_attr($fid); ?>-n" name="name" required autocomplete="name" aria-describedby="<?php echo esc_attr($fid); ?>-n-err">
            <div class="err" id="<?php echo esc_attr($fid); ?>-n-err" role="alert"><?php echo esc_html($t['required']); ?></div>
          </div>
          <div>
            <label for="<?php echo esc_attr($fid); ?>-father"><?php echo esc_html($t['fatherName']); ?></label>
            <input id="<?php echo esc_attr($fid); ?>-father" name="father">
          </div>
        </div>
        <div class="row2">
          <div>
            <label for="<?php echo esc_attr($fid); ?>-mother"><?php echo esc_html($t['motherName']); ?></label>
            <input id="<?php echo esc_attr($fid); ?>-mother" name="mother">
          </div>
          <div>
            <label for="<?php echo esc_attr($fid); ?>-guardian"><?php echo esc_html($t['guardianName']); ?></label>
            <input id="<?php echo esc_attr($fid); ?>-guardian" name="guardian">
          </div>
        </div>
        <div class="row2">
          <div>
            <label for="<?php echo esc_attr($fid); ?>-gender"><?php echo esc_html($t['gender']); ?> *</label>
            <select id="<?php echo esc_attr($fid); ?>-gender" name="gender" required aria-describedby="<?php echo esc_attr($fid); ?>-gender-err">
              <option value=""><?php echo esc_html($t['selGender']); ?></option>
              <option value="Male"><?php echo esc_html($t['gMale']); ?></option>
              <option value="Female"><?php echo esc_html($t['gFemale']); ?></option>
              <option value="Other"><?php echo esc_html($t['gOther']); ?></option>
            </select>
            <div class="err" id="<?php echo esc_attr($fid); ?>-gender-err" role="alert"><?php echo esc_html($t['required']); ?></div>
          </div>
          <div>
            <label for="<?php echo esc_attr($fid); ?>-dob"><?php echo esc_html($t['dob']); ?> *</label>
            <input id="<?php echo esc_attr($fid); ?>-dob" name="dob" type="date" max="<?php echo esc_attr($today); ?>" required aria-describedby="<?php echo esc_attr($fid); ?>-dob-err">
            <div class="err" id="<?php echo esc_attr($fid); ?>-dob-err" role="alert"><?php echo esc_html($t['badDob']); ?></div>
          </div>
        </div>
      </fieldset>
      <fieldset>
        <legend><?php echo esc_html($t['enqLegAddr']); ?></legend>
        <div class="full">
          <label for="<?php echo esc_attr($fid); ?>-addr"><?php echo esc_html($t['address']); ?></label>
          <textarea id="<?php echo esc_attr($fid); ?>-addr" name="address" rows="2" style="min-height:64px"></textarea>
        </div>
        <div class="row2">
          <div>
            <label for="<?php echo esc_attr($fid); ?>-state"><?php echo esc_html($t['state']); ?> *</label>
            <select id="<?php echo esc_attr($fid); ?>-state" name="state" required aria-describedby="<?php echo esc_attr($fid); ?>-state-err">
              <option value=""><?php echo esc_html($t['selState']); ?></option>
              <?php foreach ($states_in as $st) : ?>
                <option value="<?php echo esc_attr($st); ?>"><?php echo esc_html($st); ?></option>
              <?php endforeach; ?>
            </select>
            <div class="err" id="<?php echo esc_attr($fid); ?>-state-err" role="alert"><?php echo esc_html($t['required']); ?></div>
          </div>
          <div>
            <label for="<?php echo esc_attr($fid); ?>-city"><?php echo esc_html($t['city']); ?> *</label>
            <input id="<?php echo esc_attr($fid); ?>-city" name="city" list="<?php echo esc_attr($fid); ?>-city-list" placeholder="<?php echo esc_attr($t['phCitySel']); ?>" required autocomplete="off" aria-describedby="<?php echo esc_attr($fid); ?>-city-err">
            <datalist id="<?php echo esc_attr($fid); ?>-city-list"></datalist>
            <div class="err" id="<?php echo esc_attr($fid); ?>-city-err" role="alert"><?php echo esc_html($t['required']); ?></div>
          </div>
        </div>
        <div class="full">
          <label for="<?php echo esc_attr($fid); ?>-const"><?php echo esc_html($t['constituency']); ?></label>
          <input id="<?php echo esc_attr($fid); ?>-const" name="constituency" list="<?php echo esc_attr($fid); ?>-const-list" placeholder="<?php echo esc_attr($t['phConstSel']); ?>" autocomplete="off">
          <datalist id="<?php echo esc_attr($fid); ?>-const-list"></datalist>
        </div>
      </fieldset>
      <fieldset>
        <legend><?php echo esc_html($t['enqLegContact']); ?></legend>
        <div class="row2">
          <div>
            <label for="<?php echo esc_attr($fid); ?>-email"><?php echo esc_html($t['email']); ?></label>
            <input id="<?php echo esc_attr($fid); ?>-email" name="email" type="email" autocomplete="email" aria-describedby="<?php echo esc_attr($fid); ?>-email-err">
            <div class="err" id="<?php echo esc_attr($fid); ?>-email-err" role="alert"><?php echo esc_html($t['badEmail']); ?></div>
          </div>
          <div>
            <label for="<?php echo esc_attr($fid); ?>-phone"><?php echo esc_html($t['phoneLabel']); ?> *</label>
            <input id="<?php echo esc_attr($fid); ?>-phone" name="phone" type="tel" required autocomplete="tel" aria-describedby="<?php echo esc_attr($fid); ?>-phone-err">
            <div class="err" id="<?php echo esc_attr($fid); ?>-phone-err" role="alert"><?php echo esc_html($t['badPhone']); ?></div>
          </div>
        </div>
        <div class="full">
          <label for="<?php echo esc_attr($fid); ?>-m"><?php echo esc_html($t['message']); ?></label>
          <textarea id="<?php echo esc_attr($fid); ?>-m" name="message"></textarea>
        </div>
      </fieldset>
      <div>
        <button class="btn btn-maroon" type="submit"><svg class="ic" aria-hidden="true"><use href="#i-check"/></svg><?php echo esc_html($t['submit']); ?></button>
      </div>
    <?php else : ?>
      <div class="row2">
        <div>
          <label for="<?php echo esc_attr($fid); ?>-n"><?php echo esc_html($t['name']); ?> *</label>
          <input id="<?php echo esc_attr($fid); ?>-n" name="name" required aria-describedby="<?php echo esc_attr($fid); ?>-n-err">
          <div class="err" id="<?php echo esc_attr($fid); ?>-n-err" role="alert"><?php echo esc_html($t['required']); ?></div>
        </div>
        <div>
          <label for="<?php echo esc_attr($fid); ?>-c"><?php echo esc_html($t['phoneemail']); ?> *</label>
          <input id="<?php echo esc_attr($fid); ?>-c" name="contact" required aria-describedby="<?php echo esc_attr($fid); ?>-c-err">
          <div class="err" id="<?php echo esc_attr($fid); ?>-c-err" role="alert"><?php echo esc_html($t['badcontact']); ?></div>
        </div>
      </div>
      <div>
        <label for="<?php echo esc_attr($fid); ?>-m"><?php echo esc_html($t['message']); ?> *</label>
        <textarea id="<?php echo esc_attr($fid); ?>-m" name="message" required aria-describedby="<?php echo esc_attr($fid); ?>-m-err"></textarea>
        <div class="err" id="<?php echo esc_attr($fid); ?>-m-err" role="alert"><?php echo esc_html($t['required']); ?></div>
      </div>
      <div>
        <button class="btn btn-maroon" type="submit"><svg class="ic" aria-hidden="true"><use href="#i-check"/></svg><?php echo esc_html($t['submit']); ?></button>
      </div>
    <?php endif; ?>
  </form>
</div>
