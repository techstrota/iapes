<?php

namespace App\Models\InterviewManagement;

use Illuminate\Database\Eloquent\Model;

use App\Models\InterviewManagement\InterviewAssignment;

use App\Traits\LogsActivity;

class InterviewBatch extends Model
{
    use LogsActivity;

    protected $fillable = [
        'interview_batch_code',
        'interview_batch_name',
        'interview_date',
        'start_time',
        'end_time',
        'interview_location',
        'batch_size',
        'capacity_status',
        'workflow_status'
    ];
    protected static function booted()
    {
        static::creating(function ($batch) {

            $month = now()->format('m');
            $year  = now()->format('y');

            // Get latest batch for current month/year
            $latestBatch = self::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->latest('id')
                ->first();

            if ($latestBatch) {
                $lastNumber = (int) substr($latestBatch->interview_batch_code, -4);
                $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
            } else {
                $newNumber = '0001';
            }

            $batch->interview_batch_code = "IB-{$month}{$year}-{$newNumber}";
        });

        static::saving(function ($batch) {
            if ($batch->exists) {
                $assignedCount = $batch->assignments()->count();
                if ($batch->isDirty('batch_size') || ($assignedCount < (int) $batch->batch_size && $batch->capacity_status === 'full') || ($assignedCount >= (int) $batch->batch_size && $batch->capacity_status === 'open')) {
                    $batch->capacity_status = ($assignedCount >= (int) $batch->batch_size) ? 'full' : 'open';
                }
            }
        });
    }

    public function assignments()
    {
        return $this->hasMany(InterviewAssignment::class);
    }


    public function updateCapacityStatus()
    {
        $assignedCount = $this->assignments()->count();

        if ($assignedCount >= $this->batch_size) {
            $this->update(['capacity_status' => 'full']);
        } else {
            $this->update(['capacity_status' => 'open']);
        }
    }

    /**
     * Returns selectable [id => label] options for batches with remaining interview slots.
     */
    public static function getOpenBatchOptions(): array
    {
        return static::withCount('assignments')
            ->where('workflow_status', '!=', 'cancelled')
            ->orderBy('interview_date', 'desc')
            ->get()
            ->filter(fn (self $batch) => $batch->assignments_count < (int) $batch->batch_size)
            ->mapWithKeys(function (self $batch) {
                $remaining = max(0, (int) $batch->batch_size - $batch->assignments_count);
                return [$batch->id => "{$batch->interview_batch_name} ({$remaining} slot" . ($remaining === 1 ? '' : 's') . " left)"];
            })
            ->toArray();
    }

}
