<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Property;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isManager(), 403);

        $organizationId = $request->user()->organization_id;
        $query = ActivityLog::query()->with(['user', 'property'])->where('organization_id', $organizationId);

        $userId = $request->integer('user_id');
        $propertyId = $request->integer('property_id');
        $action = trim((string) $request->query('action', ''));
        $keyword = trim((string) $request->query('q', ''));
        $from = $this->parseDate($request->query('from'));
        $to = $this->parseDate($request->query('to'));

        if ($userId > 0) {
            $query->where('user_id', $userId);
        }

        if ($propertyId > 0) {
            $query->where('property_id', $propertyId);
        }

        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($from) {
            $query->where('created_at', '>=', $from->copy()->startOfDay());
        }

        if ($to) {
            $query->where('created_at', '<=', $to->copy()->endOfDay());
        }

        if ($keyword !== '') {
            $like = '%'.mb_strtolower($keyword).'%';
            $query->where(function ($inner) use ($like): void {
                $inner->whereRaw('lower(description) like ?', [$like])
                    ->orWhereRaw('lower(action) like ?', [$like]);
            });
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(30)->withQueryString();

        return Inertia::render('Manage/ActivityLogs/Index', [
            'logs' => $logs->through(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'created_at' => $log->created_at?->format('Y-m-d H:i'),
                'created_label' => $log->created_at?->diffForHumans(),
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                    'role_label' => $log->user->roleLabel(),
                ] : null,
                'property' => $log->property ? ['id' => $log->property->id, 'name' => $log->property->name] : null,
                'action' => $log->action,
                'description' => $log->description,
                'subject' => $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : null,
                'changes' => $log->changes ?? [],
                'ip_address' => $log->ip_address,
            ])->toArray(),
            'users' => User::query()
                ->where('organization_id', $organizationId)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'role'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role_label' => $user->roleLabel(),
                ])->all(),
            'properties' => Property::query()->where('organization_id', $organizationId)->orderBy('name')->get(['id', 'name'])->map(fn (Property $property): array => [
                'id' => $property->id,
                'name' => $property->name,
            ])->all(),
            'actions' => ActivityLog::query()->where('organization_id', $organizationId)->distinct()->orderBy('action')->pluck('action')->all(),
            'filters' => [
                'user_id' => $userId ?: null,
                'property_id' => $propertyId ?: null,
                'action' => $action,
                'from' => $from?->toDateString(),
                'to' => $to?->toDateString(),
                'q' => $keyword,
            ],
        ]);
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value))->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
