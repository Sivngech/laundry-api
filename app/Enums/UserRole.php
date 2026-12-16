<?php

namespace App\Enums;

/**
 * Roles stored in the team-owned `users.role` column (varchar(20), NOT NULL).
 */
enum UserRole: string
{
    case Customer = 'customer';
    case Admin = 'admin';
    case DeliveryStaff = 'delivery_staff';

    /**
     * The only role a user can receive through public registration.
     */
    public static function publicDefault(): self
    {
        return self::Customer;
    }

    /**
     * All role values, e.g. for validation rules in admin-only features.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
