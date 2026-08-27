<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AuthorizesModuleActions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CoreValueRequest;
use App\Models\CoreValue;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

class CoreValueController extends Controller implements HasMiddleware
{
    use AuthorizesModuleActions;

    public static function middleware(): array
    {
        return static::moduleMiddleware('core-value');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = CoreValue::query();

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->searchTranslatable($search, ['title', 'description'], ['status']);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $title = 'title_'.config('locales.default');

        match ($request->sort) {
            'oldest' => $query->oldest(),
            'title_asc' => $query->orderBy($title),
            'title_desc' => $query->orderByDesc($title),
            'display_order' => $query->orderBy('display_order'),
            default => $query->latest(),
        };

        $coreValues = $query
            ->paginate(self::PAGINATION)
            ->withQueryString();

        return view(
            'admin.core-values.index',
            compact('coreValues')
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.core-values.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CoreValueRequest $request)
    {
        $validated = $request->validated();

        $coreValue = CoreValue::create($validated);

        activity_log(
            'Core Value',
            'Created core value: '.$coreValue->title
        );

        return redirect()
            ->route('admin.core-values.index')
            ->with('success', 'Core value created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(CoreValue $coreValue)
    {
        return view(
            'admin.core-values.show',
            compact('coreValue')
        );
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(CoreValue $coreValue)
    {
        return view(
            'admin.core-values.edit',
            compact('coreValue')
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CoreValueRequest $request, CoreValue $coreValue)
    {
        $validated = $request->validated();

        $coreValue->update($validated);

        activity_log(
            'Core Value',
            'Updated core value: '.$coreValue->title
        );

        return redirect()
            ->to(guarded_list_url($request->input('return_url'), route('admin.core-values.index')))
            ->with(
                'success',
                'Core value updated successfully.'
            );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(
        CoreValue $coreValue
    ) {

        $title = $coreValue->title;

        $coreValue->delete();

        activity_log(
            'Core Value',
            'Deleted core value: '.$title
        );

        return redirect()
            ->route('admin.core-values.index')
            ->with(
                'success',
                'Core value deleted successfully.'
            );
    }
}
