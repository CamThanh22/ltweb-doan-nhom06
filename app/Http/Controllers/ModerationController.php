<?php
namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ModerationController extends Controller
{
    public function index(Request $r)
    {
        $dates = $r->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $listings = DB::table('listings');
        $stats = (clone $listings)->when($dates['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($dates['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $items = (clone $listings)->where('status', 'pending')->latest('id')->paginate(12);
        $reports = DB::table('reports as r')->join('listings as l', 'l.id', '=', 'r.listing_id')
            ->where('r.status', 'pending')->select('r.*', 'l.title')->latest('r.id')->paginate(12, pageName: 'reports');
        $categories = DB::table('categories')->orderBy('name')->get();
        $all = $listings->latest('id')->paginate(12, pageName: 'all');
        return view('admin', compact('stats', 'items', 'reports', 'categories', 'all'));
    }

    public function decide(Request $r, int $id)
    {
        $data = $r->validate(['decision' => 'required|in:live,rejected', 'reason' => 'required_if:decision,rejected|nullable|string|max:500']);
        abort_unless(DB::table('listings')->where('id', $id)->where('status', 'pending')->update([
            'status' => $data['decision'], 'reason' => $data['decision'] === 'rejected' ? $data['reason'] : null,
            'expires_at' => $data['decision'] === 'live' ? now()->addDays(30) : null, 'updated_at' => now(),
        ]), 409);
        return back()->with('notice', 'Đã xử lý tin.');
    }

    public function report(Request $r, int $id)
    {
        $data = $r->validate(['decision' => 'required|in:confirmed,dismissed']);
        DB::transaction(function () use ($id, $data) {
            $report = DB::table('reports')->lockForUpdate()->find($id);
            abort_unless($report && $report->status === 'pending', 409);
            $item = DB::table('listings')->lockForUpdate()->find($report->listing_id);
            if ($data['decision'] === 'confirmed') {
                DB::table('users')->where('id', $item->user_id)->lockForUpdate()->first();
                DB::table('listings')->where('id', $item->id)->update(['status' => 'hidden', 'reason' => $report->reason, 'updated_at' => now()]);
                DB::table('purchase_requests')->where('listing_id', $item->id)->whereIn('status', ['pending', 'accepted'])
                    ->update(['status' => 'declined', 'updated_at' => now()]);
            }
            DB::table('reports')->where('id', $id)->update(['status' => $data['decision']]);
            if ($data['decision'] === 'confirmed') {
                $count = DB::table('reports as r')->join('listings as l', 'l.id', '=', 'r.listing_id')
                    ->where('r.status', 'confirmed')->where('l.user_id', $item->user_id)
                    ->distinct()->count('r.listing_id');
                if ($count >= 2) {
                    DB::table('users')->where('id', $item->user_id)->update(['locked' => true]);
                }
            }
        }, 3);
        return back()->with('notice', 'Đã xử lý báo cáo.');
    }

    public function category(Request $r, ?int $id = null)
    {
        try {
            if ($r->isMethod('delete')) {
                abort_unless($id && $r->input('confirm') === 'yes', 422);
                DB::table('categories')->where('id', $id)->delete();
            } else {
                $data = $r->validate(['name' => 'required|string|max:100']);
                $id ? DB::table('categories')->where('id', $id)->update($data) : DB::table('categories')->insert($data);
            }
        } catch (QueryException $error) {
            $code = $error->errorInfo[1] ?? null;
            if ($code === 1062) {
                return back()->withErrors(['name' => 'Danh mục đã tồn tại.']);
            }
            if ($code === 1451) {
                return back()->withErrors(['name' => 'Danh mục đang được dùng trong tin đăng.']);
            }
            throw $error;
        }
        return back()->with('notice', 'Đã cập nhật danh mục.');
    }

    public function delete(Request $r, int $id)
    {
        abort_unless($r->input('confirm') === 'yes', 422);
        $paths = DB::transaction(function () use ($id) {
            $item = DB::table('listings')->lockForUpdate()->find($id);
            abort_unless($item && in_array($item->status, ['pending', 'rejected', 'hidden', 'expired'], true), 409);
            abort_if(DB::table('purchase_requests')->where('listing_id', $id)->exists(), 409);
            $paths = DB::table('listing_images')->where('listing_id', $id)->pluck('path')->all();
            DB::table('listings')->where('id', $id)->delete();
            return $paths;
        });
        Storage::disk('public')->delete($paths);
        return back()->with('notice', 'Đã xóa tin.');
    }
}
