<?php

/*
 * ADR-0004: the domain core is plain PHP. Nothing under app/Domain may depend on Laravel or on our adapters.
 */

arch('sec_adr0004_domain_has_no_framework')
    ->expect('App\Domain')
    ->not->toUse(['Illuminate', 'App\Infrastructure', 'App\Http']);
