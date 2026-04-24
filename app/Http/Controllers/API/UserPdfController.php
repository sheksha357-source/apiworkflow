<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UserPdfController extends Controller
{
    public function download(Request $request): Response
    {
        $user = $request->user();

        $lines = [
            'User Details',
            '',
            'ID: ' . $user->id,
            'Name: ' . $user->name,
            'Email: ' . $user->email,
            'Created At: ' . optional($user->created_at)->toDateTimeString(),
            'Updated At: ' . optional($user->updated_at)->toDateTimeString(),
        ];

        $pdf = $this->buildPdf($lines);
        $filename = 'user-' . $user->id . '.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function downloadAllUsersCsv(): Response
    {
        $users = User::query()
            ->orderBy('id')
            ->get(['id', 'name', 'email', 'created_at', 'updated_at']);

        return response()->streamDownload(function () use ($users): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // BOM helps Excel detect UTF-8 CSV correctly.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['id', 'name', 'email', 'created_at', 'updated_at']);

            foreach ($users as $user) {
                fputcsv($handle, [
                    $user->id,
                    $user->name,
                    $user->email,
                    optional($user->created_at)->toDateTimeString(),
                    optional($user->updated_at)->toDateTimeString(),
                ]);
            }

            fclose($handle);
        }, 'users.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildPdf(array $lines): string
    {
        $content = "BT\n/F1 12 Tf\n16 TL\n50 780 Td\n";

        foreach ($lines as $index => $line) {
            if ($index > 0) {
                $content .= "T*\n";
            }

            $content .= '(' . $this->escapePdfText($line) . ") Tj\n";
        }

        $content .= "ET";

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj",
            "2 0 obj\n<< /Type /Pages /Count 1 /Kids [3 0 R] >>\nendobj",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj",
            "4 0 obj\n<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream\nendobj",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object . "\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }

    private function escapePdfText(string $text): string
    {
        return str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            preg_replace('/[^\x20-\x7E]/', '?', $text) ?? $text
        );
    }
}
