<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Listing extends Model
{
    public const LABELS = [
        'pending' => 'Chờ duyệt', 'live' => 'Đang bán', 'held' => 'Đã có người giữ',
        'sold' => 'Đã bán', 'rejected' => 'Bị từ chối', 'hidden' => 'Bị ẩn', 'expired' => 'Hết hạn',
    ];

    public static function expire(): void
    {
        static::where('status', 'live')->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
    }
}
