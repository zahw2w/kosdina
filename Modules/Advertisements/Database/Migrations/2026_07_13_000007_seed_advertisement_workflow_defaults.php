<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $states = [
            ['key' => 'Draft', 'name' => 'Draft'],
            ['key' => 'PendingReview', 'name' => 'Pending Review'],
            ['key' => 'NeedCorrection', 'name' => 'Need Correction'],
            ['key' => 'Rejected', 'name' => 'Rejected'],
            ['key' => 'Approved', 'name' => 'Approved'],
            ['key' => 'Published', 'name' => 'Published'],
            ['key' => 'Paused', 'name' => 'Paused'],
            ['key' => 'Expired', 'name' => 'Expired'],
            ['key' => 'Sold', 'name' => 'Sold'],
            ['key' => 'Archived', 'name' => 'Archived'],
            ['key' => 'Deleted', 'name' => 'Deleted'],
        ];

        foreach ($states as $s) {
            DB::table('advertisement_workflow_states')->updateOrInsert(['key' => $s['key']], $s);
        }

        $transitions = [
            ['key' => 'submit', 'name' => 'Submit', 'from_state' => 'Draft', 'to_state' => 'PendingReview', 'role_required' => null],
            ['key' => 'approve', 'name' => 'Approve', 'from_state' => 'PendingReview', 'to_state' => 'Approved', 'role_required' => 'Operator'],
            ['key' => 'reject', 'name' => 'Reject', 'from_state' => 'PendingReview', 'to_state' => 'Rejected', 'role_required' => 'Operator'],
            ['key' => 'request_correction', 'name' => 'Request Correction', 'from_state' => 'PendingReview', 'to_state' => 'NeedCorrection', 'role_required' => 'Operator'],
            ['key' => 'publish', 'name' => 'Publish', 'from_state' => 'Approved', 'to_state' => 'Published', 'role_required' => 'Admin'],
            ['key' => 'pause', 'name' => 'Pause', 'from_state' => 'Published', 'to_state' => 'Paused', 'role_required' => 'Admin'],
            ['key' => 'resume', 'name' => 'Resume', 'from_state' => 'Paused', 'to_state' => 'Published', 'role_required' => 'Admin'],
            ['key' => 'mark_sold', 'name' => 'Mark As Sold', 'from_state' => 'Published', 'to_state' => 'Sold', 'role_required' => 'Admin'],
            ['key' => 'expire', 'name' => 'Expire', 'from_state' => 'Published', 'to_state' => 'Expired', 'role_required' => null],
            ['key' => 'archive_from_rejected', 'name' => 'Archive From Rejected', 'from_state' => 'Rejected', 'to_state' => 'Archived', 'role_required' => 'Admin'],
            ['key' => 'archive_from_published', 'name' => 'Archive From Published', 'from_state' => 'Published', 'to_state' => 'Archived', 'role_required' => 'Admin'],
            ['key' => 'restore', 'name' => 'Restore', 'from_state' => 'Archived', 'to_state' => 'Draft', 'role_required' => 'Senior Operator'],
        ];

        foreach ($transitions as $t) {
            DB::table('advertisement_workflow_transitions')->updateOrInsert(['key' => $t['key']], $t);
        }
    }

    public function down(): void
    {
        DB::table('advertisement_workflow_transitions')->whereIn('key', [
            'submit','approve','reject','request_correction','publish','pause','resume','mark_sold','expire','archive_from_rejected','archive_from_published','restore'
        ])->delete();

        DB::table('advertisement_workflow_states')->whereIn('key', [
            'Draft','PendingReview','NeedCorrection','Rejected','Approved','Published','Paused','Expired','Sold','Archived','Deleted'
        ])->delete();
    }
};
