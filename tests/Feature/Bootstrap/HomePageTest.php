<?php

// Spec: .kiro/specs/project-bootstrap/requirements.md

it('BOOT-REQ-018: shows the English Oracle Sticks placeholder page', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertSee('<title>Oracle Sticks</title>', false)
        ->assertSee('random number generator')
        ->assertDontSee('Laravel has an incredibly rich ecosystem');
});

it('BOOT-REQ-019: answers the /up health check', function () {
    $this->get('/up')->assertOk();
});
