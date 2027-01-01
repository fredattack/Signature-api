<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fans tab
    |--------------------------------------------------------------------------
    |
    | Off until the legal texts are online, the existing accounts were told
    | 30 days before, and someone looks at the reports every day. While it is
    | off, the app hides the tab and every address under /v1/fans answers 404.
    |
    */

    'enabled' => (bool) env('FANS_ENABLED', false),

    /*
    | Every picture waits for a person before the other fans see it. Setting
    | this to false leaves the pictures without any filter, which the App Store
    | does not allow: plug an automatic filter in PublishPostAction first.
    */
    'review_pictures' => (bool) env('FANS_REVIEW_PICTURES', true),

    /*
    | The challenges are part of signIdol+: the others see them, but cannot
    | play. Off, everyone plays: useful to try them before signIdol+ is sold.
    */
    'challenges_need_plus' => (bool) env('FANS_CHALLENGES_NEED_PLUS', true),

    /*
    | Version of the rules to accept before the first publication. A new version
    | is asked again to everyone.
    */
    'rules_version' => 1,

    'minimum_age' => 13,
    'adult_age' => 18,

    'phrase_length' => 140,
    'page_size' => 20,

    /*
    | A selfie can join its event from the day before to a few days after.
    */
    'event_grace_days' => 7,
    'signing_now_hours' => 3,
    'groups_per_post' => 3,

    /*
    | The bingo of an event: nine cells, three in a row to win. The app has the
    | words of these keys in each language.
    */
    'bingo' => ['singer', 'cyclist', 'actor', 'local', 'any', 'duo', 'comedian', 'footballer', 'creator'],

    /*
    | A prize and its rules must exist in all of these before a contest opens.
    */
    'locales' => ['fr', 'en', 'nl', 'it', 'de', 'es'],

    /*
    | Words refused in the pseudos, the phrases and the names of the groups.
    | Compared word by word, without accents nor capitals.
    */
    'refused_words' => [
        // fr
        'connard', 'connasse', 'conne', 'encule', 'enculee', 'pute', 'putes', 'salope', 'salopes', 'pd', 'pede', 'tapette', 'gouine', 'negre', 'bougnoule', 'youpin', 'batard', 'nique', 'niquer', 'violer',
        // en
        'fuck', 'fucking', 'fucker', 'bitch', 'cunt', 'whore', 'slut', 'nigger', 'nigga', 'faggot', 'kike', 'rape', 'rapist', 'porn', 'pussy', 'asshole',
        // nl
        'hoer', 'kut', 'kutwijf', 'flikker', 'neger', 'mongool', 'kanker', 'klootzak',
        // it
        'puttana', 'stronzo', 'stronza', 'frocio', 'negraccio', 'cazzo', 'vaffanculo',
        // de
        'hure', 'fotze', 'schlampe', 'arschloch', 'schwuchtel', 'wichser', 'ficken',
        // es
        'puta', 'putas', 'maricon', 'zorra', 'cabron', 'gilipollas', 'polla', 'joder',
        // all
        'nazi', 'hitler', 'porno', 'xxx',
    ],

];
