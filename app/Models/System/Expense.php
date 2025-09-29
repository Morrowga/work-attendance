<?php

namespace App\Models\System;

use App\Models\User;
use Spatie\MediaLibrary\HasMedia;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model implements HasMedia
{
    use SoftDeletes, InteractsWithMedia;

    protected $table = "expenses";

    protected $fillable = ['type', 'amount', 'summary', 'method', 'status', 'user_id'];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['documents'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the documents attribute.
     * Returns all media files in the 'documents' collection with their URLs.
     *
     * @return array
     */
    public function getDocumentsAttribute()
    {
        return $this->getMedia('documents')->map(function ($media) {
            return [
                'id' => $media->id,
                'name' => $media->name,
                'file_name' => $media->file_name,
                'mime_type' => $media->mime_type,
                'size' => $media->size,
                'original_url' => $media->getUrl(),
                'created_at' => $media->created_at,
            ];
        })->toArray();
    }
}
