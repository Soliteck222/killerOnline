<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntelReport extends Model
{
    public static function createReport(
        int $userId,
        string $title,
        string $body,
        ?float $lat = null,
        ?float $lng = null,
        ?int $cellId = null,
        ?int $poiId = null,
        string $category = 'general'
    ): self {
        $report = new self();
        $report->user_id = $userId;
        $report->cell_id = $cellId;
        $report->poi_id = $poiId;
        $report->category = $category;
        $report->title = $title;
        $report->body = $body;
        $report->lat = $lat;
        $report->lng = $lng;
        $report->is_verified = false;
        $report->reported_at = now();
        $report->save();

        return $report;
    }
}

