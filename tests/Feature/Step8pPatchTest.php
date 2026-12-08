<?php

it('password recovery: the login page links to it and the request page opens', function () {
    $this->get('/admin/login')->assertOk()->assertSee('Forgot password', false);
    $this->get('/admin/password-reset/request')->assertOk();
});
