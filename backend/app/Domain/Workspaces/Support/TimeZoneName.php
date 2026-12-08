<?php

namespace App\Domain\Workspaces\Support;

/**
 * Browsers report time zones by their CLDR names, some of which IANA has since renamed
 * (Chrome sends "Asia/Calcutta", not "Asia/Kolkata"). Servers that read the system tz
 * database, such as Ubuntu without tzdata-legacy, do not know the older names at all,
 * so they are mapped to the current name before validation and storage.
 */
final class TimeZoneName
{
    /** @var array<string, string> Older name reported by browsers => current IANA name. */
    private const RENAMED = [
        'Africa/Asmera' => 'Africa/Asmara',
        'America/Buenos_Aires' => 'America/Argentina/Buenos_Aires',
        'America/Catamarca' => 'America/Argentina/Catamarca',
        'America/Coral_Harbour' => 'America/Atikokan',
        'America/Cordoba' => 'America/Argentina/Cordoba',
        'America/Godthab' => 'America/Nuuk',
        'America/Indianapolis' => 'America/Indiana/Indianapolis',
        'America/Jujuy' => 'America/Argentina/Jujuy',
        'America/Louisville' => 'America/Kentucky/Louisville',
        'America/Mendoza' => 'America/Argentina/Mendoza',
        'Asia/Calcutta' => 'Asia/Kolkata',
        'Asia/Katmandu' => 'Asia/Kathmandu',
        'Asia/Rangoon' => 'Asia/Yangon',
        'Asia/Saigon' => 'Asia/Ho_Chi_Minh',
        'Atlantic/Faeroe' => 'Atlantic/Faroe',
        'Etc/GMT' => 'UTC',
        'Etc/UTC' => 'UTC',
        'Europe/Kiev' => 'Europe/Kyiv',
        'Pacific/Enderbury' => 'Pacific/Kanton',
        'Pacific/Ponape' => 'Pacific/Pohnpei',
        'Pacific/Truk' => 'Pacific/Chuuk',
    ];

    /** The current name for a time zone; names that were never renamed come back unchanged. */
    public static function current(string $name): string
    {
        return self::RENAMED[$name] ?? $name;
    }

    /**
     * @return list<string>
     */
    public static function currentNames(): array
    {
        return array_values(array_unique(self::RENAMED));
    }
}
