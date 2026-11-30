<?php

namespace App\Admin\Resources;

/** Instructors, supervisors and administrators. */
class StaffResource extends UserResource
{
    public static string $label = 'المدربون والمشرفون';

    public static string $singular = 'عضو فريق';

    public static string $permission = 'staff.manage';

    protected static string $mode = 'staff';
}
