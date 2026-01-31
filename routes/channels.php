'''<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The required channels are declared here, but you
| may also register them when they are used in the application.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Tenant-specific channels
Broadcast::channel('tenant.{tenantId}', function ($user, $tenantId) {
    return $user->tenant_id === (int) $tenantId;
});

// Payment notifications
Broadcast::channel('payments.{studentId}', function ($user, $studentId) {
    return true;
});

// Exam notifications
Broadcast::channel('exams.{examId}', function ($user, $examId) {
    return true;
});

// Invoice notifications
Broadcast::channel('invoices.{invoiceId}', function ($user, $invoiceId) {
    return true;
});

// Admin notifications
Broadcast::channel('admin.notifications', function ($user) {
    return $user->is_admin;
});

// School notifications
Broadcast::channel('school.{schoolId}', function ($user, $schoolId) {
    return $user->school_id === (int) $schoolId;
});
'''
