<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Services\ReportService;

class ReportController extends BaseController
{
    public function index()
    {
        $type     = (string) ($this->request->getGet('type') ?: 'sales');
        $dateFrom = trim((string) $this->request->getGet('from')) ?: null;
        $dateTo   = trim((string) $this->request->getGet('to')) ?: null;
        $eventId  = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;

        $dataset = (new ReportService())->getReportDataset(
            $type,
            $this->currentRole(),
            $this->currentUserId(),
            $dateFrom,
            $dateTo,
            $eventId
        );

        return view('admin/reports/index', [
            'title'         => 'Laporan & Ekspor — TIKETIN',
            'reportType'    => $type,
            'dataset'       => $dataset,
            'events'        => (new EventModel())->getForManagement($this->currentRole(), $this->currentUserId()),
            'dateFrom'      => $dateFrom,
            'dateTo'        => $dateTo,
            'filterEventId' => $eventId,
        ]);
    }

    public function exportPdf()
    {
        $type     = (string) ($this->request->getGet('type') ?: 'sales');
        $dateFrom = trim((string) $this->request->getGet('from')) ?: null;
        $dateTo   = trim((string) $this->request->getGet('to')) ?: null;
        $eventId  = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;

        $service  = new ReportService();
        $dataset  = $service->getReportDataset($type, $this->currentRole(), $this->currentUserId(), $dateFrom, $dateTo, $eventId);
        $html     = view('admin/reports/pdf', [
            'dataset'  => $dataset,
            'dateFrom' => $dateFrom,
            'dateTo'   => $dateTo,
        ]);
        $pdfBytes = $service->generatePdfBytes($html, 'A4', 'landscape');

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="laporan-tiketin-' . $type . '-' . date('Ymd') . '.pdf"')
            ->setBody($pdfBytes);
    }

    public function exportExcel()
    {
        $type     = (string) ($this->request->getGet('type') ?: 'sales');
        $dateFrom = trim((string) $this->request->getGet('from')) ?: null;
        $dateTo   = trim((string) $this->request->getGet('to')) ?: null;
        $eventId  = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;

        $service = new ReportService();
        $dataset = $service->getReportDataset($type, $this->currentRole(), $this->currentUserId(), $dateFrom, $dateTo, $eventId);
        $bytes   = $service->generateExcelBytes($dataset);

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="laporan-tiketin-' . $type . '-' . date('Ymd') . '.xlsx"')
            ->setBody($bytes);
    }
}
