<?php

/*
 * Kiswahili validation messages for the rules the storefront uses. Anything not
 * listed here falls back to English (config app.fallback_locale).
 */
return [
    'accepted' => ':attribute lazima ikubaliwe.',
    'after' => ':attribute lazima iwe tarehe baada ya :date.',
    'after_or_equal' => ':attribute lazima iwe tarehe ya :date au baada yake.',
    'alpha_dash' => ':attribute inaweza kuwa na herufi, namba, vistari na mistari ya chini pekee.',
    'array' => ':attribute lazima iwe orodha.',
    'before' => ':attribute lazima iwe tarehe kabla ya :date.',
    'before_or_equal' => ':attribute lazima iwe tarehe ya :date au kabla yake.',
    'boolean' => ':attribute lazima iwe ndiyo au hapana.',
    'confirmed' => 'Uthibitisho wa :attribute haulingani.',
    'date' => ':attribute si tarehe sahihi.',
    'date_format' => ':attribute hailingani na muundo :format.',
    'digits_between' => ':attribute lazima iwe na tarakimu kati ya :min na :max.',
    'email' => ':attribute lazima iwe anwani sahihi ya barua pepe.',
    'exists' => ':attribute uliyochagua si sahihi.',
    'gt' => ['numeric' => ':attribute lazima iwe kubwa kuliko :value.'],
    'image' => ':attribute lazima iwe picha.',
    'in' => ':attribute uliyochagua si sahihi.',
    'integer' => ':attribute lazima iwe namba kamili.',
    'max' => [
        'array' => ':attribute isizidi vitu :max.',
        'file' => ':attribute isizidi kilobaiti :max.',
        'numeric' => ':attribute isizidi :max.',
        'string' => ':attribute isizidi herufi :max.',
    ],
    'mimes' => ':attribute lazima iwe faili la aina: :values.',
    'min' => [
        'array' => ':attribute lazima iwe na angalau vitu :min.',
        'file' => ':attribute lazima iwe angalau kilobaiti :min.',
        'numeric' => ':attribute lazima iwe angalau :min.',
        'string' => ':attribute lazima iwe na angalau herufi :min.',
    ],
    'numeric' => ':attribute lazima iwe namba.',
    'password' => [
        'letters' => ':attribute lazima iwe na angalau herufi moja.',
        'mixed' => ':attribute lazima iwe na angalau herufi kubwa moja na ndogo moja.',
        'numbers' => ':attribute lazima iwe na angalau namba moja.',
        'symbols' => ':attribute lazima iwe na angalau alama moja.',
        'uncompromised' => ':attribute uliyoweka imeonekana kwenye uvujaji wa taarifa. Tafadhali chagua nyingine.',
    ],
    'regex' => 'Muundo wa :attribute si sahihi.',
    'required' => ':attribute inahitajika.',
    'required_if' => ':attribute inahitajika pale :other ni :value.',
    'required_without' => ':attribute inahitajika pale :values haipo.',
    'same' => ':attribute na :other lazima zilingane.',
    'string' => ':attribute lazima iwe maandishi.',
    'unique' => ':attribute hii tayari imetumika.',
    'url' => ':attribute lazima iwe kiungo sahihi.',

    'attributes' => [
        'name' => 'jina', 'email' => 'barua pepe', 'phone' => 'namba ya simu', 'password' => 'nenosiri',
        'current_password' => 'nenosiri la sasa', 'password_confirmation' => 'uthibitisho wa nenosiri',
        'rating' => 'nyota', 'title' => 'kichwa', 'body' => 'maoni', 'code' => 'msimbo wa punguzo',
        'label' => 'jina la anwani', 'recipient_name' => 'jina la mpokeaji', 'line1' => 'anwani',
        'line2' => 'maelezo ya ziada ya anwani', 'city' => 'mji', 'region' => 'mkoa',
        'postal_code' => 'msimbo wa posta', 'notes' => 'maelezo', 'quantity' => 'idadi',
    ],
];
