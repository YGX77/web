<?php

namespace App\Admin\Resources;

use Illuminate\Http\Request;

/** Administrators (full access). Only an administrator can add, edit or remove administrators. */
class AdminResource extends UserResource
{
    public static string $label = 'المديرون';

    public static string $singular = 'مدير';

    public static string $permission = 'roles.manage';

    protected static string $mode = 'admins';

    public static function canAccess(Request $request): bool
    {
        return $request->user()->isAdmin();
    }
}
