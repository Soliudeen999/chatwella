<?php

declare(strict_types=1);

use App\Mail\InviteStaffMail;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));

Route::get('/preview/emails/invite', function (): InviteStaffMail {
    return new InviteStaffMail(
        email: 'preview@chatwella.test',
        token: 'sample-invite-token-123',
    );
})->name('preview.emails.invite');
