<?php

namespace App\Services\Academic;

use App\Models\Certificate;
use FPDF;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificatePdfService
{
    public function generatePdf(Certificate $certificate): string
    {
        $pdf = new FPDF('L', 'mm', 'A4');
        $pdf->AddPage();

        // Outer Slate Border
        $pdf->SetLineWidth(2);
        $pdf->SetDrawColor(30, 41, 59);
        $pdf->Rect(10, 10, 277, 190);

        // Inner Indigo Border
        $pdf->SetLineWidth(0.5);
        $pdf->SetDrawColor(79, 70, 229);
        $pdf->Rect(13, 13, 271, 184);

        // Header Title
        $pdf->SetFont('Arial', 'B', 26);
        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetXY(0, 35);
        $pdf->Cell(297, 15, 'CERTIFICATE OF ACADEMIC COMPLETION', 0, 1, 'C');

        $pdf->SetFont('Arial', 'I', 12);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell(297, 10, 'This is proudly presented to', 0, 1, 'C');

        // Student Name
        $pdf->SetFont('Arial', 'B', 24);
        $pdf->SetTextColor(79, 70, 229);
        $pdf->Cell(297, 15, $certificate->student_name_snapshot, 0, 1, 'C');

        $pdf->SetFont('Arial', '', 12);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell(297, 10, 'for successfully fulfilling all academic requirements of the course', 0, 1, 'C');

        // Course Name
        $pdf->SetFont('Arial', 'B', 20);
        $pdf->SetTextColor(30, 41, 59);
        $pdf->Cell(297, 15, $certificate->course_name_snapshot, 0, 1, 'C');

        // Metadata Footer
        $pdf->SetFont('Arial', '', 10);
        $pdf->SetTextColor(148, 163, 184);
        $pdf->SetXY(20, 145);
        $pdf->Cell(100, 6, 'Issued Date: '.($certificate->issued_at ? $certificate->issued_at->format('F j, Y') : ''), 0, 0, 'L');
        $pdf->Cell(157, 6, 'Certificate ID: '.$certificate->certificate_number, 0, 1, 'R');

        $pdf->SetXY(20, 153);
        $pdf->Cell(100, 6, 'Institution: '.config('app.name'), 0, 0, 'L');
        $pdf->Cell(157, 6, 'Status: '.strtoupper($certificate->status), 0, 1, 'R');

        return $pdf->Output('S');
    }

    public function generatePdfResponse(Certificate $certificate): StreamedResponse
    {
        $filename = 'Certificate-'.$certificate->certificate_number.'.pdf';

        return response()->streamDownload(function () use ($certificate) {
            echo $this->generatePdf($certificate);
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
