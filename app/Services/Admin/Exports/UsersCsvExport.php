<?php

namespace App\Services\Admin\Exports;

use App\Support\CsvCell;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsersCsvExport
{
    /** @param array<string, mixed> $filters */
    public function export(array $filters, ?string $search = null): StreamedResponse
    {
        $users = User::filterAdminDirectory($filters)
            ->matchingNameOrEmail($search)
            ->with('roles')
            ->orderBy('name')
            ->get();

        $fileName = 'users-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($users) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Name', 'Email', 'Roles', 'Status', 'Joined']);

            foreach ($users as $user) {
                fputcsv($handle, [
                    CsvCell::safe($user->name),
                    CsvCell::safe($user->email),
                    CsvCell::safe($user->roles->pluck('name')->implode(', ')),
                    $user->email_verified_at ? 'Verified' : 'Unverified',
                    $user->created_at->format('Y-m-d'),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
