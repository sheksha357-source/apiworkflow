<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class UserImportController extends Controller
{
    public function index()
    {
        return view('uploadfile');
    }

    public function importBatch(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.name' => ['nullable', 'string', 'max:255'],
            'rows.*.email' => ['nullable', 'string', 'max:255'],
            'rows.*.password' => ['nullable', 'string', 'max:255'],
        ]);
    

        $results = [];
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($payload['rows'] as $index => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            $password = (string) ($row['password'] ?? '');

            $validator = Validator::make(
                ['name' => $name, 'email' => $email],
                [
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['required', 'email', 'max:255'],
                ]
            );

            if ($validator->fails()) {
                $failed++;
                $results[] = [
                    'row' => $index,
                    'email' => $email,
                    'status' => 'failed',
                    'message' => $validator->errors()->first(),
                ];
                continue;
            }

            $resolvedPassword = trim($password) !== '' ? $password : Str::password(12);
            $user = User::where('email', $email)->first();

            if ($user) {
                $user->update([
                    'name' => $name,
                    'password' => Hash::make($resolvedPassword),
                ]);

                $updated++;
                $results[] = [
                    'row' => $index,
                    'email' => $email,
                    'status' => 'updated',
                    'message' => 'Existing user updated.',
                ];
                continue;
            }

            User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($resolvedPassword),
            ]);

            $created++;
            $results[] = [
                'row' => $index,
                'email' => $email,
                'status' => 'created',
                'message' => 'User created.',
            ];
        }

        return response()->json([
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => $failed,
            'results' => $results,
        ]);
    }
}
