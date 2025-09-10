<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = [
        'subject',
        'body',
        'status',
        'category',
        'category_explanation',
        'category_confidence',
        'category_source',
        'note',
        'classified_at',
    ];

    protected $casts = [
        'category_confidence' => 'decimal:2',
        'classified_at' => 'datetime',
    ];

    /**
     * Get the allowed status values
     */
    public static function getStatuses(): array
    {
        return ['new', 'open', 'pending', 'resolved', 'closed'];
    }

    /**
     * Get the allowed category values
     */
    public static function getCategories(): array
    {
        return ['billing', 'technical', 'account', 'sales', 'other'];
    }

    /**
     * Check if ticket is classified
     */
    public function isClassified(): bool
    {
        return !is_null($this->classified_at);
    }

    /**
     * Check if category was set by user
     */
    public function isUserClassified(): bool
    {
        return $this->category_source === 'user';
    }

    /**
     * Get formatted confidence percentage
     */
    public function getConfidencePercentageAttribute(): string
    {
        if (is_null($this->category_confidence)) {
            return 'N/A';
        }

        return number_format($this->category_confidence * 100, 1) . '%';
    }

    /**
     * Scope for filtering by status
     */
    public function scopeByStatus($query, $status)
    {
        if ($status) {
            return $query->where('status', $status);
        }
        return $query;
    }

    /**
     * Scope for filtering by category
     */
    public function scopeByCategory($query, $category)
    {
        if ($category) {
            return $query->where('category', $category);
        }
        return $query;
    }

    /**
     * Scope for searching in subject and body
     */
    public function scopeSearch($query, $search)
    {
        if ($search) {
            return $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhere('body', 'like', "%{$search}%");
            });
        }
        return $query;
    }
}
