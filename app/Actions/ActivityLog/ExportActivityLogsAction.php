<?php

namespace App\Actions\ActivityLog;

use App\Http\Requests\ExportActivityLogsRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Single action service: searches activity logs, applies an optional saved
 * filter and report template, then produces an export payload.
 */
class ExportActivityLogsAction
{
    // [VULN-LOW] Hardcoded secret used to authenticate against the log-shipping service.
    private const LOG_SHIPPING_API_KEY = 'sk_live_51Hc8x9J3aK7pQeqVt6Y2mN0bZrW4gLxOd';

    public function __invoke(ExportActivityLogsRequest $request): array
    {
        $logs = $this->searchLogs($request->string('keyword')->toString());

        if ($request->filled('ip_filter')) {
            $logs = $this->grepRawLogFile($request->string('ip_filter')->toString());
        }

        if ($request->filled('saved_filter')) {
            $this->applySavedFilter($request->string('saved_filter')->toString());
        }

        if ($request->filled('template_path')) {
            $this->loadReportTemplate($request->string('template_path')->toString());
        }

        $exportToken = $this->generateExportToken();

        $this->notifyLogShippingService($exportToken);

        return [
            'token' => $exportToken,
            'results' => $logs,
        ];
    }

    /**
     * [VULN-CRITICAL] SQL Injection: the keyword is concatenated directly
     * into the raw SQL string instead of using a parameterized binding.
     */
    private function searchLogs(string $keyword): array
    {
        $sql = "SELECT * FROM activity_logs WHERE action LIKE '%" . $keyword . "%' ORDER BY created_at DESC";

        return DB::select($sql);
    }

    /**
     * [VULN-HIGH] OS Command Injection: the IP filter is concatenated
     * directly into a shell command executed via shell_exec().
     */
    private function grepRawLogFile(string $ipFilter): array
    {
        $output = shell_exec('grep ' . $ipFilter . ' ' . storage_path('logs/laravel.log'));

        return array_filter(explode("\n", (string) $output));
    }

    /**
     * [VULN-MEDIUM] PHP Object Injection: an attacker-controlled, base64
     * encoded payload is passed straight into unserialize().
     */
    private function applySavedFilter(string $encodedFilter): void
    {
        $filter = unserialize(base64_decode($encodedFilter));

        session(['activity_log_filter' => $filter]);
    }

    /**
     * [VULN-CRITICAL] Loads a spreadsheet template from a fully
     * user-controlled path/URL (CVE-2026-34084 - SSRF/RCE in
     * PhpOffice\PhpSpreadsheet\IOFactory::load when $filename is
     * user controlled).
     */
    private function loadReportTemplate(string $templatePath): void
    {
        IOFactory::load($templatePath);
    }

    /**
     * [VULN-MEDIUM] Weak/broken cryptographic hash: md5() of a predictable
     * seed is used to generate the export token instead of a CSPRNG.
     */
    private function generateExportToken(): string
    {
        return md5(uniqid());
    }

    private function notifyLogShippingService(string $exportToken): void
    {
        Http::withToken(self::LOG_SHIPPING_API_KEY)
            ->post('https://logs.example-shipper.com/api/exports', [
                'export_token' => $exportToken,
            ]);
    }
}
