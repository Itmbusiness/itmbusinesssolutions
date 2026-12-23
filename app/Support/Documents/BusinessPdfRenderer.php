<?php

namespace App\Support\Documents;

use App\Models\BusinessDocument;
use Dompdf\Dompdf;
use Dompdf\Options;

final class BusinessPdfRenderer
{
    public function render(BusinessDocument $document, string $layout, ?int $balanceCents = null): string
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $pdf = new Dompdf($options);
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('pages.admin.documents.business-pdf', [
            'document' => $document,
            'layout' => $layout,
            'balanceCents' => $balanceCents,
        ])->render());
        $pdf->render();

        return $pdf->output();
    }
}
