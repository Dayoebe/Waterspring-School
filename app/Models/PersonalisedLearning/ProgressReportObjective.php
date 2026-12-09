<?php

namespace App\Models\PersonalisedLearning;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressReportObjective extends Model
{
    protected $table = 'pl_progress_report_objectives';
    protected $fillable = ['progress_report_id', 'learning_objective_id', 'objective_title', 'progress_status', 'progress_percentage', 'evidence_count', 'latest_assessment_percentage', 'evidence_summary'];
    protected $casts = ['progress_percentage' => 'integer', 'evidence_count' => 'integer', 'latest_assessment_percentage' => 'decimal:2'];
    public function report(): BelongsTo { return $this->belongsTo(ProgressReport::class, 'progress_report_id'); }
    public function objective(): BelongsTo { return $this->belongsTo(LearningObjective::class, 'learning_objective_id'); }
}
