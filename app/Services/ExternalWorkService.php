<?php

namespace App\Services;

use App\Models\Maintenance;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceWorkLog;
use App\Models\MaintenanceWorkLogFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ExternalWorkService
{
    /**
     * @param  list<UploadedFile>  $images
     */
    public function add(Maintenance $maintenance, User $author, string $description, int $cost, array $images): MaintenanceWorkLog
    {
        $description = trim($description);
        $log = MaintenanceWorkLog::create([
            'maintenance_id' => $maintenance->id,
            'user_id' => $author->id,
            'situation' => null,
            'body' => $description,
            'hours' => 0,
            'hourly_rate' => 0,
            'external_part' => $description,
            'external_cost' => $cost,
            'kind' => 'externo',
            'created_at' => now(),
        ]);

        $this->storeImages($log, $images);
        $maintenance->syncCalculatedCosts();

        return $log;
    }

    /**
     * @param  list<UploadedFile>  $images
     */
    public function update(MaintenanceWorkLog $log, string $description, int $cost, array $images): void
    {
        $description = trim($description);
        $log->update([
            'body' => $description,
            'external_part' => $description,
            'external_cost' => $cost,
        ]);
        $this->storeImages($log, $images);
        $log->maintenance?->syncCalculatedCosts();
    }

    public function delete(MaintenanceWorkLog $log): void
    {
        $maintenance = $log->maintenance;
        $log->loadMissing('files');
        foreach ($log->files as $file) {
            $this->deleteStored($file->path);
            $file->delete();
        }
        $this->deleteStored($log->external_document_path);
        $log->delete();
        $maintenance?->syncCalculatedCosts();
    }

    public function deleteImage(MaintenanceWorkLogFile $file): void
    {
        $log = $file->workLog;
        $this->deleteStored($file->path);
        $file->delete();
        $log?->maintenance?->syncCalculatedCosts();
    }

    public function deleteAttachment(MaintenanceAttachment $attachment): void
    {
        $this->deleteStored($attachment->path);
        $attachment->delete();
    }

    /**
     * @param  list<UploadedFile>  $images
     */
    private function storeImages(MaintenanceWorkLog $log, array $images): void
    {
        foreach ($images as $image) {
            if (! $image instanceof UploadedFile) {
                continue;
            }
            $path = $image->store('maintenances/'.$log->maintenance_id.'/externos', 'public');
            MaintenanceWorkLogFile::create([
                'maintenance_work_log_id' => $log->id,
                'path' => $path,
                'original_name' => $image->getClientOriginalName(),
                'mime' => $image->getMimeType(),
                'created_at' => now(),
            ]);
        }
    }

    private function deleteStored(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
