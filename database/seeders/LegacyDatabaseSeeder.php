<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LegacyDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sqlPath = database_path('seeders/data/legacy_u317479555_db_owner.sql');

        if (! file_exists($sqlPath)) {
            throw new \RuntimeException("Legacy SQL file not found at: {$sqlPath}");
        }

        $sql = file_get_contents($sqlPath);
        $parsed = $this->parseInserts($sql);

        $users = $parsed['user'] ?? [];
        $properties = $parsed['property'] ?? [];
        $bookings = $parsed['booking'] ?? [];

        DB::transaction(function () use ($users, $properties, $bookings) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
            }

            // 1. Seed users (preserve exact IDs, convert $2b$ bcrypt prefix to $2y$ for PHP compatibility)
            foreach ($users as $row) {
                [$id, $name, $email, $password, $role, $createdAt, $updatedAt] = $row;

                $rawPassword = (string) $password;
                $normalizedPassword = preg_match('/^\$2[abx]\$/', $rawPassword)
                    ? '$2y$'.substr($rawPassword, 4)
                    : $rawPassword;

                DB::table('users')->updateOrInsert(
                    ['id' => $id],
                    [
                        'name' => trim((string) $name),
                        'email' => strtolower(trim((string) $email)),
                        'password' => $normalizedPassword,
                        'role' => $role ?: 'CLIENT',
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                    ]
                );
            }

            // 2. Seed properties
            foreach ($properties as $row) {
                [$id, $name, $address, $thumbnailPath, $ownerId, $createdAt, $updatedAt] = $row;

                DB::table('properties')->updateOrInsert(
                    ['id' => $id],
                    [
                        'name' => trim((string) $name),
                        'address' => trim((string) $address),
                        'thumbnail_path' => $thumbnailPath !== null && trim((string) $thumbnailPath) !== '' ? trim((string) $thumbnailPath) : null,
                        'owner_id' => $ownerId,
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                    ]
                );

                if ($ownerId !== null && trim((string) $ownerId) !== '') {
                    DB::table('property_owner')->updateOrInsert(
                        [
                            'property_id' => $id,
                            'user_id' => $ownerId,
                        ],
                        [
                            'created_at' => $createdAt,
                            'updated_at' => $updatedAt,
                        ]
                    );
                }
            }

            // 3. Seed bookings (Option A: preserve ALL rows including inverted dates & duplicates)
            foreach ($bookings as $row) {
                [
                    $id,
                    $propertyId,
                    $guestName,
                    $legacyGuestEmail,
                    $guestPhone,
                    $checkIn,
                    $checkOut,
                    $price,
                    $status,
                    $createdAt,
                    $updatedAt,
                    $legacyBookingCode,
                ] = $row;

                $rawEmailOrCode = trim((string) ($legacyGuestEmail ?? ''));
                $rawBookingCode = trim((string) ($legacyBookingCode ?? ''));

                $guestEmail = null;
                $bookingCode = $rawBookingCode !== '' ? $rawBookingCode : null;

                if ($rawEmailOrCode !== '') {
                    if (filter_var($rawEmailOrCode, FILTER_VALIDATE_EMAIL)) {
                        $guestEmail = strtolower($rawEmailOrCode);
                    } else {
                        $bookingCode = $bookingCode ?? $this->normalizeBookingCode($rawEmailOrCode);
                    }
                } elseif ($bookingCode !== null) {
                    $bookingCode = $this->normalizeBookingCode($bookingCode);
                }

                $cleanPhone = trim((string) ($guestPhone ?? ''));

                DB::table('bookings')->updateOrInsert(
                    ['id' => $id],
                    [
                        'property_id' => $propertyId,
                        'guest_name' => trim((string) $guestName),
                        'booking_code' => $bookingCode,
                        'guest_email' => $guestEmail,
                        'guest_phone' => $cleanPhone !== '' ? $cleanPhone : null,
                        'check_in' => $checkIn,
                        'check_out' => $checkOut,
                        'price' => $price,
                        'status' => in_array($status, ['PENDING', 'COMPLETED', 'CANCELLED'], true) ? $status : 'PENDING',
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                    ]
                );
            }

            // 4. Default settings (USD conversion rate)
            DB::table('settings')->updateOrInsert(
                ['key_name' => 'usd_rate'],
                [
                    'id' => 'setting-usd-rate',
                    'value' => (string) config('app.usd_rate', 17500),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            if (DB::getDriverName() === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        });

        if ($this->command) {
            $this->command->info(sprintf(
                'Imported legacy data: %d users, %d properties, %d bookings.',
                count($users),
                count($properties),
                count($bookings)
            ));
        }
    }

    private function normalizeBookingCode(string $code): string
    {
        $trimmed = trim($code);
        if (preg_match('/^hm[a-z0-9]+$/i', $trimmed)) {
            return strtoupper($trimmed);
        }

        return $trimmed;
    }

    /**
     * Parse INSERT INTO `table` (...) VALUES (...), (...); statements safely.
     *
     * @return array<string, array<int, array<int, mixed>>>
     */
    private function parseInserts(string $sql): array
    {
        $results = [];
        $len = strlen($sql);
        $offset = 0;

        while (preg_match('/INSERT\s+INTO\s+`?([a-zA-Z0-9_]+)`?\s*\([^)]+\)\s*VALUES\s*/i', $sql, $match, PREG_OFFSET_CAPTURE, $offset)) {
            $table = $match[1][0];
            $pos = $match[0][1] + strlen($match[0][0]);

            $results[$table] = $results[$table] ?? [];

            while ($pos < $len) {
                while ($pos < $len && ctype_space($sql[$pos])) {
                    $pos++;
                }

                if ($pos >= $len || $sql[$pos] === ';') {
                    $pos++;
                    break;
                }

                if ($sql[$pos] === ',') {
                    $pos++;
                    continue;
                }

                if ($sql[$pos] !== '(') {
                    break;
                }

                $pos++; // skip '('
                $row = [];

                while ($pos < $len) {
                    while ($pos < $len && ctype_space($sql[$pos])) {
                        $pos++;
                    }

                    if ($pos < $len && $sql[$pos] === '\'') {
                        $pos++; // skip opening quote
                        $value = '';
                        while ($pos < $len) {
                            $ch = $sql[$pos];
                            if ($ch === '\\' && $pos + 1 < $len) {
                                $next = $sql[$pos + 1];
                                $value .= match ($next) {
                                    'n' => "\n",
                                    'r' => "\r",
                                    't' => "\t",
                                    '0' => "\0",
                                    default => $next,
                                };
                                $pos += 2;
                                continue;
                            }
                            if ($ch === '\'') {
                                if ($pos + 1 < $len && $sql[$pos + 1] === '\'') {
                                    $value .= '\'';
                                    $pos += 2;
                                    continue;
                                }
                                $pos++; // closing quote
                                break;
                            }
                            $value .= $ch;
                            $pos++;
                        }
                        $row[] = $value;
                    } else {
                        $start = $pos;
                        while ($pos < $len && $sql[$pos] !== ',' && $sql[$pos] !== ')') {
                            $pos++;
                        }
                        $token = trim(substr($sql, $start, $pos - $start));
                        if (strcasecmp($token, 'NULL') === 0) {
                            $row[] = null;
                        } else {
                            $row[] = $token;
                        }
                    }

                    while ($pos < $len && ctype_space($sql[$pos])) {
                        $pos++;
                    }

                    if ($pos < $len && $sql[$pos] === ',') {
                        $pos++;
                        continue;
                    }

                    if ($pos < $len && $sql[$pos] === ')') {
                        $pos++;
                        break;
                    }
                }

                $results[$table][] = $row;
            }

            $offset = $pos;
        }

        return $results;
    }
}
