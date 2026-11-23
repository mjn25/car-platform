<?php

namespace App\Modules\Admin\Console\Commands;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\PasswordPolicy;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * C §6.1 (C-T09): the ONLY way to create the first owner. Interactive input,
 * no fixed password in seeders or .env. Further admins are created by the
 * owner from the panel (C14), not here.
 */
final class CreateOwnerCommand extends Command
{
    protected $signature = 'admin:create-owner';

    public function __construct()
    {
        parent::__construct();
        $this->description = __('admin.owner.description');
    }

    public function handle(): int
    {
        $min = (int) Settings::get('admin.password_min_length');

        $email = mb_strtolower(trim((string) $this->ask(__('admin.owner.prompt_email'))));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error(__('admin.owner.invalid_email'));

            return self::FAILURE;
        }

        if (Admin::where('email', $email)->exists()) {
            $this->error(__('admin.owner.email_taken'));

            return self::FAILURE;
        }

        $password = (string) $this->secret(__('admin.owner.prompt_password', ['min' => $min]));
        $passwordConfirm = (string) $this->secret(__('admin.owner.prompt_confirm'));

        if ($password !== $passwordConfirm) {
            $this->error(__('admin.password.mismatch'));

            return self::FAILURE;
        }

        $violations = PasswordPolicy::violations($password);
        if ($violations !== []) {
            $this->error($violations[0]);

            return self::FAILURE;
        }

        // the owner role always exists (seeded by the migration); ensure it
        $roleId = DB::table('admin_roles')->where('name', 'owner')->value('id');
        if ($roleId === null) {
            $this->error(__('admin.owner.role_missing'));

            return self::FAILURE;
        }

        $admin = new Admin([
            'name' => __('admin.owner.default_name'),
            'email' => $email,
            'password' => $password,
            'status' => Admin::STATUS_ACTIVE,
            'must_change_password' => false,
        ]);
        $admin->save();

        DB::table('admin_role_assignments')->insert([
            'admin_id' => $admin->id,
            'role_id' => (int) $roleId,
            'created_at' => now(),
        ]);

        AuditLogger::record(
            'admin.created',
            Actor::system(),
            Subject::make('admin', (int) $admin->id),
            ['role' => 'owner'],
            true
        );

        $this->info(__('admin.owner.created', ['email' => $email]));
        $this->line(__('admin.owner.enrollment_note'));

        return self::SUCCESS;
    }
}
