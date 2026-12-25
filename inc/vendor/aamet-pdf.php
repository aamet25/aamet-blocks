<?php
/**
 * Minimal self-contained single-file PDF 1.4 Receipt Generator (Helvetica Type1).
 * Zero external dependencies — generates valid printable A4 PDF bytes for AAMET 80G receipts.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

class AAMET_PDF_Receipt {
    private $w = 595.28; // A4 portrait width (pt)
    private $h = 841.89; // A4 portrait height (pt)
    private $ops = [];

    private function esc_text($str) {
        $str = str_replace(['₹', '–', '—', '’', '‘', '“', '”', '·'], ['Rs.', '-', '-', "'", "'", '"', '"', '-'], (string) $str);
        $str = preg_replace('/[^\x20-\x7E]/', ' ', $str);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $str);
    }

    public function rect($x, $y, $w, $h, $fill_rgb = null, $stroke_rgb = null, $lw = 1.0) {
        $this->ops[] = sprintf('%.2F w', $lw);
        if ($fill_rgb) {
            $this->ops[] = sprintf('%.3F %.3F %.3F rg', $fill_rgb[0], $fill_rgb[1], $fill_rgb[2]);
        }
        if ($stroke_rgb) {
            $this->ops[] = sprintf('%.3F %.3F %.3F RG', $stroke_rgb[0], $stroke_rgb[1], $stroke_rgb[2]);
        }
        $pdf_y = $this->h - $y - $h;
        $op = ($fill_rgb && $stroke_rgb) ? 'B' : ($fill_rgb ? 'f' : 'S');
        $this->ops[] = sprintf('%.2F %.2F %.2F %.2F re %s', $x, $pdf_y, $w, $h, $op);
    }

    public function line($x1, $y1, $x2, $y2, $rgb = [0.7, 0.7, 0.7], $lw = 0.75) {
        $this->ops[] = sprintf('%.2F w %.3F %.3F %.3F RG %.2F %.2F m %.2F %.2F l S', $lw, $rgb[0], $rgb[1], $rgb[2], $x1, $this->h - $y1, $x2, $this->h - $y2);
    }

    public function text($x, $y, $text, $size = 11, $bold = false, $rgb = [0.08, 0.15, 0.36]) {
        $font = $bold ? 'F2' : 'F1';
        $pdf_y = $this->h - $y;
        $this->ops[] = sprintf(
            'BT /%s %.2F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET',
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $pdf_y,
            $this->esc_text($text)
        );
    }

    public function wrapped_text($x, $y, $text, $max_chars = 82, $line_h = 15, $size = 10, $bold = false, $rgb = [0.12, 0.16, 0.22]) {
        $lines = explode("\n", wordwrap(str_replace(["\r\n", "\r"], "\n", (string) $text), $max_chars, "\n", false));
        $cy = $y;
        foreach ($lines as $ln) {
            $this->text($x, $cy, $ln, $size, $bold, $rgb);
            $cy += $line_h;
        }
        return $cy;
    }

    public function output_bytes() {
        $stream = implode("\n", $this->ops);
        $objects = [];

        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
        $objects[3] = sprintf(
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
            $this->w,
            $this->h
        );
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
        $objects[6] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref_pos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xref_pos . "\n%%EOF";
        return $pdf;
    }
}

/**
 * Convert integer INR amount into Indian English words.
 */
function aamet_inr_to_words($num) {
    $orig = (int) round(abs((float) $num));
    if ($orig === 0) {
        return 'Zero Rupees Only';
    }
    $num = $orig;
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    $two = static function ($n) use ($ones, $tens) {
        if ($n < 20) return $ones[$n];
        return trim($tens[(int) ($n / 10)] . ' ' . $ones[$n % 10]);
    };
    $three = static function ($n) use ($ones, $two) {
        $h = (int) ($n / 100);
        $r = $n % 100;
        $out = '';
        if ($h > 0) $out .= $ones[$h] . ' Hundred';
        if ($r > 0) $out .= ($out !== '' ? ' ' : '') . $two($r);
        return $out;
    };

    $parts = [];
    $crore = (int) ($num / 10000000);
    $num %= 10000000;
    $lakh = (int) ($num / 100000);
    $num %= 100000;
    $thousand = (int) ($num / 1000);
    $rest = $num % 1000;

    if ($crore > 0) $parts[] = $three($crore) . ' Crore';
    if ($lakh > 0) $parts[] = $two($lakh) . ' Lakh';
    if ($thousand > 0) $parts[] = $two($thousand) . ' Thousand';
    if ($rest > 0) $parts[] = $three($rest);

    $unit = ($orig === 1) ? 'Rupee' : 'Rupees';
    return trim(implode(' ', $parts)) . ' ' . $unit . ' Only';
}

/**
 * Build an AAMET 80G Donation Receipt PDF and return raw PDF bytes.
 */
function aamet_generate_80g_receipt_pdf(array $data) {
    $pdf = new AAMET_PDF_Receipt();
    $navy  = [0.078, 0.149, 0.361];
    $teal  = [0.212, 0.612, 0.733];
    $gold  = [0.941, 0.706, 0.161];
    $ink   = [0.122, 0.161, 0.216];
    $muted = [0.353, 0.420, 0.522];
    $paper = [0.965, 0.973, 0.984];

    // Outer border
    $pdf->rect(32, 32, 531, 777, null, $navy, 1.4);
    $pdf->rect(36, 36, 523, 769, null, $gold, 0.8);

    // Header band
    $pdf->rect(36, 36, 523, 108, $teal, null, 0);
    $pdf->rect(36, 140, 523, 4, $gold, null, 0);
    $pdf->text(54, 66, 'ARUTGURU ACCHUTHADASAR MUSICAL & EDUCATIONAL TRUST', 13, true, [1, 1, 1]);
    $pdf->text(54, 86, 'Reg. No. 1751/2025  |  Lawspet, Puducherry', 9.5, false, [1, 0.98, 0.9]);
    $address = !empty($data['trust_address']) ? $data['trust_address'] : 'Puducherry, India  |  aametngopy.org.in  |  aamet2025@gmail.com';
    $pdf->text(54, 103, $address, 9, false, [1, 0.98, 0.9]);
    $pdf->text(54, 127, '80G DONATION RECEIPT', 15, true, [1, 1, 1]);

    // Meta bar
    $pdf->rect(54, 166, 487, 40, $paper, [0.85, 0.87, 0.9], 0.7);
    $pdf->text(66, 184, 'Receipt No.', 8.5, true, $muted);
    $pdf->text(66, 198, $data['receipt_no'] ?? '', 11, true, $navy);
    $pdf->text(340, 184, 'Date of Issue', 8.5, true, $muted);
    $pdf->text(340, 198, $data['issue_date'] ?? wp_date('d M Y'), 11, true, $navy);

    // Optional "Replaces voided receipt {old}" banner
    $y = 232;
    if (!empty($data['replaces_no'])) {
        $pdf->rect(54, 212, 487, 20, [0.996, 0.953, 0.780], $gold, 0.7);
        $pdf->text(66, 226, 'Replaces voided receipt ' . $data['replaces_no'], 9, true, [0.573, 0.251, 0.055]);
        $y = 242;
    }

    // Details table
    $rows = [
        ['Donor Name', $data['name'] ?? ''],
        ['PAN', !empty($data['pan']) ? strtoupper($data['pan']) : 'Not provided'],
        ['Email / Mobile', trim(($data['email'] ?? '') . (!empty($data['mobile']) ? '  |  ' . $data['mobile'] : ''))],
        ['Amount (Figures)', 'Rs. ' . number_format((float) ($data['amount'] ?? 0), 2)],
        ['Amount (Words)', aamet_inr_to_words($data['amount'] ?? 0)],
        ['Payment Method', strtoupper((string) ($data['method'] ?? 'UPI'))],
        ['UTR / Reference No.', $data['utr'] ?? ''],
        ['Payment Date', !empty($data['pay_date']) ? $data['pay_date'] : ($data['received_date'] ?? wp_date('Y-m-d'))],
    ];
    foreach ($rows as $row) {
        $pdf->rect(54, $y, 162, 28, $paper, [0.82, 0.85, 0.9], 0.5);
        $pdf->rect(216, $y, 325, 28, null, [0.82, 0.85, 0.9], 0.5);
        $pdf->text(64, $y + 18, $row[0], 9.5, true, $muted);
        $val_text = $row[1];
        if (strlen($val_text) > 54) {
            $pdf->text(226, $y + 18, substr($val_text, 0, 54) . '...', 9.5, false, $ink);
        } else {
            $pdf->text(226, $y + 18, $val_text, 10, $row[0] === 'Amount (Figures)', $navy);
        }
        $y += 28;
    }

    // 80G statutory clause
    $y += 28;
    $pdf->rect(54, $y, 487, 74, $paper, $gold, 0.9);
    $clause = 'Received with thanks from ' . ($data['name'] ?? 'Donor')
        . ' the sum of Rs. ' . number_format((float) ($data['amount'] ?? 0), 0)
        . ' (' . aamet_inr_to_words($data['amount'] ?? 0) . ')'
        . ' towards the activities of the Trust. Issued for deduction under Section 80G of the Income-tax Act, 1961.';
    $pdf->wrapped_text(66, $y + 20, $clause, 78, 15, 9.8, false, $ink);

    // Signatory block
    $sig_y = $y + 145;
    $pdf->line(350, $sig_y, 535, $sig_y, $navy, 0.9);
    $pdf->text(350, $sig_y + 16, 'Authorised Signatory', 10, true, $navy);
    $pdf->text(350, $sig_y + 30, 'Arutguru Acchuthadasar Musical & Educational Trust', 8.5, false, $muted);

    // Footer note
    $pdf->line(54, 760, 541, 760, [0.82, 0.85, 0.9], 0.6);
    $pdf->text(54, 777, 'This is a computer-generated receipt issued by AAMET (Reg. No. 1751/2025).', 8.5, false, $muted);
    $pdf->text(54, 790, 'For queries: aamet2025@gmail.com  |  https://aametngopy.org.in', 8.5, false, $muted);

    return $pdf->output_bytes();
}
